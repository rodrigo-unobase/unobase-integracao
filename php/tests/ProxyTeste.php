<?php

use Unobase\Conector\CacheMemoria;
use Unobase\Conector\Cliente;
use Unobase\Conector\Estado;
use Unobase\Conector\Proxy;
use Unobase\Conector\Rotas;
use Unobase\Conector\Unobase;

function proxyFalso(TransporteFalso $t, ?string $pasta = null): Proxy
{
    return new Proxy(new Cliente('https://imob.exemplo.com.br', CHAVE_TESTE, new CacheMemoria(), $t), $pasta ?: __DIR__ . '/arquivos', false);
}

teste('rotas: só as conhecidas, com os parâmetros no formato; o resto cai fora', function () {
    igual(null, Rotas::resolver('reservas', array()));
    igual(array('/unidades/12/preco', array('entrada' => '2027-01-08', 'saida' => '2027-01-10')),
        Rotas::resolver('preco', array('id' => '12', 'entrada' => '2027-01-08', 'saida' => '2027-01-10', 'chave' => 'x', 'r' => 'preco')));
    $e = falha(function () {
        Rotas::resolver('disponibilidade', array('entrada' => '08/01/2027', 'adultos' => '-1'));
    }, 'dados_invalidos');
    igual(array('entrada', 'adultos'), array_keys($e->dados()['campos']));
    falha(function () {
        Rotas::resolver('unidade', array());
    }, 'dados_invalidos');
    falha(function () {
        Rotas::resolver('unidade', array('id' => '1 OR 1=1'));
    }, 'dados_invalidos');
});

teste('proxy: repassa os dados, sem a chave, com prazo curto no navegador', function () {
    $t = (new TransporteFalso())->responder(200, array('unidades' => array()), array('Cache-Control' => 'max-age=300'));
    list($status, $cabecalhos, $corpo) = proxyFalso($t)->atender(array('r' => 'unidades', 'quartos' => '2'), 'GET');
    igual(200, $status);
    igual('{"unidades":[]}', $corpo);
    igual('private, max-age=30', $cabecalhos['Cache-Control']);
    igual('https://imob.exemplo.com.br/api/v1/unidades?quartos=2', $t->chamadas[0]['url']);
    confere(strpos(json_encode(array($cabecalhos, $corpo)), 'Ab1Ab1') === false, 'o segredo vazou');
});

teste('proxy: problema de chave ou plano vira "indisponível" para o visitante', function () {
    foreach (array(401 => 'chave_invalida', 402 => 'sem_creditos', 403 => 'ip_nao_autorizado') as $s => $codigo) {
        $t = (new TransporteFalso())->responder($s, array('erro' => array('codigo' => $codigo, 'mensagem' => 'detalhe interno', 'ip' => '10.1.1.1')));
        $log = ini_get('error_log');
        ini_set('error_log', '/dev/null');
        list($status, , $corpo) = proxyFalso($t)->atender(array('r' => 'regras'), 'GET');
        ini_set('error_log', $log === false ? '' : $log);
        igual(503, $status);
        igual('indisponivel', json_decode($corpo, true)['erro']['codigo']);
        confere(strpos($corpo, '10.1.1.1') === false && strpos($corpo, 'detalhe interno') === false, 'detalhe vazou para o visitante');
    }
});

teste('proxy: erro de datas passa para o visitante, com a mensagem de cada campo', function () {
    $t = (new TransporteFalso())->responder(422, array('erro' => array('codigo' => 'dados_invalidos', 'mensagem' => 'Parâmetros inválidos.', 'campos' => array('entrada' => array('A entrada deve ser a partir de hoje.')))));
    list($status, , $corpo) = proxyFalso($t)->atender(array('r' => 'disponibilidade', 'entrada' => '2020-01-01', 'saida' => '2020-01-03'), 'GET');
    igual(422, $status);
    igual('A entrada deve ser a partir de hoje.', json_decode($corpo, true)['erro']['campos']['entrada'][0]);
});

teste('proxy: parâmetro fora do formato nem chega à API; rota desconhecida = 404; só GET', function () {
    $t = new TransporteFalso();
    igual(422, proxyFalso($t)->atender(array('r' => 'preco', 'id' => 'abc'), 'GET')[0]);
    igual(404, proxyFalso($t)->atender(array('r' => 'chaves'), 'GET')[0]);
    igual(405, proxyFalso($t)->atender(array('r' => 'unidades'), 'POST')[0]);
    igual(0, count($t->chamadas));
});

teste('proxy: arquivos só da lista (sem ../)', function () {
    $pasta = sys_get_temp_dir() . '/unobase-teste-' . getmypid();
    @mkdir($pasta);
    file_put_contents($pasta . '/unobase.js', 'console.log(1)');
    $p = proxyFalso(new TransporteFalso(), $pasta);
    list($status, $cabecalhos, $corpo) = $p->atender(array('r' => 'arquivo', 'nome' => 'unobase.js'), 'GET');
    igual(200, $status);
    igual('application/javascript; charset=utf-8', $cabecalhos['Content-Type']);
    igual(404, $p->atender(array('r' => 'arquivo', 'nome' => '../tests/run.php'), 'GET')[0]);
    igual(404, $p->atender(array('r' => 'arquivo', 'nome' => 'unobase-bootstrap5.css'), 'GET')[0]);
    unlink($pasta . '/unobase.js');
    rmdir($pasta);
});

teste('estado: só POST do próprio site, só campos conhecidos', function () {
    $p = proxyFalso(new TransporteFalso());
    $corpo = json_encode(array('entrada' => '2027-01-08', 'saida' => '2027-01-10', 'adultos' => '3', 'chave' => 'x', 'quartos' => 'muitos'));
    list($status, , $resposta) = $p->atender(array('r' => 'estado'), 'POST', $corpo, 'https://site.com.br', 'site.com.br');
    igual(200, $status);
    igual(array('entrada' => '2027-01-08', 'saida' => '2027-01-10', 'adultos' => '3'), json_decode($resposta, true)['estado']);
    igual(403, $p->atender(array('r' => 'estado'), 'POST', $corpo, 'https://outro.com', 'site.com.br')[0]);
    igual(405, $p->atender(array('r' => 'estado'), 'GET')[0]);
});

teste('estado: endereço vale mais que a sessão; saída antes da entrada cai', function () {
    $_SESSION = array(Estado::SESSAO => array('entrada' => '2027-02-01', 'saida' => '2027-02-03', 'adultos' => '4'));
    $estado = Estado::limpar(array('entrada' => '2027-01-08') + Estado::limpar($_SESSION[Estado::SESSAO]));
    igual('2027-01-08', $estado['entrada']);
    igual('4', $estado['adultos']);
    igual(array('entrada' => '2027-01-10'), Estado::limpar(array('entrada' => '2027-01-10', 'saida' => '2027-01-08')));
    $nomes = Unobase::PARAMETROS;
    igual(array('entrada' => '2027-03-05'), Estado::atual(array('de' => '2027-03-05', 'ate' => 'ontem'), $nomes, false));
});

teste('cabeçalho: tags do tema e configuração sem quebrar o HTML', function () {
    Unobase::configurar(array('endereco' => 'https://imob.exemplo.com.br', 'chave' => CHAVE_TESTE, 'tema' => 'bootstrap5', 'sessao' => false,
        'links' => array('reservar' => 'https://wa.me/5564999999999?text=</script><script>alert(1)</script>')));
    $html = Unobase::cabecalho();
    confere(strpos($html, 'href="/unobase.php?r=arquivo&amp;nome=unobase-bootstrap5.css&amp;v=') !== false, 'CSS do tema');
    confere(strpos($html, 'src="/unobase.php?r=arquivo&amp;nome=unobase.js&amp;v=') !== false, 'script');
    igual(2, substr_count($html, '</script>'), 'só os 2 scripts do conector');
    confere(strpos($html, '<script>alert') === false, 'o link injetou HTML');
    confere(strpos($html, 'Ab1Ab1') === false && strpos($html, 'unb_live') === false, 'a chave vazou no HTML');
    igual(2, substr_count(Unobase::cabecalho(array('nonce' => 'abc"x')), '<script nonce="abc&quot;x"'), 'nonce nas duas tags');
});
