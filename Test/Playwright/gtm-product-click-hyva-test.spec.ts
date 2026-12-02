import {randomUUID} from 'node:crypto';
import {test, expect, configureHyvaGtm} from './lib/gtm-objects';
import {cleanFormlessTile, originalStockVisibility} from './lib/formless-tile-fixture';

test.describe('GTM select_item on Hyva product tiles', function () {
    test('adds data-entity_id matching the product input to product tiles', async function ({page}) {
        await configureHyvaGtm(page, {sampleData: true});
        await page.goto('/sample-data.html');

        const tile = page.locator('.products form.product-item').first();
        await expect(tile).toHaveAttribute('data-entity_id', /^\d+$/);
        await expect(tile.locator('input[name="product"]')).toHaveValue((await tile.getAttribute('data-entity_id'))!);
    });

    test('pushes one select_item when navigating from a non-salable tile', async function ({page, dataLayer}) {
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
            const entityId = await tile.getAttribute('data-entity_id');

            await page.evaluate(() => {
                window.addEventListener('pagehide', () => {
                    const events = (window as any).dataLayer.filter((entry: {event?: string}) => entry.event === 'select_item');
                    sessionStorage.setItem('gtm-test-select-items', JSON.stringify(events));
                }, {once: true});
            });
            await tile.locator('a.product-item-link').click();
            await expect(page).toHaveURL(new RegExp(`/${product.sku}\\.html$`));
            await expect(page.getByRole('heading', {name: product.name, exact: true})).toBeVisible();

            const events = await page.evaluate(() => JSON.parse(sessionStorage.getItem('gtm-test-select-items') ?? 'null'));
            expect(events).toEqual([expect.objectContaining({
                ecommerce: {items: [expect.objectContaining({item_id: entityId})]},
            })]);
            expect(errors, 'Page errors').toEqual([]);
        } finally {
            cleanFormlessTile(sku, visibility);
        }
    });
});
