# Integração do Unobase Imóveis com sites

Repositório do que vai para os sites das imobiliárias: conector PHP, componentes Alpine, plugin WordPress e o guia
dos freelancers. A API (`/api/v1`) fica no Unobase Imóveis; aqui é só o lado do site.

| Pasta | O quê |
|---|---|
| `php/` | Conector PHP 7.4+ (`Unobase\Conector`): assinatura, cache, ponto local (proxy), Testar conexão |
| `js/` | Componentes Alpine (`src/`), build (`build.mjs`) e testes no navegador (`testes/`) |
| `wordpress/unobase/` | Plugin WordPress. `conector/` é **cópia gerada pelo build**: não edite ali |
| `wordpress/tests/` | Testes do plugin com o WordPress simulado |
| `exemplos/php/` | Site de exemplo com todos os componentes |
| `docs/` | Guia dos freelancers (vai no kit) |
| `scripts/empacotar.php` | Gera os pacotes de uma versão |

## Build

```
cd js && npm ci && npm run build
```

Gera `js/dist/` e copia os componentes para `php/dist/` e, junto com `php/src`, para `wordpress/unobase/conector/`.
Os arquivos gerados vão no git (o conector PHP e o plugin funcionam sem Node). A CI recusa commit com eles
desatualizados.

## Testes

| Comando | O quê | Na CI |
|---|---|---|
| `php php/tests/run.php` | Conector (assinatura, cache, proxy, estado, cabeçalho) | sim, PHP 7.4 a 8.5 |
| `php wordpress/tests/run.php` | Plugin (shortcodes, chave cifrada, REST, cache, links) | sim, PHP 7.4 a 8.5 |
| PHPCompatibility `testVersion 7.4-` | Nada de PHP novo demais | sim |
| `node js/testes/navegador.mjs` | Componentes num Chromium, contra o site de exemplo ligado a um Unobase | não |
| `node js/testes/wordpress.mjs` | Plugin num WordPress de verdade (tela, Testar conexão, shortcodes, REST) | não |

Os testes no navegador precisam de um Unobase com dados (o tenant `imobmodelo`) e de uma chave instalada; as
variáveis estão no começo de cada arquivo. Rode os dois antes de cada versão.

## Versão nova

1. Mude a versão em: `js/package.json`, `php/src/Unobase.php` (`VERSAO`), `wordpress/unobase/unobase.php`
   (cabeçalho `Version` e `UNOBASE_WP_VERSAO`) e `wordpress/unobase/readme.txt` (`Stable tag` e o changelog).
   Correção: sobe o último número; campo ou componente novo: o do meio. Na v1 só se acrescenta; remover ou renomear
   opção, atributo ou parâmetro quebra os sites e exige versão 2.
2. `cd js && npm run build`.
3. Rode os testes, incluindo os dois do navegador.
4. `php scripts/empacotar.php` (confere tudo e gera os zips em `pacotes/<versão>/`, para conferir antes).
5. Commit, depois `git tag vX.Y.Z && git push origin main vX.Y.Z`. O `release.yml` roda a CI inteira, gera os
   pacotes de novo e publica a Release com `unobase.zip` (plugin), `unobase-conector-php.zip`, o kit
   `unobase-integracao-<versão>.zip` e a cópia sem número `unobase-integracao.zip`, mais o `SHA256SUMS`. As notas vêm
   do changelog do `readme.txt` do plugin. Tag com hífen (`v1.1.0-beta.1`) vira pré-lançamento.

## Links de download (sempre a última versão)

- Kit completo: `https://github.com/rodrigo-unobase/unobase-integracao/releases/latest/download/unobase-integracao.zip`
- Plugin WordPress: `https://github.com/rodrigo-unobase/unobase-integracao/releases/latest/download/unobase.zip`
- Conector PHP: `https://github.com/rodrigo-unobase/unobase-integracao/releases/latest/download/unobase-conector-php.zip`

## Composer (Packagist)

O `composer.json` da **raiz** é o pacote `unobase/conector` publicado no Packagist; o de `php/` vai dentro do zip do
conector. Os dois têm o mesmo nome e os mesmos requisitos (o `empacotar.php` e a CI conferem). O `.gitattributes`
deixa de fora do pacote do Composer tudo que não é o conector (plugin, docs, exemplos, fonte JS, testes).

Ligar uma vez só (precisa do repositório **público**):
1. Entre em packagist.org com a conta do GitHub e use **Submit** com `https://github.com/rodrigo-unobase/unobase-integracao`.
   O nome `unobase/conector` precisa estar livre; se não estiver, troque o `name` nos dois `composer.json` e no guia.
2. Em packagist.org › Profile, deixe ligada a atualização automática pelo GitHub (o Packagist instala o webhook).

Depois disso, cada tag `vX.Y.Z` vira a versão `X.Y.Z` no Composer sozinha, junto com a Release.

## Licença

`LICENSE`: uso livre, inclusive comercial, para integrar sites ao Unobase Imóveis; proibido com outros sistemas ou
revender o pacote. Os componentes de terceiros (Alpine.js, partes do Vue, Tailwind CSS) são MIT, com os avisos em
`js/dist/AVISOS-TERCEIROS.txt`, gerado pelo build.
