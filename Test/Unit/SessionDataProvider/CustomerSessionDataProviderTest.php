<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\SessionDataProvider;

use Magento\Customer\Model\Session;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Logger\Debugger;
use Yireo\GoogleTagManager2\SessionDataProvider\CustomerSessionDataProvider;

final class CustomerSessionDataProviderTest extends TestCase
{
    /** @dataProvider storedValues */
    public function testNormalizesStoredValues(mixed $storedValue, array $expected): void
    {
        $session = $this->createMock(Session::class);
        $session->expects($this->once())->method('__call')->with('getYireoGtmData', [])->willReturn($storedValue);
        $provider = new CustomerSessionDataProvider($session, $this->createMock(Debugger::class));

        $this->assertSame($expected, $provider->get());
    }

    public static function storedValues(): array
    {
        $events = ['login_event' => ['event' => 'login']];

        return [
            'unset' => [null, []],
            'non-array' => ['old value', []],
            'valid' => [$events, $events],
        ];
    }
}
