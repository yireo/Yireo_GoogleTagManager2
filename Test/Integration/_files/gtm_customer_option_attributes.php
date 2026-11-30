<?php declare(strict_types=1);

use Magento\Customer\Model\Attribute;
use Magento\Customer\Model\Customer;
use Magento\Customer\Model\Metadata\AttributeMetadataCache;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Eav\Model\Entity\Attribute\Backend\ArrayBackend;
use Magento\Eav\Model\Entity\Attribute\Set as AttributeSet;
use Magento\Eav\Model\Entity\Attribute\Source\Table;
use Magento\TestFramework\Helper\Bootstrap;

require __DIR__ . '/gtm_customer_option_attributes_rollback.php';

$objectManager = Bootstrap::getObjectManager();
$eavConfig = $objectManager->get(EavConfig::class);
$entityType = $eavConfig->getEntityType(Customer::ENTITY);
$attributeSetId = (int)$entityType->getDefaultAttributeSetId();
$attributeGroupId = (int)$objectManager->create(AttributeSet::class)->load($attributeSetId)->getDefaultGroupId();

$attributes = [
    'gtm_color' => [
        'frontend_input' => 'select',
        'backend_type' => 'int',
        'options' => ['Red', 'Blue'],
    ],
    'gtm_tags' => [
        'frontend_input' => 'multiselect',
        'backend_type' => 'varchar',
        'backend_model' => ArrayBackend::class,
        'options' => ['Alpha', 'Beta', 'Gamma'],
    ],
];

foreach ($attributes as $attributeCode => $attributeData) {
    $options = [];
    foreach ($attributeData['options'] as $index => $label) {
        $options['option_' . $index] = [$label];
    }

    $attribute = $objectManager->create(Attribute::class);
    $attribute->setData([
        'attribute_code' => $attributeCode,
        'entity_type_id' => $entityType->getId(),
        'attribute_set_id' => $attributeSetId,
        'attribute_group_id' => $attributeGroupId,
        'frontend_input' => $attributeData['frontend_input'],
        'backend_type' => $attributeData['backend_type'],
        'backend_model' => $attributeData['backend_model'] ?? null,
        'source_model' => Table::class,
        'frontend_label' => $attributeCode,
        'is_user_defined' => 1,
        'is_system' => 0,
        'is_visible' => 1,
        'is_required' => 0,
        'sort_order' => 1300,
        'used_in_forms' => ['adminhtml_customer'],
        'option' => ['value' => $options],
    ]);
    $attribute->save();
}

$eavConfig->clear();
$objectManager->get(AttributeMetadataCache::class)->clean();
