<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Tag\Category;

use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Tag\Category\CategorySize;

final class CategorySizeTest extends TestCase
{
    public function testReturnsZeroBeforeSizeIsSet(): void
    {
        $this->assertSame(0, (new CategorySize())->get());
    }

    public function testReturnsMostRecentlySetSize(): void
    {
        $tag = new CategorySize();
        $tag->setSize(12);
        $this->assertSame(12, $tag->get());

        $tag->setSize(3);
        $this->assertSame(3, $tag->get());
    }

    public function testSettingSizeWithoutAnArgumentResetsItToZero(): void
    {
        $tag = new CategorySize();
        $tag->setSize(12);
        $tag->setSize();

        $this->assertSame(0, $tag->get());
    }
}
