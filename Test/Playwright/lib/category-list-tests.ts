import {configureGtm, expect, test} from './gtm-objects';
import {categoryProductLinks} from './watches-category';

const categoryUrl = '/sample-data.html';

export function defineCategoryListTests({title, configure}: {title: string; configure: typeof configureGtm}) {
    test.describe(title, function () {
        test('limits tracked products and indexes them in storefront order', async function ({page, dataLayer}) {
            const limit = 2;
            await configure(page, {sampleData: true, config: {'googletagmanager2/settings/category_products': limit}});
            expect((await page.goto(categoryUrl))?.ok()).toBe(true);

            const productLinks = page.locator(categoryProductLinks);
            await expect(productLinks.nth(limit), 'The storefront list exceeds the GTM limit').toBeVisible();
            const names = await productLinks.allTextContents();
            const expected = names.slice(0, limit).map((name, index) => ({
                item_name: name.trim(),
                index: index + 1,
            }));

            const event = await dataLayer.event('view_item_list').toHaveValidEcommerce({
                requireValue: false,
                requireQuantity: true,
                minItems: limit,
            });
            expect(event.getItems()).toMatchObject(expected);
            for (const item of event.getItems()) {
                expect(item.item_list_id).toMatch(/^\d+$/);
            }
            await dataLayer.expectEntry({products: expected});
            await dataLayer.expectState({products: expected});
        });

        test('uses category as page_type on a category page', async function ({page, dataLayer}) {
            await configure(page, {sampleData: true});
            expect((await page.goto(categoryUrl))?.ok()).toBe(true);

            await dataLayer.expectState({page_type: 'category'});
        });
    });
}
