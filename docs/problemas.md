# Problemas e soluções

Comece sempre pelo **Testar conexão** (WordPress: *Configurações › Unobase*; PHP: `bin/unobase-testar` ou a página de
teste). Ele diz qual passo falhou e o que fazer.

## O visitante vê "As informações estão indisponíveis no momento"

O site não conseguiu os dados do Unobase e não tinha cópia guardada. O motivo **não aparece para o visitante**: rode o
Testar conexão ou veja o log de erros do PHP, onde fica uma linha como esta:

```
[unobase] ip_nao_autorizado (HTTP 403): Esta chave foi instalada em outro servidor (IP). ... request_id=...
```

O código entre `[unobase]` e `(HTTP ...)` está na tabela abaixo. Ao falar com o suporte do Unobase, mande o código e
o `request_id`.

## Códigos de erro

| Código | O que aconteceu | O que fazer |
|---|---|---|
| `chave_mal_formada` | A chave na configuração não tem o formato certo | Copie a chave inteira (`unb_live_..._...`), sem espaços nem quebras de linha |
| `sem_curl` | A extensão curl do PHP está desligada | Ative o `curl` no painel da hospedagem |
| `sem_conexao` | O servidor do site não alcançou o Unobase | Confira o endereço e se a hospedagem libera conexões de saída HTTPS (porta 443). Se a hospedagem exige proxy de saída: no WordPress, `WP_PROXY_HOST`/`WP_PROXY_PORT` no `wp-config.php`; no PHP, a opção `curl` |
| `resposta_invalida` | O endereço não é o de uma imobiliária no Unobase | Use o endereço que aparece na tela *Chaves de API*, só o domínio |
| `chave_invalida` | Chave revogada, substituída (Rotacionar) ou inexistente | Peça à imobiliária a chave atual ou uma nova |
| `assinatura_invalida` | O segredo da chave não confere | A chave foi copiada pela metade ou com espaço: copie de novo |
| `requisicao_expirada` | O relógio do servidor está mais de 5 minutos errado | Acerte a hora do servidor (NTP) |
| `requisicao_repetida` | A mesma chamada chegou duas vezes | Teste de novo; se repetir sempre, fale com o suporte |
| `ip_nao_autorizado` | A chave foi instalada em outro servidor | Mudou de servidor ou testou primeiro em outro lugar: a imobiliária usa **Rotacionar** e você instala a nova chave neste servidor ([detalhes](chave-e-instalacao.md#trocar-de-servidor-ou-instalou-no-lugar-errado)) |
| `instalacao_expirada` | A chave não foi instalada em até 72 horas | A imobiliária usa **Rotacionar**; rode o Testar conexão logo em seguida |
| `escopo_insuficiente` | A chave não tem permissão para esse dado | A imobiliária gera uma chave com as permissões necessárias (para as fotos: **Fotos**) |
| `plano_vencido`, `sem_creditos`, `sistema_inativo` | Situação do plano da imobiliária no Unobase | A imobiliária precisa falar com o Unobase. Nada a fazer no site |
| `foto_nao_encontrada` | A foto foi cancelada no Unobase antes de o site confirmar | Nada a fazer: o conector apaga a cópia que baixou |
| `foto_corrompida` | A foto chegou incompleta (o SHA-256 não confere) | Nada a fazer: ela é baixada de novo na próxima sincronização. Se repetir, confira o proxy de saída da hospedagem |
| `pasta_fotos` | O site não conseguiu gravar a foto | Confira se a pasta das fotos (e a das originais) existe, permite escrita para o usuário do PHP e tem espaço |
| `fotos_sem_pasta` | Sincronização sem a pasta configurada | Configure `fotos_pasta` e `fotos_url` ([PHP](php.md#fotos-cadastradas-no-unobase)) ou ligue *Fotos* no plugin |
| `limite_excedido` | Mais de 60 chamadas por minuto | Espere um minuto. Se acontece com frequência, o cache não está funcionando: confira a `pasta_cache` (PHP) ou o cache de objetos (WordPress) |

## Os componentes não aparecem (espaço em branco)

1. **O cabeçalho está na página?** No código-fonte da página, procure `unobase.js`. No WordPress, os arquivos só
   carregam em páginas com shortcode; componentes colocados direto no tema precisam de *Carregar em todas as
   páginas*.
2. **Erros no console** do navegador (F12 › Console):
   - `unobaseListagem is not defined`: o `unobase.js` não carregou ou carregou depois do Alpine do site. Coloque o
     cabeçalho no `<head>`.
   - `Refused to execute inline script` (Content-Security-Policy): no PHP, passe o `nonce` no `cabecalho()`; no
     WordPress, libere o script da configuração na política do site.
3. **O ponto local responde?** Abra `https://site/unobase.php?r=regras` (PHP) ou
   `https://site/wp-json/unobase/v1/dados?r=regras` (WordPress). Tem que aparecer um JSON com `horario_entrada`.
   - **404 no WordPress:** os links permanentes ou a API REST estão desligados por algum plugin de segurança. Libere
     `/wp-json/unobase/`.
   - **503:** veja [indisponível](#o-visitante-vê-as-informações-estão-indisponíveis-no-momento).
4. **Tag com conteúdo:** o componente só desenha o HTML em tag **vazia**. Um espaço ou um comentário dentro da tag
   conta como vazio; qualquer elemento, não.
5. **Componente que entra na página depois** (modal, aba, AJAX, `wire:navigate`): chame `Unobase.iniciar(elemento)`.

## O visual ficou estranho

- **Tema Bootstrap num site sem Bootstrap** (botões sem cor, campos sem borda): use o tema **Tailwind**.
- **Bootstrap 4 x 5 trocados**: confira a versão do Bootstrap do site e escolha o tema igual.
- **O CSS do site sobrescreve os componentes:** regras genéricas como `button { ... }` ou `select { ... }` no tema
  afetam os componentes. Ajuste o CSS do site ou as classes `unb-*` ([Personalizar](componentes.md#personalizar-o-visual)).

## Os dados não atualizam

- **Dias livres e preços** podem levar **até 5 minutos** para aparecer no site, e fotos e textos até 1 hora. É o
  cache, e o prazo é decidido pelo Unobase. Para ver na hora: **Limpar cache** (WordPress) ou apague os arquivos da
  `pasta_cache` (PHP).
- A reserva é sempre fechada pela imobiliária no Unobase, que confere a disponibilidade no momento. Um dia ocupado há
  poucos minutos que ainda aparece livre no site não gera reserva dupla.

## Datas ou unidade

- **"Escolha as datas de entrada e saída"**: o endereço trouxe datas inválidas ou fora do período aceito. Os
  componentes voltam para a busca padrão da imobiliária.
- **"Unidade não encontrada"** na página da unidade: a unidade saiu da temporada ou o link está sem `?unidade=`.
  Confira o link `unidade` na configuração.
- **Mapa "Escolha um empreendimento"**: informe `empreendimento` no componente ou no endereço.
