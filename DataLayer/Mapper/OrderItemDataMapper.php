<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\DataLayer\Mapper;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Api\Data\OrderItemInterface;
use Magento\Sales\Model\Order\Item as OrderItem;
use Magento\Store\Model\ScopeInterface;
use Yireo\GoogleTagManager2\Api\Data\OrderItemTagInterface;
use Yireo\GoogleTagManager2\Api\Data\TagInterface;
use Yireo\GoogleTagManager2\Util\ItemPriceResolver;
use Yireo\GoogleTagManager2\Util\PriceFormatter;

class OrderItemDataMapper
{
    private const XML_PATH_USE_BASE_CURRENCY = 'googletagmanager2/settings/use_base_currency';

    private ProductDataMapper $productDataMapper;
    private ProductRepositoryInterface $productRepository;
    private PriceFormatter $priceFormatter;
    private ScopeConfigInterface $scopeConfig;
    private ItemPriceResolver $itemPriceResolver;
    private array $dataLayerMapping;


    /**
     * @param ProductDataMapper          $productDataMapper
     * @param ProductRepositoryInterface $productRepository
     * @param PriceFormatter             $priceFormatter
     * @param ScopeConfigInterface       $scopeConfig
     * @param ItemPriceResolver          $itemPriceResolver
     * @param array                      $dataLayerMapping
     */
    public function __construct(
        ProductDataMapper $productDataMapper,
        ProductRepositoryInterface $productRepository,
        PriceFormatter $priceFormatter,
        ScopeConfigInterface $scopeConfig,
        ItemPriceResolver $itemPriceResolver,
        array $dataLayerMapping = []
    ) {
        $this->productDataMapper = $productDataMapper;
        $this->productRepository = $productRepository;
        $this->priceFormatter = $priceFormatter;
        $this->scopeConfig = $scopeConfig;
        $this->itemPriceResolver = $itemPriceResolver;
        $this->dataLayerMapping = $dataLayerMapping;
    }

    /**
     * @param OrderItemInterface $orderItem
     * @return array
     */
    public function mapByOrderItem(OrderItemInterface $orderItem): array
    {
        /** @var OrderItem $orderItem */
        $useBaseCurrency = $this->useBaseCurrency($orderItem);
        $discount = $this->getDiscount($orderItem, $useBaseCurrency);
        $orderItemData = [
            'item_id' => $orderItem->getSku(),
            'item_name' => $orderItem->getName(),
            'discount' => $discount,
            'quantity' => (float) $orderItem->getQtyOrdered(),
            'price' => $this->getPrice($orderItem, $useBaseCurrency, $discount)
        ];

        if ($orderItem->getProductType() == Configurable::TYPE_CODE) {
            $orderItemData['item_id'] = $orderItem->getProduct()->getSku();
            $orderItemData['item_variant'] = $orderItem->getSku();
        }

        try {
            $product = $this->productRepository->get($orderItem->getSku());
        } catch (NoSuchEntityException $e) {
            return $orderItemData;
        }

        $orderItemData = array_replace_recursive($this->productDataMapper->mapByProduct($product), $orderItemData);

        unset($orderItemData['details']['availability']);
        if (empty($orderItemData['details'])) {
            unset($orderItemData['details']);
        }

        return $this->parseDataLayerMapping($orderItem, $orderItemData);
    }

    /**
     * @param OrderItemInterface $orderItem
     * @param bool $useBaseCurrency
     * @param float $discount
     * @return float
     */
    private function getPrice(OrderItemInterface $orderItem, bool $useBaseCurrency, float $discount): float
    {
        if ($this->itemPriceResolver->includesTax($orderItem->getStoreId())) {
            $price = $useBaseCurrency ? $orderItem->getBasePriceInclTax() : $orderItem->getPriceInclTax();
        } else {
            $price = $useBaseCurrency ? $orderItem->getBasePrice() : $orderItem->getPrice();
        }

        return $this->priceFormatter->format((float)$price - $discount);
    }

    private function getDiscount(OrderItemInterface $orderItem, bool $useBaseCurrency): float
    {
        $qty = (float)$orderItem->getQtyOrdered();
        if ($qty <= 0) {
            return 0.0;
        }

        $discount = $useBaseCurrency ? $orderItem->getBaseDiscountAmount() : $orderItem->getDiscountAmount();

        return $this->priceFormatter->format(abs((float)$discount) / $qty);
    }

    private function useBaseCurrency(OrderItemInterface $orderItem): bool
    {
        return (bool)$this->scopeConfig->getValue(
            self::XML_PATH_USE_BASE_CURRENCY,
            ScopeInterface::SCOPE_STORE,
            $orderItem->getStoreId()
        );
    }

    /**
     * @param OrderItemInterface $orderItem
     * @param array              $data
     *
     * @return array
     */
    private function parseDataLayerMapping(OrderItemInterface $orderItem, array $data): array
    {
        if (empty($this->dataLayerMapping)) {
            return $data;
        }

        foreach ($this->dataLayerMapping as $tagName => $tagValue) {
            if (is_string($tagValue) && array_key_exists($tagValue, $data)) {
                $data[$tagName] = $data[$tagValue];
                continue;
            }

            if ($tagValue instanceof OrderItemTagInterface) {
                $tagValue->setOrderItem($orderItem);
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
