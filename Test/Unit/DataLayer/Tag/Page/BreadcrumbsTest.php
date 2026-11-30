<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Tag\Page;

use Magento\Catalog\Helper\Data as CatalogHelper;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Tag\Page\Breadcrumbs;

final class BreadcrumbsTest extends TestCase
{
    private CatalogHelper&MockObject $catalogHelper;

    protected function setUp(): void
    {
        $this->catalogHelper = $this->createMock(CatalogHelper::class);
    }

    public function testReturnsLabelsInOrderWhileSkippingEntriesWithoutLabels(): void
    {
        $this->catalogHelper->method('getBreadcrumbPath')->willReturn([
            'home' => ['label' => 'Home', 'link' => '/'],
            'missing' => ['link' => '/missing'],
            'malformed' => 'not an array',
            'category' => ['label' => 'Shoes', 'link' => '/shoes'],
            'null' => ['label' => null],
            'empty' => ['label' => ''],
        ]);

        $this->assertSame(['Home', 'Shoes', ''], (new Breadcrumbs($this->catalogHelper))->get());
    }

    public function testReturnsEmptyArrayWhenBreadcrumbPathIsEmpty(): void
    {
        $this->catalogHelper->method('getBreadcrumbPath')->willReturn([]);

        $this->assertSame([], (new Breadcrumbs($this->catalogHelper))->get());
    }
}
