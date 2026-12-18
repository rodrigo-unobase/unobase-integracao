<?php

// Configuração do exemplo. A chave e o endereço vêm do ambiente (UNOBASE_ENDERECO, UNOBASE_CHAVE): nunca no código.
// Num site de verdade, siga docs/php.md (conector fora da pasta pública, chave fora do código).
// No kit de integração o conector fica em ../../unobase/; no repositório, em ../../php/.
require is_file(__DIR__ . '/../../unobase/autoload.php') ? __DIR__ . '/../../unobase/autoload.php' : __DIR__ . '/../../php/autoload.php';

$tema = isset($_GET['tema']) && in_array($_GET['tema'], Unobase\Conector\Unobase::TEMAS, true) ? $_GET['tema'] : 'tailwind';

Unobase\Conector\Unobase::configurar(array(
    'tema' => $tema,
    'links' => array(
        'unidade' => 'unidade.php?tema=' . $tema . '&unidade={id}&de={entrada}&ate={saida}',
        'busca' => 'index.php?tema=' . $tema,
        'reservar' => 'https://wa.me/5564999999999?text=' . rawurlencode('Olá! Quero reservar a unidade ') . '{referencia}' . rawurlencode(', de ') . '{entrada_br}' . rawurlencode(' a ') . '{saida_br}' . rawurlencode(' (') . '{adultos}' . rawurlencode(' adultos, ') . '{criancas}' . rawurlencode(' crianças).'),
    ),
    'rota' => 'unobase.php',
) + (is_file(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : array()));

function cabecalhoDoTema(string $tema): string
{
    if ($tema === 'bootstrap5') {
        return '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">';
    }
    if ($tema === 'bootstrap4') {
        return '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">';
    }

    return '<style>body{font-family:system-ui,sans-serif;margin:0;background:#f8fafc;color:#111827}main{max-width:1100px;margin:0 auto;padding:1.5rem}</style>';
}
