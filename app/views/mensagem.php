<?php
// app/views/mensagem.php — a página da pessoa: vídeo, lembranças, carta e galeria
declare(strict_types=1);
/** @var array $employee */
/** @var array $images */
$name       = greeting_name($employee);
$token      = (string) $employee['token'];
$videoUrl   = media_url($employee['video_url']);
$posterUrl  = media_url($employee['video_poster_url']);
$avatars    = array_values(array_filter($images, fn ($i) => str_starts_with((string) ($i['kind'] ?? 'cena'), 'avatar')));
$scenes     = array_values(array_filter($images, fn ($i) => !str_starts_with((string) ($i['kind'] ?? 'cena'), 'avatar')));
$thumb      = static fn (array $i): string => (string) media_url(($i['thumb_url'] ?? '') !== '' ? $i['thumb_url'] : $i['image_url']);
$fileSlug   = Organizer::slug($name);
$keepsake   = static fn (string $type, bool $download = false): string =>
    'lembranca.php?t=' . rawurlencode($token) . '&tipo=' . $type . ($download ? '&baixar=1' : '');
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
        <?php if ($videoUrl !== null): ?>
            <p class="hint">Aumente o som e aperte o play.</p>
        <?php endif; ?>
    </section>

    <section class="keepsakes wrap" aria-labelledby="titulo-lembrancas">
        <h2 id="titulo-lembrancas">Suas lembranças da viagem</h2>
        <div class="actions">
            <a class="button" href="<?= e($keepsake('cartao', true)) ?>"><?= $iconDown ?> Baixar meu cartão de Natal</a>
            <a class="button" href="<?= e($keepsake('passagem', true)) ?>"><?= $iconDown ?> Baixar minha passagem</a>
            <?php if ($videoUrl !== null): ?>
                <a class="button button--ghost" href="<?= e($videoUrl) ?>"
                   download="video-de-natal-<?= e($fileSlug) ?>.<?= e(pathinfo((string) parse_url($videoUrl, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'mp4') ?>"><?= $iconDown ?> Baixar o vídeo</a>
            <?php endif; ?>
        </div>

        <div class="keepsakes__grid">
            <figure class="keepsakes__card">
                <a href="<?= e($keepsake('cartao')) ?>" target="_blank" rel="noopener">
                    <img src="<?= e($keepsake('cartao')) ?>" width="1080" height="1350" loading="lazy"
                         alt="Cartão de Natal: Feliz Natal, <?= e($name) ?>!">
                </a>
                <figcaption>Cartão de Natal</figcaption>
            </figure>
            <figure class="keepsakes__ticket">
                <a href="<?= e($keepsake('passagem')) ?>" target="_blank" rel="noopener">
                    <img src="<?= e($keepsake('passagem')) ?>" width="1800" height="720" loading="lazy"
                         alt="Passagem do Expresso da Gratidão em nome de <?= e($name) ?>">
                </a>
                <figcaption>Passagem do Expresso da Gratidão</figcaption>
            </figure>
        </div>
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
        <p class="gallery__lead">
            <?= $avatars !== [] ? 'Seus avatares e as cenas do seu vídeo.' : 'As imagens criadas para você.' ?>
            Toque em uma imagem para abrir no tamanho original.
        </p>
        <div class="actions">
            <a class="button button--ghost" href="download.php?t=<?= e($token) ?>"><?= $iconDown ?> Baixar tudo de uma vez (.zip)</a>
        </div>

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
                             alt="<?= e($image['caption'] ?: 'Cena do vídeo — ' . $name) ?>">
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/_rodape.php'; ?>
