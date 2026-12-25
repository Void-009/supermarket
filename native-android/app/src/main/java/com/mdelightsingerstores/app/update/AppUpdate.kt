package com.mdelightsingerstores.app.update

import android.content.Context
import android.content.Intent
import android.net.Uri
import android.os.Build
import android.provider.Settings
import androidx.core.content.FileProvider
import com.mdelightsingerstores.app.data.AppVersionResponse
import okhttp3.OkHttpClient
import okhttp3.Request
import java.io.File
import java.util.concurrent.TimeUnit

object AppUpdate {
    fun installedVersionCode(context: Context): Int {
        val info = context.packageManager.getPackageInfo(context.packageName, 0)
        return if (Build.VERSION.SDK_INT >= 28) {
            info.longVersionCode.coerceIn(Int.MIN_VALUE.toLong(), Int.MAX_VALUE.toLong()).toInt()
        } else {
            @Suppress("DEPRECATION")
            info.versionCode
        }
    }

    fun needsUpdate(installed: Int, remote: AppVersionResponse?): Boolean {
        val latest = remote?.versionCode ?: return false
        return latest > installed && !remote.apkUrl.isNullOrBlank()
    }

    /** Only a server-flagged force update should block the user from using the app. */
    fun isForced(installed: Int, remote: AppVersionResponse?): Boolean =
        remote?.force == true && needsUpdate(installed, remote)

    fun apkFile(context: Context): File = File(context.cacheDir, "mdelight-update.apk")

    fun downloadApk(context: Context, url: String, onProgress: ((Int) -> Unit)? = null): File {
        val client = OkHttpClient.Builder()
            .connectTimeout(20, TimeUnit.SECONDS)
            .readTimeout(180, TimeUnit.SECONDS)
            .build()
        val request = Request.Builder().url(url).get().build()
        client.newCall(request).execute().use { response ->
            if (!response.isSuccessful) {
                error("Could not download the update (${response.code}).")
            }
            val body = response.body ?: error("The update file was empty.")
            val target = apkFile(context)
            val temp = File(context.cacheDir, "mdelight-update.apk.part")
            temp.delete()
            val total = body.contentLength()
            try {
                body.byteStream().use { input ->
                    temp.outputStream().use { output ->
                        val buffer = ByteArray(16 * 1024)
                        var copied = 0L
                        while (true) {
                            val read = input.read(buffer)
                            if (read < 0) break
                            output.write(buffer, 0, read)
                            copied += read
                            if (total > 0) {
                                onProgress?.invoke(((copied * 100) / total).toInt().coerceIn(0, 100))
                            }
                        }
                        output.flush()
                    }
                }
                if (temp.length() < 1024) error("The update file was empty.")
                if (!temp.renameTo(target)) {
                    target.delete()
                    if (!temp.renameTo(target)) error("Could not save the update file.")
                }
            } catch (error: Exception) {
                temp.delete()
                throw error
            }
            onProgress?.invoke(100)
            return target
        }
    }

    fun canInstall(context: Context): Boolean {
        return if (Build.VERSION.SDK_INT >= 26) {
            context.packageManager.canRequestPackageInstalls()
        } else {
            true
        }
    }

    fun installPermissionIntent(context: Context): Intent {
        return Intent(
            Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES,
            Uri.parse("package:${context.packageName}"),
        ).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
    }

    fun installIntent(context: Context, apk: File): Intent {
        val uri = FileProvider.getUriForFile(context, "${context.packageName}.fileprovider", apk)
        return Intent(Intent.ACTION_VIEW).apply {
            setDataAndType(uri, "application/vnd.android.package-archive")
            addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
            addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
            putExtra(Intent.EXTRA_NOT_UNKNOWN_SOURCE, true)
            putExtra(Intent.EXTRA_RETURN_RESULT, true)
        }
    }
}
