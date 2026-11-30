<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\Observer;

use Magento\Checkout\Model\Session;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Message\ManagerInterface;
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
