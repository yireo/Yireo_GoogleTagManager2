<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\Page;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\View\Result\PageFactory;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Yireo\GoogleTagManager2\ServerSide\OrderEventPublisher;
use Yireo\GoogleTagManager2\Test\Integration\FixtureTrait\ServerSideConfig;
use Yireo\GoogleTagManager2\Test\Integration\PageTestCase;

class CheckoutOnepageSuccessTest extends PageTestCase
{
    use ServerSideConfig;

    private ?CheckoutSession $checkoutSession = null;

    /**
     * @inheritdoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->checkoutSession = $this->_objectManager->create(CheckoutSession::class);
        $this->_objectManager->addSharedInstance($this->checkoutSession, CheckoutSession::class);
    }

    /**
     * @inheritdoc
     */
    protected function tearDown(): void
    {
        $this->_objectManager->removeSharedInstance(CheckoutSession::class);
        parent::tearDown();
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/enabled 1
     * @magentoConfigFixture current_store googletagmanager2/settings/method 1
     * @magentoConfigFixture current_store googletagmanager2/settings/id test
     * @magentoDbIsolation enabled
     * @magentoAppIsolation enabled
     * @magentoAppArea frontend
     * @magentoDataFixture Magento/Checkout/_files/orders.php
     * @return void
     */
    public function testSuccessPage()
    {
        $order = $this->getOrder();
        $checkoutSession = $this->_objectManager->get(CheckoutSession::class);
        $checkoutSession->setLastRealOrderId($order->getIncrementId());
        $checkoutSession->setLastRealOrder($order);

        $pageFactory = $this->_objectManager->create(PageFactory::class);
        $page = $pageFactory->create();
        $page->addHandle([
            'default',
            'checkout_onepage_success',
        ]);
        $page->getLayout()->generateXml();
        $page->getLayout()->generateElements();

        $block = $page->getLayout()->getBlock('yireo_googletagmanager2.data-layer');
        $this->assertNotFalse($block);

        $this->assertDataLayerEquals('Success Page', 'page_title');
        $this->assertDataLayerContains('sha256_email_address');
        $this->assertDataLayerContains('sha256_customer_telephone');
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/enabled 1
     * @magentoConfigFixture current_store googletagmanager2/settings/id test
     * @magentoDbIsolation enabled
     * @magentoAppIsolation enabled
     * @magentoAppArea frontend
     * @magentoDataFixture Magento/Checkout/_files/orders.php
     * @return void
     */
    public function testSuccessPagePurchaseEvent()
    {
        $this->loadSuccessPage();
        $this->assertDataLayerEventExists('purchase', 'purchase');
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/enabled 1
     * @magentoConfigFixture current_store googletagmanager2/settings/id test
     * @magentoDbIsolation enabled
     * @magentoAppIsolation enabled
     * @magentoAppArea frontend
     * @magentoDataFixture Magento/Checkout/_files/orders.php
     * @return void
     */
    public function testSuccessPageWithSuppressedBrowserPurchase()
    {
        $this->configureServerSide(['serverside_tracking/suppress_browser_purchase' => '1']);
        $this->clearOutbox();
        $order = $this->getOrder();
        $publisher = $this->objectManager->get(OrderEventPublisher::class);
        self::assertNotNull($publisher->publishPurchase($order));

        $this->loadSuccessPage($order);
        $this->assertArrayNotHasKey('purchase', $this->getEventsFromDataLayer());
    }

    /**
     * @magentoConfigFixture current_store googletagmanager2/settings/enabled 1
     * @magentoConfigFixture current_store googletagmanager2/settings/id test
     * @magentoDbIsolation enabled
     * @magentoAppIsolation enabled
     * @magentoAppArea frontend
     * @magentoDataFixture Magento/Checkout/_files/orders.php
     */
    public function testSuccessPagePurchaseFallsBackWithoutAnOutboxEntry(): void
    {
        $this->configureServerSide(['serverside_tracking/suppress_browser_purchase' => '1']);
        $this->clearOutbox();
        $order = $this->getOrder();

        $this->loadSuccessPage($order);
        $this->assertDataLayerEventExists('purchase', 'purchase');
        self::assertSame(
            $order->getIncrementId(),
            $this->getEventsFromDataLayer()['purchase']['ecommerce']['transaction_id']
        );
    }

    private function loadSuccessPage(?OrderInterface $order = null): void
    {
        $order = $order ?? $this->getOrder();
        $checkoutSession = $this->_objectManager->get(CheckoutSession::class);
        $checkoutSession->setLastRealOrderId($order->getIncrementId());
        $checkoutSession->setLastRealOrder($order);

        $page = $this->_objectManager->create(PageFactory::class)->create();
        $page->addHandle(['default', 'checkout_onepage_success']);
        $page->getLayout()->generateXml();
        $page->getLayout()->generateElements();
    }

    private function getOrder(): OrderInterface
    {
        $orderRepository = $this->objectManager->get(OrderRepositoryInterface::class);
        $searchCriteriaBuilder = $this->objectManager->get(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->setPageSize(1);
        $searchResult = $orderRepository->getList($searchCriteriaBuilder->create());
        $orders = $searchResult->getItems();
        $this->assertNotEmpty($orders);

        /** @var Order $order */
        $order = array_pop($orders);
        $this->assertNotEmpty($order);
        $this->assertNotEmpty($order->getId());
        return $order;
    }
}
