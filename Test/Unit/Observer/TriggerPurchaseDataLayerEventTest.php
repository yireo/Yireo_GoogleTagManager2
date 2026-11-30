<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Observer;

use Error;
use Magento\Framework\Event\Observer;
use Magento\Sales\Api\Data\OrderInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yireo\GoogleTagManager2\Api\CheckoutSessionDataProviderInterface;
use Yireo\GoogleTagManager2\DataLayer\Event\Purchase;
use Yireo\GoogleTagManager2\Observer\TriggerPurchaseDataLayerEvent;

final class TriggerPurchaseDataLayerEventTest extends TestCase
{
    private CheckoutSessionDataProviderInterface&MockObject $session;
    private Purchase&MockObject $event;
    private LoggerInterface&MockObject $logger;
    private TriggerPurchaseDataLayerEvent $trigger;
    private Observer $input;

    protected function setUp(): void
    {
        $this->session = $this->createMock(CheckoutSessionDataProviderInterface::class);
        $this->event = $this->createMock(Purchase::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->trigger = new TriggerPurchaseDataLayerEvent($this->session, $this->event, $this->logger);

        $order = $this->createMock(OrderInterface::class);
        $this->event->expects($this->once())->method('setOrder')->with($order)->willReturnSelf();
        $this->input = new Observer(['order' => $order]);
    }

    public function testStoresPurchaseEventInCheckoutSession(): void
    {
        $data = ['event' => 'purchase'];
        $this->event->expects($this->once())->method('get')->willReturn($data);
        $this->session->expects($this->once())->method('add')->with('purchase_event', $data);
        $this->logger->expects($this->never())->method('error');

        $this->trigger->execute($this->input);
    }

    public function testDoesNotStoreEmptyPurchaseEvent(): void
    {
        $this->event->expects($this->once())->method('get')->willReturn([]);
        $this->session->expects($this->never())->method('add');
        $this->logger->expects($this->never())->method('error');

        $this->trigger->execute($this->input);
    }

    public function testLogsThrowableWithoutStoringOrRethrowing(): void
    {
        $this->event->expects($this->once())->method('get')->willThrowException(new Error('event failed'));
        $this->session->expects($this->never())->method('add');
        $this->logger->expects($this->once())->method('error')
            ->with('GTM data layer observer ' . TriggerPurchaseDataLayerEvent::class . ' failed: event failed');

        $this->trigger->execute($this->input);
    }
}
