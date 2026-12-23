package com.mdelightsingerstores.admin.ui

import android.app.Activity
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxHeight
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.Logout
import androidx.compose.material.icons.filled.AccountBalance
import androidx.compose.material.icons.filled.AssignmentTurnedIn
import androidx.compose.material.icons.filled.AutoAwesome
import androidx.compose.material.icons.filled.Bolt
import androidx.compose.material.icons.filled.Campaign
import androidx.compose.material.icons.filled.Category
import androidx.compose.material.icons.filled.Chat
import androidx.compose.material.icons.filled.Collections
import androidx.compose.material.icons.filled.DarkMode
import androidx.compose.material.icons.filled.Dashboard
import androidx.compose.material.icons.filled.Discount
import androidx.compose.material.icons.filled.Inventory2
import androidx.compose.material.icons.filled.LightMode
import androidx.compose.material.icons.filled.LocalShipping
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material.icons.filled.Menu
import androidx.compose.material.icons.filled.Payments
import androidx.compose.material.icons.filled.People
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.PointOfSale
import androidx.compose.material.icons.filled.Receipt
import androidx.compose.material.icons.filled.Report
import androidx.compose.material.icons.filled.Settings
import androidx.compose.material.icons.filled.Storefront
import androidx.compose.material.icons.filled.Sync
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.DrawerValue
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.ModalDrawerSheet
import androidx.compose.material3.ModalNavigationDrawer
import androidx.compose.material3.NavigationDrawerItem
import androidx.compose.material3.NavigationDrawerItemDefaults
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.material3.rememberDrawerState
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.SideEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.toArgb
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.platform.LocalView
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.core.view.WindowCompat
import com.mdelightsingerstores.admin.ui.theme.Emerald
import com.mdelightsingerstores.admin.ui.theme.InterFamily
import com.mdelightsingerstores.admin.ui.theme.LocalAdminColors
import com.mdelightsingerstores.admin.ui.theme.MdelightTheme
import com.mdelightsingerstores.admin.ui.theme.PoppinsFamily
import com.mdelightsingerstores.admin.ui.theme.White
import com.mdelightsingerstores.admin.ui.theme.resolveAdminDark
import kotlinx.coroutines.launch

private data class AdminDest(val route: String, val label: String, val icon: ImageVector)

private val destinations = listOf(
    AdminDest("dashboard", "Dashboard", Icons.Default.Dashboard),
    AdminDest("items", "Items", Icons.Default.Inventory2),
    AdminDest("reviews", "Item Reviews", Icons.Default.AssignmentTurnedIn),
    AdminDest("categories", "Categories", Icons.Default.Category),
    AdminDest("slideshow", "Shop Slideshow", Icons.Default.Collections),
    AdminDest("hero", "Hero collection", Icons.Default.AutoAwesome),
    AdminDest("advert", "Advert banner", Icons.Default.Campaign),
    AdminDest("orders", "Orders", Icons.Default.Receipt),
    AdminDest("revenue", "Revenue", Icons.Default.Payments),
    AdminDest("locations", "Delivery Locations", Icons.Default.LocationOn),
    AdminDest("delivery", "Delivery Settings", Icons.Default.LocalShipping),
    AdminDest("payment", "Payment Settings", Icons.Default.Settings),
    AdminDest("banks", "Bank Accounts", Icons.Default.AccountBalance),
    AdminDest("complaints", "Complaints", Icons.Default.Report),
    AdminDest("chat", "Chat", Icons.Default.Chat),
    AdminDest("sync", "Sync", Icons.Default.Sync),
    AdminDest("pos", "POS Sync", Icons.Default.PointOfSale),
    AdminDest("discounts", "Discount Campaigns", Icons.Default.Discount),
    AdminDest("quick", "Quick Responses", Icons.Default.Bolt),
    AdminDest("customers", "Customers", Icons.Default.Person),
    AdminDest("users", "Users", Icons.Default.People),
    AdminDest("profile", "Profile", Icons.Default.Person),
    AdminDest("store", "View Store", Icons.Default.Storefront),
)

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun AdminAppRoot(
    storeViewModel: StoreViewModel,
    adminViewModel: AdminViewModel,
    openOrderId: Long? = null,
    onOpenOrderConsumed: () -> Unit = {},
) {
    val session by storeViewModel.session.collectAsState()
    val staff by adminViewModel.staff.collectAsState()
    val ready by adminViewModel.ready.collectAsState()
    val busy by adminViewModel.busy.collectAsState()
    val gateError by adminViewModel.gateError.collectAsState()
    val message by adminViewModel.message.collectAsState()
    val snackbar = remember { SnackbarHostState() }
    var route by remember { mutableStateOf("dashboard") }
    var selectedOrderId by remember { mutableStateOf<Long?>(null) }
    var ordersFilter by remember { mutableStateOf("") }
    val drawerState = rememberDrawerState(DrawerValue.Closed)
    val scope = rememberCoroutineScope()
    val themeMode = if (session.themeMode == "dark") "dark" else "light"
    val dark = resolveAdminDark(themeMode)
    val view = LocalView.current

    SideEffect {
        val window = (view.context as? Activity)?.window ?: return@SideEffect
        window.statusBarColor = if (dark) Color(0xFF111827).toArgb() else Color.White.toArgb()
        window.navigationBarColor = if (dark) Color(0xFF0B1220).toArgb() else Color.White.toArgb()
        WindowCompat.getInsetsController(window, view).isAppearanceLightStatusBars = !dark
        WindowCompat.getInsetsController(window, view).isAppearanceLightNavigationBars = !dark
    }

    LaunchedEffect(session.token, ready) {
        if (!ready) return@LaunchedEffect
        if (session.token.isBlank()) {
            if (staff != null) adminViewModel.logout()
        } else if (staff == null) {
            adminViewModel.restore()
        }
    }
    LaunchedEffect(openOrderId) {
        val id = openOrderId ?: return@LaunchedEffect
        if (id > 0) {
            route = "orders"
            selectedOrderId = id
        }
        onOpenOrderConsumed()
    }
    LaunchedEffect(message) {
        val text = message ?: return@LaunchedEffect
        snackbar.showSnackbar(text)
        adminViewModel.clearMessage()
    }

    MdelightTheme(themeMode) {
        val colors = LocalAdminColors.current
        fun open(next: String) {
            if (next.startsWith("orders:")) {
                ordersFilter = next.removePrefix("orders:")
                route = "orders"
            } else {
                if (next == "orders") ordersFilter = ""
                route = next
            }
            selectedOrderId = null
            scope.launch { drawerState.close() }
        }
        if (!ready) {
            Box(Modifier.fillMaxSize().background(colors.page), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = Emerald)
            }
            return@MdelightTheme
        }
        if (staff == null || session.token.isBlank()) {
            AdminLoginScreen(
                busy = busy,
                error = gateError,
                dark = dark,
                onToggleTheme = { storeViewModel.setThemeMode(if (dark) "light" else "dark") },
                onLogin = adminViewModel::login,
            )
            return@MdelightTheme
        }
        if (route == "store") {
            Column(Modifier.fillMaxSize()) {
                Row(
                    Modifier.fillMaxWidth().background(colors.header).padding(horizontal = 8.dp, vertical = 4.dp),
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    TextButton(onClick = { route = "dashboard" }) {
                        Text("Admin panel", color = colors.text, fontWeight = FontWeight.Bold, fontFamily = InterFamily)
                    }
                    Spacer(Modifier.weight(1f))
                    Text("Store", color = Emerald, fontFamily = InterFamily)
                }
                MdelightAppRoot(viewModel = storeViewModel)
            }
            return@MdelightTheme
        }

        ModalNavigationDrawer(
            drawerState = drawerState,
            scrimColor = colors.overlay,
            drawerContent = {
                ModalDrawerSheet(
                    modifier = Modifier.width(280.dp).fillMaxHeight(),
                    drawerContainerColor = colors.drawer,
                    drawerContentColor = White,
                ) {
                    Column(Modifier.fillMaxHeight()) {
                        Column(Modifier.padding(horizontal = 16.dp, vertical = 20.dp)) {
                            Text("M-DELIGHT", color = White, fontFamily = PoppinsFamily, fontWeight = FontWeight.ExtraBold, fontSize = 18.sp)
                            Text("ADMIN PANEL", color = Emerald, fontFamily = InterFamily, fontWeight = FontWeight.Medium, fontSize = 10.sp, letterSpacing = 1.4.sp)
                            Text(staff?.name.orEmpty(), color = Color(0xFFCBD5E1), fontFamily = InterFamily, fontSize = 12.sp)
                        }
                        Column(Modifier.weight(1f).verticalScroll(rememberScrollState()).padding(bottom = 12.dp)) {
                            destinations.forEach { dest ->
                                NavigationDrawerItem(
                                    icon = { Icon(dest.icon, contentDescription = dest.label, modifier = Modifier.size(20.dp)) },
                                    label = {
                                        Text(
                                            dest.label,
                                            fontFamily = InterFamily,
                                            fontWeight = FontWeight.Medium,
                                            fontSize = 14.sp,
                                            color = if (route == dest.route) White else Color(0xFFE2E8F0),
                                        )
                                    },
                                    selected = route == dest.route,
                                    onClick = { open(dest.route) },
                                    colors = NavigationDrawerItemDefaults.colors(
                                        selectedContainerColor = Emerald,
                                        selectedTextColor = White,
                                        selectedIconColor = White,
                                        unselectedTextColor = Color(0xFF9CA3AF),
                                        unselectedIconColor = Color(0xFF9CA3AF),
                                        unselectedContainerColor = Color.Transparent,
                                    ),
                                    modifier = Modifier.padding(horizontal = 12.dp, vertical = 1.dp),
                                )
                            }
                        }
                        TextButton(
                            onClick = { storeViewModel.setThemeMode(if (dark) "light" else "dark") },
                            modifier = Modifier.padding(horizontal = 12.dp, vertical = 8.dp),
                        ) {
                            Icon(if (dark) Icons.Default.LightMode else Icons.Default.DarkMode, contentDescription = null, tint = Emerald)
                            Spacer(Modifier.width(8.dp))
                            Text(if (dark) "Switch to Normal" else "Switch to Dark", color = White, fontFamily = InterFamily)
                        }
                    }
                }
            },
        ) {
            Scaffold(
                containerColor = colors.page,
                snackbarHost = { SnackbarHost(snackbar) },
                topBar = {
                    TopAppBar(
                        title = {
                            Text(
                                destinations.firstOrNull { it.route == route }?.label ?: "Admin",
                                fontFamily = PoppinsFamily,
                                fontWeight = FontWeight.SemiBold,
                                fontSize = 18.sp,
                                color = colors.text,
                            )
                        },
                        navigationIcon = {
                            IconButton(onClick = { scope.launch { drawerState.open() } }) {
                                Icon(Icons.Default.Menu, contentDescription = "Menu", tint = colors.icon)
                            }
                        },
                        actions = {
                            IconButton(onClick = { storeViewModel.setThemeMode(if (dark) "light" else "dark") }) {
                                Icon(
                                    if (dark) Icons.Default.LightMode else Icons.Default.DarkMode,
                                    contentDescription = if (dark) "Normal mode" else "Dark mode",
                                    tint = colors.icon,
                                )
                            }
                            IconButton(onClick = { adminViewModel.logout() }) {
                                Icon(Icons.AutoMirrored.Filled.Logout, contentDescription = "Log out", tint = colors.icon)
                            }
                        },
                        colors = TopAppBarDefaults.topAppBarColors(
                            containerColor = colors.header,
                            titleContentColor = colors.text,
                            navigationIconContentColor = colors.icon,
                            actionIconContentColor = colors.icon,
                        ),
                    )
                },
            ) { padding ->
                Box(Modifier.fillMaxSize().padding(padding).background(colors.page)) {
                    AdminPage(
                        route = route,
                        selectedOrderId = selectedOrderId,
                        initialOrderStatus = ordersFilter,
                        onOpenOrder = { selectedOrderId = it },
                        onCloseOrder = { selectedOrderId = null },
                        onNavigate = { open(it) },
                        dark = dark,
                        onToggleTheme = { storeViewModel.setThemeMode(if (dark) "light" else "dark") },
                        adminViewModel = adminViewModel,
                        storeViewModel = storeViewModel,
                    )
                    if (busy) {
                        Box(Modifier.fillMaxWidth().padding(8.dp), contentAlignment = Alignment.TopCenter) {
                            CircularProgressIndicator(Modifier.size(22.dp), color = Emerald, strokeWidth = 2.dp)
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun AdminLoginScreen(
    busy: Boolean,
    error: String?,
    dark: Boolean,
    onToggleTheme: () -> Unit,
    onLogin: (String, String) -> Unit,
) {
    val colors = LocalAdminColors.current
    var email by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    Column(
        Modifier.fillMaxSize().background(colors.page).padding(24.dp).verticalScroll(rememberScrollState()),
        verticalArrangement = Arrangement.Center,
    ) {
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
            Column {
                Text("M-DELIGHT", color = colors.text, fontFamily = PoppinsFamily, fontWeight = FontWeight.ExtraBold, fontSize = 28.sp)
                Text("ADMIN PANEL", color = Emerald, fontFamily = InterFamily, fontWeight = FontWeight.Bold, fontSize = 13.sp)
            }
            IconButton(onClick = onToggleTheme) {
                Icon(
                    if (dark) Icons.Default.LightMode else Icons.Default.DarkMode,
                    contentDescription = if (dark) "Normal mode" else "Dark mode",
                    tint = colors.text,
                )
            }
        }
        Spacer(Modifier.height(8.dp))
        Text(
            "Staff sign in only. Customer accounts cannot open this app.",
            color = colors.secondary,
            fontFamily = InterFamily,
            fontSize = 14.sp,
        )
        Text(
            if (dark) "Dark mode" else "Normal mode",
            color = colors.muted,
            fontFamily = InterFamily,
            fontSize = 12.sp,
        )
        Spacer(Modifier.height(24.dp))
        Column(
            Modifier.fillMaxWidth().background(colors.card, RoundedCornerShape(16.dp)).padding(20.dp),
            verticalArrangement = Arrangement.spacedBy(14.dp),
        ) {
            Text("Welcome back", color = colors.text, fontFamily = PoppinsFamily, fontWeight = FontWeight.Bold, fontSize = 22.sp)
            Text("Sign in with your staff account.", color = colors.muted, fontFamily = InterFamily, fontSize = 14.sp)
            AdminField(
                value = email,
                onValueChange = { email = it },
                label = "Staff email",
                placeholder = "you@example.com",
                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email),
            )
            AdminField(
                value = password,
                onValueChange = { password = it },
                label = "Password",
                placeholder = "Enter your password",
                visualTransformation = PasswordVisualTransformation(),
            )
            if (!error.isNullOrBlank()) {
                Text(error, color = colors.danger, fontFamily = InterFamily, fontSize = 14.sp)
            }
            AdminPrimaryButton(
                text = if (busy) "Signing in..." else "Sign in",
                onClick = { onLogin(email, password) },
                enabled = !busy,
            )
        }
    }
}
