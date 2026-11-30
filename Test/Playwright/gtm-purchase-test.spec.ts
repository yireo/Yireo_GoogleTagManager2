import {configureGtm} from './lib/gtm-objects';
import {definePurchaseTests} from './lib/purchase-tests';

definePurchaseTests({title: 'GTM purchase (Luma)', configure: configureGtm});
