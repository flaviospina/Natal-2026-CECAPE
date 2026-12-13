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

define('APP_ROOT', dirname(__DIR__));

define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_NAME', $_ENV['DB_NAME'] ?? '');
define('DB_USER', $_ENV['DB_USER'] ?? '');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');
define('APP_ENV', $_ENV['APP_ENV'] ?? 'production');

/**
 * Endereço público desta pasta. Se BASE_URL não estiver no .env, é detectado
 * pelo próprio servidor — assim o projeto funciona igual em
 * itthrive.com.br/cecape/natal2026 e em cecapescs.com.br/natal2026.
 */
function detect_base_url(): string
{
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($host === '' || !preg_match('/^[a-z0-9.\-]+(:\d+)?$/i', $host)) return '';

    $https = (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $appRoot = realpath(APP_ROOT) ?: '';
    $path = ($docRoot !== '' && str_starts_with($appRoot, $docRoot))
        ? str_replace(DIRECTORY_SEPARATOR, '/', substr($appRoot, strlen($docRoot)))
        : '';

    return ($https ? 'https' : 'http') . '://' . $host . rtrim($path, '/');
}

define('BASE_URL', rtrim(($_ENV['BASE_URL'] ?? '') !== '' ? $_ENV['BASE_URL'] : detect_base_url(), '/'));

// Vídeos e imagens: por padrão ficam na pasta "midia" deste projeto.
// No banco grava-se só o caminho relativo (ex.: aline/video.mp4).
define('MEDIA_BASE_URL', rtrim(($_ENV['MEDIA_BASE_URL'] ?? '') !== '' ? $_ENV['MEDIA_BASE_URL'] : BASE_URL . '/midia', '/'));
define('MEDIA_BASE_PATH', rtrim(($_ENV['MEDIA_BASE_PATH'] ?? '') !== '' ? $_ENV['MEDIA_BASE_PATH'] : APP_ROOT . '/midia', '/'));

// Token que o n8n envia no cabeçalho X-Webhook-Token.
define('N8N_WEBHOOK_TOKEN', $_ENV['N8N_WEBHOOK_TOKEN'] ?? '');
// Senha da tela admin/organizar.php. Vazia = tela desativada.
define('ADMIN_KEY', $_ENV['ADMIN_KEY'] ?? '');

date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
    ini_set('log_errors', '1');
    ini_set('error_log', APP_ROOT . '/logs/php-error.log');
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
