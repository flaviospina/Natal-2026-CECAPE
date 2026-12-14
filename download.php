<?php
// download.php — monta e entrega o .zip com todas as imagens da pessoa (…/download.php?t=TOKEN)
declare(strict_types=1);

require __DIR__ . '/app/config.php';
require __DIR__ . '/app/Database.php';
require __DIR__ . '/app/helpers.php';

function fail(int $status, string $title, string $message): never
{
    send_page_headers();
    http_response_code($status);
    $errorTitle   = $title;
    $errorMessage = $message;
    require __DIR__ . '/app/views/aviso.php';
    exit;
}

/** Baixa por HTTP uma imagem que não está neste servidor. */
function fetch_remote(string $url): ?string
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 3,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
    ]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ($body !== false && $code === 200) ? $body : null;
}

$tmpFile = null;

try {
    $token    = read_token();
    $employee = $token !== null ? find_employee_by_token($token) : null;
    if ($employee === null) {
        fail(404, 'Não encontramos as suas imagens', 'Abra novamente o link que você recebeu por e-mail.');
    }

    $images = find_employee_images((int) $employee['id']);
    if ($images === []) {
        fail(404, 'Imagens ainda não disponíveis', 'As suas imagens ainda estão sendo preparadas. Volte em breve!');
    }

    @set_time_limit(120);
    $tmpFile = tempnam(sys_get_temp_dir(), 'natal');
    $zip = new ZipArchive();
    if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Não foi possível criar o arquivo .zip temporário.');
    }

    $added = 0;
    foreach ($images as $i => $image) {
        $url = (string) media_url($image['image_url']);
        $ext = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) $ext = 'jpg';
        // Arquivos organizados mantêm o nome (avatar-natal, cena-01…); os demais são numerados.
        $base = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_FILENAME));
        $name = preg_match('/^(avatar-(profissional|natal)|cena-\d{2})$/', $base)
            ? "natal-cecape-2026-{$base}.{$ext}"
            : sprintf('natal-cecape-2026-%02d.%s', $i + 1, $ext);

        $local = media_local_path($image['image_url']);
        if ($local !== null) {
            $zip->addFile($local, $name);
            $zip->setCompressionName($name, ZipArchive::CM_STORE);   // imagem já é compactada
            $added++;
        } elseif (($body = fetch_remote($url)) !== null) {
            $zip->addFromString($name, $body);
            $added++;
        } else {
            error_log("natal2026 download: imagem indisponível ({$url})");
        }
    }
    // O cartão e a passagem personalizados também vão no pacote.
    require_once __DIR__ . '/app/Keepsakes.php';
    foreach (['cartao' => 'cartao-de-natal', 'passagem' => 'passagem-expresso-da-gratidao'] as $type => $label) {
        $file = Keepsakes::file($employee, $images, $type);
        if ($file !== null) {
            $zip->addFile($file, "natal-cecape-2026-{$label}.jpg");
            $zip->setCompressionName("natal-cecape-2026-{$label}.jpg", ZipArchive::CM_STORE);
            $added++;
        }
    }
    $zip->close();

    if ($added === 0) {
        @unlink($tmpFile);
        fail(503, 'Voltamos já!', 'Não conseguimos reunir as suas imagens agora. Tente novamente em alguns minutos.');
    }

    Database::get()->prepare('UPDATE employees SET download_count = download_count + 1 WHERE id = :id')
        ->execute(['id' => $employee['id']]);
    log_event((int) $employee['id'], 'baixou_imagens', "zip com {$added} imagens");

    require_once __DIR__ . '/app/Organizer.php';
    $slug = Organizer::slug(greeting_name($employee));
    $fileName = 'natal-cecape-2026' . ($slug !== '' ? "-{$slug}" : '') . '.zip';

    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Content-Length: ' . filesize($tmpFile));
    header('Cache-Control: no-store, private');
    header('X-Robots-Tag: noindex, nofollow');
    readfile($tmpFile);
} catch (Throwable $ex) {
    error_log('natal2026 download: ' . $ex->getMessage());
    if (!headers_sent()) {
        fail(500, 'Voltamos já!', 'Tivemos um probleminha para preparar o download. Tente novamente em alguns minutos.');
    }
} finally {
    if ($tmpFile !== null && is_file($tmpFile)) @unlink($tmpFile);
}
