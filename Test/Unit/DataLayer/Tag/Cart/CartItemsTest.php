<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Tag\Cart;

use Magento\Checkout\Model\Cart;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Mapper\CartItemDataMapper;
use Yireo\GoogleTagManager2\DataLayer\Tag\Cart\CartItems;
use Yireo\GoogleTagManager2\Util\ProductProvider;

final class CartItemsTest extends TestCase
{
    private Quote&MockObject $quote;
    private CartItemDataMapper&MockObject $cartItemDataMapper;
    private ProductProvider&MockObject $productProvider;
    private CartItems $tag;

    protected function setUp(): void
    {
        $cart = $this->createMock(Cart::class);
        $this->quote = $this->createMock(Quote::class);
        $cart->method('getQuote')->willReturn($this->quote);
        $this->cartItemDataMapper = $this->createMock(CartItemDataMapper::class);
        $this->productProvider = $this->createMock(ProductProvider::class);
        $this->tag = new CartItems($cart, $this->cartItemDataMapper, $this->productProvider);
    }

    public function testEmptyCartDoesNotRegisterSkusOrMapItems(): void
    {
        $this->quote->method('getAllVisibleItems')->willReturn([]);
        $this->productProvider->expects($this->never())->method('addProductSkus');
        $this->cartItemDataMapper->expects($this->never())->method('mapByCartItem');

        $this->assertSame([], $this->tag->get());
    }

    public function testRegistersDistinctSkusBeforeMappingEveryVisibleItemInOrder(): void
    {
        $first = $this->createMock(Item::class);
        $first->method('getSku')->willReturn('sku-a');
        $duplicate = $this->createMock(Item::class);
        $duplicate->method('getSku')->willReturn('sku-a');
        $last = $this->createMock(Item::class);
        $last->method('getSku')->willReturn('sku-b');
        $this->quote->method('getAllVisibleItems')->willReturn([$first, $duplicate, $last]);

        $registered = false;
        $this->productProvider->expects($this->once())
            ->method('addProductSkus')
            ->with($this->identicalTo([0 => 'sku-a', 2 => 'sku-b']))
            ->willReturnCallback(static function () use (&$registered): void {
                $registered = true;
            });
        $this->cartItemDataMapper->expects($this->exactly(3))
            ->method('mapByCartItem')
            ->willReturnCallback(function (Item $item) use (&$registered, $first, $duplicate, $last): array {
                $this->assertTrue($registered);

                return match ($item) {
                    $first => ['item_id' => 'sku-a', 'order_item_id' => 10],
                    $duplicate => ['item_id' => 'sku-a', 'order_item_id' => 11],
                    $last => ['item_id' => 'sku-b', 'order_item_id' => 12],
                };
            });

        $this->assertSame([
            ['item_id' => 'sku-a', 'order_item_id' => 10, 'index' => 0],
            ['item_id' => 'sku-a', 'order_item_id' => 11, 'index' => 1],
            ['item_id' => 'sku-b', 'order_item_id' => 12, 'index' => 2],
        ], $this->tag->get());
    }

    public function testIndexIsThePositionInTheCartOnEveryCall(): void
    {
        $first = $this->createMock(Item::class);
        $last = $this->createMock(Item::class);
        $this->quote->method('getAllVisibleItems')->willReturn([$first, $last]);

        $counter = 0;
        $this->cartItemDataMapper->method('mapByCartItem')->willReturnCallback(
            static function () use (&$counter): array {
                return ['item_id' => 'sku', 'index' => $counter++];
            }
        );

        $expected = [['item_id' => 'sku', 'index' => 0], ['item_id' => 'sku', 'index' => 1]];
        $this->assertSame($expected, $this->tag->get());
        $this->assertSame($expected, $this->tag->get());
    }
}
