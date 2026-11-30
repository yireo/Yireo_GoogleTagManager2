<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\Page;

use Yireo\GoogleTagManager2\SessionDataProvider\CustomerSessionDataProvider;
use Yireo\GoogleTagManager2\Test\Integration\PageTestCase;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 */
final class SearchResultPageTest extends PageTestCase
{
    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/enabled 1
     * @magentoConfigFixture current_store googletagmanager2/settings/id GTM-TEST123
     */
    public function testEmptySearchResultPageSetsPageTypeAndQueuesSearchTermWithoutAnItemList(): void
    {
        $provider = $this->objectManager->get(CustomerSessionDataProvider::class);
        $provider->clear();
        $this->getRequest()->setParam('q', 'foo');

        $this->dispatch('catalogsearch/result/index');

        self::assertSame(200, $this->getResponse()->getHttpResponseCode());
        $this->assertDataLayerEquals('catalogsearch/result/index', 'page_type');
        self::assertArrayNotHasKey('view_item_list_event', $this->getEventsFromDataLayer());
        self::assertSame(
            ['event' => 'view_search_result', 'search_term' => 'foo'],
            $provider->get()['view_search_result'] ?? null
        );
    }
}
