# Canonical event contract v1.0

Each event is JSON with `schemaVersion`, `eventId`, `source` (`erp`, `shopify`, `amazon`, or `ebay`), `tenantId`, `type`, `occurredAt` (UTC ISO-8601), `version` (positive integer per entity), and `correlationId`. Entity events include `entity.id`, which is the canonical mapped variant key or a resolvable source identity. `order.created` includes `order.channelOrderId`.

Product events may include `changes`; stock events include `stock.quantity`; price events include `price.amount`, `price.currency` (ISO 4217), `price.taxBasis` (`net` or `gross`), `price.effectiveAt`, `price.priceListId`, and, where required by policy, `price.jurisdiction` and `price.rate`. Order events include channel order identity and immutable line snapshots. Fulfilment events include `fulfilment.status`.

Validation requires non-empty tenant, source, event ID, type, occurred time, correlation ID, entity/order identity, and positive version. Event IDs are unique per source; the durable idempotency key is `source:eventId`. The consumer rejects unsupported sources, malformed versions, ambiguous mappings, and unknown event types.

Before publishing a **price**, amount, currency, tax basis, jurisdiction/rate policy, effective date, and price-list identity must be present and approved. A net-to-gross calculation must record its rate source and rounding rule. Before publishing **stock**, the canonical variant mapping, warehouse/allocation scope, non-negative quantity, occurred time, and version must be present.

Adding a channel means implementing an adapter that maps its payload into this contract and declares its source identity; core policy and decision logic do not change.
