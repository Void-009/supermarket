

<?php $__env->startSection('title', 'Orders'); ?>
<?php $__env->startSection('header', 'Orders'); ?>

<?php $__env->startSection('content'); ?>
<div x-data="bulkManager()">
    
    <div class="mb-6">
        <h2 class="text-xl sm:text-2xl font-bold text-gray-900" style="font-family:'Poppins',sans-serif;">Orders</h2>
        <p class="text-sm text-gray-500 mt-1">Manage customer orders.</p>
    </div>

    <?php echo $__env->make('components.admin-search-filter', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    
    <div class="flex flex-wrap gap-2 mb-6">
        <?php
            $tabs = [
                '' => 'All',
                'new' => 'New',
                'processing' => 'Processing',
                'paid' => 'Paid',
                'shipped' => 'Shipped',
                'delivered' => 'Delivered',
                'cancelled' => 'Cancelled',
            ];
        ?>
        <?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php
                $active = request('status') === $key;
                $count = $key === '' ? $totalAll : ($counts[$key] ?? 0);
            ?>
            <a href="<?php echo e(route('admin.orders.index', $key ? ['status' => $key] : [])); ?>"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-medium rounded-xl transition-colors <?php echo e($active ? 'bg-emerald-500 text-white shadow-sm' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50'); ?>">
                <?php echo e($label); ?>

                <span id="order-count-<?php echo e($key === '' ? 'all' : $key); ?>" class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 text-xs font-semibold rounded-full <?php echo e($active ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-500'); ?>"><?php echo e($count); ?></span>
            </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    
    <div x-show="selectedIds.length > 0" x-cloak x-transition
         class="mb-4 bg-emerald-50 border border-emerald-200 rounded-xl px-5 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="text-sm font-semibold text-emerald-700" x-text="selectedIds.length + ' order(s) selected'"></span>
            <button @click="selectedIds = []; allSelected = false" class="text-xs text-emerald-600 hover:text-emerald-800 underline font-medium">Deselect All</button>
        </div>
        <div class="flex items-center gap-2">
            <button @click="bulkAction('cancel')" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-amber-700 bg-amber-100 hover:bg-amber-200 rounded-lg transition-colors">
                <i data-lucide="x-circle" class="w-3.5 h-3.5"></i> Cancel Selected
            </button>
            <button @click="bulkAction('delete')" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-red-700 bg-red-100 hover:bg-red-200 rounded-lg transition-colors">
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Delete Selected
            </button>
        </div>
    </div>

    
    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <div id="orders-body">
            <?php echo $__env->make('admin.orders._rows', ['orders' => $orders], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>

        <?php if($orders->hasPages()): ?>
        <div class="border-t border-gray-100 px-6 py-4">
            <?php echo e($orders->links('components.pagination')); ?>

        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function bulkManager() {
    return {
        selectedIds: [],
        allSelected: false,
        csrfToken: document.querySelector('meta[name="csrf-token"]').content,

        toggleAll(e) {
            if (e.target.checked) {
                this.selectedIds = (window.__orderPageIds || <?php echo \Illuminate\Support\Js::from($orders->pluck('id')->toArray())->toHtml() ?>).slice();
                this.allSelected = true;
            } else {
                this.selectedIds = [];
                this.allSelected = false;
            }
        },

        syncAllSelected() {
            const ids = window.__orderPageIds || [];
            this.allSelected = ids.length > 0
                && ids.every((id) => this.selectedIds.map(Number).includes(Number(id)));
        },

        async bulkAction(action) {
            if (!confirm(action === 'delete' ? 'Delete selected orders? This cannot be undone.' : 'Cancel selected orders?')) return;
            try {
                const res = await fetch('<?php echo e(route("admin.orders.bulk")); ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ action, ids: this.selectedIds }),
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                } else {
                    alert(data.message || 'An error occurred.');
                }
            } catch (e) {
                alert('An error occurred. Please try again.');
            }
        },
    };
}
</script>

<script>
    // Keep the orders table live: listen on the admin.orders channel and also
    // poll, so new orders appear even when the websocket server or the queue
    // worker is unavailable.
    (function () {
        const endpoint = '<?php echo e(route('admin.orders.live')); ?>';
        const statusFilter = <?php echo json_encode((string) request('status', ''), 512) ?>;
        const searchFilter = <?php echo json_encode((string) request('search', ''), 512) ?>;
        const currentPage = <?php echo e((int) request('page', 1)); ?>;
        let latestId = <?php echo e((int) $latestId); ?>;
        let lastFingerprint = null;
        let initialized = false;
        let refreshing = false;

        let audioCtx = null;
        function playSound() {
            try {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return;
                if (!audioCtx) audioCtx = new Ctx();
                if (audioCtx.state === 'suspended') audioCtx.resume();
                const now = audioCtx.currentTime;
                [0, 0.18].forEach(function (offset, i) {
                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();
                    osc.type = 'sine';
                    osc.frequency.value = i === 0 ? 880 : 1320;
                    gain.gain.setValueAtTime(0.0001, now + offset);
                    gain.gain.exponentialRampToValueAtTime(0.35, now + offset + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.0001, now + offset + 0.16);
                    osc.connect(gain).connect(audioCtx.destination);
                    osc.start(now + offset);
                    osc.stop(now + offset + 0.18);
                });
            } catch (e) {}
        }

        function updateCounts(data) {
            const values = Object.assign({ all: data.total_all }, data.counts || {});
            Object.keys(values).forEach(function (key) {
                const el = document.getElementById('order-count-' + key);
                if (!el) return;
                const next = Number(values[key]).toLocaleString();
                if (el.textContent !== next) el.textContent = next;
            });
        }

        function refreshPageIds() {
            const ids = Array.from(
                document.querySelectorAll('#orders-body input.order-select')
            ).map(function (cb) { return parseInt(cb.value, 10); })
             .filter(function (id) { return !Number.isNaN(id); });
            window.__orderPageIds = Array.from(new Set(ids));
        }

        function fingerprint(data) {
            const counts = Object.keys(data.counts || {}).sort().map(function (key) {
                return key + ':' + data.counts[key];
            }).join(',');
            return [data.latest_id, data.total_all, counts, data.rows_version].join('|');
        }

        function renderRows(data) {
            const ordersPanel = document.getElementById('orders-body');
            if (!ordersPanel) return;

            const nextFingerprint = fingerprint(data);

            if (initialized && nextFingerprint === lastFingerprint) {
                refreshPageIds();
                return;
            }

            // Never wipe the table while someone is ticking rows.
            if (ordersPanel.querySelector('input.order-select:checked')) return;

            initialized = true;
            lastFingerprint = nextFingerprint;
            ordersPanel.innerHTML = data.rows_html || '';

            if (window.Alpine && typeof window.Alpine.initTree === 'function') {
                window.Alpine.initTree(ordersPanel);
            }
            if (typeof lucide !== 'undefined') lucide.createIcons();
            refreshPageIds();
        }

        function notify(order) {
            if (!order) return;
            if (typeof showToast === 'function') {
                showToast('New order #' + order.id + ' from ' + (order.customer_name || 'a customer'), 'success');
            }
            playSound();
        }

        async function refresh(notifyNew) {
            if (refreshing || document.hidden) return;
            refreshing = true;
            try {
                const params = new URLSearchParams();
                if (statusFilter) params.set('status', statusFilter);
                if (searchFilter) params.set('search', searchFilter);
                if (currentPage > 1) params.set('page', currentPage);

                const url = endpoint + (params.toString() ? '?' + params.toString() : '');
                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store',
                });
                if (!res.ok) return;
                const data = await res.json();

                updateCounts(data);
                renderRows(data);

                if (Number(data.latest_id) > latestId) {
                    latestId = Number(data.latest_id);
                    if (notifyNew) notify(data.latest_order);
                }
            } catch (e) {
                // Silent: polling will retry.
            } finally {
                refreshing = false;
            }
        }

        function hookEcho() {
            if (typeof window.Echo === 'undefined') {
                setTimeout(hookEcho, 500);
                return;
            }

            window.Echo.private('admin.orders').listen('.OrderCreated', function (e) {
                const order = e.order || e;
                const id = Number(order.id) || 0;
                if (id > latestId) {
                    latestId = id;
                    notify(order);
                }
                refresh(false);
            });
        }

        function start() {
            refreshPageIds();
            refresh(false);
            hookEcho();
            setInterval(function () { refresh(true); }, 5000);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', start);
        } else {
            start();
        }

        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) refresh(false);
        });
    })();

    document.addEventListener('DOMContentLoaded', function () {
        if (typeof lucide !== 'undefined') lucide.createIcons();
    });
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Smk\Desktop\supermarket\resources\views/admin/orders/index.blade.php ENDPATH**/ ?>