<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Tag;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yireo\GoogleTagManager2\DataLayer\Tag\CurrencyCode;

final class CurrencyCodeTest extends TestCase
{
    private StoreManagerInterface&MockObject $storeManager;
    private LoggerInterface&MockObject $logger;

    protected function setUp(): void
    {
        $this->storeManager = $this->createMock(StoreManagerInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);
    }

    /**
     * @dataProvider storeCurrencies
     */
    public function testReturnsCurrencyCodeWithoutLoggingAWarning(?string $storeCode, string $expected): void
    {
        $store = $this->createMock(Store::class);
        $store->method('getCurrentCurrencyCode')->willReturn($storeCode);
        $this->storeManager->method('getStore')->willReturn($store);
        $this->logger->expects($this->never())->method('warning');

        $this->assertSame($expected, (new CurrencyCode($this->storeManager, $this->logger))->get());
    }

    public static function storeCurrencies(): array
    {
        return [
            'configured currency' => ['EUR', 'EUR'],
            'empty currency' => ['', ''],
            'missing currency' => [null, ''],
        ];
    }

    public function testLogsWarningAndReturnsEmptyStringWhenStoreIsMissing(): void
    {
        $exception = new NoSuchEntityException(new Phrase('Store not found.'));
        $this->storeManager->method('getStore')->willThrowException($exception);
        $this->logger->expects($this->once())
            ->method('warning')
            ->with('Cannot retrieve currency code for current store. ' . $exception->getMessage());

        $this->assertSame('', (new CurrencyCode($this->storeManager, $this->logger))->get());
    }
}
