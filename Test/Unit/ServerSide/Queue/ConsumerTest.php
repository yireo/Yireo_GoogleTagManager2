<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\ServerSide\Queue;

use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\ServerSide\Processor;
use Yireo\GoogleTagManager2\ServerSide\Queue\Consumer;

final class ConsumerTest extends TestCase
{
    public function testProcessDelegatesQueuedStringIdAsAnInteger(): void
    {
        $processor = $this->createMock(Processor::class);
        $processor->expects($this->once())->method('processById')->with($this->identicalTo(57))
            ->willReturn(true);

        (new Consumer($processor))->process('57');
    }
}
