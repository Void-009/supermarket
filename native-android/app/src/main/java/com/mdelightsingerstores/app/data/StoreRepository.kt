package com.mdelightsingerstores.app.data

import android.content.Context
import com.google.gson.FieldNamingPolicy
import com.google.gson.GsonBuilder
import kotlinx.coroutines.flow.first
import okhttp3.Interceptor
import okhttp3.OkHttpClient
import retrofit2.HttpException
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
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

    private val authInterceptor = Interceptor { chain ->
        val token = kotlinx.coroutines.runBlocking { sessionStore.session.first().token }
        val builder = chain.request().newBuilder()
            .header("Accept", "application/json")
            .header("X-MDelight-App", "android")
        if (token.isNotBlank()) {
            builder.header("Authorization", "Bearer $token")
        }
        chain.proceed(builder.build())
    }

    private val api: StoreApi = Retrofit.Builder()
        .baseUrl("https://mdelightsingerstores.com/api/v1/")
        .client(
            OkHttpClient.Builder()
                .addInterceptor(authInterceptor)
                .connectTimeout(15, TimeUnit.SECONDS)
                .readTimeout(20, TimeUnit.SECONDS)
                .writeTimeout(20, TimeUnit.SECONDS)
                .build(),
        )
        .addConverterFactory(GsonConverterFactory.create(gson))
        .build()
        .create(StoreApi::class.java)

    suspend fun home(): HomeResponse {
        return try {
            api.home().also { cache.saveHome(it) }
        } catch (error: Exception) {
            cache.loadHome() ?: throw error
        }
    }

    fun cachedHome(): HomeResponse? = cache.loadHome()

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
        return try {
            api.search(query, by, if (by == null) 12 else 5)
        } catch (error: HttpException) {
            if (error.code() != 404) throw error
            fallbackSearch(query, by)
        }
    }

    private suspend fun fallbackSearch(query: String, by: String?): SearchResponse {
        val url = buildString {
            append("https://mdelightsingerstores.com/api/search?q=")
            append(java.net.URLEncoder.encode(query, Charsets.UTF_8.name()))
            if (!by.isNullOrBlank()) append("&by=").append(by)
            append("&limit=").append(if (by == null) 12 else 5)
        }
        return api.searchAbsolute(url)
    }

    suspend fun login(email: String, password: String): AuthResponse {
        val response = api.login(mapOf("email" to email.trim().lowercase(), "password" to password))
        if (response.success && !response.token.isNullOrBlank()) {
            sessionStore.saveAuth(response.token, response.user)
            response.user?.let { cache.saveProfile(it) }
        }
        return response
    }

    suspend fun register(name: String, email: String, password: String, phone: String): AuthResponse {
        return api.register(
            mapOf(
                "name" to name.trim(),
                "email" to email.trim().lowercase(),
                "password" to password,
                "password_confirmation" to password,
                "phone" to phone.trim(),
            )
        )
    }

    suspend fun logout() {
        val email = sessionStore.session.first().email
        try {
            api.logout()
        } catch (_: Exception) {
        }
        sessionStore.clearAuth()
        if (email.isNotBlank()) cache.clearUser(email)
    }

    suspend fun cart() = api.cart()
    suspend fun addToCart(itemId: Long, quantity: Int) = api.addToCart(mapOf("item_id" to itemId.toInt(), "quantity" to quantity))
    suspend fun updateCart(lineId: Long, quantity: Int) = api.updateCart(lineId, mapOf("quantity" to quantity))
    suspend fun removeCart(lineId: Long) = api.removeCart(lineId)
    suspend fun checkout() = api.checkout()
    suspend fun placeOrder(body: Map<String, String>) = api.placeOrder(body)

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
        val email = sessionStore.session.first().email
        return try {
            api.order(id).also { response -> response.order?.let { cache.saveOrder(email, it) } }
        } catch (error: Exception) {
            val cached = cache.loadOrder(email, id)
            if (cached != null) OrderResponse(success = true, order = cached) else throw error
        }
    }

    suspend fun androidVersion(): AppVersionResponse? {
        return try {
            api.androidVersion()
        } catch (error: HttpException) {
            if (error.code() == 404) null else throw error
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
