import type {Page} from '@playwright/test';
import {test} from './gtm';
import type {ConfigurePayload} from './gtm';

export function defineSearchTests({title, configure, prepareCustomer, refreshCustomer}: {
    title: string;
    configure: (page: Page, payload?: ConfigurePayload) => Promise<void>;
    prepareCustomer?: (page: Page) => Promise<void>;
    refreshCustomer?: (page: Page) => Promise<void>;
}) {
    test.describe(title, function () {
        test('pushes the search term and identifies the search result page', async function ({page, dataLayer}) {
            const searchTerm = 'Didi';
            await configure(page);
            await prepareCustomer?.(page);
            await page.goto(`/catalogsearch/result/?q=${encodeURIComponent(searchTerm)}`);

            await dataLayer.expectState({page_type: 'catalogsearch/result/index'});
            await refreshCustomer?.(page);
            const event = await dataLayer.event('view_search_result').toMatch({search_term: searchTerm});
            event.expectNoEcommerce();
        });
    });
}
