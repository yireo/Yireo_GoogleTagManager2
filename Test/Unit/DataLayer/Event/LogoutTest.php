<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Event;

use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Event\Logout;

final class LogoutTest extends TestCase
{
    public function testReturnsLogoutEvent(): void
    {
        $this->assertSame(['event' => 'logout'], (new Logout())->get());
    }
}
