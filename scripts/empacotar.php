<?php

// Gera os pacotes de uma versão em pacotes/<versão>/, depois de conferir que estão prontos para entregar:
//   unobase.zip                     plugin WordPress (pasta unobase/)
//   unobase-conector-php.zip        conector PHP (pasta unobase/)
//   unobase-integracao-<versão>.zip kit do freelancer: guia, exemplo PHP, conector e o plugin
//   unobase-integracao.zip          o mesmo kit, sem o número: o link .../releases/latest/download/ nunca muda
//   SHA256SUMS
// Todos levam o LICENSE da raiz.
// Uso, depois do build dos componentes (cd js && npm run build): php scripts/empacotar.php
// Recusa empacotar se as versões não batem, se as cópias do conector/componentes estão velhas ou se achar uma chave.
error_reporting(E_ALL);
set_error_handler(function ($nivel, $mensagem, $arquivo, $linha) {
    throw new ErrorException($mensagem, 0, $nivel, $arquivo, $linha);
});

// Zip guarda a data na hora local de quem gera: tudo em UTC para o pacote sair igual aqui e na CI.
putenv('TZ=UTC');
date_default_timezone_set('UTC');

$raiz = dirname(__DIR__);
$problemas = array();

function ler(string $arquivo): string
{
    return (string) file_get_contents($GLOBALS['raiz'] . '/' . $arquivo);
}

function achar(string $padrao, string $texto, string $onde): string
{
    if (!preg_match($padrao, $texto, $m)) {
        $GLOBALS['problemas'][] = "versão não encontrada em {$onde}";

        return '';
    }

    return $m[1];
}

/** @return array<string, string> caminho relativo => caminho completo, em ordem */
function arquivos(string $pasta): array
{
    $lista = array();
    $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pasta, FilesystemIterator::SKIP_DOTS));
    foreach ($iterador as $arquivo) {
        if ($arquivo->isFile()) {
            $lista[str_replace('\\', '/', substr($arquivo->getPathname(), strlen($pasta) + 1))] = $arquivo->getPathname();
        }
    }
    ksort($lista);

    return $lista;
}

// 1. Uma versão só em todo lugar.
$versao = json_decode(ler('js/package.json'), true)['version'];
$versoes = array(
    'js/package.json' => $versao,
    'php/src/Unobase.php (VERSAO)' => achar("/const VERSAO = '([^']+)'/", ler('php/src/Unobase.php'), 'Unobase.php'),
    'wordpress/unobase/unobase.php (Version)' => achar('/^ \* Version:\s+(\S+)/m', ler('wordpress/unobase/unobase.php'), 'cabeçalho do plugin'),
    'wordpress/unobase/unobase.php (UNOBASE_WP_VERSAO)' => achar("/define\('UNOBASE_WP_VERSAO', '([^']+)'\)/", ler('wordpress/unobase/unobase.php'), 'UNOBASE_WP_VERSAO'),
    'wordpress/unobase/readme.txt (Stable tag)' => achar('/^Stable tag:\s*(\S+)/m', ler('wordpress/unobase/readme.txt'), 'readme.txt'),
    'js/dist/unobase.js (build)' => achar('/componentes (\S+) \*\//', ler('js/dist/unobase.js'), 'js/dist/unobase.js'),
);
foreach ($versoes as $onde => $valor) {
    if ($valor !== '' && $valor !== $versao) {
        $problemas[] = "versão {$valor} em {$onde}; o package.json diz {$versao}";
    }
}
if (strpos(ler('wordpress/unobase/readme.txt'), "= {$versao} =") === false) {
    $problemas[] = "o readme.txt do plugin não tem o changelog da {$versao}";
}

// 2. As cópias (php/dist, conector dentro do plugin) iguais à origem: senão, falta rodar o build.
$copias = array(
    'js/dist' => array('php/dist', 'wordpress/unobase/conector/dist'),
    'php/src' => array('wordpress/unobase/conector/src'),
);
foreach ($copias as $origem => $destinos) {
    $esperado = array_map('sha1_file', arquivos("{$raiz}/{$origem}"));
    unset($esperado['.tailwind.css']);
    foreach ($destinos as $destino) {
        if (array_map('sha1_file', arquivos("{$raiz}/{$destino}")) != $esperado) {
            $problemas[] = "{$destino} está diferente de {$origem}: rode o build (cd js && npm run build)";
        }
    }
}
// O composer.json da raiz (Packagist) e o de php/ (zip do conector) descrevem o mesmo pacote.
$raizComposer = json_decode(ler('composer.json'), true);
$phpComposer = json_decode(ler('php/composer.json'), true);
foreach (array('name', 'require', 'license') as $campo) {
    if (($raizComposer[$campo] ?? null) !== ($phpComposer[$campo] ?? null)) {
        $problemas[] = "o campo {$campo} do composer.json da raiz está diferente do php/composer.json";
    }
}
if (sha1_file("{$raiz}/php/autoload.php") !== sha1_file("{$raiz}/wordpress/unobase/conector/autoload.php")) {
    $problemas[] = 'wordpress/unobase/conector/autoload.php está diferente de php/autoload.php: rode o build';
}

// 3. O que entra em cada pacote (pasta dentro do zip => arquivos).
$conector = array();
foreach (array('autoload.php', 'composer.json') as $arquivo) {
    $conector[$arquivo] = "{$raiz}/php/{$arquivo}";
}
foreach (array('src', 'dist', 'bin') as $pasta) {
    foreach (arquivos("{$raiz}/php/{$pasta}") as $relativo => $completo) {
        $conector["{$pasta}/{$relativo}"] = $completo;
    }
}
$conector['LICENSE'] = "{$raiz}/LICENSE";
$plugin = arquivos("{$raiz}/wordpress/unobase") + array('LICENSE' => "{$raiz}/LICENSE");
$exemplo = array_filter(arquivos("{$raiz}/exemplos/php"), function ($relativo) {
    return $relativo !== 'config.local.php';
}, ARRAY_FILTER_USE_KEY);
$guia = arquivos("{$raiz}/docs");

// 4. Nada que não deve sair: chave de verdade, arquivos locais, segredos.
$proibidos = '/(^|\/)(\.env.*|config\.local\.php|.*\.(sql|log|bak|zip))$/i';
foreach (array('plugin' => $plugin, 'conector' => $conector, 'exemplo' => $exemplo, 'guia' => $guia) as $pacote => $lista) {
    foreach ($lista as $relativo => $completo) {
        if (preg_match($proibidos, $relativo)) {
            $problemas[] = "{$pacote}: arquivo que não pode ir no pacote: {$relativo}";
        }
        // Chave de verdade: os exemplos do guia (unb_live_xxxxxxxx_xxxx...) não contam.
        preg_match_all('/unb_live_([a-z0-9]{8})_([A-Za-z0-9]{40})/', (string) file_get_contents($completo), $chaves, PREG_SET_ORDER);
        $verdadeiras = array_filter($chaves, function ($m) {
            return !preg_match('/^x+$/', $m[1]) || !preg_match('/^x+$/', $m[2]);
        });
        if ($verdadeiras) {
            $problemas[] = "{$pacote}: {$relativo} tem o que parece uma chave de API de verdade";
        }
    }
}

if ($problemas) {
    fwrite(STDERR, "Pacote NÃO gerado:\n  - " . implode("\n  - ", $problemas) . "\n");
    exit(1);
}

// 5. Os zips, com data fixa nos arquivos (mesmo conteúdo = mesmo zip).
$saida = "{$raiz}/pacotes/{$versao}";
if (!is_dir($saida)) {
    mkdir($saida, 0755, true);
}

function zipar(string $destino, array $entradas): void
{
    if (is_file($destino)) {
        unlink($destino);
    }
    $zip = new ZipArchive();
    if ($zip->open($destino, ZipArchive::CREATE) !== true) {
        throw new RuntimeException("não consegui criar {$destino}");
    }
    $data = gmmktime(0, 0, 0, 1, 1, 2026);
    foreach ($entradas as $nome => $origem) {
        $zip->addFile($origem, $nome);
        if (method_exists($zip, 'setMtimeName')) {
            $zip->setMtimeName($nome, $data);
        }
        $zip->setExternalAttributesName($nome, ZipArchive::OPSYS_UNIX, (strpos($nome, '/bin/') !== false ? 0100755 : 0100644) << 16);
    }
    $zip->close();
}

function dentro(string $pasta, array $lista): array
{
    $entradas = array();
    foreach ($lista as $relativo => $completo) {
        $entradas["{$pasta}/{$relativo}"] = $completo;
    }

    return $entradas;
}

zipar("{$saida}/unobase.zip", dentro('unobase', $plugin));
zipar("{$saida}/unobase-conector-php.zip", dentro('unobase', $conector));
$kit = "unobase-integracao-{$versao}";
zipar("{$saida}/{$kit}.zip", dentro("{$kit}/docs", $guia) + dentro("{$kit}/exemplos/php", $exemplo)
    + dentro("{$kit}/unobase", $conector) + array("{$kit}/unobase.zip" => "{$saida}/unobase.zip", "{$kit}/LICENSE" => "{$raiz}/LICENSE"));
copy("{$saida}/{$kit}.zip", "{$saida}/unobase-integracao.zip");

$somas = '';
foreach (array('unobase.zip', 'unobase-conector-php.zip', "{$kit}.zip", 'unobase-integracao.zip') as $arquivo) {
    $somas .= hash_file('sha256', "{$saida}/{$arquivo}") . "  {$arquivo}\n";
    printf("%-36s %7.1f KB\n", $arquivo, filesize("{$saida}/{$arquivo}") / 1024);
}
file_put_contents("{$saida}/SHA256SUMS", $somas);
echo "Versão {$versao} em pacotes/{$versao}/\n";
