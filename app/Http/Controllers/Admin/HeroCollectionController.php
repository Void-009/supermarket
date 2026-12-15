<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HeroCollection;
use App\Models\HeroCollectionItem;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class HeroCollectionController extends Controller
{
    public function index()
    {
        $collections = HeroCollection::query()
            ->withCount('rows')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.hero-collection.index', [
            'collections' => $collections,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateLook($request);

        $collection = new HeroCollection([
            'title' => $this->titleFrom($data),
            'duration_seconds' => $this->durationFrom($request),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
            'theme' => 'emerald',
            'background_mode' => 'theme',
        ]);
        $this->applyLook($request, $collection, $data);
        $collection->save();

        return redirect()
            ->route('admin.hero-collection.edit', $collection)
            ->with('success', 'Collection created. Add the items that should swirl in it.');
    }

    public function edit(HeroCollection $heroCollection)
    {
        $heroCollection->load(['rows.item']);

        return view('admin.hero-collection.edit', [
            'collection' => $heroCollection,
        ]);
    }

    public function update(Request $request, HeroCollection $heroCollection)
    {
        $data = $this->validateLook($request, $heroCollection);
        $heroCollection->fill([
            'title' => $this->titleFrom($data),
            'duration_seconds' => $this->durationFrom($request),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);
        $this->applyLook($request, $heroCollection, $data);
        $heroCollection->save();

        return redirect()
            ->route('admin.hero-collection.edit', $heroCollection)
            ->with('success', 'Collection updated.');
    }

    public function destroy(HeroCollection $heroCollection)
    {
        $heroCollection->delete();

        return redirect()
            ->route('admin.hero-collection.index')
            ->with('success', 'Collection deleted.');
    }

    public function search(Request $request, HeroCollection $heroCollection)
    {
        $term = trim((string) $request->query('q', ''));
        if (mb_strlen($term) < 1) {
            return response()->json(['items' => []]);
        }

        $taken = $heroCollection->rows()->pluck('item_id');

        $items = Item::query()
            ->where(function ($query) use ($term) {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhere('display_name', 'like', "%{$term}%")
                    ->orWhere('pos_item_id', 'like', "%{$term}%");
            })
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'display_name', 'pos_item_id', 'selling_price']);

        return response()->json([
            'items' => $items->map(fn (Item $item) => [
                'id' => $item->id,
                'name' => $item->display_name ?: $item->name,
                'pos_item_id' => $item->pos_item_id,
                'price' => '₦'.number_format((float) $item->selling_price, 0),
                'taken' => $taken->contains($item->id),
            ])->values(),
        ]);
    }

    public function addItem(Request $request, HeroCollection $heroCollection)
    {
        $data = $request->validate([
            'item_id' => 'required|integer|exists:items,id',
        ]);

        if ($heroCollection->rows()->where('item_id', $data['item_id'])->exists()) {
            return $this->problem($request, 'That item is already in this collection.');
        }

        if ($heroCollection->rows()->count() >= 12) {
            return $this->problem($request, 'A collection holds 12 items. Remove one before adding another.');
        }

        $row = $heroCollection->rows()->create([
            'item_id' => $data['item_id'],
            'sort_order' => (int) $heroCollection->rows()->max('sort_order') + 1,
        ]);
        $row->load('item');

        if ($request->expectsJson()) {
            return response()->json([
                'row' => [
                    'id' => $row->id,
                    'item_id' => $row->item_id,
                    'name' => $row->item?->display_name ?? 'Deleted item',
                    'pos_item_id' => $row->item?->pos_item_id ?: '—',
                ],
            ]);
        }

        return redirect()->route('admin.hero-collection.edit', $heroCollection);
    }

    public function removeItem(Request $request, HeroCollection $heroCollection, HeroCollectionItem $heroCollectionItem)
    {
        abort_unless($heroCollectionItem->hero_collection_id === $heroCollection->id, 404);
        $heroCollectionItem->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('admin.hero-collection.edit', $heroCollection);
    }

    public function moveItem(Request $request, HeroCollection $heroCollection, HeroCollectionItem $heroCollectionItem, string $direction)
    {
        abort_unless($heroCollectionItem->hero_collection_id === $heroCollection->id, 404);
        abort_unless(in_array($direction, ['up', 'down'], true), 404);

        $swap = HeroCollectionItem::query()
            ->where('hero_collection_id', $heroCollection->id)
            ->when($direction === 'up', fn ($q) => $q->where('sort_order', '<', $heroCollectionItem->sort_order)->orderByDesc('sort_order'))
            ->when($direction === 'down', fn ($q) => $q->where('sort_order', '>', $heroCollectionItem->sort_order)->orderBy('sort_order'))
            ->first();

        if ($swap) {
            $current = $heroCollectionItem->sort_order;
            $heroCollectionItem->update(['sort_order' => $swap->sort_order]);
            $swap->update(['sort_order' => $current]);
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('admin.hero-collection.edit', $heroCollection);
    }

    private function validateLook(Request $request, ?HeroCollection $existing = null): array
    {
        $data = $request->validate([
            'title' => 'nullable|string|max:80',
            'duration_hours' => 'nullable|integer|min:0|max:23',
            'duration_minutes' => 'nullable|integer|min:0|max:59',
            'duration_seconds' => 'nullable|integer|min:0|max:59',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'is_active' => 'nullable|boolean',
            'background_mode' => 'required|in:theme,color,image',
            'theme' => 'nullable|in:'.implode(',', array_keys(HeroCollection::THEMES)),
            'background_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:4096',
        ]);

        $total = ((int) ($data['duration_hours'] ?? 0) * 3600)
            + ((int) ($data['duration_minutes'] ?? 0) * 60)
            + (int) ($data['duration_seconds'] ?? 0);
        if ($total < 5) {
            throw ValidationException::withMessages([
                'duration_seconds' => 'Play a collection for at least 5 seconds.',
            ]);
        }

        if ($data['background_mode'] === 'color' && empty($data['background_color'])) {
            throw ValidationException::withMessages([
                'background_color' => 'Pick a color.',
            ]);
        }

        $willHaveImage = $request->hasFile('image')
            || ($existing?->image_path && ! $request->boolean('remove_image'));
        if ($data['background_mode'] === 'image' && ! $willHaveImage) {
            throw ValidationException::withMessages([
                'image' => 'Upload a background image.',
            ]);
        }

        return $data;
    }

    private function titleFrom(array $data): ?string
    {
        $title = trim((string) ($data['title'] ?? ''));

        return $title === '' ? null : $title;
    }

    private function durationFrom(Request $request): int
    {
        $total = ((int) $request->input('duration_hours', 0) * 3600)
            + ((int) $request->input('duration_minutes', 0) * 60)
            + (int) $request->input('duration_seconds', 0);

        return min(86399, max(5, $total));
    }

    private function applyLook(Request $request, HeroCollection $collection, array $data): void
    {
        $mode = $data['background_mode'];
        $collection->background_mode = $mode;

        if ($mode === 'theme') {
            $collection->theme = $data['theme'] ?? 'emerald';
        }
        if ($mode === 'color') {
            $collection->background_color = $data['background_color'];
        }
        if ($request->boolean('remove_image') && $collection->image_path) {
            Storage::disk('public')->delete($collection->image_path);
            $collection->image_path = null;
        }
        if ($request->hasFile('image')) {
            if ($collection->image_path) {
                Storage::disk('public')->delete($collection->image_path);
            }
            $collection->image_path = $request->file('image')->store('hero-collections', 'public');
            $collection->background_mode = 'image';
        }
    }

    private function problem(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return back()->with('error', $message);
    }
}
