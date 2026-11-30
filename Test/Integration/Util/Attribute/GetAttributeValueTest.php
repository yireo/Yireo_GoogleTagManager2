<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\Util\Attribute;

use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\Api\AttributeValue;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\GetProduct;
use Yireo\GoogleTagManager2\Util\Attribute\GetAttributeValue;

/**
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class GetAttributeValueTest extends TestCase
{
    use GetProduct;

    /**
     * @magentoDataFixture Magento/Catalog/_files/product_simple.php
     */
    public function testStripsHtmlFromTextAttribute(): void
    {
        $product = $this->getProductBySku('simple');
        $product->setName('<strong>Simple</strong> <em>product</em>');

        $subject = Bootstrap::getObjectManager()->get(GetAttributeValue::class);
        self::assertSame('Simple product', $subject->getProductAttributeValue($product, 'name'));
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/dropdown_attribute.php
     * @magentoDataFixture Magento/Catalog/_files/product_simple.php
     */
    public function testSelectReturnsOptionLabel(): void
    {
        $attributeCode = 'dropdown_attribute';
        $product = $this->getProductBySku('simple');
        $product->setCustomAttribute($attributeCode, $this->getOptionId($attributeCode, 'Option 2'));

        $subject = Bootstrap::getObjectManager()->get(GetAttributeValue::class);
        self::assertSame('Option 2', $subject->getProductAttributeValue($product, $attributeCode));
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/multiselect_attribute.php
     * @magentoDataFixture Magento/Catalog/_files/product_simple.php
     */
    public function testMultiselectReturnsLabelsForListAndCommaSeparatedValues(): void
    {
        $attributeCode = 'multiselect_attribute';
        $ids = [$this->getOptionId($attributeCode, 'Option 3'), $this->getOptionId($attributeCode, 'Option 1')];
        $product = $this->getProductBySku('simple');
        $subject = Bootstrap::getObjectManager()->get(GetAttributeValue::class);

        foreach ([$ids, implode(',', $ids)] as $rawValue) {
            $product->setCustomAttribute($attributeCode, $rawValue);
            self::assertSame(['Option 1', 'Option 3'], $subject->getProductAttributeValue($product, $attributeCode));
        }
    }

    public function testResolvesCustomAttributeThenGetterThenRawData(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $subject = $objectManager->get(GetAttributeValue::class);
        $customAttribute = $objectManager->create(AttributeValue::class)
            ->setAttributeCode('name')
            ->setValue('<b>Custom name</b>');

        $product = $this->createMock(Product::class);
        $product->method('getCustomAttribute')->willReturnOnConsecutiveCalls($customAttribute, null, null);
        $product->expects(self::once())->method('getName')->willReturn('<em>Getter name</em>');
        $product->expects(self::once())->method('getData')->with('description')->willReturn('<p>Raw description</p>');

        self::assertSame('Custom name', $subject->getProductAttributeValue($product, 'name'));
        self::assertSame('Getter name', $subject->getProductAttributeValue($product, 'name'));
        self::assertSame('Raw description', $subject->getProductAttributeValue($product, 'description'));
    }

    private function getOptionId(string $attributeCode, string $label): string
    {
        $attribute = Bootstrap::getObjectManager()->get(EavConfig::class)
            ->getAttribute(Product::ENTITY, $attributeCode);
        $optionId = $attribute->getSource()->getOptionId($label);
        self::assertNotEmpty($optionId);

        return (string)$optionId;
    }
}
