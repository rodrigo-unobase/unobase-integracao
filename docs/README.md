# Guia de integração do Unobase Imóveis

Para quem monta o site de uma imobiliária que usa o **Unobase Imóveis**. Com este pacote, o site mostra os imóveis
de temporada da imobiliária com os dias livres e o preço de verdade, direto do sistema dela. A imobiliária não
precisa atualizar nada à mão: o que ela muda no Unobase aparece no site em poucos minutos.

## O que vai aparecer no site

| Componente | O que mostra |
|---|---|
| Busca avançada | Empreendimento, datas, adultos, crianças, quartos e código do imóvel |
| Busca | A versão compacta: datas, pessoas e quartos |
| Listagem | Os imóveis da busca, com abas Todos / Disponíveis / Locados, ordenação e páginas |
| Redirecionamento | Não aparece: nas páginas sem listagem, leva quem pesquisa para a página de imóveis |
| Resultados | Uma lista simples dos imóveis da busca |
| Galeria | Fotos, características e descrição de uma unidade |
| Calendário | Os dias livres da unidade; o visitante escolhe a entrada e a saída |
| Preço | O preço do período e o botão "Quero reservar" (WhatsApp ou formulário do site) |
| Mapa de ocupação | Todas as unidades de um empreendimento, dia a dia |

Os componentes vêm prontos em três visuais: **Tailwind** (visual próprio, funciona em qualquer site), **Bootstrap 5**
e **Bootstrap 4** (usam o Bootstrap que o site já tem).

## Como funciona (e por que é assim)

```
Navegador do visitante  ──►  Site do cliente (plugin ou conector PHP + cache)  ──►  Unobase
                              guarda a chave e assina cada chamada
```

- O site conversa com o Unobase **pelo servidor**, com a **chave de API** da imobiliária. A chave fica no servidor e
  nunca vai para o navegador do visitante.
- Cada chave funciona **em um servidor só**: o primeiro "Testar conexão" grava o IP do servidor no Unobase. Uma chave
  copiada não funciona em outro lugar. Veja [Chave e instalação](chave-e-instalacao.md).
- O site guarda as respostas por alguns minutos (o Unobase decide o prazo). Assim o site fica rápido e, se o Unobase
  ficar fora do ar, continua mostrando a última informação por até 24 horas.

## Comece em 10 minutos

1. **Peça à imobiliária** o endereço dela no Unobase (ex.: `https://imobiliaria.unobase.com.br`) e uma **chave de
   API**. Ela gera a chave em *Configurações › Integrações › Chaves de API*. Para montar o site antes de ter a chave
   do cliente, use o [ambiente de teste](chave-e-instalacao.md#ambiente-de-teste).
2. **Escolha o caminho:**
   - site em **WordPress** → [WordPress](wordpress.md) (plugin com tela de configuração e shortcodes);
   - site em **PHP** (HTML com PHP, Laravel, CodeIgniter etc.) → [PHP](php.md).
3. Clique em **Testar conexão** **no servidor de produção** do site. É esse teste que instala a chave.
4. Monte as páginas com os componentes: [referência dos componentes](componentes.md).
5. Antes de entregar, siga o [roteiro de entrega](entrega.md).

Deu algo errado? [Problemas e soluções](problemas.md).

## Requisitos

- PHP **7.4 ou mais novo** (recomendamos 8.1+; o 7.4 não recebe mais correções de segurança), com as extensões `curl`
  e `json`, e o `openssl` para o WordPress guardar a chave cifrada.
- A hospedagem precisa permitir **conexões de saída HTTPS** (porta 443). Quase todas permitem.
- O **relógio do servidor** precisa estar certo (diferença máxima de 5 minutos). Servidores com NTP já ficam certos.
- WordPress **5.8 ou mais novo**, para o plugin.

## Licença

Pode usar e adaptar o pacote à vontade, inclusive cobrando dos seus clientes pelo site, desde que seja para ligar
sites ao Unobase Imóveis. Não pode usar com outros sistemas nem revender o pacote. O texto completo está no arquivo
`LICENSE`.

## Índice

- [WordPress](wordpress.md)
- [PHP](php.md)
- [Componentes: referência](componentes.md)
- [Chave e instalação](chave-e-instalacao.md)
- [Problemas e soluções](problemas.md)
- [Roteiro de entrega para o cliente](entrega.md)
- Documentação técnica da API: `https://<endereço da imobiliária>/api/v1/docs` (para quem quer usar os dados no
  servidor, sem os componentes).
