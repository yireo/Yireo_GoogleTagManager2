<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\Plugin;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Checkout\Api\Data\ShippingInformationInterfaceFactory;
use Magento\Checkout\Api\GuestPaymentInformationManagementInterface;
use Magento\Checkout\Api\PaymentInformationManagementInterface;
use Magento\Checkout\Api\ShippingInformationManagementInterface;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\HTTP\PhpEnvironment\Request as HttpRequest;
use Magento\Framework\Webapi\Request as WebapiRequest;
use Magento\Integration\Api\CustomerTokenServiceInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\PaymentInterfaceFactory;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\QuoteIdToMaskedQuoteIdInterface;
use Magento\SalesRule\Model\Rule;
use Magento\SalesRule\Model\ResourceModel\Rule as RuleResource;
use Magento\Webapi\Model\Authorization\TokenUserContext;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Plugin\TriggerAddGuestPaymentInfoDataLayerEvent;
use Yireo\GoogleTagManager2\Plugin\TriggerAddPaymentInfoDataLayerEvent;
use Yireo\GoogleTagManager2\SessionDataProvider\CheckoutSessionDataProvider;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\GetCheckoutQuote;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertInterceptorPluginIsRegistered;

/**
 * @magentoAppArea webapi_rest
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 */
final class TriggerCheckoutInfoDataLayerEventsTest extends TestCase
{
    use AssertInterceptorPluginIsRegistered;
    use GetCheckoutQuote;

    private const COUPON = 'GTM-TRACKING-TEST';

    private array $authorizedRequests = [];

    protected function tearDown(): void
    {
        foreach ($this->authorizedRequests as $request) {
            $request->getHeaders()->clearHeaders();
        }
        parent::tearDown();
    }

    public function testCheckoutPaymentPluginsAreRegisteredInRestArea(): void
    {
        $this->assertInterceptorPluginIsRegistered(
            PaymentInformationManagementInterface::class,
            TriggerAddPaymentInfoDataLayerEvent::class,
            'Yireo_GoogleTagManager2::triggerAddPaymentInfoDataLayerEvent'
        );
        $this->assertInterceptorPluginIsRegistered(
            GuestPaymentInformationManagementInterface::class,
            TriggerAddGuestPaymentInfoDataLayerEvent::class,
            'Yireo_GoogleTagManager2::triggerAddGuestPaymentInfoDataLayerEvent'
        );
    }

    /**
     * @magentoConfigFixture current_store payment/checkmo/active 1
     * @magentoConfigFixture current_store googletagmanager2/settings/include_coupon 1
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testCustomerPaymentEventIncludesTheAppliedCouponWhenEnabled(): void
    {
        $quote = $this->getCheckoutQuote();
        $this->authenticateQuoteCustomer($quote);
        $this->applyCoupon($quote);

        self::assertSame(self::COUPON, $this->saveCustomerPayment($quote)['coupon']);
    }

    /**
     * @magentoConfigFixture current_store payment/checkmo/active 1
     * @magentoConfigFixture current_store googletagmanager2/settings/include_coupon 0
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testCustomerPaymentEventOmitsTheAppliedCouponWhenDisabled(): void
    {
        $quote = $this->getCheckoutQuote();
        $this->authenticateQuoteCustomer($quote);
        $this->applyCoupon($quote);

        $ecommerce = $this->saveCustomerPayment($quote);

        self::assertSame(self::COUPON, $this->getCartRepository()->get((int)$quote->getId())->getCouponCode());
        self::assertArrayNotHasKey('coupon', $ecommerce);
    }

    /**
     * @magentoConfigFixture current_store payment/checkmo/active 1
     * @magentoDataFixture Magento/SalesRule/_files/cart_rule_10_percent_off_with_discount_on_shipping.php
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testBug2PaymentEventValueUsesSubtotalAfterDiscount(): void
    {
        $quote = $this->getCheckoutQuote();
        $this->authenticateQuoteCustomer($quote);
        $quote->setTotalsCollectedFlag(false)->collectTotals();
        $this->getCartRepository()->save($quote);
        self::assertSame(20.0, (float)$quote->getSubtotal());
        self::assertSame(18.0, (float)$quote->getSubtotalWithDiscount());

        $ecommerce = $this->saveCustomerPayment($quote);

        self::assertSame(18.0, $ecommerce['value']);
    }

    /**
     * @magentoConfigFixture current_store payment/checkmo/active 1
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testGuestPaymentEventResolvesTheMaskedQuoteId(): void
    {
        $om = ObjectManager::getInstance();
        $quote = $this->getCheckoutQuote();
        $quote->setCustomerId(null);
        $quote->setCustomerIsGuest(true);
        $quote->setCustomerGroupId(0);
        $quote->setCheckoutMethod('guest');
        foreach ([$quote->getShippingAddress(), $quote->getBillingAddress()] as $address) {
            $address->setCustomerAddressId(null)->setCustomerId(null);
        }
        $this->getCartRepository()->save($quote);
        $cartId = (int)$quote->getId();
        $maskedId = $om->get(QuoteIdToMaskedQuoteIdInterface::class)->execute($cartId);
        self::assertNotSame((string)$cartId, $maskedId);
        $this->useCheckoutQuote($quote);
        $this->getSessionDataProvider()->clear();

        $payment = $om->get(PaymentInterfaceFactory::class)->create()->setMethod('checkmo');
        self::assertTrue($om->get(GuestPaymentInformationManagementInterface::class)->savePaymentInformation(
            $maskedId,
            'gtm-guest@example.com',
            $payment
        ));

        $this->assertPaymentEvent($quote);
    }

    /**
     * @magentoConfigFixture current_store payment/checkmo/active 1
     * @magentoConfigFixture current_store carriers/flatrate/active 1
     * @magentoConfigFixture current_store carriers/flatrate/type O
     * @magentoConfigFixture current_store carriers/flatrate/price 5
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testSavingShippingInformationTracksFlatRateShippingTier(): void
    {
        $om = ObjectManager::getInstance();
        $quote = $this->getCartRepository()->getActive((int)$this->getCheckoutQuote()->getId());
        $this->authenticateQuoteCustomer($quote);
        $this->useCheckoutQuote($quote);
        $this->getSessionDataProvider()->clear();
        $shipping = $om->get(ShippingInformationInterfaceFactory::class)->create();
        $shipping->setShippingAddress($quote->getShippingAddress());
        $shipping->setShippingCarrierCode('flatrate');
        $shipping->setShippingMethodCode('flatrate');

        $result = $om->get(ShippingInformationManagementInterface::class)->saveAddressInformation(
            (int)$quote->getId(),
            $shipping
        );

        self::assertSame(5.0, (float)$result->getTotals()->getShippingAmount());
        $event = $this->getSessionDataProvider()->get()['add_shipping_info_event'] ?? [];
        self::assertSame('add_shipping_info', $event['event'] ?? null);
        self::assertSame('flatrate_flatrate', $event['ecommerce']['shipping_tier']);
        self::assertSame('simple', $event['ecommerce']['items'][0]['item_sku']);
    }

    private function authenticateQuoteCustomer(Quote $quote): void
    {
        $om = ObjectManager::getInstance();
        $token = $om->get(CustomerTokenServiceInterface::class)
            ->createCustomerAccessToken($quote->getCustomer()->getEmail(), 'password');
        foreach ([RequestInterface::class, WebapiRequest::class] as $requestType) {
            $request = $om->get($requestType);
            self::assertInstanceOf(HttpRequest::class, $request);
            $requestId = spl_object_id($request);
            if (!isset($this->authorizedRequests[$requestId])) {
                $request->getHeaders()->addHeaderLine('Authorization', 'Bearer ' . $token);
                $this->authorizedRequests[$requestId] = $request;
            }
        }

        $userContext = $om->get(UserContextInterface::class);
        foreach ([$om->get(TokenUserContext::class), $userContext] as $context) {
            if (method_exists($context, '_resetState')) {
                $context->_resetState();
            }
        }
        self::assertSame(UserContextInterface::USER_TYPE_CUSTOMER, $userContext->getUserType());
        self::assertSame((int)$quote->getCustomerId(), (int)$userContext->getUserId());
    }

    private function applyCoupon(Quote $quote): void
    {
        $om = ObjectManager::getInstance();
        $rule = $om->create(Rule::class)->setData([
            'name' => 'GTM checkout tracking test coupon',
            'is_active' => 1,
            'customer_group_ids' => [(int)$quote->getCustomerGroupId()],
            'website_ids' => [(int)$quote->getStore()->getWebsiteId()],
            'coupon_type' => Rule::COUPON_TYPE_SPECIFIC,
            'coupon_code' => self::COUPON,
            'simple_action' => Rule::BY_PERCENT_ACTION,
            'discount_amount' => 10,
        ]);
        $om->get(RuleResource::class)->save($rule);
        $quote->setCouponCode(self::COUPON)->setTotalsCollectedFlag(false)->collectTotals();
        $this->getCartRepository()->save($quote);
        self::assertSame(self::COUPON, $quote->getCouponCode());
    }

    private function saveCustomerPayment(Quote $quote): array
    {
        $om = ObjectManager::getInstance();
        $this->useCheckoutQuote($quote);
        $this->getSessionDataProvider()->clear();

        $payment = $om->get(PaymentInterfaceFactory::class)->create()->setMethod('checkmo');
        self::assertTrue($om->get(PaymentInformationManagementInterface::class)->savePaymentInformation(
            (int)$quote->getId(),
            $payment
        ));

        return $this->assertPaymentEvent($quote);
    }

    private function assertPaymentEvent(Quote $quote): array
    {
        $event = $this->getSessionDataProvider()->get()['add_payment_info_event'] ?? [];
        self::assertSame('add_payment_info', $event['event'] ?? null);
        $ecommerce = $event['ecommerce'];
        self::assertSame($quote->getQuoteCurrencyCode(), $ecommerce['currency']);
        self::assertSame('checkmo', $ecommerce['payment_type']);
        self::assertCount(1, $ecommerce['items']);
        self::assertSame('simple', $ecommerce['items'][0]['item_sku']);
        return $ecommerce;
    }

    private function getCartRepository(): CartRepositoryInterface
    {
        return ObjectManager::getInstance()->get(CartRepositoryInterface::class);
    }

    private function getSessionDataProvider(): CheckoutSessionDataProvider
    {
        return ObjectManager::getInstance()->get(CheckoutSessionDataProvider::class);
    }
}
