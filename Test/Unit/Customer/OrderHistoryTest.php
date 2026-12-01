<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Customer;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Customer\OrderHistory;

class OrderHistoryTest extends TestCase
{
    private array $conditions = [];

    public function testFirstOrderReturnsZeroSummary(): void
    {
        $orderHistory = $this->createOrderHistory(['order_count' => '0', 'lifetime_value' => null]);

        $this->assertSame(
            ['order_count' => 0, 'lifetime_value' => 0.0],
            $orderHistory->getPreviousOrdersSummary(42, 100)
        );
    }

    public function testRepeatOrderReturnsSummary(): void
    {
        $orderHistory = $this->createOrderHistory(['order_count' => '3', 'lifetime_value' => '249.9500']);

        $this->assertSame(
            ['order_count' => 3, 'lifetime_value' => 249.95],
            $orderHistory->getPreviousOrdersSummary(42, 100)
        );
    }

    public function testQueryOnlyIncludesPreviousNonCanceledOrdersOfCustomer(): void
    {
        $this->createOrderHistory(['order_count' => '1', 'lifetime_value' => '10'])
            ->getPreviousOrdersSummary(42, 100);

        $this->assertSame([
            ['customer_id = ?', 42],
            ['entity_id < ?', 100],
            ['state != ?', 'canceled'],
        ], $this->conditions);
    }

    public function testSummaryIsCachedPerCustomerAndOrder(): void
    {
        $connection = $this->createConnection(['order_count' => '1', 'lifetime_value' => '10']);
        $connection->expects($this->exactly(2))->method('fetchRow');
        $orderHistory = new OrderHistory($this->createResourceConnection($connection));

        $orderHistory->getPreviousOrdersSummary(42, 100);
        $orderHistory->getPreviousOrdersSummary(42, 100);
        $orderHistory->getPreviousOrdersSummary(42, 101);
    }

    private function createOrderHistory(array $row): OrderHistory
    {
        return new OrderHistory($this->createResourceConnection($this->createConnection($row)));
    }

    private function createConnection(array $row)
    {
        $select = $this->createMock(Select::class);
        $select->method('from')->willReturnCallback(function ($table, $columns) use ($select) {
            $this->assertSame('sales_order', $table);
            $this->assertSame(
                'SUM(base_grand_total - IFNULL(base_total_refunded, 0))',
                $columns['lifetime_value']
            );
            return $select;
        });
        $select->method('where')->willReturnCallback(function ($condition, $value = null) use ($select) {
            $this->conditions[] = [$condition, $value];
            return $select;
        });

        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchRow')->willReturn($row);

        return $connection;
    }

    private function createResourceConnection($connection): ResourceConnection
    {
        $resourceConnection = $this->createMock(ResourceConnection::class);
        $resourceConnection->method('getConnection')->with('sales')->willReturn($connection);
        $resourceConnection->method('getTableName')->willReturnArgument(0);

        return $resourceConnection;
    }
}
