<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\ServerSide\Plugin;

use PHPUnit\Framework\TestCase;
use stdClass;
use Yireo\GoogleTagManager2\Api\CheckoutSessionDataProviderInterface;
use Yireo\GoogleTagManager2\ServerSide\Plugin\PublishCheckoutSessionEvent;
use Yireo\GoogleTagManager2\ServerSide\SessionEventPublisher;

final class PublishCheckoutSessionEventTest extends TestCase
{
    public function testAfterAddPublishesCheckoutDataAndPreservesOriginalResult(): void
    {
        $data = ['event' => 'add_payment_info', 'ecommerce' => ['value' => 50.0]];
        $result = new stdClass();
        $publisher = $this->createMock(SessionEventPublisher::class);
        $publisher->expects($this->once())->method('publish')->with($data)->willReturn(24);

        self::assertSame($result, (new PublishCheckoutSessionEvent($publisher))->afterAdd(
            $this->createMock(CheckoutSessionDataProviderInterface::class),
            $result,
            'payment',
            $data
        ));
    }
}
