<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Util;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Configuration\Item\Option\OptionInterface;
use Magento\Quote\Model\Quote\Item as CartItem;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\Config;
use Yireo\GoogleTagManager2\Util\ConfigurableItemVariant;

final class ConfigurableItemVariantTest extends TestCase
{
    /**
     * @dataProvider provideModes
     */
    public function testAddsVariantToConfigurableProductWithChosenChild(bool $useParent, string $itemId): void
    {
        $product = $this->createProduct('configurable', true);

        $this->assertSame(
            ['item_id' => $itemId, 'item_sku' => 'shirt-blue', 'item_variant' => 'shirt-blue'],
            $this->createTarget($useParent)->applyByProduct($product, ['item_id' => 'shirt-blue', 'item_sku' => 'shirt-blue'])
        );
    }

    public function testIgnoresConfigurableProductWithoutChosenChild(): void
    {
        $product = $this->createProduct('configurable', false);

        $this->assertSame(['item_id' => 'shirt'], $this->createTarget(true)->applyByProduct($product, ['item_id' => 'shirt']));
    }

    public function testIgnoresSimpleProduct(): void
    {
        $product = $this->createProduct('simple', true);

        $this->assertSame(['item_id' => 'shirt-blue'], $this->createTarget(true)->applyByProduct($product, ['item_id' => 'shirt-blue']));
    }

    /**
     * @dataProvider provideModes
     */
    public function testAddsVariantToConfigurableCartItem(bool $useParent, string $itemId): void
    {
        $cartItem = $this->createCartItem('configurable', $this->createProduct('configurable', true));

        $this->assertSame(
            ['item_id' => $itemId, 'item_variant' => 'shirt-blue'],
            $this->createTarget($useParent)->applyByCartItem($cartItem, ['item_id' => 'shirt-blue'])
        );
    }

    public static function provideModes(): array
    {
        return [
            'variant mode' => [false, 'shirt-blue'],
            'parent mode' => [true, 'shirt'],
        ];
    }

    public function testIgnoresSimpleCartItem(): void
    {
        $cartItem = $this->createCartItem('simple', $this->createProduct('simple', false));

        $this->assertSame(['item_id' => 'shirt-blue'], $this->createTarget(true)->applyByCartItem($cartItem, ['item_id' => 'shirt-blue']));
    }

    public function testIgnoresConfigurableCartItemWithoutProduct(): void
    {
        $cartItem = $this->createCartItem('configurable', null);

        $this->assertSame(['item_id' => 'shirt-blue'], $this->createTarget(true)->applyByCartItem($cartItem, ['item_id' => 'shirt-blue']));
    }

    private function createTarget(bool $useParent): ConfigurableItemVariant
    {
        $config = $this->createMock(Config::class);
        $config->method('useParentSkuForConfigurableItemId')->willReturn($useParent);

        return new ConfigurableItemVariant($config);
    }

    private function createProduct(string $typeId, bool $hasChosenChild): Product
    {
        $product = $this->getMockBuilder(Product::class)->disableOriginalConstructor()
            ->onlyMethods(['getCustomOption', 'getSku'])->getMock();
        $product->setData(['type_id' => $typeId, 'sku' => 'shirt']);
        $product->method('getCustomOption')->with('simple_product')
            ->willReturn($hasChosenChild ? $this->createMock(OptionInterface::class) : null);
        $product->method('getSku')->willReturn($hasChosenChild ? 'shirt-blue' : 'shirt');

        return $product;
    }

    private function createCartItem(string $productType, ?Product $product): CartItem
    {
        $cartItem = $this->getMockBuilder(CartItem::class)->disableOriginalConstructor()
            ->onlyMethods(['getProduct', 'getProductType'])->getMock();
        $cartItem->setData('sku', 'shirt-blue');
        $cartItem->method('getProductType')->willReturn($productType);
        $cartItem->method('getProduct')->willReturn($product);

        return $cartItem;
    }
}
