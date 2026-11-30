<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Plugin;

use Magento\CatalogSearch\Controller\Result\Index;
use Magento\Framework\App\RequestInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yireo\GoogleTagManager2\Api\CustomerSessionDataProviderInterface;
use Yireo\GoogleTagManager2\DataLayer\Event\ViewSearchResult;
use Yireo\GoogleTagManager2\Plugin\TriggerViewSearchResultDataLayerEvent;

final class TriggerViewSearchResultDataLayerEventTest extends TestCase
{
    private CustomerSessionDataProviderInterface&MockObject $session;
    private ViewSearchResult&MockObject $event;
    private TriggerViewSearchResultDataLayerEvent $plugin;

    protected function setUp(): void
    {
        $this->session = $this->createMock(CustomerSessionDataProviderInterface::class);
        $this->event = $this->createMock(ViewSearchResult::class);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('error');
        $this->plugin = new TriggerViewSearchResultDataLayerEvent($this->event, $this->session, $logger);
    }

    public function testIgnoresArrayQueryAndPreservesControllerResult(): void
    {
        $this->event->expects($this->never())->method('setSearchTerm');
        $this->event->expects($this->never())->method('get');
        $this->session->expects($this->never())->method('add');
        $result = new \stdClass();

        $this->assertSame($result, $this->plugin->afterExecute($this->createSubject(['shoes']), $result));
    }

    /** @dataProvider supportedSearchTerms */
    public function testPassesSupportedQueryToEventAndStoresPayload(?string $searchTerm): void
    {
        $payload = ['event' => 'view_search_results', 'search_term' => $searchTerm];
        $this->event->expects($this->once())->method('setSearchTerm')->with($searchTerm);
        $this->event->expects($this->once())->method('get')->willReturn($payload);
        $this->session->expects($this->once())->method('add')->with('view_search_result', $payload);
        $result = new \stdClass();

        $this->assertSame($result, $this->plugin->afterExecute($this->createSubject($searchTerm), $result));
    }

    public static function supportedSearchTerms(): array
    {
        return [
            'string' => ['shoes'],
            'missing' => [null],
        ];
    }

    private function createSubject(mixed $query): Index
    {
        $request = $this->createMock(RequestInterface::class);
        $request->expects($this->once())->method('getParam')->with('q')->willReturn($query);
        $subject = $this->createMock(Index::class);
        $subject->method('getRequest')->willReturn($request);

        return $subject;
    }
}
