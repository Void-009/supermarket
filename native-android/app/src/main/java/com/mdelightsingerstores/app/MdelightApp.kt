package com.mdelightsingerstores.app

import android.app.Application
import android.app.NotificationChannel
import android.app.NotificationManager
import android.os.Build

class MdelightApp : Application() {
    override fun onCreate() {
        super.onCreate()
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            val channel = NotificationChannel(
                "mdelight_orders",
                "Orders and alerts",
                NotificationManager.IMPORTANCE_HIGH,
            ).apply {
                description = "Order updates, discounts, and store alerts"
            }
            getSystemService(NotificationManager::class.java).createNotificationChannel(channel)
        }
    }
}
