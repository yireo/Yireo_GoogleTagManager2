<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\ServerSide\Payload;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Sales\Api\Data\CreditmemoInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Store\Model\ScopeInterface;
use Yireo\GoogleTagManager2\Config\Config;
use Yireo\GoogleTagManager2\DataLayer\Mapper\OrderItemDataMapper;
use Yireo\GoogleTagManager2\Util\PriceFormatter;

class CreditmemoRefund
{
    private OrderItemDataMapper $orderItemDataMapper;
    private PriceFormatter $priceFormatter;
    private Config $config;
    private ScopeConfigInterface $scopeConfig;

    public function __construct(
        OrderItemDataMapper $orderItemDataMapper,
        PriceFormatter $priceFormatter,
        Config $config,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->orderItemDataMapper = $orderItemDataMapper;
        $this->priceFormatter = $priceFormatter;
        $this->config = $config;
        $this->scopeConfig = $scopeConfig;
    }

    public function build(CreditmemoInterface $creditmemo, OrderInterface $order): array
    {
        $storeId = $order->getStoreId();
        $useBaseCurrency = $this->config->useBaseCurrency($storeId !== null ? (int)$storeId : null);

        $value = $useBaseCurrency ? (float)$creditmemo->getBaseGrandTotal() : (float)$creditmemo->getGrandTotal();
        $tax = $useBaseCurrency ? (float)$creditmemo->getBaseTaxAmount() : (float)$creditmemo->getTaxAmount();
        $shipping = $useBaseCurrency
            ? (float)$creditmemo->getBaseShippingAmount()
            : (float)$creditmemo->getShippingAmount();

        $ecommerce = [
            'transaction_id' => $order->getIncrementId(),
            'affiliation' => $this->config->getStoreName(),
            'currency' => $useBaseCurrency ? $order->getBaseCurrencyCode() : $order->getOrderCurrencyCode(),
            'value' => $this->priceFormatter->format($value),
            'tax' => $this->priceFormatter->format($tax),
            'shipping' => $this->priceFormatter->format($shipping),
            'items' => $this->getItems($creditmemo, $order),
        ];

        $coupon = (string)$order->getCouponCode();
        if ($coupon !== '' && $this->scopeConfig->isSetFlag(
            'googletagmanager2/settings/include_coupon',
            ScopeInterface::SCOPE_STORE,
            $storeId
        )) {
            $ecommerce['coupon'] = $coupon;
        }

        return ['event' => 'refund', 'ecommerce' => $ecommerce];
    }

    private function getItems(CreditmemoInterface $creditmemo, OrderInterface $order): array
    {
        $orderItemsById = [];
        foreach ($order->getItems() ?? [] as $orderItem) {
            $orderItemsById[(int)$orderItem->getItemId()] = $orderItem;
        }

        $items = [];
        foreach ($creditmemo->getItems() as $creditmemoItem) {
            if ((float)$creditmemoItem->getQty() <= 0) {
                continue;
            }

            $orderItem = $orderItemsById[(int)$creditmemoItem->getOrderItemId()] ?? null;
            if (!$orderItem || $orderItem->getParentItemId()) {
                continue;
            }

            $itemData = $this->orderItemDataMapper->mapByOrderItem($orderItem);
            $itemData['quantity'] = (float)$creditmemoItem->getQty();
            $items[] = $itemData;
        }

        return $items;
    }
}
