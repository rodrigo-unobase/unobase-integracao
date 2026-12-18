<?php

namespace Unobase\Conector;

/** Onde o conector guarda as respostas (arquivos no PHP; transients no WordPress). */
interface Cache
{
    /** @return array|null {corpo, etag, expira, guardado} */
    public function ler(string $chave);

    public function gravar(string $chave, array $entrada, int $segundos): void;
}
