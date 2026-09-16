# First-hour runbook: 180 replayed marketplace orders

## 0–10 minutes: contain and preserve

Pause the affected marketplace consumer and outbound order-created writes; do not delete messages or reset offsets. Preserve queue position, consumer logs, deployment/version, correlation IDs, payload hashes, and the inbox/order tables. Declare an incident owner, ERP integration owner, operations lead, finance representative, and channel support contact. If access is restricted, request read-only exports through the platform owner.

## 10–25 minutes: establish facts

Build a reconciliation query keyed by `(channel, channelOrderId)` and separately by `source:eventId`. Compare the 180 source events, inbox records, ERP external-order references, ERP order IDs, line totals, currency, customer-safe redacted identifiers, and creation timestamps. Count unique channel orders, ERP creates, duplicate ERP references, missing ERP orders, and ambiguous records. Never use customer email as the sole key.

## 25–40 minutes: impact and decision

Classify financial exposure: duplicate fulfilment, duplicate reservation, payment capture, tax document, inventory decrement, and customer notification. Finance owns monetary assessment; operations owns fulfilment holds; engineering owns technical evidence. Escalate any captured duplicate or shipment to finance/operations before repair.

## 40–60 minutes: repair criteria and communication

Resume only when the queue is paused safely, every source event has one deterministic disposition, and a unique constraint or transactional idempotency check is active. Replay only missing events after verifying the original did not create an ERP order. Repair duplicates only through an approved ERP correction workflow with audit references; never blindly delete. Communicate status, affected count, customer/financial impact, and next update time to stakeholders.

The queue resumes in a canary batch after a dry-run replay, duplicate assertion, order-total reconciliation, and rollback confirmation. Keep the dead-letter/replay set quarantined until the incident owner signs the evidence.
