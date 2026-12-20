<?php

use Unobase\Conector\CacheMemoria;
use Unobase\Conector\Cliente;

function clienteFalso(TransporteFalso $t, ?CacheMemoria $cache = null): Cliente
{
    return new Cliente('https://imob.exemplo.com.br/', CHAVE_TESTE, $cache ?: new CacheMemoria(), $t);
}

teste('chama o endereço certo, assinado, com a consulta canônica', function () {
    $t = (new TransporteFalso())->responder(200, array('ok' => 1), array('Cache-Control' => 'private, max-age=300'));
    clienteFalso($t)->get('disponibilidade', array('saida' => '2027-01-10', 'entrada' => '2027-01-08'));
    igual('https://imob.exemplo.com.br/api/v1/disponibilidade?entrada=2027-01-08&saida=2027-01-10', $t->chamadas[0]['url']);
    igual('unb_live_abcd1234', $t->chamadas[0]['cabecalhos']['X-Unobase-Chave']);
});

teste('cache: obedece o prazo que a API manda', function () {
    $t = (new TransporteFalso())->responder(200, array('n' => 1), array('Cache-Control' => 'private, max-age=300'));
    $c = clienteFalso($t);
    igual(array('n' => 1), $c->get('/regras'));
    igual(array('n' => 1), $c->get('/regras'));
    igual(1, count($t->chamadas), 'chamadas à API');
    igual('cache', $c->origem());
});

teste('cache: sem max-age ou com no-store não guarda', function () {
    $t = (new TransporteFalso())->responder(200, array('n' => 1), array('Cache-Control' => 'no-store'))->responder(200, array('n' => 2));
    $c = clienteFalso($t);
    $c->get('/conexao');
    igual(array('n' => 2), $c->get('/conexao'));
    igual(2, count($t->chamadas));
});

teste('cache vencido: pergunta com If-None-Match e, no 304, renova sem baixar de novo', function () {
    $cache = new CacheMemoria();
    $t = (new TransporteFalso())->responder(200, array('n' => 1), array('Cache-Control' => 'max-age=1', 'ETag' => '"abc"'))
        ->responder(304, array(), array('Cache-Control' => 'max-age=300'));
    $c = clienteFalso($t, $cache);
    $c->get('/unidades');
    $prop = (new ReflectionClass($cache))->getProperty('itens');
    if (PHP_VERSION_ID < 80100) {
        $prop->setAccessible(true);
    }
    $itens = $prop->getValue($cache);
    foreach ($itens as $k => $v) {
        $itens[$k]['expira'] = time() - 1;
    }
    $prop->setValue($cache, $itens);

    igual(array('n' => 1), $c->get('/unidades'));
    igual('"abc"', $t->chamadas[1]['cabecalhos']['If-None-Match']);
    igual('cache_validado', $c->origem());
});

teste('API fora do ar, lenta ou no limite: serve a última cópia', function () {
    foreach (array(0, 429, 500, 503) as $status) {
        $cache = new CacheMemoria();
        $t = (new TransporteFalso())->responder(200, array('n' => 1), array('Cache-Control' => 'max-age=0'));
        $c = clienteFalso($t, $cache);
        $c->get('/unidades');
        // max-age=0 não grava: grava à mão uma cópia vencida de 1 hora atrás.
        $cache->gravar('unobase:unb_live_abcd1234:0:/api/v1/unidades?', array('corpo' => '{"n":9}', 'etag' => null, 'expira' => time() - 10, 'guardado' => time() - 3600), 999);
        $t->responder($status, array('erro' => array('codigo' => 'erro_interno', 'mensagem' => 'x')));
        igual(array('n' => 9), $c->get('/unidades'), "HTTP {$status}");
        igual('copia_antiga', $c->origem());
    }
});

teste('cópia com mais de 24 horas não serve', function () {
    $cache = new CacheMemoria();
    $cache->gravar('unobase:unb_live_abcd1234:0:/api/v1/unidades?', array('corpo' => '{"n":9}', 'etag' => null, 'expira' => time() - 10, 'guardado' => time() - 90000), 999);
    $t = (new TransporteFalso())->responder(503);
    falha(function () use ($t, $cache) {
        clienteFalso($t, $cache)->get('/unidades');
    }, 'http_503');
});

teste('erro de chave, plano ou parâmetro nunca usa cópia antiga', function () {
    foreach (array(401 => 'chave_invalida', 402 => 'plano_vencido', 403 => 'ip_nao_autorizado', 422 => 'dados_invalidos') as $status => $codigo) {
        $cache = new CacheMemoria();
        $cache->gravar('unobase:unb_live_abcd1234:0:/api/v1/unidades?', array('corpo' => '{"n":9}', 'etag' => null, 'expira' => time() - 10, 'guardado' => time() - 60), 999);
        $t = (new TransporteFalso())->responder($status, array('erro' => array('codigo' => $codigo, 'mensagem' => 'm', 'request_id' => 'r')));
        $e = falha(function () use ($t, $cache) {
            clienteFalso($t, $cache)->get('/unidades');
        }, $codigo);
        igual($status, $e->status());
    }
});

teste('sem conexão e sem cópia: erro sem_conexao com o endereço', function () {
    $e = falha(function () {
        clienteFalso((new TransporteFalso())->responder(0))->get('/regras');
    }, 'sem_conexao');
    confere(strpos($e->getMessage(), 'https://imob.exemplo.com.br') !== false, 'mensagem com o endereço');
});
