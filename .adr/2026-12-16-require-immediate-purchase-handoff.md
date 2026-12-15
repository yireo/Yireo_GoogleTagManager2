# Confirm the immediate server-side purchase handoff

- Date: 2026-12-16
- Status: Accepted

## Context

When server-side purchase suppression is enabled, configuration and consent alone do not prove an immediate purchase was written to the outbox. The browser success page could therefore omit a purchase even when Magento never handed it off. Delayed order-state and invoice triggers deliberately leave ownership with the server before their qualifying event occurs.

## Decision

For the `order_place` trigger, `BrowserPurchaseSuppressor::isSuppressed()` checks for the persisted order's purchase entry. This proves that the outbox accepted the payload under the consent policy active at publication; it does not prove delivery to Analytics. Rechecking current cookies would risk sending both copies if consent changed after publication. If no entry exists or the outbox lookup fails, the browser success-page event remains eligible, subject to existing browser filters.

An unpersisted order does not stage a speculative browser event in the checkout session when immediate suppression is requested. The success-page decision is deferred until after quote submission, when the order has a real identifier. Delayed order-state and invoice triggers retain their existing suppression and consent policy without requiring an outbox entry.

## Consequences

- Immediate-mode success pages can fall back to browser tracking when the outbox handoff fails. Retrying or processing a recorded entry does not re-enable the browser event.
- Delayed-mode shops still opt into server ownership when configuring browser suppression. An order that never reaches the configured trigger will not generate a purchase through this handoff.
- `BrowserPurchaseSuppressor` adds an injected `OutboxRepository`; direct constructor calls must supply it. `CreditmemoRefund` adds an injected store-scoped configuration reader to honor the existing Include Coupon Code setting for refunds. The setting remains on by default; disabling it also omits the order's coupon from refund payloads.
- The Measurement Protocol parameter limit now includes the generated engagement and session fields. Valid session identifiers are sent as positive integers. Commerce parameters take precedence over additional top-level scalars, and nonintegral item quantities retain their fractional value.
- Refund lines are matched to original order items by ID regardless of how Magento keys the order item list. Server-side storefront login waits for the authenticated customer session, rather than also publishing when Magento signals successful credential verification.
