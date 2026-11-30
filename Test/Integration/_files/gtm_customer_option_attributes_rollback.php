<?php declare(strict_types=1);

use Magento\Customer\Model\Attribute;
use Magento\Customer\Model\Customer;
use Magento\Customer\Model\Metadata\AttributeMetadataCache;
use Magento\Eav\Model\Config as EavConfig;
use Magento\TestFramework\Helper\Bootstrap;

$objectManager = Bootstrap::getObjectManager();
$eavConfig = $objectManager->get(EavConfig::class);
$entityTypeId = $eavConfig->getEntityType(Customer::ENTITY)->getId();

foreach (['gtm_color', 'gtm_tags'] as $attributeCode) {
    $attribute = $objectManager->create(Attribute::class);
    $attribute->loadByCode($entityTypeId, $attributeCode);
    if ($attribute->getId()) {
        $attribute->delete();
    }
}

$eavConfig->clear();
$objectManager->get(AttributeMetadataCache::class)->clean();
