<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Plugin;

use Magento\Checkout\Api\Data\PaymentDetailsInterface;
use Magento\Checkout\Api\Data\ShippingInformationInterface;
use Magento\Checkout\Api\ShippingInformationManagementInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yireo\GoogleTagManager2\Api\CheckoutSessionDataProviderInterface;
use Yireo\GoogleTagManager2\DataLayer\Event\AddShippingInfo;
use Yireo\GoogleTagManager2\Plugin\TriggerAddShippingInfoDataLayerEvent;

final class TriggerAddShippingInfoDataLayerEventTest extends TestCase
{
    private CheckoutSessionDataProviderInterface&MockObject $session;
    private AddShippingInfo&MockObject $event;
    private TriggerAddShippingInfoDataLayerEvent $plugin;

    protected function setUp(): void
    {
        $this->session = $this->createMock(CheckoutSessionDataProviderInterface::class);
        $this->event = $this->createMock(AddShippingInfo::class);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('error');
        $this->plugin = new TriggerAddShippingInfoDataLayerEvent($this->session, $this->event, $logger);
    }

    /** @dataProvider payloadsWithoutEventKey */
    public function testDoesNotStorePayloadWithoutEventKey(array $payload): void
    {
        $this->event->expects($this->once())->method('get')->willReturn($payload);
        $this->session->expects($this->never())->method('add');

        $this->assertPreservesPaymentDetails();
    }

    public function testStoresShippingEventAndPreservesPaymentDetails(): void
    {
        $payload = ['event' => 'add_shipping_info'];
        $this->event->expects($this->once())->method('setCartId')->with(42);
        $this->event->expects($this->once())->method('get')->willReturn($payload);
        $this->session->expects($this->once())->method('add')->with('add_shipping_info_event', $payload);

        $this->assertPreservesPaymentDetails();
    }

    public static function payloadsWithoutEventKey(): array
    {
        return [
            'empty' => [[]],
            'payload without event key' => [['shipping_tier' => 'standard']],
        ];
    }

    private function assertPreservesPaymentDetails(): void
    {
        $paymentDetails = $this->createMock(PaymentDetailsInterface::class);

        $this->assertSame($paymentDetails, $this->plugin->afterSaveAddressInformation(
            $this->createMock(ShippingInformationManagementInterface::class),
            $paymentDetails,
            42,
            $this->createMock(ShippingInformationInterface::class)
        ));
    }
}
