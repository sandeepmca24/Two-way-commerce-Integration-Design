const fs = require('node:fs');

const ACTIONS = ['APPLY', 'SKIP_DUPLICATE', 'SKIP_STALE', 'QUARANTINE', 'RETRY'];

function loadConfig(path) {
  return JSON.parse(fs.readFileSync(path, 'utf8'));
}

function validateEvent(event, config) {
  const errors = [];
  if (!event || typeof event !== 'object' || Array.isArray(event)) return ['event must be an object'];
  for (const field of ['eventId', 'source', 'type', 'occurredAt', 'version', 'tenantId']) {
    if (event[field] === undefined || event[field] === null || event[field] === '') errors.push(`missing ${field}`);
  }
  if (event.source && !config.acceptedSources.includes(event.source)) errors.push('unsupported source');
  if (event.version !== undefined && (!Number.isInteger(event.version) || event.version < 1)) errors.push('version must be a positive integer');
  if (event.type === 'order.created') {
    if (event.source === 'erp') errors.push('order.created must originate from a channel');
    if (!event.order || !event.order.channelOrderId) errors.push('missing order.channelOrderId');
  } else {
    if (!event.entity || !event.entity.id) errors.push('missing entity.id');
  }
  if (event.type === 'price.updated') {
    for (const field of config.requiredPriceFields) {
      const value = field.startsWith('price.') ? event.price && event.price[field.slice(6)] : event[field];
      if (value === undefined || value === null || value === '') errors.push(`missing ${field}`);
    }
  }
  return errors;
}

function fieldChanges(event) {
  if (event.type === 'stock.updated') return ['stock.quantity'];
  if (event.type === 'price.updated') return ['price.amount', 'price.currency', 'price.taxBasis', 'price.effectiveAt', 'price.priceListId'];
  if (event.type === 'product.updated') return Object.keys(event.changes || {}).map((key) => `product.${key}`);
  if (event.type === 'order.created') return ['order'];
  if (event.type === 'fulfilment.updated') return ['fulfilment.status'];
  return [];
}

function entityKey(event) {
  return event.type === 'order.created'
    ? `${event.source}:order:${event.order.channelOrderId}`
    : `${event.source}:${event.entity.id}`;
}

function reconcile(events, config, initialState = {}) {
  const state = {
    processed: new Set(initialState.processed || []),
    versions: new Map(Object.entries(initialState.versions || {})),
    entities: []
  };
  const results = [];
  for (const event of events) {
    const base = { eventId: event && event.eventId, source: event && event.source, type: event && event.type };
    const validationErrors = validateEvent(event, config);
    if (validationErrors.length) {
      results.push({ ...base, action: 'QUARANTINE', reason: 'VALIDATION_FAILED', validationErrors });
      continue;
    }
    const idempotencyKey = `${event.source}:${event.eventId}`;
    if (state.processed.has(idempotencyKey)) {
      results.push({ ...base, idempotencyKey, action: 'SKIP_DUPLICATE', reason: 'EVENT_ALREADY_PROCESSED' });
      continue;
    }
    const key = entityKey(event);
    const previousVersion = Number(state.versions.get(key) || 0);
    if (event.version <= previousVersion) {
      state.processed.add(idempotencyKey);
      results.push({ ...base, idempotencyKey, entityKey: key, action: 'SKIP_STALE', reason: 'ENTITY_VERSION_NOT_NEWER', previousVersion });
      continue;
    }
    const changes = fieldChanges(event);
    const unauthorized = changes.filter((field) => {
      const owner = config.ownership[field];
      return owner && owner !== event.source && !(field === 'order' && config.channelOrderSources.includes(event.source));
    });
    if (unauthorized.length) {
      results.push({ ...base, idempotencyKey, entityKey: key, action: 'QUARANTINE', reason: 'OWNERSHIP_CONFLICT', fields: unauthorized });
      continue;
    }
    if (event.retryableFailure) {
      results.push({ ...base, idempotencyKey, entityKey: key, action: 'RETRY', reason: 'TRANSIENT_DEPENDENCY_FAILURE' });
      continue;
    }
    state.processed.add(idempotencyKey);
    state.versions.set(key, event.version);
    results.push({ ...base, idempotencyKey, entityKey: key, action: 'APPLY', reason: 'OWNERSHIP_AND_VERSION_VALID' });
  }
  return { results, state: { processed: [...state.processed], versions: Object.fromEntries(state.versions) } };
}

module.exports = { ACTIONS, loadConfig, validateEvent, reconcile };
