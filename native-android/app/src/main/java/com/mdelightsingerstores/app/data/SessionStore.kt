package com.mdelightsingerstores.app.data

import android.content.Context
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.map

private val Context.sessionDataStore by preferencesDataStore("mdelight_session")

data class Session(
    val token: String = "",
    val name: String = "",
    val email: String = "",
    val pushToken: String = "",
    val themeMode: String = "system",
    val language: String = "en",
) {
    val isLoggedIn: Boolean get() = token.isNotBlank()
}

class SessionStore(private val context: Context) {
    private val tokenKey = stringPreferencesKey("token")
    private val nameKey = stringPreferencesKey("name")
    private val emailKey = stringPreferencesKey("email")
    private val pushKey = stringPreferencesKey("push_token")
    private val themeKey = stringPreferencesKey("theme_mode")
    private val languageKey = stringPreferencesKey("language")

    val session: Flow<Session> = context.sessionDataStore.data.map { prefs ->
        Session(
            token = prefs[tokenKey].orEmpty(),
            name = prefs[nameKey].orEmpty(),
            email = prefs[emailKey].orEmpty(),
            pushToken = prefs[pushKey].orEmpty(),
            themeMode = prefs[themeKey].orEmpty().ifBlank { "system" },
            language = prefs[languageKey].orEmpty().ifBlank { "en" },
        )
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
}
