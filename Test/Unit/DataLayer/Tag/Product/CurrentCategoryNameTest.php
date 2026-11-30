<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Tag\Product;

use Magento\Catalog\Model\Product;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Tag\Product\CurrentCategoryName;
use Yireo\GoogleTagManager2\DataLayer\Tag\Product\ProductCategory;
use Yireo\GoogleTagManager2\Util\GetCurrentProduct;

final class CurrentCategoryNameTest extends TestCase
{
    private GetCurrentProduct&MockObject $getCurrentProduct;
    private ProductCategory&MockObject $productCategory;

    protected function setUp(): void
    {
        $this->getCurrentProduct = $this->createMock(GetCurrentProduct::class);
        $this->productCategory = $this->createMock(ProductCategory::class);
    }

    public function testReturnsCategoryNameForCurrentProduct(): void
    {
        $product = $this->createMock(Product::class);
        $this->getCurrentProduct->method('get')->willReturn($product);
        $this->productCategory->expects($this->once())
            ->method('setProduct')
            ->with($this->identicalTo($product))
            ->willReturnSelf();
        $this->productCategory->method('get')->willReturn('Outdoor Shoes');

        $tag = new CurrentCategoryName($this->getCurrentProduct, $this->productCategory);

        $this->assertSame('Outdoor Shoes', $tag->get());
    }

    public function testPropagatesMissingProductWithoutResolvingCategory(): void
    {
        $this->getCurrentProduct->method('get')->willThrowException(new NoSuchEntityException());
        $this->productCategory->expects($this->never())->method('setProduct');
        $this->productCategory->expects($this->never())->method('get');
        $this->expectException(NoSuchEntityException::class);

        (new CurrentCategoryName($this->getCurrentProduct, $this->productCategory))->get();
    }
}
