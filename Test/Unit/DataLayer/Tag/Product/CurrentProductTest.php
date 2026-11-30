<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Tag\Product;

use Magento\Catalog\Api\Data\ProductInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Mapper\ProductDataMapper;
use Yireo\GoogleTagManager2\DataLayer\Tag\Product\CurrentProduct;
use Yireo\GoogleTagManager2\Util\GetCurrentProduct;

final class CurrentProductTest extends TestCase
{
    private GetCurrentProduct&MockObject $getCurrentProduct;
    private ProductDataMapper&MockObject $productDataMapper;

    protected function setUp(): void
    {
        $this->getCurrentProduct = $this->createMock(GetCurrentProduct::class);
        $this->productDataMapper = $this->createMock(ProductDataMapper::class);
    }

    public function testMergeMapsResolvedProductByDefault(): void
    {
        $product = $this->createMock(ProductInterface::class);
        $this->getCurrentProduct->expects($this->once())->method('get')->willReturn($product);
        $this->productDataMapper->expects($this->once())
            ->method('mapByProduct')
            ->with($this->identicalTo($product))
            ->willReturn(['item_id' => 'resolved-sku']);
        $tag = new CurrentProduct($this->getCurrentProduct, $this->productDataMapper);

        $this->assertSame(['item_id' => 'resolved-sku'], $tag->merge());
    }

    public function testMergeMapsExplicitProductWithoutResolvingCurrentProduct(): void
    {
        $product = $this->createMock(ProductInterface::class);
        $this->getCurrentProduct->expects($this->never())->method('get');
        $this->productDataMapper->expects($this->once())
            ->method('mapByProduct')
            ->with($this->identicalTo($product))
            ->willReturn(['item_id' => 'explicit-sku']);
        $tag = new CurrentProduct($this->getCurrentProduct, $this->productDataMapper);
        $tag->setProduct($product);

        $this->assertSame($product, $tag->getProduct());
        $this->assertSame(['item_id' => 'explicit-sku'], $tag->merge());
    }
}
