<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\ServerSide\Context;

use Magento\Customer\Model\Session;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\ServerSide\Config;
use Yireo\GoogleTagManager2\ServerSide\Consent\ConsentResolverInterface;
use Yireo\GoogleTagManager2\ServerSide\Context\ContextCollector;
use Yireo\GoogleTagManager2\ServerSide\Context\CookieReader;

final class ContextCollectorTest extends TestCase
{
    private CookieReader&MockObject $cookieReader;
    private Session&MockObject $customerSession;
    private Config&MockObject $config;
    private ConsentResolverInterface&MockObject $consentResolver;
    private ContextCollector $collector;

    protected function setUp(): void
    {
        $this->cookieReader = $this->createMock(CookieReader::class);
        $this->customerSession = $this->createMock(Session::class);
        $this->config = $this->createMock(Config::class);
        $this->consentResolver = $this->createMock(ConsentResolverInterface::class);
        $this->collector = new ContextCollector(
            $this->cookieReader,
            $this->customerSession,
            $this->config,
            $this->consentResolver
        );
    }

    public function testCollectUsesCookiesAndStoreSpecificConsentForACustomer(): void
    {
        $consent = ['analytics_storage' => true, 'ad_storage' => false];
        $this->cookieReader->method('getClientId')->willReturn('1357924680.1720000000');
        $this->cookieReader->expects($this->once())->method('getSessionId')->with('G-STORE')
            ->willReturn('1720000001');
        $this->customerSession->method('getCustomerId')->willReturn(42);
        $this->config->expects($this->once())->method('getMeasurementId')->with(3)->willReturn('G-STORE');
        $this->consentResolver->expects($this->once())->method('getConsent')->with(3)->willReturn($consent);

        $context = $this->collector->collect(3);

        self::assertSame('1357924680.1720000000', $context->getClientId());
        self::assertSame('1720000001', $context->getSessionId());
        self::assertSame('42', $context->getUserId());
        self::assertSame($consent, $context->getConsent());
    }

    public function testCollectGeneratesAClientIdWhenNoGuestCookieIsPresent(): void
    {
        $this->cookieReader->method('getClientId')->willReturn(null);
        $this->cookieReader->method('getSessionId')->willReturn(null);
        $this->customerSession->method('getCustomerId')->willReturn(null);
        $this->consentResolver->method('getConsent')->willReturn(null);

        $context = $this->collector->collect();

        self::assertMatchesRegularExpression('/^\d{10}\.\d+$/', $context->getClientId());
        self::assertNull($context->getSessionId());
        self::assertNull($context->getUserId());
        self::assertNull($context->getConsent());
    }

    public function testCreateFallbackDoesNotReadCookiesSessionOrConsent(): void
    {
        $this->cookieReader->expects($this->never())->method('getClientId');
        $this->cookieReader->expects($this->never())->method('getSessionId');
        $this->customerSession->expects($this->never())->method('getCustomerId');
        $this->config->expects($this->never())->method('getMeasurementId');
        $this->consentResolver->expects($this->never())->method('getConsent');

        $context = $this->collector->createFallback('42');

        self::assertMatchesRegularExpression('/^\d{10}\.\d+$/', $context->getClientId());
        self::assertNull($context->getSessionId());
        self::assertSame('42', $context->getUserId());
        self::assertNull($context->getConsent());
    }
}
