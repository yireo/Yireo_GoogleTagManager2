<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Config\Source;

use Magento\Framework\Phrase;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\Source\ProductListValue;

final class ProductListValueTest extends TestCase
{
    public function testListsProductFirstCategoryAndCurrentCategory(): void
    {
        $options = (new ProductListValue())->toOptionArray();

        $this->assertSame(['product_first_category', 'current_category'], array_column($options, 'value'));
        $this->assertSame(
            ['Product First Category', 'Current Category'],
            array_map(static fn (Phrase $label): string => $label->getText(), array_column($options, 'label'))
        );
    }
}
