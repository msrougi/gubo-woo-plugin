# Gubo for WooCommerce

Esqueleto base do plugin de integração **Gubo + WooCommerce**.

## Visão geral

Este repositório contém a estrutura inicial de um plugin WordPress/WooCommerce
seguindo as convenções da comunidade. Ele já inclui:

- Cabeçalho de plugin com metadados e requisitos de PHP/WP/WC.
- Carregamento via padrão *singleton* (`Gubo_Woo`).
- Verificação de dependência do WooCommerce (aviso no admin se ausente).
- Declaração de compatibilidade com HPOS (High-Performance Order Storage).
- Hooks de ativação e desativação.
- Aba de configurações em **WooCommerce → Configurações → Integração → Gubo**.
- Rotina de desinstalação (`uninstall.php`).
- Suporte a internacionalização (`languages/gubo-woo.pot`).

## Estrutura

```
gubo-woo-plugin/
├── gubo-woo-plugin.php              # Arquivo principal (cabeçalho + bootstrap)
├── uninstall.php                    # Limpeza ao desinstalar
├── includes/
│   ├── class-gubo-woo.php           # Classe principal (singleton)
│   ├── class-gubo-woo-activator.php # Ativação
│   ├── class-gubo-woo-deactivator.php # Desativação
│   └── class-gubo-woo-settings.php  # Aba de configurações
├── assets/
│   ├── css/admin.css
│   └── js/admin.js
├── languages/
│   └── gubo-woo.pot
├── composer.json
├── readme.txt                       # Readme padrão do WordPress.org
└── README.md
```

## Requisitos

- WordPress 6.0+
- WooCommerce 7.0+
- PHP 7.4+

## Desenvolvimento

```bash
composer install
composer lint       # roda o PHP_CodeSniffer (WPCS)
composer lint:fix   # corrige automaticamente o que for possível
```

## Licença

GPL-2.0-or-later.
