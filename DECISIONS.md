# Architecture decisions

## ADR-001: Canonical identity and mapping

**Context:** ERP variant IDs/SKUs, Shopify IDs, Amazon ASIN/SKUs, and eBay listing/SKUs differ.  
**Options:** SKU-only matching; channel IDs only; a governed mapping table with ERP variant as canonical key.  
**Decision:** Use an immutable internal mapping record keyed by `(tenantId, erpVariantId)` with unique channel `(channel, channelVariantId)` and explicit SKU aliases. Never infer a new mapping from a mutable title.  
**Trade-offs/failures:** More mapping work and manual quarantine, but prevents cross-product writes. Unmapped or ambiguous identities quarantine.  
**Evidence:** Mapping fixtures must be one-to-one, duplicate channel IDs rejected, and a replay must resolve to the same canonical key.

## ADR-002: Field ownership and conflicts

**Context:** ERP is proposed catalogue/stock/price authority; channel creates orders; ERP owns fulfilment.  
**Options:** Last-write-wins; channel-wide ownership; field-level ownership.  
**Decision:** Adopt field-level policy: ERP owns product, stock, and price; the originating channel owns `order.created`; ERP owns fulfilment status. Conflicts quarantine rather than overwrite.  
**Trade-offs/failures:** Manual resolution can delay updates, but protects commercial and stock integrity. Price events additionally require tax basis, jurisdiction/rate policy, currency, effective time, and price-list identity.  
**Evidence:** Conflict fixture produces no apply action for unauthorized or incomplete events.

## ADR-003: Delivery, idempotency, retry, and audit

**Context:** Events can duplicate, arrive late, or fail after an ambiguous timeout.  
**Options:** best-effort log; consumer-only deduplication; transactional inbox/outbox with replay.  
**Decision:** Store `source:eventId` in a durable inbox with unique constraint; compare entity versions; apply business write and inbox status transactionally where supported. Retry only classified transient failures with backoff; send exhausted failures to a dead-letter queue.  
**Trade-offs/failures:** Requires storage and operational tooling. Unknown schema, ownership conflicts, and tax gaps are quarantines, not retries.  
**Evidence:** Replay reports action and reason for every event, duplicate replays are no-ops, and audit records include correlation ID, actor, payload hash, and decision rule.
