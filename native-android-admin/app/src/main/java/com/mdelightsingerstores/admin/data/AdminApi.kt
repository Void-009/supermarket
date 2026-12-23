package com.mdelightsingerstores.admin.data

import com.google.gson.JsonObject
import retrofit2.http.Body
import retrofit2.http.DELETE
import retrofit2.http.GET
import retrofit2.http.PATCH
import retrofit2.http.POST
import retrofit2.http.PUT
import retrofit2.http.Path
import retrofit2.http.Query
import retrofit2.http.QueryMap

interface AdminApi {
    @GET("admin/dashboard")
    suspend fun dashboard(): JsonObject

    @GET("admin/pos-sync/status")
    suspend fun posSyncStatus(): JsonObject

    @GET("admin/orders")
    suspend fun orders(@QueryMap query: Map<String, String>): JsonObject

    @GET("admin/orders/{id}")
    suspend fun order(@Path("id") id: Long): JsonObject

    @PATCH("admin/orders/{id}/status")
    suspend fun updateOrderStatus(@Path("id") id: Long, @Body body: Map<String, String>): JsonObject

    @POST("admin/orders/{id}/reverse")
    suspend fun reverseOrder(@Path("id") id: Long, @Body body: Map<String, String>): JsonObject

    @POST("admin/orders/{id}/verify-payment")
    suspend fun verifyPayment(@Path("id") id: Long, @Body body: Map<String, String>): JsonObject

    @POST("admin/orders/{id}/confirm-delivery-fee")
    suspend fun confirmDeliveryFee(@Path("id") id: Long, @Body body: Map<String, @JvmSuppressWildcards Any>): JsonObject

    @POST("admin/orders/{id}/items/{itemId}/toggle-picked")
    suspend fun togglePicked(@Path("id") id: Long, @Path("itemId") itemId: Long): JsonObject

    @POST("admin/orders/{id}/items/mark-all-picked")
    suspend fun markAllPicked(@Path("id") id: Long, @Body body: Map<String, Boolean>): JsonObject

    @POST("admin/orders/bulk")
    suspend fun bulkOrders(@Body body: Map<String, @JvmSuppressWildcards Any>): JsonObject

    @GET("admin/items")
    suspend fun items(@QueryMap query: Map<String, String>): JsonObject

    @GET("admin/items/{id}")
    suspend fun item(@Path("id") id: Long): JsonObject

    @POST("admin/items")
    suspend fun createItem(@Body body: Map<String, @JvmSuppressWildcards Any?>): JsonObject

    @PUT("admin/items/{id}")
    suspend fun updateItem(@Path("id") id: Long, @Body body: Map<String, @JvmSuppressWildcards Any?>): JsonObject

    @DELETE("admin/items/{id}")
    suspend fun deleteItem(@Path("id") id: Long): JsonObject

    @POST("admin/items/bulk")
    suspend fun bulkItems(@Body body: Map<String, @JvmSuppressWildcards Any>): JsonObject

    @GET("admin/categories")
    suspend fun categories(@QueryMap query: Map<String, String>): JsonObject

    @POST("admin/categories")
    suspend fun createCategory(@Body body: Map<String, @JvmSuppressWildcards Any?>): JsonObject

    @PUT("admin/categories/{id}")
    suspend fun updateCategory(@Path("id") id: Long, @Body body: Map<String, @JvmSuppressWildcards Any?>): JsonObject

    @DELETE("admin/categories/{id}")
    suspend fun deleteCategory(@Path("id") id: Long): JsonObject

    @POST("admin/categories/bulk")
    suspend fun bulkCategories(@Body body: Map<String, @JvmSuppressWildcards Any>): JsonObject

    @GET("admin/revenue")
    suspend fun revenue(@QueryMap query: Map<String, String>): JsonObject

    @GET("admin/users")
    suspend fun users(@QueryMap query: Map<String, String>): JsonObject

    @POST("admin/users")
    suspend fun createUser(@Body body: Map<String, @JvmSuppressWildcards Any?>): JsonObject

    @PUT("admin/users/{id}")
    suspend fun updateUser(@Path("id") id: Long, @Body body: Map<String, @JvmSuppressWildcards Any?>): JsonObject

    @DELETE("admin/users/{id}")
    suspend fun deleteUser(@Path("id") id: Long): JsonObject

    @POST("admin/users/{id}/reset-password")
    suspend fun resetUserPassword(@Path("id") id: Long): JsonObject

    @POST("admin/users/{id}/recover")
    suspend fun recoverUser(@Path("id") id: Long): JsonObject

    @POST("admin/users/bulk")
    suspend fun bulkUsers(@Body body: Map<String, @JvmSuppressWildcards Any>): JsonObject

    @GET("admin/customers")
    suspend fun customers(@QueryMap query: Map<String, String>): JsonObject

    @POST("admin/customers/{id}/deactivate")
    suspend fun deactivateCustomer(@Path("id") id: Long): JsonObject

    @DELETE("admin/customers/{id}")
    suspend fun deleteCustomer(@Path("id") id: Long): JsonObject

    @POST("admin/customers/purge-unverified")
    suspend fun purgeUnverified(): JsonObject

    @POST("admin/customers/bulk")
    suspend fun bulkCustomers(@Body body: Map<String, @JvmSuppressWildcards Any>): JsonObject

    @GET("admin/complaints")
    suspend fun complaints(@QueryMap query: Map<String, String>): JsonObject

    @GET("admin/complaints/{id}")
    suspend fun complaint(@Path("id") id: Long): JsonObject

    @PATCH("admin/complaints/{id}/status")
    suspend fun updateComplaintStatus(@Path("id") id: Long, @Body body: Map<String, String>): JsonObject

    @POST("admin/complaints/{id}/replies")
    suspend fun replyComplaint(@Path("id") id: Long, @Body body: Map<String, String>): JsonObject

    @POST("admin/complaints/bulk")
    suspend fun bulkComplaints(@Body body: Map<String, @JvmSuppressWildcards Any>): JsonObject

    @GET("admin/chat")
    suspend fun chats(): JsonObject

    @GET("admin/chat/{id}")
    suspend fun chat(@Path("id") id: Long): JsonObject

    @POST("admin/chat/{id}/send")
    suspend fun sendChat(@Path("id") id: Long, @Body body: Map<String, String>): JsonObject

    @POST("admin/chat/quick-responses")
    suspend fun createQuickResponse(@Body body: Map<String, String>): JsonObject

    @DELETE("admin/chat/quick-responses/{id}")
    suspend fun deleteQuickResponse(@Path("id") id: Long): JsonObject

    @GET("admin/delivery-locations")
    suspend fun deliveryLocations(@Query("search") search: String? = null): JsonObject

    @POST("admin/delivery-locations")
    suspend fun createDeliveryLocation(@Body body: Map<String, @JvmSuppressWildcards Any?>): JsonObject

    @PUT("admin/delivery-locations/{id}")
    suspend fun updateDeliveryLocation(@Path("id") id: Long, @Body body: Map<String, @JvmSuppressWildcards Any?>): JsonObject

    @DELETE("admin/delivery-locations/{id}")
    suspend fun deleteDeliveryLocation(@Path("id") id: Long): JsonObject

    @GET("admin/bank-accounts")
    suspend fun bankAccounts(@Query("search") search: String? = null): JsonObject

    @POST("admin/bank-accounts")
    suspend fun createBankAccount(@Body body: Map<String, @JvmSuppressWildcards Any?>): JsonObject

    @PUT("admin/bank-accounts/{id}")
    suspend fun updateBankAccount(@Path("id") id: Long, @Body body: Map<String, @JvmSuppressWildcards Any?>): JsonObject

    @DELETE("admin/bank-accounts/{id}")
    suspend fun deleteBankAccount(@Path("id") id: Long): JsonObject

    @GET("admin/settings")
    suspend fun settings(): JsonObject

    @PUT("admin/settings/payment")
    suspend fun updatePayment(@Body body: Map<String, @JvmSuppressWildcards Any?>): JsonObject

    @PUT("admin/settings/delivery")
    suspend fun updateDelivery(@Body body: Map<String, @JvmSuppressWildcards Any?>): JsonObject

    @GET("admin/discount-campaigns")
    suspend fun campaigns(@QueryMap query: Map<String, String>): JsonObject

    @GET("admin/discount-campaigns/{id}")
    suspend fun campaign(@Path("id") id: Long): JsonObject

    @GET("admin/discount-campaigns/eligible-items")
    suspend fun eligibleCampaignItems(): JsonObject

    @POST("admin/discount-campaigns")
    suspend fun createCampaign(@Body body: Map<String, @JvmSuppressWildcards Any>): JsonObject

    @PUT("admin/discount-campaigns/{id}")
    suspend fun updateCampaign(@Path("id") id: Long, @Body body: Map<String, @JvmSuppressWildcards Any>): JsonObject

    @DELETE("admin/discount-campaigns/{id}")
    suspend fun deleteCampaign(@Path("id") id: Long): JsonObject

    @GET("admin/sync")
    suspend fun syncLogs(@QueryMap query: Map<String, String>): JsonObject

    @POST("admin/sync/trigger")
    suspend fun triggerSync(@Body body: Map<String, String>): JsonObject

    @POST("admin/sync/{id}/cancel")
    suspend fun cancelSync(@Path("id") id: Long): JsonObject

    @GET("admin/sync/{id}")
    suspend fun syncStatus(@Path("id") id: Long): JsonObject
}
