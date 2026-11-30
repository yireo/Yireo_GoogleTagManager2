<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Tag\Page;

use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Tag\Page\VirtualPage;

final class VirtualPageTest extends TestCase
{
    private StoreManagerInterface&MockObject $storeManager;

    protected function setUp(): void
    {
        $this->storeManager = $this->createMock(StoreManagerInterface::class);
    }

    /**
     * @dataProvider storeUrls
     */
    public function testExtractsPathAndTrimsTrailingSlashes(string $url, string $expected): void
    {
        $store = $this->createMock(Store::class);
        $store->method('getCurrentUrl')->willReturn($url);
        $this->storeManager->method('getStore')->willReturn($store);

        $this->assertSame($expected, (new VirtualPage($this->storeManager))->get());
    }

    public static function storeUrls(): array
    {
        return [
            'path, query and fragment' => ['https://shop.example.test/en/catalog///?sort=price#items', '/en/catalog'],
            'path without trailing slash' => ['https://shop.example.test/en/catalog', '/en/catalog'],
            'root path' => ['https://shop.example.test/', ''],
            'no path' => ['https://shop.example.test?sort=price', ''],
        ];
    }
}
