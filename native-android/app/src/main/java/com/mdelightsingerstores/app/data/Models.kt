package com.mdelightsingerstores.app.data

data class ApiMessage(
    val success: Boolean? = null,
    val message: String? = null,
)

data class UserAccount(
    val id: Long = 0,
    val name: String? = null,
    val email: String? = null,
    val phone: String? = null,
    val address: String? = null,
    val profileImage: String? = null,
    val emailVerifiedAt: String? = null,
)

data class MeResponse(
    val success: Boolean = false,
    val user: UserAccount? = null,
    val message: String? = null,
)

data class CheckoutDetailsResponse(
    val success: Boolean = false,
    val details: SavedCheckoutDetails? = null,
    val user: UserAccount? = null,
    val message: String? = null,
)

data class SavedCheckoutDetails(
    val name: String? = null,
    val phone: String? = null,
    val email: String? = null,
    val address: String? = null,
    val deliveryMethod: String? = null,
    val deliveryLocationId: String? = null,
    val notes: String? = null,
)

data class AuthResponse(
    val success: Boolean = false,
    val message: String? = null,
    val token: String? = null,
    val user: UserAccount? = null,
    val requiresEmailVerification: Boolean = false,
    val email: String? = null,
    val mailSent: Boolean? = null,
)

data class CategoryCard(
    val id: Long = 0,
    val name: String? = null,
    val slug: String? = null,
    val imageUrl: String? = null,
    val itemsCount: Int = 0,
)

data class SlideshowSlide(
    val id: Long = 0,
    val imageUrl: String? = null,
    val sortOrder: Int = 0,
)

data class HeroCollectionItemCard(
    val id: Long = 0,
    val name: String? = null,
    val price: String? = null,
    val image: String? = null,
    val url: String? = null,
)

data class HeroCollectionLook(
    val mode: String? = null,
    val theme: String? = null,
    val color: String? = null,
    val image: String? = null,
    val ink: String? = null,
)

data class HeroCollectionCard(
    val id: Long = 0,
    val title: String? = null,
    val durationSeconds: Int = 30,
    val url: String? = null,
    val look: HeroCollectionLook? = null,
    val items: List<HeroCollectionItemCard> = emptyList(),
)

data class ItemCard(
    val id: Long = 0,
    val name: String? = null,
    val displayName: String? = null,
    val slug: String? = null,
    val categoryName: String? = null,
    val effectivePrice: Double = 0.0,
    val sellingPrice: Double = 0.0,
    val isDiscounted: Boolean = false,
    val imageUrl: String? = null,
    val stockStatus: String? = null,
    val isPurchasableOnline: Boolean = true,
    val pseudoRating: Double? = null,
    val quantity: Int = 0,
    val effectiveQuantity: Int = 0,
    val maxPurchasableQuantity: Int = 0,
    val variations: List<ItemVariation> = emptyList(),
)

data class ItemVariation(
    val id: Long = 0,
    val name: String? = null,
    val displayName: String? = null,
    val sellingPrice: Double = 0.0,
    val effectivePrice: Double = 0.0,
    val imageUrl: String? = null,
    val isPurchasableOnline: Boolean = true,
    val stockStatus: String? = null,
    val quantity: Int = 0,
    val effectiveQuantity: Int = 0,
)

data class ItemDetail(
    val id: Long = 0,
    val name: String? = null,
    val displayName: String? = null,
    val description: String? = null,
    val categoryName: String? = null,
    val effectivePrice: Double = 0.0,
    val sellingPrice: Double = 0.0,
    val isDiscounted: Boolean = false,
    val imageUrl: String? = null,
    val gallery: List<String> = emptyList(),
    val stockStatus: String? = null,
    val isPurchasableOnline: Boolean = true,
    val variations: List<ItemVariation> = emptyList(),
    val quantity: Int = 0,
    val effectiveQuantity: Int = 0,
    val maxPurchasableQuantity: Int = 0,
    val parentItemNumber: String? = null,
    val isVariation: Boolean = false,
    val posItemId: String? = null,
)

data class HomeResponse(
    val success: Boolean = false,
    val revision: String? = null,
    val slideshow: List<SlideshowSlide> = emptyList(),
    val heroCollections: List<HeroCollectionCard> = emptyList(),
    val categories: List<CategoryCard> = emptyList(),
    val deals: List<ItemCard> = emptyList(),
    val recentItems: List<ItemCard> = emptyList(),
)

data class CatalogStamp(
    val revision: String? = null,
    val count: Int = 0,
    val pages: Int = 1,
    val chunk: Int = 2000,
)

data class CatalogSnapshotPage(
    val revision: String? = null,
    val count: Int = 0,
    val pages: Int = 1,
    val page: Int = 1,
    val items: List<List<Any?>> = emptyList(),
)

data class CatalogRow(
    val id: Long = 0,
    val name: String = "",
    val displayName: String = "",
    val slug: String = "",
    val posItemId: String = "",
    val sellingPrice: Double = 0.0,
    val discountPrice: Double? = null,
    val stock: Int = 0,
    val category: String = "",
    val categorySlug: String = "",
    val imageUrl: String? = null,
    val barcodes: String = "",
    val stockStatus: String = "",
) {
    fun label(): String = displayName.ifBlank { name }

    fun isVariationRow(): Boolean = posItemId.contains('@')

    fun parentPosId(): String = if (isVariationRow()) posItemId.substringBefore('@') else posItemId

    fun toItemVariation(): ItemVariation = ItemVariation(
        id = id,
        name = name,
        displayName = label(),
        sellingPrice = sellingPrice,
        effectivePrice = discountPrice ?: sellingPrice,
        imageUrl = imageUrl,
        stockStatus = stockStatus,
        quantity = stock,
        effectiveQuantity = stock,
        isPurchasableOnline = stock > 0 && !stockStatus.contains("out", ignoreCase = true),
    )

    fun toSearchItem(): SearchItem = SearchItem(
        id = id,
        name = name,
        displayName = displayName.ifBlank { name },
        sellingPrice = sellingPrice,
        discountPrice = discountPrice,
        imageUrl = imageUrl,
        stockStatus = stockStatus,
        category = category,
        quantity = stock,
        stock = stock,
        isVariation = isVariationRow(),
    )

    /** Keeps barcode/POS identifiers from the snapshot while refreshing live price/stock. */
    fun withUpdated(item: SearchItem): CatalogRow = copy(
        name = item.name?.takeIf { it.isNotBlank() } ?: name,
        displayName = item.displayName?.takeIf { it.isNotBlank() } ?: displayName,
        sellingPrice = item.sellingPrice,
        discountPrice = item.discountPrice,
        stock = maxOf(item.stock, item.quantity),
        category = item.category?.takeIf { it.isNotBlank() } ?: category,
        imageUrl = item.imageUrl ?: imageUrl,
        stockStatus = item.stockStatus?.takeIf { it.isNotBlank() } ?: stockStatus,
    )
}

fun SearchItem.toCatalogRow(): CatalogRow = CatalogRow(
    id = id,
    name = name.orEmpty(),
    displayName = displayName.orEmpty(),
    sellingPrice = sellingPrice,
    discountPrice = discountPrice,
    stock = maxOf(stock, quantity),
    category = category.orEmpty(),
    imageUrl = imageUrl,
    stockStatus = stockStatus.orEmpty(),
)

data class ItemsResponse(
    val success: Boolean = false,
    val items: List<ItemCard> = emptyList(),
    val pagination: PageInfo? = null,
)

data class PageInfo(
    val currentPage: Int = 1,
    val lastPage: Int = 1,
    val total: Int = 0,
)

data class ItemResponse(
    val success: Boolean = false,
    val item: ItemDetail? = null,
    val message: String? = null,
)

data class SearchItem(
    val id: Long = 0,
    val name: String? = null,
    val displayName: String? = null,
    val sellingPrice: Double = 0.0,
    val discountPrice: Double? = null,
    val imageUrl: String? = null,
    val stockStatus: String? = null,
    val category: String? = null,
    val quantity: Int = 0,
    val stock: Int = 0,
    val variations: List<ItemVariation> = emptyList(),
    val isVariation: Boolean = false,
)

data class SearchResponse(
    val items: List<SearchItem> = emptyList(),
    val exactMatch: Boolean = false,
    val mode: String? = null,
    val total: Int = 0,
)

data class CartLine(
    val id: Long = 0,
    val itemId: Long = 0,
    val name: String? = null,
    val slug: String? = null,
    val category: String? = null,
    val image: String? = null,
    val price: Double = 0.0,
    val originalPrice: Double? = null,
    val quantity: Int = 1,
    val max: Int? = null,
    val isPurchasable: Boolean = true,
    val subtotal: Double = 0.0,
)

data class CartResponse(
    val success: Boolean = false,
    val items: List<CartLine> = emptyList(),
    val subtotal: Double = 0.0,
    val count: Int = 0,
    val message: String? = null,
)

data class DeliveryLocation(
    val id: Long = 0,
    val name: String? = null,
    val cost: String? = null,
    val description: String? = null,
)

data class BankAccount(
    val bankName: String? = null,
    val accountName: String? = null,
    val accountNumber: String? = null,
)

data class PaymentSettings(
    val bankName: String? = null,
    val accountName: String? = null,
    val accountNumber: String? = null,
    val bankTransferInstructions: String? = null,
    val whatsappNumber: String? = null,
)

data class PaymentOptionsResponse(
    val success: Boolean = false,
    val paymentSettings: PaymentSettings? = null,
    val bankAccounts: List<BankAccount> = emptyList(),
)

data class CheckoutCart(
    val itemsCount: Int = 0,
    val totalQuantity: Int = 0,
    val subtotal: Double = 0.0,
    val isBulkOrder: Boolean = false,
)

data class DeliverySettings(
    val showFeeSelector: Boolean = true,
    val contactMessage: String? = null,
    val contactPhones: List<String> = emptyList(),
    val contactWhatsapps: List<String> = emptyList(),
)

data class CheckoutResponse(
    val success: Boolean = false,
    val message: String? = null,
    val cart: CheckoutCart? = null,
    val deliverySettings: DeliverySettings? = null,
    val deliveryLocations: List<DeliveryLocation> = emptyList(),
    val paymentSettings: PaymentSettings? = null,
    val bankAccounts: List<BankAccount> = emptyList(),
    val user: UserAccount? = null,
)

data class OrderSummary(
    val id: Long = 0,
    val status: String? = null,
    val paymentStatus: String? = null,
    val paymentMethod: String? = null,
    val totalAmount: Double = 0.0,
    val deliveryMethod: String? = null,
    val itemsCount: Int = 0,
    val createdAt: String? = null,
    val itemNames: List<String?> = emptyList(),
)

data class OrdersResponse(
    val success: Boolean = false,
    val orders: List<OrderSummary> = emptyList(),
)

data class OrderLine(
    val id: Long = 0,
    val name: String? = null,
    val image: String? = null,
    val posItemId: String? = null,
    val quantity: Int = 0,
    val priceAtOrder: Double = 0.0,
    val lineTotal: Double = 0.0,
)

data class OrderDetail(
    val id: Long = 0,
    val status: String? = null,
    val paymentStatus: String? = null,
    val paymentMethod: String? = null,
    val paymentReference: String? = null,
    val deliveryMethod: String? = null,
    val deliveryAddress: String? = null,
    val deliveryLocation: String? = null,
    val deliveryFee: Double = 0.0,
    val totalAmount: Double = 0.0,
    val notes: String? = null,
    val createdAt: String? = null,
    val processedAt: String? = null,
    val items: List<OrderLine> = emptyList(),
    val statusSteps: List<String> = emptyList(),
    val currentStatusIndex: Int? = null,
    val isCancelled: Boolean = false,
    val customerName: String? = null,
    val customerPhone: String? = null,
    val customerEmail: String? = null,
    val qrPayload: String? = null,
    val qrPngBase64: String? = null,
)

data class ChatMessage(
    val id: Long = 0,
    val message: String? = null,
    val userId: Long = 0,
    val senderName: String? = null,
    val isAdmin: Boolean = false,
    val createdAt: String? = null,
)

data class ChatMessagesResponse(
    val success: Boolean = false,
    val chatId: Long? = null,
    val messages: List<ChatMessage> = emptyList(),
)

data class ChatSendResponse(
    val success: Boolean = false,
    val chatId: Long? = null,
    val message: ChatMessage? = null,
)

data class OrderResponse(
    val success: Boolean = false,
    val order: OrderDetail? = null,
    val message: String? = null,
)

data class PlaceOrderResponse(
    val success: Boolean = false,
    val message: String? = null,
    val orderId: Long? = null,
    val paymentStatus: String? = null,
    val guestToken: String? = null,
)

data class AppVersionResponse(
    val success: Boolean = false,
    val versionCode: Int = 0,
    val versionName: String? = null,
    val apkUrl: String? = null,
    val force: Boolean = true,
    val changelog: String? = null,
)

fun List<Any?>.toCatalogRow(): CatalogRow {
    fun text(index: Int): String = getOrNull(index)?.toString().orEmpty()
    fun number(index: Int): Double = when (val value = getOrNull(index)) {
        is Number -> value.toDouble()
        is String -> value.toDoubleOrNull() ?: 0.0
        else -> 0.0
    }
    val discount = getOrNull(6)
    return CatalogRow(
        id = number(0).toLong(),
        name = text(1),
        displayName = text(2),
        slug = text(3),
        posItemId = text(4),
        sellingPrice = number(5),
        discountPrice = when (discount) {
            null -> null
            is Number -> discount.toDouble()
            is String -> discount.toDoubleOrNull()
            else -> null
        },
        stock = number(7).toInt(),
        category = text(8),
        categorySlug = text(9),
        imageUrl = text(10).ifBlank { null },
        barcodes = text(11),
        stockStatus = text(12),
    )
}

fun ItemCard.label(): String = displayName?.takeIf { it.isNotBlank() } ?: name.orEmpty()

fun ItemDetail.label(): String = displayName?.takeIf { it.isNotBlank() } ?: name.orEmpty()

fun SearchItem.label(): String = displayName?.takeIf { it.isNotBlank() } ?: name.orEmpty()

fun ItemVariation.label(): String = displayName?.takeIf { it.isNotBlank() } ?: name.orEmpty()

fun ItemDetail.asVariation(): ItemVariation = ItemVariation(
    id = id,
    name = name,
    displayName = label(),
    sellingPrice = sellingPrice,
    effectivePrice = if (effectivePrice > 0) effectivePrice else sellingPrice,
    imageUrl = imageUrl,
    isPurchasableOnline = isPurchasableOnline,
    stockStatus = stockStatus,
    quantity = quantity,
    effectiveQuantity = availableQty(),
)

fun ItemCard.pickerOptions(): List<ItemVariation> =
    variations.takeIf { it.size > 1 } ?: emptyList()

fun ItemCard.attachPicker(options: List<ItemVariation>): ItemCard =
    if (options.size > 1) copy(variations = options) else this

fun ItemDetail.pickerOptions(): List<ItemVariation> =
    variations.takeIf { it.size > 1 } ?: emptyList()

fun SearchItem.pickerOptions(): List<ItemVariation> =
    variations.takeIf { it.size > 1 } ?: emptyList()

fun SearchItem.price(): Double = discountPrice ?: sellingPrice

fun ItemCard.availableQty(): Int = when {
    effectiveQuantity > 0 -> effectiveQuantity
    quantity > 0 -> quantity
    maxPurchasableQuantity > 0 -> maxPurchasableQuantity
    else -> 0
}

fun ItemDetail.availableQty(): Int = when {
    effectiveQuantity > 0 -> effectiveQuantity
    quantity > 0 -> quantity
    maxPurchasableQuantity > 0 -> maxPurchasableQuantity
    else -> 0
}

fun ItemVariation.availableQty(): Int = when {
    effectiveQuantity > 0 -> effectiveQuantity
    quantity > 0 -> quantity
    else -> 0
}

fun SearchItem.availableQty(): Int = when {
    quantity > 0 -> quantity
    stock > 0 -> stock
    else -> 0
}

fun SearchItem.toCard(): ItemCard = ItemCard(
    id = id,
    name = name,
    displayName = displayName,
    categoryName = category,
    effectivePrice = price(),
    sellingPrice = sellingPrice,
    isDiscounted = discountPrice != null,
    imageUrl = imageUrl,
    stockStatus = stockStatus,
    quantity = availableQty(),
    effectiveQuantity = availableQty(),
    variations = variations,
)

fun String?.asImageUrl(): String? {
    val value = this?.trim().orEmpty()
    if (value.isEmpty()) return null
    if (value.startsWith("http://") || value.startsWith("https://")) return value
    return "https://mdelightsingerstores.com/storage/" + value.trimStart('/')
}

fun naira(amount: Double): String = "₦%,.0f".format(amount)
