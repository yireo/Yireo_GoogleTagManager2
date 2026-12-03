<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\ServerSide\Console;

use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\GoogleTagManager2\ServerSide\Console\TestCommand;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\ServerSideConfig;
use Yireo\GoogleTagManager2\Test\Integration\Stub\SenderStub;

/**
 * @magentoAppIsolation enabled
 */
class TestCommandTest extends TestCase
{
    use ServerSideConfig;

    public function testSendsValidationEventAndReportsSuccess(): void
    {
        $this->configureServerSide(['serverside_tracking/destination' => 'ga4']);
        $objectManager = Bootstrap::getObjectManager();
        $storeId = (int)$objectManager->get(StoreManagerInterface::class)->getStore('default')->getId();
        $sender = $objectManager->create(SenderStub::class);
        $tester = new CommandTester($objectManager->create(TestCommand::class, ['sender' => $sender]));

        self::assertSame(Command::SUCCESS, $tester->execute(['--store' => (string)$storeId]));
        self::assertStringContainsString('Endpoint: https://www.google-analytics.com/debug/mp/collect', $tester->getDisplay());
        self::assertStringContainsString('HTTP status: 204', $tester->getDisplay());
        self::assertStringContainsString(
            'Validation endpoint returned HTTP success. This does not verify the API secret or confirm event delivery.',
            $tester->getDisplay()
        );
        self::assertCount(1, $sender->requests);
        self::assertSame($storeId, $sender->requests[0]['store_id']);
        $payload = json_decode($sender->requests[0]['payload'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('yireo_gtm2_test', $payload['events'][0]['name']);
        self::assertSame('cli', $payload['events'][0]['params']['source']);
    }

    public function testDoesNotSendWhenTrackingIsDisabled(): void
    {
        $this->configureServerSide(['serverside_tracking/enabled' => '0']);
        $objectManager = Bootstrap::getObjectManager();
        $storeId = (int)$objectManager->get(StoreManagerInterface::class)->getStore('default')->getId();
        $sender = $objectManager->create(SenderStub::class);
        $tester = new CommandTester($objectManager->create(TestCommand::class, ['sender' => $sender]));

        self::assertSame(Command::FAILURE, $tester->execute(['--store' => (string)$storeId]));
        self::assertStringContainsString(
            'Server-side tracking is disabled or not fully configured for store ' . $storeId,
            $tester->getDisplay()
        );
        self::assertSame([], $sender->requests);
    }
}
