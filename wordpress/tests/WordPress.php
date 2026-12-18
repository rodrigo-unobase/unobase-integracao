<?php

// Simulação mínima das funções do WordPress que o plugin usa (o suficiente para os testes; não é o WordPress).
define('ABSPATH', __DIR__ . '/');

function wp_teste_reiniciar(): void
{
    $GLOBALS['wp_teste'] = array(
        'opcoes' => array(), 'autoload' => array(), 'transients' => array(), 'salt' => 'salt-de-teste',
        'registrados' => array(), 'enfileirados' => array(), 'inline' => array(), 'http' => array(), 'chamadas' => array(),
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
