<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\ViewModel;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\XmlConfig;
use Yireo\GoogleTagManager2\DataLayer\TagParser;
use Yireo\GoogleTagManager2\ViewModel\DataLayer;

final class DataLayerTest extends TestCase
{
    private TagParser&MockObject $parser;
    private LayoutInterface&MockObject $layout;
    private XmlConfig&MockObject $xmlConfig;
    private DataLayer $dataLayer;

    protected function setUp(): void
    {
        $this->parser = $this->createMock(TagParser::class);
        $this->layout = $this->createMock(LayoutInterface::class);
        $this->xmlConfig = $this->createMock(XmlConfig::class);
        $this->dataLayer = new DataLayer($this->parser, $this->layout, $this->xmlConfig);
    }

    public function testDropsEmptyEventsAndMergesXmlIntoParsedEvents(): void
    {
        $events = ['empty' => ['tag' => 'raw-empty'], 'purchase' => ['tag' => 'raw-purchase']];
        $block = $this->createMock(Template::class);
        $block->method('getData')->willReturnCallback(static fn (string $key): array => match ($key) {
            'data_layer_events' => $events,
            'data_layer_processors' => [],
        });
        $this->layout->method('getBlock')->with('yireo_googletagmanager2.data-layer')->willReturn($block);
        $this->parser->expects($this->once())->method('parse')->with($events, [])->willReturn([
            'empty' => [],
            'purchase' => ['event' => 'original', 'currency' => 'EUR'],
        ]);
        $this->xmlConfig->expects($this->once())->method('getEvent')->with('purchase')->willReturn([
            'event' => 'purchase',
            'source' => 'xml',
        ]);

        $this->assertSame(
            ['purchase' => ['event' => 'purchase', 'currency' => 'EUR', 'source' => 'xml']],
            $this->dataLayer->getDataLayerEvents()
        );
    }

    public function testMissingLayoutBlockReturnsNoEvents(): void
    {
        $this->layout->expects($this->once())->method('getBlock')
            ->with('yireo_googletagmanager2.data-layer')->willReturn(false);
        $this->parser->expects($this->never())->method('parse');
        $this->xmlConfig->expects($this->never())->method('getEvent');

        $this->assertSame([], $this->dataLayer->getDataLayerEvents());
    }

    public function testSuppressesEmptyListImpressionsButKeepsOtherEvents(): void
    {
        $events = [
            'empty_list' => ['event' => 'view_item_list', 'ecommerce' => ['items' => []]],
            'list' => ['event' => 'view_item_list', 'ecommerce' => ['items' => [['item_id' => 'sku']]]],
            'search' => ['event' => 'view_search_result', 'search_term' => 'missing'],
        ];
        $block = $this->createMock(Template::class);
        $block->method('getData')->willReturnCallback(static fn (string $key): array => match ($key) {
            'data_layer_events' => $events,
            'data_layer_processors' => [],
        });
        $this->layout->method('getBlock')->willReturn($block);
        $dataLayer = new DataLayer(new TagParser(), $this->layout, $this->xmlConfig);

        $this->assertSame(['list' => $events['list'], 'search' => $events['search']], $dataLayer->getDataLayerEvents());
    }
}
