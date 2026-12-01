<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Util;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Tax\Model\Config as TaxConfig;
use Yireo\GoogleTagManager2\Config\Source\ItemPriceTaxMode;

class ItemPriceResolver
{
    public const XML_PATH_ITEM_PRICE_TAX_MODE = 'googletagmanager2/settings/item_price_tax_mode';

    private ScopeConfigInterface $scopeConfig;

    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    public function includesTax($storeId = null): bool
    {
        $mode = (string)$this->scopeConfig->getValue(
            self::XML_PATH_ITEM_PRICE_TAX_MODE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        if ($mode === ItemPriceTaxMode::EXCLUDING_TAX) {
            return false;
        }

        if ($mode === ItemPriceTaxMode::INCLUDING_TAX) {
            return true;
        }

        $displayType = (int)$this->scopeConfig->getValue(
            TaxConfig::CONFIG_XML_PATH_PRICE_DISPLAY_TYPE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return !in_array($displayType, [TaxConfig::DISPLAY_TYPE_EXCLUDING_TAX, TaxConfig::DISPLAY_TYPE_BOTH], true);
    }
}
