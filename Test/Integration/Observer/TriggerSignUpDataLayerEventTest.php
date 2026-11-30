<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\Observer;

use Magento\Framework\App\ObjectManager;
use Magento\Framework\Event\ManagerInterface;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\SessionDataProvider\CustomerSessionDataProvider;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\GetCustomer;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 */
final class TriggerSignUpDataLayerEventTest extends TestCase
{
    use GetCustomer;

    /**
     * @magentoDataFixture Magento/Customer/_files/customer.php
     */
    public function testCustomerRegistrationEventQueuesStandardSignUp(): void
    {
        $objectManager = ObjectManager::getInstance();
        $provider = $objectManager->get(CustomerSessionDataProvider::class);
        $provider->clear();

        $objectManager->get(ManagerInterface::class)->dispatch('customer_register_success', [
            'customer' => $this->getCustomer(),
        ]);

        self::assertSame(
            ['event' => 'sign_up', 'method' => 'Standard'],
            $provider->get()['sign_up_event'] ?? null
        );
    }
}
