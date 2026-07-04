'use strict';

const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const config = require('./config');
const log = require('./logger');

const FILE = path.join(config.dataDir, 'state.json');

function ensureDir() {
  if (!fs.existsSync(config.dataDir)) {
    fs.mkdirSync(config.dataDir, { recursive: true });
  }
}

function load() {
  ensureDir();
  try {
    if (fs.existsSync(FILE)) {
      return JSON.parse(fs.readFileSync(FILE, 'utf8'));
    }
  } catch (err) {
    log.error('Falha ao ler o estado, começando vazio:', err.message);
  }
  return { queue: [], seen: {} };
}

let state = load();

function persist() {
  ensureDir();
  const tmp = `${FILE}.tmp`;
  fs.writeFileSync(tmp, JSON.stringify(state, null, 2));
  fs.renameSync(tmp, FILE);
}

function hashPayload(payload) {
  return crypto.createHash('sha256').update(JSON.stringify(payload)).digest('hex');
}

/**
 * Retorna true se este exato payload (mesmo objeto + mesmo conteúdo) já foi
 * processado com sucesso — evita duplicar na Gubo em reenvios/retries.
 */
function alreadyDone(payload) {
  const key = `${payload.object}:${payload.id}`;
  return state.seen[key] === hashPayload(payload);
}

function markDone(payload) {
  const key = `${payload.object}:${payload.id}`;
  state.seen[key] = hashPayload(payload);
  persist();
}

function enqueue(job) {
  state.queue.push(job);
  persist();
}

function peek() {
  return state.queue[0] || null;
}

function shift() {
  const job = state.queue.shift();
  persist();
  return job;
}

function size() {
  return state.queue.length;
}

module.exports = { alreadyDone, markDone, enqueue, peek, shift, size };
