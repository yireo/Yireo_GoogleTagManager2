<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\ServerSide\Payload;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Sales\Api\Data\CreditmemoInterface;
use Magento\Sales\Api\Data\CreditmemoItemInterface;
use Magento\Sales\Api\Data\OrderItemInterface;
use Magento\Sales\Model\Order;
use Magento\Store\Model\ScopeInterface;
use Magento\Tax\Model\Config as TaxConfig;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\Config;
use Yireo\GoogleTagManager2\DataLayer\Mapper\OrderItemDataMapper;
use Yireo\GoogleTagManager2\DataLayer\Mapper\ProductDataMapper;
use Yireo\GoogleTagManager2\ServerSide\Payload\CreditmemoRefund;
use Yireo\GoogleTagManager2\Util\ItemPriceResolver;
use Yireo\GoogleTagManager2\Util\PriceFormatter;

final class CreditmemoRefundTest extends TestCase
{
    public function testBuildUsesOrderCurrencyForTotalsAndItemPrices(): void
    {
        $ecommerce = $this->buildCurrencyPayload(false);

        self::assertSame('USD', $ecommerce['currency']);
        self::assertSame(70.0, $ecommerce['value']);
        self::assertSame(6.0, $ecommerce['tax']);
        self::assertSame(4.0, $ecommerce['shipping']);
        self::assertSame(30.0, $ecommerce['items'][0]['price']);
    }

    public function testBuildUsesBaseCurrencyForTotalsAndItemPrices(): void
    {
        $ecommerce = $this->buildCurrencyPayload(true);

        self::assertSame('EUR', $ecommerce['currency']);
        self::assertSame(35.0, $ecommerce['value']);
        self::assertSame(3.0, $ecommerce['tax']);
        self::assertSame(2.0, $ecommerce['shipping']);
        self::assertSame(15.0, $ecommerce['items'][0]['price']);
    }

    public function testBuildIncludesOnlyRefundedParentItemsAndUsesCreditmemoQuantity(): void
    {
        $parent = $this->createMock(OrderItemInterface::class);
        $parent->method('getItemId')->willReturn(11);
        $child = $this->createMock(OrderItemInterface::class);
        $child->method('getItemId')->willReturn(12);
        $child->method('getParentItemId')->willReturn(11);

        $order = $this->createMock(Order::class);
        $order->method('getItems')->willReturn([$parent, $child]);

        $creditmemo = $this->createMock(CreditmemoInterface::class);
        $creditmemo->method('getItems')->willReturn([
            $this->createCreditmemoItem(11, 2.0),
            $this->createCreditmemoItem(12, 2.0),
            $this->createCreditmemoItem(11, 0.0),
            $this->createCreditmemoItem(14, 1.0),
        ]);

        $mapper = $this->createMock(OrderItemDataMapper::class);
        $mapper->expects($this->once())->method('mapByOrderItem')->with($parent)
            ->willReturn(['item_id' => 'parent', 'price' => 30.0, 'quantity' => 5.0]);

        $builder = new CreditmemoRefund(
            $mapper,
            new PriceFormatter(),
            $this->createMock(Config::class),
            $this->createMock(ScopeConfigInterface::class)
        );
        $payload = $builder->build($creditmemo, $order);

        self::assertSame('refund', $payload['event']);
        self::assertSame(
            [['item_id' => 'parent', 'price' => 30.0, 'quantity' => 2.0]],
            $payload['ecommerce']['items']
        );
    }

    public function testRefundCouponFollowsThePurchaseCouponSetting(): void
    {
        $order = $this->createMock(Order::class);
        $order->method('getStoreId')->willReturn(2);
        $order->method('getCouponCode')->willReturn('REFUND10');
        $creditmemo = $this->createMock(CreditmemoInterface::class);
        $creditmemo->method('getItems')->willReturn([]);
        $mapper = $this->createMock(OrderItemDataMapper::class);
        $config = $this->createMock(Config::class);
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects($this->exactly(2))->method('isSetFlag')
            ->with('googletagmanager2/settings/include_coupon', ScopeInterface::SCOPE_STORE, 2)
            ->willReturn(true, false);

        $builder = new CreditmemoRefund($mapper, new PriceFormatter(), $config, $scopeConfig);
        self::assertSame('REFUND10', $builder->build($creditmemo, $order)['ecommerce']['coupon'] ?? null);
        self::assertArrayNotHasKey('coupon', $builder->build($creditmemo, $order)['ecommerce']);
    }

    private function buildCurrencyPayload(bool $useBaseCurrency): array
    {
        $priceFormatter = new PriceFormatter();
        $config = $this->createMock(Config::class);
        $config->method('useBaseCurrency')->willReturn($useBaseCurrency);

        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(
            static fn (string $path): ?int => match ($path) {
                TaxConfig::CONFIG_XML_PATH_PRICE_DISPLAY_TYPE => TaxConfig::DISPLAY_TYPE_EXCLUDING_TAX,
                'googletagmanager2/settings/use_base_currency' => (int)$useBaseCurrency,
                default => null,
            }
        );
        $productRepository = $this->createMock(ProductRepositoryInterface::class);
        $productRepository->method('get')->willReturn($this->createMock(ProductInterface::class));
        $productMapper = $this->createMock(ProductDataMapper::class);
        $productMapper->method('mapByProduct')->willReturn([]);
        $itemMapper = new OrderItemDataMapper(
            $productMapper,
            $productRepository,
            $priceFormatter,
            $scopeConfig,
            new ItemPriceResolver($scopeConfig)
        );

        $orderItem = $this->createMock(OrderItemInterface::class);
        $orderItem->method('getItemId')->willReturn(11);
        $orderItem->method('getSku')->willReturn('sku');
        $orderItem->method('getQtyOrdered')->willReturn(5.0);
        $orderItem->method('getStoreId')->willReturn(1);
        $orderItem->method('getPrice')->willReturn(30.0);
        $orderItem->method('getBasePrice')->willReturn(15.0);
        $orderItem->method('getPriceInclTax')->willReturn(33.0);
        $orderItem->method('getBasePriceInclTax')->willReturn(16.5);

        $order = $this->createMock(Order::class);
        $order->method('getItems')->willReturn([$orderItem]);
        $order->method('getOrderCurrencyCode')->willReturn('USD');
        $order->method('getBaseCurrencyCode')->willReturn('EUR');
        $order->method('getBaseToOrderRate')->willReturn(2.0);

        $creditmemoItem = $this->createCreditmemoItem(11, 2.0);
        $creditmemoItem->method('getPrice')->willReturn(30.0);
        $creditmemoItem->method('getBasePrice')->willReturn(15.0);
        $creditmemoItem->method('getPriceInclTax')->willReturn(33.0);
        $creditmemoItem->method('getBasePriceInclTax')->willReturn(16.5);

        $creditmemo = $this->createMock(CreditmemoInterface::class);
        $creditmemo->method('getItems')->willReturn([$creditmemoItem]);
        $creditmemo->method('getGrandTotal')->willReturn(70.0);
        $creditmemo->method('getBaseGrandTotal')->willReturn(35.0);
        $creditmemo->method('getTaxAmount')->willReturn(6.0);
        $creditmemo->method('getBaseTaxAmount')->willReturn(3.0);
        $creditmemo->method('getShippingAmount')->willReturn(4.0);
        $creditmemo->method('getBaseShippingAmount')->willReturn(2.0);
        $creditmemo->method('getBaseToOrderRate')->willReturn(2.0);

        return (new CreditmemoRefund($itemMapper, $priceFormatter, $config, $scopeConfig))
            ->build($creditmemo, $order)['ecommerce'];
    }

    private function createCreditmemoItem(int $id, float $quantity): CreditmemoItemInterface&MockObject
    {
        $item = $this->createMock(CreditmemoItemInterface::class);
        $item->method('getOrderItemId')->willReturn($id);
        $item->method('getQty')->willReturn($quantity);

        return $item;
    }
}
