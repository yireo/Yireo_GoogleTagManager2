<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\ServerSide;

use Magento\Framework\App\ObjectManager;
use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\PaymentInterfaceFactory;
use Magento\Sales\Api\CreditmemoManagementInterface;
use Magento\Sales\Api\CreditmemoRepositoryInterface;
use Magento\Sales\Api\InvoiceRepositoryInterface;
use Magento\Sales\Api\OrderManagementInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\CreditmemoFactory;
use Magento\Sales\Model\Service\InvoiceService;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Event\Purchase;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\GetCheckoutQuote;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\ServerSideConfig;

/**
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 * @magentoAppArea frontend
 */
final class OrderLifecycleTest extends TestCase
{
    use GetCheckoutQuote;
    use ServerSideConfig;

    /**
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     * @magentoConfigFixture current_store payment/checkmo/active 1
     * @magentoConfigFixture current_store carriers/flatrate/active 1
     */
    public function testImmediatePurchaseIsEnqueuedWhenMagentoPlacesOrder(): void
    {
        $this->configureServerSide([
            'serverside_tracking/suppress_browser_purchase' => '1',
            'serverside_tracking/require_consent' => '1',
            'consent/enabled' => '1',
        ]);
        $order = $this->placeOrder(true);
        $event = $this->purchasePayload($order);
        self::assertSame($order->getOrderCurrencyCode(), $event['currency']);
        self::assertNotEmpty($event['items']);
        self::assertSame([], $this->getBrowserPurchase($order));
    }

    /**
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     * @magentoConfigFixture current_store payment/checkmo/active 1
     * @magentoConfigFixture current_store carriers/flatrate/active 1
     */
    public function testImmediatePurchaseRemainsBrowserEligibleWhenConsentPreventsHandoff(): void
    {
        $this->configureServerSide([
            'serverside_tracking/suppress_browser_purchase' => '1',
            'serverside_tracking/require_consent' => '1',
            'consent/enabled' => '1',
        ]);
        $order = $this->placeOrder(false);

        self::assertSame([], $this->getOutboxRows('purchase'));
        $event = $this->getBrowserPurchase($order);
        self::assertSame('purchase', $event['event'] ?? null);
        self::assertSame($order->getIncrementId(), $event['ecommerce']['transaction_id']);
    }

    /**
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     * @magentoConfigFixture current_store payment/checkmo/active 1
     * @magentoConfigFixture current_store carriers/flatrate/active 1
     */
    public function testOrderStatePurchaseWaitsForMagentoHoldAndUsesStoredContext(): void
    {
        $this->configureServerSide([
            'serverside_tracking/purchase_trigger' => 'order_state',
            'settings/order_states_for_purchase_event' => 'holded',
        ]);
        $order = $this->placeOrder();
        self::assertSame([], $this->getOutboxRows('purchase'));
        self::assertSame([], $this->getBrowserPurchase($order));

        $om = ObjectManager::getInstance();
        $om->get(OrderManagementInterface::class)->hold((int)$order->getEntityId());
        $om->get(OrderRepositoryInterface::class)->save($order);
        $this->purchasePayload($order);
    }

    /**
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     * @magentoConfigFixture current_store payment/checkmo/active 1
     * @magentoConfigFixture current_store carriers/flatrate/active 1
     */
    public function testMagentoInvoicePaymentAndPartialCreditmemoProduceSeparateEvents(): void
    {
        $this->configureServerSide(['serverside_tracking/purchase_trigger' => 'invoice_pay']);
        $order = $this->placeOrder();
        self::assertSame([], $this->getOutboxRows('purchase'));
        self::assertSame([], $this->getBrowserPurchase($order));

        $om = ObjectManager::getInstance();
        $invoice = $om->get(InvoiceService::class)->prepareInvoice($order);
        $invoice->register()->pay();
        $om->get(InvoiceRepositoryInterface::class)->save($invoice);
        $om->get(OrderRepositoryInterface::class)->save($order);
        $this->purchasePayload($order);

        $item = current($order->getAllVisibleItems());
        $creditmemo = $om->get(CreditmemoFactory::class)->createByOrder(
            $order,
            ['qtys' => [$item->getItemId() => 1]]
        );
        $om->get(CreditmemoManagementInterface::class)->refund($creditmemo, true);
        $om->get(CreditmemoRepositoryInterface::class)->save($creditmemo);
        $rows = $this->getOutboxRows('refund');
        self::assertCount(1, $rows);
        self::assertSame('refund:' . $creditmemo->getEntityId(), $rows[0]['dedup_key']);

        $payload = json_decode($rows[0]['payload'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('1111111111.1699999999', $payload['client_id']);
        self::assertSame('refund', $payload['events'][0]['name']);
        $params = $payload['events'][0]['params'];
        self::assertSame($order->getIncrementId(), $params['transaction_id']);
        self::assertEquals($creditmemo->getGrandTotal(), $params['value']);
        self::assertLessThan((float)$order->getGrandTotal(), (float)$creditmemo->getGrandTotal());
        self::assertCount(1, $params['items']);
        self::assertSame($item->getSku(), $params['items'][0]['item_id']);
        self::assertSame(1, $params['items'][0]['quantity']);
    }

    /**
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     * @magentoConfigFixture current_store payment/checkmo/active 1
     * @magentoConfigFixture current_store carriers/flatrate/active 1
     */
    public function testDistinctCreditmemosPublishButSavingTheSameMemoAgainDoesNot(): void
    {
        $this->configureServerSide(['serverside_tracking/events' => 'refund']);
        $order = $this->placeOrder();
        $om = ObjectManager::getInstance();
        $invoice = $om->get(InvoiceService::class)->prepareInvoice($order);
        $invoice->register()->pay();
        $om->get(InvoiceRepositoryInterface::class)->save($invoice);
        $om->get(OrderRepositoryInterface::class)->save($order);

        $item = current($order->getAllVisibleItems());
        $refundData = ['qtys' => [$item->getItemId() => 1], 'shipping_amount' => 0];
        $factory = $om->get(CreditmemoFactory::class);
        $refundService = $om->get(CreditmemoManagementInterface::class);
        $first = $refundService->refund($factory->createByOrder($order, $refundData), true);
        $firstKey = 'refund:' . $first->getEntityId();
        self::assertSame([$firstKey], array_column($this->getOutboxRows('refund'), 'dedup_key'));

        $first->setCustomerNote('Creditmemo saved again');
        $om->get(CreditmemoRepositoryInterface::class)->save($first);
        self::assertSame([$firstKey], array_column($this->getOutboxRows('refund'), 'dedup_key'));

        $second = $refundService->refund($factory->createByOrder($order, $refundData), true);
        self::assertNotSame($first->getEntityId(), $second->getEntityId());
        $rows = $this->getOutboxRows('refund');
        self::assertEqualsCanonicalizing(
            [$firstKey, 'refund:' . $second->getEntityId()],
            array_column($rows, 'dedup_key')
        );
        foreach ($rows as $row) {
            $payload = json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR);
            self::assertSame($order->getIncrementId(), $payload['events'][0]['params']['transaction_id']);
            self::assertSame(1, $payload['events'][0]['params']['items'][0]['quantity']);
        }
    }

    private function placeOrder(?bool $grantConsent = null): Order
    {
        $this->clearOutbox();
        $om = ObjectManager::getInstance();
        $quote = $this->getCheckoutQuote();
        $quote->getShippingAddress()->setShippingMethod('flatrate_flatrate')->setCollectShippingRates(true);
        $om->get(CartRepositoryInterface::class)->save($quote);
        $this->useCheckoutQuote($quote);
        $payment = $om->get(PaymentInterfaceFactory::class)->create()->setMethod('checkmo');
        $_COOKIE['_ga'] = 'GA1.1.1111111111.1699999999';
        $_COOKIE['_ga_TEST123'] = 'GS1.1.1700000001.1.1.1700000002.0.0.0';
        if ($grantConsent !== null) {
            $_COOKIE['yireo_gtm2_consent'] = rawurlencode(json_encode(
                ['analytics' => $grantConsent, 'marketing' => false],
                JSON_THROW_ON_ERROR
            ));
        }

        try {
            $id = $om->get(CartManagementInterface::class)->placeOrder((int)$quote->getId(), $payment);
        } finally {
            unset($_COOKIE['_ga'], $_COOKIE['_ga_TEST123'], $_COOKIE['yireo_gtm2_consent']);
        }

        $order = $om->get(OrderRepositoryInterface::class)->get($id);
        self::assertInstanceOf(Order::class, $order);
        return $order;
    }

    private function purchasePayload(Order $order): array
    {
        $rows = $this->getOutboxRows('purchase');
        self::assertCount(1, $rows);
        self::assertSame('purchase:' . $order->getEntityId(), $rows[0]['dedup_key']);
        self::assertSame('pending', $rows[0]['status']);
        $payload = json_decode($rows[0]['payload'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('1111111111.1699999999', $payload['client_id']);
        self::assertSame('purchase', $payload['events'][0]['name']);
        $params = $payload['events'][0]['params'];
        self::assertSame($order->getIncrementId(), $params['transaction_id']);
        self::assertSame(1700000001, $params['session_id']);
        return $params;
    }

    private function getBrowserPurchase(Order $order): array
    {
        $purchase = ObjectManager::getInstance()->create(Purchase::class);
        return $purchase->setOrder($order)->get();
    }
}
