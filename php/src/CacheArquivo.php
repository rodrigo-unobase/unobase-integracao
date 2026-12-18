<?php

namespace Unobase\Conector;

/** Cache em arquivos numa pasta fora do alcance do navegador (padrão: a pasta temporária do sistema). */
final class CacheArquivo implements Cache
{
    /** @var string */
    private $pasta;

    public function __construct(string $pasta)
    {
        $this->pasta = rtrim($pasta, '/\\');
    }

    public function ler(string $chave)
    {
        $arquivo = $this->arquivo($chave);
        if (!is_file($arquivo)) {
            return null;
        }
        $dados = json_decode((string) @file_get_contents($arquivo), true);

        return is_array($dados) && isset($dados['expira_arquivo']) && $dados['expira_arquivo'] >= time() ? $dados : null;
    }

    public function gravar(string $chave, array $entrada, int $segundos): void
    {
        if (!is_dir($this->pasta) && !@mkdir($this->pasta, 0700, true) && !is_dir($this->pasta)) {
            return; // sem cache, mas o site continua funcionando
        }
        $entrada['expira_arquivo'] = time() + $segundos;
        $temporario = $this->arquivo($chave) . '.' . bin2hex(random_bytes(4));
        if (@file_put_contents($temporario, json_encode($entrada)) !== false) {
            @rename($temporario, $this->arquivo($chave));
        }
    }

    private function arquivo(string $chave): string
    {
        return $this->pasta . '/' . sha1($chave) . '.json';
    }
}
