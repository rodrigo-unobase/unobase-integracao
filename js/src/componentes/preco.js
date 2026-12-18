import { api, mensagemDeErro } from '../api.js';
import { config } from '../config.js';
import { dataBR, dinheiro, link, plural } from '../formato.js';

// <div x-data="unobasePreco({ unidade: 586 })"></div>  (ou ?unidade=586 no endereço)
// Confere no Unobase se a unidade está livre no período da busca e mostra o preço. O botão "Quero reservar" usa o
// modelo links.reservar (ex.: WhatsApp ou formulário do site), com {referencia} {entrada} {saida} {adultos} {criancas} {preco}.
export function preco(opcoes = {}) {
  return {
    dados: null,
    carregando: false,
    erro: '',
    dinheiro,
    dataBR,
    plural,

    init() {
      this.$watch('$store.unobase.versao', () => this.carregar());
      if (this.$store.unobase.pronto) this.carregar();
    },

    unidade() {
      return String(opcoes.unidade || new URLSearchParams(window.location.search).get(config().parametros.unidade) || '');
    },

    async carregar() {
      const e = this.$store.unobase;
      this.erro = '';
      if (!e.periodoPermitido()) {
        this.dados = null;

        return;
      }
      this.carregando = true;
      try {
        this.dados = await api('preco', { id: this.unidade(), entrada: e.entrada, saida: e.saida });
      } catch (erro) {
        this.dados = null;
        this.erro = mensagemDeErro(erro);
      }
      this.carregando = false;
    },

    excedePessoas() {
      return this.dados && this.dados.unidade.max_pessoas && this.$store.unobase.pessoas() > this.dados.unidade.max_pessoas;
    },

    linkReservar() {
      if (!this.dados || !this.dados.livre) return null;
      const e = this.$store.unobase;

      return link('reservar', {
        id: this.dados.unidade.id, referencia: this.dados.unidade.referencia, entrada: e.entrada, saida: e.saida,
        entrada_br: dataBR(e.entrada), saida_br: dataBR(e.saida), adultos: e.adultos, criancas: e.criancas, preco: dinheiro(this.dados.preco),
      });
    },
  };
}

preco.html = (T) => `
<section class="unb-componente ${T.caixa} unb-pilha" :class="carregando && 'unb-carregando'" aria-live="polite">
  <p class="${T.suave}" x-show="!dados && !erro && !carregando">Escolha as datas de entrada e saída para ver o preço.</p>
  <div class="unb-esqueleto" style="min-height:60px" x-show="carregando && !dados"></div>
  <p class="${T.erro}" x-show="erro" x-text="erro"></p>
  <template x-if="dados">
    <div class="unb-pilha">
      <p class="${T.suave}" x-text="dataBR(dados.periodo.entrada) + ' a ' + dataBR(dados.periodo.saida) + ' · ' + plural(dados.periodo.diarias, 'diária', 'diárias')"></p>
      <template x-if="dados.livre">
        <div class="unb-pilha">
          <div>
            <div class="${T.destaque}" x-text="dinheiro(dados.preco)"></div>
            <p class="${T.suave}" x-show="dados.diaria_media" x-text="'Média de ' + dinheiro(dados.diaria_media) + ' por diária'"></p>
          </div>
          <p class="${T.alerta}" x-show="excedePessoas()" x-text="'Esta unidade acomoda até ' + plural(dados.unidade.max_pessoas, 'pessoa', 'pessoas') + '.'"></p>
          <a class="${T.botao}" x-show="linkReservar()" :href="linkReservar()" target="_blank" rel="noopener">Quero reservar</a>
        </div>
      </template>
      <p class="${T.alerta}" x-show="!dados.livre">Ocupada nessas datas. Escolha outras datas no calendário.</p>
    </div>
  </template>
</section>`;
