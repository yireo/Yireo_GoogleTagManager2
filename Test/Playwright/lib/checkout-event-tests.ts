import type {Page} from '@playwright/test';
import {test, expect, configureGtm, addProductToCart, reloadCustomerSections} from './gtm';
import {checkoutConfig, createGuestCart, saveGuestPayment, saveGuestShipping} from './checkout';

const product = {sku: 'gtm-checkout-events', name: 'GTM Checkout Product', price: 42, tax_class_id: 0};

async function reloadCheckoutEvents(page: Page, section: 'cart' | 'gtm-checkout') {
    const loaded = page.waitForResponse(response => {
        const url = new URL(response.url());
        return url.pathname.includes('/customer/section/load') &&
            (section === 'cart' || url.searchParams.get('sections')?.split(',').includes(section) === true);
    }, {timeout: 10_000});
    const reload = section === 'cart'
        ? page.evaluate(() => {
            localStorage.removeItem('private_content_version');
            window.dispatchEvent(new CustomEvent('reload-customer-section-data'));
        })
        : reloadCustomerSections(page, [section]);
    const [response] = await Promise.all([loaded, reload]);
    expect(response.ok(), `Load ${section} with checkout events`).toBe(true);
    return (await response.json())[section];
}

export function defineCheckoutEventTests({title, configure, hyva}: {
    title: string;
    configure: typeof configureGtm;
    hyva: boolean;
}) {
    test.describe(title, () => {
        test.beforeEach(async ({page}) => {
            await configure(page, {product, config: checkoutConfig});
        });

        test('pushes begin_checkout when the checkout UI opens', async ({page, dataLayer}) => {
            await addProductToCart(page, 1, {sku: product.sku});
            await page.goto('/checkout/');
            const restoreLokiCheckout = !hyva && await page.locator('[x-title="LokiCheckout"]').count() > 0;
            try {
                if (hyva) {
                    test.skip(await page.locator('main [wire\\:id]').count() === 0, 'Hyvä Checkout UI is absent or this is the Luma fallback');
                } else {
                    if (restoreLokiCheckout) {
                        await configure(page, {config: {...checkoutConfig, 'loki_checkout/general/enable': 0}});
                        await page.goto('/checkout/');
                    }
                    await expect(page.locator('#checkout #shipping')).toBeVisible();
                }

                const event = await dataLayer.event('begin_checkout').toHaveValidEcommerce({requireQuantity: true});
                event.expectItem({item_sku: product.sku, quantity: 1});
                expect(event.get('ecommerce.value')).toBe(product.price);
            } finally {
                if (restoreLokiCheckout) {
                    await configure(page, {config: {...checkoutConfig, 'loki_checkout/general/enable': 1}});
                }
            }
        });

        for (const name of ['add_shipping_info', 'add_payment_info'] as const) {
            const sectionName = hyva ? 'cart' : 'gtm-checkout';
            const bug = name === 'add_shipping_info' ? 'missing REST shipping event' : 'payment items read from storefront cart';
            test(`pushes ${name} from the REST checkout through the ${sectionName} section (BUG: ${bug})`, async ({page, dataLayer}) => {
                if (hyva) {
                    // The cart section needs a storefront quote; a different quantity exposes any REST event using that quote.
                    await addProductToCart(page, 2, {sku: product.sku});
                }
                await page.goto('/');
                await dataLayer.expectEnabled();
                await page.waitForLoadState('networkidle');
                const cartId = await createGuestCart(page, product.sku);
                expect(await saveGuestShipping(page, cartId)).toMatchObject({
                    totals: {subtotal: product.price, shipping_amount: checkoutConfig['carriers/flatrate/price']},
                });
                if (name === 'add_payment_info') {
                    expect(await saveGuestPayment(page, cartId)).toBe(true);
                }
                const section = await reloadCheckoutEvents(page, sectionName);
                expect(section?.gtm_events, `${name} in customer section`).toMatchObject({
                    [`${name}_event`]: {event: name},
                });

                const event = await dataLayer.event(name).toHaveValidEcommerce({requireQuantity: true});
                event.expectItem({item_sku: product.sku, quantity: 1});
                expect(event.get('ecommerce.value')).toBe(product.price);
                if (name === 'add_shipping_info') {
                    expect(event.get('ecommerce.shipping_tier')).toBe('flatrate_flatrate');
                } else {
                    expect(event.get('ecommerce.payment_type')).toBe('checkmo');
                }
            });
        }
    });
}
