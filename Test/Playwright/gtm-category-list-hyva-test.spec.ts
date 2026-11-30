import {configureHyvaGtm} from './lib/gtm-objects';
import {defineCategoryListTests} from './lib/category-list-tests';

defineCategoryListTests({title: 'GTM category list (Hyva)', configure: configureHyvaGtm});
