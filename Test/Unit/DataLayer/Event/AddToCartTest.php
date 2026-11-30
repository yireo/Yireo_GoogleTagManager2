<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Event;

use Magento\Catalog\Model\Product;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Event\AddToCart;
use Yireo\GoogleTagManager2\DataLayer\Mapper\ProductDataMapper;
use Yireo\GoogleTagManager2\DataLayer\Tag\CurrencyCode;
use Yireo\GoogleTagManager2\Util\PriceFormatter;

final class AddToCartTest extends TestCase
{
    /**
     * @dataProvider provideQuantities
     */
    public function testReturnsValueForTheEffectiveQuantity(?int $quantity, int $expectedQuantity, float $value): void
    {
        $product = $this->createMock(Product::class);
        $mapper = $this->createMock(ProductDataMapper::class);
        $mapper->expects($this->once())->method('mapByProduct')->with($this->identicalTo($product))
            ->willReturn(['item_id' => 'SKU-42', 'price' => 12.25, 'quantity' => 99]);
        $currencyCode = $this->createMock(CurrencyCode::class);
        $currencyCode->method('get')->willReturn('EUR');

        $event = new AddToCart($mapper, $currencyCode, new PriceFormatter());
        $this->assertSame($event, $event->setProduct($product));
        if ($quantity !== null) {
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
            'zero quantity' => [0, 1, 12.25],
            'negative quantity' => [-2, 1, 12.25],
        ];
    }
}
