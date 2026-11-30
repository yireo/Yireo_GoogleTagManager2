import {configureHyvaGtm} from './lib/gtm-objects';
import {defineProductEventTests} from './lib/product-event-tests';

defineProductEventTests({title: 'GTM product events (Hyva)', configure: configureHyvaGtm, hyva: true});
