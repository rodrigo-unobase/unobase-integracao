<?php

namespace UnobaseWp;

use Unobase\Conector\Transporte;

defined('ABSPATH') || exit;

/** Chamadas HTTP pelo próprio WordPress (respeita o proxy de saída configurado no wp-config: WP_PROXY_*). */
final class TransporteWp implements Transporte
{
    public function get(string $url, array $cabecalhos, int $tempoLimite): array
    {
        $resposta = wp_remote_get($url, array(
            'headers' => $cabecalhos,
            'timeout' => $tempoLimite,
            'redirection' => 0,
            'user-agent' => 'Unobase-WordPress/' . UNOBASE_WP_VERSAO,
        ));
        if (is_wp_error($resposta)) {
            return array('status' => 0, 'cabecalhos' => array(), 'corpo' => $resposta->get_error_message());
        }
        $recebidos = array();
        foreach (wp_remote_retrieve_headers($resposta) as $nome => $valor) {
            $recebidos[strtolower($nome)] = is_array($valor) ? implode(', ', $valor) : (string) $valor;
        }

        return array(
            'status' => (int) wp_remote_retrieve_response_code($resposta),
            'cabecalhos' => $recebidos,
            'corpo' => (string) wp_remote_retrieve_body($resposta),
        );
    }
}
