<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Integration\Config\XmlConfig;

use DOMDocument;
use Magento\Framework\Config\Dom;
use Magento\Framework\Module\Dir;
use Magento\Framework\Module\Dir\Reader as ModuleDirectoryReader;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Config\XmlConfig\Reader;
use Yireo\GoogleTagManager2\Config\XmlConfig\SchemaLocator;

class ReaderTest extends TestCase
{
    public function testReadsDataLayerConfigurationAndValidatesShippedXml(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $configuration = $objectManager->get(Reader::class)->read();

        self::assertArrayHasKey('default', $configuration);
        self::assertIsArray($configuration['default']);
        self::assertArrayHasKey('events', $configuration);
        self::assertIsArray($configuration['events']);

        $etcDirectory = $objectManager->get(ModuleDirectoryReader::class)
            ->getModuleDir(Dir::MODULE_ETC_DIR, 'Yireo_GoogleTagManager2');
        $document = new DOMDocument();
        self::assertTrue($document->load($etcDirectory . '/data_layer.xml'));
        self::assertSame([], $this->validate($document, $objectManager->get(SchemaLocator::class)->getSchema()));
    }

    public function testSchemaRejectsUnexpectedDataLayerElement(): void
    {
        $document = new DOMDocument();
        self::assertTrue($document->loadXML('<data_layer><unexpected/></data_layer>'));

        $schema = Bootstrap::getObjectManager()->get(SchemaLocator::class)->getPerFileSchema();
        $errors = $this->validate($document, $schema);

        self::assertStringContainsString('unexpected', implode("\n", $errors));
    }

    private function validate(DOMDocument $document, string $schema): array
    {
        $previousErrorHandling = libxml_use_internal_errors();
        try {
            return Dom::validateDomDocument($document, $schema);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorHandling);
        }
    }
}
