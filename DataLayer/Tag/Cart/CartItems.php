<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\DataLayer\Tag\Cart;

use Magento\Checkout\Model\Cart as CartModel;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use Yireo\GoogleTagManager2\Api\Data\TagInterface;
use Yireo\GoogleTagManager2\DataLayer\Mapper\CartItemDataMapper;
use Yireo\GoogleTagManager2\Util\ProductProvider;

class CartItems implements TagInterface
{
    private CartModel $cartModel;
    private CartItemDataMapper $cartItemDataMapper;
    private ProductProvider $productProvider;

    /**
     * @param CartModel $cartModel
     * @param CartItemDataMapper $cartItemDataMapper
     * @throws NoSuchEntityException
     * @throws LocalizedException
     */
    public function __construct(
        CartModel $cartModel,
        CartItemDataMapper $cartItemDataMapper,
        ProductProvider $productProvider
    ) {
        $this->cartModel = $cartModel;
        $this->cartItemDataMapper = $cartItemDataMapper;
        $this->productProvider = $productProvider;
    }

    /**
     * @return array
     * @throws NoSuchEntityException
     */
    public function get(): array
    {
        return $this->getByQuote($this->cartModel->getQuote());
    }

    /**
     * @param Quote $quote
     * @return array
     */
    public function getByQuote(Quote $quote): array
    {
        $cartItems = $quote->getAllVisibleItems();
        if (!$cartItems) {
            return [];
        }

        $this->productProvider->addProductSkus($this->getSkusFromCartItems($cartItems));
        $cartItemsData = [];

        foreach (array_values($cartItems) as $index => $cartItem) {
            $cartItemData = $this->cartItemDataMapper->mapByCartItem($cartItem);
            $cartItemData['index'] = $index;
            $cartItemsData[] = $cartItemData;
        }

        return $cartItemsData;
    }

    /**
     * @param Item[] $cartItems
     * @return array
     */
    private function getSkusFromCartItems(array $cartItems): array
    {
        $productSkus = [];
        foreach ($cartItems as $cartItem) {
            $productSkus[] = $cartItem->getSku();
        }

        return array_unique($productSkus);
    }
}
