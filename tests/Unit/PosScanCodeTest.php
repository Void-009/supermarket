<?php

namespace Tests\Unit;

use App\Services\BarcodeService;
use App\Services\Code128;
use PHPUnit\Framework\TestCase;

class PosScanCodeTest extends TestCase
{
    public function test_bsale_line_is_code_price_qty(): void
    {
        $service = new BarcodeService;

        $this->assertSame('6905@6403,32800,1', $service->bsaleLine('6905@6403', '32,800.00', 1));
        $this->assertSame('12084,200,2', $service->bsaleLine('12084', 200, 2));
        $this->assertSame('1070@4,800,3', $service->bsaleLine(' 1070@4 ', 800.4, 3));
        $this->assertNull($service->bsaleLine(null, 200, 2));
        $this->assertNull($service->bsaleLine('', 200, 2));
        $this->assertNull($service->bsaleLine('1070', 200, 0));
    }

    public function test_order_103_receipt_payload_keeps_online_prices(): void
    {
        $service = new BarcodeService;
        $parts = [
            $service->bsaleLine('6905@6403', 32800, 1),
            $service->bsaleLine('12084', 200, 2),
            $service->bsaleLine('14828', 2000, 1),
            $service->bsaleLine('647@6046', 9800, 1),
            $service->bsaleLine('7677', 2700, 1),
            $service->bsaleLine('15598', 500, 3),
            $service->bsaleLine('511@1777', 5350, 1),
        ];

        $this->assertSame(
            'BSALE:6905@6403,32800,1;12084,200,2;14828,2000,1;647@6046,9800,1;7677,2700,1;15598,500,3;511@1777,5350,1',
            'BSALE:'.implode(';', $parts)
        );
    }

    public function test_payload_is_quantity_star_pos_id(): void
    {
        $service = new BarcodeService;

        $this->assertSame('2*1070', $service->posScanCode('1070', 2));
        $this->assertSame('1*1070', $service->posScanCode(' 1070 ', 1));
    }

    public function test_variation_keeps_its_at_id_after_the_quantity(): void
    {
        $service = new BarcodeService;

        $this->assertSame('2*1070@4', $service->posScanCode('1070@4', 2));
        $this->assertSame('7*7078@564', $service->posScanCode('7078@564', 7));
    }

    public function test_batch_is_every_line_in_one_code(): void
    {
        $service = new BarcodeService;

        $this->assertSame(
            '2*1070,7*7078@564,1*7074',
            $service->posBatchCode(['2*1070', '7*7078@564', '', null, '1*7074'])
        );
        $this->assertNull($service->posBatchCode([null, '']));
    }

    public function test_order_number_sits_in_front_of_the_item_list(): void
    {
        $service = new BarcodeService;

        $this->assertSame(
            '#32|2*1070,3*1070@4',
            $service->posOrderCode(32, ['2*1070', '3*1070@4'])
        );
        $this->assertSame(
            '#32|2*1070',
            $service->posOrderCode(' 32 ', ['2*1070'])
        );
        $this->assertNull($service->posOrderCode(32, [null, '']));
        $this->assertNull($service->posOrderCode('', ['2*1070']));
    }

    public function test_missing_id_or_quantity_is_not_encoded(): void
    {
        $service = new BarcodeService;

        $this->assertNull($service->posScanCode(null, 2));
        $this->assertNull($service->posScanCode('', 2));
        $this->assertNull($service->posScanCode('1070', 0));
    }

    public function test_code_128_symbols_for_a_quantity_payload(): void
    {
        // 1,0,7,0,*,2 then start B (104), checksum 32, stop (106).
        $this->assertSame(
            [104, 17, 16, 23, 16, 10, 18, 32, 106],
            Code128::symbols('1070*2')
        );
    }

    public function test_at_sign_uses_symbol_32(): void
    {
        $symbols = Code128::symbols('1070@4*2');

        $this->assertSame(104, $symbols[0]);
        $this->assertSame(32, $symbols[5]);
        $this->assertSame(106, $symbols[array_key_last($symbols)]);
    }

    public function test_pattern_table_matches_code_128_set_b(): void
    {
        $patterns = (new \ReflectionClass(Code128::class))->getReflectionConstant('PATTERNS')->getValue();

        $this->assertCount(107, $patterns);
        $this->assertSame('212222', $patterns[0]);
        $this->assertSame('221312', $patterns[10]);
        $this->assertSame('123122', $patterns[16]);
        $this->assertSame('232121', $patterns[32]);
        $this->assertSame('112133', $patterns[42]);
        $this->assertSame('214121', $patterns[90]);
        $this->assertSame('211214', $patterns[104]);
        $this->assertSame('2331112', $patterns[106]);
    }

    public function test_svg_starts_with_the_code_128_start_b_bars(): void
    {
        $svg = Code128::svg('1070*2');

        $this->assertNotNull($svg);
        $this->assertStringContainsString('<rect x="10" y="0" width="2" height="70" fill="#000"/>', $svg);
        $this->assertStringContainsString('<rect x="13" y="0" width="1" height="70" fill="#000"/>', $svg);
        $this->assertStringContainsString('<rect x="16" y="0" width="1" height="70" fill="#000"/>', $svg);
    }
}
