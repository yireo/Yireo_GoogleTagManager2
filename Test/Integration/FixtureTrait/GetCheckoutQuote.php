<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\FixtureTrait;

use Magento\Checkout\Model\Session;
use Magento\Framework\App\ObjectManager;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\ResourceModel\Quote as QuoteResource;

trait GetCheckoutQuote
{
    private function getCheckoutQuote(): Quote
    {
        $objectManager = ObjectManager::getInstance();
        $quote = $objectManager->create(Quote::class);
        $objectManager->get(QuoteResource::class)->load($quote, 'test_order_1', 'reserved_order_id');
        self::assertNotEmpty($quote->getId(), 'The checkout quote fixture did not load.');

        return $quote;
    }

    private function useCheckoutQuote(Quote $quote): void
    {
        ObjectManager::getInstance()->get(Session::class)->replaceQuote($quote);
    }
}
