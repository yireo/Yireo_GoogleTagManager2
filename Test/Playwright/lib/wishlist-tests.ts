import type {Locator, Page} from '@playwright/test';
import {test, expect} from './gtm';
import type {ConfigurePayload} from './gtm';
import {createCustomer, loginCustomer} from './customer';

export function defineWishlistTests({title, configure, wishlistAction, reloadCustomer}: {
    title: string;
    configure: (page: Page, payload?: ConfigurePayload) => Promise<void>;
    wishlistAction: (page: Page) => Locator;
    reloadCustomer?: (page: Page) => Promise<void>;
}) {
    const sku = 'gtm-wishlist-product';
    const name = 'GTM Wishlist Product';

    test.describe(title, function () {
        test('pushes exactly one add_to_wishlist for the selected product', async function ({page, dataLayer}) {
            const customer = createCustomer();
            await configure(page, {
                customer,
                product: {sku, name, price: 20},
                config: {'customer/startup/redirect_dashboard': 1, 'wishlist/general/active': 1},
            });
            await loginCustomer(page, customer);

            await page.goto(`/${sku}.html`);
            await expect(page.getByRole('heading', {name, exact: true})).toBeVisible();
            if (reloadCustomer) {
                await reloadCustomer(page);
                await page.evaluate(() => new Promise<void>(resolve => {
                    (window as any).require(['mage/dataPost'], () => resolve());
                }));
            }
            await dataLayer.expectState({customerLoggedIn: 1});
            const wishlistPost = page.waitForResponse(response =>
                response.request().method() === 'POST' && /\/wishlist\/index\/add(?:\/|$)/.test(new URL(response.url()).pathname),
                {timeout: 15_000}
            );
            await wishlistAction(page).click();
            expect((await wishlistPost).status()).toBeLessThan(400);

            await expect(page).toHaveURL(/\/wishlist(?:\/|$)/);
            await expect(page.getByRole('link', {name, exact: true}).first()).toBeVisible();
            if (reloadCustomer) {
                await page.waitForLoadState('networkidle');
                if (await dataLayer.event('add_to_wishlist').count() === 0) {
                    await reloadCustomer(page);
                }
            }
            const event = await dataLayer.event('add_to_wishlist').toHaveValidEcommerce({requireValue: false});
            event.expectItemCount(1);
            event.expectItem({item_id: sku, item_name: name});
            expect(await dataLayer.event('add_to_wishlist').count()).toBe(1);
        });
    });
}
