<?php
// lembranca.php — cartão de Natal e passagem personalizados da pessoa
//   …/lembranca.php?t=TOKEN&tipo=cartao      (ou tipo=passagem)
//   acrescente &baixar=1 para forçar o download
declare(strict_types=1);

require __DIR__ . '/app/config.php';
require __DIR__ . '/app/Database.php';
require __DIR__ . '/app/helpers.php';
require __DIR__ . '/app/Keepsakes.php';
require __DIR__ . '/app/Organizer.php';

try {
    $type     = (string) ($_GET['tipo'] ?? '');
    $token    = read_token();
    $employee = $token !== null ? find_employee_by_token($token) : null;
    $file     = $employee !== null
        ? Keepsakes::file($employee, find_employee_images((int) $employee['id']), $type)
        : null;

    if ($file === null) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Imagem não encontrada.');
    }

    header('Content-Type: image/jpeg');
    header('Content-Length: ' . filesize($file));
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: private, max-age=3600');

    if (($_GET['baixar'] ?? '') === '1') {
        $label = $type === 'cartao' ? 'cartao-de-natal' : 'passagem-expresso-da-gratidao';
        $name  = Organizer::slug(greeting_name($employee));
        header('Content-Disposition: attachment; filename="' . $label . ($name !== '' ? "-{$name}" : '') . '.jpg"');
        log_event((int) $employee['id'], 'baixou_imagens', $type);
    }
    readfile($file);
} catch (Throwable $ex) {
    error_log('natal2026 lembranca: ' . $ex->getMessage());
    http_response_code(500);
}
