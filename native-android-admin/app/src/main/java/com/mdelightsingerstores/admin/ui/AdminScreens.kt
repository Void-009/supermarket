package com.mdelightsingerstores.admin.ui

import android.content.Intent
import android.net.Uri
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Inventory2
import androidx.compose.material.icons.filled.Payments
import androidx.compose.material.icons.filled.Receipt
import androidx.compose.material.icons.filled.Schedule
import androidx.compose.material3.Checkbox
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Switch
import androidx.compose.material3.SwitchDefaults
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextDecoration
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.google.gson.JsonObject
import com.mdelightsingerstores.admin.data.arr
import com.mdelightsingerstores.admin.data.bool
import com.mdelightsingerstores.admin.data.int
import com.mdelightsingerstores.admin.data.lastPage
import com.mdelightsingerstores.admin.data.long
import com.mdelightsingerstores.admin.data.num
import com.mdelightsingerstores.admin.data.obj
import com.mdelightsingerstores.admin.data.page
import com.mdelightsingerstores.admin.data.str
import com.mdelightsingerstores.admin.data.strings
import com.mdelightsingerstores.admin.ui.theme.EmeraldDark
import com.mdelightsingerstores.admin.ui.theme.InterFamily
import com.mdelightsingerstores.admin.ui.theme.LocalAdminColors
import com.mdelightsingerstores.admin.ui.theme.PoppinsFamily
import kotlinx.coroutines.delay

@Composable
fun AdminPage(
    route: String,
    selectedOrderId: Long?,
    initialOrderStatus: String = "",
    onOpenOrder: (Long) -> Unit,
    onCloseOrder: () -> Unit,
    onNavigate: (String) -> Unit,
    dark: Boolean,
    onToggleTheme: () -> Unit,
    adminViewModel: AdminViewModel,
    storeViewModel: StoreViewModel,
) {
    when (route) {
        "dashboard" -> DashboardScreen(adminViewModel, onOpenOrder, onNavigate)
        "orders" -> if (selectedOrderId != null) OrderDetailScreen(adminViewModel, selectedOrderId, onCloseOrder) else OrdersScreen(adminViewModel, onOpenOrder, initialOrderStatus)
        "items" -> ItemsScreen(adminViewModel)
        "reviews" -> WebsiteAdminScreen("Item Reviews", "Review item names, images, and variations.", "https://mdelightsingerstores.com/admin/items/reviews")
        "categories" -> CategoriesScreen(adminViewModel)
        "slideshow" -> WebsiteAdminScreen("Shop Slideshow", "Manage homepage slideshow images.", "https://mdelightsingerstores.com/admin/slideshow-images")
        "hero" -> WebsiteAdminScreen("Hero collection", "Manage the homepage hero collection.", "https://mdelightsingerstores.com/admin/hero-collection")
        "advert" -> WebsiteAdminScreen("Advert banner", "Manage shop announcement adverts.", "https://mdelightsingerstores.com/admin/announcement-banners")
        "revenue" -> RevenueScreen(adminViewModel)
        "customers" -> CustomersScreen(adminViewModel)
        "users" -> UsersScreen(adminViewModel)
        "complaints" -> ComplaintsScreen(adminViewModel)
        "chat" -> ChatScreen(adminViewModel)
        "quick" -> QuickResponsesScreen(adminViewModel)
        "locations" -> LocationsScreen(adminViewModel)
        "delivery" -> DeliverySettingsScreen(adminViewModel)
        "payment" -> PaymentSettingsScreen(adminViewModel)
        "banks" -> BanksScreen(adminViewModel)
        "discounts" -> DiscountsScreen(adminViewModel)
        "pos" -> PosSyncScreen(adminViewModel)
        "sync" -> SyncScreen(adminViewModel)
        "profile" -> ProfileScreen(adminViewModel, storeViewModel, dark, onToggleTheme)
        else -> DashboardScreen(adminViewModel, onOpenOrder, onNavigate)
    }
}

@Composable
private fun pagePayload(vm: AdminViewModel, keyPrefix: String): JsonObject? {
    val payload by vm.payload.collectAsState()
    val payloadKey by vm.payloadKey.collectAsState()
    return if (payloadKey.startsWith(keyPrefix)) payload else null
}

@Composable
private fun DashboardScreen(vm: AdminViewModel, onOpenOrder: (Long) -> Unit, onNavigate: (String) -> Unit) {
    val staff by vm.staff.collectAsState()
    val pageError by vm.pageError.collectAsState()
    val payload = pagePayload(vm, "dashboard")
    val colors = LocalAdminColors.current
    fun reload() = vm.load("dashboard") { dashboard() }
    LaunchedEffect(Unit) { reload() }
    val stats = payload?.obj("stats")
    val pos = payload?.obj("pos_sync")
    Column(
        Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        AdminPageHeader("Welcome back, ${staff?.name ?: "Admin"}", "Here's what's happening with your store today.")
        if (pageError != null && payload == null) {
            ErrorState(pageError!!, onRetry = { reload() })
        }
        if (pos != null) {
            AdminCard(Modifier.clickable { onNavigate("pos") }) {
                Text(
                    if (pos.bool("agent_online")) "POS Agent: ONLINE" else "POS Agent: OFFLINE",
                    fontFamily = InterFamily,
                    fontWeight = FontWeight.SemiBold,
                    fontSize = 14.sp,
                    color = if (pos.bool("agent_online")) colors.success else colors.danger,
                )
                Text("Last seen: ${prettyDate(pos.str("last_seen_at")).ifBlank { "Never" }}", fontFamily = InterFamily, fontSize = 12.sp, color = colors.muted)
                pos.obj("last_batch")?.let { batch ->
                    Text("Last batch: ${prettyStatus(batch.str("status"))} · ${batch.int("processed_items")} / ${batch.int("total_items")}", fontFamily = InterFamily, fontSize = 12.sp, color = colors.muted)
                }
                Text("View POS Sync", fontFamily = InterFamily, fontWeight = FontWeight.Medium, fontSize = 12.sp, color = EmeraldDark)
            }
        }
        Row(horizontalArrangement = Arrangement.spacedBy(12.dp), modifier = Modifier.fillMaxWidth()) {
            StatCard("Total Items", stats?.int("total_items")?.toString() ?: "—", Modifier.weight(1f), Icons.Default.Inventory2, androidx.compose.ui.graphics.Color(0xFF2563EB), androidx.compose.ui.graphics.Color(0xFFEFF6FF)) { onNavigate("items") }
            StatCard("Total Orders", stats?.int("total_orders")?.toString() ?: "—", Modifier.weight(1f), Icons.Default.Receipt, EmeraldDark, androidx.compose.ui.graphics.Color(0xFFECFDF5)) { onNavigate("orders") }
        }
        Row(horizontalArrangement = Arrangement.spacedBy(12.dp), modifier = Modifier.fillMaxWidth()) {
            StatCard("Total Revenue", stats?.let { if (it.has("total_revenue")) nairaExact(it.num("total_revenue")) else "—" } ?: "—", Modifier.weight(1f), Icons.Default.Payments, EmeraldDark, androidx.compose.ui.graphics.Color(0xFFECFDF5)) { onNavigate("revenue") }
            StatCard("Pending Orders", stats?.int("pending_orders")?.toString() ?: "—", Modifier.weight(1f), Icons.Default.Schedule, EmeraldDark, androidx.compose.ui.graphics.Color(0xFFECFDF5)) { onNavigate("orders:new") }
        }
        val missingContext = LocalContext.current
        AdminCard(Modifier.clickable {
            missingContext.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse("https://mdelightsingerstores.com/admin/items/missing-images")))
        }) {
            Text("Items without an image", fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, color = colors.warningText)
            Text("Add photos so customers know exactly what they are ordering.", fontFamily = InterFamily, fontSize = 12.sp, color = colors.muted)
        }
        AdminPanel {
            Row(
                Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 14.dp),
                horizontalArrangement = Arrangement.SpaceBetween,
            ) {
                Text("Recent Orders", fontFamily = PoppinsFamily, fontWeight = FontWeight.SemiBold, fontSize = 18.sp, color = colors.text)
                Text("View all", modifier = Modifier.clickable { onNavigate("orders") }, fontFamily = InterFamily, fontWeight = FontWeight.Medium, fontSize = 14.sp, color = EmeraldDark)
            }
            HorizontalDivider(color = colors.divider)
            val recent = payload?.arr("recent_orders").orEmpty()
            if (recent.isEmpty() && payload != null) {
                EmptyState("No orders yet.")
            } else {
                recent.forEachIndexed { index, order ->
                    OrderListRow(
                        id = order.long("id"),
                        customer = order.str("customer_name"),
                        amount = nairaExact(order.num("total_amount")),
                        status = order.str("status"),
                        phone = order.str("customer_phone"),
                        onClick = { onOpenOrder(order.long("id")) },
                    )
                    if (index != recent.lastIndex) HorizontalDivider(color = colors.divider)
                }
            }
        }
        AdminOutlineButton("Refresh", onClick = { reload() }, modifier = Modifier.fillMaxWidth())
    }
}

@Composable
private fun OrdersScreen(vm: AdminViewModel, onOpenOrder: (Long) -> Unit, initialStatus: String = "") {
    val pageError by vm.pageError.collectAsState()
    val colors = LocalAdminColors.current
    var search by remember { mutableStateOf("") }
    var status by remember(initialStatus) { mutableStateOf(initialStatus) }
    var page by remember { mutableStateOf(1) }
    var selected by remember { mutableStateOf(setOf<Long>()) }
    var confirm by remember { mutableStateOf<String?>(null) }
    val payload = pagePayload(vm, "orders")
    fun reload(nextPage: Int = 1) {
        page = nextPage
        vm.load("orders:$status:$search:$nextPage", append = nextPage > 1) {
            orders(buildMap {
                put("page", nextPage.toString())
                if (search.isNotBlank()) put("search", search)
                if (status.isNotBlank()) put("status", status)
            })
        }
    }
    LaunchedEffect(status) { selected = emptySet(); reload(1) }
    LaunchedEffect(search) {
        delay(350)
        selected = emptySet()
        reload(1)
    }
    Column(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
        AdminPageHeader("Orders", "Manage customer orders.")
        AdminField(search, { search = it }, "Search orders", placeholder = "Search orders...")
        val counts = payload?.obj("counts")
        val tabs = listOf("" to "All", "new" to "New", "processing" to "Processing", "paid" to "Paid", "shipped" to "Shipped", "delivered" to "Delivered", "cancelled" to "Cancelled")
        Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
            tabs.chunked(4).forEach { row ->
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.horizontalScroll(rememberScrollState())) {
                    row.forEach { (value, label) ->
                        val count = if (value.isBlank()) counts?.let { c -> listOf("new", "processing", "paid", "shipped", "delivered", "cancelled").sumOf { c.int(it) } } else counts?.int(value)
                        FilterTab(if (count != null) "$label $count" else label, status == value) { status = value }
                    }
                }
            }
        }
        if (selected.isNotEmpty()) {
            AdminCard {
                Text("${selected.size} order(s) selected", fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    AdminOutlineButton("Cancel selected", onClick = { confirm = "cancel" })
                    AdminOutlineButton("Delete selected", onClick = { confirm = "delete" }, danger = true)
                }
            }
        }
        if (pageError != null && payload == null) ErrorState(pageError!!, onRetry = { reload(1) })
        AdminPanel(Modifier.weight(1f)) {
            val orders = payload?.arr("orders").orEmpty()
            if (orders.isEmpty() && payload != null) {
                EmptyState("No orders found.")
            } else {
                LazyColumn {
                    items(orders, key = { it.long("id") }) { order ->
                        Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
                            Checkbox(checked = selected.contains(order.long("id")), onCheckedChange = {
                                selected = if (it) selected + order.long("id") else selected - order.long("id")
                            })
                            Box(Modifier.weight(1f)) {
                                OrderListRow(
                                    id = order.long("id"),
                                    customer = order.str("customer_name"),
                                    amount = nairaExact(order.num("total_amount")),
                                    status = order.str("status"),
                                    phone = order.str("customer_phone"),
                                    onClick = { onOpenOrder(order.long("id")) },
                                )
                            }
                        }
                        HorizontalDivider(color = colors.divider)
                    }
                    item {
                        LoadMoreButton((payload?.page() ?: 1) < (payload?.lastPage() ?: 1)) { reload(page + 1) }
                    }
                }
            }
        }
    }
    confirm?.let { action ->
        ConfirmDialog(
            title = if (action == "delete") "Delete selected orders?" else "Cancel selected orders?",
            body = if (action == "delete") "This cannot be undone." else "Selected orders will be cancelled.",
            confirm = if (action == "delete") "Delete" else "Cancel orders",
            danger = true,
            onDismiss = { confirm = null },
            onConfirm = {
                confirm = null
                vm.act(reload = { selected = emptySet(); reload(1) }) {
                    bulkOrders(mapOf("action" to action, "ids" to selected.toList()))
                }
            },
        )
    }
}

@Composable
private fun OrderDetailScreen(vm: AdminViewModel, id: Long, onBack: () -> Unit) {
    val detail by vm.detail.collectAsState()
    val detailError by vm.detailError.collectAsState()
    val staff by vm.staff.collectAsState()
    val colors = LocalAdminColors.current
    val context = LocalContext.current
    var fee by remember { mutableStateOf("") }
    var deliveryType by remember { mutableStateOf("motorcycle") }
    var confirmCancel by remember { mutableStateOf(false) }
    fun reload() = vm.loadDetail { order(id) }
    LaunchedEffect(id) { reload() }
    val order = detail?.obj("order")
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
        TextButton(onClick = onBack) { Text("Back to orders", color = EmeraldDark, fontFamily = InterFamily) }
        if (order == null) {
            if (detailError != null) ErrorState(detailError!!, onRetry = { reload() }) else Text("Loading order...", fontFamily = InterFamily, color = colors.muted)
            return
        }
        AdminPageHeader("Order #$id", "Placed ${prettyDate(order.str("created_at"))}")
        if (order.bool("is_bulk_order")) {
            Text("Bulk Order · ${prettyStatus(order.str("delivery_fee_status"))}", color = colors.warningText, fontFamily = InterFamily, fontSize = 13.sp)
        }
        val itemsPreview = order.arr("items")
        val unpickedPreview = itemsPreview.count { !it.bool("is_picked") }
        val posBarcodesAlways = order.str("status") in listOf("paid", "shipped", "delivered")
        val posBarcodesReady = order.str("status") != "cancelled" && itemsPreview.isNotEmpty() && (unpickedPreview == 0 || posBarcodesAlways)
        val waMessage = orderWhatsappMessage(
            orderId = id,
            customerName = order.str("customer_name").ifBlank { "Customer" },
            createdAt = order.str("created_at"),
            status = order.str("status"),
            paymentMethod = order.str("payment_method"),
            paymentStatus = order.str("payment_status"),
            paymentReference = order.str("payment_reference"),
            itemLines = itemsPreview.map { item ->
                val qty = item.int("quantity")
                val name = item.str("name").ifBlank { "Deleted Item" }
                "$qty x $name\n    ${nairaExact(item.num("price_at_order"))}  =  ${nairaExact(item.num("line_total"))}"
            },
            total = order.num("total_amount"),
            deliveryFee = order.num("delivery_fee"),
            agentName = staff?.name,
        )
        val wa = whatsappUrl(order.str("customer_phone"), waMessage)
        Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
            if (wa != null) AdminPrimaryButton("Chat on WhatsApp", onClick = { context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(wa))) })
            if (order.str("status") !in listOf("new", "cancelled")) {
                AdminOutlineButton("Print receipt", onClick = {
                    context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse("https://mdelightsingerstores.com/admin/orders/$id/receipt")))
                }, modifier = Modifier.fillMaxWidth())
                if (order.str("customer_email").isNotBlank()) {
                    AdminOutlineButton("Email receipt", onClick = {
                        context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse("https://mdelightsingerstores.com/admin/orders/$id")))
                    }, modifier = Modifier.fillMaxWidth())
                }
            }
            if (posBarcodesReady) {
                AdminOutlineButton("POS barcodes", onClick = {
                    context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse("https://mdelightsingerstores.com/admin/orders/$id/pos-barcodes")))
                }, modifier = Modifier.fillMaxWidth())
            }
            if (order.str("payment_method") == "bank_transfer") {
                AdminOutlineButton("View bank receipt", onClick = {
                    context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse("https://mdelightsingerstores.com/admin/orders/$id/receipt/bank")))
                }, modifier = Modifier.fillMaxWidth())
            }
            AdminOutlineButton("Open on website", onClick = {
                context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse("https://mdelightsingerstores.com/admin/orders/$id")))
            }, modifier = Modifier.fillMaxWidth())
        }
        val steps = listOf("new", "processing", "paid", "shipped", "delivered")
        val currentIndex = steps.indexOf(order.str("status"))
        AdminCard {
            if (order.str("status") == "cancelled") {
                Text("Order Cancelled", fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, color = colors.danger)
                Text("This order has been cancelled.", fontFamily = InterFamily, fontSize = 13.sp, color = colors.muted)
            } else {
                Row(Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    steps.forEachIndexed { index, step ->
                        FilterTab(prettyStatus(step), index <= currentIndex && currentIndex >= 0) {}
                    }
                }
            }
        }
        AdminCard {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                StatusChip(order.str("status"))
                Text(nairaExact(order.num("total_amount")), fontFamily = InterFamily, fontWeight = FontWeight.Bold, fontSize = 16.sp, color = colors.text)
            }
            Text("Payment ${prettyStatus(order.str("payment_status"))} · ${prettyStatus(order.str("payment_method"))}", fontFamily = InterFamily, fontSize = 14.sp, color = colors.secondary)
            if (order.str("payment_reference").isNotBlank()) Text("Ref ${order.str("payment_reference")}", fontFamily = InterFamily, fontSize = 13.sp, color = colors.muted)
        }
        AdminCard {
            Text("Customer Information", fontFamily = PoppinsFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
            Text(order.str("customer_name").ifBlank { "N/A" }, fontFamily = InterFamily, color = colors.text)
            Text(order.str("customer_phone").ifBlank { "N/A" }, fontFamily = InterFamily, color = colors.secondary)
            Text(order.str("customer_email").ifBlank { "N/A" }, fontFamily = InterFamily, color = colors.secondary)
            Text("${prettyStatus(order.str("delivery_method"))} · ${order.str("delivery_address").ifBlank { "No address" }}", fontFamily = InterFamily, color = colors.secondary)
            if (order.str("notes").isNotBlank()) Text("Notes: ${order.str("notes")}", fontFamily = InterFamily, color = colors.secondary)
            if (order.str("processed_by").isNotBlank()) Text("Processed by ${order.str("processed_by")}", fontFamily = InterFamily, fontSize = 12.sp, color = colors.muted)
        }
        order.obj("payment")?.let { payment ->
            AdminCard {
                Text("Payment Information", fontFamily = PoppinsFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
                Text("Gateway ${prettyStatus(payment.str("gateway"))}", fontFamily = InterFamily, color = colors.secondary)
                Text("Amount ${nairaExact(payment.num("amount"))}", fontFamily = InterFamily, color = colors.secondary)
                StatusChip(payment.str("status"))
            }
        }
        if (order.str("delivery_method") == "delivery" && order.str("delivery_fee_status") != "confirmed") {
            AdminCard {
                Text("Confirm Delivery Fee", fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, color = colors.warningText)
                Text("Current fee ${nairaExact(order.num("delivery_fee"))}", fontFamily = InterFamily, color = colors.text)
                if (order.bool("is_bulk_order")) {
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        FilterTab("Motorcycle", deliveryType == "motorcycle") { deliveryType = "motorcycle" }
                        FilterTab("Truck", deliveryType == "truck") { deliveryType = "truck" }
                    }
                }
                AdminField(fee.ifBlank { order.num("delivery_fee").toString() }, { fee = it }, "Fee (₦)")
                AdminPrimaryButton("Confirm fee", onClick = {
                    vm.act(reload = { reload() }) {
                        confirmDeliveryFee(id, buildMap {
                            put("delivery_fee", fee.ifBlank { order.num("delivery_fee").toString() }.toDoubleOrNull() ?: 0.0)
                            if (order.bool("is_bulk_order")) put("delivery_type", deliveryType)
                        })
                    }
                })
            }
        }
        if (order.str("payment_method") == "bank_transfer") {
            AdminCard {
                Text("Verify Payment", fontFamily = PoppinsFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
                    AdminPrimaryButton("Verified", onClick = { vm.act(reload = { reload() }) { verifyPayment(id, mapOf("payment_status" to "verified")) } }, modifier = Modifier.weight(1f))
                    AdminOutlineButton("Failed", onClick = { vm.act(reload = { reload() }) { verifyPayment(id, mapOf("payment_status" to "failed")) } }, modifier = Modifier.weight(1f).fillMaxWidth(), danger = true)
                }
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
                    AdminOutlineButton("Pending", onClick = { vm.act(reload = { reload() }) { verifyPayment(id, mapOf("payment_status" to "pending")) } }, modifier = Modifier.weight(1f).fillMaxWidth())
                    AdminOutlineButton("Refunded", onClick = { vm.act(reload = { reload() }) { verifyPayment(id, mapOf("payment_status" to "refunded")) } }, modifier = Modifier.weight(1f).fillMaxWidth())
                }
            }
        }
        val next = detail?.str("next_status").orEmpty()
        val prev = detail?.str("prev_status").orEmpty()
        val unpicked = order.arr("items").count { !it.bool("is_picked") }
        AdminCard {
            Text("Order status", fontFamily = PoppinsFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
            if (order.str("status") == "cancelled") {
                Text("This order has been cancelled.", fontFamily = InterFamily, color = colors.danger)
                if (prev.isNotBlank()) AdminPrimaryButton("Restore Order", onClick = { vm.act(reload = { reload() }) { reverseOrder(id, mapOf("status" to prev)) } })
            } else {
                if (next.isNotBlank()) {
                    Text("Advance order to ${prettyStatus(next)}", fontFamily = InterFamily, color = colors.muted)
                    if (next in listOf("paid", "shipped") && unpicked > 0) {
                        Text("$unpicked item(s) still unpicked — verify all items before advancing.", fontFamily = InterFamily, fontSize = 12.sp, color = colors.warningText)
                    }
                    AdminPrimaryButton("Advance to ${prettyStatus(next)}", onClick = { vm.act(reload = { reload() }) { updateOrderStatus(id, mapOf("status" to next)) } })
                }
                if (prev.isNotBlank()) AdminOutlineButton("Reverse to ${prettyStatus(prev)}", onClick = { vm.act(reload = { reload() }) { reverseOrder(id, mapOf("status" to prev)) } }, modifier = Modifier.fillMaxWidth())
                if (order.str("status") !in listOf("delivered", "cancelled")) {
                    AdminOutlineButton("Cancel Order", onClick = { confirmCancel = true }, modifier = Modifier.fillMaxWidth(), danger = true)
                }
            }
        }
        val items = order.arr("items")
        val pickedCount = items.count { it.bool("is_picked") }
        AdminPanel {
            Row(Modifier.fillMaxWidth().padding(16.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Text("Order Items", fontFamily = PoppinsFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
                Text("$pickedCount / ${items.size} picked", fontFamily = InterFamily, fontSize = 12.sp, color = colors.muted)
            }
            Row(Modifier.padding(horizontal = 16.dp), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                AdminOutlineButton("Select all", onClick = { vm.act(reload = { reload() }) { markAllPicked(id, mapOf("picked" to true)) } })
                AdminOutlineButton("Clear picks", onClick = { vm.act(reload = { reload() }) { markAllPicked(id, mapOf("picked" to false)) } })
            }
            items.forEach { item ->
                val picked = item.bool("is_picked")
                Row(
                    Modifier.fillMaxWidth().clickable { vm.act(reload = { reload() }) { togglePicked(id, item.long("id")) } }.padding(16.dp),
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Checkbox(checked = picked, onCheckedChange = { vm.act(reload = { reload() }) { togglePicked(id, item.long("id")) } })
                    AdminThumb(item.str("image").ifBlank { item.str("image_url") }, item.str("name"), 48.dp)
                    Spacer(Modifier.width(12.dp))
                    Column(Modifier.weight(1f)) {
                        Text(
                            item.str("name").ifBlank { "Deleted Item" },
                            fontFamily = InterFamily,
                            fontWeight = FontWeight.Medium,
                            color = colors.text,
                            textDecoration = if (picked) TextDecoration.LineThrough else TextDecoration.None,
                        )
                        Text("Qty ${item.int("quantity")} · ${nairaExact(item.num("line_total"))}", fontFamily = InterFamily, fontSize = 12.sp, color = colors.muted)
                    }
                }
                HorizontalDivider(color = colors.divider)
            }
            Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text("Subtotal", color = colors.muted, fontFamily = InterFamily)
                    Text(nairaExact(order.num("total_amount") - order.num("delivery_fee")), color = colors.text, fontFamily = InterFamily)
                }
                if (order.str("delivery_method") == "delivery") {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("Delivery", color = colors.muted, fontFamily = InterFamily)
                        Text(nairaExact(order.num("delivery_fee")), color = colors.text, fontFamily = InterFamily)
                    }
                }
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text("Grand Total", fontWeight = FontWeight.Bold, color = colors.text, fontFamily = InterFamily)
                    Text(nairaExact(order.num("total_amount")), fontWeight = FontWeight.Bold, color = colors.text, fontFamily = InterFamily)
                }
            }
        }
    }
    if (confirmCancel) {
        ConfirmDialog("Cancel this order?", "The customer will be notified.", "Cancel order", danger = true, onDismiss = { confirmCancel = false }, onConfirm = {
            confirmCancel = false
            vm.act(reload = { reload() }) { updateOrderStatus(id, mapOf("status" to "cancelled")) }
        })
    }
}

@Composable
private fun ItemsScreen(vm: AdminViewModel) {
    val pageError by vm.pageError.collectAsState()
    val colors = LocalAdminColors.current
    var search by remember { mutableStateOf("") }
    var stock by remember { mutableStateOf("") }
    var visibility by remember { mutableStateOf("") }
    var sort by remember { mutableStateOf("newest") }
    var categoryId by remember { mutableStateOf("") }
    var page by remember { mutableStateOf(1) }
    var editing by remember { mutableStateOf<JsonObject?>(null) }
    val payload = pagePayload(vm, "items")
    val payloadKey by vm.payloadKey.collectAsState()
    val rawPayload by vm.payload.collectAsState()
    var categoryOptions by remember { mutableStateOf(listOf<JsonObject>()) }
    var catsReady by remember { mutableStateOf(false) }
    val context = LocalContext.current
    fun reload(nextPage: Int = 1) {
        page = nextPage
        vm.load("items:$search:$stock:$visibility:$sort:$categoryId:$nextPage", append = nextPage > 1) {
            items(buildMap {
                put("page", nextPage.toString())
                put("per_page", "40")
                put("sort", sort)
                if (search.isNotBlank()) put("search", search)
                if (stock.isNotBlank()) put("stock_status", stock)
                if (visibility.isNotBlank()) put("visibility", visibility)
                if (categoryId.isNotBlank()) put("category_id", categoryId)
            })
        }
    }
    LaunchedEffect(Unit) { vm.load("item-filter-cats") { categories(mapOf("per_page" to "100")) } }
    LaunchedEffect(rawPayload, payloadKey, pageError) {
        if (payloadKey.startsWith("item-filter-cats") && rawPayload != null) {
            categoryOptions = rawPayload?.arr("categories").orEmpty()
            catsReady = true
        } else if (!catsReady && pageError != null) {
            catsReady = true
        }
    }
    LaunchedEffect(catsReady, stock, visibility, sort, categoryId) { if (catsReady) reload(1) }
    LaunchedEffect(search) { delay(350); if (catsReady) reload(1) }
    if (editing != null) {
        ItemEditor(vm, editing!!, onClose = { editing = null; reload(1) })
        return
    }
    Column(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
        AdminPageHeader("Items", "Manage your product inventory.")
        AdminField(search, { search = it }, "Search items", placeholder = "Search items...")
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.horizontalScroll(rememberScrollState())) {
            listOf("" to "All", "in_stock" to "In stock", "low_stock" to "Low stock", "out_of_stock" to "Out of stock").forEach { (value, label) ->
                FilterTab(label, stock == value) { stock = value }
            }
        }
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.horizontalScroll(rememberScrollState())) {
            listOf("" to "All visibility", "visible" to "Visible", "hidden" to "Hidden").forEach { (value, label) ->
                FilterTab(label, visibility == value) { visibility = value }
            }
        }
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.horizontalScroll(rememberScrollState())) {
            listOf("newest" to "Newest", "oldest" to "Oldest", "name_asc" to "Name A-Z", "name_desc" to "Name Z-A", "price_asc" to "Price Low-High", "price_desc" to "Price High-Low", "stock_asc" to "Stock Low-High").forEach { (value, label) ->
                FilterTab(label, sort == value) { sort = value }
            }
        }
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.horizontalScroll(rememberScrollState())) {
            FilterTab("All categories", categoryId.isBlank()) { categoryId = "" }
            categoryOptions.forEach { category ->
                FilterTab(category.str("name"), categoryId == category.long("id").toString()) { categoryId = category.long("id").toString() }
            }
        }
        AdminPrimaryButton("Add Item", onClick = { editing = JsonObject() })
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
            AdminOutlineButton("Manage Variations", onClick = {
                context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse("https://mdelightsingerstores.com/admin/items/variations/manage")))
            }, modifier = Modifier.weight(1f))
            AdminOutlineButton("Missing Images", onClick = {
                context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse("https://mdelightsingerstores.com/admin/items/missing-images")))
            }, modifier = Modifier.weight(1f))
        }
        if (pageError != null && payload == null) ErrorState(pageError!!, onRetry = { reload(1) })
        LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.weight(1f)) {
            val list = payload?.arr("items").orEmpty()
            if (list.isEmpty() && payload != null) item { EmptyState("No items found.") }
            items(list, key = { it.long("id") }) { item ->
                AdminCard(Modifier.clickable { editing = item }) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        AdminThumb(item.str("image_url").ifBlank { item.str("own_image_url") }.ifBlank { item.str("image") }, item.str("name"))
                        Spacer(Modifier.width(12.dp))
                        Column(Modifier.weight(1f)) {
                            Text(item.str("display_name").ifBlank { item.str("name") }, fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, fontSize = 14.sp, color = colors.text)
                            Text("${nairaExact(item.num("selling_price"))} · qty ${item.int("quantity")} · ${prettyStatus(item.str("stock_status"))}", fontFamily = InterFamily, fontSize = 12.sp, color = colors.muted)
                            Text(item.str("category_name").ifBlank { "Uncategorised" }, fontFamily = InterFamily, fontSize = 12.sp, color = colors.muted)
                        }
                    }
                }
            }
            item { LoadMoreButton((payload?.page() ?: 1) < (payload?.lastPage() ?: 1)) { reload(page + 1) } }
        }
    }
}

@Composable
private fun ItemEditor(vm: AdminViewModel, item: JsonObject, onClose: () -> Unit) {
    val colors = LocalAdminColors.current
    var name by remember { mutableStateOf(item.str("name")) }
    var display by remember { mutableStateOf(item.str("display_name")) }
    var categoryId by remember { mutableStateOf(item.long("category_id").takeIf { it > 0 }?.toString().orEmpty()) }
    var cost by remember { mutableStateOf(item.num("cost_price").takeIf { it > 0 }?.toString().orEmpty()) }
    var price by remember { mutableStateOf(item.num("selling_price").takeIf { it > 0 }?.toString().orEmpty()) }
    var qty by remember { mutableStateOf(item.int("quantity").toString()) }
    var description by remember { mutableStateOf(item.str("description")) }
    var barcodes by remember { mutableStateOf(item.strings("barcodes").joinToString(", ")) }
    var visible by remember { mutableStateOf(if (item.has("is_visible_online")) item.bool("is_visible_online") else true) }
    var confirmDelete by remember { mutableStateOf(false) }
    val categoriesPayload = pagePayload(vm, "item-cats")
    LaunchedEffect(Unit) { vm.load("item-cats") { categories(mapOf("per_page" to "100")) } }
    val id = item.long("id")
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        TextButton(onClick = onClose) { Text("Back", color = EmeraldDark, fontFamily = InterFamily) }
        AdminPageHeader(if (id > 0) "Edit item" else "Add Item", "Update product details.")
        if (id > 0) AdminThumb(item.str("image_url").ifBlank { item.str("own_image_url") }.ifBlank { item.str("image") }, item.str("name"), 72.dp)
        AdminField(name, { name = it }, "Name")
        AdminField(display, { display = it }, "Display name")
        AdminField(categoryId, { categoryId = it }, "Category")
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.horizontalScroll(rememberScrollState())) {
            categoriesPayload?.arr("categories").orEmpty().forEach { category ->
                FilterTab(category.str("name"), categoryId == category.long("id").toString()) { categoryId = category.long("id").toString() }
            }
        }
        AdminField(cost, { cost = it }, "Cost price")
        AdminField(price, { price = it }, "Selling price")
        AdminField(qty, { qty = it }, "Quantity")
        AdminField(description, { description = it }, "Description", singleLine = false)
        AdminField(barcodes, { barcodes = it }, "Barcodes, comma separated")
        FilterTab(if (visible) "Visible online" else "Hidden online", visible) { visible = !visible }
        AdminPrimaryButton("Save", onClick = {
            val body = mapOf(
                "name" to name,
                "display_name" to display,
                "category_id" to (categoryId.toLongOrNull() ?: 0),
                "cost_price" to (cost.toDoubleOrNull() ?: 0.0),
                "selling_price" to (price.toDoubleOrNull() ?: 0.0),
                "quantity" to (qty.toIntOrNull() ?: 0),
                "description" to description,
                "barcodes_text" to barcodes,
                "is_visible_online" to visible,
            )
            vm.act(reload = { onClose() }) { if (id > 0) updateItem(id, body) else createItem(body) }
        })
        if (id > 0) AdminOutlineButton("Delete", onClick = { confirmDelete = true }, modifier = Modifier.fillMaxWidth(), danger = true)
        Text("Tap a category chip or type the category ID.", color = colors.muted, fontFamily = InterFamily, fontSize = 12.sp)
    }
    if (confirmDelete) {
        ConfirmDialog("Delete this item?", "This cannot be undone.", "Delete", danger = true, onDismiss = { confirmDelete = false }, onConfirm = {
            confirmDelete = false
            vm.act(reload = { onClose() }) { deleteItem(id) }
        })
    }
}

@Composable
private fun CategoriesScreen(vm: AdminViewModel) {
    val pageError by vm.pageError.collectAsState()
    val colors = LocalAdminColors.current
    var search by remember { mutableStateOf("") }
    var sort by remember { mutableStateOf("newest") }
    var name by remember { mutableStateOf("") }
    var description by remember { mutableStateOf("") }
    var editing by remember { mutableStateOf<JsonObject?>(null) }
    var confirm by remember { mutableStateOf<JsonObject?>(null) }
    val payload = pagePayload(vm, "categories")
    fun reload() = vm.load("categories:$search:$sort") {
        categories(buildMap {
            put("per_page", "100")
            if (search.isNotBlank()) put("search", search)
            put("sort", sort)
        })
    }
    LaunchedEffect(sort) { reload() }
    LaunchedEffect(search) { delay(350); reload() }
    Column(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        AdminPageHeader("Categories", "Organize your products into categories.")
        AdminField(search, { search = it }, "Search categories", placeholder = "Search categories...")
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            FilterTab("Newest First", sort == "newest") { sort = "newest" }
            FilterTab("Most Popular", sort == "popular") { sort = "popular" }
        }
        AdminField(name, { name = it }, if (editing == null) "New category name" else "Category name")
        AdminField(description, { description = it }, "Description")
        AdminPrimaryButton(if (editing == null) "Add Category" else "Save category", onClick = {
            val body = mapOf("name" to name, "description" to description, "is_active" to true, "show_on_home" to true)
            val id = editing?.long("id") ?: 0
            vm.act(reload = { name = ""; description = ""; editing = null; reload() }) {
                if (id > 0) updateCategory(id, body) else createCategory(body)
            }
        })
        if (editing != null) TextButton(onClick = { editing = null; name = ""; description = "" }) { Text("Cancel edit", color = colors.muted) }
        if (pageError != null && payload == null) ErrorState(pageError!!, onRetry = { reload() })
        LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.weight(1f)) {
            val list = payload?.arr("categories").orEmpty()
            if (list.isEmpty() && payload != null) item { EmptyState("No categories found.") }
            items(list, key = { it.long("id") }) { category ->
                AdminCard {
                    Text(category.str("name"), fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
                    Text("${category.int("items_count")} items · ${if (category.bool("is_active")) "Active" else "Inactive"} · ${if (category.bool("show_on_home")) "Shown on home" else "Hidden from home"}", fontFamily = InterFamily, fontSize = 12.sp, color = colors.muted)
                    Row(horizontalArrangement = Arrangement.spacedBy(4.dp)) {
                        TextButton(onClick = { editing = category; name = category.str("name"); description = category.str("description") }) { Text("Edit", color = EmeraldDark) }
                        TextButton(onClick = {
                            vm.act(reload = { reload() }) {
                                updateCategory(
                                    category.long("id"),
                                    mapOf(
                                        "name" to category.str("name"),
                                        "description" to category.str("description"),
                                        "is_active" to !category.bool("is_active"),
                                        "show_on_home" to category.bool("show_on_home"),
                                    ),
                                )
                            }
                        }) { Text(if (category.bool("is_active")) "Deactivate" else "Activate", color = EmeraldDark) }
                    }
                    Row(horizontalArrangement = Arrangement.spacedBy(4.dp)) {
                        TextButton(onClick = {
                            vm.act(reload = { reload() }) {
                                updateCategory(
                                    category.long("id"),
                                    mapOf(
                                        "name" to category.str("name"),
                                        "description" to category.str("description"),
                                        "is_active" to category.bool("is_active"),
                                        "show_on_home" to !category.bool("show_on_home"),
                                    ),
                                )
                            }
                        }) { Text(if (category.bool("show_on_home")) "Hide from home" else "Show on home", color = EmeraldDark) }
                        TextButton(onClick = { confirm = category }) { Text("Delete", color = colors.danger) }
                    }
                }
            }
        }
    }
    confirm?.let { category ->
        ConfirmDialog("Delete ${category.str("name")}?", "Categories with items cannot be deleted.", "Delete", danger = true, onDismiss = { confirm = null }, onConfirm = {
            confirm = null
            vm.act(reload = { reload() }) { deleteCategory(category.long("id")) }
        })
    }
}

@Composable
private fun RevenueScreen(vm: AdminViewModel) {
    val pageError by vm.pageError.collectAsState()
    val colors = LocalAdminColors.current
    var range by remember { mutableStateOf("this_month") }
    var fromDate by remember { mutableStateOf("") }
    var toDate by remember { mutableStateOf("") }
    val payload = pagePayload(vm, "revenue")
    fun reload() = vm.load("revenue:$range:$fromDate:$toDate") {
        revenue(buildMap {
            put("range", range)
            if (range == "custom") {
                if (fromDate.isNotBlank()) put("from_date", fromDate)
                if (toDate.isNotBlank()) put("to_date", toDate)
            }
        })
    }
    LaunchedEffect(range) { if (range != "custom") reload() }
    val filters = listOf(
        "today" to "Today", "yesterday" to "Yesterday", "last_7_days" to "Last 7 Days", "last_14_days" to "Last 14 Days",
        "last_30_days" to "Last 30 Days", "last_90_days" to "Last 90 Days", "this_month" to "This Month", "last_month" to "Last Month",
        "this_year" to "This Year", "last_year" to "Last Year", "all_time" to "All Time", "custom" to "Custom Range",
    )
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
        AdminPageHeader("Revenue Overview", if (range == "all_time") "Showing all time data" else prettyStatus(range))
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.horizontalScroll(rememberScrollState())) {
            filters.forEach { (value, label) -> FilterTab(label, range == value) { range = value } }
        }
        if (range == "custom") {
            AdminField(fromDate, { fromDate = it }, "From", placeholder = "YYYY-MM-DD")
            AdminField(toDate, { toDate = it }, "To", placeholder = "YYYY-MM-DD")
            AdminPrimaryButton("Apply", onClick = { reload() })
        }
        if (pageError != null && payload == null) ErrorState(pageError!!, onRetry = { reload() })
        StatCard("Total revenue", nairaExact(payload?.num("total_revenue") ?: 0.0), Modifier.fillMaxWidth(), Icons.Default.Payments, EmeraldDark, androidx.compose.ui.graphics.Color(0xFFECFDF5))
        StatCard("Paid orders", payload?.int("total_orders")?.toString() ?: "0", Modifier.fillMaxWidth(), Icons.Default.Receipt, EmeraldDark, androidx.compose.ui.graphics.Color(0xFFECFDF5))
        payload?.obj("breakdown")?.let { breakdown ->
            AdminCard {
                Text("Pickup ${nairaExact(breakdown.num("pickup"))}", fontFamily = InterFamily, color = colors.text)
                Text("Bank transfer ${nairaExact(breakdown.num("bank_transfer"))}", fontFamily = InterFamily, color = colors.text)
                Text("Delivery ${nairaExact(breakdown.num("delivery"))}", fontFamily = InterFamily, color = colors.text)
            }
        }
        payload?.arr("agent_revenue").orEmpty().forEach { agent ->
            AdminCard {
                Text(agent.str("name"), fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
                Text("${nairaExact(agent.num("revenue"))} · ${agent.int("orders_count")} orders · ${agent.num("percentage")}%", fontFamily = InterFamily, fontSize = 13.sp, color = colors.muted)
            }
        }
    }
}

@Composable
private fun CustomersScreen(vm: AdminViewModel) {
    val pageError by vm.pageError.collectAsState()
    val colors = LocalAdminColors.current
    var search by remember { mutableStateOf("") }
    var status by remember { mutableStateOf("") }
    var confirmPurge by remember { mutableStateOf(false) }
    val payload = pagePayload(vm, "customers")
    fun reload() = vm.load("customers:$search:$status") {
        customers(buildMap {
            put("per_page", "50")
            if (search.isNotBlank()) put("search", search)
            if (status.isNotBlank()) put("status", status)
        })
    }
    LaunchedEffect(status) { reload() }
    LaunchedEffect(search) { delay(350); reload() }
    val counts = payload?.obj("counts")
    Column(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        AdminPageHeader("Customer accounts", "Review shopper signups, including unverified accounts.")
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.horizontalScroll(rememberScrollState())) {
            FilterTab("All ${counts?.int("all") ?: ""}", status == "") { status = "" }
            FilterTab("Unverified ${counts?.int("unverified") ?: ""}", status == "unverified") { status = "unverified" }
            FilterTab("Verified ${counts?.int("verified") ?: ""}", status == "verified") { status = "verified" }
        }
        AdminField(search, { search = it }, "Search customers", placeholder = "Search customers...")
        if ((counts?.int("purgeable") ?: 0) > 0) {
            AdminOutlineButton("Delete unverified spam (${counts?.int("purgeable")})", onClick = { confirmPurge = true }, modifier = Modifier.fillMaxWidth(), danger = true)
        }
        if (pageError != null && payload == null) {
            ErrorState(pageError!!, onRetry = { reload() })
            val customersContext = LocalContext.current
            AdminOutlineButton("Open customers on website", onClick = {
                customersContext.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse("https://mdelightsingerstores.com/admin/customers")))
            }, modifier = Modifier.fillMaxWidth())
        }
        LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.weight(1f)) {
            val list = payload?.arr("customers").orEmpty()
            if (list.isEmpty() && payload != null) item { EmptyState("No customers found.") }
            items(list, key = { it.long("id") }) { customer ->
                AdminCard {
                    Text(customer.str("name"), fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
                    Text("${customer.str("email")} · ${customer.str("phone")}", fontFamily = InterFamily, fontSize = 12.sp, color = colors.muted)
                    Text("${customer.int("orders_count")} orders · ${if (customer.bool("is_active")) "active" else "inactive"} · ${if (customer.str("email_verified_at").isBlank()) "unverified" else "verified"}", fontFamily = InterFamily, fontSize = 12.sp, color = colors.muted)
                    Row {
                        TextButton(onClick = { vm.act(reload = { reload() }) { deactivateCustomer(customer.long("id")) } }) { Text("Deactivate", color = EmeraldDark) }
                        TextButton(onClick = { vm.act(reload = { reload() }) { deleteCustomer(customer.long("id")) } }) { Text("Delete", color = colors.danger) }
                    }
                }
            }
        }
    }
    if (confirmPurge) {
        ConfirmDialog("Delete unverified spam?", "Unverified customer accounts with no orders will be deleted.", "Delete", danger = true, onDismiss = { confirmPurge = false }, onConfirm = {
            confirmPurge = false
            vm.act(reload = { reload() }) { purgeUnverified() }
        })
    }
}

@Composable
private fun UsersScreen(vm: AdminViewModel) {
    val pageError by vm.pageError.collectAsState()
    val colors = LocalAdminColors.current
    var search by remember { mutableStateOf("") }
    var name by remember { mutableStateOf("") }
    var email by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var role by remember { mutableStateOf("agent") }
    var editing by remember { mutableStateOf<JsonObject?>(null) }
    val payload = pagePayload(vm, "users")
    fun reload() = vm.load("users:$search") { users(if (search.isBlank()) emptyMap() else mapOf("search" to search)) }
    LaunchedEffect(search) { delay(350); reload() }
    Column(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        AdminPageHeader("Users & Agents", "Manage users, agents, and their permissions.")
        AdminField(search, { search = it }, "Search users", placeholder = "Search users...")
        AdminField(name, { name = it }, "Name")
        AdminField(email, { email = it }, "Email")
        if (editing == null) AdminField(password, { password = it }, "Password")
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            FilterTab("Agent", role == "agent") { role = "agent" }
            FilterTab("Admin", role == "admin") { role = "admin" }
        }
        AdminPrimaryButton(if (editing == null) "Add User" else "Save user", onClick = {
            val id = editing?.long("id") ?: 0
            val body = mutableMapOf<String, Any?>("name" to name, "email" to email, "role" to role, "is_active" to true)
            if (id == 0L) body["password"] = password
            vm.act(reload = { name = ""; email = ""; password = ""; editing = null; reload() }) {
                if (id > 0) updateUser(id, body) else createUser(body)
            }
        })
        if (pageError != null && payload == null) ErrorState(pageError!!, onRetry = { reload() })
        LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.weight(1f)) {
            val list = payload?.arr("users").orEmpty()
            if (list.isEmpty() && payload != null) item { EmptyState("No staff users found.") }
            items(list, key = { it.long("id") }) { user ->
                AdminCard {
                    Text("${user.str("name")} · ${prettyStatus(user.str("role"))}", fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
                    Text(user.str("email"), fontFamily = InterFamily, fontSize = 12.sp, color = colors.muted)
                    Text("${user.int("processed_orders_count")} orders · ${if (user.bool("is_active")) "active" else "inactive"}", fontFamily = InterFamily, fontSize = 12.sp, color = colors.muted)
                    Row(horizontalArrangement = Arrangement.spacedBy(4.dp)) {
                        TextButton(onClick = { editing = user; name = user.str("name"); email = user.str("email"); role = user.str("role").ifBlank { "agent" } }) { Text("Edit", color = EmeraldDark) }
                        TextButton(onClick = { vm.act { resetUserPassword(user.long("id")) } }) { Text("Send reset link", color = EmeraldDark) }
                    }
                    Row(horizontalArrangement = Arrangement.spacedBy(4.dp)) {
                        if (user.bool("is_active")) {
                            TextButton(onClick = {
                                vm.act(reload = { reload() }) {
                                    updateUser(user.long("id"), mapOf("name" to user.str("name"), "email" to user.str("email"), "role" to user.str("role"), "is_active" to false))
                                }
                            }) { Text("Deactivate", color = colors.warningText) }
                        } else {
                            TextButton(onClick = { vm.act(reload = { reload() }) { recoverUser(user.long("id")) } }) { Text("Recover account", color = EmeraldDark) }
                        }
                        TextButton(onClick = { vm.act(reload = { reload() }) { deleteUser(user.long("id")) } }) { Text("Delete", color = colors.danger) }
                    }
                }
            }
        }
    }
}

@Composable
private fun ComplaintsScreen(vm: AdminViewModel) {
    val pageError by vm.pageError.collectAsState()
    val detail by vm.detail.collectAsState()
    val colors = LocalAdminColors.current
    var search by remember { mutableStateOf("") }
    var status by remember { mutableStateOf("") }
    var openId by remember { mutableStateOf<Long?>(null) }
    var reply by remember { mutableStateOf("") }
    val payload = pagePayload(vm, "complaints")
    fun reload() = vm.load("complaints:$search:$status") {
        complaints(buildMap {
            if (search.isNotBlank()) put("search", search)
            if (status.isNotBlank()) put("status", status)
        })
    }
    LaunchedEffect(status) { reload() }
    LaunchedEffect(search) { delay(350); reload() }
    if (openId != null) {
        LaunchedEffect(openId) { vm.loadDetail { complaint(openId!!) } }
        val complaint = detail?.obj("complaint")
        Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
            TextButton(onClick = { openId = null }) { Text("Back", color = EmeraldDark) }
            AdminPageHeader(complaint?.str("subject").orEmpty().ifBlank { "Complaint" }, complaint?.str("customer_name").orEmpty())
            StatusChip(complaint?.str("status").orEmpty())
            AdminCard { Text(complaint?.str("message").orEmpty(), fontFamily = InterFamily, color = colors.text) }
            complaint?.arr("replies").orEmpty().forEach {
                AdminCard { Text("${it.str("sender_name")}: ${it.str("message")}", fontFamily = InterFamily, color = colors.secondary) }
            }
            AdminField(reply, { reply = it }, "Reply", singleLine = false)
            AdminPrimaryButton("Send reply", onClick = {
                vm.act(reload = { reply = ""; vm.loadDetail { complaint(openId!!) } }) { replyComplaint(openId!!, mapOf("message" to reply)) }
            })
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.horizontalScroll(rememberScrollState())) {
                FilterTab("Open", complaint?.str("status") == "open") { vm.act(reload = { vm.loadDetail { complaint(openId!!) } }) { updateComplaintStatus(openId!!, mapOf("status" to "open")) } }
                FilterTab("In Progress", complaint?.str("status") == "in_progress") { vm.act(reload = { vm.loadDetail { complaint(openId!!) } }) { updateComplaintStatus(openId!!, mapOf("status" to "in_progress")) } }
                FilterTab("Resolved", complaint?.str("status") == "resolved") { vm.act(reload = { vm.loadDetail { complaint(openId!!) } }) { updateComplaintStatus(openId!!, mapOf("status" to "resolved")) } }
            }
        }
        return
    }
    Column(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        AdminPageHeader("Customer Complaints", "View and manage customer support tickets.")
        AdminField(search, { search = it }, "Search complaints", placeholder = "Search complaints...")
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.horizontalScroll(rememberScrollState())) {
            FilterTab("All", status == "") { status = "" }
            FilterTab("Open", status == "open") { status = "open" }
            FilterTab("In Progress", status == "in_progress") { status = "in_progress" }
            FilterTab("Resolved", status == "resolved") { status = "resolved" }
        }
        if (pageError != null && payload == null) ErrorState(pageError!!, onRetry = { reload() })
        LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.weight(1f)) {
            val list = payload?.arr("complaints").orEmpty()
            if (list.isEmpty() && payload != null) item { EmptyState("No complaints found.") }
            items(list, key = { it.long("id") }) { complaint ->
                AdminCard(Modifier.clickable { openId = complaint.long("id") }) {
                    Text(complaint.str("subject"), fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
                    Text("${prettyStatus(complaint.str("status"))} · ${complaint.str("customer_name")}", fontFamily = InterFamily, fontSize = 12.sp, color = colors.muted)
                }
            }
        }
    }
}

@Composable
private fun ChatScreen(vm: AdminViewModel) {
    val pageError by vm.pageError.collectAsState()
    val detail by vm.detail.collectAsState()
    val colors = LocalAdminColors.current
    var openId by remember { mutableStateOf<Long?>(null) }
    var message by remember { mutableStateOf("") }
    val payload = pagePayload(vm, "chat")
    LaunchedEffect(Unit) { vm.load("chat") { chats() } }
    if (openId != null) {
        LaunchedEffect(openId) { vm.loadDetail { chat(openId!!) } }
        Column(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
            TextButton(onClick = { openId = null; vm.load("chat") { chats() } }) { Text("Back", color = EmeraldDark) }
            AdminPageHeader(detail?.obj("chat")?.str("customer_name").orEmpty().ifBlank { "Chat" }, "Reply to the customer.")
            LazyColumn(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                items(detail?.arr("messages").orEmpty()) { msg ->
                    AdminCard { Text("${msg.str("sender_name")}: ${msg.str("message")}", fontFamily = InterFamily, color = colors.text) }
                }
            }
            payload?.arr("quick_responses").orEmpty().take(6).forEach { quick ->
                TextButton(onClick = { message = quick.str("message") }) { Text(quick.str("title"), color = EmeraldDark) }
            }
            AdminField(message, { message = it }, "Reply")
            AdminPrimaryButton("Send", onClick = {
                vm.act(reload = { message = ""; vm.loadDetail { chat(openId!!) } }) { sendChat(openId!!, mapOf("message" to message)) }
            })
        }
        return
    }
    Column(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        AdminPageHeader("Chat", "Customer conversations.")
        if (pageError != null && payload == null) ErrorState(pageError!!, onRetry = { vm.load("chat") { chats() } })
        LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.weight(1f)) {
            val list = payload?.arr("chats").orEmpty()
            if (list.isEmpty() && payload != null) item { EmptyState("No open chats.") }
            items(list, key = { it.long("id") }) { chat ->
                AdminCard(Modifier.clickable { openId = chat.long("id") }) {
                    Text(chat.str("customer_name"), fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
                    Text(chat.str("last_message"), fontFamily = InterFamily, fontSize = 12.sp, color = colors.muted)
                    if (chat.int("unread") > 0) Text("${chat.int("unread")} unread", fontFamily = InterFamily, fontSize = 12.sp, color = EmeraldDark)
                }
            }
        }
    }
}

@Composable
private fun QuickResponsesScreen(vm: AdminViewModel) {
    val colors = LocalAdminColors.current
    var title by remember { mutableStateOf("") }
    var message by remember { mutableStateOf("") }
    val payload = pagePayload(vm, "chat")
    fun reload() = vm.load("chat") { chats() }
    LaunchedEffect(Unit) { reload() }
    Column(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        AdminPageHeader("Quick Responses", "Saved replies for customer chat.")
        AdminField(title, { title = it }, "Title")
        AdminField(message, { message = it }, "Message", singleLine = false)
        AdminPrimaryButton("Add quick response", onClick = { vm.act(reload = { title = ""; message = ""; reload() }) { createQuickResponse(mapOf("title" to title, "message" to message)) } })
        LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.weight(1f)) {
            items(payload?.arr("quick_responses").orEmpty()) { quick ->
                AdminCard {
                    Text(quick.str("title"), fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
                    Text(quick.str("message"), fontFamily = InterFamily, color = colors.secondary)
                    TextButton(onClick = { vm.act(reload = { reload() }) { deleteQuickResponse(quick.long("id")) } }) { Text("Delete", color = colors.danger) }
                }
            }
        }
    }
}

@Composable
private fun LocationsScreen(vm: AdminViewModel) {
    val pageError by vm.pageError.collectAsState()
    val colors = LocalAdminColors.current
    var search by remember { mutableStateOf("") }
    var name by remember { mutableStateOf("") }
    var cost by remember { mutableStateOf("") }
    var motorcycle by remember { mutableStateOf("") }
    var truck by remember { mutableStateOf("") }
    var editing by remember { mutableStateOf<JsonObject?>(null) }
    val payload = pagePayload(vm, "locations")
    fun reload() = vm.load("locations:$search") { deliveryLocations(search.ifBlank { null }) }
    LaunchedEffect(search) { delay(350); reload() }
    Column(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        AdminPageHeader("Delivery Locations", "Manage delivery areas and costs.")
        AdminField(search, { search = it }, "Search delivery locations", placeholder = "Search delivery locations...")
        AdminField(name, { name = it }, "Location name")
        AdminField(cost, { cost = it }, "Cost")
        AdminField(motorcycle, { motorcycle = it }, "Motorcycle rate")
        AdminField(truck, { truck = it }, "Truck rate")
        AdminPrimaryButton(if (editing == null) "Add location" else "Save location", onClick = {
            val body = mapOf(
                "name" to name,
                "cost" to (cost.toDoubleOrNull() ?: 0.0),
                "motorcycle_rate" to motorcycle.toDoubleOrNull(),
                "truck_rate" to truck.toDoubleOrNull(),
                "is_active" to true,
            )
            val id = editing?.long("id") ?: 0
            vm.act(reload = { name = ""; cost = ""; motorcycle = ""; truck = ""; editing = null; reload() }) {
                if (id > 0) updateDeliveryLocation(id, body) else createDeliveryLocation(body)
            }
        })
        if (pageError != null && payload == null) ErrorState(pageError!!, onRetry = { reload() })
        LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.weight(1f)) {
            val list = payload?.arr("delivery_locations").orEmpty()
            if (list.isEmpty() && payload != null) item { EmptyState("No delivery locations.") }
            items(list, key = { it.long("id") }) { location ->
                AdminCard {
                    Text(location.str("name"), fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
                    Text(nairaExact(location.num("cost")), fontFamily = InterFamily, color = colors.secondary)
                    Row {
                        TextButton(onClick = {
                            editing = location
                            name = location.str("name")
                            cost = location.num("cost").toString()
                            motorcycle = location.num("motorcycle_rate").takeIf { it > 0 }?.toString().orEmpty()
                            truck = location.num("truck_rate").takeIf { it > 0 }?.toString().orEmpty()
                        }) { Text("Edit", color = EmeraldDark) }
                        TextButton(onClick = { vm.act(reload = { reload() }) { deleteDeliveryLocation(location.long("id")) } }) { Text("Delete", color = colors.danger) }
                    }
                }
            }
        }
    }
}

@Composable
private fun BanksScreen(vm: AdminViewModel) {
    val pageError by vm.pageError.collectAsState()
    val colors = LocalAdminColors.current
    var search by remember { mutableStateOf("") }
    var bank by remember { mutableStateOf("") }
    var accountName by remember { mutableStateOf("") }
    var number by remember { mutableStateOf("") }
    var code by remember { mutableStateOf("") }
    var editing by remember { mutableStateOf<JsonObject?>(null) }
    val payload = pagePayload(vm, "banks")
    fun reload() = vm.load("banks:$search") { bankAccounts(search.ifBlank { null }) }
    LaunchedEffect(search) { delay(350); reload() }
    Column(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        AdminPageHeader("Bank Accounts", "Accounts customers can pay into.")
        AdminField(search, { search = it }, "Search bank accounts", placeholder = "Search bank accounts...")
        AdminField(bank, { bank = it }, "Bank name")
        AdminField(accountName, { accountName = it }, "Account name")
        AdminField(number, { number = it }, "Account number")
        AdminField(code, { code = it }, "Bank code (optional)")
        AdminPrimaryButton(if (editing == null) "Add Account" else "Save account", onClick = {
            val body = mapOf("bank_name" to bank, "account_name" to accountName, "account_number" to number, "bank_code" to code, "is_active" to true)
            val id = editing?.long("id") ?: 0
            vm.act(reload = { bank = ""; accountName = ""; number = ""; code = ""; editing = null; reload() }) {
                if (id > 0) updateBankAccount(id, body) else createBankAccount(body)
            }
        })
        if (pageError != null && payload == null) ErrorState(pageError!!, onRetry = { reload() })
        LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.weight(1f)) {
            val list = payload?.arr("bank_accounts").orEmpty()
            if (list.isEmpty() && payload != null) item { EmptyState("No bank accounts configured.") }
            items(list, key = { it.long("id") }) { account ->
                AdminCard {
                    Text(account.str("bank_name"), fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
                    Text("${account.str("account_name")} · ${account.str("account_number")}", fontFamily = InterFamily, color = colors.secondary)
                    StatusChip(if (account.bool("is_active")) "active" else "inactive")
                    Row {
                        TextButton(onClick = {
                            editing = account
                            bank = account.str("bank_name")
                            accountName = account.str("account_name")
                            number = account.str("account_number")
                            code = account.str("bank_code")
                        }) { Text("Edit", color = EmeraldDark) }
                        TextButton(onClick = {
                            vm.act(reload = { reload() }) {
                                updateBankAccount(
                                    account.long("id"),
                                    mapOf(
                                        "bank_name" to account.str("bank_name"),
                                        "account_name" to account.str("account_name"),
                                        "account_number" to account.str("account_number"),
                                        "bank_code" to account.str("bank_code"),
                                        "is_active" to !account.bool("is_active"),
                                    ),
                                )
                            }
                        }) { Text(if (account.bool("is_active")) "Deactivate" else "Activate", color = EmeraldDark) }
                        TextButton(onClick = { vm.act(reload = { reload() }) { deleteBankAccount(account.long("id")) } }) { Text("Delete", color = colors.danger) }
                    }
                }
            }
        }
    }
}

@Composable
private fun PaymentSettingsScreen(vm: AdminViewModel) {
    val payload = pagePayload(vm, "settings")
    val pageError by vm.pageError.collectAsState()
    LaunchedEffect(Unit) { vm.load("settings") { settings() } }
    val payment = payload?.obj("payment")
    var bank by remember(payment) { mutableStateOf(payment?.str("bank_name").orEmpty()) }
    var accountName by remember(payment) { mutableStateOf(payment?.str("account_name").orEmpty()) }
    var number by remember(payment) { mutableStateOf(payment?.str("account_number").orEmpty()) }
    var code by remember(payment) { mutableStateOf(payment?.str("bank_code").orEmpty()) }
    var fee by remember(payment) { mutableStateOf(payment?.num("delivery_fee")?.let { if (it % 1.0 == 0.0) it.toInt().toString() else it.toString() }.orEmpty()) }
    var instructions by remember(payment) { mutableStateOf(payment?.str("bank_transfer_instructions").orEmpty()) }
    var whatsapp by remember(payment) { mutableStateOf(payment?.str("whatsapp_number").orEmpty()) }
    var facebook by remember(payment) { mutableStateOf(payment?.str("facebook_url").orEmpty()) }
    var instagram by remember(payment) { mutableStateOf(payment?.str("instagram_url").orEmpty()) }
    var x by remember(payment) { mutableStateOf(payment?.str("x_url").orEmpty()) }
    var tiktok by remember(payment) { mutableStateOf(payment?.str("tiktok_url").orEmpty()) }
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        AdminPageHeader("Payment Settings", "Bank Account Details & Delivery Fee")
        if (pageError != null && payload == null) ErrorState(pageError!!, onRetry = { vm.load("settings") { settings() } })
        AdminField(bank, { bank = it }, "Bank Name")
        AdminField(accountName, { accountName = it }, "Account Name")
        AdminField(number, { number = it }, "Account Number")
        AdminField(code, { code = it }, "Bank Code (Optional)")
        AdminField(fee, { fee = it }, "Delivery Fee")
        AdminField(instructions, { instructions = it }, "Bank Transfer Instructions", singleLine = false)
        AdminField(whatsapp, { whatsapp = it }, "WhatsApp Number")
        AdminField(facebook, { facebook = it }, "Facebook URL")
        AdminField(instagram, { instagram = it }, "Instagram URL")
        AdminField(x, { x = it }, "X (Twitter) URL")
        AdminField(tiktok, { tiktok = it }, "TikTok URL")
        AdminPrimaryButton("Save payment settings", onClick = {
            vm.act {
                updatePayment(
                    mapOf(
                        "bank_name" to bank,
                        "account_name" to accountName,
                        "account_number" to number,
                        "bank_code" to code,
                        "delivery_fee" to (fee.toDoubleOrNull() ?: 0.0),
                        "bank_transfer_instructions" to instructions,
                        "whatsapp_number" to whatsapp,
                        "facebook_url" to facebook.ifBlank { null },
                        "instagram_url" to instagram.ifBlank { null },
                        "x_url" to x.ifBlank { null },
                        "tiktok_url" to tiktok.ifBlank { null },
                        "is_active" to true,
                    ),
                )
            }
        })
    }
}

@Composable
private fun DeliverySettingsScreen(vm: AdminViewModel) {
    val payload = pagePayload(vm, "settings")
    val pageError by vm.pageError.collectAsState()
    LaunchedEffect(Unit) { vm.load("settings") { settings() } }
    val delivery = payload?.obj("delivery")
    var message by remember(delivery) { mutableStateOf(delivery?.str("contact_agent_message").orEmpty()) }
    var threshold by remember(delivery) { mutableStateOf(delivery?.int("bulk_quantity_threshold")?.toString().orEmpty()) }
    var phones by remember(delivery) { mutableStateOf(delivery?.strings("contact_agent_phones")?.joinToString(", ").orEmpty()) }
    var whatsapps by remember(delivery) { mutableStateOf(delivery?.strings("contact_agent_whatsapps")?.joinToString(", ").orEmpty()) }
    var showSelector by remember(delivery) { mutableStateOf(delivery?.bool("show_delivery_fee_selector") ?: true) }
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        AdminPageHeader("Delivery Settings", "Delivery Fee & Customer Contact Settings")
        if (pageError != null && payload == null) ErrorState(pageError!!, onRetry = { vm.load("settings") { settings() } })
        val colors = LocalAdminColors.current
        Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.SpaceBetween) {
            Column(Modifier.weight(1f).padding(end = 12.dp)) {
                Text("Show delivery fee selector to customers", fontFamily = InterFamily, fontWeight = FontWeight.Medium, color = colors.text)
                Text("When off, customers will see Contact Agent instead of the delivery area dropdown and fee.", fontFamily = InterFamily, fontSize = 12.sp, color = colors.muted)
            }
            Switch(
                checked = showSelector,
                onCheckedChange = { showSelector = it },
                colors = SwitchDefaults.colors(checkedTrackColor = EmeraldDark),
            )
        }
        AdminField(message, { message = it }, "Contact Message", singleLine = false)
        AdminField(phones, { phones = it }, "Phone Numbers, comma separated")
        AdminField(whatsapps, { whatsapps = it }, "WhatsApp Numbers, comma separated")
        AdminField(threshold, { threshold = it }, "Bulk quantity threshold")
        AdminPrimaryButton("Save delivery settings", onClick = {
            vm.act {
                updateDelivery(
                    mapOf(
                        "show_delivery_fee_selector" to if (showSelector) 1 else 0,
                        "contact_agent_message" to message,
                        "contact_agent_phones" to phones.split(',').map { it.trim() }.filter { it.isNotBlank() },
                        "contact_agent_whatsapps" to whatsapps.split(',').map { it.trim() }.filter { it.isNotBlank() },
                        "bulk_quantity_threshold" to (threshold.toIntOrNull() ?: 1),
                    ),
                )
            }
        })
    }
}

@Composable
private fun DiscountsScreen(vm: AdminViewModel) {
    val pageError by vm.pageError.collectAsState()
    val colors = LocalAdminColors.current
    var search by remember { mutableStateOf("") }
    var name by remember { mutableStateOf("") }
    var description by remember { mutableStateOf("") }
    var percent by remember { mutableStateOf("") }
    var itemIds by remember { mutableStateOf("") }
    var editing by remember { mutableStateOf<JsonObject?>(null) }
    val payload = pagePayload(vm, "discounts")
    fun reload() = vm.load("discounts:$search") { campaigns(if (search.isBlank()) emptyMap() else mapOf("search" to search)) }
    LaunchedEffect(search) { delay(350); reload() }
    Column(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        AdminPageHeader("Discount Campaigns", "Manage discount campaigns and notify interested customers.")
        AdminField(search, { search = it }, "Search campaigns", placeholder = "Search campaigns...")
        AdminField(name, { name = it }, "Campaign name")
        AdminField(description, { description = it }, "Description")
        AdminField(percent, { percent = it }, "Discount %")
        AdminField(itemIds, { itemIds = it }, "Item IDs, comma separated")
        AdminPrimaryButton(if (editing == null) "New Campaign" else "Save campaign", onClick = {
            val body = mapOf(
                "name" to name,
                "description" to description,
                "discount_percentage" to (percent.toDoubleOrNull() ?: 0.0),
                "is_active" to true,
                "item_ids" to itemIds.split(',').mapNotNull { it.trim().toLongOrNull() },
            )
            val id = editing?.long("id") ?: 0
            vm.act(reload = { name = ""; description = ""; percent = ""; itemIds = ""; editing = null; reload() }) {
                if (id > 0) updateCampaign(id, body) else createCampaign(body)
            }
        })
        if (pageError != null && payload == null) ErrorState(pageError!!, onRetry = { reload() })
        LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.weight(1f)) {
            val list = payload?.arr("campaigns").orEmpty()
            if (list.isEmpty() && payload != null) item { EmptyState("No discount campaigns yet.") }
            items(list, key = { it.long("id") }) { campaign ->
                AdminCard {
                    Text(campaign.str("name"), fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
                    Text("${campaign.num("discount_percentage")}% · ${campaign.int("items_count")} items · ${if (campaign.bool("is_active")) "Active" else "Inactive"}", fontFamily = InterFamily, fontSize = 12.sp, color = colors.muted)
                    Row {
                        TextButton(onClick = {
                            editing = campaign
                            name = campaign.str("name")
                            description = campaign.str("description")
                            percent = campaign.num("discount_percentage").toString()
                        }) { Text("Edit", color = EmeraldDark) }
                        TextButton(onClick = { vm.act(reload = { reload() }) { deleteCampaign(campaign.long("id")) } }) { Text("Delete", color = colors.danger) }
                    }
                }
            }
        }
    }
}

@Composable
private fun PosSyncScreen(vm: AdminViewModel) {
    val colors = LocalAdminColors.current
    val pageError by vm.pageError.collectAsState()
    val payload = pagePayload(vm, "pos")
    fun reload() = vm.load("pos") { posSyncStatus() }
    LaunchedEffect(Unit) { reload() }
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        AdminPageHeader("POS Synchronization", "Batches uploaded by the POS sync agent.")
        if (pageError != null && payload == null) ErrorState(pageError!!, onRetry = { reload() })
        AdminCard {
            Text(if (payload?.bool("agent_online") == true) "POS Agent ONLINE" else "POS Agent OFFLINE", fontFamily = InterFamily, fontWeight = FontWeight.Bold, color = if (payload?.bool("agent_online") == true) colors.success else colors.danger)
            Text("Last seen: ${prettyDate(payload?.str("last_seen_at").orEmpty()).ifBlank { "Never" }}", fontFamily = InterFamily, color = colors.secondary)
            Text("Version: ${payload?.str("version").orEmpty().ifBlank { "—" }}", fontFamily = InterFamily, color = colors.secondary)
            Text("Failed batches 24h: ${payload?.int("failed_batches_24h") ?: 0}", fontFamily = InterFamily, color = colors.secondary)
        }
        payload?.obj("last_batch")?.let { batch ->
            AdminCard {
                Text("Last batch ${prettyStatus(batch.str("status"))}", fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
                Text("${batch.int("processed_items")} / ${batch.int("total_items")} processed · ${batch.int("failed_items")} failed", fontFamily = InterFamily, color = colors.secondary)
            }
        }
        AdminOutlineButton("Refresh", onClick = { reload() }, modifier = Modifier.fillMaxWidth())
        val context = LocalContext.current
        AdminOutlineButton("Open full POS Sync on website", onClick = {
            context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse("https://mdelightsingerstores.com/admin/pos-sync")))
        }, modifier = Modifier.fillMaxWidth())
    }
}

@Composable
private fun WebsiteAdminScreen(title: String, subtitle: String, url: String) {
    val colors = LocalAdminColors.current
    val context = LocalContext.current
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
        AdminPageHeader(title, subtitle)
        AdminCard {
            Text("This website admin page is not on the live store API yet. Open it in the browser to use the same tools as the website.", fontFamily = InterFamily, color = colors.secondary)
        }
        AdminPrimaryButton("Open website admin", onClick = {
            context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(url)))
        })
    }
}

@Composable
private fun SyncScreen(vm: AdminViewModel) {
    val colors = LocalAdminColors.current
    val pageError by vm.pageError.collectAsState()
    var search by remember { mutableStateOf("") }
    val payload = pagePayload(vm, "sync")
    fun reload() = vm.load("sync:$search") { syncLogs(if (search.isBlank()) emptyMap() else mapOf("search" to search)) }
    LaunchedEffect(search) { delay(350); reload() }
    Column(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        AdminPageHeader("Data Sync", "Synchronize data from your POS system.")
        AdminField(search, { search = it }, "Search sync logs", placeholder = "Search sync logs...")
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
            AdminPrimaryButton("Full sync", onClick = { vm.act(reload = { reload() }) { triggerSync(mapOf("mode" to "all")) } }, modifier = Modifier.weight(1f))
            AdminOutlineButton("Price sync", onClick = { vm.act(reload = { reload() }) { triggerSync(mapOf("mode" to "price")) } }, modifier = Modifier.weight(1f).fillMaxWidth())
        }
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
            AdminOutlineButton("Qty sync", onClick = { vm.act(reload = { reload() }) { triggerSync(mapOf("mode" to "qty")) } }, modifier = Modifier.weight(1f).fillMaxWidth())
            AdminOutlineButton("New items", onClick = { vm.act(reload = { reload() }) { triggerSync(mapOf("mode" to "new")) } }, modifier = Modifier.weight(1f).fillMaxWidth())
        }
        payload?.obj("in_progress")?.let { log ->
            AdminCard {
                Text("${prettyStatus(log.str("mode"))} — In Progress", fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
                Text("${log.int("rows_processed")} / ${log.int("rows_total")} rows (${log.int("progress_percent")}%)", fontFamily = InterFamily, color = colors.muted)
                AdminOutlineButton("Cancel", onClick = { vm.act(reload = { reload() }) { cancelSync(log.long("id")) } }, danger = true)
            }
        }
        if (pageError != null && payload == null) ErrorState(pageError!!, onRetry = { reload() })
        LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.weight(1f)) {
            val list = payload?.arr("logs").orEmpty()
            if (list.isEmpty() && payload != null) item { EmptyState("No sync logs yet.") }
            items(list, key = { it.long("id") }) { log ->
                AdminCard {
                    Text("#${log.long("id")} ${prettyStatus(log.str("mode"))} · ${prettyStatus(log.str("status"))}", fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
                    Text("${log.int("rows_processed")} / ${log.int("rows_total")} · created ${log.int("rows_created")} · updated ${log.int("rows_updated")} · failed ${log.int("rows_failed")}", fontFamily = InterFamily, fontSize = 12.sp, color = colors.muted)
                    if (log.str("error_message").isNotBlank()) Text(log.str("error_message"), fontFamily = InterFamily, fontSize = 12.sp, color = colors.danger)
                }
            }
        }
    }
}

@Composable
private fun ProfileScreen(
    adminViewModel: AdminViewModel,
    storeViewModel: StoreViewModel,
    dark: Boolean,
    onToggleTheme: () -> Unit,
) {
    val staff by adminViewModel.staff.collectAsState()
    val colors = LocalAdminColors.current
    var name by remember(staff) { mutableStateOf(staff?.name.orEmpty()) }
    var phone by remember(staff) { mutableStateOf(staff?.phone.orEmpty()) }
    var address by remember(staff) { mutableStateOf(staff?.address.orEmpty()) }
    var saved by remember { mutableStateOf<String?>(null) }
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        AdminPageHeader("Profile", "Update your staff account details.")
        AdminCard {
            Text(staff?.email.orEmpty(), fontFamily = InterFamily, color = colors.secondary)
            Text("Role: ${prettyStatus(staff?.role.orEmpty())}", fontFamily = InterFamily, color = colors.muted)
        }
        AdminField(name, { name = it }, "Name")
        AdminField(phone, { phone = it }, "Phone")
        AdminField(address, { address = it }, "Address")
        AdminPrimaryButton("Save profile", onClick = {
            storeViewModel.saveProfile(name, phone, address) {
                saved = "Profile updated."
                adminViewModel.restore()
            }
        })
        if (!saved.isNullOrBlank()) Text(saved!!, color = colors.success, fontFamily = InterFamily)
        AdminCard {
            Text("Appearance", fontFamily = PoppinsFamily, fontWeight = FontWeight.SemiBold, color = colors.text)
            Text("Website admin uses Normal (light). You can switch to Dark on this phone.", fontFamily = InterFamily, fontSize = 13.sp, color = colors.muted)
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                FilterTab("Normal", !dark) { if (dark) onToggleTheme() }
                FilterTab("Dark", dark) { if (!dark) onToggleTheme() }
            }
        }
        AdminOutlineButton("Log out", onClick = { adminViewModel.logout() }, modifier = Modifier.fillMaxWidth(), danger = true)
    }
}
