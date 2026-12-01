<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\DataLayer\Mapper;

use Magento\Framework\App\ObjectManager;
use Magento\Quote\Model\Quote\Item as CartItem;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Mapper\CartItemDataMapper;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\GetCheckoutQuote;

/**
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class CartItemDataMapperTest extends TestCase
{
    use GetCheckoutQuote;

    /**
     * @magentoConfigFixture current_store tax/display/type 1
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testMapsRealCartItemWithoutDiscount(): void
    {
        $cartItem = $this->getCartItem();
        $data = $this->getMapper()->mapByCartItem($cartItem);

        $this->assertSame('simple', $data['item_sku']);
        $this->assertSame('simple', $data['item_id'] ?? null, json_encode($data));
        $this->assertSame(2.0, $data['quantity']);
        $this->assertEquals(10.0, $data['price_excl_tax']);
        $this->assertSame(10.0, $data['price']);
        $this->assertEquals(0.0, $data['discount']);
        $this->assertEquals($cartItem->getItemId(), $data['order_item_id']);
    }

    /**
     * @magentoConfigFixture current_store tax/display/type 1
     * @magentoDataFixture Magento/SalesRule/_files/cart_rule_10_percent_off_with_discount_on_shipping.php
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testCartRuleDiscountExcludingTax(): void
    {
        $cartItem = $this->getCartItem();
        self::assertSame(2.0, (float)$cartItem->getDiscountAmount(), 'Cart rule was not applied');
        $data = $this->getMapper()->mapByCartItem($cartItem);

        self::assertSame(1.0, $data['discount']);
        self::assertSame(9.0, $data['price']);
    }

    /**
     * Bug 2: price is the unit price after discount in every tax display mode
     *
     * @magentoConfigFixture current_store tax/display/type 2
     * @magentoDataFixture Magento/SalesRule/_files/cart_rule_10_percent_off_with_discount_on_shipping.php
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testCartRuleDiscountIncludingTax(): void
    {
        $cartItem = $this->getCartItem();
        self::assertSame(2.0, (float)$cartItem->getDiscountAmount(), 'Cart rule was not applied');
        $data = $this->getMapper()->mapByCartItem($cartItem);

        self::assertSame(1.0, $data['discount']);
        self::assertSame(9.0, $data['price']);
    }

    /**
     * @magentoConfigFixture current_store tax/display/type 2
     * @magentoConfigFixture current_store googletagmanager2/settings/item_price_tax_mode excl
     * @magentoDataFixture Magento/SalesRule/_files/cart_rule_10_percent_off_with_discount_on_shipping.php
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testCartRuleDiscountExcludesTaxWhenTaxModeIsExcludingTax(): void
    {
        $cartItem = $this->getCartItem();
        $cartItem->setRowTotalInclTax(24.2);
        $data = $this->getMapper()->mapByCartItem($cartItem);

        self::assertSame(1.0, $data['discount']);
        self::assertSame(9.0, $data['price']);
    }

    /**
     * @magentoConfigFixture current_store tax/display/type 2
     * @magentoConfigFixture current_store googletagmanager2/settings/item_price_tax_mode display
     * @magentoDataFixture Magento/SalesRule/_files/cart_rule_10_percent_off_with_discount_on_shipping.php
     * @magentoDataFixture Magento/Checkout/_files/quote_with_address_saved.php
     */
    public function testCartRuleDiscountIncludesTaxWhenTaxModeFollowsDisplay(): void
    {
        $cartItem = $this->getCartItem();
        $cartItem->setRowTotalInclTax(24.2);
        $data = $this->getMapper()->mapByCartItem($cartItem);

        self::assertSame(1.0, $data['discount']);
        self::assertSame(11.1, $data['price']);
    }

    private function getCartItem(): CartItem
    {
        $quote = $this->getCheckoutQuote();
        $quote->setTotalsCollectedFlag(false)->collectTotals();
        $items = $quote->getAllVisibleItems();
        self::assertCount(1, $items);
        $item = reset($items);
        self::assertSame(20.0, (float)$item->getRowTotal(), 'Cart item totals were not collected');

        return $item;
    }

    private function getMapper(): CartItemDataMapper
    {
        return ObjectManager::getInstance()->create(CartItemDataMapper::class);
    }
}
