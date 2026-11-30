<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Tag;

use Magento\Framework\App\Request\Http;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Tag\PageType;

final class PageTypeTest extends TestCase
{
    private Http&MockObject $request;

    protected function setUp(): void
    {
        $this->request = $this->createMock(Http::class);
    }

    public function testJoinsRequestModuleControllerAndActionWithSlashes(): void
    {
        $this->request->method('getModuleName')->willReturn('catalog');
        $this->request->method('getControllerName')->willReturn('product');
        $this->request->method('getActionName')->willReturn('view');

        $this->assertSame('catalog/product/view', (new PageType($this->request))->get());
    }
}
