package com.mdelightsingerstores.app.scan

import android.annotation.SuppressLint
import android.os.SystemClock
import androidx.camera.core.CameraSelector
import androidx.camera.core.ImageAnalysis
import androidx.camera.core.ImageProxy
import androidx.camera.core.Preview
import androidx.camera.lifecycle.ProcessCameraProvider
import androidx.camera.view.PreviewView
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberUpdatedState
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.unit.dp
import androidx.compose.ui.viewinterop.AndroidView
import androidx.core.content.ContextCompat
import androidx.lifecycle.compose.LocalLifecycleOwner
import com.google.mlkit.vision.barcode.BarcodeScanning
import com.google.mlkit.vision.common.InputImage
import com.mdelightsingerstores.app.ui.theme.Emerald
import java.util.concurrent.Executors
import java.util.concurrent.atomic.AtomicBoolean
import java.util.concurrent.atomic.AtomicLong
import java.util.concurrent.atomic.AtomicReference

private const val SCAN_COOLDOWN_MS = 2_500L

@SuppressLint("UnsafeOptInUsageError")
@Composable
fun BarcodeCamera(
    resetKey: Int,
    hint: String,
    active: Boolean = true,
    onCode: (String) -> Unit,
) {
    val context = LocalContext.current
    val lifecycleOwner = LocalLifecycleOwner.current
    val latestOnCode by rememberUpdatedState(onCode)
    val activeRef = remember { AtomicBoolean(active) }
    val lastAcceptedAt = remember { AtomicLong(0L) }
    val analysisRef = remember { AtomicReference<ImageAnalysis?>(null) }
    val analysisExecutor = remember { Executors.newSingleThreadExecutor() }
    val scanner = remember { BarcodeScanning.getClient() }
    val mainExecutor = remember { ContextCompat.getMainExecutor(context) }
    val previewView = remember {
        PreviewView(context).apply {
            implementationMode = PreviewView.ImplementationMode.COMPATIBLE
            scaleType = PreviewView.ScaleType.FILL_CENTER
        }
    }

    val analyzer = remember {
        ImageAnalysis.Analyzer { proxy: ImageProxy ->
            val now = SystemClock.elapsedRealtime()
            if (!activeRef.get() || now - lastAcceptedAt.get() < SCAN_COOLDOWN_MS) {
                proxy.close()
                return@Analyzer
            }
            val media = proxy.image
            if (media == null) {
                proxy.close()
                return@Analyzer
            }
            val image = InputImage.fromMediaImage(media, proxy.imageInfo.rotationDegrees)
            try {
                scanner.process(image)
                    .addOnSuccessListener { codes ->
                        val value = codes.firstOrNull()?.rawValue?.trim().orEmpty()
                        val acceptedAt = lastAcceptedAt.get()
                        if (value.isBlank() || !activeRef.get() || SystemClock.elapsedRealtime() - acceptedAt < SCAN_COOLDOWN_MS) {
                            return@addOnSuccessListener
                        }
                        if (lastAcceptedAt.compareAndSet(acceptedAt, SystemClock.elapsedRealtime())) {
                            mainExecutor.execute { latestOnCode(value) }
                        }
                    }
                    .addOnFailureListener { }
                    .addOnCompleteListener { proxy.close() }
            } catch (_: Exception) {
                proxy.close()
            }
        }
    }

    LaunchedEffect(active, resetKey) {
        activeRef.set(active)
        val analysis = analysisRef.get()
        analysis?.clearAnalyzer()
        if (active) analysis?.setAnalyzer(analysisExecutor, analyzer)
    }

    DisposableEffect(lifecycleOwner) {
        var disposed = false
        var boundProvider: ProcessCameraProvider? = null
        val providerFuture = ProcessCameraProvider.getInstance(context)
        providerFuture.addListener({
            if (disposed) return@addListener
            val provider = runCatching { providerFuture.get() }.getOrNull() ?: return@addListener
            boundProvider = provider
            val preview = Preview.Builder().build().also {
                it.surfaceProvider = previewView.surfaceProvider
            }
            val analysis = ImageAnalysis.Builder()
                .setBackpressureStrategy(ImageAnalysis.STRATEGY_KEEP_ONLY_LATEST)
                .build()
            analysisRef.set(analysis)
            if (activeRef.get()) analysis.setAnalyzer(analysisExecutor, analyzer)
            runCatching {
                provider.unbindAll()
                provider.bindToLifecycle(
                    lifecycleOwner,
                    CameraSelector.DEFAULT_BACK_CAMERA,
                    preview,
                    analysis,
                )
            }
        }, mainExecutor)

        onDispose {
            disposed = true
            activeRef.set(false)
            analysisRef.get()?.clearAnalyzer()
            analysisRef.set(null)
            runCatching { boundProvider?.unbindAll() }
            scanner.close()
            analysisExecutor.shutdown()
        }
    }

    Box(Modifier.fillMaxSize()) {
        AndroidView(factory = { previewView }, modifier = Modifier.fillMaxSize())
        Box(
            Modifier
                .align(Alignment.Center)
                .size(240.dp, 140.dp)
                .border(2.dp, Emerald, RoundedCornerShape(16.dp)),
        )
        Text(
            hint,
            color = Color.White,
            modifier = Modifier
                .align(Alignment.BottomCenter)
                .padding(16.dp)
                .background(Color(0x990F172A), RoundedCornerShape(12.dp))
                .padding(horizontal = 14.dp, vertical = 8.dp),
            style = MaterialTheme.typography.bodyMedium,
        )
    }
}
