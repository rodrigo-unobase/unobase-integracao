<?php
require __DIR__ . '/config.php';
$titulo = 'Busca';
require __DIR__ . '/topo.php';
?>
  <h1>Aluguel por temporada</h1>
  <div x-data="unobaseBusca()"></div>
  <div style="height:1rem"></div>
  <div x-data="unobaseResultados()"></div>
</main>
</body>
</html>
