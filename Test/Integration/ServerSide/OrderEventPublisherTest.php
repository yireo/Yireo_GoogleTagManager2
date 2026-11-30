<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\ServerSide;

use Magento\Framework\App\ObjectManager;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order\Creditmemo;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Yireo\GoogleTagManager2\ServerSide\Context\Context;
use Yireo\GoogleTagManager2\ServerSide\Context\ContextRepository;
use Yireo\GoogleTagManager2\ServerSide\OrderEventPublisher;
use Yireo\GoogleTagManager2\ServerSide\Outbox\OutboxRepository;
use Yireo\GoogleTagManager2\ServerSide\Payload\OrderEventBuilder;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\GetOrder;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\ServerSideConfig;

/**
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
final class OrderEventPublisherTest extends TestCase
{
    use GetOrder;
    use ServerSideConfig;

    private const ORDER_QUOTE_ID = 997101;
    private const STOREFRONT_CLIENT_ID = '555.666';

    /**
     * @magentoAppArea frontend
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testExistingOrderEventDedupKeysReturnNullBeforeBuildingEvents(): void
    {
        $this->configureServerSide();
        $this->clearOutbox();
        $objectManager = ObjectManager::getInstance();
        $order = $this->getOrder();
        $creditmemo = $objectManager->create(Creditmemo::class);
        $creditmemo->setId(997102);
        $keys = ['purchase' => 'purchase:' . $order->getEntityId(), 'refund' => 'refund:' . $creditmemo->getEntityId()];
        $repository = $objectManager->get(OutboxRepository::class);
        foreach ($keys as $eventName => $key) {
            self::assertNotNull($repository->add((int)$order->getStoreId(), $eventName, $key, '{}'));
        }
        $builder = $this->createMock(OrderEventBuilder::class);
        $builder->expects(self::never())->method('buildPurchase');
        $builder->expects(self::never())->method('buildRefund');
        $publisher = $objectManager->create(OrderEventPublisher::class, ['orderEventBuilder' => $builder]);

        self::assertNull($publisher->publishPurchase($order));
        self::assertNull($publisher->publishRefund($creditmemo, $order));
        $rows = $this->getOutboxRows();
        self::assertCount(2, $rows);
        self::assertEquals($keys, array_column($rows, 'dedup_key', 'event_name'));
    }

    /**
     * @magentoAppArea frontend
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testPurchaseAndRefundBuilderFailuresReturnNullWithoutInsertingRows(): void
    {
        $this->configureServerSide();
        $this->clearOutbox();
        $objectManager = ObjectManager::getInstance();
        $order = $this->getOrder();
        $creditmemo = $objectManager->create(Creditmemo::class);
        $creditmemo->setId(997102);
        $builder = $this->createMock(OrderEventBuilder::class);
        $builder->expects(self::once())->method('buildPurchase')
            ->with($order)->willThrowException(new RuntimeException('Purchase build failed'));
        $builder->expects(self::once())->method('buildRefund')
            ->with($creditmemo, $order)->willThrowException(new RuntimeException('Refund build failed'));
        $publisher = $objectManager->create(OrderEventPublisher::class, ['orderEventBuilder' => $builder]);

        self::assertNull($publisher->publishPurchase($order));
        self::assertNull($publisher->publishRefund($creditmemo, $order));
        self::assertSame([], $this->getOutboxRows());
    }

    /**
     * @dataProvider storefrontContextCases
     * @magentoAppArea frontend
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testPurchaseContextUsesOrderThenQuoteThenStorefront(
        bool $hasOrderContext,
        bool $hasQuoteContext,
        string $expectedClientId
    ): void {
        $this->configureServerSide();
        $this->clearOutbox();
        $order = $this->getOrder();
        $order->setQuoteId(self::ORDER_QUOTE_ID);
        $repository = ObjectManager::getInstance()->get(ContextRepository::class);
        if ($hasOrderContext) {
            $repository->save(self::ORDER_QUOTE_ID + 1, (int)$order->getEntityId(), new Context('111.222'));
        }
        if ($hasQuoteContext) {
            $repository->save(self::ORDER_QUOTE_ID, null, new Context('333.444'));
        }

        $payload = $this->publishWithStorefrontCookie($order);

        self::assertSame($expectedClientId, $payload['client_id']);
    }

    public static function storefrontContextCases(): array
    {
        return [
            'order context wins over quote and cookie' => [true, true, '111.222'],
            'quote context wins over cookie' => [false, true, '333.444'],
            'without stored contexts, collect the cookie' => [false, false, self::STOREFRONT_CLIENT_ID],
        ];
    }

    /**
     * @magentoAppArea adminhtml
     * @magentoDataFixture Magento/Sales/_files/order_with_customer.php
     */
    public function testPurchaseOutsideStorefrontFallsBackToOrderCustomerId(): void
    {
        $this->configureServerSide(['serverside_tracking/send_user_id' => '1']);
        $this->clearOutbox();
        $order = $this->getOrder();
        self::assertGreaterThan(0, (int)$order->getCustomerId());
        $store = ObjectManager::getInstance()->get(StoreManagerInterface::class)->getStore('default');
        $order->setStoreId($store->getId());
        $order->setQuoteId(self::ORDER_QUOTE_ID);

        $payload = $this->publishWithStorefrontCookie($order);

        self::assertSame((string)$order->getCustomerId(), $payload['user_id']);
        self::assertMatchesRegularExpression('/^\d+\.\d+$/', $payload['client_id']);
        self::assertNotSame(self::STOREFRONT_CLIENT_ID, $payload['client_id']);
        self::assertArrayNotHasKey('session_id', $payload['events'][0]['params']);
    }

    private function publishWithStorefrontCookie(OrderInterface $order): array
    {
        $originalCookie = $_COOKIE['_ga'] ?? null;
        $_COOKIE['_ga'] = 'GA1.1.' . self::STOREFRONT_CLIENT_ID;
        try {
            $publisher = ObjectManager::getInstance()->get(OrderEventPublisher::class);
            self::assertNotNull($publisher->publishPurchase($order));
        } finally {
            if ($originalCookie === null) {
                unset($_COOKIE['_ga']);
            } else {
                $_COOKIE['_ga'] = $originalCookie;
            }
        }

        $rows = $this->getOutboxRows('purchase');
        self::assertCount(1, $rows);
        return json_decode($rows[0]['payload'], true, 512, JSON_THROW_ON_ERROR);
    }
}
