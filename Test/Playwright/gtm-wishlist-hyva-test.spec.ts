import {configureHyvaGtm} from './lib/gtm-objects';
import {defineWishlistTests} from './lib/wishlist-tests';

defineWishlistTests({
    title: 'GTM wishlist events (Hyva)',
    configure: configureHyvaGtm,
    wishlistAction: page => page.getByRole('button', {name: 'Add to Wish List', exact: true}),
});
