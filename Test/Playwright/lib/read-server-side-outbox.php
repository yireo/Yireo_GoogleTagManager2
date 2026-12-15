<?php declare(strict_types=1);

use Magento\Framework\App\Bootstrap;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\ScopeInterface;
use Yireo\GoogleTagManager2\ServerSide\Outbox\OutboxRepository;

$basePath = getcwd();
if (PHP_SAPI !== 'cli' || $basePath === false) {
    exit(1);
}

require $basePath . '/app/bootstrap.php';

$objectManager = Bootstrap::create($basePath, $_SERVER)->getObjectManager();
if (($argv[1] ?? '') === '--base-url') {
    $baseUrl = $objectManager->get(ScopeConfigInterface::class)
        ->getValue('web/secure/base_url', ScopeInterface::SCOPE_STORE, 'default');
    echo 'GTM_TEST_RESULT=' . json_encode($baseUrl, JSON_THROW_ON_ERROR) . PHP_EOL;
    exit;
}

$orderId = filter_var($argv[1] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$clientId = $argv[2] ?? '';
if ($orderId === false || !preg_match('/^\d{10}\.\d{10}$/D', $clientId)) {
    exit(1);
}

$resources = $objectManager->get(ResourceConnection::class);
$connection = $resources->getConnection();
$incrementId = $connection->fetchOne(
    $connection->select()->from($resources->getTableName('sales_order'), ['increment_id'])
        ->where('entity_id = ?', $orderId)
);
$outbox = $resources->getTableName(OutboxRepository::TABLE);
$purchases = $connection->fetchAll(
    $connection->select()->from($outbox, ['payload', 'dedup_key'])
        ->where('dedup_key = ?', 'purchase:' . $orderId)
);
$checkoutEvents = $connection->fetchCol(
    $connection->select()->from($outbox, ['payload'])
        ->where('event_name IN (?)', ['add_shipping_info', 'add_payment_info'])
        ->where("JSON_UNQUOTE(JSON_EXTRACT(payload, '$.client_id')) = ?", $clientId)
);

echo 'GTM_TEST_RESULT=' . json_encode([
    'incrementId' => $incrementId,
    'purchases' => array_map(static function (array $row) use ($clientId): array {
        $payload = json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR);
        $event = $payload['client_id'] === $clientId ? $payload['events'][0] : null;
        return [
            'dedupKey' => $row['dedup_key'],
            'event' => $event === null ? null : [
                'name' => $event['name'],
                'params' => array_intersect_key($event['params'], ['transaction_id' => true, 'session_id' => true]),
                'items' => array_map(
                    static fn (array $item): array => array_intersect_key($item, ['item_id' => true, 'quantity' => true]),
                    $event['params']['items'] ?? []
                ),
            ],
        ];
    }, $purchases),
    'checkoutEvents' => array_map(static function (string $payload): array {
        $event = json_decode($payload, true, 512, JSON_THROW_ON_ERROR)['events'][0];
        $type = $event['name'] === 'add_shipping_info' ? 'shipping_tier' : 'payment_type';
        return [
            'name' => $event['name'],
            'params' => array_intersect_key($event['params'], ['session_id' => true, $type => true]),
        ];
    }, $checkoutEvents),
], JSON_THROW_ON_ERROR) . PHP_EOL;
