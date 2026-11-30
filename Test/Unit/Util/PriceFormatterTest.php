<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Util;

use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Util\PriceFormatter;

class PriceFormatterTest extends TestCase
{
    /** @dataProvider prices */
    public function testFormatsPriceAsFloatRoundedToTwoDecimals(float $price, float $expected): void
    {
        $this->assertSame($expected, (new PriceFormatter())->format($price));
    }

    public static function prices(): array
    {
        return [
            'zero' => [0.0, 0.0],
            'rounds down' => [13.124, 13.12],
            'rounds halfway up' => [2.125, 2.13],
            'rounds negative halfway away from zero' => [-2.125, -2.13],
            'does not insert grouping separators' => [12345.678, 12345.68],
        ];
    }
}
