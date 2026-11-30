<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Tag;

use Magento\Framework\View\Page\Title;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Tag\PageTitle;

final class PageTitleTest extends TestCase
{
    private Title&MockObject $title;

    protected function setUp(): void
    {
        $this->title = $this->createMock(Title::class);
    }

    public function testReturnsPageTitleUnchanged(): void
    {
        $this->title->method('get')->willReturn('Shoes & Accessories');

        $this->assertSame('Shoes & Accessories', (new PageTitle($this->title))->get());
    }
}
