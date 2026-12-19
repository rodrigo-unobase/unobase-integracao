<?php

namespace Unobase\Conector;

/**
 * Guarda as fotos numa pasta pública do site e as originais numa pasta que o visitante não acessa:
 *   {pasta}/unidades/12/{id}-{nome}.jpg              ->  {url}/unidades/12/{id}-{nome}.jpg
 *   {originais}/unidades/12/original-{id}-{nome}.*
 * A ref devolvida ao Unobase é o caminho relativo (unidades/12/{id}-{nome}.jpg).
 */
final class DestinoPasta implements DestinoFotos
{
    const PREFIXO_ORIGINAL = 'original-';

    const REF = '#^(unidades|empreendimentos)/\d+/[A-Za-z0-9][A-Za-z0-9._-]*$#';

    /** @var string */
    private $pasta;

    /** @var string */
    private $url;

    /** @var string */
    private $originais;

    /**
     * @param  string  $pasta  pasta pública (ex.: __DIR__ . '/fotos/unobase')
     * @param  string  $url  endereço dessa pasta (ex.: https://www.site.com.br/fotos/unobase)
     * @param  string|null  $originais  pasta das originais, de preferência fora da pasta pública (padrão: {pasta}/../unobase-originais)
     */
    public function __construct(string $pasta, string $url, ?string $originais = null)
    {
        $this->pasta = rtrim($pasta, '/\\');
        $this->url = rtrim($url, '/');
        $this->originais = rtrim($originais !== null && $originais !== '' ? $originais : dirname($this->pasta) . '/unobase-originais', '/\\');
    }

    public function guardar(array $foto, string $conteudo, string $original): array
    {
        $tipo = isset($foto['tipo']) ? (string) $foto['tipo'] : '';
        $dono = isset($foto[$tipo . '_id']) ? (int) $foto[$tipo . '_id'] : 0;
        if (!in_array($tipo, array('unidade', 'empreendimento'), true) || $dono < 1) {
            throw new ErroUnobase('foto_invalida', 'O Unobase mandou uma foto sem unidade ou empreendimento.', 0);
        }
        $nome = self::nome(isset($foto['foto']['nome']) ? (string) $foto['foto']['nome'] : '', 'jpg');
        $ref = $tipo . 's/' . $dono . '/' . (int) $foto['id'] . '-' . $nome;
        $extensaoOriginal = strtolower(pathinfo(isset($foto['original']['nome']) ? (string) $foto['original']['nome'] : '', PATHINFO_EXTENSION));
        $extensaoOriginal = preg_match('/^[a-z0-9]{1,5}$/', $extensaoOriginal) ? $extensaoOriginal : 'jpg';

        $this->protegerOriginais();
        $this->gravar($this->pasta . '/' . $ref, $conteudo);
        $this->gravar($this->caminhoOriginal($ref) . '.' . $extensaoOriginal, $original);

        return array('url' => $this->url . '/' . $ref, 'ref' => $ref);
    }

    public function apagar(string $ref): void
    {
        if (!preg_match(self::REF, $ref) || strpos($ref, '..') !== false) {
            return; // não é uma ref desta pasta: nunca apaga fora dela
        }
        if (is_file($this->pasta . '/' . $ref)) {
            @unlink($this->pasta . '/' . $ref);
        }
        foreach (glob($this->caminhoOriginal($ref) . '.*') ?: array() as $arquivo) {
            @unlink($arquivo);
        }
    }

    /** {originais}/unidades/12/original-{id}-{nome sem extensão} */
    private function caminhoOriginal(string $ref): string
    {
        return $this->originais . '/' . dirname($ref) . '/' . self::PREFIXO_ORIGINAL . pathinfo($ref, PATHINFO_FILENAME);
    }

    private static function nome(string $nome, string $extensao): string
    {
        $base = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', pathinfo($nome, PATHINFO_FILENAME)), '-.');

        return ($base !== '' ? substr($base, 0, 100) : 'foto') . '.' . $extensao;
    }

    private function gravar(string $caminho, string $conteudo): void
    {
        $pasta = dirname($caminho);
        if (!is_dir($pasta) && !@mkdir($pasta, 0755, true) && !is_dir($pasta)) {
            throw new ErroUnobase('pasta_fotos', 'Não foi possível criar a pasta ' . $pasta . ': confira as permissões.', 0);
        }
        $temporario = $caminho . '.tmp' . getmypid();
        if (@file_put_contents($temporario, $conteudo) !== strlen($conteudo) || !@rename($temporario, $caminho)) {
            @unlink($temporario);
            throw new ErroUnobase('pasta_fotos', 'Não foi possível gravar em ' . $pasta . ': confira as permissões e o espaço em disco.', 0);
        }
    }

    /** Se a pasta das originais ficar dentro da pasta pública, o Apache nega o acesso (no nginx, bloqueie na configuração). */
    private function protegerOriginais(): void
    {
        if (!is_dir($this->originais) && !@mkdir($this->originais, 0755, true) && !is_dir($this->originais)) {
            throw new ErroUnobase('pasta_fotos', 'Não foi possível criar a pasta ' . $this->originais . ': confira as permissões.', 0);
        }
        if (!is_file($this->originais . '/.htaccess')) {
            @file_put_contents($this->originais . '/.htaccess', "Require all denied\nDeny from all\n");
        }
        if (!is_file($this->originais . '/index.html')) {
            @file_put_contents($this->originais . '/index.html', '');
        }
    }
}
