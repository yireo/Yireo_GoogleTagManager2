<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Event;

use Magento\Customer\Api\Data\CustomerInterface;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Event\Login;
use Yireo\GoogleTagManager2\DataLayer\Mapper\CustomerDataMapper;

final class LoginTest extends TestCase
{
    public function testReturnsLoginEventWithMappedCustomer(): void
    {
        $customer = $this->createMock(CustomerInterface::class);
        $customerData = ['id' => 42];
        $mapper = $this->createMock(CustomerDataMapper::class);
        $mapper->expects($this->once())->method('mapByCustomer')->with($this->identicalTo($customer))
            ->willReturn($customerData);

        $event = new Login($mapper);
        $this->assertSame($event, $event->setCustomer($customer));

        $this->assertSame([
            'event' => 'login',
            'customer' => $customerData,
        ], $event->get());
    }
}
