<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\DataLayer\Mapper;

use Magento\Framework\App\ObjectManager;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Item as OrderItem;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Mapper\OrderItemDataMapper;

/**
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class OrderItemDataMapperTest extends TestCase
{
    /**
     * @magentoDataFixture Magento/Sales/_files/order_configurable_product.php
     */
    public function testConfigurableItemUsesParentSkuAsItemIdAndChildSkuAsVariant(): void
    {
        $order = $this->loadOrder();
        $configurableItem = null;
        foreach ($order->getAllItems() as $item) {
            if ($item->getProductType() === 'configurable') {
                $configurableItem = $item;
            }
        }

        $this->assertInstanceOf(OrderItem::class, $configurableItem);
        $configurableItem->setSku('simple_10');
        $configurableItem->setName('Configurable Option 1');

        $data = $this->getMapper()->mapByOrderItem($configurableItem);

        $this->assertSame('configurable', $data['item_id'], json_encode($data));
        $this->assertSame('simple_10', $data['item_variant'], json_encode($data));
        $this->assertSame('Configurable Option 1', $data['item_name']);
        $this->assertSame(2.0, $data['quantity']);
        $this->assertArrayNotHasKey('availability', $data['details'] ?? []);
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testMissingProductFallsBackToOrderItemData(): void
    {
        $orderItem = $this->getOrderItem(['sku' => 'gtm-missing-sku', 'name' => 'Missing product']);

        $data = $this->getMapper()->mapByOrderItem($orderItem);

        $this->assertSame(['item_id', 'item_name', 'discount', 'quantity', 'price'], array_keys($data));
        $this->assertSame('gtm-missing-sku', $data['item_id']);
        $this->assertSame('Missing product', $data['item_name']);
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testExistingProductDataIsMergedWithoutAvailability(): void
    {
        $data = $this->getMapper()->mapByOrderItem($this->getOrderItem());

        $this->assertSame('simple', $data['item_id']);
        $this->assertArrayNotHasKey('availability', $data['details'] ?? []);
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/use_base_currency 0
     * @magentoConfigFixture current_store tax/display/type 1
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testItemPriceIsInOrderCurrencyByDefault(): void
    {
        $data = $this->getMapper()->mapByOrderItem($this->getOrderItem($this->getCurrencyRatePrices()));

        $this->assertSame(20.0, $data['price']);
    }

    /**
     * Bug 1: item prices must be base-currency prices when use_base_currency is enabled
     *
     * @magentoConfigFixture current_store googletagmanager2/settings/use_base_currency 1
     * @magentoConfigFixture current_store tax/display/type 1
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testItemPriceExcludingTaxIsInBaseCurrencyWhenConfigured(): void
    {
        $data = $this->getMapper()->mapByOrderItem($this->getOrderItem($this->getCurrencyRatePrices()));

        $this->assertSame(10.0, $data['price']);
    }

    /**
     * Bug 1: item prices must be base-currency prices when use_base_currency is enabled
     *
     * @magentoConfigFixture current_store googletagmanager2/settings/use_base_currency 1
     * @magentoConfigFixture current_store tax/display/type 2
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testItemPriceIncludingTaxIsInBaseCurrencyWhenConfigured(): void
    {
        $data = $this->getMapper()->mapByOrderItem($this->getOrderItem($this->getCurrencyRatePrices()));

        $this->assertSame(12.1, $data['price']);
    }

    /**
     * Bug 2: price is the unit price after discount, discount is the per-unit discount
     *
     * @magentoConfigFixture current_store googletagmanager2/settings/use_base_currency 0
     * @magentoConfigFixture current_store tax/display/type 1
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testItemPriceExcludingTaxIsUnitPriceAfterDiscount(): void
    {
        $data = $this->getMapper()->mapByOrderItem($this->getOrderItem($this->getDiscountedPrices()));

        $this->assertSame(2.0, $data['quantity']);
        $this->assertSame(2.0, $data['discount']);
        $this->assertSame(8.0, $data['price']);
    }

    /**
     * Bug 2: price is the unit price after discount, discount is the per-unit discount
     *
     * @magentoConfigFixture current_store googletagmanager2/settings/use_base_currency 0
     * @magentoConfigFixture current_store tax/display/type 2
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testItemPriceIncludingTaxIsUnitPriceAfterDiscount(): void
    {
        $data = $this->getMapper()->mapByOrderItem($this->getOrderItem($this->getDiscountedPrices()));

        $this->assertSame(2.0, $data['discount']);
        $this->assertSame(10.1, $data['price']);
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/use_base_currency 0
     * @magentoConfigFixture current_store googletagmanager2/settings/item_price_tax_mode excl
     * @magentoConfigFixture current_store tax/display/type 2
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testItemPriceExcludesTaxWhenTaxModeIsExcludingTax(): void
    {
        $data = $this->getMapper()->mapByOrderItem($this->getOrderItem($this->getDiscountedPrices()));

        $this->assertSame(2.0, $data['discount']);
        $this->assertSame(8.0, $data['price']);
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/use_base_currency 1
     * @magentoConfigFixture current_store googletagmanager2/settings/item_price_tax_mode excl
     * @magentoConfigFixture current_store tax/display/type 2
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testItemPriceExcludesTaxInBaseCurrencyWhenTaxModeIsExcludingTax(): void
    {
        $data = $this->getMapper()->mapByOrderItem($this->getOrderItem($this->getCurrencyRatePrices()));

        $this->assertSame(10.0, $data['price']);
    }

    private function getCurrencyRatePrices(): array
    {
        return [
            'price' => 20,
            'base_price' => 10,
            'price_incl_tax' => 24.2,
            'base_price_incl_tax' => 12.1,
            'row_total' => 40,
            'base_row_total' => 20,
            'row_total_incl_tax' => 48.4,
            'base_row_total_incl_tax' => 24.2,
            'discount_amount' => 0,
            'base_discount_amount' => 0,
        ];
    }

    private function getDiscountedPrices(): array
    {
        return [
            'price' => 10,
            'base_price' => 10,
            'price_incl_tax' => 12.1,
            'base_price_incl_tax' => 12.1,
            'row_total' => 20,
            'base_row_total' => 20,
            'row_total_incl_tax' => 24.2,
            'base_row_total_incl_tax' => 24.2,
            'discount_amount' => 4,
            'base_discount_amount' => 4,
        ];
    }

    private function getOrderItem(array $data = []): OrderItem
    {
        $order = $this->loadOrder();
        $order->setOrderCurrencyCode('EUR');
        $order->setBaseCurrencyCode('USD');
        $order->setBaseToOrderRate(2.0);

        $items = $order->getAllItems();
        $orderItem = array_shift($items);
        $this->assertInstanceOf(OrderItem::class, $orderItem);
        $orderItem->addData($data);

        return $orderItem;
    }

    private function loadOrder(): Order
    {
        $order = ObjectManager::getInstance()->create(Order::class);
        $order->loadByIncrementId('100000001');
        $this->assertNotEmpty($order->getId());

        return $order;
    }

    private function getMapper(): OrderItemDataMapper
    {
        return ObjectManager::getInstance()->create(OrderItemDataMapper::class);
    }
}
