@extends('layouts.admin')

@section('title', 'Pack Stock Preview')
@section('header', 'Pack Stock Preview')

@section('content')
<div x-data="packStockPage(@js($enabled))" x-init="init()">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl sm:text-2xl font-bold text-gray-900" style="font-family:'Poppins',sans-serif;">Pack Stock Preview</h2>
            <p class="text-sm text-gray-500 mt-1">
                A variation can only be sold when its parent still has enough pieces for a full pack
                (<code class="bg-gray-100 px-1 rounded text-xs">parent quantity &divide; pack size</code>).
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.items.variations.manage') }}" class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 rounded-xl transition-colors shadow-sm">
                <i data-lucide="list" class="w-4 h-4"></i> Manage Variations
            </a>
            <a href="{{ route('admin.items.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 rounded-xl transition-colors shadow-sm">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Back to Items
            </a>
        </div>
    </div>

    {{-- Live / Preview Toggle --}}
    <div class="rounded-xl border p-5 mb-6 shadow-sm"
         :class="enabled ? 'bg-emerald-50 border-emerald-200' : 'bg-amber-50 border-amber-200'">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0"
                     :class="enabled ? 'bg-emerald-100' : 'bg-amber-100'">
                    <i data-lucide="package-check" class="w-5 h-5" :class="enabled ? 'text-emerald-600' : 'text-amber-600'"></i>
                </div>
                <div>
                    <p class="font-semibold" :class="enabled ? 'text-emerald-800' : 'text-amber-800'"
                       x-text="enabled ? 'Pack stock is LIVE' : 'Preview only — customers still see the old behaviour'"></p>
                    <p class="text-sm mt-1" :class="enabled ? 'text-emerald-700' : 'text-amber-700'">
                        <span x-show="!enabled">Review the rows below, fix wrong pack sizes, then enable when you are happy.</span>
                        <span x-show="enabled" x-cloak>Cartons and rolls now go out of stock when the parent cannot make a full pack. Orders are capped at the number of complete packs.</span>
                    </p>
                </div>
            </div>
            <button @click="toggleEnabled()" :disabled="toggling"
                    class="px-5 py-2.5 text-sm font-semibold text-white rounded-xl transition-colors shadow-sm disabled:opacity-50 disabled:cursor-not-allowed whitespace-nowrap"
                    :class="enabled ? 'bg-red-500 hover:bg-red-600' : 'bg-emerald-500 hover:bg-emerald-600'">
                <span x-show="!toggling" x-text="enabled ? 'Disable Pack Stock' : 'Enable Pack Stock'"></span>
                <span x-show="toggling" x-cloak>Working...</span>
            </button>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
            <p class="text-[11px] text-gray-500 font-medium">Variations</p>
            <p class="text-lg font-bold text-gray-900" x-text="stats.total">0</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
            <p class="text-[11px] text-blue-600 font-medium">Pack-tracked</p>
            <p class="text-lg font-bold text-blue-700" x-text="stats.pack_tracked">0</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
            <p class="text-[11px] text-red-600 font-medium">Newly out of stock</p>
            <p class="text-lg font-bold text-red-700" x-text="stats.newly_out">0</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
            <p class="text-[11px] text-amber-600 font-medium">Manual overrides</p>
            <p class="text-lg font-bold text-amber-700" x-text="stats.overrides">0</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
            <p class="text-[11px] text-purple-600 font-medium">Smaller units</p>
            <p class="text-lg font-bold text-purple-700" x-text="stats.smaller">0</p>
        </div>
    </div>

    {{-- Toolbar --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-3 sm:p-4 mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3">
            <div class="relative flex-1 max-w-full sm:max-w-md">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i data-lucide="search" class="w-4 h-4 text-gray-400"></i>
                </div>
                <input type="text" x-model="search" @input.debounce.300ms="applySearch()"
                       placeholder="Search child, parent or POS ID..."
                       class="w-full pl-10 pr-3 py-2 text-sm border border-gray-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none transition-colors bg-gray-50 focus:bg-white">
            </div>
            <select x-model="filter" @change="setFilter(filter)"
                    class="px-3 py-2 text-sm border border-gray-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none bg-white">
                <option value="all">All variations</option>
                <option value="newly_out">Newly out of stock</option>
                <option value="pack">Pack-tracked</option>
                <option value="smaller">Smaller units</option>
                <option value="overrides">With override</option>
            </select>
            <button @click="fetchData()" class="inline-flex items-center gap-2 px-3 sm:px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-xl transition-colors">
                <i data-lucide="refresh-cw" class="w-4 h-4"></i> Refresh
            </button>
        </div>
    </div>

    {{-- Loading --}}
    <template x-if="loading">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <i data-lucide="loader-2" class="w-8 h-8 text-amber-500 animate-spin mx-auto mb-3"></i>
            <p class="text-sm text-gray-500">Loading variations...</p>
        </div>
    </template>

    {{-- Empty --}}
    <template x-if="!loading && items.length === 0">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <i data-lucide="package-open" class="w-12 h-12 text-gray-300 mx-auto mb-3"></i>
            <p class="text-sm text-gray-500">No variation matches this filter.</p>
        </div>
    </template>

    <template x-if="!loading && items.length > 0">
        <div>
            {{-- Desktop Table --}}
            <div class="hidden lg:block bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs xl:text-sm min-w-[820px]">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-2 xl:px-3 py-2 text-left font-medium text-gray-500 text-[10px] xl:text-xs uppercase tracking-wider">Variation</th>
                                <th class="px-2 xl:px-3 py-2 text-left font-medium text-gray-500 text-[10px] xl:text-xs uppercase tracking-wider">Parent</th>
                                <th class="px-2 xl:px-3 py-2 text-center font-medium text-gray-500 text-[10px] xl:text-xs uppercase tracking-wider whitespace-nowrap">Parent qty</th>
                                <th class="px-2 xl:px-3 py-2 text-center font-medium text-gray-500 text-[10px] xl:text-xs uppercase tracking-wider whitespace-nowrap">POS pack</th>
                                <th class="px-2 xl:px-3 py-2 text-center font-medium text-gray-500 text-[10px] xl:text-xs uppercase tracking-wider whitespace-nowrap">Pack override</th>
                                <th class="px-2 xl:px-3 py-2 text-center font-medium text-gray-500 text-[10px] xl:text-xs uppercase tracking-wider whitespace-nowrap">Pack used</th>
                                <th class="px-2 xl:px-3 py-2 text-center font-medium text-gray-500 text-[10px] xl:text-xs uppercase tracking-wider whitespace-nowrap">Available</th>
                                <th class="px-2 xl:px-3 py-2 text-left font-medium text-gray-500 text-[10px] xl:text-xs uppercase tracking-wider whitespace-nowrap">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <template x-for="item in items" :key="item.id">
                                <tr :class="item.newly_out ? 'bg-red-50/50' : ''" class="hover:bg-gray-50/50 transition-colors">
                                    <td class="px-2 xl:px-3 py-2 max-w-[200px] xl:max-w-[240px]">
                                        <div class="font-medium text-gray-900 break-words" :title="item.display_name || item.name" x-text="item.display_name || item.name"></div>
                                        <div class="text-[10px] text-gray-400 break-all" :title="item.pos_item_id" x-text="item.pos_item_id"></div>
                                    </td>
                                    <td class="px-2 xl:px-3 py-2 max-w-[170px] xl:max-w-[200px]">
                                        <div class="text-gray-700 break-words" :title="item.parent_name || '—'" x-text="item.parent_name || '—'"></div>
                                        <div class="text-[10px] text-gray-400 break-all" :title="item.parent_item_number || ''" x-text="item.parent_item_number || ''"></div>
                                    </td>
                                    <td class="px-2 xl:px-3 py-2 text-center font-medium whitespace-nowrap" :class="item.parent_quantity > 0 ? 'text-gray-900' : 'text-red-600'" x-text="item.parent_quantity"></td>
                                    <td class="px-2 xl:px-3 py-2 text-center text-gray-600 whitespace-nowrap" x-text="item.pos_pack_size"></td>
                                    <td class="px-2 xl:px-3 py-2">
                                        <div class="flex items-center justify-center gap-1">
                                            <input type="number" min="0" x-model.number="item.override"
                                                   @change="saveOverride(item)"
                                                   :disabled="savingId === item.id"
                                                   class="w-16 xl:w-20 px-1.5 xl:px-2 py-1 text-xs xl:text-sm text-center border border-gray-200 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none transition-colors"
                                                   :placeholder="String(item.pos_pack_size)">
                                            <button x-show="item.override !== null && item.override !== ''" @click="clearOverride(item)"
                                                    :disabled="savingId === item.id"
                                                    class="text-gray-400 hover:text-red-500 transition-colors" title="Clear override">
                                                <i data-lucide="x" class="w-3.5 h-3.5 xl:w-4 xl:h-4"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="px-2 xl:px-3 py-2 text-center font-semibold text-gray-900 whitespace-nowrap" x-text="item.pack_size"></td>
                                    <td class="px-2 xl:px-3 py-2 text-center font-bold whitespace-nowrap" :class="item.available > 0 ? 'text-emerald-700' : 'text-red-700'" x-text="item.available"></td>
                                    <td class="px-2 xl:px-3 py-2">
                                        <span x-show="item.newly_out"
                                              class="inline-flex items-center px-1.5 xl:px-2 py-0.5 rounded-full text-[10px] xl:text-[11px] font-semibold bg-red-50 text-red-700 border border-red-200 whitespace-nowrap">Out after</span>
                                        <span x-show="!item.newly_out && item.already_out"
                                              class="inline-flex items-center px-1.5 xl:px-2 py-0.5 rounded-full text-[10px] xl:text-[11px] font-semibold bg-gray-100 text-gray-600 border border-gray-200 whitespace-nowrap">Parent empty</span>
                                        <span x-show="!item.newly_out && !item.already_out && item.is_smaller_unit"
                                              class="inline-flex items-center px-1.5 xl:px-2 py-0.5 rounded-full text-[10px] xl:text-[11px] font-semibold bg-purple-50 text-purple-700 border border-purple-200 whitespace-nowrap">Smaller unit</span>
                                        <span x-show="!item.newly_out && !item.already_out && !item.is_smaller_unit && item.pack_size > 1"
                                              class="inline-flex items-center px-1.5 xl:px-2 py-0.5 rounded-full text-[10px] xl:text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">Pack tracked</span>
                                        <span x-show="!item.newly_out && !item.already_out && !item.is_smaller_unit && item.pack_size <= 1"
                                              class="inline-flex items-center px-1.5 xl:px-2 py-0.5 rounded-full text-[10px] xl:text-[11px] font-semibold bg-gray-100 text-gray-600 border border-gray-200 whitespace-nowrap">Follows parent</span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile/Tablet Cards --}}
            <div class="lg:hidden space-y-3">
                <template x-for="item in items" :key="item.id">
                    <div class="bg-white rounded-xl shadow-sm border p-4" :class="item.newly_out ? 'border-red-200 bg-red-50/40' : 'border-gray-200'">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-medium text-gray-900 text-sm truncate" x-text="item.display_name || item.name"></div>
                                <code class="text-[11px] bg-gray-100 px-1.5 py-0.5 rounded font-mono text-gray-600 mt-1 inline-block" x-text="item.pos_item_id"></code>
                            </div>
                            <span x-show="item.newly_out" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-red-50 text-red-700 border border-red-200 flex-shrink-0">Out after</span>
                        </div>
                        <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
                            <div><span class="text-gray-500">Parent:</span> <span class="font-medium text-gray-800" x-text="item.parent_name || '—'"></span></div>
                            <div><span class="text-gray-500">Parent qty:</span> <span class="font-medium" x-text="item.parent_quantity"></span></div>
                            <div><span class="text-gray-500">POS pack:</span> <span class="font-medium" x-text="item.pos_pack_size"></span></div>
                            <div><span class="text-gray-500">Available:</span> <span class="font-bold" :class="item.available > 0 ? 'text-emerald-700' : 'text-red-700'" x-text="item.available"></span></div>
                        </div>
                        <div class="mt-3 flex items-center gap-2">
                            <label class="text-xs text-gray-500">Pack override</label>
                            <input type="number" min="0" x-model.number="item.override" @change="saveOverride(item)"
                                   :disabled="savingId === item.id"
                                   class="w-24 px-2 py-1.5 text-sm text-center border border-gray-200 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none"
                                   :placeholder="String(item.pos_pack_size)">
                        </div>
                    </div>
                </template>
            </div>

            {{-- Pagination --}}
            <div x-show="lastPage > 1" class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-4 bg-white rounded-xl shadow-sm border border-gray-100 px-4 py-3">
                <p class="text-sm text-gray-500" x-text="'Showing ' + (((page - 1) * perPage) + 1) + '–' + Math.min(page * perPage, total) + ' of ' + total"></p>
                <div class="flex items-center gap-1">
                    <button @click="goToPage(page - 1)" :disabled="page <= 1"
                            class="px-3 py-1.5 text-sm font-medium rounded-lg transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                            :class="page <= 1 ? 'text-gray-400 bg-gray-50' : 'text-gray-700 bg-gray-100 hover:bg-gray-200'">
                        <i data-lucide="chevron-left" class="w-4 h-4"></i>
                    </button>
                    <span class="px-3 text-sm text-gray-600" x-text="'Page ' + page + ' of ' + lastPage"></span>
                    <button @click="goToPage(page + 1)" :disabled="page >= lastPage"
                            class="px-3 py-1.5 text-sm font-medium rounded-lg transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                            :class="page >= lastPage ? 'text-gray-400 bg-gray-50' : 'text-gray-700 bg-gray-100 hover:bg-gray-200'">
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        </div>
    </template>
</div>
@endsection

@push('scripts')
<script>
function packStockPage(initialEnabled) {
    return {
        enabled: initialEnabled,
        toggling: false,
        loading: true,
        savingId: null,
        items: [],
        stats: { total: 0, pack_tracked: 0, newly_out: 0, overrides: 0, smaller: 0 },
        search: '',
        filter: 'all',
        page: 1,
        perPage: 100,
        lastPage: 1,
        total: 0,
        csrfToken: document.querySelector('meta[name="csrf-token"]').content,

        init() {
            this.$nextTick(() => lucide.createIcons());
            this.fetchData();
        },

        async fetchData() {
            this.loading = true;
            const params = new URLSearchParams({
                page: this.page,
                per_page: this.perPage,
                filter: this.filter,
            });
            if (this.search) params.set('search', this.search);

            try {
                const res = await fetch('{{ route("admin.items.variations.pack-stock.data") }}?' + params.toString(), {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (data.success) {
                    this.items = data.items;
                    this.stats = data.stats;
                    this.enabled = data.enabled;
                    this.page = data.current_page;
                    this.lastPage = data.last_page;
                    this.total = data.total;
                } else {
                    showToast('Failed to load the pack stock report.', 'error');
                }
            } catch (e) {
                showToast('Failed to load the pack stock report.', 'error');
            }
            this.loading = false;
            this.$nextTick(() => lucide.createIcons());
        },

        async refreshStats() {
            try {
                const res = await fetch('{{ route("admin.items.variations.pack-stock.data") }}?per_page=1&filter=all', {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (data.success) {
                    this.stats = data.stats;
                    this.enabled = data.enabled;
                }
            } catch (e) { /* stats are cosmetic */ }
        },

        applySearch() {
            this.page = 1;
            this.fetchData();
        },

        setFilter(value) {
            this.filter = value;
            this.page = 1;
            this.fetchData();
        },

        goToPage(page) {
            if (page < 1 || page > this.lastPage) return;
            this.page = page;
            this.fetchData();
        },

        async saveOverride(item) {
            if (item.override === '' || item.override === undefined) {
                item.override = null;
            }

            this.savingId = item.id;

            try {
                const res = await fetch('{{ route("admin.items.variations.pack-stock.override") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        id: item.id,
                        unit_quantity_override: item.override,
                    }),
                });
                const data = await res.json();
                if (data.success) {
                    item.pack_size = data.pack_size;
                    item.available = data.available;
                    item.is_smaller_unit = data.is_smaller_unit;
                    item.is_tracked = data.pack_size > 1 && !data.is_smaller_unit;
                    item.newly_out = item.parent_quantity > 0 && data.available < 1;
                    showToast(data.message, 'success');
                    this.refreshStats();
                } else {
                    showToast(data.message || 'Could not save the override.', 'error');
                }
            } catch (e) {
                showToast('Could not save the override.', 'error');
            }

            this.savingId = null;
            this.$nextTick(() => lucide.createIcons());
        },

        clearOverride(item) {
            item.override = null;
            this.saveOverride(item);
        },

        async toggleEnabled() {
            const message = this.enabled
                ? 'Disable pack-based stock? Cartons and rolls will go back to the old behaviour.'
                : 'Enable pack-based stock now? Variations will go out of stock when the parent cannot make a full pack.';

            if (!confirm(message)) return;

            this.toggling = true;

            try {
                const res = await fetch('{{ route("admin.items.variations.pack-stock.toggle") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ enabled: !this.enabled }),
                });
                const data = await res.json();
                if (data.success) {
                    this.enabled = data.enabled;
                    showToast(data.message, 'success');
                } else {
                    showToast(data.message || 'Could not change the setting.', 'error');
                }
            } catch (e) {
                showToast('Could not change the setting.', 'error');
            }

            this.toggling = false;
        },
    };
}
</script>
@endpush
