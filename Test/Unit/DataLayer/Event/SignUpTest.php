<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Event;

use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Event\SignUp;

final class SignUpTest extends TestCase
{
    public function testReturnsSignUpEventWithStandardMethod(): void
    {
        $this->assertSame([
            'event' => 'sign_up',
            'method' => 'Standard',
        ], (new SignUp())->get());
    }
}
