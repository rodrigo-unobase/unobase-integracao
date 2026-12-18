# Site de exemplo (PHP)

Um site mínimo com todos os componentes, nos três visuais (troque pelo `?tema=` ou pelos links do topo):

| Página | Componentes |
|---|---|
| `inicio.php` | busca avançada + redirecionamento |
| `imoveis.php` | busca avançada + listagem |
| `index.php` | busca simples + resultados |
| `unidade.php` | galeria + preço + calendário |
| `mapa.php` | mapa de ocupação |
| `unobase.php` | o ponto local que os componentes chamam |
| `testar.php` | Testar conexão (apague num site de verdade) |

## Rodar no seu computador

Com uma **chave de teste** (veja `docs/chave-e-instalacao.md`), na pasta `exemplos/php`:

```
UNOBASE_ENDERECO=https://<endereço do ambiente de teste> UNOBASE_CHAVE=unb_live_... php -S 127.0.0.1:8000
```

Abra `http://127.0.0.1:8000/testar.php` (instala a chave no seu computador) e depois
`http://127.0.0.1:8000/inicio.php`.

O exemplo põe a chave em variável de ambiente para não ficar em arquivo. Num site de verdade, siga `docs/php.md`.

Para ajustes que só valem na sua máquina (ex.: proxy de saída), crie `config.local.php` devolvendo opções de
`configurar()`. Esse arquivo não entra no git.
