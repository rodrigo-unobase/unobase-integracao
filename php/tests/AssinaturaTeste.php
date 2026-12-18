<?php

use Unobase\Conector\Assinatura;
use Unobase\Conector\Chave;

teste('assinatura igual à do Unobase (vetor calculado pela API)', function () {
    // App\Core\Api\Classes\AssinaturaApi::assinar(...) com os mesmos dados, no Unobase.
    igual('476145839901cf09c7d5180eecb2eb6a34990f1cf1dbb7018479c07e3bd9eefa', Assinatura::assinar(
        str_repeat('Ab1', 13) . 'X', 'GET', '/api/v1/disponibilidade', 'saida=2027-01-10&entrada=2027-01-08&referencia=012-A%200210', 1797000000, 'nonce-de-teste-0123456789'
    ));
});

teste('consulta canônica: ordena e codifica em RFC 3986', function () {
    igual('entrada=2027-01-08&referencia=012-A%200210&saida=2027-01-10', Assinatura::consultaCanonica('saida=2027-01-10&entrada=2027-01-08&referencia=012-A%200210'));
    igual('a=1&a=2&b=x%20y', Assinatura::consultaCanonica('b=x+y&a=2&a=1'));
    igual('', Assinatura::consultaCanonica(''));
});

teste('cabeçalhos: só o ID da chave, nunca o segredo', function () {
    $cabecalhos = Assinatura::cabecalhos(CHAVE_TESTE, '/api/v1/regras', '');
    igual('unb_live_abcd1234', $cabecalhos['X-Unobase-Chave']);
    confere(preg_match('/^[a-f0-9]{32}$/', $cabecalhos['X-Unobase-Nonce']) === 1, 'nonce de 32 hex');
    confere(strpos(json_encode($cabecalhos), 'Ab1Ab1') === false, 'o segredo vazou');
});

teste('chave mal formada: erro claro', function () {
    falha(function () {
        Chave::separar('unb_live_abcd1234');
    }, 'chave_mal_formada');
    igual('unb_live_abcd1234', Chave::id(CHAVE_TESTE));
});
