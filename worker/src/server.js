'use strict';

const crypto = require('crypto');
const express = require('express');
const cron = require('node-cron');
const config = require('./config');
const log = require('./logger');
const queue = require('./queue');
const gubo = require('./gubo');
const canary = require('./canary');

const app = express();

// Captura o corpo bruto (necessário para verificar a assinatura HMAC).
app.use(express.raw({ type: '*/*', limit: '1mb' }));

function verifySignature(req) {
  const timestamp = req.get('X-Gubo-Timestamp') || '';
  const provided = (req.get('X-Gubo-Signature') || '').replace(/^sha256=/, '');
  const raw = req.body instanceof Buffer ? req.body.toString('utf8') : '';

  if (!timestamp || !provided) return false;

  // Proteção contra replay: rejeita timestamps com mais de 5 min de diferença.
  const skew = Math.abs(Date.now() / 1000 - parseInt(timestamp, 10));
  if (!Number.isFinite(skew) || skew > 300) return false;

  const expected = crypto
    .createHmac('sha256', config.sharedSecret)
    .update(`${timestamp}.${raw}`)
    .digest('hex');

  const a = Buffer.from(expected);
  const b = Buffer.from(provided);
  return a.length === b.length && crypto.timingSafeEqual(a, b);
}

app.get('/health', (req, res) => {
  res.json({ ok: true, ts: Date.now() });
});

app.post('/webhook', (req, res) => {
  if (!config.sharedSecret) {
    return res.status(500).json({ error: 'SHARED_SECRET não configurado no worker.' });
  }
  if (!verifySignature(req)) {
    log.warn('Requisição rejeitada: assinatura inválida.');
    return res.status(401).json({ error: 'invalid signature' });
  }

  let payload;
  try {
    payload = JSON.parse(req.body.toString('utf8'));
  } catch (_) {
    return res.status(400).json({ error: 'invalid json' });
  }

  if (!payload || !payload.object || !payload.id) {
    return res.status(400).json({ error: 'missing object/id' });
  }

  queue.add(payload);
  return res.status(202).json({ accepted: true });
});

const server = app.listen(config.port, () => {
  log.info(`Worker Gubo ouvindo na porta ${config.port}.`);
  if (!config.sharedSecret) log.warn('Atenção: SHARED_SECRET vazio — configure o .env.');

  // Agenda o canário de verificação de layout.
  if (config.canary.enabled && cron.validate(config.canary.cron)) {
    cron.schedule(config.canary.cron, () => canary.check());
    log.info(`Canário agendado: ${config.canary.cron}`);
  }
});

async function shutdown() {
  log.info('Encerrando worker...');
  server.close();
  await gubo.shutdown();
  process.exit(0);
}

process.on('SIGINT', shutdown);
process.on('SIGTERM', shutdown);
