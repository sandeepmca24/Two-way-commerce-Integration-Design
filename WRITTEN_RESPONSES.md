# Written responses

## 1. Marketplace as product-price authority

I would not accept that as the default launch decision. The ERP should remain the catalogue and approved price-list authority unless the commercial owner explicitly accepts channel-led pricing as a bounded exception. A marketplace can be authoritative for an order it created, but that does not make it authoritative for the product master or every jurisdiction’s price.

Before deciding, I require evidence of the legal entity and tax jurisdiction, currency, consumer/B2B basis, approved price list, effective dates, rounding rules, promotion ownership, and a complete mapping between channel listings and ERP variants. I would compare a representative price extract in both directions, including deliberate conflicts and delayed updates. Finance must approve the VAT treatment; commercial must approve margin and promotion behavior; operations must approve rollback. If speed requires channel-led prices, I would isolate it to named fields, channels, and dates, write those decisions to the ownership policy, and quarantine conflicting ERP updates rather than silently oscillate.

## 2. Retried request after timeout

I give every operation a stable idempotency key, normally `source:eventId`, and require the channel order ID as a second business uniqueness key. Before creating an ERP order, the consumer checks a durable inbox/idempotency table with a unique constraint. The order create and the processed marker are committed atomically where the ERP supports a transaction; otherwise an outbox/status protocol records the ambiguous state and blocks a second create until reconciliation resolves it.

The retry receives the original result if the key is already complete, or a deterministic “in progress/reconcile” result if the first attempt may have succeeded. I do not mark an event complete before the side effect is durably confirmed. Network timeouts are not treated as proof of failure. A replay query compares event ID, channel order ID, ERP external reference, payload hash, and line total. Only a confirmed missing order is replayed. This preserves legitimate retries while preventing duplicate financial or stock effects.

## 3. Net B2B to consumer gross price

Before publishing, the business must decide the selling entity, destination tax jurisdiction, VAT rate source and effective date, consumer versus B2B treatment, currency, price list, inclusion/exclusion of shipping and fees, rounding precision, and whether the channel or ERP owns promotions. A net price alone is insufficient.

For a simple approved rate, gross is `net × (1 + rate)`, but the implementation must use decimal arithmetic, define rounding (for example, per unit versus order line), and record the exact rate source, jurisdiction, effective timestamp, input net amount, output gross amount, currency, and price-list ID. If the rate or tax basis is unknown, the event is quarantined rather than guessed. The audit record links the calculation to the source event and mapping version. Test vectors should cover zero-rated, standard, changed-rate, currency, and rounding-boundary cases; finance signs the expected outputs before publication.

## 4. Unannounced channel payload change

I detect it at the adapter boundary with versioned schema validation, required-field checks, type checks, unknown-field telemetry, contract tests, and a payload-shape alert. The event is contained in quarantine before any catalogue or stock write. I preserve the redacted payload hash, source, event ID, correlation ID, adapter version, validation errors, and first-seen time.

The integration owner informs product, operations, and the channel contact with the observed change, affected event count, and current impact; no silent fallback maps an unknown field onto an existing field. I compare the new payload with the last accepted contract, update the adapter and fixtures behind a compatibility test, and replay only quarantined events after review. Recovery requires a mapping decision, test evidence against happy/conflict/malformed cases, and an explicit release approval. If the change may have corrupted prior data, stop publication, identify the affected version range, compare against ERP authority, and repair through an audited reconciliation process.
