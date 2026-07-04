'use strict';

require('dotenv').config();

const path = require('path');

function bool(value, fallback = false) {
  if (value === undefined) return fallback;
  return String(value).toLowerCase() === 'true';
}

const config = {
  port: parseInt(process.env.PORT || '3000', 10),
  sharedSecret: process.env.SHARED_SECRET || '',

  gubo: {
    url: (process.env.GUBO_URL || 'https://gubo.com.br').replace(/\/+$/, ''),
    email: process.env.GUBO_EMAIL || '',
    password: process.env.GUBO_PASSWORD || '',
    headless: bool(process.env.HEADLESS, true),
  },

  canary: {
    enabled: bool(process.env.CANARY_ENABLED, true),
    cron: process.env.CANARY_CRON || '0 * * * *',
  },

  maxRetries: parseInt(process.env.MAX_RETRIES || '3', 10),
  dataDir: path.resolve(process.env.DATA_DIR || './data'),

  email: {
    to: process.env.ALERT_EMAIL_TO || '',
    host: process.env.SMTP_HOST || '',
    port: parseInt(process.env.SMTP_PORT || '587', 10),
    secure: bool(process.env.SMTP_SECURE, false),
    user: process.env.SMTP_USER || '',
    pass: process.env.SMTP_PASS || '',
    from: process.env.SMTP_FROM || 'Gubo Worker <no-reply@example.com>',
  },

  telegram: {
    botToken: process.env.TELEGRAM_BOT_TOKEN || '',
    chatId: process.env.TELEGRAM_CHAT_ID || '',
  },
};

module.exports = config;
