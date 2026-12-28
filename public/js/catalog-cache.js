/*
 * Saves a compact copy of the shop catalogue in IndexedDB and answers
 * search from that copy. Cart adds that cannot reach the server are kept
 * in localStorage and sent again with the same id, so a slow connection
 * does not add the item twice.
 *
 * Row layout from /api/catalog/snapshot:
 *   0 id, 1 name, 2 display, 3 slug, 4 pos id, 5 price, 6 discount,
 *   7 stock, 8 category, 9 category slug, 10 image, 11 barcodes, 12 status
 */
(function () {
    var cfg = window.MDELIGHT_CATALOG || {};
    var DB_NAME = 'mdelight-catalog';
    var QUEUE_KEY = 'mdelight-pending-cart';
    var items = [];
    var byId = new Map();
    var byPos = new Map();
    var byBarcode = new Map();
    var rawById = new Map();
    var complete = false;
    var syncing = false;
    var flushing = null;

    function openDb() {
        return new Promise(function (resolve, reject) {
            if (!window.indexedDB) {
                reject(new Error('no indexedDB'));
                return;
            }
            var req = indexedDB.open(DB_NAME, 1);
            req.onupgradeneeded = function () {
                var db = req.result;
                if (!db.objectStoreNames.contains('pages')) db.createObjectStore('pages');
                if (!db.objectStoreNames.contains('meta')) db.createObjectStore('meta');
            };
            req.onsuccess = function () { resolve(req.result); };
            req.onerror = function () { reject(req.error); };
        });
    }

    function idb(store, mode, run) {
        return openDb().then(function (db) {
            return new Promise(function (resolve, reject) {
                var tx = db.transaction(store, mode);
                var result = run(tx.objectStore(store));
                tx.oncomplete = function () { resolve(result); };
                tx.onerror = function () { reject(tx.error); };
            });
        });
    }

    function readMeta() {
        return idb('meta', 'readonly', function (store) {
            var req = store.get('current');
            req.onsuccess = function () { readMeta.value = req.result || null; };
        }).then(function () { return readMeta.value || null; }).catch(function () { return null; });
    }

    function writeMeta(meta) {
        return idb('meta', 'readwrite', function (store) { store.put(meta, 'current'); }).catch(function () {});
    }

    function readPage(revision, page) {
        return idb('pages', 'readonly', function (store) {
            var req = store.get(revision + ':' + page);
            req.onsuccess = function () { readPage.value = req.result || null; };
        }).then(function () { return readPage.value || null; }).catch(function () { return null; });
    }

    function writePage(revision, page, rows) {
        return idb('pages', 'readwrite', function (store) {
            store.put(rows, revision + ':' + page);
        }).catch(function () {});
    }

    function clearPages() {
        return idb('pages', 'readwrite', function (store) { store.clear(); }).catch(function () {});
    }

    function persistAll(revision, head) {
        var all = [];
        rawById.forEach(function (row) { all.push(row); });
        all.sort(function (a, b) { return (a[0] || 0) - (b[0] || 0); });
        var chunk = (head && head.chunk) || 2000;
        var pages = Math.max(1, Math.ceil(all.length / chunk));
        var writes = [];
        for (var p = 1; p <= pages; p++) {
            writes.push(writePage(revision, p, all.slice((p - 1) * chunk, p * chunk)));
        }
        return Promise.all(writes).then(function () {
            return writeMeta({
                revision: revision,
                pages: pages,
                count: all.length,
                latest_update: head ? (head.latest_update || null) : null,
                barcode_max: head ? (head.barcode_max || 0) : 0,
                complete: true,
                savedAt: Date.now()
            });
        });
    }

    function collapse(text) {
        return String(text || '').toLowerCase().replace(/\s+/g, ' ').trim();
    }

    function parentPos(item) {
        var pos = String(item.pos || '');
        var at = pos.indexOf('@');
        return at === -1 ? pos : pos.slice(0, at);
    }

    function toItem(row) {
        var barcodes = row[11] ? String(row[11]).split('|').filter(Boolean) : [];
        return {
            id: row[0],
            name: row[1] || '',
            display: row[2] || '',
            slug: row[3] || '',
            pos: String(row[4] || ''),
            price: Number(row[5] || 0),
            discount: row[6] === null || row[6] === '' ? null : Number(row[6]),
            stock: Number(row[7] || 0),
            category: row[8] || '',
            categorySlug: row[9] || '',
            image: row[10] || '',
            barcodes: barcodes,
            status: row[12] || (Number(row[7] || 0) > 0 ? 'in_stock' : 'out_of_stock'),
            haystack: collapse(row[1] + ' ' + (row[2] || '') + ' ' + (row[4] || '') + ' ' + (row[8] || '') + ' ' + (row[11] || ''))
        };
    }

    function indexItem(item) {
        byId.set(item.id, item);
        if (item.pos) byPos.set(item.pos, item);
        item.barcodes.forEach(function (code) { byBarcode.set(String(code).toLowerCase(), item); });
    }

    function unindexItem(item) {
        if (!item) return;
        byId.delete(item.id);
        if (item.pos && byPos.get(item.pos) === item) byPos.delete(item.pos);
        item.barcodes.forEach(function (code) {
            var key = String(code).toLowerCase();
            if (byBarcode.get(key) === item) byBarcode.delete(key);
        });
    }

    function adopt(rows, replace) {
        rows.forEach(function (row) {
            if (!row || row[0] === undefined || row[0] === null) return;
            var id = row[0];
            var existing = byId.get(id);
            if (existing && !replace) return;
            if (existing) {
                unindexItem(existing);
                var idx = items.indexOf(existing);
                if (idx !== -1) items.splice(idx, 1);
            }
            var item = toItem(row);
            rawById.set(id, row);
            items.push(item);
            indexItem(item);
        });
    }

    function removeIds(ids) {
        (ids || []).forEach(function (id) {
            var item = byId.get(id);
            if (!item) return;
            unindexItem(item);
            rawById.delete(id);
            var idx = items.indexOf(item);
            if (idx !== -1) items.splice(idx, 1);
        });
    }

    function resetMemory() {
        items = [];
        byId = new Map();
        byPos = new Map();
        byBarcode = new Map();
        rawById = new Map();
        complete = false;
    }

    function asLive(item) {
        return {
            id: item.id,
            name: item.name,
            display_name: item.display || item.name,
            slug: item.slug,
            selling_price: item.discount || item.price,
            compare_at_price: item.discount ? item.price : null,
            discount_price: item.discount,
            image_url: item.image || null,
            stock: item.stock,
            quantity: item.stock,
            stock_status: item.status,
            category: item.category,
            is_variation: false,
            is_bulky: false,
            parent: null,
            variations: [],
            barcodes: item.barcodes
        };
    }

    function asPrice(item) {
        return {
            id: item.id,
            name: item.name,
            display_name: item.display || item.name,
            slug: item.slug,
            selling_price: item.price,
            discount_price: item.discount,
            image_url: item.image || null,
            stock: item.stock,
            quantity: item.stock,
            stock_status: item.status,
            category: item.category,
            barcodes: item.barcodes
        };
    }

    function search(query, mode, category, limit, shape) {
        var q = collapse(query);
        var cap = limit || 80;
        var map = shape === 'price' ? asPrice : asLive;
        var exact = false;
        var found = [];

        if (mode === 'barcode') {
            var barcode = byBarcode.get(String(query || '').trim().toLowerCase());
            exact = !!barcode;
            found = barcode ? [barcode] : [];
        } else if (mode === 'id') {
            var rawId = String(query || '').trim().toLowerCase();
            var byNumber = byPos.get(rawId) || byId.get(Number(rawId)) || null;
            exact = !!byNumber;
            found = byNumber ? [byNumber] : [];
        } else if (q.length) {
            var seen = {};
            for (var i = 0; i < items.length; i++) {
                if (items[i].haystack.indexOf(q) === -1) continue;
                var shown = items[i];
                if (String(shown.pos || '').indexOf('@') !== -1) {
                    var parent = byPos.get(parentPos(shown));
                    if (parent) shown = parent;
                }
                if (seen[shown.id]) continue;
                seen[shown.id] = true;
                found.push(shown);
            }
            found.sort(function (a, b) {
                var aCat = category && a.categorySlug === category ? 0 : 1;
                var bCat = category && b.categorySlug === category ? 0 : 1;
                if (aCat !== bCat) return aCat - bCat;
                var aImg = a.image ? 0 : 1;
                var bImg = b.image ? 0 : 1;
                if (aImg !== bImg) return aImg - bImg;
                return a.name.localeCompare(b.name);
            });
        }

        return {
            items: found.slice(0, cap).map(map),
            total: found.length,
            exact: exact
        };
    }

    async function fetchJson(url) {
        var response = await fetch(url, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
        if (!response.ok) throw new Error('catalog ' + response.status);
        return response.json();
    }

    async function loadSaved(revision, pages) {
        resetMemory();
        for (var page = 1; page <= pages; page++) {
            var rows = await readPage(revision, page);
            if (!rows) return false;
            adopt(rows, false);
        }
        complete = true;
        return true;
    }

    async function fullSync(head) {
        resetMemory();
        await clearPages();
        await writeMeta({
            revision: head.revision,
            pages: head.pages,
            count: head.count,
            latest_update: head.latest_update || null,
            barcode_max: head.barcode_max || 0,
            complete: false,
            savedAt: Date.now()
        });
        for (var page = 1; page <= head.pages; page++) {
            var cached = await readPage(head.revision, page);
            var rows = cached;
            if (!rows) {
                var payload = await fetchJson(cfg.snapshotUrl + '?page=' + page);
                if (payload.revision !== head.revision) {
                    head = payload;
                    page = 0;
                    resetMemory();
                    await clearPages();
                    continue;
                }
                rows = payload.items || [];
                await writePage(head.revision, page, rows);
            }
            adopt(rows, true);
            complete = page === head.pages;
        }
        await writeMeta({
            revision: head.revision,
            pages: head.pages,
            count: head.count,
            latest_update: head.latest_update || null,
            barcode_max: head.barcode_max || 0,
            complete: true,
            savedAt: Date.now()
        });
        complete = true;
        return true;
    }

    async function deltaSync(saved, head) {
        if (!saved || !saved.complete || !saved.latest_update) return false;
        if (!byId.size) {
            var loaded = await loadSaved(saved.revision, saved.pages);
            if (!loaded) return false;
        }
        var url = cfg.snapshotUrl + '?since=' + encodeURIComponent(saved.latest_update)
            + '&since_barcode=' + encodeURIComponent(saved.barcode_max || 0);
        var payload = await fetchJson(url);
        if (!payload || payload.mode !== 'delta' || payload.full) return false;
        if (payload.revision !== head.revision) {
            // Snapshot moved while we were fetching; retry next sync.
            return false;
        }
        if (Array.isArray(payload.items) && payload.items.length) adopt(payload.items, true);
        if (Array.isArray(payload.removed) && payload.removed.length) removeIds(payload.removed);
        // If counts drift (e.g. hard-deleted rows), fall back to a full sync.
        if (typeof head.count === 'number' && head.count !== byId.size) return false;
        complete = true;
        await clearPages();
        await persistAll(head.revision, head);
        return true;
    }

    async function sync() {
        if (syncing || !cfg.snapshotUrl) return;
        syncing = true;
        try {
            var saved = await readMeta();
            var head;
            try {
                head = await fetchJson(cfg.snapshotUrl);
            } catch (e) {
                if (saved && saved.revision && !byId.size) await loadSaved(saved.revision, saved.pages);
                return;
            }

            if (saved && saved.revision === head.revision && saved.complete) {
                if (!byId.size) await loadSaved(saved.revision, head.pages);
                complete = true;
                return;
            }

            if (saved && saved.complete && saved.latest_update) {
                try {
                    var ok = await deltaSync(saved, head);
                    if (ok) return;
                } catch (e) {
                    // Fall back to a full sync below.
                }
            }

            await fullSync(head);
        } catch (e) {
            // Keep whatever local data is already loaded.
            if (byId.size) complete = true;
        } finally {
            syncing = false;
        }
    }

    function readQueue() {
        try { return JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]'); }
        catch (e) { return []; }
    }

    function writeQueue(list) {
        localStorage.setItem(QUEUE_KEY, JSON.stringify(list));
        paintNote();
    }

    function pendingCount() {
        return readQueue().reduce(function (sum, row) { return sum + Number(row.quantity || 0); }, 0);
    }

    function paintNote() {
        var el = document.getElementById('local-cart-note');
        if (!el) return;
        var n = pendingCount();
        if (!n) {
            el.hidden = true;
            el.textContent = '';
            return;
        }
        el.hidden = false;
        el.textContent = String(cfg.pendingMessage || '').replace(':count', String(n));
    }

    function remember(payload) {
        var list = readQueue().filter(function (row) { return row.client_add_id !== payload.client_add_id; });
        list.push(payload);
        writeQueue(list);
        window.dispatchEvent(new CustomEvent('cart-updated', { detail: { bump: Number(payload.quantity || 0) } }));
    }

    async function token() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.content : '';
    }

    async function postCart(payload) {
        var ctrl = new AbortController();
        var timer = setTimeout(function () { ctrl.abort(); }, 15000);
        try {
            var tok = await token();
            var send = function (csrf) {
                return fetch(cfg.cartAddUrl, {
                    method: 'POST',
                    signal: ctrl.signal,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    },
                    body: JSON.stringify(payload)
                });
            };
            var response = await send(tok);
            if (response.status === 419 && cfg.csrfUrl) {
                var fresh = await fetch(cfg.csrfUrl, { headers: { 'Accept': 'application/json' } });
                var body = await fresh.json();
                if (body.token) {
                    var meta = document.querySelector('meta[name="csrf-token"]');
                    if (meta) meta.content = body.token;
                    response = await send(body.token);
                }
            }
            return response;
        } finally {
            clearTimeout(timer);
        }
    }

    async function deliver(payload) {
        var response = await postCart(payload);
        var data = await response.json().catch(function () { return {}; });
        if (response.ok && data.success) {
            return { ok: true, queued: false, message: data.message || 'Added to cart.', cart_count: data.cart_count };
        }
        if (response.status >= 400 && response.status < 500) {
            return { ok: false, queued: false, message: data.message || 'Could not add that item.' };
        }
        throw new Error('cart');
    }

    async function add(itemId, quantity) {
        var payload = {
            item_id: parseInt(itemId, 10),
            quantity: parseInt(quantity, 10) || 1,
            client_add_id: (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : ('c' + Date.now() + Math.random().toString(16).slice(2))
        };
        try {
            return await deliver(payload);
        } catch (e) {
            remember(payload);
            return { ok: true, queued: true, message: cfg.savedMessage || 'Saved on this phone.', cart_count: null };
        }
    }

    function flush() {
        if (flushing) return flushing;
        flushing = (async function () {
            var list = readQueue();
            for (var i = 0; i < list.length; i++) {
                var payload = list[i];
                try {
                    var result = await deliver(payload);
                    list = readQueue().filter(function (row) { return row.client_add_id !== payload.client_add_id; });
                    writeQueue(list);
                    if (!result.ok && result.message && window.showToast) showToast(result.message, 'error');
                    if (typeof result.cart_count === 'number') {
                        window.dispatchEvent(new CustomEvent('cart-updated', { detail: { count: result.cart_count } }));
                    }
                } catch (e) {
                    break;
                }
            }
        })().finally(function () { flushing = null; paintNote(); });
        return flushing;
    }

    window.catalogCache = {
        count: function () { return items.length; },
        isComplete: function () { return complete; },
        search: search,
        add: add,
        flush: flush,
        pendingCount: pendingCount,
        sync: sync
    };

    document.addEventListener('DOMContentLoaded', function () {
        paintNote();
        sync();
        if (pendingCount()) flush();
        setInterval(function () {
            if (document.visibilityState === 'visible') sync();
        }, 60000);
    });
    window.addEventListener('online', function () {
        sync();
        flush();
    });
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') sync();
    });
})();
