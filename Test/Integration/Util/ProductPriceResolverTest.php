<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\Util;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\App\ObjectManager;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Mapper\ProductDataMapper;
use Yireo\GoogleTagManager2\Util\ProductPriceResolver;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 */
class ProductPriceResolverTest extends TestCase
{
    /**
     * @magentoConfigFixture current_store tax/defaults/country US
     * @magentoConfigFixture current_store tax/defaults/region 1
     * @magentoConfigFixture current_store tax/display/type 1
     * @magentoConfigFixture current_store googletagmanager2/settings/item_price_tax_mode incl
     * @magentoDataFixture Magento/Catalog/_files/product_without_options_with_stock_data.php
     * @magentoDataFixture Magento/Tax/_files/tax_rule_region_1_al.php
     */
    public function testAddsTaxWhenTaxModeIsIncludingTaxAndCatalogShowsPricesExcludingTax(): void
    {
        $this->assertSame(10.75, $this->getPrice());
        $this->assertSame(10.75, $this->getProductDataMapperPrice());
    }

    /**
     * @magentoConfigFixture current_store tax/defaults/country US
     * @magentoConfigFixture current_store tax/defaults/region 1
     * @magentoConfigFixture current_store tax/display/type 1
     * @magentoConfigFixture current_store googletagmanager2/settings/item_price_tax_mode display
     * @magentoDataFixture Magento/Catalog/_files/product_without_options_with_stock_data.php
     * @magentoDataFixture Magento/Tax/_files/tax_rule_region_1_al.php
     */
    public function testExcludesTaxWhenTaxModeFollowsDisplayExcludingTax(): void
    {
        $this->assertSame(10.0, $this->getPrice());
    }

    /**
     * @magentoConfigFixture current_store tax/defaults/country US
     * @magentoConfigFixture current_store tax/defaults/region 1
     * @magentoConfigFixture current_store tax/display/type 2
     * @magentoConfigFixture current_store googletagmanager2/settings/item_price_tax_mode display
     * @magentoDataFixture Magento/Catalog/_files/product_without_options_with_stock_data.php
     * @magentoDataFixture Magento/Tax/_files/tax_rule_region_1_al.php
     */
    public function testIncludesTaxWhenTaxModeFollowsDisplayIncludingTax(): void
    {
        $this->assertSame(10.75, $this->getPrice());
    }

    /**
     * @magentoConfigFixture current_store tax/defaults/country US
     * @magentoConfigFixture current_store tax/defaults/region 1
     * @magentoConfigFixture current_store tax/display/type 2
     * @magentoConfigFixture current_store googletagmanager2/settings/item_price_tax_mode excl
     * @magentoDataFixture Magento/Catalog/_files/product_without_options_with_stock_data.php
     * @magentoDataFixture Magento/Tax/_files/tax_rule_region_1_al.php
     */
    public function testExcludesTaxWhenTaxModeIsExcludingTax(): void
    {
        $this->assertSame(10.0, $this->getPrice());
    }

    /**
     * @magentoConfigFixture current_store tax/defaults/country US
     * @magentoConfigFixture current_store tax/defaults/region 1
     * @magentoConfigFixture current_store shipping/origin/country_id US
     * @magentoConfigFixture current_store shipping/origin/region_id 1
     * @magentoConfigFixture current_store tax/calculation/price_includes_tax 1
     * @magentoConfigFixture current_store tax/display/type 1
     * @magentoConfigFixture current_store googletagmanager2/settings/item_price_tax_mode excl
     * @magentoDataFixture Magento/Catalog/_files/product_without_options_with_stock_data.php
     * @magentoDataFixture Magento/Tax/_files/tax_rule_region_1_al.php
     */
    public function testRemovesTaxFromCatalogPricesIncludingTaxWhenTaxModeIsExcludingTax(): void
    {
        $this->assertSame(9.3, $this->getPrice());
    }

    /**
     * @magentoConfigFixture current_store tax/defaults/country US
     * @magentoConfigFixture current_store tax/defaults/region 1
     * @magentoConfigFixture current_store shipping/origin/country_id US
     * @magentoConfigFixture current_store shipping/origin/region_id 1
     * @magentoConfigFixture current_store tax/calculation/price_includes_tax 1
     * @magentoConfigFixture current_store tax/display/type 1
     * @magentoConfigFixture current_store googletagmanager2/settings/item_price_tax_mode incl
     * @magentoDataFixture Magento/Catalog/_files/product_without_options_with_stock_data.php
     * @magentoDataFixture Magento/Tax/_files/tax_rule_region_1_al.php
     */
    public function testKeepsCatalogPricesIncludingTaxWhenTaxModeIsIncludingTax(): void
    {
        $this->assertSame(10.0, $this->getPrice());
    }

    private function getPrice(): float
    {
        $productPriceResolver = ObjectManager::getInstance()->get(ProductPriceResolver::class);

        return round($productPriceResolver->getFinalPrice($this->getProduct()), 2);
    }

    private function getProductDataMapperPrice(): float
    {
        $productDataMapper = ObjectManager::getInstance()->get(ProductDataMapper::class);

        return $productDataMapper->mapByProduct($this->getProduct())['price'];
    }

    private function getProduct(): ProductInterface
    {
        $productRepository = ObjectManager::getInstance()->get(ProductRepositoryInterface::class);
        $product = $productRepository->get('simple', false, null, true);
        $product->setData('tax_class_id', 2);

        return $product;
    }
}
