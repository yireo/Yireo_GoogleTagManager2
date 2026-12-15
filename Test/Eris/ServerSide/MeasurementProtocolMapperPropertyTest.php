<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Eris\ServerSide;

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\ServerSide\Context\Context;
use Yireo\GoogleTagManager2\ServerSide\Payload\MeasurementProtocolMapper;

final class MeasurementProtocolMapperPropertyTest extends TestCase
{
    use TestTrait;

    public function testTheWholeParameterObjectFitsTheBudgetRegardlessOfSessionContext(): void
    {
        $this->forAll(Generators::choose(0, 60), Generators::elements(null, '3456'))
            ->then(static function (int $customCount, ?string $sessionId): void {
                $event = [
                    'event' => 'purchase',
                    'ecommerce' => [
                        'transaction_id' => 'ABC',
                        'items' => [['item_id' => 'product', 'quantity' => 1]],
                    ],
                ];
                for ($i = 0; $i < $customCount; $i++) {
                    $event['custom_' . $i] = $i;
                }

                $payload = (new MeasurementProtocolMapper())->map($event, new Context('1.2', $sessionId));
                $params = $payload['events'][0]['params'];
                self::assertCount(min(25, $customCount + ($sessionId === null ? 3 : 4)), $params);
                self::assertSame('ABC', $params['transaction_id']);
                self::assertSame('product', $params['items'][0]['item_id']);
                self::assertSame(1, $params['engagement_time_msec']);
                self::assertSame($sessionId === null ? null : (int)$sessionId, $params['session_id'] ?? null);
            });
    }
}
