<?php
// app/helpers.php
declare(strict_types=1);

/** Escapa texto para saída em HTML. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Primeiro nome, com a inicial maiúscula ("MARIA APARECIDA" -> "Maria"). */
function first_name(string $fullName): string
{
    $first = strtok(trim($fullName), ' ') ?: '';
    return mb_convert_case($first, MB_CASE_TITLE, 'UTF-8');
}

/**
 * Como a pessoa é chamada na página: "Profª. Aline", "Dona Therezinha"…
 * Sem display_name cadastrado, usa o primeiro nome do nome completo.
 */
function greeting_name(array $employee): string
{
    $name = trim((string) ($employee['display_name'] ?? ''));
    if ($name === '') $name = first_name((string) $employee['full_name']);
    return trim(trim((string) ($employee['title'] ?? '')) . ' ' . $name);
}

/**
 * Nome para a letra cursiva: nela o ponto depois do "ª" fica solto
 * ("Profª ."), então escrevemos "Profª Aline".
 */
function script_name(string $name): string
{
    return str_replace('ª.', 'ª', $name);
}

/** O token do link pessoal tem sempre 32 caracteres hexadecimais. */
function read_token(): ?string
{
    $token = strtolower(trim((string) ($_GET['t'] ?? '')));
    return preg_match('/^[a-f0-9]{32}$/', $token) ? $token : null;
}

function find_employee_by_token(string $token): ?array
{
    $stmt = Database::get()->prepare(
        'SELECT * FROM employees
          WHERE token = :token AND active = 1
          LIMIT 1'
    );
    $stmt->execute(['token' => $token]);
    return $stmt->fetch() ?: null;
}

function find_employee_images(int $employeeId): array
{
    $stmt = Database::get()->prepare(
        'SELECT * FROM employee_images
          WHERE employee_id = :id
          ORDER BY sort_order, id'
    );
    $stmt->execute(['id' => $employeeId]);
    return $stmt->fetchAll();
}

function log_event(int $employeeId, string $event, ?string $detail = null): void
{
    $stmt = Database::get()->prepare(
        'INSERT INTO access_logs (employee_id, event, detail) VALUES (:id, :event, :detail)'
    );
    $stmt->execute(['id' => $employeeId, 'event' => $event, 'detail' => $detail]);
}

/**
 * Caminho da logo em assets/img. Aceita png, svg, webp ou jpg com o mesmo
 * nome-base (ex.: logo-cecape.png), para trocar o arquivo sem mexer no código.
 */
function logo_src(string $baseName): string
{
    foreach (['png', 'svg', 'webp', 'jpg'] as $ext) {
        $file = dirname(__DIR__) . "/assets/img/{$baseName}.{$ext}";
        if (is_file($file)) {
            return "assets/img/{$baseName}.{$ext}?v=" . filemtime($file);
        }
    }
    return '';
}

/** Cabeçalhos comuns: o link é pessoal, então nada de cache, indexação ou referer. */
function send_page_headers(): void
{
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, private');
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
}

/**
 * Se a mídia estiver neste servidor (dentro de MEDIA_BASE_PATH), devolve o
 * caminho físico do arquivo; senão devolve null.
 */
function media_local_path(string $value): ?string
{
    if (MEDIA_BASE_PATH === '') return null;
    $value = trim($value);

    if (preg_match('#^https?://#i', $value)) {
        if (MEDIA_BASE_URL === '' || stripos($value, MEDIA_BASE_URL . '/') !== 0) return null;
        $value = substr($value, strlen(MEDIA_BASE_URL) + 1);
    }
    $relative = rawurldecode(strtok($value, '?#') ?: '');

    $base = realpath(MEDIA_BASE_PATH);
    $path = realpath(MEDIA_BASE_PATH . '/' . ltrim($relative, '/'));
    // Garante que o arquivo está dentro da pasta de mídia (sem "../").
    if ($base === false || $path === false || !str_starts_with($path, $base . DIRECTORY_SEPARATOR)) {
        return null;
    }
    return is_file($path) ? $path : null;
}
