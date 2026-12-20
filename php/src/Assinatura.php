<?php

namespace Unobase\Conector;

/**
 * Assinatura de cada chamada à API do Unobase. A chave nunca trafega: vai só o ID dela (unb_live_<prefixo>), a hora,
 * um nonce e o HMAC-SHA256, com o segredo, deste texto (uma linha por item):
 *   MÉTODO / caminho / consulta canônica / hora (unix) / nonce / sha256 do corpo.
 * É a mesma conta do Unobase (App\Core\Api\Classes\AssinaturaApi): se mudar lá, muda aqui.
 */
final class Assinatura
{
    const CABECALHO_CHAVE = 'X-Unobase-Chave';
    const CABECALHO_TEMPO = 'X-Unobase-Tempo';
    const CABECALHO_NONCE = 'X-Unobase-Nonce';
    const CABECALHO_ASSINATURA = 'X-Unobase-Assinatura';

    public static function texto(string $metodo, string $caminho, string $consulta, int $tempo, string $nonce, string $corpo = ''): string
    {
        return implode("\n", array(
            strtoupper($metodo), '/' . ltrim($caminho, '/'), self::consultaCanonica($consulta), (string) $tempo, $nonce, hash('sha256', $corpo),
        ));
    }

    public static function assinar(string $segredo, string $metodo, string $caminho, string $consulta, int $tempo, string $nonce, string $corpo = ''): string
    {
        return hash_hmac('sha256', self::texto($metodo, $caminho, $consulta, $tempo, $nonce, $corpo), $segredo);
    }

    /** a=1&b=2: decodifica cada par, ordena por chave e valor e codifica de novo em RFC 3986. */
    public static function consultaCanonica(string $consulta): string
    {
        $pares = array();
        foreach (explode('&', $consulta) as $par) {
            if ($par === '') {
                continue;
            }
            $partes = array_pad(explode('=', $par, 2), 2, '');
            $pares[] = array(rawurlencode(urldecode($partes[0])), rawurlencode(urldecode($partes[1])));
        }
        usort($pares, function ($a, $b) {
            return array($a[0], $a[1]) <=> array($b[0], $b[1]);
        });

        return implode('&', array_map(function ($p) {
            return $p[0] . '=' . $p[1];
        }, $pares));
    }

    /**
     * Assinatura do aviso que o Unobase manda ao ponto local do site (?r=aviso&evento=&t=&n=&a=): HMAC-SHA256, com o
     * segredo da chave, de "aviso\n{evento}\n{t}\n{n}". Mesma conta do App\Core\Api\Classes\AvisoSiteApi do Unobase.
     */
    public static function assinarAviso(string $segredo, string $evento, int $tempo, string $nonce): string
    {
        return hash_hmac('sha256', "aviso\n" . $evento . "\n" . $tempo . "\n" . $nonce, $segredo);
    }

    /** Cabeçalhos de uma chamada assinada (GET, ou $metodo com $corpo). $chave = unb_live_<prefixo>_<segredo>. */
    public static function cabecalhos(string $chave, string $caminho, string $consulta, ?int $tempo = null, ?string $nonce = null, string $metodo = 'GET', string $corpo = ''): array
    {
        $partes = Chave::separar($chave);
        $tempo = $tempo === null ? time() : $tempo;
        $nonce = $nonce === null ? bin2hex(random_bytes(16)) : $nonce;

        return array(
            self::CABECALHO_CHAVE => $partes['id'],
            self::CABECALHO_TEMPO => (string) $tempo,
            self::CABECALHO_NONCE => $nonce,
            self::CABECALHO_ASSINATURA => self::assinar($partes['segredo'], $metodo, $caminho, $consulta, $tempo, $nonce, $corpo),
        );
    }
}
