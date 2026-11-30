<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Mapper;

use Magento\Customer\Api\Data\CustomerInterface;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Api\Data\CustomerTagInterface;
use Yireo\GoogleTagManager2\Api\Data\TagInterface;
use Yireo\GoogleTagManager2\Config\Config;
use Yireo\GoogleTagManager2\DataLayer\Mapper\CustomerDataMapper;
use Yireo\GoogleTagManager2\Util\Attribute\GetAttributeValue;
use Yireo\GoogleTagManager2\Util\CamelCase;

final class CustomerDataMapperTest extends TestCase
{
    public function testMapsCamelCaseFieldsAndCustomTagsButOmitsEmptyValues(): void
    {
        $customer = $this->createMock(CustomerInterface::class);
        $config = $this->createMock(Config::class);
        $config->method('getCustomerEavAttributeCodes')->willReturn(['loyalty_level', 'company_name']);
        $attributes = $this->createMock(GetAttributeValue::class);
        $attributes->method('getCustomerAttributeValue')->willReturnMap([
            [$customer, 'id', 42],
            [$customer, 'loyalty_level', 'Gold'],
            [$customer, 'company_name', ''],
        ]);
        $customerTag = $this->createMock(CustomerTagInterface::class);
        $customerTag->expects($this->once())->method('setCustomer')->with($customer);
        $customerTag->method('get')->willReturn('member');
        $tag = $this->createMock(TagInterface::class);
        $tag->method('get')->willReturn('storefront');

        $mapper = new CustomerDataMapper(new CamelCase(), $config, $attributes, [
            'segment' => 'customerLoyaltyLevel',
            'unknown' => 'customerCompanyName',
            'membership' => $customerTag,
            'source' => $tag,
        ]);

        self::assertSame([
            'customerId' => 42,
            'customerLoyaltyLevel' => 'Gold',
            'segment' => 'Gold',
            'membership' => 'member',
            'source' => 'storefront',
        ], $mapper->mapByCustomer($customer, 'customer'));
    }
}
