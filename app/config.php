<?php
// app/config.php
declare(strict_types=1);

$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        [$k, $v] = array_map('trim', explode('=', $line, 2) + [1 => '']);
        $_ENV[$k] = $v;
    }
}

define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_NAME', $_ENV['DB_NAME'] ?? '');
define('DB_USER', $_ENV['DB_USER'] ?? '');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');
define('APP_ENV', $_ENV['APP_ENV'] ?? 'production');

// Endereço público desta página (sem barra no final).
define('BASE_URL', rtrim($_ENV['BASE_URL'] ?? '', '/'));

// Onde ficam os vídeos e as imagens no servidor do CECAPE.
// No banco pode-se gravar a URL completa OU só o caminho relativo a esta base.
define('MEDIA_BASE_URL', rtrim($_ENV['MEDIA_BASE_URL'] ?? '', '/'));
// Pasta física correspondente a MEDIA_BASE_URL (usada para montar o .zip sem
// baixar os arquivos por HTTP). Opcional.
define('MEDIA_BASE_PATH', rtrim($_ENV['MEDIA_BASE_PATH'] ?? '', '/'));

// Token que o n8n envia no cabeçalho X-Webhook-Token.
define('N8N_WEBHOOK_TOKEN', $_ENV['N8N_WEBHOOK_TOKEN'] ?? '');

date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
    ini_set('log_errors', '1');
    ini_set('error_log', dirname(__DIR__) . '/logs/php-error.log');
}

/**
 * Converte o valor gravado no banco (URL completa ou caminho relativo)
 * em URL pública.
 */
function media_url(?string $value): ?string
{
    $value = trim((string) $value);
    if ($value === '') return null;
    if (preg_match('#^https?://#i', $value)) return $value;
    return MEDIA_BASE_URL . '/' . ltrim($value, '/');
}
