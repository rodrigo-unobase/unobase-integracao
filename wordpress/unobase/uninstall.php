<?php

// Ao excluir o plugin: apaga as configurações, a chave guardada e as cópias em cache.
defined('WP_UNINSTALL_PLUGIN') || exit;

delete_option('unobase_opcoes');
delete_option('unobase_chave');
delete_option('unobase_cache_versao');

global $wpdb;
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_unobase\\_%' OR option_name LIKE '\\_transient\\_timeout\\_unobase\\_%'");
