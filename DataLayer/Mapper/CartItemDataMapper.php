<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\DataLayer\Mapper;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\Quote\Item as CartItem;
use Yireo\GoogleTagManager2\Api\Data\CartItemTagInterface;
use Yireo\GoogleTagManager2\Api\Data\TagInterface;
use Yireo\GoogleTagManager2\Util\ConfigurableItemVariant;
use Yireo\GoogleTagManager2\Util\ItemPriceResolver;
use Yireo\GoogleTagManager2\Util\PriceFormatter;
use Yireo\GoogleTagManager2\Util\ProductProvider;

class CartItemDataMapper
{
    private ProductDataMapper $productDataMapper;
    private ProductProvider $productProvider;
    private PriceFormatter $priceFormatter;
    private ItemPriceResolver $itemPriceResolver;
    private ConfigurableItemVariant $configurableItemVariant;
    private bool $useProductProvider = false;
    private array $dataLayerMapping;


    /**
     * @param ProductDataMapper $productDataMapper
     * @param ProductProvider $productProvider
     * @param PriceFormatter $priceFormatter
     * @param ItemPriceResolver $itemPriceResolver
     * @param ConfigurableItemVariant $configurableItemVariant
     * @param bool $useProductProvider
     * @param array $dataLayerMapping
     */
    public function __construct(
        ProductDataMapper $productDataMapper,
        ProductProvider $productProvider,
        PriceFormatter $priceFormatter,
        ItemPriceResolver $itemPriceResolver,
        ConfigurableItemVariant $configurableItemVariant,
        bool $useProductProvider = false,
        array $dataLayerMapping = []
    ) {
        $this->productDataMapper = $productDataMapper;
        $this->productProvider = $productProvider;
        $this->priceFormatter = $priceFormatter;
        $this->itemPriceResolver = $itemPriceResolver;
        $this->configurableItemVariant = $configurableItemVariant;
        $this->useProductProvider = $useProductProvider;
        $this->dataLayerMapping = $dataLayerMapping;
    }

    /**
     * @param CartItem $cartItem
     * @return array
     * @throws LocalizedException
     */
    public function mapByCartItem(CartItem $cartItem): array
    {
        try {
            if ($this->useProductProvider) {
                $product = $this->productProvider->getBySku($cartItem->getSku());
            } else {
                $product = $cartItem->getProduct();
            }

            $cartItemData = $this->productDataMapper->mapByProduct($product);
        } catch (NoSuchEntityException $e) {
            $cartItemData = [];
        }

        $cartItemData = array_merge($cartItemData, [
            'item_sku' => $cartItem->getSku(),
            'item_name' => $cartItem->getName(),
            'order_item_id' => $cartItem->getItemId(),
            'quantity' => (float) $cartItem->getQty(),
            'price_excl_tax' => $this->getUnitAmount($cartItem, (float)$cartItem->getRowTotal()),
            'price_incl_tax' => $this->getUnitAmount($cartItem, (float)$cartItem->getRowTotalInclTax()),
            'price' => $this->getPrice($cartItem),
            'discount' => $this->getPriceDiscount($cartItem)
        ]);

        $cartItemData = $this->configurableItemVariant->applyByCartItem($cartItem, $cartItemData);
        $cartItemData = $this->parseDataLayerMapping($cartItem, $cartItemData);
        return $cartItemData;
    }

    /**
     * @param CartItem $cartItem
     * @return float
     */
    private function getPrice(CartItem $cartItem): float
    {
        $rowTotal = $this->itemPriceResolver->includesTax($cartItem->getStoreId())
            ? $cartItem->getRowTotalInclTax()
            : $cartItem->getRowTotal();

        return $this->priceFormatter->format(
            $this->getUnitAmount($cartItem, (float)$rowTotal - (float)$cartItem->getDiscountAmount())
        );
    }

    private function getPriceDiscount(CartItem $cartItem): float
    {
        return $this->priceFormatter->format($this->getUnitAmount($cartItem, (float)$cartItem->getDiscountAmount()));
    }

    private function getUnitAmount(CartItem $cartItem, float $rowAmount): float
    {
        $qty = (float)$cartItem->getQty();
        if ($qty <= 0) {
            return 0.0;
        }

        return $rowAmount / $qty;
    }

    /**
     * @param CartItem $cartItem
     * @param array    $data
     *
     * @return array
     */
    private function parseDataLayerMapping(CartItem $cartItem, array $data): array
    {
        if (empty($this->dataLayerMapping)) {
            return $data;
        }

        foreach ($this->dataLayerMapping as $tagName => $tagValue) {
            if (is_string($tagValue) && array_key_exists($tagValue, $data)) {
                $data[$tagName] = $data[$tagValue];
                continue;
            }

            if ($tagValue instanceof CartItemTagInterface) {
                $tagValue->setCartItem($cartItem);
                $data[$tagName] = $tagValue->get();
                continue;
            }

            if ($tagValue instanceof TagInterface) {
                $data[$tagName] = $tagValue->get();
            }
        }

        return $data;
    }
}
