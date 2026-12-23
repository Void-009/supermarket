package com.mdelightsingerstores.admin.data

import android.content.Context
import com.google.gson.FieldNamingPolicy
import com.google.gson.GsonBuilder
import com.google.gson.JsonObject
import kotlinx.coroutines.flow.first
import okhttp3.Interceptor
import okhttp3.OkHttpClient
import retrofit2.HttpException
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.util.concurrent.TimeUnit

class AdminRepository(context: Context) {
    private val sessionStore = SessionStore(context.applicationContext)
    private val gson = GsonBuilder()
        .setFieldNamingPolicy(FieldNamingPolicy.LOWER_CASE_WITH_UNDERSCORES)
        .create()

    private val api: AdminApi = Retrofit.Builder()
        .baseUrl("https://mdelightsingerstores.com/api/v1/")
        .client(
            OkHttpClient.Builder()
                .addInterceptor(Interceptor { chain ->
                    val token = kotlinx.coroutines.runBlocking { sessionStore.session.first().token }
                    val builder = chain.request().newBuilder()
                        .header("Accept", "application/json")
                        .header("X-MDelight-App", "android-admin")
                    if (token.isNotBlank()) {
                        builder.header("Authorization", "Bearer $token")
                    }
                    chain.proceed(builder.build())
                })
                .connectTimeout(15, TimeUnit.SECONDS)
                .readTimeout(45, TimeUnit.SECONDS)
                .writeTimeout(20, TimeUnit.SECONDS)
                .build(),
        )
        .addConverterFactory(GsonConverterFactory.create(gson))
        .build()
        .create(AdminApi::class.java)

    suspend fun <T> call(block: suspend AdminApi.() -> T): T {
        return try {
            api.block()
        } catch (error: HttpException) {
            throw ApiException(errorMessage(error))
        }
    }

    private fun errorMessage(error: HttpException): String {
        val raw = error.response()?.errorBody()?.string().orEmpty()
        val parsed = runCatching { gson.fromJson(raw, JsonObject::class.java) }.getOrNull()
        val message = parsed?.str("message").orEmpty()
        if (message.contains("could not be found", ignoreCase = true)) {
            return "This page is not on the live store yet. Deploy the latest admin API, then try again."
        }
        if (message.isNotBlank()) return message
        return when (error.code()) {
            401 -> "Please sign in again."
            403 -> "You do not have permission for this action."
            404 -> "That record was not found."
            else -> "Request failed (${error.code()})."
        }
    }
}
