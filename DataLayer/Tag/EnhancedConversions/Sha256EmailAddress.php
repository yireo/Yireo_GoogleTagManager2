<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\DataLayer\Tag\EnhancedConversions;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Yireo\GoogleTagManager2\Api\Data\TagInterface;

class Sha256EmailAddress implements TagInterface
{
    private CheckoutSession $checkoutSession;
    private OrderRepositoryInterface $orderRepository;

    /**
     * @param CheckoutSession $checkoutSession
     * @param OrderRepositoryInterface $orderRepository
     */
    public function __construct(
        CheckoutSession $checkoutSession,
        OrderRepositoryInterface $orderRepository
    ) {
        $this->checkoutSession = $checkoutSession;
        $this->orderRepository = $orderRepository;
    }

    public function get(): string
    {
        $order = $this->getOrder();
        $email = trim(strtolower((string)$order->getCustomerEmail()), " \f\n\r\t\v\x00");
        if ($email === '') {
            return '';
        }

        return hash('sha256', $email);
    }

    /**
     * @return OrderInterface
     */
    private function getOrder(): OrderInterface
    {
        return $this->orderRepository->get($this->checkoutSession->getLastRealOrder()->getId());
    }
}
