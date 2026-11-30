<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\ServerSide;

use Magento\Framework\App\ObjectManager;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\ServerSide\Config;
use Yireo\GoogleTagManager2\ServerSide\SessionEventPublisher;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\GetCheckoutQuote;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\ServerSideConfig;

/**
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
final class SessionEventPublisherTest extends TestCase
{
    use GetCheckoutQuote;
    use ServerSideConfig;

    public function testIgnoresEventOutsideTheSessionAllowlistEvenWhenConfigured(): void
    {
        $this->configureServerSide(['serverside_tracking/events' => 'view_item']);
        $this->clearOutbox();
        self::assertTrue(ObjectManager::getInstance()->get(Config::class)->isEventEnabled('view_item'));

        self::assertNull($this->getPublisher()->publish(['event' => 'view_item']));
        self::assertSame([], $this->getOutboxRows());
    }

    public function testIgnoresKnownSessionEventDisabledByConfiguration(): void
    {
        $this->configureServerSide(['serverside_tracking/events' => 'sign_up']);
        $this->clearOutbox();
        self::assertTrue(ObjectManager::getInstance()->get(Config::class)->isEnabled());

        self::assertNull($this->getPublisher()->publish(['event' => 'login']));
        self::assertSame([], $this->getOutboxRows());
    }

    /**
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testIdenticalQuoteEventIsDeduplicatedButChangedDataIsPublished(): void
    {
        $this->configureServerSide();
        $this->clearOutbox();
        $quote = $this->getCheckoutQuote();
        $this->useCheckoutQuote($quote);
        $publisher = $this->getPublisher();
        $event = ['event' => 'add_shipping_info', 'ecommerce' => ['shipping_tier' => 'flatrate_flatrate']];

        self::assertNotNull($publisher->publish($event));
        self::assertNull($publisher->publish($event));
        $rows = $this->getOutboxRows('add_shipping_info');
        self::assertCount(1, $rows);
        self::assertStringStartsWith('add_shipping_info:' . $quote->getId() . ':', $rows[0]['dedup_key']);

        $event['ecommerce']['shipping_tier'] = 'tablerate_bestway';
        self::assertNotNull($publisher->publish($event));
        self::assertCount(2, $this->getOutboxRows('add_shipping_info'));
    }

    /**
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testInvalidQuoteEventDataReturnsNullWithoutInsertingAnEvent(): void
    {
        $this->configureServerSide();
        $this->clearOutbox();
        $this->useCheckoutQuote($this->getCheckoutQuote());
        self::assertTrue(ObjectManager::getInstance()->get(Config::class)->isEventEnabled('begin_checkout'));

        $result = $this->getPublisher()->publish(['event' => 'begin_checkout', 'ecommerce' => ['coupon' => "\xFF"]]);

        self::assertNull($result);
        self::assertSame([], $this->getOutboxRows());
    }

    private function getPublisher(): SessionEventPublisher
    {
        return ObjectManager::getInstance()->get(SessionEventPublisher::class);
    }
}
