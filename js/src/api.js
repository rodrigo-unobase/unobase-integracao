import { config } from './config.js';

// Chamadas ao ponto local do site (que fala com o Unobase). Mesma chamada na mesma página = uma ida só.
const emAndamento = new Map();

export function urlLocal(params) {
  const { rota } = config();
  const q = new URLSearchParams();
  for (const [k, v] of Object.entries(params)) {
    if (v !== '' && v !== null && v !== undefined) q.set(k, String(v));
  }

  return rota + (rota.includes('?') ? '&' : '?') + q.toString();
}

export function api(rota, params = {}) {
  const url = urlLocal({ r: rota, ...params });
  if (emAndamento.has(url)) return emAndamento.get(url);

  const pedido = fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(async (resposta) => {
    const dados = await resposta.json().catch(() => ({}));
    if (!resposta.ok) {
      const erro = new Error((dados.erro && dados.erro.mensagem) || 'Não foi possível carregar.');
      erro.status = resposta.status;
      erro.dados = dados.erro || {};
      throw erro;
    }

    return dados;
  });
  emAndamento.set(url, pedido);
  pedido.catch(() => emAndamento.delete(url));

  return pedido;
}

/** Mensagem para o visitante: a do campo (datas) quando houver, senão a geral. */
export function mensagemDeErro(erro) {
  const campos = erro && erro.dados && erro.dados.campos;
  if (campos) {
    const primeiro = Object.values(campos)[0];
    if (primeiro && primeiro[0]) return primeiro[0];
  }

  return (erro && erro.message) || 'Não foi possível carregar.';
}
