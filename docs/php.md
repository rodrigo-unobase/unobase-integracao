# PHP

Para sites em PHP sem WordPress: páginas `.php` simples, Laravel, CodeIgniter, Slim etc. O **conector** é uma pasta
de arquivos PHP sem dependências (só as extensões `curl` e `json`), que funciona do PHP 7.4 ao 8.4.

O pacote traz um site de exemplo completo em `exemplos/php/` (busca, listagem, unidade e mapa, nos três visuais).
Vale abrir antes de começar.

## 1. Copie o conector

Descompacte o `unobase-conector-php.zip` e copie a pasta `unobase/` para o site, de preferência **fora da pasta
pública** (ex.: ao lado de `public_html/`). Ela tem `autoload.php`, `src/`, `dist/` (os componentes) e `bin/`.

```php
require __DIR__ . '/../unobase/autoload.php';
```

Com Composer, no lugar do zip:

```bash
composer require unobase/conector:^1.0
```

O autoload passa a ser o do Composer (`require __DIR__ . '/vendor/autoload.php';`), e o teste de conexão fica em
`vendor/bin/unobase-testar`. As atualizações vêm com `composer update unobase/conector`; dentro da `1.x` nada quebra.

## 2. Configure (sem a chave no código)

Crie um arquivo de configuração **fora da pasta pública** e **fora do git**, por exemplo `../unobase-config.php`:

```php
<?php
return array(
    'endereco' => 'https://imobiliaria.unobase.com.br',
    'chave' => 'unb_live_xxxxxxxx_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
);
```

E um arquivo de inicialização que todas as páginas incluem, por exemplo `unobase-inicio.php`:

```php
<?php
require __DIR__ . '/../unobase/autoload.php';

use Unobase\Conector\Unobase;

Unobase::configurar(array(
    'tema' => 'tailwind',               // ou bootstrap5, bootstrap4
    'rota' => '/unobase.php',           // o ponto local (passo 3)
    'links' => array(
        'busca' => '/imoveis.php',
        'unidade' => '/unidade.php?unidade={id}&de={entrada}&ate={saida}',
        'reservar' => 'https://wa.me/5564999999999?text=Quero%20reservar%20a%20unidade%20{referencia}%20de%20{entrada_br}%20a%20{saida_br}',
    ),
) + require __DIR__ . '/../unobase-config.php');
```

Se a hospedagem permite **variáveis de ambiente**, dá para usar `UNOBASE_ENDERECO` e `UNOBASE_CHAVE` em vez do
arquivo: o conector lê as duas quando `endereco` e `chave` não vêm em `configurar()`.

### Todas as opções de `configurar()`

| Opção | Padrão | Para que serve |
|---|---|---|
| `endereco` | variável `UNOBASE_ENDERECO` | Endereço da imobiliária no Unobase, só o domínio |
| `chave` | variável `UNOBASE_CHAVE` | A chave de API |
| `rota` | `/unobase.php` | Endereço do ponto local no site (passo 3). Site numa subpasta: `/subpasta/unobase.php` |
| `tema` | `tailwind` | `tailwind`, `bootstrap5` ou `bootstrap4` |
| `links` | nenhum | Modelos de link: `busca`, `unidade`, `reservar` ([campos de cada um](componentes.md#links)) |
| `parametros` | `de`, `ate`, `adultos`... | Nomes dos parâmetros da busca no endereço ([detalhes](componentes.md#parâmetros-do-endereço)) |
| `sessao` | `true` | Guardar a busca do visitante em `$_SESSION['unobase']`. Use `false` com cache de página ou em frameworks com sessão própria |
| `pasta_cache` | pasta temporária do sistema | Onde guardar as respostas. Precisa permitir escrita e **não** pode ficar na pasta pública |
| `curl` | nenhuma | Opções extras do curl, ex.: proxy de saída da hospedagem (`CURLOPT_PROXY`) |
| `fotos_pasta`, `fotos_url` | variáveis `UNOBASE_FOTOS_PASTA`, `UNOBASE_FOTOS_URL` | Pasta pública onde o site guarda as fotos cadastradas no Unobase e o endereço dela ([Fotos](#fotos-cadastradas-no-unobase)) |
| `fotos_originais` | `{fotos_pasta}/../unobase-originais` | Pasta das originais (sem marca d'água). Precisa ficar **fora** da pasta pública |
| `fotos_destino` | nenhum | Outro lugar para as fotos (S3, CDN): um objeto que implementa `Unobase\Conector\DestinoFotos` |
| `fotos_na_hora` | `true` | Baixar as fotos assim que o Unobase avisa, no fim da requisição do visitante. `false`: só pelo cron |
| `fotos_registro` | nenhum | Função chamada com o resultado de cada sincronização (para registrar num log ou mostrar numa tela) |
| `aviso_url` | o endereço da página + `rota` | Endereço completo do ponto local que o Unobase chama quando a galeria muda. Informe só se o site estiver atrás de um proxy que muda o endereço |

## 3. Crie o ponto local

Os componentes, no navegador, buscam os dados no **próprio site**, nunca direto no Unobase. Crie `unobase.php` na
pasta pública:

```php
<?php
require __DIR__ . '/unobase-inicio.php';

Unobase\Conector\Unobase::atender();
```

Ele só aceita leitura, só as rotas de dados liberadas e só parâmetros no formato certo. Também entrega os arquivos
dos componentes (`?r=arquivo`), por isso a pasta `dist/` não precisa ficar na pasta pública. Problemas de chave
aparecem para o visitante como "indisponível", e o detalhe vai para o log de erros do PHP.

## 4. Coloque o cabeçalho nas páginas

No `<head>` de cada página que tem componentes (ou do layout comum):

```php
<?= Unobase\Conector\Unobase::cabecalho() ?>
```

Essa linha imprime o CSS do visual, a configuração e o script dos componentes. Ela aceita, só para aquela página, as
opções `tema`, `links` e `parametros`, além de `nonce` para sites com Content-Security-Policy:

```php
<?= Unobase\Conector\Unobase::cabecalho(array('nonce' => $nonceDoCsp)) ?>
```

O script já traz o Alpine.js. Se o site também usa Alpine (ou Livewire), os componentes se registram no Alpine do
site, sem carregar outro.

## 5. Teste a conexão (no servidor de produção)

**Na primeira vez, o teste instala a chave no servidor** (grava o IP dele no Unobase). Faça no servidor de produção.

Pela linha de comando (SSH), na pasta do site:

```
UNOBASE_ENDERECO=https://imobiliaria.unobase.com.br UNOBASE_CHAVE=unb_live_... php ../unobase/bin/unobase-testar
```

Se o histórico do shell é compartilhado, prefira a versão pela página. Sem SSH, crie uma página temporária
`testar-unobase.php`:

```php
<?php
require __DIR__ . '/unobase-inicio.php';
$r = Unobase\Conector\Unobase::testarConexao();
header('Content-Type: text/plain; charset=utf-8');
foreach ($r['passos'] as $p) {
    echo ($p['ok'] ? '[ok]    ' : '[falha] ') . $p['passo'] . ': ' . $p['detalhe'] . "\n";
}
echo "\n" . $r['mensagem'] . "\n";
```

Abra no navegador e **apague o arquivo depois**: ele mostra o IP do servidor. O resultado esperado:

```
[ok]    Endereço do Unobase: https://imobiliaria.unobase.com.br
[ok]    Chave: unb_live_ab12cd34 (o segredo não é mostrado)
[ok]    Conexão e instalação: Chave "Site" instalada neste servidor (IP 203.0.113.10). Permissões: ...
[ok]    Relógio: Certo.

Tudo certo: o site está ligado ao Unobase.
```

## 6. Coloque os componentes

Uma tag vazia por componente, onde ele deve aparecer:

```html
<div x-data="unobaseBuscaAvancada()"></div>
<div x-data="unobaseListagem()"></div>
```

Montagem sugerida e todas as opções: [Componentes](componentes.md).

## Usar os dados no servidor (sem componentes)

Para montar páginas no servidor (SEO, cards próprios, sitemap):

```php
use Unobase\Conector\ErroUnobase;
use Unobase\Conector\Unobase;

try {
    $unidades = Unobase::api()->get('/unidades', array('quartos' => 2));
    $busca = Unobase::estado(); // a busca do visitante: endereço > sessão
} catch (ErroUnobase $e) {
    error_log($e->codigo() . ': ' . $e->getMessage());
    $unidades = array();
}
```

As respostas passam pelo mesmo cache. Os endpoints e os campos estão em `https://<endereço da imobiliária>/api/v1/docs`.

## Laravel (e outros frameworks)

- Configure no `boot()` de um service provider, lendo endereço e chave do `config()` (com os valores no `.env`):

  ```php
  Unobase::configurar([
      'endereco' => config('services.unobase.endereco'),
      'chave' => config('services.unobase.chave'),
      'rota' => '/unobase',
      'sessao' => false, // o Laravel tem sessão própria; a busca fica no navegador
      'pasta_cache' => storage_path('framework/cache/unobase'),
      'links' => ['busca' => '/imoveis', 'unidade' => '/unidade?unidade={id}&de={entrada}&ate={saida}'],
  ]);
  ```

- O ponto local vira uma rota GET, fora do CSRF (é só leitura):

  ```php
  Route::get('/unobase', function (Illuminate\Http\Request $request) {
      [$status, $cabecalhos, $corpo] = Unobase\Conector\Unobase::proxy()->atender($request->query(), 'GET');
      return response($corpo, $status, $cabecalhos);
  });
  ```

- No layout, `{!! Unobase\Conector\Unobase::cabecalho() !!}` no `<head>`, antes do `@livewireScripts`.
- **Livewire com `wire:navigate`:** os componentes são desenhados quando a página carrega. Em links que levam a
  páginas com componentes do Unobase, não use `wire:navigate`, ou chame `Unobase.iniciar(elemento)` depois de inserir
  o HTML.

## Fotos cadastradas no Unobase

A imobiliária cadastra as fotos das unidades e dos empreendimentos no Unobase, que aplica a marca d'água com o logo
dela. O site baixa cada foto para uma pasta dele e avisa o Unobase, que passa a mostrar a foto pelo endereço do site.
Foto excluída no Unobase é apagada do site na sincronização seguinte. A ordem e a capa continuam no Unobase.

1. A chave precisa da permissão **Fotos** (`fotos.sincronizar`). Chave gerada antes dessa permissão existir não a
   tem: a imobiliária gera uma chave nova com ela.
2. Configure a pasta e o endereço (nas variáveis de ambiente ou no `configurar()`):
   ```php
   Unobase\Conector\Unobase::configurar(array(
       'fotos_pasta' => '/var/www/site/public/fotos/unobase',         // pública
       'fotos_url' => 'https://www.site.com.br/fotos/unobase',
       'fotos_originais' => '/var/www/site/privado/unobase-originais', // fora da pasta pública
   ));
   ```
3. Pronto: **as fotos chegam sozinhas, na hora.** Assim que a imobiliária envia, exclui, troca a capa ou muda a
   ordem, o Unobase **chama o ponto local do site** (`unobase.php?r=aviso&...`, assinado com a chave; o site confere a
   assinatura e responde na hora). O conector então baixa as fotos e descarta a cópia guardada dos dados: na
   próxima página aberta, a unidade já aparece com as fotos e a capa novas. Não precisa configurar nada: o conector
   informa ao Unobase o endereço do ponto local (cabeçalho `X-Unobase-Aviso`) em cada chamada.

   O aviso não leva dados nem abre outro caminho: com ele o site só busca a fila de fotos pela API, como sempre.
   Se o aviso não chegar (site fora do ar, firewall), nada se perde: toda resposta do Unobase também diz se há
   fotos para baixar (cabeçalho `X-Unobase-Fotos-Pendentes`; a unidade traz `fotos_pendentes`) e o conector baixa
   depois de entregar a página ao visitante. Uma sincronização por vez; se chegar um aviso durante uma, ela dá mais
   uma volta na fila.

   **Capa e ordem** são definidas no Unobase (a capa vem em `imagem` e primeiro em `imagens`). Além do aviso, toda
   resposta traz a versão das galerias (cabeçalho `X-Unobase-Fotos-Versao`): quando ela muda, o conector descarta a
   cópia guardada do catálogo.

   **Reserva (opcional), para site com pouca visita:** o cron a cada 5 minutos.
   ```
   */5 * * * * php /var/www/site/unobase/bin/unobase-sincronizar /var/www/site/unobase-config.php
   ```
   O arquivo do argumento é o que chama `Unobase::configurar(...)` (sem ele, valem as variáveis de ambiente). Com
   Composer: `vendor/bin/unobase-sincronizar`. O **Testar conexão** também sincroniza e mostra o resultado no passo
   *Fotos*. Para não sincronizar durante as visitas, use `'fotos_na_hora' => false` (aí o cron é obrigatório).

As fotos ficam em `{fotos_pasta}/unidades/{id}/` e `{fotos_pasta}/empreendimentos/{id}/`. A **original** (sem marca, no
tamanho em que foi enviada) fica em `fotos_originais`, com o prefixo `original-`: ela não aparece no site; serve para
entregar fotos a parceiros e para refazer a marca se o logo mudar. Se a pasta das originais ficar dentro da pasta
pública, o conector grava um `.htaccess` que nega o acesso no Apache; no nginx, bloqueie o caminho na configuração.

No ambiente de produção do Unobase, o endereço das fotos precisa ser `https://`.

## Cache

- As respostas ficam em `pasta_cache` pelo prazo que o Unobase manda. Para limpar, apague os arquivos `.json` dessa
  pasta.
- Se o Unobase não responder, o conector usa a última cópia guardada por até 24 horas. Erros de chave ou de plano
  não usam cópia: o site mostra "indisponível" até que sejam resolvidos.
- **Cache de página** (Varnish, Cloudflare "Cache Everything", plugin do servidor): use `'sessao' => false`, para
  uma página guardada não levar a busca de outro visitante. Não guarde `unobase.php` no cache (por padrão, o
  Cloudflare não guarda `.php`).
