import { api, mensagemDeErro } from '../api.js';
import { config } from '../config.js';
import { iso, nomeMes } from '../formato.js';

// <div x-data="unobaseCalendario({ unidade: 586 })"></div>  (ou ?unidade=586 no endereço)
// O visitante clica na entrada e depois na saída; a escolha vira a busca da página (o preço atualiza junto).
// Opções: meses (quantos lado a lado; padrão 2).
export function calendario(opcoes = {}) {
  return {
    inicio: null, // { mes, ano } do primeiro mês mostrado
    meses: [],
    carregando: false,
    erro: '',
    escolhendo: false,
    nomeMes,

    init() {
      this.$watch('$store.unobase.versao', () => { if (!this.inicio) this.comecar(); });
      if (this.$store.unobase.pronto) this.comecar();
    },

    unidade() {
      return String(opcoes.unidade || new URLSearchParams(window.location.search).get(config().parametros.unidade) || '');
    },

    comecar() {
      const base = this.$store.unobase.entrada ? new Date(this.$store.unobase.entrada + 'T12:00:00') : new Date();
      this.inicio = { mes: base.getMonth() + 1, ano: base.getFullYear() };
      this.carregar();
    },

    async carregar() {
      if (!this.unidade()) {
        this.erro = 'Unidade não informada.';

        return;
      }
      this.carregando = true;
      this.erro = '';
      const pedidos = [];
      for (let i = 0; i < (opcoes.meses || 2); i++) {
        const d = new Date(this.inicio.ano, this.inicio.mes - 1 + i, 1);
        pedidos.push(api('calendario', { id: this.unidade(), mes: d.getMonth() + 1, ano: d.getFullYear() }));
      }
      try {
        this.meses = (await Promise.all(pedidos)).map((c) => ({ ...c, vazios: new Date(c.periodo.ano, c.periodo.mes - 1, 1).getDay() }));
      } catch (erro) {
        this.meses = [];
        this.erro = mensagemDeErro(erro);
      }
      this.carregando = false;
    },

    mover(passo) {
      const d = new Date(this.inicio.ano, this.inicio.mes - 1 + passo, 1);
      this.inicio = { mes: d.getMonth() + 1, ano: d.getFullYear() };
      this.carregar();
    },

    podeVoltar() {
      const hoje = new Date();

      return this.inicio && this.inicio.ano * 12 + this.inicio.mes > hoje.getFullYear() * 12 + hoje.getMonth() + 1;
    },

    status(data) {
      for (const m of this.meses) {
        const d = m.dias.find((x) => x.data === data);
        if (d) return d.status;
      }

      return null;
    },

    passado(data) {
      return data < iso(new Date());
    },

    /** Todos os dias de a até b (inclusive) livres; o primeiro pode ser "livre à tarde". */
    intervaloLivre(a, b) {
      for (let d = new Date(a + 'T12:00:00'); iso(d) <= b; d.setDate(d.getDate() + 1)) {
        const s = this.status(iso(d));
        if (!(s === 'livre' || (iso(d) === a && s === 'livre_a_tarde'))) return false;
      }

      return true;
    },

    clicar(dia) {
      const e = this.$store.unobase;
      if (this.escolhendo && dia.data > e.entrada) {
        if (!this.intervaloLivre(e.entrada, dia.data)) {
          this.erro = 'Há dias ocupados nesse período. Escolha outra saída.';

          return;
        }
        this.escolhendo = false;
        this.erro = '';
        e.definir({ entrada: e.entrada, saida: dia.data });

        return;
      }
      if (dia.status === 'ocupado' || this.passado(dia.data)) return;
      this.erro = '';
      this.escolhendo = true;
      e.entrada = dia.data;
      e.saida = '';
    },

    classe(dia) {
      const e = this.$store.unobase;
      if (this.passado(dia.data)) return 'unb-dia-passado';
      if (dia.data === e.entrada || dia.data === e.saida) return 'unb-dia-escolhido';
      if (e.entrada && e.saida && dia.data > e.entrada && dia.data < e.saida) return 'unb-dia-intervalo';

      return { ocupado: 'unb-dia-ocupado', livre_a_tarde: 'unb-dia-tarde' }[dia.status] || '';
    },

    rotulo(dia) {
      const nomes = { livre: 'livre', livre_a_tarde: 'livre a partir da tarde', ocupado: 'ocupado' };

      return `${dia.numero}: ${nomes[dia.status] || dia.status}`;
    },

    instrucao() {
      return this.escolhendo ? 'Agora clique no dia da saída.' : 'Clique no dia da entrada.';
    },
  };
}

calendario.html = (T) => `
<section class="unb-componente ${T.caixa}" :class="carregando && 'unb-carregando'">
  <div class="unb-navegacao">
    <button type="button" class="${T.botaoSec}" @click="mover(-1)" :disabled="!podeVoltar()" aria-label="Meses anteriores">‹</button>
    <span class="${T.suave}" x-text="instrucao()"></span>
    <button type="button" class="${T.botaoSec}" @click="mover(1)" aria-label="Próximos meses">›</button>
  </div>
  <p class="${T.alerta}" style="margin-bottom:.5rem" x-show="erro" x-text="erro" role="alert"></p>
  <div class="unb-esqueleto" x-show="carregando && !meses.length"></div>
  <div class="unb-meses">
    <template x-for="m in meses" :key="m.periodo.ano + '-' + m.periodo.mes">
      <div>
        <div class="unb-mes-nome" x-text="nomeMes(m.periodo.mes, m.periodo.ano)"></div>
        <div class="unb-dias">
          <template x-for="s in ['D', 'S', 'T', 'Q', 'Q', 'S', 'S']"><span class="unb-semana" x-text="s"></span></template>
          <template x-for="n in m.vazios"><span class="unb-dia unb-dia-vazio"></span></template>
          <template x-for="d in m.dias" :key="d.data">
            <button type="button" class="unb-dia" :class="classe(d)" @click="clicar(d)" :disabled="passado(d.data)" :aria-label="rotulo(d)" x-text="d.numero"></button>
          </template>
        </div>
      </div>
    </template>
  </div>
  <div class="unb-legenda">
    <span><i style="background:#f0fdf4"></i>Livre</span>
    <span><i class="unb-dia-tarde"></i>Livre à tarde (dá para entrar)</span>
    <span><i style="background:var(--unobase-ocupado)"></i>Ocupado</span>
  </div>
</section>`;
