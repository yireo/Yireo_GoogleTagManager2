<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\ServerSide;

use Magento\Sales\Api\Data\OrderInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Yireo\GoogleTagManager2\ServerSide\BrowserPurchaseSuppressor;
use Yireo\GoogleTagManager2\ServerSide\Config;
use Yireo\GoogleTagManager2\ServerSide\Consent\ConsentResolverInterface;
use Yireo\GoogleTagManager2\ServerSide\Config\Source\PurchaseTrigger;
use Yireo\GoogleTagManager2\ServerSide\Outbox\OutboxRepository;

class BrowserPurchaseSuppressorTest extends TestCase
{
    public function testImmediatePurchaseIsOnlySuppressedAfterEnqueueForPersistedOrder(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('suppressBrowserPurchase')->with(1)->willReturn(true);
        $config->method('getPurchaseTrigger')->with(1)->willReturn(PurchaseTrigger::ORDER_PLACE);
        $config->method('requireConsent')->with(1)->willReturn(true);
        $order = $this->createMock(OrderInterface::class);
        $order->method('getStoreId')->willReturn(1);
        $order->method('getEntityId')->willReturn(42);
        $outbox = $this->createMock(OutboxRepository::class);
        $outbox->method('exists')->with('purchase:42')->willReturn(false, true);
        $consentResolver = $this->createMock(ConsentResolverInterface::class);
        $consentResolver->method('getConsent')->with(1)->willReturn(['analytics' => false]);

        $suppressor = new BrowserPurchaseSuppressor($config, $consentResolver, $outbox);
        self::assertFalse($suppressor->isSuppressed($order));
        self::assertTrue($suppressor->isSuppressed($order));
    }

    public function testImmediatePurchaseDoesNotStageAnEventBeforeTheOrderIsPersisted(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('suppressBrowserPurchase')->willReturn(true);
        $config->method('getPurchaseTrigger')->willReturn(PurchaseTrigger::ORDER_PLACE);
        $config->method('requireConsent')->willReturn(true);
        $consentResolver = $this->createMock(ConsentResolverInterface::class);
        $consentResolver->method('getConsent')->willReturn(null);
        $outbox = $this->createMock(OutboxRepository::class);
        $outbox->expects($this->never())->method('exists');
        $order = $this->createMock(OrderInterface::class);

        self::assertTrue((new BrowserPurchaseSuppressor($config, $consentResolver, $outbox))->isSuppressed($order));
    }

    public function testImmediatePurchaseRetainsBrowserFallbackIfTheOutboxCannotBeRead(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('suppressBrowserPurchase')->willReturn(true);
        $config->method('getPurchaseTrigger')->willReturn(PurchaseTrigger::ORDER_PLACE);
        $outbox = $this->createMock(OutboxRepository::class);
        $outbox->method('exists')->willThrowException(new RuntimeException('Outbox unavailable'));
        $order = $this->createMock(OrderInterface::class);
        $order->method('getEntityId')->willReturn(42);

        self::assertFalse((new BrowserPurchaseSuppressor(
            $config,
            $this->createMock(ConsentResolverInterface::class),
            $outbox
        ))->isSuppressed($order));
    }

    #[DataProvider('getCases')]
    public function testIsSuppressed(bool $suppress, bool $requireConsent, ?array $consent, bool $expected): void
    {
        $config = $this->createMock(Config::class);
        $config->method('suppressBrowserPurchase')->willReturn($suppress);
        $config->method('requireConsent')->willReturn($requireConsent);

        $consentResolver = $this->createMock(ConsentResolverInterface::class);
        $consentResolver->method('getConsent')->willReturn($consent);

        $order = $this->createMock(OrderInterface::class);
        $order->method('getStoreId')->willReturn(1);

        $config->method('getPurchaseTrigger')->willReturn(PurchaseTrigger::ORDER_STATE);
        $suppressor = new BrowserPurchaseSuppressor(
            $config,
            $consentResolver,
            $this->createMock(OutboxRepository::class)
        );
        $this->assertSame($expected, $suppressor->isSuppressed($order));
    }

    public static function getCases(): array
    {
        return [
            'setting disabled' => [false, false, null, false],
            'consent not required' => [true, false, null, true],
            'consent unknown' => [true, true, null, false],
            'analytics denied' => [true, true, ['analytics' => false, 'marketing' => true], false],
            'analytics granted' => [true, true, ['analytics' => true], true],
        ];
    }
}
