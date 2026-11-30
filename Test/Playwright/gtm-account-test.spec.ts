import {configureGtm, reloadCustomerSections} from './lib/gtm-objects';
import {defineAccountTests} from './lib/account-tests';

defineAccountTests({
    title: 'GTM account events',
    configure: configureGtm,
    openAccountMenu: async page => {
        await page.locator('.panel.header .customer-welcome [data-action="customer-menu-toggle"]').click();
    },
    signOut: page => page.locator('.panel.header .customer-welcome').getByRole('link', {name: 'Sign Out', exact: true}),
    reloadCustomer: page => reloadCustomerSections(page, ['customer']),
});
