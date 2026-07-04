'use strict';

const config = require('./config');
const log = require('./logger');
const store = require('./store');
const gubo = require('./gubo');
const { sendAlert } = require('./alert');
const { isUnmapped } = require('./selectors');

let processing = false;

function sleep(ms) {
  return new Promise((r) => setTimeout(r, ms));
}

/**
 * Adiciona um payload à fila e dispara o processamento.
 */
function add(payload) {
  store.enqueue({ payload, attempts: 0, addedAt: Date.now() });
  log.info(`Enfileirado ${payload.object} #${payload.id} (fila: ${store.size()})`);
  process();
}

async function handle(payload) {
  if (payload.object === 'order') {
    if (isUnmapped('order')) throw new Error('Seletores de PEDIDO ainda não mapeados em selectors.js.');
    await gubo.createOrder(payload);
  } else if (payload.object === 'product') {
    if (isUnmapped('product')) throw new Error('Seletores de PRODUTO ainda não mapeados em selectors.js.');
    await gubo.createProduct(payload);
  } else {
    throw new Error(`Tipo desconhecido: ${payload.object}`);
  }
}

/**
 * Processa a fila sequencialmente (concorrência 1).
 */
async function process() {
  if (processing) return;
  processing = true;

  try {
    let job;
    while ((job = store.peek())) {
      const { payload } = job;

      if (store.alreadyDone(payload)) {
        log.info(`Ignorando ${payload.object} #${payload.id}: já processado (idempotência).`);
        store.shift();
        continue;
      }

      try {
        await handle(payload);
        store.markDone(payload);
        store.shift();
        log.info(`OK: ${payload.object} #${payload.id} cadastrado na Gubo.`);
      } catch (err) {
        job.attempts += 1;
        const isDrift = err.name === 'DriftError';

        if (isDrift) {
          // Mudança de layout: não adianta retentar — alerta e remove da fila.
          await sendAlert({
            subject: `⚠️ Gubo: layout mudou (${payload.object} #${payload.id})`,
            message: err.message,
            screenshot: err.screenshot,
          });
          store.shift();
          continue;
        }

        if (job.attempts >= config.maxRetries) {
          await sendAlert({
            subject: `❌ Gubo: falha ao enviar ${payload.object} #${payload.id}`,
            message: `Após ${job.attempts} tentativas: ${err.message}`,
            screenshot: err.screenshot,
          });
          store.shift();
          continue;
        }

        const backoff = 2000 * 2 ** (job.attempts - 1);
        log.warn(`Falha em ${payload.object} #${payload.id} (tentativa ${job.attempts}): ${err.message}. Retry em ${backoff}ms.`);
        await sleep(backoff);
      }
    }
  } finally {
    processing = false;
  }
}

module.exports = { add, process };
