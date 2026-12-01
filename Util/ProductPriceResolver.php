<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Util;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Pricing\Price\FinalPrice;
use Magento\Tax\Api\TaxCalculationInterface;
use Magento\Tax\Pricing\Adjustment as TaxAdjustment;

class ProductPriceResolver
{
    private ItemPriceResolver $itemPriceResolver;
    private TaxCalculationInterface $taxCalculation;

    public function __construct(
        ItemPriceResolver $itemPriceResolver,
        TaxCalculationInterface $taxCalculation
    ) {
        $this->itemPriceResolver = $itemPriceResolver;
        $this->taxCalculation = $taxCalculation;
    }

    public function getFinalPrice(ProductInterface $product): float
    {
        /** @var Product $product */
        $amount = $product->getPriceInfo()->getPrice(FinalPrice::PRICE_CODE)->getAmount();
        $price = (float)$amount->getBaseAmount();
        if (!$this->itemPriceResolver->includesTax()) {
            return $price;
        }

        if ($amount->hasAdjustment(TaxAdjustment::ADJUSTMENT_CODE)) {
            return $price + (float)$amount->getAdjustmentAmount(TaxAdjustment::ADJUSTMENT_CODE);
        }

        $taxRate = (float)$this->taxCalculation->getCalculatedRate((int)$product->getTaxClassId());

        return $price * (1 + $taxRate / 100);
    }
}
