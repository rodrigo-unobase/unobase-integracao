<?php

namespace UnobaseWp;

use Unobase\Conector\Unobase;
use WP_REST_Request;
use WP_REST_Response;

defined('ABSPATH') || exit;

/**
 * O ponto local dos componentes: GET /wp-json/unobase/v1/dados?r=disponibilidade&entrada=... (só leitura). Repassa ao
 * conector, que confere a rota e os parâmetros, assina a chamada ao Unobase e guarda a resposta no cache. A chave nunca
 * sai do servidor; problemas de chave ou de plano aparecem para o visitante só como "indisponível".
 */
final class Rest
{
    public static function registrar(): void
    {
        register_rest_route('unobase/v1', '/dados', array(
            'methods' => 'GET',
            'callback' => array(self::class, 'atender'),
            'permission_callback' => '__return_true', // dados públicos do site, como as páginas
        ));
    }

    public static function atender(WP_REST_Request $pedido): WP_REST_Response
    {
        $parametros = $pedido->get_query_params();
        $rota = isset($parametros['r']) ? (string) $parametros['r'] : '';
        // No WordPress os arquivos vêm do wp_enqueue e a busca fica no navegador: só as rotas de dados.
        if ($rota === 'arquivo' || $rota === 'estado') {
            return new WP_REST_Response(array('erro' => array('codigo' => 'nao_encontrado', 'mensagem' => 'Rota desconhecida.')), 404);
        }

        Plugin::conector();
        list($status, $cabecalhos, $corpo) = Unobase::proxy()->atender($parametros, 'GET');
        $resposta = new WP_REST_Response(json_decode($corpo, true), $status);
        unset($cabecalhos['Content-Type']);
        foreach ($cabecalhos as $nome => $valor) {
            $resposta->header($nome, $valor);
        }

        return $resposta;
    }
}
