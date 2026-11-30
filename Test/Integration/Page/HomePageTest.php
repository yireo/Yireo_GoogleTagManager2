<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\Page;

use Magento\Store\Model\StoreManagerInterface;
use Yireo\GoogleTagManager2\Test\Integration\PageTestCase;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 */
final class HomePageTest extends PageTestCase
{
    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/enabled 1
     * @magentoConfigFixture current_store googletagmanager2/settings/id GTM-TEST123
     */
    public function testHomePageHasPageUrlsAndNoBreadcrumb(): void
    {
        $this->dispatch('/');

        self::assertSame(200, $this->getResponse()->getHttpResponseCode());
        $this->assertDataLayerEquals('cms/index/index', 'page_type');
        $data = $this->getDataFromDataLayer();
        self::assertArrayHasKey('page_path', $data);
        self::assertSame('/', parse_url($data['page_path'], PHP_URL_PATH));
        self::assertArrayHasKey('virtual_page', $data);
        $storeUrl = $this->objectManager->get(StoreManagerInterface::class)->getStore()->getUrl('');
        self::assertSame(rtrim((string)parse_url($storeUrl, PHP_URL_PATH), '/'), $data['virtual_page']);
        self::assertSame([], $data['breadcrumb'] ?? []);
    }

    public function testDispatchedHomePageIncludesGtmLayoutHandles(): void
    {
        $this->dispatch('/');

        $handles = $this->layout->getUpdate()->getHandles();
        self::assertContains('cms_index_index', $handles);
        self::assertContains('yireo_googletagmanager2', $handles);
        self::assertContains('yireo_googletagmanager2_cms_index_index', $handles);
    }
}
