'use strict';

const config = require('./config');
const log = require('./logger');
const gubo = require('./gubo');
const { sendAlert } = require('./alert');

/**
 * Executa uma verificação de layout ("canário"): loga na Gubo e confere se as
 * telas-chave continuam com a estrutura esperada. Alerta se algo mudou.
 */
async function check() {
  log.info('Canário: verificando layout da Gubo...');
  try {
    const problems = await gubo.runCanary();
    if (problems.length === 0) {
      log.info('Canário: layout OK.');
      return;
    }
    for (const p of problems) {
      await sendAlert({
        subject: `⚠️ Gubo: possível mudança de layout em "${p.section}"`,
        message: p.message,
        screenshot: p.screenshot,
      });
    }
  } catch (err) {
    log.error('Canário falhou:', err.message);
  }
}

// Permite rodar manualmente: `npm run canary`
if (require.main === module) {
  check().then(() => gubo.shutdown()).then(() => process.exit(0));
}

module.exports = { check };
