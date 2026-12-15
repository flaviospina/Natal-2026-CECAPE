<?php
// admin/envios.php — controle de envio dos e-mails: quem já recebeu, quem falta, e ajustes manuais.
// Acesso: …/natal2026/admin/envios.php  (pede a senha ADMIN_KEY do .env)
declare(strict_types=1);

require dirname(__DIR__) . '/app/config.php';
require dirname(__DIR__) . '/app/Database.php';
require dirname(__DIR__) . '/app/helpers.php';
require dirname(__DIR__) . '/app/Sending.php';

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');

$key     = (string) ($_POST['key'] ?? '');
$action  = (string) ($_POST['action'] ?? '');
$message = '';
$good    = false;
$people  = null;
$summary = [];

if (ADMIN_KEY === '') {
    $message = 'Tela desativada: defina ADMIN_KEY no arquivo .env para usar.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(ADMIN_KEY, $key)) {
        http_response_code(401);
        sleep(1);
        $message = 'Senha incorreta.';
    } else {
        try {
            $sending = new Sending(Database::get());
            $ids = array_map('intval', (array) ($_POST['ids'] ?? []));

            if ($action === 'paste') {
                [$count, $missing] = $sending->markSentByEmails((string) ($_POST['emails'] ?? ''));
                $message = "{$count} pessoa(s) marcada(s) como enviado.";
                if ($missing !== []) $message .= ' Não encontrei no cadastro: ' . implode(', ', $missing) . '.';
                $good = true;
            } elseif (str_starts_with($action, 'set:')) {
                $count = $sending->setStatus($ids, substr($action, 4));
                $message = $ids === [] ? 'Selecione ao menos uma pessoa na lista.' : "{$count} pessoa(s) alterada(s).";
                $good = $ids !== [];
            }
            $people  = $sending->people();
            $summary = $sending->summary();
        } catch (Throwable $ex) {
            error_log('natal2026 envios: ' . $ex->getMessage());
            $message = 'Erro: ' . $ex->getMessage();
        }
    }
}

$labels = [
    'pendente' => 'Pendente', 'enviando' => 'Em envio', 'enviado' => 'Enviado',
    'erro' => 'Erro', 'descadastrado' => 'Não enviar', 'sem_email' => 'Sem e-mail',
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Controle de envio · Natal 2026 CECAPE</title>
<style>
    * { box-sizing: border-box; }
    body { font: 16px/1.5 system-ui, -apple-system, "Segoe UI", Arial, sans-serif; color: #101c42; background: #f6edd8; margin: 0; padding: 24px 16px 60px; }
    main { max-width: 1080px; margin: 0 auto; }
    h1 { margin: 0 0 4px; }
    h2 { margin: 30px 0 10px; font-size: 1.15rem; }
    .box { background: #fff; border-radius: 14px; padding: 18px 20px; box-shadow: 0 6px 18px -12px rgba(16, 28, 66, .5); margin: 16px 0; }
    label { font-weight: 700; display: block; margin-bottom: 6px; }
    input[type=password], textarea { font: inherit; padding: 10px 12px; border: 2px solid #d8c9a4; border-radius: 10px; width: 100%; }
    input[type=password] { max-width: 340px; }
    textarea { min-height: 110px; }
    button { font: inherit; font-weight: 700; padding: 10px 18px; border: 0; border-radius: 999px; cursor: pointer; margin: 12px 8px 0 0; color: #fff; background: #101d45; }
    button.ok { background: #14633f; } button.warn { background: #a85b00; } button.light { background: #5b6584; }
    .msg { background: #fde3e3; border-left: 5px solid #b3122b; padding: 12px 16px; border-radius: 8px; font-weight: 700; }
    .msg.good { background: #e3f4e9; border-left-color: #14633f; }
    .cards { display: flex; flex-wrap: wrap; gap: 10px; }
    .card { background: #fff; border-radius: 12px; padding: 10px 16px; min-width: 112px; box-shadow: 0 4px 12px -10px rgba(16, 28, 66, .5); }
    .card b { display: block; font-size: 1.7rem; line-height: 1.1; }
    .scroll { overflow-x: auto; }
    table { border-collapse: collapse; width: 100%; font-size: .9rem; }
    td, th { text-align: left; padding: 6px 8px; border-bottom: 1px solid #efe4cb; vertical-align: top; }
    th { color: #5b4a22; }
    .tag { display: inline-block; padding: 1px 10px; border-radius: 999px; font-weight: 700; font-size: .8rem; color: #fff; background: #5b6584; white-space: nowrap; }
    .tag.enviado { background: #14633f; } .tag.pendente { background: #a85b00; } .tag.erro { background: #b3122b; } .tag.enviando { background: #1f5fae; }
    small { color: #5b6584; }
    a { color: #101d45; }
</style>
</head>
<body>
<main>
    <h1>Controle de envio</h1>
    <p>Natal 2026 · CECAPE — quem já recebeu o e-mail, quem falta e ajustes manuais.</p>

    <?php if ($message !== ''): ?><p class="msg <?= $good ? 'good' : '' ?>"><?= e($message) ?></p><?php endif; ?>

    <?php if (ADMIN_KEY !== ''): ?>
    <form method="post">
        <div class="box">
            <label for="key">Senha (ADMIN_KEY do arquivo .env)</label>
            <input type="password" id="key" name="key" value="<?= e($people !== null ? $key : '') ?>" required autocomplete="off">
            <div><button type="submit" name="action" value="view">Ver situação</button></div>
        </div>

        <?php if ($people !== null): ?>
        <div class="cards">
            <?php foreach ($labels as $status => $label): ?>
                <div class="card"><b><?= (int) ($summary[$status] ?? 0) ?></b><?= e($label) ?></div>
            <?php endforeach; ?>
        </div>
        <p><small>
            <strong>Em envio</strong> = entregue ao n8n, mas sem confirmação (o fluxo parou no meio).
            Essas pessoas <strong>não</strong> são enviadas de novo sozinhas: confira na caixa de enviados e marque como
            “Enviado” ou devolva para “Pendente”.
        </small></p>

        <h2>Marcar quem já recebeu (colando os e-mails)</h2>
        <div class="box">
            <label for="emails">Cole aqui os e-mails que já foram enviados</label>
            <textarea id="emails" name="emails" placeholder="Pode colar texto copiado do n8n ou da caixa de enviados: só os endereços de e-mail são aproveitados."></textarea>
            <button type="submit" name="action" value="paste" class="ok">Marcar estes e-mails como enviados</button>
        </div>

        <h2>Pessoas</h2>
        <div class="box">
            <button type="button" class="light" onclick="document.querySelectorAll('input[name=\'ids[]\']').forEach(c => c.checked = !c.checked)">Inverter seleção</button>
            <button type="submit" name="action" value="set:enviado" class="ok">Marcar selecionados como ENVIADO</button>
            <button type="submit" name="action" value="set:pendente" class="warn"
                    onclick="return confirm('Devolver os selecionados para a fila? Eles receberão o e-mail no próximo envio.');">Devolver selecionados para PENDENTE</button>
            <button type="submit" name="action" value="set:descadastrado" class="light">Não enviar para os selecionados</button>
            <div class="scroll">
            <table style="margin-top:14px">
                <tr><th></th><th>Nome</th><th>E-mail</th><th>Situação</th><th>Enviado em</th><th>Abriu</th><th>Link</th></tr>
                <?php foreach ($people as $person): ?>
                <tr>
                    <td><input type="checkbox" name="ids[]" value="<?= (int) $person['id'] ?>" aria-label="Selecionar <?= e($person['full_name']) ?>"></td>
                    <td><?= e(greeting_name($person)) ?><br><small><?= e($person['full_name']) ?></small></td>
                    <td><?= $person['email'] ? e($person['email']) : '<small>sem e-mail</small>' ?></td>
                    <td>
                        <span class="tag <?= e($person['send_status']) ?>"><?= e($labels[$person['send_status']] ?? $person['send_status']) ?></span>
                        <?php if ($person['send_error']): ?><br><small><?= e($person['send_error']) ?></small><?php endif; ?>
                    </td>
                    <td><?= $person['sent_at'] ? e(date('d/m H:i', strtotime($person['sent_at']))) : '—' ?></td>
                    <td><?= (int) $person['view_count'] > 0 ? 'sim (' . (int) $person['view_count'] . '×)' : '—' ?></td>
                    <td><?php if ($person['token']): ?><a href="<?= e(BASE_URL . '/?t=' . $person['token']) ?>" target="_blank" rel="noopener">abrir</a><?php endif; ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
            </div>
        </div>
        <?php endif; ?>
    </form>
    <?php endif; ?>
</main>
</body>
</html>
