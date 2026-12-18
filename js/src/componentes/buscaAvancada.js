import { busca } from './busca.js';

// <div x-data="unobaseBuscaAvancada({ destino: '/imoveis.php' })"></div>
// A busca completa, como a do site da ABN: empreendimento, datas, adultos, crianças, quartos e código do imóvel.
// Opções: destino (como na unobaseBusca), empreendimento (fixa e esconde o campo), referencia: false (esconde o código).
const ADULTOS = ['um adulto', 'casal', 'três adultos', 'quatro adultos', 'cinco adultos', 'seis adultos', 'sete adultos',
  'oito adultos', 'nove adultos', 'dez adultos', 'onze adultos', 'doze adultos', 'treze adultos', 'quatorze adultos'];
const CRIANCAS = ['sem crianças', 'uma criança', 'duas crianças', 'três crianças', 'quatro crianças', 'cinco crianças', 'seis crianças'];
const QUARTOS = ['1 quarto ou mais', '2 quartos ou mais', '3 quartos ou mais', '4 quartos ou mais', '5 quartos ou mais', '6 quartos ou mais'];

export function buscaAvancada(opcoes = {}) {
  const base = busca(opcoes);

  return {
    ...base,
    f: { ...base.f, referencia: '' },
    comReferencia: opcoes.referencia !== false,
    ADULTOS,
    CRIANCAS,
    QUARTOS,

    copiar() {
      base.copiar.call(this);
      this.f.referencia = this.$store.unobase.referencia;
    },

    buscar() {
      this.f.referencia = (this.f.referencia || '').trim();
      if (this.f.referencia && !/^[A-Za-z0-9-]{1,20}$/.test(this.f.referencia)) {
        this.erro = 'Código do imóvel: só letras, números e hífen (até 20).';

        return;
      }
      base.buscar.call(this);
    },

    limpar() {
      this.f = { ...this.f, adultos: '2', criancas: '0', quartos: '', referencia: '', empreendimento: this.fixo.empreendimento };
      this.erro = '';
    },
  };
}

buscaAvancada.html = (T) => `
<form class="unb-componente ${T.caixa}" @submit.prevent="buscar()" novalidate>
  <div class="unb-avancada">
    <div class="unb-c6" x-show="!fixo.empreendimento">
      <label class="${T.rotulo}" :for="$id('unb-emp')">Empreendimento</label>
      <select class="${T.selecao}" :id="$id('unb-emp')" x-model="f.empreendimento">
        <option value="">Qualquer empreendimento</option>
        <template x-for="e in empreendimentos" :key="e.id"><option :value="String(e.id)" x-text="e.nome" :selected="String(e.id) === f.empreendimento"></option></template>
      </select>
    </div>
    <div class="unb-c3">
      <label class="${T.rotulo}" :for="$id('unb-entrada')">Entrada</label>
      <input type="date" class="${T.campo}" :id="$id('unb-entrada')" x-model="f.entrada" @change="trocouEntrada()" :min="limites().minEntrada" :max="limites().maxEntrada" required>
    </div>
    <div class="unb-c3">
      <label class="${T.rotulo}" :for="$id('unb-saida')">Saída</label>
      <input type="date" class="${T.campo}" :id="$id('unb-saida')" x-model="f.saida" :min="limites().minSaida" :max="limites().maxSaida" required>
    </div>
    <div class="unb-c2">
      <label class="${T.rotulo}" :for="$id('unb-adultos')">Adultos</label>
      <select class="${T.selecao}" :id="$id('unb-adultos')" x-model="f.adultos">
        <template x-for="(nome, i) in ADULTOS" :key="i"><option :value="String(i + 1)" x-text="nome" :selected="String(i + 1) === f.adultos"></option></template>
      </select>
    </div>
    <div class="unb-c2">
      <label class="${T.rotulo}" :for="$id('unb-criancas')">Crianças</label>
      <select class="${T.selecao}" :id="$id('unb-criancas')" x-model="f.criancas">
        <template x-for="(nome, i) in CRIANCAS" :key="i"><option :value="String(i)" x-text="nome" :selected="String(i) === f.criancas"></option></template>
      </select>
    </div>
    <div class="unb-c2">
      <label class="${T.rotulo}" :for="$id('unb-quartos')">Quartos</label>
      <select class="${T.selecao}" :id="$id('unb-quartos')" x-model="f.quartos">
        <option value="">Todos</option>
        <template x-for="(nome, i) in QUARTOS" :key="i"><option :value="String(i + 1)" x-text="nome" :selected="String(i + 1) === f.quartos"></option></template>
      </select>
    </div>
    <div class="unb-c2" x-show="comReferencia">
      <label class="${T.rotulo}" :for="$id('unb-ref')">Código do imóvel</label>
      <input type="text" class="${T.campo}" :id="$id('unb-ref')" x-model="f.referencia" maxlength="20" autocomplete="off" placeholder="Ex.: 101">
    </div>
    <div class="unb-c4 unb-acoes">
      <button type="button" class="${T.botaoSec}" @click="limpar()">Limpar</button>
      <button type="submit" class="${T.botao}">Pesquisar</button>
    </div>
  </div>
  <p class="${T.erro}" style="margin-top:.75rem" x-show="erro" x-text="erro" role="alert"></p>
</form>`;
