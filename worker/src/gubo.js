'use strict';

const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');
const config = require('./config');
const log = require('./logger');
const { selectors, isUnmapped, PLACEHOLDER } = require('./selectors');

const STORAGE_STATE = path.join(config.dataDir, 'session.json');
const SHOTS_DIR = path.join(config.dataDir, 'screenshots');

/**
 * Erro específico de mudança de layout (seletor esperado não encontrado).
 */
class DriftError extends Error {
  constructor(message, screenshot) {
    super(message);
    this.name = 'DriftError';
    this.screenshot = screenshot;
  }
}

let browser = null;

async function getBrowser() {
  if (browser) return browser;
  browser = await chromium.launch({ headless: config.gubo.headless });
  return browser;
}

async function newContext() {
  const b = await getBrowser();
  const opts = {};
  if (fs.existsSync(STORAGE_STATE)) {
    opts.storageState = STORAGE_STATE;
  }
  return b.newContext(opts);
}

async function screenshot(page, name) {
  if (!fs.existsSync(SHOTS_DIR)) fs.mkdirSync(SHOTS_DIR, { recursive: true });
  const file = path.join(SHOTS_DIR, `${name}-${Date.now()}.png`);
  try {
    await page.screenshot({ path: file, fullPage: true });
  } catch (_) {
    return null;
  }
  return file;
}

/**
 * Verifica se todos os seletores obrigatórios existem na página.
 * Lança DriftError (com screenshot) se algum faltar.
 */
async function verifyPage(page, required, label) {
  const missing = [];
  for (const sel of required) {
    if (!sel || sel === PLACEHOLDER) continue;
    const count = await page.locator(sel).count();
    if (count === 0) missing.push(sel);
  }
  if (missing.length > 0) {
    const shot = await screenshot(page, `drift-${label}`);
    throw new DriftError(
      `Layout da Gubo mudou em "${label}". Seletores ausentes: ${missing.join(', ')}`,
      shot
    );
  }
}

/**
 * Garante que a sessão está logada. Reaproveita cookies salvos; se expirou,
 * faz login e regrava o storageState.
 */
async function ensureLogin(context) {
  const page = await context.newPage();
  await page.goto(config.gubo.url, { waitUntil: 'domcontentloaded' });

  const marker = selectors.login.loggedInMarker;
  if (marker && marker !== PLACEHOLDER) {
    if ((await page.locator(marker).count()) > 0) {
      return page; // já logado
    }
  }

  // Vai para a tela de login e autentica.
  const loginUrl = selectors.login.url.startsWith('http')
    ? selectors.login.url
    : config.gubo.url + selectors.login.url;
  await page.goto(loginUrl, { waitUntil: 'domcontentloaded' });

  await verifyPage(page, selectors.login.required, 'login');

  await page.fill(selectors.login.emailInput, config.gubo.email);
  await page.fill(selectors.login.passwordInput, config.gubo.password);
  await page.getByText(selectors.login.submitButtonText, { exact: false }).first().click();

  await page.waitForLoadState('networkidle').catch(() => {});

  // Salva a sessão para reaproveitar.
  await context.storageState({ path: STORAGE_STATE });
  return page;
}

async function fillForm(page, section, payloadFields) {
  const conf = selectors[section];
  const url = conf.url.startsWith('http') ? conf.url : config.gubo.url + conf.url;
  await page.goto(url, { waitUntil: 'domcontentloaded' });

  await verifyPage(page, conf.required, section);

  for (const [key, sel] of Object.entries(conf.fields)) {
    if (!sel || sel === PLACEHOLDER) continue;
    const value = payloadFields[key];
    if (value === undefined || value === null) continue;
    await page.fill(sel, String(value));
  }

  await page.getByText(conf.saveButtonText, { exact: false }).first().click();

  if (conf.successMarker && conf.successMarker !== PLACEHOLDER) {
    await page.locator(conf.successMarker).first().waitFor({ timeout: 15000 });
  } else {
    await page.waitForLoadState('networkidle').catch(() => {});
  }
}

/**
 * Mapeia o payload do WooCommerce para os campos esperados pela tela da Gubo.
 * Ajuste aqui conforme os campos reais forem mapeados em selectors.js.
 */
function orderFieldsFromPayload(p) {
  return {
    customerName: `${p.customer?.first_name || ''} ${p.customer?.last_name || ''}`.trim(),
    customerEmail: p.customer?.email || '',
    customerDocument: p.customer?.document || '',
    total: p.total || '',
  };
}

function productFieldsFromPayload(p) {
  return {
    name: p.name || '',
    sku: p.sku || '',
    price: p.regular_price || p.price || '',
    stockQuantity: p.stock_quantity ?? '',
    description: p.description || '',
  };
}

async function createOrder(payload) {
  const context = await newContext();
  try {
    const page = await ensureLogin(context);
    await fillForm(page, 'order', orderFieldsFromPayload(payload));
  } finally {
    await context.close();
  }
}

async function createProduct(payload) {
  const context = await newContext();
  try {
    const page = await ensureLogin(context);
    await fillForm(page, 'product', productFieldsFromPayload(payload));
  } finally {
    await context.close();
  }
}

/**
 * Canário: loga e confere se as telas-chave continuam com a estrutura esperada.
 * Retorna array de problemas encontrados (vazio = tudo ok).
 */
async function runCanary() {
  const problems = [];
  const context = await newContext();
  try {
    const page = await ensureLogin(context);
    for (const section of ['order', 'product']) {
      if (isUnmapped(section)) continue;
      try {
        const conf = selectors[section];
        const url = conf.url.startsWith('http') ? conf.url : config.gubo.url + conf.url;
        await page.goto(url, { waitUntil: 'domcontentloaded' });
        await verifyPage(page, conf.required, section);
      } catch (err) {
        problems.push({ section, message: err.message, screenshot: err.screenshot });
      }
    }
  } catch (err) {
    problems.push({ section: 'login', message: err.message, screenshot: err.screenshot });
  } finally {
    await context.close();
  }
  return problems;
}

async function shutdown() {
  if (browser) {
    await browser.close().catch(() => {});
    browser = null;
  }
}

module.exports = { createOrder, createProduct, runCanary, shutdown, DriftError };
