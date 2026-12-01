<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\DataLayer\Event;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\App\ResourceConnection;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Customer\OrderHistory;
use Yireo\GoogleTagManager2\DataLayer\Event\Purchase;

/**
 * @magentoAppArea frontend
 */
class PurchaseNewCustomerDataTest extends TestCase
{
    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/include_new_customer_data 0
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Customer/_files/customer.php
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testOmitsNewCustomerDataByDefault(): void
    {
        $order = $this->assignOrderToCustomer($this->getOrder());

        $ecommerce = $this->getEcommerce($order);

        $this->assertArrayNotHasKey('new_customer', $ecommerce);
        $this->assertArrayNotHasKey('customer_lifetime_value', $ecommerce);
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/include_new_customer_data 1
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testOmitsNewCustomerDataForGuestOrder(): void
    {
        $ecommerce = $this->getEcommerce($this->getOrder());

        $this->assertArrayNotHasKey('new_customer', $ecommerce);
        $this->assertArrayNotHasKey('customer_lifetime_value', $ecommerce);
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/include_new_customer_data 1
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Customer/_files/customer.php
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testFirstOrderOfCustomerIsNewCustomer(): void
    {
        $order = $this->assignOrderToCustomer($this->getOrder());

        $ecommerce = $this->getEcommerce($order);

        $this->assertTrue($ecommerce['new_customer']);
        $this->assertSame(0.0, $ecommerce['customer_lifetime_value']);
    }

    /**
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Customer/_files/customer.php
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testOrderHistoryCountsPreviousOrdersNetOfRefunds(): void
    {
        $order = $this->assignOrderToCustomer($this->getOrder());
        $orderHistory = ObjectManager::getInstance()->create(OrderHistory::class);

        $summary = $orderHistory->getPreviousOrdersSummary(1, (int)$order->getEntityId() + 1);

        $this->assertSame(1, $summary['order_count']);
        $this->assertSame(90.0, $summary['lifetime_value']);
    }

    /**
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Customer/_files/customer.php
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testOrderHistoryIgnoresCanceledOrders(): void
    {
        $order = $this->assignOrderToCustomer($this->getOrder(), Order::STATE_CANCELED);
        $orderHistory = ObjectManager::getInstance()->create(OrderHistory::class);

        $summary = $orderHistory->getPreviousOrdersSummary(1, (int)$order->getEntityId() + 1);

        $this->assertSame(0, $summary['order_count']);
        $this->assertSame(0.0, $summary['lifetime_value']);
    }

    private function getEcommerce(OrderInterface $order): array
    {
        $purchaseEvent = ObjectManager::getInstance()->create(Purchase::class);
        $data = $purchaseEvent->setOrder($order)->get();
        $this->assertArrayHasKey('ecommerce', $data);

        return $data['ecommerce'];
    }

    private function assignOrderToCustomer(
        OrderInterface $order,
        string $state = Order::STATE_PROCESSING
    ): OrderInterface {
        $resourceConnection = ObjectManager::getInstance()->get(ResourceConnection::class);
        $resourceConnection->getConnection('sales')->update(
            $resourceConnection->getTableName('sales_order', 'sales'),
            [
                'customer_id' => 1,
                'customer_is_guest' => 0,
                'state' => $state,
                'base_grand_total' => 100,
                'base_total_refunded' => 10,
            ],
            ['entity_id = ?' => (int)$order->getEntityId()]
        );

        $order->setCustomerId(1);
        $order->setCustomerIsGuest(0);
        $order->setState($state);

        return $order;
    }

    private function getOrder(): OrderInterface
    {
        $orderRepository = ObjectManager::getInstance()->get(OrderRepositoryInterface::class);
        $searchCriteriaBuilder = ObjectManager::getInstance()->get(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->setPageSize(1);
        $items = $orderRepository->getList($searchCriteriaBuilder->create())->getItems();

        return array_shift($items);
    }
}
