<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Customer;

use Magento\Framework\App\ResourceConnection;
use Magento\Sales\Model\Order;

class OrderHistory
{
    private ResourceConnection $resourceConnection;
    private array $summaries = [];

    public function __construct(
        ResourceConnection $resourceConnection
    ) {
        $this->resourceConnection = $resourceConnection;
    }

    /**
     * @return array{order_count: int, lifetime_value: float}
     */
    public function getPreviousOrdersSummary(int $customerId, int $orderId): array
    {
        $cacheKey = $customerId . '_' . $orderId;
        if (isset($this->summaries[$cacheKey])) {
            return $this->summaries[$cacheKey];
        }

        $connection = $this->resourceConnection->getConnection('sales');
        $select = $connection->select()
            ->from(
                $this->resourceConnection->getTableName('sales_order', 'sales'),
                [
                    'order_count' => 'COUNT(*)',
                    'lifetime_value' => 'SUM(base_grand_total - IFNULL(base_total_refunded, 0))',
                ]
            )
            ->where('customer_id = ?', $customerId)
            ->where('entity_id < ?', $orderId)
            ->where('state != ?', Order::STATE_CANCELED);

        $row = $connection->fetchRow($select);

        $this->summaries[$cacheKey] = [
            'order_count' => (int)($row['order_count'] ?? 0),
            'lifetime_value' => (float)($row['lifetime_value'] ?? 0),
        ];

        return $this->summaries[$cacheKey];
    }
}
