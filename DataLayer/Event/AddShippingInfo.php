<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\DataLayer\Event;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Exception\StateException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Api\Data\ShippingMethodInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\ShippingMethodManagementInterface;
use Yireo\GoogleTagManager2\Api\Data\EventInterface;
use Yireo\GoogleTagManager2\DataLayer\Tag\Cart\CartItems;
use Yireo\GoogleTagManager2\DataLayer\Tag\Cart\CartValue;

class AddShippingInfo implements EventInterface
{
    private CartItems $cartItems;
    private CartValue $cartValue;
    private ShippingMethodManagementInterface $shippingMethodManagement;
    private CheckoutSession $checkoutSession;
    private CartRepositoryInterface $cartRepository;
    private ?int $cartId = null;

    /**
     * @param CartItems $cartItems
     * @param CartValue $cartValue
     * @param ShippingMethodManagementInterface $shippingMethodManagement
     * @param CheckoutSession $checkoutSession
     */
    public function __construct(
        CartItems $cartItems,
        CartValue $cartValue,
        ShippingMethodManagementInterface $shippingMethodManagement,
        CheckoutSession $checkoutSession,
        CartRepositoryInterface $cartRepository
    ) {
        $this->cartItems = $cartItems;
        $this->cartValue = $cartValue;
        $this->shippingMethodManagement = $shippingMethodManagement;
        $this->checkoutSession = $checkoutSession;
        $this->cartRepository = $cartRepository;
    }

    /**
     * @return string[]
     */
    public function get(): array
    {
        $quote = $this->getQuote();
        if (null === $quote) {
            return [];
        }

        $shippingMethod = $this->getShippingMethodFromQuote($quote);
        if (empty($shippingMethod)) {
            return [];
        }

        return [
            'event' => 'add_shipping_info',
            'ecommerce' => [
                'currency' => $quote->getQuoteCurrencyCode(),
                'value' => $this->cartValue->getByQuote($quote),
                'shipping_tier' => $shippingMethod,
                'items' => $this->cartItems->getByQuote($quote),
            ],
        ];
    }

    /**
     * @param int|null $cartId
     * @return AddShippingInfo
     */
    public function setCartId(?int $cartId): AddShippingInfo
    {
        $this->cartId = $cartId;
        return $this;
    }

    /**
     * @return Quote|null
     */
    private function getQuote(): ?Quote
    {
        try {
            if (null !== $this->cartId) {
                $quote = $this->cartRepository->get($this->cartId);
                return $quote instanceof Quote ? $quote : null;
            }

            if (false === $this->checkoutSession->hasQuote()) {
                return null;
            }

            return $this->checkoutSession->getQuote();
        } catch (NoSuchEntityException|LocalizedException $e) {
            return null;
        }
    }

    /**
     * @param Quote $quote
     * @return string|null
     */
    public function getShippingMethodFromQuote(Quote $quote): ?string
    {
        try {
            $shippingMethod = $this->shippingMethodManagement->get($quote->getId());
            if ($shippingMethod instanceof ShippingMethodInterface) {
                return $shippingMethod->getCarrierCode().'_'.$shippingMethod->getMethodCode();
            }
        } catch (NoSuchEntityException $e) {
        } catch (StateException $e) {
        }

        try {
            return $quote->getShippingAddress()->getShippingMethod();
        } catch (NoSuchEntityException $e) {
        }

        return null;
    }
}
