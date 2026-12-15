<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\ServerSide;

use Magento\Checkout\Api\Data\ShippingInformationInterfaceFactory;
use Magento\Checkout\Api\GuestPaymentInformationManagementInterface;
use Magento\Checkout\Api\GuestShippingInformationManagementInterface;
use Magento\Framework\App\ObjectManager;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\PaymentInterfaceFactory;
use Magento\Quote\Model\QuoteIdToMaskedQuoteIdInterface;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\GetCheckoutQuote;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\ServerSideConfig;

/**
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 * @magentoAppArea webapi_rest
 */
final class RestSessionLifecycleTest extends TestCase
{
    use GetCheckoutQuote;
    use ServerSideConfig;

    /**
     * @magentoConfigFixture current_store payment/checkmo/active 1
     * @magentoConfigFixture current_store carriers/flatrate/active 1
     * @magentoConfigFixture current_store carriers/flatrate/type O
     * @magentoConfigFixture current_store carriers/flatrate/price 5
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testOptedInRestServicesPublishShippingAndPayment(): void
    {
        $this->configureServerSide(['serverside_tracking/events' => 'add_shipping_info,add_payment_info']);
        $this->clearOutbox();
        $this->saveCheckoutInformation();

        $shipping = $this->getOutboxRows('add_shipping_info');
        self::assertCount(1, $shipping);
        $payload = json_decode($shipping[0]['payload'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('flatrate_flatrate', $payload['events'][0]['params']['shipping_tier']);
        self::assertSame('simple', $payload['events'][0]['params']['items'][0]['item_id']);

        $payment = $this->getOutboxRows('add_payment_info');
        self::assertCount(1, $payment);
        $payload = json_decode($payment[0]['payload'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('checkmo', $payload['events'][0]['params']['payment_type']);
        self::assertSame('simple', $payload['events'][0]['params']['items'][0]['item_id']);
    }

    /**
     * @magentoConfigFixture current_store payment/checkmo/active 1
     * @magentoConfigFixture current_store carriers/flatrate/active 1
     * @magentoConfigFixture current_store carriers/flatrate/type O
     * @magentoConfigFixture current_store carriers/flatrate/price 5
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testRestServicesDoNotPublishUnselectedEvents(): void
    {
        $this->configureServerSide(['serverside_tracking/events' => 'purchase,refund']);
        $this->clearOutbox();
        $this->saveCheckoutInformation();
        self::assertSame([], $this->getOutboxRows());
    }

    private function saveCheckoutInformation(): void
    {
        $om = ObjectManager::getInstance();
        $quote = $this->getCheckoutQuote();
        $quote->setCustomerId(null)->setCustomerIsGuest(true)->setCustomerGroupId(0)->setCheckoutMethod('guest');
        foreach ([$quote->getShippingAddress(), $quote->getBillingAddress()] as $address) {
            $address->setCustomerAddressId(null)->setCustomerId(null);
        }

        $om->get(CartRepositoryInterface::class)->save($quote);
        $cartId = $om->get(QuoteIdToMaskedQuoteIdInterface::class)->execute((int)$quote->getId());
        $shipping = $om->get(ShippingInformationInterfaceFactory::class)->create();
        $shipping->setShippingAddress($quote->getShippingAddress());
        $shipping->setBillingAddress($quote->getBillingAddress());
        $shipping->setShippingCarrierCode('flatrate');
        $shipping->setShippingMethodCode('flatrate');
        $result = $om->get(GuestShippingInformationManagementInterface::class)->saveAddressInformation(
            $cartId,
            $shipping
        );
        self::assertSame(5.0, (float)$result->getTotals()->getShippingAmount());

        $payment = $om->get(PaymentInterfaceFactory::class)->create()->setMethod('checkmo');
        self::assertTrue($om->get(GuestPaymentInformationManagementInterface::class)->savePaymentInformation(
            $cartId,
            'gtm-guest@example.com',
            $payment
        ));
    }
}
