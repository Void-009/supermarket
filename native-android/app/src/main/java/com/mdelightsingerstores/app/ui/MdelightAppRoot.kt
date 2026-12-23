package com.mdelightsingerstores.app.ui

import android.Manifest
import android.content.Context
import android.content.pm.PackageManager
import android.net.ConnectivityManager
import android.net.Network
import android.net.NetworkCapabilities
import android.net.NetworkRequest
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
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.QrCodeScanner
import androidx.compose.material.icons.filled.Search
import androidx.compose.material.icons.filled.ShoppingCart
import androidx.compose.material.icons.filled.Storefront
import androidx.compose.material3.Badge
import androidx.compose.material3.BadgedBox
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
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
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalSoftwareKeyboardController
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.core.content.ContextCompat
import androidx.navigation.NavHostController
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import com.google.firebase.messaging.FirebaseMessaging
import com.mdelightsingerstores.app.data.ItemCard
import com.mdelightsingerstores.app.data.availableQty
import com.mdelightsingerstores.app.data.isStoreOnline
import com.mdelightsingerstores.app.data.label
import com.mdelightsingerstores.app.data.naira
import com.mdelightsingerstores.app.data.price
import com.mdelightsingerstores.app.data.toCard
import com.mdelightsingerstores.app.update.AppUpdate
import kotlinx.coroutines.delay
import com.mdelightsingerstores.app.scan.BarcodeCamera
import com.mdelightsingerstores.app.ui.theme.Emerald
import com.mdelightsingerstores.app.ui.theme.MdelightTheme
import com.mdelightsingerstores.app.ui.theme.Navy

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun MdelightAppRoot(viewModel: StoreViewModel) {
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
    val context = LocalContext.current

    LaunchedEffect(Unit) {
        viewModel.loadHome()
        viewModel.refreshCart()
        viewModel.checkForUpdate(context)
    }
    LaunchedEffect(online) {
        if (online && home == null) viewModel.loadHome()
    }
    LaunchedEffect(session.isLoggedIn) { viewModel.refreshCart() }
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
                        Column {
                            Text("M-DELIGHT", fontWeight = FontWeight.Bold)
                            Text("SINGER STORES", style = MaterialTheme.typography.labelSmall, color = Color(0xFFA7F3D0))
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
                        route.startsWith("cart"),
                        { nav.navigate(if (session.isLoggedIn) "cart" else "login") },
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
                        composable("orders") { OrdersScreen(viewModel, nav, copy) }
                        composable("order/{id}") { entry -> OrderScreen(viewModel, copy, entry.arguments?.getString("id")?.toLongOrNull() ?: 0L) }
                    }
                }
                sheetItem?.let { card ->
                    ProductSheet(
                        card = card,
                        detail = detail?.takeIf { it.id == card.id },
                        copy = copy,
                        onDismiss = { sheetItem = null },
                        onAdd = { qty ->
                            viewModel.addToCart(card.id, qty, { nav.navigate("login") }) { sheetItem = null }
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
            AlertDialog(
                onDismissRequest = {},
                title = { Text(copy.updateTitle, fontWeight = FontWeight.Bold) },
                text = {
                    Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        Text(copy.updateBody)
                        if (!pending.versionName.isNullOrBlank()) {
                            Text("${pending.versionName} (${pending.versionCode})", fontWeight = FontWeight.SemiBold)
                        }
                        if (!pending.changelog.isNullOrBlank()) Text(pending.changelog.orEmpty())
                        if (updating) Text(copy.updating)
                    }
                },
                confirmButton = {
                    Button(
                        onClick = {
                            viewModel.downloadAndInstall(context) {
                                context.startActivity(AppUpdate.installPermissionIntent(context))
                            }
                        },
                        enabled = !updating,
                        colors = ButtonDefaults.buttonColors(containerColor = Emerald),
                    ) { Text(copy.updateNow) }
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
                    val pager = rememberPagerState(pageCount = { collections.size })
                    Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        HorizontalPager(state = pager, modifier = Modifier.fillMaxWidth()) { page ->
                            val collection = collections[page]
                            Column(
                                Modifier
                                    .fillMaxWidth()
                                    .background(Brush.linearGradient(listOf(Color(0xFF064E3B), Navy)), RoundedCornerShape(20.dp))
                                    .padding(14.dp),
                                verticalArrangement = Arrangement.spacedBy(10.dp),
                            ) {
                                Text(collection.title.orEmpty(), color = Color.White, fontWeight = FontWeight.Bold)
                                LazyRow(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                                    items(collection.items) { entry ->
                                        Card(
                                            Modifier.width(132.dp).clickable {
                                                onOpen(
                                                    ItemCard(
                                                        id = entry.id,
                                                        name = entry.name,
                                                        displayName = entry.name,
                                                        imageUrl = entry.image,
                                                    ),
                                                )
                                            },
                                            shape = RoundedCornerShape(14.dp),
                                        ) {
                                            Column(Modifier.padding(8.dp)) {
                                                ProductImage(entry.image, entry.name.orEmpty(), Modifier.fillMaxWidth().height(84.dp))
                                                Text(entry.name.orEmpty(), maxLines = 2, overflow = TextOverflow.Ellipsis, fontWeight = FontWeight.SemiBold, modifier = Modifier.padding(top = 6.dp))
                                                Text(entry.price.orEmpty(), color = Emerald, fontWeight = FontWeight.Bold)
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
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
                SectionHeader(copy.shopByCategory, copy.viewAll) { nav.navigate("shop") }
                Spacer(Modifier.height(8.dp))
                LazyRow(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    items(home?.categories.orEmpty()) { category ->
                        Card(
                            Modifier.width(132.dp).clickable { nav.navigate("shop/${category.slug}") },
                            shape = RoundedCornerShape(16.dp),
                            colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                        ) {
                            Column(Modifier.padding(10.dp)) {
                                ProductImage(category.imageUrl, category.name.orEmpty(), Modifier.fillMaxWidth().height(84.dp))
                                Text(category.name.orEmpty(), maxLines = 2, overflow = TextOverflow.Ellipsis, fontWeight = FontWeight.SemiBold, modifier = Modifier.padding(top = 8.dp))
                            }
                        }
                    }
                }
            }
            item {
                SectionHeader(copy.topDeals, copy.viewAll) { nav.navigate("shop") }
                Spacer(Modifier.height(8.dp))
                val deals = home?.deals.orEmpty()
                if (deals.isEmpty() && home != null) {
                    EmptyState(copy.noProducts, copy.noProductsDesc)
                } else {
                    LazyRow(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        items(deals) { item ->
                            ProductCard(item, copy, Modifier.width(156.dp), compact = true) { onOpen(item) }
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
                    LazyRow(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        items(arrivals) { item ->
                            ProductCard(item, copy, Modifier.width(156.dp), compact = true) { onOpen(item) }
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
    val refreshing by viewModel.refreshing.collectAsState()
    LaunchedEffect(slug) { viewModel.loadItems(slug, null) }
    Column(Modifier.fillMaxSize().padding(12.dp)) {
        Text(if (slug.isNullOrBlank()) copy.shop else slug.replace('-', ' '), fontWeight = FontWeight.Bold, style = MaterialTheme.typography.titleLarge)
        Spacer(Modifier.height(8.dp))
        PullToRefreshBox(
            isRefreshing = refreshing,
            onRefresh = { viewModel.loadItems(slug, null, fromPull = true) },
            modifier = Modifier.fillMaxSize(),
        ) {
            if (items.isEmpty()) {
                EmptyState(copy.noProducts, copy.noProductsDesc)
            } else {
                LazyVerticalGrid(GridCells.Fixed(2), verticalArrangement = Arrangement.spacedBy(10.dp), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    items(items) { item ->
                        ProductCard(item, copy, onClick = { onOpen(item) })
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
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
        ProductImage(detail.imageUrl, detail.label(), Modifier.fillMaxWidth().height(240.dp))
        Text(detail.label(), style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold)
        Text(naira(detail.effectivePrice), color = Emerald, style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
        Text(if (detail.isPurchasableOnline) copy.inStock else copy.outOfStock, color = if (detail.isPurchasableOnline) Emerald else MaterialTheme.colorScheme.error)
        Text("${copy.availableQty}: ${detail.availableQty()}", fontWeight = FontWeight.Medium)
        if (!detail.description.isNullOrBlank()) Text(detail.description)
        if (detail.isPurchasableOnline) {
            Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                OutlinedButton(onClick = { qty = (qty - 1).coerceAtLeast(1) }) { Text("-") }
                Text("$qty", fontWeight = FontWeight.Bold)
                OutlinedButton(onClick = { qty += 1 }) { Text("+") }
            }
        }
        Button(
            onClick = { viewModel.addToCart(detail.id, qty, { nav.navigate("login") }) },
            enabled = detail.isPurchasableOnline,
            modifier = Modifier.fillMaxWidth(),
            colors = ButtonDefaults.buttonColors(containerColor = Emerald),
        ) {
            Text(if (detail.isPurchasableOnline) copy.addToCart else copy.unavailable)
        }
        if (detail.variations.isNotEmpty()) {
            Text(copy.otherSizes, fontWeight = FontWeight.SemiBold)
            detail.variations.forEach { variation ->
                Card(Modifier.fillMaxWidth().clickable { nav.navigate("item/${variation.id}") }, shape = RoundedCornerShape(14.dp)) {
                    Row(Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                        ProductImage(variation.imageUrl, variation.displayName.orEmpty(), Modifier.size(56.dp))
                        Spacer(Modifier.width(12.dp))
                        Column(Modifier.weight(1f)) {
                            Text(variation.displayName ?: variation.name.orEmpty())
                            Text(naira(if (variation.effectivePrice > 0) variation.effectivePrice else variation.sellingPrice), color = Emerald)
                            Text("${copy.availableQty}: ${variation.availableQty()}", style = MaterialTheme.typography.bodySmall)
                        }
                    }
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
        if (query.isNotBlank()) viewModel.search(query)
    }
    LaunchedEffect(query) {
        if (!shouldSuggest(query)) {
            viewModel.clearSearch()
            return@LaunchedEffect
        }
        delay(280)
        viewModel.suggest(query.trim())
    }
    Column(Modifier.fillMaxSize().padding(16.dp)) {
        OutlinedTextField(
            query,
            { query = it },
            Modifier.fillMaxWidth(),
            label = { Text(copy.searchHint) },
            singleLine = true,
            keyboardOptions = KeyboardOptions(imeAction = ImeAction.Search),
            keyboardActions = KeyboardActions(onSearch = { runSearch() }),
        )
        Spacer(Modifier.height(8.dp))
        Button(onClick = { runSearch() }, modifier = Modifier.fillMaxWidth(), colors = ButtonDefaults.buttonColors(containerColor = Emerald)) { Text(copy.search) }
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
                Card(
                    Modifier.fillMaxWidth().clickable { onOpen(item.toCard()) },
                    shape = RoundedCornerShape(14.dp),
                ) {
                    Row(Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                        ProductImage(item.imageUrl, item.label(), Modifier.size(56.dp))
                        Spacer(Modifier.width(12.dp))
                        Column {
                            Text(item.label(), fontWeight = FontWeight.Medium)
                            Text(naira(item.price()), color = Emerald)
                            Text("${copy.availableQty}: ${item.availableQty()}", style = MaterialTheme.typography.bodySmall)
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
    val scanMiss by viewModel.scanMiss.collectAsState()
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
    Column(Modifier.fillMaxSize()) {
        if (granted) {
            Box(Modifier.weight(1f)) {
                BarcodeCamera(resetKey = resetKey, hint = copy.pointCamera) { code ->
                    viewModel.scanBarcode(code)
                }
            }
        } else {
            Box(Modifier.weight(1f), contentAlignment = Alignment.Center) { Text(copy.cameraNeeded) }
        }
        val item = scanItem
        if (item != null || scanMiss) {
            Card(
                Modifier.fillMaxWidth().padding(12.dp),
                shape = RoundedCornerShape(18.dp),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
            ) {
                Column(Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    if (item != null) {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            ProductImage(item.imageUrl, item.label(), Modifier.size(64.dp))
                            Spacer(Modifier.width(12.dp))
                            Column(Modifier.weight(1f)) {
                                Text(item.label(), fontWeight = FontWeight.Bold)
                                Text(naira(item.price()), color = Emerald, fontWeight = FontWeight.Bold)
                                Text(
                                    if (item.stockStatus.orEmpty().contains("out", ignoreCase = true)) copy.outOfStock else copy.inStock,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                )
                                Text("${copy.availableQty}: ${item.availableQty()}", color = MaterialTheme.colorScheme.onSurfaceVariant)
                            }
                        }
                        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            Button(
                                onClick = {
                                    viewModel.addToCart(item.id, 1, { nav.navigate("login") }) { rearm() }
                                },
                                colors = ButtonDefaults.buttonColors(containerColor = Emerald),
                                modifier = Modifier.weight(1f),
                            ) { Text(copy.addToCart) }
                            OutlinedButton(onClick = { rearm() }, modifier = Modifier.weight(1f)) { Text(copy.cancel) }
                        }
                        TextButton(onClick = { nav.navigate("item/${item.id}") }) { Text(copy.tapForDetails, color = Emerald) }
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
    LaunchedEffect(Unit) { viewModel.refreshCart() }
    Column(Modifier.fillMaxSize().padding(16.dp)) {
        Text(copy.cart, style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
        Spacer(Modifier.height(8.dp))
        if (cart?.items.isNullOrEmpty()) {
            EmptyState(copy.emptyCart, copy.emptyCartDesc, copy.continueShopping) { nav.navigate("shop") }
        } else {
            LazyColumn(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                items(cart?.items.orEmpty()) { line ->
                    Card(Modifier.fillMaxWidth(), shape = RoundedCornerShape(14.dp)) {
                        Row(Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                            ProductImage(line.image, line.name.orEmpty(), Modifier.size(56.dp))
                            Spacer(Modifier.width(12.dp))
                            Column(Modifier.weight(1f)) {
                                Text(line.name.orEmpty())
                                Text(naira(line.price), color = Emerald)
                                Row {
                                    TextButton(onClick = { viewModel.updateQuantity(line.id, line.quantity - 1) }) { Text("-") }
                                    Text("${line.quantity}", Modifier.padding(top = 12.dp))
                                    TextButton(onClick = { viewModel.updateQuantity(line.id, line.quantity + 1) }) { Text("+") }
                                }
                            }
                        }
                    }
                }
            }
            Text("${copy.total} ${naira(cart?.subtotal ?: 0.0)}", fontWeight = FontWeight.Bold)
            Button(
                onClick = { nav.navigate("checkout") },
                enabled = (cart?.items?.isNotEmpty() == true),
                modifier = Modifier.fillMaxWidth(),
                colors = ButtonDefaults.buttonColors(containerColor = Emerald),
            ) { Text(copy.checkout) }
        }
    }
}

@Composable
private fun CheckoutScreen(viewModel: StoreViewModel, nav: NavHostController, copy: Copy) {
    val checkout by viewModel.checkout.collectAsState()
    val session by viewModel.session.collectAsState()
    LaunchedEffect(Unit) { viewModel.loadCheckout() }
    var name by remember { mutableStateOf(session.name) }
    var phone by remember { mutableStateOf("") }
    var method by remember { mutableStateOf("pickup") }
    var address by remember { mutableStateOf("") }
    var locationId by remember { mutableStateOf("") }
    var payment by remember { mutableStateOf("cash_on_delivery") }
    var notes by remember { mutableStateOf("") }
    LaunchedEffect(checkout?.user) {
        checkout?.user?.let {
            if (name.isBlank()) name = it.name.orEmpty()
            if (phone.isBlank()) phone = it.phone.orEmpty()
            if (address.isBlank()) address = it.address.orEmpty()
        }
    }
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
        Text(copy.checkout, style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
        Text("${copy.subtotal} ${naira(checkout?.cart?.subtotal ?: 0.0)}")
        OutlinedTextField(name, { name = it }, label = { Text(copy.name) }, modifier = Modifier.fillMaxWidth())
        OutlinedTextField(phone, { phone = it }, label = { Text(copy.phone) }, modifier = Modifier.fillMaxWidth())
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            FilterChip(method == "pickup", { method = "pickup" }, { Text(copy.pickup) })
            FilterChip(method == "delivery", { method = "delivery" }, { Text(copy.delivery) })
        }
        if (method == "delivery") {
            OutlinedTextField(address, { address = it }, label = { Text(copy.deliveryAddress) }, modifier = Modifier.fillMaxWidth())
            checkout?.deliveryLocations.orEmpty().forEach { location ->
                FilterChip(locationId == location.id.toString(), { locationId = location.id.toString() }, { Text("${location.name} (${location.cost ?: "0"})") })
            }
        }
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            FilterChip(payment == "cash_on_delivery", { payment = "cash_on_delivery" }, { Text(copy.cash) })
            FilterChip(payment == "bank_transfer", { payment = "bank_transfer" }, { Text(copy.bankTransfer) })
        }
        if (payment == "bank_transfer") {
            checkout?.bankAccounts.orEmpty().forEach { bank ->
                Text("${bank.bankName}: ${bank.accountName} ${bank.accountNumber}")
            }
        }
        OutlinedTextField(notes, { notes = it }, label = { Text(copy.notes) }, modifier = Modifier.fillMaxWidth())
        Button(
            onClick = {
                viewModel.placeOrder(name, phone, method, address, locationId, payment, notes) { orderId ->
                    nav.navigate("order/$orderId")
                }
            },
            modifier = Modifier.fillMaxWidth(),
            colors = ButtonDefaults.buttonColors(containerColor = Emerald),
        ) { Text(copy.placeOrder) }
    }
}

@Composable
private fun LoginScreen(viewModel: StoreViewModel, nav: NavHostController, copy: Copy) {
    var email by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    val authError by viewModel.authError.collectAsState()
    LaunchedEffect(Unit) { viewModel.clearAuthError() }
    Column(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
        Text(copy.signIn, style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
        OutlinedTextField(
            email,
            { email = it; viewModel.clearAuthError() },
            label = { Text(copy.email) },
            modifier = Modifier.fillMaxWidth(),
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email, imeAction = ImeAction.Next),
        )
        OutlinedTextField(password, { password = it; viewModel.clearAuthError() }, label = { Text(copy.password) }, visualTransformation = PasswordVisualTransformation(), modifier = Modifier.fillMaxWidth())
        if (!authError.isNullOrBlank()) {
            Text(authError.orEmpty(), color = MaterialTheme.colorScheme.error, fontWeight = FontWeight.Medium)
        }
        Button(onClick = { viewModel.login(email, password) { nav.navigate("account") } }, modifier = Modifier.fillMaxWidth(), colors = ButtonDefaults.buttonColors(containerColor = Emerald)) { Text(copy.signIn) }
        TextButton(onClick = { nav.navigate("register") }) { Text(copy.createAccount) }
    }
}

@Composable
private fun RegisterScreen(viewModel: StoreViewModel, nav: NavHostController, copy: Copy) {
    var name by remember { mutableStateOf("") }
    var email by remember { mutableStateOf("") }
    var phone by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    val authError by viewModel.authError.collectAsState()
    LaunchedEffect(Unit) { viewModel.clearAuthError() }
    Column(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
        Text(copy.createAccount, style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
        OutlinedTextField(name, { name = it; viewModel.clearAuthError() }, label = { Text(copy.name) }, modifier = Modifier.fillMaxWidth())
        OutlinedTextField(email, { email = it; viewModel.clearAuthError() }, label = { Text(copy.email) }, modifier = Modifier.fillMaxWidth())
        OutlinedTextField(phone, { phone = it; viewModel.clearAuthError() }, label = { Text(copy.phone) }, modifier = Modifier.fillMaxWidth())
        OutlinedTextField(password, { password = it; viewModel.clearAuthError() }, label = { Text(copy.password) }, visualTransformation = PasswordVisualTransformation(), modifier = Modifier.fillMaxWidth())
        if (!authError.isNullOrBlank()) {
            Text(authError.orEmpty(), color = MaterialTheme.colorScheme.error, fontWeight = FontWeight.Medium)
        }
        Button(onClick = { viewModel.register(name, email, password, phone) { nav.navigate("login") } }, modifier = Modifier.fillMaxWidth(), colors = ButtonDefaults.buttonColors(containerColor = Emerald)) { Text(copy.register) }
        Text(copy.verifyEmailHint, color = MaterialTheme.colorScheme.onSurfaceVariant, style = MaterialTheme.typography.bodySmall)
    }
}

@Composable
private fun AccountScreen(viewModel: StoreViewModel, nav: NavHostController, copy: Copy) {
    val session by viewModel.session.collectAsState()
    Column(Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text(copy.settings, style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
        Text(copy.theme, fontWeight = FontWeight.SemiBold)
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            FilterChip(session.themeMode == "system", { viewModel.setThemeMode("system") }, { Text(copy.themeSystem) })
            FilterChip(session.themeMode == "light", { viewModel.setThemeMode("light") }, { Text(copy.themeLight) })
            FilterChip(session.themeMode == "dark", { viewModel.setThemeMode("dark") }, { Text(copy.themeDark) })
        }
        Text(copy.language, fontWeight = FontWeight.SemiBold)
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            FilterChip(session.language != "ha", { viewModel.setLanguage("en") }, { Text(copy.english) })
            FilterChip(session.language == "ha", { viewModel.setLanguage("ha") }, { Text(copy.hausa) })
        }
        Spacer(Modifier.height(8.dp))
        if (!session.isLoggedIn) {
            Text(copy.signInPrompt)
            Button(onClick = { nav.navigate("login") }, modifier = Modifier.fillMaxWidth(), colors = ButtonDefaults.buttonColors(containerColor = Emerald)) { Text(copy.signIn) }
            TextButton(onClick = { nav.navigate("register") }) { Text(copy.createAccount) }
        } else {
            Text(session.name, style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
            Text(session.email)
            Button(onClick = { nav.navigate("orders") }, modifier = Modifier.fillMaxWidth(), colors = ButtonDefaults.buttonColors(containerColor = Emerald)) { Text(copy.myOrders) }
            Button(onClick = { nav.navigate("cart") }, modifier = Modifier.fillMaxWidth()) { Text(copy.cart) }
            Button(
                onClick = {
                    FirebaseMessaging.getInstance().token.addOnSuccessListener { token ->
                        viewModel.registerPush(token)
                    }
                },
                modifier = Modifier.fillMaxWidth(),
            ) { Text(copy.enableNotifications) }
            TextButton(onClick = { viewModel.logout() }) { Text(copy.signOut) }
        }
    }
}

@Composable
private fun OrdersScreen(viewModel: StoreViewModel, nav: NavHostController, copy: Copy) {
    val orders by viewModel.orders.collectAsState()
    LaunchedEffect(Unit) { viewModel.loadOrders() }
    LazyColumn(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
        item { Text(copy.myOrders, style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold) }
        item { Text(copy.orderHistory, color = MaterialTheme.colorScheme.onSurfaceVariant) }
        if (orders.isEmpty()) {
            item { EmptyState(copy.noOrders, copy.signInPrompt) }
        }
        items(orders) { order ->
            Card(Modifier.fillMaxWidth().clickable { nav.navigate("order/${order.id}") }, shape = RoundedCornerShape(14.dp)) {
                Column(Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                    Text("${copy.order} #${order.id}", fontWeight = FontWeight.Bold)
                    Text("${copy.status}: ${order.status.orEmpty()} · ${naira(order.totalAmount)}")
                    Text("${copy.payment}: ${order.paymentMethod.orEmpty()} (${order.paymentStatus.orEmpty()})")
                    if (!order.createdAt.isNullOrBlank()) Text("${copy.placedOn}: ${order.createdAt}")
                    Text(order.itemNames.filterNotNull().joinToString())
                }
            }
        }
    }
}

@Composable
private fun OrderScreen(viewModel: StoreViewModel, copy: Copy, id: Long) {
    val order by viewModel.order.collectAsState()
    LaunchedEffect(id) { viewModel.loadOrder(id) }
    val detail = order
    Column(Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
        if (detail == null) {
            Text(copy.loadingOrder)
        } else {
            Text("${copy.order} #${detail.id}", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
            Text("${copy.status}: ${detail.status}")
            if (detail.statusSteps.isNotEmpty() && !detail.isCancelled) {
                Text(detail.statusSteps.joinToString(" → ") { step ->
                    if (step == detail.status) "[$step]" else step
                })
            }
            Text("${copy.payment}: ${detail.paymentMethod} (${detail.paymentStatus})")
            if (!detail.paymentReference.isNullOrBlank()) Text("${copy.reference}: ${detail.paymentReference}")
            if (!detail.createdAt.isNullOrBlank()) Text("${copy.placedOn}: ${detail.createdAt}")
            if (!detail.deliveryMethod.isNullOrBlank()) Text("${copy.delivery}: ${detail.deliveryMethod}")
            if (!detail.deliveryLocation.isNullOrBlank()) Text(detail.deliveryLocation.orEmpty())
            if (!detail.deliveryAddress.isNullOrBlank()) Text(detail.deliveryAddress.orEmpty())
            Text("${copy.total} ${naira(detail.totalAmount)}")
            detail.items.forEach { line ->
                Text("${line.quantity} × ${line.name}  ${naira(line.lineTotal)}")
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
