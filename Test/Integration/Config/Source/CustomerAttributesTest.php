<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\Config\Source;

use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\Source\CustomerAttributes;

class CustomerAttributesTest extends TestCase
{
    public function testReturnsCustomerNameAttributesButOmitsEmail(): void
    {
        $options = Bootstrap::getObjectManager()->create(CustomerAttributes::class)->toOptionArray();

        self::assertSame(['value' => '', 'label' => ''], $options[0]);
        self::assertContains(['value' => 'firstname', 'label' => 'firstname: First Name'], $options);
        self::assertContains(['value' => 'lastname', 'label' => 'lastname: Last Name'], $options);
        self::assertNotContains('email', array_column($options, 'value'));
    }
}
