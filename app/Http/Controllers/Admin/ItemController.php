<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemBarcode;
use App\Support\PublicImage;
use App\Support\SafeStoragePath;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('modify_items')) {
            abort(403, 'You do not have permission to view items.');
        }

        $query = Item::with(['category', 'barcodes', 'parentItem']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%")
                  ->orWhereHas('barcodes', function ($bq) use ($search) {
                      $bq->where('barcode_value', 'like', "%{$search}%");
                  });
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($stockStatus = $request->input('stock_status')) {
            $query->where('stock_status', $stockStatus);
        }

        if ($visibility = $request->input('visibility')) {
            $query->where('is_visible_online', $visibility === 'visible');
        }

        $sort = $request->input('sort', 'newest');
        switch ($sort) {
            case 'oldest':      $query->oldest(); break;
            case 'name_asc':    $query->orderBy('name', 'asc'); break;
            case 'name_desc':   $query->orderBy('name', 'desc'); break;
            case 'price_asc':   $query->orderBy('selling_price', 'asc'); break;
            case 'price_desc':  $query->orderBy('selling_price', 'desc'); break;
            case 'stock_asc':   $query->orderBy('quantity', 'asc'); break;
            default:            $query->latest(); break;
        }

        $items = $query->paginate(50)->withQueryString();

        if ($request->expectsJson()) {
            return response()->json($items);
        }

        $categories = Category::orderBy('name')->get();

        $recentItems = Item::latest()->limit(8)->get();

        $mostPopular = Item::with('category')
            ->withCount('orderItems')
            ->orderByDesc('order_items_count')
            ->limit(8)
            ->get();

        $adminFavoriteItems = Item::where('is_admin_favorite', true)
            ->with('category')
            ->latest()
            ->limit(8)
            ->get();

        $missingImageCount = Item::withoutImage()->whereNull('pos_missing_since')->count();

        return view('admin.items.index', compact('items', 'categories', 'recentItems', 'mostPopular', 'adminFavoriteItems', 'missingImageCount'));
    }

    /**
     * Focused cleanup page: every item that has no usable image (its own or an
     * inherited parent image). Supports the same category / stock / sort
     * filters as the main items list.
     */
    public function missingImages(Request $request)
    {
        if (!auth()->user()->hasPermission('modify_items')) {
            abort(403, 'You do not have permission to view items.');
        }

        $base = Item::query()->withoutImage()->whereNull('pos_missing_since');
        $query = (clone $base)->with(['category', 'barcodes']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('display_name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('pos_item_id', 'like', "%{$search}%")
                    ->orWhereHas('barcodes', function ($bq) use ($search) {
                        $bq->where('barcode_value', 'like', "%{$search}%");
                    });
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($stockStatus = $request->input('stock_status')) {
            $query->where('stock_status', $stockStatus);
        }

        if ($visibility = $request->input('visibility')) {
            $query->where('is_visible_online', $visibility === 'visible');
        }

        switch ($request->input('sort', 'newest')) {
            case 'oldest':      $query->oldest(); break;
            case 'name_asc':    $query->orderBy('name', 'asc'); break;
            case 'name_desc':   $query->orderBy('name', 'desc'); break;
            case 'price_asc':   $query->orderBy('selling_price', 'asc'); break;
            case 'price_desc':  $query->orderBy('selling_price', 'desc'); break;
            case 'stock_asc':   $query->orderBy('quantity', 'asc'); break;
            case 'stock_desc':  $query->orderBy('quantity', 'desc'); break;
            default:            $query->latest(); break;
        }

        $items = $query->paginate(50)->withQueryString();

        $totalMissing = (clone $base)->count();

        $categories = Category::withCount(['items' => function ($q) {
            $q->withoutImage()->whereNull('pos_missing_since');
        }])->orderBy('name')->get();

        return view('admin.items.missing-images', compact('items', 'categories', 'totalMissing'));
    }



    public function store(Request $request): JsonResponse
    {
        if (!auth()->user()->hasPermission('modify_items')) {
            abort(403, 'You do not have permission to modify items.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'display_name' => 'nullable|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'nullable|string',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'discount_is_active' => 'boolean',
            'discount_starts_at' => 'nullable|date',
            'discount_ends_at' => 'nullable|date|after_or_equal:discount_starts_at',
            'quantity' => 'required|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'image_url' => SafeStoragePath::rules(),
            'is_visible_online' => 'boolean',
            'is_bulky' => 'boolean',
            'stock_status' => 'nullable|string|max:50',
            'pos_item_id' => 'nullable|string|max:100',
            'parent_item_number' => 'nullable|string|max:100',
            'barcodes_text' => 'nullable|string',
        ]);

        if ($request->hasFile('image')) {
            $validated['image_url'] = $request->file('image')->store('items', 'public');
            PublicImage::warm($validated['image_url'], [192, 320]);
        }

        $validated['slug'] = Str::slug($validated['name']);

        $barcodesText = $validated['barcodes_text'] ?? '';
        unset($validated['barcodes_text']);

        $item = Item::create($validated);

        try {
            $this->syncBarcodes($item, $barcodesText);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'success' => true,
            'message' => 'Item created successfully.',
        ], 201);
    }

    public function update(Request $request, Item $item): JsonResponse
    {
        if (!auth()->user()->hasPermission('modify_items')) {
            abort(403, 'You do not have permission to modify items.');
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'display_name' => 'nullable|string|max:255',
            'category_id' => 'sometimes|required|exists:categories,id',
            'description' => 'nullable|string',
            'cost_price' => 'sometimes|required|numeric|min:0',
            'selling_price' => 'sometimes|required|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'discount_is_active' => 'boolean',
            'discount_starts_at' => 'nullable|date',
            'discount_ends_at' => 'nullable|date|after_or_equal:discount_starts_at',
            'quantity' => 'sometimes|required|integer|min:0',
            'unit_quantity_override' => 'nullable|integer|min:0|max:100000',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'image_url' => SafeStoragePath::rules(),
            'is_visible_online' => 'boolean',
            'is_bulky' => 'boolean',
            'stock_status' => 'nullable|string|max:50',
            'barcodes_text' => 'nullable|string',
        ]);

        if ($request->hasFile('image')) {
            $validated['image_url'] = $request->file('image')->store('items', 'public');
            PublicImage::warm($validated['image_url'], [192, 320]);
        }

        if (isset($validated['name']) && $item->name !== $validated['name']) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $barcodesText = $validated['barcodes_text'] ?? null;
        unset($validated['barcodes_text']);

        $item->update($validated);

        // Only touch barcodes when the client explicitly submitted the field.
        // Because empty strings are converted to null by the global middleware,
        // use the raw request so an intentionally-cleared field still resyncs.
        if (array_key_exists('barcodes_text', $request->all())) {
            try {
                $this->syncBarcodes($item, $barcodesText ?? '');
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Item updated successfully.',
        ]);
    }



    public function destroy(Item $item): JsonResponse
    {
        if (!auth()->user()->hasPermission('modify_items')) {
            abort(403, 'You do not have permission to modify items.');
        }

        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Item deleted successfully.',
        ]);
    }

    public function bulkAction(Request $request): JsonResponse
    {
        if (!auth()->user()->hasPermission('modify_items')) {
            abort(403, 'You do not have permission to modify items.');
        }

        $validated = $request->validate([
            'action' => 'required|in:change_category,bulk_hide,bulk_show',
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:items,id',
            'category_id' => 'required_if:action,change_category|exists:categories,id',
        ]);

        $items = Item::whereIn('id', $validated['ids']);

        switch ($validated['action']) {
            case 'change_category':
                $items->update(['category_id' => $validated['category_id']]);
                break;
            case 'bulk_hide':
                $items->update(['is_visible_online' => false, 'hidden_by_admin' => true]);
                break;
            case 'bulk_show':
                $items->update(['is_visible_online' => true, 'hidden_by_admin' => false]);
                break;
        }

        return response()->json([
            'success' => true,
            'message' => 'Bulk action completed.',
        ]);
    }

    public function variationsPage()
    {
        if (!auth()->user()->hasPermission('modify_items')) {
            abort(403, 'You do not have permission to view items.');
        }

        return view('admin.variations.index');
    }

    public function variations(Request $request): JsonResponse
    {
        if (!auth()->user()->hasPermission('modify_items')) {
            abort(403, 'You do not have permission to view items.');
        }

        $perPage = min((int) $request->input('per_page', 200), 200);
        $page = max((int) $request->input('page', 1), 1);
        $search = $request->input('search', '');

        $query = Item::with('parentItem')
            ->where('pos_item_id', 'like', '%@%')
            ->select('id', 'pos_item_id', 'parent_item_number', 'name', 'display_name', 'quantity', 'unit_quantity', 'unit_quantity_override', 'is_visible_online', 'selling_price', 'cost_price', 'stock_status');

        if ($search !== '') {
            $searchTerm = '%' . $search . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                  ->orWhere('display_name', 'like', $searchTerm)
                  ->orWhere('pos_item_id', 'like', $searchTerm)
                  ->orWhereHas('barcodes', function ($bq) use ($searchTerm) {
                      $bq->where('barcode_value', 'like', $searchTerm);
                  });
            });
        }

        $total = (clone $query)->count();
        $items = $query->orderBy('pos_item_id')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        $items->each(function (Item $item) {
            $item->setAttribute('pack_size', $item->packSize());
            $item->setAttribute('available_quantity', $item->previewAvailableQuantity());
        });

        return response()->json([
            'success' => true,
            'items' => $items,
            'total' => $total,
            'current_page' => $page,
            'per_page' => $perPage,
            'last_page' => (int) ceil($total / $perPage),
        ]);
    }

    /**
     * Preview of the pack-size rule: which variations exist, what the till
     * says a pack contains, and how many packs the parent can still make.
     * The shop reviews this page, fixes bad pack sizes inline, then enables
     * the rule with the toggle.
     */
    public function packStockPage()
    {
        if (!auth()->user()->hasPermission('modify_items')) {
            abort(403, 'You do not have permission to view items.');
        }

        return view('admin.variations.pack-stock', [
            'enabled' => Item::packStockEnabled(),
        ]);
    }

    public function packStockData(Request $request): JsonResponse
    {
        if (!auth()->user()->hasPermission('modify_items')) {
            abort(403, 'You do not have permission to view items.');
        }

        $search = trim((string) $request->input('search', ''));
        $filter = (string) $request->input('filter', 'all');
        $perPage = min(max((int) $request->input('per_page', 100), 1), 200);
        $page = max((int) $request->input('page', 1), 1);

        $variations = Item::with('parentItem')
            ->where('pos_item_id', 'like', '%@%')
            ->get();

        $rows = $variations->map(function (Item $item) {
            $parent = $item->parentItem;
            $parentQuantity = $parent ? max(0, (int) $parent->quantity) : 0;
            $packSize = $item->packSize();
            $isSmaller = $item->isSmallerUnitThanParent();
            $available = $item->previewAvailableQuantity();

            return [
                'id' => $item->id,
                'name' => $item->name,
                'display_name' => $item->display_name,
                'pos_item_id' => $item->pos_item_id,
                'parent_item_number' => $item->parent_item_number,
                'parent_name' => $parent?->name,
                'parent_quantity' => $parentQuantity,
                'pos_pack_size' => max(1, (int) $item->unit_quantity),
                'override' => $item->unit_quantity_override !== null
                    ? (int) $item->unit_quantity_override
                    : null,
                'pack_size' => $packSize,
                'available' => $available,
                'is_smaller_unit' => $isSmaller,
                'is_tracked' => $packSize > 1 && ! $isSmaller,
                'newly_out' => $parentQuantity > 0 && $available < 1,
                'already_out' => $parentQuantity < 1,
                'is_visible_online' => (bool) $item->is_visible_online,
                'selling_price' => (float) $item->selling_price,
                'cost_price' => (float) $item->cost_price,
            ];
        })->values();

        $stats = [
            'total' => $rows->count(),
            'pack_tracked' => $rows->where('is_tracked', true)->count(),
            'newly_out' => $rows->where('newly_out', true)->count(),
            'overrides' => $rows->filter(fn ($row) => $row['override'] !== null)->count(),
            'smaller' => $rows->where('is_smaller_unit', true)->count(),
        ];

        $filtered = match ($filter) {
            'newly_out' => $rows->where('newly_out', true),
            'pack' => $rows->where('is_tracked', true),
            'smaller' => $rows->where('is_smaller_unit', true),
            'overrides' => $rows->filter(fn ($row) => $row['override'] !== null),
            default => $rows,
        };

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $filtered = $filtered->filter(function (array $row) use ($needle) {
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $row['name'],
                    $row['display_name'],
                    $row['pos_item_id'],
                    $row['parent_name'],
                ])));

                return str_contains($haystack, $needle);
            });
        }

        $filtered = $filtered->sort(function (array $a, array $b) {
            if ($a['newly_out'] !== $b['newly_out']) {
                return $b['newly_out'] <=> $a['newly_out'];
            }

            return strcasecmp(
                (string) ($a['display_name'] ?: $a['name']),
                (string) ($b['display_name'] ?: $b['name'])
            );
        })->values();

        $total = $filtered->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);

        return response()->json([
            'success' => true,
            'enabled' => Item::packStockEnabled(),
            'stats' => $stats,
            'items' => $filtered->slice(($page - 1) * $perPage, $perPage)->values(),
            'total' => $total,
            'current_page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
        ]);
    }

    public function updatePackOverride(Request $request): JsonResponse
    {
        if (!auth()->user()->hasPermission('modify_items')) {
            abort(403, 'You do not have permission to modify items.');
        }

        $validated = $request->validate([
            'id' => 'required|integer|exists:items,id',
            'unit_quantity_override' => 'nullable|integer|min:0|max:100000',
        ]);

        $item = Item::with('parentItem')->findOrFail($validated['id']);

        if (! $item->isVariation()) {
            return response()->json([
                'success' => false,
                'message' => 'Pack size can only be set on a variation.',
            ], 422);
        }

        $override = $validated['unit_quantity_override'] ?? null;
        if ($override !== null && (int) $override <= 0) {
            $override = null;
        }

        $item->update(['unit_quantity_override' => $override]);

        return response()->json([
            'success' => true,
            'message' => $override === null
                ? 'Override cleared; using the POS pack size.'
                : 'Pack size override saved.',
            'pack_size' => $item->packSize(),
            'available' => $item->previewAvailableQuantity(),
            'is_smaller_unit' => $item->isSmallerUnitThanParent(),
        ]);
    }

    public function togglePackStock(Request $request): JsonResponse
    {
        if (!auth()->user()->hasPermission('modify_items')) {
            abort(403, 'You do not have permission to modify items.');
        }

        $validated = $request->validate([
            'enabled' => 'required|boolean',
        ]);

        Item::setPackStockEnabled((bool) $validated['enabled']);

        return response()->json([
            'success' => true,
            'enabled' => Item::packStockEnabled(),
            'message' => Item::packStockEnabled()
                ? 'Pack-based variation stock is now live.'
                : 'Pack-based variation stock is disabled.',
        ]);
    }

    public function bulkUpdateQuantities(Request $request): JsonResponse
    {
        if (!auth()->user()->hasPermission('modify_items')) {
            abort(403, 'You do not have permission to modify items.');
        }

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer|exists:items,id',
            'items.*.quantity' => 'required|integer|min:0',
        ]);

        $updated = 0;
        $failed = 0;

        foreach ($validated['items'] as $entry) {
            try {
                $quantity = $entry['quantity'];
                $stockStatus = 'in_stock';
                if ($quantity <= 0) {
                    $stockStatus = 'out_of_stock';
                } elseif ($quantity < 5) {
                    $stockStatus = 'low_stock';
                }

                Item::where('id', $entry['id'])->update([
                    'quantity' => $quantity,
                    'hidden_by_admin' => $quantity <= 0,
                    'is_visible_online' => $quantity > 0,
                    'stock_status' => $stockStatus,
                ]);
                $updated++;
            } catch (\Exception $e) {
                $failed++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "{$updated} item(s) updated successfully." . ($failed > 0 ? " {$failed} failed." : ''),
            'updated' => $updated,
            'failed' => $failed,
        ]);
    }

    public function uploadImage(Request $request): JsonResponse
    {
        if (!auth()->user()->hasPermission('modify_items')) {
            abort(403, 'You do not have permission to modify items.');
        }

        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        $file = $request->file('image');
        $path = $file->store('items', 'public');
        PublicImage::warm($path, [192, 320]);

        return response()->json([
            'success' => true,
            'path' => $path,
            'url' => asset('storage/' . $path),
        ]);
    }

    private function syncBarcodes(Item $item, string $barcodesText): void
    {
        $barcodes = array_filter(array_map('trim', explode(',', $barcodesText)));
        $barcodes = array_unique(array_map('strtolower', $barcodes));

        $item->barcodes()->delete();

        foreach ($barcodes as $barcode) {
            if ($barcode !== '') {
                ItemBarcode::create([
                    'item_id' => $item->id,
                    'barcode_type' => 'item_number',
                    'barcode_value' => $barcode,
                ]);
            }
        }
    }
}

