# Chave e instalação

## A chave

- Quem gera é a **imobiliária**, no Unobase: *Configurações › Integrações › Chaves de API*. A chave aparece **uma
  vez só**; se for perdida, gera-se outra.
- Formato: `unb_live_` + 8 caracteres + `_` + 40 caracteres. O começo (`unb_live_ab12cd34`) é o nome da chave e
  aparece nas telas e nos logs. O resto é o segredo, que nunca sai do servidor do site: o conector assina cada
  chamada com ele, sem enviá-lo.
- Cada imobiliária tem **uma chave ativa**, para um site.
- Permissões da chave: `catalogo.ler` (empreendimentos, unidades, fotos e regras), `disponibilidade.ler` (dias livres,
  busca e mapa) e `precos.ler` (preços). Os componentes precisam das três.

## Instalação: a chave fica presa ao servidor

A chave nasce **sem servidor**. A primeira chamada assinada, que é o **Testar conexão**, grava no Unobase o IP do
servidor que chamou. Daí em diante, **só esse servidor** usa a chave: uma chave copiada para outro lugar não
funciona.

- O prazo para instalar é de **72 horas** depois de gerada a chave. Passou do prazo: a imobiliária usa **Rotacionar**
  e você instala a chave nova.
- **Instale no servidor de produção do site.** Se o primeiro teste for feito no seu computador ou num servidor de
  homologação, a chave fica presa a ele, e o site de produção recebe "ip_nao_autorizado".
- Não precisa digitar IP em lugar nenhum.

## Trocar de servidor (ou instalou no lugar errado)

1. A imobiliária abre *Chaves de API* e clica em **Rotacionar**. Sai uma chave nova; a antiga continua valendo por
   **24 horas**, para o site não parar durante a troca.
2. Você troca a chave na configuração do site novo e roda o **Testar conexão** nele.

## Ambiente de teste

Para montar e testar o site antes de ter a chave do cliente (ou no seu computador), o Unobase tem uma imobiliária de
demonstração, com empreendimentos, unidades, dias ocupados e preços de exemplo, que volta ao estado original todo
dia.

- Peça ao Unobase o endereço e uma **chave de teste**. Ela fica presa ao IP de onde você testar primeiro, como
  qualquer chave.
- Se a sua internet trocar de IP, a chave de teste para de funcionar no seu computador: peça outra.
- Na hora de publicar, troque o endereço e a chave de teste pelos da imobiliária e rode o **Testar conexão** no
  servidor de produção.

## Limites e cobrança

- Até **60 chamadas por minuto** por chave. Com o cache do conector, um site normal fica muito abaixo disso; acima,
  o Unobase responde "limite_excedido" por um minuto.
- A API só funciona com o **plano da imobiliária vigente**. Plano vencido, sem créditos ou sistema suspenso aparecem
  para o visitante como "indisponível", e para você no Testar conexão, com o motivo.
- Cada chamada fica registrada no Unobase com o nome da chave (sem o segredo). A imobiliária vê as chamadas recusadas
  na tela *Chaves de API*.

## Boas práticas com a chave

- Guarde no `wp-config.php`, numa variável de ambiente ou num arquivo de configuração **fora da pasta pública e fora
  do git**.
- Não mande a chave por e-mail ou chat sem necessidade. A imobiliária pode colar a chave direto na tela do plugin
  WordPress.
- Vazou? A imobiliária usa **Rotacionar** (ou revoga a chave), e você instala a nova.
