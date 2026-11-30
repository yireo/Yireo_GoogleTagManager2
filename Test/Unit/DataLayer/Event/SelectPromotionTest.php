<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Event;

use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Event\Promotion\PromotionItem;
use Yireo\GoogleTagManager2\DataLayer\Event\SelectPromotion;

final class SelectPromotionTest extends TestCase
{
    public function testReturnsAnEmptyItemListByDefault(): void
    {
        $this->assertSame([
            'event' => 'select_promotion',
            'ecommerce' => ['items' => []],
        ], (new SelectPromotion())->get());
    }

    public function testIncludesPromotionItemsInInputOrder(): void
    {
        $firstData = ['promotion_id' => 'summer'];
        $firstItem = $this->createMock(PromotionItem::class);
        $firstItem->expects($this->once())->method('get')->willReturn($firstData);

        $secondData = ['promotion_id' => 'clearance'];
        $secondItem = $this->createMock(PromotionItem::class);
        $secondItem->expects($this->once())->method('get')->willReturn($secondData);

        $event = new SelectPromotion();
        $this->assertSame($event, $event->setPromotionItems([$firstItem, $secondItem]));

        $this->assertSame([
            'event' => 'select_promotion',
            'ecommerce' => ['items' => [$firstData, $secondData]],
        ], $event->get());
    }
}
