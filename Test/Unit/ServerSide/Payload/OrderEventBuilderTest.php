<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\ServerSide\Payload;

use Magento\Framework\App\Area;
use Magento\Sales\Api\Data\CreditmemoInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Store\Model\App\Emulation;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Yireo\GoogleTagManager2\DataLayer\Event\Purchase;
use Yireo\GoogleTagManager2\DataLayer\Event\PurchaseFactory;
use Yireo\GoogleTagManager2\ServerSide\Payload\CreditmemoRefund;
use Yireo\GoogleTagManager2\ServerSide\Payload\OrderEventBuilder;

final class OrderEventBuilderTest extends TestCase
{
    public function testBuildPurchaseDoesNotEmulateTheCurrentStore(): void
    {
        $order = $this->createMock(OrderInterface::class);
        $order->method('getStoreId')->willReturn(2);

        $purchase = $this->createMock(Purchase::class);
        $purchase->expects($this->once())->method('setOrder')->with($order)->willReturnSelf();
        $purchase->expects($this->once())->method('setServerSide')
            ->willReturnCallback(static function (bool $serverSide = true) use ($purchase): Purchase {
                self::assertTrue($serverSide);
                return $purchase;
            });
        $purchase->method('get')->willReturn(['event' => 'purchase']);

        $purchaseFactory = $this->createMock(PurchaseFactory::class);
        $purchaseFactory->expects($this->once())->method('create')->willReturn($purchase);

        $emulation = $this->createMock(Emulation::class);
        $emulation->expects($this->never())->method('startEnvironmentEmulation');
        $emulation->expects($this->never())->method('stopEnvironmentEmulation');

        $builder = new OrderEventBuilder(
            $purchaseFactory,
            $this->createMock(CreditmemoRefund::class),
            $emulation,
            $this->createStoreManager(2)
        );

        self::assertSame(['event' => 'purchase'], $builder->buildPurchase($order));
    }

    public function testBuildRefundStopsEmulationWhenPayloadBuildingThrows(): void
    {
        $order = $this->createMock(OrderInterface::class);
        $order->method('getStoreId')->willReturn(2);
        $creditmemo = $this->createMock(CreditmemoInterface::class);
        $failure = new RuntimeException('Cannot build refund');
        $trace = [];

        $emulation = $this->createMock(Emulation::class);
        $emulation->expects($this->once())->method('startEnvironmentEmulation')->with(2, Area::AREA_FRONTEND, true)
            ->willReturnCallback(static function () use (&$trace): void {
                $trace[] = 'start';
            });
        $emulation->expects($this->once())->method('stopEnvironmentEmulation')
            ->willReturnCallback(static function () use (&$trace): void {
                $trace[] = 'stop';
            });

        $refund = $this->createMock(CreditmemoRefund::class);
        $refund->expects($this->once())->method('build')->with($creditmemo, $order)
            ->willReturnCallback(static function () use (&$trace, $failure): never {
                $trace[] = 'build';
                throw $failure;
            });
        $builder = new OrderEventBuilder(
            $this->createMock(PurchaseFactory::class),
            $refund,
            $emulation,
            $this->createStoreManager(1)
        );

        try {
            $builder->buildRefund($creditmemo, $order);
            self::fail('Expected the payload-building exception to propagate');
        } catch (RuntimeException $exception) {
            self::assertSame($failure, $exception);
        }

        self::assertSame(['start', 'build', 'stop'], $trace);
    }

    private function createStoreManager(int $storeId): StoreManagerInterface
    {
        $store = $this->createMock(Store::class);
        $store->method('getId')->willReturn($storeId);

        $manager = $this->createMock(StoreManagerInterface::class);
        $manager->method('getStore')->willReturn($store);

        return $manager;
    }
}
