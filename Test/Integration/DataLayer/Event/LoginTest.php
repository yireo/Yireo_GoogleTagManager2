<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\DataLayer\Event;

use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\App\ObjectManager;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Event\Login;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\CreateCustomer;

/**
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class LoginTest extends TestCase
{
    use CreateCustomer;

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/customer_eav_attributes id,firstname,gtm_color,gtm_tags
     * @magentoDataFixture Yireo_GoogleTagManager2::Test/Integration/_files/gtm_customer_option_attributes.php
     */
    public function testLoginEventContainsSelectAndMultiselectLabels(): void
    {
        $customer = $this->createCustomer(1, [
            'gtm_color' => $this->getOptionId('gtm_color', 'Blue'),
            'gtm_tags' => implode(',', [
                $this->getOptionId('gtm_tags', 'Alpha'),
                $this->getOptionId('gtm_tags', 'Gamma'),
            ]),
        ]);

        $data = ObjectManager::getInstance()->create(Login::class)->setCustomer($customer)->get();

        $this->assertSame('login', $data['event']);
        $this->assertEquals($customer->getId(), $data['customer']['id']);
        $this->assertSame('John', $data['customer']['firstname']);
        $this->assertSame('Blue', $data['customer']['gtmColor'] ?? null, json_encode($data));
        $this->assertSame(['Alpha', 'Gamma'], $data['customer']['gtmTags'] ?? null, json_encode($data));
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/customer_eav_attributes id,gtm_color,gtm_tags
     * @magentoDataFixture Yireo_GoogleTagManager2::Test/Integration/_files/gtm_customer_option_attributes.php
     */
    public function testLoginEventOmitsEmptyOptionAttributes(): void
    {
        $customer = $this->createCustomer();

        $data = ObjectManager::getInstance()->create(Login::class)->setCustomer($customer)->get();

        $this->assertArrayHasKey('id', $data['customer']);
        $this->assertArrayNotHasKey('gtmColor', $data['customer']);
        $this->assertArrayNotHasKey('gtmTags', $data['customer']);
    }

    private function getOptionId(string $attributeCode, string $label): string
    {
        $attribute = ObjectManager::getInstance()->get(EavConfig::class)->getAttribute('customer', $attributeCode);
        $optionId = (string)$attribute->getSource()->getOptionId($label);
        $this->assertNotSame('', $optionId, 'Option "' . $label . '" not found for ' . $attributeCode);

        return $optionId;
    }
}
