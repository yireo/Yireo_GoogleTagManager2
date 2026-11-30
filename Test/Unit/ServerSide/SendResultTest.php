<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\ServerSide;

use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\ServerSide\SendResult;

final class SendResultTest extends TestCase
{
    /**
     * @dataProvider provideResults
     */
    public function testExposesTheSuppliedOutcome(bool $success, int $status, string $body): void
    {
        $result = new SendResult($success, $status, $body);

        self::assertSame($success, $result->isSuccess());
        self::assertSame($status, $result->getStatus());
        self::assertSame($body, $result->getBody());
    }

    public static function provideResults(): array
    {
        return [
            'successful response' => [true, 204, ''],
            'validation failure despite an HTTP success status' => [false, 200, '{"validationMessages":["invalid"]}'],
            'transport failure without an HTTP status' => [false, 0, 'Connection timed out'],
        ];
    }
}
