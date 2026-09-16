# Commerce Sync Reconciliation Kit

Candidate: Sandeep Choudhary  
Time spent: approximately 4 hours for the practical pack.  
Reuse permission: no — use this submission for assessment only.

This is a local-only, adapter-neutral reconciliation component for synthetic commerce events. It makes no network calls and contains no credentials, real customer data, supplier data, or live-system references.

## Run

Requirements: Node.js 18+.

```text
node sync-reconciliation-kit/cli.js sync-reconciliation-kit/fixtures/sync-events-happy.json
node sync-reconciliation-kit/cli.js sync-reconciliation-kit/fixtures/sync-events-conflict.json
node sync-reconciliation-kit/cli.js sync-reconciliation-kit/fixtures/sync-events-malformed.json
node --test sync-reconciliation-kit/test/reconciliation.test.js
```

The CLI writes JSON to stdout and a concise summary to stderr. Pass `--state path/to/state.json` to persist the processed-event/entity state between runs; the default is an in-memory run state.

## Tool/source disclosure

I used an AI coding assistant in VS Code (Copilot SDK) for implementation and review support, PowerShell for local commands, Node.js built-in test tooling, and no external source code, API, account, or service. All fixtures and documents are synthetic and authored for this assessment.

## File index

- `sync-reconciliation-kit/cli.js` — CLI entry point.
- `sync-reconciliation-kit/reconciler.js` — validation, policy, idempotency, versioning, and decision logic.
- `sync-reconciliation-kit/config.json` — field ownership policy.
- `sync-reconciliation-kit/fixtures/` — synthetic happy, conflict, and malformed inputs.
- `sync-reconciliation-kit/test/reconciliation.test.js` — fixture and malformed-input tests.
- `DELIVERY_PLAN.md`, `DECISIONS.md`, `DATA_CONTRACT.md`, `FAILURE_RUNBOOK.md`, `PR_REVIEW.md`, `WRITTEN_RESPONSES.md` — delivery-control pack.

The existing PHP storefront is unrelated to this assessment pack and is not required to run the kit.
