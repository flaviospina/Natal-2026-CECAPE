<?php
// index.php — página natalina personalizada (…/?t=TOKEN)
declare(strict_types=1);

require __DIR__ . '/app/config.php';
require __DIR__ . '/app/Database.php';
require __DIR__ . '/app/helpers.php';
require __DIR__ . '/app/Organizer.php';

send_page_headers();

$employee = null;
$images   = [];

try {
    $token = read_token();
    if ($token !== null) {
        $employee = find_employee_by_token($token);
    }

    if ($employee !== null) {
        $images = find_employee_images((int) $employee['id']);

        // Registra a visita (usado no acompanhamento do envio).
        Database::get()->prepare(
            'UPDATE employees
                SET view_count = view_count + 1,
                    first_viewed_at = COALESCE(first_viewed_at, NOW()),
                    last_viewed_at = NOW()
              WHERE id = :id'
        )->execute(['id' => $employee['id']]);
        log_event((int) $employee['id'], 'visualizou');
    }
} catch (Throwable $ex) {
    error_log('natal2026 index: ' . $ex->getMessage());
    http_response_code(500);
    $errorTitle   = 'Voltamos já!';
    $errorMessage = 'Tivemos um probleminha para abrir a sua mensagem. Tente novamente em alguns minutos.';
    require __DIR__ . '/app/views/aviso.php';
    exit;
}

if ($employee === null) {
    http_response_code(404);
    $errorTitle   = 'Não encontramos a sua mensagem';
    $errorMessage = 'Este link parece incompleto ou não é mais válido. Abra novamente o link que você recebeu por e-mail.';
    require __DIR__ . '/app/views/aviso.php';
    exit;
}

require __DIR__ . '/app/views/mensagem.php';
