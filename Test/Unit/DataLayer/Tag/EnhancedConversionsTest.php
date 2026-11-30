<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Tag;

use Magento\Checkout\Model\Session;
use Magento\Sales\Api\Data\OrderAddressInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Tag\EnhancedConversions;

final class EnhancedConversionsTest extends TestCase
{
    public function testLowercasesAndTrimsValuesBeforeHashing(): void
    {
        $address = $this->createMock(OrderAddressInterface::class);
        $address->method('getTelephone')->willReturn(' +123456789 ');
        $address->method('getStreet')->willReturn(['  12 MAIN', 'APT 3  ']);
        $address->method('getCity')->willReturn(' EXAMPLE CITY ');
        $address->method('getRegion')->willReturn(' EXAMPLE REGION ');
        $address->method('getCountryId')->willReturn('US');
        $address->method('getPostcode')->willReturn(' AB12 ');

        self::assertSame(array_map(static fn (string $value): string => hash('sha256', $value), [
            'sha256_email_address' => 'sam@example.test',
            'sha256_customer_telephone' => '+123456789',
            'sha256_customer_firstname' => 'sam',
            'sha256_customer_lastname' => 'smith',
            'sha256_customer_street' => '12 main apt 3',
            'sha256_customer_city' => 'example city',
            'sha256_customer_region' => 'example region',
            'sha256_customer_country' => 'us',
            'sha256_customer_postcode' => 'ab12',
        ]), $this->createTag($address)->merge());
    }

    public function testMissingBillingAddressLeavesAddressHashesEmpty(): void
    {
        $result = $this->createTag(null)->merge();

        self::assertSame(hash('sha256', 'sam@example.test'), $result['sha256_email_address']);
        foreach (['telephone', 'street', 'city', 'region', 'country', 'postcode'] as $field) {
            self::assertSame('', $result['sha256_customer_' . $field] ?? '');
        }
    }

    public function testDoesNotHashEmptySourceValues(): void
    {
        $address = $this->createMock(OrderAddressInterface::class);
        $address->method('getStreet')->willReturn([]);
        $address->method('getTelephone')->willReturn(" \t ");
        $address->method('getCity')->willReturn('');
        $address->method('getRegion')->willReturn('');
        $address->method('getCountryId')->willReturn('');
        $address->method('getPostcode')->willReturn('');

        $result = $this->createTag($address, true)->merge();

        self::assertSame('', $result['sha256_email_address'] ?? '');
        foreach (['firstname', 'lastname', 'telephone', 'street', 'city', 'region', 'country', 'postcode'] as $field) {
            self::assertSame('', $result['sha256_customer_' . $field] ?? '', $field);
        }
    }

    private function createTag(?OrderAddressInterface $address, bool $emptyCustomer = false): EnhancedConversions
    {
        $order = $this->createMock(OrderInterface::class);
        $order->method('getBillingAddress')->willReturn($address);
        $order->method('getCustomerEmail')->willReturn($emptyCustomer ? '' : ' SAM@Example.test ');
        $order->method('getCustomerFirstname')->willReturn($emptyCustomer ? '' : ' SAM ');
        $order->method('getCustomerLastname')->willReturn($emptyCustomer ? '' : ' Smith ');
        $lastOrder = $this->createMock(Order::class);
        $lastOrder->method('getId')->willReturn(12);
        $session = $this->createMock(Session::class);
        $session->method('getLastRealOrder')->willReturn($lastOrder);
        $repository = $this->createMock(OrderRepositoryInterface::class);
        $repository->method('get')->with(12)->willReturn($order);

        return new EnhancedConversions($session, $repository);
    }
}
