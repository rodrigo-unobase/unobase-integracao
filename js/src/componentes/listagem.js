import { api, mensagemDeErro } from '../api.js';
import { dinheiro, link, plural } from '../formato.js';

// <div x-data="unobaseListagem()"></div>
// A listagem da página de resultados, como a do site da ABN: abas Todos / Disponíveis / Locados com a contagem,
// ordenação, 12 por página com paginação, e cards com a situação, as características, o período e o preço.
// Opções: situacao ('livre' | 'todos' | 'locado', padrão 'livre'), ordem ('alfabetica' | 'menor' | 'maior' | 'quartos'),
// porPagina (padrão 12), empreendimento (fixo), rolar (volta ao topo da lista ao trocar de página; padrão true).
const SITUACOES = [
  { id: 'todos', rotulo: 'Todos', cor: '#9ca3af' },
  { id: 'livre', rotulo: 'Disponíveis', cor: '#22c55e' },
  { id: 'locado', rotulo: 'Locados', cor: '#ef4444' },
];
const ORDENS = [
  { id: 'alfabetica', rotulo: 'Ordem alfabética' },
  { id: 'menor', rotulo: 'Menor valor' },
  { id: 'maior', rotulo: 'Maior valor' },
  { id: 'quartos', rotulo: 'Mais quartos' },
];
const VAZIO = {
  todos: 'Nenhum imóvel encontrado com esses filtros.',
  livre: 'Nenhum imóvel disponível com esses filtros.',
  locado: 'Nenhum imóvel locado com esses filtros.',
};

const texto = (v) => String(v || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
const porNome = (a, b) => texto(a.empreendimento.nome).localeCompare(texto(b.empreendimento.nome), 'pt-BR')
  || String(a.referencia).localeCompare(String(b.referencia), 'pt-BR', { numeric: true });
const precoOu = (u, semPreco) => (typeof u.preco === 'number' ? u.preco : semPreco);

export function listagem(opcoes = {}) {
  return {
    SITUACOES,
    ORDENS,
    situacao: SITUACOES.some((s) => s.id === opcoes.situacao) ? opcoes.situacao : 'livre',
    ordem: ORDENS.some((o) => o.id === opcoes.ordem) ? opcoes.ordem : 'alfabetica',
    porPagina: Number(opcoes.porPagina) > 0 ? Number(opcoes.porPagina) : 12,
    pagina: 1,
    dados: null,
    carregando: false,
    erro: '',
    pedido: 0,
    dinheiro,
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
      this.pagina = 1;
      if (!e.periodoPermitido()) {
        this.dados = null;
        this.erro = 'Escolha as datas de entrada e saída.';

        return;
      }
      const meu = ++this.pedido;
      this.carregando = true;
      this.erro = '';
      try {
        const dados = await api('disponibilidade', {
          entrada: e.entrada, saida: e.saida, adultos: e.adultos, criancas: e.criancas, quartos: e.quartos,
          empreendimento: opcoes.empreendimento || e.empreendimento, referencia: e.referencia,
        });
        if (meu === this.pedido) this.dados = dados;
      } catch (erro) {
        if (meu === this.pedido) {
          this.dados = null;
          this.erro = mensagemDeErro(erro);
        }
      }
      if (meu === this.pedido) this.carregando = false;
    },

    contagem(id) {
      if (!this.dados) return 0;
      if (id === 'livre') return this.dados.livres;
      if (id === 'locado') return this.dados.total - this.dados.livres;

      return this.dados.total;
    },

    filtrados() {
      const unidades = this.dados ? this.dados.unidades : [];
      const lista = this.situacao === 'todos' ? [...unidades] : unidades.filter((u) => u.livre === (this.situacao === 'livre'));
      const ordem = {
        menor: (a, b) => precoOu(a, Infinity) - precoOu(b, Infinity) || porNome(a, b),
        maior: (a, b) => precoOu(b, -Infinity) - precoOu(a, -Infinity) || porNome(a, b),
        quartos: (a, b) => (b.quartos || 0) - (a.quartos || 0) || porNome(a, b),
      }[this.ordem] || porNome;

      return lista.sort(ordem);
    },

    totalPaginas() {
      return Math.max(1, Math.ceil(this.filtrados().length / this.porPagina));
    },

    paginaAtual() {
      const inicio = (Math.min(this.pagina, this.totalPaginas()) - 1) * this.porPagina;

      return this.filtrados().slice(inicio, inicio + this.porPagina);
    },

    /** Até 5 números de página em volta da atual, como no site da ABN. */
    janela() {
      const total = this.totalPaginas();
      const inicio = Math.max(1, Math.min(this.pagina - 2, total - 4));
      const paginas = [];
      for (let n = inicio; n <= Math.min(total, inicio + 4); n++) paginas.push(n);

      return paginas;
    },

    escolherSituacao(id) {
      this.situacao = id;
      this.pagina = 1;
    },

    ordenar() {
      this.pagina = 1;
    },

    irPara(n) {
      this.pagina = Math.max(1, Math.min(n, this.totalPaginas()));
      if (opcoes.rolar !== false && this.$el.getBoundingClientRect().top < 0) {
        this.$el.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    },

    rotulo() {
      const n = this.filtrados().length;
      if (this.situacao === 'livre') return n === 1 ? '1 imóvel disponível' : `${n} imóveis disponíveis`;
      if (this.situacao === 'locado') return n === 1 ? '1 imóvel locado' : `${n} imóveis locados`;

      return `${plural(n, 'imóvel', 'imóveis')} · ${this.contagem('livre')} disponíveis, ${this.contagem('locado')} locados`;
    },

    /** "08/01 – 10/01 · casal + 1 criança · 2 quartos ou mais", como o resumo da ABN. */
    resumo() {
      const e = this.$store.unobase;
      const curta = (d) => d.split('-').reverse().slice(0, 2).join('/');
      const adultos = Number(e.adultos);
      const criancas = Number(e.criancas);
      const quartos = Number(e.quartos);
      const partes = [
        `${curta(e.entrada)} – ${curta(e.saida)}`,
        (adultos === 2 ? 'casal' : plural(adultos, 'adulto', 'adultos')) + (criancas > 0 ? ` + ${plural(criancas, 'criança', 'crianças')}` : ''),
        quartos > 0 ? `${plural(quartos, 'quarto', 'quartos')} ou mais` : 'todos os quartos',
      ];
      if (e.referencia) partes.push(`código ${e.referencia}`);

      return partes.join(' · ');
    },

    vazio() {
      return VAZIO[this.situacao];
    },

    temPreco(u) {
      return typeof u.preco === 'number' && u.preco > 0;
    },

    dataCurta(d) {
      return d ? d.split('-').reverse().join('/') : '—';
    },

    linkUnidade(u) {
      const e = this.$store.unobase;

      return link('unidade', { id: u.id, referencia: u.referencia, entrada: e.entrada, saida: e.saida, adultos: e.adultos, criancas: e.criancas });
    },

    horario(campo) {
      const r = this.$store.unobase.regras;

      return r && r[campo] ? r[campo].replace(':00', 'h').replace(':', 'h') : '';
    },
  };
}

listagem.html = (T) => `
<section class="unb-componente unb-pilha">
  <div class="unb-linha">
    <div class="${T.abas}" role="group" aria-label="Situação dos imóveis">
      <template x-for="s in SITUACOES" :key="s.id">
        <button type="button" :class="situacao === s.id ? '${T.abaAtiva}' : '${T.aba}'" :aria-pressed="situacao === s.id ? 'true' : 'false'" @click="escolherSituacao(s.id)">
          <span class="unb-ponto" :style="'background:' + s.cor"></span>
          <span x-text="s.rotulo"></span>
          <span x-show="dados" x-text="'(' + contagem(s.id) + ')'"></span>
        </button>
      </template>
    </div>
    <div class="unb-ordem">
      <label class="${T.suave}" :for="$id('unb-ordem')">Ordenar</label>
      <select class="${T.selecaoCurta}" :id="$id('unb-ordem')" x-model="ordem" @change="ordenar()">
        <template x-for="o in ORDENS" :key="o.id"><option :value="o.id" x-text="o.rotulo" :selected="o.id === ordem"></option></template>
      </select>
    </div>
  </div>
  <p class="${T.suave}" aria-live="polite" x-show="dados" x-text="rotulo() + ' · ' + resumo()"></p>
  <div class="unb-esqueleto" x-show="carregando && !dados"></div>
  <p class="${T.alerta}" x-show="erro" x-text="erro"></p>

  <div class="unb-grade-cards" :class="carregando && 'unb-carregando'">
    <template x-for="u in paginaAtual()" :key="u.id">
      <article class="unb-card unb-cartao ${T.card}" :class="!u.livre && 'unb-cartao-locado'">
        <div class="unb-cartao-topo">
          <a class="unb-card-imagem" :href="linkUnidade(u)" :tabindex="linkUnidade(u) ? 0 : -1">
            <img x-show="u.imagem" :src="u.imagem" @error="u.imagem = null" :alt="'Foto do imóvel ' + u.referencia" loading="lazy">
            <span class="unb-sem-foto" x-show="!u.imagem">Foto do imóvel</span>
          </a>
          <span class="unb-cartao-selo" :class="u.livre ? '${T.seloDisponivel}' : '${T.seloLocado}'" x-text="u.livre ? 'DISPONÍVEL' : 'LOCADO'"></span>
        </div>
        <div class="${T.cardCorpo} unb-cartao-corpo">
          <span class="${T.suave}" x-text="'Cód. ' + u.referencia"></span>
          <h3 class="${T.tituloCard}"><a :href="linkUnidade(u)" x-text="u.empreendimento.nome || u.titulo || ('Unidade ' + u.referencia)"></a></h3>
          <ul class="unb-caracteristicas" aria-label="Características">
            <li x-show="u.quartos" x-text="plural(u.quartos, 'quarto', 'quartos')"></li>
            <li x-show="u.banheiros" x-text="plural(u.banheiros, 'banheiro', 'banheiros')"></li>
            <li x-show="u.area_privativa" x-text="Math.round(u.area_privativa).toLocaleString('pt-BR') + ' m²'"></li>
            <li x-show="u.max_pessoas" x-text="'até ' + plural(u.max_pessoas, 'pessoa', 'pessoas')"></li>
          </ul>
          <div class="unb-periodo">
            <div><span>Entrada</span><strong x-text="dataCurta(dados.periodo.entrada)"></strong><span x-show="horario('horario_entrada')" x-text="'após ' + horario('horario_entrada')"></span></div>
            <div><span>Saída</span><strong x-text="dataCurta(dados.periodo.saida)"></strong><span x-show="horario('horario_saida')" x-text="'até ' + horario('horario_saida')"></span></div>
          </div>
          <div class="unb-cartao-rodape">
            <div x-show="temPreco(u)" class="unb-preco">
              <span class="${T.suave}" x-show="!u.livre">Valor para estas datas</span>
              <strong x-text="dinheiro(u.preco)"></strong>
              <span class="${T.suave}" x-text="'total de ' + plural(dados.periodo.diarias, 'diária', 'diárias')"></span>
            </div>
            <a x-show="u.livre && linkUnidade(u)" :href="linkUnidade(u)" class="${T.botaoLink}">Ver imóvel e reservar</a>
            <p class="unb-aviso-locado" x-show="!u.livre" x-text="'Já está locado nestas datas (' + dataCurta(dados.periodo.entrada) + ' a ' + dataCurta(dados.periodo.saida) + '). Altere as datas na busca para ver se fica livre.'"></p>
          </div>
        </div>
      </article>
    </template>
  </div>

  <div class="${T.vazio}" x-show="dados && filtrados().length === 0">
    <p style="margin:0;font-weight:600" x-text="vazio()"></p>
    <p class="${T.suave}" style="margin-top:.25rem">Tente outras datas ou outro empreendimento.</p>
  </div>

  <nav aria-label="Paginação" class="unb-paginacao" x-show="dados && totalPaginas() > 1">
    <ul class="${T.paginacao}">
      <li :class="pagina <= 1 ? '${T.pagItemDesativado}' : '${T.pagItem}'"><button type="button" class="${T.pagLink}" :disabled="pagina <= 1" @click="irPara(pagina - 1)">Anterior</button></li>
      <template x-for="n in janela()" :key="n">
        <li :class="n === pagina ? '${T.pagItemAtivo}' : '${T.pagItem}'">
          <button type="button" :class="n === pagina ? '${T.pagLinkAtivo}' : '${T.pagLink}'" :aria-current="n === pagina ? 'page' : null" @click="irPara(n)" x-text="n"></button>
        </li>
      </template>
      <li :class="pagina >= totalPaginas() ? '${T.pagItemDesativado}' : '${T.pagItem}'"><button type="button" class="${T.pagLink}" :disabled="pagina >= totalPaginas()" @click="irPara(pagina + 1)">Próxima</button></li>
    </ul>
  </nav>
</section>`;
