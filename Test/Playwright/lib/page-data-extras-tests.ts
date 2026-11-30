import {configureGtm, DataLayer, expect, test} from './gtm-objects';
import {openWatchesCategory} from './watches-category';

const query = '?gtm_page_data=1';

async function expectPageData(dataLayer: DataLayer, breadcrumb: string[], eventName: string) {
    const event = await dataLayer.event(eventName).toBePushed();
    expect(event.getEcommerce(), `${eventName} ecommerce payload`).toBeTruthy();

    const pageUrl = new URL(dataLayer.page.url());
    expect(pageUrl.search).toBe(query);
    await dataLayer.expectState({
        page_path: pageUrl.href,
        virtual_page: pageUrl.pathname,
        breadcrumb,
    });

    const entries = await dataLayer.getEntries();
    entries.forEach((entry, index) => {
        if (typeof entry?.event === 'string' && entry.ecommerce) {
            expect(entries[index - 1], `Reset immediately before ${entry.event}`).toEqual({ecommerce: null});
        }
    });
}

export function definePageDataExtrasTests({title, configure}: {title: string; configure: typeof configureGtm}) {
    test.describe(title, function () {
        test('pushes category URLs and breadcrumbs and resets ecommerce before page events', async function ({page, dataLayer}) {
            await configure(page);
            await openWatchesCategory(page, query);
            await expectPageData(dataLayer, ['Gear', 'Watches'], 'view_item_list');
        });

        test('pushes product URLs and breadcrumbs and resets ecommerce before page events', async function ({page, dataLayer}) {
            const product = {sku: 'gtm-page-data-product', name: 'GTM Page Data Product', url_key: 'gtm-page-data-product'};
            await configure(page, {product});
            const response = await page.goto(`/${product.url_key}.html${query}`);
            expect(response?.ok(), 'Configured product page response').toBe(true);
            await expectPageData(dataLayer, [product.name], 'view_item');
        });
    });
}
