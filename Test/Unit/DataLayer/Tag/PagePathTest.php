<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Tag;

use Magento\Framework\UrlInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Tag\PagePath;

final class PagePathTest extends TestCase
{
    private UrlInterface&MockObject $url;

    protected function setUp(): void
    {
        $this->url = $this->createMock(UrlInterface::class);
    }

    public function testReturnsFullCurrentUrlIncludingQueryString(): void
    {
        $currentUrl = 'https://shop.example.test/catalog/shoes/?sort=price';
        $this->url->method('getCurrentUrl')->willReturn($currentUrl);

        $this->assertSame($currentUrl, (new PagePath($this->url))->get());
    }
}
