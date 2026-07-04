=== Gubo for WooCommerce ===
Contributors: gubo
Tags: woocommerce, gubo, integração
Requires at least: 6.0
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 0.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Esqueleto base para a integração Gubo com WooCommerce.

== Description ==

Plugin de integração entre a Gubo e o WooCommerce. Esta versão inicial fornece
o esqueleto do plugin: verificação de dependência do WooCommerce, compatibilidade
com HPOS, hooks de ativação/desativação e uma aba de configurações em
WooCommerce > Configurações > Integração.

== Installation ==

1. Faça o upload da pasta `gubo-woo-plugin` para `/wp-content/plugins/`.
2. Ative o plugin no menu "Plugins" do WordPress.
3. Acesse WooCommerce > Configurações > Integração > Gubo para configurar.

== Changelog ==

= 0.2.0 =
* Sincronização de pedidos e produtos WooCommerce → Gubo via worker (RPA).
* Envio assíncrono e assinado (HMAC) para o worker; tela de configuração e log.
* Como a Gubo (Bubble) não expõe API de dados, a automação é feita pelo worker
  incluído na pasta /worker (Node + Playwright), com alertas por e-mail/Telegram.

= 0.1.0 =
* Versão inicial: esqueleto do plugin.
