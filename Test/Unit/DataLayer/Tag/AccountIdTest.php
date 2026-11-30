<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Tag;

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\Config;
use Yireo\GoogleTagManager2\DataLayer\Tag\AccountId;

final class AccountIdTest extends TestCase
{
    private Config&MockObject $config;

    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);
    }

    public function testReturnsConfiguredAccountId(): void
    {
        $this->config->method('getId')->willReturn('GTM-ABC123');

        $this->assertSame('GTM-ABC123', (new AccountId($this->config))->get());
    }
}
