<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\ServerSide\Payload;

use Magento\Framework\App\ObjectManager;
use Magento\Sales\Model\Order\Creditmemo;
use Magento\Sales\Model\ResourceModel\Order\Creditmemo\Collection;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\ServerSide\Payload\CreditmemoRefund;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class CreditmemoRefundTest extends TestCase
{
    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/use_base_currency 0
     * @magentoConfigFixture current_store tax/display/type 1
     * @magentoDataFixture Magento/Sales/_files/creditmemo_for_get.php
     */
    public function testRefundItemsUseOrderCurrencyByDefault(): void
    {
        $creditmemo = $this->getCreditmemo();

        $data = $this->getBuilder()->build($creditmemo, $creditmemo->getOrder());

        $this->assertSame('EUR', $data['ecommerce']['currency']);
        $this->assertNotEmpty($data['ecommerce']['items']);
        foreach ($data['ecommerce']['items'] as $item) {
            $this->assertSame(20.0, $item['price'], json_encode($item));
        }
    }

    /**
     * Bug 1: refund item prices must be base-currency prices when use_base_currency is enabled
     *
     * @magentoConfigFixture current_store googletagmanager2/settings/use_base_currency 1
     * @magentoConfigFixture current_store tax/display/type 1
     * @magentoDataFixture Magento/Sales/_files/creditmemo_for_get.php
     */
    public function testRefundItemsUseBaseCurrencyWhenConfigured(): void
    {
        $creditmemo = $this->getCreditmemo();

        $data = $this->getBuilder()->build($creditmemo, $creditmemo->getOrder());

        $this->assertSame('USD', $data['ecommerce']['currency']);
        $this->assertNotEmpty($data['ecommerce']['items']);
        foreach ($data['ecommerce']['items'] as $item) {
            $this->assertSame(10.0, $item['price'], json_encode($item));
        }
    }

    private function getCreditmemo(): Creditmemo
    {
        $creditmemo = ObjectManager::getInstance()->create(Collection::class)->getFirstItem();
        $this->assertNotEmpty($creditmemo->getId());

        $order = $creditmemo->getOrder();
        $order->setOrderCurrencyCode('EUR');
        $order->setBaseCurrencyCode('USD');
        $order->setBaseToOrderRate(2.0);
        foreach ($order->getAllItems() as $orderItem) {
            $orderItem->addData([
                'price' => 20,
                'base_price' => 10,
                'price_incl_tax' => 20,
                'base_price_incl_tax' => 10,
                'row_total' => 40,
                'base_row_total' => 20,
                'row_total_incl_tax' => 40,
                'base_row_total_incl_tax' => 20,
                'discount_amount' => 0,
                'base_discount_amount' => 0,
            ]);
        }

        return $creditmemo;
    }

    private function getBuilder(): CreditmemoRefund
    {
        return ObjectManager::getInstance()->create(CreditmemoRefund::class);
    }
}
