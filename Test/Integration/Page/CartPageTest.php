<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\Page;

use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\GetCheckoutQuote;
use Yireo\GoogleTagManager2\Test\Integration\PageTestCase;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 */
final class CartPageTest extends PageTestCase
{
    use GetCheckoutQuote;

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/enabled 1
     * @magentoConfigFixture current_store googletagmanager2/settings/id GTM-TEST123
     * @magentoConfigFixture current_store googletagmanager2/settings/view_cart_occurances cart_page
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testCartPageRendersViewCartWithItsPageRestriction(): void
    {
        $quote = $this->getCheckoutQuote();
        $this->loginCustomer();
        $this->useCheckoutQuote($quote);

        $this->dispatch('checkout/cart/index');

        self::assertSame(200, $this->getResponse()->getHttpResponseCode());
        self::assertStringContainsString('"event":"view_cart"', $this->getResponse()->getBody());
        $event = $this->getEventFromDataLayerEvents('view_cart', 'view_cart');
        self::assertTrue($event['meta']['cacheable']);
        self::assertSame(['checkout/cart/'], $event['meta']['allowed_pages']);
        self::assertSame([], $event['meta']['allowed_events']);
        self::assertSame('simple', $event['ecommerce']['items'][0]['item_sku']);
    }
}
