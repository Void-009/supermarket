package com.mdelightsingerstores.admin.ui

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ColumnScope
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Image
import androidx.compose.material3.Icon
import androidx.compose.ui.layout.ContentScale
import coil.compose.AsyncImage
import com.mdelightsingerstores.admin.data.asImageUrl
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.mdelightsingerstores.admin.ui.theme.Emerald
import com.mdelightsingerstores.admin.ui.theme.EmeraldDark
import com.mdelightsingerstores.admin.ui.theme.InterFamily
import com.mdelightsingerstores.admin.ui.theme.LocalAdminColors
import com.mdelightsingerstores.admin.ui.theme.PoppinsFamily
import com.mdelightsingerstores.admin.ui.theme.White

@Composable
fun AdminPageHeader(title: String, subtitle: String) {
    val colors = LocalAdminColors.current
    Column(Modifier.fillMaxWidth().padding(bottom = 4.dp)) {
        Text(
            title,
            fontFamily = PoppinsFamily,
            fontWeight = FontWeight.Bold,
            fontSize = 22.sp,
            color = colors.text,
        )
        Spacer(Modifier.height(4.dp))
        Text(subtitle, fontFamily = InterFamily, fontSize = 14.sp, color = colors.muted)
    }
}

@Composable
fun AdminCard(
    modifier: Modifier = Modifier,
    content: @Composable ColumnScope.() -> Unit,
) {
    val colors = LocalAdminColors.current
    Column(
        modifier = modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(12.dp))
            .background(colors.card)
            .border(1.dp, colors.border, RoundedCornerShape(12.dp))
            .padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(4.dp),
        content = content,
    )
}

@Composable
fun AdminPanel(
    modifier: Modifier = Modifier,
    content: @Composable ColumnScope.() -> Unit,
) {
    val colors = LocalAdminColors.current
    Column(
        modifier = modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(12.dp))
            .background(colors.card)
            .border(1.dp, colors.border, RoundedCornerShape(12.dp)),
        content = content,
    )
}

@Composable
fun StatCard(
    label: String,
    value: String,
    modifier: Modifier = Modifier,
    icon: ImageVector? = null,
    iconTint: Color = EmeraldDark,
    iconBg: Color = Color(0xFFECFDF5),
    onClick: (() -> Unit)? = null,
) {
    val colors = LocalAdminColors.current
    val bg = if (colors.dark) Color(0xFF123028) else iconBg
    Row(
        modifier = modifier
            .clip(RoundedCornerShape(12.dp))
            .background(colors.card)
            .border(1.dp, colors.border, RoundedCornerShape(12.dp))
            .then(if (onClick != null) Modifier.clickable(onClick = onClick) else Modifier)
            .padding(16.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.SpaceBetween,
    ) {
        Column(Modifier.weight(1f)) {
            Text(label, fontFamily = InterFamily, fontWeight = FontWeight.Medium, fontSize = 13.sp, color = colors.muted)
            Spacer(Modifier.height(4.dp))
            Text(value, fontFamily = InterFamily, fontWeight = FontWeight.Bold, fontSize = 16.sp, color = colors.text, maxLines = 1)
        }
        if (icon != null) {
            Box(
                Modifier.size(44.dp).clip(RoundedCornerShape(12.dp)).background(bg),
                contentAlignment = Alignment.Center,
            ) {
                androidx.compose.material3.Icon(icon, contentDescription = null, tint = iconTint, modifier = Modifier.size(22.dp))
            }
        }
    }
}

@Composable
fun AdminField(
    value: String,
    onValueChange: (String) -> Unit,
    label: String,
    modifier: Modifier = Modifier,
    placeholder: String = "",
    singleLine: Boolean = true,
    visualTransformation: VisualTransformation = VisualTransformation.None,
    keyboardOptions: KeyboardOptions = KeyboardOptions.Default,
) {
    val colors = LocalAdminColors.current
    Column(modifier.fillMaxWidth(), verticalArrangement = Arrangement.spacedBy(6.dp)) {
        Text(label, fontFamily = InterFamily, fontWeight = FontWeight.Medium, fontSize = 14.sp, color = colors.secondary)
        OutlinedTextField(
            value = value,
            onValueChange = onValueChange,
            placeholder = {
                if (placeholder.isNotBlank()) {
                    Text(placeholder, color = colors.muted, fontFamily = InterFamily, fontSize = 14.sp)
                }
            },
            singleLine = singleLine,
            visualTransformation = visualTransformation,
            keyboardOptions = keyboardOptions,
            modifier = Modifier.fillMaxWidth(),
            shape = RoundedCornerShape(12.dp),
            textStyle = TextStyle(
                color = colors.text,
                fontFamily = InterFamily,
                fontSize = 15.sp,
                fontWeight = FontWeight.Medium,
            ),
            colors = OutlinedTextFieldDefaults.colors(
                focusedTextColor = colors.text,
                unfocusedTextColor = colors.text,
                disabledTextColor = colors.secondary,
                focusedContainerColor = colors.field,
                unfocusedContainerColor = colors.field,
                disabledContainerColor = colors.chip,
                cursorColor = EmeraldDark,
                focusedBorderColor = Emerald,
                unfocusedBorderColor = colors.fieldBorder,
                focusedLabelColor = colors.secondary,
                unfocusedLabelColor = colors.secondary,
                focusedPlaceholderColor = colors.muted,
                unfocusedPlaceholderColor = colors.muted,
            ),
        )
    }
}

@Composable
fun AdminPrimaryButton(
    text: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    enabled: Boolean = true,
) {
    Button(
        onClick = onClick,
        enabled = enabled,
        modifier = modifier.fillMaxWidth().height(48.dp),
        shape = RoundedCornerShape(12.dp),
        colors = ButtonDefaults.buttonColors(
            containerColor = Emerald,
            contentColor = White,
            disabledContainerColor = Color(0xFFA7F3D0),
            disabledContentColor = White,
        ),
    ) {
        Text(text, fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, fontSize = 14.sp, color = White)
    }
}

@Composable
fun AdminOutlineButton(
    text: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    enabled: Boolean = true,
    danger: Boolean = false,
) {
    val colors = LocalAdminColors.current
    OutlinedButton(
        onClick = onClick,
        enabled = enabled,
        modifier = modifier.height(48.dp),
        shape = RoundedCornerShape(12.dp),
        border = BorderStroke(1.dp, if (danger) colors.danger else colors.fieldBorder),
    ) {
        Text(text, fontFamily = InterFamily, fontWeight = FontWeight.Medium, color = if (danger) colors.danger else colors.text)
    }
}

@Composable
fun StatusChip(status: String) {
    val colors = LocalAdminColors.current
    val key = status.lowercase()
    val (bg, fg, border) = when (key) {
        "new", "open" -> if (colors.dark) Triple(Color(0xFF1E3A5F), Color(0xFF93C5FD), Color(0xFF1D4ED8)) else Triple(Color(0xFFEFF6FF), Color(0xFF1D4ED8), Color(0xFFBFDBFE))
        "processing", "in_progress", "pending" -> if (colors.dark) Triple(Color(0xFF3F2E12), Color(0xFFFBBF24), Color(0xFFA16207)) else Triple(Color(0xFFFEFCE8), Color(0xFFA16207), Color(0xFFFDE68A))
        "paid", "verified", "success" -> if (colors.dark) Triple(Color(0xFF123024), Color(0xFF86EFAC), Color(0xFF15803D)) else Triple(Color(0xFFF0FDF4), Color(0xFF15803D), Color(0xFFBBF7D0))
        "shipped" -> if (colors.dark) Triple(Color(0xFF3B1D5A), Color(0xFFD8B4FE), Color(0xFF7E22CE)) else Triple(Color(0xFFFAF5FF), Color(0xFF7E22CE), Color(0xFFE9D5FF))
        "delivered", "resolved", "active" -> if (colors.dark) Triple(Color(0xFF123028), Color(0xFF6EE7B7), Color(0xFF047857)) else Triple(Color(0xFFECFDF5), Color(0xFF047857), Color(0xFFA7F3D0))
        "cancelled", "failed", "inactive" -> if (colors.dark) Triple(Color(0xFF3F1D1D), Color(0xFFFCA5A5), Color(0xFFB91C1C)) else Triple(Color(0xFFFEF2F2), Color(0xFFB91C1C), Color(0xFFFECACA))
        else -> Triple(colors.chip, colors.chipText, colors.fieldBorder)
    }
    Text(
        prettyStatus(status),
        modifier = Modifier
            .clip(RoundedCornerShape(999.dp))
            .background(bg)
            .border(BorderStroke(1.dp, border), RoundedCornerShape(999.dp))
            .padding(horizontal = 8.dp, vertical = 2.dp),
        color = fg,
        fontFamily = InterFamily,
        fontWeight = FontWeight.Medium,
        fontSize = 11.sp,
    )
}

@Composable
fun OrderListRow(
    id: Long,
    customer: String,
    amount: String,
    status: String,
    phone: String = "",
    onClick: () -> Unit,
) {
    val colors = LocalAdminColors.current
    Column(
        Modifier
            .fillMaxWidth()
            .clickable(onClick = onClick)
            .padding(horizontal = 16.dp, vertical = 12.dp),
    ) {
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
            Column(Modifier.weight(1f).padding(end = 12.dp)) {
                Text("#$id", fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, fontSize = 14.sp, color = colors.text)
                Text(customer.ifBlank { "N/A" }, fontFamily = InterFamily, fontSize = 14.sp, color = colors.secondary, maxLines = 1)
                if (phone.isNotBlank()) {
                    Text(phone, fontFamily = InterFamily, fontSize = 12.sp, color = colors.muted)
                }
            }
            Column(horizontalAlignment = Alignment.End) {
                Text(amount, fontFamily = InterFamily, fontWeight = FontWeight.SemiBold, fontSize = 14.sp, color = colors.text)
                Spacer(Modifier.height(4.dp))
                StatusChip(status)
            }
        }
        Spacer(Modifier.height(8.dp))
        Text("View order", fontFamily = InterFamily, fontWeight = FontWeight.Medium, fontSize = 12.sp, color = EmeraldDark)
    }
}

@Composable
fun AdminThumb(url: String?, name: String, size: androidx.compose.ui.unit.Dp = 52.dp) {
    val colors = LocalAdminColors.current
    val resolved = url.asImageUrl()
    Box(
        Modifier
            .size(size)
            .clip(RoundedCornerShape(10.dp))
            .background(colors.chip)
            .border(1.dp, colors.fieldBorder, RoundedCornerShape(10.dp)),
        contentAlignment = Alignment.Center,
    ) {
        if (resolved == null) {
            Icon(Icons.Default.Image, contentDescription = name, tint = colors.muted, modifier = Modifier.size(22.dp))
        } else {
            AsyncImage(
                model = resolved,
                contentDescription = name,
                modifier = Modifier.size(size),
                contentScale = ContentScale.Crop,
            )
        }
    }
}

@Composable
fun FilterTab(label: String, selected: Boolean, onClick: () -> Unit) {
    val colors = LocalAdminColors.current
    val bg = if (selected) Emerald else colors.chip
    val fg = if (selected) White else colors.chipText
    val border = if (selected) Emerald else colors.fieldBorder
    Text(
        label,
        modifier = Modifier
            .clip(RoundedCornerShape(12.dp))
            .background(bg)
            .border(1.dp, border, RoundedCornerShape(12.dp))
            .clickable(onClick = onClick)
            .padding(horizontal = 14.dp, vertical = 8.dp),
        color = fg,
        fontFamily = InterFamily,
        fontWeight = FontWeight.Medium,
        fontSize = 14.sp,
    )
}

@Composable
fun EmptyState(text: String) {
    val colors = LocalAdminColors.current
    Text(text, modifier = Modifier.padding(24.dp), fontFamily = InterFamily, fontSize = 14.sp, color = colors.muted)
}

@Composable
fun ErrorState(text: String, onRetry: () -> Unit) {
    val colors = LocalAdminColors.current
    Column(Modifier.fillMaxWidth().padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
        Text(text, fontFamily = InterFamily, fontSize = 14.sp, color = colors.danger)
        AdminPrimaryButton("Try again", onClick = onRetry)
    }
}

@Composable
fun ConfirmDialog(
    title: String,
    body: String,
    confirm: String,
    onConfirm: () -> Unit,
    onDismiss: () -> Unit,
    danger: Boolean = false,
) {
    val colors = LocalAdminColors.current
    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text(title, fontFamily = PoppinsFamily, fontWeight = FontWeight.SemiBold, color = colors.text) },
        text = { Text(body, fontFamily = InterFamily, color = colors.secondary) },
        confirmButton = {
            TextButton(onClick = onConfirm) {
                Text(confirm, color = if (danger) colors.danger else EmeraldDark, fontFamily = InterFamily, fontWeight = FontWeight.SemiBold)
            }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) { Text("Cancel", color = colors.muted, fontFamily = InterFamily) }
        },
        containerColor = colors.card,
    )
}

@Composable
fun LoadMoreButton(visible: Boolean, onClick: () -> Unit) {
    if (!visible) return
    AdminOutlineButton("Load more", onClick = onClick, modifier = Modifier.fillMaxWidth())
}
