import {test, expect, configureGtm} from './gtm';

const product = {sku: 'gtm-product-event', name: 'GTM Product Event', price: 37.5, tax_class_id: 0};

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
                const [event] = events;
                event.expectValidEcommerce({requireQuantity: true});
                event.expectItemCount(1);
                event.expectItem({item_id: product.sku, price: product.price, quantity});
                expect(event.get('ecommerce.value')).toBe(quantity * product.price);
            });
        }
    });
}
