<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CatalogSnapshotController extends Controller
{
    private const CHUNK = 2000;

    /**
     * Compact catalogue for the browser.
     *
     * Without ?page this is only the revision stamp, so the phone can see
     * whether the copy it already saved is still current. With ?page it
     * returns one slice of rows. Each row is a short list, not an object,
     * so a full catalogue stays small enough to save on a phone:
     *   0 id, 1 name, 2 display name (blank when it matches the name),
     *   3 slug, 4 pos item id, 5 selling price, 6 discount price or null,
     *   7 stock, 8 category, 9 category slug, 10 image path,
     *   11 barcodes joined with |, 12 stock status
     */
    public function show(Request $request): JsonResponse
    {
        $stamp = $this->stamp();

        if ($request->filled('since')) {
            return $this->delta($request, $stamp);
        }

        if (! $request->filled('page')) {
            return response()->json($stamp)->header('Cache-Control', 'no-store');
        }

        $page = max(1, (int) $request->input('page'));
        $items = $page > $stamp['pages'] ? [] : $this->rows($page);

        return response()->json($stamp + [
            'page' => $page,
            'items' => $items,
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * @return array{revision: string, count: int, pages: int, chunk: int, latest_update: string|null, barcode_max: int}
     */
    private function stamp(): array
    {
        $stats = Item::query()
            ->visible()
            ->selectRaw('COUNT(*) as aggregate_count, MAX(updated_at) as latest_update')
            ->first();

        $count = (int) ($stats->aggregate_count ?? 0);
        $latestUpdate = $stats->latest_update ? (string) $stats->latest_update : null;
        $barcodeMax = (int) DB::table('item_barcodes')->max('id');
        $pack = Item::packStockEnabled() ? '1' : '0';
        $revision = substr(sha1($count.'|'.$latestUpdate.'|'.$pack.'|'.$barcodeMax.'|stock3'), 0, 20);

        return [
            'revision' => $revision,
            'count' => $count,
            'pages' => max(1, (int) ceil($count / self::CHUNK)),
            'chunk' => self::CHUNK,
            'latest_update' => $latestUpdate,
            'barcode_max' => $barcodeMax,
        ];
    }

    /**
     * Return only rows changed since a previous sync point so the client can
     * patch its local cache without re-downloading the full catalogue.
     */
    private function delta(Request $request, array $stamp): JsonResponse
    {
        $since = trim((string) $request->input('since', ''));
        $sinceBarcode = max(0, (int) $request->input('since_barcode', 0));

        if ($since === '') {
            return response()->json($stamp + [
                'mode' => 'delta',
                'items' => [],
                'removed' => [],
                'full' => true,
            ])->header('Cache-Control', 'no-store');
        }

        try {
            $sinceAt = Carbon::parse($since);
        } catch (\Throwable $e) {
            return response()->json($stamp + [
                'mode' => 'delta',
                'items' => [],
                'removed' => [],
                'full' => true,
            ])->header('Cache-Control', 'no-store');
        }

        $changedQuery = Item::query()
            ->visible()
            ->where(function ($query) use ($sinceAt, $sinceBarcode) {
                $query->where('items.updated_at', '>=', $sinceAt);
                if ($sinceBarcode > 0) {
                    $query->orWhereExists(function ($barcodeQuery) use ($sinceBarcode) {
                        $barcodeQuery->from('item_barcodes')
                            ->whereColumn('item_barcodes.item_id', 'items.id')
                            ->where('item_barcodes.id', '>', $sinceBarcode);
                    });
                }
            });

        $changedCount = (clone $changedQuery)->count();
        $maxDelta = self::CHUNK * 2;

        if ($changedCount > $maxDelta) {
            return response()->json($stamp + [
                'mode' => 'delta',
                'items' => [],
                'removed' => [],
                'full' => true,
                'changed_count' => $changedCount,
            ])->header('Cache-Control', 'no-store');
        }

        $items = $this->rowQuery()
            ->where(function ($query) use ($sinceAt, $sinceBarcode) {
                $query->where('items.updated_at', '>=', $sinceAt);
                if ($sinceBarcode > 0) {
                    $query->orWhereExists(function ($barcodeQuery) use ($sinceBarcode) {
                        $barcodeQuery->from('item_barcodes')
                            ->whereColumn('item_barcodes.item_id', 'items.id')
                            ->where('item_barcodes.id', '>', $sinceBarcode);
                    });
                }
            })
            ->orderBy('items.id')
            ->get();

        $removed = Item::query()
            ->where('updated_at', '>=', $sinceAt)
            ->whereNotIn('id', Item::query()->visible()->select('id'))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        return response()->json($stamp + [
            'mode' => 'delta',
            'items' => $this->formatRows($items),
            'removed' => $removed,
            'full' => false,
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * @return list<array{0: int, 1: string, 2: string, 3: string, 4: string, 5: float, 6: float|null, 7: int, 8: string, 9: string, 10: string, 11: string, 12: string}>
     */
    private function rows(int $page): array
    {
        $items = $this->rowQuery()
            ->orderBy('items.id')
            ->forPage($page, self::CHUNK)
            ->get();

        return $this->formatRows($items);
    }

    private function rowQuery()
    {
        return Item::query()
            ->visible()
            ->leftJoin('categories', 'categories.id', '=', 'items.category_id')
            ->select([
                'items.id',
                'items.name',
                'items.display_name',
                'items.slug',
                'items.pos_item_id',
                'items.selling_price',
                'items.discount_percentage',
                'items.discount_is_active',
                'items.discount_starts_at',
                'items.discount_ends_at',
                'items.image_url',
                'items.quantity',
                'items.parent_item_number',
                'items.unit_quantity',
                'items.unit_quantity_override',
                'items.stock_status',
                'categories.name as category_name',
                'categories.slug as category_slug',
            ])
            ->selectSub(function ($query) {
                $query->from('items as parents')
                    ->whereColumn('parents.pos_item_id', 'items.parent_item_number')
                    ->orderBy('parents.id')
                    ->limit(1)
                    ->select('parents.quantity');
            }, 'parent_quantity')
            ->selectSub(function ($query) {
                $query->from('items as parents')
                    ->whereColumn('parents.pos_item_id', 'items.parent_item_number')
                    ->orderBy('parents.id')
                    ->limit(1)
                    ->select('parents.image_url');
            }, 'parent_image_url');
    }

    /**
     * @param  \Illuminate\Support\Collection<int, object>  $items
     * @return list<array{0: int, 1: string, 2: string, 3: string, 4: string, 5: float, 6: float|null, 7: int, 8: string, 9: string, 10: string, 11: string, 12: string}>
     */
    private function formatRows($items): array
    {
        $packStock = Item::packStockEnabled();

        $barcodes = DB::table('item_barcodes')
            ->whereIn('item_id', $items->pluck('id'))
            ->get(['item_id', 'barcode_value'])
            ->groupBy('item_id');

        return $items->map(function ($item) use ($barcodes, $packStock) {
            $name = (string) $item->name;
            $display = (string) ($item->display_name ?? '');
            $price = (float) $item->selling_price;
            $codes = $barcodes->get($item->id, collect())->pluck('barcode_value')->filter()->implode('|');
            $stock = $this->stock($item, $packStock);

            return [
                (int) $item->id,
                $name,
                ($display !== '' && $display !== $name) ? $display : '',
                (string) $item->slug,
                (string) $item->pos_item_id,
                $price,
                $this->discountPrice($item, $price),
                $stock,
                (string) ($item->category_name ?? ''),
                (string) ($item->category_slug ?? ''),
                $this->imagePath($item),
                $codes,
                Item::stockStatusForQuantity($stock),
            ];
        })->all();
    }

    private function imagePath(object $item): string
    {
        $own = trim((string) ($item->getRawOriginal('image_url') ?? ''));
        if ($own !== '') {
            return $own;
        }

        return trim((string) ($item->parent_image_url ?? ''));
    }

    private function discountPrice(object $item, float $price): ?float
    {
        if (! $item->discount_is_active || ! $item->discount_percentage) {
            return null;
        }

        $now = now();
        if ($item->discount_starts_at && $now->lt(Carbon::parse($item->discount_starts_at))) {
            return null;
        }
        if ($item->discount_ends_at && $now->gt(Carbon::parse($item->discount_ends_at))) {
            return null;
        }

        return round($price * (1 - (float) $item->discount_percentage / 100), 2);
    }

    private function stock(object $item, bool $packStock): int
    {
        $own = max(0, (int) $item->quantity);
        if ($item->parent_item_number === null || $item->parent_item_number === '') {
            return $own;
        }

        $parent = max(0, (int) ($item->parent_quantity ?? $own));
        if (! $packStock) {
            return $parent;
        }

        $pack = (int) ($item->unit_quantity_override ?? 0);
        if ($pack < 1) {
            $pack = max(1, (int) $item->unit_quantity);
        }

        return $pack <= 1 ? $parent : intdiv($parent, $pack);
    }
}
