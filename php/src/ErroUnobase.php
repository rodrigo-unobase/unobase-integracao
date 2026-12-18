<?php

namespace Unobase\Conector;

use RuntimeException;

/** Erro de uma chamada ao Unobase: o código da API (ex.: ip_nao_autorizado) ou um do conector (ex.: sem_conexao). */
class ErroUnobase extends RuntimeException
{
    /** @var string */
    private $codigo;

    /** @var int */
    private $status;

    /** @var array */
    private $dados;

    public function __construct(string $codigo, string $mensagem, int $status, array $dados = array())
    {
        parent::__construct($mensagem, $status);
        $this->codigo = $codigo;
        $this->status = $status;
        $this->dados = $dados;
    }

    public function codigo(): string
    {
        return $this->codigo;
    }

    public function status(): int
    {
        return $this->status;
    }

    /** O objeto "erro" que a API devolveu (codigo, mensagem, request_id, campos, ip...). */
    public function dados(): array
    {
        return $this->dados;
    }
}
