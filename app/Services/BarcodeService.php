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
     * A normal item is {pos id}*{qty}, for example 1070*2.
     * A variation already stores its POS id with @, for example 1070@4,
     * so the same rule produces 1070@4*2. The quantity is never folded
     * into the @ segment.
     */
    public function posScanCode(?string $posItemId, int $quantity): ?string
    {
        $posItemId = trim((string) $posItemId);
        if ($posItemId === '' || $quantity < 1) {
            return null;
        }

        return $posItemId.'*'.$quantity;
    }

    /**
     * Every line of an order in one scan.
     *
     * 1070@4907*1,1068*1,7074*1
     * Split on the comma, then on *. The number after * is the quantity.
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

    public function code128Svg(string $text): ?string
    {
        return Code128::svg($text);
    }
}
