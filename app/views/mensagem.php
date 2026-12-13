<?php
// app/views/mensagem.php — a mensagem de Natal da pessoa
declare(strict_types=1);
/** @var array $employee */
/** @var array $images */
$name       = greeting_name($employee);
$videoUrl   = media_url($employee['video_url']);
$posterUrl  = media_url($employee['video_poster_url']);
$imageCount = count($images);
$pageTitle  = "Feliz Natal, {$name}! · CECAPE";
$avatars    = array_values(array_filter($images, fn ($i) => str_starts_with((string) ($i['kind'] ?? 'cena'), 'avatar')));
$scenes     = array_values(array_filter($images, fn ($i) => !str_starts_with((string) ($i['kind'] ?? 'cena'), 'avatar')));
$thumb      = static fn (array $i): string => (string) media_url(($i['thumb_url'] ?? '') !== '' ? $i['thumb_url'] : $i['image_url']);
$metaTitle  = "Feliz Natal, {$name}! Tem um presente do CECAPE para você";
require __DIR__ . '/_topo.php';
?>
<main>
    <section class="hero">
        <div class="lights" aria-hidden="true"><?= str_repeat('<i></i>', 24) ?></div>
        <div class="hero__inner">
            <p class="eyebrow">Natal 2026 · CECAPE</p>
            <h1>Feliz Natal, <span class="hero__name"><?= e($name) ?>!</span></h1>
            <p class="hero__lead">
                Preparamos uma mensagem especial só para você.
                Obrigado por fazer parte da nossa história em 2026.
            </p>
        </div>
        <svg class="hero__snow" viewBox="0 0 1200 80" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 80V44c120-34 240-34 360-8s240 34 360 6 240-40 360-14c50 10 90 14 120 16v36z"/>
        </svg>
    </section>

    <section class="video" aria-labelledby="titulo-video">
        <div class="video__frame">
            <span class="video__bow" aria-hidden="true"></span>
            <?php if ($videoUrl !== null): ?>
                <video controls playsinline preload="metadata"
                       <?= $posterUrl !== null ? 'poster="' . e($posterUrl) . '"' : '' ?>>
                    <source src="<?= e($videoUrl) ?>">
                    Seu navegador não reproduz vídeos.
                    <a href="<?= e($videoUrl) ?>">Baixe o vídeo aqui</a>.
                </video>
            <?php else: ?>
                <div class="video__empty">
                    <p>Seu vídeo está sendo preparado com muito carinho. Volte em breve!</p>
                </div>
            <?php endif; ?>
        </div>
        <h2 id="titulo-video">Sua mensagem de Natal</h2>
        <?php if ($videoUrl !== null): ?>
            <p class="hint">Aumente o som e aperte o play.</p>
        <?php endif; ?>
    </section>

    <section class="letter">
        <div class="letter__card">
            <svg class="letter__star" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M12 1.5l2.9 6.6 7.1.7-5.4 4.8 1.6 7-6.2-3.7-6.2 3.7 1.6-7L2 8.8l7.1-.7z"/>
            </svg>
            <h2><?= e($name) ?>, você faz a diferença</h2>
            <?php if (trim((string) $employee['custom_message']) !== ''): ?>
                <p class="letter__custom"><?= nl2br(e(trim($employee['custom_message']))) ?></p>
            <?php endif; ?>
            <p>
                Cada dia de trabalho, cada ideia e cada gesto de cuidado seu ajudaram a
                construir uma educação melhor em São Caetano do Sul. Este ano foi mais
                bonito porque você esteve com a gente.
            </p>
            <p>
                Que o Natal traga descanso, alegria e bons encontros para você e sua
                família, e que 2027 chegue cheio de saúde, sonhos e novas conquistas.
            </p>
            <p class="letter__sign">Com carinho,<br><strong>Equipe CECAPE e SEEDUC</strong></p>
        </div>
    </section>

    <?php if ($imageCount > 0): ?>
    <section class="gallery" aria-labelledby="titulo-galeria">
        <h2 id="titulo-galeria">Suas imagens de Natal</h2>
        <p class="gallery__lead">
            Criamos <?= $imageCount === 1 ? 'esta arte' : "estas {$imageCount} artes" ?> especialmente para você.
            Guarde, compartilhe e espalhe a alegria!
        </p>

        <a class="button" href="download.php?t=<?= e($employee['token']) ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0l-5-5m5 5l5-5M4 20h16"/></svg>
            <?= $imageCount === 1 ? 'Baixar a imagem' : 'Baixar todas as imagens' ?>
            <small>arquivo .zip · <?= $imageCount ?> <?= $imageCount === 1 ? 'imagem' : 'imagens' ?></small>
        </a>

        <?php if ($avatars !== []): ?>
        <ul class="avatars">
            <?php foreach ($avatars as $image): $src = (string) media_url($image['image_url']); ?>
                <li>
                    <a href="<?= e($src) ?>" target="_blank" rel="noopener">
                        <img src="<?= e($thumb($image)) ?>" loading="lazy"
                             alt="<?= e(($image['caption'] ?: 'Avatar') . ' — ' . $name) ?>">
                    </a>
                    <p><?= e($image['kind'] === 'avatar_natal' ? 'Você no clima de Natal' : 'Você no dia a dia') ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>

        <?php if ($scenes !== []): ?>
        <?php if ($avatars !== []): ?><h3>As cenas do seu vídeo</h3><?php endif; ?>
        <ul class="gallery__grid">
            <?php foreach ($scenes as $image): $src = (string) media_url($image['image_url']); ?>
                <li>
                    <a href="<?= e($src) ?>" target="_blank" rel="noopener">
                        <img src="<?= e($thumb($image)) ?>" loading="lazy"
                             alt="<?= e($image['caption'] ?: 'Imagem de Natal — ' . $name) ?>">
                    </a>
                    <?php if (trim((string) $image['caption']) !== ''): ?>
                        <p><?= e($image['caption']) ?></p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <p class="hint">Toque em uma imagem para abrir no tamanho original.</p>
    </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/_rodape.php'; ?>
