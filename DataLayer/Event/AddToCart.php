<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\DataLayer\Event;

use Magento\Catalog\Model\Product;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\Quote\Item as CartItem;
use Yireo\GoogleTagManager2\Api\Data\EventInterface;
use Yireo\GoogleTagManager2\DataLayer\Mapper\ProductDataMapper;
use Yireo\GoogleTagManager2\DataLayer\Tag\CurrencyCode;
use Yireo\GoogleTagManager2\Util\ConfigurableItemVariant;
use Yireo\GoogleTagManager2\Util\ItemPriceResolver;
use Yireo\GoogleTagManager2\Util\PriceFormatter;

class AddToCart implements EventInterface
{
    private ProductDataMapper $productDataMapper;
    private CurrencyCode $currencyCode;
    private PriceFormatter $priceFormatter;
    private ItemPriceResolver $itemPriceResolver;
    private ConfigurableItemVariant $configurableItemVariant;
    private ?Product $product = null;
    private ?CartItem $cartItem = null;
    /** @var int|float */
    private $qty = 1;

    /**
     * @param ProductDataMapper $productDataMapper
     * @param CurrencyCode $currencyCode
     * @param PriceFormatter $priceFormatter
     * @param ItemPriceResolver $itemPriceResolver
     * @param ConfigurableItemVariant $configurableItemVariant
     */
    public function __construct(
        ProductDataMapper $productDataMapper,
        CurrencyCode $currencyCode,
        PriceFormatter $priceFormatter,
        ItemPriceResolver $itemPriceResolver,
        ConfigurableItemVariant $configurableItemVariant
    ) {
        $this->productDataMapper = $productDataMapper;
        $this->currencyCode = $currencyCode;
        $this->priceFormatter = $priceFormatter;
        $this->itemPriceResolver = $itemPriceResolver;
        $this->configurableItemVariant = $configurableItemVariant;
    }

    /**
     * @return string[]
     * @throws LocalizedException
     * @throws NoSuchEntityException
     */
    public function get(): array
    {
        $qty = is_finite((float)$this->qty) && $this->qty > 0 ? $this->qty : 1;

        $itemData = $this->productDataMapper->mapByProduct($this->product);
        $itemData = $this->configurableItemVariant->applyByProduct($this->product, $itemData);
        $itemData['quantity'] = $qty;

        $cartItemPrice = $this->getCartItemPrice();
        if ($cartItemPrice !== null) {
            $itemData['price'] = $cartItemPrice;
        }

        $value = $itemData['price'] * $qty;

        return [
            'event' => 'add_to_cart',
            'ecommerce' => [
                'currency' => $this->currencyCode->get(),
                'value' => $this->priceFormatter->format((float)$value),
                'items' => [$itemData]
            ]
        ];
    }

    /**
     * @param Product $product
     * @return AddToCart
     */
    public function setProduct(Product $product): AddToCart
    {
        $this->product = $product;
        return $this;
    }

    public function setCartItem(?CartItem $cartItem): AddToCart
    {
        $this->cartItem = $cartItem;
        return $this;
    }

    public function setQty(int $qty): AddToCart
    {
        $this->qty = $qty;
        return $this;
    }

    public function setFractionalQty(float $qty): AddToCart
    {
        $this->qty = $qty;
        return $this;
    }

    private function getCartItemPrice(): ?float
    {
        if ($this->cartItem === null) {
            return null;
        }

        $cartItemQty = (float)$this->cartItem->getQty();
        if ($cartItemQty <= 0) {
            return null;
        }

        $rowTotal = $this->itemPriceResolver->includesTax($this->cartItem->getStoreId())
            ? $this->cartItem->getRowTotalInclTax()
            : $this->cartItem->getRowTotal();

        if ($rowTotal === null) {
            return null;
        }

        return $this->priceFormatter->format((float)$rowTotal / $cartItemQty);
    }
}
