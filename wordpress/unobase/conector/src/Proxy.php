<?php

namespace Unobase\Conector;

/**
 * O ponto local que os componentes do navegador chamam (ex.: /unobase.php?r=disponibilidade&entrada=...). Só leitura,
 * só as rotas e parâmetros de Rotas; a chave nunca sai do servidor. Também entrega os arquivos dos componentes
 * (r=arquivo), guarda o estado da busca na sessão (r=estado, POST) e recebe o aviso assinado do Unobase quando a
 * galeria muda (r=aviso: o site baixa as fotos e renova o cache na hora).
 * Problemas de chave, plano ou conexão não são mostrados ao visitante: ele vê "indisponível", e o detalhe vai para o
 * log do PHP (error_log) e para o Testar conexão.
 */
final class Proxy
{
    const ARQUIVOS = array(
        'unobase.js' => 'application/javascript; charset=utf-8',
        'unobase-tailwind.css' => 'text/css; charset=utf-8',
        'unobase-bootstrap4.css' => 'text/css; charset=utf-8',
        'unobase-bootstrap5.css' => 'text/css; charset=utf-8',
    );

    /** Prazo do navegador para os dados (o cache que vale é o do conector, com o prazo do Unobase). */
    const NAVEGADOR_SEGUNDOS = 30;

    /** @var Cliente */
    private $cliente;

    /** @var string */
    private $pastaArquivos;

    /** @var bool */
    private $sessao;

    /** @var callable|null recebe o evento do aviso do Unobase */
    private $aoAviso;

    public function __construct(Cliente $cliente, string $pastaArquivos, bool $sessao, ?callable $aoAviso = null)
    {
        $this->cliente = $cliente;
        $this->pastaArquivos = $pastaArquivos;
        $this->sessao = $sessao;
        $this->aoAviso = $aoAviso;
    }

    /**
     * @return array{0: int, 1: array<string, string>, 2: string} status, cabeçalhos e corpo
     */
    public function atender(array $get, string $metodo, string $corpo = '', string $origem = '', string $host = ''): array
    {
        $rota = isset($get['r']) && is_string($get['r']) ? $get['r'] : '';

        if ($rota === 'arquivo') {
            return $this->arquivo(isset($get['nome']) && is_string($get['nome']) ? $get['nome'] : '');
        }
        if ($rota === 'estado') {
            return $this->estado($metodo, $corpo, $origem, $host);
        }
        if ($rota === 'aviso') {
            return $this->aviso($get);
        }
        if ($metodo !== 'GET' && $metodo !== 'HEAD') {
            return $this->json(405, array('erro' => array('codigo' => 'metodo_nao_permitido', 'mensagem' => 'Só leitura.')));
        }

        try {
            $destino = Rotas::resolver($rota, $get);
            if ($destino === null) {
                return $this->json(404, array('erro' => array('codigo' => 'nao_encontrado', 'mensagem' => 'Rota desconhecida.')));
            }
            $dados = $this->cliente->get($destino[0], $destino[1]);

            return $this->json(200, $dados, array(
                'Cache-Control' => 'private, max-age=' . self::NAVEGADOR_SEGUNDOS,
                'X-Unobase-Origem' => (string) $this->cliente->origem(),
            ));
        } catch (ErroUnobase $e) {
            return $this->erro($e);
        }
    }

    private function erro(ErroUnobase $e): array
    {
        // Erros do pedido do visitante (datas, unidade que saiu do ar): ele pode corrigir.
        if (in_array($e->status(), array(404, 422), true)) {
            $erro = array('codigo' => $e->codigo(), 'mensagem' => $e->getMessage());
            if (isset($e->dados()['campos'])) {
                $erro['campos'] = $e->dados()['campos'];
            }

            return $this->json($e->status(), array('erro' => $erro));
        }
        // Chave, plano, conexão: não é problema do visitante, e o detalhe não é para ele.
        error_log(sprintf('[unobase] %s (HTTP %d): %s%s', $e->codigo(), $e->status(), $e->getMessage(),
            isset($e->dados()['request_id']) ? ' request_id=' . $e->dados()['request_id'] : ''));

        return $this->json(503, array('erro' => array('codigo' => 'indisponivel', 'mensagem' => 'As informações estão indisponíveis no momento. Tente de novo em instantes.')),
            array('Retry-After' => '60'));
    }

    /** O Unobase avisou (galeria mudou): confere a assinatura, responde na hora e o trabalho fica para depois. */
    private function aviso(array $get): array
    {
        $evento = $this->cliente->conferirAviso($get);
        if ($evento === null) {
            return $this->json(401, array('erro' => array('codigo' => 'aviso_invalido', 'mensagem' => 'Aviso não reconhecido.')),
                array('Cache-Control' => 'no-store'));
        }
        if ($this->aoAviso) {
            call_user_func($this->aoAviso, $evento);
        }

        return $this->json(200, array('ok' => true), array('Cache-Control' => 'no-store'));
    }

    private function arquivo(string $nome): array
    {
        $caminho = $this->pastaArquivos . '/' . $nome;
        if (!isset(self::ARQUIVOS[$nome]) || !is_file($caminho)) {
            return array(404, array('Content-Type' => 'text/plain; charset=utf-8'), 'Arquivo não encontrado.');
        }

        return array(200, array(
            'Content-Type' => self::ARQUIVOS[$nome],
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ), (string) file_get_contents($caminho));
    }

    private function estado(string $metodo, string $corpo, string $origem, string $host): array
    {
        if ($metodo !== 'POST') {
            return $this->json(405, array('erro' => array('codigo' => 'metodo_nao_permitido', 'mensagem' => 'Use POST.')));
        }
        // Só o próprio site grava a busca do visitante.
        if ($origem !== '' && parse_url($origem, PHP_URL_HOST) !== preg_replace('/:\d+$/', '', $host)) {
            return $this->json(403, array('erro' => array('codigo' => 'origem_invalida', 'mensagem' => 'Origem não permitida.')));
        }
        $dados = json_decode(substr($corpo, 0, 2000), true);
        $estado = $this->sessao ? Estado::gravarNaSessao(is_array($dados) ? $dados : array()) : Estado::limpar(is_array($dados) ? $dados : array());

        return $this->json(200, array('estado' => $estado), array('Cache-Control' => 'no-store'));
    }

    private function json(int $status, array $dados, array $cabecalhos = array()): array
    {
        return array($status, $cabecalhos + array('Content-Type' => 'application/json; charset=utf-8', 'X-Content-Type-Options' => 'nosniff'),
            json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
