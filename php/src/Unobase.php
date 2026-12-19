<?php

namespace Unobase\Conector;

/**
 * Conector do Unobase Imóveis para sites em PHP. Uso:
 *
 *   // unobase.php, na raiz do site (o ponto local que os componentes chamam):
 *   require __DIR__ . '/unobase/autoload.php';
 *   Unobase\Conector\Unobase::configurar();      // lê UNOBASE_ENDERECO e UNOBASE_CHAVE do ambiente
 *   Unobase\Conector\Unobase::atender();
 *
 *   // no <head> de cada página:
 *   <?= Unobase\Conector\Unobase::cabecalho(['tema' => 'tailwind']) ?>
 *
 * Dados no servidor (ex.: montar a página da unidade em PHP): Unobase::api()->get('/unidades/12').
 */
final class Unobase
{
    const VERSAO = '1.1.0';

    const TEMAS = array('tailwind', 'bootstrap4', 'bootstrap5');

    /** Nomes padrão dos parâmetros no endereço (os mesmos do site da ABN: ?de=&ate=). */
    const PARAMETROS = array(
        'entrada' => 'de', 'saida' => 'ate', 'adultos' => 'adultos', 'criancas' => 'criancas',
        'quartos' => 'quartos', 'empreendimento' => 'empreendimento', 'referencia' => 'referencia', 'unidade' => 'unidade',
    );

    /** @var array|null */
    private static $config;

    /** @var Cliente|null */
    private static $cliente;

    /**
     * Opções (todas opcionais):
     *  - endereco: endereço da imobiliária no Unobase (padrão: variável de ambiente UNOBASE_ENDERECO);
     *  - chave: a chave de API (padrão: UNOBASE_CHAVE). Nunca a coloque no código versionado;
     *  - rota: endereço do ponto local no site (padrão /unobase.php);
     *  - tema: tailwind, bootstrap4 ou bootstrap5 (padrão tailwind);
     *  - parametros: nomes dos parâmetros do endereço no seu site (padrão Unobase::PARAMETROS);
     *  - links: modelos de link, ex.: ['unidade' => '/imovel.php?unidade={id}', 'busca' => '/busca.php', 'reservar' => 'https://wa.me/55...?text=...'];
     *  - sessao: guardar a busca em $_SESSION['unobase'] (padrão true);
     *  - pasta_cache: onde guardar as respostas (padrão: pasta temporária do sistema);
     *  - curl: opções extras do curl (ex.: proxy de saída da hospedagem);
     *  - fotos_pasta, fotos_url: para a imobiliária cadastrar as fotos no Unobase e o site guardá-las (pasta pública
     *    do site e o endereço dela; veja sincronizarFotos). fotos_originais: pasta das originais, fora da pública
     *    (padrão: {fotos_pasta}/../unobase-originais). fotos_destino: outro DestinoFotos no lugar da pasta.
     */
    public static function configurar(array $opcoes = array()): void
    {
        $endereco = isset($opcoes['endereco']) ? $opcoes['endereco'] : (string) getenv('UNOBASE_ENDERECO');
        $config = array(
            'endereco' => rtrim(trim($endereco), '/'),
            'chave' => trim(isset($opcoes['chave']) ? $opcoes['chave'] : (string) getenv('UNOBASE_CHAVE')),
            'rota' => isset($opcoes['rota']) ? $opcoes['rota'] : '/unobase.php',
            'tema' => isset($opcoes['tema']) && in_array($opcoes['tema'], self::TEMAS, true) ? $opcoes['tema'] : 'tailwind',
            'parametros' => (isset($opcoes['parametros']) ? $opcoes['parametros'] : array()) + self::PARAMETROS,
            'links' => isset($opcoes['links']) ? $opcoes['links'] : array(),
            'sessao' => isset($opcoes['sessao']) ? (bool) $opcoes['sessao'] : true,
            'pasta_cache' => isset($opcoes['pasta_cache']) ? $opcoes['pasta_cache']
                : rtrim(sys_get_temp_dir(), '/\\') . '/unobase-' . substr(sha1($endereco . __DIR__), 0, 12),
            'curl' => isset($opcoes['curl']) ? $opcoes['curl'] : array(),
            'cache' => isset($opcoes['cache']) && $opcoes['cache'] instanceof Cache ? $opcoes['cache'] : null,
            'transporte' => isset($opcoes['transporte']) && $opcoes['transporte'] instanceof Transporte ? $opcoes['transporte'] : null,
            'fotos_pasta' => isset($opcoes['fotos_pasta']) ? (string) $opcoes['fotos_pasta'] : (string) getenv('UNOBASE_FOTOS_PASTA'),
            'fotos_url' => isset($opcoes['fotos_url']) ? (string) $opcoes['fotos_url'] : (string) getenv('UNOBASE_FOTOS_URL'),
            'fotos_originais' => isset($opcoes['fotos_originais']) ? (string) $opcoes['fotos_originais'] : (string) getenv('UNOBASE_FOTOS_ORIGINAIS'),
            'fotos_destino' => isset($opcoes['fotos_destino']) && $opcoes['fotos_destino'] instanceof DestinoFotos ? $opcoes['fotos_destino'] : null,
        );
        self::$config = $config;
        self::$cliente = null;
    }

    public static function config(string $nome)
    {
        self::exigirConfiguracao();

        return self::$config[$nome];
    }

    /** O cliente da API, para usar os dados no servidor: Unobase::api()->get('/unidades', ['quartos' => 2]). */
    public static function api(): Cliente
    {
        self::exigirConfiguracao();
        if (!self::$cliente) {
            self::$cliente = new Cliente(self::$config['endereco'], self::$config['chave'],
                self::$config['cache'] ?: new CacheArquivo(self::$config['pasta_cache']), self::transporte());
        }

        return self::$cliente;
    }

    /** Responde a chamada do navegador ao ponto local (o arquivo unobase.php do site). */
    public static function atender(): void
    {
        $resposta = self::proxy()->atender(
            $_GET,
            isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET',
            (string) file_get_contents('php://input'),
            isset($_SERVER['HTTP_ORIGIN']) ? (string) $_SERVER['HTTP_ORIGIN'] : '',
            isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : ''
        );
        http_response_code($resposta[0]);
        foreach ($resposta[1] as $nome => $valor) {
            header($nome . ': ' . $valor);
        }
        echo $resposta[2];
    }

    public static function proxy(): Proxy
    {
        return new Proxy(self::api(), self::pastaArquivos(), (bool) self::config('sessao'));
    }

    /**
     * As tags do <head>: CSS do tema, configuração e o script dos componentes. Opções: as mesmas de configurar()
     * (tema, links, parametros) para esta página, 'estado' (busca inicial; padrão: endereço + sessão) e 'nonce'
     * (para sites com Content-Security-Policy: o nonce do script vai nas duas tags <script>).
     */
    public static function cabecalho(array $opcoes = array()): string
    {
        $config = self::configuracaoNavegador($opcoes);
        $url = function ($nome) {
            $separador = strpos(self::$config['rota'], '?') === false ? '?' : '&';

            return htmlspecialchars(self::$config['rota'] . $separador . 'r=arquivo&nome=' . $nome . '&v=' . self::VERSAO, ENT_QUOTES, 'UTF-8');
        };

        $nonce = isset($opcoes['nonce']) && $opcoes['nonce'] !== '' ? ' nonce="' . htmlspecialchars((string) $opcoes['nonce'], ENT_QUOTES, 'UTF-8') . '"' : '';

        return '<link rel="stylesheet" href="' . $url('unobase-' . $config['tema'] . '.css') . '">' . "\n"
            . '<script' . $nonce . '>' . self::scriptConfiguracao($config) . '</script>' . "\n"
            . '<script' . $nonce . ' defer src="' . $url('unobase.js') . '"></script>' . "\n";
    }

    /** O window.UnobaseConfig dos componentes (o plugin do WordPress usa isto com o wp_enqueue_script). */
    public static function configuracaoNavegador(array $opcoes = array()): array
    {
        self::exigirConfiguracao();
        $tema = isset($opcoes['tema']) && in_array($opcoes['tema'], self::TEMAS, true) ? $opcoes['tema'] : self::$config['tema'];
        $parametros = (isset($opcoes['parametros']) ? $opcoes['parametros'] : array()) + self::$config['parametros'];

        return array(
            'versao' => self::VERSAO,
            'rota' => self::$config['rota'],
            'tema' => $tema,
            'parametros' => $parametros,
            'links' => (isset($opcoes['links']) ? $opcoes['links'] : array()) + self::$config['links'],
            'sessao' => (bool) self::$config['sessao'],
            'estado' => isset($opcoes['estado']) ? Estado::limpar($opcoes['estado']) : self::estado($parametros),
        );
    }

    /** "window.UnobaseConfig = {...};", seguro dentro de <script> (sem </script> nem aspas soltas). */
    public static function scriptConfiguracao(array $config): string
    {
        return 'window.UnobaseConfig = ' . json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';';
    }

    /** A busca atual do visitante: parâmetros do endereço > sessão (para montar páginas no servidor). */
    public static function estado(?array $parametros = null): array
    {
        self::exigirConfiguracao();

        return Estado::atual($_GET, $parametros ?: self::$config['parametros'], (bool) self::$config['sessao']);
    }

    /**
     * Testar conexão (página de diagnóstico ou bin/unobase-testar). Na chave nova, é a chamada que a instala.
     * Com as fotos configuradas, já sincroniza as fotos (um passo a mais, que não muda o resultado da conexão).
     */
    public static function testarConexao(): array
    {
        self::exigirConfiguracao();
        $resultado = Diagnostico::executar(self::$config['endereco'], self::$config['chave'], self::transporte());
        if ($resultado['ok'] && self::fotosConfiguradas()) {
            try {
                $fotos = self::sincronizarFotos();
                $resultado['passos'][] = array('passo' => 'Fotos', 'ok' => !$fotos['falhas'], 'detalhe' => self::resumoFotos($fotos));
            } catch (ErroUnobase $e) {
                $resultado['passos'][] = array('passo' => 'Fotos', 'ok' => false, 'detalhe' => $e->getMessage());
            }
        }

        return $resultado;
    }

    /** As fotos estão configuradas (fotos_pasta + fotos_url, ou fotos_destino)? */
    public static function fotosConfiguradas(): bool
    {
        self::exigirConfiguracao();

        return self::$config['fotos_destino'] !== null || (self::$config['fotos_pasta'] !== '' && self::$config['fotos_url'] !== '');
    }

    /**
     * Baixa as fotos novas cadastradas no Unobase e apaga as excluídas lá (cron: bin/unobase-sincronizar, a cada
     * 5 minutos). A chave precisa da permissão "Fotos" (fotos.sincronizar).
     *
     * @throws ErroUnobase fotos não configuradas, ou não deu para ler a fila
     */
    public static function sincronizarFotos(int $limite = Fotos::LIMITE): array
    {
        if (!self::fotosConfiguradas()) {
            throw new ErroUnobase('fotos_sem_pasta', 'Configure fotos_pasta e fotos_url (ou UNOBASE_FOTOS_PASTA e UNOBASE_FOTOS_URL) para o site guardar as fotos.', 0);
        }
        $destino = self::$config['fotos_destino']
            ?: new DestinoPasta(self::$config['fotos_pasta'], self::$config['fotos_url'], self::$config['fotos_originais'] ?: null);

        return (new Fotos(self::api(), $destino))->sincronizar($limite);
    }

    /** "2 baixadas, 1 apagada..." para mostrar ao freelancer. */
    public static function resumoFotos(array $fotos): string
    {
        $texto = sprintf('%d baixada(s), %d apagada(s), %d cancelada(s) no Unobase.', $fotos['baixadas'], $fotos['apagadas'], $fotos['canceladas']);
        foreach ($fotos['falhas'] as $falha) {
            $texto .= ' Foto ' . $falha['id'] . ': ' . $falha['mensagem'];
        }

        return $texto;
    }

    public static function pastaArquivos(): string
    {
        return dirname(__DIR__) . '/dist';
    }

    private static function transporte(): Transporte
    {
        return self::$config['transporte'] ?: new TransporteCurl(self::$config['curl']);
    }

    private static function exigirConfiguracao(): void
    {
        if (self::$config === null) {
            self::configurar();
        }
    }
}
