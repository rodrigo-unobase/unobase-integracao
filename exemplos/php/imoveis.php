<?php
require __DIR__ . '/config.php';
$titulo = 'Imóveis';
require __DIR__ . '/topo.php';
?>
  <h1>Imóveis para temporada</h1>
  <div x-data="unobaseBuscaAvancada()"></div>
  <div style="height:1rem"></div>
  <div x-data="unobaseListagem()"></div>
</main>
</body>
</html>
