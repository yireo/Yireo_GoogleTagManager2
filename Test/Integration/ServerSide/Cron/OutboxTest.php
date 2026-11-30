<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\ServerSide\Cron;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Sql\Expression;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\ServerSide\Context\Context;
use Yireo\GoogleTagManager2\ServerSide\Context\ContextRepository;
use Yireo\GoogleTagManager2\ServerSide\Cron\Outbox;
use Yireo\GoogleTagManager2\ServerSide\Outbox\OutboxRepository;
use Yireo\GoogleTagManager2\ServerSide\Processor;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\ServerSideConfig;
use Yireo\GoogleTagManager2\Test\Integration\Stub\SenderStub;

/**
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class OutboxTest extends TestCase
{
    use ServerSideConfig;

    public function testCleanupRemovesOnlySentAndFailedRowsPastRetention(): void
    {
        $this->configureServerSide(['serverside_tracking/retention_days' => '7']);
        $objectManager = Bootstrap::getObjectManager();
        $storeId = (int)$objectManager->get(StoreManagerInterface::class)->getStore('default')->getId();
        $repository = $objectManager->get(OutboxRepository::class);
        $sentId = $repository->add($storeId, 'login', 'cron-cleanup:sent', '{}');
        $failedId = $repository->add($storeId, 'login', 'cron-cleanup:failed', '{}');
        $pendingId = $repository->add($storeId, 'login', 'cron-cleanup:pending', '{}');
        $recentId = $repository->add($storeId, 'login', 'cron-cleanup:recent', '{}');
        self::assertNotNull($sentId);
        self::assertNotNull($failedId);
        self::assertNotNull($pendingId);
        self::assertNotNull($recentId);

        $repository->markSent($sentId);
        $repository->markFailed($failedId, 'Previous failure');
        $repository->markSent($recentId);

        $resource = $objectManager->get(ResourceConnection::class);
        $table = $resource->getTableName(OutboxRepository::TABLE);
        $resource->getConnection()->update(
            $table,
            ['created_at' => new Expression('DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 8 DAY)')],
            ['entity_id IN (?)' => [$sentId, $failedId, $pendingId]]
        );
        $resource->getConnection()->update(
            $table,
            ['created_at' => new Expression('DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 6 DAY)')],
            ['entity_id = ?' => $recentId]
        );

        $objectManager->create(Outbox::class)->cleanup();

        self::assertNull($repository->getById($sentId));
        self::assertNull($repository->getById($failedId));
        self::assertSame(OutboxRepository::STATUS_PENDING, $repository->getById($pendingId)['status'] ?? null);
        self::assertSame(OutboxRepository::STATUS_SENT, $repository->getById($recentId)['status'] ?? null);
    }

    public function testRetryDoesNotTouchFailedRowsWhenNoStoreIsEnabled(): void
    {
        $this->configureServerSide(['serverside_tracking/enabled' => '0']);
        $this->clearOutbox();
        $objectManager = Bootstrap::getObjectManager();
        $storeId = (int)$objectManager->get(StoreManagerInterface::class)->getStore('default')->getId();
        $repository = $objectManager->get(OutboxRepository::class);
        $id = $repository->add($storeId, 'login', 'cron-retry:disabled', '{}');
        self::assertNotNull($id);
        $repository->markFailed($id, 'Original failure');
        $before = $repository->getById($id);
        self::assertSame(OutboxRepository::STATUS_FAILED, $before['status'] ?? null);

        $sender = $objectManager->create(SenderStub::class);
        $processor = $objectManager->create(Processor::class, ['sender' => $sender]);
        $objectManager->create(Outbox::class, ['processor' => $processor])->retryFailed();

        self::assertSame([], $sender->requests);
        self::assertSame($before, $repository->getById($id));
    }

    /**
     * @dataProvider contextRetentionCases
     */
    public function testContextCleanupUsesAtLeastNinetyDays(int $retentionDays, int $expectedDays): void
    {
        $this->configureServerSide(['serverside_tracking/retention_days' => (string)$retentionDays]);
        $objectManager = Bootstrap::getObjectManager();
        $repository = $objectManager->get(ContextRepository::class);
        $resource = $objectManager->get(ResourceConnection::class);
        $table = $resource->getTableName(ContextRepository::TABLE);
        $keepQuoteId = 997001;
        $expireQuoteId = 997002;
        foreach ([$keepQuoteId => $expectedDays - 1, $expireQuoteId => $expectedDays] as $quoteId => $age) {
            $repository->save($quoteId, null, new Context('1.2'));
            $resource->getConnection()->update(
                $table,
                ['created_at' => new Expression('CURRENT_TIMESTAMP - INTERVAL ' . $age . ' DAY - INTERVAL 12 HOUR')],
                ['quote_id = ?' => $quoteId]
            );
        }

        $objectManager->create(Outbox::class)->cleanup();

        self::assertNotNull($repository->getByQuoteId($keepQuoteId));
        self::assertNull($repository->getByQuoteId($expireQuoteId));
    }

    public static function contextRetentionCases(): array
    {
        return [
            'outbox retention below the context minimum' => [7, 90],
            'outbox retention above the context minimum' => [120, 120],
        ];
    }
}
