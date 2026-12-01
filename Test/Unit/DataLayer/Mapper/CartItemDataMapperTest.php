<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Mapper;

use Magento\Catalog\Model\Product;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\Quote\Item;
use Magento\Store\Model\ScopeInterface;
use Magento\Tax\Model\Config;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Mapper\CartItemDataMapper;
use Yireo\GoogleTagManager2\DataLayer\Mapper\ProductDataMapper;
use Yireo\GoogleTagManager2\Config\Config as GtmConfig;
use Yireo\GoogleTagManager2\Config\Source\ItemPriceTaxMode;
use Yireo\GoogleTagManager2\Util\ConfigurableItemVariant;
use Yireo\GoogleTagManager2\Util\ItemPriceResolver;
use Yireo\GoogleTagManager2\Util\PriceFormatter;
use Yireo\GoogleTagManager2\Util\ProductProvider;

final class CartItemDataMapperTest extends TestCase
{
    private ProductDataMapper&MockObject $productMapper;
    private ProductProvider&MockObject $productProvider;

    protected function setUp(): void
    {
        $this->productMapper = $this->createMock(ProductDataMapper::class);
        $this->productProvider = $this->createMock(ProductProvider::class);
    }

    /** @dataProvider productSourcesAndTaxModes */
    public function testUsesConfiguredProductSourceAndMapsPriceExcludingTax(
        bool $useProductProvider,
        int $displayType
    ): void {
        $item = $this->createItem(10.0);
        $product = $this->createMock(Product::class);
        if ($useProductProvider) {
            $item->expects($this->never())->method('getProduct');
            $this->productProvider->expects($this->once())->method('getBySku')->with('sku-1')->willReturn($product);
        } else {
            $item->expects($this->once())->method('getProduct')->willReturn($product);
            $this->productProvider->expects($this->never())->method('getBySku');
        }
        $this->productMapper->expects($this->once())->method('mapByProduct')->with($product)
            ->willReturn(['item_id' => 'catalog-sku']);

        $mapper = $this->createMapper($displayType, $useProductProvider);

        self::assertSame([
            'item_id' => 'catalog-sku',
            'item_sku' => 'sku-1',
            'item_name' => 'Storefront name',
            'order_item_id' => 14,
            'quantity' => 2.0,
            'price_excl_tax' => 20.0,
            'price_incl_tax' => 24.0,
            'price' => 15.0,
            'discount' => 5.0,
        ], $mapper->mapByCartItem($item));
    }

    public static function productSourcesAndTaxModes(): array
    {
        return [
            'quote item' => [false, Config::DISPLAY_TYPE_EXCLUDING_TAX],
            'product provider' => [true, Config::DISPLAY_TYPE_EXCLUDING_TAX],
            'both tax prices displayed' => [false, Config::DISPLAY_TYPE_BOTH],
        ];
    }

    public function testFallsBackToCartItemDataWhenProductIsMissing(): void
    {
        $this->productProvider->method('getBySku')->with('sku-1')
            ->willThrowException(new NoSuchEntityException());
        $this->productMapper->expects($this->never())->method('mapByProduct');

        $item = $this->createMapper(Config::DISPLAY_TYPE_INCLUDING_TAX, true)
            ->mapByCartItem($this->createItem(0.0));

        self::assertArrayNotHasKey('item_id', $item);
        self::assertSame('sku-1', $item['item_sku']);
        self::assertSame('Storefront name', $item['item_name']);
        self::assertSame(24.0, $item['price']);
    }

    public function testPriceIncludingTaxIsUnitPriceAfterDiscount(): void
    {
        $item = $this->createItem(10.0);
        $item->method('getProduct')->willReturn($this->createMock(Product::class));
        $data = $this->createMapper(Config::DISPLAY_TYPE_INCLUDING_TAX)->mapByCartItem($item);

        self::assertSame(5.0, $data['discount']);
        self::assertSame(19.0, $data['price']);
    }

    public function testPriceExcludesTaxWhenTaxModeIsExcludingTax(): void
    {
        $item = $this->createItem(10.0);
        $item->method('getProduct')->willReturn($this->createMock(Product::class));
        $data = $this->createMapper(Config::DISPLAY_TYPE_INCLUDING_TAX, false, ItemPriceTaxMode::EXCLUDING_TAX)
            ->mapByCartItem($item);

        self::assertSame(5.0, $data['discount']);
        self::assertSame(15.0, $data['price']);
    }

    public function testDiscountPerUnitIsRounded(): void
    {
        $item = $this->createItem(10.0);
        $item->setData('qty', 3.0);
        $item->method('getProduct')->willReturn($this->createMock(Product::class));
        $data = $this->createMapper(Config::DISPLAY_TYPE_EXCLUDING_TAX)->mapByCartItem($item);

        self::assertSame(3.33, $data['discount']);
        self::assertSame(10.0, $data['price']);
    }

    public function testZeroQuantityDoesNotDivideByZero(): void
    {
        $item = $this->createItem(10.0);
        $item->setData('qty', 0.0);
        $item->method('getProduct')->willReturn($this->createMock(Product::class));
        $data = $this->createMapper(Config::DISPLAY_TYPE_EXCLUDING_TAX)->mapByCartItem($item);

        self::assertSame(0.0, $data['price_excl_tax']);
        self::assertSame(0.0, $data['price_incl_tax']);
        self::assertSame(0.0, $data['price']);
        self::assertSame(0.0, $data['discount']);
    }

    /**
     * @dataProvider provideConfigurableItemIdModes
     */
    public function testAddsVariantOfConfigurableCartItemBeforeDataLayerMapping(bool $useParent, string $itemId): void
    {
        $product = $this->createMock(Product::class);
        $product->method('getData')->with('sku')->willReturn('shirt');
        $item = $this->createItem(0.0, 'configurable');
        $item->setData('sku', 'shirt-blue');
        $item->method('getProduct')->willReturn($product);
        $this->productMapper->method('mapByProduct')->willReturn(['item_id' => 'shirt-blue']);

        $data = $this->createMapper(
            Config::DISPLAY_TYPE_EXCLUDING_TAX,
            false,
            ItemPriceTaxMode::DISPLAY,
            $useParent,
            ['gtm_item_id' => 'item_id']
        )->mapByCartItem($item);

        self::assertSame($itemId, $data['item_id']);
        self::assertSame($itemId, $data['gtm_item_id']);
        self::assertSame('shirt-blue', $data['item_variant']);
        self::assertSame('shirt-blue', $data['item_sku']);
    }

    public static function provideConfigurableItemIdModes(): array
    {
        return [
            'variant mode' => [false, 'shirt-blue'],
            'parent mode' => [true, 'shirt'],
        ];
    }

    public function testDoesNotAddVariantToSimpleCartItem(): void
    {
        $item = $this->createItem(0.0);
        $item->method('getProduct')->willReturn($this->createMock(Product::class));
        $this->productMapper->method('mapByProduct')->willReturn(['item_id' => 'sku-1']);

        $data = $this->createMapper(Config::DISPLAY_TYPE_EXCLUDING_TAX, false, ItemPriceTaxMode::DISPLAY, true)
            ->mapByCartItem($item);

        self::assertSame('sku-1', $data['item_id']);
        self::assertArrayNotHasKey('item_variant', $data);
    }

    private function createItem(float $discount, string $productType = 'simple'): Item&MockObject
    {
        $item = $this->getMockBuilder(Item::class)->disableOriginalConstructor()
            ->onlyMethods(['getProduct', 'getProductType'])->getMock();
        $item->method('getProductType')->willReturn($productType);
        $item->setData([
            'sku' => 'sku-1',
            'name' => 'Storefront name',
            'item_id' => 14,
            'store_id' => 3,
            'qty' => 2.0,
            'row_total' => 40.0,
            'row_total_incl_tax' => 48.0,
            'discount_amount' => $discount,
        ]);

        return $item;
    }

    private function createMapper(
        int $displayType,
        bool $useProductProvider = false,
        string $taxMode = ItemPriceTaxMode::DISPLAY,
        bool $useParent = false,
        array $dataLayerMapping = []
    ): CartItemDataMapper {
        $gtmConfig = $this->createMock(GtmConfig::class);
        $gtmConfig->method('useParentSkuForConfigurableItemId')->willReturn($useParent);

        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnMap([
            [Config::CONFIG_XML_PATH_PRICE_DISPLAY_TYPE, ScopeInterface::SCOPE_STORE, 3, $displayType],
            [ItemPriceResolver::XML_PATH_ITEM_PRICE_TAX_MODE, ScopeInterface::SCOPE_STORE, 3, $taxMode],
        ]);

        return new CartItemDataMapper(
            $this->productMapper,
            $this->productProvider,
            new PriceFormatter(),
            new ItemPriceResolver($scopeConfig),
            new ConfigurableItemVariant($gtmConfig),
            $useProductProvider,
            $dataLayerMapping
        );
    }
}
