package com.mdelightsingerstores.admin.ui

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.google.gson.JsonObject
import com.mdelightsingerstores.admin.data.AdminApi
import com.mdelightsingerstores.admin.data.AdminRepository
import com.mdelightsingerstores.admin.data.StoreRepository
import com.mdelightsingerstores.admin.data.UserAccount
import com.mdelightsingerstores.admin.data.str
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.launch

class AdminViewModel(
    private val store: StoreRepository,
    private val admin: AdminRepository,
) : ViewModel() {
    private val _ready = MutableStateFlow(false)
    val ready: StateFlow<Boolean> = _ready
    private val _staff = MutableStateFlow<UserAccount?>(null)
    val staff: StateFlow<UserAccount?> = _staff
    private val _gateError = MutableStateFlow<String?>(null)
    val gateError: StateFlow<String?> = _gateError
    private val _busy = MutableStateFlow(false)
    val busy: StateFlow<Boolean> = _busy
    private val _message = MutableStateFlow<String?>(null)
    val message: StateFlow<String?> = _message
    private val _payload = MutableStateFlow<JsonObject?>(null)
    val payload: StateFlow<JsonObject?> = _payload
    private val _payloadKey = MutableStateFlow("")
    val payloadKey: StateFlow<String> = _payloadKey
    private val _pageError = MutableStateFlow<String?>(null)
    val pageError: StateFlow<String?> = _pageError
    private val _detail = MutableStateFlow<JsonObject?>(null)
    val detail: StateFlow<JsonObject?> = _detail
    private val _detailError = MutableStateFlow<String?>(null)
    val detailError: StateFlow<String?> = _detailError

    init {
        restore()
    }

    fun restore() {
        viewModelScope.launch {
            _busy.value = true
            try {
                val profile = runCatching { store.requireStaffSession() }.getOrNull()
                _staff.value = profile
                if (profile != null) {
                    runCatching { store.syncSavedPushToken() }
                }
            } catch (_: Exception) {
                _staff.value = null
            } finally {
                _busy.value = false
                _ready.value = true
            }
        }
    }

    fun login(email: String, password: String) {
        viewModelScope.launch {
            _gateError.value = null
            if (email.isBlank() || password.isBlank()) {
                _gateError.value = "Enter your staff email and password."
                return@launch
            }
            _busy.value = true
            try {
                val response = store.adminLogin(email, password)
                if (!response.success) {
                    _gateError.value = response.message ?: "Sign in failed."
                    _staff.value = null
                    return@launch
                }
                _staff.value = store.requireStaffSession()
                runCatching { store.syncSavedPushToken() }
            } catch (error: Exception) {
                _gateError.value = error.message ?: "Sign in failed."
                _staff.value = null
            } finally {
                _busy.value = false
            }
        }
    }

    fun logout() {
        viewModelScope.launch {
            store.logout()
            _staff.value = null
            _payload.value = null
            _detail.value = null
            _pageError.value = null
            _detailError.value = null
        }
    }

    fun clearMessage() {
        _message.value = null
    }

    fun load(key: String, append: Boolean = false, block: suspend AdminApi.() -> JsonObject) {
        viewModelScope.launch {
            _busy.value = true
            if (!append) {
                _pageError.value = null
                if (_payloadKey.value != key) {
                    _payload.value = null
                }
            }
            try {
                val result = admin.call(block)
                _payload.value = if (append) mergePages(_payload.value, result) else result
                _payloadKey.value = key
                _pageError.value = null
            } catch (error: Exception) {
                _pageError.value = error.message ?: "Could not load this page."
                _message.value = _pageError.value
            } finally {
                _busy.value = false
            }
        }
    }

    fun loadDetail(block: suspend AdminApi.() -> JsonObject) {
        viewModelScope.launch {
            _busy.value = true
            _detailError.value = null
            try {
                _detail.value = admin.call(block)
            } catch (error: Exception) {
                _detailError.value = error.message ?: "Could not load details."
                _message.value = _detailError.value
            } finally {
                _busy.value = false
            }
        }
    }

    fun act(success: String? = null, reload: (suspend () -> Unit)? = null, block: suspend AdminApi.() -> JsonObject) {
        viewModelScope.launch {
            _busy.value = true
            try {
                val result = admin.call(block)
                _message.value = result.str("message").ifBlank { success ?: "Saved." }
                reload?.invoke()
            } catch (error: Exception) {
                _message.value = error.message ?: "Action failed."
            } finally {
                _busy.value = false
            }
        }
    }

    private fun mergePages(current: JsonObject?, next: JsonObject): JsonObject {
        if (current == null) return next
        val merged = next.deepCopy()
        listOf("orders", "items", "categories", "customers", "users", "complaints", "campaigns", "logs", "chats").forEach { key ->
            val first = current.get(key)
            val second = next.get(key)
            if (first != null && first.isJsonArray && second != null && second.isJsonArray) {
                val combined = first.asJsonArray.deepCopy()
                second.asJsonArray.forEach { combined.add(it) }
                merged.add(key, combined)
            }
        }
        return merged
    }

    companion object {
        fun factory(store: StoreRepository, admin: AdminRepository) = object : ViewModelProvider.Factory {
            @Suppress("UNCHECKED_CAST")
            override fun <T : ViewModel> create(modelClass: Class<T>): T {
                return AdminViewModel(store, admin) as T
            }
        }
    }
}
