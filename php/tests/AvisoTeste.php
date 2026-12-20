<?php

use Unobase\Conector\Assinatura;
use Unobase\Conector\CacheMemoria;
use Unobase\Conector\Chave;
use Unobase\Conector\Cliente;
use Unobase\Conector\Proxy;
use Unobase\Conector\Unobase;

/** Os parâmetros do aviso como o Unobase manda (AvisoSiteApi::chamar). */
function avisoAssinado(array $troca = array(), ?int $tempo = null): array
{
    $tempo = $tempo === null ? time() : $tempo;
    $nonce = bin2hex(random_bytes(16));
    $segredo = Chave::separar(CHAVE_TESTE)['segredo'];

    return $troca + array('r' => 'aviso', 'evento' => 'fotos', 'chave' => Chave::id(CHAVE_TESTE), 't' => (string) $tempo, 'n' => $nonce,
        'a' => Assinatura::assinarAviso($segredo, 'fotos', $tempo, $nonce));
}

teste('aviso: a conta é a mesma do Unobase (AvisoSiteApi::assinar)', function () {
    igual('f4d6c67f3855e3a947d14e38dc19d80d8f6fe89e6ce7d653eda06b9c4d80f861',
        Assinatura::assinarAviso('segredo', 'fotos', 1700000000, str_repeat('a', 32)));
});

teste('aviso: só o assinado com esta chave, no prazo e uma vez só', function () {
    $c = new Cliente('https://imob.exemplo.com.br', CHAVE_TESTE, new CacheMemoria(), new TransporteFalso());
    $aviso = avisoAssinado();
    igual('fotos', $c->conferirAviso($aviso));
    igual(null, $c->conferirAviso($aviso), 'repetido');
    igual(null, $c->conferirAviso(array('a' => str_repeat('0', 64)) + avisoAssinado()), 'assinatura errada');
    igual(null, $c->conferirAviso(avisoAssinado(array(), time() - 600)), 'fora do prazo');
    igual(null, $c->conferirAviso(array('chave' => 'unb_live_outra123') + avisoAssinado()), 'outra chave');
    igual(null, $c->conferirAviso(array('evento' => 'apagar_tudo') + avisoAssinado()), 'evento trocado');
    igual(null, $c->conferirAviso(array('r' => 'aviso')), 'sem nada');
});

teste('aviso: o ponto local responde na hora e repassa o evento; recusado não chama nada', function () {
    $eventos = array();
    $proxy = new Proxy(new Cliente('https://imob.exemplo.com.br', CHAVE_TESTE, new CacheMemoria(), new TransporteFalso()),
        __DIR__ . '/arquivos', false, function ($evento) use (&$eventos) {
            $eventos[] = $evento;
        });
    list($status, $cabecalhos, $corpo) = $proxy->atender(avisoAssinado(), 'GET');
    igual(200, $status);
    igual('{"ok":true}', $corpo);
    igual('no-store', $cabecalhos['Cache-Control']);
    list($status) = $proxy->atender(array('a' => 'x') + avisoAssinado(), 'GET');
    igual(401, $status);
    igual(array('fotos'), $eventos);
});

teste('aviso: o conector informa o endereço do ponto local em cada chamada', function () {
    $t = (new TransporteFalso())->responder(200, array('ok' => 1));
    $c = new Cliente('https://imob.exemplo.com.br', CHAVE_TESTE, new CacheMemoria(), $t);
    $c->informarAviso('https://site.exemplo.com.br/unobase');
    $c->get('/regras');
    igual('https://site.exemplo.com.br/unobase', $t->chamadas[0]['cabecalhos']['X-Unobase-Aviso']);
    $c->informarAviso('javascript:alert(1)');
    $t->responder(200, array('ok' => 1));
    $c->get('/regras', array('x' => 1));
    confere(!isset($t->chamadas[1]['cabecalhos']['X-Unobase-Aviso']), 'endereço inválido não vai');
});

teste('aviso: endereço do ponto local = aviso_url, rota completa ou a página atual + rota', function () {
    $servidor = $_SERVER;
    try {
        Unobase::configurar(array('endereco' => 'https://imob.exemplo.com.br', 'chave' => CHAVE_TESTE, 'rota' => '/unobase'));
        igual('', Unobase::avisoUrl(), 'no cron (CLI) não há página');
        Unobase::configurar(array('endereco' => 'https://imob.exemplo.com.br', 'chave' => CHAVE_TESTE, 'rota' => 'https://site.exemplo.com.br/wp-json/unobase/v1/dados'));
        igual('https://site.exemplo.com.br/wp-json/unobase/v1/dados', Unobase::avisoUrl());
        Unobase::configurar(array('endereco' => 'https://imob.exemplo.com.br', 'chave' => CHAVE_TESTE, 'aviso_url' => 'https://www.site.com.br/unobase.php'));
        igual('https://www.site.com.br/unobase.php', Unobase::avisoUrl());
    } finally {
        $_SERVER = $servidor;
        Unobase::configurar(array());
    }
});
