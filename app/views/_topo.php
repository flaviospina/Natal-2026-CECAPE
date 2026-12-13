<?php
// app/views/_topo.php — <head> e faixa com as logos (usado por todas as telas)
declare(strict_types=1);
/** @var string $pageTitle */
$logoCecape = logo_src('logo-cecape');
$logoSeeduc = logo_src('logo-seeduc');
$metaTitle       = $metaTitle ?? 'Feliz Natal! Tem um presente do CECAPE para você';
$metaDescription = 'Um vídeo e imagens de Natal feitos especialmente para você, com o carinho da equipe CECAPE e SEEDUC.';
$metaImage       = BASE_URL . '/assets/img/og-natal-2026.jpg';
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
    <meta name="description" content="<?= e($metaDescription) ?>">

    <!-- Prévia do link no WhatsApp, e-mail e redes sociais -->
    <meta property="og:type" content="website">
    <meta property="og:locale" content="pt_BR">
    <meta property="og:site_name" content="Natal 2026 · CECAPE">
    <meta property="og:title" content="<?= e($metaTitle) ?>">
    <meta property="og:description" content="<?= e($metaDescription) ?>">
    <meta property="og:image" content="<?= e($metaImage) ?>">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Feliz Natal! Natal 2026 CECAPE">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($metaTitle) ?>">
    <meta name="twitter:description" content="<?= e($metaDescription) ?>">
    <meta name="twitter:image" content="<?= e($metaImage) ?>">

    <link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="assets/img/favicon-48.png" sizes="48x48" type="image/png">
    <link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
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
