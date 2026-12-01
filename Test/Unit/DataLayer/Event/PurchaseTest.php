<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Event;

use Magento\Checkout\Model\Session;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\Config;
use Yireo\GoogleTagManager2\Customer\OrderHistory;
use Yireo\GoogleTagManager2\DataLayer\Event\Purchase;
use Yireo\GoogleTagManager2\DataLayer\Tag\Order\OrderItems;
use Yireo\GoogleTagManager2\Util\OrderTotals;
use Yireo\GoogleTagManager2\Util\PriceFormatter;

class PurchaseTest extends TestCase
{
    public function testOmitsNewCustomerDataWhenDisabled(): void
    {
        $orderHistory = $this->createMock(OrderHistory::class);
        $orderHistory->expects($this->never())->method('getPreviousOrdersSummary');

        $ecommerce = $this->getEcommerce(false, $orderHistory, $this->createOrder(42, 100));

        $this->assertArrayNotHasKey('new_customer', $ecommerce);
        $this->assertArrayNotHasKey('customer_lifetime_value', $ecommerce);
    }

    public function testOmitsNewCustomerDataForGuestOrders(): void
    {
        $orderHistory = $this->createMock(OrderHistory::class);
        $orderHistory->expects($this->never())->method('getPreviousOrdersSummary');

        $ecommerce = $this->getEcommerce(true, $orderHistory, $this->createOrder(null, 100, true));

        $this->assertArrayNotHasKey('new_customer', $ecommerce);
        $this->assertArrayNotHasKey('customer_lifetime_value', $ecommerce);
    }

    public function testOmitsNewCustomerDataForGuestFlaggedOrderWithCustomerId(): void
    {
        $orderHistory = $this->createMock(OrderHistory::class);
        $orderHistory->expects($this->never())->method('getPreviousOrdersSummary');

        $ecommerce = $this->getEcommerce(true, $orderHistory, $this->createOrder(42, 100, true));

        $this->assertArrayNotHasKey('new_customer', $ecommerce);
    }

    public function testOmitsNewCustomerDataWithoutOrderHistory(): void
    {
        $ecommerce = $this->getEcommerce(true, null, $this->createOrder(42, 100));

        $this->assertArrayNotHasKey('new_customer', $ecommerce);
    }

    public function testAddsNewCustomerDataForFirstOrder(): void
    {
        $orderHistory = $this->createMock(OrderHistory::class);
        $orderHistory->expects($this->once())->method('getPreviousOrdersSummary')->with(42, 100)
            ->willReturn(['order_count' => 0, 'lifetime_value' => 0.0]);

        $ecommerce = $this->getEcommerce(true, $orderHistory, $this->createOrder(42, 100));

        $this->assertTrue($ecommerce['new_customer']);
        $this->assertSame(0.0, $ecommerce['customer_lifetime_value']);
    }

    public function testAddsNewCustomerDataForReturningCustomer(): void
    {
        $orderHistory = $this->createMock(OrderHistory::class);
        $orderHistory->method('getPreviousOrdersSummary')
            ->willReturn(['order_count' => 2, 'lifetime_value' => 123.456]);

        $ecommerce = $this->getEcommerce(true, $orderHistory, $this->createOrder(42, 100));

        $this->assertFalse($ecommerce['new_customer']);
        $this->assertSame(123.46, $ecommerce['customer_lifetime_value']);
    }

    private function getEcommerce(bool $enabled, ?OrderHistory $orderHistory, Order $order): array
    {
        $config = $this->createMock(Config::class);
        $config->method('includeNewCustomerData')->willReturn($enabled);
        $config->method('includeCoupon')->willReturn(true);

        $orderItems = $this->createMock(OrderItems::class);
        $orderItems->method('setOrder')->willReturnSelf();
        $orderItems->method('get')->willReturn([]);

        $purchase = new Purchase(
            $orderItems,
            $config,
            new PriceFormatter(),
            $this->createMock(Session::class),
            $this->createMock(OrderTotals::class),
            null,
            $orderHistory
        );

        $data = $purchase->setOrder($order)->get();
        $this->assertSame('purchase', $data['event']);

        return $data['ecommerce'];
    }

    private function createOrder(?int $customerId, int $orderId, bool $isGuest = false): Order
    {
        $order = $this->createMock(Order::class);
        $order->method('getCustomerId')->willReturn($customerId);
        $order->method('getEntityId')->willReturn($orderId);
        $order->method('getCustomerIsGuest')->willReturn($isGuest ? 1 : 0);
        $order->method('getIncrementId')->willReturn('000000100');
        $order->method('getOrderCurrencyCode')->willReturn('USD');
        $order->method('getBaseCurrencyCode')->willReturn('USD');

        return $order;
    }
}
