package com.mdelightsingerstores.admin.data

import android.graphics.Bitmap
import android.graphics.BitmapFactory
import android.util.Base64
import com.google.zxing.BarcodeFormat
import com.google.zxing.EncodeHintType
import com.google.zxing.qrcode.QRCodeWriter
import com.google.zxing.qrcode.decoder.ErrorCorrectionLevel

object OrderQr {
    fun bitmapFor(order: OrderDetail, size: Int = 640): Bitmap? {
        decodePng(order.qrPngBase64)?.let { return it }
        val payload = payloadFor(order) ?: return null
        return encode(payload, size)
    }

    fun payloadFor(order: OrderDetail): String? {
        order.qrPayload?.trim()?.takeIf { it.isNotEmpty() }?.let { return it }
        val parts = order.items.mapNotNull { line ->
            val code = line.posItemId?.trim().orEmpty()
            if (code.isBlank() || line.quantity < 1) return@mapNotNull null
            val price = kotlin.math.round(line.priceAtOrder).toInt()
            "$code,$price,${line.quantity}"
        }
        if (parts.isEmpty()) return "ORDER:${order.id}"
        return "BSALE:" + parts.joinToString(";")
    }

    private fun decodePng(raw: String?): Bitmap? {
        val value = raw?.trim().orEmpty()
        if (value.isEmpty()) return null
        val cleaned = value.substringAfter("base64,", value)
        return runCatching {
            val bytes = Base64.decode(cleaned, Base64.DEFAULT)
            BitmapFactory.decodeByteArray(bytes, 0, bytes.size)
        }.getOrNull()
    }

    private fun encode(payload: String, size: Int): Bitmap? {
        return runCatching {
            val hints = mapOf(
                EncodeHintType.ERROR_CORRECTION to ErrorCorrectionLevel.M,
                EncodeHintType.MARGIN to 1,
            )
            val matrix = QRCodeWriter().encode(payload, BarcodeFormat.QR_CODE, size, size, hints)
            val bitmap = Bitmap.createBitmap(size, size, Bitmap.Config.ARGB_8888)
            for (x in 0 until size) {
                for (y in 0 until size) {
                    bitmap.setPixel(x, y, if (matrix[x, y]) 0xFF0F172A.toInt() else 0xFFFFFFFF.toInt())
                }
            }
            bitmap
        }.getOrNull()
    }
}
