<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\Plugin;

use Magento\Catalog\Block\Product\AbstractProduct;
use Magento\Catalog\Block\Product\ListProduct;
use Magento\CatalogSearch\Controller\Result\Index;
use Yireo\GoogleTagManager2\Plugin\AddProductDetails;
use Yireo\GoogleTagManager2\Plugin\TriggerViewSearchResultDataLayerEvent;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\GetCategory;
use Yireo\GoogleTagManager2\Test\Integration\PageTestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertInterceptorPluginIsRegistered;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 */
final class FrontendTrackingPluginsTest extends PageTestCase
{
    use AssertInterceptorPluginIsRegistered;
    use GetCategory;

    public function testFrontendTrackingPluginsAreRegistered(): void
    {
        $this->assertInterceptorPluginIsRegistered(
            AbstractProduct::class,
            AddProductDetails::class,
            'Yireo_GoogleTagManager2::addProductDetails'
        );
        $this->assertInterceptorPluginIsRegistered(
            Index::class,
            TriggerViewSearchResultDataLayerEvent::class,
            'Yireo_GoogleTagManager2::TriggerViewSearchResultDataLayerEvent'
        );
    }

    /**
     * @magentoDbIsolation disabled
     * @magentoConfigFixture current_store googletagmanager2/settings/enabled 1
     * @magentoConfigFixture current_store googletagmanager2/settings/id GTM-TEST123
     * @magentoConfigFixture current_store cataloginventory/options/show_out_of_stock 1
     * @magentoDataFixture Magento/Catalog/_files/category_with_three_products.php
     */
    public function testCategoryPageRendersOneProductDataScriptPerListedProduct(): void
    {
        $category = $this->getCategoryByName('Category 999');
        $this->dispatch('catalog/category/view/id/' . $category->getId());

        self::assertSame(200, $this->getResponse()->getHttpResponseCode());
        $block = $this->layout->getBlock('category.products.list');
        self::assertInstanceOf(ListProduct::class, $block);
        $products = $block->getLoadedProductCollection()->getItems();
        self::assertCount(3, $products);

        $body = $this->getResponse()->getBody();
        foreach ($products as $product) {
            $pattern = "/window\\['YIREO_GOOGLETAGMANAGER2_PRODUCT_DATA_ID_"
                . (int)$product->getId() . "'\\] = (\\{[^\\r\\n]*\\});/";
            self::assertSame(1, preg_match_all($pattern, $body, $matches), (string)$product->getSku());
            $productData = json_decode($matches[1][0], true, 512, JSON_THROW_ON_ERROR);
            self::assertSame($product->getSku(), $productData['item_sku']);
        }
    }
}
