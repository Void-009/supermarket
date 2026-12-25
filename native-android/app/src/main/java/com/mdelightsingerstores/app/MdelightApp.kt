package com.mdelightsingerstores.app

import android.app.Application
import coil.Coil
import coil.ImageLoader
import coil.disk.DiskCache
import coil.memory.MemoryCache
import com.mdelightsingerstores.app.push.OrderAlerts

class MdelightApp : Application() {
    override fun onCreate() {
        super.onCreate()
        OrderAlerts.ensureChannel(this)
        // Keep image memory tight for low-RAM devices: RGB_565 halves bitmap
        // bytes, a small memory cache avoids GC pressure, and a bounded disk
        // cache keeps grid scrolling smooth without holding decoded images.
        Coil.setImageLoader(
            ImageLoader.Builder(this)
                .memoryCache {
                    MemoryCache.Builder(this)
                        .maxSizePercent(0.12)
                        .build()
                }
                .allowRgb565(true)
                .crossfade(false)
                .diskCache {
                    DiskCache.Builder()
                        .directory(cacheDir.resolve("image_cache"))
                        .maxSizeBytes(48L * 1024L * 1024L)
                        .build()
                }
                .build(),
        )
    }
}
