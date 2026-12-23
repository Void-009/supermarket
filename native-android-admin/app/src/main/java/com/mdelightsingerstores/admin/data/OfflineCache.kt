package com.mdelightsingerstores.admin.data

import android.content.Context
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import java.io.File

class OfflineCache(context: Context, private val gson: Gson) {
    private val dir = File(context.applicationContext.filesDir, "offline").apply { mkdirs() }

    fun saveHome(home: HomeResponse) = write("home.json", home)

    fun loadHome(): HomeResponse? = read("home.json", HomeResponse::class.java)

    fun saveCatalog(revision: String, rows: List<CatalogRow>) {
        write("catalog-revision.json", mapOf("revision" to revision))
        write("catalog.json", rows)
    }

    fun catalogRevision(): String? {
        val type = object : TypeToken<Map<String, String>>() {}.type
        return readType<Map<String, String>>("catalog-revision.json", type)?.get("revision")
    }

    fun loadCatalog(): List<CatalogRow> {
        val type = object : TypeToken<List<CatalogRow>>() {}.type
        return readType("catalog.json", type) ?: emptyList()
    }

    fun searchCatalog(query: String): List<SearchItem> {
        val needle = query.trim().lowercase()
        if (needle.isEmpty()) return emptyList()
        return loadCatalog()
            .filter { row ->
                row.name.lowercase().contains(needle) ||
                    row.displayName.lowercase().contains(needle) ||
                    row.posItemId.lowercase().contains(needle) ||
                    row.barcodes.lowercase().contains(needle) ||
                    row.category.lowercase().contains(needle)
            }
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
        runCatching { File(dir, name).writeText(gson.toJson(value)) }
    }

    private fun <T> read(name: String, clazz: Class<T>): T? {
        val file = File(dir, name)
        if (!file.exists()) return null
        return runCatching { gson.fromJson(file.readText(), clazz) }.getOrNull()
    }

    private fun <T> readType(name: String, type: java.lang.reflect.Type): T? {
        val file = File(dir, name)
        if (!file.exists()) return null
        return runCatching { gson.fromJson<T>(file.readText(), type) }.getOrNull()
    }

    private fun safe(value: String): String =
        value.lowercase().replace(Regex("[^a-z0-9._-]"), "_").ifBlank { "guest" }
}
