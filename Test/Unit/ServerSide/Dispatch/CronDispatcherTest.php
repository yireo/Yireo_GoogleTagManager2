<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\ServerSide\Dispatch;

use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\ServerSide\Dispatch\CronDispatcher;

final class CronDispatcherTest extends TestCase
{
    public function testDispatchAcceptsAnOutboxIdWithoutReturningAResult(): void
    {
        self::assertNull((new CronDispatcher())->dispatch(57));
    }
}
