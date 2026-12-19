<?php

namespace Unobase\Conector;

/**
 * Chamadas assinadas à API do Unobase, com cache. Regras do cache (decididas pelo Unobase, sem opção para mudar):
 *  - cada resposta fica guardada pelo prazo que a API manda (Cache-Control: max-age);
 *  - vencida, o conector pergunta de novo com If-None-Match: se não mudou (304), renova o prazo sem baixar tudo;
 *  - se a API não responder (fora do ar, lentidão, limite por minuto), serve a última cópia por até 24 horas;
 *  - erro da chave, do plano ou dos parâmetros nunca usa cópia antiga: o problema precisa aparecer.
 */
final class Cliente
{
    /** Até quanto tempo uma cópia vencida ainda serve quando a API não responde. */
    const COPIA_ANTIGA_SEGUNDOS = 86400;

    const TEMPO_LIMITE = 10;

    /** Baixar uma foto (a original pode ter alguns MB). */
    const TEMPO_LIMITE_ARQUIVO = 120;

    /** @var string */
    private $endereco;

    /** @var string */
    private $chave;

    /** @var Cache */
    private $cache;

    /** @var Transporte */
    private $transporte;

    /** @var string|null origem da última resposta: api, cache, cache_validado ou copia_antiga */
    private $origem;

    public function __construct(string $endereco, string $chave, Cache $cache, ?Transporte $transporte = null)
    {
        $this->endereco = rtrim($endereco, '/');
        $this->chave = trim($chave);
        $this->cache = $cache;
        $this->transporte = $transporte ?: new TransporteCurl();
    }

    /**
     * GET {endereco}/api/v1{caminho}. Devolve os dados da resposta (array).
     *
     * @throws ErroUnobase
     */
    public function get(string $caminho, array $consulta = array()): array
    {
        $caminho = '/api/v1/' . ltrim($caminho, '/');
        $consulta = Assinatura::consultaCanonica(http_build_query($consulta, '', '&', PHP_QUERY_RFC3986));
        $chaveCache = 'unobase:' . Chave::id($this->chave) . ':' . $caminho . '?' . $consulta;
        $guardado = $this->cache->ler($chaveCache);
        $agora = time();

        if ($guardado && $guardado['expira'] > $agora) {
            $this->origem = 'cache';

            return $this->decodificar($guardado['corpo']);
        }

        $cabecalhos = Assinatura::cabecalhos($this->chave, $caminho, $consulta) + array('Accept' => 'application/json');
        if ($guardado && !empty($guardado['etag'])) {
            $cabecalhos['If-None-Match'] = $guardado['etag'];
        }
        $resposta = $this->transporte->get($this->endereco . $caminho . ($consulta !== '' ? '?' . $consulta : ''), $cabecalhos, self::TEMPO_LIMITE);
        $status = $resposta['status'];
        $prazo = self::prazo(isset($resposta['cabecalhos']['cache-control']) ? $resposta['cabecalhos']['cache-control'] : '');

        if ($status === 304 && $guardado) {
            $guardado['expira'] = $agora + $prazo;
            $this->cache->gravar($chaveCache, $guardado, $prazo + self::COPIA_ANTIGA_SEGUNDOS);
            $this->origem = 'cache_validado';

            return $this->decodificar($guardado['corpo']);
        }
        if ($status === 200) {
            $dados = $this->decodificar($resposta['corpo']);
            if ($prazo > 0) {
                $this->cache->gravar($chaveCache, array(
                    'corpo' => $resposta['corpo'],
                    'etag' => isset($resposta['cabecalhos']['etag']) ? $resposta['cabecalhos']['etag'] : null,
                    'expira' => $agora + $prazo,
                    'guardado' => $agora,
                ), $prazo + self::COPIA_ANTIGA_SEGUNDOS);
            }
            $this->origem = 'api';

            return $dados;
        }

        // API fora do ar, lenta ou no limite por minuto: a última cópia, se ainda serve.
        $semResposta = $status === 0 || $status === 429 || $status >= 500;
        if ($semResposta && $guardado && $agora - $guardado['guardado'] <= self::COPIA_ANTIGA_SEGUNDOS) {
            $this->origem = 'copia_antiga';

            return $this->decodificar($guardado['corpo']);
        }

        throw $this->erro($resposta);
    }

    /**
     * POST {endereco}/api/v1{caminho} com $dados em JSON (sem cache). Precisa de um transporte com envio
     * (TransporteEnvio; o TransporteCurl tem).
     *
     * @throws ErroUnobase
     */
    public function post(string $caminho, array $dados = array()): array
    {
        if (!$this->transporte instanceof TransporteEnvio) {
            throw new ErroUnobase('sem_envio', 'O transporte configurado só faz GET: use o TransporteCurl ou implemente TransporteEnvio.', 0);
        }
        $caminho = '/api/v1/' . ltrim($caminho, '/');
        $corpo = (string) json_encode((object) $dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $cabecalhos = Assinatura::cabecalhos($this->chave, $caminho, '', null, null, 'POST', $corpo)
            + array('Accept' => 'application/json', 'Content-Type' => 'application/json');
        $resposta = $this->transporte->post($this->endereco . $caminho, $cabecalhos, $corpo, self::TEMPO_LIMITE);
        if ($resposta['status'] !== 200) {
            throw $this->erro($resposta);
        }
        $this->origem = 'api';

        return $this->decodificar($resposta['corpo']);
    }

    /**
     * Baixa um arquivo (GET sem cache, ex.: uma foto da fila). Devolve o conteúdo e os cabeçalhos (nomes em minúsculas).
     *
     * @return array{corpo: string, cabecalhos: array<string, string>}
     * @throws ErroUnobase
     */
    public function baixar(string $caminho, array $consulta = array()): array
    {
        $caminho = '/api/v1/' . ltrim($caminho, '/');
        $consulta = Assinatura::consultaCanonica(http_build_query($consulta, '', '&', PHP_QUERY_RFC3986));
        $resposta = $this->transporte->get(
            $this->endereco . $caminho . ($consulta !== '' ? '?' . $consulta : ''),
            Assinatura::cabecalhos($this->chave, $caminho, $consulta),
            self::TEMPO_LIMITE_ARQUIVO
        );
        if ($resposta['status'] !== 200) {
            throw $this->erro($resposta);
        }
        $this->origem = 'api';

        return array('corpo' => $resposta['corpo'], 'cabecalhos' => $resposta['cabecalhos']);
    }

    /** De onde veio a última resposta: api, cache, cache_validado ou copia_antiga. */
    public function origem()
    {
        return $this->origem;
    }

    /** max-age do Cache-Control (0 = não guardar). */
    public static function prazo(string $cacheControl): int
    {
        if (stripos($cacheControl, 'no-store') !== false) {
            return 0;
        }

        return preg_match('/max-age=(\d+)/i', $cacheControl, $m) ? (int) $m[1] : 0;
    }

    private function decodificar(string $corpo): array
    {
        $dados = json_decode($corpo, true);
        if (!is_array($dados)) {
            throw new ErroUnobase('resposta_invalida', 'O Unobase respondeu algo que não é JSON. Confira o endereço configurado.', 0);
        }

        return $dados;
    }

    private function erro(array $resposta): ErroUnobase
    {
        if ($resposta['status'] === 0) {
            $detalhe = isset($resposta['cabecalhos']['x-erro-curl']) ? ' (' . $resposta['cabecalhos']['x-erro-curl'] . ')' : '';

            return new ErroUnobase('sem_conexao', 'Não foi possível falar com o Unobase em ' . $this->endereco . $detalhe . '.', 0);
        }
        $dados = json_decode($resposta['corpo'], true);
        $erro = is_array($dados) && isset($dados['erro']) && is_array($dados['erro']) ? $dados['erro'] : array();

        return new ErroUnobase(
            isset($erro['codigo']) ? (string) $erro['codigo'] : 'http_' . $resposta['status'],
            isset($erro['mensagem']) ? (string) $erro['mensagem'] : 'O Unobase respondeu HTTP ' . $resposta['status'] . '. Confira o endereço configurado.',
            $resposta['status'],
            $erro
        );
    }
}
