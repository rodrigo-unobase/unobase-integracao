<?php

namespace UnobaseWp;

defined('ABSPATH') || exit;

/**
 * Um shortcode por componente. Cada um vira <div x-data="unobaseX({...})"></div>, que os componentes desenham no
 * navegador com o tema escolhido. Atributos com _ viram camelCase (por_pagina → porPagina); "sim"/"nao" viram booleano.
 */
final class Shortcodes
{
    /** shortcode => [componente, atributos aceitos => tipo] */
    const LISTA = array(
        'unobase_busca' => array('unobaseBusca', array('destino' => 'url', 'empreendimento' => 'id')),
        'unobase_busca_avancada' => array('unobaseBuscaAvancada', array('destino' => 'url', 'empreendimento' => 'id', 'referencia' => 'sim_nao')),
        'unobase_listagem' => array('unobaseListagem', array(
            'situacao' => array('livre', 'todos', 'locado'), 'ordem' => array('alfabetica', 'menor', 'maior', 'quartos'),
            'por_pagina' => 'id', 'empreendimento' => 'id', 'rolar' => 'sim_nao',
        )),
        'unobase_resultados' => array('unobaseResultados', array('empreendimento' => 'id', 'somente_livres' => 'sim_nao', 'ordem' => array('referencia', 'preco'))),
        'unobase_redirecione' => array('unobaseRedirecione', array('destino' => 'url')),
        'unobase_mapa' => array('unobaseMapa', array('empreendimento' => 'id', 'seletor' => 'sim_nao')),
        'unobase_calendario' => array('unobaseCalendario', array('unidade' => 'id', 'meses' => 'id')),
        'unobase_preco' => array('unobasePreco', array('unidade' => 'id')),
        'unobase_galeria' => array('unobaseGaleria', array('unidade' => 'id', 'descricao' => 'sim_nao', 'video' => 'sim_nao')),
    );

    public static function registrar(): void
    {
        foreach (self::LISTA as $nome => $definicao) {
            add_shortcode($nome, function ($atributos) use ($nome) {
                return Shortcodes::desenhar($nome, is_array($atributos) ? $atributos : array());
            });
        }
    }

    /** @return list<string> */
    public static function nomes(): array
    {
        return array_keys(self::LISTA);
    }

    public static function desenhar(string $nome, array $atributos): string
    {
        list($componente, $aceitos) = self::LISTA[$nome];
        $opcoes = array();
        foreach ($aceitos as $atributo => $tipo) {
            if (!isset($atributos[$atributo]) || trim((string) $atributos[$atributo]) === '') {
                continue;
            }
            $valor = self::valor(trim((string) $atributos[$atributo]), $tipo);
            if ($valor !== null) {
                $opcoes[lcfirst(str_replace('_', '', ucwords($atributo, '_')))] = $valor;
            }
        }
        Plugin::carregarArquivos();
        $chamada = $componente . '(' . ($opcoes ? wp_json_encode($opcoes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '') . ')';

        return '<div x-data="' . esc_attr($chamada) . '"></div>';
    }

    /** O valor no formato do atributo; null se não serve (o componente usa o padrão dele). */
    private static function valor(string $valor, $tipo)
    {
        if (is_array($tipo)) {
            return in_array($valor, $tipo, true) ? $valor : null;
        }
        if ($tipo === 'id') {
            return ctype_digit($valor) && (int) $valor > 0 ? (int) $valor : null;
        }
        if ($tipo === 'sim_nao') {
            $sim = array('sim', '1', 'true', 'yes');
            $nao = array('nao', 'não', '0', 'false', 'no');
            $minusculo = strtolower($valor);

            return in_array($minusculo, $sim, true) ? true : (in_array($minusculo, $nao, true) ? false : null);
        }
        // url: caminho do site (/imoveis/) ou endereço http(s) completo; outra coisa é ignorada
        $url = esc_url_raw($valor, array('http', 'https'));

        return $url !== '' ? $url : null;
    }
}
