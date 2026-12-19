<?php

/** Transporte que devolve respostas preparadas e guarda as chamadas feitas. */
final class TransporteFalso implements Unobase\Conector\Transporte, Unobase\Conector\TransporteEnvio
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

    /** Resposta crua (ex.: um arquivo), sem passar por JSON. */
    public function responderCru(int $status, string $corpo, array $cabecalhos = array()): self
    {
        $this->respostas[] = array('status' => $status, 'cabecalhos' => array_change_key_case($cabecalhos), 'corpo' => $corpo);

        return $this;
    }

    public function post(string $url, array $cabecalhos, string $corpo, int $tempoLimite): array
    {
        $this->chamadas[] = array('url' => $url, 'cabecalhos' => $cabecalhos, 'metodo' => 'POST', 'corpo' => $corpo);
        if (!$this->respostas) {
            throw new Exception('chamada inesperada: POST ' . $url);
        }

        return array_shift($this->respostas);
    }

    public function get(string $url, array $cabecalhos, int $tempoLimite): array
    {
        $this->chamadas[] = array('url' => $url, 'cabecalhos' => $cabecalhos, 'metodo' => 'GET');
        if (!$this->respostas) {
            throw new Exception('chamada inesperada: ' . $url);
        }

        return array_shift($this->respostas);
    }
}

const CHAVE_TESTE = 'unb_live_abcd1234_Ab1Ab1Ab1Ab1Ab1Ab1Ab1Ab1Ab1Ab1Ab1Ab1Ab1X';
