<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Event;

use Magento\Checkout\Model\Session;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Exception\StateException;
use Magento\Framework\Phrase;
use Magento\Quote\Api\Data\ShippingMethodInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\ShippingMethodManagementInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Event\AddShippingInfo;
use Yireo\GoogleTagManager2\DataLayer\Tag\Cart\CartItems;
use Yireo\GoogleTagManager2\DataLayer\Tag\Cart\CartValue;

final class AddShippingInfoTest extends TestCase
{
    private CartItems&MockObject $cartItems;
    private CartValue&MockObject $cartValue;
    private ShippingMethodManagementInterface&MockObject $shippingMethodManagement;
    private Session&MockObject $checkoutSession;
    private CartRepositoryInterface&MockObject $cartRepository;
    private AddShippingInfo $event;

    protected function setUp(): void
    {
        $this->cartItems = $this->createMock(CartItems::class);
        $this->cartValue = $this->createMock(CartValue::class);
        $this->shippingMethodManagement = $this->createMock(ShippingMethodManagementInterface::class);
        $this->checkoutSession = $this->createMock(Session::class);
        $this->cartRepository = $this->createMock(CartRepositoryInterface::class);
        $this->event = new AddShippingInfo(
            $this->cartItems,
            $this->cartValue,
            $this->shippingMethodManagement,
            $this->checkoutSession,
            $this->cartRepository
        );
    }

    public function testReturnsNoEventWhenTheSessionHasNoQuote(): void
    {
        $this->checkoutSession->method('hasQuote')->willReturn(false);
        $this->checkoutSession->expects($this->never())->method('getQuote');
        $this->shippingMethodManagement->expects($this->never())->method('get');

        $this->assertSame([], $this->event->get());
    }

    /**
     * @dataProvider provideQuoteLoadFailures
     */
    public function testReturnsNoEventWhenTheQuoteCannotBeLoaded(string $exceptionClass): void
    {
        $this->checkoutSession->method('hasQuote')->willReturn(true);
        $this->checkoutSession->method('getQuote')->willThrowException(
            new $exceptionClass(new Phrase('Quote unavailable.'))
        );
        $this->shippingMethodManagement->expects($this->never())->method('get');

        $this->assertSame([], $this->event->get());
    }

    public static function provideQuoteLoadFailures(): array
    {
        return [
            'quote not found' => [NoSuchEntityException::class],
            'quote could not be loaded' => [LocalizedException::class],
        ];
    }

    public function testReturnsNoEventWhenNeitherSourceHasAShippingMethod(): void
    {
        $quote = $this->setUpQuote();
        $address = $this->createMock(Address::class);
        $address->method('getShippingMethod')->willReturn('');
        $quote->method('getShippingAddress')->willReturn($address);
        $this->shippingMethodManagement->method('get')->with(42)->willReturn(null);
        $this->cartItems->expects($this->never())->method('getByQuote');
        $this->cartValue->expects($this->never())->method('getByQuote');

        $this->assertSame([], $this->event->get());
    }

    public function testReturnsNoEventWhenTheQuoteHasNoShippingAddress(): void
    {
        $quote = $this->setUpQuote();
        $quote->method('getShippingAddress')->willThrowException(new NoSuchEntityException());
        $this->shippingMethodManagement->method('get')->with(42)->willReturn(null);

        $this->assertSame([], $this->event->get());
    }

    public function testReturnsTheShippingTierFromTheManagedCarrierAndMethodCodes(): void
    {
        $quote = $this->setUpQuote();
        $quote->expects($this->never())->method('getShippingAddress');
        $method = $this->createMock(ShippingMethodInterface::class);
        $method->method('getCarrierCode')->willReturn('flatrate');
        $method->method('getMethodCode')->willReturn('standard');
        $this->shippingMethodManagement->expects($this->once())->method('get')->with(42)->willReturn($method);

        $this->assertShippingEvent('flatrate_standard');
    }

    /**
     * @dataProvider provideMissingManagedShippingMethods
     */
    public function testFallsBackToTheShippingAddress(?string $exceptionClass): void
    {
        $quote = $this->setUpQuote();
        $address = $this->createMock(Address::class);
        $address->method('getShippingMethod')->willReturn('tablerate_bestway');
        $quote->method('getShippingAddress')->willReturn($address);
        $lookup = $this->shippingMethodManagement->expects($this->once())->method('get')->with(42);
        if ($exceptionClass === null) {
            $lookup->willReturn(null);
        } else {
            $lookup->willThrowException(new $exceptionClass(new Phrase('Shipping method unavailable.')));
        }

        $this->assertShippingEvent('tablerate_bestway');
    }

    public static function provideMissingManagedShippingMethods(): array
    {
        return [
            'no method returned' => [null],
            'no such entity exception' => [NoSuchEntityException::class],
            'state exception' => [StateException::class],
        ];
    }

    public function testUsesTheCartOfTheGivenCartIdInsteadOfTheSessionQuote(): void
    {
        $quote = $this->createQuote();
        $method = $this->createMock(ShippingMethodInterface::class);
        $method->method('getCarrierCode')->willReturn('flatrate');
        $method->method('getMethodCode')->willReturn('flatrate');
        $this->shippingMethodManagement->method('get')->with(42)->willReturn($method);
        $this->cartRepository->expects($this->once())->method('get')->with(42)->willReturn($quote);
        $this->checkoutSession->expects($this->never())->method('getQuote');
        $this->cartItems->expects($this->once())->method('getByQuote')->with($quote)->willReturn([]);
        $this->cartValue->expects($this->once())->method('getByQuote')->with($quote)->willReturn(10.0);

        $event = $this->event->setCartId(42)->get();

        $this->assertSame('flatrate_flatrate', $event['ecommerce']['shipping_tier']);
    }

    public function testReturnsNoEventWhenTheGivenCartIdDoesNotExist(): void
    {
        $this->cartRepository->method('get')->willThrowException(new NoSuchEntityException());
        $this->checkoutSession->expects($this->never())->method('getQuote');

        $this->assertSame([], $this->event->setCartId(42)->get());
    }

    private function createQuote(): Quote&MockObject
    {
        $quote = $this->getMockBuilder(Quote::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getId', 'getShippingAddress'])
            ->getMock();
        $quote->method('getId')->willReturn(42);
        $quote->setData('quote_currency_code', 'EUR');

        return $quote;
    }

    private function setUpQuote(): Quote&MockObject
    {
        $quote = $this->createQuote();
        $this->checkoutSession->method('hasQuote')->willReturn(true);
        $this->checkoutSession->method('getQuote')->willReturn($quote);

        return $quote;
    }

    private function assertShippingEvent(string $shippingTier): void
    {
        $items = [['item_id' => 'SKU-42', 'quantity' => 2]];
        $this->cartValue->method('getByQuote')->willReturn(25.5);
        $this->cartItems->method('getByQuote')->willReturn($items);

        $this->assertSame([
            'event' => 'add_shipping_info',
            'ecommerce' => [
                'currency' => 'EUR',
                'value' => 25.5,
                'shipping_tier' => $shippingTier,
                'items' => $items,
            ],
        ], $this->event->get());
    }
}
