<?php

// Testes do conector, em PHP puro (sem PHPUnit), para rodarem iguais do PHP 7.4 ao 8.4: php tests/run.php
error_reporting(E_ALL);
ini_set('display_errors', '1');
set_error_handler(function ($nivel, $mensagem, $arquivo, $linha) {
    throw new ErrorException($mensagem, 0, $nivel, $arquivo, $linha); // aviso ou "deprecated" também reprova
});
require __DIR__ . '/../autoload.php';
require __DIR__ . '/TransporteFalso.php';

$testes = array();
function teste(string $nome, callable $corpo)
{
    $GLOBALS['testes'][$nome] = $corpo;
}
function confere($condicao, string $mensagem = 'condição falsa')
{
    if (!$condicao) {
        throw new Exception($mensagem);
    }
}
function igual($esperado, $obtido, string $contexto = '')
{
    if ($esperado !== $obtido) {
        throw new Exception(($contexto ? $contexto . ': ' : '') . 'esperado ' . var_export($esperado, true) . ', veio ' . var_export($obtido, true));
    }
}
function falha(callable $corpo, string $codigo)
{
    try {
        $corpo();
    } catch (Unobase\Conector\ErroUnobase $e) {
        igual($codigo, $e->codigo(), 'código do erro');

        return $e;
    }
    throw new Exception("esperava o erro {$codigo}");
}

foreach (glob(__DIR__ . '/*Teste.php') as $arquivo) {
    require $arquivo;
}

$falhas = 0;
foreach ($testes as $nome => $corpo) {
    try {
        $corpo();
        echo "  ok  {$nome}\n";
    } catch (Throwable $e) {
        $falhas++;
        echo "FALHA {$nome}\n      " . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ")\n";
    }
}
echo "\n" . count($testes) . ' testes, ' . $falhas . ' falha(s) — PHP ' . PHP_VERSION . "\n";
exit($falhas ? 1 : 0);
