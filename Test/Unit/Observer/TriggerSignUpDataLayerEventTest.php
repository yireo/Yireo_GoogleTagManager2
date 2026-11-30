<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Observer;

use Error;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yireo\GoogleTagManager2\Api\CustomerSessionDataProviderInterface;
use Yireo\GoogleTagManager2\DataLayer\Event\SignUp;
use Yireo\GoogleTagManager2\Observer\TriggerSignUpDataLayerEvent;

final class TriggerSignUpDataLayerEventTest extends TestCase
{
    private CustomerSessionDataProviderInterface&MockObject $session;
    private SignUp&MockObject $event;
    private LoggerInterface&MockObject $logger;
    private TriggerSignUpDataLayerEvent $trigger;

    protected function setUp(): void
    {
        $this->session = $this->createMock(CustomerSessionDataProviderInterface::class);
        $this->event = $this->createMock(SignUp::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->trigger = new TriggerSignUpDataLayerEvent($this->session, $this->event, $this->logger);
    }

    public function testStoresSignUpEventInCustomerSession(): void
    {
        $data = ['event' => 'sign_up'];
        $this->event->expects($this->once())->method('get')->willReturn($data);
        $this->session->expects($this->once())->method('add')->with('sign_up_event', $data);
        $this->logger->expects($this->never())->method('error');

        $this->trigger->execute(new Observer());
    }

    public function testLogsThrowableWithoutStoringOrRethrowing(): void
    {
        $this->event->expects($this->once())->method('get')->willThrowException(new Error('event failed'));
        $this->session->expects($this->never())->method('add');
        $this->logger->expects($this->once())->method('error')
            ->with('GTM data layer observer ' . TriggerSignUpDataLayerEvent::class . ' failed: event failed');

        $this->trigger->execute(new Observer());
    }
}
