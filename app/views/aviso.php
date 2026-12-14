<?php
// app/views/aviso.php — link inválido, erro ou conteúdo indisponível
declare(strict_types=1);
/** @var string $errorTitle */
/** @var string $errorMessage */
$pageTitle = 'Expresso da Gratidão · Natal 2026 CECAPE';
require __DIR__ . '/_topo.php';
?>
<main class="hero hero--notice">
    <p class="hero__kicker">Expresso da Gratidão</p>
    <h1><?= e($errorTitle) ?></h1>
    <p class="hero__lead"><?= e($errorMessage) ?></p>
    <p class="hero__lead hero__lead--small">Se precisar de ajuda, fale com a equipe do CECAPE.</p>
</main>
<?php require __DIR__ . '/_rodape.php'; ?>
