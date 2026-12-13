<?php
// app/views/_topo.php — <head> e faixa com as logos (usado por todas as telas)
declare(strict_types=1);
/** @var string $pageTitle */
$logoCecape = logo_src('logo-cecape');
$logoSeeduc = logo_src('logo-seeduc');
$cssVersion = (string) @filemtime(dirname(__DIR__, 2) . '/assets/css/natal.css');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#a3122b">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,800&family=Nunito:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/natal.css?v=<?= e($cssVersion) ?>">
</head>
<body>
<header class="brands">
    <div class="brands__inner">
        <?php if ($logoCecape !== ''): ?>
            <img class="brands__logo" src="<?= e($logoCecape) ?>" alt="CECAPE">
        <?php endif; ?>
        <span class="brands__divider" aria-hidden="true"></span>
        <?php if ($logoSeeduc !== ''): ?>
            <img class="brands__logo" src="<?= e($logoSeeduc) ?>" alt="SEEDUC — Secretaria Municipal de Educação">
        <?php endif; ?>
    </div>
</header>
