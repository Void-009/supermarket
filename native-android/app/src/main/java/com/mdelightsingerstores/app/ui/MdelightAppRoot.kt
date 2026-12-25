package com.mdelightsingerstores.app.ui

import android.Manifest
import android.content.ClipData
import android.content.ClipboardManager
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.net.ConnectivityManager
import android.net.Network
import android.net.NetworkCapabilities
import android.net.NetworkRequest
import android.net.Uri
import android.provider.OpenableColumns
import android.widget.Toast
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.pager.HorizontalPager
import androidx.compose.foundation.pager.rememberPagerState
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.GridItemSpan
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.lazy.grid.rememberLazyGridState
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.ExpandLess
import androidx.compose.material.icons.filled.ExpandMore
import androidx.compose.material.icons.filled.Info
import androidx.compose.material.icons.filled.LockReset
import androidx.compose.material.icons.filled.DarkMode
import androidx.compose.material.icons.filled.Delete
import androidx.compose.material.icons.filled.UploadFile
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.Language
import androidx.compose.material.icons.filled.LocalShipping
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.Notifications
import androidx.compose.material.icons.filled.Payment
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.PersonAdd
import androidx.compose.material.icons.filled.QrCodeScanner
import androidx.compose.material.icons.filled.ReceiptLong
import androidx.compose.material.icons.filled.Search
import androidx.compose.material.icons.filled.ShoppingBag
import androidx.compose.material.icons.filled.ShoppingCart
import androidx.compose.material.icons.filled.Storefront
import androidx.compose.material.icons.automirrored.filled.Logout
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.ui.draw.clip
import androidx.compose.material3.Badge
import androidx.compose.material3.BadgedBox
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilterChip
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.NavigationBar
import androidx.compose.material3.NavigationBarItem
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.derivedStateOf
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.luminance
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.res.painterResource
import com.mdelightsingerstores.app.R
import androidx.compose.ui.platform.LocalSoftwareKeyboardController
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.style.TextDecoration
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import java.io.File
import androidx.core.content.ContextCompat
import androidx.navigation.NavHostController
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import com.google.firebase.messaging.FirebaseMessaging
import com.mdelightsingerstores.app.data.ItemCard
import com.mdelightsingerstores.app.data.asImageUrl
import com.mdelightsingerstores.app.data.availableQty
import com.mdelightsingerstores.app.data.isStoreOnline
import com.mdelightsingerstores.app.data.label
import com.mdelightsingerstores.app.data.naira
import com.mdelightsingerstores.app.data.pickerOptions
import com.mdelightsingerstores.app.data.price
import com.mdelightsingerstores.app.data.toCard
import com.mdelightsingerstores.app.update.AppUpdate
import kotlinx.coroutines.delay
import com.mdelightsingerstores.app.scan.BarcodeCamera
import com.mdelightsingerstores.app.ui.theme.Emerald
import com.mdelightsingerstores.app.ui.theme.EmeraldDark
import com.mdelightsingerstores.app.ui.theme.EmeraldSoft
import com.mdelightsingerstores.app.ui.theme.MdelightTheme
import com.mdelightsingerstores.app.ui.theme.Navy

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun MdelightAppRoot(
    viewModel: StoreViewModel,
    openOrderId: Long? = null,
    onOpenOrderConsumed: () -> Unit = {},
) {
    val nav = rememberNavController()
    val snackbar = remember { SnackbarHostState() }
    val message by viewModel.message.collectAsState()
    val session by viewModel.session.collectAsState()
    val cart by viewModel.cart.collectAsState()
    val busy by viewModel.busy.collectAsState()
    val backStack by nav.currentBackStackEntryAsState()
    val route = backStack?.destination?.route.orEmpty()
    val copy = copyFor(session.language)
    val online = rememberOnline()
    var sheetItem by remember { mutableStateOf<ItemCard?>(null) }
    val detail by viewModel.item.collectAsState()
    val home by viewModel.home.collectAsState()
    val fromCache by viewModel.fromCache.collectAsState()
    val update by viewModel.update.collectAsState()
    val updating by viewModel.updating.collectAsState()
    val updateProgress by viewModel.updateProgress.collectAsState()
    val updateReady by viewModel.updateReady.collectAsState()
    val whatsapp by viewModel.whatsappNumber.collectAsState()
    val chatOpen by viewModel.chatOpen.collectAsState()
    val profile by viewModel.profile.collectAsState()
    val context = LocalContext.current

    LaunchedEffect(Unit) {
        viewModel.loadHome()
        viewModel.refreshCart()
        viewModel.loadWhatsapp()
        viewModel.checkForUpdate(context)
    }
    LaunchedEffect(online) {
        if (online) {
            if (home == null) viewModel.loadHome()
            viewModel.syncCatalogIfNeeded()
        }
    }
    LaunchedEffect(session.isLoggedIn) {
        viewModel.refreshCart()
        if (session.isLoggedIn) {
            viewModel.refreshProfile()
            FirebaseMessaging.getInstance().token.addOnSuccessListener { token ->
                viewModel.registerPush(token)
            }
        }
    }
    LaunchedEffect(openOrderId) {
        val id = openOrderId ?: return@LaunchedEffect
        if (id > 0) {
            nav.navigate("order/$id")
        }
        onOpenOrderConsumed()
    }
    LaunchedEffect(updateReady) {
        if (updateReady) {
            viewModel.openInstallerIfReady(context) {
                context.startActivity(AppUpdate.installPermissionIntent(context))
            }
        }
    }
    LaunchedEffect(message) {
        val text = message ?: return@LaunchedEffect
        snackbar.showSnackbar(text)
        viewModel.clearMessage()
    }
    LaunchedEffect(sheetItem?.id) {
        sheetItem?.id?.let { viewModel.loadItem(it) }
    }

    MdelightTheme(session.themeMode) {
        Scaffold(
            containerColor = MaterialTheme.colorScheme.background,
            topBar = {
                TopAppBar(
                    title = {
                        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                            StoreLogo(Modifier.size(36.dp))
                            Column {
                                Text("M-DELIGHT", fontWeight = FontWeight.Bold)
                                Text("SINGER STORES", style = MaterialTheme.typography.labelSmall, color = Color(0xFFA7F3D0))
                            }
                        }
                    },
                    actions = {
                        TextButton(onClick = { viewModel.setLanguage(if (session.language == "ha") "en" else "ha") }) {
                            Text(if (session.language == "ha") "HA" else "EN", color = Color.White, fontWeight = FontWeight.Bold)
                        }
                        IconButton(onClick = { nav.navigate("search") }) {
                            Icon(Icons.Default.Search, copy.search, tint = Color.White)
                        }
                    },
                    colors = TopAppBarDefaults.topAppBarColors(
                        containerColor = Navy,
                        titleContentColor = Color.White,
                        actionIconContentColor = Color.White,
                    ),
                )
            },
            snackbarHost = { SnackbarHost(snackbar) },
            bottomBar = {
                NavigationBar(containerColor = MaterialTheme.colorScheme.surface) {
                    NavigationBarItem(route.startsWith("home"), { nav.navigate("home") { launchSingleTop = true } }, { Icon(Icons.Default.Home, null) }, label = { Text(copy.home) })
                    NavigationBarItem(route.startsWith("shop"), { nav.navigate("shop") { launchSingleTop = true } }, { Icon(Icons.Default.Storefront, null) }, label = { Text(copy.shop) })
                    NavigationBarItem(route.startsWith("scan"), { nav.navigate("scan") { launchSingleTop = true } }, { Icon(Icons.Default.QrCodeScanner, null) }, label = { Text(copy.scan) })
                    NavigationBarItem(
                        route.startsWith("cart") || route.startsWith("checkout"),
                        { nav.navigate("cart") },
                        {
                            BadgedBox(badge = {
                                val count = cart?.count ?: 0
                                if (count > 0) Badge(containerColor = Emerald) { Text("$count") }
                            }) { Icon(Icons.Default.ShoppingCart, null) }
                        },
                        label = { Text(copy.cart) },
                    )
                    NavigationBarItem(route.startsWith("account") || route.startsWith("login") || route.startsWith("orders"), { nav.navigate("account") { launchSingleTop = true } }, { Icon(Icons.Default.Person, null) }, label = { Text(copy.account) })
                }
            },
        ) { padding ->
            Box(Modifier.fillMaxSize().padding(padding)) {
                Column(Modifier.fillMaxSize()) {
                    if (!online || fromCache) {
                        Text(
                            if (!online) copy.offlineBanner else copy.cachedBanner,
                            color = Color(0xFF78350F),
                            modifier = Modifier.fillMaxWidth().background(Color(0xFFFEF3C7)).padding(horizontal = 12.dp, vertical = 8.dp),
                            style = MaterialTheme.typography.bodySmall,
                        )
                    }
                    if (busy) LinearProgressIndicator(Modifier.fillMaxWidth(), color = Emerald)
                    NavHost(nav, startDestination = "home", modifier = Modifier.weight(1f)) {
                        composable("home") { HomeScreen(viewModel, nav, copy) { sheetItem = it } }
                        composable("shop") { ShopScreen(viewModel, copy, null) { sheetItem = it } }
                        composable("shop/{slug}") { entry -> ShopScreen(viewModel, copy, entry.arguments?.getString("slug")) { sheetItem = it } }
                        composable("item/{id}") { entry -> ItemScreen(viewModel, nav, copy, entry.arguments?.getString("id")?.toLongOrNull() ?: 0L) }
                        composable("search") { SearchScreen(viewModel, copy) { sheetItem = it } }
                        composable("scan") { ScanScreen(viewModel, nav, copy) }
                        composable("cart") { CartScreen(viewModel, nav, copy) }
                        composable("checkout") { CheckoutScreen(viewModel, nav, copy) }
                        composable("login") { LoginScreen(viewModel, nav, copy) }
                        composable("register") { RegisterScreen(viewModel, nav, copy) }
                        composable("account") { AccountScreen(viewModel, nav, copy) }
                        composable("profile") { ProfileScreen(viewModel, nav, copy) }
                        composable("password") { PasswordScreen(viewModel, nav, copy) }
                        composable("about") { AboutScreen(copy) }
                        composable("orders") { OrdersScreen(viewModel, nav, copy) }
                        composable("order/{id}") { entry -> OrderSuccessScreen(viewModel, nav, copy, entry.arguments?.getString("id")?.toLongOrNull() ?: 0L) }
                    }
                }
                val hideSupportFabs = route.startsWith("scan") || route.startsWith("cart") || route.startsWith("checkout")
                if (!hideSupportFabs) {
                    Column(
                        Modifier.align(Alignment.BottomEnd).imePadding().padding(end = 16.dp, bottom = 72.dp),
                        verticalArrangement = Arrangement.spacedBy(10.dp),
                        horizontalAlignment = Alignment.End,
                    ) {
                        if (chatOpen) {
                            LiveChatPanel(
                                viewModel = viewModel,
                                copy = copy,
                                onClose = { viewModel.setChatOpen(false) },
                                onNeedLogin = {
                                    viewModel.setChatOpen(false)
                                    nav.navigate("login")
                                },
                            )
                        }
                        LiveChatFab(
                            label = copy.liveChat,
                            open = chatOpen,
                            onClick = { viewModel.setChatOpen(!chatOpen) },
                        )
                        if (whatsapp.isNotBlank()) {
                            WhatsAppFab(
                                label = copy.chatWhatsapp,
                                onClick = { openWhatsapp(context, whatsapp) },
                            )
                        }
                    }
                }
                sheetItem?.let { card ->
                    ProductSheet(
                        card = card,
                        detail = detail?.takeIf { it.id == card.id },
                        copy = copy,
                        onDismiss = { sheetItem = null },
                        onAdd = { itemId, qty ->
                            viewModel.addToCart(itemId, qty) { sheetItem = null }
                        },
                        onOpenFull = {
                            sheetItem = null
                            nav.navigate("item/${card.id}")
                        },
                    )
                }
            }
        }
        val pending = update
        if (pending != null) {
            val forced = AppUpdate.isForced(AppUpdate.installedVersionCode(context), pending)
            AlertDialog(
                onDismissRequest = { if (!forced) viewModel.dismissUpdate() },
                title = { Text(copy.updateTitle, fontWeight = FontWeight.Bold) },
                text = {
                    Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        Text(copy.updateBody)
                        if (!pending.versionName.isNullOrBlank()) {
                            Text("${pending.versionName} (${pending.versionCode})", fontWeight = FontWeight.SemiBold)
                        }
                        if (!pending.changelog.isNullOrBlank()) Text(pending.changelog.orEmpty())
                        if (updating) {
                            Text(copy.updateDownloading)
                            Text("$updateProgress%")
                        }
                        if (updateReady) Text(copy.updateReady)
                    }
                },
                confirmButton = {
                    Button(
                        onClick = {
                            viewModel.downloadAndInstall(context) {
                                context.startActivity(AppUpdate.installPermissionIntent(context))
                            }
                        },
                        enabled = updateReady || !updating,
                        colors = ButtonDefaults.buttonColors(containerColor = Emerald),
                    ) { Text(if (updateReady) copy.installUpdate else copy.updateNow) }
                },
                dismissButton = if (forced) null else {
                    { TextButton(onClick = { viewModel.dismissUpdate() }) { Text(copy.cancel) } }
                },
            )
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun HomeScreen(viewModel: StoreViewModel, nav: NavHostController, copy: Copy, onOpen: (ItemCard) -> Unit) {
    val home by viewModel.home.collectAsState()
    val refreshing by viewModel.refreshing.collectAsState()
    PullToRefreshBox(isRefreshing = refreshing, onRefresh = { viewModel.loadHome(fromPull = true) }, modifier = Modifier.fillMaxSize()) {
        LazyColumn(contentPadding = PaddingValues(16.dp), verticalArrangement = Arrangement.spacedBy(18.dp)) {
            val slides = home?.slideshow.orEmpty().filter { !it.imageUrl.isNullOrBlank() }
            val collections = home?.heroCollections.orEmpty().filter { it.items.isNotEmpty() }
            if (slides.isNotEmpty()) {
                item {
                    val pager = rememberPagerState(pageCount = { slides.size })
                    HorizontalPager(state = pager, modifier = Modifier.fillMaxWidth().height(180.dp)) { page ->
                        ProductImage(slides[page].imageUrl, "M-DELIGHT", Modifier.fillMaxSize())
                    }
                }
            }
            if (collections.isNotEmpty()) {
                item {
                    HeroCollectionDeck(collections, onOpen)
                }
            }
            if (slides.isEmpty() && collections.isEmpty()) {
                item {
                    Column(
                        Modifier
                            .fillMaxWidth()
                            .background(Brush.linearGradient(listOf(Color(0xFF064E3B), Navy)), RoundedCornerShape(20.dp))
                            .padding(18.dp),
                        verticalArrangement = Arrangement.spacedBy(8.dp),
                    ) {
                        Text(copy.heroKicker, color = Color(0xFFA7F3D0), fontWeight = FontWeight.SemiBold)
                        Text(copy.heroTitle, color = Color.White, style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold)
                        Text(copy.heroSubtitle, color = Color(0xFFE2E8F0))
                        Text(copy.sameDay, color = Color(0xFF6EE7B7), fontWeight = FontWeight.Medium)
                        Button(onClick = { nav.navigate("shop") }, colors = ButtonDefaults.buttonColors(containerColor = Emerald)) {
                            Text(copy.shopNow)
                        }
                    }
                }
            }
            item {
                Text(copy.browse.uppercase(), color = Emerald, fontWeight = FontWeight.SemiBold, style = MaterialTheme.typography.labelMedium)
                SectionHeader(copy.shopByCategory, copy.viewAll) { nav.navigate("shop") }
                Spacer(Modifier.height(8.dp))
                CategoryMarquee(home?.categories.orEmpty(), copy) { category ->
                    nav.navigate("shop/${category.slug}")
                }
            }
            item {
                SectionHeader(copy.topDeals, copy.viewAll) { nav.navigate("shop") }
                Spacer(Modifier.height(8.dp))
                val deals = home?.deals.orEmpty()
                if (deals.isEmpty() && home != null) {
                    EmptyState(copy.noProducts, copy.noProductsDesc)
                } else {
                    LazyRow(horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                        items(deals) { item ->
                            ProductCard(
                                item,
                                copy,
                                Modifier.width(if (item.variations.size > 1) 220.dp else 168.dp),
                                compact = true,
                                onClick = { onOpen(item) },
                                onAdd = { id, qty -> viewModel.addToCart(id, qty) },
                            )
                        }
                    }
                }
            }
            item {
                SectionHeader(copy.newArrivals, copy.viewAll) { nav.navigate("shop") }
                Spacer(Modifier.height(8.dp))
                val arrivals = home?.recentItems.orEmpty()
                if (arrivals.isEmpty() && home != null) {
                    EmptyState(copy.noProducts, copy.noProductsDesc)
                } else {
                    LazyRow(horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                        items(arrivals) { item ->
                            ProductCard(
                                item,
                                copy,
                                Modifier.width(if (item.variations.size > 1) 220.dp else 168.dp),
                                compact = true,
                                onClick = { onOpen(item) },
                                onAdd = { id, qty -> viewModel.addToCart(id, qty) },
                            )
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun SectionHeader(title: String, action: String, onAction: () -> Unit) {
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Text(title, fontWeight = FontWeight.Bold, style = MaterialTheme.typography.titleMedium)
        TextButton(onClick = onAction) { Text(action, color = Emerald, fontWeight = FontWeight.SemiBold) }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun ShopScreen(viewModel: StoreViewModel, copy: Copy, slug: String?, onOpen: (ItemCard) -> Unit) {
    val items by viewModel.items.collectAsState()
    val home by viewModel.home.collectAsState()
    val refreshing by viewModel.refreshing.collectAsState()
    val loadingMore by viewModel.itemsLoadingMore.collectAsState()
    val hasMore by viewModel.itemsHasMore.collectAsState()
    val gridState = rememberLazyGridState()
    LaunchedEffect(slug) {
        runCatching { gridState.scrollToItem(0) }
        viewModel.loadItems(slug, null)
    }
    val nearEnd by remember(slug) {
        derivedStateOf {
            val layout = gridState.layoutInfo
            val lastVisible = layout.visibleItemsInfo.lastOrNull()?.index ?: -1
            lastVisible >= layout.totalItemsCount - 6
        }
    }
    LaunchedEffect(nearEnd, hasMore, loadingMore, slug) {
        if (nearEnd && hasMore && !loadingMore) {
            viewModel.loadMoreItems(slug, null)
        }
    }
    Column(Modifier.fillMaxSize().padding(12.dp)) {
        Text(categoryTitle(slug, home?.categories.orEmpty(), copy.shop), fontWeight = FontWeight.Bold, style = MaterialTheme.typography.titleLarge)
        Spacer(Modifier.height(8.dp))
        PullToRefreshBox(
            isRefreshing = refreshing,
            onRefresh = { viewModel.loadItems(slug, null, fromPull = true) },
            modifier = Modifier.fillMaxSize(),
        ) {
            if (items.isEmpty() && !loadingMore) {
                EmptyState(copy.noProducts, copy.noProductsDesc)
            } else {
                LazyVerticalGrid(
                    state = gridState,
                    columns = GridCells.Fixed(2),
                    verticalArrangement = Arrangement.spacedBy(12.dp),
                    horizontalArrangement = Arrangement.spacedBy(12.dp),
                    contentPadding = PaddingValues(bottom = 16.dp),
                ) {
                    items(items, key = { it.id }) { item ->
                        ProductCard(
                            item,
                            copy,
                            Modifier.fillMaxWidth(),
                            onClick = { onOpen(item) },
                            onAdd = { id, qty -> viewModel.addToCart(id, qty) },
                        )
                    }
                    if (hasMore || loadingMore) {
                        item(span = { GridItemSpan(2) }) {
                            Box(Modifier.fillMaxWidth().padding(16.dp), contentAlignment = Alignment.Center) {
                                if (loadingMore) {
                                    CircularProgressIndicator(Modifier.size(24.dp), color = Emerald)
                                } else {
                                    TextButton(onClick = { viewModel.loadMoreItems(slug, null) }) {
                                        Text(copy.viewAll, color = Emerald, fontWeight = FontWeight.SemiBold)
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun ItemScreen(viewModel: StoreViewModel, nav: NavHostController, copy: Copy, id: Long) {
    val item by viewModel.item.collectAsState()
    LaunchedEffect(id) { viewModel.loadItem(id) }
    val detail = item
    if (detail == null) {
        Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { Text(copy.loadingProduct) }
        return
    }
    var qty by remember(id) { mutableIntStateOf(1) }
    val options = detail.pickerOptions()
    var selectedId by remember(id, options) {
        mutableStateOf(options.firstOrNull { it.id == detail.id }?.id ?: options.firstOrNull()?.id ?: detail.id)
    }
    val selected = options.firstOrNull { it.id == selectedId }
    val available = selected?.availableQty() ?: detail.availableQty()
    val purchasable = selected?.isPurchasableOnline ?: detail.isPurchasableOnline
    val price = selected?.let { if (it.effectivePrice > 0) it.effectivePrice else it.sellingPrice } ?: detail.effectivePrice
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
        Card(Modifier.fillMaxWidth(), shape = RoundedCornerShape(20.dp), colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface)) {
            Column(Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                ProductImage(selected?.imageUrl ?: detail.imageUrl, selected?.label() ?: detail.label(), Modifier.fillMaxWidth().height(240.dp))
                if (!detail.categoryName.isNullOrBlank()) {
                    Text(detail.categoryName.orEmpty(), color = Emerald, fontWeight = FontWeight.SemiBold)
                }
                Text(selected?.label()?.takeIf { it.isNotBlank() } ?: detail.label(), style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold)
                Text(naira(price), color = Emerald, style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
                Text(if (purchasable && available > 0) copy.inStock else copy.outOfStock, color = if (purchasable && available > 0) Emerald else MaterialTheme.colorScheme.error)
                Text("${copy.availableQty}: $available", fontWeight = FontWeight.Medium)
                if (!detail.description.isNullOrBlank()) Text(detail.description)
                if (options.isNotEmpty()) {
                    Text(copy.chooseAVariant, fontWeight = FontWeight.SemiBold)
                    VariationPicker(
                        options = options,
                        selectedId = selectedId,
                        copy = copy,
                        onSelect = {
                            selectedId = it
                            qty = 1
                        },
                    )
                }
                if (purchasable && available > 0) {
                    QuantityStepper(qty, available) { qty = it }
                }
                Button(
                    onClick = { viewModel.addToCart(selectedId, qty.coerceIn(1, available.coerceAtLeast(1))) },
                    enabled = purchasable && available > 0,
                    modifier = Modifier.fillMaxWidth(),
                    colors = ButtonDefaults.buttonColors(containerColor = Emerald),
                    shape = RoundedCornerShape(14.dp),
                ) {
                    Text(if (purchasable && available > 0) copy.addToCart else copy.unavailable)
                }
            }
        }
    }
}

@Composable
private fun SearchScreen(viewModel: StoreViewModel, copy: Copy, onOpen: (ItemCard) -> Unit) {
    val results by viewModel.search.collectAsState()
    var query by remember { mutableStateOf("") }
    val keyboard = LocalSoftwareKeyboardController.current
    fun runSearch() {
        keyboard?.hide()
        if (query.isNotBlank()) viewModel.search(query.trim(), suggestionMode(query.trim()))
    }
    LaunchedEffect(query) {
        if (!shouldSuggest(query)) {
            viewModel.clearSearch()
            return@LaunchedEffect
        }
        delay(80)
        viewModel.suggest(query.trim())
    }
    Column(Modifier.fillMaxSize().padding(16.dp)) {
        BrandField(
            query,
            { query = it },
            copy.searchHint,
            keyboardOptions = KeyboardOptions(imeAction = ImeAction.Search),
        )
        Spacer(Modifier.height(8.dp))
        Button(onClick = { runSearch() }, modifier = Modifier.fillMaxWidth(), colors = ButtonDefaults.buttonColors(containerColor = Emerald), shape = RoundedCornerShape(14.dp)) { Text(copy.search) }
        Spacer(Modifier.height(12.dp))
        if (results.isNotEmpty() && query.isNotBlank()) {
            Text(copy.suggestions, fontWeight = FontWeight.SemiBold)
            Spacer(Modifier.height(8.dp))
        }
        if (results.isEmpty() && query.isNotBlank()) {
            EmptyState(copy.noProducts, copy.noProductsDesc)
        }
        LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp)) {
            items(results) { item ->
                val card = item.toCard()
                val options = card.pickerOptions().ifEmpty { item.pickerOptions() }
                var selectedId by remember(item.id, options) {
                    mutableStateOf(options.firstOrNull { it.id == item.id }?.id ?: options.firstOrNull()?.id ?: item.id)
                }
                val selected = options.firstOrNull { it.id == selectedId }
                var qty by remember(item.id, selectedId) { mutableIntStateOf(1) }
                val available = selected?.availableQty() ?: item.availableQty()
                Card(
                    Modifier.fillMaxWidth().clickable { onOpen(card) },
                    shape = RoundedCornerShape(14.dp),
                ) {
                    Column(Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            ProductImage(item.imageUrl, item.label(), Modifier.size(56.dp))
                            Spacer(Modifier.width(12.dp))
                            Column {
                                Text(item.label(), fontWeight = FontWeight.Medium)
                                Text(naira(selected?.let { if (it.effectivePrice > 0) it.effectivePrice else it.sellingPrice } ?: item.price()), color = Emerald)
                                Text("${copy.availableQty}: $available", style = MaterialTheme.typography.bodySmall)
                            }
                        }
                        if (options.isNotEmpty()) {
                            Text(copy.chooseAVariant, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            VariationPicker(
                                options = options,
                                selectedId = selectedId,
                                copy = copy,
                                compact = true,
                                onSelect = {
                                    selectedId = it
                                    qty = 1
                                },
                            )
                            if (available > 0) {
                                QuantityStepper(qty.coerceAtMost(available.coerceAtLeast(1)), available) { qty = it }
                                Button(
                                    onClick = { viewModel.addToCart(selectedId, qty.coerceIn(1, available.coerceAtLeast(1))) },
                                    colors = ButtonDefaults.buttonColors(containerColor = Emerald),
                                    modifier = Modifier.fillMaxWidth(),
                                ) { Text(copy.addToCart) }
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun ScanScreen(viewModel: StoreViewModel, nav: NavHostController, copy: Copy) {
    val context = LocalContext.current
    val scanItem by viewModel.scanItem.collectAsState()
    val scanDetail by viewModel.scanDetail.collectAsState()
    val scanDetailReady by viewModel.scanDetailReady.collectAsState()
    val scanMiss by viewModel.scanMiss.collectAsState()
    val scanCode by viewModel.scanCode.collectAsState()
    val scanQtyInitial by viewModel.scanQuantity.collectAsState()
    var resetKey by remember { mutableIntStateOf(0) }
    var granted by remember {
        mutableStateOf(ContextCompat.checkSelfPermission(context, Manifest.permission.CAMERA) == PackageManager.PERMISSION_GRANTED)
    }
    val launcher = rememberLauncherForActivityResult(ActivityResultContracts.RequestPermission()) { granted = it }
    LaunchedEffect(Unit) {
        if (!granted) launcher.launch(Manifest.permission.CAMERA)
    }
    fun rearm() {
        viewModel.clearScan()
        resetKey += 1
    }

    val item = scanItem
    val variations = scanDetail?.pickerOptions().orEmpty()
    val hasVariations = variations.size > 1

    // Auto-rearm only when there is no variation choice to make.
    LaunchedEffect(scanCode, item?.id, scanMiss, scanDetailReady, hasVariations) {
        if (scanMiss) {
            delay(2_800)
            rearm()
        } else if (item != null && scanDetailReady && !hasVariations) {
            delay(2_800)
            rearm()
        }
    }

    Column(Modifier.fillMaxSize()) {
        if (granted) {
            Box(Modifier.weight(1f)) {
                BarcodeCamera(
                    resetKey = resetKey,
                    hint = copy.pointCamera,
                    active = scanItem == null && !scanMiss,
                ) { code -> viewModel.scanBarcode(code) }
            }
        } else {
            Box(Modifier.weight(1f), contentAlignment = Alignment.Center) { Text(copy.cameraNeeded) }
        }

        var selectedVariationId by remember(item?.id, scanDetail?.id) {
            mutableStateOf<Long?>(variations.firstOrNull { it.id == item?.id }?.id ?: variations.firstOrNull()?.id)
        }
        val selectedVariation = variations.firstOrNull { it.id == selectedVariationId } ?: variations.firstOrNull()
        var scanQty by remember(item?.id, selectedVariationId, scanQtyInitial) { mutableIntStateOf(scanQtyInitial.coerceAtLeast(1)) }

        if (item != null || scanMiss) {
            Card(
                Modifier.fillMaxWidth().padding(12.dp),
                shape = RoundedCornerShape(18.dp),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
            ) {
                Column(
                    Modifier.padding(14.dp).heightIn(max = 420.dp).verticalScroll(rememberScrollState()),
                    verticalArrangement = Arrangement.spacedBy(8.dp),
                ) {
                    if (item != null) {
                        if (hasVariations) {
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                ProductImage(item.imageUrl, item.label(), Modifier.size(56.dp))
                                Spacer(Modifier.width(12.dp))
                                Column(Modifier.weight(1f)) {
                                    Text(item.label(), fontWeight = FontWeight.Bold)
                                    Text(
                                        copy.chooseAVariant,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                        style = MaterialTheme.typography.bodySmall,
                                    )
                                }
                            }

                            VariationPicker(
                                options = variations,
                                selectedId = selectedVariationId,
                                copy = copy,
                                onSelect = {
                                    selectedVariationId = it
                                    scanQty = 1
                                },
                            )

                            val chosen = selectedVariation
                            if (chosen != null) {
                                val available = chosen.availableQty()
                                val canAdd = available > 0 && !chosen.stockStatus.orEmpty().contains("out", ignoreCase = true)
                                androidx.compose.material3.HorizontalDivider()
                                Text(copy.quantity, fontWeight = FontWeight.SemiBold)
                                QuantityStepper(scanQty.coerceAtMost(available.coerceAtLeast(1)), available) { scanQty = it }
                                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                    Button(
                                        onClick = {
                                            viewModel.addToCart(chosen.id, scanQty.coerceIn(1, available.coerceAtLeast(1))) { rearm() }
                                        },
                                        enabled = canAdd,
                                        colors = ButtonDefaults.buttonColors(containerColor = Emerald),
                                        modifier = Modifier.weight(1f),
                                    ) { Text(copy.addToCart) }
                                    OutlinedButton(onClick = { rearm() }, modifier = Modifier.weight(1f)) { Text(copy.cancel) }
                                }
                                TextButton(onClick = { nav.navigate("item/${chosen.id}") }) { Text(copy.tapForDetails, color = Emerald) }
                            }
                        } else {
                            val available = item.availableQty()
                            val canAdd = available > 0 && !item.stockStatus.orEmpty().contains("out", ignoreCase = true)
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                ProductImage(item.imageUrl, item.label(), Modifier.size(64.dp))
                                Spacer(Modifier.width(12.dp))
                                Column(Modifier.weight(1f)) {
                                    Text(item.label(), fontWeight = FontWeight.Bold)
                                    Text(naira(item.price()), color = Emerald, fontWeight = FontWeight.Bold)
                                    Text(
                                        if (!canAdd) copy.outOfStock else copy.inStock,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    )
                                    Text("${copy.availableQty}: $available", color = MaterialTheme.colorScheme.onSurfaceVariant)
                                    if (!scanDetailReady) {
                                        Text(copy.loading, color = MaterialTheme.colorScheme.onSurfaceVariant, style = MaterialTheme.typography.bodySmall)
                                    }
                                }
                            }
                            if (canAdd) {
                                Text(copy.quantity, fontWeight = FontWeight.SemiBold)
                                QuantityStepper(scanQty.coerceAtMost(available.coerceAtLeast(1)), available) { scanQty = it }
                            }
                            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                Button(
                                    onClick = {
                                        viewModel.addToCart(item.id, scanQty.coerceIn(1, available.coerceAtLeast(1))) { rearm() }
                                    },
                                    enabled = canAdd,
                                    colors = ButtonDefaults.buttonColors(containerColor = Emerald),
                                    modifier = Modifier.weight(1f),
                                ) { Text(copy.addToCart) }
                                OutlinedButton(onClick = { rearm() }, modifier = Modifier.weight(1f)) { Text(copy.cancel) }
                            }
                            TextButton(onClick = { nav.navigate("item/${item.id}") }) { Text(copy.tapForDetails, color = Emerald) }
                        }
                    } else {
                        Text(copy.noScanMatch, fontWeight = FontWeight.SemiBold)
                        OutlinedButton(onClick = { rearm() }, modifier = Modifier.fillMaxWidth()) { Text(copy.cancel) }
                    }
                    Text(copy.scanCancelHint, color = MaterialTheme.colorScheme.onSurfaceVariant, style = MaterialTheme.typography.bodySmall)
                }
            }
        }
    }
}

@Composable
private fun CartScreen(viewModel: StoreViewModel, nav: NavHostController, copy: Copy) {
    val cart by viewModel.cart.collectAsState()
    val updatingLine by viewModel.updatingLine.collectAsState()
    LaunchedEffect(Unit) { viewModel.refreshCart(silent = true) }
    val lines = cart?.items.orEmpty()
    Column(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
        Text(copy.shoppingCart, style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.ExtraBold)
        Text("${cart?.count ?: 0} ${copy.itemsInCart}", color = MaterialTheme.colorScheme.onSurfaceVariant)
        if (lines.isEmpty()) {
            Card(
                Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(24.dp),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
            ) {
                Column(
                    Modifier.fillMaxWidth().padding(28.dp),
                    horizontalAlignment = Alignment.CenterHorizontally,
                    verticalArrangement = Arrangement.spacedBy(10.dp),
                ) {
                    Box(
                        Modifier.size(88.dp).clip(CircleShape).background(MaterialTheme.colorScheme.surfaceVariant),
                        contentAlignment = Alignment.Center,
                    ) {
                        Icon(Icons.Default.ShoppingCart, contentDescription = null, tint = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.size(40.dp))
                    }
                    Text(copy.emptyCart, fontWeight = FontWeight.Bold, style = MaterialTheme.typography.titleMedium)
                    Text(copy.emptyCartDesc, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    Button(
                        onClick = { nav.navigate("shop") },
                        colors = ButtonDefaults.buttonColors(containerColor = Emerald),
                        shape = RoundedCornerShape(14.dp),
                    ) {
                        Icon(Icons.Default.ShoppingBag, contentDescription = null)
                        Spacer(Modifier.width(8.dp))
                        Text(copy.continueShopping)
                    }
                }
            }
        } else {
            LazyColumn(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                items(lines, key = { it.id }) { line ->
                    Card(
                        Modifier.fillMaxWidth(),
                        shape = RoundedCornerShape(20.dp),
                        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp),
                    ) {
                        Row(Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                            ProductImage(line.image, line.name.orEmpty(), Modifier.size(76.dp))
                            Spacer(Modifier.width(12.dp))
                            Column(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                    Column(Modifier.weight(1f).padding(end = 8.dp)) {
                                        Text(line.name.orEmpty(), fontWeight = FontWeight.SemiBold, maxLines = 2, overflow = TextOverflow.Ellipsis)
                                        if (!line.category.isNullOrBlank()) {
                                            Text(line.category.orEmpty(), color = MaterialTheme.colorScheme.onSurfaceVariant, style = MaterialTheme.typography.bodySmall)
                                        }
                                    }
                                    IconButton(onClick = { viewModel.removeLine(line.id) }, enabled = updatingLine != line.id) {
                                        Icon(Icons.Default.Delete, contentDescription = copy.remove, tint = MaterialTheme.colorScheme.onSurfaceVariant)
                                    }
                                }
                                Text("${copy.unitPrice}: ${naira(line.price)}", color = MaterialTheme.colorScheme.onSurfaceVariant, style = MaterialTheme.typography.bodySmall)
                                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                                    Row(
                                        Modifier
                                            .clip(RoundedCornerShape(12.dp))
                                            .background(MaterialTheme.colorScheme.surfaceVariant),
                                        verticalAlignment = Alignment.CenterVertically,
                                    ) {
                                        TextButton(
                                            onClick = { if (line.quantity > 1) viewModel.updateQuantity(line.id, line.quantity - 1) },
                                            enabled = updatingLine != line.id && line.quantity > 1,
                                        ) { Text("-") }
                                        Text("${line.quantity}", fontWeight = FontWeight.Bold, modifier = Modifier.width(28.dp), textAlign = androidx.compose.ui.text.style.TextAlign.Center)
                                        TextButton(
                                            onClick = { viewModel.updateQuantity(line.id, line.quantity + 1) },
                                            enabled = updatingLine != line.id && (line.max == null || line.quantity < (line.max ?: 99)),
                                        ) { Text("+") }
                                    }
                                    Column(horizontalAlignment = Alignment.End) {
                                        Text("${naira(line.price)} × ${line.quantity}", color = MaterialTheme.colorScheme.onSurfaceVariant, style = MaterialTheme.typography.bodySmall)
                                        Text(naira(line.price * line.quantity), color = Emerald, fontWeight = FontWeight.Bold)
                                    }
                                }
                            }
                        }
                    }
                }
            }
            Card(
                Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(20.dp),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
            ) {
                Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    Text(copy.orderSummary, fontWeight = FontWeight.Bold, style = MaterialTheme.typography.titleMedium)
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text(copy.subtotal, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        Text(naira(cart?.subtotal ?: 0.0), fontWeight = FontWeight.SemiBold)
                    }
                    Text(copy.deliveryFeeNote, color = MaterialTheme.colorScheme.onSurfaceVariant, style = MaterialTheme.typography.bodySmall)
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text(copy.total, fontWeight = FontWeight.Bold)
                        Text(naira(cart?.subtotal ?: 0.0), color = Emerald, fontWeight = FontWeight.ExtraBold, style = MaterialTheme.typography.titleLarge)
                    }
                    OutlinedButton(onClick = { nav.navigate("shop") }, modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(14.dp)) {
                        Text(copy.continueShopping)
                    }
                    Button(
                        onClick = { nav.navigate("checkout") },
                        enabled = lines.isNotEmpty(),
                        modifier = Modifier.fillMaxWidth(),
                        colors = ButtonDefaults.buttonColors(containerColor = Emerald),
                        shape = RoundedCornerShape(14.dp),
                    ) { Text(copy.proceedCheckout) }
                }
            }
        }
    }
}

@Composable
private fun CheckoutScreen(viewModel: StoreViewModel, nav: NavHostController, copy: Copy) {
    val checkout by viewModel.checkout.collectAsState()
    val cart by viewModel.cart.collectAsState()
    val session by viewModel.session.collectAsState()
    val savedCheckout by viewModel.savedCheckout.collectAsState()
    val whatsapp by viewModel.whatsappNumber.collectAsState()
    val context = LocalContext.current
    LaunchedEffect(Unit) {
        viewModel.loadCheckout()
        viewModel.refreshCart(silent = true)
        viewModel.loadWhatsapp()
        viewModel.loadSavedCheckout()
    }
    var name by remember { mutableStateOf(session.name) }
    var phone by remember { mutableStateOf(session.phone) }
    var email by remember { mutableStateOf(session.email) }
    var method by remember { mutableStateOf("") }
    var address by remember { mutableStateOf(session.address) }
    var locationId by remember { mutableStateOf("") }
    var notes by remember { mutableStateOf("") }
    var saveDetails by remember { mutableStateOf(true) }
    var bankOpen by remember { mutableStateOf(false) }
    var summaryOpen by remember { mutableStateOf(false) }
    var attempted by remember { mutableStateOf(false) }
    var receiptFile by remember { mutableStateOf<File?>(null) }
    var receiptName by remember { mutableStateOf("") }
    var receiptMime by remember { mutableStateOf("image/jpeg") }
    var receiptError by remember { mutableStateOf<String?>(null) }
    var payment by remember { mutableStateOf("bank_transfer") }
    LaunchedEffect(method) {
        if (method == "delivery") payment = "bank_transfer"
        else if (method == "pickup") payment = "cash_on_delivery"
    }
    val picker = rememberLauncherForActivityResult(ActivityResultContracts.OpenDocument()) { uri ->
        if (uri == null) return@rememberLauncherForActivityResult
        val copied = copyReceipt(context, uri, copy)
        if (copied.error != null) {
            receiptError = copied.error
            receiptFile = null
            receiptName = ""
        } else {
            receiptFile = copied.file
            receiptName = copied.name
            receiptMime = copied.mime
            receiptError = null
        }
    }
    LaunchedEffect(checkout?.user, savedCheckout) {
        val saved = savedCheckout
        val user = checkout?.user
        if (name.isBlank()) name = saved?.name ?: user?.name.orEmpty()
        if (phone.isBlank()) phone = saved?.phone ?: user?.phone.orEmpty()
        if (email.isBlank()) email = saved?.email ?: user?.email.orEmpty()
        if (address.isBlank()) address = saved?.address ?: user?.address.orEmpty()
        if (locationId.isBlank()) locationId = saved?.deliveryLocationId.orEmpty()
        if (notes.isBlank()) notes = saved?.notes.orEmpty()
    }
    val selectedLocation = checkout?.deliveryLocations.orEmpty().firstOrNull { it.id.toString() == locationId }
    val deliveryFee = if (method == "delivery" && checkout?.deliverySettings?.showFeeSelector != false && checkout?.cart?.isBulkOrder != true) {
        selectedLocation?.cost?.toDoubleOrNull() ?: 0.0
    } else {
        0.0
    }
    val subtotal = checkout?.cart?.subtotal ?: cart?.subtotal ?: 0.0
    val nameError = attempted && name.isBlank()
    val phoneError = attempted && (phone.isBlank() || phone.filter { it.isDigit() }.length < 10)
    val emailError = attempted && email.isNotBlank() && !email.contains("@")
    val methodError = attempted && method != "pickup" && method != "delivery"
    val areaNeeded = method == "delivery" && checkout?.deliverySettings?.showFeeSelector != false
    val areaError = attempted && areaNeeded && locationId.isBlank()
    val addressError = attempted && method == "delivery" && address.isBlank()
    val darkUi = MaterialTheme.colorScheme.background.luminance() < 0.4f
    val addressInk = MaterialTheme.colorScheme.onSurface
    val addressCardBg = if (darkUi) Color(0xFF1E293B) else Color(0xFFFFFBEB)
    val addressBorder = if (addressError) MaterialTheme.colorScheme.error else if (darkUi) Color(0xFFFBBF24) else Color(0xFFB45309)
    val needsReceipt = payment == "bank_transfer"
    val receiptMissing = needsReceipt && receiptFile == null
    val canPlace = !receiptMissing
    val agentWhatsapp = checkout?.deliverySettings?.contactWhatsapps.orEmpty().firstOrNull().orEmpty().ifBlank { whatsapp }
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
        Text(copy.checkout, style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.ExtraBold)
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceEvenly) {
            Text("1  ${copy.cart}", color = Emerald, fontWeight = FontWeight.SemiBold)
            Text("2  ${copy.checkout}", color = Emerald, fontWeight = FontWeight.Bold)
            Text("3  ${copy.order}", color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
        if (!session.isLoggedIn) {
            Text(copy.guestCheckoutHint, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
        if (attempted && (nameError || phoneError || emailError || methodError || areaError || addressError || receiptMissing)) {
            Card(Modifier.fillMaxWidth(), shape = RoundedCornerShape(14.dp), colors = CardDefaults.cardColors(containerColor = Color(0xFFFEF2F2))) {
                Text(copy.requiredField, color = MaterialTheme.colorScheme.error, fontWeight = FontWeight.SemiBold, modifier = Modifier.padding(12.dp))
            }
        }
        SectionCard(copy.contactInfo, Icons.Default.Person) {
            BrandField(name, { name = it }, copy.fullName, isError = nameError, errorText = copy.requiredField)
            BrandField(
                phone,
                { phone = it },
                copy.phone,
                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone),
                isError = phoneError,
                errorText = if (phone.isBlank()) copy.requiredField else copy.invalidPhone,
            )
            BrandField(
                email,
                { email = it },
                copy.emailOptional,
                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email),
                isError = emailError,
                errorText = copy.invalidEmail,
            )
            if (session.isLoggedIn) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    androidx.compose.material3.Checkbox(checked = saveDetails, onCheckedChange = { saveDetails = it })
                    Text(copy.saveDetails)
                }
            }
        }
        SectionCard(copy.deliveryMethod, Icons.Default.LocalShipping) {
            ChoiceCard(method == "pickup", copy.storePickup, copy.storePickupDesc, copy.free) { method = "pickup" }
            ChoiceCard(method == "delivery", copy.homeDelivery, copy.homeDeliveryDesc) { method = "delivery" }
            if (methodError) Text(copy.selectDeliveryMethodError, color = MaterialTheme.colorScheme.error, fontWeight = FontWeight.SemiBold)
            if (method == "delivery") {
                if (checkout?.deliverySettings?.showFeeSelector != false) {
                    Text(copy.deliveryArea, fontWeight = FontWeight.SemiBold, color = if (areaError) MaterialTheme.colorScheme.error else MaterialTheme.colorScheme.onSurface)
                    checkout?.deliveryLocations.orEmpty().forEach { location ->
                        ChoiceCard(
                            locationId == location.id.toString(),
                            location.name.orEmpty(),
                            location.description.orEmpty().ifBlank { copy.selectArea },
                            naira(location.cost?.toDoubleOrNull() ?: 0.0),
                        ) { locationId = location.id.toString() }
                    }
                    if (areaError) Text(copy.selectDeliveryAreaError, color = MaterialTheme.colorScheme.error, fontWeight = FontWeight.SemiBold)
                } else if (!checkout?.deliverySettings?.contactMessage.isNullOrBlank()) {
                    Text(checkout?.deliverySettings?.contactMessage.orEmpty(), color = MaterialTheme.colorScheme.onSurfaceVariant)
                    if (agentWhatsapp.isNotBlank()) {
                        Button(
                            onClick = { openWhatsapp(context, agentWhatsapp) },
                            colors = ButtonDefaults.buttonColors(containerColor = Color(0xFF22C55E)),
                            shape = RoundedCornerShape(14.dp),
                        ) {
                            Icon(
                                painter = painterResource(R.drawable.ic_whatsapp),
                                contentDescription = null,
                                tint = Color.White,
                                modifier = Modifier.size(20.dp),
                            )
                            Spacer(Modifier.width(8.dp))
                            Text(copy.chatWhatsapp)
                        }
                    }
                }
                Card(
                    Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(16.dp),
                    colors = CardDefaults.cardColors(containerColor = addressCardBg),
                    border = androidx.compose.foundation.BorderStroke(2.dp, addressBorder),
                ) {
                    Column(Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        Text(copy.streetAddress, fontWeight = FontWeight.ExtraBold, style = MaterialTheme.typography.titleMedium, color = addressInk)
                        Text(copy.streetAddressHint, color = addressInk, style = MaterialTheme.typography.bodySmall, fontWeight = FontWeight.SemiBold)
                        BrandField(
                            address,
                            { address = it },
                            copy.streetAddressHint,
                            prominent = true,
                            isError = addressError,
                            errorText = copy.enterDeliveryAddress,
                            singleLine = false,
                        )
                    }
                }
                if (checkout?.cart?.isBulkOrder == true) {
                    Text(copy.bulkDeliveryNote, color = Color(0xFFB45309), style = MaterialTheme.typography.bodySmall)
                }
            }
        }
        SectionCard(copy.paymentMethod, Icons.Default.Payment) {
            ChoiceCard(
                selected = payment == "cash_on_delivery",
                title = copy.cash,
                subtitle = if (method == "delivery") copy.cashUnavailable else copy.cashOnPickup,
                trailing = "COD",
                enabled = method == "pickup",
                struck = method == "delivery",
            ) { payment = "cash_on_delivery" }
            ChoiceCard(
                selected = payment == "bank_transfer",
                title = copy.bankTransfer,
                subtitle = copy.bankTransferDesc,
                trailing = copy.payByTransfer,
            ) { payment = "bank_transfer" }
            if (needsReceipt) {
            FoldSection(copy.bankDetails, bankOpen, { bankOpen = !bankOpen }, copy.tapToReveal) {
                checkout?.paymentSettings?.bankTransferInstructions?.takeIf { it.isNotBlank() }?.let {
                    Text(it, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                val accounts = checkout?.bankAccounts.orEmpty().ifEmpty {
                    listOfNotNull(
                        checkout?.paymentSettings?.let {
                            com.mdelightsingerstores.app.data.BankAccount(it.bankName, it.accountName, it.accountNumber)
                        },
                    )
                }
                accounts.forEach { bank ->
                    Card(Modifier.fillMaxWidth(), shape = RoundedCornerShape(14.dp), colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceVariant)) {
                        Column(Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            Text(bank.bankName.orEmpty(), fontWeight = FontWeight.Bold)
                            Text("${copy.accountName}: ${bank.accountName.orEmpty()}")
                            CopyableAccountRow(copy.accountNumber, bank.accountNumber.orEmpty(), copy.copyAccount) {
                                copyText(context, bank.accountNumber.orEmpty(), copy.copiedAccount)
                            }
                        }
                    }
                }
            }
            Text(copy.uploadReceipt, fontWeight = FontWeight.SemiBold)
            Text(copy.uploadReceiptDesc, color = MaterialTheme.colorScheme.onSurfaceVariant, style = MaterialTheme.typography.bodySmall)
            if (receiptFile == null) {
                OutlinedButton(
                    onClick = { picker.launch(arrayOf("image/jpeg", "image/png", "application/pdf")) },
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(14.dp),
                ) {
                    Icon(Icons.Default.UploadFile, contentDescription = null)
                    Spacer(Modifier.width(8.dp))
                    Text(copy.uploadReceipt)
                }
            } else {
                Card(Modifier.fillMaxWidth(), shape = RoundedCornerShape(14.dp), colors = CardDefaults.cardColors(containerColor = EmeraldSoft)) {
                    Column(Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                        Text(copy.receiptAttached, color = EmeraldDark, fontWeight = FontWeight.Bold)
                        Text(receiptName, maxLines = 1, overflow = TextOverflow.Ellipsis)
                        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            TextButton(onClick = { picker.launch(arrayOf("image/jpeg", "image/png", "application/pdf")) }) { Text(copy.changeFile, color = Emerald) }
                            TextButton(onClick = { receiptFile = null; receiptName = "" }) { Text(copy.removeFile) }
                        }
                    }
                }
            }
            if (!receiptError.isNullOrBlank()) {
                Text(receiptError.orEmpty(), color = MaterialTheme.colorScheme.error, fontWeight = FontWeight.SemiBold)
            } else if (attempted && receiptMissing) {
                Text(copy.uploadReceiptError, color = MaterialTheme.colorScheme.error, fontWeight = FontWeight.SemiBold)
            }
            }
        }
        SectionCard(copy.orderNotes, Icons.Default.ReceiptLong) {
            BrandField(notes, { notes = it }, copy.specialInstructions)
        }
        FoldSection(copy.yourOrder, summaryOpen, { summaryOpen = !summaryOpen }, copy.viewOrderSummary) {
            cart?.items.orEmpty().forEach { line ->
                Column(Modifier.fillMaxWidth(), verticalArrangement = Arrangement.spacedBy(2.dp)) {
                    Text(line.name.orEmpty(), fontWeight = FontWeight.SemiBold, maxLines = 1, overflow = TextOverflow.Ellipsis)
                    Text("${copy.unitPrice}: ${naira(line.price)}", color = MaterialTheme.colorScheme.onSurfaceVariant, style = MaterialTheme.typography.bodySmall)
                    Text("${naira(line.price)} × ${line.quantity} = ${naira(line.price * line.quantity)}", fontWeight = FontWeight.SemiBold)
                }
            }
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text(copy.subtotal)
                Text(naira(subtotal), fontWeight = FontWeight.SemiBold)
            }
            if (method == "delivery") {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text(copy.delivery)
                    Text(if (deliveryFee > 0) naira(deliveryFee) else copy.deliveryFeeNote)
                }
            }
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text(copy.total, fontWeight = FontWeight.Bold)
                Text(naira(subtotal + deliveryFee), color = Emerald, fontWeight = FontWeight.ExtraBold)
            }
        }
        Button(
            onClick = {
                attempted = true
                val badName = name.isBlank()
                val badPhone = phone.isBlank() || phone.filter { it.isDigit() }.length < 10
                val badEmail = email.isNotBlank() && !email.contains("@")
                val badArea = areaNeeded && locationId.isBlank()
                val badMethod = method != "pickup" && method != "delivery"
                val badAddress = method == "delivery" && address.isBlank()
                if (badName || badPhone || badEmail || badMethod || badArea || badAddress) {
                    return@Button
                }
                if (needsReceipt && receiptFile == null) {
                    receiptError = copy.uploadReceiptError
                    return@Button
                }
                viewModel.placeOrder(name, phone, email, method, address, locationId, payment, notes, saveDetails, receiptFile, receiptMime) { orderId ->
                    nav.navigate("order/$orderId")
                }
            },
            enabled = canPlace,
            modifier = Modifier.fillMaxWidth(),
            colors = ButtonDefaults.buttonColors(
                containerColor = Emerald,
                disabledContainerColor = Color(0xFFFEF3C7),
                disabledContentColor = Color(0xFF92400E),
            ),
            shape = RoundedCornerShape(14.dp),
        ) { Text(if (canPlace) "${copy.placeOrder} — ${naira(subtotal + deliveryFee)}" else copy.uploadReceiptCta) }
        if (!canPlace) {
            Text(copy.uploadReceiptError, color = Color(0xFFB45309), fontWeight = FontWeight.SemiBold)
        }
        OutlinedButton(onClick = { nav.navigate("cart") }, modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(14.dp)) {
            Text(copy.backToCart)
        }
        Spacer(Modifier.height(72.dp))
    }
}

@Composable
private fun LoginScreen(viewModel: StoreViewModel, nav: NavHostController, copy: Copy) {
    var email by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var attempted by remember { mutableStateOf(false) }
    val authError by viewModel.authError.collectAsState()
    val needsVerification by viewModel.needsVerification.collectAsState()
    val verifyEmail by viewModel.verifyEmail.collectAsState()
    LaunchedEffect(Unit) { viewModel.clearAuthError() }
    val emailError = attempted && (email.isBlank() || !email.contains("@"))
    val passwordError = attempted && password.isBlank()
    Column(
        Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(20.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
    ) {
        AuthBrandHeader(copy.welcomeBack, copy.signInSubtitle)
        Card(
            Modifier.fillMaxWidth(),
            shape = RoundedCornerShape(24.dp),
            colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
            elevation = CardDefaults.cardElevation(defaultElevation = 2.dp),
        ) {
            Column(Modifier.padding(18.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
                BrandField(
                    email,
                    { email = it; viewModel.clearAuthError() },
                    copy.emailAddress,
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email, imeAction = ImeAction.Next),
                    isError = emailError,
                    errorText = if (email.isBlank()) copy.requiredField else copy.invalidEmail,
                )
                BrandField(
                    password,
                    { password = it; viewModel.clearAuthError() },
                    copy.password,
                    visualTransformation = PasswordVisualTransformation(),
                    isError = passwordError,
                    errorText = copy.requiredField,
                )
                if (!authError.isNullOrBlank()) {
                    Text(authError.orEmpty(), color = MaterialTheme.colorScheme.error, fontWeight = FontWeight.Medium)
                }
                if (needsVerification) {
                    Text(copy.verifyEmailHint, color = MaterialTheme.colorScheme.onSurfaceVariant, style = MaterialTheme.typography.bodySmall)
                    OutlinedButton(
                        onClick = { viewModel.resendVerification(email.ifBlank { verifyEmail }) },
                        modifier = Modifier.fillMaxWidth(),
                        shape = RoundedCornerShape(14.dp),
                    ) { Text(copy.resendVerification) }
                }
                Button(
                    onClick = {
                        attempted = true
                        if (email.isBlank() || !email.contains("@") || password.isBlank()) return@Button
                        viewModel.login(email, password) { nav.navigate("account") }
                    },
                    modifier = Modifier.fillMaxWidth(),
                    colors = ButtonDefaults.buttonColors(containerColor = Emerald),
                    shape = RoundedCornerShape(14.dp),
                ) { Text(copy.signIn) }
            }
        }
        TextButton(onClick = { nav.navigate("register") }) { Text(copy.createAccount, color = Emerald, fontWeight = FontWeight.SemiBold) }
    }
}

@Composable
private fun RegisterScreen(viewModel: StoreViewModel, nav: NavHostController, copy: Copy) {
    var name by remember { mutableStateOf("") }
    var email by remember { mutableStateOf("") }
    var phone by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var confirmation by remember { mutableStateOf("") }
    var attempted by remember { mutableStateOf(false) }
    val authError by viewModel.authError.collectAsState()
    LaunchedEffect(Unit) { viewModel.clearAuthError() }
    val nameError = attempted && name.isBlank()
    val emailError = attempted && (email.isBlank() || !email.contains("@"))
    val passwordError = attempted && password.length < 8
    val confirmError = attempted && confirmation != password
    Column(
        Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(20.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
    ) {
        AuthBrandHeader(copy.createAccount, copy.startShopping)
        Card(
            Modifier.fillMaxWidth(),
            shape = RoundedCornerShape(24.dp),
            colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
            elevation = CardDefaults.cardElevation(defaultElevation = 2.dp),
        ) {
            Column(Modifier.padding(18.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
                BrandField(name, { name = it; viewModel.clearAuthError() }, copy.fullName, isError = nameError, errorText = copy.requiredField)
                BrandField(
                    email,
                    { email = it; viewModel.clearAuthError() },
                    copy.emailAddress,
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email, imeAction = ImeAction.Next),
                    isError = emailError,
                    errorText = if (email.isBlank()) copy.requiredField else copy.invalidEmail,
                )
                BrandField(
                    phone,
                    { phone = it; viewModel.clearAuthError() },
                    copy.phoneOptional,
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone, imeAction = ImeAction.Next),
                )
                BrandField(password, { password = it; viewModel.clearAuthError() }, copy.password, visualTransformation = PasswordVisualTransformation(), isError = passwordError, errorText = copy.passwordHint)
                Text(copy.passwordHint, color = MaterialTheme.colorScheme.onSurfaceVariant, style = MaterialTheme.typography.bodySmall)
                BrandField(confirmation, { confirmation = it; viewModel.clearAuthError() }, copy.confirmPassword, visualTransformation = PasswordVisualTransformation(), isError = confirmError, errorText = copy.passwordMismatch)
                if (!authError.isNullOrBlank()) {
                    Text(authError.orEmpty(), color = MaterialTheme.colorScheme.error, fontWeight = FontWeight.Medium)
                }
                Button(
                    onClick = {
                        attempted = true
                        if (name.isBlank() || email.isBlank() || !email.contains("@") || password.length < 8 || confirmation != password) return@Button
                        viewModel.register(name, email, password, phone, confirmation) { nav.navigate("login") }
                    },
                    modifier = Modifier.fillMaxWidth(),
                    colors = ButtonDefaults.buttonColors(containerColor = Emerald),
                    shape = RoundedCornerShape(14.dp),
                ) { Text(copy.createAccount) }
            }
        }
        TextButton(onClick = { nav.navigate("login") }) { Text(copy.alreadyHaveAccount, color = Emerald, fontWeight = FontWeight.SemiBold) }
        Text(copy.verifyEmailHint, color = MaterialTheme.colorScheme.onSurfaceVariant, style = MaterialTheme.typography.bodySmall)
    }
}

@Composable
private fun AccountScreen(viewModel: StoreViewModel, nav: NavHostController, copy: Copy) {
    val session by viewModel.session.collectAsState()
    val profile by viewModel.profile.collectAsState()
    val photo = (profile?.profileImage ?: session.profileImage).asImageUrl()
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
        Card(
            Modifier.fillMaxWidth().then(if (session.isLoggedIn) Modifier.clickable { nav.navigate("profile") } else Modifier),
            shape = RoundedCornerShape(24.dp),
            colors = CardDefaults.cardColors(containerColor = Navy),
        ) {
            Row(Modifier.padding(18.dp), verticalAlignment = Alignment.CenterVertically) {
                if (session.isLoggedIn && !photo.isNullOrBlank()) {
                    coil.compose.AsyncImage(
                        model = photo,
                        contentDescription = copy.profilePhoto,
                        modifier = Modifier.size(64.dp).clip(CircleShape),
                        contentScale = androidx.compose.ui.layout.ContentScale.Crop,
                    )
                } else {
                    StoreLogo(Modifier.size(64.dp))
                }
                Spacer(Modifier.width(14.dp))
                Column {
                    Text(if (session.isLoggedIn) session.name.ifBlank { copy.account } else copy.account, color = Color.White, fontWeight = FontWeight.Bold, style = MaterialTheme.typography.titleLarge)
                    Text(if (session.isLoggedIn) session.email else copy.signInPrompt, color = Color(0xFFA7F3D0), style = MaterialTheme.typography.bodySmall)
                    if (session.isLoggedIn) {
                        Text(copy.editProfile, color = Color.White, style = MaterialTheme.typography.labelSmall)
                    }
                }
            }
        }
        SectionCard(copy.theme, Icons.Default.DarkMode) {
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                FilterChip(session.themeMode == "system", { viewModel.setThemeMode("system") }, { Text(copy.themeSystem) })
                FilterChip(session.themeMode == "light", { viewModel.setThemeMode("light") }, { Text(copy.themeLight) })
                FilterChip(session.themeMode == "dark", { viewModel.setThemeMode("dark") }, { Text(copy.themeDark) })
            }
        }
        SectionCard(copy.language, Icons.Default.Language) {
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                FilterChip(session.language != "ha", { viewModel.setLanguage("en") }, { Text(copy.english) })
                FilterChip(session.language == "ha", { viewModel.setLanguage("ha") }, { Text(copy.hausa) })
            }
        }
        if (!session.isLoggedIn) {
            AccountActionRow(Icons.Default.Lock, copy.signIn, copy.signInSubtitle) { nav.navigate("login") }
            AccountActionRow(Icons.Default.PersonAdd, copy.createAccount, copy.startShopping) { nav.navigate("register") }
            AccountActionRow(Icons.Default.ShoppingCart, copy.cart, copy.guestCheckoutHint) { nav.navigate("cart") }
            session.lastGuestOrder?.let { guestOrder ->
                AccountActionRow(Icons.Default.ReceiptLong, copy.lastGuestOrder, "${copy.order} #${guestOrder.orderId}") {
                    nav.navigate("order/${guestOrder.orderId}")
                }
            }
        } else {
            AccountActionRow(Icons.Default.Person, copy.editProfile, session.name) { nav.navigate("profile") }
            AccountActionRow(Icons.Default.Lock, copy.changePassword, copy.passwordHint) { nav.navigate("password") }
            AccountActionRow(Icons.Default.ReceiptLong, copy.myOrders, copy.orderHistory) { nav.navigate("orders") }
            AccountActionRow(Icons.Default.ShoppingCart, copy.cart, copy.shoppingCart) { nav.navigate("cart") }
            AccountActionRow(Icons.Default.Notifications, copy.enableNotifications, copy.notificationsOn) {
                FirebaseMessaging.getInstance().token.addOnSuccessListener { token ->
                    viewModel.registerPush(token, announce = true)
                }
            }
            AccountActionRow(Icons.AutoMirrored.Filled.Logout, copy.signOut) { viewModel.logout() }
        }
        AccountActionRow(Icons.Default.Info, copy.about, "M-DELIGHT") { nav.navigate("about") }
        Spacer(Modifier.height(8.dp))
    }
}

@Composable
private fun OrdersScreen(viewModel: StoreViewModel, nav: NavHostController, copy: Copy) {
    val orders by viewModel.orders.collectAsState()
    LaunchedEffect(Unit) {
        viewModel.loadOrders()
        while (true) {
            kotlinx.coroutines.delay(10_000)
            viewModel.loadOrders(silent = true)
        }
    }
    var expandedIds by remember { mutableStateOf(setOf<Long>()) }
    LazyColumn(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
        item { Text(copy.myOrders, style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold) }
        item { Text(copy.orderHistory, color = MaterialTheme.colorScheme.onSurfaceVariant) }
        if (orders.isEmpty()) {
            item { EmptyState(copy.noOrders, copy.signInPrompt) }
        }
        items(orders) { order ->
            val expanded = expandedIds.contains(order.id)
            Card(
                Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(20.dp),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                elevation = CardDefaults.cardElevation(defaultElevation = 1.dp),
            ) {
                Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                    Row(
                        Modifier.fillMaxWidth().clickable {
                            expandedIds = if (expanded) expandedIds - order.id else expandedIds + order.id
                        },
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Column(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                            Text("${copy.order} #${order.id}", fontWeight = FontWeight.Bold)
                            Text("${copy.status}: ${statusLabel(order.status, copy)} · ${naira(order.totalAmount)}", color = Emerald, fontWeight = FontWeight.SemiBold)
                            if (!expanded) {
                                Text(copy.tapToExpand, color = MaterialTheme.colorScheme.onSurfaceVariant, style = MaterialTheme.typography.bodySmall)
                            }
                        }
                        Icon(
                            if (expanded) Icons.Default.ExpandLess else Icons.Default.ExpandMore,
                            contentDescription = copy.tapToExpand,
                        )
                    }
                    if (expanded) {
                        Text("${copy.payment}: ${order.paymentMethod.orEmpty()} (${order.paymentStatus.orEmpty()})")
                        if (!order.createdAt.isNullOrBlank()) Text("${copy.placedOn}: ${order.createdAt}", color = MaterialTheme.colorScheme.onSurfaceVariant)
                        Text(order.itemNames.filterNotNull().joinToString(), color = MaterialTheme.colorScheme.onSurfaceVariant)
                        TextButton(onClick = { nav.navigate("order/${order.id}") }) {
                            Text(copy.viewOrder, color = Emerald, fontWeight = FontWeight.SemiBold)
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun rememberOnline(): Boolean {
    val context = LocalContext.current
    var online by remember { mutableStateOf(context.isStoreOnline()) }
    DisposableEffect(context) {
        val manager = context.getSystemService(Context.CONNECTIVITY_SERVICE) as ConnectivityManager
        val callback = object : ConnectivityManager.NetworkCallback() {
            override fun onAvailable(network: Network) {
                online = context.isStoreOnline()
            }
            override fun onLost(network: Network) {
                online = context.isStoreOnline()
            }
            override fun onCapabilitiesChanged(network: Network, networkCapabilities: NetworkCapabilities) {
                online = context.isStoreOnline()
            }
        }
        manager.registerNetworkCallback(NetworkRequest.Builder().addCapability(NetworkCapabilities.NET_CAPABILITY_INTERNET).build(), callback)
        onDispose { runCatching { manager.unregisterNetworkCallback(callback) } }
    }
    return online
}

private data class ReceiptCopy(
    val file: File? = null,
    val name: String = "",
    val mime: String = "image/jpeg",
    val error: String? = null,
)

private fun copyReceipt(context: Context, uri: Uri, copy: Copy): ReceiptCopy {
    val mime = context.contentResolver.getType(uri).orEmpty()
    val name = context.contentResolver.query(uri, arrayOf(OpenableColumns.DISPLAY_NAME, OpenableColumns.SIZE), null, null, null)?.use { cursor ->
        if (cursor.moveToFirst()) {
            val sizeIndex = cursor.getColumnIndex(OpenableColumns.SIZE)
            val size = if (sizeIndex >= 0) cursor.getLong(sizeIndex) else 0L
            if (size > 5L * 1024L * 1024L) return ReceiptCopy(error = copy.receiptTooLarge)
            val nameIndex = cursor.getColumnIndex(OpenableColumns.DISPLAY_NAME)
            if (nameIndex >= 0) cursor.getString(nameIndex).orEmpty() else ""
        } else {
            ""
        }
    }.orEmpty().ifBlank { "receipt" }
    val lower = name.lowercase()
    val okType = mime == "image/jpeg" || mime == "image/png" || mime == "application/pdf" ||
        lower.endsWith(".jpg") || lower.endsWith(".jpeg") || lower.endsWith(".png") || lower.endsWith(".pdf")
    if (!okType) return ReceiptCopy(error = copy.invalidReceiptType)
    val resolvedMime = when {
        mime.isNotBlank() -> mime
        lower.endsWith(".pdf") -> "application/pdf"
        lower.endsWith(".png") -> "image/png"
        else -> "image/jpeg"
    }
    val target = File(context.cacheDir, "bank-receipt-${System.currentTimeMillis()}-$name")
    return try {
        context.contentResolver.openInputStream(uri)?.use { input ->
            target.outputStream().use { output -> input.copyTo(output) }
        } ?: return ReceiptCopy(error = copy.uploadReceiptError)
        if (target.length() > 5L * 1024L * 1024L) {
            target.delete()
            ReceiptCopy(error = copy.receiptTooLarge)
        } else {
            ReceiptCopy(file = target, name = name, mime = resolvedMime)
        }
    } catch (_: Exception) {
        ReceiptCopy(error = copy.uploadReceiptError)
    }
}

private fun copyText(context: Context, value: String, toast: String) {
    if (value.isBlank()) return
    val clipboard = context.getSystemService(Context.CLIPBOARD_SERVICE) as ClipboardManager
    clipboard.setPrimaryClip(ClipData.newPlainText("account", value))
    Toast.makeText(context, toast, Toast.LENGTH_SHORT).show()
}

private fun openWhatsapp(context: Context, number: String) {
    val digits = number.filter { it.isDigit() }
    if (digits.isBlank()) return
    val intent = Intent(Intent.ACTION_VIEW, Uri.parse("https://wa.me/$digits"))
    runCatching { context.startActivity(intent) }
}
