<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Observer;

use Magento\Catalog\Model\Product;
use Magento\Checkout\Model\Cart\RequestQuantityProcessor;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Model\Quote\Item as CartItem;
use Yireo\GoogleTagManager2\Api\CheckoutSessionDataProviderInterface;
use Yireo\GoogleTagManager2\DataLayer\Event\AddToCart as AddToCartEvent;
use Psr\Log\LoggerInterface;
use Throwable;

class TriggerAddToCartDataLayerEvent implements ObserverInterface
{
    private CheckoutSessionDataProviderInterface $checkoutSessionDataProvider;
    private AddToCartEvent $addToCartEvent;
    private LoggerInterface $logger;
    private CheckoutSession $checkoutSession;
    private RequestQuantityProcessor $quantityProcessor;

    public function __construct(
        CheckoutSessionDataProviderInterface $checkoutSessionDataProvider,
        AddToCartEvent $addToCartEvent,
        LoggerInterface $logger,
        CheckoutSession $checkoutSession,
        RequestQuantityProcessor $quantityProcessor
    ) {
        $this->checkoutSessionDataProvider = $checkoutSessionDataProvider;
        $this->addToCartEvent = $addToCartEvent;
        $this->logger = $logger;
        $this->checkoutSession = $checkoutSession;
        $this->quantityProcessor = $quantityProcessor;
    }

    public function execute(Observer $observer)
    {
        try {
            $this->doExecute($observer);
        } catch (Throwable $exception) {
            $this->logger->error(
                'GTM data layer observer ' . self::class . ' failed: ' . $exception->getMessage()
            );
        }
    }

    private function doExecute(Observer $observer): void
    {
        /** @var Product $product */
        $product = $observer->getData('product');
        $requestedQty = $observer->getData('request')->getParam('qty');
        if (is_string($requestedQty)) {
            $requestedQty = $this->quantityProcessor->process([['qty' => $requestedQty]])[0]['qty'];
        }
        $qty = is_numeric($requestedQty) ? $requestedQty + 0 : 1;
        if ($qty <= 0 || !is_finite((float)$qty)) {
            $qty = 1;
        } elseif (is_float($qty) && $qty < PHP_INT_MAX && floor($qty) === $qty) {
            $qty = (int)$qty;
        }

        $event = $this->addToCartEvent
            ->setProduct($product)
            ->setCartItem($this->getCartItem($product));
        $event = is_int($qty) ? $event->setQty($qty) : $event->setFractionalQty($qty);

        $eventData = $event->get();
        $eventData['meta']['cart_action_id'] = bin2hex(random_bytes(16));
        $this->checkoutSessionDataProvider->add('add_to_cart_event', $eventData);
    }

    private function getCartItem(Product $product): ?CartItem
    {
        if (!$this->checkoutSession->hasQuote()) {
            return null;
        }

        $cartItem = $this->checkoutSession->getQuote()->getItemByProduct($product);
        return $cartItem instanceof CartItem ? $cartItem : null;
    }
}
