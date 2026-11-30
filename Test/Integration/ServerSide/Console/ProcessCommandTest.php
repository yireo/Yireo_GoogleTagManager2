<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\ServerSide\Console;

use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\GoogleTagManager2\ServerSide\Console\ProcessCommand;
use Yireo\GoogleTagManager2\ServerSide\Outbox\OutboxRepository;
use Yireo\GoogleTagManager2\ServerSide\Processor;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\ServerSideConfig;
use Yireo\GoogleTagManager2\Test\Integration\Stub\SenderStub;

/**
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class ProcessCommandTest extends TestCase
{
    use ServerSideConfig;

    public function testProcessesPendingAndFailedEventsUsingLimitPerStatus(): void
    {
        $this->configureServerSide(['serverside_tracking/max_attempts' => '3']);
        $this->clearOutbox();
        $objectManager = Bootstrap::getObjectManager();
        $storeId = (int)$objectManager->get(StoreManagerInterface::class)->getStore('default')->getId();
        $repository = $objectManager->get(OutboxRepository::class);
        $pendingId = $repository->add($storeId, 'login', 'process-command:pending', '{"client_id":"1.2"}');
        $extraId = $repository->add($storeId, 'login', 'process-command:extra', '{"client_id":"3.4"}');
        $failedId = $repository->add($storeId, 'login', 'process-command:failed', '{"client_id":"5.6"}');
        self::assertNotNull($pendingId);
        self::assertNotNull($extraId);
        self::assertNotNull($failedId);
        $repository->markFailed($failedId, 'Previous failure');

        $sender = $objectManager->create(SenderStub::class);
        $processor = $objectManager->create(Processor::class, ['sender' => $sender]);
        $tester = new CommandTester($objectManager->create(ProcessCommand::class, ['processor' => $processor]));

        self::assertSame(Command::SUCCESS, $tester->execute(['--limit' => '1']));
        self::assertStringContainsString('Sent 1 pending events and 1 retried events', $tester->getDisplay());
        self::assertCount(2, $sender->requests);
        self::assertSame(OutboxRepository::STATUS_SENT, $repository->getById($pendingId)['status'] ?? null);
        self::assertSame(OutboxRepository::STATUS_SENT, $repository->getById($failedId)['status'] ?? null);
        self::assertSame(OutboxRepository::STATUS_PENDING, $repository->getById($extraId)['status'] ?? null);
    }
}
