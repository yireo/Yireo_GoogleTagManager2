<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Plugin;

use Magento\Checkout\Api\GuestPaymentInformationManagementInterface;
use Magento\Quote\Api\Data\PaymentInterface;
use Magento\Quote\Model\MaskedQuoteIdToQuoteIdInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yireo\GoogleTagManager2\Api\CheckoutSessionDataProviderInterface;
use Yireo\GoogleTagManager2\DataLayer\Event\AddPaymentInfo;
use Yireo\GoogleTagManager2\Plugin\TriggerAddGuestPaymentInfoDataLayerEvent;

final class TriggerAddGuestPaymentInfoDataLayerEventTest extends TestCase
{
    /** @dataProvider paymentHooks */
    public function testResolvesMaskedQuoteIdAndPreservesResult(string $hook, bool|int $result): void
    {
        $data = ['event' => 'add_payment_info'];
        $event = $this->createMock(AddPaymentInfo::class);
        $event->expects($this->once())->method('setPaymentMethod')->with('checkmo')->willReturnSelf();
        $event->expects($this->once())->method('setCartId')->with($this->identicalTo(42))->willReturnSelf();
        $event->expects($this->once())->method('get')->willReturn($data);

        $session = $this->createMock(CheckoutSessionDataProviderInterface::class);
        $session->expects($this->once())->method('add')->with('add_payment_info_event', $data);
        $resolver = $this->createMock(MaskedQuoteIdToQuoteIdInterface::class);
        $resolver->expects($this->once())->method('execute')->with('masked-quote-id')->willReturn(42);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('error');
        $plugin = new TriggerAddGuestPaymentInfoDataLayerEvent($session, $event, $resolver, $logger);
        $payment = $this->createMock(PaymentInterface::class);
        $payment->method('getMethod')->willReturn('checkmo');

        $this->assertSame($result, $plugin->{$hook}(
            $this->createMock(GuestPaymentInformationManagementInterface::class),
            $result,
            'masked-quote-id',
            'guest@example.com',
            $payment
        ));
    }

    public static function paymentHooks(): array
    {
        return [
            'save only' => ['afterSavePaymentInformation', true],
            'save and place order' => ['afterSavePaymentInformationAndPlaceOrder', 123],
        ];
    }
}
