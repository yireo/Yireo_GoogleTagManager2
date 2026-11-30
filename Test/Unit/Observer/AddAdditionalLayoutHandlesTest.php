<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Observer;

use Magento\Framework\App\Request\Http;
use Magento\Framework\Event\Observer;
use Magento\Framework\View\Layout\ProcessorInterface;
use Magento\Framework\View\LayoutInterface;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Observer\AddAdditionalLayoutHandles;

final class AddAdditionalLayoutHandlesTest extends TestCase
{
    /** @dataProvider actionNames */
    public function testAddsBaseAndActionSpecificHandles(string $fullActionName, string $actionHandle): void
    {
        $request = $this->createMock(Http::class);
        $request->expects($this->once())->method('getFullActionName')->willReturn($fullActionName);

        $handles = [];
        $update = $this->createMock(ProcessorInterface::class);
        $update->expects($this->exactly(2))->method('addHandle')->willReturnCallback(
            static function (string $handle) use (&$handles, $update): ProcessorInterface {
                $handles[] = $handle;

                return $update;
            }
        );

        $layout = $this->createMock(LayoutInterface::class);
        $layout->method('getUpdate')->willReturn($update);

        (new AddAdditionalLayoutHandles($request, $layout))->execute(new Observer());

        $this->assertSame(['yireo_googletagmanager2', $actionHandle], $handles);
    }

    public static function actionNames(): array
    {
        return [
            'underscores' => ['catalog_product_view', 'yireo_googletagmanager2_catalog_product_view'],
            'slash-delimited path' => ['catalog/product/view/extra', 'yireo_googletagmanager2_catalog_product_view'],
        ];
    }
}
