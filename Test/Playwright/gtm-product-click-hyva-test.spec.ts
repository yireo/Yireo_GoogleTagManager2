import {randomUUID} from 'node:crypto';
import {DataLayerEvent, test, expect, configureHyvaGtm} from './lib/gtm-objects';
import type {DataLayerEntry} from './lib/gtm-objects';
import {cleanFormlessTile, originalStockVisibility} from './lib/formless-tile-fixture';

test.describe('GTM select_item on Hyva product tiles', function () {
    test('tracks each click on a product tile with the mapped SKU', async function ({page, dataLayer}) {
        await configureHyvaGtm(page, {sampleData: true});
        await page.goto('/sample-data.html');

        const tile = page.locator('.products form.product-item').first();
        await expect(tile).toHaveAttribute('data-entity_id', /^\d+$/);
        const entityId = (await tile.getAttribute('data-entity_id'))!;
        await expect(tile.locator('input[name="product"]')).toHaveValue(entityId);

        const sku = await page.evaluate(productId =>
            (window as any)[`YIREO_GOOGLETAGMANAGER2_PRODUCT_DATA_ID_${productId}`]?.item_sku, entityId);
        expect(sku).toEqual(expect.any(String));
        const link = tile.locator('a.product-item-link');
        await link.evaluate(element => element.addEventListener('click', event => event.preventDefault()));
        await link.click();
        await link.click();

        for (const event of await dataLayer.event('select_item').toBePushedTimes(2)) {
            event.expectValidEcommerce({requireValue: false});
            event.expectItemCount(1);
            event.expectItem({item_id: sku});
        }
    });

    test('pushes one select_item with the mapped SKU when navigating from a non-salable tile', async function ({page, dataLayer}) {
        const sku = 'formless' + randomUUID().replace(/-/g, '');
        const product = {sku, name: sku, qty: 0, is_in_stock: false};
        const errors: string[] = [];
        page.on('pageerror', error => errors.push(error.message));

        await configureHyvaGtm(page);
        const visibility = originalStockVisibility();
        try {
            await configureHyvaGtm(page, {config: {'cataloginventory/options/show_out_of_stock': 1}});
            await configureHyvaGtm(page, {product});
            await page.goto(`/catalogsearch/result/?q=${sku}`);
            await dataLayer.expectEnabled();

            const tile = page.locator(`div.product-item[data-sku="${product.sku}"]`);
            await expect(tile).toHaveAttribute('data-entity_id', /^\d+$/);
            await expect(tile.locator('form, input[name="product"]')).toHaveCount(0);
            await page.evaluate(() => {
                window.addEventListener('pagehide', () => {
                    sessionStorage.setItem('gtm-test-select-items', JSON.stringify((window as any).dataLayer));
                }, {once: true});
            });
            await tile.locator('a.product-item-link').click();
            await expect(page).toHaveURL(new RegExp(`/${product.sku}\\.html$`));
            await expect(page.getByRole('heading', {name: product.name, exact: true})).toBeVisible();

            const entries: DataLayerEntry[] = await page.evaluate(() =>
                JSON.parse(sessionStorage.getItem('gtm-test-select-items') ?? '[]'));
            const events = entries.flatMap((entry, index) => entry.event === 'select_item'
                ? [new DataLayerEvent(entry, entries[index - 1])]
                : []);
            expect(events).toHaveLength(1);
            events[0].expectValidEcommerce({requireValue: false});
            events[0].expectItemCount(1);
            events[0].expectItem({item_id: sku, item_name: product.name});
            expect(errors, 'Page errors').toEqual([]);
        } finally {
            cleanFormlessTile(sku, visibility);
        }
    });
});
