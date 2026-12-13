<?php
// app/views/aviso.php — link inválido, erro ou conteúdo indisponível
declare(strict_types=1);
/** @var string $errorTitle */
/** @var string $errorMessage */
$pageTitle = 'Natal 2026 · CECAPE';
require __DIR__ . '/_topo.php';
?>
<main class="hero hero--notice">
    <div class="lights" aria-hidden="true"><?= str_repeat('<i></i>', 24) ?></div>
    <div class="hero__inner">
        <p class="eyebrow">Natal 2026 · CECAPE</p>
        <h1><?= e($errorTitle) ?></h1>
        <p class="hero__lead"><?= e($errorMessage) ?></p>
        <p class="hero__lead hero__lead--small">Se precisar de ajuda, fale com a equipe do CECAPE.</p>
    </div>
    <svg class="hero__snow" viewBox="0 0 1200 80" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 80V44c120-34 240-34 360-8s240 34 360 6 240-40 360-14c50 10 90 14 120 16v36z"/>
    </svg>
</main>
<?php require __DIR__ . '/_rodape.php'; ?>
