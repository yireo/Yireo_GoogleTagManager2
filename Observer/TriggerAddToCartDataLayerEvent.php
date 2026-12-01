<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Observer;

use Magento\Catalog\Model\Product;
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

    public function __construct(
        CheckoutSessionDataProviderInterface $checkoutSessionDataProvider,
        AddToCartEvent $addToCartEvent,
        LoggerInterface $logger,
        CheckoutSession $checkoutSession
    ) {
        $this->checkoutSessionDataProvider = $checkoutSessionDataProvider;
        $this->addToCartEvent = $addToCartEvent;
        $this->logger = $logger;
        $this->checkoutSession = $checkoutSession;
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
        $qty = (int)$observer->getData('request')->getParam('qty');
        if ($qty === 0) {
            $qty = 1;
        }

        $this->checkoutSessionDataProvider->add(
            'add_to_cart_event',
            $this->addToCartEvent
                ->setProduct($product)
                ->setCartItem($this->getCartItem($product))
                ->setQty($qty)
                ->get()
        );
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
