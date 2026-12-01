<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class ItemPriceTaxMode implements OptionSourceInterface
{
    public const DISPLAY = 'display';
    public const EXCLUDING_TAX = 'excl';
    public const INCLUDING_TAX = 'incl';

    public function toOptionArray(): array
    {
        return [
            [
                'value' => self::DISPLAY,
                'label' => __('Follow the tax display setting'),
            ],
            [
                'value' => self::EXCLUDING_TAX,
                'label' => __('Always excluding tax (recommended for GA4)'),
            ],
            [
                'value' => self::INCLUDING_TAX,
                'label' => __('Always including tax'),
            ],
        ];
    }
}
