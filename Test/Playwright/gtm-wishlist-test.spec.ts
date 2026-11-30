import {configureGtm, reloadCustomerSections} from './lib/gtm-objects';
import {defineWishlistTests} from './lib/wishlist-tests';

defineWishlistTests({
    title: 'GTM wishlist events',
    configure: configureGtm,
    wishlistAction: page => page.locator('.product-info-main').getByRole('link', {name: /Add to Wish List$/i}),
    reloadCustomer: page => reloadCustomerSections(page, ['customer']),
});
