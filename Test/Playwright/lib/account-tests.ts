import type {Locator, Page} from '@playwright/test';
import {test, expect} from './gtm';
import type {ConfigurePayload} from './gtm';
import {createCustomer, loginCustomer, registerCustomer} from './customer';

export function defineAccountTests({title, configure, openAccountMenu, signOut, reloadCustomer}: {
    title: string;
    configure: (page: Page, payload?: ConfigurePayload) => Promise<void>;
    openAccountMenu: (page: Page) => Promise<void>;
    signOut: (page: Page) => Locator;
    reloadCustomer?: (page: Page) => Promise<void>;
}) {
    const loginConfig = {'customer/startup/redirect_dashboard': 1};

    test.describe(title, function () {
        test('pushes login with the signed-in customer ID', async function ({page, dataLayer}) {
            const customer = createCustomer();
            await configure(page, {customer, config: loginConfig});
            await loginCustomer(page, customer);
            if (reloadCustomer) {
                await page.waitForLoadState('networkidle');
                if (await dataLayer.event('login').count() === 0) {
                    await reloadCustomer(page);
                }
            }

            const login = await dataLayer.event('login').toBePushed();
            login.expectNoEcommerce();
            const customerId = Number(login.get('customer.id'));
            expect(customerId).toBeGreaterThan(0);
            await expect.poll(async () => Number(await dataLayer.get('customerId'))).toBe(customerId);
        });

        test('pushes logout when the customer signs out', async function ({page, dataLayer}) {
            const customer = createCustomer();
            await configure(page, {customer, config: loginConfig});
            await loginCustomer(page, customer);
            if (reloadCustomer) {
                await page.waitForLoadState('networkidle');
                if (await dataLayer.get('customerLoggedIn') !== 1) {
                    await reloadCustomer(page);
                }
            }
            await dataLayer.expectState({customerLoggedIn: 1});

            await openAccountMenu(page);
            await signOut(page).click();
            await expect(page).toHaveURL(/\/customer\/account\/logoutSuccess\/?(?:\?.*)?$/i);
            if (reloadCustomer) {
                await page.waitForLoadState('networkidle');
                if (await dataLayer.event('logout').count() === 0) {
                    await reloadCustomer(page);
                }
            }
            const logout = await dataLayer.event('logout').toBePushed();
            logout.expectNoEcommerce();
        });

        test('pushes sign_up with the Standard method', async function ({page, dataLayer}) {
            await configure(page, {config: {...loginConfig, 'customer/create_account/confirm': 0}});
            await registerCustomer(page, createCustomer());
            if (reloadCustomer) {
                await page.waitForLoadState('networkidle');
                if (await dataLayer.event('sign_up').count() === 0) {
                    await reloadCustomer(page);
                }
            }

            const signup = await dataLayer.event('sign_up').toMatch({method: 'Standard'});
            signup.expectNoEcommerce();
        });
    });
}
