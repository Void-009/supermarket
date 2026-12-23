package com.mdelightsingerstores.admin.data

import com.google.gson.JsonArray
import com.google.gson.JsonElement
import com.google.gson.JsonObject

fun JsonObject.str(key: String): String {
    val value = get(key) ?: return ""
    if (value.isJsonNull) return ""
    return if (value.isJsonPrimitive) value.asString else value.toString()
}

fun JsonObject.num(key: String): Double {
    val value = get(key) ?: return 0.0
    if (value.isJsonNull || !value.isJsonPrimitive) return 0.0
    return runCatching { value.asDouble }.getOrDefault(0.0)
}

fun JsonObject.long(key: String): Long = num(key).toLong()

fun JsonObject.int(key: String): Int = num(key).toInt()

fun JsonObject.bool(key: String): Boolean {
    val value = get(key) ?: return false
    if (value.isJsonNull || !value.isJsonPrimitive) return false
    val primitive = value.asJsonPrimitive
    return when {
        primitive.isBoolean -> primitive.asBoolean
        primitive.isNumber -> primitive.asInt != 0
        else -> primitive.asString.equals("true", true) || primitive.asString == "1"
    }
}

fun JsonObject.obj(key: String): JsonObject? {
    val value = get(key) ?: return null
    return if (value.isJsonObject) value.asJsonObject else null
}

fun JsonObject.arr(key: String): List<JsonObject> {
    val value = get(key) ?: return emptyList()
    if (!value.isJsonArray) return emptyList()
    return value.asJsonArray.mapNotNull { element ->
        if (element.isJsonObject) element.asJsonObject else null
    }
}

fun JsonObject.page(): Int = obj("pagination")?.int("current_page") ?: 1

fun JsonObject.lastPage(): Int = obj("pagination")?.int("last_page") ?: 1

fun JsonObject.totalCount(): Int = obj("pagination")?.int("total") ?: 0

fun JsonObject.strings(key: String): List<String> {
    val value = get(key) ?: return emptyList()
    if (!value.isJsonArray) return emptyList()
    return value.asJsonArray.mapNotNull { element ->
        if (element.isJsonNull) null else runCatching { element.asString }.getOrNull()
    }
}

fun JsonElement?.asObjectOrNull(): JsonObject? = if (this != null && isJsonObject) asJsonObject else null

fun JsonArray?.objects(): List<JsonObject> {
    if (this == null) return emptyList()
    return mapNotNull { if (it.isJsonObject) it.asJsonObject else null }
}
