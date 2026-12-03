<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\ServerSide;

use Magento\Config\Model\Config;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\ServerSide\Sender;

final class ApiSecretTest extends TestCase
{
    #[AppArea('adminhtml')]
    #[AppIsolation(true)]
    #[DbIsolation(true)]
    public function testSenderUsesTheSecretSavedForTheStore(): void
    {
        $om = Bootstrap::getObjectManager();
        $store = $om->get(StoreManagerInterface::class)->getDefaultStoreView();
        $storeId = (int)$store->getId();
        $secret = 'synthetic+secret&with=reserved';
        $om->create(Config::class)
            ->setSection('googletagmanager2')
            ->setWebsite($store->getWebsite()->getCode())
            ->setStore($store->getCode())
            ->setGroups(['serverside_tracking' => ['fields' => ['api_secret' => ['value' => $secret]]]])
            ->save();

        $resource = $om->get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $stored = $connection->fetchOne(
            $connection->select()
                ->from($resource->getTableName('core_config_data'), 'value')
                ->where('scope = ?', ScopeInterface::SCOPE_STORES)
                ->where('scope_id = ?', $storeId)
                ->where('path = ?', 'googletagmanager2/serverside_tracking/api_secret')
        );
        self::assertIsString($stored);
        self::assertNotSame($secret, $stored);
        self::assertSame($secret, $om->get(EncryptorInterface::class)->decrypt($stored));
        $om->get(ReinitableConfigInterface::class)->reinit();

        $curl = $this->createMock(Curl::class);
        $url = null;
        $curl->expects(self::once())->method('post')->willReturnCallback(
            static function (string $requestUrl) use (&$url): void {
                $url = $requestUrl;
            }
        );
        $curl->method('getStatus')->willReturn(204);
        $factory = $this->createMock(CurlFactory::class);
        $factory->method('create')->willReturn($curl);
        $om->create(Sender::class, ['curlFactory' => $factory])->send($storeId, '{}', false);

        self::assertIsString($url);
        parse_str((string)parse_url($url, PHP_URL_QUERY), $query);
        self::assertSame($secret, $query['api_secret'] ?? null);
    }
}
