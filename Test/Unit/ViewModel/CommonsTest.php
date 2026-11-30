<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\ViewModel;

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\Config;
use Yireo\GoogleTagManager2\ViewModel\Commons;
use Yireo\GoogleTagManager2\ViewModel\DataLayer;

final class CommonsTest extends TestCase
{
    private const CONFIGURATION = [
        'cookie_restriction_mode' => 'user_allowed_save_cookie',
        'website_id' => 7,
        'data_layer' => ['page_type' => 'product'],
        'id' => 'GTM-ABC123',
        'debug' => true,
        'gtm_url' => 'https://example.com/gtm.js',
    ];

    private DataLayer&MockObject $dataLayer;
    private Commons $commons;

    protected function setUp(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('getCookieRestrictionModeName')->willReturn('user_allowed_save_cookie');
        $config->method('getCurrentWebsiteId')->willReturn(7);
        $config->method('getId')->willReturn('GTM-ABC123');
        $config->method('isDebug')->willReturn(true);
        $config->method('getGoogleTagmanagerUrl')->willReturn('https://example.com/gtm.js');

        $this->dataLayer = $this->createMock(DataLayer::class);
        $this->dataLayer->method('getDataLayer')->willReturn(['page_type' => 'product']);
        $this->commons = new Commons($this->dataLayer, $config);
    }

    public function testBuildsConfigurationFromConfigAndDataLayer(): void
    {
        $this->assertSame(self::CONFIGURATION, $this->commons->getConfiguration());
    }

    public function testDelegatesConfigurationEncodingToDataLayer(): void
    {
        $json = '{"id":"GTM-ABC123"}';
        $this->dataLayer->expects($this->once())->method('toJson')->with(self::CONFIGURATION)->willReturn($json);

        $this->assertSame($json, $this->commons->getConfigurationAsJson());
    }
}
