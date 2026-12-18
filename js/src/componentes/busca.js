import { api } from '../api.js';
import { somarDias } from '../formato.js';

// <div x-data="unobaseBusca({ destino: '/busca.php' })"></div>
// destino: página de resultados (sem ele: o de um unobaseRedirecione da página, senão links.busca da configuração;
// sem nenhum, só atualiza a página atual).
// empreendimento: fixa o empreendimento (o campo some).
export function busca(opcoes = {}) {
  return {
    f: { entrada: '', saida: '', adultos: '2', criancas: '0', quartos: '', empreendimento: '' },
    empreendimentos: [],
    fixo: { empreendimento: opcoes.empreendimento ? String(opcoes.empreendimento) : '' },
    erro: '',

    init() {
      api('empreendimentos').then((d) => { this.empreendimentos = d.empreendimentos || []; }).catch(() => {});
      this.$watch('$store.unobase.versao', () => this.copiar());
      this.copiar();
    },

    copiar() {
      const e = this.$store.unobase;
      this.f = { entrada: e.entrada, saida: e.saida, adultos: e.adultos, criancas: e.criancas, quartos: e.quartos, empreendimento: this.fixo.empreendimento || e.empreendimento };
    },

    limites() {
      const p = this.$store.unobase.regras && this.$store.unobase.regras.periodo_permitido;

      return {
        minEntrada: p ? p.primeira_entrada : '',
        maxEntrada: p ? somarDias(p.ultima_saida, -1) : '',
        minSaida: this.f.entrada ? somarDias(this.f.entrada, 1) : (p ? somarDias(p.primeira_entrada, 1) : ''),
        maxSaida: p ? p.ultima_saida : '',
      };
    },

    trocouEntrada() {
      if (this.f.entrada && (!this.f.saida || this.f.saida <= this.f.entrada)) this.f.saida = somarDias(this.f.entrada, 2);
    },

    buscar() {
      this.erro = '';
      if (!this.f.entrada || !this.f.saida || this.f.saida <= this.f.entrada) {
        this.erro = 'Escolha a data de entrada e uma data de saída depois dela.';

        return;
      }
      this.$store.unobase.definir(this.f);
      this.$store.unobase.pesquisar(opcoes.destino);
    },
  };
}

busca.html = (T) => `
<form class="unb-componente ${T.caixa}" @submit.prevent="buscar()" novalidate>
  <div class="unb-grade-campos">
    <div>
      <label class="${T.rotulo}" :for="$id('unb-entrada')">Entrada</label>
      <input type="date" class="${T.campo}" :id="$id('unb-entrada')" x-model="f.entrada" @change="trocouEntrada()" :min="limites().minEntrada" :max="limites().maxEntrada" required>
    </div>
    <div>
      <label class="${T.rotulo}" :for="$id('unb-saida')">Saída</label>
      <input type="date" class="${T.campo}" :id="$id('unb-saida')" x-model="f.saida" :min="limites().minSaida" :max="limites().maxSaida" required>
    </div>
    <div>
      <label class="${T.rotulo}" :for="$id('unb-adultos')">Adultos</label>
      <select class="${T.selecao}" :id="$id('unb-adultos')" x-model="f.adultos">
        <template x-for="n in 12" :key="n"><option :value="String(n)" x-text="n"></option></template>
      </select>
    </div>
    <div>
      <label class="${T.rotulo}" :for="$id('unb-criancas')">Crianças</label>
      <select class="${T.selecao}" :id="$id('unb-criancas')" x-model="f.criancas">
        <template x-for="n in 11" :key="n"><option :value="String(n - 1)" x-text="n - 1"></option></template>
      </select>
    </div>
    <div>
      <label class="${T.rotulo}" :for="$id('unb-quartos')">Quartos</label>
      <select class="${T.selecao}" :id="$id('unb-quartos')" x-model="f.quartos">
        <option value="">Qualquer</option>
        <template x-for="n in 5" :key="n"><option :value="String(n)" x-text="n + ' ou mais'"></option></template>
      </select>
    </div>
    <div x-show="!fixo.empreendimento && empreendimentos.length > 1">
      <label class="${T.rotulo}" :for="$id('unb-emp')">Empreendimento</label>
      <select class="${T.selecao}" :id="$id('unb-emp')" x-model="f.empreendimento">
        <option value="">Todos</option>
        <template x-for="e in empreendimentos" :key="e.id"><option :value="String(e.id)" x-text="e.nome" :selected="String(e.id) === f.empreendimento"></option></template>
      </select>
    </div>
    <div><button type="submit" class="${T.botao}">Buscar</button></div>
  </div>
  <p class="${T.erro}" style="margin-top:.75rem" x-show="erro" x-text="erro" role="alert"></p>
</form>`;
