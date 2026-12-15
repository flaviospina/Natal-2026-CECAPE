<?php
// api/n8n.php — API usada pelo n8n para enviar os e-mails sem repetir ninguém.
// Toda chamada precisa do cabeçalho  X-Webhook-Token: <N8N_WEBHOOK_TOKEN do .env>
//
//   GET  ?acao=pendentes&limite=20   reserva até 20 pessoas e devolve e-mail, assunto e HTML prontos
//   POST ?acao=enviado   {"id": 12}                    confirma o envio
//   POST ?acao=erro      {"id": 12, "erro": "motivo"}  registra a falha
//   GET  ?acao=resumo                                  totais por situação
declare(strict_types=1);

require dirname(__DIR__) . '/app/config.php';
require dirname(__DIR__) . '/app/Database.php';
require dirname(__DIR__) . '/app/helpers.php';
require dirname(__DIR__) . '/app/Sending.php';

function json_response(bool $ok, mixed $data = null, string $msg = '', int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => $ok, 'data' => $data, 'mensagem' => $msg], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$token = (string) ($_SERVER['HTTP_X_WEBHOOK_TOKEN'] ?? '');
if (N8N_WEBHOOK_TOKEN === '' || !hash_equals(N8N_WEBHOOK_TOKEN, $token)) {
    json_response(false, null, 'Token inválido ou ausente.', 401);
}

try {
    $sending = new Sending(Database::get());
    $action  = (string) ($_GET['acao'] ?? '');
    $method  = $_SERVER['REQUEST_METHOD'];
    $body    = json_decode((string) file_get_contents('php://input'), true);
    $body    = is_array($body) ? $body : $_POST;

    if ($action === 'pendentes' && $method === 'GET') {
        $people = $sending->claim((int) ($_GET['limite'] ?? 20));
        json_response(true, $people, count($people) . ' pessoa(s) reservada(s) para envio.');
    }

    if (in_array($action, ['enviado', 'erro'], true) && $method === 'POST') {
        $id = (int) ($body['id'] ?? 0);
        if ($id <= 0) json_response(false, null, 'Informe o id da pessoa.', 422);
        $done = $sending->finish($id, $action === 'enviado', trim((string) ($body['erro'] ?? '')));
        json_response($done, ['id' => $id], $done ? 'Registrado.' : 'Pessoa não estava em envio; nada foi alterado.', $done ? 200 : 409);
    }

    if ($action === 'resumo' && $method === 'GET') {
        json_response(true, $sending->summary());
    }

    json_response(false, null, 'Ação desconhecida.', 404);
} catch (Throwable $ex) {
    error_log('natal2026 api: ' . $ex->getMessage());
    json_response(false, null, 'Erro interno.', 500);
}
