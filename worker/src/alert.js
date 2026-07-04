'use strict';

const fs = require('fs');
const nodemailer = require('nodemailer');
const config = require('./config');
const log = require('./logger');

let transporter = null;

function getTransporter() {
  if (transporter) return transporter;
  if (!config.email.host) return null;

  transporter = nodemailer.createTransport({
    host: config.email.host,
    port: config.email.port,
    secure: config.email.secure,
    auth: config.email.user ? { user: config.email.user, pass: config.email.pass } : undefined,
  });
  return transporter;
}

async function sendEmail(subject, text, screenshotPath) {
  const t = getTransporter();
  if (!t || !config.email.to) return;

  const attachments = [];
  if (screenshotPath && fs.existsSync(screenshotPath)) {
    attachments.push({ filename: 'screenshot.png', path: screenshotPath });
  }

  try {
    await t.sendMail({ from: config.email.from, to: config.email.to, subject, text, attachments });
    log.info('Alerta enviado por e-mail.');
  } catch (err) {
    log.error('Falha ao enviar e-mail de alerta:', err.message);
  }
}

async function sendTelegram(text, screenshotPath) {
  const { botToken, chatId } = config.telegram;
  if (!botToken || !chatId) return;

  try {
    if (screenshotPath && fs.existsSync(screenshotPath)) {
      const form = new FormData();
      form.append('chat_id', chatId);
      form.append('caption', text.slice(0, 1000));
      const buffer = fs.readFileSync(screenshotPath);
      form.append('photo', new Blob([buffer], { type: 'image/png' }), 'screenshot.png');
      await fetch(`https://api.telegram.org/bot${botToken}/sendPhoto`, { method: 'POST', body: form });
    } else {
      await fetch(`https://api.telegram.org/bot${botToken}/sendMessage`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ chat_id: chatId, text: text.slice(0, 4000) }),
      });
    }
    log.info('Alerta enviado por Telegram.');
  } catch (err) {
    log.error('Falha ao enviar Telegram de alerta:', err.message);
  }
}

/**
 * Dispara alerta pelos canais configurados (e-mail e/ou Telegram).
 *
 * @param {Object} opts
 * @param {string} opts.subject  Assunto/título curto.
 * @param {string} opts.message  Corpo do alerta.
 * @param {string} [opts.screenshot] Caminho de um PNG para anexar.
 */
async function sendAlert({ subject, message, screenshot }) {
  log.warn('ALERTA:', subject, '-', message);
  const full = `${subject}\n\n${message}`;
  await Promise.all([sendEmail(subject, full, screenshot), sendTelegram(full, screenshot)]);
}

module.exports = { sendAlert };
