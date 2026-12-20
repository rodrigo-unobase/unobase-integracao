<?php

namespace UnobaseWp;

use Unobase\Conector\Chave;
use Unobase\Conector\Unobase;

defined('ABSPATH') || exit;

/** Configurações › Unobase: conexão (endereço e chave), Testar conexão, tema, páginas do site e a lista de shortcodes. */
final class Admin
{
    const PAGINA = 'unobase';

    public static function iniciar(): void
    {
        add_action('admin_menu', function () {
            add_options_page('Unobase Imóveis', 'Unobase', 'manage_options', self::PAGINA, array(self::class, 'tela'));
        });
        add_action('admin_post_unobase_salvar', array(self::class, 'salvar'));
        add_action('admin_post_unobase_testar', array(self::class, 'testar'));
        add_action('admin_post_unobase_limpar_cache', array(self::class, 'limparCache'));
        add_action('admin_post_unobase_sincronizar_fotos', array(self::class, 'sincronizarFotos'));
        add_filter('plugin_action_links_' . plugin_basename(UNOBASE_WP_ARQUIVO), function ($links) {
            array_unshift($links, '<a href="' . esc_url(self::url()) . '">Configurações</a>');

            return $links;
        });
        add_action('admin_notices', array(self::class, 'avisoSemConfiguracao'));
    }

    public static function url(array $extra = array()): string
    {
        return add_query_arg(array('page' => self::PAGINA) + $extra, admin_url('options-general.php'));
    }

    public static function avisoSemConfiguracao(): void
    {
        $tela = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$tela || $tela->id !== 'plugins' || !current_user_can('manage_options') || (Opcoes::endereco() && Opcoes::temChave())) {
            return;
        }
        echo '<div class="notice notice-warning"><p><strong>Unobase Imóveis:</strong> falta ligar o site ao Unobase. '
            . '<a href="' . esc_url(self::url()) . '">Informe o endereço e a chave</a>.</p></div>';
    }

    public static function salvar(): void
    {
        self::exigirPermissao('unobase_salvar');
        $p = wp_unslash($_POST);
        $tema = isset($p['tema']) && in_array($p['tema'], Unobase::TEMAS, true) ? $p['tema'] : 'tailwind';
        $erros = array();

        $endereco = isset($p['endereco']) ? untrailingslashit(trim((string) $p['endereco'])) : '';
        if ($endereco !== '' && !self::enderecoValido($endereco)) {
            $erros[] = 'Endereço do Unobase: use só o endereço da imobiliária, ex.: https://imobiliaria.unobase.com.br (sem caminho).';
            $endereco = (string) Opcoes::get('endereco');
        }
        Opcoes::salvar(array(
            'endereco' => $endereco,
            'tema' => $tema,
            'pagina_imoveis' => isset($p['pagina_imoveis']) ? absint($p['pagina_imoveis']) : 0,
            'pagina_unidade' => isset($p['pagina_unidade']) ? absint($p['pagina_unidade']) : 0,
            'link_reservar' => isset($p['link_reservar']) ? self::modeloDeLink((string) $p['link_reservar']) : '',
            'todas_paginas' => !empty($p['todas_paginas']),
            'fotos' => !empty($p['fotos']),
        ));
        Fotos::agendar();

        $chave = isset($p['chave']) ? trim((string) $p['chave']) : '';
        if ($chave !== '' && !Opcoes::chaveNoWpConfig()) {
            if (Chave::valida($chave)) {
                Opcoes::salvarChave($chave);
            } else {
                $erros[] = 'Chave: copie a chave inteira (unb_live_..._...), como apareceu no Unobase. A chave anterior foi mantida.';
            }
        }
        if (!empty($p['apagar_chave']) && !Opcoes::chaveNoWpConfig()) {
            Opcoes::salvarChave('');
        }
        Opcoes::limparCache();

        self::voltar($erros ? array('erro' => implode(' ', $erros)) : array('ok' => 'Configurações salvas.'));
    }

    public static function testar(): void
    {
        self::exigirPermissao('unobase_testar');
        Plugin::conector();
        $resultado = Unobase::testarConexao();
        set_transient('unobase_teste_' . get_current_user_id(), $resultado, 300);
        self::voltar(array('teste' => 1));
    }

    public static function sincronizarFotos(): void
    {
        self::exigirPermissao('unobase_sincronizar_fotos');
        $ultima = Fotos::sincronizar();
        self::voltar($ultima['ok'] ? array('ok' => 'Fotos: ' . $ultima['resumo']) : array('erro' => 'Fotos: ' . $ultima['resumo']));
    }

    public static function limparCache(): void
    {
        self::exigirPermissao('unobase_limpar_cache');
        Opcoes::limparCache();
        self::voltar(array('ok' => 'Cache limpo: as próximas visitas buscam os dados de novo no Unobase.'));
    }

    public static function tela(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $o = Opcoes::todas();
        $teste = !empty($_GET['teste']) ? get_transient('unobase_teste_' . get_current_user_id()) : null;
        $mensagem = function ($chave) {
            return isset($_GET[$chave]) ? sanitize_text_field(wp_unslash($_GET[$chave])) : '';
        };
        $chaveAtual = Opcoes::chave();
        ?>
        <div class="wrap">
            <h1>Unobase Imóveis</h1>
            <p>Mostra no site as unidades, os dias livres e os preços da imobiliária no Unobase. Os dados passam pelo servidor do site, que guarda a chave: o navegador do visitante nunca a vê.</p>

            <?php if ($mensagem('ok')) : ?>
                <div class="notice notice-success is-dismissible"><p><?php echo esc_html($mensagem('ok')); ?></p></div>
            <?php endif; ?>
            <?php if ($mensagem('erro')) : ?>
                <div class="notice notice-error"><p><?php echo esc_html($mensagem('erro')); ?></p></div>
            <?php endif; ?>
            <?php if (is_array($teste)) : ?>
                <div class="notice <?php echo $teste['ok'] ? 'notice-success' : 'notice-error'; ?>">
                    <p><strong><?php echo esc_html($teste['mensagem']); ?></strong></p>
                    <ul style="list-style:none;margin-left:0">
                        <?php foreach ($teste['passos'] as $passo) : ?>
                            <li><?php echo $passo['ok'] ? '✅' : '❌'; ?> <strong><?php echo esc_html($passo['passo']); ?>:</strong> <?php echo esc_html($passo['detalhe']); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="unobase_salvar">
                <?php wp_nonce_field('unobase_salvar'); ?>

                <h2>Conexão</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="unobase-endereco">Endereço do Unobase</label></th>
                        <td>
                            <?php if (Opcoes::enderecoNoWpConfig()) : ?>
                                <code><?php echo esc_html(Opcoes::endereco()); ?></code>
                                <p class="description">Definido no <code>wp-config.php</code> (<code>UNOBASE_ENDERECO</code>).</p>
                            <?php else : ?>
                                <input type="url" id="unobase-endereco" name="endereco" class="regular-text" value="<?php echo esc_attr($o['endereco']); ?>" placeholder="https://imobiliaria.unobase.com.br">
                                <p class="description">O endereço da imobiliária no Unobase, como aparece na tela Chaves de API.</p>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="unobase-chave">Chave de API</label></th>
                        <td>
                            <?php if (Opcoes::chaveNoWpConfig()) : ?>
                                <code><?php echo esc_html(Chave::valida($chaveAtual) ? Chave::id($chaveAtual) . '_…' : 'inválida'); ?></code>
                                <p class="description">Definida no <code>wp-config.php</code> (<code>UNOBASE_CHAVE</code>).</p>
                            <?php else : ?>
                                <input type="password" id="unobase-chave" name="chave" class="regular-text" value="" autocomplete="new-password"
                                       placeholder="<?php echo esc_attr($chaveAtual !== '' ? 'Guardada (' . (Chave::valida($chaveAtual) ? Chave::id($chaveAtual) : 'inválida') . '). Em branco = manter.' : 'unb_live_…'); ?>">
                                <?php if ($chaveAtual !== '') : ?>
                                    <label style="margin-left:.5rem"><input type="checkbox" name="apagar_chave" value="1"> apagar a chave guardada</label>
                                <?php endif; ?>
                                <p class="description">
                                    A imobiliária gera a chave no Unobase (Configurações › Integrações › Chaves de API) e ela aparece uma vez só.
                                    Guardada aqui, fica cifrada. Mais seguro: <code>define('UNOBASE_CHAVE', 'unb_live_…');</code> no <code>wp-config.php</code>.
                                </p>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>

                <h2>Visual e páginas</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="unobase-tema">Tema dos componentes</label></th>
                        <td>
                            <select id="unobase-tema" name="tema">
                                <?php foreach (array('tailwind' => 'Tailwind (visual próprio, funciona em qualquer tema)', 'bootstrap5' => 'Bootstrap 5 (usa o Bootstrap do tema do site)', 'bootstrap4' => 'Bootstrap 4 (usa o Bootstrap do tema do site)') as $valor => $rotulo) : ?>
                                    <option value="<?php echo esc_attr($valor); ?>" <?php selected($o['tema'], $valor); ?>><?php echo esc_html($rotulo); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">Bootstrap só se o tema do site já carrega o Bootstrap. A cor principal muda com o CSS <code>:root { --unobase-cor: #0a7; }</code>.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="unobase-imoveis">Página de imóveis</label></th>
                        <td>
                            <?php wp_dropdown_pages(array('name' => 'pagina_imoveis', 'id' => 'unobase-imoveis', 'selected' => (int) $o['pagina_imoveis'], 'show_option_none' => '— escolha —', 'option_none_value' => '0')); ?>
                            <p class="description">A página com <code>[unobase_listagem]</code>. As buscas das outras páginas levam para ela.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="unobase-unidade">Página da unidade</label></th>
                        <td>
                            <?php wp_dropdown_pages(array('name' => 'pagina_unidade', 'id' => 'unobase-unidade', 'selected' => (int) $o['pagina_unidade'], 'show_option_none' => '— escolha —', 'option_none_value' => '0')); ?>
                            <p class="description">Uma página só para todas as unidades, com <code>[unobase_galeria]</code>, <code>[unobase_calendario]</code> e <code>[unobase_preco]</code> (a unidade vem do endereço: <code>?unidade=586</code>).</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="unobase-reservar">Link de reservar</label></th>
                        <td>
                            <input type="text" id="unobase-reservar" name="link_reservar" class="large-text code" value="<?php echo esc_attr($o['link_reservar']); ?>" placeholder="https://wa.me/5564999999999?text=Quero reservar a unidade {referencia} de {entrada_br} a {saida_br}">
                            <p class="description">O botão "Quero reservar" do preço. Pode usar: <code>{referencia}</code> <code>{entrada}</code> <code>{saida}</code> <code>{entrada_br}</code> <code>{saida_br}</code> <code>{adultos}</code> <code>{criancas}</code> <code>{preco}</code>. Em branco: sem botão.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Carregar em todas as páginas</th>
                        <td>
                            <label><input type="checkbox" name="todas_paginas" value="1" <?php checked(!empty($o['todas_paginas'])); ?>> Carregar os componentes em todo o site</label>
                            <p class="description">Só se o tema usa as tags <code>&lt;div x-data="unobase…"&gt;</code> direto nos arquivos dele. Com shortcodes não precisa.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Fotos</th>
                        <td>
                            <label><input type="checkbox" name="fotos" value="1" <?php checked(!empty($o['fotos'])); ?>> Guardar neste site as fotos que a imobiliária cadastra no Unobase</label>
                            <p class="description">
                                O site baixa as fotos novas (com a marca d'água da imobiliária) para a Biblioteca de mídia assim que o Unobase avisa (o aviso vem junto com os dados das unidades) e avisa o Unobase, que passa a mostrá-las daqui. O WP-Cron confere também a cada 5 minutos.
                                Foto excluída no Unobase sai daqui também. A original, sem marca, fica em <code>uploads/<?php echo esc_html(DestinoMidia::PASTA_ORIGINAIS); ?></code>, sem acesso público
                                (no nginx, bloqueie esse caminho). A chave precisa da permissão <strong>Fotos</strong>.
                            </p>
                            <?php $ultima = Fotos::ultima(); if ($ultima) : ?>
                                <p class="description"><?php echo $ultima['ok'] ? '✅' : '❌'; ?> Última vez (<?php echo esc_html(wp_date('d/m/Y H:i', $ultima['quando'])); ?>): <?php echo esc_html($ultima['resumo']); ?></p>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
                <?php submit_button('Salvar'); ?>
            </form>

            <h2>Testar conexão</h2>
            <p>Confere o endereço, a chave e o relógio. <strong>Chave nova: o primeiro teste instala a chave neste servidor</strong> (grava o IP dele no Unobase). Faça o teste no servidor de produção do site, não num computador pessoal.</p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block;margin-right:.5rem">
                <input type="hidden" name="action" value="unobase_testar">
                <?php wp_nonce_field('unobase_testar'); ?>
                <?php submit_button('Testar conexão', 'secondary', 'submit', false); ?>
            </form>
            <?php if (!empty($o['fotos'])) : ?>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block;margin-right:.5rem">
                    <input type="hidden" name="action" value="unobase_sincronizar_fotos">
                    <?php wp_nonce_field('unobase_sincronizar_fotos'); ?>
                    <?php submit_button('Sincronizar fotos agora', 'secondary', 'submit', false); ?>
                </form>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block">
                <input type="hidden" name="action" value="unobase_limpar_cache">
                <?php wp_nonce_field('unobase_limpar_cache'); ?>
                <?php submit_button('Limpar cache', 'secondary', 'submit', false); ?>
            </form>
            <p class="description">Os dados ficam guardados no site pelo prazo que o Unobase manda (minutos para dias livres e preços; uma hora para fotos e textos).</p>

            <h2>Shortcodes</h2>
            <table class="widefat striped" style="max-width:960px">
                <thead><tr><th>Shortcode</th><th>O que mostra</th><th>Atributos</th></tr></thead>
                <tbody>
                <?php foreach (self::ajuda() as $linha) : ?>
                    <tr><td><code><?php echo esc_html($linha[0]); ?></code></td><td><?php echo esc_html($linha[1]); ?></td><td><?php echo esc_html($linha[2]); ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <p class="description">Ponto local dos componentes: <code><?php echo esc_html(rest_url('unobase/v1/dados')); ?></code> · Plugin <?php echo esc_html(UNOBASE_WP_VERSAO); ?> · conector <?php echo esc_html(Unobase::VERSAO); ?></p>
        </div>
        <?php
    }

    /** @return list<array{0: string, 1: string, 2: string}> */
    private static function ajuda(): array
    {
        return array(
            array('[unobase_busca_avancada]', 'Busca completa: empreendimento, datas, adultos, crianças, quartos e código do imóvel.', 'destino, empreendimento, referencia="nao"'),
            array('[unobase_busca]', 'Busca compacta: datas, pessoas, quartos.', 'destino, empreendimento'),
            array('[unobase_listagem]', 'Resultados com abas Todos/Disponíveis/Locados, ordenação e paginação.', 'situacao="livre|todos|locado", ordem="alfabetica|menor|maior|quartos", por_pagina="12", empreendimento'),
            array('[unobase_redirecione]', 'Nada na tela: nas páginas sem listagem, leva a busca para a página de imóveis.', 'destino (padrão: a página de imóveis)'),
            array('[unobase_resultados]', 'Lista simples de unidades da busca.', 'empreendimento, somente_livres="sim", ordem="preco"'),
            array('[unobase_mapa]', 'Mapa de ocupação; sem empreendimento fixo, com a lista para escolher.', 'empreendimento (ou ?empreendimento= no endereço), seletor="nao"'),
            array('[unobase_galeria]', 'Fotos, características e descrição da unidade.', 'unidade (ou ?unidade=), descricao="nao", video="nao"'),
            array('[unobase_calendario]', 'Dias livres da unidade; o visitante escolhe as datas.', 'unidade, meses="2"'),
            array('[unobase_preco]', 'Preço do período e o botão de reservar.', 'unidade'),
        );
    }

    /** Endereço da imobiliária no Unobase: http(s) e o domínio, sem caminho nem consulta. */
    public static function enderecoValido(string $endereco): bool
    {
        return (bool) preg_match('~^https?://[^/\s?#]+$~i', $endereco);
    }

    /** Modelo de link: http(s) ou caminho, com os {campos} preservados; espaço vira %20 (texto do WhatsApp). */
    private static function modeloDeLink(string $modelo): string
    {
        $modelo = trim($modelo);
        if ($modelo === '' || !preg_match('#^(https?://|/)#i', $modelo)) {
            return '';
        }

        return str_replace(' ', '%20', preg_replace('/["<>\'`\t\r\n]/', '', $modelo));
    }

    private static function exigirPermissao(string $acao): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('Sem permissão.', 403);
        }
        check_admin_referer($acao);
    }

    private static function voltar(array $parametros): void
    {
        wp_safe_redirect(self::url(array_map('rawurlencode', $parametros)));
        exit;
    }
}
