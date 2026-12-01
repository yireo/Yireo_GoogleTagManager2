<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Util;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Tax\Model\Config as TaxConfig;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\Source\ItemPriceTaxMode;
use Yireo\GoogleTagManager2\Util\ItemPriceResolver;

final class ItemPriceResolverTest extends TestCase
{
    /** @dataProvider modes */
    public function testIncludesTax(?string $taxMode, int $displayType, bool $expected): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnMap([
            [ItemPriceResolver::XML_PATH_ITEM_PRICE_TAX_MODE, ScopeInterface::SCOPE_STORE, 3, $taxMode],
            [TaxConfig::CONFIG_XML_PATH_PRICE_DISPLAY_TYPE, ScopeInterface::SCOPE_STORE, 3, $displayType],
        ]);

        self::assertSame($expected, (new ItemPriceResolver($scopeConfig))->includesTax(3));
    }

    public static function modes(): array
    {
        return [
            'display, excluding tax' => [ItemPriceTaxMode::DISPLAY, TaxConfig::DISPLAY_TYPE_EXCLUDING_TAX, false],
            'display, including tax' => [ItemPriceTaxMode::DISPLAY, TaxConfig::DISPLAY_TYPE_INCLUDING_TAX, true],
            'display, both' => [ItemPriceTaxMode::DISPLAY, TaxConfig::DISPLAY_TYPE_BOTH, false],
            'not configured, including tax' => [null, TaxConfig::DISPLAY_TYPE_INCLUDING_TAX, true],
            'excluding tax, excluding tax' => [ItemPriceTaxMode::EXCLUDING_TAX, TaxConfig::DISPLAY_TYPE_EXCLUDING_TAX, false],
            'excluding tax, including tax' => [ItemPriceTaxMode::EXCLUDING_TAX, TaxConfig::DISPLAY_TYPE_INCLUDING_TAX, false],
            'excluding tax, both' => [ItemPriceTaxMode::EXCLUDING_TAX, TaxConfig::DISPLAY_TYPE_BOTH, false],
            'including tax, excluding tax' => [ItemPriceTaxMode::INCLUDING_TAX, TaxConfig::DISPLAY_TYPE_EXCLUDING_TAX, true],
            'including tax, including tax' => [ItemPriceTaxMode::INCLUDING_TAX, TaxConfig::DISPLAY_TYPE_INCLUDING_TAX, true],
            'including tax, both' => [ItemPriceTaxMode::INCLUDING_TAX, TaxConfig::DISPLAY_TYPE_BOTH, true],
        ];
    }
}
