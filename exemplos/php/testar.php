<?php

// Testar conexão no navegador. Proteja ou apague esta página em produção: ela mostra o IP do servidor.
require __DIR__ . '/config.php';
$r = Unobase\Conector\Unobase::testarConexao();
header('Content-Type: text/plain; charset=utf-8');
foreach ($r['passos'] as $p) {
    echo ($p['ok'] ? '[ok]    ' : '[falha] ') . $p['passo'] . ': ' . $p['detalhe'] . "\n";
}
echo "\n" . $r['mensagem'] . "\n";
