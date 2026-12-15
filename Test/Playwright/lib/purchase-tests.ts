import {createHash} from 'node:crypto';
import {test, expect, configureGtm} from './gtm';
import {address, checkoutConfig, placeGuestOrder} from './checkout';

const product = {sku: 'gtm-purchase-event', name: 'GTM Purchase Product', price: 45, tax_class_id: 0};
const sha256 = (value: string) => createHash('sha256').update(value.trim().toLowerCase()).digest('hex');

export function definePurchaseTests({title, configure}: {title: string; configure: typeof configureGtm}) {
    test.describe(title, () => {
        test.beforeEach(async ({page}) => {
            await configure(page, {
                product,
                config: {
                    ...checkoutConfig,
                    'googletagmanager2/settings/use_base_currency': 0,
                    'googletagmanager2/settings/order_states_for_purchase_event': 'new,pending_payment,processing,complete',
                },
            });
            await placeGuestOrder(page, product.sku);
            await expect(page).toHaveURL(/\/checkout\/onepage\/success\/?$/);
        });

        test('pushes the purchase with the ordered item and totals, without replaying it on reload', async ({page, dataLayer}) => {
            const purchase = await dataLayer.event('purchase').toHaveValidEcommerce({requireQuantity: true});
            purchase.expectItemCount(1);
            purchase.expectItem({item_id: product.sku, item_name: product.name, price: product.price, quantity: 1});
            purchase.expectToMatch({ecommerce: {
                transaction_id: expect.stringMatching(/\S/),
                value: product.price,
                shipping: 5,
                tax: 0,
                payment_type: 'checkmo',
            }});
            await page.waitForLoadState('networkidle');
            await dataLayer.event('purchase').toBePushedTimes(1);

            await page.reload();
            await dataLayer.expectEnabled();
            await page.waitForLoadState('networkidle');
            await dataLayer.event('purchase').notToBePushed({wait: 0});
        });

        test('pushes enhanced conversion hashes without hashing empty values (BUG 4)', async ({dataLayer}) => {
            const purchase = await dataLayer.event('purchase').toBePushed();
            const hashes = {
                sha256_email_address: sha256(address.email),
                sha256_customer_telephone: sha256(address.telephone),
                sha256_customer_firstname: sha256(address.firstname),
                sha256_customer_lastname: sha256(address.lastname),
                sha256_customer_street: sha256(address.street.join(' ')),
                sha256_customer_city: sha256(address.city),
                sha256_customer_country: sha256(address.country_id),
                sha256_customer_postcode: sha256(address.postcode),
            };
            await dataLayer.expectEntry(hashes);
            await dataLayer.expectState(hashes);
            const state = await dataLayer.getState();
            const entries = await dataLayer.getEntries();
            const hashIndex = entries.findIndex(entry => entry.sha256_email_address === hashes.sha256_email_address);
            const purchaseIndex = entries.findIndex(entry =>
                entry.event === 'purchase' && entry.ecommerce?.transaction_id === purchase.get('ecommerce.transaction_id'));
            expect(hashIndex).toBeGreaterThanOrEqual(0);
            expect(hashIndex, 'Enhanced conversion hashes are available before the purchase event').toBeLessThan(purchaseIndex);
            expect(['', undefined], 'No billing region was provided').toContain(state.sha256_customer_region);
            const conversionHashes = Object.entries(state).filter(([key]) => key.startsWith('sha256_'));
            expect(conversionHashes.map(([, value]) => value), 'Empty source values must not be hashed').not.toContain(sha256(''));
        });
    });
}
