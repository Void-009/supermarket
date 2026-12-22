<?php

namespace App\Services;

use App\Models\Order;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class BarcodeService
{
    /**
     * Multi-item sale payload the register reads in one scan.
     *
     * BSALE:6905@6403,32800,1;12084,200,2
     * Each piece is the stored POS code, the online unit price, then quantity.
     * A variation keeps item_id@quantity_unit_id. Delivery fee is left off.
     */
    public function generateBarcodeString(Order $order): string
    {
        return $this->bsalePayload($order) ?? '';
    }

    public function generateQrCodeImage(Order $order): string
    {
        $payload = $this->generateBarcodeString($order);

        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'eccLevel' => EccLevel::M,
            'scale' => 8,
            'returnResource' => false,
            'outputBase64' => false,
        ]);

        $qrcode = new QRCode($options);

        return $qrcode->render($payload !== '' ? $payload : 'BSALE:');
    }

    /**
     * One order line as code,price,qty.
     *
     * The code is the same POS id already printed on the order: 1070 or 6905@6403.
     * Price is whole naira with no thousands separators.
     */
    public function bsaleLine(?string $posItemId, mixed $unitPrice, int $quantity): ?string
    {
        $posItemId = trim((string) $posItemId);
        if ($posItemId === '' || $quantity < 1) {
            return null;
        }

        $price = (int) round((float) str_replace(',', '', (string) $unitPrice));

        return $posItemId.','.$price.','.$quantity;
    }

    /**
     * Every priced line of an order, joined for one Sales scan.
     */
    public function bsalePayload(Order $order): ?string
    {
        $parts = [];

        foreach ($order->items as $line) {
            $code = $this->bsaleLine(
                $line->item?->pos_item_id,
                $line->price_at_order,
                (int) $line->quantity
            );

            if ($code !== null) {
                $parts[] = $code;
            }
        }

        return $parts === [] ? null : 'BSALE:'.implode(';', $parts);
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
