@extends('layouts.admin')

@section('title', 'Edit collection')

@section('content')
@php
    $stored = (int) $collection->duration_seconds;
    $hours = old('duration_hours', intdiv($stored, 3600));
    $minutes = old('duration_minutes', intdiv($stored % 3600, 60));
    $seconds = old('duration_seconds', $stored % 60);
    $initialRows = $collection->rows->map(fn ($row) => [
        'id' => $row->id,
        'item_id' => $row->item_id,
        'name' => $row->item?->display_name ?? 'Deleted item',
        'pos_item_id' => $row->item?->pos_item_id ?: '—',
    ])->values();
    $movePattern = route('admin.hero-collection.items.move', ['heroCollection' => $collection, 'heroCollectionItem' => 999999, 'direction' => 'up']);
    $removePattern = route('admin.hero-collection.items.destroy', ['heroCollection' => $collection, 'heroCollectionItem' => 999999]);
    $searchUrl = route('admin.hero-collection.search', $collection);
    $addUrl = route('admin.hero-collection.items.store', $collection);
@endphp
<div class="p-4 sm:p-6" x-data="heroCollectionEditor()">
    <div class="mb-6">
        <a href="{{ route('admin.hero-collection.index') }}" class="text-sm font-semibold text-emerald-700">All collections</a>
        <h1 class="mt-2 text-xl sm:text-2xl font-bold text-gray-900">{{ $collection->displayTitle() }}</h1>
        <p class="text-sm text-gray-500 mt-1">Update the look and the time, then add or remove the items that swirl.</p>
    </div>

    <x-alert />
    <p class="mb-4 text-sm text-red-600" x-show="notice" x-text="notice" x-cloak></p>

    <form method="POST" action="{{ route('admin.hero-collection.update', $collection) }}" enctype="multipart/form-data" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-6 mb-6">
        @csrf
        @method('PUT')
        <h2 class="text-base font-semibold text-gray-900">Edit collection</h2>
        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                <input type="text" name="title" value="{{ old('title', $collection->title) }}" maxlength="80" class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Play order</label>
                <input type="number" name="sort_order" min="0" max="999" value="{{ old('sort_order', $collection->sort_order) }}" class="w-full px-4 py-2.5 text-sm border border-gray-200 rounded-xl">
                <p class="text-xs text-gray-400 mt-1">Lower numbers play first.</p>
            </div>
        </div>
        <p class="mt-4 text-sm font-medium text-gray-700">Show for</p>
        <div class="mt-1 grid grid-cols-3 gap-3 max-w-md">
            <div>
                <label class="block text-xs text-gray-500 mb-1">Hours</label>
                <input type="number" name="duration_hours" min="0" max="23" value="{{ $hours }}" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Minutes</label>
                <input type="number" name="duration_minutes" min="0" max="59" value="{{ $minutes }}" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Seconds</label>
                <input type="number" name="duration_seconds" min="0" max="59" value="{{ $seconds }}" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl">
            </div>
        </div>
        @error('duration_seconds')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror

        <p class="mt-4 text-sm font-medium text-gray-700 mb-2">Background</p>
        <div class="flex flex-wrap gap-4 text-sm text-gray-700 mb-3">
            <label class="inline-flex items-center gap-2"><input type="radio" name="background_mode" value="theme" @checked(old('background_mode', $collection->background_mode) === 'theme')> Built-in</label>
            <label class="inline-flex items-center gap-2"><input type="radio" name="background_mode" value="color" @checked(old('background_mode', $collection->background_mode) === 'color')> Color</label>
            <label class="inline-flex items-center gap-2"><input type="radio" name="background_mode" value="image" @checked(old('background_mode', $collection->background_mode) === 'image')> Image</label>
        </div>
        @include('admin.hero-collection._themes', ['selected' => old('theme', $collection->theme)])
        <div class="mt-3 flex flex-wrap items-center gap-4">
            <label class="text-sm text-gray-700">
                Color
                <input type="color" name="background_color" value="{{ old('background_color', $collection->background_color ?: '#10b981') }}" class="ml-2 h-10 w-14 rounded-lg border border-gray-200 bg-white p-1 align-middle">
            </label>
            <label class="text-sm text-gray-700">
                Image
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" class="ml-2 text-sm">
            </label>
        </div>
        @if($collection->image_path)
            <img src="{{ $collection->imageUrl() }}" alt="" class="mt-3 h-16 w-full max-w-md object-cover rounded-lg border border-gray-200">
            <label class="mt-2 inline-flex items-center gap-2 text-sm text-gray-600">
                <input type="checkbox" name="remove_image" value="1" class="rounded border-gray-300 text-emerald-600">
                Remove the uploaded image
            </label>
        @endif
        @error('image')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror

        <label class="mt-4 flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300 text-emerald-600" @checked(old('is_active', $collection->is_active ? '1' : '0') === '1' || old('is_active') === true)>
            Play this collection on the homepage
        </label>
        <div class="mt-4 flex flex-wrap items-center gap-3">
            <button type="submit" class="px-5 py-2.5 text-sm font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-xl">Save</button>
            <button type="submit" form="delete-collection" class="px-4 py-2.5 text-sm font-semibold text-red-600 border border-red-200 rounded-xl">Delete collection</button>
        </div>
    </form>
    <form id="delete-collection" method="POST" action="{{ route('admin.hero-collection.destroy', $collection) }}" onsubmit="return confirm('Delete this collection?')">
        @csrf
        @method('DELETE')
    </form>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 mb-6">
        <div class="px-4 sm:px-6 pt-4 sm:pt-6 pb-3">
            <h2 class="text-base font-semibold text-gray-900">Items in this collection</h2>
            <p class="text-sm text-gray-500 mt-1" x-text="rows.length + (rows.length === 1 ? ' item' : ' items')"></p>
        </div>
        <p class="px-4 sm:px-6 pb-6 text-sm text-gray-500" x-show="rows.length === 0" x-cloak>No items yet. Search below and press Add.</p>
        <ul class="divide-y divide-gray-100 border-t border-gray-100" x-show="rows.length">
            <template x-for="(row, index) in rows" :key="row.id">
                <li class="flex items-center gap-3 px-4 sm:px-6 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-gray-900 truncate" x-text="row.name"></p>
                        <p class="text-xs text-gray-400" x-text="row.pos_item_id || '—'"></p>
                    </div>
                    <button type="button" @click="move(row, 'up')" :disabled="index === 0" class="px-2 py-1 text-xs text-gray-600 border border-gray-200 rounded-lg disabled:opacity-40">Up</button>
                    <button type="button" @click="move(row, 'down')" :disabled="index === rows.length - 1" class="px-2 py-1 text-xs text-gray-600 border border-gray-200 rounded-lg disabled:opacity-40">Down</button>
                    <button type="button" @click="remove(row)" class="px-2 py-1 text-xs font-semibold text-red-600 border border-red-200 rounded-lg">Delete</button>
                </li>
            </template>
        </ul>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-6">
        <label class="block text-sm font-medium text-gray-700 mb-1">Add an item</label>
        <input type="search" x-model="query" @input.debounce.300ms="search()" placeholder="Search by name or item id" class="w-full max-w-md px-4 py-2.5 text-sm border border-gray-200 rounded-xl">
        <div class="mt-3 space-y-2 max-w-md" x-show="results.length" x-cloak>
            <template x-for="item in results" :key="item.id">
                <div class="flex items-center justify-between gap-3 px-3 py-2 rounded-xl border border-gray-100">
                    <span class="min-w-0">
                        <span class="block text-sm font-medium text-gray-900 truncate" x-text="item.name"></span>
                        <span class="block text-xs text-gray-400" x-text="item.pos_item_id + ' · ' + item.price"></span>
                    </span>
                    <button type="button" @click="add(item)" class="shrink-0 px-3 py-1.5 text-xs font-semibold text-white bg-emerald-500 rounded-lg disabled:opacity-40" :disabled="item.taken || addingId === item.id" x-text="item.taken ? 'Added' : (addingId === item.id ? 'Adding…' : 'Add')"></button>
                </div>
            </template>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function heroCollectionEditor() {
    const movePattern = @json($movePattern);
    const removePattern = @json($removePattern);
    return {
        query: '',
        results: [],
        rows: @json($initialRows),
        addingId: null,
        notice: '',
        headers() {
            return {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            };
        },
        async search() {
            const term = this.query.trim();
            if (term.length < 1) {
                this.results = [];
                return;
            }
            const res = await fetch(@json($searchUrl) + '?q=' + encodeURIComponent(term), {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            this.results = data.items || [];
        },
        async add(item) {
            if (item.taken || this.addingId) return;
            this.addingId = item.id;
            this.notice = '';
            try {
                const res = await fetch(@json($addUrl), {
                    method: 'POST',
                    headers: this.headers(),
                    body: JSON.stringify({ item_id: item.id })
                });
                const data = await res.json();
                if (!res.ok) {
                    this.notice = data.message || 'Could not add that item.';
                    return;
                }
                item.taken = true;
                this.rows.push(data.row);
            } catch (e) {
                this.notice = 'Could not add that item.';
            } finally {
                this.addingId = null;
            }
        },
        async move(row, direction) {
            const index = this.rows.findIndex(entry => entry.id === row.id);
            const nextIndex = direction === 'up' ? index - 1 : index + 1;
            if (index < 0 || nextIndex < 0 || nextIndex >= this.rows.length) return;
            const res = await fetch(movePattern.replace('/999999/move/up', '/' + row.id + '/move/' + direction), {
                method: 'POST',
                headers: this.headers()
            });
            if (!res.ok) {
                this.notice = 'Could not change the order.';
                return;
            }
            const next = this.rows.slice();
            const [moved] = next.splice(index, 1);
            next.splice(nextIndex, 0, moved);
            this.rows = next;
        },
        async remove(row) {
            const res = await fetch(removePattern.replace('/999999', '/' + row.id), {
                method: 'DELETE',
                headers: this.headers()
            });
            if (!res.ok) {
                this.notice = 'Could not delete that item.';
                return;
            }
            this.rows = this.rows.filter(entry => entry.id !== row.id);
            const match = this.results.find(item => item.id === row.item_id);
            if (match) match.taken = false;
        }
    };
}
</script>
@endpush
