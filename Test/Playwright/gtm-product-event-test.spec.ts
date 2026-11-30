import {configureGtm} from './lib/gtm-objects';
import {defineProductEventTests} from './lib/product-event-tests';

defineProductEventTests({title: 'GTM product events (Luma)', configure: configureGtm});
