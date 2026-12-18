# Roteiro de entrega para o cliente

Use esta lista antes de publicar o site e na conversa de entrega com a imobiliária.

## Antes de publicar

- [ ] O endereço e a chave são **os da imobiliária**, não os do ambiente de teste.
- [ ] A chave está no `wp-config.php`, numa variável de ambiente ou num arquivo fora da pasta pública. **Não** está
      no tema, no git nem em nenhum arquivo que o navegador consiga abrir.
- [ ] O **Testar conexão** foi feito **no servidor de produção** e deu "Tudo certo".
- [ ] A página de teste do PHP (`testar-unobase.php` ou parecida) foi **apagada**.
- [ ] O tema escolhido combina com o site (Tailwind sem Bootstrap; Bootstrap 4 ou 5 conforme o site).
- [ ] A cor dos componentes é a da imobiliária (`--unobase-cor`).

## Teste como visitante (janela anônima, no celular e no computador)

- [ ] A busca da página inicial leva para a página de imóveis, com as mesmas datas e pessoas.
- [ ] A listagem mostra as abas com a contagem, e **Disponíveis**, **Locados** e **Todos** mudam a lista.
- [ ] Ordenar por menor valor coloca o mais barato primeiro, e a paginação funciona.
- [ ] O cartão abre a página da unidade com as fotos, o preço do período e o calendário.
- [ ] Escolher outras datas no calendário muda o preço.
- [ ] **Quero reservar** abre o WhatsApp (ou o formulário) com a unidade, as datas e as pessoas certas.
- [ ] Um link copiado da página de imóveis (com `?de=...&ate=...`) abre com a mesma busca em outro navegador.
- [ ] O mapa de ocupação, se o site tiver, mostra as unidades do empreendimento.
- [ ] No código-fonte das páginas não aparece `unb_live`.

## Conversa com a imobiliária

- O que ela muda no Unobase (preços, bloqueios, reservas, fotos) aparece no site **sozinho**, em até 5 minutos (fotos
  e textos, em até 1 hora).
- A **chave** fica no servidor do site e só funciona nele. Se o site mudar de servidor ou de hospedagem, ela usa
  **Rotacionar** em *Chaves de API* e quem cuida do site instala a chave nova.
- Se a chave vazar ou se ela trocar de desenvolvedor, basta usar **Rotacionar** ou **Revogar**.
- Se o plano do Unobase vencer, o site mostra "indisponível" no lugar dos imóveis.
- Em *Chaves de API* ela vê as chamadas recusadas, que ajudam a perceber se alguém tentou usar a chave em outro lugar.

## Guarde para a manutenção

- Versão do plugin ou do conector instalada (WordPress: rodapé de *Configurações › Unobase*; PHP: `Unobase::VERSAO`).
- Onde a chave está guardada no servidor.
- Componentes com HTML personalizado (se houver) e a versão em que foram copiados.
