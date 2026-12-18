<?php

namespace Unobase\Conector;

/** A chave de API: unb_live_<prefixo 8>_<segredo 40>. O ID (unb_live_<prefixo>) vai nas chamadas; o segredo, nunca. */
final class Chave
{
    const FORMATO = '/^(unb_live_[a-z0-9]{8})_([A-Za-z0-9]{40})$/';

    public static function valida(string $chave): bool
    {
        return (bool) preg_match(self::FORMATO, trim($chave));
    }

    /** @return array{id: string, segredo: string} */
    public static function separar(string $chave): array
    {
        if (!preg_match(self::FORMATO, trim($chave), $m)) {
            throw new ErroUnobase('chave_mal_formada', 'A chave do Unobase não está no formato unb_live_xxxxxxxx_... Copie a chave inteira, como apareceu no Unobase.', 0);
        }

        return array('id' => $m[1], 'segredo' => $m[2]);
    }

    /** Só o ID, para mostrar em telas e registros (nunca o segredo). */
    public static function id(string $chave): string
    {
        return preg_match('/^(unb_live_[a-z0-9]{8})/', trim($chave), $m) ? $m[1] : '(chave inválida)';
    }
}
