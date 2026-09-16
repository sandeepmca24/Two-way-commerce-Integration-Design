# Pseudocode review

## Blocking findings

1. **No identity validation or null handling.** `findProductBySku` may receive a missing/ambiguous SKU and `product.id` may be null. Impact: writes can target the wrong product or fail ambiguously. Change request: validate schema, tenant, source identity, mapping cardinality, and required order fields before lookup. Evidence: malformed, unknown, and ambiguous mapping tests.
2. **No ownership or event-version policy.** The code lets any event change ERP data and has no stale-event protection. Impact: channel payloads can overwrite ERP authority and delayed events can regress state. Change request: apply field-level ownership and compare monotonic entity versions. Evidence: conflict and out-of-order replay tests.
3. **No idempotency before side effects.** A timeout/retry can create duplicate orders or repeat updates. Impact: financial, stock, and fulfilment duplication. Change request: durable unique `source:eventId` inbox plus channel-order uniqueness, with the write and processed marker transactionally coordinated. Evidence: replay the same event twice and assert one side effect.
4. **No retry classification, quarantine, or recovery.** All failures are implicit exceptions and no replay state exists. Impact: transient failures are lost or repeatedly poison the queue. Change request: classify transient/permanent failures, bounded backoff, dead-letter records, and operator replay with audit. Evidence: retry exhaustion and replay tests.
5. **Incorrect unconditional completion logging.** `syncLog.insert` is reached only if writes return, but status lacks decision, correlation, payload hash, and failure detail. Impact: audit cannot prove what happened. Change request: record applied/skipped/quarantined/retried outcomes with immutable evidence and transaction status. Evidence: report completeness assertion for every input.
6. **Price and order contracts are underspecified.** No currency, tax basis, effective date, price list, order external ID, or line snapshot is validated. Impact: incorrect VAT/pricing and duplicate marketplace orders. Change request: enforce the versioned canonical contract and require price metadata before publication. Evidence: tax-gap fixture and contract validation tests.

## Non-blocking suggestions

- Add metrics for lag, quarantine age, retry count, and reconciliation gaps.
- Use structured logs with redaction and a correlation ID.
- Add contract version negotiation and adapter conformance tests.
- Prefer transactional outbox for ERP-originated publication.
