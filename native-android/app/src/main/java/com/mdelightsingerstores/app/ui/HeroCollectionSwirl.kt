package com.mdelightsingerstores.app.ui

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.gestures.detectHorizontalDragGestures
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.BoxWithConstraints
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.offset
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.withFrameNanos
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableFloatStateOf
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.graphicsLayer
import androidx.compose.ui.input.pointer.pointerInput
import androidx.compose.ui.platform.LocalDensity
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.IntOffset
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.zIndex
import com.mdelightsingerstores.app.data.HeroCollectionCard
import com.mdelightsingerstores.app.data.HeroCollectionItemCard
import com.mdelightsingerstores.app.data.ItemCard
import com.mdelightsingerstores.app.ui.theme.Emerald
import com.mdelightsingerstores.app.ui.theme.Navy
import kotlinx.coroutines.delay
import kotlin.math.PI
import kotlin.math.cos
import kotlin.math.min
import kotlin.math.roundToInt
import kotlin.math.sin

@Composable
fun HeroCollectionDeck(
    collections: List<HeroCollectionCard>,
    onOpen: (ItemCard) -> Unit,
) {
    if (collections.isEmpty()) return
    var active by remember(collections.map { it.id }) { mutableIntStateOf(0) }
    val current = collections[active.coerceIn(0, collections.lastIndex)]
    var angle by remember(current.id) { mutableFloatStateOf(0f) }
    var paused by remember { mutableStateOf(false) }

    LaunchedEffect(current.id, paused) {
        if (paused) return@LaunchedEffect
        // ~20fps is visually smooth for a slow carousel and leaves plenty of
        // frame budget on low-memory devices with several composited cards.
        var lastNanos = 0L
        while (true) {
            val now = withFrameNanos { it }
            if (lastNanos == 0L) lastNanos = now
            if (now - lastNanos >= 50_000_000L) {
                angle += 0.03f
                lastNanos = now
            }
        }
    }
    LaunchedEffect(collections.size, active, current.durationSeconds) {
        if (collections.size < 2) return@LaunchedEffect
        val seconds = current.durationSeconds.coerceIn(5, 86399)
        delay(seconds * 1000L)
        active = (active + 1) % collections.size
    }

    val look = current.look
    val inkLight = look?.ink == "light"
    val titleColor = if (inkLight) Color.White else Color(0xFF064E3B)
    val chipBg = if (inkLight) Color.White.copy(alpha = 0.9f) else Color(0xFFD1FAE5)
    val chipFg = if (inkLight) Color(0xFF111827) else Color(0xFF065F46)

    Column(
        Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(24.dp))
            .background(collectionBrush(look?.theme, look?.mode, look?.color))
            .padding(horizontal = 12.dp, vertical = 12.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
    ) {
        Text(
            current.title.orEmpty().uppercase(),
            color = chipFg,
            fontWeight = FontWeight.SemiBold,
            fontSize = 12.sp,
            modifier = Modifier
                .clip(RoundedCornerShape(999.dp))
                .background(chipBg)
                .padding(horizontal = 12.dp, vertical = 4.dp),
        )
        Spacer(Modifier.height(8.dp))
        BoxWithConstraints(
            Modifier
                .fillMaxWidth()
                .height(210.dp)
                .pointerInput(current.id) {
                    var dragged = 0f
                    detectHorizontalDragGestures(
                        onDragStart = {
                            paused = true
                            dragged = 0f
                        },
                        onHorizontalDrag = { _, amount -> dragged += amount },
                        onDragEnd = {
                            if (kotlin.math.abs(dragged) > 36f) {
                                val total = current.items.size.coerceAtLeast(1)
                                angle += if (dragged < 0f) {
                                    ((PI * 2) / total).toFloat()
                                } else {
                                    -((PI * 2) / total).toFloat()
                                }
                            }
                            paused = false
                        },
                        onDragCancel = { paused = false },
                    )
                },
        ) {
            val density = LocalDensity.current
            val stageWidth = constraints.maxWidth.toFloat()
            val rx = min(168f * density.density, stageWidth * 0.30f)
            val ry = (rx * 0.22f).coerceAtLeast(26f * density.density)
            val items = current.items
            items.forEachIndexed { index, entry ->
                val pose = swirlPose(index, items.size, angle, rx, ry)
                CollectionSwirlCard(
                    entry = entry,
                    modifier = Modifier
                        .align(Alignment.Center)
                        .offset { IntOffset(pose.x.roundToInt(), pose.y.roundToInt()) }
                        .graphicsLayer {
                            scaleX = pose.scale
                            scaleY = pose.scale
                        }
                        .zIndex(pose.z)
                        .clickable(enabled = pose.front) {
                            onOpen(
                                ItemCard(
                                    id = entry.id,
                                    name = entry.name,
                                    displayName = entry.name,
                                    imageUrl = entry.image,
                                ),
                            )
                        },
                )
            }
        }
        if (current.items.size > 1) {
            Row(horizontalArrangement = Arrangement.spacedBy(12.dp), verticalAlignment = Alignment.CenterVertically) {
                SwirlNudge("‹") {
                    val total = current.items.size.coerceAtLeast(1)
                    angle -= ((PI * 2) / total).toFloat()
                }
                SwirlNudge("›") {
                    val total = current.items.size.coerceAtLeast(1)
                    angle += ((PI * 2) / total).toFloat()
                }
            }
        }
        if (collections.size > 1) {
            Spacer(Modifier.height(10.dp))
            Row(horizontalArrangement = Arrangement.spacedBy(6.dp), verticalAlignment = Alignment.CenterVertically) {
                collections.forEachIndexed { index, _ ->
                    Box(
                        Modifier
                            .height(8.dp)
                            .width(if (index == active) 28.dp else 8.dp)
                            .clip(CircleShape)
                            .background(if (index == active) titleColor else titleColor.copy(alpha = 0.35f))
                            .clickable { active = index },
                    )
                }
            }
        }
    }
}

@Composable
private fun CollectionSwirlCard(entry: HeroCollectionItemCard, modifier: Modifier = Modifier) {
    Card(
        modifier.width(112.dp),
        shape = RoundedCornerShape(12.dp),
        colors = CardDefaults.cardColors(containerColor = Color.White),
        elevation = CardDefaults.cardElevation(defaultElevation = 6.dp),
    ) {
        Column {
            ProductImage(entry.image, entry.name.orEmpty(), Modifier.fillMaxWidth().height(72.dp))
            Column(Modifier.padding(horizontal = 8.dp, vertical = 6.dp)) {
                Text(
                    entry.name.orEmpty(),
                    maxLines = 2,
                    overflow = TextOverflow.Ellipsis,
                    fontWeight = FontWeight.SemiBold,
                    fontSize = 11.sp,
                    color = Color(0xFF111827),
                )
                Text(entry.price.orEmpty(), color = Emerald, fontWeight = FontWeight.Bold, fontSize = 12.sp)
            }
        }
    }
}

@Composable
private fun SwirlNudge(label: String, onClick: () -> Unit) {
    Box(
        Modifier
            .size(36.dp)
            .clip(CircleShape)
            .background(Color.White)
            .clickable(onClick = onClick),
        contentAlignment = Alignment.Center,
    ) {
        Text(label, color = Color(0xFF374151), fontWeight = FontWeight.Bold, fontSize = 20.sp)
    }
}

private data class SwirlPose(val x: Float, val y: Float, val scale: Float, val z: Float, val front: Boolean)

private fun swirlPose(index: Int, total: Int, angle: Float, rx: Float, ry: Float): SwirlPose {
    if (total < 2) {
        return SwirlPose(0f, 0f, 1f, 2f, true)
    }
    val a = angle + (index.toFloat() / total) * (PI * 2).toFloat()
    val x = cos(a) * rx
    val y = sin(a) * ry
    val front = (sin(a) + 1f) / 2f
    return SwirlPose(
        x = x,
        y = y,
        scale = 0.76f + front * 0.3f,
        z = front * 30f,
        front = front > 0.85f,
    )
}

private fun collectionBrush(theme: String?, mode: String?, color: String?): Brush {
    if (mode == "color" && !color.isNullOrBlank()) {
        val parsed = runCatching { Color(android.graphics.Color.parseColor(color)) }.getOrNull()
        if (parsed != null) {
            return Brush.linearGradient(listOf(parsed, parsed.copy(alpha = 0.86f)))
        }
    }
    return when (theme) {
        "sky" -> Brush.linearGradient(listOf(Color(0xFF0EA5E9), Color(0xFF0369A1)))
        "sunset" -> Brush.linearGradient(listOf(Color(0xFFF97316), Color(0xFFBE123C)))
        "elegant" -> Brush.linearGradient(listOf(Color(0xFF334155), Color(0xFF0F172A)))
        "ocean" -> Brush.linearGradient(listOf(Color(0xFF0F766E), Color(0xFF164E63)))
        "neon" -> Brush.linearGradient(listOf(Color(0xFF4C1D95), Color(0xFF0F172A)))
        "stars", "space" -> Brush.linearGradient(listOf(Color(0xFF020617), Color(0xFF1E1B4B)))
        else -> Brush.linearGradient(listOf(Color(0xFF064E3B), Navy))
    }
}
