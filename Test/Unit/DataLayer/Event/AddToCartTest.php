<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Event;

use Magento\Catalog\Model\Product;
use Magento\Quote\Model\Quote\Item as CartItem;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Magento\Catalog\Model\Product\Configuration\Item\Option\OptionInterface;
use Yireo\GoogleTagManager2\Config\Config;
use Yireo\GoogleTagManager2\DataLayer\Event\AddToCart;
use Yireo\GoogleTagManager2\DataLayer\Mapper\ProductDataMapper;
use Yireo\GoogleTagManager2\DataLayer\Tag\CurrencyCode;
use Yireo\GoogleTagManager2\Util\ConfigurableItemVariant;
use Yireo\GoogleTagManager2\Util\ItemPriceResolver;
use Yireo\GoogleTagManager2\Util\PriceFormatter;

final class AddToCartTest extends TestCase
{
    private ItemPriceResolver&MockObject $itemPriceResolver;

    protected function setUp(): void
    {
        $this->itemPriceResolver = $this->createMock(ItemPriceResolver::class);
    }

    /**
     * @dataProvider provideQuantities
     */
    public function testReturnsValueForTheEffectiveQuantity(
        int|float|null $quantity,
        int|float $expectedQuantity,
        float $value
    ): void {
        $event = $this->createEvent();
        if (is_float($quantity)) {
            $this->assertSame($event, $event->setFractionalQty($quantity));
        } elseif ($quantity !== null) {
            $this->assertSame($event, $event->setQty($quantity));
        }

        $this->assertSame([
            'event' => 'add_to_cart',
            'ecommerce' => [
                'currency' => 'EUR',
                'value' => $value,
                'items' => [['item_id' => 'SKU-42', 'price' => 12.25, 'quantity' => $expectedQuantity]],
            ],
        ], $event->get());
    }

    public static function provideQuantities(): array
    {
        return [
            'unset quantity' => [null, 1, 12.25],
            'multiple units' => [3, 3, 36.75],
            'decimal quantity' => [2.4, 2.4, 29.4],
            'zero quantity' => [0, 1, 12.25],
            'negative quantity' => [-2, 1, 12.25],
        ];
    }

    /**
     * @dataProvider provideCartItemPrices
     */
    public function testUsesUnitPriceOfCartItemForTierPrices(bool $includesTax, float $price, float $value): void
    {
        $this->itemPriceResolver->expects($this->once())->method('includesTax')->with(3)->willReturn($includesTax);
        $event = $this->createEvent();
        $this->assertSame($event, $event->setCartItem($this->createCartItem(20, 40.0, 48.4)));
        $event->setQty(10);

        $data = $event->get();
        $this->assertSame($price, $data['ecommerce']['items'][0]['price']);
        $this->assertSame(10, $data['ecommerce']['items'][0]['quantity']);
        $this->assertSame($value, $data['ecommerce']['value']);
    }

    public static function provideCartItemPrices(): array
    {
        return [
            'excluding tax' => [false, 2.0, 20.0],
            'including tax' => [true, 2.42, 24.2],
        ];
    }

    /**
     * @dataProvider provideUnusableCartItems
     */
    public function testFallsBackToProductPriceForUnusableCartItem(?float $qty, ?float $rowTotal): void
    {
        $this->itemPriceResolver->method('includesTax')->willReturn(false);
        $event = $this->createEvent();
        $event->setCartItem($qty === null ? null : $this->createCartItem($qty, $rowTotal, $rowTotal))->setQty(2);

        $data = $event->get();
        $this->assertSame(12.25, $data['ecommerce']['items'][0]['price']);
        $this->assertSame(24.5, $data['ecommerce']['value']);
    }

    public static function provideUnusableCartItems(): array
    {
        return [
            'no cart item' => [null, null],
            'zero quantity' => [0.0, 40.0],
            'totals not collected' => [20.0, null],
        ];
    }

    /**
     * @dataProvider provideConfigurableItemIdModes
     */
    public function testAddsVariantOfConfigurableProduct(bool $useParent, string $itemId): void
    {
        $product = $this->getMockBuilder(Product::class)->disableOriginalConstructor()
            ->onlyMethods(['getCustomOption', 'getSku'])->getMock();
        $product->setData(['type_id' => 'configurable', 'sku' => 'SKU-42']);
        $product->method('getCustomOption')->with('simple_product')
            ->willReturn($this->createMock(OptionInterface::class));
        $product->method('getSku')->willReturn('SKU-42-BLUE');

        $item = $this->createEvent($product, $useParent)->get()['ecommerce']['items'][0];

        $this->assertSame($itemId, $item['item_id']);
        $this->assertSame('SKU-42-BLUE', $item['item_variant']);
    }

    public static function provideConfigurableItemIdModes(): array
    {
        return [
            'variant mode' => [false, 'SKU-42-BLUE'],
            'parent mode' => [true, 'SKU-42'],
        ];
    }

    public function testDoesNotAddVariantToSimpleProduct(): void
    {
        $this->assertArrayNotHasKey('item_variant', $this->createEvent(null, true)->get()['ecommerce']['items'][0]);
    }

    private function createEvent(?Product $product = null, bool $useParent = false): AddToCart
    {
        $mappedItemId = $product ? 'SKU-42-BLUE' : 'SKU-42';
        $product = $product ?? $this->createMock(Product::class);
        $mapper = $this->createMock(ProductDataMapper::class);
        $mapper->expects($this->once())->method('mapByProduct')->with($this->identicalTo($product))
            ->willReturn(['item_id' => $mappedItemId, 'price' => 12.25, 'quantity' => 99]);
        $currencyCode = $this->createMock(CurrencyCode::class);
        $currencyCode->method('get')->willReturn('EUR');
        $config = $this->createMock(Config::class);
        $config->method('useParentSkuForConfigurableItemId')->willReturn($useParent);

        $event = new AddToCart(
            $mapper,
            $currencyCode,
            new PriceFormatter(),
            $this->itemPriceResolver,
            new ConfigurableItemVariant($config)
        );
        $this->assertSame($event, $event->setProduct($product));

        return $event;
    }

    private function createCartItem(float $qty, ?float $rowTotal, ?float $rowTotalInclTax): CartItem
    {
        $cartItem = $this->getMockBuilder(CartItem::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $cartItem->setData('qty', $qty);
        $cartItem->setData('store_id', 3);
        $cartItem->setData('row_total', $rowTotal);
        $cartItem->setData('row_total_incl_tax', $rowTotalInclTax);

        return $cartItem;
    }
}
