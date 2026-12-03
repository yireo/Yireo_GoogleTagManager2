<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Eris\ServerSide;

use Eris\Generators;
use Eris\TestTrait;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\SecureUrlValidator;
use Yireo\GoogleTagManager2\ServerSide\Config;
use Yireo\GoogleTagManager2\ServerSide\Consent\ConsentResolverInterface;

final class ApiSecretPropertyTest extends TestCase
{
    use TestTrait;

    public function testPaddingDoesNotChangeTheResolvedStoreSecret(): void
    {
        $padding = Generators::elements('', ' ', "\t", "\r\n", "\v\0");
        $consent = $this->createStub(ConsentResolverInterface::class);
        $validator = new SecureUrlValidator();

        $this->forAll(Generators::string(), $padding, $padding, Generators::choose(1, 100))
            ->then(function (string $body, string $left, string $right, int $storeId) use ($consent, $validator): void {
                $secret = 'A' . $body . 'Z';
                $scopeConfig = $this->createStub(ScopeConfigInterface::class);
                $scopeConfig->method('getValue')->willReturnMap([[
                    'googletagmanager2/serverside_tracking/api_secret',
                    ScopeInterface::SCOPE_STORE,
                    $storeId,
                    $left . $secret . $right,
                ]]);

                self::assertSame($secret, (new Config($scopeConfig, $consent, $validator))->getApiSecret($storeId));
            });
    }
}
