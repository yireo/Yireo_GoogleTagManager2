<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Event\Promotion;

use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Event\Promotion\PromotionItem;

final class PromotionItemTest extends TestCase
{
    public function testMapsAllPromotionFields(): void
    {
        $item = new PromotionItem('summer-01', 'Summer sale', 'Beach banner', 'header', 'home');

        $this->assertSame([
            'promotion_id' => 'summer-01',
            'promotion_name' => 'Summer sale',
            'creative_name' => 'Beach banner',
            'creative_slot' => 'header',
            'location_id' => 'home',
        ], $item->get());
    }

    public function testDefaultsOptionalFieldsToEmptyStrings(): void
    {
        $item = new PromotionItem('clearance', 'Clearance sale');

        $this->assertSame([
            'promotion_id' => 'clearance',
            'promotion_name' => 'Clearance sale',
            'creative_name' => '',
            'creative_slot' => '',
            'location_id' => '',
        ], $item->get());
    }
}
