<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use App\Services\ScanMatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SearchController extends Controller
{
    /**
     * Barcode first. The client can send `by=id` or `by=code` for an exact
     * lookup. Plain words and numbers search names and return every match.
     */
    public function search(Request $request): JsonResponse
    {
        $query = trim($request->input("query", $request->input("q", "")));
        $mode = $this->resolveMode($request->input("by"), $query);

        // Barcode / item-ID lookups resolve to a single row, so a small cap is
        // harmless there. Text search must return every match: someone typing
        // "oil" expects the whole list (593 items in this catalogue), not the
        // first 10. Only apply a limit when the caller actually asked for one.
        $requested = $request->input("limit");
        $limit = $requested === null || $requested === ""
            ? null
            : max(1, min(500, (int) $requested));

        if (strlen($query) < 1) {
            return response()->json(["items" => [], "mode" => $mode, "total" => 0]);
        }

        if (mb_strlen($query) > 80) {
            return response()->json(["items" => [], "mode" => $mode, "total" => 0]);
        }

        // A camera reading, a shelf number, or a till code (1070*2) resolves
        // to one item before any name search. pos_item_id is preferred over the
        // internal id, because 1070 is the number printed on the label.
        $scan = app(ScanMatch::class)->find($query);
        if ($scan) {
            return response()->json([
                "items" => [$this->formatItem($scan["item"])],
                "exact_match" => true,
                "mode" => $scan["mode"],
                "quantity" => $scan["quantity"],
                "total" => 1,
            ]);
        }

        // The client told us this is a barcode or an item ID, so an exact lookup
        // is all it wants. Stop before the LIKE scans.
        if ($mode === "barcode" || $mode === "id" || $mode === "code") {
            return response()->json([
                "items" => [],
                "exact_match" => false,
                "mode" => $mode,
                "quantity" => 1,
                "total" => 0,
            ]);
        }

        // 3. Search names with collapsed spaces, including variation names.
        // A child hit is shown as its parent so the shop grid and the app
        // open the sellable family instead of a dummy-stock variation row.
        $needle = Item::searchNeedle($query);
        $like = '%'.Item::escapeLike($needle).'%';
        $barcodeNeedle = mb_strtolower($query);

        $matchIds = DB::table("items")
            ->where("items.is_visible_online", true)
            ->where("items.hidden_by_admin", false)
            ->whereNull("items.pos_missing_since")
            ->whereIn("items.category_id", Category::activeCategoryTreeIds())
            ->where(function ($q) use ($like, $barcodeNeedle, $query) {
                $q->whereRaw(Item::collapsedSql("items.name")." LIKE ?", [$like])
                  ->orWhereRaw(Item::collapsedSql("items.display_name")." LIKE ?", [$like]);

                // MariaDB rejects LIMIT inside an IN/ANY subquery
                // (error 1235), so this subquery must stay unbounded. It is also
                // only worth running for queries that contain a digit: a plain
                // word appears inside plenty of barcodes and only adds noise
                // and scan cost. The outer limit($limit) still caps the response.
                if (preg_match("/\d/", $barcodeNeedle) === 1 && mb_strlen($barcodeNeedle) >= 3) {
                    $q->orWhereIn("items.id", function ($bq) use ($barcodeNeedle) {
                        $bq->select("item_id")
                           ->from("item_barcodes")
                           ->where("barcode_value", "like", "%{$barcodeNeedle}%");
                    });
                }
            })
            ->pluck("items.id");

        $matches = Item::query()
            ->visible()
            ->whereIn("id", $matchIds)
            ->with(["category", "parentItem", "variations.parentItem"])
            ->get();

        $resolved = collect();
        foreach ($matches as $item) {
            $shown = $item;
            if ($item->isVariation() && $item->parentItem && $item->parentItem->visibleInStore()) {
                $shown = $item->parentItem;
                $shown->loadMissing(["category", "variations.parentItem"]);
            }
            $resolved[$shown->id] = $shown;
        }

        $categorySlug = $request->filled("category") ? (string) $request->category : null;
        $results = $resolved->values()
            ->sortBy(function (Item $item) use ($categorySlug) {
                $imageMissing = trim((string) $item->getRawOriginal("image_url")) === '' ? 1 : 0;
                $categoryRank = $categorySlug && $item->category?->slug === $categorySlug ? 0 : 1;

                return [$categoryRank, $imageMissing, mb_strtolower($item->name)];
            })
            ->when($limit !== null, fn ($rows) => $rows->take($limit))
            ->map(fn (Item $item) => $this->formatItem($item))
            ->values();

        return response()->json(["items" => $results, "exact_match" => false, "mode" => $mode, "total" => $results->count()]);
    }

    /**
     * Decide how a query should be interpreted.
     *
     * 12+ digits  -> barcode
     * explicit by=id or by=code stays an exact lookup
     * words and shorter numbers stay text so every name or code match is returned
     */
    private function resolveMode(?string $by, string $query): string
    {
        if ($by === "barcode" || $by === "id" || $by === "code") {
            return $by;
        }

        if (preg_match("/^\d{12,}$/", $query)) {
            return "barcode";
        }

        return "text";
    }

    private function formatItem(Item $item): array
    {
        $variations = collect();
        $parent = null;

        if ($item->isVariation() && $item->parent_item_number) {
            $parent = Item::where("pos_item_id", $item->parent_item_number)->first();
            $variations = Item::dedupeVariations(
                Item::where("parent_item_number", $item->parent_item_number)
                    ->orderBy("display_name")
                    ->get()
            );
            if ($variations->doesntContain("id", $item->id)) {
                $variations->prepend($item);
            }
            if ($parent && $variations->doesntContain("id", $parent->id)) {
                $variations->prepend($parent);
            }
        } else {
            $variations = Item::dedupeVariations(
                Item::where("parent_item_number", $item->pos_item_id)
                    ->orderBy("display_name")
                    ->get()
            );
        }

        return [
            "id" => $item->id,
            "name" => $item->name,
            "display_name" => $item->display_name,
            "slug" => $item->slug,
            "selling_price" => (float) $item->selling_price,
            "discount_price" => $item->isDiscounted() ? (float) $item->discount_price : null,
            "image_url" => $item->image_url,
            "stock" => $item->effectiveQuantity(),
            "stock_status" => $item->effectiveStockStatus(),
            "quantity" => $item->effectiveQuantity(),
            "category" => $item->category?->name,
            "is_variation" => $item->isVariation(),
            "is_bulky" => (bool) $item->is_bulky,
            "parent" => $parent ? [
                "id" => $parent->id,
                "name" => $parent->name,
                "display_name" => $parent->display_name,
                "slug" => $parent->slug,
            ] : null,
            "variations" => $variations->map(fn ($v) => $v->isVariation()
                ? $this->variationOption($v)
                : $this->parentOption($v))->values()->all(),
        ];
    }

    private function variationOption(Item $item): array
    {
        return [
            "id" => $item->id,
            "name" => $item->name,
            "display_name" => $item->display_name,
            "slug" => $item->slug,
            "selling_price" => (float) $item->effectivePrice(),
            "compare_at_price" => $item->isDiscounted() ? (float) $item->selling_price : null,
            "image_url" => $item->image_url,
            "stock" => (int) $item->effectiveQuantity(),
            "is_variation" => true,
            "is_bulky" => (bool) $item->is_bulky,
        ];
    }

    private function parentOption(Item $item): array
    {
        return [
            "id" => $item->id,
            "name" => $item->name,
            "display_name" => $item->display_name,
            "slug" => $item->slug,
            "selling_price" => (float) $item->effectivePrice(),
            "compare_at_price" => $item->isDiscounted() ? (float) $item->selling_price : null,
            "image_url" => $item->image_url,
            "stock" => (int) $item->effectiveQuantity(),
            "is_variation" => false,
            "is_bulky" => (bool) $item->is_bulky,
        ];
    }
}
