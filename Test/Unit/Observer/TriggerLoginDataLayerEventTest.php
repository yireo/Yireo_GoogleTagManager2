<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Observer;

use Error;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yireo\GoogleTagManager2\Api\CustomerSessionDataProviderInterface;
use Yireo\GoogleTagManager2\DataLayer\Event\Login;
use Yireo\GoogleTagManager2\Observer\TriggerLoginDataLayerEvent;

final class TriggerLoginDataLayerEventTest extends TestCase
{
    private CustomerSessionDataProviderInterface&MockObject $session;
    private Login&MockObject $event;
    private LoggerInterface&MockObject $logger;
    private TriggerLoginDataLayerEvent $trigger;
    private Observer $input;

    protected function setUp(): void
    {
        $this->session = $this->createMock(CustomerSessionDataProviderInterface::class);
        $this->event = $this->createMock(Login::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->trigger = new TriggerLoginDataLayerEvent($this->session, $this->event, $this->logger);

        $customer = $this->createMock(CustomerInterface::class);
        $this->event->expects($this->once())->method('setCustomer')->with($customer)->willReturnSelf();
        $this->input = new Observer(['event' => new Event(['customer' => $customer])]);
    }

    public function testStoresLoginEventInCustomerSession(): void
    {
        $data = ['event' => 'login'];
        $this->event->expects($this->once())->method('get')->willReturn($data);
        $this->session->expects($this->once())->method('add')->with('login_event', $data);
        $this->logger->expects($this->never())->method('error');

        $this->trigger->execute($this->input);
    }

    public function testLogsThrowableWithoutStoringOrRethrowing(): void
    {
        $this->event->expects($this->once())->method('get')->willThrowException(new Error('event failed'));
        $this->session->expects($this->never())->method('add');
        $this->logger->expects($this->once())->method('error')
            ->with('GTM data layer observer ' . TriggerLoginDataLayerEvent::class . ' failed: event failed');

        $this->trigger->execute($this->input);
    }
}
