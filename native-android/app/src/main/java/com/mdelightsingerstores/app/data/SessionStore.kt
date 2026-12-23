package com.mdelightsingerstores.app.data

import android.content.Context
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.flow.map
import java.util.UUID

private val Context.sessionDataStore by preferencesDataStore("mdelight_session")

data class GuestOrderRef(
    val orderId: Long,
    val token: String,
)

data class Session(
    val token: String = "",
    val name: String = "",
    val email: String = "",
    val pushToken: String = "",
    val themeMode: String = "system",
    val language: String = "en",
    val guestCartToken: String = "",
    val guestOrders: List<GuestOrderRef> = emptyList(),
) {
    val isLoggedIn: Boolean get() = token.isNotBlank()
    val lastGuestOrder: GuestOrderRef? get() = guestOrders.lastOrNull()
}

class SessionStore(private val context: Context) {
    private val tokenKey = stringPreferencesKey("token")
    private val nameKey = stringPreferencesKey("name")
    private val emailKey = stringPreferencesKey("email")
    private val pushKey = stringPreferencesKey("push_token")
    private val themeKey = stringPreferencesKey("theme_mode")
    private val languageKey = stringPreferencesKey("language")
    private val guestCartKey = stringPreferencesKey("guest_cart")
    private val guestOrdersKey = stringPreferencesKey("guest_orders")

    val session: Flow<Session> = context.sessionDataStore.data.map { prefs ->
        Session(
            token = prefs[tokenKey].orEmpty(),
            name = prefs[nameKey].orEmpty(),
            email = prefs[emailKey].orEmpty(),
            pushToken = prefs[pushKey].orEmpty(),
            themeMode = prefs[themeKey].orEmpty().ifBlank { "system" },
            language = prefs[languageKey].orEmpty().ifBlank { "en" },
            guestCartToken = prefs[guestCartKey].orEmpty(),
            guestOrders = parseGuestOrders(prefs[guestOrdersKey].orEmpty()),
        )
    }

    suspend fun ensureGuestCartToken(): String {
        val existing = session.first().guestCartToken
        if (existing.length >= 16) return existing
        val created = UUID.randomUUID().toString().replace("-", "")
        context.sessionDataStore.edit { prefs ->
            prefs[guestCartKey] = created
        }
        return created
    }

    suspend fun saveGuestOrder(orderId: Long, token: String) {
        if (orderId <= 0 || token.isBlank()) return
        context.sessionDataStore.edit { prefs ->
            val current = parseGuestOrders(prefs[guestOrdersKey].orEmpty())
                .filterNot { it.orderId == orderId }
            val next = (current + GuestOrderRef(orderId, token)).takeLast(8)
            prefs[guestOrdersKey] = next.joinToString(",") { "${it.orderId}:${it.token}" }
        }
    }

    fun guestOrderToken(orderId: Long, session: Session): String? {
        return session.guestOrders.firstOrNull { it.orderId == orderId }?.token
    }

    suspend fun saveAuth(token: String, user: UserAccount?) {
        context.sessionDataStore.edit { prefs ->
            prefs[tokenKey] = token
            prefs[nameKey] = user?.name.orEmpty()
            prefs[emailKey] = user?.email.orEmpty()
        }
    }

    suspend fun savePushToken(token: String) {
        context.sessionDataStore.edit { prefs ->
            prefs[pushKey] = token
        }
    }

    suspend fun saveThemeMode(mode: String) {
        context.sessionDataStore.edit { prefs ->
            prefs[themeKey] = mode
        }
    }

    suspend fun saveLanguage(language: String) {
        context.sessionDataStore.edit { prefs ->
            prefs[languageKey] = language
        }
    }

    suspend fun clearAuth() {
        context.sessionDataStore.edit { prefs ->
            prefs.remove(tokenKey)
            prefs.remove(nameKey)
            prefs.remove(emailKey)
        }
    }

    private fun parseGuestOrders(raw: String): List<GuestOrderRef> {
        if (raw.isBlank()) return emptyList()
        return raw.split(',').mapNotNull { part ->
            val bits = part.split(':', limit = 2)
            val id = bits.getOrNull(0)?.toLongOrNull() ?: return@mapNotNull null
            val token = bits.getOrNull(1).orEmpty()
            if (id <= 0 || token.isBlank()) null else GuestOrderRef(id, token)
        }
    }
}
