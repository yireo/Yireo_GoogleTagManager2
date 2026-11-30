<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\Plugin;

use Magento\Checkout\CustomerData\Cart;
use Magento\Checkout\Model\Session;
use Magento\Customer\CustomerData\SectionPool;
use Magento\Framework\App\ObjectManager;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Plugin\AddDataToCartSection;
use Yireo\GoogleTagManager2\SessionDataProvider\CheckoutSessionDataProvider;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\GetCheckoutQuote;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertInterceptorPluginIsRegistered;

/**
 * @magentoAppArea frontend
 */
class AddDataToCartSectionTest extends TestCase
{
    use AssertInterceptorPluginIsRegistered;
    use GetCheckoutQuote;

    public function testIfPluginIsRegisterd()
    {
        $this->assertInterceptorPluginIsRegistered(
            Cart::class,
            AddDataToCartSection::class,
            'Yireo_GoogleTagManager2::addAdditionalDataToCartSection'
        );
    }

    /**
     * @magentoAppIsolation enabled
     * @magentoConfigFixture current_store googletagmanager2/settings/enabled 1
     * @magentoConfigFixture current_store googletagmanager2/settings/id GTM-TEST123
     */
    public function testCartSectionWithNoQuoteDoesNotChangeOrConsumePendingEvents(): void
    {
        $objectManager = ObjectManager::getInstance();
        $session = $objectManager->get(Session::class);
        $session->clearQuote();
        $provider = $objectManager->get(CheckoutSessionDataProvider::class);
        $provider->clear();
        $cart = $objectManager->get(Cart::class);
        $before = $cart->getSectionData();
        self::assertEmpty($session->getQuote()->getId());
        $pending = ['add_to_cart_event' => ['event' => 'add_to_cart']];
        $provider->add('add_to_cart_event', $pending['add_to_cart_event']);

        $after = $cart->getSectionData();

        self::assertEquals(0, $after['summary_count']);
        self::assertArrayNotHasKey('gtm', $after);
        self::assertArrayNotHasKey('gtm_events', $after);
        self::assertSame($before, $after);
        self::assertSame($pending, $provider->get());
    }

    /**
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoConfigFixture current_store googletagmanager2/settings/enabled 1
     * @magentoConfigFixture current_store googletagmanager2/settings/id GTM-TEST123
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testCartSectionConsumesPendingEventsButRebuildsViewCartOnEachLoad(): void
    {
        $objectManager = ObjectManager::getInstance();
        $quote = $this->getCheckoutQuote();
        $this->useCheckoutQuote($quote);
        $provider = $objectManager->get(CheckoutSessionDataProvider::class);
        $provider->clear();
        $pendingEvent = ['event' => 'add_to_cart', 'ecommerce' => ['items' => [['item_id' => 'simple']]]];
        $provider->add('add_to_cart_event', $pendingEvent);
        $sectionPool = $objectManager->get(SectionPool::class);

        $cart = $sectionPool->getSectionsData(['cart'])['cart'];
        self::assertEquals(2, $cart['summary_count']);
        self::assertSame($pendingEvent, $cart['gtm_events']['add_to_cart_event']);
        $viewCart = $cart['gtm_events']['view_cart_event'];
        self::assertSame('view_cart', $viewCart['event']);
        self::assertSame('simple', $viewCart['ecommerce']['items'][0]['item_sku']);
        self::assertSame([], $provider->get());

        $nextCart = $sectionPool->getSectionsData(['cart'])['cart'];
        self::assertSame(['view_cart_event'], array_keys($nextCart['gtm_events']));
        $nextViewCart = $nextCart['gtm_events']['view_cart_event'];
        self::assertSame('view_cart', $nextViewCart['event']);
        self::assertSame($viewCart['ecommerce']['value'], $nextViewCart['ecommerce']['value']);
        self::assertSame('simple', $nextViewCart['ecommerce']['items'][0]['item_sku']);
    }
}
