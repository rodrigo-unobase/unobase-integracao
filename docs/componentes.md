# Componentes: referência

Cada componente é uma tag com `x-data`. **Deixe a tag vazia**: o componente desenha o HTML no visual escolhido.
As opções vão entre chaves:

```html
<div x-data="unobaseListagem({ situacao: 'todos', porPagina: 24 })"></div>
```

No WordPress, cada componente tem um shortcode com os mesmos nomes, em minúsculas e com `_`:
`[unobase_listagem situacao="todos" por_pagina="24"]` ([lista](wordpress.md#shortcodes)).

## Montagem sugerida

| Página | Componentes |
|---|---|
| Imóveis (resultados) | `unobaseBuscaAvancada()` + `unobaseListagem()` |
| Unidade (uma página para todas) | `unobaseGaleria()` + `unobasePreco()` + `unobaseCalendario()` |
| Início e demais páginas | `unobaseBuscaAvancada()` ou `unobaseBusca()` + `unobaseRedirecione()` |
| Empreendimento | `unobaseMapa({ empreendimento: 12 })` + uma busca |

Todos os componentes de uma página **compartilham a mesma busca**. Mudou a data na busca, a listagem e o preço
da mesma página se atualizam juntos, e a busca acompanha o visitante de uma página para outra.

## Busca avançada: `unobaseBuscaAvancada`

Empreendimento, entrada, saída, adultos ("casal", "três adultos"...), crianças, quartos ("2 quartos ou mais") e
código do imóvel, com os botões **Limpar** e **Pesquisar**. As datas respeitam o que a imobiliária aceita (a partir
de hoje e até a antecedência máxima dela).

| Opção | Padrão | |
|---|---|---|
| `destino` | — | Página de resultados. Sem destino, veja [para onde vai a pesquisa](#para-onde-vai-a-pesquisa) |
| `empreendimento` | — | Fixa o empreendimento e esconde o campo (para a página de um empreendimento) |
| `referencia` | `true` | `false` esconde o campo do código do imóvel |

## Busca: `unobaseBusca`

A versão compacta: entrada, saída, adultos, crianças, quartos e, se houver mais de um, empreendimento. Mesmas opções
`destino` e `empreendimento`.

## Listagem: `unobaseListagem`

A página de resultados: abas **Todos / Disponíveis / Locados** com a contagem, **Ordenar** (ordem alfabética, menor
valor, maior valor, mais quartos), 12 por página com paginação e o resumo da busca
(`63 imóveis disponíveis · 18/12 – 20/12 · casal · todos os quartos`).

Cada cartão mostra a foto, o selo **DISPONÍVEL** ou **LOCADO**, o código, o empreendimento, os quartos, os banheiros,
a área, o máximo de pessoas, a entrada e a saída com os horários da imobiliária e o preço total do período. Os locados
mostram o preço daquelas datas e o aviso para trocar as datas. O cartão leva à página da unidade (link `unidade`).

| Opção | Padrão | |
|---|---|---|
| `situacao` | `'livre'` | Aba inicial: `'livre'`, `'todos'` ou `'locado'` |
| `ordem` | `'alfabetica'` | `'alfabetica'`, `'menor'`, `'maior'` ou `'quartos'` |
| `porPagina` | `12` | Cartões por página |
| `empreendimento` | — | Só as unidades de um empreendimento |
| `rolar` | `true` | Ao trocar de página, volta ao começo da lista |

## Redirecionamento: `unobaseRedirecione`

Não aparece na tela. Vai nas páginas **sem** listagem que têm uma busca (início, unidade, empreendimento): quando o
visitante clica em **Pesquisar**, leva para a página de imóveis com a busca no endereço.

| Opção | Padrão | |
|---|---|---|
| `destino` | o link `busca` da configuração | A página de imóveis |

### Para onde vai a pesquisa

Quando o visitante pesquisa, o destino é decidido nesta ordem:

1. o `destino` da própria busca, se tiver;
2. a página atual, se ela tiver listagem ou resultados (a lista se atualiza ali mesmo);
3. o `destino` de um `unobaseRedirecione` da página;
4. o link `busca` da configuração;
5. nenhum: a busca muda só na página atual.

## Resultados: `unobaseResultados`

Uma lista simples dos imóveis da busca, sem abas nem paginação. Opções: `empreendimento`, `somenteLivres: true`,
`ordem: 'preco'`.

## Galeria: `unobaseGaleria`

Fotos com setas e miniaturas, título, empreendimento, características, descrição, o quadro de atenção e o vídeo da unidade.

| Opção | Padrão | |
|---|---|---|
| `unidade` | o parâmetro `?unidade=` do endereço | O código interno da unidade (o `{id}` dos links) |
| `descricao` | `true` | `false` esconde a descrição |
| `video` | `true` | `false` esconde o vídeo |

## Preço: `unobasePreco`

Confere no Unobase se a unidade está livre no período da busca e mostra o preço total, a média por diária e o botão
**Quero reservar** (link `reservar`; sem esse link, o botão não aparece). Avisa quando as pessoas da busca passam do
máximo da unidade e quando a unidade está ocupada no período. Opção: `unidade`.

## Calendário: `unobaseCalendario`

Os dias livres da unidade, mês a mês: **livre**, **livre a partir da tarde** (a saída do hóspede anterior é de manhã,
dá para entrar) e **ocupado**. O visitante clica na entrada e depois na saída, e a escolha vira a busca da página (o
preço se atualiza junto). Opções: `unidade` e `meses` (quantos meses lado a lado; padrão 2).

## Mapa de ocupação: `unobaseMapa`

Todas as unidades de um empreendimento, dia a dia, com navegação de mês. Começa no mês da entrada da busca.

| Opção | Padrão | |
|---|---|---|
| `empreendimento` | — | Fixa o empreendimento e esconde o seletor (para a página de um empreendimento) |
| `seletor` | `true` | Sem empreendimento fixo, mostra a lista dos empreendimentos acima do mapa. `false` tira |
| `endereco` | `true` | Ao trocar no seletor, grava `?empreendimento=` no endereço, para o link abrir no mesmo empreendimento |
| `mes`, `ano` | o da busca | Mês inicial |

Sem empreendimento fixo, o mapa usa o do endereço (`?empreendimento=12`), senão o da busca, senão o primeiro da
lista. Uma página só com `unobaseMapa()` serve de mapa geral (ex.: `/mapa-de-ocupacao`), e um link
`/mapa-de-ocupacao?empreendimento=12` já abre no empreendimento certo.

## De onde vem a busca

Ao abrir a página, a busca começa nesta ordem:

1. **atributo na tag** (ex.: `empreendimento: 12`, fixo pelo site);
2. **parâmetro do endereço** (`?de=2027-01-08&ate=2027-01-10&adultos=3`), que é o link compartilhado;
3. **a última busca do visitante** neste site (guardada no navegador e, no PHP, também na sessão);
4. **a busca padrão da imobiliária** (as datas sugeridas por ela, 2 adultos).

Datas que a imobiliária não aceita (no passado ou além da antecedência máxima) voltam para a busca padrão.

### Parâmetros do endereço

| Campo | Parâmetro padrão | Formato |
|---|---|---|
| Entrada | `de` | `AAAA-MM-DD` |
| Saída | `ate` | `AAAA-MM-DD` |
| Adultos | `adultos` | 1 a 99 |
| Crianças | `criancas` | 0 a 99 |
| Quartos (mínimo) | `quartos` | 1 a 99 |
| Empreendimento | `empreendimento` | código |
| Código do imóvel | `referencia` | letras, números e hífen |
| Unidade | `unidade` | código interno |

Se as rotas do site já usam outros nomes, troque na configuração (`parametros`), por exemplo
`'parametros' => array('entrada' => 'checkin', 'saida' => 'checkout')`.

## Links

Os componentes montam os links a partir de modelos da configuração, com campos entre chaves (os valores já vão
codificados para URL):

| Link | Usado em | Campos |
|---|---|---|
| `busca` | Pesquisar (página de resultados) | os parâmetros da busca são acrescentados ao endereço |
| `unidade` | cartões da listagem e dos resultados, unidades do mapa | `{id}` `{referencia}` `{entrada}` `{saida}` `{adultos}` `{criancas}` (no mapa, só os 4 primeiros) |
| `reservar` | botão "Quero reservar" do preço | `{id}` `{referencia}` `{entrada}` `{saida}` `{entrada_br}` `{saida_br}` `{adultos}` `{criancas}` `{preco}` |

Sem o link `unidade`, os cartões aparecem sem link. Sem o `reservar`, o botão não aparece.

## Personalizar o visual

- **Cor principal:** `:root { --unobase-cor: #0b6e4f; }`. Também existem `--unobase-livre` e `--unobase-ocupado`
  (cores do calendário e do mapa).
- **Visual do site:** com os temas Bootstrap, os componentes usam os botões, campos, cards e paginação do próprio
  Bootstrap do site.
- **Ajustes finos:** as partes comuns têm classes `unb-*` (ex.: `.unb-cartao`, `.unb-periodo`, `.unb-dia`), que
  podem ser alteradas no CSS do site. No tema Tailwind, as classes dos componentes têm o prefixo `unb:` e não
  interferem no Tailwind do site.
- **Mudar o HTML de um componente:** no console do navegador, numa página com os componentes, rode
  `copy(Unobase.modelo('unobaseListagem'))`. O HTML do componente, no visual da página, vai para a área de
  transferência. Cole **dentro** da tag e altere o que quiser. Uma tag com conteúdo não é redesenhada: o componente
  usa o seu HTML. Guarde a versão do pacote em que copiou, para comparar nas atualizações. A lista dos nomes está em
  `Unobase.componentes`.

## Para quem programa

- **Componente inserido depois que a página carregou** (modal, aba, carregamento por AJAX):
  `Unobase.iniciar(elemento)`.
- **A busca atual**, em qualquer expressão Alpine: `$store.unobase` (`entrada`, `saida`, `adultos`, `criancas`,
  `quartos`, `empreendimento`, `referencia`). Para mudar a busca:
  `$store.unobase.definir({ adultos: '4' })`.
- **Eventos** no `window`:
  - `unobase:busca`: a busca mudou (`event.detail` = a busca);
  - `unobase:pesquisar`: o visitante clicou em Pesquisar (`event.detail.busca`).

  Exemplo, para registrar a pesquisa no Google Analytics:

  ```js
  window.addEventListener('unobase:pesquisar', (e) => gtag('event', 'search', { search_term: JSON.stringify(e.detail.busca) }));
  ```
- **Versão** carregada: `Unobase.versao`.
