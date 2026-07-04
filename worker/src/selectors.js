'use strict';

/**
 * ============================================================================
 *  MAPA DE SELETORES DA GUBO  (preencher com base no DevTools)
 * ============================================================================
 *
 * Como a Gubo é um app Bubble, os campos têm IDs dinâmicos. Prefira seletores
 * ESTÁVEIS, nesta ordem de preferência:
 *   1) placeholder:  input[placeholder="E-mail"]
 *   2) texto do botão: usar getByText/getByRole no gubo.js
 *   3) rótulo próximo / atributos de acessibilidade
 *   4) como último recurso, o seletor copiado do DevTools (Copy selector)
 *
 * Para cada tela, `required` lista os seletores que PRECISAM existir. Se algum
 * sumir, o worker entende que o layout mudou, aborta e dispara alerta (não
 * "chuta" o preenchimento).
 *
 * >>> Enquanto estiver com PLACEHOLDER, o worker roda em modo de verificação e
 *     avisa que os seletores ainda não foram mapeados. <<<
 */

const PLACEHOLDER = 'TODO_SUBSTITUIR';

const selectors = {
  // Marcador de que a config ainda não foi preenchida.
  _placeholder: PLACEHOLDER,

  login: {
    // URL da tela de login (relativa a GUBO_URL ou absoluta).
    url: '/login',
    emailInput: PLACEHOLDER, // ex.: 'input[placeholder="E-mail"]'
    passwordInput: PLACEHOLDER, // ex.: 'input[type="password"]'
    submitButtonText: 'Entrar', // texto do botão de login
    // Um elemento que só aparece quando JÁ está logado (para checar sessão).
    loggedInMarker: PLACEHOLDER, // ex.: 'text=Sair' ou um seletor do menu logado
    get required() {
      return [this.emailInput, this.passwordInput];
    },
  },

  order: {
    // URL da tela de cadastro de pedido.
    url: '/novo-pedido',
    fields: {
      // 'chaveDoPayload': 'seletor do input na Gubo'
      // Os valores vêm do payload enviado pelo WooCommerce (ver payload.js).
      customerName: PLACEHOLDER, // ex.: 'input[placeholder="Nome do cliente"]'
      customerEmail: PLACEHOLDER,
      customerDocument: PLACEHOLDER, // CPF/CNPJ
      total: PLACEHOLDER,
      // ... adicionar os demais campos conforme a tela da Gubo
    },
    saveButtonText: 'Salvar',
    // Elemento que confirma o sucesso do salvamento (toast, mensagem, etc.).
    successMarker: PLACEHOLDER, // ex.: 'text=Pedido salvo'
    get required() {
      return Object.values(this.fields).filter((s) => s !== PLACEHOLDER);
    },
  },

  product: {
    url: '/novo-produto',
    fields: {
      name: PLACEHOLDER,
      sku: PLACEHOLDER,
      price: PLACEHOLDER,
      stockQuantity: PLACEHOLDER,
      description: PLACEHOLDER,
    },
    saveButtonText: 'Salvar',
    successMarker: PLACEHOLDER,
    get required() {
      return Object.values(this.fields).filter((s) => s !== PLACEHOLDER);
    },
  },
};

/**
 * Indica se os seletores de uma seção ainda estão como placeholder.
 * @param {'login'|'order'|'product'} section
 * @returns {boolean}
 */
function isUnmapped(section) {
  const s = selectors[section];
  if (!s) return true;
  const values = section === 'login'
    ? [s.emailInput, s.passwordInput, s.loggedInMarker]
    : Object.values(s.fields).concat([s.successMarker]);
  return values.some((v) => v === PLACEHOLDER);
}

module.exports = { selectors, isUnmapped, PLACEHOLDER };
