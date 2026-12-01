<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\Plugin;

use Magento\Framework\App\ObjectManager;
use Magento\Framework\Interception\DefinitionInterface;
use Magento\Framework\Interception\PluginList\PluginList;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Block\Script;
use Yireo\GoogleTagManager2\Plugin\AddCspInlineScripts;

/**
 * @magentoAppArea frontend
 */
class AddCspInlineScriptsTest extends TestCase
{
    private const PLUGIN_NAME = 'Yireo_GoogleTagManager2::addCspInlineScripts';

    public function testPluginIsOnlyConfiguredOnScriptBlock(): void
    {
        $pluginList = ObjectManager::getInstance()->get(PluginList::class);

        $this->assertNotContains(self::PLUGIN_NAME, $this->getAfterPlugins($pluginList, Template::class));
        $this->assertContains(self::PLUGIN_NAME, $this->getAfterPlugins($pluginList, Script::class));
    }

    public function testPlainTemplateWithModuleNameIsUntouched(): void
    {
        $html = $this->render(Template::class, 'yireo_googletagmanager2.foo');
        $this->assertStringContainsString('<script>', $html);
        $this->assertStringNotContainsString('nonce=', $html);
    }

    public function testScriptBlockWithOtherNameIsUntouched(): void
    {
        $html = $this->render(Script::class, 'foo.yireo_googletagmanager2.bar');
        $this->assertStringNotContainsString('nonce=', $html);
    }

    public function testScriptBlockWithModuleNameGetsNonce(): void
    {
        $html = $this->render(Script::class, 'yireo_googletagmanager2.foo');
        $this->assertMatchesRegularExpression('/<script nonce="[^"]+">/', $html);
    }

    public function testOnlyMarkedScriptsOfScriptBlockGetNonce(): void
    {
        $plugin = ObjectManager::getInstance()->get(AddCspInlineScripts::class);
        $layout = ObjectManager::getInstance()->get(LayoutInterface::class);
        /** @var Script $block */
        $block = $layout->createBlock(Script::class, 'yireo_googletagmanager2.foo-' . uniqid());
        $plugin->beforeToHtml($block);

        $forged = '<script data-csp-utilities="' . str_repeat('0', 32) . '">forged();</script>';
        $html = '<script' . $block->getCspMarkerAttribute() . '>marked();</script>'
            . '<script>unmarked();</script>'
            . $forged;

        $result = $plugin->afterToHtml($block, $html);

        $this->assertMatchesRegularExpression('#<script nonce="[^"]+">marked\(\);</script>#', $result);
        $this->assertStringContainsString('<script>unmarked();</script>', $result);
        $this->assertStringContainsString($forged, $result);
        $this->assertSame(1, substr_count($result, 'nonce='));
    }

    private function getAfterPlugins(PluginList $pluginList, string $type): array
    {
        $next = (array)$pluginList->getNext($type, 'toHtml');

        return (array)($next[DefinitionInterface::LISTENER_AFTER] ?? []);
    }

    private function render(string $class, string $name): string
    {
        $layout = ObjectManager::getInstance()->get(LayoutInterface::class);
        /** @var Template $block */
        $block = $layout->createBlock($class, $name . '-' . uniqid());
        $block->setTemplate('Yireo_GoogleTagManager2::hyva/script-pusher.phtml'); // @phpstan-ignore-line

        return (string)$block->toHtml();
    }
}
