import { api, mensagemDeErro } from '../api.js';
import { config } from '../config.js';
import { link, nomeMes } from '../formato.js';

// <div x-data="unobaseMapa({ empreendimento: 12 })"></div>
// O empreendimento também pode vir do endereço (?empreendimento=12) ou da busca. Sem empreendimento fixo na tag, o
// mapa mostra um seletor com os empreendimentos (seletor: false tira) e começa pelo primeiro. Trocar no seletor
// atualiza o ?empreendimento= do endereço, para o link ser compartilhável. Mês inicial: o da entrada da busca.
export function mapa(opcoes = {}) {
  return {
    escolhido: '',
    empreendimentos: [],
    mes: 0,
    ano: 0,
    dados: null,
    carregando: false,
    erro: '',
    nomeMes,

    init() {
      this.$watch('$store.unobase.versao', () => this.comecar());
      if (this.$store.unobase.pronto) this.comecar();
    },

    empreendimento() {
      const q = new URLSearchParams(window.location.search).get(config().parametros.empreendimento);

      return String(opcoes.empreendimento || this.escolhido || q || this.$store.unobase.empreendimento || '');
    },

    temSeletor() {
      return !opcoes.empreendimento && opcoes.seletor !== false && this.empreendimentos.length > 1;
    },

    async carregarEmpreendimentos() {
      if (opcoes.empreendimento || opcoes.seletor === false) return;
      try {
        this.empreendimentos = (await api('empreendimentos')).empreendimentos || [];
      } catch (erro) {
        this.empreendimentos = [];
      }
      const atual = this.empreendimento();
      if (this.empreendimentos.length && !this.empreendimentos.some((e) => String(e.id) === atual)) {
        this.escolhido = String(this.empreendimentos[0].id);
      } else {
        this.escolhido = atual;
      }
    },

    escolher() {
      if (opcoes.endereco !== false && window.history && window.history.replaceState) {
        const url = new URL(window.location.href);
        url.searchParams.set(config().parametros.empreendimento, this.escolhido);
        window.history.replaceState(window.history.state, '', url);
      }
      this.carregar();
    },

    async comecar() {
      if (!this.mes) {
        const base = this.$store.unobase.entrada ? new Date(this.$store.unobase.entrada + 'T12:00:00') : new Date();
        this.mes = opcoes.mes || base.getMonth() + 1;
        this.ano = opcoes.ano || base.getFullYear();
      }
      if (!this.empreendimentos.length) await this.carregarEmpreendimentos();
      this.carregar();
    },

    async carregar() {
      if (!this.empreendimento()) {
        this.erro = 'Escolha um empreendimento.';

        return;
      }
      this.carregando = true;
      this.erro = '';
      try {
        this.dados = await api('mapa', { empreendimento: this.empreendimento(), mes: this.mes, ano: this.ano });
      } catch (erro) {
        this.dados = null;
        this.erro = mensagemDeErro(erro);
      }
      this.carregando = false;
    },

    mover(passo) {
      const d = new Date(this.ano, this.mes - 1 + passo, 1);
      this.mes = d.getMonth() + 1;
      this.ano = d.getFullYear();
      this.carregar();
    },

    podeVoltar() {
      const hoje = new Date();

      return this.ano * 12 + this.mes > (hoje.getFullYear() - 1) * 12 + hoje.getMonth() + 1;
    },

    podeAvancar() {
      const hoje = new Date();

      return this.ano * 12 + this.mes < (hoje.getFullYear() + 1) * 12 + 12;
    },

    estilo(status) {
      const leg = this.dados.legenda;
      const saida = (leg.s && leg.s.cor) || '#0f172a';
      if (status === 'sm') return `background:linear-gradient(135deg, ${saida} 50%, #ffffff 50%)`;
      if (status === 'se') return `background:linear-gradient(135deg, ${saida} 50%, ${(leg.h && leg.h.cor) || '#1e40af'} 50%)`;

      return `background:${(leg[status] && leg[status].cor) || '#ffffff'}`;
    },

    titulo(u, i, status) {
      const leg = this.dados.legenda[status];

      return `${u.referencia} · ${this.dados.dias[i].numero}/${this.mes}: ${leg ? leg.rotulo : status}`;
    },

    linkUnidade(u) {
      return link('unidade', { id: u.id, referencia: u.referencia, entrada: this.$store.unobase.entrada, saida: this.$store.unobase.saida });
    },
  };
}

mapa.html = (T) => `
<section class="unb-componente ${T.caixa}" :class="carregando && 'unb-carregando'">
  <div class="unb-mapa-seletor" x-show="temSeletor()">
    <label class="${T.rotulo}" :for="$id('unb-mapa-emp')">Empreendimento</label>
    <select class="${T.selecao}" :id="$id('unb-mapa-emp')" x-model="escolhido" @change="escolher()">
      <template x-for="e in empreendimentos" :key="e.id"><option :value="String(e.id)" x-text="e.nome" :selected="String(e.id) === escolhido"></option></template>
    </select>
  </div>
  <div class="unb-navegacao">
    <button type="button" class="${T.botaoSec}" @click="mover(-1)" :disabled="!podeVoltar()" aria-label="Mês anterior">‹</button>
    <div style="text-align:center">
      <strong x-text="mes ? nomeMes(mes, ano) : ''"></strong>
      <div class="${T.suave}" x-show="dados" x-text="dados && dados.empreendimento.nome"></div>
    </div>
    <button type="button" class="${T.botaoSec}" @click="mover(1)" :disabled="!podeAvancar()" aria-label="Próximo mês">›</button>
  </div>
  <p class="${T.alerta}" x-show="erro" x-text="erro"></p>
  <div class="unb-esqueleto" x-show="carregando && !dados"></div>
  <template x-if="dados">
    <div>
      <div class="unb-mapa-rolagem">
        <table class="unb-mapa">
          <thead>
            <tr>
              <th class="unb-mapa-ref">Unidade</th>
              <template x-for="d in dados.dias" :key="d.data">
                <th :class="{ 'unb-fds': d.fim_de_semana, 'unb-hoje': d.hoje }"><span x-text="d.numero"></span><small x-text="d.semana.slice(0, 1)"></small></th>
              </template>
            </tr>
          </thead>
          <tbody>
            <template x-for="u in dados.unidades" :key="u.id">
              <tr>
                <th class="unb-mapa-ref"><a :href="linkUnidade(u)" x-text="u.referencia"></a></th>
                <template x-for="(s, i) in u.dias" :key="i"><td :style="estilo(s)" :title="titulo(u, i, s)"></td></template>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <div class="unb-legenda">
        <template x-for="[codigo, item] in Object.entries(dados.legenda)" :key="codigo">
          <span><i :style="estilo(codigo)"></i><span x-text="item.rotulo"></span></span>
        </template>
      </div>
    </div>
  </template>
</section>`;
