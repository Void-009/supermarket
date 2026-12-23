package com.mdelightsingerstores.admin.data

import android.content.Context
import android.net.ConnectivityManager
import android.net.NetworkCapabilities
import com.google.gson.Gson
import com.mdelightsingerstores.admin.ui.Copy
import retrofit2.HttpException
import java.io.InterruptedIOException
import java.net.ConnectException
import java.net.SocketTimeoutException
import java.net.UnknownHostException
import javax.net.ssl.SSLException

const val STORE_HOST = "mdelightsingerstores.com"

fun Context.isStoreOnline(): Boolean {
    val manager = getSystemService(ConnectivityManager::class.java) ?: return true
    val networks = manager.allNetworks
    if (networks.isEmpty()) {
        val active = manager.activeNetwork ?: return false
        val caps = manager.getNetworkCapabilities(active) ?: return false
        return caps.hasInternet()
    }
    return networks.any { network ->
        manager.getNetworkCapabilities(network)?.hasInternet() == true
    }
}

private fun NetworkCapabilities.hasInternet(): Boolean {
    if (!hasCapability(NetworkCapabilities.NET_CAPABILITY_INTERNET)) return false
    if (hasCapability(NetworkCapabilities.NET_CAPABILITY_IMS) &&
        !hasTransport(NetworkCapabilities.TRANSPORT_WIFI) &&
        !hasTransport(NetworkCapabilities.TRANSPORT_CELLULAR) &&
        !hasTransport(NetworkCapabilities.TRANSPORT_ETHERNET)
    ) {
        return false
    }
    return hasTransport(NetworkCapabilities.TRANSPORT_WIFI) ||
        hasTransport(NetworkCapabilities.TRANSPORT_CELLULAR) ||
        hasTransport(NetworkCapabilities.TRANSPORT_ETHERNET) ||
        hasTransport(NetworkCapabilities.TRANSPORT_VPN)
}

fun storeErrorMessage(error: Throwable, copy: Copy, online: Boolean, fallback: String): String {
    if (!online) return copy.noNetwork
    val chain = generateSequence(error) { it.cause }.toList()
    chain.forEach { current ->
        when (current) {
            is UnknownHostException -> return copy.unknownHost
            is ConnectException -> return copy.connectFailed
            is SocketTimeoutException -> return copy.timeout
            is InterruptedIOException -> return copy.timeout
            is SSLException -> return copy.sslFailed
        }
    }
    if (error is ApiException) return error.message ?: fallback
    if (error is HttpException) {
        val apiMessage = apiMessageOf(error)
        if (!apiMessage.isNullOrBlank()) return apiMessage
        return when (error.code()) {
            401 -> copy.http401
            403 -> copy.http403
            404 -> copy.http404
            422 -> copy.http422
            in 500..599 -> copy.http500
            else -> "${copy.httpOther} (${error.code()})."
        }
    }
    val raw = error.message.orEmpty()
    if (raw.contains("Unable to resolve host", ignoreCase = true) ||
        raw.contains(STORE_HOST, ignoreCase = true) && raw.contains("Unable to resolve", ignoreCase = true)
    ) {
        return copy.unknownHost
    }
    if (raw.contains("failed to connect", ignoreCase = true)) return copy.connectFailed
    if (raw.contains("timeout", ignoreCase = true)) return copy.timeout
    return fallback.ifBlank { copy.connectFailed }
}

private fun apiMessageOf(error: HttpException): String? {
    val raw = error.response()?.errorBody()?.string().orEmpty()
    if (raw.isBlank()) return null
    val parsed = runCatching { Gson().fromJson(raw, ApiMessage::class.java) }.getOrNull()
    if (!parsed?.message.isNullOrBlank()) return parsed.message
    val map = runCatching { Gson().fromJson(raw, Map::class.java) }.getOrNull()
    val message = map?.get("message")?.toString()
    if (!message.isNullOrBlank()) return message
    val errors = map?.get("errors")
    return errors?.toString()?.takeIf { it.isNotBlank() && it != "null" }
}
