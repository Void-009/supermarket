package com.mdelightsingerstores.admin.push

import com.google.firebase.messaging.FirebaseMessagingService
import com.google.firebase.messaging.RemoteMessage
import com.mdelightsingerstores.admin.data.StoreRepository
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch

class MdelightFirebaseService : FirebaseMessagingService() {
    override fun onNewToken(token: String) {
        CoroutineScope(Dispatchers.IO).launch {
            runCatching { StoreRepository(applicationContext).savePushToken(token) }
        }
    }

    override fun onMessageReceived(message: RemoteMessage) {
        val title = message.notification?.title
            ?: message.data["title"]
            ?: getString(com.mdelightsingerstores.admin.R.string.app_name)
        val body = message.notification?.body
            ?: message.data["body"]
            ?: return
        val tag = message.data["tag"] ?: message.notification?.tag
        val url = message.data["url"]
        val orderId = message.data["order_id"]?.toLongOrNull()
            ?: OrderAlerts.parseOrderId(tag, url)
        OrderAlerts.show(
            context = applicationContext,
            title = title,
            body = body,
            tag = tag,
            url = url,
            orderId = orderId,
            headsUp = true,
        )
    }
}
