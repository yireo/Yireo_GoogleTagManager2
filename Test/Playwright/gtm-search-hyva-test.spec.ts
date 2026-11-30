import {configureHyvaGtm, expect} from './lib/gtm-objects';
import {defineSearchTests} from './lib/search-tests';

defineSearchTests({
    title: 'GTM search events (Hyva)',
    configure: configureHyvaGtm,
    prepareCustomer: async page => {
        const response = await page.request.get('/customer/section/load/?sections=customer');
        expect(response.ok(), 'Initialize the guest private-content session before searching').toBe(true);
    },
});
