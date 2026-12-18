<?php

namespace Unobase\Conector;

/** Quem faz a chamada HTTP (curl no uso real; um falso nos testes). */
interface Transporte
{
    /**
     * @param  array<string, string>  $cabecalhos
     * @return array{status: int, cabecalhos: array<string, string>, corpo: string} status 0 = sem resposta
     */
    public function get(string $url, array $cabecalhos, int $tempoLimite): array;
}
