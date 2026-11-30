<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Tag\Product;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Pricing\Price\FinalPrice;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Pricing\Price\PriceInterface;
use Magento\Framework\Pricing\PriceInfoInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Tag\Product\CurrentPrice;
use Yireo\GoogleTagManager2\Util\GetCurrentProduct;
use Yireo\GoogleTagManager2\Util\PriceFormatter;

final class CurrentPriceTest extends TestCase
{
    private GetCurrentProduct&MockObject $getCurrentProduct;
    private PriceFormatter&MockObject $priceFormatter;

    protected function setUp(): void
    {
        $this->getCurrentProduct = $this->createMock(GetCurrentProduct::class);
        $this->priceFormatter = $this->createMock(PriceFormatter::class);
    }

    public function testReturnsFormattedFinalPrice(): void
    {
        $price = $this->createMock(PriceInterface::class);
        $price->method('getValue')->willReturn('19.995');
        $priceInfo = $this->createMock(PriceInfoInterface::class);
        $priceInfo->expects($this->once())->method('getPrice')->with(FinalPrice::PRICE_CODE)->willReturn($price);
        $product = $this->createMock(Product::class);
        $product->method('getPriceInfo')->willReturn($priceInfo);
        $this->getCurrentProduct->method('get')->willReturn($product);
        $this->priceFormatter->expects($this->once())
            ->method('format')
            ->with($this->identicalTo(19.995))
            ->willReturn(20.0);

        $this->assertSame(20.0, (new CurrentPrice($this->getCurrentProduct, $this->priceFormatter))->get());
    }

    public function testPropagatesMissingProductWithoutFormatting(): void
    {
        $this->getCurrentProduct->method('get')->willThrowException(new NoSuchEntityException());
        $this->priceFormatter->expects($this->never())->method('format');
        $this->expectException(NoSuchEntityException::class);

        (new CurrentPrice($this->getCurrentProduct, $this->priceFormatter))->get();
    }
}
