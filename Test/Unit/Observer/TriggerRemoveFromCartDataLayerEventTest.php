<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Observer;

use Error;
use Magento\Framework\Event\Observer;
use Magento\Quote\Api\Data\CartItemInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yireo\GoogleTagManager2\Api\CheckoutSessionDataProviderInterface;
use Yireo\GoogleTagManager2\DataLayer\Event\RemoveFromCart;
use Yireo\GoogleTagManager2\Observer\TriggerRemoveFromCartDataLayerEvent;

final class TriggerRemoveFromCartDataLayerEventTest extends TestCase
{
    private CheckoutSessionDataProviderInterface&MockObject $session;
    private RemoveFromCart&MockObject $event;
    private LoggerInterface&MockObject $logger;
    private TriggerRemoveFromCartDataLayerEvent $trigger;
    private Observer $input;

    protected function setUp(): void
    {
        $this->session = $this->createMock(CheckoutSessionDataProviderInterface::class);
        $this->event = $this->createMock(RemoveFromCart::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->trigger = new TriggerRemoveFromCartDataLayerEvent($this->session, $this->event, $this->logger);

        $item = $this->createMock(CartItemInterface::class);
        $this->event->expects($this->once())->method('setCartItem')->with($item)->willReturnSelf();
        $this->input = new Observer(['quote_item' => $item]);
    }

    public function testStoresRemoveFromCartEventInCheckoutSession(): void
    {
        $data = ['event' => 'remove_from_cart'];
        $this->event->expects($this->once())->method('get')->willReturn($data);
        $this->session->expects($this->once())->method('add')->with('remove_from_cart_event', $data);
        $this->logger->expects($this->never())->method('error');

        $this->trigger->execute($this->input);
    }

    public function testLogsThrowableWithoutStoringOrRethrowing(): void
    {
        $this->event->expects($this->once())->method('get')->willThrowException(new Error('event failed'));
        $this->session->expects($this->never())->method('add');
        $this->logger->expects($this->once())->method('error')
            ->with('GTM data layer observer ' . TriggerRemoveFromCartDataLayerEvent::class . ' failed: event failed');

        $this->trigger->execute($this->input);
    }
}
