package com.mdelightsingerstores.admin.data

import android.content.Context
import com.google.gson.FieldNamingPolicy
import com.google.gson.GsonBuilder
import kotlinx.coroutines.flow.first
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

    private val authInterceptor = Interceptor { chain ->
        val current = kotlinx.coroutines.runBlocking {
            sessionStore.ensureGuestCartToken()
            sessionStore.session.first()
        }
        val builder = chain.request().newBuilder()
            .header("Accept", "application/json")
            .header("X-MDelight-App", "android-admin")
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
            merged
        } catch (error: Exception) {
            cache.loadHome() ?: throw error
        }
    }

    fun cachedHome(): HomeResponse? = cache.loadHome()

    suspend fun refreshCatalog() {
        val stamp = catalogStamp()
        val revision = stamp.revision.orEmpty()
        if (revision.isNotBlank() && revision == cache.catalogRevision() && cache.loadCatalog().isNotEmpty()) {
            return
        }
        val rows = mutableListOf<CatalogRow>()
        val pages = stamp.pages.coerceAtLeast(1)
        for (page in 1..pages) {
            val snapshot = catalogPage(page)
            snapshot.items.forEach { row -> rows.add(row.toCatalogRow()) }
        }
        if (revision.isNotBlank()) {
            cache.saveCatalog(revision, rows)
        }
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

    fun cachedSearch(query: String): List<SearchItem> = cache.searchCatalog(query)

    suspend fun items(category: String?, search: String?, page: Int): ItemsResponse {
        val key = listOf(category.orEmpty(), search.orEmpty(), page.toString()).joinToString("|")
        return try {
            api.items(category, search, page).also { cache.saveItems(key, it.items) }
        } catch (error: Exception) {
            val cached = cache.loadItems(key) ?: cache.loadItems("||1")
            if (cached != null) ItemsResponse(success = true, items = cached) else throw error
        }
    }

    suspend fun item(id: Long): ItemResponse {
        return try {
            api.item(id).also { response -> response.item?.let { cache.saveItem(it) } }
        } catch (error: Exception) {
            val cached = cache.loadItem(id)
            if (cached != null) ItemResponse(success = true, item = cached) else throw error
        }
    }

    suspend fun search(query: String, by: String?): SearchResponse {
        val textSearch = by.isNullOrBlank()
        return try {
            val remote = api.search(query, by, if (textSearch) null else 1)
            if (remote.items.isNotEmpty()) {
                cache.saveSearchHits(query, remote.items)
            }
            remote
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
        val catalog = cache.searchCatalog(query)
        if (catalog.isNotEmpty()) return catalog
        return cache.loadSearchHits(query)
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
        return adminLogin(email, password)
    }

    suspend fun adminLogin(email: String, password: String): AuthResponse {
        val body = mapOf("email" to email.trim().lowercase(), "password" to password)
        val response = try {
            api.adminLogin(body)
        } catch (error: HttpException) {
            if (error.code() == 404) {
                try {
                    api.login(body)
                } catch (fallback: HttpException) {
                    parseAuthError(fallback) ?: throw fallback
                }
            } else {
                parseAuthError(error) ?: throw error
            }
        }

        if (response.success && !response.token.isNullOrBlank()) {
            if (response.user?.isStaff != true) {
                sessionStore.saveAuth(response.token, response.user)
                logout()
                return AuthResponse(
                    success = false,
                    message = "This app is for staff accounts only.",
                )
            }
            sessionStore.saveAuth(response.token, response.user)
            response.user?.let { cache.saveProfile(it) }
        }
        return response
    }

    suspend fun requireStaffSession(): UserAccount {
        val me = api.me().user ?: throw ApiException("Please sign in with a staff account.")
        if (!me.isStaff) {
            logout()
            throw ApiException("This app is for staff accounts only.")
        }
        cache.saveProfile(me)
        sessionStore.saveProfile(me)
        return me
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
                )
            }
            runCatching {
                api.updateProfile(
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
            return storeErrorMessage(error, com.mdelightsingerstores.admin.ui.EnglishCopy, online = true, fallback = EnglishFallback)
        }
    }
}

private const val EnglishFallback = "Could not complete that request on mdelightsingerstores.com."
