<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Event;

use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Event\ViewSearchResult;

final class ViewSearchResultTest extends TestCase
{
    public function testReturnsViewSearchResultWithNullTermByDefault(): void
    {
        $this->assertSame([
            'event' => 'view_search_result',
            'search_term' => null,
        ], (new ViewSearchResult())->get());
    }

    public function testPreservesTheSearchTerm(): void
    {
        $event = new ViewSearchResult();
        $event->setSearchTerm('trail running shoes');

        $this->assertSame([
            'event' => 'view_search_result',
            'search_term' => 'trail running shoes',
        ], $event->get());
    }

    public function testClearsTheSearchTerm(): void
    {
        $event = new ViewSearchResult();
        $event->setSearchTerm('shoes');
        $event->setSearchTerm(null);

        $this->assertSame([
            'event' => 'view_search_result',
            'search_term' => null,
        ], $event->get());
    }
}
