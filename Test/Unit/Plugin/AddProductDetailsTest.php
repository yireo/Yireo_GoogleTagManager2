<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Plugin;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Block\Product\AbstractProduct;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Plugin\AddProductDetails;

final class AddProductDetailsTest extends TestCase
{
    private LayoutInterface&MockObject $layout;
    private AbstractProduct&MockObject $subject;
    private ProductInterface&MockObject $product;
    private AddProductDetails $plugin;

    protected function setUp(): void
    {
        $this->layout = $this->createMock(LayoutInterface::class);
        $this->subject = $this->createMock(AbstractProduct::class);
        $this->product = $this->createMock(ProductInterface::class);
        $this->plugin = new AddProductDetails($this->layout);
    }

    public function testAppendsProductDetailsHtml(): void
    {
        $block = $this->createMock(Template::class);
        $block->expects($this->once())->method('setData')->with('product', $this->product)->willReturnSelf();
        $block->expects($this->once())->method('toHtml')->willReturn('<span>GTM details</span>');
        $this->layout->expects($this->once())->method('getBlock')
            ->with('yireo_googletagmanager2.product-details')->willReturn($block);

        $this->assertSame(
            '<p>Original</p><span>GTM details</span>',
            $this->plugin->afterGetProductDetailsHtml($this->subject, '<p>Original</p>', $this->product)
        );
    }

    public function testReturnsOriginalHtmlWhenLayoutBlockIsMissing(): void
    {
        $this->layout->expects($this->once())->method('getBlock')
            ->with('yireo_googletagmanager2.product-details')->willReturn(false);

        $this->assertSame(
            '<p>Original</p>',
            $this->plugin->afterGetProductDetailsHtml($this->subject, '<p>Original</p>', $this->product)
        );
    }
}
