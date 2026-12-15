
<div id="item-share-bar" class="checkout-hide-phone fixed inset-x-3 bottom-24 sm:inset-x-auto sm:left-1/2 sm:-translate-x-1/2 z-[60] hidden">
    <div class="bg-slate-900 text-white rounded-2xl shadow-2xl px-3 py-3 flex flex-wrap items-center gap-2">
        <span id="item-share-count" class="text-sm font-medium px-1" data-template="<?php echo e(__('messages.selected_to_share', ['count' => ':count'])); ?>"><?php echo e(__('messages.selected_to_share', ['count' => 0])); ?></span>
        <button type="button" onclick="window.shareSelectedItems('chat')" class="px-3 py-2 text-xs font-semibold rounded-xl bg-emerald-500 hover:bg-emerald-600"><?php echo e(__('messages.whatsapp_chat')); ?></button>
        <button type="button" onclick="window.shareSelectedItems('status')" class="px-3 py-2 text-xs font-semibold rounded-xl bg-white text-slate-900 hover:bg-gray-100"><?php echo e(__('messages.whatsapp_status')); ?></button>
        <button type="button" onclick="window.clearItemShare()" class="px-3 py-2 text-xs font-medium text-gray-300 hover:text-white"><?php echo e(__('messages.clear_these')); ?></button>
        <p id="item-share-note" class="hidden basis-full text-[11px] text-amber-200 px-1"></p>
    </div>
</div>
<style>
    .item-share-toggle[aria-pressed="true"] .item-share-mark {
        background: #10b981;
        border-color: #10b981;
    }
    .item-share-toggle[aria-pressed="true"] .item-share-mark::after {
        content: "";
        position: absolute;
        left: 4px;
        top: 1px;
        width: 5px;
        height: 9px;
        border: solid white;
        border-width: 0 2px 2px 0;
        transform: rotate(45deg);
    }
</style>
<script>
    window.itemSharePicks = window.itemSharePicks || new Map();
    window.itemShareStatusNote = <?php echo json_encode(__('messages.whatsapp_status_needs_phone'), 15, 512) ?>;

    window.itemShareText = function (items) {
        return items.map(function (item) {
            var lines = [item.name, 'Price: ' + item.price];
            if (item.description) lines.push(item.description);
            if (item.url) lines.push(item.url);
            return lines.join('\n');
        }).join('\n\n');
    };

    function wrapShareLine(ctx, text, maxWidth) {
        var words = String(text || '').split(/\s+/).filter(Boolean);
        var lines = [];
        var current = '';
        words.forEach(function (word) {
            var next = current ? current + ' ' + word : word;
            if (ctx.measureText(next).width <= maxWidth) {
                current = next;
                return;
            }
            if (current) lines.push(current);
            current = word;
        });
        if (current) lines.push(current);
        return lines;
    }

    /**
     * WhatsApp stamps one caption onto every photo in a multi-image share.
     * Draw this item's own name, price, and description under its photo so
     * the other selected items never appear on it.
     */
    window.captionShareImage = function (item, blob) {
        return new Promise(function (resolve) {
            var url = URL.createObjectURL(blob);
            var img = new Image();
            img.onload = function () {
                var maxEdge = 1280;
                var scale = Math.min(1, maxEdge / Math.max(img.naturalWidth || img.width, img.naturalHeight || img.height, 1));
                var w = Math.max(1, Math.round((img.naturalWidth || img.width) * scale));
                var h = Math.max(1, Math.round((img.naturalHeight || img.height) * scale));
                var nameSize = Math.max(22, Math.round(w / 22));
                var bodySize = Math.max(18, Math.round(nameSize * 0.72));
                var pad = Math.round(nameSize * 0.7);
                var maxWidth = w - pad * 2;
                var canvas = document.createElement('canvas');
                var ctx = canvas.getContext('2d');
                if (!ctx) {
                    URL.revokeObjectURL(url);
                    resolve(null);
                    return;
                }
                ctx.font = '700 ' + nameSize + 'px sans-serif';
                var nameLines = wrapShareLine(ctx, item.name, maxWidth).slice(0, 2);
                ctx.font = '700 ' + bodySize + 'px sans-serif';
                var priceLines = wrapShareLine(ctx, item.price, maxWidth).slice(0, 1);
                ctx.font = '400 ' + bodySize + 'px sans-serif';
                var detailLines = [];
                if (item.description) detailLines = detailLines.concat(wrapShareLine(ctx, item.description, maxWidth));
                if (item.url) detailLines = detailLines.concat(wrapShareLine(ctx, item.url, maxWidth));
                detailLines = detailLines.slice(0, 3);
                var rows = []
                    .concat(nameLines.map(function (text) { return { text: text, font: '700 ' + nameSize + 'px sans-serif', color: '#ffffff', gap: Math.round(nameSize * 1.25) }; }))
                    .concat(priceLines.map(function (text) { return { text: text, font: '700 ' + bodySize + 'px sans-serif', color: '#6ee7b7', gap: Math.round(bodySize * 1.35) }; }))
                    .concat(detailLines.map(function (text) { return { text: text, font: '400 ' + bodySize + 'px sans-serif', color: '#e2e8f0', gap: Math.round(bodySize * 1.3) }; }));
                var band = pad;
                rows.forEach(function (row) { band += row.gap; });
                band += pad;
                canvas.width = w;
                canvas.height = h + band;
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, w, h);
                ctx.drawImage(img, 0, 0, w, h);
                ctx.fillStyle = '#0f172a';
                ctx.fillRect(0, h, w, band);
                var y = h + pad;
                rows.forEach(function (row) {
                    ctx.font = row.font;
                    ctx.fillStyle = row.color;
                    ctx.textBaseline = 'top';
                    ctx.fillText(row.text, pad, y);
                    y += row.gap;
                });
                canvas.toBlob(function (out) {
                    URL.revokeObjectURL(url);
                    resolve(out || null);
                }, 'image/jpeg', 0.9);
            };
            img.onerror = function () {
                URL.revokeObjectURL(url);
                resolve(null);
            };
            img.src = url;
        });
    };

    window.shareItemsToWhatsApp = async function (items, mode) {
        items = (items || []).filter(function (item) { return item && item.name; });
        if (!items.length) return;
        var text = 'M-DELIGHT\n\n' + window.itemShareText(items);
        var note = document.getElementById('item-share-note');
        if (note) {
            note.textContent = '';
            note.classList.add('hidden');
        }

        if (mode === 'status' && navigator.share) {
            var several = items.length > 1;
            var files = [];
            for (var i = 0; i < items.length && files.length < 10; i++) {
                if (!items[i].image) continue;
                try {
                    var response = await fetch(items[i].image, { credentials: 'same-origin' });
                    if (!response.ok) continue;
                    var blob = await response.blob();
                    if (!blob.type || blob.type.indexOf('image/') !== 0) continue;
                    if (several) {
                        var stamped = await window.captionShareImage(items[i], blob);
                        if (!stamped) continue;
                        blob = stamped;
                    }
                    var ext = several ? 'jpg' : (blob.type.split('/')[1] || 'jpg').replace('jpeg', 'jpg');
                    files.push(new File([blob], 'item-' + (files.length + 1) + '.' + ext, { type: blob.type || 'image/jpeg' }));
                } catch (e) {}
            }
            // WhatsApp copies one caption onto every photo. Once each photo
            // carries its own details, leave that shared caption off.
            var payload = { title: 'M-DELIGHT' };
            if (!several || !files.length) payload.text = text;
            if (files.length && navigator.canShare && navigator.canShare({ files: files })) {
                payload.files = files;
            }
            try {
                await navigator.share(payload);
                return;
            } catch (e) {
                if (e && e.name === 'AbortError') return;
            }
        }

        if (mode === 'status') {
            try { await navigator.clipboard.writeText(text); } catch (e) {}
            if (note) {
                note.textContent = window.itemShareStatusNote;
                note.classList.remove('hidden');
                var bar = document.getElementById('item-share-bar');
                if (bar) bar.classList.remove('hidden');
            }
            return;
        }

        window.open('https://wa.me/?text=' + encodeURIComponent(text), '_blank', 'noopener');
    };

    window.paintItemShare = function (id, on) {
        document.querySelectorAll('.item-share-toggle').forEach(function (el) {
            var data = {};
            try { data = JSON.parse(el.getAttribute('data-share') || '{}'); } catch (e) { return; }
            if (Number(data.id) !== Number(id)) return;
            el.setAttribute('aria-pressed', on ? 'true' : 'false');
            var card = el.closest('.product-card');
            if (card) {
                card.classList.toggle('ring-2', on);
                card.classList.toggle('ring-emerald-500', on);
            }
        });
    };

    window.renderItemShareBar = function () {
        var bar = document.getElementById('item-share-bar');
        var count = document.getElementById('item-share-count');
        if (!bar || !count) return;
        var total = window.itemSharePicks.size;
        var template = count.getAttribute('data-template') || ':count';
        count.textContent = template.replace(':count', String(total));
        bar.classList.toggle('hidden', total === 0);
    };

    window.toggleItemShare = function (el) {
        var data = JSON.parse(el.getAttribute('data-share') || '{}');
        if (!data.id) return;
        if (window.itemSharePicks.has(data.id)) {
            window.itemSharePicks.delete(data.id);
            window.paintItemShare(data.id, false);
        } else {
            window.itemSharePicks.set(data.id, data);
            window.paintItemShare(data.id, true);
        }
        window.renderItemShareBar();
    };

    window.clearItemShare = function () {
        window.itemSharePicks.forEach(function (_, id) { window.paintItemShare(id, false); });
        window.itemSharePicks.clear();
        window.renderItemShareBar();
    };

    window.shareSelectedItems = function (mode) {
        window.shareItemsToWhatsApp(Array.from(window.itemSharePicks.values()), mode);
    };

    window.shareCheckedAdminItems = function (mode) {
        var seen = {};
        var items = [];
        document.querySelectorAll('.item-checkbox:checked').forEach(function (el) {
            var raw = el.getAttribute('data-share');
            if (!raw) return;
            var data = JSON.parse(raw);
            if (!data.id || seen[data.id]) return;
            seen[data.id] = true;
            items.push(data);
        });
        window.shareItemsToWhatsApp(items, mode);
    };

    window.togglePageShare = function (button) {
        var scope = document.querySelector('[data-share-scope="shop"]');
        if (!scope) return;
        var toggles = scope.querySelectorAll('.item-share-toggle');
        var allOn = toggles.length > 0;
        toggles.forEach(function (el) {
            var data = JSON.parse(el.getAttribute('data-share') || '{}');
            if (!data.id || !window.itemSharePicks.has(data.id)) allOn = false;
        });
        toggles.forEach(function (el) {
            var data = JSON.parse(el.getAttribute('data-share') || '{}');
            if (!data.id) return;
            if (allOn) {
                window.itemSharePicks.delete(data.id);
                window.paintItemShare(data.id, false);
            } else {
                window.itemSharePicks.set(data.id, data);
                window.paintItemShare(data.id, true);
            }
        });
        if (button) button.textContent = allOn ? <?php echo json_encode(__('messages.select_these'), 15, 512) ?> : <?php echo json_encode(__('messages.clear_these'), 15, 512) ?>;
        window.renderItemShareBar();
    };
</script>
<?php /**PATH C:\Users\Smk\Desktop\supermarket\resources\views/components/item-whatsapp-share.blade.php ENDPATH**/ ?>