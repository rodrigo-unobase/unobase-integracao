<?php
require __DIR__ . '/config.php';
$titulo = 'Unidade';
require __DIR__ . '/topo.php';
?>
  <div style="display:grid;gap:1.5rem;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));align-items:start">
    <div x-data="unobaseGaleria()"></div>
    <div style="display:flex;flex-direction:column;gap:1rem">
      <div x-data="unobasePreco()"></div>
      <div x-data="unobaseCalendario()"></div>
    </div>
  </div>
</main>
</body>
</html>
