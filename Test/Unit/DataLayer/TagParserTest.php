<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer;

use Magento\Framework\View\Element\Block\ArgumentInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Yireo\GoogleTagManager2\Api\Data\EventInterface;
use Yireo\GoogleTagManager2\Api\Data\MergeTagInterface;
use Yireo\GoogleTagManager2\Api\Data\ProcessorInterface;
use Yireo\GoogleTagManager2\Api\Data\TagInterface;
use Yireo\GoogleTagManager2\DataLayer\TagParser;

class TagParserTest extends TestCase
{
    public function testMergeTagReplacesItsKeyWithEntriesAtTheSameLevel(): void
    {
        $tag = $this->createMock(MergeTagInterface::class);
        $tag->expects($this->once())->method('merge')->willReturn([
            'event' => 'view_item',
            'currency' => 'EUR',
        ]);

        $result = (new TagParser())->parse([
            'event' => 'view_item_list',
            'page' => 'category',
            'merge' => $tag,
        ]);

        $this->assertSame(['event' => 'view_item', 'page' => 'category', 'currency' => 'EUR'], $result);
    }

    public function testResolvesNestedTagsAndEventsAndRemovesOnlyLiteralNulls(): void
    {
        $tag = $this->createMock(TagInterface::class);
        $tag->expects($this->once())->method('get')->willReturn('ABC-1');
        $event = $this->createMock(EventInterface::class);
        $event->expects($this->once())->method('get')->willReturn(['event' => 'view_item']);

        $result = (new TagParser())->parse([
            'unused' => null,
            'ecommerce' => [
                'items' => [null, ['id' => $tag, 'coupon' => null, 'quantity' => 0]],
                'available' => false,
                'label' => '',
                'promotions' => [],
            ],
            'eventData' => $event,
        ]);

        $this->assertSame([
            'ecommerce' => [
                'items' => [1 => ['id' => 'ABC-1', 'quantity' => 0]],
                'available' => false,
                'label' => '',
                'promotions' => [],
            ],
            'eventData' => ['event' => 'view_item'],
        ], $result);
    }

    public function testThrowsForUnsupportedDataLayerArgumentObject(): void
    {
        $unknown = new class implements ArgumentInterface {
        };

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unknown object in data layer: ' . get_class($unknown));

        (new TagParser())->parse(['nested' => ['unknown' => $unknown]]);
    }

    public function testAppliesProcessorsInOrderToParsedDataAndRecursivelyMergesTheirResults(): void
    {
        $tag = $this->createMock(TagInterface::class);
        $tag->method('get')->willReturn('EUR');
        $first = $this->createMock(ProcessorInterface::class);
        $second = $this->createMock(ProcessorInterface::class);
        $first->expects($this->once())->method('process')
            ->with(['ecommerce' => ['currency' => 'EUR', 'value' => 10]])
            ->willReturn(['ecommerce' => ['value' => 20, 'tax' => 2]]);
        $second->expects($this->once())->method('process')
            ->with(['ecommerce' => ['currency' => 'EUR', 'value' => 20, 'tax' => 2]])
            ->willReturn(['ecommerce' => ['value' => 30], 'event' => 'purchase']);

        $result = (new TagParser())->parse([
            'ecommerce' => ['currency' => $tag, 'value' => 10, 'unused' => null],
        ], [$first, $second]);

        $this->assertSame([
            'ecommerce' => ['currency' => 'EUR', 'value' => 30, 'tax' => 2],
            'event' => 'purchase',
        ], $result);
    }
}
