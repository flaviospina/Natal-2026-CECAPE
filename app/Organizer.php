<?php
// app/Organizer.php
// Organiza as pastas de mídia das pessoas e cadastra tudo no banco.
//
// Entrada : pastas com o nome da pessoa ("Aline", "Carlão - ok"…) em qualquer
//           lugar dentro da pasta do projeto (assets/, midia/ ou outra).
// Saída   : midia/<pasta-padronizada>/ com nomes fixos:
//             video.mp4, imagem-01.* … imagem-NN.*  (na ordem do nome original)
//             thumbs/*.jpg (miniaturas para a página abrir rápido)
//           + linhas em employees / employee_images.
declare(strict_types=1);

final class Organizer
{
    private const IMAGE_EXT = ['jpg', 'jpeg', 'png', 'webp'];
    private const VIDEO_EXT = ['mp4', 'm4v', 'mov', 'webm'];
    private const THUMB_SIZE = 640;
    private const TIME_BUDGET = 20; // segundos por execução gerando miniaturas

    private float $startedAt;
    private int $thumbsPending = 0;

    public function __construct(private PDO $pdo)
    {
        $this->startedAt = microtime(true);
    }

    // ------------------------------------------------------------------ nomes

    /** "Dna Therezinha - ok" -> "dna-therezinha" (sem acentos, espaços ou sufixo de controle). */
    public static function slug(string $name): string
    {
        $name = preg_replace('/\s+-\s+(ok|feito|pronto)\s*$/iu', '', trim($name)) ?? $name;
        $name = mb_strtolower($name, 'UTF-8');
        $name = strtr($name, [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n', 'ª' => 'a', 'º' => 'o',
        ]);
        // Pastas enviadas por zip podem vir com acento "decomposto" (letra + sinal).
        $name = preg_replace('/\p{Mn}+/u', '', $name) ?? $name;
        return trim((string) preg_replace('/[^a-z0-9]+/', '-', $name), '-');
    }

    private static function isIgnored(string $folderName): bool
    {
        return str_contains(self::slug($folderName), 'nao-fazer');
    }

    /** @return array<string, array> relação indexada pela pasta padronizada */
    public static function roster(): array
    {
        $bySlug = [];
        foreach (require APP_ROOT . '/app/roster.php' as $person) {
            $person['slug'] = self::slug($person['folder']);
            $bySlug[$person['slug']] = $person;
        }
        return $bySlug;
    }

    // ------------------------------------------------------------------ banco

    /** Cria as colunas novas se ainda não existirem (pode rodar várias vezes). */
    public function migrate(): void
    {
        $has = function (string $table, string $column): bool {
            $stmt = $this->pdo->prepare(
                'SELECT COUNT(*) FROM information_schema.COLUMNS
                  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c'
            );
            $stmt->execute(['t' => $table, 'c' => $column]);
            return (int) $stmt->fetchColumn() > 0;
        };

        $columns = [
            ['employees', 'title', "VARCHAR(10) NULL AFTER full_name"],
            ['employees', 'display_name', "VARCHAR(80) NULL AFTER title"],
            ['employees', 'category', "ENUM('professor','funcionario') NULL AFTER display_name"],
            ['employees', 'media_folder', "VARCHAR(120) NULL AFTER token"],
            ['employee_images', 'kind', "ENUM('avatar_profissional','avatar_natal','cena') NOT NULL DEFAULT 'cena' AFTER employee_id"],
            ['employee_images', 'thumb_url', "VARCHAR(500) NULL AFTER image_url"],
        ];
        foreach ($columns as [$table, $column, $definition]) {
            if (!$has($table, $column)) {
                $this->pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
                if ($column === 'media_folder') {
                    $this->pdo->exec('ALTER TABLE employees ADD UNIQUE KEY uq_employees_media_folder (media_folder)');
                }
            }
        }
        // O e-mail passa a ser opcional: a pessoa é cadastrada pela pasta e o e-mail entra depois.
        $this->pdo->exec('ALTER TABLE employees MODIFY email VARCHAR(190) NULL');
    }

    // ------------------------------------------------------------------ leitura das pastas

    /**
     * Procura as pastas das pessoas.
     * @return array{people: array, ignored: string[], unknown: string[], missing: array}
     */
    public function scan(): array
    {
        $roster = self::roster();
        $found = ['people' => [], 'ignored' => [], 'unknown' => [], 'missing' => [], 'visited' => []];
        // Pastas do próprio sistema, que nunca são de pessoas.
        $system = ['app', 'sql', 'logs', 'admin', 'email', 'previa', 'css', 'js', 'img', 'fonts', 'thumbs', 'lembrancas'];

        $walk = function (string $dir, int $depth) use (&$walk, &$found, $roster, $system): void {
            foreach (scandir($dir) ?: [] as $entry) {
                if ($entry[0] === '.' || !is_dir("{$dir}/{$entry}")) continue;
                if (in_array(strtolower($entry), $system, true)) continue;
                $path = "{$dir}/{$entry}";
                $name = self::utf8($entry, $roster);
                $slug = self::slug($name);

                if (count($found['visited']) < 150) {
                    $found['visited'][] = [
                        'path'  => self::utf8($this->relative($path), []),
                        'media' => count($this->mediaFiles($path, false)),
                    ];
                }

                if (self::isIgnored($name)) {
                    $found['ignored'][] = self::utf8($this->relative($path), []);
                } elseif (isset($roster[$slug])) {
                    $found['people'][$slug]['sources'][] = $path;
                } else {
                    if ($this->mediaFiles($path, false) !== []) {
                        $found['unknown'][] = self::utf8($this->relative($path), []);
                    }
                    if ($depth < 4) $walk($path, $depth + 1);
                }
            }
        };

        // Procura na pasta inteira do projeto (assets/, midia/ ou qualquer outra).
        $walk(APP_ROOT, 0);
        $mediaRoot = realpath(MEDIA_BASE_PATH);
        if ($mediaRoot !== false && !str_starts_with($mediaRoot, (string) realpath(APP_ROOT))) {
            $walk($mediaRoot, 0);
        }

        foreach ($roster as $slug => $person) {
            if (isset($found['people'][$slug])) {
                $found['people'][$slug] += $person;
                $found['people'][$slug]['plan'] = $this->plan($slug, $found['people'][$slug]['sources']);
            } else {
                $found['missing'][] = $person;
            }
        }
        ksort($found['people']);
        return $found;
    }

    /**
     * Nomes de pasta enviados por .zip do Windows podem chegar fora do padrão
     * UTF-8 ("Ângela" vira bytes soltos). Tenta as codificações mais comuns e
     * prefere a que casa com alguém da relação.
     */
    private static function utf8(string $name, array $roster): string
    {
        if (mb_check_encoding($name, 'UTF-8')) return $name;
        $first = null;
        foreach (['CP850', 'Windows-1252', 'ISO-8859-1'] as $encoding) {
            $converted = @mb_convert_encoding($name, 'UTF-8', $encoding);
            if (!is_string($converted) || $converted === '') continue;
            $first ??= $converted;
            if (isset($roster[self::slug($converted)])) return $converted;
        }
        return $first ?? $name;
    }

    private function relative(string $path): string
    {
        return ltrim(str_replace(APP_ROOT, '', $path), '/');
    }

    /** Arquivos de imagem/vídeo de uma pasta. */
    private function mediaFiles(string $dir, bool $recursive = true): array
    {
        $files = [];
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry[0] === '.') continue;
            $path = "{$dir}/{$entry}";
            if (is_dir($path)) {
                if ($recursive && !in_array($entry, ['thumbs', 'lembrancas'], true)) $files = array_merge($files, $this->mediaFiles($path));
                continue;
            }
            $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
            if (in_array($ext, self::IMAGE_EXT, true) || in_array($ext, self::VIDEO_EXT, true)) {
                $files[] = $path;
            }
        }
        usort($files, 'strnatcasecmp');
        return $files;
    }

    /**
     * Decide o nome final de cada arquivo da pessoa.
     * @return array{moves: array, warnings: string[], dest: string}
     */
    private function plan(string $slug, array $sources): array
    {
        $dest = MEDIA_BASE_PATH . '/' . $slug;
        $taken = [];      // nomes padronizados já usados (sem extensão)
        $incoming = [];   // arquivos que ainda precisam de nome
        $moves = [];
        $warnings = [];

        foreach ($sources as $source) {
            foreach ($this->mediaFiles($source) as $file) {
                $base = strtolower(pathinfo($file, PATHINFO_FILENAME));
                $standard = (bool) preg_match('/^(video(-\d+)?|avatar-profissional|avatar-natal|(cena|imagem)-\d{2})$/', $base);
                if ($standard && dirname($file) === $dest) {
                    $taken[$base] = true;
                    $moves[] = ['from' => $file, 'to' => $file, 'kind' => 'ok'];
                } else {
                    $incoming[] = $file;
                }
            }
        }

        $videos = $images = [];
        foreach ($incoming as $file) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            in_array($ext, self::VIDEO_EXT, true) ? $videos[] = $file : $images[] = $file;
        }

        // Vídeos: o primeiro vira video.ext; os demais ficam guardados como video-2, video-3…
        $n = isset($taken['video']) ? 2 : 1;
        foreach ($videos as $file) {
            $name = $n === 1 ? 'video' : "video-{$n}";
            while (isset($taken[$name])) $name = 'video-' . (++$n);
            $taken[$name] = true;
            $n++;
            $moves[] = ['from' => $file, 'to' => $this->target($dest, $name, $file), 'kind' => 'video'];
        }

        // Imagens: todas as que estiverem na pasta da pessoa, na ordem do nome do arquivo.
        $n = 1;
        foreach ($images as $file) {
            do { $name = sprintf('imagem-%02d', $n++); } while (isset($taken[$name]));
            $taken[$name] = true;
            $moves[] = ['from' => $file, 'to' => $this->target($dest, $name, $file), 'kind' => 'imagem'];
        }

        // Conferência
        $total = count(array_filter(array_keys($taken), fn ($k) => !str_starts_with($k, 'video')));
        if (!isset($taken['video'])) $warnings[] = 'Nenhum vídeo encontrado.';
        if (isset($taken['video-2'])) $warnings[] = 'Mais de um vídeo: a página usa o "video"; confira se é o certo.';
        if ($total === 0) $warnings[] = 'Nenhuma imagem encontrada.';
        foreach ($moves as $move) {
            if (in_array(strtolower(pathinfo($move['to'], PATHINFO_EXTENSION)), ['mov', 'm4v'], true)) {
                $warnings[] = 'Vídeo em .' . pathinfo($move['to'], PATHINFO_EXTENSION) . ': pode não tocar em todos os navegadores (prefira .mp4).';
            }
        }

        return ['moves' => $moves, 'warnings' => array_values(array_unique($warnings)), 'dest' => $dest];
    }

    private function target(string $dest, string $name, string $from): string
    {
        $ext = strtolower(pathinfo($from, PATHINFO_EXTENSION));
        return "{$dest}/{$name}." . ($ext === 'jpeg' ? 'jpg' : $ext);
    }

    // ------------------------------------------------------------------ execução

    /**
     * Move/renomeia os arquivos e grava a pessoa no banco.
     * @return array{link: string, errors: string[]}
     */
    public function apply(array $person): array
    {
        $errors = [];
        $dest = $person['plan']['dest'];
        if (!is_dir($dest) && !mkdir($dest, 0755, true)) {
            return ['link' => '', 'errors' => ["Não foi possível criar a pasta {$this->relative($dest)}."]];
        }

        foreach ($person['plan']['moves'] as $move) {
            if ($move['from'] === $move['to']) continue;
            if (file_exists($move['to']) || !@rename($move['from'], $move['to'])) {
                $errors[] = 'Não foi possível mover ' . $this->relative($move['from']);
            } else {
                @chmod($move['to'], 0644);
            }
        }
        // Remove as pastas de origem que ficaram vazias.
        foreach ($person['sources'] as $source) {
            if (realpath($source) !== realpath($dest)) $this->removeEmptyDirs($source);
        }

        $employeeId = $this->saveEmployee($person);
        $this->saveMedia($employeeId, $person['slug'], $dest);

        $token = $this->pdo->query('SELECT token FROM employees WHERE id = ' . $employeeId)->fetchColumn();
        return ['link' => BASE_URL . '/?t=' . $token, 'errors' => $errors];
    }

    private function removeEmptyDirs(string $dir): void
    {
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') continue;
            if (is_dir("{$dir}/{$entry}")) $this->removeEmptyDirs("{$dir}/{$entry}");
        }
        @rmdir($dir); // só apaga se estiver vazia
    }

    private function saveEmployee(array $person): int
    {
        $stmt = $this->pdo->prepare('SELECT id FROM employees WHERE media_folder = :f');
        $stmt->execute(['f' => $person['slug']]);
        $id = $stmt->fetchColumn();
        if ($id !== false) return (int) $id;   // já cadastrada: não mexe em nome, tratamento ou e-mail

        $fullName = trim((string) preg_replace('/\s+-\s+(ok|feito|pronto)\s*$/iu', '', $person['folder']));
        $this->pdo->prepare(
            'INSERT INTO employees (full_name, title, display_name, category, token, media_folder)
             VALUES (:full_name, :title, :display_name, :category, :token, :media_folder)'
        )->execute([
            'full_name'    => $fullName,
            'title'        => $person['title'],
            'display_name' => $person['name'],
            'category'     => $person['category'],
            'token'        => bin2hex(random_bytes(16)),
            'media_folder' => $person['slug'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /** Regrava vídeo e imagens da pessoa a partir do que está na pasta padronizada. */
    private function saveMedia(int $employeeId, string $slug, string $dest): void
    {
        $video = null;
        $images = [];
        foreach (scandir($dest) ?: [] as $entry) {
            if (!is_file("{$dest}/{$entry}")) continue;
            $base = strtolower(pathinfo($entry, PATHINFO_FILENAME));
            $ext  = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
            if ($base === 'video' && in_array($ext, self::VIDEO_EXT, true)) {
                $video = $entry;
            } elseif (in_array($ext, self::IMAGE_EXT, true)
                && preg_match('/^(avatar-profissional|avatar-natal|(cena|imagem)-\d{2})$/', $base)) {
                $images[] = $entry;
            }
        }
        usort($images, 'strnatcasecmp');

        $this->pdo->prepare('DELETE FROM employee_images WHERE employee_id = :id')->execute(['id' => $employeeId]);
        $insert = $this->pdo->prepare(
            'INSERT INTO employee_images (employee_id, kind, image_url, thumb_url, caption, sort_order)
             VALUES (:id, :kind, :image_url, :thumb_url, :caption, :sort_order)'
        );
        foreach ($images as $i => $file) {
            $thumb = $this->thumbnail($dest, $file);
            $insert->execute([
                'id' => $employeeId, 'kind' => 'cena', 'image_url' => "{$slug}/{$file}",
                'thumb_url' => $thumb !== null ? "{$slug}/thumbs/{$thumb}" : null,
                'caption' => null, 'sort_order' => $i + 1,
            ]);
        }

        $this->pdo->prepare('UPDATE employees SET video_url = :v, video_poster_url = :p WHERE id = :id')
            ->execute(['v' => $video !== null ? "{$slug}/{$video}" : null, 'p' => null, 'id' => $employeeId]);
    }

    /** Gera a miniatura (se ainda não existir). Devolve o nome do arquivo ou null. */
    private function thumbnail(string $dest, string $file): ?string
    {
        $name = pathinfo($file, PATHINFO_FILENAME) . '.jpg';
        $target = "{$dest}/thumbs/{$name}";
        if (is_file($target) && filemtime($target) >= filemtime("{$dest}/{$file}")) return $name;
        if (!function_exists('imagecreatetruecolor')) return null;
        if (microtime(true) - $this->startedAt > self::TIME_BUDGET) { $this->thumbsPending++; return null; }

        $info = @getimagesize("{$dest}/{$file}");
        if ($info === false || $info[0] * $info[1] > 30_000_000) return null;   // grande demais para a memória
        $source = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg("{$dest}/{$file}"),
            IMAGETYPE_PNG  => @imagecreatefrompng("{$dest}/{$file}"),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp("{$dest}/{$file}") : false,
            default        => false,
        };
        if ($source === false) return null;

        $scale = min(1, self::THUMB_SIZE / max($info[0], $info[1]));
        $w = max(1, (int) round($info[0] * $scale));
        $h = max(1, (int) round($info[1] * $scale));
        $thumb = imagecreatetruecolor($w, $h);
        imagefill($thumb, 0, 0, imagecolorallocate($thumb, 255, 255, 255));
        imagecopyresampled($thumb, $source, 0, 0, 0, 0, $w, $h, $info[0], $info[1]);

        if (!is_dir("{$dest}/thumbs")) @mkdir("{$dest}/thumbs", 0755);
        $ok = @imagejpeg($thumb, $target, 82);
        imagedestroy($source);
        imagedestroy($thumb);
        return $ok ? $name : null;
    }

    public function thumbsPending(): int
    {
        return $this->thumbsPending;
    }
}
