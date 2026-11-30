<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\SessionDataProvider;

use Magento\Checkout\Model\Session;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Logger\Debugger;
use Yireo\GoogleTagManager2\SessionDataProvider\CheckoutSessionDataProvider;

final class CheckoutSessionDataProviderTest extends TestCase
{
    /** @dataProvider storedValues */
    public function testNormalizesStoredValues(mixed $storedValue, array $expected): void
    {
        $session = $this->createMock(Session::class);
        $session->expects($this->once())->method('__call')->with('getYireoGtmData', [])->willReturn($storedValue);
        $provider = new CheckoutSessionDataProvider($session, $this->createMock(Debugger::class));

        $this->assertSame($expected, $provider->get());
    }

    public static function storedValues(): array
    {
        $events = ['add_to_cart_event' => ['event' => 'add_to_cart']];

        return [
            'unset' => [null, []],
            'non-array' => ['old value', []],
            'valid' => [$events, $events],
        ];
    }
}
