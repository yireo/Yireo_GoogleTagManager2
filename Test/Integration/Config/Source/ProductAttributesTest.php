<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\Config\Source;

use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\Source\ProductAttributes;

/**
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class ProductAttributesTest extends TestCase
{
    /**
     * @magentoDataFixture Magento/Catalog/_files/dropdown_attribute.php
     * @magentoDataFixture Magento/Catalog/_files/multiselect_attribute.php
     */
    public function testReturnsVisibleProductAttributesWithoutRequiredFields(): void
    {
        $options = Bootstrap::getObjectManager()->create(ProductAttributes::class)->toOptionArray();
        self::assertSame(['value' => '', 'label' => ''], $options[0]);

        $optionsByCode = array_column($options, null, 'value');
        self::assertArrayHasKey('dropdown_attribute', $optionsByCode);
        self::assertSame(
            ['value' => 'dropdown_attribute', 'label' => 'dropdown_attribute: Drop-Down Attribute', 'disabled' => true],
            $optionsByCode['dropdown_attribute']
        );
        self::assertArrayNotHasKey('multiselect_attribute', $optionsByCode);
        self::assertArrayNotHasKey('sku', $optionsByCode);
        self::assertArrayNotHasKey('name', $optionsByCode);
        self::assertArrayNotHasKey('required_options', $optionsByCode);
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/dropdown_attribute.php
     * @magentoDataFixture Magento/Catalog/_files/multiselect_attribute.php
     */
    public function testIncludesAttributesNotVisibleOnFrontWhenDisabledViaDi(): void
    {
        $optionsByCode = $this->getOptionsByCode(['onlyIncludeVisibleOnFront' => false]);

        self::assertArrayHasKey('dropdown_attribute', $optionsByCode);
        self::assertArrayHasKey('multiselect_attribute', $optionsByCode);
        self::assertArrayNotHasKey('required_options', $optionsByCode);
        $this->assertRequiredAttributesAreExcluded($optionsByCode);
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/multiselect_attribute.php
     */
    public function testIncludesAllAttributesWhenBothFiltersAreDisabledViaDi(): void
    {
        $optionsByCode = $this->getOptionsByCode([
            'onlyIncludeVisible' => false,
            'onlyIncludeVisibleOnFront' => false,
        ]);

        self::assertArrayHasKey('multiselect_attribute', $optionsByCode);
        self::assertArrayHasKey('required_options', $optionsByCode);
        $this->assertRequiredAttributesAreExcluded($optionsByCode);
    }

    private function getOptionsByCode(array $arguments): array
    {
        $productAttributes = Bootstrap::getObjectManager()->create(ProductAttributes::class, $arguments);
        return array_column($productAttributes->toOptionArray(), null, 'value');
    }

    private function assertRequiredAttributesAreExcluded(array $optionsByCode): void
    {
        foreach (ProductAttributes::REQUIRED_ATTRIBUTES as $requiredAttribute) {
            self::assertArrayNotHasKey($requiredAttribute, $optionsByCode);
        }
    }
}
