# Four-week MVP delivery plan

## Scope and deferrals

The MVP covers one ERP adapter boundary, one channel adapter contract, catalogue/variant mapping, stock and price publication, channel order intake, fulfilment status updates, durable idempotency, quarantine/replay, audit, and reconciliation reports. It defers payments, refunds, returns, bundles, promotions, multi-warehouse allocation, automatic tax calculation, and live credentials until the ownership and tax decisions are signed off.

## Plan

| Week | Milestone / owner | Dependencies and decision deadline | Acceptance criteria |
|---|---|---|---|
| 1 | Integration lead: canonical contract, mappings, ownership ADRs | Product, finance, operations sign off identity and price ownership by day 4 | Contract validation rejects missing tenant, identity, currency, tax basis, and effective date; mapping fixtures reconcile 100%. |
| 2 | Platform engineer: adapters, outbox/inbox, idempotency, version checks | ERP/channel sandbox schemas available; tax owner provides approved rate source | Retries do not duplicate writes; out-of-order events become stale; failed events have correlation IDs and replay records. |
| 3 | QA lead: replay, conflict, tax, order and stock reconciliation | Approved sandbox data and test scenarios | Happy/conflict/malformed suites pass; dry-run replay is deterministic; order totals and stock deltas reconcile. |
| 4 | Operations lead: runbooks, observability, rollback and launch rehearsal | Incident owner and support rota confirmed | Local/sandbox replay passes; dashboards show lag, quarantine, retry, duplicate, and reconciliation gaps; rollback rehearsal is evidenced. |

## Launch gates

Do not proceed without: signed mapping and ownership matrices; durable `source:eventId` idempotency; bounded retry with dead-letter queue and replay tooling; tax jurisdiction, rate, currency, price-list and effective-date validation; structured audit logs and alerts; tested rollback/recovery; and order reconciliation between each channel and ERP.

Validation starts with fixture replay, then a masked local dataset, then a non-production sandbox replay. No production decision is made from a local pass alone.

## Recommendation

**Conditional proceed** to a sandbox MVP after the week-one ownership and tax decisions are signed. Delay any production launch if mappings, tax basis, order deduplication evidence, or recovery rehearsal remain incomplete.
