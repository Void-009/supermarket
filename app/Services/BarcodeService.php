<?php

namespace App\Services;

use App\Models\Order;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class BarcodeService
{
    public function generateBarcodeString(Order $order): string
    {
        $items = $order->items;
        $parts = ['MDS', "O{$order->id}"];

        foreach ($items as $item) {
            $posItemId = $item->item?->pos_item_id ?? $item->item_id;
            $parts[] = "{$posItemId}x{$item->quantity}";
        }

        return implode('-', $parts);
    }

    public function generateQrData(Order $order): array
    {
        $items = $order->items->map(function ($item) {
            return [
                'id' => $item->item?->pos_item_id ?? $item->item_id,
                'qty' => $item->quantity,
            ];
        })->toArray();

        return [
            'store' => 'MDS',
            'order' => $order->id,
            'items' => $items,
        ];
    }

    public function generateQrCodeImage(Order $order): string
    {
        $qrData = $this->generateQrData($order);
        $jsonPayload = json_encode($qrData, JSON_UNESCAPED_SLASHES);

        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'eccLevel' => EccLevel::M,
            'scale' => 8,
            'returnResource' => false,
            'outputBase64' => false,
        ]);

        $qrcode = new QRCode($options);
        $rawImage = $qrcode->render($jsonPayload);

        return $rawImage;
    }

    /**
     * Payload a counter scanner should read for one order line.
     *
     * Quantity comes first: {qty}*{pos id}, for example 2*1070.
     * A variation keeps the @ inside the id, for example 7*7078@564.
     */
    public function posScanCode(?string $posItemId, int $quantity): ?string
    {
        $posItemId = trim((string) $posItemId);
        if ($posItemId === '' || $quantity < 1) {
            return null;
        }

        return $quantity.'*'.$posItemId;
    }

    /**
     * Every line of an order in one scan.
     *
     * 1*1070@4907,1*1068,1*7074
     * Split on the comma, then on the first *. The number before * is the quantity.
     * A variation id keeps its @.
     */
    public function posBatchCode(iterable $codes): ?string
    {
        $parts = [];

        foreach ($codes as $code) {
            $code = trim((string) $code);
            if ($code !== '') {
                $parts[] = $code;
            }
        }

        return $parts === [] ? null : implode(',', $parts);
    }

    /**
     * The online order number, then the item list.
     *
     * #32|2*1070,3*1070@4
     * Digits between # and | are the order. Everything after | is the batch:
     * split on the comma, then on the first *. A second scan of the same
     * order number is a repeat sale.
     */
    public function posOrderCode(int|string $orderId, iterable $codes): ?string
    {
        $batch = $this->posBatchCode($codes);
        $orderId = trim((string) $orderId);

        if ($batch === null || $orderId === '' || ! ctype_digit($orderId)) {
            return null;
        }

        return '#'.$orderId.'|'.$batch;
    }

    public function code128Svg(string $text): ?string
    {
        return Code128::svg($text);
    }
}
