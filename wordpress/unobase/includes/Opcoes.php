<?php

namespace UnobaseWp;

defined('ABSPATH') || exit;

/**
 * As configurações do plugin (Configurações › Unobase). A chave pode vir do wp-config.php (recomendado):
 *   define('UNOBASE_ENDERECO', 'https://imobiliaria.unobase.com.br');
 *   define('UNOBASE_CHAVE', 'unb_live_...');
 * Guardada pela tela, a chave fica cifrada com os salts do WordPress (opção sem autoload) e nunca volta para a tela.
 */
final class Opcoes
{
    const OPCAO = 'unobase_opcoes';
    const OPCAO_CHAVE = 'unobase_chave';
    const OPCAO_CACHE = 'unobase_cache_versao';

    const PADRAO = array(
        'endereco' => '',
        'tema' => 'tailwind',
        'pagina_imoveis' => 0,
        'pagina_unidade' => 0,
        'link_reservar' => '',
        'todas_paginas' => false,
        'fotos' => false,
    );

    public static function todas(): array
    {
        $salvas = get_option(self::OPCAO, array());

        return (is_array($salvas) ? $salvas : array()) + self::PADRAO;
    }

    public static function get(string $nome)
    {
        $todas = self::todas();

        return isset($todas[$nome]) ? $todas[$nome] : null;
    }

    public static function salvar(array $opcoes): void
    {
        update_option(self::OPCAO, array_intersect_key($opcoes, self::PADRAO) + self::todas());
    }

    /** O endereço vale o do wp-config (constante) > o da tela. */
    public static function endereco(): string
    {
        return defined('UNOBASE_ENDERECO') ? (string) UNOBASE_ENDERECO : (string) self::get('endereco');
    }

    public static function enderecoNoWpConfig(): bool
    {
        return defined('UNOBASE_ENDERECO');
    }

    public static function chave(): string
    {
        if (defined('UNOBASE_CHAVE')) {
            return trim((string) UNOBASE_CHAVE);
        }

        return self::decifrar((string) get_option(self::OPCAO_CHAVE, ''));
    }

    public static function chaveNoWpConfig(): bool
    {
        return defined('UNOBASE_CHAVE');
    }

    public static function temChave(): bool
    {
        return self::chave() !== '';
    }

    public static function salvarChave(string $chave): void
    {
        update_option(self::OPCAO_CHAVE, self::cifrar(trim($chave)), false);
    }

    /** Muda o prefixo dos transients: as cópias antigas deixam de valer (e expiram sozinhas). */
    public static function limparCache(): void
    {
        update_option(self::OPCAO_CACHE, (int) get_option(self::OPCAO_CACHE, 0) + 1);
    }

    public static function versaoCache(): int
    {
        return (int) get_option(self::OPCAO_CACHE, 0);
    }

    private static function segredo(): string
    {
        return hash('sha256', wp_salt('auth') . '|unobase', true);
    }

    private static function cifrar(string $texto): string
    {
        if ($texto === '' || !function_exists('openssl_encrypt')) {
            return $texto;
        }
        $iv = random_bytes(12);
        $tag = '';
        $cifrado = openssl_encrypt($texto, 'aes-256-gcm', self::segredo(), OPENSSL_RAW_DATA, $iv, $tag);

        return $cifrado === false ? $texto : 'v1:' . base64_encode($iv . $tag . $cifrado);
    }

    private static function decifrar(string $guardado): string
    {
        if (strpos($guardado, 'v1:') !== 0) {
            return $guardado;
        }
        $bruto = base64_decode(substr($guardado, 3), true);
        if ($bruto === false || strlen($bruto) < 29 || !function_exists('openssl_decrypt')) {
            return '';
        }
        $texto = openssl_decrypt(substr($bruto, 28), 'aes-256-gcm', self::segredo(), OPENSSL_RAW_DATA, substr($bruto, 0, 12), substr($bruto, 12, 16));

        // Salts trocados no wp-config: a chave guardada não abre mais e precisa ser colada de novo.
        return $texto === false ? '' : $texto;
    }
}
