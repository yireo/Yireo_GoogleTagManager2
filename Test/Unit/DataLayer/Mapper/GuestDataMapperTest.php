<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Mapper;

use Magento\Framework\Api\CustomAttributesDataInterface;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\Config;
use Yireo\GoogleTagManager2\DataLayer\Mapper\GuestDataMapper;
use Yireo\GoogleTagManager2\Util\Attribute\GetAttributeValue;

final class GuestDataMapperTest extends TestCase
{
    public function testUsesDoubleCustomerPrefixAndOmitsEmptyFields(): void
    {
        $order = $this->createMock(GuestOrderWithCustomAttributes::class);
        $config = $this->createMock(Config::class);
        $config->method('getCustomerEavAttributeCodes')->willReturn(['firstname', 'lastname']);
        $attributes = $this->createMock(GetAttributeValue::class);
        $attributes->method('getAttributeValue')->willReturnMap([
            [$order, 'order', 'customer_id', null],
            [$order, 'order', 'customer_firstname', 'Sam'],
            [$order, 'order', 'customer_lastname', ''],
        ]);

        $mapper = new GuestDataMapper($config, $attributes);

        self::assertSame(['customer_customer_firstname' => 'Sam'], $mapper->mapByOrder($order));
    }
}

abstract class GuestOrderWithCustomAttributes extends Order implements CustomAttributesDataInterface
{
}
