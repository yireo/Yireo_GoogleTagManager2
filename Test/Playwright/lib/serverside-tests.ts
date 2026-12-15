import {execFileSync} from 'node:child_process';
import {randomInt} from 'node:crypto';
import {lookup} from 'node:dns/promises';
import {resolve} from 'node:path';
import type {Page} from '@playwright/test';
import {test, expect, configureGtm} from './gtm';
import {placeGuestOrder} from './checkout';
import {Consent, consentConfig} from './consent';

/**
 * Tests for the browser side of server-side tracking: the consent cookie that is read by the server and the
 * suppression of the browser purchase event. The order is placed through the guest REST API.
 */
const SKU = 'gtm-serverside-product';

function serverSideConfig(config: Record<string, any> = {}): Record<string, any> {
    return {
        'carriers/flatrate/active': 1,
        'carriers/flatrate/type': 'O',
        'carriers/flatrate/price': 5,
        'payment/checkmo/active': 1,
        'googletagmanager2/serverside_tracking/enabled': 1,
        'googletagmanager2/serverside_tracking/destination': 'sgtm',
        'googletagmanager2/serverside_tracking/sgtm_url': 'https://analytics.example.invalid',
        'googletagmanager2/serverside_tracking/measurement_id': 'G-PLAYWRIGHT',
        'googletagmanager2/serverside_tracking/events': 'purchase,refund',
        'googletagmanager2/serverside_tracking/purchase_trigger': 'order_place',
        'googletagmanager2/serverside_tracking/dispatch_mode': 'cron',
        'googletagmanager2/serverside_tracking/require_consent': 0,
        ...config,
    };
}

async function configure(page: Page, configureStore: typeof configureGtm, config: Record<string, any>) {
    await configureStore(page, {
        product: {sku: SKU, name: 'GTM Server-Side Product', price: 50, tax_class_id: 0},
        config: serverSideConfig(config),
        secure_config: {'googletagmanager2/serverside_tracking/api_secret': 'playwright-secret'},
    });
}

async function getConsentCookie(page: Page): Promise<Record<string, boolean> | null> {
    const cookie = (await page.context().cookies()).find(cookie => cookie.name === 'yireo_gtm2_consent');
    return cookie ? JSON.parse(decodeURIComponent(cookie.value)) : null;
}

function runCompose(hersir: string, args: string[]): string {
    return execFileSync(hersir, ['docker-compose', ...args], {
        cwd: resolve(__dirname, '../../..'), encoding: 'utf8', timeout: 30_000,
    });
}

function readTestShop(hersir: string, args: string[]) {
    const output = runCompose(hersir, [
        'exec', '-T', '-w', '/tmp/magento', 'php-fpm', 'php',
        'vendor/yireo/magento2-googletagmanager2/Test/Playwright/lib/read-server-side-outbox.php',
        ...args,
    ]);
    const prefix = 'GTM_TEST_RESULT=';
    const result = output.split('\n').find(line => line.startsWith(prefix));
    if (!result) {
        throw new Error('The outbox reader returned no result');
    }

    return JSON.parse(result.slice(prefix.length));
}

async function assertLocalTestShop(hersir: string, baseURL: string): Promise<URL> {
    const url = new URL(baseURL);
    const configured = new URL(readTestShop(hersir, ['--base-url']));
    const port = runCompose(hersir, ['port', 'nginx', '443']).match(/:(\d+)$/m)?.[1];
    expect(port, 'Published HTTPS port for this module').toBeTruthy();
    expect(url.port || '443').toBe(port);
    expect(url.protocol).toBe('https:');
    expect(url.hostname).toBe(configured.hostname);
    const addresses = await lookup(url.hostname, {all: true});
    expect(addresses.length).toBeGreaterThan(0);
    expect(addresses.every(({address}) => address === '127.0.0.1' || address === '::1')).toBe(true);
    return configured;
}

async function routeHostStaticAssets(page: Page, configured: URL, baseURL: string): Promise<void> {
    const origin = new URL(baseURL).origin;
    if (configured.origin === origin) {
        return;
    }

    await page.route(
        url => url.origin === configured.origin && url.pathname.startsWith('/static/'),
        async route => {
            const url = new URL(route.request().url());
            const response = await route.fetch({url: new URL(url.pathname + url.search, origin).href});
            await route.fulfill({response});
        }
    );
}

export function defineServerSideTests({title, configureStore}: {title: string; configureStore: typeof configureGtm}) {
    test.describe(title, function () {
        test('mirrors an accepted consent into the consent cookie', async ({page}) => {
            await configureStore(page, {config: consentConfig()});
            const consent = new Consent(page);
            await page.goto('/');
            test.skip(!(await consent.isAvailable()), 'Consent banner is not available');

            expect(await getConsentCookie(page)).toBeNull();
            await consent.button('Accept All').click();

            await expect.poll(() => getConsentCookie(page)).toEqual({analytics: true, marketing: true, preferences: true});
        });

        test('mirrors a rejected consent into the consent cookie', async ({page}) => {
            await configureStore(page, {config: consentConfig()});
            const consent = new Consent(page);
            await page.goto('/');
            test.skip(!(await consent.isAvailable()), 'Consent banner is not available');

            await consent.button('Reject All').click();

            await expect.poll(() => getConsentCookie(page)).toEqual({analytics: false, marketing: false, preferences: false});
        });

        test('suppresses the browser purchase event when it is enqueued server-side', async ({page, dataLayer}) => {
            await configure(page, configureStore, {'googletagmanager2/serverside_tracking/suppress_browser_purchase': 1});
            await placeGuestOrder(page, SKU);

            await expect(page).toHaveURL(/\/checkout\/onepage\/success\/?$/);
            await dataLayer.expectState({page_type: 'checkout/onepage/success'});
            await dataLayer.event('purchase').notToBePushed({wait: 2000});
        });

        test('keeps the browser purchase event when suppression is disabled', async ({page, dataLayer}) => {
            await configure(page, configureStore, {'googletagmanager2/serverside_tracking/suppress_browser_purchase': 0});
            await placeGuestOrder(page, SKU);

            await dataLayer.event('purchase').toBePushed();
        });

        test('correlates a suppressed browser purchase and opt-in checkout events with the REST order', async ({
            page, dataLayer, baseURL,
        }) => {
            const hersir = process.env.GTM_TEST_HERSIR;
            test.skip(!hersir, 'Run on the Hersir host with GTM_TEST_HERSIR set to the Hersir executable');
            const configured = await assertLocalTestShop(hersir!, baseURL!);
            await routeHostStaticAssets(page, configured, baseURL!);
            await configure(page, configureStore, {
                'googletagmanager2/serverside_tracking/suppress_browser_purchase': 1,
                'googletagmanager2/serverside_tracking/events': 'purchase,refund,add_shipping_info,add_payment_info',
            });

            const sessionId = String(Math.floor(Date.now() / 1000));
            const clientId = `${randomInt(1_000_000_000, 10_000_000_000)}.${sessionId}`;
            await page.context().addCookies([
                {name: '_ga', value: `GA1.1.${clientId}`, url: baseURL!},
                {name: '_ga_PLAYWRIGHT', value: `GS1.1.${sessionId}.1.1.${sessionId}.0.0.0`, url: baseURL!},
            ]);
            const orderId = await placeGuestOrder(page, SKU);
            expect(orderId).toMatch(/^[1-9]\d*$/);
            await expect(page).toHaveURL(url =>
                url.origin === new URL(baseURL!).origin && /^\/checkout\/onepage\/success\/?$/.test(url.pathname)
            );
            await dataLayer.expectState({page_type: 'checkout/onepage/success'});

            const outbox = readTestShop(hersir!, [orderId, clientId]);
            expect(outbox.incrementId).toEqual(expect.any(String));
            expect(outbox.purchases).toEqual([{
                dedupKey: `purchase:${orderId}`,
                event: {
                    name: 'purchase',
                    params: {
                        transaction_id: outbox.incrementId,
                        session_id: Number(sessionId),
                    },
                    items: [{item_id: SKU, quantity: 1}],
                },
            }]);
            expect(outbox.checkoutEvents).toEqual(expect.arrayContaining([
                {name: 'add_shipping_info', params: expect.objectContaining({
                    shipping_tier: 'flatrate_flatrate',
                    session_id: Number(sessionId),
                })},
                {name: 'add_payment_info', params: expect.objectContaining({
                    payment_type: 'checkmo',
                    session_id: Number(sessionId),
                })},
            ]));

            await dataLayer.event('purchase').notToBePushed({wait: 2000});
        });
    });
}
