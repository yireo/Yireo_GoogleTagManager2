<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Tag\Product;

use Magento\Catalog\Model\Product;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Tag\Product\CurrentPrice;
use Yireo\GoogleTagManager2\Util\GetCurrentProduct;
use Yireo\GoogleTagManager2\Util\PriceFormatter;
use Yireo\GoogleTagManager2\Util\ProductPriceResolver;

final class CurrentPriceTest extends TestCase
{
    private GetCurrentProduct&MockObject $getCurrentProduct;
    private PriceFormatter&MockObject $priceFormatter;
    private ProductPriceResolver&MockObject $productPriceResolver;

    protected function setUp(): void
    {
        $this->getCurrentProduct = $this->createMock(GetCurrentProduct::class);
        $this->priceFormatter = $this->createMock(PriceFormatter::class);
        $this->productPriceResolver = $this->createMock(ProductPriceResolver::class);
    }

    public function testReturnsFormattedFinalPrice(): void
    {
        $product = $this->createMock(Product::class);
        $this->getCurrentProduct->method('get')->willReturn($product);
        $this->productPriceResolver->expects($this->once())
            ->method('getFinalPrice')
            ->with($product)
            ->willReturn(19.995);
        $this->priceFormatter->expects($this->once())
            ->method('format')
            ->with($this->identicalTo(19.995))
            ->willReturn(20.0);

        $this->assertSame(20.0, $this->createCurrentPrice()->get());
    }

    public function testPropagatesMissingProductWithoutFormatting(): void
    {
        $this->getCurrentProduct->method('get')->willThrowException(new NoSuchEntityException());
        $this->priceFormatter->expects($this->never())->method('format');
        $this->expectException(NoSuchEntityException::class);

        $this->createCurrentPrice()->get();
    }

    private function createCurrentPrice(): CurrentPrice
    {
        return new CurrentPrice($this->getCurrentProduct, $this->priceFormatter, $this->productPriceResolver);
    }
}
