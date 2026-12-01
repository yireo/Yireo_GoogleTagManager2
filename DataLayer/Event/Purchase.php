<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\DataLayer\Event;

use Magento\Checkout\Model\Session;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order;
use Yireo\GoogleTagManager2\Api\Data\EventInterface;
use Yireo\GoogleTagManager2\Config\Config;
use Yireo\GoogleTagManager2\Customer\OrderHistory;
use Yireo\GoogleTagManager2\DataLayer\Tag\Order\OrderItems;
use Yireo\GoogleTagManager2\ServerSide\BrowserPurchaseSuppressor;
use Yireo\GoogleTagManager2\Util\OrderTotals;
use Yireo\GoogleTagManager2\Util\PriceFormatter;

// See https://developers.google.com/analytics/devguides/collection/ga4/reference/events?client_type=gtm#purchase
class Purchase implements EventInterface
{
    private ?OrderInterface $order = null;
    private bool $serverSide = false;
    private OrderItems $orderItems;
    private Config $config;
    private PriceFormatter $priceFormatter;
    private Session $checkoutSession;
    private OrderTotals $orderTotals;
    private ?BrowserPurchaseSuppressor $browserPurchaseSuppressor;
    private ?OrderHistory $orderHistory;

    public function __construct(
        OrderItems $orderItems,
        Config $config,
        PriceFormatter $priceFormatter,
        Session $checkoutSession,
        OrderTotals $orderTotals,
        ?BrowserPurchaseSuppressor $browserPurchaseSuppressor = null,
        ?OrderHistory $orderHistory = null
    ) {
        $this->orderItems = $orderItems;
        $this->config = $config;
        $this->priceFormatter = $priceFormatter;
        $this->checkoutSession = $checkoutSession;
        $this->orderTotals = $orderTotals;
        $this->browserPurchaseSuppressor = $browserPurchaseSuppressor;
        $this->orderHistory = $orderHistory;
    }

    /**
     * @return string[]
     */
    public function get(): array
    {
        $order = $this->getOrder();
        if (false === $order instanceof OrderInterface) {
            return [];
        }

        if (false === $this->serverSide && $this->isSuppressedInBrowser($order)) {
            return [];
        }

        $useBaseCurrency = $this->orderTotals->useBaseCurrency($order);
        $currencyCode = $useBaseCurrency
            ? $order->getBaseCurrencyCode()
            : $order->getOrderCurrencyCode();

        $taxAmount = $useBaseCurrency
            ? (float)$order->getBaseTaxAmount()
            : (float)$order->getTaxAmount();

        $orderValue = $this->orderTotals->getValueTotal($order);
        $valueAdjusted = $this->orderTotals->getValueTotalAjusted($order);

        $data = [
            'event' => 'purchase',
            'ecommerce' => [
                'transaction_id' => $order->getIncrementId(),
                'affiliation' => $this->config->getStoreName(),
                'currency' => $currencyCode,
                'tax' => $this->priceFormatter->format($taxAmount),
                'value' => $this->priceFormatter->format($orderValue),
                'value_adjusted' => $this->priceFormatter->format($valueAdjusted),
                'value_adjusted_currency' => $order->getOrderCurrencyCode(),
                'shipping' => $this->priceFormatter->format($this->orderTotals->getShippingTotal($order)),
                'coupon' => $order->getCouponCode(),
                'payment_method' => $order->getPayment() ? $order->getPayment()->getMethod() : '',
                'payment_type' => $order->getPayment() ? $order->getPayment()->getMethod() : '',
                'items' => $this->orderItems->setOrder($order)->get(),
            ]
        ];

        if (false === $this->config->includeCoupon()) {
            unset($data['ecommerce']['coupon']);
        }

        return $this->addNewCustomerData($data, $order);
    }

    /**
     * @param OrderInterface $order
     * @return Purchase
     */
    public function setOrder(OrderInterface $order): Purchase
    {
        $this->order = $order;
        return $this;
    }

    public function setServerSide(bool $serverSide = true): Purchase
    {
        $this->serverSide = $serverSide;
        return $this;
    }

    private function addNewCustomerData(array $data, OrderInterface $order): array
    {
        if (null === $this->orderHistory || false === $this->config->includeNewCustomerData()) {
            return $data;
        }

        $customerId = (int)$order->getCustomerId();
        $orderId = (int)$order->getEntityId();
        if ($customerId === 0 || $orderId === 0 || $order->getCustomerIsGuest()) {
            return $data;
        }

        $summary = $this->orderHistory->getPreviousOrdersSummary($customerId, $orderId);
        $data['ecommerce']['new_customer'] = $summary['order_count'] === 0;
        $data['ecommerce']['customer_lifetime_value'] = $this->priceFormatter->format($summary['lifetime_value']);

        return $data;
    }

    private function isSuppressedInBrowser(OrderInterface $order): bool
    {
        if ($this->browserPurchaseSuppressor && $this->browserPurchaseSuppressor->isSuppressed($order)) {
            return true;
        }

        return $this->config->filterBrowserPurchaseByOrderState()
            && false === in_array($order->getState(), $this->getOrderStates(), true);
    }

    private function getOrder(): ?OrderInterface
    {
        if ($this->order instanceof OrderInterface) {
            return $this->order;
        }

        $this->order = $this->checkoutSession->getLastRealOrder();
        return $this->order;
    }

    private function getOrderStates(): array
    {
        $orderStates = $this->config->getOrderStatesForPurchaseEvent();
        if (!empty($orderStates)){
            return $orderStates;
        }

        return $this->getDefaultOrderStates();
    }

    private function getDefaultOrderStates(): array
    {
        return [
            Order::STATE_NEW,
            Order::STATE_PENDING_PAYMENT,
            Order::STATE_PAYMENT_REVIEW,
            Order::STATE_HOLDED,
            Order::STATE_PROCESSING,
            Order::STATE_COMPLETE,
        ];
    }
}
