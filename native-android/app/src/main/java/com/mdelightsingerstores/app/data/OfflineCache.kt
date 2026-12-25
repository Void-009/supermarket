package com.mdelightsingerstores.app.data

import android.content.Context
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import java.io.File
import java.security.MessageDigest

data class CatalogChunkMeta(
    val file: String,
    val signature: String,
    val count: Int,
)

data class CatalogIndex(
    val revision: String = "",
    val chunks: List<CatalogChunkMeta> = emptyList(),
    val count: Int = 0,
)

class OfflineCache(context: Context, private val gson: Gson) {
    private val dir = File(context.applicationContext.filesDir, "offline").apply { mkdirs() }
    private val chunkType = object : TypeToken<List<CatalogRow>>() {}.type
    private val indexType = object : TypeToken<CatalogIndex>() {}.type

    fun saveHome(home: HomeResponse) = write("home.json", home)

    fun loadHome(): HomeResponse? = read("home.json", HomeResponse::class.java)

    fun catalogIndex(): CatalogIndex = readType("catalog-index.json", indexType) ?: CatalogIndex()

    /**
     * Replaces only the local chunks whose contents changed. Returns how many
     * chunk files were written so the UI can show sync progress.
     */
    fun syncCatalog(revision: String, rows: List<CatalogRow>, complete: Boolean = true): Int {
        val previous = catalogIndex()
        val existing = previous.chunks.associateBy { it.file }
        val nextChunks = ArrayList<CatalogChunkMeta>((rows.size / CHUNK_SIZE) + 1)
        var changed = 0

        rows.chunked(CHUNK_SIZE).forEachIndexed { index, slice ->
            val file = "catalog-c$index.json"
            val signature = signatureOf(slice)
            val old = existing[file]
            if (old != null && old.signature == signature && old.count == slice.size) {
                nextChunks.add(old)
            } else {
                write(file, slice)
                nextChunks.add(CatalogChunkMeta(file, signature, slice.size))
                changed++
            }
        }

        val keep = nextChunks.mapTo(HashSet()) { it.file }
        previous.chunks.forEach { meta ->
            if (meta.file !in keep) {
                File(dir, meta.file).delete()
                changed++
            }
        }
        // Only adopt the new revision once the full snapshot has arrived, so
        // an interrupted sync is retried next launch instead of looking done.
        val storedRevision = if (complete) revision else previous.revision
        if (previous.revision != storedRevision || previous.chunks != nextChunks || previous.count != rows.size) {
            write("catalog-index.json", CatalogIndex(storedRevision, nextChunks, rows.size))
        }
        // Clean up the old single-file cache after the first chunked sync.
        if (previous.revision.isBlank()) {
            File(dir, "catalog.json").delete()
            File(dir, "catalog-revision.json").delete()
        }
        return changed
    }

    /** Updates only the chunk files containing changed rows (price/stock refreshes). */
    fun updateCatalogRows(revision: String, rows: List<CatalogRow>): Boolean {
        if (rows.isEmpty()) return false
        val index = catalogIndex()
        val chunks = index.chunks.toMutableList()
        val loaded = chunks.associate { meta ->
            meta.file to (readType<List<CatalogRow>>(meta.file, chunkType)?.toMutableList() ?: mutableListOf())
        }
        val replacements = rows.filter { it.id > 0L }.associateBy { it.id }
        var changed = false
        loaded.forEach { (file, chunkRows) ->
            var dirty = false
            chunkRows.replaceAll { existing ->
                val incoming = replacements[existing.id]
                if (incoming != null && rowSignature(existing) != rowSignature(incoming)) {
                    dirty = true
                    incoming
                } else {
                    existing
                }
            }
            if (dirty) {
                val meta = chunks.first { it.file == file }
                val signature = signatureOf(chunkRows)
                if (signature != meta.signature) {
                    write(file, chunkRows)
                    chunks[chunks.indexOf(meta)] = meta.copy(signature = signature, count = chunkRows.size)
                    changed = true
                }
            }
        }
        val foundIds = loaded.values.flatMapTo(HashSet()) { chunk -> chunk.map { it.id } }
        val additions = replacements.values.filter { it.id !in foundIds }
        if (additions.isNotEmpty()) {
            val file = chunks.lastOrNull()?.file ?: "catalog-c0.json"
            val target = loaded[file] ?: mutableListOf()
            target.addAll(additions)
            val signature = signatureOf(target)
            val meta = CatalogChunkMeta(file, signature, target.size)
            write(file, target)
            if (chunks.isEmpty()) chunks.add(meta) else chunks[chunks.lastIndex] = meta
            changed = true
        }
        if (changed) {
            write("catalog-index.json", index.copy(revision = revision, chunks = chunks, count = chunks.sumOf { it.count }))
        }
        return changed
    }

    fun loadCatalog(): List<CatalogRow> {
        val index = catalogIndex()
        if (index.chunks.isEmpty()) return emptyList()
        val rows = ArrayList<CatalogRow>(index.count)
        index.chunks.forEach { meta ->
            readType<List<CatalogRow>>(meta.file, chunkType)?.let { rows.addAll(it) }
        }
        return rows
    }

    fun searchCatalog(query: String): List<SearchItem> {
        val needle = query.trim().lowercase()
        if (needle.isEmpty()) return emptyList()
        return loadCatalog()
            .filter { row -> rowMatches(row, needle) }
            .map { it.toSearchItem() }
    }

    fun saveItems(key: String, items: List<ItemCard>) = write("items-${safe(key)}.json", items)

    fun loadItems(key: String): List<ItemCard>? {
        val type = object : TypeToken<List<ItemCard>>() {}.type
        return readType("items-${safe(key)}.json", type)
    }

    fun saveSearchHits(query: String, items: List<SearchItem>) = write("search-${safe(query)}.json", items)

    fun loadSearchHits(query: String): List<SearchItem> {
        val type = object : TypeToken<List<SearchItem>>() {}.type
        return readType("search-${safe(query)}.json", type) ?: emptyList()
    }

    fun saveItem(detail: ItemDetail) = write("item-${detail.id}.json", detail)

    fun loadItem(id: Long): ItemDetail? = read("item-${id}.json", ItemDetail::class.java)

    fun saveOrders(email: String, orders: List<OrderSummary>) = write("orders-${safe(email)}.json", orders)

    fun loadOrders(email: String): List<OrderSummary>? {
        val type = object : TypeToken<List<OrderSummary>>() {}.type
        return readType("orders-${safe(email)}.json", type)
    }

    fun saveOrder(email: String, order: OrderDetail) = write("order-${safe(email)}-${order.id}.json", order)

    fun loadOrder(email: String, id: Long): OrderDetail? =
        read("order-${safe(email)}-${id}.json", OrderDetail::class.java)

    fun saveProfile(user: UserAccount) = write("profile.json", user)

    fun loadProfile(): UserAccount? = read("profile.json", UserAccount::class.java)

    fun clearUser(email: String) {
        dir.listFiles()?.filter { file ->
            file.name.startsWith("orders-${safe(email)}") || file.name.startsWith("order-${safe(email)}")
        }?.forEach { it.delete() }
        File(dir, "profile.json").delete()
    }

    private fun write(name: String, value: Any) {
        runCatching {
            val target = File(dir, name)
            val temp = File(dir, "$name.tmp")
            temp.writeText(gson.toJson(value))
            if (!temp.renameTo(target)) {
                target.delete()
                temp.renameTo(target)
            }
        }
    }

    private fun <T> read(name: String, clazz: Class<T>): T? {
        val file = File(dir, name)
        if (!file.exists()) return null
        return runCatching { gson.fromJson(file.readText(), clazz) }.getOrNull()
    }

    private fun <T> readType(name: String, type: java.lang.reflect.Type): T? {
        if (name.isEmpty()) return null
        val file = File(dir, name)
        if (!file.exists()) return null
        return runCatching { gson.fromJson<T>(file.readText(), type) }.getOrNull()
    }

    private fun safe(value: String): String =
        value.lowercase().replace(Regex("[^a-z0-9._-]"), "_").ifBlank { "guest" }

    companion object {
        private const val CHUNK_SIZE = 200

        fun rowSignature(row: CatalogRow): String = listOf(
            row.id, row.name, row.displayName, row.slug, row.posItemId,
            row.sellingPrice, row.discountPrice, row.stock, row.category,
            row.categorySlug, row.imageUrl.orEmpty(), row.barcodes, row.stockStatus,
        ).joinToString("\u001f")

        private fun signatureOf(rows: List<CatalogRow>): String {
            val digest = MessageDigest.getInstance("SHA-256")
            rows.forEach { row ->
                digest.update(rowSignature(row).toByteArray(Charsets.UTF_8))
                digest.update(0x1e.toByte())
            }
            return digest.digest().joinToString("") { "%02x".format(it) }
        }

        fun rowMatches(row: CatalogRow, needle: String): Boolean =
            row.name.lowercase().contains(needle) ||
                row.displayName.lowercase().contains(needle) ||
                row.posItemId.lowercase().contains(needle) ||
                row.barcodes.lowercase().contains(needle) ||
                row.category.lowercase().contains(needle)
    }
}
