<?php

namespace App\Services;

/**
 * Code 128, set B. This is the linear barcode a counter scanner reads.
 * Digits, "*" and "@" all sit in set B, which covers 1070*2 and 1070@4*2.
 */
class Code128
{
    /**
     * Bar/space widths for symbols 0–105, then the stop pattern (index 106)
     * with its termination bar already included.
     *
     * @var list<string>
     */
    private const PATTERNS = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
        '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
        '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
        '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
        '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
        '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
        '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
        '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
        '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
    ];

    /**
     * @return list<int>
     */
    public static function symbols(string $text): array
    {
        if ($text === '' || preg_match('/[^\x20-\x7E]/', $text)) {
            throw new \InvalidArgumentException('Code 128 set B only encodes printable ASCII.');
        }

        $symbols = [104];
        $sum = 104;
        $weight = 1;
        $length = strlen($text);

        for ($i = 0; $i < $length; $i++) {
            $value = ord($text[$i]) - 32;
            $symbols[] = $value;
            $sum += $value * $weight;
            $weight++;
        }

        $symbols[] = $sum % 103;
        $symbols[] = 106;

        return $symbols;
    }

    public static function svg(string $text): ?string
    {
        try {
            $symbols = self::symbols($text);
        } catch (\InvalidArgumentException) {
            return null;
        }

        $quiet = 10;
        $x = $quiet;
        $height = 70;
        $bars = '';

        foreach ($symbols as $symbol) {
            $drawBar = true;
            foreach (str_split(self::PATTERNS[$symbol]) as $module) {
                $width = (int) $module;
                if ($drawBar) {
                    $bars .= '<rect x="'.$x.'" y="0" width="'.$width.'" height="'.$height.'" fill="#000"/>';
                }
                $x += $width;
                $drawBar = ! $drawBar;
            }
        }

        $x += $quiet;

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$x.' '.$height.'" preserveAspectRatio="none" shape-rendering="crispEdges" role="img" aria-label="Barcode">'
            .'<rect width="100%" height="100%" fill="#fff"/>'
            .$bars
            .'</svg>';
    }
}
