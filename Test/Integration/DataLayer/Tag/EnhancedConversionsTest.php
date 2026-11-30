<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\DataLayer\Tag;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\App\ObjectManager;
use Magento\Sales\Api\OrderAddressRepositoryInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Tag\EnhancedConversions;

/**
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class EnhancedConversionsTest extends TestCase
{
    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testHashesRealOrderValues(): void
    {
        $order = $this->loadOrder();
        $order->setCustomerFirstname(' Jane ')->setCustomerLastname('DOE');
        ObjectManager::getInstance()->get(OrderRepositoryInterface::class)->save($order);

        $data = $this->getEnhancedConversions($order)->merge();

        $this->assertSame(hash('sha256', 'customer@example.com'), $data['sha256_email_address']);
        $this->assertSame(hash('sha256', 'jane'), $data['sha256_customer_firstname']);
        $this->assertSame(hash('sha256', 'doe'), $data['sha256_customer_lastname']);
        $this->assertSame(hash('sha256', '11111111'), $data['sha256_customer_telephone']);
        $this->assertSame(hash('sha256', 'street'), $data['sha256_customer_street']);
        $this->assertSame(hash('sha256', 'los angeles'), $data['sha256_customer_city']);
        $this->assertSame(hash('sha256', 'us'), $data['sha256_customer_country']);
        $this->assertSame(hash('sha256', '11111'), $data['sha256_customer_postcode']);
    }

    /**
     * Bug 4: empty source values must give an empty string or an omitted key, not sha256('')
     *
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testOrderWithoutTelephoneDoesNotHashEmptyString(): void
    {
        $order = $this->loadOrder();
        $billingAddress = $order->getBillingAddress()->setTelephone(null);
        ObjectManager::getInstance()->get(OrderAddressRepositoryInterface::class)->save($billingAddress);

        $data = $this->getEnhancedConversions($order)->merge();

        $this->assertSame(hash('sha256', 'customer@example.com'), $data['sha256_email_address']);
        $this->assertSame('', $data['sha256_customer_telephone'] ?? '');
        $this->assertNotContains(hash('sha256', ''), $data, json_encode($data));
    }

    private function getEnhancedConversions(Order $order): EnhancedConversions
    {
        $objectManager = ObjectManager::getInstance();
        $checkoutSession = $objectManager->get(CheckoutSession::class);
        $checkoutSession->setLastRealOrderId($order->getIncrementId());

        return $objectManager->create(EnhancedConversions::class, ['checkoutSession' => $checkoutSession]);
    }

    private function loadOrder(): Order
    {
        $order = ObjectManager::getInstance()->create(Order::class);
        $order->loadByIncrementId('100000001');
        $this->assertNotEmpty($order->getId());

        return $order;
    }
}
