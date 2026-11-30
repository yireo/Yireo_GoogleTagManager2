import type {Page} from '@playwright/test';
import {test, expect, configureGtm} from './lib/gtm-objects';

const categoryUrl = '/gear/watches.html';
const productName = 'Didi Sport Watch';
const wrapperSelector = '[id^="product-item-info_"]';

async function openProductTile(page: Page) {
    await page.addInitScript(() => {
        document.addEventListener('click', event => event.preventDefault());
    });
    const response = await page.goto(categoryUrl);
    test.skip(response?.status() === 404, `Sample category "${categoryUrl}" is not available`);

    const link = page.locator('.product-items a.product-item-link').filter({hasText: productName});
    await expect(link).toBeVisible();
    await expect.poll(() => link.evaluate(element => {
        const require = (window as any).require;
        return !!(require?.defined?.('jquery') && require('jquery')._data(element, 'events')?.click?.length);
    }), {message: 'Luma product click handler to be bound'}).toBe(true);

    const id = await link.evaluate((element, selector) => element.closest(selector)?.id ?? '', wrapperSelector);
    expect(id).toMatch(/^product-item-info_\d+$/);
    return {link, id, entityId: id.slice('product-item-info_'.length)};
}

test.describe('GTM select_item on Luma product tiles', function () {
    test.beforeEach(async function ({page}) {
        await configureGtm(page, {config: {'googletagmanager2/settings/debug_clicks': 0}});
    });

    test('pushes select_item with the selected product entity ID', async function ({page, dataLayer}) {
        const {link, entityId} = await openProductTile(page);
        await link.click();

        const event = await dataLayer.event('select_item').toBePushed();
        event.expectItemCount(1);
        event.expectItem({item_id: entityId, item_sku: '24-WG02', item_name: productName});
    });

    for (const {label, invalidId} of [
        {label: 'has no matching wrapper', invalidId: null},
        {label: 'has a wrapper with a nonnumeric suffix (BUG 5)', invalidId: 'product-item-info_custom'},
    ]) {
        test(`does not throw or push select_item when the tile ${label}`, async function ({page, dataLayer}) {
            const errors: string[] = [];
            page.on('pageerror', error => errors.push(error.message));
            const {link, id, entityId} = await openProductTile(page);
            const wrapper = page.locator(`#${id}`);

            await wrapper.evaluate((element, replacement) => {
                if (replacement === null) {
                    element.removeAttribute('id');
                } else {
                    element.id = replacement;
                }
            }, invalidId);
            await link.click();
            expect(await dataLayer.event('select_item').count()).toBe(0);

            await link.evaluate((element, originalId) => {
                element.closest('.product-item-info')!.id = originalId;
            }, id);
            await link.click();
            await dataLayer.event('select_item').toHaveItem({item_id: entityId});
            expect(errors, 'Page errors').toEqual([]);
        });
    }
});
