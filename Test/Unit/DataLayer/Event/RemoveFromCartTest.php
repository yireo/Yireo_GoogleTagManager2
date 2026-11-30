<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Event;

use Magento\Quote\Model\Quote\Item;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Event\RemoveFromCart;
use Yireo\GoogleTagManager2\DataLayer\Mapper\CartItemDataMapper;
use Yireo\GoogleTagManager2\DataLayer\Tag\CurrencyCode;
use Yireo\GoogleTagManager2\Util\PriceFormatter;

final class RemoveFromCartTest extends TestCase
{
    public function testReturnsMappedItemAndItsTotalValue(): void
    {
        $cartItem = $this->createMock(Item::class);
        $mappedItem = ['item_id' => 'SKU-42', 'price' => 8.75, 'quantity' => 4];
        $mapper = $this->createMock(CartItemDataMapper::class);
        $mapper->expects($this->once())->method('mapByCartItem')->with($this->identicalTo($cartItem))
            ->willReturn($mappedItem);
        $currencyCode = $this->createMock(CurrencyCode::class);
        $currencyCode->method('get')->willReturn('USD');

        $event = new RemoveFromCart($mapper, $currencyCode, new PriceFormatter());
        $this->assertSame($event, $event->setCartItem($cartItem));

        $this->assertSame([
            'event' => 'remove_from_cart',
            'ecommerce' => [
                'currency' => 'USD',
                'value' => 35.0,
                'items' => [$mappedItem],
            ],
        ], $event->get());
    }
}
