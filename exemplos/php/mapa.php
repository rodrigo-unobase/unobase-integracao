<?php
require __DIR__ . '/config.php';
$titulo = 'Mapa de ocupação';
require __DIR__ . '/topo.php';
?>
  <h1>Mapa de ocupação</h1>
  <div x-data="unobaseMapa({ empreendimento: <?= (int) (isset($_GET['empreendimento']) ? $_GET['empreendimento'] : 1) ?> })"></div>
</main>
</body>
</html>
