import type {Locator} from '@playwright/test';
import {test, expect, configureGtm, addProductToCart, reloadCustomerSections} from './gtm';

const product = {sku: 'gtm-remove-from-cart', name: 'GTM Remove From Cart Product', price: 25, tax_class_id: 0};

export function defineRemoveFromCartTests({title, configure, hyva}: {
    title: string;
    configure: typeof configureGtm;
    hyva: boolean;
}) {
    test.describe(title, () => {
        for (const surface of ['cart page', 'minicart'] as const) {
            test(`pushes exactly one remove_from_cart from the ${surface}`, async ({page, dataLayer}) => {
                await configure(page, {product});
                const lumaCartPage = !hyva && surface === 'cart page';
                if (lumaCartPage) {
                    await page.goto(`/${product.sku}.html`);
                    await page.getByRole('button', {name: 'Add to Cart', exact: true}).click();
                    await dataLayer.event('add_to_cart').toHaveItem({item_sku: product.sku, quantity: 1});
                } else {
                    await addProductToCart(page, 1, {sku: product.sku});
                }
                if (hyva) {
                    const response = await page.request.get('/customer/section/load/?sections=cart');
                    expect(response.ok(), 'Initialize Hyvä private content for the seeded cart').toBe(true);
                }
                await page.goto(surface === 'cart page' ? '/checkout/cart/' : '/');
                await dataLayer.expectEnabled();
                let remove: Locator;
                if (surface === 'minicart') {
                    if (!hyva) {
                        await reloadCustomerSections(page, ['cart']);
                    }
                    remove = hyva
                        ? page.getByRole('button', {name: `Remove product "${product.name}" from cart`})
                        : page.locator('#mini-cart .action.delete');
                    if (hyva) {
                        await page.locator('#menu-cart-icon').click();
                    } else {
                        await expect(async () => {
                            if (!await remove.isVisible()) {
                                await page.locator('.action.showcart').click();
                            }
                            await expect(remove).toBeVisible({timeout: 2_000});
                        }).toPass({timeout: 15_000});
                    }
                } else {
                    remove = hyva
                        ? page.getByRole('button', {name: `Remove ${product.name}`, exact: true})
                        : page.locator('#shopping-cart-table .action-delete');
                }
                if (lumaCartPage) {
                    await page.evaluate(() => new Promise<void>(resolve => {
                        (window as any).require(['mage/dataPost'], () => resolve());
                    }));
                }
                const removed = page.waitForResponse(response => {
                    const path = new URL(response.url()).pathname;
                    return response.request().method() === 'POST' &&
                        /\/checkout\/(?:cart\/delete|sidebar\/removeitem)(?:\/|$)/i.test(path);
                }, {timeout: 15_000});
                const cartReloaded = lumaCartPage
                    ? page.waitForResponse(response =>
                        response.request().isNavigationRequest() &&
                        response.request().method() === 'GET' &&
                        /\/checkout\/cart\/?$/.test(new URL(response.url()).pathname) &&
                        response.ok(), {timeout: 15_000})
                    : undefined;
                await remove.click();
                if (!hyva && surface === 'minicart') {
                    await page.getByRole('button', {name: 'OK', exact: true}).click();
                }
                expect((await removed).status()).toBeLessThan(400);
                if (cartReloaded) {
                    await cartReloaded;
                    await dataLayer.expectEnabled();
                    await page.waitForLoadState('networkidle');
                    if (await dataLayer.event('remove_from_cart').count() === 0) {
                        await reloadCustomerSections(page, ['cart']);
                    }
                }
                await expect(remove).toBeHidden();
                await dataLayer.event('remove_from_cart').toBePushed();
                await page.waitForLoadState('networkidle');
                const events = await dataLayer.event('remove_from_cart').all();
                expect(events).toHaveLength(1);
                events[0].expectValidEcommerce({requireQuantity: true});
                events[0].expectItem({item_sku: product.sku, quantity: 1});
            });
        }
    });
}
