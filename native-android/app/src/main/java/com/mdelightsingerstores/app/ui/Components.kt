package com.mdelightsingerstores.app.ui

import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.rememberLazyListState
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.KeyboardArrowRight
import androidx.compose.material.icons.filled.ContentCopy
import androidx.compose.material.icons.filled.ExpandLess
import androidx.compose.material.icons.filled.ExpandMore
import androidx.compose.material.icons.filled.ShoppingCart
import androidx.compose.material.icons.filled.Chat
import androidx.compose.ui.res.painterResource
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.rememberModalBottomSheetState
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.withFrameNanos
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.text.style.TextDecoration
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.foundation.BorderStroke
import coil.compose.AsyncImage
import com.mdelightsingerstores.app.R
import com.mdelightsingerstores.app.data.CategoryCard
import com.mdelightsingerstores.app.data.ItemCard
import com.mdelightsingerstores.app.data.ItemDetail
import com.mdelightsingerstores.app.data.ItemVariation
import com.mdelightsingerstores.app.data.asImageUrl
import com.mdelightsingerstores.app.data.availableQty
import com.mdelightsingerstores.app.data.label
import com.mdelightsingerstores.app.data.naira
import com.mdelightsingerstores.app.data.pickerOptions
import com.mdelightsingerstores.app.ui.theme.Emerald
import com.mdelightsingerstores.app.ui.theme.EmeraldDark
import com.mdelightsingerstores.app.ui.theme.EmeraldSoft
import kotlinx.coroutines.delay

@Composable
fun QuantityStepper(
    quantity: Int,
    available: Int,
    onChange: (Int) -> Unit,
) {
    val max = available.coerceAtLeast(1)
    Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        OutlinedButton(
            onClick = { onChange((quantity - 1).coerceAtLeast(1)) },
            enabled = quantity > 1,
        ) { Text("-") }
        Text("$quantity", fontWeight = FontWeight.Bold, modifier = Modifier.width(28.dp))
        OutlinedButton(
            onClick = { onChange((quantity + 1).coerceAtMost(max)) },
            enabled = quantity < max,
        ) { Text("+") }
    }
}

@Composable
fun ProductImage(
    url: String?,
    name: String,
    modifier: Modifier = Modifier,
) {
    val resolved = url.asImageUrl()
    Box(
        modifier
            .clip(RoundedCornerShape(12.dp))
            .background(
                Brush.linearGradient(
                    listOf(EmeraldSoft, MaterialTheme.colorScheme.surfaceVariant),
                ),
            ),
        contentAlignment = Alignment.Center,
    ) {
        if (resolved == null) {
            Icon(Icons.Default.ShoppingCart, contentDescription = name, tint = Emerald, modifier = Modifier.size(36.dp))
        } else {
            AsyncImage(
                model = resolved,
                contentDescription = name,
                modifier = Modifier.fillMaxSize(),
                contentScale = ContentScale.Crop,
            )
        }
    }
}

@Composable
fun ProductCard(
    item: ItemCard,
    copy: Copy,
    modifier: Modifier = Modifier,
    compact: Boolean = false,
    onClick: () -> Unit,
    onAdd: ((Long, Int) -> Unit)? = null,
) {
    val options = item.pickerOptions()
    var selectedId by remember(item.id, options) {
        mutableStateOf(options.firstOrNull { it.id == item.id }?.id ?: options.firstOrNull()?.id ?: item.id)
    }
    val selected = options.firstOrNull { it.id == selectedId }
    val stock = (selected?.stockStatus ?: item.stockStatus).orEmpty()
    val qtyAvailable = selected?.availableQty() ?: item.availableQty()
    val price = selected?.let { if (it.effectivePrice > 0) it.effectivePrice else it.sellingPrice } ?: item.effectivePrice
    val out = stock.contains("out", ignoreCase = true) || !(selected?.isPurchasableOnline ?: item.isPurchasableOnline) || qtyAvailable <= 0
    var qty by remember(item.id, selectedId) { mutableIntStateOf(1) }
    val hasOptions = options.isNotEmpty()
    Card(
        modifier = modifier
            .then(if (hasOptions) Modifier else Modifier.height(if (compact) 268.dp else 292.dp))
            .then(if (hasOptions) Modifier else Modifier.clickable(onClick = onClick)),
        shape = RoundedCornerShape(18.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        elevation = CardDefaults.cardElevation(defaultElevation = 3.dp),
        border = androidx.compose.foundation.BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.7f)),
    ) {
        Column(
            Modifier
                .then(if (hasOptions) Modifier.fillMaxWidth() else Modifier.fillMaxSize())
                .padding(if (compact) 8.dp else 10.dp),
        ) {
            ProductImage(
                item.imageUrl,
                item.label(),
                Modifier
                    .fillMaxWidth()
                    .then(if (hasOptions) Modifier.height(if (compact) 110.dp else 132.dp) else Modifier.weight(1f))
                    .clickable(onClick = onClick),
            )
            Text(
                item.categoryName.orEmpty().ifBlank { " " }.uppercase(),
                color = Emerald,
                fontSize = 10.sp,
                fontWeight = FontWeight.SemiBold,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis,
                modifier = Modifier.padding(top = 8.dp).height(14.dp),
            )
            Text(
                item.label(),
                maxLines = 2,
                minLines = 2,
                overflow = TextOverflow.Ellipsis,
                fontWeight = FontWeight.SemiBold,
                modifier = Modifier.padding(top = 4.dp).height(40.dp).clickable(onClick = onClick),
            )
            Row(
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(6.dp),
                modifier = Modifier.height(22.dp),
            ) {
                Text(naira(price), color = Emerald, fontWeight = FontWeight.Bold)
                if (item.isDiscounted && item.sellingPrice > item.effectivePrice) {
                    Text(
                        naira(item.sellingPrice),
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        textDecoration = TextDecoration.LineThrough,
                        fontSize = 12.sp,
                    )
                }
            }
            Text(
                if (out) copy.outOfStock else "${copy.availableQty}: $qtyAvailable",
                color = if (out) MaterialTheme.colorScheme.error else MaterialTheme.colorScheme.onSurfaceVariant,
                fontSize = 11.sp,
                fontWeight = FontWeight.Medium,
                maxLines = 1,
                modifier = Modifier.padding(top = 4.dp).height(16.dp),
            )
            if (options.isNotEmpty()) {
                Text(
                    copy.chooseAVariant,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    fontSize = 11.sp,
                    modifier = Modifier.padding(top = 6.dp),
                )
                VariationPicker(
                    options = options,
                    selectedId = selectedId,
                    copy = copy,
                    compact = true,
                    onSelect = { selectedId = it },
                )
                if (!out && onAdd != null) {
                    QuantityStepper(qty.coerceAtMost(qtyAvailable.coerceAtLeast(1)), qtyAvailable) { qty = it }
                    Button(
                        onClick = { onAdd(selectedId, qty.coerceIn(1, qtyAvailable.coerceAtLeast(1))) },
                        colors = ButtonDefaults.buttonColors(containerColor = Emerald),
                        modifier = Modifier.fillMaxWidth().padding(top = 6.dp),
                    ) { Text(copy.addToCart) }
                }
            }
        }
    }
}

@Composable
fun VariationPicker(
    options: List<ItemVariation>,
    selectedId: Long?,
    copy: Copy,
    compact: Boolean = false,
    onSelect: (Long) -> Unit,
) {
    Column(verticalArrangement = Arrangement.spacedBy(6.dp), modifier = Modifier.padding(top = 6.dp)) {
        options.forEach { variation ->
            val selected = variation.id == selectedId
            val available = variation.availableQty()
            val out = available <= 0 || variation.stockStatus.orEmpty().contains("out", ignoreCase = true)
            Card(
                onClick = { onSelect(variation.id) },
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(12.dp),
                colors = CardDefaults.cardColors(
                    containerColor = if (selected) Emerald.copy(alpha = 0.12f) else MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.4f),
                ),
                border = BorderStroke(
                    if (selected) 2.dp else 1.dp,
                    if (selected) Emerald else MaterialTheme.colorScheme.outline.copy(alpha = 0.35f),
                ),
            ) {
                Row(Modifier.padding(if (compact) 8.dp else 10.dp), verticalAlignment = Alignment.CenterVertically) {
                    if (!compact) {
                        ProductImage(variation.imageUrl, variation.label(), Modifier.size(44.dp))
                        Spacer(Modifier.width(8.dp))
                    }
                    Column(Modifier.weight(1f)) {
                        Text(
                            variation.label(),
                            fontWeight = if (selected) FontWeight.SemiBold else FontWeight.Medium,
                            maxLines = 2,
                            overflow = TextOverflow.Ellipsis,
                            fontSize = if (compact) 12.sp else 14.sp,
                        )
                        Text(
                            naira(if (variation.effectivePrice > 0) variation.effectivePrice else variation.sellingPrice),
                            color = Emerald,
                            fontWeight = FontWeight.SemiBold,
                            fontSize = if (compact) 12.sp else 14.sp,
                        )
                        Text(
                            if (out) copy.outOfStock else "${copy.availableQty}: $available",
                            color = if (out) MaterialTheme.colorScheme.error else MaterialTheme.colorScheme.onSurfaceVariant,
                            fontSize = 11.sp,
                        )
                    }
                    if (selected) Text("✓", color = Emerald, fontWeight = FontWeight.Bold)
                }
            }
        }
    }
}

private val CategoryGradients = listOf(
    listOf(Color(0xFF4ADE80), Color(0xFF059669)),
    listOf(Color(0xFF34D399), Color(0xFF047857)),
    listOf(Color(0xFF60A5FA), Color(0xFF4F46E5)),
    listOf(Color(0xFFFB7185), Color(0xFFDB2777)),
    listOf(Color(0xFFA78BFA), Color(0xFF7C3AED)),
    listOf(Color(0xFF2DD4BF), Color(0xFF0891B2)),
    listOf(Color(0xFFF87171), Color(0xFFE11D48)),
    listOf(Color(0xFFFACC15), Color(0xFF059669)),
)

@Composable
fun CategorySlide(
    category: CategoryCard,
    index: Int,
    copy: Copy,
    modifier: Modifier = Modifier,
    onClick: () -> Unit,
) {
    val gradient = CategoryGradients[index % CategoryGradients.size]
    Box(
        modifier
            .width(168.dp)
            .height(220.dp)
            .clip(RoundedCornerShape(20.dp))
            .background(Brush.linearGradient(gradient))
            .clickable(onClick = onClick),
    ) {
        ProductImage(category.imageUrl, category.name.orEmpty(), Modifier.fillMaxSize())
        Box(
            Modifier
                .fillMaxSize()
                .background(Brush.verticalGradient(listOf(Color.Transparent, Color.Black.copy(alpha = 0.75f)))),
        )
        Column(Modifier.align(Alignment.BottomStart).padding(12.dp)) {
            Text(
                "${category.itemsCount} ${copy.itemsCount}",
                color = Color.White.copy(alpha = 0.85f),
                fontSize = 11.sp,
            )
            Text(
                category.name.orEmpty(),
                color = Color.White,
                fontWeight = FontWeight.Bold,
                maxLines = 2,
                overflow = TextOverflow.Ellipsis,
            )
        }
    }
}

@Composable
fun CategoryMarquee(
    categories: List<CategoryCard>,
    copy: Copy,
    onOpen: (CategoryCard) -> Unit,
) {
    if (categories.isEmpty()) return
    val loop = remember(categories) { if (categories.size == 1) categories else categories + categories }
    val state = rememberLazyListState()
    LaunchedEffect(categories.size) {
        if (categories.size < 2) return@LaunchedEffect
        var lastFrameNanos = 0L
        while (true) {
            val frameNanos = withFrameNanos { it }
            if (lastFrameNanos == 0L) {
                lastFrameNanos = frameNanos
                continue
            }
            val dt = ((frameNanos - lastFrameNanos) / 1_000_000f).coerceIn(0f, 32f)
            lastFrameNanos = frameNanos
            if (!state.isScrollInProgress) {
                state.scroll { scrollBy(dt * 0.09f) }
                if (state.firstVisibleItemIndex >= categories.size) {
                    state.scrollToItem(
                        state.firstVisibleItemIndex - categories.size,
                        state.firstVisibleItemScrollOffset,
                    )
                }
            }
        }
    }
    LazyRow(
        state = state,
        modifier = Modifier.fillMaxWidth().height(220.dp),
        horizontalArrangement = Arrangement.spacedBy(12.dp),
        userScrollEnabled = true,
    ) {
        items(loop.size) { index ->
            val category = loop[index]
            CategorySlide(category, index % categories.size, copy) { onOpen(category) }
        }
    }
}

@Composable
fun StoreLogo(modifier: Modifier = Modifier) {
    Image(
        painter = painterResource(R.drawable.store_logo),
        contentDescription = "M-DELIGHT Singer Stores",
        modifier = modifier
            .clip(RoundedCornerShape(16.dp))
            .border(2.dp, Emerald, RoundedCornerShape(16.dp)),
        contentScale = ContentScale.Crop,
    )
}

@Composable
fun BrandField(
    value: String,
    onValueChange: (String) -> Unit,
    label: String,
    modifier: Modifier = Modifier,
    visualTransformation: VisualTransformation = VisualTransformation.None,
    keyboardOptions: androidx.compose.foundation.text.KeyboardOptions = androidx.compose.foundation.text.KeyboardOptions.Default,
    isError: Boolean = false,
    errorText: String? = null,
    prominent: Boolean = false,
    singleLine: Boolean = true,
    minLines: Int = 1,
) {
    Column(modifier.fillMaxWidth(), verticalArrangement = Arrangement.spacedBy(4.dp)) {
        OutlinedTextField(
            value = value,
            onValueChange = onValueChange,
            modifier = Modifier
                .fillMaxWidth()
                .then(if (prominent) Modifier.heightIn(min = 88.dp) else Modifier)
                .then(
                    if (prominent) Modifier.border(2.dp, if (isError) MaterialTheme.colorScheme.error else Color(0xFFF59E0B), RoundedCornerShape(14.dp))
                    else Modifier,
                ),
            label = { Text(if (prominent) "" else label, fontWeight = if (prominent) FontWeight.Bold else FontWeight.Normal) },
            placeholder = if (prominent) ({
                Text(
                    label,
                    fontWeight = FontWeight.SemiBold,
                    color = MaterialTheme.colorScheme.onSurface,
                )
            }) else null,
            singleLine = singleLine && !prominent,
            minLines = if (prominent) 3 else minLines,
            visualTransformation = visualTransformation,
            keyboardOptions = keyboardOptions,
            isError = isError,
            textStyle = if (prominent) {
                MaterialTheme.typography.titleMedium.copy(
                    fontWeight = FontWeight.Bold,
                    color = MaterialTheme.colorScheme.onSurface,
                )
            } else {
                MaterialTheme.typography.bodyLarge
            },
            shape = RoundedCornerShape(14.dp),
            colors = OutlinedTextFieldDefaults.colors(
                focusedBorderColor = if (prominent) Color(0xFFD97706) else Emerald,
                unfocusedBorderColor = if (prominent) Color(0xFFF59E0B) else MaterialTheme.colorScheme.outline,
                focusedLabelColor = EmeraldDark,
                cursorColor = Emerald,
                errorBorderColor = MaterialTheme.colorScheme.error,
                errorLabelColor = MaterialTheme.colorScheme.error,
                focusedTextColor = MaterialTheme.colorScheme.onSurface,
                unfocusedTextColor = MaterialTheme.colorScheme.onSurface,
                focusedPlaceholderColor = MaterialTheme.colorScheme.onSurface,
                unfocusedPlaceholderColor = MaterialTheme.colorScheme.onSurface,
                disabledTextColor = MaterialTheme.colorScheme.onSurface,
                disabledPlaceholderColor = MaterialTheme.colorScheme.onSurface,
            ),
        )
        if (isError && !errorText.isNullOrBlank()) {
            Text(errorText, color = MaterialTheme.colorScheme.error, fontWeight = FontWeight.SemiBold, style = MaterialTheme.typography.bodySmall)
        }
    }
}

@Composable
fun AccountActionRow(
    icon: ImageVector,
    title: String,
    subtitle: String? = null,
    onClick: () -> Unit,
) {
    Card(
        Modifier.fillMaxWidth().clickable(onClick = onClick),
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp),
    ) {
        Row(Modifier.padding(14.dp), verticalAlignment = Alignment.CenterVertically) {
            Box(
                Modifier
                    .size(42.dp)
                    .clip(RoundedCornerShape(12.dp))
                    .background(EmeraldSoft),
                contentAlignment = Alignment.Center,
            ) {
                Icon(icon, contentDescription = null, tint = EmeraldDark)
            }
            Spacer(Modifier.width(12.dp))
            Column(Modifier.weight(1f)) {
                Text(title, fontWeight = FontWeight.SemiBold)
                if (!subtitle.isNullOrBlank()) {
                    Text(subtitle, color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
                }
            }
            Icon(Icons.AutoMirrored.Filled.KeyboardArrowRight, contentDescription = null, tint = MaterialTheme.colorScheme.onSurfaceVariant)
        }
    }
}

@Composable
fun SectionCard(title: String, icon: ImageVector, content: @Composable () -> Unit) {
    Card(
        Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(20.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp),
    ) {
        Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                Box(
                    Modifier.size(32.dp).clip(RoundedCornerShape(10.dp)).background(EmeraldSoft),
                    contentAlignment = Alignment.Center,
                ) {
                    Icon(icon, contentDescription = null, tint = EmeraldDark, modifier = Modifier.size(18.dp))
                }
                Text(title, fontWeight = FontWeight.Bold, style = MaterialTheme.typography.titleMedium)
            }
            content()
        }
    }
}

@Composable
fun ChoiceCard(
    selected: Boolean,
    title: String,
    subtitle: String,
    trailing: String? = null,
    enabled: Boolean = true,
    struck: Boolean = false,
    onClick: () -> Unit,
) {
    Row(
        Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(14.dp))
            .border(2.dp, if (selected && enabled) Emerald else MaterialTheme.colorScheme.outline, RoundedCornerShape(14.dp))
            .background(if (selected && enabled) EmeraldSoft.copy(alpha = 0.55f) else MaterialTheme.colorScheme.surface)
            .clickable(enabled = enabled, onClick = onClick)
            .padding(12.dp),
        verticalAlignment = Alignment.CenterVertically,
    ) {
        Column(Modifier.weight(1f).padding(end = 8.dp)) {
            Text(
                title,
                fontWeight = FontWeight.SemiBold,
                color = if (enabled) MaterialTheme.colorScheme.onSurface else MaterialTheme.colorScheme.onSurfaceVariant,
                textDecoration = if (struck) TextDecoration.LineThrough else TextDecoration.None,
            )
            Text(
                subtitle,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                fontSize = 12.sp,
                textDecoration = if (struck) TextDecoration.LineThrough else TextDecoration.None,
            )
        }
        if (!trailing.isNullOrBlank()) {
            Text(
                trailing,
                color = EmeraldDark,
                fontWeight = FontWeight.Bold,
                fontSize = 12.sp,
                textDecoration = if (struck) TextDecoration.LineThrough else TextDecoration.None,
            )
        }
    }
}

@Composable
fun FoldSection(
    title: String,
    expanded: Boolean,
    onToggle: () -> Unit,
    collapsedHint: String,
    content: @Composable () -> Unit,
) {
    Card(
        Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(20.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp),
    ) {
        Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
            Row(
                Modifier.fillMaxWidth().clickable(onClick = onToggle),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Column(Modifier.weight(1f)) {
                    Text(title, fontWeight = FontWeight.Bold, style = MaterialTheme.typography.titleMedium)
                    if (!expanded) {
                        Text(collapsedHint, color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
                    }
                }
                Icon(if (expanded) Icons.Default.ExpandLess else Icons.Default.ExpandMore, contentDescription = title)
            }
            if (expanded) content()
        }
    }
}

@Composable
fun CopyableAccountRow(
    label: String,
    value: String,
    copyLabel: String,
    onCopy: () -> Unit,
) {
    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Column(Modifier.weight(1f)) {
            Text(label, color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
            Text(value, fontWeight = FontWeight.Bold, style = MaterialTheme.typography.titleMedium)
        }
        OutlinedButton(onClick = onCopy, shape = RoundedCornerShape(12.dp)) {
            Icon(Icons.Default.ContentCopy, contentDescription = copyLabel, modifier = Modifier.size(16.dp))
            Spacer(Modifier.width(6.dp))
            Text(copyLabel)
        }
    }
}

@Composable
fun WhatsAppFab(
    label: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
) {
    Button(
        onClick = onClick,
        modifier = modifier.size(58.dp),
        shape = CircleShape,
        colors = ButtonDefaults.buttonColors(containerColor = Color(0xFF22C55E)),
        contentPadding = androidx.compose.foundation.layout.PaddingValues(0.dp),
    ) {
        Icon(
            painter = painterResource(R.drawable.ic_whatsapp),
            contentDescription = label,
            tint = Color.White,
            modifier = Modifier.size(30.dp),
        )
    }
}

@Composable
fun LiveChatFab(
    label: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    open: Boolean = false,
) {
    Button(
        onClick = onClick,
        modifier = modifier.size(58.dp),
        shape = CircleShape,
        colors = ButtonDefaults.buttonColors(containerColor = if (open) Color(0xFFEF4444) else Emerald),
        contentPadding = androidx.compose.foundation.layout.PaddingValues(0.dp),
    ) {
        Icon(Icons.Default.Chat, contentDescription = label, tint = Color.White, modifier = Modifier.size(28.dp))
    }
}

fun categoryTitle(slug: String?, categories: List<CategoryCard>, fallback: String): String {
    if (slug.isNullOrBlank()) return fallback
    val named = categories.firstOrNull { it.slug.equals(slug, ignoreCase = true) }?.name?.trim().orEmpty()
    if (named.isNotBlank()) return named
    return slug.split('-', '_')
        .filter { it.isNotBlank() }
        .joinToString(" ") { part -> part.replaceFirstChar { ch -> ch.uppercase() } }
}

@Composable
fun AuthBrandHeader(title: String, subtitle: String) {
    Column(horizontalAlignment = Alignment.CenterHorizontally, modifier = Modifier.fillMaxWidth()) {
        StoreLogo(Modifier.size(84.dp))
        Spacer(Modifier.height(12.dp))
        Text("M-DELIGHT", fontWeight = FontWeight.ExtraBold, color = MaterialTheme.colorScheme.onBackground, style = MaterialTheme.typography.titleLarge)
        Text("SINGER STORES", color = Emerald, fontWeight = FontWeight.Bold, letterSpacing = 1.sp)
        Spacer(Modifier.height(16.dp))
        Text(title, style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold)
        Text(subtitle, color = MaterialTheme.colorScheme.onSurfaceVariant)
    }
}

@Composable
fun EmptyState(title: String, body: String, action: String? = null, onAction: (() -> Unit)? = null) {
    Column(
        Modifier.fillMaxWidth().padding(24.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.spacedBy(8.dp),
    ) {
        Icon(Icons.Default.ShoppingCart, contentDescription = null, tint = Emerald, modifier = Modifier.size(40.dp))
        Text(title, fontWeight = FontWeight.Bold, style = MaterialTheme.typography.titleMedium)
        Text(body, color = MaterialTheme.colorScheme.onSurfaceVariant)
        if (action != null && onAction != null) {
            Button(onClick = onAction, colors = ButtonDefaults.buttonColors(containerColor = Emerald)) { Text(action) }
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ProductSheet(
    card: ItemCard,
    detail: ItemDetail?,
    copy: Copy,
    onDismiss: () -> Unit,
    onAdd: (Long, Int) -> Unit,
    onOpenFull: () -> Unit,
) {
    var qty by remember(card.id) { mutableIntStateOf(1) }
    val sheetState = rememberModalBottomSheetState(skipPartiallyExpanded = true)
    val options = (detail?.pickerOptions().orEmpty()).ifEmpty { card.pickerOptions() }
    var selectedId by remember(card.id, detail?.id, options) {
        mutableStateOf(options.firstOrNull { it.id == card.id }?.id ?: options.firstOrNull()?.id ?: card.id)
    }
    val selected = options.firstOrNull { it.id == selectedId }
    val name = selected?.label()?.takeIf { it.isNotBlank() } ?: detail?.label() ?: card.label()
    val price = selected?.let { if (it.effectivePrice > 0) it.effectivePrice else it.sellingPrice }
        ?: detail?.effectivePrice ?: card.effectivePrice
    val image = selected?.imageUrl ?: detail?.imageUrl ?: card.imageUrl
    val purchasable = selected?.isPurchasableOnline ?: detail?.isPurchasableOnline ?: card.isPurchasableOnline
    val stock = selected?.stockStatus ?: detail?.stockStatus ?: card.stockStatus
    val available = selected?.availableQty() ?: detail?.availableQty() ?: card.availableQty()
    val out = stock.orEmpty().contains("out", ignoreCase = true) || !purchasable || available <= 0
    LaunchedEffect(available) {
        if (available > 0 && qty > available) qty = available
        if (qty < 1) qty = 1
    }

    ModalBottomSheet(onDismissRequest = onDismiss, sheetState = sheetState) {
        Column(
            Modifier.fillMaxWidth().verticalScroll(rememberScrollState()).padding(horizontal = 16.dp, vertical = 8.dp),
            verticalArrangement = Arrangement.spacedBy(10.dp),
        ) {
            ProductImage(image, name, Modifier.fillMaxWidth().height(180.dp))
            if (!card.categoryName.isNullOrBlank()) {
                Text(card.categoryName.orEmpty().uppercase(), color = Emerald, fontSize = 11.sp, fontWeight = FontWeight.SemiBold)
            }
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text(name, fontWeight = FontWeight.Bold, style = MaterialTheme.typography.titleMedium, modifier = Modifier.weight(1f).padding(end = 12.dp))
                Column(horizontalAlignment = Alignment.End) {
                    Text(naira(price), color = Emerald, fontWeight = FontWeight.ExtraBold, style = MaterialTheme.typography.titleLarge)
                    if ((detail?.isDiscounted ?: card.isDiscounted) && (detail?.sellingPrice ?: card.sellingPrice) > price) {
                        Text(
                            naira(detail?.sellingPrice ?: card.sellingPrice),
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            textDecoration = TextDecoration.LineThrough,
                            fontSize = 12.sp,
                        )
                    }
                }
            }
            Text(
                if (out) copy.outOfStock else copy.inStock,
                color = if (out) MaterialTheme.colorScheme.error else Emerald,
                fontWeight = FontWeight.SemiBold,
                modifier = Modifier
                    .clip(RoundedCornerShape(8.dp))
                    .background(if (out) MaterialTheme.colorScheme.error.copy(alpha = 0.12f) else EmeraldSoft)
                    .padding(horizontal = 10.dp, vertical = 4.dp),
            )
            Text("${copy.availableQty}: $available", fontWeight = FontWeight.Medium)
            if (!detail?.description.isNullOrBlank()) {
                Text(detail?.description.orEmpty(), color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 4, overflow = TextOverflow.Ellipsis)
            }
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
            if (!out) {
                Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    QuantityStepper(qty, available) { qty = it }
                    Spacer(Modifier.weight(1f))
                    Button(
                        onClick = { onAdd(selectedId, qty.coerceIn(1, available.coerceAtLeast(1))) },
                        colors = ButtonDefaults.buttonColors(containerColor = Emerald),
                    ) { Text(copy.addToCart) }
                }
            } else {
                Button(onClick = {}, enabled = false, modifier = Modifier.fillMaxWidth()) { Text(copy.outOfStock) }
            }
            TextButton(onClick = onOpenFull, modifier = Modifier.align(Alignment.CenterHorizontally)) {
                Text(copy.viewFullDetails, color = Emerald, fontWeight = FontWeight.SemiBold)
            }
            Spacer(Modifier.height(12.dp))
        }
    }
}
