<?php
require __DIR__ . '/config.php';
$titulo = 'Início';
require __DIR__ . '/topo.php';
?>
  <h1>Temporada no seu destino</h1>
  <p>Página sem listagem: a busca avançada não tem destino, e o <code>unobaseRedirecione</code> leva o visitante para a página de imóveis.</p>
  <div x-data="unobaseBuscaAvancada()"></div>
  <div x-data="unobaseRedirecione({ destino: 'imoveis.php?tema=<?= $tema ?>' })"></div>
</main>
</body>
</html>
