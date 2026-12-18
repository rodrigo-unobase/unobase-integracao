<?php

namespace Unobase\Conector;

/** Cache só durante a requisição (testar conexão e testes). */
final class CacheMemoria implements Cache
{
    /** @var array */
    private $itens = array();

    public function ler(string $chave)
    {
        return isset($this->itens[$chave]) ? $this->itens[$chave] : null;
    }

    public function gravar(string $chave, array $entrada, int $segundos): void
    {
        $this->itens[$chave] = $entrada;
    }
}
