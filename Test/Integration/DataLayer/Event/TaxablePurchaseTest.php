<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\DataLayer\Event;

use Magento\Catalog\Test\Fixture\Product;
use Magento\Checkout\Test\Fixture\PlaceOrder;
use Magento\Checkout\Test\Fixture\SetBillingAddress;
use Magento\Checkout\Test\Fixture\SetPaymentMethod;
use Magento\Customer\Test\Fixture\Customer;
use Magento\Quote\Test\Fixture\AddProductToCart;
use Magento\Quote\Test\Fixture\CustomerCart;
use Magento\Store\Model\ScopeInterface;
use Magento\Tax\Test\Fixture\ProductTaxClass;
use Magento\Tax\Test\Fixture\TaxRate;
use Magento\Tax\Test\Fixture\TaxRule;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Event\Purchase;

#[AppArea('frontend')]
#[DbIsolation(true)]
#[Config('tax/calculation/price_includes_tax', '0', ScopeInterface::SCOPE_STORE)]
#[Config('tax/calculation/based_on', 'billing', ScopeInterface::SCOPE_STORE)]
#[Config('payment/checkmo/active', '1', ScopeInterface::SCOPE_STORE)]
#[DataFixture(ProductTaxClass::class, as: 'productTaxClass')]
#[DataFixture(TaxRate::class, ['tax_country_id' => 'US', 'rate' => 21], 'rate')]
#[DataFixture(TaxRule::class, [
    'customer_tax_class_ids' => [3],
    'product_tax_class_ids' => ['$productTaxClass.id$'],
    'tax_rate_ids' => ['$rate.id$'],
])]
#[DataFixture(Product::class, [
    'type_id' => 'virtual',
    'price' => 100,
    'custom_attributes' => ['tax_class_id' => '$productTaxClass.id$'],
], 'product')]
#[DataFixture(Customer::class, as: 'customer')]
#[DataFixture(CustomerCart::class, ['customer_id' => '$customer.id$'], 'cart')]
#[DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 2])]
#[DataFixture(SetBillingAddress::class, ['cart_id' => '$cart.id$'])]
#[DataFixture(SetPaymentMethod::class, ['cart_id' => '$cart.id$', 'method' => 'checkmo'])]
#[DataFixture(PlaceOrder::class, ['cart_id' => '$cart.id$'], 'order')]
class TaxablePurchaseTest extends TestCase
{
    #[Config('googletagmanager2/settings/item_price_tax_mode', 'incl', ScopeInterface::SCOPE_STORE)]
    public function testTaxInclusiveItemPriceDoesNotAddTaxToPurchaseValue(): void
    {
        $this->assertPurchaseTotals(121.0);
    }

    #[Config('googletagmanager2/settings/item_price_tax_mode', 'excl', ScopeInterface::SCOPE_STORE)]
    public function testTaxExclusiveItemPriceDoesNotRemovePurchaseTax(): void
    {
        $this->assertPurchaseTotals(100.0);
    }

    private function assertPurchaseTotals(float $expectedItemPrice): void
    {
        $order = DataFixtureStorageManager::getStorage()->get('order');
        self::assertSame(200.0, (float)$order->getSubtotal());
        self::assertSame(42.0, (float)$order->getTaxAmount());
        self::assertSame(242.0, (float)$order->getGrandTotal());

        $purchase = Bootstrap::getObjectManager()->create(Purchase::class)->setOrder($order)->get();
        self::assertSame('purchase', $purchase['event']);
        $ecommerce = $purchase['ecommerce'];
        self::assertSame(200.0, $ecommerce['value']);
        self::assertSame(42.0, $ecommerce['tax']);
        self::assertCount(1, $ecommerce['items']);
        self::assertSame(2.0, (float)$ecommerce['items'][0]['quantity']);
        self::assertSame($expectedItemPrice, $ecommerce['items'][0]['price']);
    }
}
