package com.mdelightsingerstores.app.push

import android.Manifest
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import androidx.core.app.NotificationCompat
import androidx.core.app.NotificationManagerCompat
import androidx.core.content.ContextCompat
import com.mdelightsingerstores.app.MainActivity
import com.mdelightsingerstores.app.R

object OrderAlerts {
    const val CHANNEL_ID = "mdelight_orders"
    const val EXTRA_ORDER_ID = "order_id"
    const val EXTRA_URL = "url"
    const val EXTRA_TAG = "tag"
    const val EXTRA_TITLE = "title"
    const val EXTRA_BODY = "body"
    const val EXTRA_TEST = "show_test_notification"

    fun ensureChannel(context: Context) {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return
        val channel = NotificationChannel(
            CHANNEL_ID,
            "Orders and alerts",
            NotificationManager.IMPORTANCE_HIGH,
        ).apply {
            description = "Order updates, discounts, and store alerts"
            enableVibration(true)
            setShowBadge(true)
        }
        context.getSystemService(NotificationManager::class.java).createNotificationChannel(channel)
    }

    fun show(
        context: Context,
        title: String,
        body: String,
        tag: String? = null,
        url: String? = null,
        orderId: Long? = null,
    ) {
        ensureChannel(context)
        if (Build.VERSION.SDK_INT >= 33 &&
            ContextCompat.checkSelfPermission(context, Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED
        ) {
            return
        }
        if (!NotificationManagerCompat.from(context).areNotificationsEnabled()) {
            return
        }

        val resolvedOrderId = orderId ?: parseOrderId(tag, url)
        val launch = Intent(context, MainActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_SINGLE_TOP or Intent.FLAG_ACTIVITY_CLEAR_TOP
            putExtra(EXTRA_TITLE, title)
            putExtra(EXTRA_BODY, body)
            if (!tag.isNullOrBlank()) putExtra(EXTRA_TAG, tag)
            if (!url.isNullOrBlank()) putExtra(EXTRA_URL, url)
            if (resolvedOrderId != null && resolvedOrderId > 0) {
                putExtra(EXTRA_ORDER_ID, resolvedOrderId.toString())
            }
        }
        val requestCode = (tag ?: title).hashCode()
        val pending = PendingIntent.getActivity(
            context,
            requestCode,
            launch,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE,
        )
        val notification = NotificationCompat.Builder(context, CHANNEL_ID)
            .setSmallIcon(R.drawable.ic_stat_mdelight)
            .setContentTitle(title.ifBlank { context.getString(R.string.app_name) })
            .setContentText(body)
            .setStyle(NotificationCompat.BigTextStyle().bigText(body))
            .setAutoCancel(true)
            .setPriority(NotificationCompat.PRIORITY_HIGH)
            .setCategory(NotificationCompat.CATEGORY_MESSAGE)
            .setVisibility(NotificationCompat.VISIBILITY_PUBLIC)
            .setDefaults(NotificationCompat.DEFAULT_ALL)
            .setContentIntent(pending)
            .build()

        NotificationManagerCompat.from(context).notify(tag ?: "mdelight", requestCode, notification)
    }

    fun orderIdFrom(intent: Intent?): Long? {
        if (intent == null) return null
        intent.getStringExtra(EXTRA_ORDER_ID)?.toLongOrNull()?.takeIf { it > 0 }?.let { return it }
        intent.getLongExtra(EXTRA_ORDER_ID, 0L).takeIf { it > 0 }?.let { return it }
        return parseOrderId(
            intent.getStringExtra(EXTRA_TAG) ?: intent.getStringExtra("tag"),
            intent.getStringExtra(EXTRA_URL) ?: intent.getStringExtra("url"),
        )
    }

    fun parseOrderId(tag: String?, url: String?): Long? {
        val fromTag = Regex("""(?:^|-)order-(\d+)$""", RegexOption.IGNORE_CASE)
            .find(tag.orEmpty())
            ?.groupValues
            ?.getOrNull(1)
            ?.toLongOrNull()
        if (fromTag != null && fromTag > 0) return fromTag
        val fromUrl = Regex("""/(?:my/)?orders/(\d+)""")
            .find(url.orEmpty())
            ?.groupValues
            ?.getOrNull(1)
            ?.toLongOrNull()
        return fromUrl?.takeIf { it > 0 }
    }
}
