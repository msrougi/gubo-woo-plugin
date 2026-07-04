# Gubo for WooCommerce

Integração **WooCommerce → Gubo** que sincroniza **pedidos e produtos**.

## Por que RPA (e não API)

A Gubo é um app **Bubble** e **não expõe uma Data API** — o endpoint `meta`
mostra apenas alguns workflows de pagamento, nada de produto/pedido. Como não há
API oficial para gravar dados, a integração é feita em duas partes:

1. **Plugin WordPress** (esta pasta) — detecta pedidos/produtos no WooCommerce e
   envia, de forma assíncrona e assinada (HMAC), para um worker.
2. **Worker** (pasta [`worker/`](worker/)) — um serviço Node + Playwright rodando
   num VPS que **automatiza a interface da Gubo** (login, preenchimento e
   salvamento dos formulários), com fila, retentativa, idempotência, detecção de
   mudança de layout e alertas por **e-mail** e **Telegram**.

```
WooCommerce (plugin) ──POST assinado──► worker (VPS, Playwright) ──► Gubo (Bubble)
```

## O que o plugin faz

- Cabeçalho de plugin, *singleton* (`Gubo_Woo`), checagem de WooCommerce e HPOS.
- Aba **WooCommerce → Configurações → Integração → Gubo**: habilitar, URL do
  worker, segredo compartilhado, quais status de pedido disparam o envio, e
  toggles de pedidos/produtos.
- Envio assíncrono (Action Scheduler / wp-cron) com assinatura HMAC-SHA256.
- **Log de sincronização** em *WooCommerce → Gubo Sync*.
- Rotina de desinstalação e i18n.

## Estrutura

```
gubo-woo-plugin/
├── gubo-woo-plugin.php              # Arquivo principal (cabeçalho + bootstrap)
├── uninstall.php                    # Limpeza ao desinstalar (opções + tabela)
├── includes/
│   ├── class-gubo-woo.php           # Classe principal (singleton)
│   ├── class-gubo-woo-activator.php # Ativação (cria tabela de log)
│   ├── class-gubo-woo-deactivator.php # Desativação
│   ├── class-gubo-woo-settings.php  # Aba de configurações
│   ├── class-gubo-woo-http.php      # Cliente HTTP assinado (HMAC)
│   ├── class-gubo-woo-payload.php   # Monta payloads de pedido/produto
│   ├── class-gubo-woo-sync.php      # Hooks do WooCommerce + envio assíncrono
│   ├── class-gubo-woo-logger.php    # Tabela e API de log
│   └── class-gubo-woo-admin-log.php # Tela de log no admin
├── assets/  languages/  composer.json  readme.txt  README.md
└── worker/                          # Worker RPA (Node + Playwright) — ver worker/README.md
```

## Requisitos

- WordPress 6.0+ · WooCommerce 7.0+ · PHP 7.4+
- Para o worker: um VPS com Node 18+ (ver [`worker/README.md`](worker/README.md))

## Configuração rápida

1. Instale e ative o plugin; vá em **WooCommerce → Configurações → Integração → Gubo**.
2. Suba o worker no VPS (siga [`worker/README.md`](worker/README.md)) e mapeie os
   seletores da Gubo em `worker/src/selectors.js`.
3. No plugin, informe a **URL do worker** e o **segredo compartilhado** (o mesmo
   `SHARED_SECRET` do worker). Pronto.

## Desenvolvimento

```bash
composer install
composer lint       # roda o PHP_CodeSniffer (WPCS)
composer lint:fix   # corrige automaticamente o que for possível
```

## Licença

GPL-2.0-or-later.
