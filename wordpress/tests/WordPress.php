<?php

// Simulação mínima das funções do WordPress que o plugin usa (o suficiente para os testes; não é o WordPress).
define('ABSPATH', __DIR__ . '/');

function wp_teste_reiniciar(): void
{
    $GLOBALS['wp_teste'] = array(
        'opcoes' => array(), 'autoload' => array(), 'transients' => array(), 'salt' => 'salt-de-teste',
        'registrados' => array(), 'enfileirados' => array(), 'inline' => array(), 'http' => array(), 'chamadas' => array(),
        'anexos' => array(), 'meta' => array(), 'agenda' => array(), 'uploads' => isset($GLOBALS['wp_teste']['uploads']) ? $GLOBALS['wp_teste']['uploads'] : null,
    );
}
wp_teste_reiniciar();

class WP_Error
{
    private $mensagem;

    public function __construct(string $codigo, string $mensagem)
    {
        $this->mensagem = $mensagem;
    }

    public function get_error_message(): string
    {
        return $this->mensagem;
    }
}

class WP_REST_Request
{
    private $consulta;

    public function __construct(array $consulta)
    {
        $this->consulta = $consulta;
    }

    public function get_query_params(): array
    {
        return $this->consulta;
    }
}

class WP_REST_Response
{
    private $dados;
    private $status;
    private $cabecalhos = array();

    public function __construct($dados, int $status)
    {
        $this->dados = $dados;
        $this->status = $status;
    }

    public function header(string $nome, string $valor): void
    {
        $this->cabecalhos[$nome] = $valor;
    }

    public function get_status(): int
    {
        return $this->status;
    }

    public function get_data()
    {
        return $this->dados;
    }

    public function get_headers(): array
    {
        return $this->cabecalhos;
    }
}

function add_action(...$a): void {}
function add_filter(...$a): void {}
function add_shortcode(...$a): void {}
function apply_filters(string $nome, $valor)
{
    return $valor;
}
function is_admin(): bool
{
    return false;
}
function is_singular(): bool
{
    return false;
}
function get_post()
{
    return null;
}
function get_option(string $nome, $padrao = false)
{
    return array_key_exists($nome, $GLOBALS['wp_teste']['opcoes']) ? $GLOBALS['wp_teste']['opcoes'][$nome] : $padrao;
}
function update_option(string $nome, $valor, $autoload = null): bool
{
    $GLOBALS['wp_teste']['opcoes'][$nome] = $valor;
    $GLOBALS['wp_teste']['autoload'][$nome] = $autoload;

    return true;
}
function get_transient(string $nome)
{
    return isset($GLOBALS['wp_teste']['transients'][$nome]) ? $GLOBALS['wp_teste']['transients'][$nome]['valor'] : false;
}
function set_transient(string $nome, $valor, int $prazo): bool
{
    if (strlen($nome) > 172) {
        throw new Exception('nome de transient longo demais: ' . $nome);
    }
    $GLOBALS['wp_teste']['transients'][$nome] = array('valor' => $valor, 'prazo' => $prazo);

    return true;
}
function wp_salt(string $tipo = 'auth'): string
{
    return $GLOBALS['wp_teste']['salt'] . $tipo;
}
function rest_url(string $caminho): string
{
    return 'https://site.test/wp-json/' . $caminho;
}
function plugins_url(string $caminho, string $arquivo): string
{
    return 'https://site.test/wp-content/plugins/' . basename(dirname($arquivo)) . '/' . $caminho;
}
function get_post_status(int $id)
{
    return in_array($id, array(7, 8), true) ? 'publish' : false;
}
function get_permalink(int $id): string
{
    return array(7 => 'https://site.test/imoveis/', 8 => 'https://site.test/unidade/')[$id];
}
function add_query_arg(array $parametros, string $url): string
{
    return $url . (strpos($url, '?') === false ? '?' : '&') . urldecode(http_build_query($parametros));
}
function esc_attr(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}
function esc_url_raw(string $url, array $protocolos): string
{
    $url = str_replace(array('"', '<', '>', ' '), array('%22', '%3C', '%3E', '%20'), trim($url));
    if ($url !== '' && $url[0] === '/') {
        return $url;
    }
    $esquema = strtolower((string) parse_url($url, PHP_URL_SCHEME));

    return in_array($esquema, $protocolos, true) ? $url : '';
}
function wp_json_encode($dados, int $opcoes = 0)
{
    return json_encode($dados, $opcoes);
}
function wp_register_style(string $alca, string $url, array $dep, string $versao): void
{
    $GLOBALS['wp_teste']['registrados'][$alca] = array($url);
}
function wp_register_script(string $alca, string $url, array $dep, string $versao, $args): void
{
    $GLOBALS['wp_teste']['registrados'][$alca . '-js'] = array($url, $args);
}
function wp_add_inline_script(string $alca, string $codigo, string $posicao): void
{
    $GLOBALS['wp_teste']['inline'][$alca] = $codigo;
}
function wp_enqueue_style(string $alca): void
{
    $GLOBALS['wp_teste']['enfileirados'][] = $alca;
}
function wp_enqueue_script(string $alca): void
{
    $GLOBALS['wp_teste']['enfileirados'][] = $alca;
}
function wp_remote_get(string $url, array $args)
{
    $GLOBALS['wp_teste']['chamadas'][] = array('url' => $url, 'args' => $args);
    if (!$GLOBALS['wp_teste']['http']) {
        throw new Exception('chamada inesperada: ' . $url);
    }

    return array_shift($GLOBALS['wp_teste']['http']);
}
function is_wp_error($coisa): bool
{
    return $coisa instanceof WP_Error;
}
function wp_remote_retrieve_headers($resposta): array
{
    return $resposta['headers'];
}
function wp_remote_retrieve_response_code($resposta): int
{
    return $resposta['response']['code'];
}
function wp_remote_retrieve_body($resposta): string
{
    return $resposta['body'];
}

function register_deactivation_hook(...$a): void {}
function wp_remote_post(string $url, array $args)
{
    $GLOBALS['wp_teste']['chamadas'][] = array('url' => $url, 'args' => $args, 'metodo' => 'POST');
    if (!$GLOBALS['wp_teste']['http']) {
        throw new Exception('chamada inesperada: POST ' . $url);
    }

    return array_shift($GLOBALS['wp_teste']['http']);
}
function wp_date(string $formato, int $tempo): string
{
    return date($formato, $tempo);
}

// Agenda (WP-Cron)
function wp_next_scheduled(string $gancho)
{
    return isset($GLOBALS['wp_teste']['agenda'][$gancho]) ? $GLOBALS['wp_teste']['agenda'][$gancho]['quando'] : false;
}
function wp_schedule_event(int $quando, string $intervalo, string $gancho): bool
{
    $GLOBALS['wp_teste']['agenda'][$gancho] = array('quando' => $quando, 'intervalo' => $intervalo);

    return true;
}
function wp_clear_scheduled_hook(string $gancho): int
{
    unset($GLOBALS['wp_teste']['agenda'][$gancho]);

    return 1;
}

// Biblioteca de mídia (pasta de uploads temporária, criada pelo teste)
function wp_upload_dir($tempo = null, bool $criar = true): array
{
    return array('basedir' => $GLOBALS['wp_teste']['uploads'], 'baseurl' => 'https://site.test/wp-content/uploads');
}
function wp_mkdir_p(string $pasta): bool
{
    return is_dir($pasta) || mkdir($pasta, 0755, true);
}
function wp_upload_bits(string $nome, $nulo, string $conteudo): array
{
    $pasta = $GLOBALS['wp_teste']['uploads'] . '/2027/01';
    wp_mkdir_p($pasta);
    file_put_contents($pasta . '/' . $nome, $conteudo);

    return array('file' => $pasta . '/' . $nome, 'url' => 'https://site.test/wp-content/uploads/2027/01/' . $nome, 'error' => false);
}
function wp_insert_attachment(array $dados, string $arquivo, int $pai = 0, bool $erro = false)
{
    $id = 100 + count($GLOBALS['wp_teste']['anexos']);
    $GLOBALS['wp_teste']['anexos'][$id] = $dados + array('arquivo' => $arquivo);

    return $id;
}
function wp_generate_attachment_metadata(int $id, string $arquivo): array
{
    return array('file' => basename($arquivo));
}
function wp_update_attachment_metadata(int $id, array $meta): bool
{
    $GLOBALS['wp_teste']['anexos'][$id]['metadados'] = $meta;

    return true;
}
function wp_get_attachment_url(int $id)
{
    return isset($GLOBALS['wp_teste']['anexos'][$id]) ? str_replace($GLOBALS['wp_teste']['uploads'], 'https://site.test/wp-content/uploads', $GLOBALS['wp_teste']['anexos'][$id]['arquivo']) : false;
}
function wp_delete_attachment(int $id, bool $forcar = false)
{
    if (!isset($GLOBALS['wp_teste']['anexos'][$id])) {
        return false;
    }
    @unlink($GLOBALS['wp_teste']['anexos'][$id]['arquivo']);
    unset($GLOBALS['wp_teste']['anexos'][$id], $GLOBALS['wp_teste']['meta'][$id]);

    return true;
}
function update_post_meta(int $id, string $chave, $valor): bool
{
    $GLOBALS['wp_teste']['meta'][$id][$chave] = $valor;

    return true;
}
function get_post_meta(int $id, string $chave, bool $um = false)
{
    return isset($GLOBALS['wp_teste']['meta'][$id][$chave]) ? $GLOBALS['wp_teste']['meta'][$id][$chave] : '';
}
function get_posts(array $args): array
{
    $ids = array();
    foreach ($GLOBALS['wp_teste']['meta'] as $id => $meta) {
        if (isset($meta[$args['meta_key']]) && (string) $meta[$args['meta_key']] === (string) $args['meta_value']) {
            $ids[] = $id;
        }
    }

    return array_slice($ids, 0, $args['numberposts']);
}
