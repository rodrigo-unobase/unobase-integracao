<?php

namespace UnobaseWp;

use Unobase\Conector\Cache;

defined('ABSPATH') || exit;

/** Cache do conector em transients (usa o cache de objetos do site, se houver: Redis, Memcached). */
final class CacheTransient implements Cache
{
    public function ler(string $chave)
    {
        $dados = get_transient($this->nome($chave));

        return is_array($dados) ? $dados : null;
    }

    public function gravar(string $chave, array $entrada, int $segundos): void
    {
        set_transient($this->nome($chave), $entrada, max(1, $segundos));
    }

    private function nome(string $chave): string
    {
        return 'unobase_' . Opcoes::versaoCache() . '_' . md5($chave);
    }
}
