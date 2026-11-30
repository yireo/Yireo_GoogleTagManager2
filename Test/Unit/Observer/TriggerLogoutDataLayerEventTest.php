<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Observer;

use Error;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yireo\GoogleTagManager2\Api\CustomerSessionDataProviderInterface;
use Yireo\GoogleTagManager2\DataLayer\Event\Logout;
use Yireo\GoogleTagManager2\Observer\TriggerLogoutDataLayerEvent;

final class TriggerLogoutDataLayerEventTest extends TestCase
{
    private CustomerSessionDataProviderInterface&MockObject $session;
    private Logout&MockObject $event;
    private LoggerInterface&MockObject $logger;
    private TriggerLogoutDataLayerEvent $trigger;

    protected function setUp(): void
    {
        $this->session = $this->createMock(CustomerSessionDataProviderInterface::class);
        $this->event = $this->createMock(Logout::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->trigger = new TriggerLogoutDataLayerEvent($this->session, $this->event, $this->logger);
    }

    public function testStoresLogoutEventInCustomerSession(): void
    {
        $data = ['event' => 'logout'];
        $this->event->expects($this->once())->method('get')->willReturn($data);
        $this->session->expects($this->once())->method('add')->with('logout_event', $data);
        $this->logger->expects($this->never())->method('error');

        $this->trigger->execute(new Observer());
    }

    public function testLogsThrowableWithoutStoringOrRethrowing(): void
    {
        $this->event->expects($this->once())->method('get')->willThrowException(new Error('event failed'));
        $this->session->expects($this->never())->method('add');
        $this->logger->expects($this->once())->method('error')
            ->with('GTM data layer observer ' . TriggerLogoutDataLayerEvent::class . ' failed: event failed');

        $this->trigger->execute(new Observer());
    }
}
