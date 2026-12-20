<?php

// Testes do plugin com as funções do WordPress simuladas (WordPress.php), do PHP 7.4 ao 8.4: php wordpress/tests/run.php
// O teste num WordPress de verdade (tela, shortcodes na página, REST) está no roteiro do guia.
error_reporting(E_ALL);
ini_set('display_errors', '1');
set_error_handler(function ($nivel, $mensagem, $arquivo, $linha) {
    throw new ErrorException($mensagem, 0, $nivel, $arquivo, $linha);
});
require __DIR__ . '/WordPress.php';
require __DIR__ . '/../unobase/unobase.php';

use UnobaseWp\Opcoes;
use UnobaseWp\Plugin;
use UnobaseWp\Rest;
use UnobaseWp\Shortcodes;

const CHAVE = 'unb_live_abcd1234_Ab1Ab1Ab1Ab1Ab1Ab1Ab1Ab1Ab1Ab1Ab1Ab1Ab1X';

$testes = array();
function teste(string $nome, callable $corpo)
{
    $GLOBALS['testes'][$nome] = $corpo;
}
function igual($esperado, $obtido, string $contexto = '')
{
    if ($esperado !== $obtido) {
        throw new Exception(($contexto ? $contexto . ': ' : '') . 'esperado ' . var_export($esperado, true) . ', veio ' . var_export($obtido, true));
    }
}
function confere($condicao, string $mensagem)
{
    if (!$condicao) {
        throw new Exception($mensagem);
    }
}
function reiniciar(): void
{
    wp_teste_reiniciar();
    $configurado = new ReflectionProperty(Plugin::class, 'configurado');
    if (PHP_VERSION_ID < 80100) {
        $configurado->setAccessible(true);
    }
    $configurado->setValue(null, false);
}
function apiResponde(int $status, array $corpo, string $cacheControl = 'private, max-age=300'): void
{
    $GLOBALS['wp_teste']['http'][] = array('response' => array('code' => $status),
        'headers' => array('Cache-Control' => $cacheControl, 'ETag' => '"e1"', 'Content-Type' => 'application/json'), 'body' => json_encode($corpo));
}

teste('shortcode: atributos viram opções do componente (camelCase, número, sim/não) e o resto é ignorado', function () {
    reiniciar();
    $html = Shortcodes::desenhar('unobase_listagem', array('situacao' => 'todos', 'por_pagina' => '24', 'rolar' => 'nao', 'ordem' => 'qualquer', 'extra' => 'x'));
    igual('<div x-data="unobaseListagem({&quot;situacao&quot;:&quot;todos&quot;,&quot;porPagina&quot;:24,&quot;rolar&quot;:false})"></div>', $html);
    igual('<div x-data="unobaseBuscaAvancada()"></div>', Shortcodes::desenhar('unobase_busca_avancada', array()));
    confere(in_array('unobase', $GLOBALS['wp_teste']['enfileirados'], true), 'o shortcode não carregou os arquivos');
});

teste('shortcode: destino só http(s) ou caminho; aspas e tags não escapam do atributo', function () {
    reiniciar();
    igual('<div x-data="unobaseRedirecione()"></div>', Shortcodes::desenhar('unobase_redirecione', array('destino' => 'javascript:alert(1)')));
    $html = Shortcodes::desenhar('unobase_redirecione', array('destino' => '/imoveis/?a="><script>'));
    confere(strpos($html, '<script') === false && substr_count($html, '"') === 2, 'escapou do atributo: ' . $html);
    igual('<div x-data="unobaseMapa({&quot;empreendimento&quot;:12})"></div>', Shortcodes::desenhar('unobase_mapa', array('empreendimento' => '12')));
    igual('<div x-data="unobaseMapa()"></div>', Shortcodes::desenhar('unobase_mapa', array('empreendimento' => '12 OR 1')));
});

teste('chave guardada pela tela fica cifrada e só abre com os salts deste site', function () {
    reiniciar();
    Opcoes::salvarChave(CHAVE);
    $guardada = $GLOBALS['wp_teste']['opcoes']['unobase_chave'];
    confere(strpos($guardada, 'v1:') === 0 && strpos($guardada, 'Ab1Ab1') === false, 'a chave ficou aberta no banco');
    igual(false, $GLOBALS['wp_teste']['autoload']['unobase_chave'], 'autoload da chave');
    igual(CHAVE, Opcoes::chave());
    $GLOBALS['wp_teste']['salt'] = 'outro-salt';
    igual('', Opcoes::chave(), 'salts trocados');
});

teste('cabeçalho: configuração do navegador com o ponto REST, links das páginas, sem sessão e sem a chave', function () {
    reiniciar();
    Opcoes::salvarChave(CHAVE);
    Opcoes::salvar(array('endereco' => 'https://imob.unobase.com.br', 'tema' => 'bootstrap5', 'pagina_imoveis' => 7, 'pagina_unidade' => 8, 'link_reservar' => 'https://wa.me/55?text=Ref%20{referencia}'));
    Plugin::registrarArquivos();
    $inline = $GLOBALS['wp_teste']['inline']['unobase'];
    $config = json_decode(substr($inline, strlen('window.UnobaseConfig = '), -1), true);
    igual('https://site.test/wp-json/unobase/v1/dados', $config['rota']);
    igual('bootstrap5', $config['tema']);
    igual(false, $config['sessao']);
    igual('https://site.test/imoveis/', $config['links']['busca']);
    igual('https://site.test/unidade/?unidade={id}&de={entrada}&ate={saida}', $config['links']['unidade']);
    confere(strpos($inline, 'Ab1Ab1') === false && strpos($inline, 'abcd1234') === false, 'a chave foi para o navegador');
    igual('https://site.test/wp-content/plugins/unobase/conector/dist/unobase-bootstrap5.css', $GLOBALS['wp_teste']['registrados']['unobase'][0]);
    igual(array(), $GLOBALS['wp_teste']['enfileirados'], 'página sem shortcode não carrega os arquivos');
});

teste('REST: repassa a busca, guarda no transient pelo prazo do Unobase e não chama de novo', function () {
    reiniciar();
    Opcoes::salvarChave(CHAVE);
    Opcoes::salvar(array('endereco' => 'https://imob.unobase.com.br'));
    apiResponde(200, array('total' => 3, 'livres' => 2, 'unidades' => array()));
    $pedido = new WP_REST_Request(array('r' => 'disponibilidade', 'entrada' => '2027-01-08', 'saida' => '2027-01-10', 'rest_route' => '/unobase/v1/dados'));
    $r1 = Rest::atender($pedido);
    igual(200, $r1->get_status());
    igual(3, $r1->get_data()['total']);
    confere(strpos($r1->get_headers()['Cache-Control'], 'max-age=30') !== false, 'Cache-Control do navegador');
    $url = $GLOBALS['wp_teste']['chamadas'][0]['url'];
    igual('https://imob.unobase.com.br/api/v1/disponibilidade?entrada=2027-01-08&saida=2027-01-10', $url);
    confere(isset($GLOBALS['wp_teste']['chamadas'][0]['args']['headers']['X-Unobase-Assinatura']), 'chamada sem assinatura');
    $r2 = Rest::atender($pedido);
    igual(3, $r2->get_data()['total']);
    igual(1, count($GLOBALS['wp_teste']['chamadas']), 'chamadas à API');
    $transients = array_filter(array_keys($GLOBALS['wp_teste']['transients']), function ($k) { return strpos($k, 'unobase_0_') === 0; });
    igual(1, count($transients), 'transient do cache');
    igual(300 + 86400, $GLOBALS['wp_teste']['transients'][reset($transients)]['prazo'], 'prazo do transient');
});

teste('REST: chave recusada vira "indisponível" para o visitante; arquivo, estado e rota estranha não existem', function () {
    reiniciar();
    Opcoes::salvarChave(CHAVE);
    Opcoes::salvar(array('endereco' => 'https://imob.unobase.com.br'));
    apiResponde(401, array('erro' => array('codigo' => 'chave_invalida', 'mensagem' => 'Chave inválida.')), 'no-store');
    $r = Rest::atender(new WP_REST_Request(array('r' => 'regras')));
    igual(503, $r->get_status());
    igual('indisponivel', $r->get_data()['erro']['codigo']);
    foreach (array('arquivo', 'estado', 'chaves') as $rota) {
        igual(404, Rest::atender(new WP_REST_Request(array('r' => $rota, 'nome' => 'unobase.js')))->get_status(), $rota);
    }
    igual(422, Rest::atender(new WP_REST_Request(array('r' => 'unidade', 'id' => '1 OR 1')))->get_status());
});

teste('limpar cache: troca o prefixo dos transients, e a próxima visita busca de novo', function () {
    reiniciar();
    Opcoes::salvarChave(CHAVE);
    Opcoes::salvar(array('endereco' => 'https://imob.unobase.com.br'));
    apiResponde(200, array('a' => 1));
    apiResponde(200, array('a' => 2));
    Rest::atender(new WP_REST_Request(array('r' => 'regras')));
    Opcoes::limparCache();
    igual(2, Rest::atender(new WP_REST_Request(array('r' => 'regras')))->get_data()['a']);
});

teste('transporte do WordPress: erro de rede vira status 0 (o conector usa a cópia guardada ou dá indisponível)', function () {
    reiniciar();
    $GLOBALS['wp_teste']['http'][] = new WP_Error('http_request_failed', 'cURL error 28');
    $r = (new UnobaseWp\TransporteWp())->get('https://x.test/api/v1/regras', array(), 5);
    igual(0, $r['status']);
});

teste('link de reservar: só http(s) ou caminho; espaço vira %20 e aspas saem', function () {
    $metodo = new ReflectionMethod(UnobaseWp\Admin::class, 'modeloDeLink');
    if (PHP_VERSION_ID < 80100) {
        $metodo->setAccessible(true);
    }
    igual('https://wa.me/55?text=Quero%20a%20{referencia}', $metodo->invoke(null, ' https://wa.me/55?text=Quero a {referencia} '));
    igual('', $metodo->invoke(null, 'javascript:alert(1)'));
    igual('/reserva/?u={id}b', $metodo->invoke(null, '/reserva/?u={id}"><b>'));
});

teste('endereço do Unobase: aceita http(s) com domínio (e porta); recusa caminho, consulta e outro esquema', function () {
    foreach (array('https://imob.unobase.com.br' => true, 'http://imobmodelo.unobaseimoveis.test' => true, 'http://127.0.0.1:8000' => true,
        'https://imob.unobase.com.br/api' => false, 'https://imob.unobase.com.br?x=1' => false, 'ftp://imob.com' => false, 'imob.com' => false) as $endereco => $esperado) {
        igual($esperado, UnobaseWp\Admin::enderecoValido($endereco), $endereco);
    }
});

function apiArquivo(string $conteudo): void
{
    $GLOBALS['wp_teste']['http'][] = array('response' => array('code' => 200), 'headers' => array('Content-Type' => 'image/jpeg'), 'body' => $conteudo);
}
function fotosLigadas(): string
{
    reiniciar();
    $uploads = sys_get_temp_dir() . '/unobase-wp-' . bin2hex(random_bytes(4));
    mkdir($uploads);
    $GLOBALS['wp_teste']['uploads'] = $uploads;
    Opcoes::salvarChave(CHAVE);
    Opcoes::salvar(array('endereco' => 'https://imob.unobase.com.br', 'fotos' => true));

    return $uploads;
}
function apagarUploads(string $pasta): void
{
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pasta, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($pasta);
}

teste('fotos: vão para a Biblioteca de mídia, a original fica protegida e o Unobase recebe a URL e o ID do anexo', function () {
    $uploads = fotosLigadas();
    try {
        apiResponde(200, array('fotos' => array(array(
            'id' => 7, 'acao' => 'enviar', 'tipo' => 'unidade', 'unidade_id' => 12, 'referencia' => 'A-101',
            'foto' => array('nome' => 'sala-abc.jpg', 'sha256' => hash('sha256', 'JPG')),
            'original' => array('nome' => 'original-sala-abc.png', 'sha256' => hash('sha256', 'PNG')),
        ))), 'no-store');
        apiArquivo('JPG');
        apiArquivo('PNG');
        apiResponde(200, array('situacao' => 'entregue'), 'no-store');
        $ultima = UnobaseWp\Fotos::sincronizar();
        confere($ultima['ok'], $ultima['resumo']);
        igual('Unidade A-101', $GLOBALS['wp_teste']['anexos'][100]['post_title']);
        igual(7, $GLOBALS['wp_teste']['meta'][100]['_unobase_foto_id']);
        igual('PNG', file_get_contents($uploads . '/unobase-originais/unidades/12/original-100-sala-abc.png'));
        confere(is_file($uploads . '/unobase-originais/.htaccess') && is_file($uploads . '/unobase-originais/index.php'), 'pasta das originais aberta');
        $confirmar = end($GLOBALS['wp_teste']['chamadas']);
        igual('POST', $confirmar['metodo']);
        igual(array('url' => 'https://site.test/wp-content/uploads/2027/01/7-sala-abc.jpg', 'ref' => '100'), json_decode($confirmar['args']['body'], true));
        igual($ultima, get_option(UnobaseWp\Fotos::OPCAO_ULTIMA));

        // Baixada de novo (o Unobase não recebeu a confirmação): reaproveita o anexo.
        apiResponde(200, array('fotos' => array(array(
            'id' => 7, 'acao' => 'enviar', 'tipo' => 'unidade', 'unidade_id' => 12,
            'foto' => array('nome' => 'sala-abc.jpg', 'sha256' => hash('sha256', 'JPG')),
            'original' => array('nome' => 'original-sala-abc.png', 'sha256' => hash('sha256', 'PNG')),
        ))), 'no-store');
        apiArquivo('JPG');
        apiArquivo('PNG');
        apiResponde(200, array('situacao' => 'entregue'), 'no-store');
        UnobaseWp\Fotos::sincronizar();
        igual(1, count($GLOBALS['wp_teste']['anexos']), 'anexos');

        // Excluída no Unobase: apaga o anexo e a original; anexo que não veio do Unobase nunca é apagado.
        $GLOBALS['wp_teste']['anexos'][555] = array('arquivo' => $uploads . '/do-site.jpg');
        apiResponde(200, array('fotos' => array(
            array('id' => 9, 'acao' => 'apagar', 'url' => 'x', 'ref' => '100'),
            array('id' => 10, 'acao' => 'apagar', 'url' => 'x', 'ref' => '555'),
        )), 'no-store');
        apiResponde(200, array('situacao' => 'entregue'), 'no-store');
        apiResponde(200, array('situacao' => 'entregue'), 'no-store');
        UnobaseWp\Fotos::sincronizar();
        confere(!isset($GLOBALS['wp_teste']['anexos'][100]), 'não apagou o anexo');
        confere(isset($GLOBALS['wp_teste']['anexos'][555]), 'apagou um anexo do site');
        igual(array(), glob($uploads . '/unobase-originais/unidades/12/original-*'), 'original');
    } finally {
        apagarUploads($uploads);
    }
});

teste('fotos na hora: a visita recebe o aviso do Unobase e a sincronização no fim da chamada guarda o resultado na tela', function () {
    $uploads = fotosLigadas();
    try {
        $GLOBALS['wp_teste']['http'][] = array('response' => array('code' => 200),
            'headers' => array('Cache-Control' => 'private, max-age=60', 'X-Unobase-Fotos-Pendentes' => '1'), 'body' => json_encode(array('id' => 12, 'imagens' => array())));
        igual(200, Rest::atender(new WP_REST_Request(array('r' => 'unidade', 'id' => '12')))->get_status());
        $agendadas = new ReflectionProperty(Unobase\Conector\Unobase::class, 'fotosAgendadas');
        if (PHP_VERSION_ID < 80100) {
            $agendadas->setAccessible(true);
        }
        confere($agendadas->getValue(), 'a visita não agendou a sincronização');

        apiResponde(200, array('fotos' => array(array(
            'id' => 7, 'acao' => 'enviar', 'tipo' => 'unidade', 'unidade_id' => 12,
            'foto' => array('nome' => 'sala.jpg', 'sha256' => hash('sha256', 'JPG')),
            'original' => array('nome' => 'original-sala.png', 'sha256' => hash('sha256', 'PNG')),
        ))), 'no-store');
        apiArquivo('JPG');
        apiArquivo('PNG');
        apiResponde(200, array('situacao' => 'entregue'), 'no-store');
        $r = Unobase\Conector\Unobase::sincronizarFotosAgora();
        igual(1, $r['baixadas']);
        $ultima = UnobaseWp\Fotos::ultima();
        confere($ultima && $ultima['ok'] && strpos($ultima['resumo'], '1 baixada') === 0, 'resultado na tela: ' . json_encode($ultima));
    } finally {
        apagarUploads($uploads);
    }
});

teste('fotos: o WP-Cron agenda a cada 5 minutos só com a opção ligada', function () {
    reiniciar();
    UnobaseWp\Fotos::agendar();
    igual(array(), $GLOBALS['wp_teste']['agenda']);
    Opcoes::salvar(array('fotos' => true));
    UnobaseWp\Fotos::agendar();
    igual('unobase_5min', $GLOBALS['wp_teste']['agenda']['unobase_sincronizar_fotos']['intervalo']);
    igual(300, UnobaseWp\Fotos::intervalos(array())['unobase_5min']['interval']);
    Opcoes::salvar(array('fotos' => false));
    UnobaseWp\Fotos::agendar();
    igual(array(), $GLOBALS['wp_teste']['agenda']);
    igual(false, UnobaseWp\Fotos::sincronizar()['ok'], 'desligada não chama a API');
    igual(array(), $GLOBALS['wp_teste']['chamadas']);
});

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
echo "\n" . count($testes) . " testes, {$falhas} falha(s) — PHP " . PHP_VERSION . "\n";
exit($falhas ? 1 : 0);
