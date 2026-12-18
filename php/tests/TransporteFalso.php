<?php

/** Transporte que devolve respostas preparadas e guarda as chamadas feitas. */
final class TransporteFalso implements Unobase\Conector\Transporte
{
    /** @var array */
    public $respostas = array();

    /** @var array */
    public $chamadas = array();

    public function responder(int $status, array $corpo = array(), array $cabecalhos = array()): self
    {
        $this->respostas[] = array('status' => $status, 'cabecalhos' => array_change_key_case($cabecalhos), 'corpo' => $status === 304 ? '' : json_encode($corpo));

        return $this;
    }

    public function get(string $url, array $cabecalhos, int $tempoLimite): array
    {
        $this->chamadas[] = array('url' => $url, 'cabecalhos' => $cabecalhos);
        if (!$this->respostas) {
            throw new Exception('chamada inesperada: ' . $url);
        }

        return array_shift($this->respostas);
    }
}

const CHAVE_TESTE = 'unb_live_abcd1234_Ab1Ab1Ab1Ab1Ab1Ab1Ab1Ab1Ab1Ab1Ab1Ab1Ab1X';
