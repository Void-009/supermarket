package com.mdelightsingerstores.admin.ui

import java.net.URLEncoder
import java.nio.charset.StandardCharsets
import java.time.OffsetDateTime
import java.time.format.DateTimeFormatter
import java.util.Locale

fun nairaExact(amount: Double): String = "₦%,.2f".format(Locale.US, amount)

fun prettyStatus(value: String): String {
    return value.replace('_', ' ').replaceFirstChar { if (it.isLowerCase()) it.titlecase(Locale.US) else it.toString() }.ifBlank { "—" }
}

fun prettyDate(raw: String): String {
    if (raw.isBlank()) return "—"
    return runCatching {
        OffsetDateTime.parse(raw).format(DateTimeFormatter.ofPattern("MMM d, yyyy 'at' h:mm a", Locale.US))
    }.getOrElse { raw.replace('T', ' ').take(16) }
}

fun whatsappDigits(phone: String): String? {
    var digits = phone.filter { it.isDigit() }
    if (digits.startsWith("00")) digits = digits.drop(2)
    val national = when {
        digits.startsWith("234") -> digits.drop(3)
        digits.startsWith("0") -> digits.drop(1)
        digits.length == 10 -> digits
        digits.length >= 10 -> digits
        else -> return null
    }
    if (national.length < 10) return null
    return "234$national"
}

fun whatsappUrl(phone: String, message: String? = null): String? {
    val digits = whatsappDigits(phone) ?: return null
    val base = "https://wa.me/$digits"
    if (message.isNullOrBlank()) return base
    return "$base?text=" + URLEncoder.encode(message, StandardCharsets.UTF_8.toString())
}

fun orderWhatsappMessage(
    orderId: Long,
    customerName: String,
    createdAt: String,
    status: String,
    paymentMethod: String,
    paymentStatus: String,
    paymentReference: String,
    itemLines: List<String>,
    total: Double,
    deliveryFee: Double,
    agentName: String?,
): String {
    val isCancelled = status == "cancelled"
    val isCash = paymentMethod == "cash_on_delivery"
    val isPaid = !isCash && paymentStatus == "verified"
    val statusLine = when {
        isCancelled -> "CANCELLED"
        paymentStatus == "refunded" -> "REFUNDED"
        paymentStatus == "failed" -> "PAYMENT FAILED"
        isPaid -> "PAYMENT CONFIRMED"
        isCash -> "UNPAID - CASH ON DELIVERY"
        else -> "AWAITING PAYMENT"
    }
    val statusLabels = mapOf(
        "new" to "Order received",
        "processing" to "Being prepared",
        "paid" to "Payment confirmed",
        "shipped" to "Out for delivery",
        "delivered" to "Delivered",
        "cancelled" to "Cancelled",
    )
    val intro = if (!agentName.isNullOrBlank()) {
        "Hello $customerName, this is $agentName from MDS Supermarket."
    } else {
        "Hello $customerName, this is MDS Supermarket."
    }
    return buildString {
        appendLine("*ORDER CONFIRMATION*")
        appendLine()
        appendLine(intro)
        appendLine()
        appendLine("Order:      #$orderId")
        appendLine("Date:       ${prettyDate(createdAt)}")
        appendLine("Status:     ${statusLabels[status] ?: prettyStatus(status)}")
        appendLine("Payment:    ${prettyStatus(paymentMethod)}")
        if (paymentReference.isNotBlank()) appendLine("Ref:        $paymentReference")
        appendLine()
        appendLine("*ITEMS*")
        itemLines.forEach { appendLine(it) }
        appendLine()
        appendLine("------------------------------")
        appendLine("Subtotal:   N${"%,.2f".format(Locale.US, total - deliveryFee)}")
        if (deliveryFee > 0) appendLine("Delivery:   N${"%,.2f".format(Locale.US, deliveryFee)}")
        appendLine("------------------------------")
        appendLine("TOTAL:      N${"%,.2f".format(Locale.US, total)}")
        appendLine("------------------------------")
        appendLine()
        append("*STATUS: $statusLine*")
    }
}
