# Preserve storefront ecommerce payloads

- Date: 2026-12-16
- Status: Accepted

## Context

Luma and Hyvä product-list click handlers used Magento entity IDs to look up product data, then overwrote the mapped item ID in that shared data. The pushers also treated two separate clicks with the same payload as a replay. Separately, an empty category list could publish a list impression, and Luma could try to push a checkout event before its payload was available.

## Decision

- The Luma `product/clicks.js` script and the Hyvä `script-product-clicks.phtml` template copy mapped item data, retaining the mapped `item_id` and using the Magento entity ID only as a fallback. The pushers distinguish direct product clicks by the originating DOM event. A second delivery of the same click is suppressed; a separate click is tracked. Cart/minicart gating and deduplication for unmarked customer-section entries are unchanged.
- `ViewModel\DataLayer::getDataLayerEvents()` omits `view_item_list` when it has no items. `DataLayer\Mapper\ProductDataMapper` emits category-based `item_list_id` as a string. The Luma checkout navigator does not push an event unless the checkout payload is available.
- The add-to-cart observer uses Magento's cart request quantity processor to normalize localized input and preserve fractional quantities as numbers. The Luma catalog add-to-cart mixin copies shared product data rather than mutating it. Existing price and tax calculations are unchanged.

## Consequences

- `select_item` uses the mapped SKU when available. Hyvä tiles without mapped data supply their displayed name and SKU when present. Consumers needing Magento's numeric entity ID can use the mapped `magento_id` when available.
- Category `item_list_id` is now a string; GTM conditions comparing it as a number should be reviewed.
- A category with no listed items has page data but no list impression. No public event names, configuration paths, or schema changed.
- `DataLayer\Event\AddToCart::setQty(int)` and the integer observer path remain unchanged for subclasses and callers. The observer uses the new `setFractionalQty(float)` method for non-integer quantities.
- `Observer\TriggerAddToCartDataLayerEvent` takes a `RequestQuantityProcessor` as its last constructor argument. Subclasses with a custom constructor passing arguments to the parent must supply that dependency.
- The Magento observer adds a private ID to each successful add-to-cart action. The pushers omit it from the exported event but use it to distinguish identical actions from a replay. The checkout session still retains only the latest pending add event before a customer-section fetch.

## Upgrade notes

Reapply the pusher changes to any Luma `view/frontend/web/js/push.js` or Hyvä `view/frontend/templates/hyva/script-pusher.phtml` overrides so they do not suppress identical cart actions.
