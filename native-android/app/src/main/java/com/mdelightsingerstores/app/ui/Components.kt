package com.mdelightsingerstores.app.ui

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.ShoppingCart
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.rememberModalBottomSheetState
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextDecoration
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import com.mdelightsingerstores.app.data.ItemCard
import com.mdelightsingerstores.app.data.ItemDetail
import com.mdelightsingerstores.app.data.asImageUrl
import com.mdelightsingerstores.app.data.availableQty
import com.mdelightsingerstores.app.data.label
import com.mdelightsingerstores.app.data.naira
import com.mdelightsingerstores.app.ui.theme.Emerald
import com.mdelightsingerstores.app.ui.theme.EmeraldSoft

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
) {
    Card(
        modifier = modifier.clickable(onClick = onClick),
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp),
    ) {
        Column(Modifier.padding(if (compact) 8.dp else 10.dp)) {
            ProductImage(
                item.imageUrl,
                item.label(),
                Modifier.fillMaxWidth().aspectRatio(1f),
            )
            if (!item.categoryName.isNullOrBlank()) {
                Text(
                    item.categoryName.orEmpty().uppercase(),
                    color = Emerald,
                    fontSize = 10.sp,
                    fontWeight = FontWeight.SemiBold,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis,
                    modifier = Modifier.padding(top = 8.dp),
                )
            }
            Text(
                item.label(),
                maxLines = 2,
                overflow = TextOverflow.Ellipsis,
                fontWeight = FontWeight.SemiBold,
                modifier = Modifier.padding(top = 4.dp),
            )
            Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                Text(naira(item.effectivePrice), color = Emerald, fontWeight = FontWeight.Bold)
                if (item.isDiscounted && item.sellingPrice > item.effectivePrice) {
                    Text(
                        naira(item.sellingPrice),
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        textDecoration = TextDecoration.LineThrough,
                        fontSize = 12.sp,
                    )
                }
            }
            val stock = item.stockStatus.orEmpty()
            val qty = item.availableQty()
            Text(
                "${copy.availableQty}: $qty",
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                fontSize = 11.sp,
                fontWeight = FontWeight.Medium,
                modifier = Modifier.padding(top = 4.dp),
            )
            if (stock.contains("out", ignoreCase = true) || !item.isPurchasableOnline || qty <= 0) {
                Text(copy.outOfStock, color = MaterialTheme.colorScheme.error, fontSize = 11.sp, fontWeight = FontWeight.Medium)
            }
        }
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
    onAdd: (Int) -> Unit,
    onOpenFull: () -> Unit,
) {
    var qty by remember(card.id) { mutableIntStateOf(1) }
    val sheetState = rememberModalBottomSheetState(skipPartiallyExpanded = true)
    val name = detail?.label() ?: card.label()
    val price = detail?.effectivePrice ?: card.effectivePrice
    val image = detail?.imageUrl ?: card.imageUrl
    val purchasable = detail?.isPurchasableOnline ?: card.isPurchasableOnline
    val stock = detail?.stockStatus ?: card.stockStatus
    val available = detail?.availableQty() ?: card.availableQty()
    val out = stock.orEmpty().contains("out", ignoreCase = true) || !purchasable || available <= 0
    LaunchedEffect(available) {
        if (available > 0 && qty > available) qty = available
        if (qty < 1) qty = 1
    }

    ModalBottomSheet(onDismissRequest = onDismiss, sheetState = sheetState) {
        Column(Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 8.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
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
            if (!out) {
                Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    QuantityStepper(qty, available) { qty = it }
                    Spacer(Modifier.weight(1f))
                    Button(
                        onClick = { onAdd(qty.coerceIn(1, available.coerceAtLeast(1))) },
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
