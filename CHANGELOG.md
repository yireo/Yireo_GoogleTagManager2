# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [3.13.0] - 22 December 2026
### Changed
- Direct callers and subclasses must pass the new constructor dependencies: RequestQuantityProcessor for TriggerAddToCartDataLayerEvent, OutboxRepository for BrowserPurchaseSuppressor, and a store-scoped configuration reader for CreditmemoRefund.
- Category `item_list_id` values are now strings, and product-list `select_item` events use the mapped SKU when available.
- The GTM import guide now explains how to set the GA4 Measurement ID, preserve the Google Tag with a Merge import, and verify consent in Preview.

### Fixed
- Luma and Hyvä now track separate product-list clicks and add-to-cart actions even when their payloads are identical; replayed deliveries are still suppressed.
- Empty category lists no longer emit `view_item_list`, and Luma waits for a checkout payload before pushing the event.
- Add-to-cart tracking now normalizes localized quantities, preserves fractional quantities, and leaves shared product data unchanged.
- With immediate server-side purchase tracking, the checkout success page can fall back to browser tracking if the event was not queued. Delayed triggers are unchanged.
- Server-side GA4 events now count generated fields toward the parameter limit, send valid session IDs as positive integers, preserve fractional item quantities, and give ecommerce fields precedence over extra parameters.
- Server-side refunds now match lines to their original order items and respect the store's Include Coupon Code setting.
- Server-side storefront login tracking now waits for an authenticated customer session to avoid duplicate events.
- Both sample GTM containers now trigger only on exact ecommerce event names. Existing workspaces must update their triggers separately.

## [3.12.1] - 03 December 2026
### Fixed
- Server-side GA4 tracking now uses the API secret saved for the selected store without decrypting it a second time.

### Changed
- The server-side test command now explains that successful payload validation does not verify the API secret or confirm event delivery.
- The README clarifies that add-to-cart and remove-from-cart values follow the item price tax setting, while purchase value excludes tax and shipping.

## [3.12.0] - 02 December 2026
### Added
- Stores can now filter browser `purchase` events by order state without configuring a custom GTM container URL. The new filter is off by default.

### Fixed
- Leaving the order state selection empty now uses the default states instead of blocking every browser `purchase` event when filtering is active.

### Changed
- The README now explains how to include non-frontend product attributes through dependency injection.

## [3.11.0] - 02 December 2026
### Added
- Item prices can follow the store’s tax display setting (default), always exclude tax, or always include tax.
- Cart events for configurable products now include the selected SKU as `item_variant`. A new setting lets stores report the parent SKU as `item_id` without changing the default behavior.
- Purchase events can optionally include `new_customer` and `customer_lifetime_value` for signed-in customers.

### Fixed
- Product views, lists and clicks now report prices using the selected tax mode, even when catalog prices are entered and displayed with different tax settings.
- `add_to_cart` now uses the cart line’s unit price so adding more of the same item reports the applicable tier price. Zero-quantity lines no longer cause division by zero.
- Purchase and refund events now use the order store’s base-currency setting; refunds use the matching currency code and tax amount.
- Product click tracking on Luma and Hyvä ignores malformed product identifiers instead of throwing an error or tracking the wrong product.

### Changed
- Updated the setup guide to use the Google tag instead of the retired GA4 Configuration tag, and refreshed the Hyvä compatibility guidance.

## [3.10.10] - 01 December 2026
### Fixed
- `add_shipping_info` was missing and `add_payment_info` used the wrong cart items when shipping or payment information was saved through REST for another cart (like a guest cart)
- Luma product click tracking threw an error on product tiles without a numeric id (like `product-item-info_custom`)
- Item prices are now sent per unit after discount in every tax display mode, and in base currency when `use_base_currency` is enabled; cart items including tax now subtract the discount as well
- `add_payment_info` value now uses the subtotal after discount
- Enhanced conversions no longer hash empty customer values
- Consent default is always pushed, even with a corrupted stored consent choice or an unavailable localStorage (Safari private mode, sandboxed iframes)
- Identical events were pushed twice on Luma and Hyvä because the item index and null versus empty values differed
- Wrong cart item `index` values when several cart-based events were generated in one request (like a Hyvä Checkout Magewire update)

### Changed
- Declare the `Magento_Ui` dependency used by uiComponent scripts

## [3.10.9] - 25 November 2026
### Added
- Server-side tracking of ecommerce events via the GA4 Measurement Protocol or a server-side GTM URL (purchase and refund by default), with an outbox for deduplication and retries, cron or message queue dispatch, CLI commands, a configurable `user_id` and a pluggable consent resolver for third-party consent managers
- Consent mode banner for Luma and Hyvä with consent settings, privacy statement link, cookie-settings button and Dutch translations; the consent default is pushed before the GTM loader
- Support for GTM environments (`gtm_auth`, `gtm_preview`) (#307)
- Setting **Load GTM container script** (`load_container`) to push dataLayer events without inserting the container script, e.g. with a first-party Google tag gateway
- Setting to exclude coupon codes from events (`include_coupon`)
- CSP: mark inline scripts for Yireo_CspUtilities and pass the CSP nonce on to `gtm.js`; `strict-dynamic` documented (#315)

### Fixed
- Security: validate GTM container IDs, the container URL and the server-side GTM URL (HTTPS only, no internal hosts or IP literals, preventing SSRF)
- Security: HTML-safe JSON for all data layer output, so request data cannot break out of inline scripts, and invalid UTF-8 no longer breaks page rendering
- Security: never expose sensitive customer attributes (like `password_hash`, `rp_token`) in the data layer and redact personal data in debug logs
- Security: respect Magento cookie restriction mode before loading GTM and for server-side consent
- Security: bind SQL values in server-side repositories, only instantiate data layer classes implementing `TagInterface`, only resolve enabled and visible products and active categories from the request, skip GTM section data when GTM is disabled and limit the CSP plugin to module blocks
- Failing tracking no longer breaks placing an order, checkout steps, search results or the customer and cart sections
- Store-dependent data layer tags (like the currency code) no longer keep the value of the first store view that warmed the config cache (#320)
- `select_item` is pushed for Hyvä product tiles without a product input and on (advanced) search result pages (#256, #276, #318)
- `view_cart` with `allowed_events` on Luma and Hyvä (#296), empty coupon in `begin_checkout`, `gtm.js` loaded by a `mousemove` without movement, category product collection loaded before pagination (#311) and a TypeError when the search query is an array

## [3.10.8] - 09 October 2026
### Fixed
- Discount amount already includes shipping discount
- Prevent non-existing customer group dying (also mentioned in #312)
- Hyva: Strip internal `meta` data from events before pushing them to the dataLayer, like the Luma pusher already did
- Use `mousemove` instead of `mouseover` to detect user interaction, because `mouseover` already fires when content renders underneath a stationary cursor
- Do not load gtm.js if disabled or now GTM IDs are present
- Fix duplicate `view_cart` on Hyva cart page
- Remove background of sponsoring box for Nebula compat
- Switch from categoryListRepository to categoryCollection to load category data, causes a slight performance improvement
- Do not break the customer section when the customer group has no code
- Load the configured category EAV attributes (`category_eav_attributes`) again in the `CategoryProvider`
- Dispatch `catalog_category_load_after` for every category loaded by the `CategoryProvider`
- Do not subtract the shipping discount twice: `value`, `revenue` and `value_adjusted` were too low for orders with a discount on shipping

## [3.10.7] - 24 February 2026
### Fixed
- Hyva product-clicks sometimes not working because of missing parent
- Reset OrderItemDataMapper
- Created config setting to send Cart & Purchase data in base currency or store currency
- Added value and currency to `add_shipping_info` event
- Added value adjusted field in purchase DL

## [3.10.6] - 06 January 2026
### Fixed
- Add `loki_theme` support
- Update TUTORIAL.md to remove GA4 Measurement ID
- Update gtm-example.json
- Update measurementIdOverride value in JSON
- Add check for `allowed_events` length in script-pusher

## [3.10.5] - 01 December 2025
### Fixed
- Prevent JS errors even though parent ID will skip click tracking
- Other GitHub Action for PHPStan
- Allow dataLayerMapping DI type in all data mappers
- Explain DI types in README
- Fix view-cart event again
- Allow for DI config of `Yireo\GoogleTagManager2\Config\Source\ProductAttributes`

## [3.10.4] - 14 November 2025
### Fixed
- Fix typo of wrong setting of $product as category

## [3.10.3] - 22 October 2025
### Fixed
- Do not add products in event if category display mode does not show products @samicoman #266
- Make sure to trigger `view_cart` when collapsing minicart
- Make sure cart item price includes discount; Add discount, `price_excl_tax` and `price_incl_tax`
- Cart total should include discount
- Re-add `payment_method` not to break anything
- Rename `payment_method` to `payment_type` property #283
- Missing value & currency in `remove_from_cart` event #285
- Move logout event to onload event via XML layout handle `customer_account_logoutsuccess`
- Rename virtual logger to prevent DI code generation notice
- Fixes some more wrong escaping methods being used in frontend files.
- Update AddDataToCustomerSection.php
- Add more product click selectors for Hyvä

## [3.10.2] - 08 October 2025
### Fixed
- Fix wrong encoding

## [3.10.1] - 08 October 2025
### Fixed
- Allow CSP frame-src from googletagmanager.com

## [3.10.0] - 06 May 2025
### Moved
- Move Hyva Checkout compat into separate package
 
### Fixed
- Do not use custom product provider by default anymore

## [3.9.18] - 23 April 2025
### Fixed
- PHP 8.4 compatibility issues

## [3.9.17] - 17 March 2025
### Fixed
- Issue with js minify, script not loaded #269 @taoufiqaitali
- Fix type error when event name is empty #259

## [3.9.16] - 19 February 2025
### Fixed
- Make sure to apply Container URL to IFRAME URL as well #267 @rikwillems

## [3.9.15] - 6 January 2025
### Fixed
- Subtract shipping discount amount from shipping amount #248
- Subtract discount amount from subtotal

## [3.9.14] - 11 December 2024
### Fixed
- Add payment method to order data #258 @sprankhub
- Fix issue with multiple GTM IDs #257 @taoufiqaitali

## [3.9.13] - 12 November 2024
### Fixed
- Avoid calling function twice, data already exist #254 @taoufiqaitali
- Use price with currency instead base price #253 @florinm8
- Re-enable product details in category view #250

## [3.9.12] - 24 October 2024
### Fixed
- Move `Model/Config/` classes to `Config/`
- Add `Funding` label to backend configuration

## [3.9.11] - 22 October 2024
### Fixed
- Change default `category_products` to 100 because it makes more sense
- Change default `view_cart_on_mini_cart_expand_only` to 1 because it makes more sense

## [3.9.10] - 22 October 2024
### Fixed
- Only trigger `view_cart` event when there are items in the cart
- Allow multiple GTM IDs
- Fix GTM URL

## [3.9.9] - 22 October 2024
### Fixed
- Add new order state to `order_states_for_purchase_event` default
- New setting `googletagmanager2/settings/serverside_enabled`
- Only custom order states for `purchase` when Server-Side Tracking is enabled

## [3.9.8] - 12 September 2024
### Fixed
- Fix Uncaught TypeError: products.forEach is not a function #246 @nahall
- Allow configuring which order states should lead to `purchase` event

## [3.9.7] - 29 August 2024
### Fixed
- Only clean dataLayer.ecommerce, if new push actually contains ecommerce data

## [3.9.6] - 23 August 2024
### Fixed
- Move CSP logic to external module `Yireo_CspUtilities`

## [3.9.5] - 22 August 2024
### Fixed
- Revert back to hard-coded proxy #242

## [3.9.4] - 14 August 2024
### Fixed
- Guarantee `subtotal` is always float

## [3.9.3] - 2 August 2024
### Fixed
- Prevent `add_to_cart` from firing twice #236 @henk-hypershop @MaximGns
- Changed reported value from `grand_total` to `subtotal` in various events #240
- Use current category as `item_list_name` parameter #234 @marcinfr
- Only trigger `purchase` event when order is not canceled #227

## [3.9.2] - 4 July 2024
### Fixed
- Extend from SecureHtmlRenderer\Proxy to delay the instantiation #239 @hostep

## [3.9.1] - 1 July 2024
### Fixed
- Type Error in class AddCspInlineScripts with the Hyva Checkout #237

## [3.9.0] - 20 June 2024
### Added
- Added $secureRenderer, so CSP compliance #231 @jemoon @hostep @nige-one
- Added compatibility with older versions without SecureHtmlRenderer class

## [3.8.3] - 10 April 2024
### Fixed
- Remove translation with empty strings #228

## [3.8.2] - 6 April 2024
### Fixed
- Added customer address data to enhanced conversions #226 @JuulGr

## [3.8.1] - 22 March 2024
### Fixed
- Remove page layout directive from Hyva checkout
- Compat Magento latest with psr/log

## [3.8.0] - 15 March 2024
### Added
- Lazyload non-event (non-GA4) data from localStorage in Hyva #213

### Fixed
- Make sure `value` of event `purchase` is without tax and shipping

## [3.7.13] - 15 March 2024
### Fixed
- Require array return type for merge tags
- Create separate EnhancedConversions tag class
- Implement `ArgumentInterface` for Magewire dummy component class @wahidnory #223

## [3.7.12] - 27 February 2024
### Fixed
- Add return to TriggerViewSearchResultDataLayerEvent plugin #214
- `hyva_checkout_index_index.xml` is loaded without having the hyva checkout enabled #218
- Fix restriction cookies with multiple website IDs #217 @jemoon

## [3.7.11] - 6 February 2024
### Fixed
- Fix PHP errors

## [3.7.10] - 6 February 2024
### Fixed
- Better error handling in CategoryProvider #209 @thomas-kl1
- Strange issue with empty config causing issues #210 @shwetawawale

## [3.7.9] - 5 February 2024
### Fixed
- Fix integration test
- Fix potential issues with products only in Root Category

## [3.7.8] - 3 February 2024
### Fixed
- Fix warnings when a product has no categories

## [3.7.7] - 1 February 2024
### Fixed
- Fix DI compilation due to 3.7.6

## [3.7.6] - 1 February 2024
### Fixed
- Refactor loading performance of product data and category data in cart

## [3.7.5] - 27 January 2024
### Fixed
- Make sure that `customer` section in localstorage is refreshed with `wishlist/index/add`

## [3.7.4] - 15 December 2023
### Fixed
- Fix PHP 7.4 compat issues

## [3.7.3] - 15 December 2023
### Fixed
- Livewire: Multiple root elements detected

## [3.7.2] - 13 December 2023
### Fixed
- Improve loading of shipping method (so `add_shipping_info` event)

## [3.7.1] - 12 December 2023
### Fixed
- Fix error when removing cart item #201

## [3.7.0] - 7 December 2023
### Added
- Hyva Checkout support (@hans-vereyken)

## [3.6.5] - 28 November 2023
### Fixed
- Make sure to use `gtm-checkout` in the checkout, not customerData `cart`

## [3.6.4] - 10 October 2023
### Fixed
- Prevent addShippingInfo from triggering an error in integration API #195 @rhoerr

## [3.6.3] - 27 September 2023
### Fixed
- Fix login event fired on every pages Hyva #193
- Fix inconsistent price/value formatting #187
- Allowed pages are not always picked up properly #182 (@gaeldelmer)

## [3.6.2] - 27 September 2023
### Fixed
- Properly implement `allowed_pages` in Hyva scripts
- Make sure `minicart_collapse` is only there if cart event is allowed everywhere
- `Fatal error: Uncaught Error: Call to a member function getCarrierCode` (#192 @WGenie @bvmax)

## [3.6.1] - 21 September 2023
### Fixed
- `currency` should never be part of an `item` #189
- Do not load category products if disabled #190 (@sprankhub)

## [3.6.0] - 6 September 2023
### Added
- New event `sign_up` #185 (@samicoman)

### Fixed
- Fix position of value and currency in `add_to_cart` #186 (@anvanza)

## [3.5.8] - 9 August 2023
### Fixed
- Use correct ID reference with product clicks on PLP pages

## [3.5.7] - 22 July 2023
### Fixed
- Again prevent JS error `Cannot read properties of undefined` under Hyva #181

## [3.5.6] - 21 July 2023
### Fixed
- Prevent JS error `Cannot read properties of undefined` under Hyva #181

## [3.5.5] - 21 July 2023
### Fixed
- Make sure that shipment code is added, if missing in address
- Doublecheck for empty events
- Dont bother adding an event if it is empty

## [3.5.4] - 17 July 2023
### Fixed
- Argument name `productPath` should be `product_path` #179 @meminuygur

## [3.5.3] - 4 July 2023
### Fixed
- JS error flooding error console (#178 @WouterSteen)

## [3.5.2] - 4 July 2023
### Fixed
- `DataLayer/Tag/EnhancedConversions/Sha256EmailAddress.php` breaks in PHP 7.4 @koentjeh

## [3.5.1] - 4 July 2023
### Fixed
- Make sure undefined `YIREO_GOOGLETAGMANAGER2_DEBUG_CLICKS` does not cause issues

## [3.5.0] - 4 July 2023
### Fixed
- Automagically add an index to every product being mapped #169

### Added
- Support For Enhanced Conversions (@sprankhub)

## [3.4.5] - 27 June 2023
### Fixed
- Fix issue with uninitialized `eventData` caused by 3.4.4

## [3.4.4] - 26 June 2023
### Fixed
- Fixed stepNavigator issue in non-default checkout

## [3.4.3] - 22 June 2023
### Fixed
- Mixins are still active even when enabled = false

## [3.4.2] - 21 June 2023
### Fixed
- Prevent add-to-cart to trigger view-cart, when view-cart is on cart-page only
- Missing Quantity Parameter in `add_to_cart` Event

## [3.4.1] - 20 June 2023
### Fixed
- Non-visible child products in bundle cause Fatal Exception

## [3.4.0] - 19 June 2023
### Added
- Option to delay loading GTM until user interaction is triggered

## [3.3.4] - 16 June 2023
### Fixed
- Fix issue with JS `btoa` and non-Latin1 characters #162 @amjadm61 

## [3.3.3] - 16 June 2023
### Fixed
- Emergency fix for `number_format` (3 args instead of 4) under PHP 7.4

## [3.3.2] - 16 June 2023
### Fixed
- Guarantee that cart value is always returned with 4 decimals
- Prevent duplicate events with same data
- Make sure to return data if categories cause exception #160
- Make sure non-cacheable events are wiped from Hyva localstorage
- Don't add categories that are added to another Root Category

## [3.3.1] - 15 June 2023
### Fixed
- `parent()` might cause issues with nesting HTML #157 @koentjeh
- Only point `item_id` towards product ID and add a new `order_item_id`
- Make logging with colors more consistant
- Rename `purchase` event to `purchase_event` to comply to module standard
- Combine notice log with push log
- Add filename for better debugging
- #158 fix payment trigger for guest user #159 @koentjeh

## [3.3.0] - 12 June 2023
### Added
- Add `view_search_result` event #156 @gaeldelmer

## [3.2.6] - 7 June 2023
### Fixed
- Make sure no-such-entity-exception doesnt break production
- Make sure to filter categories by `entity_id` AND `is_active`

## [3.2.5] - 6 June 2023
### Fixed
- Make sure `quantity` is a `float` not an `int`
- Alt approach for bypassing non-active categories

## [3.2.4] - 6 June 2023
### Added
- New `etc/data_layer.xml` to extend on global level (instead of using XML layout)

### Fixed
- Categories of product should be enabled to be displayed

## [3.2.3] - 26 May 2023
### Fixed
- Rewrite splat into `array_merge` because of PHP 7.4 (#152)
- Add log to `CustomerSessionDataProvider` (@gaeldelmer)
- Execute `begin_checkout` event using checkout step navigator (@koentjeh #148)

## [3.2.2] - 18 May 2023
### Fixed
- Triggering shipping and payment events on the spot, instead of delayed
- Adding customData section `gtm-checkout` for reloading things in checkout

## [3.2.1] - 10 May 2023
### Added
- Option for custom URL for `gtm.js` icw server-side analytics (@WouterSteen)

## [3.2.0] - 20 April 2023
### Added
- Option to trigger `view_cart` event only when expanding minicart

### Fixed
- Support any method in any entity with `GetAttributeValue`
- GA4 container ID client-side validation #142 @koentjeh

## [3.1.3] - 8 April 2023
### Fixed
- Fixed default `product_path` config for product clicks

## [3.1.2] - 8 April 2023
### Added
- Option to only generate `view_cart` on the cart page
- Move product clicks to separate template and make `productPath` configurable through layout

## [3.1.1] - 31 March 2023
### Fixed
- Product category information in data layer is incomplete #138 @DuckThom
- Return price in the current currency for multi-currency stores #127 @samicoman
- Reset ecommerce `dataLayer` everywhere
- Use `window.dataLayer` instead of `dataLayer`

### Added
- Add currency and value to `view_cart` event

## [3.1.0] - 19 March 2023
### Fixed
- Fix undeclared `$scopeConfig` in PHP 8.2

### Added
- Add additional `magento_sku` and `magento_id` to products

## [3.0.18] - 17 March 2023
### Fixed
- Fix Invisible Cart Items #131 (@stijntrinos)

## [3.0.17] - 14 March 2023
### Fixed
- Better fix for product edit pages

## [3.0.16] - 13 March 2023
### Fixed
- Cast prices to float in orders and order items #133 (@lfolco)
- Also support product edit pages
- Optimise GetProductsFromCategoryBlockPlugin #135

## [3.0.15] - 7 March 2023
### Fixed
- Prevent unknown `$html` argument in plugin to cause Fatal Error, not reported here, not duplicated 

## [3.0.14] - 28 February 2023
### Fixed
- Use tax config for prices in cart/order events #129 (@samicoman)
- Return prices as numbers instead of strings #128 (@samicoman)

## [3.0.13] - 21 February 2023
### Fixed
- Make sure array does not get converted to string #125
- Removed duplicate IFRAME #126 (@elioermini)

## [3.0.12] - 14 February 2023
### Fixed
- Use `Magento\Checkout\Model\Cart` instead of `CartInterface` #122

## [3.0.11] - 14 February 2023
### Fixed
- Use core method instead of custom filter #123 (@sprankhub)
- Prevent duplication of items in the `view_item_list` event #119 (@samicoman)

## [3.0.10] - 31 January 2023
### Fixed
- Prevent TypeError with final price #120

## [3.0.9] - 20 January 2023
### Fixed
- Fix purchase event
- Prevent duplication of items in the purchase event when configurable product were ordered (@samicoman)

## [3.0.8] - 16 January 2023
### Fixed
- Prevent failure when no eav attribute set in the config #117 (@samicoman)

## [3.0.7] - 13 January 2023
### Fixed
- Use `sku` instead of `id` as `item_id` #114 (@samicoman)
- Properly format product price #114 (@samicoman)
- Add categories per product #114 (@samicoman)
- Make sure to calculate value with right price in cart events #115 (@samicoman)
- Handle configurable products in purchase event #116 (@samicoman)

## [3.0.6] - 31 December 2022
### Fixed
- Prevent reloading order per order-item

## [3.0.5] - 21 December 2022
### Fixed
- Render debugging block only if available

## [3.0.4] - 17 December 2022
### Fixed
- Finalize product clicks for Hyva
- Fix typo in payment validator

## [3.0.3] - 13 December 2022
### Fixed
- Hyva event handling

## [3.0.2] - 13 December 2022
### Fixed
- Basic compatibility with Hyva

## [3.0.1] - 13 December 2022
### Fixed
- Backend model prevents saving container ID

## [3.0.0] - 12 December 2022
### Added
- GA4 support
- Removed GA4/UA/EE support
- Extensibility via XML layout
- Support for EAV attributes of products and categories
- Click events
- Cart & checkout events 
- Integration Tests

## [2.1.8] - 1 July 2022
### Fixed
- Update ecommerce attributes #95 (@BorisovskiP)

## [2.1.7] - 31 March 2022
### Fixed
- Prevent adding quote data to success page #91
- Add additional field for ecommerce push #93 (@sprankhub)

### Fixed
- Prevent adding quote data to success page #91
- Add additional field for ecommerce push #93 (@sprankhub)

## [2.1.7] - 31 March 2022
### Fixed
- Prevent adding quote data to success page #91
- Add additional field for ecommerce push #93 (@sprankhub)

## [2.1.6] - 23 March 2022
### Fixed
- Add ecommerce push on checkout success #90 (@sprankhub)

## [2.1.5] - 21 March 2022
### Fixed
- Fix Duplicate Product Tracking #88 (@sprankhub)
- Add parent SKU #89 (@sprankhub)

## [2.1.4] - 17 February 2022
### Fixed
Fix duplicate product loading #85 (@sprankhub)


## [2.1.3] - 23 September 2021
### Fixed
- Prevent Fatal Error with `Amasty_Xlanding`

## [2.1.2] - 29 July 2021
### Fixed
- Fix error on cart configure page (@Irinina)

## [2.1.1] - 10 July 2021
### Fixed
- Make sure \Yireo\GoogleTagManager2\ViewModel\Product::getProductPrice() always returns float

## [2.1.0] - 10 July 2021
### Fixed
- Various styling issues (PHPCS, PHPStan)
- Increase framework requirement to 101.2 because of ViewModel bug

### Added
- Enabled debugging in JS (dumping attributes and config)
- New Attributes ViewModel to collect data after initialize output
- Add API interfaces to guarantee backwards compatibility in future
- Added XML layout container `gooogletagmanager_container` for most datalayer blocks
- Added debug utility class
- Renamed existing plugin interceptors

### Removed
- Rewrite x-magento-init into simple require() for performance
- Refactored `Category` block to no longer depend on `onLoadedProductCollection`
- Removed all block classes (`Script`, `Category`, `Product`, `Generic`, `Custom`)
- Remove `\Yireo\GoogleTagManager2\Util\GetCurrentProduct`
- Remove `\Yireo\GoogleTagManager2\Util\GetCurrentCategory`
- Remove helper
- Remove container model
- Remove entire observer-based input method
- Remove ViewModelFactory

## [2.0.5] - 5 May 2021
### Fixed
Re-add CSP whitelisting

## [2.0.4] - 30 April 2021
### Fixed
- Fix block retrieval with Layout instead LayoutFactory (@sprankhub)
- Make sure view model is set correctly (@sprankhub)

## [2.0.3] - 29 October 2020
### Fixed
- Fix error when block is not present

## [2.0.2] - 28 October 2020
### Fixed
- Category Sort By not working properly with 2.4.X because of weird product loading (70)
- Refactored legacy Registry into request
- Move Config class to new namespace
- PHPCS fixes for Magento Marketplace compliance

## [2.0.1] - 29 July 2020
### Added
- Magento 2.4 support

## [2.0.0] - 2020-07-21
### Removed
- Legacy CustomerData class
- Dev dependency with Mockery

### Fixed
- Upgrade PHPUnit to be 2.4 compatible
- Bumped minimum PHP to 7.2

## [1.1.3] - 2020-05-30
### Fixed
- Add a new CSP whitelist for M2.3.5+

## [1.1.2] - 2020-03-31
### Fixed
- Some small code quality things

## [1.1.1] - 2020-02-10
### Added
- Add ACL file for configuring access to config

## [1.1.0] - 2019-11-23
### Added
- Major rewrite to remove custom sections in favor of DI plugin
- No more reloading of sections

## [1.0.3] - 2019-08-07
### Fixed
- Use currency code instead of currency symbol (@nicolas-medina)

## [1.0.2] - 2019-06-15
### Fixed
- Move cookie-restriction-mode to JS to work with FPC

## [1.0.1] - 2019-03-13
### Fixed
- Fix duplicate code
- Add compatibility with Magento 2.2 again (2.1 is dropped permanently)
- Fix invalid template path
- Fix reloading issues with quote

## [1.0.0] - 2019-02-26
### Fixed
- First release with Changelog
- See GitHub commits for earlier messages
