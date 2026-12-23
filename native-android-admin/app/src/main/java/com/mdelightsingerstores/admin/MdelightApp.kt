package com.mdelightsingerstores.admin

import android.app.Application
import com.mdelightsingerstores.admin.push.OrderAlerts

class MdelightApp : Application() {
    override fun onCreate() {
        super.onCreate()
        OrderAlerts.ensureChannel(this)
    }
}
