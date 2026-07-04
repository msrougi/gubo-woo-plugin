# Gubo Woo Worker (RPA)

Worker de automação que recebe pedidos/produtos do plugin **Gubo for WooCommerce**
e os cadastra na **Gubo** (app Bubble) via Playwright, já que a Gubo não expõe
uma API de dados. Inclui fila, retentativas, idempotência, detecção de mudança
de layout e alertas por **e-mail** e **Telegram**.

## Arquitetura

```
WooCommerce (plugin)  ──POST assinado (HMAC)──►  worker (este projeto)
                                                   ├─ fila (1 por vez, retry)
                                                   ├─ Playwright loga na Gubo
                                                   ├─ preenche o formulário e salva
                                                   └─ drift? → alerta + screenshot
```

## Pré-requisitos no VPS

- Ubuntu 22.04+ (ou similar), 1 vCPU / 1–2 GB RAM
- Node.js 18+
- Dependências de sistema do Chromium

```bash
# Node 18 (via nodesource) — exemplo
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt-get install -y nodejs

# Projeto
git clone <seu-repo> gubo-woo-worker && cd gubo-woo-worker/worker
npm install                 # instala deps + baixa o Chromium (postinstall)
npx playwright install-deps # libs de sistema do Chromium
```

## Configuração

```bash
cp .env.example .env
nano .env
```

Preencha:
- `SHARED_SECRET` — **igual** ao "Segredo compartilhado" no plugin (WooCommerce → Configurações → Integração → Gubo).
- `GUBO_URL`, `GUBO_EMAIL`, `GUBO_PASSWORD` — acesso à Gubo.
- Alertas: `ALERT_EMAIL_TO` + SMTP, e/ou `TELEGRAM_BOT_TOKEN` + `TELEGRAM_CHAT_ID`.

## Mapear os seletores da Gubo (passo obrigatório)

O arquivo `src/selectors.js` vem com placeholders (`TODO_SUBSTITUIR`). Você
precisa preencher com os seletores reais das telas da Gubo:

1. Abra a Gubo no navegador, F12 → aba **Elements**.
2. Para cada campo (login, cadastro de pedido, cadastro de produto), clique com
   o botão direito no `<input>` → **Copy → Copy selector** (ou use o
   `placeholder` do campo, que é mais estável).
3. Cole em `src/selectors.js` no campo correspondente.
4. Ajuste também o mapeamento payload→campos em `src/gubo.js`
   (`orderFieldsFromPayload` / `productFieldsFromPayload`) se necessário.

Enquanto um bloco estiver com placeholder, o worker **não** tenta preencher
aquela tela (evita cadastro errado) e registra no log.

## Rodar

```bash
# Teste rápido
npm start

# Verificação de layout sob demanda
npm run canary
```

### Como serviço (systemd)

```bash
sudo cp systemd/gubo-worker.service /etc/systemd/system/
# edite User/WorkingDirectory no arquivo conforme seu VPS
sudo systemctl daemon-reload
sudo systemctl enable --now gubo-worker
sudo journalctl -u gubo-worker -f   # logs em tempo real
```

## Segurança

- Exponha o worker por **HTTPS** (use um proxy reverso, ex.: Nginx + Let's Encrypt).
- As requisições são autenticadas por **HMAC-SHA256** com `SHARED_SECRET` e
  possuem janela anti-replay de 5 minutos.
- Nunca versione o `.env` (já está no `.gitignore`).

## Endpoints

- `POST /webhook` — recebe payloads assinados do WooCommerce.
- `GET /health` — verificação de saúde.
