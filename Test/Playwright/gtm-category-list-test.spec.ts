import {configureGtm} from './lib/gtm-objects';
import {defineCategoryListTests} from './lib/category-list-tests';

defineCategoryListTests({title: 'GTM category list', configure: configureGtm});
