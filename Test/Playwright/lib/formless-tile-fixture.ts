import {execFileSync} from 'node:child_process';

function magentoPhp(script: string, ...args: string[]) {
    const root = process.env.MAGENTO_ROOT || '/tmp/magento';
    const container = process.env.PHP_CONTAINER?.trim();
    const php = ['-d', 'memory_limit=-1', '-r', `require 'app/bootstrap.php';
        $om = Magento\\Framework\\App\\Bootstrap::create(BP, $_SERVER)->getObjectManager();
        $path = 'cataloginventory/options/show_out_of_stock';
        ${script}`, '--', ...args];
    return container
        ? execFileSync('docker', ['exec', '-u', 'root', '-w', root, container, 'php', ...php], {encoding: 'utf8'})
        : execFileSync('php', php, {cwd: root, encoding: 'utf8'});
}

export function originalStockVisibility(): string | null {
    return JSON.parse(magentoPhp(String.raw`
        $resource = $om->get(Magento\Framework\App\ResourceConnection::class);
        $db = $resource->getConnection();
        $value = $db->fetchOne($db->select()->from($resource->getTableName('core_config_data'), 'value')
            ->where('path = ?', $path)->where('scope = ?', 'default')->where('scope_id = ?', 0));
        echo json_encode($value === false ? null : $value);
    `));
}

export function cleanFormlessTile(sku: string, visibility: string | null) {
    magentoPhp(String.raw`
        $om->get(Magento\Framework\App\State::class)->setAreaCode('adminhtml');
        $om->get(Magento\Framework\App\AreaList::class)->getArea('adminhtml')->load(Magento\Framework\App\Area::PART_CONFIG);
        try {
            $om->get(Magento\Catalog\Api\ProductRepositoryInterface::class)->deleteById($argv[1]);
        } catch (Magento\Framework\Exception\NoSuchEntityException) {
        } finally {
            $writer = $om->get(Magento\Framework\App\Config\Storage\WriterInterface::class);
            isset($argv[2]) ? $writer->save($path, $argv[2]) : $writer->delete($path);
            $om->get(Magento\Framework\App\Cache\Manager::class)->clean(['config', 'block_html', 'full_page']);
        }
    `, sku, ...(visibility === null ? [] : [visibility]));
}
