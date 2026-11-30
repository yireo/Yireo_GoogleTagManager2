<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\Config\Source;

use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\Source\CategoryAttributes;

class CategoryAttributesTest extends TestCase
{
    public function testReturnsCategoryNameAttributeAsOption(): void
    {
        $options = Bootstrap::getObjectManager()->create(CategoryAttributes::class)->toOptionArray();

        self::assertSame(['value' => '', 'label' => ''], $options[0]);
        self::assertContains(['value' => 'name', 'label' => 'name: Name'], $options);
    }
}
