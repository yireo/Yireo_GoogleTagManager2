<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\DataLayer\Processor;

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\XmlConfig;
use Yireo\GoogleTagManager2\DataLayer\Processor\Base;

class BaseTest extends TestCase
{
    private XmlConfig&MockObject $xmlConfig;

    protected function setUp(): void
    {
        $this->xmlConfig = $this->createMock(XmlConfig::class);
    }

    public function testAddsDefaultsAndReplacesExistingValuesWithoutRecursivelyMergingThem(): void
    {
        $this->xmlConfig->expects($this->once())->method('getDefault')->willReturn([
            'currency' => 'EUR',
            'ecommerce' => ['value' => 25],
            'source' => 'storefront',
        ]);

        $result = (new Base($this->xmlConfig))->process([
            'event' => 'purchase',
            'currency' => 'USD',
            'ecommerce' => ['value' => 10, 'tax' => 2],
        ]);

        $this->assertSame([
            'event' => 'purchase',
            'currency' => 'EUR',
            'ecommerce' => ['value' => 25],
            'source' => 'storefront',
        ], $result);
    }

    public function testReturnsInputUnchangedWhenThereAreNoDefaults(): void
    {
        $this->xmlConfig->expects($this->once())->method('getDefault')->willReturn([]);
        $data = ['event' => 'view_item', 'ecommerce' => ['value' => 0]];

        $this->assertSame($data, (new Base($this->xmlConfig))->process($data));
    }
}
