<?php

namespace UnobaseWp;

use Unobase\Conector\DestinoFotos;
use Unobase\Conector\ErroUnobase;

defined('ABSPATH') || exit;

/**
 * As fotos cadastradas no Unobase vão para a Biblioteca de mídia (o WordPress gera os tamanhos de sempre). Cada uma
 * leva o meta _unobase_foto_id; a ref devolvida ao Unobase é o ID do anexo, e o plugin só apaga anexos com esse meta.
 * As originais (sem marca d'água) ficam em uploads/unobase-originais, com o acesso negado.
 */
final class DestinoMidia implements DestinoFotos
{
    const META = '_unobase_foto_id';
    const META_ORIGINAL = '_unobase_original';
    const PASTA_ORIGINAIS = 'unobase-originais';
    const PREFIXO_ORIGINAL = 'original-';

    public function guardar(array $foto, string $conteudo, string $original): array
    {
        $id = (int) $foto['id'];
        $existente = self::anexo($id);
        if ($existente) {
            // Já baixada (o Unobase não recebeu a confirmação da última vez): a mesma, sem duplicar.
            return array('url' => (string) wp_get_attachment_url($existente), 'ref' => (string) $existente);
        }
        $tipo = isset($foto['tipo']) ? (string) $foto['tipo'] : '';
        $dono = isset($foto[$tipo . '_id']) ? (int) $foto[$tipo . '_id'] : 0;
        if (!in_array($tipo, array('unidade', 'empreendimento'), true) || $dono < 1) {
            throw new ErroUnobase('foto_invalida', 'O Unobase mandou uma foto sem unidade ou empreendimento.', 0);
        }
        $nome = self::nome(isset($foto['foto']['nome']) ? (string) $foto['foto']['nome'] : '');

        $enviado = wp_upload_bits($id . '-' . $nome . '.jpg', null, $conteudo);
        if (!empty($enviado['error'])) {
            throw new ErroUnobase('pasta_fotos', 'O WordPress não gravou a foto: ' . $enviado['error'], 0);
        }
        $titulo = $tipo === 'unidade' && !empty($foto['referencia']) ? 'Unidade ' . $foto['referencia'] : ucfirst($tipo) . ' ' . $dono;
        $anexo = wp_insert_attachment(array(
            'post_mime_type' => 'image/jpeg',
            'post_title' => $titulo,
            'post_status' => 'inherit',
        ), $enviado['file'], 0, true);
        if (is_wp_error($anexo) || !$anexo) {
            @unlink($enviado['file']);
            throw new ErroUnobase('pasta_fotos', 'O WordPress não criou o anexo da foto ' . $id . '.', 0);
        }
        update_post_meta($anexo, self::META, $id);
        update_post_meta($anexo, '_unobase_' . $tipo . '_id', $dono);

        $extensao = strtolower(pathinfo(isset($foto['original']['nome']) ? (string) $foto['original']['nome'] : '', PATHINFO_EXTENSION));
        $caminhoOriginal = self::pastaOriginais() . '/' . $tipo . 's/' . $dono . '/' . self::PREFIXO_ORIGINAL . $anexo . '-' . $nome
            . '.' . (preg_match('/^[a-z0-9]{1,5}$/', $extensao) ? $extensao : 'jpg');
        if (!wp_mkdir_p(dirname($caminhoOriginal)) || @file_put_contents($caminhoOriginal, $original) !== strlen($original)) {
            wp_delete_attachment($anexo, true);
            throw new ErroUnobase('pasta_fotos', 'Não foi possível gravar a original em ' . dirname($caminhoOriginal) . ': confira as permissões.', 0);
        }
        update_post_meta($anexo, self::META_ORIGINAL, $caminhoOriginal);

        if (!function_exists('wp_generate_attachment_metadata')) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }
        wp_update_attachment_metadata($anexo, wp_generate_attachment_metadata($anexo, $enviado['file']));

        return array('url' => (string) wp_get_attachment_url($anexo), 'ref' => (string) $anexo);
    }

    public function apagar(string $ref): void
    {
        $anexo = ctype_digit($ref) ? (int) $ref : 0;
        if ($anexo < 1 || !get_post_meta($anexo, self::META, true)) {
            return; // só anexos que vieram do Unobase
        }
        $original = (string) get_post_meta($anexo, self::META_ORIGINAL, true);
        if ($original !== '' && strpos(realpath($original) ?: '', realpath(self::pastaOriginais()) ?: "\0") === 0) {
            @unlink($original);
        }
        wp_delete_attachment($anexo, true);
    }

    /** O anexo que já guarda esta foto do Unobase, se houver. */
    private static function anexo(int $fotoId): int
    {
        $ids = get_posts(array(
            'post_type' => 'attachment', 'post_status' => 'any', 'fields' => 'ids', 'numberposts' => 1,
            'meta_key' => self::META, 'meta_value' => $fotoId, 'suppress_filters' => true,
        ));

        return $ids ? (int) $ids[0] : 0;
    }

    /** uploads/unobase-originais, com o acesso negado (Apache; no nginx, bloqueie o caminho na configuração). */
    public static function pastaOriginais(): string
    {
        $uploads = wp_upload_dir(null, false);
        $pasta = rtrim($uploads['basedir'], '/\\') . '/' . self::PASTA_ORIGINAIS;
        if (wp_mkdir_p($pasta)) {
            if (!is_file($pasta . '/.htaccess')) {
                @file_put_contents($pasta . '/.htaccess', "Require all denied\nDeny from all\n");
            }
            if (!is_file($pasta . '/index.php')) {
                @file_put_contents($pasta . '/index.php', "<?php\n// Sem acesso.\n");
            }
        }

        return $pasta;
    }

    private static function nome(string $nome): string
    {
        $base = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', pathinfo($nome, PATHINFO_FILENAME)), '-');

        return $base !== '' ? substr($base, 0, 100) : 'foto';
    }
}
