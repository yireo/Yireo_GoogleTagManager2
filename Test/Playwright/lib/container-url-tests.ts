import {configureGtm, expect, GTM_ID, test} from './gtm-objects';

const customHost = 'playwright.googletagmanager.com';
const customBaseUrl = `https://${customHost}/preview`;

export function defineContainerUrlTests({title, configure}: {title: string; configure: typeof configureGtm}) {
    test.describe(title, function () {
        test('loads gtm.js with the configured environment query', async function ({page, dataLayer}) {
            const auth = 'Playwright_auth-12';
            const preview = 'env-6';
            await configure(page, {config: {
                'googletagmanager2/settings/environment_auth': auth,
                'googletagmanager2/settings/environment_preview': preview,
            }});

            await page.goto('/');
            await dataLayer.expectContainerLoaded(GTM_ID);

            const params = dataLayer.containerRequests.map(request => new URL(request))
                .filter(url => url.pathname.endsWith('/gtm.js'))
                .map(url => Object.fromEntries(url.searchParams));
            expect(params).toContainEqual(expect.objectContaining({
                id: GTM_ID,
                gtm_auth: auth,
                gtm_preview: preview,
                gtm_cookies_win: 'x',
            }));
        });

        test.describe('custom container', function () {
            test.use({gtmContainerHost: customHost});

            test('requests gtm.js from the configured server-side host and path', async function ({page, dataLayer}) {
                await configure(page, {config: {
                    'googletagmanager2/settings/serverside_enabled': 1,
                    'googletagmanager2/settings/serverside_gtm_url': `${customBaseUrl}/`,
                }});

                await page.goto('/');
                await dataLayer.expectContainerLoaded(GTM_ID);

                const scripts = dataLayer.containerRequests.filter(request => new URL(request).pathname.endsWith('/gtm.js'));
                expect(scripts).toEqual([`${customBaseUrl}/gtm.js?id=${GTM_ID}`]);
            });
        });
    });
}
