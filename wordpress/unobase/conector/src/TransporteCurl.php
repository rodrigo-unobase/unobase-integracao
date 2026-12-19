<?php

namespace Unobase\Conector;

/** Transporte com a extensão curl do PHP (sem dependências). $opcoes = opções extras do curl (ex.: proxy de saída). */
final class TransporteCurl implements Transporte, TransporteEnvio
{
    /** @var array */
    private $opcoes;

    public function __construct(array $opcoes = array())
    {
        $this->opcoes = $opcoes;
    }

    public function get(string $url, array $cabecalhos, int $tempoLimite): array
    {
        return $this->chamar($url, $cabecalhos, $tempoLimite, array());
    }

    public function post(string $url, array $cabecalhos, string $corpo, int $tempoLimite): array
    {
        return $this->chamar($url, $cabecalhos, $tempoLimite, array(CURLOPT_POST => true, CURLOPT_POSTFIELDS => $corpo));
    }

    private function chamar(string $url, array $cabecalhos, int $tempoLimite, array $extras): array
    {
        if (!function_exists('curl_init')) {
            throw new ErroUnobase('sem_curl', 'A extensão curl do PHP não está ativa neste servidor. Peça à hospedagem para ativá-la.', 0);
        }
        $linhas = array();
        foreach ($cabecalhos as $nome => $valor) {
            $linhas[] = $nome . ': ' . $valor;
        }
        $recebidos = array();
        $ch = curl_init($url);
        curl_setopt_array($ch, $extras + $this->opcoes + array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $linhas,
            CURLOPT_CONNECTTIMEOUT => min(5, $tempoLimite),
            CURLOPT_TIMEOUT => $tempoLimite,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_USERAGENT => 'unobase-conector-php/' . Unobase::VERSAO . ' (PHP ' . PHP_VERSION . ')',
            CURLOPT_HEADERFUNCTION => function ($ch, $linha) use (&$recebidos) {
                $partes = explode(':', $linha, 2);
                if (count($partes) === 2) {
                    $recebidos[strtolower(trim($partes[0]))] = trim($partes[1]);
                }

                return strlen($linha);
            },
        ));
        $corpo = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $erro = curl_error($ch);
        curl_close($ch);

        if ($corpo === false) {
            return array('status' => 0, 'cabecalhos' => array('x-erro-curl' => $erro), 'corpo' => '');
        }

        return array('status' => $status, 'cabecalhos' => $recebidos, 'corpo' => (string) $corpo);
    }
}
