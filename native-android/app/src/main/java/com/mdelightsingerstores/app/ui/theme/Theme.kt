package com.mdelightsingerstores.app.ui.theme

import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color

val Navy = Color(0xFF0F172A)
val NavyDeep = Color(0xFF020617)
val Emerald = Color(0xFF10B981)
val EmeraldDark = Color(0xFF059669)
val EmeraldSoft = Color(0xFFD1FAE5)
val PageLight = Color(0xFFF8FAFC)
val CardLight = Color(0xFFFFFFFF)
val MutedLight = Color(0xFF64748B)
val PageDark = Color(0xFF0B1220)
val CardDark = Color(0xFF162033)
val Danger = Color(0xFFDC2626)

private val LightColors = lightColorScheme(
    primary = EmeraldDark,
    onPrimary = Color.White,
    primaryContainer = EmeraldSoft,
    onPrimaryContainer = Color(0xFF064E3B),
    secondary = Navy,
    onSecondary = Color.White,
    background = PageLight,
    onBackground = Color(0xFF0F172A),
    surface = CardLight,
    onSurface = Color(0xFF0F172A),
    surfaceVariant = Color(0xFFEFF6F3),
    onSurfaceVariant = MutedLight,
    outline = Color(0xFFE2E8F0),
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
    onBackground = Color(0xFFE2E8F0),
    surface = CardDark,
    onSurface = Color(0xFFE2E8F0),
    surfaceVariant = Color(0xFF1E293B),
    onSurfaceVariant = Color(0xFF94A3B8),
    outline = Color(0xFF334155),
    error = Color(0xFFF87171),
    onError = Color(0xFF450A0A),
)

@Composable
fun MdelightTheme(
    themeMode: String,
    content: @Composable () -> Unit,
) {
    val dark = when (themeMode) {
        "dark" -> true
        "light" -> false
        else -> isSystemInDarkTheme()
    }
    MaterialTheme(
        colorScheme = if (dark) DarkColors else LightColors,
        content = content,
    )
}
