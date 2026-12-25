package com.mdelightsingerstores.app.data

import android.content.Context
import com.google.gson.FieldNamingPolicy
import com.google.gson.GsonBuilder
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.withContext
import okhttp3.Interceptor
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.MultipartBody
import okhttp3.OkHttpClient
import okhttp3.RequestBody.Companion.asRequestBody
import okhttp3.RequestBody.Companion.toRequestBody
import retrofit2.HttpException
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.io.File
import java.util.concurrent.TimeUnit

class ApiException(message: String) : Exception(message)

class StoreRepository(context: Context) {
    private val appContext = context.applicationContext
    private val sessionStore = SessionStore(appContext)
    val session = sessionStore.session

    private val gson = GsonBuilder()
        .setFieldNamingPolicy(FieldNamingPolicy.LOWER_CASE_WITH_UNDERSCORES)
        .create()

    private val cache = OfflineCache(appContext, gson)
    private val checkoutStore = CheckoutStore(appContext, gson)

    /** In-memory catalog copy so search/scan never re-read or re-parse JSON. */
    @Volatile
    private var catalogRows: List<CatalogRow> = emptyList()
    @Volatile
    private var barcodeLookup: Map<String, CatalogRow> = emptyMap()
    @Volatile
    private var variationGroups: Map<String, List<CatalogRow>> = emptyMap()

    init {
        setCatalog(cache.loadCatalog())
    }

    private fun setCatalog(rows: List<CatalogRow>) {
        catalogRows = rows
        val lookup = HashMap<String, CatalogRow>(rows.size * 3)
        rows.forEach { row ->
            lookup[row.posItemId.lowercase()] = row
            lookup[row.id.toString()] = row
            row.barcodes.split('|').forEach { code ->
                if (code.isNotBlank()) lookup[code.trim().lowercase()] = row
            }
        }
        barcodeLookup = lookup
        variationGroups = rows.groupBy { it.parentPosId().lowercase() }
    }

    private val authInterceptor = Interceptor { chain ->
        val current = kotlinx.coroutines.runBlocking {
            sessionStore.ensureGuestCartToken()
            sessionStore.session.first()
        }
        val builder = chain.request().newBuilder()
            .header("Accept", "application/json")
            .header("X-MDelight-App", "android")
        if (current.guestCartToken.isNotBlank()) {
            builder.header("X-Guest-Cart", current.guestCartToken)
        }
        if (current.token.isNotBlank()) {
            builder.header("Authorization", "Bearer ${current.token}")
        }
        val guestOrderId = chain.request().url.pathSegments.lastOrNull()?.toLongOrNull()
        val guestToken = guestOrderId?.let { sessionStore.guestOrderToken(it, current) }
        if (!guestToken.isNullOrBlank() && chain.request().url.encodedPath.contains("/guest/orders/")) {
            builder.header("X-Guest-Order", guestToken)
        }
        chain.proceed(builder.build())
    }

    private val api: StoreApi = Retrofit.Builder()
        .baseUrl("https://mdelightsingerstores.com/api/v1/")
        .client(
            OkHttpClient.Builder()
                .addInterceptor(authInterceptor)
                .connectTimeout(15, TimeUnit.SECONDS)
                .readTimeout(45, TimeUnit.SECONDS)
                .writeTimeout(20, TimeUnit.SECONDS)
                .build(),
        )
        .addConverterFactory(GsonConverterFactory.create(gson))
        .build()
        .create(StoreApi::class.java)

    suspend fun home(): HomeResponse {
        return try {
            val remote = api.home()
            val cached = cache.loadHome()
            val merged = if (remote.categories.isEmpty()) {
                val extra = try {
                    api.categories().categories
                } catch (_: Exception) {
                    emptyList()
                }
                remote.copy(categories = extra)
            } else {
                remote
            }
            if (cached == null || cached.revision.isNullOrBlank() || cached.revision != merged.revision || cached != merged) {
                cache.saveHome(merged)
            }
            withCatalogVariations(merged)
        } catch (error: Exception) {
            cache.loadHome()?.let { withCatalogVariations(it) } ?: throw error
        }
    }

    fun cachedHome(): HomeResponse? = cache.loadHome()

    /** Fetches snapshot stamp first; only downloads page rows when the revision changed. */
    suspend fun refreshCatalog(force: Boolean = false, onProgress: (Int) -> Unit = {}): Boolean = withContext(Dispatchers.IO) {
        val stamp = catalogStamp()
        val revision = stamp.revision.orEmpty()
        val index = cache.catalogIndex()
        if (!force && revision.isNotBlank() && revision == index.revision && catalogRows.isNotEmpty()) {
            onProgress(100)
            return@withContext false
        }
        val pages = stamp.pages.coerceAtLeast(1)
        val rows = ArrayList<CatalogRow>(stamp.count.coerceAtLeast(0))
        for (page in 1..pages) {
            val snapshot = catalogPage(page)
            rows.addAll(snapshot.items.map { it.toCatalogRow() })
            // Commit each small page as it arrives so a slow connection never blocks search.
            cache.syncCatalog(revision, rows, complete = false)
            setCatalog(rows)
            onProgress((page * 100) / pages)
        }
        if (revision.isNotBlank()) {
            cache.syncCatalog(revision, rows, complete = true)
            setCatalog(cache.loadCatalog())
        }
        onProgress(100)
        true
    }

    fun catalogRevision(): String = cache.catalogIndex().revision

    fun hasCatalog(): Boolean = catalogRows.isNotEmpty()

    /** Instant, in-memory lookup; never touches disk on each keystroke. */
    fun cachedSearch(query: String): List<SearchItem> {
        val needle = query.trim().lowercase()
        if (needle.isEmpty()) return emptyList()
        val exact = barcodeLookup[needle]
        return groupSearchRows(
            catalogRows.asSequence()
                .filter { OfflineCache.rowMatches(it, needle) }
                .take(500)
                .toList(),
        )
            .let { hits ->
                if (exact == null || hits.any { it.id == exact.id }) hits else listOf(exact.toSearchItem()) + hits
            }
    }

    /** Mirrors ScanMatch for barcodes, POS item ids and till codes like 1070*2. */
    fun cachedScan(code: String): Pair<SearchItem, Int>? {
        val raw = code.trim()
        if (raw.isEmpty()) return null
        val split = raw.split('*', limit = 2)
        val body = split[0].trim()
        val quantity = split.getOrNull(1)?.toIntOrNull()?.coerceIn(1, 999) ?: 1
        if (body.isEmpty()) return null
        var row = barcodeLookup[body.lowercase()]
        if (row == null && Regex("^\\d{1,14}(@\\d{1,6})?$").matches(body)) {
            val posCode = body.substringBefore('@')
            row = barcodeLookup[posCode.lowercase()]
        }
        return row?.let { it.toSearchItem().copy(variations = pickerVariations(it.id)) to quantity }
    }

    /** Refreshes just one item's price/info and rewrites only its local chunk. */
    suspend fun refreshCatalogItem(code: String): SearchItem? = withContext(Dispatchers.IO) {
        val remote = runCatching {
            api.search(code.trim(), "barcode", 1).items.firstOrNull()
        }.getOrNull() ?: return@withContext null
        val revision = cache.catalogIndex().revision
        val existing = catalogRows.firstOrNull { it.id == remote.id }
        val merged = existing?.withUpdated(remote) ?: remote.toCatalogRow()
        cache.updateCatalogRows(revision, listOf(merged))
        setCatalog(cache.loadCatalog())
        catalogRows.firstOrNull { it.id == merged.id }?.toSearchItem() ?: remote
    }

    suspend fun refreshSearch(query: String, by: String?): List<SearchItem> = withContext(Dispatchers.IO) {
        val remote = runCatching { api.search(query, by, if (by.isNullOrBlank()) null else 1).items }
            .getOrNull() ?: return@withContext emptyList()
        val revision = cache.catalogIndex().revision
        val byId = catalogRows.associateBy { it.id }
        val merged = remote.map { hit -> byId[hit.id]?.withUpdated(hit) ?: hit.toCatalogRow() }
        if (cache.updateCatalogRows(revision, merged)) {
            setCatalog(cache.loadCatalog())
        }
        decorateSearch(remote)
    }

    private suspend fun catalogStamp(): CatalogStamp {
        return try {
            api.catalogStamp()
        } catch (error: HttpException) {
            if (error.code() != 404) throw error
            api.catalogStampAbsolute("https://mdelightsingerstores.com/api/catalog/snapshot")
        }
    }

    private suspend fun catalogPage(page: Int): CatalogSnapshotPage {
        return try {
            api.catalogPage(page)
        } catch (error: HttpException) {
            if (error.code() != 404) throw error
            api.catalogPageAbsolute("https://mdelightsingerstores.com/api/catalog/snapshot?page=$page")
        }
    }

    suspend fun items(category: String?, search: String?, page: Int, perPage: Int = 24): ItemsResponse {
        val key = listOf(category.orEmpty(), search.orEmpty(), page.toString()).joinToString("|")
        return try {
            val remote = api.items(category, search, page, perPage)
            val decorated = remote.copy(items = remote.items.map { withPicker(it) })
            cache.saveItems(key, decorated.items)
            decorated
        } catch (error: Exception) {
            val cached = cache.loadItems(key)
            if (cached != null) {
                return ItemsResponse(success = true, items = cached.map { withPicker(it) }, pagination = PageInfo(page, page, cached.size))
            }
            val local = itemsFromCatalog(category, search, page, perPage)
            if (local.isNotEmpty()) {
                return ItemsResponse(success = true, items = local, pagination = PageInfo(page, page, catalogItemCount(category, search)))
            }
            throw error
        }
    }

    private fun catalogMatches(category: String?, search: String?): List<CatalogRow> {
        val cat = category?.trim()?.lowercase().orEmpty()
        val needle = search?.trim()?.lowercase().orEmpty()
        return catalogRows.asSequence()
            .filter { !it.isVariationRow() }
            .filter { cat.isBlank() || it.categorySlug.lowercase() == cat || it.category.lowercase() == cat }
            .filter { needle.isBlank() || OfflineCache.rowMatches(it, needle) }
            .sortedWith(compareBy(String.CASE_INSENSITIVE_ORDER) { it.label() })
            .toList()
    }

    fun catalogItemCount(category: String?, search: String?): Int = catalogMatches(category, search).size

    /** Offline shop/category pages straight from the in-memory catalog. */
    fun itemsFromCatalog(category: String?, search: String?, page: Int, perPage: Int = 24): List<ItemCard> {
        val offset = (page.coerceAtLeast(1) - 1) * perPage
        return catalogMatches(category, search)
            .drop(offset)
            .take(perPage)
            .map { it.toSearchItem().toCard().attachPicker(pickerVariations(it.id)) }
            .toList()
    }

    /** Parent plus pack sizes, built from the local catalog so scan and cards stay instant. */
    fun pickerVariations(id: Long): List<ItemVariation> {
        val row = catalogRows.firstOrNull { it.id == id } ?: return emptyList()
        val parentKey = row.parentPosId().lowercase()
        if (parentKey.isBlank()) return emptyList()
        val group = variationGroups[parentKey].orEmpty()
        if (group.size < 2) return emptyList()
        val parent = group.firstOrNull { !it.isVariationRow() }
        val children = group.filter { it.isVariationRow() }
            .sortedWith(compareBy(String.CASE_INSENSITIVE_ORDER) { it.label() })
        val ordered = ArrayList<CatalogRow>(group.size)
        if (parent != null) ordered += parent
        children.forEach { child ->
            if (ordered.none { it.id == child.id }) ordered += child
        }
        return if (ordered.size > 1) ordered.map { it.toItemVariation() } else emptyList()
    }

    fun withPicker(card: ItemCard): ItemCard = card.attachPicker(pickerVariations(card.id))

    fun withCatalogVariations(home: HomeResponse): HomeResponse = home.copy(
        deals = home.deals.map { withPicker(it) },
        recentItems = home.recentItems.map { withPicker(it) },
    )

    suspend fun item(id: Long): ItemResponse {
        return try {
            api.item(id).also { response -> response.item?.let { cache.saveItem(it) } }
                .let { response ->
                    val detail = response.item ?: return@let response
                    response.copy(item = detail.withPicker(id))
                }
        } catch (error: Exception) {
            val cached = cache.loadItem(id)
            if (cached != null) ItemResponse(success = true, item = cached.withPicker(id)) else throw error
        }
    }

    private fun ItemDetail.withPicker(id: Long): ItemDetail {
        val local = pickerVariations(id)
        if (local.size > 1) return copy(variations = local)
        if (variations.isEmpty()) return this
        val options = ArrayList<ItemVariation>(variations.size + 1)
        options += asVariation()
        variations.forEach { option ->
            if (options.none { it.id == option.id }) options += option
        }
        return copy(variations = if (options.size > 1) options else emptyList())
    }

    private fun decorateSearch(items: List<SearchItem>): List<SearchItem> = items.map { hit ->
        val options = pickerVariations(hit.id)
        if (options.size > 1) hit.copy(variations = options) else hit
    }

    private fun groupSearchRows(rows: List<CatalogRow>): List<SearchItem> {
        val seen = LinkedHashSet<Long>()
        val grouped = ArrayList<SearchItem>(rows.size)
        rows.forEach { row ->
            val parent = variationGroups[row.parentPosId().lowercase()]
                ?.firstOrNull { !it.isVariationRow() }
                ?: row
            if (seen.add(parent.id)) {
                grouped += parent.toSearchItem().copy(variations = pickerVariations(parent.id))
            }
        }
        return grouped
    }

    suspend fun search(query: String, by: String?): SearchResponse {
        val textSearch = by.isNullOrBlank()
        if (!textSearch && hasCatalog()) {
            val local = cachedScan(query)?.first
            if (local != null) return SearchResponse(items = listOf(local), exactMatch = true, mode = by, total = 1)
        }
        return try {
            val remote = api.search(query, by, if (textSearch) null else 1)
            val decorated = remote.copy(items = decorateSearch(remote.items))
            if (decorated.items.isNotEmpty()) {
                cache.saveSearchHits(query, decorated.items)
            }
            decorated
        } catch (error: HttpException) {
            if (error.code() != 404) {
                val local = localSearch(query)
                if (local.isNotEmpty()) return SearchResponse(items = local, total = local.size, mode = by ?: "text")
                throw error
            }
            fallbackSearch(query, by)
        } catch (error: Exception) {
            val local = localSearch(query)
            if (local.isNotEmpty()) SearchResponse(items = local, total = local.size, mode = by ?: "text") else throw error
        }
    }

    private fun localSearch(query: String): List<SearchItem> {
        val catalog = cachedSearch(query)
        if (catalog.isNotEmpty()) return catalog
        return decorateSearch(cache.loadSearchHits(query))
    }

    private suspend fun fallbackSearch(query: String, by: String?): SearchResponse {
        val url = buildString {
            append("https://mdelightsingerstores.com/api/search?q=")
            append(java.net.URLEncoder.encode(query, Charsets.UTF_8.name()))
            if (!by.isNullOrBlank()) append("&by=").append(by)
            if (!by.isNullOrBlank()) append("&limit=1")
        }
        return try {
            api.searchAbsolute(url)
        } catch (error: Exception) {
            val local = localSearch(query)
            if (local.isNotEmpty()) SearchResponse(items = local, total = local.size, mode = by ?: "text") else throw error
        }
    }

    suspend fun login(email: String, password: String): AuthResponse {
        return try {
            val response = api.login(mapOf("email" to email.trim().lowercase(), "password" to password))
            if (response.success && !response.token.isNullOrBlank()) {
                sessionStore.saveAuth(response.token, response.user)
                response.user?.let { cache.saveProfile(it) }
            }
            response
        } catch (error: HttpException) {
            parseAuthError(error) ?: throw error
        }
    }

    suspend fun register(name: String, email: String, password: String, phone: String, confirmation: String = password): AuthResponse {
        return try {
            api.register(
                mapOf(
                    "name" to name.trim(),
                    "email" to email.trim().lowercase(),
                    "password" to password,
                    "password_confirmation" to confirmation,
                    "phone" to phone.trim(),
                )
            )
        } catch (error: HttpException) {
            parseAuthError(error) ?: throw error
        }
    }

    suspend fun resendVerification(email: String): AuthResponse {
        return try {
            api.resendVerification(mapOf("email" to email.trim().lowercase()))
        } catch (error: HttpException) {
            parseAuthError(error) ?: throw error
        }
    }

    private fun parseAuthError(error: HttpException): AuthResponse? {
        val raw = error.response()?.errorBody()?.string().orEmpty()
        if (raw.isBlank()) return null
        return runCatching { gson.fromJson(raw, AuthResponse::class.java) }.getOrNull()
    }

    suspend fun logout() {
        val email = sessionStore.session.first().email
        try {
            api.logout()
        } catch (_: Exception) {
        }
        sessionStore.clearAuth()
        if (email.isNotBlank()) {
            cache.clearUser(email)
            checkoutStore.clear(email)
        }
    }

    suspend fun refreshProfile(): UserAccount? {
        val me = api.me()
        me.user?.let {
            sessionStore.saveProfile(it)
            cache.saveProfile(it)
        }
        return me.user
    }

    suspend fun updateProfile(name: String, phone: String, address: String): MeResponse {
        val response = api.updateProfile(
            mapOf(
                "name" to name.trim(),
                "phone" to phone.trim(),
                "address" to address.trim(),
            ),
        )
        response.user?.let {
            sessionStore.saveProfile(it)
            cache.saveProfile(it)
        }
        return response
    }

    suspend fun uploadProfileImage(file: File, mime: String): MeResponse {
        val part = MultipartBody.Part.createFormData(
            "profile_image",
            file.name,
            file.asRequestBody(mime.toMediaType()),
        )
        val response = api.uploadProfileImage(part)
        response.user?.let {
            sessionStore.saveProfile(it)
            cache.saveProfile(it)
        }
        return response
    }

    suspend fun changePassword(current: String, next: String, confirmation: String): ApiMessage {
        return try {
            api.changePassword(
                mapOf(
                    "current_password" to current,
                    "password" to next,
                    "password_confirmation" to confirmation,
                ),
            )
        } catch (error: HttpException) {
            val raw = error.response()?.errorBody()?.string().orEmpty()
            runCatching { gson.fromJson(raw, ApiMessage::class.java) }.getOrNull()
                ?: ApiMessage(success = false, message = "Could not change the password.")
        }
    }

    fun loadSavedCheckout(owner: String): SavedCheckoutDetails? = checkoutStore.load(owner)

    suspend fun persistCheckout(details: SavedCheckoutDetails, saveToAccount: Boolean) {
        val owner = sessionStore.session.first().checkoutOwner
        checkoutStore.save(owner, details)
        if (saveToAccount && sessionStore.session.first().isLoggedIn) {
            runCatching {
                api.saveCheckoutDetails(
                    mapOf(
                        "name" to details.name.orEmpty(),
                        "phone" to details.phone.orEmpty(),
                        "address" to details.address.orEmpty(),
                    ),
                ).user?.let { sessionStore.saveProfile(it) }
            }
        }
    }

    suspend fun remoteCheckoutDetails(): SavedCheckoutDetails? {
        if (!sessionStore.session.first().isLoggedIn) return null
        return try {
            api.checkoutDetails().details
        } catch (_: Exception) {
            null
        }
    }

    suspend fun chatMessages(): ChatMessagesResponse = api.chatMessages()

    suspend fun sendChat(message: String): ChatSendResponse = api.sendChat(mapOf("message" to message))

    suspend fun cart() = api.cart()
    suspend fun addToCart(itemId: Long, quantity: Int) = api.addToCart(mapOf("item_id" to itemId.toInt(), "quantity" to quantity))
    suspend fun updateCart(lineId: Long, quantity: Int) = api.updateCart(lineId, mapOf("quantity" to quantity))
    suspend fun removeCart(lineId: Long) = api.removeCart(lineId)
    suspend fun checkout() = api.checkout()
    suspend fun paymentOptions() = api.paymentOptions()
    suspend fun placeOrder(body: Map<String, String>, receipt: File? = null, receiptMime: String? = null): PlaceOrderResponse {
        val placed = if (receipt != null) {
            val fields = body.mapValues { it.value.toRequestBody("text/plain".toMediaType()) }
            val mime = receiptMime?.ifBlank { null } ?: "image/jpeg"
            val part = MultipartBody.Part.createFormData(
                "bank_receipt",
                receipt.name,
                receipt.asRequestBody(mime.toMediaType()),
            )
            api.placeOrderWithReceipt(fields, part)
        } else {
            api.placeOrder(body)
        }
        val orderId = placed.orderId
        val guestToken = placed.guestToken
        if (placed.success && orderId != null && !guestToken.isNullOrBlank()) {
            sessionStore.saveGuestOrder(orderId, guestToken)
        }
        return placed
    }

    suspend fun orders(): OrdersResponse {
        val email = sessionStore.session.first().email
        return try {
            api.orders().also { cache.saveOrders(email, it.orders) }
        } catch (error: Exception) {
            val cached = cache.loadOrders(email)
            if (cached != null) OrdersResponse(success = true, orders = cached) else throw error
        }
    }

    suspend fun order(id: Long): OrderResponse {
        val current = sessionStore.session.first()
        if (!current.isLoggedIn) {
            return api.guestOrder(id)
        }
        val email = current.email
        return try {
            api.order(id).also { response -> response.order?.let { cache.saveOrder(email, it) } }
        } catch (error: Exception) {
            val cached = cache.loadOrder(email, id)
            if (cached != null) OrderResponse(success = true, order = cached) else throw error
        }
    }

    suspend fun androidVersion(): AppVersionResponse? {
        return try {
            api.androidVersion(System.currentTimeMillis())
        } catch (_: Exception) {
            null
        }
    }

    suspend fun savePushToken(token: String) {
        sessionStore.savePushToken(token)
        val loggedIn = sessionStore.session.first().isLoggedIn
        if (loggedIn && token.isNotBlank()) {
            api.registerDevice(mapOf("token" to token, "platform" to "android"))
        }
    }

    suspend fun syncSavedPushToken() {
        val current = sessionStore.session.first()
        if (current.isLoggedIn && current.pushToken.isNotBlank()) {
            api.registerDevice(mapOf("token" to current.pushToken, "platform" to "android"))
        }
    }

    suspend fun saveThemeMode(mode: String) = sessionStore.saveThemeMode(mode)

    suspend fun saveLanguage(language: String) = sessionStore.saveLanguage(language)

    fun isOnline(): Boolean = appContext.isStoreOnline()

    fun hasCachedHome(): Boolean = cache.loadHome() != null

    companion object {
        fun messageOf(error: Throwable): String {
            return storeErrorMessage(error, com.mdelightsingerstores.app.ui.EnglishCopy, online = true, fallback = EnglishFallback)
        }
    }
}

private const val EnglishFallback = "Could not complete that request on mdelightsingerstores.com."
