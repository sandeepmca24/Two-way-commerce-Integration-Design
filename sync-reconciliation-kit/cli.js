#!/usr/bin/env node
const fs = require('node:fs');
const path = require('node:path');
const { loadConfig, reconcile } = require('./reconciler');

const inputPath = process.argv[2];
if (!inputPath) {
  console.error('Usage: node cli.js <events.json> [--state <state.json>]');
  process.exit(2);
}
const stateFlag = process.argv.indexOf('--state');
const statePath = stateFlag >= 0 ? process.argv[stateFlag + 1] : null;
const events = JSON.parse(fs.readFileSync(path.resolve(inputPath), 'utf8'));
const config = loadConfig(path.join(__dirname, 'config.json'));
const initialState = statePath && fs.existsSync(statePath) ? JSON.parse(fs.readFileSync(statePath, 'utf8')) : {};
const report = reconcile(events.events || events, config, initialState);
if (statePath) fs.writeFileSync(statePath, JSON.stringify(report.state, null, 2));
const counts = report.results.reduce((all, item) => ({ ...all, [item.action]: (all[item.action] || 0) + 1 }), {});
console.error(`Processed ${report.results.length} event(s): ${Object.entries(counts).map(([key, value]) => `${key}=${value}`).join(', ')}`);
process.stdout.write(JSON.stringify({ schemaVersion: '1.0', counts, results: report.results }, null, 2) + '\n');
