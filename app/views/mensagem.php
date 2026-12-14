<?php
// app/views/mensagem.php — a página da pessoa: vídeo, passagem, carta e imagens
declare(strict_types=1);
/** @var array $employee */
/** @var array $images */
$name       = greeting_name($employee);
$token      = (string) $employee['token'];
$videoUrl   = media_url($employee['video_url']);
$posterUrl  = media_url($employee['video_poster_url']);
$thumb      = static fn (array $i): string => (string) media_url(($i['thumb_url'] ?? '') !== '' ? $i['thumb_url'] : $i['image_url']);
$fileSlug   = Organizer::slug($name);
$ticketUrl  = 'lembranca.php?t=' . rawurlencode($token);
$videoSrc   = $videoUrl !== null ? $videoUrl . '#t=0.1' : null;   // "#t=0.1" faz o celular mostrar o 1º quadro
$iconDown   = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0l-5-5m5 5l5-5M4 20h16"/></svg>';

$pageTitle  = "Feliz Natal, {$name}! · Expresso da Gratidão";
$metaTitle  = "Feliz Natal, {$name}! Tem um presente do CECAPE para você";
require __DIR__ . '/_topo.php';
?>
<main>
    <section class="hero">
        <p class="hero__kicker">Uma viagem especial preparada para</p>
        <h1><?= e(script_name($name)) ?></h1>
    </section>

    <section class="video wrap" aria-label="Sua mensagem de Natal em vídeo">
        <div class="video__frame">
            <?php if ($videoUrl !== null): ?>
                <video controls playsinline preload="metadata"
                       <?= $posterUrl !== null ? 'poster="' . e($posterUrl) . '"' : '' ?>>
                    <source src="<?= e($videoSrc) ?>">
                    Seu navegador não reproduz vídeos.
                    <a href="<?= e($videoUrl) ?>">Baixe o vídeo aqui</a>.
                </video>
            <?php else: ?>
                <div class="video__empty">
                    <p>Seu vídeo está sendo preparado com muito carinho. Volte em breve!</p>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($videoUrl !== null): ?>
            <p class="hint">Aumente o som e aperte o play.</p>
        <?php endif; ?>
    </section>

    <section class="keepsakes wrap" aria-labelledby="titulo-lembrancas">
        <h2 id="titulo-lembrancas">Suas lembranças da viagem</h2>
        <div class="actions">
            <a class="button" href="<?= e($ticketUrl) ?>&amp;baixar=1"><?= $iconDown ?> Baixar minha passagem</a>
            <?php if ($videoUrl !== null): ?>
                <a class="button" href="<?= e($videoUrl) ?>"
                   download="video-de-natal-<?= e($fileSlug) ?>.<?= e(pathinfo((string) parse_url($videoUrl, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'mp4') ?>"><?= $iconDown ?> Baixar o vídeo</a>
            <?php endif; ?>
            <?php if ($images !== []): ?>
                <a class="button button--ghost" href="download.php?t=<?= e($token) ?>"><?= $iconDown ?> Baixar todas as imagens (.zip)</a>
            <?php endif; ?>
        </div>

        <figure class="keepsakes__ticket">
            <a href="<?= e($ticketUrl) ?>" target="_blank" rel="noopener">
                <img src="<?= e($ticketUrl) ?>" width="1800" height="720" loading="lazy"
                     alt="Passagem do Expresso da Gratidão em nome de <?= e($name) ?>">
            </a>
            <figcaption>Sua passagem do Expresso da Gratidão</figcaption>
        </figure>
    </section>

    <section class="letter wrap">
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
            <p class="letter__sign">Com gratidão,<br><strong>Equipe CECAPE</strong></p>
        </div>
    </section>

    <?php if ($images !== []): ?>
    <section class="gallery wrap" aria-labelledby="titulo-galeria">
        <h2 id="titulo-galeria">Seu álbum da viagem</h2>
        <p class="gallery__lead">As imagens criadas para você. Toque em uma delas para abrir no tamanho original.</p>
        <ul class="gallery__grid">
            <?php foreach ($images as $n => $image): $src = (string) media_url($image['image_url']); ?>
                <li>
                    <a href="<?= e($src) ?>" target="_blank" rel="noopener">
                        <img src="<?= e($thumb($image)) ?>" loading="lazy"
                             alt="<?= e($image['caption'] ?: 'Imagem ' . ($n + 1) . ' de ' . $name) ?>">
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/_rodape.php'; ?>
