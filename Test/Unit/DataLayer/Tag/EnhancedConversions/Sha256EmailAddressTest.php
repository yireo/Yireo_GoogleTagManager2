<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Tag\EnhancedConversions;

use Magento\Checkout\Model\Session;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Tag\EnhancedConversions\Sha256EmailAddress;

final class Sha256EmailAddressTest extends TestCase
{
    public function testHashesLowercasedAndTrimmedEmailAddress(): void
    {
        self::assertSame(
            hash('sha256', 'sam@example.test'),
            $this->createTag("\tSAM@Example.test \n")->get()
        );
    }

    public function testDoesNotHashAnEmptyEmailAddress(): void
    {
        self::assertSame('', $this->createTag(" \t ")->get());
    }

    private function createTag(string $email): Sha256EmailAddress
    {
        $order = $this->createMock(OrderInterface::class);
        $order->method('getCustomerEmail')->willReturn($email);
        $lastOrder = $this->createMock(Order::class);
        $lastOrder->method('getId')->willReturn(12);
        $session = $this->createMock(Session::class);
        $session->method('getLastRealOrder')->willReturn($lastOrder);
        $repository = $this->createMock(OrderRepositoryInterface::class);
        $repository->expects($this->once())->method('get')->with(12)->willReturn($order);

        return new Sha256EmailAddress($session, $repository);
    }
}
