<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Plugin;

use Magento\Framework\DataObject;
use Magento\Framework\View\Element\Template;
use PHPUnit\Framework\TestCase;
use Yireo\CspUtilities\Util\CspHashGenerator;
use Yireo\CspUtilities\Util\CspNonceGenerator;
use Yireo\CspUtilities\Util\InlineScriptMode;
use Yireo\CspUtilities\Util\ReplaceInlineScripts;
use Yireo\CspUtilities\Util\ScriptFinder;
use Yireo\CspUtilities\ViewModel\CspMarker;
use Yireo\GoogleTagManager2\Plugin\AddCspInlineScripts;

class AddCspInlineScriptsTest extends TestCase
{
    public function testSetsMarkerOnModuleBlock(): void
    {
        $cspMarker = new CspMarker();
        $block = $this->getBlock('yireo_googletagmanager2.script');

        $plugin = new AddCspInlineScripts($this->createMock(ReplaceInlineScripts::class), $cspMarker);
        $plugin->beforeToHtml($block);

        $this->assertSame($cspMarker, $block->getData('csp_marker'));
    }

    public function testSkipsMarkerOnOtherBlock(): void
    {
        $block = $this->getBlock('foo');

        $plugin = new AddCspInlineScripts($this->createMock(ReplaceInlineScripts::class), new CspMarker());
        $plugin->beforeToHtml($block);

        $this->assertFalse($block->hasData('csp_marker'));
    }

    public function testReplacesScriptsOfModuleBlock(): void
    {
        $replaceInlineScripts = $this->createMock(ReplaceInlineScripts::class);
        $replaceInlineScripts->expects($this->once())->method('replaceMarked')->with('<script></script>')->willReturn('replaced');

        $plugin = new AddCspInlineScripts($replaceInlineScripts, new CspMarker());

        $this->assertSame(
            'replaced',
            $plugin->afterToHtml($this->getBlock('yireo_googletagmanager2.script'), '<script></script>')
        );
    }

    public function testSkipsScriptsOfOtherBlock(): void
    {
        $replaceInlineScripts = $this->createMock(ReplaceInlineScripts::class);
        $replaceInlineScripts->expects($this->never())->method('replaceMarked');

        $plugin = new AddCspInlineScripts($replaceInlineScripts, new CspMarker());

        $this->assertSame('<script></script>', $plugin->afterToHtml($this->getBlock('foo'), '<script></script>'));
    }

    public function testOnlyScriptsWithMarkerOfCurrentRequestGetNonce(): void
    {
        $cspMarker = new CspMarker();
        $plugin = new AddCspInlineScripts($this->getReplaceInlineScripts($cspMarker), $cspMarker);
        $block = $this->getBlock('yireo_googletagmanager2.script');
        $plugin->beforeToHtml($block);

        $html = '<script ' . $cspMarker->getAttribute() . '>marked();</script>'
            . '<script>unmarked();</script>'
            . '<script data-csp-utilities="' . str_repeat('0', 32) . '">forged();</script>';

        $result = $plugin->afterToHtml($block, $html);

        $this->assertStringContainsString('<script nonce="abc123">marked();</script>', $result);
        $this->assertStringContainsString('<script>unmarked();</script>', $result);
        $this->assertStringContainsString(
            '<script data-csp-utilities="' . str_repeat('0', 32) . '">forged();</script>',
            $result
        );
        $this->assertSame(1, substr_count($result, 'nonce='));
        $this->assertStringNotContainsString($cspMarker->getToken(), $result);
    }

    public function testUnmarkedScriptsOfModuleBlockGetNoNonce(): void
    {
        $cspMarker = new CspMarker();
        $plugin = new AddCspInlineScripts($this->getReplaceInlineScripts($cspMarker), $cspMarker);
        $html = '<script>window.addEventListener(\'ga:trigger-event\', function () {});</script>';

        $block = $this->getBlock('yireo_googletagmanager2.hyva_checkout.data-layer.component');

        $this->assertSame($html, $plugin->afterToHtml($block, $html));
    }

    private function getReplaceInlineScripts(CspMarker $cspMarker): ReplaceInlineScripts
    {
        $cspNonceGenerator = $this->createMock(CspNonceGenerator::class);
        $cspNonceGenerator->method('getNonce')->willReturn('abc123');

        $inlineScriptMode = $this->createMock(InlineScriptMode::class);
        $inlineScriptMode->method('useNonces')->willReturn(true);
        $inlineScriptMode->method('useHashes')->willReturn(false);

        return new ReplaceInlineScripts(
            new ScriptFinder(),
            $cspNonceGenerator,
            $this->createMock(CspHashGenerator::class),
            $inlineScriptMode,
            $cspMarker
        );
    }

    private function getBlock(string $name): Template
    {
        $dataObject = new DataObject();
        $block = $this->createMock(Template::class);
        $block->method('getNameInLayout')->willReturn($name);
        $block->method('getData')->willReturnCallback(fn ($key = '') => $dataObject->getData($key));
        $block->method('hasData')->willReturnCallback(fn ($key = '') => $dataObject->hasData($key));
        $block->method('setData')->willReturnCallback(function ($key, $value = null) use ($dataObject, &$block) {
            $dataObject->setData($key, $value);
            return $block;
        });

        return $block;
    }
}
