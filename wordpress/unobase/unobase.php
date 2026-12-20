<?php
/**
 * Plugin Name:       Unobase Imóveis
 * Plugin URI:        https://unobase.com.br
 * Description:       Mostra no site as unidades, os dias livres e os preços da imobiliária no Unobase Imóveis: busca, listagem, mapa de ocupação, calendário, preço e galeria, por shortcodes.
 * Version:           1.2.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Unobase
 * License:           Proprietária (veja LICENSE)
 * Text Domain:       unobase
 */

defined('ABSPATH') || exit;

define('UNOBASE_WP_VERSAO', '1.2.0');
define('UNOBASE_WP_ARQUIVO', __FILE__);
define('UNOBASE_WP_PASTA', __DIR__);

// O conector PHP (o mesmo de sites sem WordPress). Outro plugin já pode ter carregado: usa o que estiver.
if (!class_exists('Unobase\Conector\Unobase')) {
    require __DIR__ . '/conector/autoload.php';
}
require __DIR__ . '/includes/Opcoes.php';
require __DIR__ . '/includes/CacheTransient.php';
require __DIR__ . '/includes/TransporteWp.php';
require __DIR__ . '/includes/DestinoMidia.php';
require __DIR__ . '/includes/Fotos.php';
require __DIR__ . '/includes/Plugin.php';
require __DIR__ . '/includes/Rest.php';
require __DIR__ . '/includes/Shortcodes.php';
require __DIR__ . '/includes/Admin.php';

register_deactivation_hook(__FILE__, array(UnobaseWp\Fotos::class, 'desagendar'));
UnobaseWp\Plugin::iniciar();
