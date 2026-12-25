package com.mdelightsingerstores.app.ui

import android.content.Context
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.mdelightsingerstores.app.data.AppVersionResponse
import com.mdelightsingerstores.app.data.CartResponse
import com.mdelightsingerstores.app.data.ChatMessage
import com.mdelightsingerstores.app.data.CheckoutResponse
import com.mdelightsingerstores.app.data.HomeResponse
import com.mdelightsingerstores.app.data.ItemCard
import com.mdelightsingerstores.app.data.ItemDetail
import com.mdelightsingerstores.app.data.OrderDetail
import com.mdelightsingerstores.app.data.OrderSummary
import com.mdelightsingerstores.app.data.SavedCheckoutDetails
import com.mdelightsingerstores.app.data.SearchItem
import com.mdelightsingerstores.app.data.Session
import com.mdelightsingerstores.app.data.StoreRepository
import com.mdelightsingerstores.app.data.UserAccount
import com.google.firebase.messaging.FirebaseMessaging
import com.mdelightsingerstores.app.data.availableQty
import com.mdelightsingerstores.app.data.price
import com.mdelightsingerstores.app.data.storeErrorMessage
import com.mdelightsingerstores.app.update.AppUpdate
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.Job
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.stateIn
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext

class StoreViewModel(private val repo: StoreRepository) : ViewModel() {
    val session: StateFlow<Session> = repo.session.stateIn(viewModelScope, SharingStarted.Eagerly, Session())

    private val _home = MutableStateFlow<HomeResponse?>(repo.cachedHome())
    val home: StateFlow<HomeResponse?> = _home

    private val _items = MutableStateFlow<List<ItemCard>>(emptyList())
    val items: StateFlow<List<ItemCard>> = _items

    private val _itemsPage = MutableStateFlow(1)
    private val _itemsLastPage = MutableStateFlow(1)
    private val _itemsLoadingMore = MutableStateFlow(false)
    private val _itemsHasMore = MutableStateFlow(true)
    val itemsLoadingMore: StateFlow<Boolean> = _itemsLoadingMore
    val itemsHasMore: StateFlow<Boolean> = _itemsHasMore

    private val _item = MutableStateFlow<ItemDetail?>(null)
    val item: StateFlow<ItemDetail?> = _item

    private val _search = MutableStateFlow<List<SearchItem>>(emptyList())
    val search: StateFlow<List<SearchItem>> = _search

    private val _scanItem = MutableStateFlow<SearchItem?>(null)
    val scanItem: StateFlow<SearchItem?> = _scanItem

    private val _scanDetail = MutableStateFlow<ItemDetail?>(null)
    val scanDetail: StateFlow<ItemDetail?> = _scanDetail

    private val _scanDetailReady = MutableStateFlow(false)
    val scanDetailReady: StateFlow<Boolean> = _scanDetailReady

    private val _scanMiss = MutableStateFlow(false)
    val scanMiss: StateFlow<Boolean> = _scanMiss

    private val _scanCode = MutableStateFlow<String?>(null)
    val scanCode: StateFlow<String?> = _scanCode

    private val _scanQuantity = MutableStateFlow(1)
    val scanQuantity: StateFlow<Int> = _scanQuantity

    private val _cart = MutableStateFlow<CartResponse?>(null)
    val cart: StateFlow<CartResponse?> = _cart

    private val _checkout = MutableStateFlow<CheckoutResponse?>(null)
    val checkout: StateFlow<CheckoutResponse?> = _checkout

    private val _whatsappNumber = MutableStateFlow("")
    val whatsappNumber: StateFlow<String> = _whatsappNumber

    private val _orders = MutableStateFlow<List<OrderSummary>>(emptyList())
    val orders: StateFlow<List<OrderSummary>> = _orders

    private val _order = MutableStateFlow<OrderDetail?>(null)
    val order: StateFlow<OrderDetail?> = _order

    private val _justPlacedOrderId = MutableStateFlow<Long?>(null)
    val justPlacedOrderId: StateFlow<Long?> = _justPlacedOrderId

    private val _busy = MutableStateFlow(false)
    val busy: StateFlow<Boolean> = _busy

    private val _refreshing = MutableStateFlow(false)
    val refreshing: StateFlow<Boolean> = _refreshing

    private val _message = MutableStateFlow<String?>(null)
    val message: StateFlow<String?> = _message

    private val _authError = MutableStateFlow<String?>(null)
    val authError: StateFlow<String?> = _authError

    private val _needsVerification = MutableStateFlow(false)
    val needsVerification: StateFlow<Boolean> = _needsVerification

    private val _verifyEmail = MutableStateFlow("")
    val verifyEmail: StateFlow<String> = _verifyEmail

    private val _updatingLine = MutableStateFlow<Long?>(null)
    val updatingLine: StateFlow<Long?> = _updatingLine

    private val _fromCache = MutableStateFlow(false)
    val fromCache: StateFlow<Boolean> = _fromCache

    private val _update = MutableStateFlow<AppVersionResponse?>(null)
    val update: StateFlow<AppVersionResponse?> = _update

    private val _updating = MutableStateFlow(false)
    val updating: StateFlow<Boolean> = _updating

    private val _updateProgress = MutableStateFlow(0)
    val updateProgress: StateFlow<Int> = _updateProgress

    private val _updateReady = MutableStateFlow(false)
    val updateReady: StateFlow<Boolean> = _updateReady

    private val _profile = MutableStateFlow<UserAccount?>(null)
    val profile: StateFlow<UserAccount?> = _profile

    private val _savedCheckout = MutableStateFlow<SavedCheckoutDetails?>(null)
    val savedCheckout: StateFlow<SavedCheckoutDetails?> = _savedCheckout

    private val _chatMessages = MutableStateFlow<List<ChatMessage>>(emptyList())
    val chatMessages: StateFlow<List<ChatMessage>> = _chatMessages

    private val _chatOpen = MutableStateFlow(false)
    val chatOpen: StateFlow<Boolean> = _chatOpen

    private val copy: Copy get() = copyFor(session.value.language)
    private var updateJob: Job? = null
    private var downloadJob: Job? = null
    private var orderPollJob: Job? = null
    private var chatPollJob: Job? = null
    private var catalogJob: Job? = null
    private var itemsJob: Job? = null
    private var searchRefreshJob: Job? = null
    private var scanRefreshJob: Job? = null
    private var downloadedApk: java.io.File? = null
    private var installerOpened = false
    private var dismissedVersionCode = 0

    fun clearMessage() {
        _message.value = null
    }

    fun clearAuthError() {
        _authError.value = null
    }

    fun setThemeMode(mode: String) {
        viewModelScope.launch { repo.saveThemeMode(mode) }
    }

    fun setLanguage(language: String) {
        viewModelScope.launch { repo.saveLanguage(language) }
    }

    fun checkForUpdate(context: Context) {
        if (_update.value != null) return
        if (updateJob?.isActive == true) return
        updateJob = viewModelScope.launch {
            repeat(5) { attempt ->
                val remote = repo.androidVersion()
                if (remote != null && remote.versionCode > 0 && !remote.apkUrl.isNullOrBlank()) {
                    val installed = AppUpdate.installedVersionCode(context)
                    if (AppUpdate.needsUpdate(installed, remote)) {
                        val forced = AppUpdate.isForced(installed, remote)
                        if (forced || remote.versionCode != dismissedVersionCode) {
                            _update.value = remote
                            if (forced) startBackgroundDownload(context, remote.apkUrl.orEmpty())
                        }
                    }
                    return@launch
                }
                delay(1_200L * (attempt + 1))
            }
        }
    }

    private fun startBackgroundDownload(context: Context, url: String) {
        if (url.isBlank()) return
        if (_updateReady.value && downloadedApk?.exists() == true) return
        if (downloadJob?.isActive == true) return
        downloadJob = viewModelScope.launch {
            _updating.value = true
            _updateProgress.value = 0
            try {
                val apk = kotlinx.coroutines.withContext(kotlinx.coroutines.Dispatchers.IO) {
                    AppUpdate.downloadApk(context, url) { progress ->
                        _updateProgress.value = progress
                    }
                }
                downloadedApk = apk
                _updateReady.value = true
            } catch (error: Exception) {
                _message.value = error.message ?: copy.updateFailed
            } finally {
                _updating.value = false
            }
        }
    }

    fun downloadAndInstall(context: Context, onNeedPermission: () -> Unit) {
        val remote = _update.value ?: return
        val url = remote.apkUrl ?: return
        viewModelScope.launch {
            try {
                if (!AppUpdate.canInstall(context)) {
                    onNeedPermission()
                    return@launch
                }
                val existing = downloadedApk?.takeIf { it.exists() }
                val apk = existing ?: kotlinx.coroutines.withContext(kotlinx.coroutines.Dispatchers.IO) {
                    _updating.value = true
                    AppUpdate.downloadApk(context, url) { progress -> _updateProgress.value = progress }
                }
                downloadedApk = apk
                _updateReady.value = true
                installerOpened = true
                context.startActivity(AppUpdate.installIntent(context, apk))
            } catch (error: Exception) {
                _message.value = error.message ?: copy.updateFailed
            } finally {
                _updating.value = false
            }
        }
    }

    fun openInstallerIfReady(context: Context, onNeedPermission: () -> Unit) {
        val apk = downloadedApk?.takeIf { it.exists() } ?: return
        if (!_updateReady.value) return
        if (!AppUpdate.canInstall(context)) {
            onNeedPermission()
            return
        }
        if (installerOpened) return
        installerOpened = true
        context.startActivity(AppUpdate.installIntent(context, apk))
    }

    fun dismissUpdate() {
        dismissedVersionCode = _update.value?.versionCode ?: dismissedVersionCode
        _update.value = null
    }

    fun syncCatalogIfNeeded(force: Boolean = false) {
        if (!repo.isOnline()) return
        if (catalogJob?.isActive == true) return
        catalogJob = viewModelScope.launch {
            val changed = withContext(Dispatchers.IO) {
                runCatching { repo.refreshCatalog(force = force) }.getOrDefault(false)
            }
            if (changed || repo.hasCatalog()) {
                _home.value = _home.value?.let { repo.withCatalogVariations(it) }
                if (_items.value.isNotEmpty()) {
                    _items.value = _items.value.map { repo.withPicker(it) }
                }
            }
        }
    }

    fun loadHome(fromPull: Boolean = false) = launch(copy.loadStoreFailed, fromPull) {
        val online = repo.isOnline()
        _home.value = repo.home()
        _fromCache.value = !online
        if (online) syncCatalogIfNeeded(force = fromPull)
    }

    fun loadItems(category: String?, query: String?, fromPull: Boolean = false) {
        itemsJob?.cancel()
        val cleanQuery = query?.ifBlank { null }
        _items.value = emptyList()
        _itemsPage.value = 1
        _itemsLastPage.value = 1
        _itemsHasMore.value = true
        _itemsLoadingMore.value = false
        // Show the local slice immediately while the network page loads.
        val offlineSlice = repo.itemsFromCatalog(category, cleanQuery, 1)
        if (offlineSlice.isNotEmpty()) {
            _items.value = offlineSlice
            val total = repo.catalogItemCount(category, cleanQuery)
            _itemsLastPage.value = maxOf(1, (total + ITEMS_PER_PAGE - 1) / ITEMS_PER_PAGE)
            _itemsHasMore.value = 1 < _itemsLastPage.value
        }
        loadMoreItems(category, cleanQuery, firstPage = true, fromPull = fromPull)
    }

    fun loadMoreItems(category: String?, query: String?, firstPage: Boolean = false, fromPull: Boolean = false) {
        if (!firstPage && (_itemsLoadingMore.value || !_itemsHasMore.value)) return
        val page = if (firstPage) 1 else _itemsPage.value + 1
        itemsJob?.cancel()
        if (fromPull) _refreshing.value = true else if (firstPage) _busy.value = true
        itemsJob = viewModelScope.launch {
            _itemsLoadingMore.value = true
            try {
                val result = withContext(Dispatchers.IO) {
                    repo.items(category, query?.ifBlank { null }, page, ITEMS_PER_PAGE)
                }
                val isBase = firstPage || page == 1
                _items.value = if (isBase) result.items else _items.value + result.items
                _itemsPage.value = page
                val lastPage = result.pagination?.lastPage ?: page
                _itemsLastPage.value = maxOf(lastPage, page)
                _itemsHasMore.value = result.items.isNotEmpty() && page < _itemsLastPage.value
                _fromCache.value = !repo.isOnline()
            } catch (error: Exception) {
                if (!repo.isOnline()) {
                    val total = repo.catalogItemCount(category, query?.ifBlank { null })
                    _itemsLastPage.value = maxOf(1, (total + ITEMS_PER_PAGE - 1) / ITEMS_PER_PAGE)
                    _itemsHasMore.value = page < _itemsLastPage.value
                    _fromCache.value = true
                } else if (_items.value.isEmpty()) {
                    _message.value = storeErrorMessage(error, copy, true, copy.loadProductsFailed)
                } else {
                    _itemsHasMore.value = false
                }
            } finally {
                _itemsLoadingMore.value = false
                _refreshing.value = false
                _busy.value = false
            }
        }
    }

    fun loadItem(id: Long) = launch(copy.loadProductFailed) {
        _item.value = null
        _item.value = repo.item(id).item
        _fromCache.value = !repo.isOnline()
    }

    fun search(query: String, by: String? = null) {
        val cached = if (by.isNullOrBlank()) repo.cachedSearch(query) else repo.cachedScan(query)?.first?.let { listOf(it) }.orEmpty()
        if (cached.isNotEmpty()) {
            _search.value = cached
        }
        searchRefreshJob?.cancel()
        if (!repo.isOnline() || repo.hasCatalog()) {
            if (cached.isNotEmpty()) {
                searchRefreshJob = viewModelScope.launch {
                    val fresh = repo.refreshSearch(query, by)
                    if (fresh.isNotEmpty()) _search.value = fresh
                }
                return
            }
        }
        searchRefreshJob = viewModelScope.launch {
            try {
                _search.value = repo.search(query, by).items
            } catch (error: Exception) {
                if (_search.value.isEmpty()) {
                    _message.value = storeErrorMessage(error, copy, repo.isOnline(), copy.searchFailed)
                }
            }
        }
    }

    /** Purely local suggestions: instant on every keystroke, zero network traffic. */
    fun suggest(query: String) {
        _search.value = repo.cachedSearch(query)
    }

    fun clearSearch() {
        searchRefreshJob?.cancel()
        _search.value = emptyList()
    }

    fun scanBarcode(code: String) {
        val trimmed = code.trim()
        _scanCode.value = trimmed
        val local = repo.cachedScan(trimmed)
        _scanItem.value = local?.first
        _scanDetail.value = null
        _scanDetailReady.value = false
        _scanQuantity.value = local?.second ?: 1
        _scanMiss.value = local == null
        if (local == null && !repo.isOnline()) _message.value = copy.noScanMatch
        scanRefreshJob?.cancel()
        // Load full detail (variations/pricing) for the resolved item.
        if (local?.first != null) {
            val options = repo.pickerVariations(local.first.id)
            if (options.size > 1) {
                _scanDetail.value = ItemDetail(
                    id = local.first.id,
                    name = local.first.name,
                    displayName = local.first.displayName,
                    imageUrl = local.first.imageUrl,
                    sellingPrice = local.first.sellingPrice,
                    effectivePrice = local.first.price(),
                    stockStatus = local.first.stockStatus,
                    quantity = local.first.availableQty(),
                    effectiveQuantity = local.first.availableQty(),
                    variations = options,
                )
                _scanDetailReady.value = true
            }
            loadScanDetail(local.first.id, trimmed)
        } else {
            _scanDetailReady.value = true
        }
        if (!repo.isOnline()) return
        scanRefreshJob = viewModelScope.launch {
            val fresh = withContext(Dispatchers.IO) {
                if (local != null) repo.refreshCatalogItem(trimmed) else repo.search(trimmed, "barcode").items.firstOrNull()
            }
            // Only update if the user is still looking at the same scanned code.
            if (_scanCode.value == trimmed) {
                if (fresh != null) {
                    _scanItem.value = fresh
                    _scanMiss.value = false
                    loadScanDetail(fresh.id, trimmed)
                } else if (local == null) {
                    _scanMiss.value = true
                    _scanDetailReady.value = true
                    _message.value = copy.noScanMatch
                }
            }
        }
    }

    private fun loadScanDetail(itemId: Long, forCode: String) {
        viewModelScope.launch {
            val detail = withContext(Dispatchers.IO) { runCatching { repo.item(itemId).item }.getOrNull() }
            if (_scanCode.value == forCode) {
                _scanDetail.value = detail
                _scanDetailReady.value = true
            }
        }
    }

    fun clearScan() {
        scanRefreshJob?.cancel()
        _scanItem.value = null
        _scanDetail.value = null
        _scanDetailReady.value = false
        _scanMiss.value = false
        _scanCode.value = null
        _scanQuantity.value = 1
    }

    fun login(email: String, password: String, onDone: () -> Unit) = launch(copy.signInFailed) {
        _authError.value = null
        _needsVerification.value = false
        val response = repo.login(email, password)
        if (!response.success) {
            val text = response.message ?: copy.signInFailed
            _authError.value = text
            _message.value = text
            if (response.requiresEmailVerification) {
                _needsVerification.value = true
                _verifyEmail.value = response.email ?: email.trim()
            }
            return@launch
        }
        repo.syncSavedPushToken()
        FirebaseMessaging.getInstance().token.addOnSuccessListener { token ->
            registerPush(token)
        }
        refreshProfile()
        refreshCart()
        onDone()
    }

    fun register(name: String, email: String, password: String, phone: String, confirmation: String, onDone: () -> Unit) = launch(copy.registerFailed) {
        _authError.value = null
        if (password != confirmation) {
            _authError.value = copy.passwordMismatch
            return@launch
        }
        val response = repo.register(name, email, password, phone, confirmation)
        val text = response.message ?: copy.verifyEmailHint
        _message.value = text
        if (response.success) {
            _verifyEmail.value = email.trim()
            _needsVerification.value = true
            onDone()
        } else {
            _authError.value = text
        }
    }

    fun resendVerification(email: String = _verifyEmail.value) = launch(copy.resendFailed) {
        val target = email.trim()
        if (target.isBlank()) {
            _authError.value = copy.email
            return@launch
        }
        val response = repo.resendVerification(target)
        val text = response.message ?: copy.resendSent
        _message.value = text
        if (!response.success) {
            _authError.value = text
        }
    }

    fun logout() = launch(copy.signOutFailed) {
        repo.logout()
        _cart.value = null
        _orders.value = emptyList()
        _profile.value = null
        _chatMessages.value = emptyList()
        _chatOpen.value = false
    }

    fun refreshProfile() {
        viewModelScope.launch {
            if (!session.value.isLoggedIn) return@launch
            try {
                _profile.value = repo.refreshProfile()
            } catch (_: Exception) {
            }
        }
    }

    fun saveProfile(name: String, phone: String, address: String, onDone: () -> Unit = {}) = launch(copy.profileFailed) {
        val response = repo.updateProfile(name, phone, address)
        if (response.success) {
            _profile.value = response.user
            _message.value = copy.profileSaved
            onDone()
        } else {
            _message.value = response.message ?: copy.profileFailed
        }
    }

    fun uploadProfileImage(file: java.io.File, mime: String) = launch(copy.profileImageFailed) {
        val response = repo.uploadProfileImage(file, mime)
        if (response.success) {
            _profile.value = response.user
            _message.value = copy.profileSaved
        } else {
            _message.value = response.message ?: copy.profileImageFailed
        }
    }

    fun changePassword(current: String, next: String, confirmation: String, onDone: () -> Unit = {}) = launch(copy.passwordFailed) {
        if (next != confirmation) {
            _message.value = copy.passwordMismatch
            return@launch
        }
        val response = repo.changePassword(current, next, confirmation)
        _message.value = response.message ?: if (response.success == true) copy.passwordSaved else copy.passwordFailed
        if (response.success == true) onDone()
    }

    fun loadSavedCheckout() {
        viewModelScope.launch {
            val local = repo.loadSavedCheckout(session.value.checkoutOwner)
            val remote = repo.remoteCheckoutDetails()
            _savedCheckout.value = SavedCheckoutDetails(
                name = local?.name ?: remote?.name ?: session.value.name,
                phone = local?.phone ?: remote?.phone ?: session.value.phone,
                email = local?.email ?: remote?.email ?: session.value.email,
                address = local?.address ?: remote?.address ?: session.value.address,
                deliveryMethod = local?.deliveryMethod,
                deliveryLocationId = local?.deliveryLocationId,
                notes = local?.notes,
            )
        }
    }

    fun persistCheckout(details: SavedCheckoutDetails, saveToAccount: Boolean) {
        viewModelScope.launch {
            repo.persistCheckout(details, saveToAccount)
            _savedCheckout.value = details
        }
    }

    fun setChatOpen(open: Boolean) {
        _chatOpen.value = open
        if (open) startChatPoll() else chatPollJob?.cancel()
    }

    fun startChatPoll() {
        chatPollJob?.cancel()
        chatPollJob = viewModelScope.launch {
            while (_chatOpen.value) {
                try {
                    _chatMessages.value = repo.chatMessages().messages
                } catch (_: Exception) {
                }
                delay(4_000)
            }
        }
    }

    fun sendChat(text: String) {
        val message = text.trim()
        if (message.isBlank()) return
        viewModelScope.launch {
            try {
                repo.sendChat(message)
                _chatMessages.value = repo.chatMessages().messages
            } catch (error: Exception) {
                _message.value = storeErrorMessage(error, copy, repo.isOnline(), copy.chatFailed)
            }
        }
    }

    fun refreshCart(silent: Boolean = false) {
        viewModelScope.launch {
            if (!silent) _busy.value = true
            try {
                _cart.value = repo.cart()
            } catch (error: Exception) {
                if (!silent) {
                    _message.value = storeErrorMessage(error, copy, repo.isOnline(), copy.loadCartFailed)
                }
            } finally {
                if (!silent) _busy.value = false
            }
        }
    }

    fun addToCart(itemId: Long, quantity: Int = 1, onDone: (() -> Unit)? = null) {
        launch(copy.addFailed) {
            repo.addToCart(itemId, quantity.coerceAtLeast(1))
            _cart.value = repo.cart()
            _message.value = copy.addedToCart
            onDone?.invoke()
        }
    }

    fun updateQuantity(lineId: Long, quantity: Int) {
        val current = _cart.value ?: return
        if (quantity < 1) {
            removeLine(lineId)
            return
        }
        val previous = current
        val nextItems = current.items.map { line ->
            if (line.id == lineId) {
                val qty = quantity.coerceAtMost(line.max ?: quantity)
                line.copy(quantity = qty, subtotal = line.price * qty)
            } else {
                line
            }
        }
        _cart.value = current.copy(
            items = nextItems,
            count = nextItems.sumOf { it.quantity },
            subtotal = nextItems.sumOf { it.subtotal },
        )
        viewModelScope.launch {
            _updatingLine.value = lineId
            try {
                repo.updateCart(lineId, nextItems.first { it.id == lineId }.quantity)
                _cart.value = repo.cart()
            } catch (error: Exception) {
                _cart.value = previous
                _message.value = storeErrorMessage(error, copy, repo.isOnline(), copy.updateCartFailed)
            } finally {
                _updatingLine.value = null
            }
        }
    }

    fun removeLine(lineId: Long) {
        val current = _cart.value ?: return
        val previous = current
        val nextItems = current.items.filterNot { it.id == lineId }
        _cart.value = current.copy(
            items = nextItems,
            count = nextItems.sumOf { it.quantity },
            subtotal = nextItems.sumOf { it.subtotal },
        )
        viewModelScope.launch {
            _updatingLine.value = lineId
            try {
                repo.removeCart(lineId)
                _cart.value = repo.cart()
            } catch (error: Exception) {
                _cart.value = previous
                _message.value = storeErrorMessage(error, copy, repo.isOnline(), copy.updateCartFailed)
            } finally {
                _updatingLine.value = null
            }
        }
    }

    fun loadCheckout() = launch(copy.checkoutFailed) {
        _checkout.value = repo.checkout()
        rememberWhatsapp(_checkout.value?.paymentSettings?.whatsappNumber)
        if (_whatsappNumber.value.isBlank()) {
            _checkout.value?.deliverySettings?.contactWhatsapps?.firstOrNull()?.let { rememberWhatsapp(it) }
        }
    }

    fun loadWhatsapp() {
        viewModelScope.launch {
            try {
                val options = repo.paymentOptions()
                rememberWhatsapp(options.paymentSettings?.whatsappNumber)
            } catch (_: Exception) {
            }
        }
    }

    private fun rememberWhatsapp(raw: String?) {
        val digits = raw.orEmpty().filter { it.isDigit() }
        if (digits.isNotBlank()) _whatsappNumber.value = digits
    }

    fun placeOrder(
        name: String,
        phone: String,
        email: String,
        method: String,
        address: String,
        locationId: String,
        payment: String,
        notes: String,
        saveDetails: Boolean = true,
        receipt: java.io.File? = null,
        receiptMime: String? = null,
        onDone: (Long) -> Unit,
    ) = launch(copy.placeOrderFailed) {
        val body = mutableMapOf(
            "customer_name" to name,
            "customer_phone" to phone,
            "delivery_method" to method,
            "payment_method" to payment,
        )
        if (email.isNotBlank()) body["customer_email"] = email
        if (session.value.isLoggedIn) body["save_account_details"] = if (saveDetails) "1" else "0"
        if (address.isNotBlank()) body["delivery_address"] = address
        if (locationId.isNotBlank()) body["delivery_location_id"] = locationId
        if (notes.isNotBlank()) body["notes"] = notes
        val placed = repo.placeOrder(body, receipt, receiptMime)
        if (!placed.success || placed.orderId == null) {
            _message.value = placed.message ?: copy.placeOrderFailed
            return@launch
        }
        _cart.value = repo.cart()
        _justPlacedOrderId.value = placed.orderId
        persistCheckout(
            SavedCheckoutDetails(
                name = name,
                phone = phone,
                email = email,
                address = address,
                deliveryMethod = method,
                deliveryLocationId = locationId,
                notes = notes,
            ),
            saveDetails,
        )
        onDone(placed.orderId)
    }

    fun loadOrders(silent: Boolean = false) {
        if (silent) {
            viewModelScope.launch {
                try {
                    _orders.value = repo.orders().orders
                } catch (_: Exception) {
                }
            }
            return
        }
        launch(copy.loadOrdersFailed) {
            _orders.value = repo.orders().orders
            _fromCache.value = !repo.isOnline()
        }
    }

    fun loadOrder(id: Long) = launch(copy.loadOrderFailed) {
        _order.value = repo.order(id).order
        _fromCache.value = !repo.isOnline()
    }

    fun startOrderPoll(id: Long) {
        orderPollJob?.cancel()
        orderPollJob = viewModelScope.launch {
            while (true) {
                delay(8_000)
                try {
                    val latest = repo.order(id).order
                    if (latest != null) _order.value = latest
                } catch (_: Exception) {
                }
            }
        }
    }

    fun stopOrderPoll() {
        orderPollJob?.cancel()
        orderPollJob = null
    }

    fun registerPush(token: String, announce: Boolean = false) {
        viewModelScope.launch {
            try {
                repo.savePushToken(token)
                if (announce && session.value.isLoggedIn) {
                    _message.value = copy.notificationsOn
                }
            } catch (error: Exception) {
                if (announce) {
                    _message.value = storeErrorMessage(error, copy, repo.isOnline(), copy.notificationsFailed)
                }
            }
        }
    }

    private fun launch(fallback: String, fromPull: Boolean = false, block: suspend () -> Unit) {
        viewModelScope.launch {
            if (fromPull) _refreshing.value = true else _busy.value = true
            try {
                block()
            } catch (error: Exception) {
                val text = storeErrorMessage(error, copy, repo.isOnline(), fallback)
                _message.value = text
                if (fallback == copy.signInFailed || fallback == copy.registerFailed) {
                    _authError.value = text
                }
                if (!repo.isOnline() && repo.hasCachedHome()) {
                    _fromCache.value = true
                }
            } finally {
                _busy.value = false
                _refreshing.value = false
            }
        }
    }

    class Factory(private val repo: StoreRepository) : ViewModelProvider.Factory {
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            @Suppress("UNCHECKED_CAST")
            return StoreViewModel(repo) as T
        }
    }
}

fun suggestionMode(query: String): String? {
    val trimmed = query.trim()
    if (trimmed.matches(Regex("^\\d{12,}$"))) return "barcode"
    return null
}

fun shouldSuggest(query: String): Boolean {
    val trimmed = query.trim()
    if (trimmed.length >= 2) return true
    if (trimmed.matches(Regex("^\\d{3,}$"))) return true
    return false
}

private const val ITEMS_PER_PAGE = 24
