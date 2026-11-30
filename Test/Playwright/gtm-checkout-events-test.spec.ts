import {configureGtm} from './lib/gtm-objects';
import {defineCheckoutEventTests} from './lib/checkout-event-tests';

defineCheckoutEventTests({title: 'GTM checkout events (Luma)', configure: configureGtm, hyva: false});
