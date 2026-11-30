<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Config\Source;

use Magento\Sales\Model\Order;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\Source\OrderStateOptions;

final class OrderStateOptionsTest extends TestCase
{
    public function testUsesEachSupportedOrderStateAsValueAndLabel(): void
    {
        $states = [
            Order::STATE_NEW,
            Order::STATE_PAYMENT_REVIEW,
            Order::STATE_PENDING_PAYMENT,
            Order::STATE_PROCESSING,
            Order::STATE_COMPLETE,
            Order::STATE_CANCELED,
            Order::STATE_CLOSED,
            Order::STATE_HOLDED,
        ];
        $expected = array_map(static fn (string $state): array => ['value' => $state, 'label' => $state], $states);

        $this->assertSame($expected, (new OrderStateOptions())->toOptionArray());
    }
}
