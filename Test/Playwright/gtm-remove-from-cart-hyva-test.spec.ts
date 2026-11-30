import {configureHyvaGtm} from './lib/gtm-objects';
import {defineRemoveFromCartTests} from './lib/remove-from-cart-tests';

defineRemoveFromCartTests({title: 'GTM remove from cart (Hyva)', configure: configureHyvaGtm, hyva: true});
