import {configureGtm} from './lib/gtm-objects';
import {defineServerSideTests} from './lib/serverside-tests';

defineServerSideTests({title: 'GTM server-side tracking', configureStore: configureGtm});
