<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\DataLayer\Mapper;

use Magento\Framework\App\ObjectManager;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Mapper\GuestDataMapper;
use Yireo\GoogleTagManager2\DataLayer\Mapper\OrderDataMapper;

/**
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class OrderDataMapperTest extends TestCase
{
    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/customer_eav_attributes id,firstname,lastname
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testGuestOrderUsesDoublePrefixedGuestKeys(): void
    {
        $order = $this->loadOrder();
        $order->setCustomerFirstname('Jane');
        $order->setCustomerLastname('Doe');

        $guestData = ObjectManager::getInstance()->create(GuestDataMapper::class)->mapByOrder($order);
        $this->assertSame([
            'customer_customer_firstname' => 'Jane',
            'customer_customer_lastname' => 'Doe',
        ], $guestData);

        $data = $this->getMapper()->mapByOrder($order);
        $this->assertSame($guestData, $data['customer']);
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/customer_eav_attributes id,firstname,lastname
     * @magentoDataFixture Magento/Sales/_files/order_with_customer.php
     */
    public function testCustomerOrderUsesCustomerDataMapperKeys(): void
    {
        $data = $this->getMapper()->mapByOrder($this->loadOrder());

        $this->assertEquals(1, $data['customer']['id'] ?? null, json_encode($data['customer']));
        $this->assertSame('John', $data['customer']['firstname'] ?? null);
        $this->assertSame('Smith', $data['customer']['lastname'] ?? null);
        $this->assertArrayNotHasKey('customer_customer_firstname', $data['customer']);
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/include_coupon 1
     * @magentoConfigFixture current_store payment/checkmo/title GTM Check Title
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testRealOrderData(): void
    {
        $order = $this->loadOrder();
        $order->setCouponCode('GTMCOUPON');

        $data = $this->getMapper()->mapByOrder($order);

        $this->assertSame('100000001', $data['id']);
        $this->assertSame('USD', $data['currency']);
        $this->assertSame('GTMCOUPON', $data['coupon']);
        $this->assertSame('checkmo', $data['payment_method']);
        $this->assertSame('checkmo', $data['payment_type']);
        $this->assertSame('GTM Check Title', $data['paymentType']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $data['date']);
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/include_coupon 0
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testCouponIsOmittedWhenDisabled(): void
    {
        $order = $this->loadOrder();
        $order->setCouponCode('GTMCOUPON');

        $this->assertArrayNotHasKey('coupon', $this->getMapper()->mapByOrder($order));
    }

    private function loadOrder(): Order
    {
        $order = ObjectManager::getInstance()->create(Order::class);
        $order->loadByIncrementId('100000001');
        $this->assertNotEmpty($order->getId());

        return $order;
    }

    private function getMapper(): OrderDataMapper
    {
        return ObjectManager::getInstance()->create(OrderDataMapper::class);
    }
}
