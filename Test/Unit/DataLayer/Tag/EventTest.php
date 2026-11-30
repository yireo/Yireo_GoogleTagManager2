<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Tag;

use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Tag\Event;

final class EventTest extends TestCase
{
    public function testReturnsNull(): void
    {
        $this->assertNull((new Event())->get());
    }
}
