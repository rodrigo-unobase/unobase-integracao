import { config } from '../config.js';

// <div x-data="unobaseRedirecione({ destino: '/imoveis.php' })"></div>
// Para páginas sem listagem (home, unidade, empreendimento) que têm a busca no cabeçalho: quando o visitante pesquisa,
// leva para a página de resultados com a busca no endereço. Na própria página de resultados não faz nada. Não desenha
// nada na tela. Sem destino, usa links.busca da configuração.
export function redirecione(opcoes = {}) {
  let ouvinte = null;

  return {
    init() {
      const destino = opcoes.destino || config().links.busca;
      if (!destino) {
        console.warn('Unobase: unobaseRedirecione sem destino (informe destino ou links.busca).');

        return;
      }
      ouvinte = (evento) => { evento.detail.destino = destino; };
      window.addEventListener('unobase:pesquisar', ouvinte);
    },

    destroy() {
      if (ouvinte) window.removeEventListener('unobase:pesquisar', ouvinte);
    },
  };
}

redirecione.html = () => '<span hidden></span>';
