<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\ServerSide;

use Magento\Framework\App\Request\Http;
use Magento\Framework\Data\Form\FormKey;
use Magento\Wishlist\Controller\WishlistProviderInterface;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\CreateCustomer;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\GetCheckoutQuote;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\GetProduct;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\ServerSideConfig;
use Yireo\GoogleTagManager2\Test\Integration\PageTestCase;

/**
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 * @magentoAppArea frontend
 */
final class FrontendSessionLifecycleTest extends PageTestCase
{
    use GetProduct;
    use GetCheckoutQuote;
    use CreateCustomer;
    use ServerSideConfig;

    /**
     * @magentoDataFixture Magento/Catalog/_files/product_without_options_with_stock_data.php
     * @magentoConfigFixture current_store cataloginventory/options/show_out_of_stock 1
     */
    public function testStorefrontCartAddPublishesWhenTheEventIsSelected(): void
    {
        $this->configureServerSide(['serverside_tracking/events' => 'add_to_cart']);
        $this->clearOutbox();
        $this->addProduct();

        $rows = $this->getOutboxRows('add_to_cart');
        self::assertCount(1, $rows);
        $payload = json_decode($rows[0]['payload'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('add_to_cart', $payload['events'][0]['name']);
        $params = $payload['events'][0]['params'];
        self::assertSame('simple', $params['items'][0]['item_id']);
        self::assertSame(2, $params['items'][0]['quantity']);
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/product_without_options_with_stock_data.php
     * @magentoConfigFixture current_store cataloginventory/options/show_out_of_stock 1
     */
    public function testStorefrontCartAddDoesNotPublishByDefault(): void
    {
        $this->configureServerSide(['serverside_tracking/events' => 'purchase,refund']);
        $this->clearOutbox();
        $this->addProduct();

        self::assertSame([], $this->getOutboxRows('add_to_cart'));
    }

    /**
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testStorefrontCheckoutDispatchPublishesBeginCheckout(): void
    {
        $this->configureServerSide(['serverside_tracking/events' => 'begin_checkout']);
        $this->clearOutbox();
        $this->loginCustomer();
        $this->useCheckoutQuote($this->getCheckoutQuote());
        $this->dispatch('checkout/index/index');
        self::assertSame(200, $this->getResponse()->getHttpResponseCode());

        $rows = $this->getOutboxRows('begin_checkout');
        self::assertCount(1, $rows);
        $payload = json_decode($rows[0]['payload'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('begin_checkout', $payload['events'][0]['name']);
        self::assertSame('simple', $payload['events'][0]['params']['items'][0]['item_id']);
    }

    /**
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testRemovingAnItemFromTheQuotePublishesItsOriginalQuantity(): void
    {
        $this->configureServerSide(['serverside_tracking/events' => 'remove_from_cart']);
        $this->clearOutbox();
        $quote = $this->getCheckoutQuote();
        $item = current($quote->getAllVisibleItems());
        $quote->collectTotals()->removeItem($item->getId());
        self::assertSame([], $quote->getAllVisibleItems());

        $rows = $this->getOutboxRows('remove_from_cart');
        self::assertCount(1, $rows);
        $payload = json_decode($rows[0]['payload'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('remove_from_cart', $payload['events'][0]['name']);
        $params = $payload['events'][0]['params'];
        self::assertSame($item->getSku(), $params['items'][0]['item_id']);
        self::assertEquals($item->getQty(), $params['items'][0]['quantity']);
    }

    public function testStorefrontLoginPublishesWithoutCustomerDataByDefault(): void
    {
        $this->configureServerSide(['serverside_tracking/events' => 'login']);
        $this->clearOutbox();
        $this->createCustomer();
        $this->getRequest()->setMethod(Http::METHOD_POST)->setPostValue([
            'form_key' => $this->objectManager->get(FormKey::class)->getFormKey(),
            'login' => ['username' => 'customer@example.com', 'password' => 'password'],
        ]);
        $this->dispatch('customer/account/loginPost');

        $rows = $this->getOutboxRows('login');
        self::assertCount(1, $rows);
        $payload = json_decode($rows[0]['payload'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('login', $payload['events'][0]['name']);
        self::assertArrayNotHasKey('customer', $payload['events'][0]['params']);
        self::assertArrayNotHasKey('user_id', $payload);
    }

    public function testStorefrontRegistrationPublishesTheStandardMethod(): void
    {
        $this->configureServerSide(['serverside_tracking/events' => 'sign_up']);
        $this->clearOutbox();
        $this->getRequest()->setMethod(Http::METHOD_POST)->setPostValue([
            'form_key' => $this->objectManager->get(FormKey::class)->getFormKey(),
            'firstname' => 'Gtm',
            'lastname' => 'Customer',
            'email' => 'gtm-registration@example.com',
            'password' => 'Passw0rd!example',
            'password_confirmation' => 'Passw0rd!example',
        ]);
        $this->dispatch('customer/account/createPost');

        $rows = $this->getOutboxRows('sign_up');
        self::assertCount(1, $rows);
        $payload = json_decode($rows[0]['payload'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('sign_up', $payload['events'][0]['name']);
        self::assertSame('Standard', $payload['events'][0]['params']['method']);
        self::assertArrayNotHasKey('user_id', $payload);
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/product_without_options_with_stock_data.php
     * @magentoConfigFixture current_store cataloginventory/options/show_out_of_stock 1
     */
    public function testStorefrontWishlistAddPublishesTheAddedProduct(): void
    {
        $this->configureServerSide(['serverside_tracking/events' => 'add_to_wishlist']);
        $this->clearOutbox();
        $this->createCustomer();
        $this->loginCustomer();
        $wishlist = $this->objectManager->get(WishlistProviderInterface::class)->getWishlist();
        $this->getRequest()->setMethod(Http::METHOD_POST)->setPostValue([
            'form_key' => $this->objectManager->get(FormKey::class)->getFormKey(),
            'wishlist_id' => $wishlist->getId(),
            'product' => $this->getProductBySku('simple')->getId(),
        ]);
        $this->getRequest()->setParam('isAjax', 1);
        $this->dispatch('wishlist/index/add');

        $rows = $this->getOutboxRows('add_to_wishlist');
        self::assertCount(1, $rows);
        $payload = json_decode($rows[0]['payload'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('add_to_wishlist', $payload['events'][0]['name']);
        self::assertSame('simple', $payload['events'][0]['params']['items'][0]['item_id']);
    }

    private function addProduct(): void
    {
        $this->getRequest()->setMethod(Http::METHOD_POST)->setPostValue([
            'form_key' => $this->objectManager->get(FormKey::class)->getFormKey(),
            'product' => $this->getProductBySku('simple')->getId(),
            'qty' => '2',
        ]);
        $this->dispatch('checkout/cart/add');
        self::assertSame(302, $this->getResponse()->getHttpResponseCode());
    }
}
