import {configureGtm} from './lib/gtm-objects';
import {defineDebugTests} from './lib/debug-tests';

defineDebugTests({title: 'GTM debug', configure: configureGtm, luma: true});
