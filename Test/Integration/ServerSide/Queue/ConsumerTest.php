<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\ServerSide\Queue;

use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\ServerSide\Outbox\OutboxRepository;
use Yireo\GoogleTagManager2\ServerSide\Processor;
use Yireo\GoogleTagManager2\ServerSide\Queue\Consumer;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\ServerSideConfig;
use Yireo\GoogleTagManager2\Test\Integration\Stub\SenderStub;

/**
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class ConsumerTest extends TestCase
{
    use ServerSideConfig;

    public function testProcessesOutboxIdAndIgnoresRepeatedDelivery(): void
    {
        $this->configureServerSide(['serverside_tracking/dispatch_mode' => 'queue']);
        $objectManager = Bootstrap::getObjectManager();
        $storeId = (int)$objectManager->get(StoreManagerInterface::class)->getStore('default')->getId();
        $repository = $objectManager->get(OutboxRepository::class);
        $payload = '{"client_id":"1.2","events":[{"name":"login"}]}';
        $outboxId = $repository->add($storeId, 'login', 'consumer-test:login', $payload);
        self::assertNotNull($outboxId);
        self::assertSame(OutboxRepository::STATUS_PENDING, $repository->getById($outboxId)['status'] ?? null);

        $sender = $objectManager->create(SenderStub::class);
        $processor = $objectManager->create(Processor::class, ['sender' => $sender]);
        $consumer = $objectManager->create(Consumer::class, ['processor' => $processor]);
        $consumer->process((string)$outboxId);
        $consumer->process((string)$outboxId);

        self::assertSame([['store_id' => $storeId, 'payload' => $payload]], $sender->requests);
        $row = $repository->getById($outboxId);
        self::assertNotNull($row);
        self::assertSame(OutboxRepository::STATUS_SENT, $row['status']);
        self::assertSame(1, (int)$row['attempts']);
        self::assertNotEmpty($row['sent_at']);
    }
}
