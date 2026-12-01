<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class ConfigurableItemId implements OptionSourceInterface
{
    public const VARIANT = 'variant';
    public const PARENT = 'parent';

    public function toOptionArray(): array
    {
        return [
            [
                'value' => self::VARIANT,
                'label' => __('Variant SKU in cart events, parent SKU in purchase events'),
            ],
            [
                'value' => self::PARENT,
                'label' => __('Parent SKU in all events (recommended for GA4)'),
            ],
        ];
    }
}
