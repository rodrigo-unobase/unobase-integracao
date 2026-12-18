import AlpineProprio from 'alpinejs';
import { busca } from './componentes/busca.js';
import { buscaAvancada } from './componentes/buscaAvancada.js';
import { calendario } from './componentes/calendario.js';
import { galeria } from './componentes/galeria.js';
import { listagem } from './componentes/listagem.js';
import { mapa } from './componentes/mapa.js';
import { preco } from './componentes/preco.js';
import { redirecione } from './componentes/redirecione.js';
import { resultados } from './componentes/resultados.js';
import { criarEstado } from './estado.js';
import { tema } from './temas.js';

// Componentes do Unobase. Uso: <div x-data="unobaseResultados()"></div> (tag vazia = o componente desenha o HTML).
const COMPONENTES = {
  unobaseBusca: busca,
  unobaseBuscaAvancada: buscaAvancada,
  unobaseListagem: listagem,
  unobaseRedirecione: redirecione,
  unobaseResultados: resultados,
  unobaseMapa: mapa,
  unobaseCalendario: calendario,
  unobasePreco: preco,
  unobaseGaleria: galeria,
};
const VERSAO = __UNOBASE_VERSAO__; // do package.json, no build
let registrado = false;

/** Desenha o HTML do tema nas tags dos componentes que estão vazias (antes de o Alpine iniciá-las). */
function desenhar(raiz) {
  const elementos = raiz.querySelectorAll ? [...raiz.querySelectorAll('[x-data]')] : [];
  if (raiz.matches && raiz.matches('[x-data]')) elementos.unshift(raiz);
  for (const el of elementos) {
    const m = el.getAttribute('x-data').trim().match(/^(unobase[A-Za-z]+)\s*(\(|$)/);
    if (m && COMPONENTES[m[1]] && !el.hasAttribute('data-unobase') && el.children.length === 0) {
      el.innerHTML = COMPONENTES[m[1]].html(tema());
      el.setAttribute('data-unobase', m[1]);
    }
  }
}

function registrar(Alpine) {
  if (registrado) return;
  registrado = true;
  Alpine.store('unobase', criarEstado());
  for (const [nome, componente] of Object.entries(COMPONENTES)) Alpine.data(nome, componente);
  desenhar(document);
  Alpine.store('unobase').iniciar();
}

window.Unobase = {
  versao: VERSAO,
  /** O HTML de um componente no tema da página, para copiar e personalizar: console.log(Unobase.modelo('unobaseListagem')). */
  modelo(nome) {
    return COMPONENTES[nome] ? COMPONENTES[nome].html(tema()).trim() : null;
  },
  componentes: Object.keys(COMPONENTES),
  /** Para componentes inseridos depois que a página carregou: Unobase.iniciar(elemento). */
  iniciar(el) {
    desenhar(el);
    window.Alpine.initTree(el);
  },
};

// Site com Alpine próprio (ex.: Livewire): registra nele. Sem Alpine: usa o que vem neste arquivo.
document.addEventListener('alpine:init', () => registrar(window.Alpine));
if (window.Alpine && window.Alpine.version) {
  registrar(window.Alpine);
}
const iniciarProprio = () => {
  if (!window.Alpine) {
    window.Alpine = AlpineProprio;
    AlpineProprio.start();
  }
};
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', iniciarProprio);
} else {
  queueMicrotask(iniciarProprio);
}
