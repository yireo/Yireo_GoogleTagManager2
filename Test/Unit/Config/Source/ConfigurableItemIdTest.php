<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Config\Source;

use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\Source\ConfigurableItemId;

final class ConfigurableItemIdTest extends TestCase
{
    public function testListsVariantFirstAndParentSecond(): void
    {
        $options = (new ConfigurableItemId())->toOptionArray();

        $this->assertSame(['variant', 'parent'], array_column($options, 'value'));
        $this->assertCount(2, array_filter(array_column($options, 'label')));
    }
}
