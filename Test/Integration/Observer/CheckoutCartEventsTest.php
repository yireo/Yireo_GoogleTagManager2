<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\Observer;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Checkout\Model\Cart;
use Magento\Checkout\Model\Session;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Yireo\GoogleTagManager2\DataLayer\Mapper\CartItemDataMapper;
use Yireo\GoogleTagManager2\SessionDataProvider\CheckoutSessionDataProvider;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\GetCheckoutQuote;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\GetProduct;
use Yireo\GoogleTagManager2\Test\Integration\PageTestCase;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 */
final class CheckoutCartEventsTest extends PageTestCase
{
    use GetCheckoutQuote;
    use GetProduct;

    /**
     * @magentoConfigFixture current_store cataloginventory/options/show_out_of_stock 1
     * @magentoDataFixture Magento/Catalog/_files/product_without_options_with_stock_data.php
     */
    public function testCartAddControllerQueuesAddedProductAndQuantity(): void
    {
        $product = $this->getProductBySku('simple');
        $provider = $this->objectManager->get(CheckoutSessionDataProvider::class);
        $provider->clear();

        $this->getRequest()->setMethod(Http::METHOD_POST)->setPostValue([
            'form_key' => $this->objectManager->get(FormKey::class)->getFormKey(),
            'product' => $product->getId(),
            'qty' => '2',
        ]);
        $this->dispatch('checkout/cart/add');

        $quote = $this->objectManager->get(Session::class)->getQuote();
        $errors = $this->objectManager->get(ManagerInterface::class)->getMessages()->getItemsByType('error');
        self::assertCount(1, $quote->getAllVisibleItems(), implode('; ', array_map(
            static fn ($message): string => (string)$message->getText(),
            $errors
        )));
        self::assertEquals(2, $quote->getItemsQty());
        $event = $provider->get()['add_to_cart_event'] ?? [];
        self::assertSame('add_to_cart', $event['event'] ?? null);
        self::assertSame('simple', $event['ecommerce']['items'][0]['item_id']);
        self::assertEquals(2, $event['ecommerce']['items'][0]['quantity']);
    }

    /**
     * @magentoConfigFixture current_store cataloginventory/options/show_out_of_stock 1
     * @magentoConfigFixture current_store general/locale/code nl_NL
     * @magentoDataFixture Magento/Catalog/_files/product_without_options_with_stock_data.php
     */
    public function testCartAddControllerReportsLocalizedFractionalQuantity(): void
    {
        $product = $this->getProductBySku('simple');
        $stockItem = $product->getExtensionAttributes()->getStockItem();
        $stockItem->setIsQtyDecimal(true);
        $this->objectManager->get(ProductRepositoryInterface::class)->save($product);
        $provider = $this->objectManager->get(CheckoutSessionDataProvider::class);
        $provider->clear();
        $this->getRequest()->setMethod(Http::METHOD_POST)->setPostValue([
            'form_key' => $this->objectManager->get(FormKey::class)->getFormKey(),
            'product' => $product->getId(),
            'qty' => '2,5',
        ]);
        $localeResolver = $this->objectManager->get(ResolverInterface::class);
        $originalLocale = $localeResolver->getLocale();
        $localeResolver->setLocale('nl_NL');
        try {
            $this->dispatch('checkout/cart/add');
        } finally {
            $localeResolver->setLocale($originalLocale);
        }

        $errors = $this->objectManager->get(ManagerInterface::class)->getMessages()->getItemsByType('error');
        self::assertEquals(2.5, $this->objectManager->get(Session::class)->getQuote()->getItemsQty(), implode('; ', array_map(
            static fn ($message): string => (string)$message->getText(),
            $errors
        )));
        $event = $provider->get()['add_to_cart_event'] ?? [];
        self::assertSame('add_to_cart', $event['event'] ?? null);
        $item = $event['ecommerce']['items'][0];
        self::assertSame(2.5, $item['quantity']);
        self::assertEqualsWithDelta($item['price'] * 2.5, $event['ecommerce']['value'], 0.01);
    }

    /**
     * @magentoConfigFixture current_store tax/display/type 1
     * @magentoDataFixture Yireo_GoogleTagManager2::Test/Integration/_files/gtm_configurable_tier_prices.php
     */
    public function testAddingSameConfigurableVariantTwiceUsesTierPriceOfCartLine(): void
    {
        $product = $this->getProductBySku('configurable');
        $child = $this->getProductBySku('simple_10');
        $attributeId = (int)$this->objectManager->get(EavConfig::class)
            ->getAttribute('catalog_product', 'test_configurable')->getId();
        $params = [
            'product' => $product->getId(),
            'super_attribute' => [$attributeId => $child->getData('test_configurable')],
            'qty' => '10',
        ];

        $first = $this->addToCart($params);
        self::assertEquals(3, $first['ecommerce']['items'][0]['price']);
        self::assertEquals(30, $first['ecommerce']['value']);

        $second = $this->addToCart($params);
        self::assertEquals(20, $this->objectManager->get(Session::class)->getQuote()->getItemsQty());
        self::assertEquals(10, $second['ecommerce']['items'][0]['quantity']);
        self::assertEquals(2, $second['ecommerce']['items'][0]['price']);
        self::assertEquals(20, $second['ecommerce']['value']);
    }

    /**
     * @magentoConfigFixture current_store tax/display/type 1
     * @magentoConfigFixture current_store cataloginventory/options/show_out_of_stock 1
     * @magentoDataFixture Yireo_GoogleTagManager2::Test/Integration/_files/gtm_simple_tier_prices.php
     */
    public function testAddingSameSimpleProductTwiceUsesTierPriceOfCartLine(): void
    {
        $params = ['product' => $this->getProductBySku('simple')->getId(), 'qty' => '10'];

        $first = $this->addToCart($params);
        self::assertEquals(3, $first['ecommerce']['items'][0]['price']);

        $second = $this->addToCart($params);
        self::assertEquals(2, $second['ecommerce']['items'][0]['price']);
        self::assertEquals(20, $second['ecommerce']['value']);
    }

    /**
     * @magentoDataFixture Magento/ConfigurableProduct/_files/product_configurable.php
     */
    public function testConfigurableVariantIsAddedAsItemVariantByDefault(): void
    {
        $this->assertConfigurableItemIdentifiers('simple_10');
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/configurable_item_id parent
     * @magentoDataFixture Magento/ConfigurableProduct/_files/product_configurable.php
     */
    public function testConfigurableParentSkuIsItemIdWhenConfigured(): void
    {
        $this->assertConfigurableItemIdentifiers('configurable');
    }

    private function assertConfigurableItemIdentifiers(string $expectedItemId): void
    {
        $product = $this->getProductBySku('configurable');
        $child = $this->getProductBySku('simple_10');
        $attributeId = (int)$this->objectManager->get(EavConfig::class)
            ->getAttribute('catalog_product', 'test_configurable')->getId();

        $addEvent = $this->addToCart([
            'product' => $product->getId(),
            'super_attribute' => [$attributeId => $child->getData('test_configurable')],
            'qty' => '1',
        ]);
        self::assertSame($expectedItemId, $addEvent['ecommerce']['items'][0]['item_id']);
        self::assertSame('simple_10', $addEvent['ecommerce']['items'][0]['item_variant']);

        $quote = $this->objectManager->get(Session::class)->getQuote();
        $items = $quote->getAllVisibleItems();
        self::assertCount(1, $items);
        $item = reset($items);
        $cartItemData = $this->objectManager->get(CartItemDataMapper::class)->mapByCartItem($item);
        self::assertSame($expectedItemId, $cartItemData['item_id']);
        self::assertSame('simple_10', $cartItemData['item_variant']);
        self::assertSame('simple_10', $cartItemData['item_sku']);

        $provider = $this->objectManager->get(CheckoutSessionDataProvider::class);
        $provider->clear();
        $quote->removeItem($item->getId());
        $removeEvent = $provider->get()['remove_from_cart_event'] ?? [];
        self::assertSame($expectedItemId, $removeEvent['ecommerce']['items'][0]['item_id'] ?? null);
        self::assertSame('simple_10', $removeEvent['ecommerce']['items'][0]['item_variant'] ?? null);
    }

    private function startNewRequest(): void
    {
        $session = $this->objectManager->get(Session::class);
        $quoteId = $session->getQuoteId();
        $session->clearQuote();
        $session->setQuoteId($quoteId);
        foreach ([Cart::class, CartRepositoryInterface::class, ProductRepositoryInterface::class] as $type) {
            $this->objectManager->removeSharedInstance($type);
        }
        $this->resetRequest();
    }

    private function addToCart(array $params): array
    {
        $provider = $this->objectManager->get(CheckoutSessionDataProvider::class);
        $provider->clear();
        $this->startNewRequest();
        $this->getRequest()->setMethod(Http::METHOD_POST)->setPostValue(array_merge($params, [
            'form_key' => $this->objectManager->get(FormKey::class)->getFormKey(),
        ]));
        $this->dispatch('checkout/cart/add');

        $event = $provider->get()['add_to_cart_event'] ?? [];
        $errors = $this->objectManager->get(ManagerInterface::class)->getMessages()->getItemsByType('error');
        self::assertSame('add_to_cart', $event['event'] ?? null, implode('; ', array_map(
            static fn ($message): string => (string)$message->getText(),
            $errors
        )));

        return $event;
    }

    /**
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testQuoteRemoveItemQueuesRemovedProductAndQuantity(): void
    {
        $quote = $this->getCheckoutQuote();
        $items = $quote->getAllVisibleItems();
        self::assertCount(1, $items);
        $item = reset($items);
        $quote->collectTotals();
        $provider = $this->objectManager->get(CheckoutSessionDataProvider::class);
        $provider->clear();

        $quote->removeItem($item->getId());

        self::assertEmpty($quote->getAllVisibleItems());
        $event = $provider->get()['remove_from_cart_event'] ?? [];
        self::assertSame('remove_from_cart', $event['event'] ?? null);
        self::assertSame($item->getSku(), $event['ecommerce']['items'][0]['item_sku']);
        self::assertEquals($item->getQty(), $event['ecommerce']['items'][0]['quantity']);
    }
}
