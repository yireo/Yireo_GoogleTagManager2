<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Tag\Cart;

use Magento\Checkout\Model\Cart;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Tag\Cart\CartValue;
use Yireo\GoogleTagManager2\Util\PriceFormatter;

final class CartValueTest extends TestCase
{
    private Cart&MockObject $cart;
    private PriceFormatter&MockObject $priceFormatter;

    protected function setUp(): void
    {
        $this->cart = $this->createMock(Cart::class);
        $this->priceFormatter = $this->createMock(PriceFormatter::class);
    }

    public function testReturnsFormattedQuoteSubtotalWithDiscount(): void
    {
        $quote = $this->getMockBuilder(Quote::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
        $quote->setData('subtotal_with_discount', '39.456');
        $quote->setData('subtotal', '50.00');
        $this->cart->method('getQuote')->willReturn($quote);
        $this->priceFormatter->expects($this->once())
            ->method('format')
            ->with($this->identicalTo(39.456))
            ->willReturn(39.46);

        $this->assertSame(39.46, (new CartValue($this->cart, $this->priceFormatter))->get());
    }
}
