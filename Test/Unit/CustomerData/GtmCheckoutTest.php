<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\CustomerData;

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Api\CheckoutSessionDataProviderInterface;
use Yireo\GoogleTagManager2\Config\Config;
use Yireo\GoogleTagManager2\CustomerData\GtmCheckout;

final class GtmCheckoutTest extends TestCase
{
    private CheckoutSessionDataProviderInterface&MockObject $session;
    private Config&MockObject $config;
    private GtmCheckout $section;

    protected function setUp(): void
    {
        $this->session = $this->createMock(CheckoutSessionDataProviderInterface::class);
        $this->config = $this->createMock(Config::class);
        $this->section = new GtmCheckout($this->session, $this->config);
    }

    public function testDisabledSectionClearsEventsWithoutReadingThem(): void
    {
        $this->config->method('isEnabled')->willReturn(false);
        $this->session->expects($this->never())->method('get');
        $this->session->expects($this->once())->method('clear');

        $this->assertSame([], $this->section->getSectionData());
    }

    public function testEnabledSectionReturnsAndClearsQueuedEvents(): void
    {
        $events = ['purchase_event' => ['event' => 'purchase']];
        $this->config->method('isEnabled')->willReturn(true);
        $this->session->expects($this->once())->method('get')->willReturnCallback(
            static function () use (&$events): array {
                return $events;
            }
        );
        $this->session->expects($this->once())->method('clear')->willReturnCallback(
            static function () use (&$events): void {
                $events = [];
            }
        );

        $this->assertSame(
            ['gtm_events' => ['purchase_event' => ['event' => 'purchase']]],
            $this->section->getSectionData()
        );
    }
}
