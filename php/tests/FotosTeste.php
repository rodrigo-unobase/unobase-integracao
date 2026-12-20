<?php

use Unobase\Conector\Assinatura;
use Unobase\Conector\CacheMemoria;
use Unobase\Conector\Cliente;
use Unobase\Conector\DestinoPasta;
use Unobase\Conector\Fotos;

function pastaTemporaria(): string
{
    $pasta = sys_get_temp_dir() . '/unobase-teste-' . bin2hex(random_bytes(4));
    mkdir($pasta);

    return $pasta;
}

function apagarPasta(string $pasta): void
{
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pasta, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($pasta);
}

function fotoPendente(int $id, string $foto, string $original): array
{
    return array(
        'id' => $id, 'acao' => 'enviar', 'tipo' => 'unidade', 'unidade_id' => 12, 'referencia' => 'A-101',
        'foto' => array('nome' => 'sala-abc123.jpg', 'bytes' => strlen($foto), 'sha256' => hash('sha256', $foto)),
        'original' => array('nome' => 'original-sala-abc123.png', 'bytes' => strlen($original), 'sha256' => hash('sha256', $original)),
    );
}

/** @return array{0: Fotos, 1: TransporteFalso, 2: string pasta pública, 3: string pasta das originais} */
function sincronizadorFalso(): array
{
    $raiz = pastaTemporaria();
    $t = new TransporteFalso();
    $cliente = new Cliente('https://imob.exemplo.com.br', CHAVE_TESTE, new CacheMemoria(), $t);
    $fotos = new Fotos($cliente, new DestinoPasta($raiz . '/public/fotos', 'https://www.site.com.br/fotos', $raiz . '/privado'));

    return array($fotos, $t, $raiz, $raiz . '/privado');
}

teste('POST assinado: o corpo entra na assinatura', function () {
    $t = (new TransporteFalso())->responder(200, array('ok' => true));
    (new Cliente('https://imob.exemplo.com.br', CHAVE_TESTE, new CacheMemoria(), $t))->post('/fotos/7/confirmar', array('url' => 'https://s/x.jpg'));
    $c = $t->chamadas[0];
    igual('POST', $c['metodo']);
    igual('https://imob.exemplo.com.br/api/v1/fotos/7/confirmar', $c['url']);
    igual('{"url":"https://s/x.jpg"}', $c['corpo']);
    $h = $c['cabecalhos'];
    $segredo = substr(CHAVE_TESTE, strlen('unb_live_abcd1234_'));
    igual(Assinatura::assinar($segredo, 'POST', '/api/v1/fotos/7/confirmar', '', (int) $h['X-Unobase-Tempo'], $h['X-Unobase-Nonce'], $c['corpo']), $h['X-Unobase-Assinatura']);
    igual('application/json', $h['Content-Type']);
});

teste('fotos: baixa, confere, guarda a original fora da pasta pública e confirma a URL', function () {
    list($fotos, $t, $raiz, $privado) = sincronizadorFalso();
    try {
        $foto = 'JPEG-com-marca';
        $original = 'PNG-original';
        $t->responder(200, array('fotos' => array(fotoPendente(7, $foto, $original))), array('Cache-Control' => 'no-store'))
            ->responderCru(200, $foto)->responderCru(200, $original)
            ->responder(200, array('id' => 7, 'situacao' => 'entregue'));
        $r = $fotos->sincronizar();
        igual(1, $r['baixadas']);
        igual(array(), $r['falhas']);
        igual($foto, file_get_contents($raiz . '/public/fotos/unidades/12/7-sala-abc123.jpg'));
        igual($original, file_get_contents($privado . '/unidades/12/original-7-sala-abc123.png'));
        confere(is_file($privado . '/.htaccess'), 'protege a pasta das originais');
        confere(strpos($t->chamadas[2]['url'], 'versao=original') !== false, 'baixa a original');
        igual(array('url' => 'https://www.site.com.br/fotos/unidades/12/7-sala-abc123.jpg', 'ref' => 'unidades/12/7-sala-abc123.jpg'), json_decode($t->chamadas[3]['corpo'], true));
    } finally {
        apagarPasta($raiz);
    }
});

teste('fotos: arquivo incompleto não é confirmado (baixa de novo depois)', function () {
    list($fotos, $t, $raiz) = sincronizadorFalso();
    try {
        $t->responder(200, array('fotos' => array(fotoPendente(7, 'certo', 'orig'))))->responderCru(200, 'cer');
        $r = $fotos->sincronizar();
        igual(0, $r['baixadas']);
        igual('foto_corrompida', $r['falhas'][0]['codigo']);
        igual(2, count($t->chamadas), 'sem confirmar');
        confere(!is_dir($raiz . '/public/fotos/unidades'), 'nada gravado');
    } finally {
        apagarPasta($raiz);
    }
});

teste('fotos: cancelada no Unobase depois de baixar = apaga a cópia do site', function () {
    list($fotos, $t, $raiz, $privado) = sincronizadorFalso();
    try {
        $t->responder(200, array('fotos' => array(fotoPendente(7, 'f', 'o'))))->responderCru(200, 'f')->responderCru(200, 'o')
            ->responder(404, array('erro' => array('codigo' => 'foto_nao_encontrada', 'mensagem' => 'cancelada')));
        $r = $fotos->sincronizar();
        igual(1, $r['canceladas']);
        igual(array(), $r['falhas']);
        confere(!is_file($raiz . '/public/fotos/unidades/12/7-sala-abc123.jpg'), 'apagou a foto');
        igual(array(), glob($privado . '/unidades/12/original-*'), 'apagou a original');
    } finally {
        apagarPasta($raiz);
    }
});

teste('fotos: "apagar" apaga a foto e a original e confirma; ref estranha nunca apaga fora da pasta', function () {
    list($fotos, $t, $raiz, $privado) = sincronizadorFalso();
    try {
        mkdir($raiz . '/public/fotos/unidades/12', 0755, true);
        mkdir($privado . '/unidades/12', 0755, true);
        file_put_contents($raiz . '/public/fotos/unidades/12/7-sala.jpg', 'x');
        file_put_contents($privado . '/unidades/12/original-7-sala.png', 'x');
        file_put_contents($raiz . '/segredo.txt', 'x');
        $t->responder(200, array('fotos' => array(
            array('id' => 9, 'acao' => 'apagar', 'url' => 'https://www.site.com.br/fotos/unidades/12/7-sala.jpg', 'ref' => 'unidades/12/7-sala.jpg'),
            array('id' => 10, 'acao' => 'apagar', 'url' => null, 'ref' => '../../segredo.txt'),
        )))->responder(200, array('situacao' => 'entregue'))->responder(200, array('situacao' => 'entregue'));
        $r = $fotos->sincronizar();
        igual(2, $r['apagadas']);
        confere(!is_file($raiz . '/public/fotos/unidades/12/7-sala.jpg'), 'apagou a foto');
        confere(!is_file($privado . '/unidades/12/original-7-sala.png'), 'apagou a original');
        confere(is_file($raiz . '/segredo.txt'), 'não saiu da pasta');
        igual('{}', $t->chamadas[1]['corpo']);
    } finally {
        apagarPasta($raiz);
    }
});

teste('fotos: sem conexão ou chave sem permissão para na primeira e avisa', function () {
    list($fotos, $t, $raiz) = sincronizadorFalso();
    try {
        $t->responder(200, array('fotos' => array(fotoPendente(7, 'f', 'o'), fotoPendente(8, 'f', 'o'))))
            ->responder(403, array('erro' => array('codigo' => 'escopo_negado', 'mensagem' => 'sem permissão')));
        $r = $fotos->sincronizar();
        igual(1, count($r['falhas']));
        igual(2, count($t->chamadas), 'não tentou a segunda');
        falha(function () {
            list($f, $t2, $raiz2) = sincronizadorFalso();
            try {
                $t2->responder(403, array('erro' => array('codigo' => 'escopo_negado', 'mensagem' => 'x')));
                $f->sincronizar();
            } finally {
                apagarPasta($raiz2);
            }
        }, 'escopo_negado');
    } finally {
        apagarPasta($raiz);
    }
});

teste('aviso do Unobase: resposta com fotos pendentes chama a sincronização uma vez (também no 304)', function () {
    $t = (new TransporteFalso())
        ->responder(200, array('n' => 1), array('Cache-Control' => 'max-age=0', 'ETag' => '"a"', 'X-Unobase-Fotos-Pendentes' => '0'))
        ->responder(200, array('n' => 1), array('Cache-Control' => 'max-age=1', 'ETag' => '"a"', 'X-Unobase-Fotos-Pendentes' => '2'))
        ->responder(200, array('n' => 1), array('X-Unobase-Fotos-Pendentes' => '2'));
    $c = new Cliente('https://imob.exemplo.com.br', CHAVE_TESTE, new CacheMemoria(), $t);
    $avisos = array();
    $c->aoAvisarFotos(function ($n) use (&$avisos) {
        $avisos[] = $n;
    });
    $c->get('/unidades/1');
    igual(array(), $avisos, 'sem fotos pendentes');
    $c->get('/unidades/2');
    $c->get('/unidades/3');
    igual(array(2), $avisos, 'uma vez por requisição');
});

teste('renovarCache: depois de sincronizar, a cópia guardada deixa de valer e a unidade vem de novo', function () {
    $t = (new TransporteFalso())
        ->responder(200, array('imagens' => array()), array('Cache-Control' => 'max-age=3600'))
        ->responder(200, array('imagens' => array('https://site/1.jpg')), array('Cache-Control' => 'max-age=3600'));
    $c = new Cliente('https://imob.exemplo.com.br', CHAVE_TESTE, new CacheMemoria(), $t);
    $c->get('/unidades/1');
    igual(array(), $c->get('/unidades/1')['imagens'], 'do cache');
    $c->renovarCache();
    igual(array('https://site/1.jpg'), $c->get('/unidades/1')['imagens'], 'depois de renovar');
    igual(2, count($t->chamadas));
});

teste('na hora: o aviso agenda a sincronização; ela baixa, renova o cache, registra e respeita o intervalo mínimo', function () {
    $raiz = pastaTemporaria();
    try {
        $t = new TransporteFalso();
        $registros = array();
        Unobase\Conector\Unobase::configurar(array(
            'endereco' => 'https://imob.exemplo.com.br', 'chave' => CHAVE_TESTE, 'cache' => new CacheMemoria(), 'transporte' => $t,
            'fotos_pasta' => $raiz . '/public/fotos', 'fotos_url' => 'https://www.site.com.br/fotos', 'fotos_originais' => $raiz . '/privado',
            'fotos_registro' => function ($r) use (&$registros) {
                $registros[] = $r;
            },
        ));
        $t->responder(200, array('id' => 1, 'imagens' => array()), array('Cache-Control' => 'max-age=3600', 'X-Unobase-Fotos-Pendentes' => '1'));
        Unobase\Conector\Unobase::api()->get('/unidades/1');
        $agendadas = new ReflectionProperty(Unobase\Conector\Unobase::class, 'fotosAgendadas');
        if (PHP_VERSION_ID < 80100) {
            $agendadas->setAccessible(true);
        }
        confere($agendadas->getValue(), 'não agendou');

        $t->responder(200, array('fotos' => array(fotoPendente(7, 'f', 'o'))))->responderCru(200, 'f')->responderCru(200, 'o')
            ->responder(200, array('situacao' => 'entregue'))
            ->responder(200, array('id' => 1, 'imagens' => array('https://www.site.com.br/fotos/unidades/12/7-sala-abc123.jpg')), array('Cache-Control' => 'max-age=3600'));
        $r = Unobase\Conector\Unobase::sincronizarFotosAgora();
        igual(1, $r['baixadas']);
        igual(1, count($registros), 'registro');
        igual(null, Unobase\Conector\Unobase::sincronizarFotosAgora(), 'intervalo mínimo');
        igual(array('https://www.site.com.br/fotos/unidades/12/7-sala-abc123.jpg'), Unobase\Conector\Unobase::api()->get('/unidades/1')['imagens'], 'cache renovado');
    } finally {
        apagarPasta($raiz);
        Unobase\Conector\Unobase::configurar(array());
    }
});

teste('versão das galerias: capa ou ordem mudou no Unobase = as cópias guardadas deixam de valer', function () {
    $t = (new TransporteFalso())
        ->responder(200, array('imagem' => 'a.jpg'), array('Cache-Control' => 'max-age=3600', 'X-Unobase-Fotos-Versao' => 'v1'))
        ->responder(200, array('livres' => 1), array('Cache-Control' => 'max-age=300', 'X-Unobase-Fotos-Versao' => 'v1'))
        ->responder(200, array('livres' => 1), array('Cache-Control' => 'max-age=300', 'X-Unobase-Fotos-Versao' => 'v2'))
        ->responder(200, array('imagem' => 'b.jpg'), array('Cache-Control' => 'max-age=3600', 'X-Unobase-Fotos-Versao' => 'v2'));
    $cache = new CacheMemoria();
    $c = new Cliente('https://imob.exemplo.com.br', CHAVE_TESTE, $cache, $t);
    igual('a.jpg', $c->get('/unidades/1')['imagem']);
    $c->get('/disponibilidade', array('x' => 1));
    igual('a.jpg', $c->get('/unidades/1')['imagem'], 'mesma versão: do cache');
    $c2 = new Cliente('https://imob.exemplo.com.br', CHAVE_TESTE, $cache, $t); // outra visita
    $c2->get('/disponibilidade', array('x' => 2)); // a resposta traz a versão nova
    igual(1, $c2->get('/disponibilidade', array('x' => 2))['livres'], 'a resposta que trouxe a versão continua guardada');
    igual('b.jpg', $c2->get('/unidades/1')['imagem'], 'capa nova');
    igual(4, count($t->chamadas));
});

teste('versão das galerias: cópias de antes da 1ª versão anotada (site atualizando o conector) também deixam de valer', function () {
    $t = (new TransporteFalso())
        ->responder(200, array('imagem' => 'a.jpg'), array('Cache-Control' => 'max-age=3600'))
        ->responder(200, array('livres' => 1), array('Cache-Control' => 'max-age=300', 'X-Unobase-Fotos-Versao' => 'v1'))
        ->responder(200, array('imagem' => 'b.jpg'), array('Cache-Control' => 'max-age=3600', 'X-Unobase-Fotos-Versao' => 'v1'));
    $cache = new CacheMemoria();
    $c = new Cliente('https://imob.exemplo.com.br', CHAVE_TESTE, $cache, $t);
    igual('a.jpg', $c->get('/unidades/1')['imagem']); // Unobase ainda sem o cabeçalho
    $c->get('/disponibilidade');
    igual('b.jpg', $c->get('/unidades/1')['imagem'], 'capa nova sem esperar o prazo de 1 h');
    igual(3, count($t->chamadas));
});

teste('aviso do Unobase: renova o cache e sincroniza sem esperar o intervalo mínimo', function () {
    $raiz = pastaTemporaria();
    try {
        $t = new TransporteFalso();
        Unobase\Conector\Unobase::configurar(array(
            'endereco' => 'https://imob.exemplo.com.br', 'chave' => CHAVE_TESTE, 'cache' => new CacheMemoria(), 'transporte' => $t,
            'fotos_pasta' => $raiz . '/public/fotos', 'fotos_url' => 'https://www.site.com.br/fotos', 'fotos_originais' => $raiz . '/privado',
        ));
        $t->responder(200, array('id' => 1, 'imagem' => 'capa-velha.jpg'), array('Cache-Control' => 'max-age=3600'));
        Unobase\Conector\Unobase::api()->get('/unidades/1');
        $t->responder(200, array('fotos' => array()));
        igual(0, Unobase\Conector\Unobase::sincronizarFotosAgora()['baixadas']);

        Unobase\Conector\Unobase::receberAviso('fotos'); // agenda (forçada) e renova o cache
        $t->responder(200, array('fotos' => array(fotoPendente(8, 'f', 'o'))))->responderCru(200, 'f')->responderCru(200, 'o')
            ->responder(200, array('situacao' => 'entregue'));
        igual(1, Unobase\Conector\Unobase::sincronizarFotosAgora(true)['baixadas'], 'sem esperar os 30 s');
        $t->responder(200, array('id' => 1, 'imagem' => 'capa-nova.jpg'), array('Cache-Control' => 'max-age=3600'));
        igual('capa-nova.jpg', Unobase\Conector\Unobase::api()->get('/unidades/1')['imagem'], 'cache renovado pelo aviso');
    } finally {
        apagarPasta($raiz);
        Unobase\Conector\Unobase::configurar(array());
    }
});
