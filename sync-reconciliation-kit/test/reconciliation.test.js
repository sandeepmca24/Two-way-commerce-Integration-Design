const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { loadConfig, reconcile } = require('../reconciler');

const root = path.join(__dirname, '..');
const config = loadConfig(path.join(root, 'config.json'));
const fixture = (name) => JSON.parse(fs.readFileSync(path.join(root, 'fixtures', name), 'utf8')).events;
const actions = (name) => reconcile(fixture(name), config).results.map((item) => item.action);

test('happy fixture applies valid events and skips the duplicate', () => {
  assert.deepEqual(actions('sync-events-happy.json'), ['APPLY', 'APPLY', 'APPLY', 'SKIP_DUPLICATE']);
});

test('conflict fixture quarantines ownership and incomplete tax data and skips stale version', () => {
  assert.deepEqual(actions('sync-events-conflict.json'), ['QUARANTINE', 'QUARANTINE', 'APPLY', 'APPLY', 'SKIP_STALE']);
});

test('malformed fixture safely quarantines every invalid event', () => {
  const results = reconcile(fixture('sync-events-malformed.json'), config).results;
  assert.equal(results.every((item) => item.action === 'QUARANTINE'), true);
  assert.equal(results[0].reason, 'VALIDATION_FAILED');
});

test('retry is deterministic and does not mark the event processed', () => {
  const event = fixture('sync-events-happy.json')[0];
  event.eventId = 'retry-001';
  event.retryableFailure = true;
  const result = reconcile([event], config);
  assert.equal(result.results[0].action, 'RETRY');
  assert.equal(result.state.processed.length, 0);
});
