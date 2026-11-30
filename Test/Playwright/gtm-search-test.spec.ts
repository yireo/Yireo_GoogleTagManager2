import {configureGtm, reloadCustomerSections} from './lib/gtm-objects';
import {defineSearchTests} from './lib/search-tests';

defineSearchTests({
    title: 'GTM search events',
    configure: configureGtm,
    refreshCustomer: page => reloadCustomerSections(page, ['customer']),
});
