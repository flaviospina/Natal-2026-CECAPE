<?php
// admin/organizar.php — organiza as pastas de mídia e cadastra as pessoas no banco.
// Acesso: …/natal2026/admin/organizar.php  (pede a senha ADMIN_KEY do .env)
declare(strict_types=1);

require dirname(__DIR__) . '/app/config.php';
require dirname(__DIR__) . '/app/Database.php';
require dirname(__DIR__) . '/app/helpers.php';
require dirname(__DIR__) . '/app/Organizer.php';

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');

$action  = (string) ($_POST['action'] ?? '');
$key     = (string) ($_POST['key'] ?? '');
$message = '';
$scan    = null;
$results = [];
$pending = 0;

if (ADMIN_KEY === '') {
    $message = 'Tela desativada: defina ADMIN_KEY no arquivo .env para usar.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(ADMIN_KEY, $key)) {
        http_response_code(401);
        sleep(1);
        $message = 'Senha incorreta.';
    } else {
        try {
            @set_time_limit(300);
            $organizer = new Organizer(Database::get());
            $scan = $organizer->scan();
            if ($action === 'apply') {
                $organizer->migrate();
                foreach ($scan['people'] as $slug => $person) {
                    $results[$slug] = $organizer->apply($person);
                }
                $pending = $organizer->thumbsPending();
                $scan = $organizer->scan();   // relê para mostrar como ficou
            }
        } catch (Throwable $ex) {
            error_log('natal2026 organizar: ' . $ex->getMessage());
            $message = 'Erro: ' . $ex->getMessage();
        }
    }
}

$kindLabel = [
    'ok' => 'já organizado', 'video' => 'vídeo', 'imagem' => 'imagem',
];
$short = static fn (string $path): string => ltrim(str_replace(APP_ROOT, '', $path), '/');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Organizar mídia · Natal 2026 CECAPE</title>
<style>
    body { font: 16px/1.5 system-ui, -apple-system, "Segoe UI", Arial, sans-serif; color: #2a1a14; background: #fff7ea; margin: 0; padding: 24px 16px 60px; }
    main { max-width: 980px; margin: 0 auto; }
    h1 { color: #7a0b1c; margin: 0 0 4px; }
    h2 { color: #0c3f29; margin: 34px 0 10px; font-size: 1.2rem; }
    .box { background: #fff; border-radius: 14px; padding: 18px 20px; box-shadow: 0 6px 18px -12px rgba(74, 12, 22, .5); margin: 16px 0; }
    label { font-weight: 700; display: block; margin-bottom: 6px; }
    input[type=password] { font: inherit; padding: 10px 12px; border: 2px solid #e0cfae; border-radius: 10px; width: 100%; max-width: 340px; }
    button { font: inherit; font-weight: 700; padding: 11px 20px; border: 0; border-radius: 999px; cursor: pointer; margin: 14px 8px 0 0; color: #fff; background: #14633f; }
    button.danger { background: #b3122b; }
    .msg { background: #fde3e3; border-left: 5px solid #b3122b; padding: 12px 16px; border-radius: 8px; font-weight: 700; }
    .good { background: #e3f4e9; border-left-color: #14633f; }
    .warn { color: #a85b00; font-weight: 700; margin: 4px 0 0; }
    table { border-collapse: collapse; width: 100%; font-size: .88rem; margin-top: 8px; }
    td, th { text-align: left; padding: 4px 8px; border-bottom: 1px solid #f0e4cf; vertical-align: top; word-break: break-word; }
    th { color: #6a564c; font-weight: 700; }
    details { background: #fff; border-radius: 12px; padding: 10px 16px; margin: 8px 0; box-shadow: 0 4px 12px -10px rgba(74, 12, 22, .5); }
    summary { cursor: pointer; font-weight: 700; }
    summary small { font-weight: 400; color: #6a564c; }
    code { background: #f6ecd9; padding: 1px 5px; border-radius: 4px; }
    ul { margin: 6px 0; padding-left: 22px; }
    a { color: #b3122b; }
</style>
</head>
<body>
<main>
    <h1>Organizar mídia</h1>
    <p>Natal 2026 · CECAPE — renomeia as pastas das pessoas para o padrão do sistema e cadastra tudo no banco.</p>

    <?php if ($message !== ''): ?><p class="msg"><?= e($message) ?></p><?php endif; ?>

    <?php if (ADMIN_KEY !== ''): ?>
    <form method="post" class="box">
        <label for="key">Senha (ADMIN_KEY do arquivo .env)</label>
        <input type="password" id="key" name="key" value="<?= e($scan !== null ? $key : '') ?>" required autocomplete="off">
        <div>
            <button type="submit" name="action" value="simulate">1. Simular (não altera nada)</button>
            <button type="submit" name="action" value="apply" class="danger"
                    onclick="return confirm('Mover os arquivos e gravar no banco agora?');">2. Organizar de verdade</button>
        </div>
        <p style="margin:12px 0 0;font-size:.9rem;color:#6a564c">
            Procura pastas com o nome das pessoas em qualquer lugar dentro da pasta do projeto e leva tudo para
            <code>midia/&lt;pasta-padronizada&gt;/</code>. Pode rodar quantas vezes precisar.
        </p>
    </form>
    <?php endif; ?>

    <?php if ($scan !== null): ?>
        <?php if ($action === 'apply'): ?>
            <p class="msg good">Organização concluída: <?= count($results) ?> pessoas gravadas no banco.</p>
            <?php if ($pending > 0): ?>
                <p class="msg">Faltou gerar <?= $pending ?> miniatura(s) por limite de tempo. Clique em “Organizar de verdade” de novo para continuar.</p>
            <?php endif; ?>
        <?php else: ?>
            <p class="msg good">Simulação: nada foi alterado. Confira abaixo e, se estiver certo, clique em “Organizar de verdade”.</p>
        <?php endif; ?>

        <h2>Resumo</h2>
        <div class="box">
            <ul>
                <li><strong><?= count($scan['people']) ?></strong> pessoas com pasta encontrada</li>
                <li><strong><?= count($scan['missing']) ?></strong> pessoas da relação sem pasta</li>
                <li><strong><?= count($scan['unknown']) ?></strong> pastas com mídia que não estão na relação</li>
                <li><strong><?= count($scan['ignored']) ?></strong> pastas ignoradas (“não fazer”)</li>
            </ul>
            <?php if ($scan['missing'] !== []): ?>
                <p class="warn">Sem pasta: <?= e(implode(', ', array_column($scan['missing'], 'folder'))) ?></p>
            <?php endif; ?>
            <?php if ($scan['unknown'] !== []): ?>
                <p class="warn">Fora da relação (confira o nome da pasta ou inclua em app/roster.php): <?= e(implode(' · ', $scan['unknown'])) ?></p>
            <?php endif; ?>
            <?php if ($scan['ignored'] !== []): ?>
                <p>Ignoradas: <?= e(implode(' · ', $scan['ignored'])) ?></p>
            <?php endif; ?>
        </div>

        <?php if ($scan['people'] === []): ?>
        <h2>Onde procurei</h2>
        <div class="box">
            <p>Pasta do projeto no servidor: <code><?= e(APP_ROOT) ?></code></p>
            <?php if ($scan['visited'] === []): ?>
                <p class="warn">Não há nenhuma pasta de pessoas aqui dentro. As pastas ("Aline", "Carlão - ok"…) ainda
                precisam ser enviadas para o servidor: compacte-as em um .zip, envie para
                <code>midia/</code> pelo Gerenciador de Arquivos e extraia.</p>
            <?php else: ?>
                <p>Pastas que existem aqui dentro (e quantas imagens/vídeos há diretamente em cada uma):</p>
                <table>
                    <tr><th>Pasta</th><th>Imagens/vídeos</th></tr>
                    <?php foreach ($scan['visited'] as $dir): ?>
                        <tr><td><?= e($dir['path']) ?></td><td><?= (int) $dir['media'] ?></td></tr>
                    <?php endforeach; ?>
                </table>
                <p class="warn">Nenhuma delas tem o nome de alguém da relação. Envie esta tela para ajustarmos.</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <h2>Pessoas</h2>
        <?php foreach ($scan['people'] as $slug => $person):
            $warnings = $person['plan']['warnings'];
            $result = $results[$slug] ?? null;
            if ($result !== null) $warnings = array_merge($result['errors'], $warnings);
        ?>
        <details <?= $warnings !== [] ? 'open' : '' ?>>
            <summary>
                <?= $warnings === [] ? '✅' : '⚠️' ?>
                <?= e(trim(($person['title'] ?? '') . ' ' . $person['name'])) ?>
                <small>— <?= e($person['category'] === 'professor' ? 'professor(a)' : 'funcionário(a)') ?> · midia/<?= e($slug) ?>/</small>
            </summary>
            <?php foreach ($warnings as $warning): ?><p class="warn"><?= e($warning) ?></p><?php endforeach; ?>
            <?php if ($result !== null && $result['link'] !== ''): ?>
                <p>Link pessoal: <a href="<?= e($result['link']) ?>" target="_blank" rel="noopener"><?= e($result['link']) ?></a></p>
            <?php endif; ?>
            <table>
                <tr><th>Arquivo encontrado</th><th>Fica como</th><th>Tipo</th></tr>
                <?php foreach ($person['plan']['moves'] as $move): ?>
                <tr>
                    <td><?= e($short($move['from'])) ?></td>
                    <td><?= e($short($move['to'])) ?></td>
                    <td><?= e($kindLabel[$move['kind']] ?? $move['kind']) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </details>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
</body>
</html>
