<?php

namespace UnobaseWp;

use Unobase\Conector\ErroUnobase;
use Unobase\Conector\Unobase;

defined('ABSPATH') || exit;

/**
 * Fotos cadastradas no Unobase (opção "Fotos" em Configurações › Unobase). Chegam na hora: toda resposta do Unobase
 * avisa se há fotos novas, e o conector sincroniza no fim daquela chamada. O WP-Cron (a cada 5 minutos) fica de
 * reserva, para site com pouca visita. O resultado da última vez aparece na tela do plugin.
 */
final class Fotos
{
    const GANCHO = 'unobase_sincronizar_fotos';
    const INTERVALO = 'unobase_5min';
    const OPCAO_ULTIMA = 'unobase_fotos_ultima';

    public static function iniciar(): void
    {
        add_filter('cron_schedules', array(self::class, 'intervalos'));
        add_action(self::GANCHO, array(self::class, 'sincronizar'));
        add_action('init', array(self::class, 'agendar'));
    }

    public static function intervalos($intervalos)
    {
        $intervalos = is_array($intervalos) ? $intervalos : array();
        $intervalos[self::INTERVALO] = array('interval' => 300, 'display' => 'A cada 5 minutos (Unobase)');

        return $intervalos;
    }

    /** Agenda (ou tira da agenda) conforme a opção: assim vale também depois de atualizar o plugin. */
    public static function agendar(): void
    {
        $agendado = wp_next_scheduled(self::GANCHO);
        if (Opcoes::get('fotos') && !$agendado) {
            wp_schedule_event(time() + 60, self::INTERVALO, self::GANCHO);
        } elseif (!Opcoes::get('fotos') && $agendado) {
            wp_clear_scheduled_hook(self::GANCHO);
        }
    }

    public static function desagendar(): void
    {
        wp_clear_scheduled_hook(self::GANCHO);
    }

    /** @return array{ok: bool, quando: int, resumo: string} */
    public static function sincronizar(): array
    {
        if (!Opcoes::get('fotos')) {
            return array('ok' => false, 'quando' => time(), 'resumo' => 'As fotos do Unobase estão desligadas.');
        }
        Plugin::conector();
        try {
            Unobase::sincronizarFotos(); // o conector chama registrar() com o resultado
        } catch (ErroUnobase $e) {
            self::registrar(array('erro' => $e->getMessage()));
        }

        return (array) self::ultima();
    }

    /** Guarda o resultado da sincronização (do cron, do botão ou a feita na hora) para a tela do plugin. */
    public static function registrar(array $resultado): void
    {
        update_option(self::OPCAO_ULTIMA, isset($resultado['erro'])
            ? array('ok' => false, 'quando' => time(), 'resumo' => (string) $resultado['erro'])
            : array('ok' => !$resultado['falhas'], 'quando' => time(), 'resumo' => Unobase::resumoFotos($resultado)), false);
    }

    public static function ultima(): ?array
    {
        $ultima = get_option(self::OPCAO_ULTIMA, null);

        return is_array($ultima) ? $ultima : null;
    }
}
