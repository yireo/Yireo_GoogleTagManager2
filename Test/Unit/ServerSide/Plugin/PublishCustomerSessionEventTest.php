<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\ServerSide\Plugin;

use PHPUnit\Framework\TestCase;
use stdClass;
use Yireo\GoogleTagManager2\Api\CustomerSessionDataProviderInterface;
use Yireo\GoogleTagManager2\ServerSide\Plugin\PublishCustomerSessionEvent;
use Yireo\GoogleTagManager2\ServerSide\SessionEventPublisher;

final class PublishCustomerSessionEventTest extends TestCase
{
    public function testAfterAddPublishesCustomerDataAndPreservesOriginalResult(): void
    {
        $data = ['event' => 'login', 'method' => 'Standard'];
        $result = new stdClass();
        $publisher = $this->createMock(SessionEventPublisher::class);
        $publisher->expects($this->once())->method('publish')->with($data)->willReturn(25);

        self::assertSame($result, (new PublishCustomerSessionEvent($publisher))->afterAdd(
            $this->createMock(CustomerSessionDataProviderInterface::class),
            $result,
            'login',
            $data
        ));
    }
}
