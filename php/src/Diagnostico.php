<?php

namespace Unobase\Conector;

/** Testar conexão: confere a configuração e faz a 1ª chamada assinada (que instala a chave), explicando cada problema. */
final class Diagnostico
{
    /** código do erro => o que fazer (para o desenvolvedor do site). */
    const SOLUCOES = array(
        'chave_mal_formada' => 'Copie a chave inteira (unb_live_..._...), como apareceu no Unobase, para a configuração (UNOBASE_CHAVE).',
        'sem_curl' => 'Ative a extensão curl do PHP na hospedagem.',
        'sem_conexao' => 'O servidor do site não alcançou o Unobase. Confira o endereço (UNOBASE_ENDERECO) e se a hospedagem libera conexões de saída (HTTPS, porta 443).',
        'resposta_invalida' => 'O endereço configurado não é o da imobiliária no Unobase. Use o endereço que aparece na tela Chaves de API.',
        'chave_invalida' => 'A chave não existe, foi revogada ou substituída. Peça à imobiliária uma chave nova (Configurações › Integrações › Chaves de API).',
        'assinatura_invalida' => 'O segredo da chave não confere: a chave foi copiada pela metade ou com espaço. Copie de novo a chave inteira.',
        'requisicao_expirada' => 'O relógio deste servidor está errado. Acerte a hora (NTP) e teste de novo.',
        'requisicao_repetida' => 'Chamada repetida: teste de novo.',
        'ip_nao_autorizado' => 'Esta chave já foi instalada em outro servidor. Se o site mudou de servidor, peça à imobiliária para usar Rotacionar e instale a chave nova aqui.',
        'instalacao_expirada' => 'A chave não foi instalada no prazo. Peça à imobiliária para usar Rotacionar e teste a chave nova em seguida.',
        'escopo_insuficiente' => 'A chave não tem permissão para esse dado. A imobiliária gera outra com as permissões necessárias.',
        'plano_vencido' => 'O plano da imobiliária no Unobase não está vigente. A imobiliária precisa falar com o Unobase.',
        'sem_creditos' => 'A imobiliária está sem créditos para a API. A imobiliária precisa falar com o Unobase.',
        'sistema_inativo' => 'O sistema da imobiliária está suspenso no Unobase. A imobiliária precisa falar com o Unobase.',
        'integracao_nativa' => 'O site desta imobiliária já é integrado direto ao Unobase e não usa a API nem este conector.',
        'limite_excedido' => 'Chamadas demais por minuto. Espere um minuto; em produção o cache do conector evita isso.',
    );

    /**
     * @return array{ok: bool, mensagem: string, passos: list<array{passo: string, ok: bool, detalhe: string}>}
     */
    public static function executar(string $endereco, string $chave, Transporte $transporte): array
    {
        $passos = array();
        $falhou = function ($passo, $codigo, $detalhe = '') use (&$passos) {
            $passos[] = array('passo' => $passo, 'ok' => false, 'detalhe' => trim($detalhe . ' ' . (isset(self::SOLUCOES[$codigo]) ? self::SOLUCOES[$codigo] : '')));

            return array('ok' => false, 'mensagem' => $passos[count($passos) - 1]['detalhe'], 'passos' => $passos);
        };

        if (!preg_match('#^https?://[^/\s]+$#i', rtrim($endereco, '/'))) {
            return $falhou('Endereço do Unobase', 'resposta_invalida', 'Endereço "' . $endereco . '" inválido: use só o domínio, ex.: https://imobiliaria.unobase.com.br.');
        }
        $passos[] = array('passo' => 'Endereço do Unobase', 'ok' => true, 'detalhe' => rtrim($endereco, '/')
            . (stripos($endereco, 'https://') === 0 ? '' : ' (atenção: sem HTTPS; use só em teste)'));
        if (!Chave::valida($chave)) {
            return $falhou('Chave', 'chave_mal_formada');
        }
        $passos[] = array('passo' => 'Chave', 'ok' => true, 'detalhe' => Chave::id($chave) . ' (o segredo não é mostrado)');

        try {
            $resposta = (new Cliente($endereco, $chave, new CacheMemoria(), $transporte))->get('/conexao');
        } catch (ErroUnobase $e) {
            $extra = $e->codigo() === 'ip_nao_autorizado' && isset($e->dados()['ip']) ? 'IP deste servidor: ' . $e->dados()['ip'] . '.' : '';
            if ($e->codigo() === 'requisicao_expirada' && isset($e->dados()['hora_unobase'])) {
                $extra = 'Diferença: ' . abs(time() - (int) $e->dados()['hora_unobase']) . ' segundos.';
            }

            return $falhou('Conexão e instalação', $e->codigo(), $e->getMessage() . ' ' . $extra);
        }

        $passos[] = array('passo' => 'Conexão e instalação', 'ok' => true, 'detalhe' => sprintf(
            'Chave "%s" instalada neste servidor (IP %s). Permissões: %s.',
            $resposta['chave']['nome'], $resposta['ip'], implode(', ', $resposta['chave']['escopos'])
        ));
        $diferenca = abs(time() - (int) $resposta['hora_unobase']);
        $passos[] = array('passo' => 'Relógio', 'ok' => $diferenca <= 120, 'detalhe' => $diferenca <= 120 ? 'Certo.'
            : "Diferença de {$diferenca} segundos: acerte a hora do servidor (acima de 300 as chamadas são recusadas).");

        return array('ok' => true, 'mensagem' => 'Tudo certo: o site está ligado ao Unobase.', 'passos' => $passos);
    }
}
