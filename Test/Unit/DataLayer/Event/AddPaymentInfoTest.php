<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Event;

use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\Config;
use Yireo\GoogleTagManager2\DataLayer\Event\AddPaymentInfo;
use Yireo\GoogleTagManager2\DataLayer\Tag\Cart\CartItems;
use Yireo\GoogleTagManager2\Util\PriceFormatter;

final class AddPaymentInfoTest extends TestCase
{
    /** @dataProvider couponSettings */
    public function testEmitsPaymentTypeAndIncludesCouponOnlyWhenConfigured(bool $includeCoupon): void
    {
        $event = $this->createEvent($includeCoupon)->get();

        self::assertSame('add_payment_info', $event['event']);
        self::assertSame('EUR', $event['ecommerce']['currency']);
        self::assertSame('checkmo', $event['ecommerce']['payment_type']);
        self::assertSame('checkmo', $event['ecommerce']['payment_method']);
        self::assertSame([['item_id' => 'sku-1']], $event['ecommerce']['items']);
        if ($includeCoupon) {
            self::assertSame('SAVE20', $event['ecommerce']['coupon']);
        } else {
            self::assertArrayNotHasKey('coupon', $event['ecommerce']);
        }
    }

    public static function couponSettings(): array
    {
        return ['enabled' => [true], 'disabled' => [false]];
    }

    public function testValueUsesSubtotalAfterDiscount(): void
    {
        self::assertSame(80.0, $this->createEvent(true)->get()['ecommerce']['value']);
    }

    private function createEvent(bool $includeCoupon): AddPaymentInfo
    {
        $quote = $this->getMockBuilder(Quote::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $quote->setData([
            'coupon_code' => 'SAVE20',
            'quote_currency_code' => 'EUR',
            'subtotal' => 100.0,
            'subtotal_with_discount' => 80.0,
        ]);
        $repository = $this->createMock(CartRepositoryInterface::class);
        $repository->expects($this->once())->method('get')->with(12)->willReturn($quote);
        $items = $this->createMock(CartItems::class);
        $items->method('getByQuote')->with($quote)->willReturn([['item_id' => 'sku-1']]);
        $config = $this->createMock(Config::class);
        $config->method('includeCoupon')->willReturn($includeCoupon);

        return (new AddPaymentInfo($repository, $items, new PriceFormatter(), $config))
            ->setCartId(12)->setPaymentMethod('checkmo');
    }
}
