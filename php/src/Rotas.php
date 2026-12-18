<?php

namespace Unobase\Conector;

/**
 * As rotas que o ponto local (Proxy) repassa ao Unobase, com os parâmetros aceitos e o formato de cada um. Só leitura:
 * qualquer outra rota ou parâmetro é recusado sem chamar a API.
 */
final class Rotas
{
    const DATA = '/^\d{4}-\d{2}-\d{2}$/';
    const INTEIRO = '/^[1-9]\d{0,8}$/';
    const INTEIRO_ZERO = '/^\d{1,3}$/';
    const REFERENCIA = '/^[A-Za-z0-9-]{1,20}$/';
    const SIM_NAO = '/^[01]$/';

    /** nome local => [caminho na API ({id} vem do parâmetro id), parâmetros => formato] */
    public static function todas(): array
    {
        return array(
            'regras' => array('/regras', array()),
            'empreendimentos' => array('/empreendimentos', array()),
            'unidades' => array('/unidades', array('empreendimento' => self::INTEIRO, 'quartos' => self::INTEIRO, 'pessoas' => self::INTEIRO, 'referencia' => self::REFERENCIA)),
            'unidade' => array('/unidades/{id}', array('id' => self::INTEIRO)),
            'disponibilidade' => array('/disponibilidade', array(
                'entrada' => self::DATA, 'saida' => self::DATA, 'adultos' => self::INTEIRO, 'criancas' => self::INTEIRO_ZERO,
                'empreendimento' => self::INTEIRO, 'quartos' => self::INTEIRO, 'referencia' => self::REFERENCIA, 'somente_livres' => self::SIM_NAO,
            )),
            'calendario' => array('/unidades/{id}/calendario', array('id' => self::INTEIRO, 'mes' => self::INTEIRO, 'ano' => self::INTEIRO)),
            'preco' => array('/unidades/{id}/preco', array('id' => self::INTEIRO, 'entrada' => self::DATA, 'saida' => self::DATA)),
            'mapa' => array('/mapa-ocupacao', array('empreendimento' => self::INTEIRO, 'mes' => self::INTEIRO, 'ano' => self::INTEIRO)),
        );
    }

    /**
     * Caminho e consulta para a API a partir do pedido do navegador; null se a rota não existe.
     *
     * @return array{0: string, 1: array}|null
     * @throws ErroUnobase dados_invalidos (parâmetro fora do formato)
     */
    public static function resolver(string $nome, array $parametros)
    {
        $rotas = self::todas();
        if (!isset($rotas[$nome])) {
            return null;
        }
        list($caminho, $aceitos) = $rotas[$nome];
        $consulta = array();
        $invalidos = array();
        foreach ($aceitos as $parametro => $formato) {
            if (!isset($parametros[$parametro]) || $parametros[$parametro] === '') {
                continue;
            }
            $valor = is_string($parametros[$parametro]) ? trim($parametros[$parametro]) : '';
            if (!preg_match($formato, $valor)) {
                $invalidos[$parametro] = array('Valor inválido.');
                continue;
            }
            $consulta[$parametro] = $valor;
        }
        if (strpos($caminho, '{id}') !== false && !isset($consulta['id']) && !isset($invalidos['id'])) {
            $invalidos['id'] = array('Informe a unidade.');
        }
        if ($invalidos) {
            throw new ErroUnobase('dados_invalidos', 'Parâmetros inválidos.', 422, array('codigo' => 'dados_invalidos', 'mensagem' => 'Parâmetros inválidos.', 'campos' => $invalidos));
        }
        if (isset($consulta['id'])) {
            $caminho = str_replace('{id}', $consulta['id'], $caminho);
            unset($consulta['id']);
        }

        return array($caminho, $consulta);
    }
}
