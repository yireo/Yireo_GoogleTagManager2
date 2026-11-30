<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Tag;

use Magento\Framework\App\State;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\DataLayer\Tag\LiveOnly;

final class LiveOnlyTest extends TestCase
{
    private State&MockObject $state;

    protected function setUp(): void
    {
        $this->state = $this->createMock(State::class);
    }

    /**
     * @dataProvider applicationModes
     */
    public function testReturnsTrueOnlyInProductionMode(string $mode, bool $expected): void
    {
        $this->state->method('getMode')->willReturn($mode);

        $this->assertSame($expected, (new LiveOnly($this->state))->get());
    }

    public static function applicationModes(): array
    {
        return [
            'production' => [State::MODE_PRODUCTION, true],
            'developer' => [State::MODE_DEVELOPER, false],
            'default' => [State::MODE_DEFAULT, false],
        ];
    }
}
