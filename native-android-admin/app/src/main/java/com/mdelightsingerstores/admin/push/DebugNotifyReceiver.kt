package com.mdelightsingerstores.admin.push

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.content.pm.ApplicationInfo

class DebugNotifyReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent?) {
        val debuggable = (context.applicationInfo.flags and ApplicationInfo.FLAG_DEBUGGABLE) != 0
        if (!debuggable) return
        val orderId = intent?.getStringExtra(OrderAlerts.EXTRA_ORDER_ID)?.toLongOrNull() ?: 0L
        OrderAlerts.show(
            context = context,
            title = intent?.getStringExtra(OrderAlerts.EXTRA_TITLE) ?: "New order",
            body = intent?.getStringExtra(OrderAlerts.EXTRA_BODY) ?: "A customer placed a new order.",
            tag = intent?.getStringExtra(OrderAlerts.EXTRA_TAG) ?: "new-order-$orderId",
            url = intent?.getStringExtra(OrderAlerts.EXTRA_URL) ?: if (orderId > 0) "/admin/orders/$orderId" else "/admin/orders",
            orderId = orderId.takeIf { it > 0 },
            headsUp = true,
        )
    }
}
