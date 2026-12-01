<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\DataLayer\Event;

use Magento\Catalog\Model\Product;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\App\ObjectManager;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Event\Purchase;

/**
 * @magentoAppArea frontend
 */
class PurchaseTest extends TestCase
{
    private const COUPON_CODE = 'GTMTEST';

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/enabled 1
     * @magentoConfigFixture current_store googletagmanager2/settings/method 1
     * @magentoConfigFixture current_store googletagmanager2/settings/id test
     * @magentoAppArea frontend
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testValidDataLayerWithCart()
    {
        $purchaseEvent = ObjectManager::getInstance()->get(Purchase::class);
        $data = $purchaseEvent->setOrder($this->getOrder())->get();

        $this->assertNotEmpty($data);
        $this->assertCount(1, $data['ecommerce']['items']);
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/enabled 1
     * @magentoConfigFixture current_store googletagmanager2/settings/method 1
     * @magentoConfigFixture current_store googletagmanager2/settings/id test
     * @magentoConfigFixture current_store googletagmanager2/settings/order_states_for_purchase_event payment_review,pending_payment,holded,processing,complete
     * @magentoAppArea frontend
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testValidDataLayerWithCartWithSpecificOrderStates()
    {
        $purchaseEvent = ObjectManager::getInstance()->get(Purchase::class);
        $data = $purchaseEvent->setOrder($this->getOrder())->get();

        $this->assertNotEmpty($data);
        $this->assertCount(1, $data['ecommerce']['items']);
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/serverside_enabled 0
     * @magentoConfigFixture current_store googletagmanager2/settings/order_states_filter_browser 1
     * @magentoConfigFixture current_store googletagmanager2/settings/order_states_for_purchase_event processing,complete
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testCanceledOrderIsSuppressedWhenBrowserFilterIsEnabled(): void
    {
        $this->assertSame([], $this->getPurchaseDataForState(Order::STATE_CANCELED));
        $this->assertNotEmpty($this->getPurchaseDataForState(Order::STATE_PROCESSING));
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/serverside_enabled 0
     * @magentoConfigFixture current_store googletagmanager2/settings/order_states_filter_browser 0
     * @magentoConfigFixture current_store googletagmanager2/settings/order_states_for_purchase_event processing,complete
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testCanceledOrderIsNotSuppressedWhenBrowserFilterIsDisabled(): void
    {
        $this->assertNotEmpty($this->getPurchaseDataForState(Order::STATE_CANCELED));
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/serverside_enabled 0
     * @magentoConfigFixture current_store googletagmanager2/settings/order_states_filter_browser 1
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testEmptyOrderStatesFallBackToDefaultStates(): void
    {
        ObjectManager::getInstance()->get(MutableScopeConfigInterface::class)->setValue(
            'googletagmanager2/settings/order_states_for_purchase_event',
            '',
            ScopeInterface::SCOPE_STORE,
            'default'
        );

        $this->assertNotEmpty($this->getPurchaseDataForState(Order::STATE_PROCESSING));
        $this->assertSame([], $this->getPurchaseDataForState(Order::STATE_CANCELED));
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/max_transaction_value 0
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testValueAdjustedEqualsValueWithoutMaximum()
    {
        $ecommerce = $this->getEcommerceData();

        $this->assertSame(90.0, $ecommerce['value']);
        $this->assertSame(90.0, $ecommerce['value_adjusted']);
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/max_transaction_value 50
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testValueAdjustedIsCappedButValueIsNot()
    {
        $ecommerce = $this->getEcommerceData();

        $this->assertSame(90.0, $ecommerce['value']);
        $this->assertSame(50.0, $ecommerce['value_adjusted']);
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/max_transaction_value 0
     * @magentoConfigFixture current_store googletagmanager2/settings/include_shipping_in_adjusted_value 1
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testValueAdjustedIncludesShippingWhenEnabled()
    {
        $ecommerce = $this->getEcommerceData();

        $this->assertSame(90.0, $ecommerce['value']);
        $this->assertSame(20.0, $ecommerce['shipping']);
        $this->assertSame(110.0, $ecommerce['value_adjusted']);
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/use_base_currency 0
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testValueAdjustedCurrencyIsOrderCurrency()
    {
        $ecommerce = $this->getEcommerceData();

        $this->assertArrayHasKey('value_adjusted_currency', $ecommerce);
        $this->assertSame('USD', $ecommerce['value_adjusted_currency']);
        $this->assertSame('USD', $ecommerce['currency']);
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/use_base_currency 1
     * @magentoConfigFixture current_store googletagmanager2/settings/max_transaction_value 0
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testBaseCurrencyOnlyAppliesToValueNotToValueAdjusted()
    {
        $ecommerce = $this->getEcommerceData();

        $this->assertSame('EUR', $ecommerce['currency']);
        $this->assertSame(45.0, $ecommerce['value']);
        $this->assertSame(10.0, $ecommerce['shipping']);
        $this->assertSame(4.0, $ecommerce['tax']);

        $this->assertSame(90.0, $ecommerce['value_adjusted'], 'value_adjusted should be in order currency');
        $this->assertArrayHasKey('value_adjusted_currency', $ecommerce);
        $this->assertSame('USD', $ecommerce['value_adjusted_currency']);
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/include_coupon 1
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testIncludesOrderCouponWhenEnabled(): void
    {
        $ecommerce = $this->getEcommerceDataWithCoupon();

        $this->assertSame(self::COUPON_CODE, $ecommerce['coupon']);
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/include_coupon 0
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testOmitsOrderCouponWhenDisabled(): void
    {
        $ecommerce = $this->getEcommerceDataWithCoupon();

        $this->assertArrayNotHasKey('coupon', $ecommerce);
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/use_base_currency 0
     * @magentoConfigFixture current_store googletagmanager2/settings/item_price_tax_mode excl
     * @magentoConfigFixture current_store tax/display/type 2
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testItemPricesAddUpToValueWhenTaxModeIsExcludingTax(): void
    {
        $order = $this->getOrder();
        $order->setSubtotal(20);
        $order->setDiscountAmount(-4);
        $order->setShippingDiscountAmount(0);
        $items = $order->getAllVisibleItems();
        $this->assertCount(1, $items);
        reset($items)->addData([
            'qty_ordered' => 2,
            'price' => 10,
            'price_incl_tax' => 12.1,
            'discount_amount' => 4,
        ]);

        $purchaseEvent = ObjectManager::getInstance()->create(Purchase::class);
        $ecommerce = $purchaseEvent->setOrder($order)->get()['ecommerce'];

        $this->assertSame(16.0, $ecommerce['value']);
        $this->assertCount(1, $ecommerce['items']);
        $item = $ecommerce['items'][0];
        $this->assertSame(2.0, $item['discount']);
        $this->assertSame(8.0, $item['price']);
        $this->assertSame($ecommerce['value'], $item['price'] * $item['quantity']);
    }

    private function getPurchaseDataForState(string $state): array
    {
        $order = $this->getOrder();
        $order->setState($state);

        $purchaseEvent = ObjectManager::getInstance()->create(Purchase::class);

        return $purchaseEvent->setOrder($order)->get();
    }

    private function getEcommerceDataWithCoupon(): array
    {
        $order = $this->getOrder();
        $order->setCouponCode(self::COUPON_CODE);

        $purchaseEvent = ObjectManager::getInstance()->create(Purchase::class);
        $data = $purchaseEvent->setOrder($order)->get();
        $this->assertSame('purchase', $data['event']);
        $this->assertArrayHasKey('ecommerce', $data);

        return $data['ecommerce'];
    }

    private function getEcommerceData(): array
    {
        $order = $this->getOrder();
        $order->setOrderCurrencyCode('USD');
        $order->setBaseCurrencyCode('EUR');
        $order->setSubtotal(100);
        $order->setDiscountAmount(-10);
        $order->setShippingAmount(20);
        $order->setShippingDiscountAmount(0);
        $order->setTaxAmount(8);
        $order->setBaseSubtotal(50);
        $order->setBaseDiscountAmount(-5);
        $order->setBaseShippingAmount(10);
        $order->setBaseShippingDiscountAmount(0);
        $order->setBaseTaxAmount(4);

        $purchaseEvent = ObjectManager::getInstance()->create(Purchase::class);
        $data = $purchaseEvent->setOrder($order)->get();
        $this->assertArrayHasKey('ecommerce', $data);

        return $data['ecommerce'];
    }

    private function getOrder(): OrderInterface
    {
        $orderRepository = ObjectManager::getInstance()->get(OrderRepositoryInterface::class);
        $searchCriteriaBuilder = ObjectManager::getInstance()->get(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->setPageSize(1);
        $searchResults = $orderRepository->getList($searchCriteriaBuilder->create());
        $items = $searchResults->getItems();
        return array_shift($items);
    }
}
