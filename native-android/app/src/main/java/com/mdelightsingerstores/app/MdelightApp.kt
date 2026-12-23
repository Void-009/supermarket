package com.mdelightsingerstores.app

import android.app.Application
import com.mdelightsingerstores.app.push.OrderAlerts

class MdelightApp : Application() {
    override fun onCreate() {
        super.onCreate()
        OrderAlerts.ensureChannel(this)
    }
}
