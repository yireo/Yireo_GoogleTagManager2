import {configureHyvaGtm} from './lib/gtm-objects';
import {defineAccountTests} from './lib/account-tests';

defineAccountTests({
    title: 'GTM account events (Hyva)',
    configure: configureHyvaGtm,
    openAccountMenu: async page => {
        await page.locator('#customer-menu').click();
    },
    signOut: page => page.locator('#customer-menu').locator('..').getByRole('link', {name: 'Sign Out', exact: true}),
});
