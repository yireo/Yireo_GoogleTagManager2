<?php declare(strict_types=1);

use Magento\Catalog\Api\Data\ProductTierPriceInterface;
use Magento\Catalog\Api\Data\ProductTierPriceInterfaceFactory;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Customer\Model\Group;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\Workaround\Override\Fixture\Resolver;

Resolver::getInstance()->requireDataFixture('Magento/Catalog/_files/product_without_options_with_stock_data.php');

$objectManager = Bootstrap::getObjectManager();
$productRepository = $objectManager->create(ProductRepositoryInterface::class);
$tierPriceFactory = $objectManager->get(ProductTierPriceInterfaceFactory::class);

$product = $productRepository->get('simple', true);
$product->setPrice(13);
$tierPrices = [];
foreach ([10 => 3, 20 => 2] as $qty => $value) {
    /** @var ProductTierPriceInterface $tierPrice */
    $tierPrice = $tierPriceFactory->create();
    $tierPrice->setCustomerGroupId(Group::CUST_GROUP_ALL);
    $tierPrice->setQty($qty);
    $tierPrice->setValue($value);
    $tierPrices[] = $tierPrice;
}

$product->setTierPrices($tierPrices);
$productRepository->save($product);
