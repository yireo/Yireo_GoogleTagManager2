import {test, expect, configureHyvaGtm, placeGuestOrder} from './lib/gtm-objects';
import {Page} from '@playwright/test';

/**
 * Hyva variant of gtm-purchase-value-adjusted-test.spec.ts: Every configure call goes through configureHyvaGtm(), because the
 * configure endpoint falls back to Magento/luma when no theme is given.
 */

/**
 * Tests for the `value_adjusted` field of the `purchase` event (see PR #306)
 *
 * The order is placed through the guest REST API with the cookies of the browser, so this works with any
 * checkout (Luma, Hyva, Loki). QuoteManagement::placeOrder() stores the order in the checkout session, so
 * that the success page afterwards renders the purchase event for this order.
 *
 * Order: 1 x product (100.00), flat rate shipping (5.00), check / money order, no tax
 */
const SKU = 'gtm-value-adjusted-product';
const PRODUCT_PRICE = 100;
const SHIPPING_PRICE = 5;

async function configure(page: Page, config: Record<string, any>) {
    await configureHyvaGtm(page, {
        product: {sku: SKU, name: 'GTM Value Adjusted Product', price: PRODUCT_PRICE, tax_class_id: 0},
        config: {
            'carriers/flatrate/active': 1,
            'carriers/flatrate/type': 'O',
            'carriers/flatrate/price': SHIPPING_PRICE,
            'carriers/flatrate/handling_fee': 0,
            'payment/checkmo/active': 1,
            'googletagmanager2/settings/use_base_currency': 0,
            'googletagmanager2/settings/order_states_for_purchase_event': 'new,pending_payment,processing,complete',
            ...config,
        },
    });
}

test.describe('GTM purchase value_adjusted (Hyva)', function () {
    test('value_adjusted equals value when no maximum is set', async ({page, dataLayer}) => {
        await configure(page, {
            'googletagmanager2/settings/max_transaction_value': 0,
            'googletagmanager2/settings/include_shipping_in_adjusted_value': 0,
        });
        await placeGuestOrder(page, SKU);

        const purchase = await dataLayer.event('purchase').toBePushed();
        const ecommerce = purchase.getEcommerce()!;
        expect(ecommerce.value).toBe(PRODUCT_PRICE);
        expect(ecommerce.shipping).toBe(SHIPPING_PRICE);
        expect(ecommerce.value_adjusted).toBe(PRODUCT_PRICE);
    });

    test('value_adjusted is capped by the maximum, value is not', async ({page, dataLayer}) => {
        await configure(page, {
            'googletagmanager2/settings/max_transaction_value': 50,
            'googletagmanager2/settings/include_shipping_in_adjusted_value': 0,
        });
        await placeGuestOrder(page, SKU);

        const purchase = await dataLayer.event('purchase').toBePushed();
        const ecommerce = purchase.getEcommerce()!;
        expect(ecommerce.value).toBe(PRODUCT_PRICE);
        expect(ecommerce.value_adjusted).toBe(50);
    });

    test('value_adjusted includes shipping when enabled', async ({page, dataLayer}) => {
        await configure(page, {
            'googletagmanager2/settings/max_transaction_value': 0,
            'googletagmanager2/settings/include_shipping_in_adjusted_value': 1,
        });
        await placeGuestOrder(page, SKU);

        const purchase = await dataLayer.event('purchase').toBePushed();
        const ecommerce = purchase.getEcommerce()!;
        expect(ecommerce.value).toBe(PRODUCT_PRICE);
        expect(ecommerce.value_adjusted).toBe(PRODUCT_PRICE + SHIPPING_PRICE);
    });

    test('value_adjusted_currency contains the order currency', async ({page, dataLayer}) => {
        await configure(page, {
            'googletagmanager2/settings/max_transaction_value': 0,
            'googletagmanager2/settings/include_shipping_in_adjusted_value': 0,
        });
        await placeGuestOrder(page, SKU);

        const purchase = await dataLayer.event('purchase').toBePushed();
        const ecommerce = purchase.getEcommerce()!;
        expect(ecommerce.value_adjusted_currency).toBeTruthy();
        expect(ecommerce.value_adjusted_currency).toBe(ecommerce.currency);
    });
});
