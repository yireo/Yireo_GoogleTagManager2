<?php

/**
 * GoogleTagManager2 plugin for Magento
 *
 * @author      Yireo (https://www.yireo.com/)
 * @copyright   Copyright 2018 Yireo (https://www.yireo.com/)
 * @license     Open Source License
 */
declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Config;

use Magento\Framework\App\State as AppState;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Cookie\Helper\Cookie as CookieHelper;
use Yireo\GoogleTagManager2\Config\Config;
use Yireo\GoogleTagManager2\Config\SecureUrlValidator;

class ConfigTest extends TestCase
{
    /**
     * @var array
     */
    private $settings = [];

    /**
     * @var string
     */
    private $deployMode = AppState::MODE_DEVELOPER;

    /**
     * @test
     * @covers Config::isEnabled
     */
    public function testIsEnabled()
    {
        $this->setScopeConfigValue('enabled', 0);
        $this->assertFalse($this->getTarget()->isEnabled());

        $this->deployMode = AppState::MODE_DEVELOPER;
        $this->setScopeConfigValue('id', 'dummy');
        $this->setScopeConfigValue('enabled', 1);
        $this->assertTrue($this->getTarget()->isEnabled());

        $this->deployMode = AppState::MODE_PRODUCTION;
        $this->setScopeConfigValue('id', 'dummy');
        $this->setScopeConfigValue('enabled', 1);
        $this->assertFalse($this->getTarget()->isEnabled());

        $this->deployMode = AppState::MODE_PRODUCTION;
        $this->setScopeConfigValue('id', 'GTM-1234');
        $this->setScopeConfigValue('enabled', 1);
        $this->assertTrue($this->getTarget()->isEnabled());
    }

    /**
     * @test
     * @covers Config::isDebug
     */
    public function testIsDebug()
    {
        $this->setScopeConfigValue('debug', 1);
        $this->assertEquals(true, $this->getTarget()->isDebug());

        $this->setScopeConfigValue('debug', 0);
        $this->assertEquals(false, $this->getTarget()->isDebug());
    }

    /**
     * @test
     * @covers Config::loadContainer
     */
    public function testLoadContainer()
    {
        $this->setScopeConfigValue('load_container', 1);
        $this->assertTrue($this->getTarget()->loadContainer());

        $this->setScopeConfigValue('load_container', 0);
        $this->assertFalse($this->getTarget()->loadContainer());
    }

    /**
     * @test
     * @covers Config::getId
     */
    public function testGetId()
    {
        $this->setScopeConfigValue('id', 42);
        $this->assertEquals(42, $this->getTarget()->getId());

        $this->setScopeConfigValue('id', null);
        $this->assertEquals(null, $this->getTarget()->getId());
    }

    /**
     * @test
     * @covers Config::getIds
     */
    public function testGetIds()
    {
        $this->setScopeConfigValue('id', 'GTM-1234');
        $this->assertEquals(['GTM-1234'], $this->getTarget()->getIds());

        $this->setScopeConfigValue('id', 'GTM-1234, GTM-5678');
        $this->assertEquals(['GTM-1234', 'GTM-5678'], $this->getTarget()->getIds());

        $this->setScopeConfigValue('id', '');
        $this->assertEquals([], $this->getTarget()->getIds());

        $this->setScopeConfigValue('id', null);
        $this->assertEquals([], $this->getTarget()->getIds());

        $this->setScopeConfigValue('id', 'GTM-1234,,');
        $this->assertEquals(['GTM-1234'], $this->getTarget()->getIds());

        $this->setScopeConfigValue('id', "GTM-1234, gtm-abc, test, GTM-, GTM-12\"><script>, GTM-AB CD, GTM-5678\t");
        $this->assertEquals(['GTM-1234', 'GTM-5678'], $this->getTarget()->getIds());

        $this->setScopeConfigValue('id', "GTM-1234\n");
        $this->assertEquals(['GTM-1234'], $this->getTarget()->getIds());
    }

    public function testIsEnabledRequiresValidIdInProductionMode()
    {
        $this->deployMode = AppState::MODE_PRODUCTION;
        $this->setScopeConfigValue('enabled', 1);

        $this->setScopeConfigValue('id', 'GTM-"><script>');
        $this->assertFalse($this->getTarget()->isEnabled());

        $this->setScopeConfigValue('id', 'test, GTM-ABC123');
        $this->assertTrue($this->getTarget()->isEnabled());
    }

    #[DataProvider('getGoogleTagmanagerUrlProvider')]
    public function testGetGoogleTagmanagerUrl(int $serverSide, ?string $url, string $expected)
    {
        $this->setScopeConfigValue('serverside_enabled', $serverSide);
        $this->setScopeConfigValue('serverside_gtm_url', $url);
        $this->assertSame($expected, $this->getTarget()->getGoogleTagmanagerUrl());
    }

    public static function getGoogleTagmanagerUrlProvider(): array
    {
        $default = 'https://www.googletagmanager.com';
        return [
            [0, 'https://gtm.example.com', $default],
            [1, null, $default],
            [1, '', $default],
            [1, 'https://gtm.example.com', 'https://gtm.example.com'],
            [1, ' https://gtm.example.com/path/ ', 'https://gtm.example.com/path'],
            [1, 'http://gtm.example.com', $default],
            [1, 'javascript:alert(1)//', $default],
            [1, 'https://gtm.example.com/\'+alert(1)+\'', $default],
            [1, 'https://127.0.0.1', $default],
            [1, 'https://[::1]', $default],
            [1, 'https://localhost', $default],
            [1, '//gtm.example.com', $default],
        ];
    }

    #[DataProvider('getOrderStatesForPurchaseEventProvider')]
    public function testGetOrderStatesForPurchaseEvent(int $serverSide, int $filterBrowser, ?string $states, array $expected)
    {
        $this->setScopeConfigValue('serverside_enabled', $serverSide);
        $this->setScopeConfigValue('order_states_filter_browser', $filterBrowser);
        $this->setScopeConfigValue('order_states_for_purchase_event', $states);
        $this->assertSame($expected, $this->getTarget()->getOrderStatesForPurchaseEvent());
        $this->assertSame($serverSide || $filterBrowser, $this->getTarget()->filterBrowserPurchaseByOrderState());
    }

    public static function getOrderStatesForPurchaseEventProvider(): array
    {
        return [
            [0, 0, 'processing,complete', []],
            [1, 0, 'processing,complete', ['processing', 'complete']],
            [0, 1, 'processing,complete', ['processing', 'complete']],
            [1, 1, 'processing, complete', ['processing', 'complete']],
            [0, 1, '', []],
            [0, 1, null, []],
            [1, 0, 'processing,,', ['processing']],
        ];
    }

    #[DataProvider('getEnvironmentQueryProvider')]
    public function testGetEnvironmentQuery($auth, $preview, string $expected)
    {
        $this->setScopeConfigValue('environment_auth', $auth);
        $this->setScopeConfigValue('environment_preview', $preview);
        $this->assertSame($expected, $this->getTarget()->getEnvironmentQuery());
    }

    public static function getEnvironmentQueryProvider(): array
    {
        return [
            'not configured' => [null, null, ''],
            'empty' => ['', '', ''],
            'only auth' => ['abc123', '', ''],
            'only preview' => ['', 'env-6', ''],
            'valid' => ['Ab_c-12', 'env-6', '&gtm_auth=Ab_c-12&gtm_preview=env-6&gtm_cookies_win=x'],
            'valid with whitespace' => [' Ab_c-12 ', ' env-6 ', '&gtm_auth=Ab_c-12&gtm_preview=env-6&gtm_cookies_win=x'],
            'invalid auth' => ["abc';alert(1)//", 'env-6', ''],
            'auth with query' => ['abc&foo=bar', 'env-6', ''],
            'invalid preview' => ['abc123', 'env-6&foo=bar', ''],
            'preview without number' => ['abc123', 'env-', ''],
            'preview with newline' => ['abc123', "env-6\n", '&gtm_auth=abc123&gtm_preview=env-6&gtm_cookies_win=x'],
        ];
    }

    public function testGetCustomerEavAttributeCodesSkipsDeniedAttributes()
    {
        $this->setScopeConfigValue('customer_eav_attributes', 'firstname,password_hash,email, rp_token ,lastname,');
        $this->assertSame(['firstname', 'lastname'], $this->getTarget()->getCustomerEavAttributeCodes());

        $this->setScopeConfigValue('customer_eav_attributes', null);
        $this->assertSame([], $this->getTarget()->getCustomerEavAttributeCodes());
    }

    /**
     * @test
     * @covers Config::getMaxTransactionValue
     */
    public function testGetMaxTransactionValue()
    {
        $this->setScopeConfigValue('max_transaction_value', null);
        $this->assertSame(0.0, $this->getTarget()->getMaxTransactionValue());

        $this->setScopeConfigValue('max_transaction_value', '0');
        $this->assertSame(0.0, $this->getTarget()->getMaxTransactionValue());

        $this->setScopeConfigValue('max_transaction_value', '1500.50');
        $this->assertSame(1500.5, $this->getTarget()->getMaxTransactionValue());
    }

    /**
     * @test
     * @covers Config::includeShippingInAdjustedValue
     */
    public function testIncludeShippingInAdjustedValue()
    {
        $this->setScopeConfigValue('include_shipping_in_adjusted_value', null);
        $this->assertFalse($this->getTarget()->includeShippingInAdjustedValue());

        $this->setScopeConfigValue('include_shipping_in_adjusted_value', '0');
        $this->assertFalse($this->getTarget()->includeShippingInAdjustedValue());

        $this->setScopeConfigValue('include_shipping_in_adjusted_value', '1');
        $this->assertTrue($this->getTarget()->includeShippingInAdjustedValue());
    }

    public function testUseParentSkuForConfigurableItemId()
    {
        $this->setScopeConfigValue('configurable_item_id', null);
        $this->assertFalse($this->getTarget()->useParentSkuForConfigurableItemId());

        $this->setScopeConfigValue('configurable_item_id', 'variant');
        $this->assertFalse($this->getTarget()->useParentSkuForConfigurableItemId());

        $this->setScopeConfigValue('configurable_item_id', 'parent');
        $this->assertTrue($this->getTarget()->useParentSkuForConfigurableItemId());
    }

    /**
     * @return Config
     */
    private function getTarget(): Config
    {
        $scopeConfig = $this->getScopeConfigMock();
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $cookieHelper = $this->getCookieHelperMock();
        $appState = $this->getAppState();
        return new Config($scopeConfig, $storeManager, $cookieHelper, $appState, new SecureUrlValidator());
    }

    /**
     * @return ScopeConfigInterface
     */
    private function getScopeConfigMock(): ScopeConfigInterface
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->will($this->returnCallback(function($path) {
            return $this->settings[$path] ?? null;
        }));

        /*
        $valueMap = [];
        foreach ($this->settings as $path => $value) {
            $valueMap[] = [$path, 'dfgdf', 'fsdfs', $value];
        }

        $scopeConfig->expects($this->any())->method('getValue')->will($this->returnValueMap($valueMap));
        */
        return $scopeConfig;
    }

    /**
     * @return CookieHelper
     */
    private function getCookieHelperMock(): CookieHelper
    {
        $cookieHelper = $this->createMock(CookieHelper::class);
        $cookieHelper->method('isCookieRestrictionModeEnabled')->willReturn(true);
        $cookieHelper->method('isUserNotAllowSaveCookie')->willReturn(false);
        return $cookieHelper;
    }

    /**
     * @return AppState
     */
    private function getAppState(): AppState
    {
        $appState = $this->createMock(AppState::class);
        $appState->method('getMode')->willReturn($this->deployMode);
        return $appState;
    }

    public function testIsConsent()
    {
        $this->skipWithoutConsentSupport();

        $this->setScopeConfigValue('enabled', 0, 'consent');
        $this->assertFalse($this->getTarget()->isConsent());

        $this->setScopeConfigValue('enabled', 1, 'consent');
        $this->assertTrue($this->getTarget()->isConsent());

        $this->setScopeConfigValue('enabled', 1, 'consent');
        $this->setScopeConfigValue('enabled', 0);
        $this->assertTrue($this->getTarget()->isConsent(), 'Consent flag must be independent of the GTM settings flag');
    }

    public function testGetPrivacyStatementUrl()
    {
        $this->skipWithoutConsentSupport();

        $this->setScopeConfigValue('privacy_statement_url', '/privacy-policy', 'consent');
        $this->assertSame('/privacy-policy', $this->getTarget()->getPrivacyStatementUrl());

        $this->setScopeConfigValue('privacy_statement_url', '', 'consent');
        $this->assertNull($this->getTarget()->getPrivacyStatementUrl());

        $this->setScopeConfigValue('privacy_statement_url', null, 'consent');
        $this->assertNull($this->getTarget()->getPrivacyStatementUrl());
    }

    public function testGetModuleConfigValueDefaultsToSettingsGroup()
    {
        $this->setScopeConfigValue('id', 'GTM-SETTINGS');
        $this->setScopeConfigValue('id', 'GTM-CONSENT', 'consent');
        $this->assertSame('GTM-SETTINGS', $this->getTarget()->getModuleConfigValue('id'));
        $this->assertSame('fallback', $this->getTarget()->getModuleConfigValue('unknown', 'fallback'));
    }

    public function testGetModuleConfigValueWithGroup()
    {
        $this->skipWithoutConsentSupport();

        $this->setScopeConfigValue('id', 'GTM-SETTINGS');
        $this->setScopeConfigValue('id', 'GTM-CONSENT', 'consent');
        $this->assertSame('GTM-CONSENT', $this->getTarget()->getModuleConfigValue('id', null, 'consent'));
    }

    private function skipWithoutConsentSupport(): void
    {
        if (!method_exists(Config::class, 'isConsent')) {
            $this->markTestSkipped('Consent support (PR #198) is not available');
        }
    }

    /**
     * @param string $path
     * @param mixed $value
     * @param string $group
     */
    private function setScopeConfigValue(string $path, $value, string $group = 'settings')
    {
        $path = 'googletagmanager2/' . $group . '/' . $path;
        $this->settings[$path] = $value;
    }
}
