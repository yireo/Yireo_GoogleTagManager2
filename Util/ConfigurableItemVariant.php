<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Util;

use Magento\Catalog\Model\Product;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;
use Magento\Quote\Model\Quote\Item as CartItem;
use Yireo\GoogleTagManager2\Config\Config;

class ConfigurableItemVariant
{
    private Config $config;

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    public function applyByProduct(Product $product, array $itemData): array
    {
        if ($product->getTypeId() !== Configurable::TYPE_CODE || !$product->getCustomOption('simple_product')) {
            return $itemData;
        }

        return $this->apply($itemData, (string)$product->getData('sku'), (string)$product->getSku());
    }

    public function applyByCartItem(CartItem $cartItem, array $itemData): array
    {
        if ($cartItem->getProductType() !== Configurable::TYPE_CODE) {
            return $itemData;
        }

        $product = $cartItem->getProduct();
        if (!$product instanceof Product) {
            return $itemData;
        }

        return $this->apply($itemData, (string)$product->getData('sku'), (string)$cartItem->getSku());
    }

    private function apply(array $itemData, string $parentSku, string $variantSku): array
    {
        if ($variantSku === '' || $parentSku === '') {
            return $itemData;
        }

        $itemData['item_variant'] = $variantSku;
        if ($this->config->useParentSkuForConfigurableItemId()) {
            $itemData['item_id'] = $parentSku;
        }

        return $itemData;
    }
}
