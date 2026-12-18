<?php

namespace Unobase\Conector;

/**
 * O estado da busca do visitante (entrada, saída, adultos, crianças, quartos, empreendimento, referência), como no site da ABN:
 * o parâmetro do endereço vale mais que a sessão; a sessão ($_SESSION['unobase']) guarda entre as páginas. Os
 * componentes do navegador mandam cada mudança ao ponto local (r=estado) para a sessão do PHP acompanhar.
 */
final class Estado
{
    const CAMPOS = array(
        'entrada' => Rotas::DATA, 'saida' => Rotas::DATA, 'adultos' => Rotas::INTEIRO, 'criancas' => Rotas::INTEIRO_ZERO,
        'quartos' => Rotas::INTEIRO, 'empreendimento' => Rotas::INTEIRO, 'referencia' => Rotas::REFERENCIA,
    );

    const SESSAO = 'unobase';

    /** Só os campos conhecidos e no formato certo. */
    public static function limpar(array $dados): array
    {
        $limpo = array();
        foreach (self::CAMPOS as $campo => $formato) {
            if (isset($dados[$campo]) && is_scalar($dados[$campo]) && preg_match($formato, trim((string) $dados[$campo]))) {
                $limpo[$campo] = trim((string) $dados[$campo]);
            }
        }
        if (isset($limpo['entrada'], $limpo['saida']) && $limpo['saida'] <= $limpo['entrada']) {
            unset($limpo['saida']);
        }

        return $limpo;
    }

    /**
     * Estado atual: endereço (com os nomes de parâmetro do site) > sessão.
     *
     * @param  array<string, string>  $nomes  campo => nome do parâmetro no endereço (ex.: entrada => de)
     */
    public static function atual(array $get, array $nomes, bool $usarSessao): array
    {
        $doEndereco = array();
        foreach ($nomes as $campo => $parametro) {
            if (isset($get[$parametro])) {
                $doEndereco[$campo] = $get[$parametro];
            }
        }

        return self::limpar($doEndereco) + ($usarSessao ? self::daSessao() : array());
    }

    public static function daSessao(): array
    {
        return self::sessaoAberta() && isset($_SESSION[self::SESSAO]) && is_array($_SESSION[self::SESSAO]) ? self::limpar($_SESSION[self::SESSAO]) : array();
    }

    public static function gravarNaSessao(array $dados): array
    {
        $limpo = self::limpar($dados);
        if (self::sessaoAberta()) {
            $_SESSION[self::SESSAO] = $limpo;
        }

        return $limpo;
    }

    /** Usa a sessão do site; se ainda não existe, abre (só se os cabeçalhos não foram enviados). */
    private static function sessaoAberta(): bool
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return true;
        }

        return session_status() === PHP_SESSION_NONE && !headers_sent() && @session_start();
    }
}
