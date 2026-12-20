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

    /** Aviso do Unobase em toda resposta (chave com a permissão Fotos): quantas fotos o site ainda precisa baixar ou apagar. */
    const CABECALHO_FOTOS = 'x-unobase-fotos-pendentes';

    /** Versão das galerias (capa, ordem, fotos) em toda resposta: mudou = a cópia guardada do catálogo deixa de valer. */
    const CABECALHO_VERSAO_FOTOS = 'x-unobase-fotos-versao';

    /** Endereço do ponto local deste site, enviado em cada chamada para o Unobase avisar quando a galeria mudar. */
    const CABECALHO_AVISO = 'X-Unobase-Aviso';

    /** Prazo do aviso do Unobase (hora dele ± isto) e de guarda do nonce. */
    const AVISO_SEGUNDOS = 300;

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

    /** @var callable|null chamado quando o Unobase avisa que há fotos para o site baixar ou apagar */
    private $aoAvisarFotos;

    /** @var string endereço do ponto local (vazio = o Unobase não avisa este site; só a fila e o cron) */
    private $avisoUrl = '';

    /** @var bool o aviso já foi repassado nesta requisição */
    private $fotosAvisadas = false;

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
        $chaveCache = 'unobase:' . Chave::id($this->chave) . ':' . $this->geracao() . ':' . $caminho . '?' . $consulta;
        $guardado = $this->cache->ler($chaveCache);
        $agora = time();

        if ($guardado && $guardado['expira'] > $agora) {
            $this->origem = 'cache';

            return $this->decodificar($guardado['corpo']);
        }

        $cabecalhos = Assinatura::cabecalhos($this->chave, $caminho, $consulta) + $this->extras() + array('Accept' => 'application/json');
        if ($guardado && !empty($guardado['etag'])) {
            $cabecalhos['If-None-Match'] = $guardado['etag'];
        }
        $resposta = $this->transporte->get($this->endereco . $caminho . ($consulta !== '' ? '?' . $consulta : ''), $cabecalhos, self::TEMPO_LIMITE);
        if ($this->conferirAvisoFotos($resposta)) {
            // A galeria mudou (capa, ordem, fotos): esta resposta vale (num 304, a cópia dela também) e vai para a
            // geração nova; as outras cópias guardadas deixam de valer.
            $chaveCache = 'unobase:' . Chave::id($this->chave) . ':' . $this->geracao() . ':' . $caminho . '?' . $consulta;
        }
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
            + $this->extras() + array('Accept' => 'application/json', 'Content-Type' => 'application/json');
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
            Assinatura::cabecalhos($this->chave, $caminho, $consulta) + $this->extras(),
            self::TEMPO_LIMITE_ARQUIVO
        );
        if ($resposta['status'] !== 200) {
            throw $this->erro($resposta);
        }
        $this->origem = 'api';

        return array('corpo' => $resposta['corpo'], 'cabecalhos' => $resposta['cabecalhos']);
    }

    /**
     * $acao é chamada (uma vez por requisição) quando uma resposta do Unobase avisa que há fotos para o site baixar
     * ou apagar (cabeçalho X-Unobase-Fotos-Pendentes maior que zero). O Unobase::api() liga isto à sincronização.
     */
    public function aoAvisarFotos(?callable $acao): void
    {
        $this->aoAvisarFotos = $acao;
    }

    /** O endereço do ponto local deste site (absoluto), para o Unobase avisar na hora quando a galeria mudar. */
    public function informarAviso(string $url): void
    {
        $this->avisoUrl = preg_match('#^https?://[^\s]+$#i', $url) && strlen($url) <= 255 ? $url : '';
    }

    /**
     * Confere o aviso do Unobase (os parâmetros do GET ?r=aviso): é desta chave, está no prazo, o nonce é novo e a
     * assinatura confere. Devolve o evento (ex.: fotos) ou null.
     */
    public function conferirAviso(array $get): ?string
    {
        $texto = function ($nome) use ($get) {
            return isset($get[$nome]) && is_string($get[$nome]) ? $get[$nome] : '';
        };
        $evento = $texto('evento');
        $tempo = $texto('t');
        $nonce = $texto('n');
        if (!Chave::valida($this->chave) || !hash_equals(Chave::id($this->chave), $texto('chave'))
            || !preg_match('/^[a-z_]{1,30}$/', $evento) || !ctype_digit($tempo) || abs(time() - (int) $tempo) > self::AVISO_SEGUNDOS
            || !preg_match('/^[a-f0-9]{32}$/', $nonce)) {
            return null;
        }
        $esperada = Assinatura::assinarAviso(Chave::separar($this->chave)['segredo'], $evento, (int) $tempo, $nonce);
        if (!hash_equals($esperada, $texto('a'))) {
            return null;
        }
        $marca = 'unobase:' . Chave::id($this->chave) . ':aviso:' . $nonce;
        if ($this->cache->ler($marca)) {
            return null; // aviso repetido
        }
        $this->cache->gravar($marca, array('t' => time()), self::AVISO_SEGUNDOS * 2);

        return $evento;
    }

    /**
     * Descarta as cópias guardadas das respostas (todas passam a valer como vencidas): usado depois de sincronizar as
     * fotos, para a página da unidade mostrar as fotos novas na próxima visita.
     */
    public function renovarCache(): void
    {
        $this->cache->gravar($this->chaveGeracao(), array('n' => $this->geracao() + 1), 30 * 86400);
    }

    private function extras(): array
    {
        return $this->avisoUrl !== '' ? array(self::CABECALHO_AVISO => $this->avisoUrl) : array();
    }

    private function geracao(): int
    {
        $guardado = $this->cache->ler($this->chaveGeracao());

        return $guardado && isset($guardado['n']) ? (int) $guardado['n'] : 0;
    }

    private function chaveGeracao(): string
    {
        return 'unobase:' . Chave::id($this->chave) . ':geracao';
    }

    /** @return bool true quando a versão das galerias mudou e o cache foi renovado */
    private function conferirAvisoFotos(array $resposta): bool
    {
        $pendentes = isset($resposta['cabecalhos'][self::CABECALHO_FOTOS]) ? (int) $resposta['cabecalhos'][self::CABECALHO_FOTOS] : 0;
        if ($pendentes > 0 && $this->aoAvisarFotos && !$this->fotosAvisadas) {
            $this->fotosAvisadas = true;
            call_user_func($this->aoAvisarFotos, $pendentes);
        }

        $versao = isset($resposta['cabecalhos'][self::CABECALHO_VERSAO_FOTOS]) ? (string) $resposta['cabecalhos'][self::CABECALHO_VERSAO_FOTOS] : '';
        if ($versao === '') {
            return false;
        }
        $chave = 'unobase:' . Chave::id($this->chave) . ':fotos:versao';
        $anterior = $this->cache->ler($chave);
        if ($anterior && isset($anterior['v']) && $anterior['v'] === $versao) {
            return false;
        }
        // Mudou, ou é a primeira vez (as cópias guardadas antes não sabem de que versão são): renova o cache.
        $this->cache->gravar($chave, array('v' => $versao), 30 * 86400);
        $this->renovarCache();

        return true;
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
