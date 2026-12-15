<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\DataLayer\Tag;

use Magento\Catalog\Test\Fixture\Category;
use Magento\Catalog\Test\Fixture\Product;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Checkout\Test\Fixture\PlaceOrder;
use Magento\Checkout\Test\Fixture\SetBillingAddress;
use Magento\Checkout\Test\Fixture\SetPaymentMethod;
use Magento\Customer\Test\Fixture\Customer;
use Magento\Framework\App\State;
use Magento\Framework\Registry;
use Magento\Quote\Test\Fixture\AddProductToCart;
use Magento\Quote\Test\Fixture\CustomerCart;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Event\Promotion\PromotionItem;
use Yireo\GoogleTagManager2\DataLayer\Event\SelectPromotion;
use Yireo\GoogleTagManager2\DataLayer\Event\ViewPromotion;
use Yireo\GoogleTagManager2\DataLayer\Tag\AccountId;
use Yireo\GoogleTagManager2\DataLayer\Tag\EnhancedConversions\Sha256EmailAddress;
use Yireo\GoogleTagManager2\DataLayer\Tag\Event;
use Yireo\GoogleTagManager2\DataLayer\Tag\LiveOnly;
use Yireo\GoogleTagManager2\DataLayer\Tag\Order\Order;
use Yireo\GoogleTagManager2\DataLayer\Tag\Product\CurrentCategoryName;
use Yireo\GoogleTagManager2\DataLayer\TagParser;

#[AppArea('frontend')]
#[AppIsolation(true)]
class StandaloneTagsTest extends TestCase
{
    #[Config('googletagmanager2/settings/id', 'GTM-EXAMPLE', ScopeInterface::SCOPE_STORE)]
    public function testRendersConfigurationTagsWithTheirNativeTypes(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $data = $objectManager->get(TagParser::class)->parse([
            'account_id' => $objectManager->get(AccountId::class),
            'live_only' => $objectManager->get(LiveOnly::class),
            'event' => $objectManager->get(Event::class),
        ]);

        self::assertSame([
            'account_id' => 'GTM-EXAMPLE',
            'live_only' => $objectManager->get(State::class)->getMode() === State::MODE_PRODUCTION,
            'event' => null,
        ], $data);
    }

    #[DbIsolation(true)]
    #[DataFixture(Category::class, ['name' => 'GTM fixture category'], 'category')]
    #[DataFixture(Product::class, as: 'product')]
    public function testReadsCategoryNameFromCurrentProductContext(): void
    {
        $storage = DataFixtureStorageManager::getStorage();
        $product = $storage->get('product');
        $product->setCategory($storage->get('category'));
        $objectManager = Bootstrap::getObjectManager();
        $registry = $objectManager->get(Registry::class);
        $registry->register('current_product', $product);
        try {
            self::assertSame('GTM fixture category', $objectManager->get(CurrentCategoryName::class)->get());
        } finally {
            $registry->unregister('current_product');
        }
    }

    #[DbIsolation(true)]
    #[Config('payment/checkmo/active', '1', ScopeInterface::SCOPE_STORE)]
    #[Config('googletagmanager2/settings/include_coupon', '0', ScopeInterface::SCOPE_STORE)]
    #[DataFixture(Product::class, ['type_id' => 'virtual', 'price' => 25], 'product')]
    #[DataFixture(Customer::class, ['email' => 'gtm-contract@example.org'], 'customer')]
    #[DataFixture(CustomerCart::class, ['customer_id' => '$customer.id$'], 'cart')]
    #[DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 2])]
    #[DataFixture(SetBillingAddress::class, ['cart_id' => '$cart.id$'])]
    #[DataFixture(SetPaymentMethod::class, ['cart_id' => '$cart.id$', 'method' => 'checkmo'])]
    #[DataFixture(PlaceOrder::class, ['cart_id' => '$cart.id$'], 'order')]
    public function testMergesOrderFieldsAndHashesEmailFromTheCheckoutSession(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        /** @var OrderInterface $order */
        $order = DataFixtureStorageManager::getStorage()->get('order');
        $checkoutSession = $objectManager->create(CheckoutSession::class);
        $checkoutSession->setLastRealOrderId($order->getIncrementId());
        try {
            $data = $objectManager->get(TagParser::class)->parse([
                'order' => $objectManager->create(Order::class, ['checkoutSession' => $checkoutSession]),
                'sha256_email_address' => $objectManager->create(
                    Sha256EmailAddress::class,
                    ['checkoutSession' => $checkoutSession]
                ),
            ]);

            self::assertArrayNotHasKey('order', $data);
            self::assertArrayNotHasKey('coupon', $data);
            self::assertSame($order->getOrderCurrencyCode(), $data['currency']);
            self::assertSame($order->getIncrementId(), $data['transaction_id']);
            self::assertSame(50.0, $data['value']);
            self::assertSame(0.0, $data['shipping']);
            self::assertSame('checkmo', $data['payment_type']);
            self::assertSame(hash('sha256', 'gtm-contract@example.org'), $data['sha256_email_address']);
        } finally {
            $checkoutSession->unsLastRealOrderId();
        }
    }

    public function testPromotionBuildersProduceNamedEventsWithItemLists(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $promotion = $objectManager->create(PromotionItem::class, [
            'id' => 'PROMO-1',
            'name' => 'Winter Sale',
            'createName' => 'Banner',
            'createSlot' => 'hero',
            'locationId' => 'home',
        ]);
        $events = $objectManager->get(TagParser::class)->parse([
            'view' => $objectManager->create(ViewPromotion::class)->setPromotionItems([$promotion]),
            'select' => $objectManager->create(SelectPromotion::class)->setPromotionItems([$promotion]),
        ]);

        $items = [[
            'promotion_id' => 'PROMO-1',
            'promotion_name' => 'Winter Sale',
            'creative_name' => 'Banner',
            'creative_slot' => 'hero',
            'location_id' => 'home',
        ]];
        self::assertSame(['event' => 'view_promotion', 'ecommerce' => ['items' => $items]], $events['view']);
        self::assertSame(['event' => 'select_promotion', 'ecommerce' => ['items' => $items]], $events['select']);
    }
}
