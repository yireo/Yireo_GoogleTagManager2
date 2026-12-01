<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Util;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Pricing\Price\FinalPrice;
use Magento\Framework\Pricing\Amount\AmountInterface;
use Magento\Framework\Pricing\Price\PriceInterface;
use Magento\Framework\Pricing\PriceInfoInterface;
use Magento\Tax\Api\TaxCalculationInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Util\ItemPriceResolver;
use Yireo\GoogleTagManager2\Util\ProductPriceResolver;

final class ProductPriceResolverTest extends TestCase
{
    private ItemPriceResolver&MockObject $itemPriceResolver;
    private TaxCalculationInterface&MockObject $taxCalculation;

    protected function setUp(): void
    {
        $this->itemPriceResolver = $this->createMock(ItemPriceResolver::class);
        $this->taxCalculation = $this->createMock(TaxCalculationInterface::class);
    }

    public function testReturnsPriceExcludingTax(): void
    {
        $this->itemPriceResolver->method('includesTax')->willReturn(false);
        $this->taxCalculation->expects($this->never())->method('getCalculatedRate');

        $this->assertSame(10.0, $this->createResolver()->getFinalPrice($this->createProduct(10.0, 2.1)));
    }

    public function testAddsTaxAdjustmentOfDisplayedPrice(): void
    {
        $this->itemPriceResolver->method('includesTax')->willReturn(true);
        $this->taxCalculation->expects($this->never())->method('getCalculatedRate');

        $this->assertSame(12.1, $this->createResolver()->getFinalPrice($this->createProduct(10.0, 2.1)));
    }

    public function testCalculatesTaxWhenDisplayedPriceHasNoTax(): void
    {
        $this->itemPriceResolver->method('includesTax')->willReturn(true);
        $this->taxCalculation->expects($this->once())
            ->method('getCalculatedRate')
            ->with(2)
            ->willReturn(21.0);

        $price = $this->createResolver()->getFinalPrice($this->createProduct(10.0, null));
        $this->assertEqualsWithDelta(12.1, $price, 0.00001);
    }

    private function createResolver(): ProductPriceResolver
    {
        return new ProductPriceResolver($this->itemPriceResolver, $this->taxCalculation);
    }

    private function createProduct(float $baseAmount, ?float $taxAdjustment): Product
    {
        $amount = $this->createMock(AmountInterface::class);
        $amount->method('getBaseAmount')->willReturn($baseAmount);
        $amount->method('hasAdjustment')->with('tax')->willReturn($taxAdjustment !== null);
        $amount->method('getAdjustmentAmount')->with('tax')->willReturn($taxAdjustment);

        $price = $this->createMock(PriceInterface::class);
        $price->method('getAmount')->willReturn($amount);
        $priceInfo = $this->createMock(PriceInfoInterface::class);
        $priceInfo->method('getPrice')->with(FinalPrice::PRICE_CODE)->willReturn($price);

        $product = $this->createPartialMock(Product::class, ['getPriceInfo']);
        $product->method('getPriceInfo')->willReturn($priceInfo);
        $product->setData('tax_class_id', '2');

        return $product;
    }
}
