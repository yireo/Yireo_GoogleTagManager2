<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\ServerSide;

use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\SecureUrlValidator;
use Yireo\GoogleTagManager2\ServerSide\Config;
use Yireo\GoogleTagManager2\ServerSide\Consent\ConsentResolverInterface;

class ConfigTest extends TestCase
{
    private array $values = [];

    public function testIsEnabledRequiresCredentials(): void
    {
        $this->values = ['serverside_tracking/enabled' => '1'];
        $this->assertFalse($this->getConfig()->isEnabled());

        $this->values['serverside_tracking/measurement_id'] = 'G-TEST';
        $this->values['serverside_tracking/api_secret'] = 'resolved-token';
        $this->assertTrue($this->getConfig()->isEnabled());
        $this->assertSame('resolved-token', $this->getConfig()->getApiSecret());
    }

    #[DataProvider('apiSecrets')]
    public function testResolvedApiSecret(?string $configured, string $expected, bool $enabled): void
    {
        $this->values = [
            'serverside_tracking/enabled' => '1',
            'serverside_tracking/measurement_id' => 'G-TEST',
            'serverside_tracking/api_secret' => $configured,
        ];
        $config = $this->getConfig();

        self::assertSame($expected, $config->getApiSecret());
        self::assertSame($enabled, $config->isEnabled());
    }

    public static function apiSecrets(): array
    {
        return [
            'unset' => [null, '', false],
            'empty' => ['', '', false],
            'blank' => [" \n\r\t\v\0", '', false],
            'padded' => ["\t 0:one two/+==\r\n", '0:one two/+==', true],
            'zero' => ['0', '0', true],
        ];
    }

    public function testEndpointUrl(): void
    {
        $this->values = ['serverside_tracking/destination' => 'ga4', 'serverside_tracking/sgtm_url' => 'https://sgtm.example.com/'];
        $this->assertSame('https://www.google-analytics.com/mp/collect', $this->getConfig()->getEndpointUrl());
        $this->assertSame('https://www.google-analytics.com/debug/mp/collect', $this->getConfig()->getEndpointUrl(null, true));

        $this->values['serverside_tracking/destination'] = 'sgtm';
        $this->assertSame('https://sgtm.example.com/mp/collect', $this->getConfig()->getEndpointUrl());

        $this->values['serverside_tracking/sgtm_url'] = 'http://sgtm.example.com';
        $this->assertSame('https://www.google-analytics.com/mp/collect', $this->getConfig()->getEndpointUrl());

        $this->values['serverside_tracking/sgtm_url'] = '';
        $this->assertSame('https://www.google-analytics.com/mp/collect', $this->getConfig()->getEndpointUrl());
    }

    #[DataProvider('getInternalSgtmUrls')]
    public function testEndpointUrlRejectsInternalHosts(string $sgtmUrl): void
    {
        $this->values = ['serverside_tracking/destination' => 'sgtm', 'serverside_tracking/sgtm_url' => $sgtmUrl];
        $this->assertSame('https://www.google-analytics.com/mp/collect', $this->getConfig()->getEndpointUrl());
    }

    public static function getInternalSgtmUrls(): array
    {
        return [
            ['https://127.0.0.1'],
            ['https://169.254.169.254/latest/meta-data'],
            ['https://10.0.0.1:8443'],
            ['https://[::1]'],
            ['https://localhost'],
            ['https://metadata.google.internal'],
            ['https://intranet'],
        ];
    }

    public function testEventsAndSuppression(): void
    {
        $this->values = [
            'serverside_tracking/enabled' => '1',
            'serverside_tracking/measurement_id' => 'G-TEST',
            'serverside_tracking/api_secret' => 'resolved-token',
            'serverside_tracking/events' => 'refund,add_to_cart',
            'serverside_tracking/suppress_browser_purchase' => '1',
        ];

        $this->assertTrue($this->getConfig()->isEventEnabled('refund'));
        $this->assertFalse($this->getConfig()->isEventEnabled('purchase'));
        $this->assertFalse($this->getConfig()->suppressBrowserPurchase());

        $this->values['serverside_tracking/events'] = 'purchase';
        $this->assertTrue($this->getConfig()->suppressBrowserPurchase());
    }

    public function testRequireConsentOnlyWithActiveConsentResolver(): void
    {
        $this->values = ['serverside_tracking/require_consent' => '1'];
        $this->assertFalse($this->getConfig()->requireConsent());

        $this->values['consent/enabled'] = '1';
        $this->assertTrue($this->getConfig()->requireConsent());
    }

    public function testDefaults(): void
    {
        $this->values = [];
        $this->assertSame('order_place', $this->getConfig()->getPurchaseTrigger());
        $this->assertSame('cron', $this->getConfig()->getDispatchMode());
        $this->assertSame('ga4', $this->getConfig()->getDestination());
        $this->assertSame(1, $this->getConfig()->getMaxAttempts());
    }

    private function getConfig(): Config
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(function ($path) {
            return $this->values[str_replace('googletagmanager2/', '', $path)] ?? null;
        });
        $scopeConfig->method('isSetFlag')->willReturnCallback(function ($path) {
            return (bool)($this->values[str_replace('googletagmanager2/', '', $path)] ?? false);
        });

        $consentResolver = $this->createMock(ConsentResolverInterface::class);
        $consentResolver->method('isActive')->willReturnCallback(function () {
            return (bool)($this->values['consent/enabled'] ?? false);
        });

        return new Config($scopeConfig, $consentResolver, new SecureUrlValidator());
    }
}
