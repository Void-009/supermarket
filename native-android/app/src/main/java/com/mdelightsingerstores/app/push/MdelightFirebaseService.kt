package com.mdelightsingerstores.app.push

import com.google.firebase.messaging.FirebaseMessagingService
import com.google.firebase.messaging.RemoteMessage
import com.mdelightsingerstores.app.data.StoreRepository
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
        // Notification payloads are shown by Firebase when the app is in the background.
    }
}
