import {configureHyvaGtm} from './lib/gtm-objects';
import {definePurchaseTests} from './lib/purchase-tests';

definePurchaseTests({title: 'GTM purchase (Hyva)', configure: configureHyvaGtm});
