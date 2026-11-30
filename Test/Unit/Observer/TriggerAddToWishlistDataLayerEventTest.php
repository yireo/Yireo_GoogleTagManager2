<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Observer;

use Error;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yireo\GoogleTagManager2\Api\CustomerSessionDataProviderInterface;
use Yireo\GoogleTagManager2\DataLayer\Event\AddToWishlist;
use Yireo\GoogleTagManager2\Observer\TriggerAddToWishlistDataLayerEvent;

final class TriggerAddToWishlistDataLayerEventTest extends TestCase
{
    private CustomerSessionDataProviderInterface&MockObject $session;
    private AddToWishlist&MockObject $event;
    private LoggerInterface&MockObject $logger;
    private TriggerAddToWishlistDataLayerEvent $trigger;
    private Observer $input;

    protected function setUp(): void
    {
        $this->session = $this->createMock(CustomerSessionDataProviderInterface::class);
        $this->event = $this->createMock(AddToWishlist::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->trigger = new TriggerAddToWishlistDataLayerEvent($this->session, $this->event, $this->logger);

        $product = $this->createMock(ProductInterface::class);
        $this->event->expects($this->once())->method('setProduct')->with($product)->willReturnSelf();
        $this->input = new Observer(['product' => $product]);
    }

    public function testStoresAddToWishlistEventInCustomerSession(): void
    {
        $data = ['event' => 'add_to_wishlist'];
        $this->event->expects($this->once())->method('get')->willReturn($data);
        $this->session->expects($this->once())->method('add')->with('add_to_wishlist_event', $data);
        $this->logger->expects($this->never())->method('error');

        $this->trigger->execute($this->input);
    }

    public function testLogsThrowableWithoutStoringOrRethrowing(): void
    {
        $this->event->expects($this->once())->method('get')->willThrowException(new Error('event failed'));
        $this->session->expects($this->never())->method('add');
        $this->logger->expects($this->once())->method('error')
            ->with('GTM data layer observer ' . TriggerAddToWishlistDataLayerEvent::class . ' failed: event failed');

        $this->trigger->execute($this->input);
    }
}
