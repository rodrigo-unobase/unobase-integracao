import { api } from './api.js';
import { config } from './config.js';
import { urlLocal } from './api.js';

// A busca do visitante, compartilhada por todos os componentes da página (Alpine.store('unobase')).
// Ordem, como no site da ABN: parâmetro do endereço > sessão (do servidor e do navegador) > busca padrão do Unobase.
const CHAVE_NAVEGADOR = 'unobase-estado';
const FORMATOS = {
  entrada: /^\d{4}-\d{2}-\d{2}$/, saida: /^\d{4}-\d{2}-\d{2}$/, adultos: /^[1-9]\d?$/, criancas: /^\d{1,2}$/,
  quartos: /^[1-9]\d?$/, empreendimento: /^[1-9]\d{0,8}$/, referencia: /^[A-Za-z0-9-]{1,20}$/,
};

export function limpar(dados) {
  const limpo = {};
  for (const [campo, formato] of Object.entries(FORMATOS)) {
    const v = dados && dados[campo] !== undefined && dados[campo] !== null ? String(dados[campo]).trim() : '';
    if (formato.test(v)) limpo[campo] = v;
  }
  if (limpo.entrada && limpo.saida && limpo.saida <= limpo.entrada) delete limpo.saida;

  return limpo;
}

function doEndereco() {
  const { parametros } = config();
  const q = new URLSearchParams(window.location.search);
  const dados = {};
  for (const campo of Object.keys(FORMATOS)) {
    if (q.has(parametros[campo])) dados[campo] = q.get(parametros[campo]);
  }

  return limpar(dados);
}

function doNavegador() {
  try {
    return limpar(JSON.parse(window.sessionStorage.getItem(CHAVE_NAVEGADOR) || '{}'));
  } catch (e) {
    return {};
  }
}

export function criarEstado() {
  return {
    entrada: '', saida: '', adultos: '2', criancas: '0', quartos: '', empreendimento: '', referencia: '',
    regras: null,
    pronto: false,
    versao: 0,

    async iniciar() {
      try {
        this.regras = await api('regras');
      } catch (e) {
        this.regras = null; // sem regras: os componentes mostram o erro quando carregarem
      }
      const padrao = limpar((this.regras && this.regras.busca_padrao) || { adultos: 2, criancas: 0 });
      const juntos = { ...padrao, ...doNavegador(), ...limpar(config().estado), ...doEndereco() };
      Object.assign(this, { adultos: '2', criancas: '0', quartos: '', empreendimento: '', referencia: '' }, juntos);
      if (!this.periodoPermitido()) {
        this.entrada = padrao.entrada || '';
        this.saida = padrao.saida || '';
      }
      this.pronto = true;
      this.versao++;
    },

    /** Datas dentro do que a imobiliária aceita (entrada a partir de hoje, saída até a antecedência máxima). */
    periodoPermitido() {
      if (!this.entrada || !this.saida || this.saida <= this.entrada) return false;
      const p = this.regras && this.regras.periodo_permitido;

      return !p || (this.entrada >= p.primeira_entrada && this.saida <= p.ultima_saida);
    },

    pessoas() {
      return Number(this.adultos || 0) + Number(this.criancas || 0);
    },

    /** Muda a busca (um ou mais campos) e avisa os componentes; '' apaga o campo. */
    definir(parcial) {
      for (const campo of Object.keys(FORMATOS)) {
        if (parcial[campo] === undefined) continue;
        const v = limpar({ [campo]: parcial[campo] })[campo];
        this[campo] = v === undefined ? (campo === 'adultos' ? '2' : campo === 'criancas' ? '0' : '') : v;
      }
      const atual = limpar(this);
      try {
        window.sessionStorage.setItem(CHAVE_NAVEGADOR, JSON.stringify(atual));
      } catch (e) { /* navegação privada: segue sem guardar */ }
      if (config().sessao) {
        fetch(urlLocal({ r: 'estado' }), {
          method: 'POST', credentials: 'same-origin', keepalive: true,
          headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(atual),
        }).catch(() => {});
      }
      this.versao++;
      window.dispatchEvent(new CustomEvent('unobase:busca', { detail: atual }));
    },

    /**
     * O visitante pediu a busca (botão Buscar). Destino: o da própria busca > nenhum, se a página tem listagem ou
     * resultados (eles marcam segurar no evento unobase:pesquisar e já acompanham o estado) > o de um
     * unobaseRedirecione da página (marca destino no evento) > links.busca da configuração.
     */
    pesquisar(destino) {
      if (destino) {
        this.irPara(destino);

        return;
      }
      const pedido = { busca: limpar(this), segurar: false, destino: '' };
      window.dispatchEvent(new CustomEvent('unobase:pesquisar', { detail: pedido }));
      if (pedido.segurar) {
        this.atualizarEndereco();
      } else if (pedido.destino || config().links.busca) {
        this.irPara(pedido.destino || config().links.busca);
      }
    },

    /** Põe a busca no endereço da página atual (link compartilhável), sem recarregar e mantendo os outros parâmetros. */
    atualizarEndereco() {
      const { parametros } = config();
      const url = new URL(window.location.href);
      for (const campo of Object.keys(FORMATOS)) url.searchParams.delete(parametros[campo]);
      for (const [chave, valor] of new URLSearchParams(this.paraEndereco())) url.searchParams.set(chave, valor);
      try {
        window.history.replaceState(window.history.state, '', url.toString());
      } catch (e) { /* página em sandbox (iframe): segue sem mudar o endereço */ }
    },

    /** Para listagem e resultados: a pesquisa fica nesta página. Devolve a função que desfaz (para o destroy). */
    segurarPesquisa() {
      const ouvinte = (evento) => { evento.detail.segurar = true; };
      window.addEventListener('unobase:pesquisar', ouvinte);

      return () => window.removeEventListener('unobase:pesquisar', ouvinte);
    },

    irPara(destino) {
      const alvo = new URL(destino, window.location.href);
      if (alvo.pathname === window.location.pathname) return;
      window.location.href = destino + (destino.includes('?') ? '&' : '?') + this.paraEndereco();
    },

    /** Parâmetros do endereço com a busca atual (para links e para a página de resultados). */
    paraEndereco(extra = {}) {
      const { parametros } = config();
      const q = new URLSearchParams();
      for (const [campo, valor] of Object.entries({ ...limpar(this), ...extra })) {
        if (valor !== '' && parametros[campo]) q.set(parametros[campo], valor);
      }

      return q.toString();
    },
  };
}
