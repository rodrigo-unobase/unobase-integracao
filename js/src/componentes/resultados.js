import { api, mensagemDeErro } from '../api.js';
import { dataBR, detalhesUnidade, dinheiro, link, plural } from '../formato.js';

// <div x-data="unobaseResultados({ somenteLivres: true })"></div>
// Opções: empreendimento (fixo), somenteLivres, ordem ('referencia' ou 'preco').
export function resultados(opcoes = {}) {
  return {
    dados: null,
    carregando: false,
    erro: '',
    dinheiro,
    detalhesUnidade,
    plural,

    init() {
      this.soltarPesquisa = this.$store.unobase.segurarPesquisa();
      this.$watch('$store.unobase.versao', () => this.carregar());
      if (this.$store.unobase.pronto) this.carregar();
    },

    destroy() {
      this.soltarPesquisa();
    },

    async carregar() {
      const e = this.$store.unobase;
      if (!e.periodoPermitido()) {
        this.dados = null;
        this.erro = 'Escolha as datas de entrada e saída.';

        return;
      }
      this.carregando = true;
      this.erro = '';
      try {
        this.dados = await api('disponibilidade', {
          entrada: e.entrada, saida: e.saida, adultos: e.adultos, criancas: e.criancas, quartos: e.quartos,
          empreendimento: opcoes.empreendimento || e.empreendimento, referencia: e.referencia, somente_livres: opcoes.somenteLivres ? 1 : '',
        });
      } catch (erro) {
        this.dados = null;
        this.erro = mensagemDeErro(erro);
      }
      this.carregando = false;
    },

    lista() {
      const unidades = this.dados ? [...this.dados.unidades] : [];
      unidades.sort((a, b) => (b.livre - a.livre) || (opcoes.ordem === 'preco' ? (a.preco || 0) - (b.preco || 0) : 0));

      return unidades;
    },

    resumo() {
      if (!this.dados) return '';
      const p = this.dados.periodo;
      const livres = opcoes.somenteLivres ? '' : ` (${plural(this.dados.livres, 'livre', 'livres')})`;

      return `${plural(this.dados.total, 'unidade', 'unidades')}${livres} · ${dataBR(p.entrada)} a ${dataBR(p.saida)} · ${plural(p.diarias, 'diária', 'diárias')}`;
    },

    linkUnidade(u) {
      const e = this.$store.unobase;

      return link('unidade', { id: u.id, referencia: u.referencia, entrada: e.entrada, saida: e.saida, adultos: e.adultos, criancas: e.criancas });
    },
  };
}

resultados.html = (T) => `
<section class="unb-componente unb-pilha" :class="carregando && 'unb-carregando'" aria-live="polite">
  <p class="${T.suave}" x-show="dados" x-text="resumo()"></p>
  <div class="unb-esqueleto" x-show="carregando && !dados"></div>
  <p class="${T.alerta}" x-show="erro" x-text="erro"></p>
  <p class="${T.alerta}" x-show="dados && dados.total === 0">Nenhuma unidade para essa busca. Tente outras datas ou menos filtros.</p>
  <div class="unb-grade-cards">
    <template x-for="u in lista()" :key="u.id">
      <article class="unb-card ${T.card}">
        <a class="unb-card-imagem" :href="linkUnidade(u)" :tabindex="linkUnidade(u) ? 0 : -1">
          <img x-show="u.imagem" :src="u.imagem" @error="u.imagem = null" :alt="u.titulo || u.referencia" loading="lazy">
          <span class="unb-sem-foto" x-show="!u.imagem">Sem foto</span>
        </a>
        <div class="${T.cardCorpo}">
          <div class="unb-linha">
            <span class="${T.suave}" x-text="u.empreendimento.nome"></span>
            <span :class="u.livre ? '${T.seloLivre}' : '${T.seloOcupado}'" x-text="u.livre ? 'Livre' : 'Ocupado'"></span>
          </div>
          <h3 class="${T.tituloCard}"><a :href="linkUnidade(u)" x-text="u.titulo || ('Unidade ' + u.referencia)"></a></h3>
          <p class="${T.suave}" x-text="detalhesUnidade(u)"></p>
          <p class="unb-preco" style="margin:0" x-show="u.preco !== undefined && u.livre">
            <strong x-text="dinheiro(u.preco)"></strong>
            <span class="${T.suave}" x-text="'por ' + plural(dados.periodo.diarias, 'diária', 'diárias')"></span>
          </p>
        </div>
      </article>
    </template>
  </div>
</section>`;
