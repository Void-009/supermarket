<?php

namespace App\Services;

use App\Models\Item;
use App\Models\ItemBarcode;

/**
 * Turns a camera reading into one catalogue item.
 *
 * The reading can be a product barcode, the POS item id printed on a label
 * (1070 or 1070@4), or a till code that ends with *quantity (1070*2).
 */
class ScanMatch
{
    /**
     * @return array{item: Item, mode: string, quantity: int}|null
     */
    public function find(string $query): ?array
    {
        $raw = trim($query);
        if ($raw === '') {
            return null;
        }

        $directBarcode = $this->barcodeItem($raw);
        if ($directBarcode) {
            return ['item' => $directBarcode, 'mode' => 'barcode', 'quantity' => 1];
        }

        $parsed = $this->parse($raw);

        if ($parsed['code'] !== $raw) {
            $splitBarcode = $this->barcodeItem($parsed['code']);
            if ($splitBarcode) {
                return ['item' => $splitBarcode, 'mode' => 'barcode', 'quantity' => $parsed['quantity']];
            }

            $splitId = $this->posItem($parsed['code']);
            if ($splitId) {
                return ['item' => $splitId, 'mode' => 'id', 'quantity' => $parsed['quantity']];
            }
        }

        if ($this->looksLikeItemId($raw)) {
            $idItem = $this->posItem($raw);
            if ($idItem) {
                return ['item' => $idItem, 'mode' => 'id', 'quantity' => 1];
            }
        }

        $idNeedle = $parsed['code'] !== '' ? $parsed['code'] : $raw;
        if (ctype_digit($idNeedle)) {
            $internal = Item::visible()->with('category')->where('id', $idNeedle)->first();
            if ($internal) {
                return [
                    'item' => $internal,
                    'mode' => 'id',
                    'quantity' => $parsed['code'] !== $raw ? $parsed['quantity'] : 1,
                ];
            }
        }

        return null;
    }

    /**
     * @return array{raw: string, code: string, quantity: int}
     */
    public function parse(string $query): array
    {
        $raw = trim($query);
        $code = $raw;
        $quantity = 1;

        if (preg_match('/^(.+?)\*(\d+)$/', $raw, $m) && trim($m[1]) !== '') {
            $code = trim($m[1]);
            $quantity = max(1, min(999, (int) $m[2]));
        }

        return ['raw' => $raw, 'code' => $code, 'quantity' => $quantity];
    }

    private function barcodeItem(string $value): ?Item
    {
        if ($value === '') {
            return null;
        }

        $barcode = ItemBarcode::where('barcode_value', mb_strtolower($value))
            ->with('item.category')
            ->first();

        $item = $barcode?->item;

        return $item && $item->visibleInStore() ? $item : null;
    }

    private function posItem(string $value): ?Item
    {
        if (!$this->looksLikeItemId($value)) {
            return null;
        }

        return Item::visible()->with('category')->where('pos_item_id', $value)->first();
    }

    private function looksLikeItemId(string $value): bool
    {
        return preg_match('/^\d{1,14}(@\d{1,6})?$/', $value) === 1;
    }
}
