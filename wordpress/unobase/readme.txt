=== Unobase Imóveis ===
Tags: imobiliária, temporada, aluguel, reservas
Requires at least: 5.8
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.2.0
License: Proprietária (uso para integrar sites ao Unobase Imóveis; veja o arquivo LICENSE)

Mostra no site as unidades, os dias livres e os preços da imobiliária no Unobase Imóveis.

== Description ==

Busca, listagem com abas Disponíveis/Locados, mapa de ocupação, calendário, preço do período e galeria da unidade,
por shortcodes. Os dados vêm do Unobase pelo servidor do site, com a chave de API da imobiliária: o navegador do
visitante nunca vê a chave.

== Installation ==

1. Envie a pasta `unobase` para `wp-content/plugins/` (ou Plugins › Adicionar novo › Enviar plugin, com o .zip) e ative.
2. Em Configurações › Unobase, informe o endereço da imobiliária no Unobase e a chave de API (ou, melhor, no
   `wp-config.php`: `define('UNOBASE_ENDERECO', 'https://...');` e `define('UNOBASE_CHAVE', 'unb_live_...');`).
3. Clique em **Testar conexão** no site de produção: a primeira chamada instala a chave naquele servidor.
4. Crie a página de imóveis com `[unobase_busca_avancada]` e `[unobase_listagem]`, e a página da unidade com
   `[unobase_galeria]`, `[unobase_calendario]` e `[unobase_preco]`. Escolha as duas em Configurações › Unobase.
5. Nas outras páginas (início, empreendimentos): `[unobase_busca_avancada]` e `[unobase_redirecione]`.

O guia completo fica em docs/ do pacote de integração do Unobase.

== Changelog ==

= 1.2.0 =
* Fotos na hora de verdade: o Unobase chama o site assim que a galeria muda (foto nova, excluída, capa, ordem), e o plugin baixa e atualiza o cache em seguida, sem esperar visita.
* Fotos na hora: o aviso de fotos novas vem junto com os dados das unidades, e o site baixa as fotos no fim daquela chamada (sem o visitante esperar), sem depender de agendamento. Depois de baixar, as unidades já aparecem com as fotos novas. O WP-Cron e o cron ficam de reserva.
* Capa e ordem das fotos na hora: trocar a capa, a ordem ou excluir uma foto no Unobase faz o site descartar a cópia guardada das unidades, e a mudança aparece nas próximas visitas (antes, até 1 hora).
* Conector PHP: opções fotos_na_hora e fotos_registro.

= 1.1.0 =
* Mapa de ocupação: sem empreendimento fixo, mostra a lista dos empreendimentos para escolher; a escolha vai para o endereço (?empreendimento=), e o link abre no mesmo empreendimento. [unobase_mapa seletor="nao"] tira a lista.
* Fotos: o site pode guardar as fotos que a imobiliária cadastra no Unobase (com a marca d'água dela). No WordPress vão para a Biblioteca de mídia, a cada 5 minutos; a original fica em uploads/unobase-originais, sem acesso público. Opção "Fotos" em Configurações › Unobase.
* Conector PHP: bin/unobase-sincronizar para o cron das fotos.

= 1.0.1 =
* Testar conexão: tirada a mensagem de integração nativa, que o Unobase não envia mais.
* Pacotes gerados sempre iguais, em qualquer fuso horário.

= 1.0.0 =
* Primeira versão: busca, busca avançada, listagem, redirecionamento, resultados, mapa, calendário, preço e galeria.
