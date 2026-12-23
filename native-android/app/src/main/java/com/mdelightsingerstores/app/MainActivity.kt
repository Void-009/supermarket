package com.mdelightsingerstores.app

import android.Manifest
import android.os.Build
import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.activity.result.contract.ActivityResultContracts
import androidx.activity.viewModels
import com.google.firebase.messaging.FirebaseMessaging
import com.mdelightsingerstores.app.data.StoreRepository
import com.mdelightsingerstores.app.ui.MdelightAppRoot
import com.mdelightsingerstores.app.ui.StoreViewModel

class MainActivity : ComponentActivity() {
    private val repo by lazy { StoreRepository(this) }
    private val viewModel: StoreViewModel by viewModels { StoreViewModel.Factory(repo) }

    private val notificationPermission = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { granted ->
        if (granted) refreshPushToken()
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        if (Build.VERSION.SDK_INT >= 33) {
            notificationPermission.launch(Manifest.permission.POST_NOTIFICATIONS)
        } else {
            refreshPushToken()
        }
        setContent {
            MdelightAppRoot(viewModel)
        }
        viewModel.checkForUpdate(this)
    }

    override fun onResume() {
        super.onResume()
        viewModel.checkForUpdate(this)
        viewModel.openInstallerIfReady(this) {
            startActivity(com.mdelightsingerstores.app.update.AppUpdate.installPermissionIntent(this))
        }
    }

    private fun refreshPushToken() {
        FirebaseMessaging.getInstance().token.addOnSuccessListener { token ->
            viewModel.registerPush(token)
        }
    }
}
