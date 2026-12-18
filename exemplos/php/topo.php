<?php /** @var string $tema @var string $titulo */ ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($titulo) ?> — Exemplo Unobase</title>
  <?= cabecalhoDoTema($tema) ?>
  <?= Unobase\Conector\Unobase::cabecalho() ?>
</head>
<body>
<main class="<?= $tema === 'tailwind' ? '' : 'container py-4' ?>">
  <nav style="display:flex;gap:1rem;margin-bottom:1rem;font-size:.9rem">
    <a href="inicio.php?tema=<?= $tema ?>">Início</a>
    <a href="imoveis.php?tema=<?= $tema ?>">Imóveis</a>
    <a href="index.php?tema=<?= $tema ?>">Busca simples</a>
    <a href="mapa.php?tema=<?= $tema ?>">Mapa de ocupação</a>
    <span style="margin-left:auto">Tema:
      <?php foreach (Unobase\Conector\Unobase::TEMAS as $t): ?>
        <a href="?tema=<?= $t ?>"><?= $t ?></a>
      <?php endforeach ?>
    </span>
  </nav>
