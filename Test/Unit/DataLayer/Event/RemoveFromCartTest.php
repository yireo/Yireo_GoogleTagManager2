<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Event;

use Magento\Catalog\Model\Product;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Quote\Model\Quote\Item;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\Config;
use Yireo\GoogleTagManager2\Config\Source\ItemPriceTaxMode;
use Yireo\GoogleTagManager2\DataLayer\Event\RemoveFromCart;
use Yireo\GoogleTagManager2\DataLayer\Mapper\CartItemDataMapper;
use Yireo\GoogleTagManager2\DataLayer\Mapper\ProductDataMapper;
use Yireo\GoogleTagManager2\DataLayer\Tag\CurrencyCode;
use Yireo\GoogleTagManager2\Util\ConfigurableItemVariant;
use Yireo\GoogleTagManager2\Util\ItemPriceResolver;
use Yireo\GoogleTagManager2\Util\PriceFormatter;
use Yireo\GoogleTagManager2\Util\ProductProvider;

final class RemoveFromCartTest extends TestCase
{
    /** @dataProvider taxModes */
    public function testRemovedQuantityIsValuedAtTheConfiguredUnitPrice(
        string $mode,
        float $unitPrice,
        float $value
    ): void {
        $cartItem = $this->getMockBuilder(Item::class)->disableOriginalConstructor()
            ->onlyMethods(['getProduct', 'getProductType'])->getMock();
        $cartItem->method('getProduct')->willReturn($this->createStub(Product::class));
        $cartItem->method('getProductType')->willReturn('simple');
        $cartItem->setData(['store_id' => 3, 'qty' => 2, 'row_total' => 200.0, 'row_total_incl_tax' => 242.0]);

        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnMap([
            [ItemPriceResolver::XML_PATH_ITEM_PRICE_TAX_MODE, ScopeInterface::SCOPE_STORE, 3, $mode],
        ]);
        $formatter = new PriceFormatter();
        $mapper = new CartItemDataMapper(
            $this->createStub(ProductDataMapper::class),
            $this->createStub(ProductProvider::class),
            $formatter,
            new ItemPriceResolver($scopeConfig),
            new ConfigurableItemVariant($this->createStub(Config::class))
        );
        $event = new RemoveFromCart($mapper, $this->createStub(CurrencyCode::class), $formatter);
        $ecommerce = $event->setCartItem($cartItem)->get()['ecommerce'];

        self::assertSame($unitPrice, $ecommerce['items'][0]['price']);
        self::assertSame(2.0, $ecommerce['items'][0]['quantity']);
        self::assertSame($value, $ecommerce['value']);
    }

    public static function taxModes(): array
    {
        return [
            'including tax' => [ItemPriceTaxMode::INCLUDING_TAX, 121.0, 242.0],
            'excluding tax' => [ItemPriceTaxMode::EXCLUDING_TAX, 100.0, 200.0],
        ];
    }

    public function testReturnsMappedItemAndItsTotalValue(): void
    {
        $cartItem = $this->createMock(Item::class);
        $mappedItem = ['item_id' => 'SKU-42', 'price' => 8.75, 'quantity' => 4];
        $mapper = $this->createMock(CartItemDataMapper::class);
        $mapper->expects($this->once())->method('mapByCartItem')->with($this->identicalTo($cartItem))
            ->willReturn($mappedItem);
        $currencyCode = $this->createMock(CurrencyCode::class);
        $currencyCode->method('get')->willReturn('USD');

        $event = new RemoveFromCart($mapper, $currencyCode, new PriceFormatter());
        $this->assertSame($event, $event->setCartItem($cartItem));

        $this->assertSame([
            'event' => 'remove_from_cart',
            'ecommerce' => [
                'currency' => 'USD',
                'value' => 35.0,
                'items' => [$mappedItem],
            ],
        ], $event->get());
    }
}
