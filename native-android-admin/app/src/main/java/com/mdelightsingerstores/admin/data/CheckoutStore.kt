package com.mdelightsingerstores.admin.data

import android.content.Context
import androidx.security.crypto.EncryptedSharedPreferences
import androidx.security.crypto.MasterKey
import com.google.gson.Gson

class CheckoutStore(context: Context, private val gson: Gson) {
    private val prefs = runCatching {
        EncryptedSharedPreferences.create(
            context.applicationContext,
            "mdelight_checkout",
            MasterKey.Builder(context.applicationContext)
                .setKeyScheme(MasterKey.KeyScheme.AES256_GCM)
                .build(),
            EncryptedSharedPreferences.PrefKeyEncryptionScheme.AES256_SIV,
            EncryptedSharedPreferences.PrefValueEncryptionScheme.AES256_GCM,
        )
    }.getOrElse {
        context.applicationContext.getSharedPreferences("mdelight_checkout_fallback", Context.MODE_PRIVATE)
    }

    fun load(owner: String): SavedCheckoutDetails? {
        val raw = prefs.getString(key(owner), null) ?: return null
        return runCatching { gson.fromJson(raw, SavedCheckoutDetails::class.java) }.getOrNull()
    }

    fun save(owner: String, details: SavedCheckoutDetails) {
        prefs.edit().putString(key(owner), gson.toJson(details)).apply()
    }

    fun clear(owner: String) {
        prefs.edit().remove(key(owner)).apply()
    }

    private fun key(owner: String): String {
        val safe = owner.trim().lowercase().ifBlank { "guest" }
        return "checkout_$safe"
    }
}
