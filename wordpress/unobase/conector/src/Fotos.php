<?php

namespace Unobase\Conector;

/**
 * Sincroniza as fotos que a imobiliária cadastrou no Unobase (fila GET /fotos/pendentes, escopo fotos.sincronizar):
 *  - "enviar": baixa a foto (com a marca d'água) e a original, confere o SHA-256, guarda no destino e confirma ao
 *    Unobase a URL pública. O Unobase passa a mostrar a foto por essa URL e apaga a cópia dele;
 *  - "apagar": a foto foi excluída no Unobase: apaga do destino e confirma.
 * Se o Unobase responder foto_nao_encontrada (a foto foi cancelada lá), o que já foi baixado é apagado.
 * Rode de tempos em tempos (cron: bin/unobase-sincronizar; WordPress: WP-Cron). Rodar duas vezes não duplica nada.
 */
final class Fotos
{
    const LIMITE = 50;

    /** @var Cliente */
    private $cliente;

    /** @var DestinoFotos */
    private $destino;

    public function __construct(Cliente $cliente, DestinoFotos $destino)
    {
        $this->cliente = $cliente;
        $this->destino = $destino;
    }

    /**
     * @return array{baixadas: int, apagadas: int, canceladas: int, falhas: array<int, array{id: int, codigo: string, mensagem: string}>}
     *
     * @throws ErroUnobase quando não deu para ler a fila (conexão, chave, escopo)
     */
    public function sincronizar(int $limite = self::LIMITE): array
    {
        $resultado = array('baixadas' => 0, 'apagadas' => 0, 'canceladas' => 0, 'falhas' => array());
        $pendentes = $this->cliente->get('/fotos/pendentes', array('limite' => max(1, min(100, $limite))));

        foreach (isset($pendentes['fotos']) && is_array($pendentes['fotos']) ? $pendentes['fotos'] : array() as $item) {
            $id = isset($item['id']) ? (int) $item['id'] : 0;
            if ($id < 1) {
                continue;
            }
            try {
                $resultado[$this->processar($id, $item)]++;
            } catch (ErroUnobase $e) {
                $resultado['falhas'][] = array('id' => $id, 'codigo' => $e->codigo(), 'mensagem' => $e->getMessage());
                if (self::geral($e)) {
                    break; // conexão, chave ou limite: as próximas falhariam igual
                }
            }
        }

        return $resultado;
    }

    /** @return string o contador a somar */
    private function processar(int $id, array $item): string
    {
        if (isset($item['acao']) && $item['acao'] === 'apagar') {
            if (!empty($item['ref'])) {
                $this->destino->apagar((string) $item['ref']);
            }
            $this->confirmar($id, array());

            return 'apagadas';
        }

        try {
            $foto = $this->baixar($id, 'foto', isset($item['foto']['sha256']) ? (string) $item['foto']['sha256'] : '');
            $original = $this->baixar($id, 'original', isset($item['original']['sha256']) ? (string) $item['original']['sha256'] : '');
        } catch (ErroUnobase $e) {
            if ($e->codigo() === 'foto_nao_encontrada') {
                return 'canceladas';
            }
            throw $e;
        }

        $guardada = $this->destino->guardar($item, $foto, $original);
        try {
            $this->confirmar($id, array('url' => $guardada['url'], 'ref' => $guardada['ref']));
        } catch (ErroUnobase $e) {
            if ($e->codigo() === 'foto_nao_encontrada') {
                $this->destino->apagar($guardada['ref']);

                return 'canceladas';
            }
            throw $e;
        }

        return 'baixadas';
    }

    private function baixar(int $id, string $versao, string $sha256): string
    {
        $arquivo = $this->cliente->baixar('/fotos/' . $id . '/arquivo', array('versao' => $versao));
        if ($sha256 === '' || !hash_equals(strtolower($sha256), hash('sha256', $arquivo['corpo']))) {
            throw new ErroUnobase('foto_corrompida', 'A foto ' . $id . ' (' . $versao . ') chegou incompleta. Ela será baixada de novo na próxima sincronização.', 0);
        }

        return $arquivo['corpo'];
    }

    private function confirmar(int $id, array $dados): void
    {
        $this->cliente->post('/fotos/' . $id . '/confirmar', $dados);
    }

    /** Erros que não são desta foto: sem conexão, chave/plano/escopo, limite por minuto, Unobase fora do ar. */
    private static function geral(ErroUnobase $e): bool
    {
        $status = $e->status();

        return in_array($status, array(401, 402, 403, 429), true) || $status >= 500
            || ($status === 0 && in_array($e->codigo(), array('sem_conexao', 'sem_curl', 'sem_envio'), true));
    }
}
