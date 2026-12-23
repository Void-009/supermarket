package com.mdelightsingerstores.admin.data

import okhttp3.MultipartBody
import okhttp3.RequestBody
import retrofit2.Response
import retrofit2.http.Body
import retrofit2.http.DELETE
import retrofit2.http.GET
import retrofit2.http.Multipart
import retrofit2.http.PATCH
import retrofit2.http.POST
import retrofit2.http.PUT
import retrofit2.http.Part
import retrofit2.http.PartMap
import retrofit2.http.Query
import retrofit2.http.Url

interface StoreApi {
    @GET("home")
    suspend fun home(): HomeResponse

    @retrofit2.http.Headers("Cache-Control: no-cache", "Pragma: no-cache")
    @GET("app/android")
    suspend fun androidVersion(@Query("_") stamp: Long): AppVersionResponse

    @GET("categories")
    suspend fun categories(): HomeResponse

    @GET("catalog/snapshot")
    suspend fun catalogStamp(): CatalogStamp

    @GET("catalog/snapshot")
    suspend fun catalogPage(@Query("page") page: Int): CatalogSnapshotPage

    @GET
    suspend fun catalogStampAbsolute(@Url url: String): CatalogStamp

    @GET
    suspend fun catalogPageAbsolute(@Url url: String): CatalogSnapshotPage

    @GET("items")
    suspend fun items(
        @Query("category") category: String? = null,
        @Query("search") search: String? = null,
        @Query("page") page: Int = 1,
        @Query("per_page") perPage: Int = 24,
    ): ItemsResponse

    @GET("items/{id}")
    suspend fun item(@retrofit2.http.Path("id") id: Long): ItemResponse

    @GET("search")
    suspend fun search(
        @Query("q") query: String,
        @Query("by") by: String? = null,
        @Query("limit") limit: Int? = null,
    ): SearchResponse

    @GET
    suspend fun searchAbsolute(@Url url: String): SearchResponse

    @POST("auth/login")
    suspend fun login(@Body body: Map<String, String>): AuthResponse

    @POST("auth/admin-login")
    suspend fun adminLogin(@Body body: Map<String, String>): AuthResponse

    @POST("auth/register")
    suspend fun register(@Body body: Map<String, String>): AuthResponse

    @POST("auth/resend-verification")
    suspend fun resendVerification(@Body body: Map<String, String>): AuthResponse

    @POST("auth/logout")
    suspend fun logout(): ApiMessage

    @GET("auth/user")
    suspend fun me(): MeResponse

    @PUT("auth/profile")
    suspend fun updateProfile(@Body body: Map<String, String>): MeResponse

    @Multipart
    @POST("auth/profile")
    suspend fun updateProfileMultipart(
        @PartMap fields: Map<String, @JvmSuppressWildcards RequestBody>,
        @Part profileImage: MultipartBody.Part?,
    ): MeResponse

    @Multipart
    @POST("auth/profile/image")
    suspend fun uploadProfileImage(@Part profileImage: MultipartBody.Part): MeResponse

    @PUT("auth/password")
    suspend fun changePassword(@Body body: Map<String, String>): ApiMessage

    @GET("auth/checkout-details")
    suspend fun checkoutDetails(): CheckoutDetailsResponse

    @PUT("auth/checkout-details")
    suspend fun saveCheckoutDetails(@Body body: Map<String, String>): MeResponse

    @GET("cart")
    suspend fun cart(): CartResponse

    @POST("cart")
    suspend fun addToCart(@Body body: Map<String, Int>): CartResponse

    @PATCH("cart/{id}")
    suspend fun updateCart(@retrofit2.http.Path("id") id: Long, @Body body: Map<String, Int>): CartResponse

    @DELETE("cart/{id}")
    suspend fun removeCart(@retrofit2.http.Path("id") id: Long): CartResponse

    @GET("checkout")
    suspend fun checkout(): CheckoutResponse

    @GET("payment-options")
    suspend fun paymentOptions(): PaymentOptionsResponse

    @POST("checkout")
    suspend fun placeOrder(@Body body: Map<String, String>): PlaceOrderResponse

    @Multipart
    @POST("checkout")
    suspend fun placeOrderWithReceipt(
        @PartMap fields: Map<String, @JvmSuppressWildcards RequestBody>,
        @Part receipt: MultipartBody.Part,
    ): PlaceOrderResponse

    @GET("orders")
    suspend fun orders(): OrdersResponse

    @GET("orders/{id}")
    suspend fun order(@retrofit2.http.Path("id") id: Long): OrderResponse

    @GET("guest/orders/{id}")
    suspend fun guestOrder(@retrofit2.http.Path("id") id: Long): OrderResponse

    @POST("push/device")
    suspend fun registerDevice(@Body body: Map<String, String>): ApiMessage

    @POST("push/device/unsubscribe")
    suspend fun unregisterDevice(@Body body: Map<String, String>): Response<ApiMessage>

    @GET("chat/messages")
    suspend fun chatMessages(): ChatMessagesResponse

    @POST("chat/send")
    suspend fun sendChat(@Body body: Map<String, String>): ChatSendResponse
}
