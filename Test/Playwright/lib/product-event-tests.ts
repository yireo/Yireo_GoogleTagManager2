import {Page} from '@playwright/test';
import {test, expect, configureGtm} from './gtm';
import {DataLayer} from './data-layer';

const product = {sku: 'gtm-product-event', name: 'GTM Product Event', price: 37.5, tax_class_id: 0};

const tierPriceProduct = {
    sku: 'gtm-tier-price',
    name: 'GTM Tier Price Product',
    price: 13,
    tax_class_id: 0,
    tier_prices: [{qty: 10, price: 3}, {qty: 20, price: 2}],
};

const taxableProduct = {sku: 'gtm-taxable-100', name: 'GTM Taxable 100', price: 100, tax_class_id: 2};

const taxRule = {rate: 21, country: 'US'};

const configurableProduct = {
    sku: 'loki-sample-spider-man-hoodie',
    variantSku: 'loki-sample-spider-man-hoodie-black-m',
    options: {'Hero Size': 'M', 'Hero Color': 'Black'},
};

async function selectProductOption(page: Page, label: string, optionText: string) {
    const select = page.getByRole('combobox', {name: new RegExp(`^${label}\\b`)});
    const option = select.locator('option', {hasText: new RegExp(`^\\s*${optionText}\\b`)}).first();
    await expect(option).toBeAttached();
    await select.selectOption((await option.getAttribute('value'))!);
}

async function addToCartFromProductPage(
    page: Page,
    dataLayer: DataLayer,
    sku: string,
    quantity: number,
    options: Record<string, string> = {}
) {
    await page.goto(`/${sku}.html`);
    await dataLayer.event('view_item').toBePushed();
    for (const [label, optionText] of Object.entries(options)) {
        await selectProductOption(page, label, optionText);
    }
    const qty = page.locator('input[name="qty"]:visible');
    await qty.fill(String(quantity));
    await qty.press('Tab');
    const add = page.waitForResponse(response =>
        response.request().method() === 'POST' && /\/checkout\/cart\/add(?:\/|$)/.test(new URL(response.url()).pathname));
    await page.getByRole('button', {name: 'Add to Cart', exact: true}).click();
    expect((await add).status()).toBeLessThan(400);
    await dataLayer.event('add_to_cart').toBePushed();
    await page.waitForLoadState('networkidle');

    const events = await dataLayer.event('add_to_cart').all();
    expect(events, 'One push per successful add-to-cart action').toHaveLength(1);
    events[0].expectValidEcommerce({requireQuantity: true});
    return events[0];
}

export function defineProductEventTests({title, configure, hyva = false}: {
    title: string;
    configure: typeof configureGtm;
    hyva?: boolean;
}) {
    test.describe(title, () => {
        test.beforeEach(async ({page}) => {
            await configure(page, {product});
            await page.goto(`/${product.sku}.html`);
        });

        test('pushes view_item with the product SKU and numeric price', async ({dataLayer}) => {
            const event = await dataLayer.event('view_item').toHaveValidEcommerce();
            event.expectItemCount(1);
            event.expectItem({item_id: product.sku, item_name: product.name, price: product.price});
            expect(event.get('ecommerce.value')).toBe(product.price);
        });

        test('pushes identical successful cart additions once each', async ({page, dataLayer}) => {
            await dataLayer.event('view_item').toBePushed();
            const button = page.getByRole('button', {name: 'Add to Cart', exact: true});
            const events = [];
            const actionIds: string[] = [];
            if (hyva) {
                await page.addInitScript(() => {
                    window.addEventListener('private-content-loaded', event => {
                        const cart = (event as CustomEvent).detail?.data?.cart;
                        const id = cart?.gtm_events?.add_to_cart_event?.meta?.cart_action_id;
                        if (id) {
                            (window as any).__gtmTestCartAdd = {count: Number(cart.summary_count), id};
                        }
                    });
                });
            }
            for (const count of [1, 2]) {
                const add = page.waitForResponse(response =>
                    response.request().method() === 'POST'
                    && /\/checkout\/cart\/add(?:\/|$)/.test(new URL(response.url()).pathname));
                await button.click();
                expect((await add).status()).toBeLessThan(400);
                if (hyva) {
                    const cart = () => page.evaluate(() => (window as any).__gtmTestCartAdd);
                    await expect.poll(cart).toEqual({count, id: expect.stringMatching(/^[a-f0-9]{32}$/)});
                    actionIds.push((await cart()).id);
                }
                const additions = await dataLayer.event('add_to_cart').toBePushedTimes(hyva ? 1 : count);
                events.push(additions.at(-1)!);
            }

            if (hyva) {
                expect(new Set(actionIds).size).toBe(2);
            }
            expect(events[0].data).toEqual(events[1].data);
            for (const event of events) {
                event.expectValidEcommerce({requireQuantity: true});
                event.expectItem({item_id: product.sku, price: product.price, quantity: 1});
                expect(event.data).not.toHaveProperty('meta');
            }
        });

        for (const quantity of [1, 2]) {
            test(`pushes exactly one valid add_to_cart for quantity ${quantity}${hyva ? '' : ' (BUG 3)'}`, async ({page, dataLayer}) => {
                await dataLayer.event('view_item').toBePushed();
                const button = page.getByRole('button', {name: 'Add to Cart', exact: true});
                if (quantity !== 1) {
                    const qty = page.locator('input[name="qty"]:visible');
                    await qty.fill(String(quantity));
                    await qty.press('Tab');
                }
                const add = page.waitForResponse(response =>
                    response.request().method() === 'POST' && /\/checkout\/cart\/add(?:\/|$)/.test(new URL(response.url()).pathname));
                await button.click();
                expect((await add).status()).toBeLessThan(400);
                await expect(page.getByText(/You added .* to your shopping cart/i).first()).toBeVisible();
                await dataLayer.event('add_to_cart').toBePushed();
                await page.waitForLoadState('networkidle');

                const events = await dataLayer.event('add_to_cart').all();
                expect(events, 'One push per successful add-to-cart action').toHaveLength(1);
                await dataLayer.expectEventOrder(['view_item', 'add_to_cart']);
                const [event] = events;
                event.expectValidEcommerce({requireQuantity: true});
                event.expectItemCount(1);
                event.expectItem({item_id: product.sku, price: product.price, quantity});
                expect(event.get('ecommerce.value')).toBe(quantity * product.price);
            });
        }
    });

    test.describe(`${title}: tier prices`, () => {
        test.beforeEach(async ({page}) => {
            await configure(page, {product: tierPriceProduct});
        });

        test('add_to_cart uses the tier price of the cart line when adding the same product twice', async ({page, dataLayer}) => {
            const first = await addToCartFromProductPage(page, dataLayer, tierPriceProduct.sku, 10);
            first.expectItem({item_id: tierPriceProduct.sku, price: 3, quantity: 10});
            expect(first.get('ecommerce.value')).toBe(30);

            const second = await addToCartFromProductPage(page, dataLayer, tierPriceProduct.sku, 10);
            second.expectItem({item_id: tierPriceProduct.sku, price: 2, quantity: 10});
            expect(second.get('ecommerce.value')).toBe(20);
        });
    });

    for (const {mode, price} of [
        {mode: 'incl', price: 121},
        {mode: 'excl', price: 100},
        {mode: 'display', price: 100},
    ]) {
        test.describe(`${title}: item price tax mode "${mode}" with prices excluding tax in the catalog`, () => {
            test.beforeEach(async ({page}) => {
                await configure(page, {
                    product: taxableProduct,
                    taxRule,
                    config: {
                        'googletagmanager2/settings/item_price_tax_mode': mode,
                        'tax/calculation/price_includes_tax': 0,
                        'tax/display/type': 1,
                        'tax/defaults/country': taxRule.country,
                    },
                });
            });

            test.afterEach(async ({page}) => {
                await configure(page, {taxRule: false});
            });

            test(`view_item, add_to_cart and view_cart use the price ${price}`, async ({page, dataLayer}) => {
                await page.goto(`/${taxableProduct.sku}.html`);
                const viewItem = await dataLayer.event('view_item').toHaveValidEcommerce();
                viewItem.expectItem({item_id: taxableProduct.sku, price});
                expect(viewItem.get('ecommerce.value')).toBe(price);

                const addToCart = await addToCartFromProductPage(page, dataLayer, taxableProduct.sku, 2);
                addToCart.expectItem({item_id: taxableProduct.sku, price, quantity: 2});
                expect(addToCart.get('ecommerce.value')).toBe(2 * price);

                await page.goto('/checkout/cart/');
                const viewCart = await dataLayer.event('view_cart').toHaveValidEcommerce({requireQuantity: true});
                viewCart.expectItem({item_id: taxableProduct.sku, price, quantity: 2});
                expect(viewCart.get('ecommerce.value')).toBe(2 * taxableProduct.price);
            });
        });
    }

    for (const {mode, itemId} of [
        {mode: 'variant', itemId: configurableProduct.variantSku},
        {mode: 'parent', itemId: configurableProduct.sku},
    ]) {
        test.describe(`${title}: configurable product with item_id mode "${mode}"`, () => {
            test.describe.configure({timeout: 120_000});
            test.beforeEach(async ({page}) => {
                await configure(page, {
                    sampleData: true,
                    config: {'googletagmanager2/settings/configurable_item_id': mode},
                }, 90_000);
            });

            test('add_to_cart and view_cart contain the chosen variant as item_variant', async ({page, dataLayer}) => {
                const addToCart = await addToCartFromProductPage(
                    page,
                    dataLayer,
                    configurableProduct.sku,
                    1,
                    configurableProduct.options
                );
                addToCart.expectItem({item_id: itemId, item_variant: configurableProduct.variantSku, quantity: 1});

                await page.goto('/checkout/cart/');
                const viewCart = await dataLayer.event('view_cart').toHaveValidEcommerce({requireQuantity: true});
                viewCart.expectItem({
                    item_id: itemId,
                    item_sku: configurableProduct.variantSku,
                    item_variant: configurableProduct.variantSku,
                });
            });
        });
    }
}
