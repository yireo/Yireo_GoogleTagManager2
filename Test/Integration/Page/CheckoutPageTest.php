<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\Page;

use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\GetCheckoutQuote;
use Yireo\GoogleTagManager2\Test\Integration\PageTestCase;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 */
final class CheckoutPageTest extends PageTestCase
{
    use GetCheckoutQuote;

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/enabled 1
     * @magentoConfigFixture current_store googletagmanager2/settings/id GTM-TEST123
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testCheckoutPageRendersEscapedBeginCheckoutFromSessionQuote(): void
    {
        $quote = $this->getCheckoutQuote();
        $this->loginCustomer();
        $name = 'Simple <gift>';
        $items = $quote->getAllVisibleItems();
        self::assertCount(1, $items);
        reset($items)->setName($name);
        $this->useCheckoutQuote($quote);

        $this->dispatch('checkout/index/index');

        self::assertSame(200, $this->getResponse()->getHttpResponseCode());
        self::assertSame(1, preg_match(
            '/window\.YIREO_GOOGLETAGMANAGER2_BEGIN_CHECKOUT = (\{[^\r\n]*\});/',
            $this->getResponse()->getBody(),
            $matches
        ));
        self::assertStringContainsString('\u003Cgift\u003E', $matches[1]);
        self::assertStringNotContainsString($name, $matches[1]);
        $event = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('begin_checkout', $event['event']);
        self::assertSame($name, $event['ecommerce']['items'][0]['item_name']);
    }
}
