package com.mdelightsingerstores.app

import android.Manifest
import android.content.Intent
import android.content.pm.ApplicationInfo
import android.os.Build
import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.activity.result.contract.ActivityResultContracts
import androidx.activity.viewModels
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import com.google.firebase.messaging.FirebaseMessaging
import com.mdelightsingerstores.app.data.StoreRepository
import com.mdelightsingerstores.app.push.OrderAlerts
import com.mdelightsingerstores.app.ui.MdelightAppRoot
import com.mdelightsingerstores.app.ui.StoreViewModel

class MainActivity : ComponentActivity() {
    private val repo by lazy { StoreRepository(this) }
    private val viewModel: StoreViewModel by viewModels { StoreViewModel.Factory(repo) }
    private var pendingOrderId by mutableStateOf<Long?>(null)

    private val notificationPermission = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { granted ->
        if (granted) refreshPushToken()
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        OrderAlerts.ensureChannel(this)
        pendingOrderId = OrderAlerts.orderIdFrom(intent)
        maybeShowTestNotification(intent)
        if (Build.VERSION.SDK_INT >= 33) {
            notificationPermission.launch(Manifest.permission.POST_NOTIFICATIONS)
        } else {
            refreshPushToken()
        }
        setContent {
            MdelightAppRoot(
                viewModel = viewModel,
                openOrderId = pendingOrderId,
                onOpenOrderConsumed = { pendingOrderId = null },
            )
        }
        viewModel.checkForUpdate(this)
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        setIntent(intent)
        pendingOrderId = OrderAlerts.orderIdFrom(intent)
        maybeShowTestNotification(intent)
    }

    override fun onResume() {
        super.onResume()
        viewModel.checkForUpdate(this)
        viewModel.openInstallerIfReady(this) {
            startActivity(com.mdelightsingerstores.app.update.AppUpdate.installPermissionIntent(this))
        }
        if (Build.VERSION.SDK_INT < 33 ||
            checkSelfPermission(Manifest.permission.POST_NOTIFICATIONS) == android.content.pm.PackageManager.PERMISSION_GRANTED
        ) {
            refreshPushToken()
        }
    }

    private fun refreshPushToken() {
        FirebaseMessaging.getInstance().token.addOnSuccessListener { token ->
            viewModel.registerPush(token)
        }
    }

    private fun maybeShowTestNotification(intent: Intent?) {
        val debuggable = (applicationInfo.flags and ApplicationInfo.FLAG_DEBUGGABLE) != 0
        if (!debuggable || intent?.getBooleanExtra(OrderAlerts.EXTRA_TEST, false) != true) {
            return
        }
        OrderAlerts.show(
            context = this,
            title = "Order update",
            body = "Test notification from M-DELIGHT",
            tag = "order-test",
            url = "/my/orders",
        )
        intent.removeExtra(OrderAlerts.EXTRA_TEST)
    }
}
