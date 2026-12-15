# Match only documented ecommerce events in GTM examples

- Date: 2026-12-15
- Status: Accepted

## Context

The sample GTM containers matched substrings of ecommerce event names. An unrelated event such as `purchase_complete` could trigger the sample GA4 tag. The consent import instructions also omitted the measurement ID replacement.

## Decision

Anchor the ecommerce custom-event trigger in both container exports. Keep the existing event list and data-layer variable versions, and document the separate Google Tag and consent setup.

## Consequences

- The examples no longer forward events merely because their names contain a listed ecommerce event name.
- Storefront event names, payloads, and Magento configuration are unchanged.
- Existing GTM workspaces must update their trigger separately; updating Magento does not update a published GTM container.
