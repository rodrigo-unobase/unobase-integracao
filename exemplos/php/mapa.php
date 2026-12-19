<?php
require __DIR__ . '/config.php';
$titulo = 'Mapa de ocupação';
require __DIR__ . '/topo.php';
?>
  <h1>Mapa de ocupação</h1>
  <!-- Sem empreendimento fixo: o mapa mostra o seletor (e lê ?empreendimento= do endereço). Para fixar: unobaseMapa({ empreendimento: 12 }). -->
  <div x-data="unobaseMapa()"></div>
</main>
</body>
</html>
