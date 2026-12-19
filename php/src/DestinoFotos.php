<?php

namespace Unobase\Conector;

/**
 * Onde o site guarda as fotos que baixa do Unobase. O conector traz DestinoPasta (uma pasta pública do site); o
 * plugin do WordPress usa a Biblioteca de mídia. Para outro lugar (S3, CDN...), implemente esta interface.
 */
interface DestinoFotos
{
    /**
     * Guarda a foto (com a marca d'água, a que aparece no site) e a original (sem marca: nunca pública).
     * Guardar de novo a mesma foto ($foto['id']) substitui a anterior.
     *
     * @param  array  $foto  item "enviar" de GET /fotos/pendentes (id, tipo, unidade_id ou empreendimento_id, foto, original...)
     * @return array{url: string, ref: string} url pública da foto; ref = como achar a foto depois para apagar
     *
     * @throws ErroUnobase
     */
    public function guardar(array $foto, string $conteudo, string $original): array;

    /** Apaga a foto e a original guardadas com esta ref. Ref desconhecida ou já apagada não é erro. */
    public function apagar(string $ref): void;
}
