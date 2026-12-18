// Teste do plugin num WordPress de verdade: tela de configuração, Testar conexão, shortcodes nas páginas e o ponto REST.
// Páginas esperadas: /imoveis/ ([unobase_busca_avancada] + [unobase_listagem]), /unidade/ (galeria, preço, calendário),
// /inicio/ (busca avançada + [unobase_redirecione]) e /mapa/ ([unobase_mapa empreendimento="1"]).
//   WP=http://127.0.0.1:8098 WP_USUARIO=admin WP_SENHA=... UNOBASE_ENDERECO=... UNOBASE_CHAVE=... CHROMIUM=... node testes/wordpress.mjs
import { chromium } from 'playwright-core';

const WP = process.env.WP || 'http://127.0.0.1:8098';
const CHAVE = process.env.UNOBASE_CHAVE || '';
const SEGREDO = CHAVE.split('_').pop();
const FOTOS = process.env.FOTOS || '';
const navegador = await chromium.launch({ executablePath: process.env.CHROMIUM || undefined });
let falhas = 0;

async function teste(nome, corpo, { admin = false } = {}) {
  const contexto = await navegador.newContext({ viewport: { width: 1280, height: 900 }, locale: 'pt-BR' });
  const pagina = await contexto.newPage();
  const erros = [];
  const respostas = [];
  pagina.on('pageerror', (e) => erros.push(e.message));
  pagina.on('console', (m) => { if (m.type() === 'error' && !/favicon|wa\.me/.test(m.text())) erros.push(m.text()); });
  pagina.on('response', async (r) => { if (r.url().includes('unobase')) respostas.push(await r.text().catch(() => '')); });
  try {
    if (admin) await entrar(pagina);
    await corpo(pagina);
    if (erros.length) throw new Error('erros no console: ' + erros.join(' | '));
    if (SEGREDO.length > 20 && respostas.some((t) => t.includes(SEGREDO))) throw new Error('o segredo da chave apareceu numa resposta');
    if (!admin && (await pagina.content()).includes('unb_live')) throw new Error('a chave apareceu no HTML do visitante');
    console.log(`  ok  ${nome}`);
  } catch (e) {
    falhas++;
    console.log(`FALHA ${nome}\n      ${e.message.split('\n')[0]}`);
  }
  await contexto.close();
}

async function entrar(p) {
  await p.goto(`${WP}/wp-login.php`);
  await p.fill('#user_login', process.env.WP_USUARIO || 'admin');
  await p.fill('#user_pass', process.env.WP_SENHA || '');
  await p.click('#wp-submit');
  await p.waitForURL(/wp-admin/);
}

async function configurar(p, tema) {
  await p.goto(`${WP}/wp-admin/options-general.php?page=unobase`);
  await p.selectOption('#unobase-tema', tema);
  await p.click('#submit');
  await p.locator('.notice-success:has-text("Configurações salvas")').waitFor();
}

const foto = async (p, nome) => { if (FOTOS) await p.screenshot({ path: `${FOTOS}/wp-${nome}.png`, fullPage: true }); };

await teste('tela de configuração: grava endereço, chave (cifrada, sem voltar para a tela), páginas e link de reservar', async (p) => {
  await p.goto(`${WP}/wp-admin/options-general.php?page=unobase`);
  await p.fill('#unobase-endereco', process.env.UNOBASE_ENDERECO);
  await p.fill('#unobase-chave', 'unb_live_errada');
  await p.click('#submit');
  await p.locator('.notice-error:has-text("copie a chave inteira")').waitFor();
  await p.fill('#unobase-chave', CHAVE);
  await p.selectOption('#unobase-imoveis', { label: 'Imóveis' });
  await p.selectOption('#unobase-unidade', { label: 'Unidade' });
  await p.fill('#unobase-reservar', 'https://wa.me/5564999999999?text=Quero reservar a unidade {referencia} de {entrada_br} a {saida_br}');
  await p.click('#submit');
  await p.locator('.notice-success:has-text("Configurações salvas")').waitFor();
  if ((await p.content()).includes(SEGREDO)) throw new Error('o segredo voltou para a tela');
  if (!(await p.getAttribute('#unobase-chave', 'placeholder')).startsWith('Guardada (unb_live_')) throw new Error('placeholder da chave');
  if ((await p.inputValue('#unobase-reservar')).includes(' ')) throw new Error('espaço no link de reservar');
}, { admin: true });

await teste('Testar conexão: tudo certo, com os passos', async (p) => {
  await p.goto(`${WP}/wp-admin/options-general.php?page=unobase`);
  await p.click('input[value="Testar conexão"]');
  await p.locator('.notice-success:has-text("Tudo certo")').waitFor({ timeout: 20000 });
  const passos = await p.locator('.notice-success li').allInnerTexts();
  if (passos.length < 4 || passos.some((t) => t.startsWith('❌'))) throw new Error('passos: ' + passos.join(' | '));
  await foto(p, 'configuracoes');
}, { admin: true });

for (const tema of ['tailwind', 'bootstrap5', 'bootstrap4']) {
  await teste(`${tema}: tema escolhido na tela`, async (p) => configurar(p, tema), { admin: true });

  await teste(`${tema}: página de imóveis com busca avançada e listagem (abas, paginação)`, async (p) => {
    await p.goto(`${WP}/imoveis/`);
    const L = '[x-data^="unobaseListagem"]';
    await p.locator(`${L} .unb-card`).first().waitFor({ timeout: 20000 });
    const css = await p.locator('link[rel=stylesheet][href*="unobase-"]').getAttribute('href');
    if (!css.includes(`unobase-${tema}.css`)) throw new Error('CSS do tema: ' + css);
    await p.click(`${L} button:has-text("Todos")`);
    if (!/^\d+ imóveis · \d+ disponíveis, \d+ locados/.test(await p.locator(`${L} > section > p`).first().innerText())) throw new Error('rótulo');
    await p.click(`${L} nav button:has-text("2")`);
    if ((await p.locator(`${L} [aria-current="page"]`).innerText()) !== '2') throw new Error('paginação');
    await foto(p, `${tema}-imoveis`);
  });

  await teste(`${tema}: início redireciona a busca para /imoveis/ e o cartão leva à página da unidade com preço e reservar`, async (p) => {
    await p.goto(`${WP}/inicio/`);
    const A = '[x-data^="unobaseBuscaAvancada"]';
    await p.waitForFunction(() => document.querySelector('[x-data^="unobaseBuscaAvancada"] input[type=date]').value !== '', null, { timeout: 20000 });
    await p.selectOption(`${A} select >> nth=1`, '3');
    await p.click(`${A} button[type=submit]`);
    await p.waitForURL(/\/imoveis\/\?.*adultos=3/, { timeout: 20000 });
    await p.locator('[x-data^="unobaseListagem"] .unb-card a.unb-card-imagem').first().waitFor({ timeout: 20000 });
    await p.locator('[x-data^="unobaseListagem"] .unb-card h3 a').first().click();
    await p.waitForURL(/\/unidade\/\?unidade=\d+&de=\d{4}-\d{2}-\d{2}&ate=/);
    await p.locator('[x-data^="unobaseGaleria"] h2').waitFor({ timeout: 20000 });
    await p.locator('[x-data^="unobasePreco"] :text("R$")').first().waitFor({ timeout: 20000 });
    await p.locator('.unb-dia:not(.unb-dia-vazio)').first().waitFor({ timeout: 20000 });
    const reservar = await p.locator('[x-data^="unobasePreco"] a').getAttribute('href');
    if (!reservar.startsWith('https://wa.me/5564999999999?text=Quero%20reservar%20a%20unidade%20')) throw new Error('reservar: ' + reservar);
    await foto(p, `${tema}-unidade`);
  });
}

await teste('mapa de ocupação pelo shortcode com empreendimento fixo', async (p) => {
  await p.goto(`${WP}/mapa/`);
  await p.locator('.unb-mapa tbody tr').first().waitFor({ timeout: 20000 });
});

await teste('ponto REST: só leitura das rotas liberadas; arquivo/estado/rota estranha não existem; erro de parâmetro é 422', async (p) => {
  const ok = await p.request.get(`${WP}/wp-json/unobase/v1/dados?r=regras`);
  if (ok.status() !== 200 || !(await ok.json()).horario_entrada) throw new Error('regras: ' + ok.status());
  for (const r of ['arquivo&nome=unobase.js', 'estado', 'chaves']) {
    const resp = await p.request.get(`${WP}/wp-json/unobase/v1/dados?r=${r}`);
    if (resp.status() !== 404) throw new Error(`${r}: ${resp.status()}`);
  }
  if ((await p.request.get(`${WP}/wp-json/unobase/v1/dados?r=unidade&id=1%20OR%201`)).status() !== 422) throw new Error('parâmetro inválido');
  if ((await p.request.post(`${WP}/wp-json/unobase/v1/dados?r=regras`)).status() !== 404) throw new Error('POST aceito');
});

await navegador.close();
console.log(falhas ? `\n${falhas} falha(s)` : '\ntudo certo');
process.exit(falhas ? 1 : 0);
