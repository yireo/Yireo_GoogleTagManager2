<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Observer;

use Error;
use Magento\Catalog\Model\Product;
use Magento\Checkout\Model\Cart\RequestQuantityProcessor;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item as CartItem;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yireo\GoogleTagManager2\Api\CheckoutSessionDataProviderInterface;
use Yireo\GoogleTagManager2\DataLayer\Event\AddToCart;
use Yireo\GoogleTagManager2\Observer\TriggerAddToCartDataLayerEvent;

final class TriggerAddToCartDataLayerEventTest extends TestCase
{
    private CheckoutSessionDataProviderInterface&MockObject $session;
    private AddToCart&MockObject $event;
    private LoggerInterface&MockObject $logger;
    private CheckoutSession&MockObject $checkoutSession;
    private TriggerAddToCartDataLayerEvent $trigger;
    private string $locale = 'en_US';

    protected function setUp(): void
    {
        $this->session = $this->createMock(CheckoutSessionDataProviderInterface::class);
        $this->event = $this->createMock(AddToCart::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->checkoutSession = $this->createMock(CheckoutSession::class);
        $localeResolver = $this->createMock(ResolverInterface::class);
        $localeResolver->method('getLocale')->willReturnCallback(fn (): string => $this->locale);
        $this->trigger = new TriggerAddToCartDataLayerEvent(
            $this->session,
            $this->event,
            $this->logger,
            $this->checkoutSession,
            new RequestQuantityProcessor($localeResolver)
        );
    }

    /** @dataProvider quantities */
    public function testStoresCartEventWithNormalizedQuantity(
        mixed $rawQuantity,
        int|float $expectedQuantity,
        string $locale = 'en_US'
    ): void {
        $this->locale = $locale;
        $input = $this->createObserverInput($rawQuantity, $expectedQuantity);
        $data = ['event' => 'add_to_cart'];
        $this->event->expects($this->once())->method('get')->willReturn($data);
        $this->session->expects($this->once())->method('add')->with(
            'add_to_cart_event',
            $this->callback(static function (array $payload) use ($data): bool {
                return $payload['event'] === $data['event']
                    && preg_match('/^[a-f0-9]{32}$/D', $payload['meta']['cart_action_id'] ?? '') === 1;
            })
        );
        $this->logger->expects($this->never())->method('error');

        $this->trigger->execute($input);
    }

    public function testLogsThrowableWithoutStoringOrRethrowing(): void
    {
        $input = $this->createObserverInput('2', 2);
        $this->event->expects($this->once())->method('get')->willThrowException(new Error('event failed'));
        $this->session->expects($this->never())->method('add');
        $this->logger->expects($this->once())->method('error')
            ->with('GTM data layer observer ' . TriggerAddToCartDataLayerEvent::class . ' failed: event failed');

        $this->trigger->execute($input);
    }

    public function testPassesQuoteItemOfAddedProductToEvent(): void
    {
        $cartItem = $this->createMock(CartItem::class);
        $input = $this->createObserverInput('10', 10, $cartItem);
        $quote = $this->createMock(Quote::class);
        $quote->expects($this->once())->method('getItemByProduct')->with($input->getData('product'))
            ->willReturn($cartItem);
        $this->checkoutSession->method('hasQuote')->willReturn(true);
        $this->checkoutSession->method('getQuote')->willReturn($quote);
        $this->event->method('get')->willReturn(['event' => 'add_to_cart']);
        $this->logger->expects($this->never())->method('error');

        $this->trigger->execute($input);
    }

    public function testPassesNoCartItemWhenQuoteDoesNotContainProduct(): void
    {
        $input = $this->createObserverInput('1', 1);
        $quote = $this->createMock(Quote::class);
        $quote->method('getItemByProduct')->willReturn(false);
        $this->checkoutSession->method('hasQuote')->willReturn(true);
        $this->checkoutSession->method('getQuote')->willReturn($quote);
        $this->event->method('get')->willReturn(['event' => 'add_to_cart']);

        $this->trigger->execute($input);
    }

    public function testDoesNotLoadQuoteWhenSessionHasNone(): void
    {
        $input = $this->createObserverInput('1', 1);
        $this->checkoutSession->method('hasQuote')->willReturn(false);
        $this->checkoutSession->expects($this->never())->method('getQuote');
        $this->event->method('get')->willReturn(['event' => 'add_to_cart']);

        $this->trigger->execute($input);
    }

    public static function quantities(): array
    {
        return [
            'positive' => ['3', 3],
            'whole decimal' => ['3.0', 3],
            'decimal' => ['2.5', 2.5],
            'localized decimal' => ['2,5', 2.5, 'nl_NL'],
            'zero' => ['0', 1],
            'decimal zero' => ['0.0', 1],
            'malformed' => ['invalid', 1],
            'nonfinite' => ['1e999', 1],
            'missing' => [null, 1],
        ];
    }

    private function createObserverInput(
        mixed $rawQuantity,
        int|float $expectedQuantity,
        ?CartItem $cartItem = null
    ): Observer {
        $product = $this->createMock(Product::class);
        $request = $this->createMock(RequestInterface::class);
        $request->expects($this->once())->method('getParam')->with('qty')->willReturn($rawQuantity);
        $this->event->expects($this->once())->method('setProduct')->with($product)->willReturnSelf();
        $this->event->expects($this->once())->method('setCartItem')->with($this->identicalTo($cartItem))
            ->willReturnSelf();
        $method = is_int($expectedQuantity) ? 'setQty' : 'setFractionalQty';
        $this->event->expects($this->once())->method($method)->with($this->identicalTo($expectedQuantity))->willReturnSelf();

        return new Observer(['product' => $product, 'request' => $request]);
    }
}
