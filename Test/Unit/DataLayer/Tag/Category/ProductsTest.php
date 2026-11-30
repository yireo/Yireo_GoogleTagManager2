<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Tag\Category;

use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\Config;
use Yireo\GoogleTagManager2\DataLayer\Mapper\ProductDataMapper;
use Yireo\GoogleTagManager2\DataLayer\Tag\Category\Products;
use Yireo\GoogleTagManager2\Util\GetCurrentCategory;
use Yireo\GoogleTagManager2\Util\GetCurrentCategoryProducts;

final class ProductsTest extends TestCase
{
    private GetCurrentCategoryProducts&MockObject $getCurrentCategoryProducts;
    private GetCurrentCategory&MockObject $getCurrentCategory;
    private ProductDataMapper&MockObject $productDataMapper;
    private Config&MockObject $config;
    private Products $tag;

    protected function setUp(): void
    {
        $this->getCurrentCategoryProducts = $this->createMock(GetCurrentCategoryProducts::class);
        $this->getCurrentCategory = $this->createMock(GetCurrentCategory::class);
        $this->productDataMapper = $this->createMock(ProductDataMapper::class);
        $this->config = $this->createMock(Config::class);
        $this->tag = new Products(
            $this->getCurrentCategoryProducts,
            $this->getCurrentCategory,
            $this->productDataMapper,
            $this->config
        );
    }

    public function testReturnsNoProductsForPageOnlyCategory(): void
    {
        $category = $this->createMock(Category::class);
        $category->method('getDisplayMode')->willReturn(Category::DM_PAGE);
        $this->getCurrentCategory->method('get')->willReturn($category);
        $this->getCurrentCategoryProducts->expects($this->never())->method('getProducts');
        $this->productDataMapper->expects($this->never())->method('mapByProduct');

        $this->assertSame([], $this->tag->get());
    }

    /**
     * @dataProvider categoryProductLimits
     */
    public function testMapsProductsWithinLimitWithOneBasedIndexesAndUnitQuantities(
        int $limit,
        array $expected
    ): void {
        $category = $this->createMock(Category::class);
        $category->method('getDisplayMode')->willReturn(Category::DM_MIXED);
        $this->getCurrentCategory->method('get')->willReturn($category);
        $this->config->method('getMaximumCategoryProducts')->willReturn($limit);

        $products = [];
        foreach ([27, 16, 48] as $id) {
            $product = $this->getMockBuilder(Product::class)
                ->disableOriginalConstructor()
                ->onlyMethods(['getId'])
                ->getMock();
            $product->method('getId')->willReturn($id);
            $products[$id] = $product;
        }

        $this->getCurrentCategoryProducts->method('getProducts')->willReturn($products);
        $this->productDataMapper->expects($this->exactly(count($expected)))
            ->method('mapByProduct')
            ->willReturnCallback(function (Product $product) use ($category): array {
                $this->assertSame($category, $product->getCategory());

                return ['item_id' => 'sku-' . $product->getId(), 'quantity' => 9, 'index' => 99];
            });

        $this->assertSame($expected, $this->tag->get());
    }

    public static function categoryProductLimits(): array
    {
        $first = ['item_id' => 'sku-27', 'quantity' => 1, 'index' => 1];
        $second = ['item_id' => 'sku-16', 'quantity' => 1, 'index' => 2];
        $third = ['item_id' => 'sku-48', 'quantity' => 1, 'index' => 3];

        return [
            'positive maximum' => [2, [$first, $second]],
            'zero is unlimited' => [0, [$first, $second, $third]],
        ];
    }
}
