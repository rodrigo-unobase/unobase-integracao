<?php

namespace Unobase\Conector;

/**
 * Transporte que também envia (POST). Separado de Transporte para não obrigar quem já implementou Transporte na 1.0 a
 * mudar: só a sincronização de fotos precisa de POST (confirmar ao Unobase onde a foto ficou).
 */
interface TransporteEnvio
{
    /**
     * @param  array<string, string>  $cabecalhos
     * @return array{status: int, cabecalhos: array<string, string>, corpo: string} status 0 = sem resposta
     */
    public function post(string $url, array $cabecalhos, string $corpo, int $tempoLimite): array;
}
