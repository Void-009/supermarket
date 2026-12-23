package com.mdelightsingerstores.admin.ui.theme

import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Typography
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.staticCompositionLocalOf
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.text.font.Font
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.sp
import com.mdelightsingerstores.admin.R

val Navy = Color(0xFF0F172A)
val NavyDeep = Color(0xFF020617)
val Emerald = Color(0xFF10B981)
val EmeraldDark = Color(0xFF059669)
val EmeraldSoft = Color(0xFFD1FAE5)
val PageLight = Color(0xFFF1F5F9)
val CardLight = Color(0xFFFFFFFF)
val MutedLight = Color(0xFF64748B)
val PageDark = Color(0xFF0B1220)
val CardDark = Color(0xFF162033)
val Danger = Color(0xFFDC2626)
val Gray900 = Color(0xFF111827)
val Gray700 = Color(0xFF334155)
val Gray600 = Color(0xFF4B5563)
val Gray500 = Color(0xFF6B7280)
val Gray400 = Color(0xFF9CA3AF)
val Gray200 = Color(0xFFE5E7EB)
val Gray100 = Color(0xFFF3F4F6)
val Gray50 = Color(0xFFF9FAFB)
val Slate900 = Color(0xFF0F172A)
val White = Color(0xFFFFFFFF)

val InterFamily = FontFamily(
    Font(R.font.inter_regular, FontWeight.Normal),
    Font(R.font.inter_medium, FontWeight.Medium),
    Font(R.font.inter_semibold, FontWeight.SemiBold),
    Font(R.font.inter_bold, FontWeight.Bold),
)

val PoppinsFamily = FontFamily(
    Font(R.font.poppins_semibold, FontWeight.SemiBold),
    Font(R.font.poppins_bold, FontWeight.Bold),
    Font(R.font.poppins_extrabold, FontWeight.ExtraBold),
)

data class AdminPalette(
    val dark: Boolean,
    val page: Color,
    val card: Color,
    val header: Color,
    val text: Color,
    val muted: Color,
    val secondary: Color,
    val border: Color,
    val field: Color,
    val fieldBorder: Color,
    val chip: Color,
    val chipText: Color,
    val divider: Color,
    val icon: Color,
    val drawer: Color,
    val danger: Color,
    val warningBg: Color,
    val warningText: Color,
    val success: Color,
    val overlay: Color,
)

val LightAdminPalette = AdminPalette(
    dark = false,
    page = PageLight,
    card = White,
    header = White,
    text = Gray900,
    muted = Gray500,
    secondary = Gray600,
    border = Color(0xFFF3F4F6),
    field = White,
    fieldBorder = Gray200,
    chip = White,
    chipText = Gray600,
    divider = Color(0xFFF3F4F6),
    icon = Gray500,
    drawer = Navy,
    danger = Danger,
    warningBg = Color(0xFFFFFBEB),
    warningText = Color(0xFFB45309),
    success = Color(0xFF047857),
    overlay = Color(0x80000000),
)

val DarkAdminPalette = AdminPalette(
    dark = true,
    page = PageDark,
    card = CardDark,
    header = Color(0xFF111827),
    text = Color(0xFFE5E7EB),
    muted = Color(0xFF94A3B8),
    secondary = Color(0xFFCBD5E1),
    border = Color(0xFF1F2A3D),
    field = Color(0xFF0F172A),
    fieldBorder = Color(0xFF334155),
    chip = Color(0xFF1E293B),
    chipText = Color(0xFFCBD5E1),
    divider = Color(0xFF1F2A3D),
    icon = Color(0xFF94A3B8),
    drawer = Color(0xFF020617),
    danger = Color(0xFFF87171),
    warningBg = Color(0xFF3F2E12),
    warningText = Color(0xFFFBBF24),
    success = Color(0xFF34D399),
    overlay = Color(0x99000000),
)

val LocalAdminColors = staticCompositionLocalOf { LightAdminPalette }

private val LightColors = lightColorScheme(
    primary = Emerald,
    onPrimary = Color.White,
    primaryContainer = EmeraldSoft,
    onPrimaryContainer = Color(0xFF064E3B),
    secondary = Navy,
    onSecondary = Color.White,
    background = PageLight,
    onBackground = Gray900,
    surface = CardLight,
    onSurface = Gray900,
    surfaceVariant = Gray100,
    onSurfaceVariant = Gray500,
    outline = Gray200,
    error = Danger,
    onError = Color.White,
)

private val DarkColors = darkColorScheme(
    primary = Emerald,
    onPrimary = Color(0xFF022C22),
    primaryContainer = Color(0xFF064E3B),
    onPrimaryContainer = EmeraldSoft,
    secondary = Color(0xFFCBD5E1),
    onSecondary = NavyDeep,
    background = PageDark,
    onBackground = Color(0xFFE5E7EB),
    surface = CardDark,
    onSurface = Color(0xFFE5E7EB),
    surfaceVariant = Color(0xFF1E293B),
    onSurfaceVariant = Color(0xFF94A3B8),
    outline = Color(0xFF334155),
    error = Color(0xFFF87171),
    onError = Color(0xFF450A0A),
)

private fun typography(text: Color, muted: Color) = Typography(
    displaySmall = TextStyle(fontFamily = PoppinsFamily, fontWeight = FontWeight.ExtraBold, fontSize = 28.sp, color = text),
    headlineMedium = TextStyle(fontFamily = PoppinsFamily, fontWeight = FontWeight.Bold, fontSize = 24.sp, color = text),
    headlineSmall = TextStyle(fontFamily = PoppinsFamily, fontWeight = FontWeight.Bold, fontSize = 20.sp, color = text),
    titleLarge = TextStyle(fontFamily = PoppinsFamily, fontWeight = FontWeight.SemiBold, fontSize = 18.sp, color = text),
    titleMedium = TextStyle(fontFamily = PoppinsFamily, fontWeight = FontWeight.SemiBold, fontSize = 16.sp, color = text),
    titleSmall = TextStyle(fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, fontSize = 14.sp, color = text),
    bodyLarge = TextStyle(fontFamily = InterFamily, fontWeight = FontWeight.Normal, fontSize = 16.sp, color = text),
    bodyMedium = TextStyle(fontFamily = InterFamily, fontWeight = FontWeight.Normal, fontSize = 14.sp, color = text),
    bodySmall = TextStyle(fontFamily = InterFamily, fontWeight = FontWeight.Normal, fontSize = 12.sp, color = muted),
    labelLarge = TextStyle(fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, fontSize = 14.sp, color = text),
    labelMedium = TextStyle(fontFamily = InterFamily, fontWeight = FontWeight.Medium, fontSize = 12.sp, color = text),
    labelSmall = TextStyle(fontFamily = InterFamily, fontWeight = FontWeight.Medium, fontSize = 11.sp, color = muted),
)

fun resolveAdminDark(themeMode: String, systemDark: Boolean = false): Boolean {
    return when (themeMode) {
        "dark" -> true
        "light" -> false
        else -> false
    }
}

@Composable
fun MdelightTheme(
    themeMode: String = "light",
    content: @Composable () -> Unit,
) {
    val dark = resolveAdminDark(themeMode, isSystemInDarkTheme())
    val palette = if (dark) DarkAdminPalette else LightAdminPalette
    CompositionLocalProvider(LocalAdminColors provides palette) {
        MaterialTheme(
            colorScheme = if (dark) DarkColors else LightColors,
            typography = typography(palette.text, palette.muted),
            content = content,
        )
    }
}
