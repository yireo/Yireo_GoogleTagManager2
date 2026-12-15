<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\ServerSide;

use Magento\Sales\Api\Data\OrderInterface;
use Throwable;
use Yireo\GoogleTagManager2\ServerSide\Consent\ConsentResolverInterface;
use Yireo\GoogleTagManager2\ServerSide\Config\Source\PurchaseTrigger;
use Yireo\GoogleTagManager2\ServerSide\Outbox\OutboxRepository;

class BrowserPurchaseSuppressor
{
    private Config $config;
    private ConsentResolverInterface $consentResolver;
    private OutboxRepository $outboxRepository;

    public function __construct(
        Config $config,
        ConsentResolverInterface $consentResolver,
        OutboxRepository $outboxRepository
    ) {
        $this->config = $config;
        $this->consentResolver = $consentResolver;
        $this->outboxRepository = $outboxRepository;
    }

    public function isSuppressed(OrderInterface $order): bool
    {
        $storeId = (int)$order->getStoreId();
        if (false === $this->config->suppressBrowserPurchase($storeId)) {
            return false;
        }

        if ($this->config->getPurchaseTrigger($storeId) === PurchaseTrigger::ORDER_PLACE) {
            return $this->isImmediatePurchaseSuppressed((int)$order->getEntityId());
        }

        if (false === $this->config->requireConsent($storeId)) {
            return true;
        }

        $consent = $this->consentResolver->getConsent($storeId);
        return is_array($consent) && ($consent['analytics'] ?? false) === true;
    }

    private function isImmediatePurchaseSuppressed(int $orderId): bool
    {
        if ($orderId <= 0) {
            return true;
        }

        try {
            return $this->outboxRepository->exists('purchase:' . $orderId);
        } catch (Throwable $exception) {
            return false;
        }
    }
}
