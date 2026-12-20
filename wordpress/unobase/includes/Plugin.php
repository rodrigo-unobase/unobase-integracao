<?php

namespace UnobaseWp;

use Unobase\Conector\Unobase;

defined('ABSPATH') || exit;

/** Liga o conector ao WordPress: configuração, arquivos dos componentes, ponto local (REST) e shortcodes. */
final class Plugin
{
    const ALCA = 'unobase';

    /** @var bool */
    private static $configurado = false;

    public static function iniciar(): void
    {
        add_action('rest_api_init', array(Rest::class, 'registrar'));
        add_action('init', array(Shortcodes::class, 'registrar'));
        add_action('wp_enqueue_scripts', array(self::class, 'registrarArquivos'));
        Fotos::iniciar();
        if (is_admin()) {
            Admin::iniciar();
        }
    }

    /** Configura o conector com o que está no WordPress (uma vez por requisição). */
    public static function conector(): void
    {
        if (self::$configurado) {
            return;
        }
        self::$configurado = true;
        Unobase::configurar(array(
            'endereco' => Opcoes::endereco(),
            'chave' => Opcoes::chave(),
            'rota' => rest_url('unobase/v1/dados'),
            'tema' => (string) Opcoes::get('tema'),
            'links' => self::links(),
            // A busca do visitante fica no navegador (sessionStorage): sessão do PHP atrapalha o cache de página do WordPress.
            'sessao' => false,
            'cache' => new CacheTransient(),
            'transporte' => new TransporteWp(),
            'fotos_destino' => Opcoes::get('fotos') ? new DestinoMidia() : null,
            // As fotos chegam na hora (o Unobase avisa em cada resposta); o resultado aparece na tela do plugin.
            'fotos_registro' => array(Fotos::class, 'registrar'),
        ));
    }

    /** Modelos de link dos componentes, a partir das páginas escolhidas em Configurações › Unobase. */
    public static function links(): array
    {
        $links = array();
        $imoveis = (int) Opcoes::get('pagina_imoveis');
        $unidade = (int) Opcoes::get('pagina_unidade');
        if ($imoveis && get_post_status($imoveis) === 'publish') {
            $links['busca'] = get_permalink($imoveis);
        }
        if ($unidade && get_post_status($unidade) === 'publish') {
            $p = Unobase::PARAMETROS;
            $links['unidade'] = add_query_arg(array($p['unidade'] => '{id}', $p['entrada'] => '{entrada}', $p['saida'] => '{saida}'), get_permalink($unidade));
        }
        if (Opcoes::get('link_reservar')) {
            $links['reservar'] = (string) Opcoes::get('link_reservar');
        }

        /** Filtro para o tema trocar ou acrescentar modelos de link (ex.: página por empreendimento). */
        return (array) apply_filters('unobase_links', $links);
    }

    public static function registrarArquivos(): void
    {
        self::conector();
        $config = Unobase::configuracaoNavegador();
        $base = plugins_url('conector/dist/', UNOBASE_WP_ARQUIVO);
        wp_register_style(self::ALCA, $base . 'unobase-' . $config['tema'] . '.css', array(), UNOBASE_WP_VERSAO);
        wp_register_script(self::ALCA, $base . 'unobase.js', array(), UNOBASE_WP_VERSAO, array('in_footer' => true, 'strategy' => 'defer'));
        wp_add_inline_script(self::ALCA, Unobase::scriptConfiguracao((array) apply_filters('unobase_config_navegador', $config)), 'before');

        if (Opcoes::get('todas_paginas') || self::paginaUsaShortcode()) {
            self::carregarArquivos();
        }
    }

    /** Chamado pelos shortcodes: garante os arquivos mesmo quando o shortcode vem de um widget ou do tema. */
    public static function carregarArquivos(): void
    {
        wp_enqueue_style(self::ALCA);
        wp_enqueue_script(self::ALCA);
    }

    /** Já carrega o CSS no <head> quando o conteúdo da página tem um shortcode do Unobase (evita a página "piscar"). */
    private static function paginaUsaShortcode(): bool
    {
        if (!is_singular()) {
            return false;
        }
        $post = get_post();
        if (!$post) {
            return false;
        }
        foreach (Shortcodes::nomes() as $nome) {
            if (has_shortcode($post->post_content, $nome)) {
                return true;
            }
        }

        return false;
    }
}
