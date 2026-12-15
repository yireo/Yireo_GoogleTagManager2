<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\ServerSide;

use Magento\Framework\App\ObjectManager;
use Magento\Framework\Event\ManagerInterface;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Event\Purchase;
use Yireo\GoogleTagManager2\ServerSide\Outbox\OutboxRepository;
use Yireo\GoogleTagManager2\SessionDataProvider\CheckoutSessionDataProvider;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\GetOrder;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\ServerSideConfig;

/**
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 * @magentoAppArea frontend
 */
class SuppressionTest extends TestCase
{
    use GetOrder;
    use ServerSideConfig;

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testBrowserPurchaseIsSuppressed(): void
    {
        $this->configureServerSide([
            'serverside_tracking/suppress_browser_purchase' => '1',
            'serverside_tracking/purchase_trigger' => 'invoice_pay',
        ]);
        $this->assertSame([], $this->getBrowserPurchaseEvent());

        $purchase = ObjectManager::getInstance()->create(Purchase::class);
        $serverSideEvent = $purchase->setOrder($this->getOrder())->setServerSide()->get();
        $this->assertSame('purchase', $serverSideEvent['event']);
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testPersistedImmediatePurchaseFallsBackUntilOutboxHandoff(): void
    {
        $this->configureServerSide(['serverside_tracking/suppress_browser_purchase' => '1']);
        $this->clearOutbox();

        $this->assertSame('purchase', $this->getBrowserPurchaseEvent()['event'] ?? null);

        $order = $this->getOrder();
        $outbox = ObjectManager::getInstance()->get(OutboxRepository::class);
        $outbox->add((int)$order->getStoreId(), 'purchase', 'purchase:' . $order->getEntityId(), '{}');
        $this->assertSame([], $this->getBrowserPurchaseEvent());
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testBrowserPurchaseIsNotSuppressedWhenDisabled(): void
    {
        $this->configureServerSide(['serverside_tracking/suppress_browser_purchase' => '0']);
        $this->assertSame('purchase', $this->getBrowserPurchaseEvent()['event'] ?? null);
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testBrowserPurchaseIsNotSuppressedWhenServerSidePurchaseIsDisabled(): void
    {
        $this->configureServerSide(['serverside_tracking/events' => 'refund']);
        $this->assertSame('purchase', $this->getBrowserPurchaseEvent()['event'] ?? null);
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testBrowserPurchaseIsNotSuppressedWithoutConsent(): void
    {
        $this->configureServerSide([
            'serverside_tracking/suppress_browser_purchase' => '1',
            'serverside_tracking/purchase_trigger' => 'invoice_pay',
            'serverside_tracking/require_consent' => '1',
            'consent/enabled' => '1',
        ]);

        $this->assertSame('purchase', $this->getBrowserPurchaseEvent()['event'] ?? null);

        $_COOKIE['yireo_gtm2_consent'] = rawurlencode('{"analytics":false,"marketing":true}');
        $this->assertSame('purchase', $this->getBrowserPurchaseEvent()['event'] ?? null);
        unset($_COOKIE['yireo_gtm2_consent']);
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testBrowserPurchaseIsSuppressedWithConsent(): void
    {
        $this->configureServerSide([
            'serverside_tracking/suppress_browser_purchase' => '1',
            'serverside_tracking/purchase_trigger' => 'order_state',
            'serverside_tracking/require_consent' => '1',
            'consent/enabled' => '1',
        ]);

        $_COOKIE['yireo_gtm2_consent'] = rawurlencode('{"analytics":true}');
        $event = $this->getBrowserPurchaseEvent();
        unset($_COOKIE['yireo_gtm2_consent']);

        $this->assertSame([], $event);
    }

    private function getBrowserPurchaseEvent(): array
    {
        $sessionDataProvider = ObjectManager::getInstance()->get(CheckoutSessionDataProvider::class);
        $sessionDataProvider->clear();

        ObjectManager::getInstance()->get(ManagerInterface::class)
            ->dispatch('sales_order_place_after', ['order' => $this->getOrder()]);

        return $sessionDataProvider->get()['purchase_event'] ?? [];
    }
}
