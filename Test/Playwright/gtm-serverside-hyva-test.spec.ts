import {configureHyvaGtm} from './lib/gtm-objects';
import {defineServerSideTests} from './lib/serverside-tests';

defineServerSideTests({title: 'GTM server-side tracking (Hyva)', configureStore: configureHyvaGtm});
