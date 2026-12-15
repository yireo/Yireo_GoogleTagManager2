<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Mapper;

use Magento\Catalog\Api\Data\CategoryInterface;
use Magento\Catalog\Model\Product;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\Config;
use Yireo\GoogleTagManager2\DataLayer\Mapper\ProductDataMapper;
use Yireo\GoogleTagManager2\Util\Attribute\GetAttributeValue;
use Yireo\GoogleTagManager2\Util\CategoryProvider;
use Yireo\GoogleTagManager2\Util\PriceFormatter;
use Yireo\GoogleTagManager2\Util\ProductPriceResolver;

final class ProductDataMapperTest extends TestCase
{
    public function testMapsNumericCategoryIdAsAStringListId(): void
    {
        $category = $this->createMock(CategoryInterface::class);
        $category->method('getId')->willReturn(42);
        $category->method('getName')->willReturn('Watches');
        $categoryProvider = $this->createMock(CategoryProvider::class);
        $categoryProvider->method('getFirstByProduct')->willReturn($category);
        $mapper = new ProductDataMapper(
            $this->createMock(Config::class),
            $this->createMock(GetAttributeValue::class),
            $categoryProvider,
            new PriceFormatter(),
            $this->createMock(ProductPriceResolver::class),
            ['item_id' => 'item_sku']
        );

        $data = $mapper->mapByProduct($this->createMock(Product::class));

        self::assertSame('42', $data['item_list_id']);
        self::assertSame('Watches', $data['item_list_name']);
    }
}
