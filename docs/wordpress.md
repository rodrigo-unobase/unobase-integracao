# WordPress

O plugin **Unobase Imóveis** já traz tudo o que é preciso: os componentes, o cache e a conexão com o Unobase. Não há
nada para compilar nem bibliotecas para instalar.

## 1. Instale o plugin

*Plugins › Adicionar novo › Enviar plugin*, escolha o `unobase.zip` e clique em **Ativar**. Por FTP, envie a pasta
`unobase` para `wp-content/plugins/`.

## 2. Ligue o site ao Unobase

O jeito mais seguro é colocar o endereço e a chave no `wp-config.php`, antes da linha
`/* That's all, stop editing! */`:

```php
define('UNOBASE_ENDERECO', 'https://imobiliaria.unobase.com.br');
define('UNOBASE_CHAVE', 'unb_live_xxxxxxxx_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx');
```

Se não tiver acesso ao `wp-config.php`, informe os dois em **Configurações › Unobase**. A chave fica guardada
cifrada e não volta a aparecer na tela (só o começo dela, para você saber qual é).

> Não coloque a chave em arquivo do tema, em repositório git, em print ou em mensagem de chat. Quem tem a chave
> pode tentar se passar pelo site (o IP gravado impede, mas não facilite).

## 3. Teste a conexão (no servidor de produção)

Em **Configurações › Unobase**, clique em **Testar conexão**. O resultado aparece passo a passo:

```
✅ Endereço do Unobase: https://imobiliaria.unobase.com.br
✅ Chave: unb_live_ab12cd34 (o segredo não é mostrado)
✅ Conexão e instalação: Chave "Site" instalada neste servidor (IP 203.0.113.10). Permissões: catalogo.ler, ...
✅ Relógio: Certo.
```

**Na primeira vez, esse teste instala a chave no servidor** (grava o IP dele no Unobase). Por isso faça o teste
**no site de produção**, não numa cópia local nem num servidor de homologação. Se der errado, a tela diz o que
fazer; veja também [Problemas e soluções](problemas.md).

## 4. Crie as páginas

Uma montagem que funciona para quase todo site:

| Página | Conteúdo |
|---|---|
| **Imóveis** (ex.: `/imoveis/`) | `[unobase_busca_avancada]` e `[unobase_listagem]` |
| **Unidade** (ex.: `/unidade/`) | `[unobase_galeria]`, `[unobase_preco]` e `[unobase_calendario]` |
| **Início** e demais páginas com busca | `[unobase_busca_avancada]` (ou `[unobase_busca]`) e `[unobase_redirecione]` |
| **Mapa de ocupação** (opcional) | `[unobase_mapa]` (com a lista dos empreendimentos) ou `[unobase_mapa empreendimento="12"]` (um só) |

No editor de blocos, use o bloco **Shortcode** (ou cole o shortcode num bloco de parágrafo). Em construtores como
Elementor e Divi, use o widget de shortcode deles.

A página da **Unidade** é uma só para todas as unidades: a unidade vem do endereço (`/unidade/?unidade=586`), e os
links dos cartões já chegam assim.

## 5. Escolha as páginas e o visual

Em **Configurações › Unobase**:

- **Tema dos componentes:** Tailwind, se o tema do site não usa Bootstrap; Bootstrap 5 ou 4, se usa (os componentes
  passam a usar os botões, campos e cards do próprio site).
- **Página de imóveis:** a que tem a listagem. A busca das outras páginas leva para ela.
- **Página da unidade:** a que tem galeria, preço e calendário. Os cartões da listagem e do mapa levam para ela.
- **Link de reservar:** para onde vai o botão "Quero reservar". Exemplo com WhatsApp:

  ```
  https://wa.me/5564999999999?text=Olá! Quero reservar a unidade {referencia} de {entrada_br} a {saida_br}, {adultos} adultos e {criancas} crianças.
  ```

  Campos disponíveis: `{referencia}` `{entrada}` `{saida}` `{entrada_br}` `{saida_br}` `{adultos}` `{criancas}`
  `{preco}` `{id}`. Em branco, o botão não aparece.

## 6. A cor da imobiliária

Os componentes usam a cor `--unobase-cor` nos botões, nas abas e no calendário. Em *Aparência › Personalizar › CSS
adicional* (ou no CSS do tema):

```css
:root { --unobase-cor: #0b6e4f; }
```

## Shortcodes

Os atributos são opcionais. "sim"/"nao" aceita também 1/0 e true/false. Atributo com valor inválido é ignorado
(o componente usa o padrão).

| Shortcode | Atributos |
|---|---|
| `[unobase_busca_avancada]` | `destino` (página de resultados), `empreendimento` (fixa e esconde o campo), `referencia="nao"` (esconde o código do imóvel) |
| `[unobase_busca]` | `destino`, `empreendimento` |
| `[unobase_listagem]` | `situacao="livre\|todos\|locado"`, `ordem="alfabetica\|menor\|maior\|quartos"`, `por_pagina="12"`, `empreendimento`, `rolar="nao"` |
| `[unobase_redirecione]` | `destino` (padrão: a página de imóveis escolhida na configuração) |
| `[unobase_resultados]` | `empreendimento`, `somente_livres="sim"`, `ordem="preco"` |
| `[unobase_mapa]` | `empreendimento`, `seletor="nao"` |
| `[unobase_galeria]` | `unidade`, `descricao="nao"`, `video="nao"` |
| `[unobase_calendario]` | `unidade`, `meses="2"` |
| `[unobase_preco]` | `unidade` |

Detalhes de cada componente em [Componentes](componentes.md).

## Tema que usa os componentes direto nos arquivos

Quem prefere colocar `<div x-data="unobaseListagem()"></div>` nos arquivos do tema (em vez de shortcode) marca
**Carregar em todas as páginas** na configuração. Com shortcodes não precisa: o plugin carrega os arquivos só nas
páginas que usam um.

Para o tema mudar os links (ex.: uma página por empreendimento), use o filtro `unobase_links`:

```php
add_filter('unobase_links', function ($links) {
    $links['unidade'] = home_url('/imovel/{referencia}/?de={entrada}&ate={saida}');
    return $links;
});
```

## Fotos cadastradas no Unobase

Em *Configurações › Unobase*, marque **Fotos** para o site guardar as fotos que a imobiliária cadastra no Unobase
(com a marca d'água dela). **Elas chegam na hora:** assim que a imobiliária envia, exclui, troca a capa ou muda a
ordem, o Unobase chama o site (`/wp-json/unobase/v1/dados?r=aviso`, assinado com a chave), e o plugin baixa as fotos
para a **Biblioteca de mídia** (o WordPress gera os tamanhos de sempre) e avisa o Unobase, que passa a mostrá-las pelo
endereço do site. Se o aviso não chegar, o plugin baixa na próxima visita (o aviso também vem junto com os dados). O WP-Cron (a cada
5 minutos) fica de reserva. Foto
excluída no Unobase sai da Biblioteca também; o plugin só apaga anexos que vieram do Unobase.

- A chave precisa da permissão **Fotos**. Chave antiga sem ela: a imobiliária gera uma nova.
- A **original**, sem marca, fica em `wp-content/uploads/unobase-originais`, com o prefixo `original-`, sem acesso
  público no Apache (`.htaccess`). **No nginx**, bloqueie esse caminho na configuração do servidor.
- **Sincronizar fotos agora** e **Testar conexão** sincronizam na hora; o resultado da última vez aparece embaixo da
  opção.
- Site sem visitas não recebe o aviso. Se quiser as fotos mesmo assim, deixe o WP-Cron rodar pelo servidor (com
  `DISABLE_WP_CRON`): `*/5 * * * * wget -q -O - https://www.site.com.br/wp-cron.php?doing_wp_cron >/dev/null`.

## Cache

- O plugin guarda as respostas do Unobase em *transients* (no Redis ou no Memcached, se o site usa um deles) pelo
  prazo que o Unobase manda: minutos para dias livres e preços, uma hora para fotos e textos.
- **Limpar cache**, na tela de configuração, faz a próxima visita buscar tudo de novo no Unobase.
- **Plugins de cache de página** (WP Rocket, W3 Total Cache, LiteSpeed Cache etc.) podem ficar ligados: os dados são
  buscados pelo navegador em `/wp-json/unobase/v1/dados`, que esses plugins não guardam. Se algum guardar, exclua
  `/wp-json/unobase/` do cache dele.
- Para **minificar ou juntar JavaScript**, exclua `unobase.js` (já vem minificado) e não o adie de novo: ele já é
  carregado com `defer`.

## Desinstalar

*Plugins › Desativar › Excluir* apaga as configurações, a chave guardada e o cache. As fotos que vieram do Unobase
continuam na Biblioteca de mídia (e as originais em `uploads/unobase-originais`): agora são do site. As constantes do
`wp-config.php`, se houver, você tira à mão.
