package com.mdelightsingerstores.app.ui

import android.content.Context
import android.graphics.Bitmap
import android.net.Uri
import android.provider.OpenableColumns
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.BoxWithConstraints
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Check
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.ExpandLess
import androidx.compose.material.icons.filled.ExpandMore
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.asImageBitmap
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.window.Dialog
import androidx.navigation.NavHostController
import coil.compose.AsyncImage
import com.mdelightsingerstores.app.data.OrderDetail
import com.mdelightsingerstores.app.data.OrderQr
import com.mdelightsingerstores.app.data.asImageUrl
import com.mdelightsingerstores.app.data.naira
import com.mdelightsingerstores.app.ui.theme.Emerald
import com.mdelightsingerstores.app.ui.theme.EmeraldSoft
import com.mdelightsingerstores.app.ui.theme.Navy
import java.io.File

@Composable
fun ProfileScreen(viewModel: StoreViewModel, nav: NavHostController, copy: Copy) {
    val session by viewModel.session.collectAsState()
    val profile by viewModel.profile.collectAsState()
    val context = LocalContext.current
    LaunchedEffect(Unit) { viewModel.refreshProfile() }
    var name by remember { mutableStateOf(profile?.name ?: session.name) }
    var phone by remember { mutableStateOf(profile?.phone ?: session.phone) }
    var address by remember { mutableStateOf(profile?.address ?: session.address) }
    LaunchedEffect(profile, session) {
        if (name.isBlank()) name = profile?.name ?: session.name
        if (phone.isBlank()) phone = profile?.phone ?: session.phone
        if (address.isBlank()) address = profile?.address ?: session.address
    }
    val picker = rememberLauncherForActivityResult(ActivityResultContracts.GetContent()) { uri ->
        if (uri == null) return@rememberLauncherForActivityResult
        val copied = copyImage(context, uri) ?: return@rememberLauncherForActivityResult
        viewModel.uploadProfileImage(copied.first, copied.second)
    }
    val photo = (profile?.profileImage ?: session.profileImage).asImageUrl()
    Column(
        Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
    ) {
        Text(copy.editProfile, style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold, modifier = Modifier.fillMaxWidth())
        Box(Modifier.size(96.dp).clip(CircleShape).background(EmeraldSoft).clickable { picker.launch("image/*") }, contentAlignment = Alignment.Center) {
            if (!photo.isNullOrBlank()) {
                AsyncImage(model = photo, contentDescription = copy.profilePhoto, modifier = Modifier.fillMaxSize(), contentScale = ContentScale.Crop)
            } else {
                Text((name.ifBlank { "M" }).take(1).uppercase(), fontWeight = FontWeight.Bold, color = Emerald)
            }
        }
        TextButton(onClick = { picker.launch("image/*") }) { Text(copy.changePhoto, color = Emerald) }
        BrandField(name, { name = it }, copy.fullName)
        BrandField(phone, { phone = it }, copy.phone)
        BrandField(session.email, {}, copy.emailAddress)
        BrandField(address, { address = it }, copy.address, singleLine = false, minLines = 2)
        Button(
            onClick = { viewModel.saveProfile(name, phone, address) { nav.popBackStack() } },
            modifier = Modifier.fillMaxWidth(),
            colors = ButtonDefaults.buttonColors(containerColor = Emerald),
            shape = RoundedCornerShape(14.dp),
        ) { Text(copy.saveChanges) }
        OutlinedButton(onClick = { nav.navigate("password") }, modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(14.dp)) {
            Text(copy.changePassword)
        }
    }
}

@Composable
fun PasswordScreen(viewModel: StoreViewModel, nav: NavHostController, copy: Copy) {
    var current by remember { mutableStateOf("") }
    var next by remember { mutableStateOf("") }
    var confirm by remember { mutableStateOf("") }
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
        Text(copy.changePassword, style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold)
        BrandField(current, { current = it }, copy.currentPassword, visualTransformation = PasswordVisualTransformation())
        BrandField(next, { next = it }, copy.newPassword, visualTransformation = PasswordVisualTransformation())
        BrandField(confirm, { confirm = it }, copy.confirmPassword, visualTransformation = PasswordVisualTransformation())
        Text(copy.passwordHint, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Button(
            onClick = { viewModel.changePassword(current, next, confirm) { nav.popBackStack() } },
            modifier = Modifier.fillMaxWidth(),
            colors = ButtonDefaults.buttonColors(containerColor = Emerald),
            shape = RoundedCornerShape(14.dp),
        ) { Text(copy.saveChanges) }
    }
}

@Composable
fun AboutScreen(copy: Copy) {
    val context = LocalContext.current
    val version = remember {
        runCatching {
            val info = context.packageManager.getPackageInfo(context.packageName, 0)
            info.versionName.orEmpty() to if (android.os.Build.VERSION.SDK_INT >= 28) info.longVersionCode else {
                @Suppress("DEPRECATION")
                info.versionCode.toLong()
            }
        }.getOrDefault("2.2.4" to 21L)
    }
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp), horizontalAlignment = Alignment.CenterHorizontally) {
        StoreLogo(Modifier.size(88.dp))
        Text("M-DELIGHT", style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.ExtraBold)
        Text("SINGER STORES", color = Emerald, fontWeight = FontWeight.Bold)
        Text(copy.aboutBody, textAlign = TextAlign.Center, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Card(Modifier.fillMaxWidth(), shape = RoundedCornerShape(18.dp), colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface)) {
            Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                Text("${copy.appVersion}: ${version.first} (${version.second})", fontWeight = FontWeight.SemiBold)
                Text("${copy.packageId}: ${context.packageName}", color = MaterialTheme.colorScheme.onSurfaceVariant)
                Text("mdelightsingerstores.com", color = Emerald, fontWeight = FontWeight.Medium)
            }
        }
    }
}

@Composable
fun LiveChatPanel(viewModel: StoreViewModel, copy: Copy, onClose: () -> Unit, onNeedLogin: () -> Unit) {
    val session by viewModel.session.collectAsState()
    val messages by viewModel.chatMessages.collectAsState()
    var draft by remember { mutableStateOf("") }
    BoxWithConstraints(Modifier.fillMaxWidth()) {
        val panelHeight = (maxHeight * 0.62f).coerceIn(220.dp, 420.dp)
        Card(
            Modifier.fillMaxWidth().padding(12.dp).height(panelHeight),
            shape = RoundedCornerShape(20.dp),
            colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
            elevation = CardDefaults.cardElevation(defaultElevation = 8.dp),
        ) {
            Column(Modifier.fillMaxSize()) {
            Row(
                Modifier.fillMaxWidth().background(Emerald).padding(horizontal = 12.dp, vertical = 10.dp),
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Column(Modifier.weight(1f)) {
                    Text(copy.liveChat, color = Color.White, fontWeight = FontWeight.Bold)
                    Text(copy.liveChatHint, color = Color(0xFFD1FAE5), style = MaterialTheme.typography.bodySmall)
                }
                IconButton(onClick = onClose) { Icon(Icons.Default.Close, contentDescription = copy.close, tint = Color.White) }
            }
            if (!session.isLoggedIn) {
                Column(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.Center, horizontalAlignment = Alignment.CenterHorizontally) {
                    Text(copy.chatSignIn, textAlign = TextAlign.Center)
                    Spacer(Modifier.height(12.dp))
                    Button(onClick = onNeedLogin, colors = ButtonDefaults.buttonColors(containerColor = Emerald)) { Text(copy.signIn) }
                }
            } else {
                LazyColumn(Modifier.weight(1f).padding(12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    if (messages.isEmpty()) {
                        item {
                            Text(copy.startConversation, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.fillMaxWidth(), textAlign = TextAlign.Center)
                        }
                    }
                    items(messages, key = { it.id }) { msg ->
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = if (msg.isAdmin) Arrangement.Start else Arrangement.End) {
                            Column(
                                Modifier
                                    .clip(RoundedCornerShape(16.dp))
                                    .background(if (msg.isAdmin) MaterialTheme.colorScheme.surfaceVariant else Emerald)
                                    .padding(10.dp),
                            ) {
                                if (msg.isAdmin) Text(msg.senderName.orEmpty(), color = Emerald, fontWeight = FontWeight.SemiBold, style = MaterialTheme.typography.labelSmall)
                                Text(msg.message.orEmpty(), color = if (msg.isAdmin) MaterialTheme.colorScheme.onSurface else Color.White)
                            }
                        }
                    }
                }
                Row(Modifier.fillMaxWidth().padding(10.dp), verticalAlignment = Alignment.CenterVertically) {
                    OutlinedTextField(draft, { draft = it }, modifier = Modifier.weight(1f), placeholder = { Text(copy.typeMessage) }, singleLine = true)
                    Spacer(Modifier.width(8.dp))
                    Button(
                        onClick = {
                            viewModel.sendChat(draft)
                            draft = ""
                        },
                        colors = ButtonDefaults.buttonColors(containerColor = Emerald),
                    ) { Text(copy.send) }
                }
            }
            }
        }
    }
}

@Composable
fun OrderSuccessScreen(
    viewModel: StoreViewModel,
    nav: NavHostController,
    copy: Copy,
    id: Long,
) {
    val order by viewModel.order.collectAsState()
    val justPlaced by viewModel.justPlacedOrderId.collectAsState()
    var qrLarge by remember { mutableStateOf(false) }
    LaunchedEffect(id) {
        viewModel.loadOrder(id)
        viewModel.startOrderPoll(id)
    }
    DisposableEffect(id) {
        onDispose { viewModel.stopOrderPoll() }
    }
    val detail = order
    if (detail == null) {
        Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { Text(copy.loadingOrder) }
        return
    }
    val qr = remember(detail.qrPngBase64, detail.qrPayload, detail.items) { OrderQr.bitmapFor(detail) }
    var itemsOpen by remember(detail.id) { mutableStateOf(false) }
    val success = justPlaced == detail.id
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(14.dp), horizontalAlignment = Alignment.CenterHorizontally) {
        if (success) {
            Box(Modifier.size(80.dp).clip(CircleShape).background(Color(0xFFDCFCE7)), contentAlignment = Alignment.Center) {
                Box(Modifier.size(64.dp).clip(CircleShape).background(Color(0xFF22C55E)), contentAlignment = Alignment.Center) {
                    Icon(Icons.Default.Check, contentDescription = null, tint = Color.White, modifier = Modifier.size(32.dp))
                }
            }
            Text(copy.orderPlaced, style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.ExtraBold, textAlign = TextAlign.Center)
            Text("${copy.thankYouNamed}, ${detail.customerName.orEmpty()}".trim().trimEnd(','), color = MaterialTheme.colorScheme.onSurfaceVariant, textAlign = TextAlign.Center)
        }
        Card(Modifier.fillMaxWidth(), shape = RoundedCornerShape(16.dp), colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface)) {
            Row(Modifier.fillMaxWidth().padding(14.dp), horizontalArrangement = Arrangement.SpaceEvenly) {
                Column(horizontalAlignment = Alignment.CenterHorizontally) {
                    Text(copy.order, color = MaterialTheme.colorScheme.onSurfaceVariant, style = MaterialTheme.typography.bodySmall)
                    Text("#${detail.id}", fontWeight = FontWeight.Bold)
                }
                Column(horizontalAlignment = Alignment.CenterHorizontally) {
                    Text(copy.status, color = MaterialTheme.colorScheme.onSurfaceVariant, style = MaterialTheme.typography.bodySmall)
                    Text(statusLabel(detail.status, copy), color = Emerald, fontWeight = FontWeight.Bold)
                }
            }
        }
        // Show the collection QR near the top so it never requires scrolling to the bottom.
        if (qr != null) {
            QrCard(qr, detail, copy) { qrLarge = true }
        }
        if (!detail.isCancelled) {
            StatusTimeline(detail, copy)
        }
        FoldSection(copy.itemsOrdered, itemsOpen, { itemsOpen = !itemsOpen }, copy.tapToExpand) {
            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                detail.items.forEach { line ->
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        ProductImage(line.image, line.name.orEmpty(), Modifier.size(48.dp))
                        Spacer(Modifier.width(10.dp))
                        Column(Modifier.weight(1f)) {
                            Text(line.name.orEmpty(), fontWeight = FontWeight.Medium, maxLines = 1)
                            Text("${line.quantity} × ${naira(line.priceAtOrder)}", color = MaterialTheme.colorScheme.onSurfaceVariant, style = MaterialTheme.typography.bodySmall)
                        }
                        Text(naira(line.lineTotal), fontWeight = FontWeight.SemiBold)
                    }
                }
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text(copy.total, fontWeight = FontWeight.Bold)
                    Text(naira(detail.totalAmount), color = Emerald, fontWeight = FontWeight.ExtraBold)
                }
            }
        }
        Card(Modifier.fillMaxWidth(), shape = RoundedCornerShape(20.dp), colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface)) {
            Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                    Text(copy.orderDetails, fontWeight = FontWeight.Bold, style = MaterialTheme.typography.titleMedium)
                    Text(statusLabel(detail.status, copy).uppercase(), color = Emerald, fontWeight = FontWeight.Bold, style = MaterialTheme.typography.labelSmall)
                }
                Text(copy.deliveryInfo, color = MaterialTheme.colorScheme.onSurfaceVariant, fontWeight = FontWeight.SemiBold)
                Text("${copy.method}: ${if (detail.deliveryMethod == "delivery") copy.homeDelivery else copy.storePickup}")
                if (!detail.deliveryAddress.isNullOrBlank()) Text(detail.deliveryAddress.orEmpty())
                if (!detail.customerPhone.isNullOrBlank()) Text("${copy.phone}: ${detail.customerPhone}")
                if (!detail.customerEmail.isNullOrBlank()) Text(detail.customerEmail.orEmpty())
                if (!detail.notes.isNullOrBlank()) Text("${copy.notes}: ${detail.notes}")
                Text("${copy.payment}: ${detail.paymentMethod.orEmpty()} (${detail.paymentStatus.orEmpty()})")
                if (!detail.paymentReference.isNullOrBlank()) {
                    val pendingBank = detail.paymentMethod == "bank_transfer" && detail.paymentStatus != "verified"
                    Card(
                        Modifier.fillMaxWidth(),
                        colors = CardDefaults.cardColors(containerColor = if (pendingBank) Color(0xFFFFFBEB) else Color(0xFFECFDF5)),
                        shape = RoundedCornerShape(12.dp),
                    ) {
                        Column(Modifier.padding(12.dp)) {
                            if (pendingBank) {
                                Text(copy.paymentPendingBank, color = Color(0xFF92400E), style = MaterialTheme.typography.bodySmall)
                            }
                            Text("${copy.reference}: ${detail.paymentReference}", fontWeight = FontWeight.SemiBold, color = if (pendingBank) Color(0xFFB45309) else Emerald)
                        }
                    }
                }
            }
        }
        Button(
            onClick = { nav.navigate("shop") { launchSingleTop = true } },
            modifier = Modifier.fillMaxWidth(),
            colors = ButtonDefaults.buttonColors(containerColor = Emerald),
            shape = RoundedCornerShape(14.dp),
        ) { Text(copy.backToShop) }
        OutlinedButton(onClick = { nav.navigate("orders") }, modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(14.dp)) {
            Text(copy.viewOrder)
        }
        Spacer(Modifier.height(80.dp))
    }
    if (qrLarge && qr != null) {
        Dialog(onDismissRequest = { qrLarge = false }) {
            Column(Modifier.background(Color.White, RoundedCornerShape(16.dp)).padding(16.dp), horizontalAlignment = Alignment.CenterHorizontally) {
                Image(bitmap = qr.asImageBitmap(), contentDescription = copy.scanQrAtTill, modifier = Modifier.size(280.dp))
                Text(copy.scanQrAtTill, color = Navy, modifier = Modifier.padding(top = 8.dp))
            }
        }
    }
}

@Composable
private fun StatusTimeline(detail: OrderDetail, copy: Copy) {
    val steps = detail.statusSteps.ifEmpty { listOf("new", "processing", "paid", "shipped", "delivered") }
    val current = detail.currentStatusIndex ?: steps.indexOf(detail.status).takeIf { it >= 0 } ?: 0
    Card(Modifier.fillMaxWidth(), shape = RoundedCornerShape(20.dp), colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface)) {
        Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
            Text(copy.orderStatus, fontWeight = FontWeight.Bold)
            steps.forEachIndexed { index, step ->
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Box(
                        Modifier.size(28.dp).clip(CircleShape).background(if (index <= current) Emerald else MaterialTheme.colorScheme.surfaceVariant),
                        contentAlignment = Alignment.Center,
                    ) {
                        if (index < current) Icon(Icons.Default.Check, contentDescription = null, tint = Color.White, modifier = Modifier.size(16.dp))
                        else Text("${index + 1}", color = if (index <= current) Color.White else MaterialTheme.colorScheme.onSurfaceVariant, fontWeight = FontWeight.Bold)
                    }
                    Spacer(Modifier.width(10.dp))
                    Text(statusLabel(step, copy), fontWeight = if (index == current) FontWeight.Bold else FontWeight.Medium, color = if (index <= current) Emerald else MaterialTheme.colorScheme.onSurfaceVariant)
                }
            }
        }
    }
}

@Composable
private fun QrCard(qr: Bitmap, detail: OrderDetail, copy: Copy, onEnlarge: () -> Unit) {
    Card(Modifier.fillMaxWidth(), shape = RoundedCornerShape(20.dp), colors = CardDefaults.cardColors(containerColor = Color.White)) {
        Column(Modifier.fillMaxWidth().padding(16.dp), horizontalAlignment = Alignment.CenterHorizontally) {
            Image(
                bitmap = qr.asImageBitmap(),
                contentDescription = copy.scanQrAtTill,
                modifier = Modifier.size(180.dp).clickable(onClick = onEnlarge),
            )
            Text(copy.tapQrToEnlarge, color = MaterialTheme.colorScheme.onSurfaceVariant, style = MaterialTheme.typography.bodySmall)
            Text("${copy.scanQrAtTill} • ${OrderQr.payloadFor(detail).orEmpty()}", color = Color(0xFF94A3B8), style = MaterialTheme.typography.labelSmall, textAlign = TextAlign.Center)
        }
    }
}

fun statusLabel(status: String?, copy: Copy): String = when (status?.lowercase()) {
    "new" -> copy.statusNew
    "processing" -> copy.statusProcessing
    "paid" -> copy.statusPaid
    "shipped" -> copy.statusShipped
    "delivered" -> copy.statusDelivered
    "cancelled" -> copy.statusCancelled
    else -> status.orEmpty().replaceFirstChar { it.uppercase() }
}

private fun copyImage(context: Context, uri: Uri): Pair<File, String>? {
    val mime = context.contentResolver.getType(uri).orEmpty().ifBlank { "image/jpeg" }
    val name = context.contentResolver.query(uri, arrayOf(OpenableColumns.DISPLAY_NAME), null, null, null)?.use { cursor ->
        if (cursor.moveToFirst()) cursor.getString(0).orEmpty() else ""
    }.orEmpty().ifBlank { "profile.jpg" }
    val target = File(context.cacheDir, "profile-${System.currentTimeMillis()}-$name")
    return try {
        context.contentResolver.openInputStream(uri)?.use { input ->
            target.outputStream().use { output -> input.copyTo(output) }
        } ?: return null
        if (target.length() > 2L * 1024L * 1024L) {
            target.delete()
            null
        } else {
            target to mime
        }
    } catch (_: Exception) {
        null
    }
}
