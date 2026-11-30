<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Config\Source;

use Magento\Framework\Phrase;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\Source\ViewCartOccurancesOptions;

final class ViewCartOccurancesOptionsTest extends TestCase
{
    public function testListsCartPageOnlyAndEverywhereOptions(): void
    {
        $options = (new ViewCartOccurancesOptions())->toOptionArray();

        $this->assertSame(['cart_page', 'everywhere'], array_column($options, 'value'));
        $this->assertSame(
            ['Cart-page only', 'Everywhere (including minicart)'],
            array_map(static fn (Phrase $label): string => $label->getText(), array_column($options, 'label'))
        );
    }
}
