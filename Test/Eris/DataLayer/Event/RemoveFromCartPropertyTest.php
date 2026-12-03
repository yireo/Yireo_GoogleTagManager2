<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Eris\DataLayer\Event;

use Eris\Generators;
use Eris\TestTrait;
use Magento\Quote\Model\Quote\Item;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Event\RemoveFromCart;
use Yireo\GoogleTagManager2\DataLayer\Mapper\CartItemDataMapper;
use Yireo\GoogleTagManager2\DataLayer\Tag\CurrencyCode;
use Yireo\GoogleTagManager2\Util\PriceFormatter;

final class RemoveFromCartPropertyTest extends TestCase
{
    use TestTrait;

    public function testValueScalesWithTheNumberOfUnitsRemoved(): void
    {
        $item = $this->createStub(Item::class);
        $currency = $this->createStub(CurrencyCode::class);
        $this->forAll(Generators::choose(1, 10000), Generators::choose(1, 100))
            ->then(function (int $unitCents, int $quantity) use ($item, $currency): void {
                $mapper = $this->createStub(CartItemDataMapper::class);
                $mapper->method('mapByCartItem')->willReturn([
                    'price' => $unitCents / 100,
                    'quantity' => $quantity,
                ]);
                $event = new RemoveFromCart($mapper, $currency, new PriceFormatter());
                $value = $event->setCartItem($item)->get()['ecommerce']['value'];

                $expectedCents = $unitCents * $quantity;
                self::assertSame((float)($expectedCents / 100), $value);
            });
    }
}
