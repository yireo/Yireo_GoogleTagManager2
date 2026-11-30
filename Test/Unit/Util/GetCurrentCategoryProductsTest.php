<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Util;

use Magento\Catalog\Api\Data\ProductInterface;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Util\GetCurrentCategoryProducts;

class GetCurrentCategoryProductsTest extends TestCase
{
    public function testProductsAreStoredByIdInInsertionOrder(): void
    {
        $products = new GetCurrentCategoryProducts();
        $first = $this->createProduct(42);
        $second = $this->createProduct(17);

        $products->addProduct($first);
        $products->addProduct($second);

        $this->assertSame([42 => $first, 17 => $second], $products->getProducts());
    }

    public function testAddingTheSameIdReplacesTheExistingProduct(): void
    {
        $products = new GetCurrentCategoryProducts();
        $other = $this->createProduct(17);
        $replacement = $this->createProduct(42);

        $products->addProduct($this->createProduct(42));
        $products->addProduct($other);
        $products->addProduct($replacement);

        $this->assertSame([42 => $replacement, 17 => $other], $products->getProducts());
    }

    private function createProduct(int $id): ProductInterface
    {
        $product = $this->createMock(ProductInterface::class);
        $product->method('getId')->willReturn($id);

        return $product;
    }
}
