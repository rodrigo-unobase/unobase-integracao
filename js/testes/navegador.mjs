// Teste dos componentes num Chromium de verdade, contra o site de exemplo (exemplos/php) ligado a um Unobase.
//   BASE=http://127.0.0.1:8099 CHROMIUM=/caminho/do/chrome [FOTOS=/pasta] [RESOLVER='MAP *.test 127.0.0.1'] node testes/navegador.mjs
// RESOLVER: para as fotos servidas por sites de teste sem DNS (ex.: *.test).
import { chromium } from 'playwright-core';

const BASE = process.env.BASE || 'http://127.0.0.1:8099';
const FOTOS = process.env.FOTOS || '';
const navegador = await chromium.launch({
  executablePath: process.env.CHROMIUM || undefined,
  args: process.env.RESOLVER ? [`--host-resolver-rules=${process.env.RESOLVER}`] : [],
});
let falhas = 0;

async function teste(nome, corpo) {
  const contexto = await navegador.newContext({ viewport: { width: 1280, height: 900 }, locale: 'pt-BR' });
  const pagina = await contexto.newPage();
  const erros = [];
  const respostas = [];
  pagina.on('pageerror', (e) => erros.push(e.message));
  pagina.on('console', (m) => { if (m.type() === 'error' && !/favicon|wa\.me/.test(m.text())) erros.push(m.text()); });
  pagina.on('response', async (r) => { if (r.url().includes('unobase.php')) respostas.push(await r.text().catch(() => '')); });
  try {
    await corpo(pagina);
    if (erros.length) throw new Error('erros no console: ' + erros.join(' | '));
    if (respostas.some((t) => t.includes('unb_live'))) throw new Error('a chave apareceu numa resposta do ponto local');
    if ((await pagina.content()).includes('unb_live')) throw new Error('a chave apareceu no HTML');
    console.log(`  ok  ${nome}`);
  } catch (e) {
    falhas++;
    console.log(`FALHA ${nome}\n      ${e.message.split('\n')[0]}`);
  }
  await contexto.close();
}

const foto = async (pagina, nome) => { if (FOTOS) await pagina.screenshot({ path: `${FOTOS}/${nome}.png`, fullPage: true }); };

for (const tema of ['tailwind', 'bootstrap5', 'bootstrap4']) {
  await teste(`${tema}: busca padrão (sexta a domingo) mostra resultados com preço`, async (p) => {
    await p.goto(`${BASE}/index.php?tema=${tema}`);
    await p.locator('.unb-card').first().waitFor({ timeout: 15000 });
    const cards = await p.locator('.unb-card').count();
    const resumo = await p.locator('[x-data^="unobaseResultados"] p').first().innerText();
    if (cards < 10) throw new Error(`só ${cards} cards`);
    if (!/unidades \(\d+ livres\) · \d{2}\/\d{2}\/\d{4} a \d{2}\/\d{2}\/\d{4} · 2 diárias/.test(resumo)) throw new Error('resumo: ' + resumo);
    if (!(await p.locator('.unb-card .unb-preco strong').first().innerText()).includes('R$')) throw new Error('sem preço');
    const entrada = await p.inputValue('input[type=date] >> nth=0');
    if (new Date(entrada + 'T12:00').getDay() !== 5) throw new Error('entrada padrão não é sexta: ' + entrada);
    await foto(p, `${tema}-busca`);
  });

  await teste(`${tema}: parâmetros do endereço (?de=&ate=&adultos=) valem mais que o padrão, e filtrar quartos refaz a busca`, async (p) => {
    const de = new Date(); de.setDate(de.getDate() + 20);
    const ate = new Date(de); ate.setDate(ate.getDate() + 5);
    const iso = (d) => d.toISOString().slice(0, 10);
    await p.goto(`${BASE}/index.php?tema=${tema}&de=${iso(de)}&ate=${iso(ate)}&adultos=5`);
    await p.locator('.unb-card').first().waitFor({ timeout: 15000 });
    if ((await p.inputValue('input[type=date] >> nth=0')) !== iso(de)) throw new Error('entrada não veio do endereço');
    if (!(await p.locator('[x-data^="unobaseResultados"] p').first().innerText()).includes('5 diárias')) throw new Error('período não aplicado');
    const antes = await p.locator('.unb-card').count();
    await p.selectOption('select >> nth=2', '3');
    await p.click('button[type=submit]');
    await p.waitForFunction((n) => document.querySelectorAll('.unb-card').length !== n, antes, { timeout: 15000 });
  });

  await teste(`${tema}: página da unidade com galeria, preço e escolha de datas no calendário`, async (p) => {
    await p.goto(`${BASE}/index.php?tema=${tema}`);
    await p.locator('.unb-card').first().waitFor({ timeout: 15000 });
    await p.locator('.unb-card h3 a').first().click();
    await p.waitForURL(/unidade\.php/);
    await p.locator('[x-data^="unobaseGaleria"] h2').waitFor({ timeout: 15000 });
    await p.locator('[x-data^="unobasePreco"] :text("R$")').first().waitFor({ timeout: 15000 });
    const precoAntes = await p.locator('[x-data^="unobasePreco"]').innerText();
    await p.locator('.unb-dia:not(.unb-dia-vazio)').first().waitFor();
    // Primeiro dia livre a partir de 10 dias à frente, e saída 3 dias depois (se livres).
    const livres = await p.$$eval('.unb-meses > div:last-child .unb-dia:not(.unb-dia-vazio):not(.unb-dia-ocupado):not(.unb-dia-passado):not(.unb-dia-tarde)', (els) => els.map((e) => e.getAttribute('aria-label')));
    if (livres.length < 5) throw new Error('poucos dias livres no 2º mês');
    const botoes = p.locator('.unb-meses > div:last-child .unb-dia:not(.unb-dia-vazio):not(.unb-dia-ocupado):not(.unb-dia-passado):not(.unb-dia-tarde)');
    let escolheu = false;
    for (let i = 0; i < (await botoes.count()) - 3 && !escolheu; i++) {
      const n1 = Number(await botoes.nth(i).innerText());
      const n2 = Number(await botoes.nth(i + 2).innerText());
      if (n2 - n1 === 2) {
        await botoes.nth(i).click();
        await botoes.nth(i + 2).click();
        escolheu = true;
      }
    }
    if (!escolheu) throw new Error('não achou 3 dias livres seguidos');
    await p.waitForFunction((antes) => document.querySelector('[x-data^="unobasePreco"]').innerText !== antes && document.querySelector('[x-data^="unobasePreco"]').innerText.includes('2 diárias'), precoAntes, { timeout: 15000 });
    const reservar = await p.locator('[x-data^="unobasePreco"] a').getAttribute('href');
    if (!reservar || !reservar.startsWith('https://wa.me/')) throw new Error('link de reservar: ' + reservar);
    await foto(p, `${tema}-unidade`);
  });

  await teste(`${tema}: listagem como a da ABN (abas com contagem, ordenação, 12 por página, paginação)`, async (p) => {
    const L = '[x-data^="unobaseListagem"]';
    await p.goto(`${BASE}/imoveis.php?tema=${tema}`);
    await p.locator(`${L} .unb-card`).first().waitFor({ timeout: 15000 });
    const rotulo = () => p.locator(`${L} > section > p`).first().innerText();
    if ((await p.locator(`${L} [aria-pressed="true"]`).innerText()).indexOf('Disponíveis') < 0) throw new Error('aba padrão não é Disponíveis');
    if (!/^\d+ imóve(is|l) disponíve(is|l) · \d{2}\/\d{2} – \d{2}\/\d{2} · casal · todos os quartos$/.test(await rotulo())) throw new Error('rótulo: ' + await rotulo());
    if (await p.locator(`${L} .unb-cartao-locado`).count()) throw new Error('locado na aba Disponíveis');
    await p.click(`${L} button:has-text("Todos")`);
    const todos = await rotulo();
    const m = todos.match(/^(\d+) imóveis · (\d+) disponíveis, (\d+) locados/);
    if (!m || Number(m[1]) !== Number(m[2]) + Number(m[3])) throw new Error('rótulo Todos: ' + todos);
    if (Number(m[1]) <= 12) throw new Error('poucos imóveis para testar a paginação: ' + m[1]);
    if ((await p.locator(`${L} .unb-card`).count()) !== 12) throw new Error('não são 12 por página');
    const primeiro = await p.locator(`${L} .unb-card`).first().innerText();
    await p.click(`${L} nav button:has-text("2")`);
    if ((await p.locator(`${L} [aria-current="page"]`).innerText()) !== '2') throw new Error('página 2 não ficou ativa');
    if ((await p.locator(`${L} .unb-card`).first().innerText()) === primeiro) throw new Error('a página 2 repetiu a 1');
    await p.selectOption(`${L} select`, 'menor');
    if ((await p.locator(`${L} [aria-current="page"]`).innerText()) !== '1') throw new Error('ordenar não voltou para a página 1');
    const precos = (await p.locator(`${L} .unb-preco strong`).allInnerTexts()).map((t) => Number(t.replace(/[^\d,]/g, '').replace(',', '.')));
    if (precos.length < 2 || precos.some((v, i) => i && v < precos[i - 1])) throw new Error('menor valor fora de ordem: ' + precos.join(' '));
    await p.click(`${L} button:has-text("Locados")`);
    const locados = await p.locator(`${L} .unb-card`).count();
    if (locados && (await p.locator(`${L} .unb-cartao-locado`).count()) !== locados) throw new Error('livre na aba Locados');
    if (!locados && !(await p.locator(`${L} :text("Nenhum imóvel locado")`).isVisible())) throw new Error('sem aviso de lista vazia');
    await p.waitForTimeout(400); // transição dos botões do Bootstrap
    await foto(p, `${tema}-listagem`);
  });

  await teste(`${tema}: busca avançada filtra pelo código do imóvel e Limpar desfaz`, async (p) => {
    const L = '[x-data^="unobaseListagem"]';
    await p.goto(`${BASE}/imoveis.php?tema=${tema}`);
    await p.locator(`${L} .unb-card`).first().waitFor({ timeout: 15000 });
    const cod = (await p.locator(`${L} .unb-card`).first().innerText()).match(/Cód\. (\S+)/)[1];
    await p.fill('[x-data^="unobaseBuscaAvancada"] input[type=text]', cod);
    await p.click('[x-data^="unobaseBuscaAvancada"] button[type=submit]');
    await p.waitForFunction((c) => [...document.querySelectorAll('[x-data^="unobaseListagem"] .unb-card')].every((e) => e.innerText.includes('Cód. ') && e.innerText.match(/Cód\. (\S+)/)[1].includes(c)), cod, { timeout: 15000 });
    if (!(await p.locator(`${L} > section > p`).first().innerText()).includes(`código ${cod}`)) throw new Error('resumo sem o código');
    await p.fill('[x-data^="unobaseBuscaAvancada"] input[type=text]', 'x y');
    await p.click('[x-data^="unobaseBuscaAvancada"] button[type=submit]');
    await p.locator('[x-data^="unobaseBuscaAvancada"] [role=alert]:visible').waitFor();
    await p.click('[x-data^="unobaseBuscaAvancada"] button:has-text("Limpar")');
    if ((await p.inputValue('[x-data^="unobaseBuscaAvancada"] input[type=text]')) !== '') throw new Error('Limpar não apagou o código');
  });

  await teste(`${tema}: pesquisar na própria página de imóveis põe a busca no endereço, e o link abre igual em outro navegador`, async (p) => {
    const A = '[x-data^="unobaseBuscaAvancada"]';
    await p.goto(`${BASE}/imoveis.php?tema=${tema}`);
    await p.locator('[x-data^="unobaseListagem"] .unb-card').first().waitFor({ timeout: 15000 });
    await p.selectOption(`${A} select >> nth=1`, '4');
    await p.selectOption(`${A} select >> nth=3`, '2');
    await p.click(`${A} button[type=submit]`);
    await p.waitForFunction(() => window.location.search.includes('adultos=4'), null, { timeout: 15000 });
    const url = p.url();
    if (!url.includes(`tema=${tema}`) || !url.includes('quartos=2') || !/de=\d{4}-\d{2}-\d{2}/.test(url)) throw new Error('endereço: ' + url);
    const resumo = await p.locator('[x-data^="unobaseListagem"] > section > p').first().innerText();
    const outro = await p.context().browser().newContext({ locale: 'pt-BR' });
    const p2 = await outro.newPage();
    await p2.goto(url);
    await p2.waitForFunction((r) => { const e = document.querySelector('[x-data^="unobaseListagem"] > section > p'); return e && e.innerText === r; }, resumo, { timeout: 30000 });
    await outro.close();
  });

  await teste(`${tema}: HTML personalizado dentro da tag é mantido e ligado aos dados; Unobase.modelo devolve o HTML do tema`, async (p) => {
    await p.goto(`${BASE}/imoveis.php?tema=${tema}`);
    await p.locator('[x-data^="unobaseListagem"] .unb-card').first().waitFor({ timeout: 15000 });
    const modelo = await p.evaluate(() => Unobase.modelo('unobaseListagem'));
    const classe = tema === 'tailwind' ? 'unb:' : 'page-item';
    if (!modelo || !modelo.startsWith('<section') || !modelo.includes(classe)) throw new Error('modelo: ' + String(modelo).slice(0, 80));
    await p.evaluate(() => {
      const el = document.createElement('div');
      el.id = 'meu';
      el.setAttribute('x-data', 'unobaseListagem()');
      el.innerHTML = '<p class="minha-contagem" x-text="contagem(\'livre\') + \' livres\'"></p>';
      document.body.appendChild(el);
      Unobase.iniciar(el);
    });
    await p.waitForFunction(() => /^\d+ livres$/.test(document.querySelector('#meu .minha-contagem').innerText), null, { timeout: 15000 });
    if (await p.locator('#meu .unb-card').count()) throw new Error('o componente redesenhou por cima do HTML personalizado');
  });

  await teste(`${tema}: na página sem listagem, o redirecionamento leva a busca para a página de imóveis`, async (p) => {
    await p.goto(`${BASE}/inicio.php?tema=${tema}`);
    const A = '[x-data^="unobaseBuscaAvancada"]';
    await p.waitForFunction(() => document.querySelector('[x-data^="unobaseBuscaAvancada"] input[type=date]').value !== '', null, { timeout: 15000 });
    await p.selectOption(`${A} select >> nth=1`, '3');
    await p.selectOption(`${A} select >> nth=2`, '1');
    await p.click(`${A} button[type=submit]`);
    await p.waitForURL(/imoveis\.php\?.*adultos=3/, { timeout: 15000 });
    if (!p.url().includes('criancas=1') || !/de=\d{4}-\d{2}-\d{2}/.test(p.url())) throw new Error('endereço: ' + p.url());
    await p.locator('[x-data^="unobaseListagem"] .unb-card, [x-data^="unobaseListagem"] :text("Nenhum imóvel")').first().waitFor({ timeout: 15000 });
    if (!(await p.locator('[x-data^="unobaseListagem"] > section > p').first().innerText()).includes('3 adultos + 1 criança')) throw new Error('a listagem não usou a busca');
    if ((await p.inputValue(`${A} select >> nth=1`)) !== '3') throw new Error('a busca avançada da página de destino não veio preenchida');
  });

  await teste(`${tema}: mapa de ocupação com as unidades e navegação de mês`, async (p) => {
    await p.goto(`${BASE}/mapa.php?tema=${tema}&empreendimento=1`);
    await p.locator('.unb-mapa tbody tr').first().waitFor({ timeout: 15000 });
    const linhas = await p.locator('.unb-mapa tbody tr').count();
    const mes = await p.locator('.unb-navegacao strong').innerText();
    await p.click('[aria-label="Próximo mês"]');
    await p.waitForFunction((m) => document.querySelector('.unb-navegacao strong').innerText !== m, mes, { timeout: 15000 });
    if (linhas < 5) throw new Error(`só ${linhas} unidades no mapa`);
    await foto(p, `${tema}-mapa`);
  });

  await teste(`${tema}: mapa sem empreendimento mostra o seletor; trocar recarrega o mapa e o endereço`, async (p) => {
    await p.goto(`${BASE}/mapa.php?tema=${tema}`);
    await p.locator('.unb-mapa tbody tr').first().waitFor({ timeout: 15000 });
    const seletor = p.locator('.unb-mapa-seletor select');
    if (!(await seletor.isVisible())) throw new Error('sem seletor');
    const opcoes = await seletor.locator('option').evaluateAll((os) => os.map((o) => o.value));
    if (opcoes.length < 2) throw new Error(`só ${opcoes.length} empreendimento(s)`);
    if ((await seletor.inputValue()) !== opcoes[0]) throw new Error('não começou pelo primeiro');
    const nome = await p.locator('.unb-navegacao div div').first().innerText();
    await seletor.selectOption(opcoes[1]);
    await p.waitForFunction((n) => document.querySelector('.unb-navegacao div div').innerText !== n, nome, { timeout: 15000 });
    if (new URL(p.url()).searchParams.get('empreendimento') !== opcoes[1]) throw new Error('endereço não mudou: ' + p.url());
    await p.reload();
    await p.locator('.unb-mapa tbody tr').first().waitFor({ timeout: 15000 });
    if ((await p.locator('.unb-mapa-seletor select').inputValue()) !== opcoes[1]) throw new Error('o link não abre o empreendimento escolhido');
    await foto(p, `${tema}-mapa-seletor`);
  });
}

await teste('a sessão leva a busca para a próxima página (sem parâmetros no endereço)', async (p) => {
  const de = new Date(); de.setDate(de.getDate() + 30);
  const ate = new Date(de); ate.setDate(ate.getDate() + 4);
  const iso = (d) => d.toISOString().slice(0, 10);
  await p.goto(`${BASE}/index.php?de=${iso(de)}&ate=${iso(ate)}`);
  await p.locator('.unb-card').first().waitFor({ timeout: 15000 });
  await p.click('button[type=submit]');
  await p.waitForTimeout(500);
  await p.goto(`${BASE}/index.php`);
  await p.locator('.unb-card').first().waitFor({ timeout: 15000 });
  if ((await p.inputValue('input[type=date] >> nth=0')) !== iso(de)) throw new Error('a busca não ficou na sessão');
});

await teste('ponto local recusa rota de fora da lista e parâmetro estranho', async (p) => {
  const r1 = await p.request.get(`${BASE}/unobase.php?r=chaves`);
  const r2 = await p.request.get(`${BASE}/unobase.php?r=preco&id=1%20OR%201=1&entrada=2027-01-01&saida=2027-01-03`);
  const r3 = await p.request.post(`${BASE}/unobase.php?r=unidades`);
  if (r1.status() !== 404 || r2.status() !== 422 || r3.status() !== 405) throw new Error(`status ${r1.status()} ${r2.status()} ${r3.status()}`);
});

await navegador.close();
console.log(falhas ? `\n${falhas} falha(s)` : '\ntudo certo');
process.exit(falhas ? 1 : 0);
