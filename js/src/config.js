// window.UnobaseConfig vem do Unobase::cabecalho() (PHP) ou do plugin do WordPress.
const PADRAO = {
  rota: '/unobase.php',
  tema: 'tailwind',
  parametros: { entrada: 'de', saida: 'ate', adultos: 'adultos', criancas: 'criancas', quartos: 'quartos', empreendimento: 'empreendimento', referencia: 'referencia', unidade: 'unidade' },
  links: {},
  sessao: true,
  estado: {},
};

export function config() {
  const c = window.UnobaseConfig || {};

  return {
    ...PADRAO,
    ...c,
    parametros: { ...PADRAO.parametros, ...(c.parametros || {}) },
    links: { ...(c.links || {}) },
    estado: { ...(c.estado || {}) },
  };
}
