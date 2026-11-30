import {configureHyvaGtm} from './lib/gtm-objects';
import {defineCheckoutEventTests} from './lib/checkout-event-tests';

defineCheckoutEventTests({title: 'GTM checkout events (Hyva)', configure: configureHyvaGtm, hyva: true});
