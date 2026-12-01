<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Mapper;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Api\Data\OrderItemInterface;
use Magento\Sales\Model\Order\Item;
use Magento\Store\Model\ScopeInterface;
use Magento\Tax\Model\Config;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Mapper\OrderItemDataMapper;
use Yireo\GoogleTagManager2\DataLayer\Mapper\ProductDataMapper;
use Yireo\GoogleTagManager2\Config\Source\ItemPriceTaxMode;
use Yireo\GoogleTagManager2\Util\ItemPriceResolver;
use Yireo\GoogleTagManager2\Util\PriceFormatter;

final class OrderItemDataMapperTest extends TestCase
{
    private ProductRepositoryInterface&MockObject $repository;
    private ProductDataMapper&MockObject $productMapper;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(ProductRepositoryInterface::class);
        $this->productMapper = $this->createMock(ProductDataMapper::class);
    }

    public function testMapsConfigurableSkuAndVariantAndRemovesAvailability(): void
    {
        $configurable = $this->createMock(Product::class);
        $configurable->method('getSku')->willReturn('shirt');
        $item = $this->createMock(Item::class);
        $item->method('getProduct')->willReturn($configurable);
        $item->method('getProductType')->willReturn(Configurable::TYPE_CODE);
        $item->method('getSku')->willReturn('shirt-blue');
        $item->method('getName')->willReturn('Ordered shirt');
        $item->method('getStoreId')->willReturn(3);
        $item->method('getPrice')->willReturn(20.0);
        $item->method('getQtyOrdered')->willReturn(2.0);
        $product = $this->createMock(ProductInterface::class);
        $this->repository->expects($this->once())->method('get')->with('shirt-blue')->willReturn($product);
        $this->productMapper->expects($this->once())->method('mapByProduct')->with($product)->willReturn([
            'item_id' => 'shirt-blue',
            'item_name' => 'Catalog shirt',
            'details' => ['availability' => 'out of stock', 'color' => 'Blue'],
        ]);

        $data = $this->createMapper(Config::DISPLAY_TYPE_EXCLUDING_TAX)->mapByOrderItem($item);

        self::assertSame('shirt', $data['item_id']);
        self::assertSame('shirt-blue', $data['item_variant']);
        self::assertSame('Ordered shirt', $data['item_name']);
        self::assertSame(['color' => 'Blue'], $data['details']);
        self::assertSame(2.0, $data['quantity']);
    }

    public function testFallsBackToOrderItemDataWhenProductIsMissing(): void
    {
        $this->repository->expects($this->once())->method('get')->with('sku-1')
            ->willThrowException(new NoSuchEntityException());
        $this->productMapper->expects($this->never())->method('mapByProduct');

        $mapper = $this->createMapper(Config::DISPLAY_TYPE_INCLUDING_TAX);

        self::assertSame([
            'item_id' => 'sku-1',
            'item_name' => 'Ordered item',
            'discount' => 0.0,
            'quantity' => 2.0,
            'price' => 36.0,
        ], $mapper->mapByOrderItem($this->createItem()));
    }

    /** @dataProvider displayModes */
    public function testPriceAndDiscountArePerUnitAfterDiscount(int $displayType, float $expectedPrice): void
    {
        $item = $this->createItem(10.0);
        $this->repository->method('get')->willReturn($this->createMock(ProductInterface::class));
        $data = $this->createMapper($displayType)->mapByOrderItem($item);

        self::assertSame($expectedPrice, $data['price']);
        self::assertSame(5.0, $data['discount']);
    }

    public static function displayModes(): array
    {
        return [
            'excluding tax' => [Config::DISPLAY_TYPE_EXCLUDING_TAX, 25.0],
            'including tax' => [Config::DISPLAY_TYPE_INCLUDING_TAX, 31.0],
            'both' => [Config::DISPLAY_TYPE_BOTH, 25.0],
        ];
    }

    /** @dataProvider excludingTaxModes */
    public function testPriceExcludesTaxWhenTaxModeIsExcludingTax(bool $useBaseCurrency, float $expectedPrice): void
    {
        $this->repository->method('get')->willReturn($this->createMock(ProductInterface::class));
        $data = $this->createMapper(
            Config::DISPLAY_TYPE_INCLUDING_TAX,
            $useBaseCurrency,
            ItemPriceTaxMode::EXCLUDING_TAX
        )->mapByOrderItem($this->createItem(6.0));

        self::assertSame($expectedPrice, $data['price']);
    }

    public static function excludingTaxModes(): array
    {
        return [
            'order currency' => [false, 27.0],
            'base currency' => [true, 18.0],
        ];
    }

    /** @dataProvider baseCurrencyDisplayModes */
    public function testPriceIsInBaseCurrencyWhenConfigured(int $displayType, float $expectedPrice): void
    {
        $this->repository->method('get')->willReturn($this->createMock(ProductInterface::class));
        $data = $this->createMapper($displayType, true)->mapByOrderItem($this->createItem());

        self::assertSame($expectedPrice, $data['price']);
    }

    public static function baseCurrencyDisplayModes(): array
    {
        return [
            'excluding tax' => [Config::DISPLAY_TYPE_EXCLUDING_TAX, 20.0],
            'including tax' => [Config::DISPLAY_TYPE_INCLUDING_TAX, 24.0],
        ];
    }

    private function createItem(float $discount = 0.0): OrderItemInterface&MockObject
    {
        $item = $this->createMock(OrderItemInterface::class);
        $item->method('getSku')->willReturn('sku-1');
        $item->method('getName')->willReturn('Ordered item');
        $item->method('getProductType')->willReturn('simple');
        $item->method('getStoreId')->willReturn(3);
        $item->method('getQtyOrdered')->willReturn(2.0);
        $item->method('getPrice')->willReturn(30.0);
        $item->method('getPriceInclTax')->willReturn(36.0);
        $item->method('getRowTotal')->willReturn(60.0);
        $item->method('getRowTotalInclTax')->willReturn(72.0);
        $item->method('getBasePrice')->willReturn(20.0);
        $item->method('getBasePriceInclTax')->willReturn(24.0);
        $item->method('getBaseRowTotal')->willReturn(40.0);
        $item->method('getBaseRowTotalInclTax')->willReturn(48.0);
        $item->method('getDiscountAmount')->willReturn($discount);
        $item->method('getBaseDiscountAmount')->willReturn($discount * 2 / 3);

        return $item;
    }

    private function createMapper(
        int $displayType,
        bool $useBaseCurrency = false,
        string $taxMode = ItemPriceTaxMode::DISPLAY
    ): OrderItemDataMapper {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(static fn (string $path) => match ($path) {
            Config::CONFIG_XML_PATH_PRICE_DISPLAY_TYPE => $displayType,
            ItemPriceResolver::XML_PATH_ITEM_PRICE_TAX_MODE => $taxMode,
            'googletagmanager2/settings/use_base_currency' => $useBaseCurrency,
            default => null,
        });
        $scopeConfig->method('isSetFlag')->willReturnCallback(
            static fn (string $path): bool => $path === 'googletagmanager2/settings/use_base_currency' && $useBaseCurrency
        );

        return new OrderItemDataMapper(
            $this->productMapper,
            $this->repository,
            new PriceFormatter(),
            $scopeConfig,
            new ItemPriceResolver($scopeConfig)
        );
    }
}
