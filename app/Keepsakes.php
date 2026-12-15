<?php
// app/Keepsakes.php
// Gera a passagem do Expresso da Gratidão (1800×720) com o nome de cada pessoa
// e a logo do CECAPE. NÃO usa foto da pessoa: a ilustração é a mesma para todos.
// A imagem é montada na primeira vez que a pessoa abre a página e fica guardada
// em midia/<pasta>/lembrancas/. Mudou o nome? Refaz sozinha.
//
// Para usar uma foto de fundo única (ex.: a cena do trem, sem ninguém), envie
// assets/img/fundo-passagem.jpg — ela entra no lugar da ilustração, para todos.
declare(strict_types=1);

final class Keepsakes
{
    private const VERSION = '6';              // aumente para refazer todas as imagens

    // Paleta (a mesma da página)
    private const NAVY  = [11, 21, 51];
    private const NAVY2 = [16, 29, 69];
    private const CREAM = [246, 237, 216];
    private const GOLD  = [233, 200, 120];
    private const BRASS = [124, 92, 30];      // dourado escuro: legível sobre o papel creme
    private const INK   = [16, 28, 66];
    private const WHITE = [255, 255, 255];

    /** Caminho do arquivo pronto (gera se precisar). */
    public static function file(array $employee): ?string
    {
        $folder = trim((string) ($employee['media_folder'] ?? ''));

        // Passagem pronta enviada para a pasta da pessoa (passagem.jpg) tem prioridade sobre a gerada.
        if ($folder !== '') {
            foreach (['jpg', 'jpeg', 'JPG', 'JPEG'] as $ext) {
                $ready = MEDIA_BASE_PATH . "/{$folder}/passagem.{$ext}";
                $info  = is_file($ready) ? @getimagesize($ready) : false;
                if ($info !== false && $info[2] === IMAGETYPE_JPEG) return $ready;
            }
        }

        if (!function_exists('imagettftext')) return null;

        $name   = greeting_name($employee);
        $dir    = MEDIA_BASE_PATH . '/' . ($folder !== '' ? $folder : '_pessoa-' . (int) $employee['id']) . '/lembrancas';
        $bg     = self::background();
        $logo   = APP_ROOT . '/assets/img/logo-cecape.png';

        $hash = substr(md5(implode('|', [
            self::VERSION, $name, $bg, $bg ? filemtime($bg) : 0, is_file($logo) ? filemtime($logo) : 0,
        ])), 0, 10);
        $target = "{$dir}/passagem-{$hash}.jpg";
        if (is_file($target)) return $target;

        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return null;
        // Apaga versões antigas (inclusive cartões gerados por versões anteriores do sistema).
        foreach (array_merge(glob("{$dir}/passagem-*.jpg") ?: [], glob("{$dir}/cartao-*.jpg") ?: []) as $old) @unlink($old);

        $image = self::ticket($name, $bg);
        $ok = imagejpeg($image, $target, 90);
        imagedestroy($image);
        return $ok ? $target : null;
    }

    /** Foto de fundo opcional, igual para todos: assets/img/fundo-passagem.(jpg|png|webp). */
    private static function background(): ?string
    {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $file = APP_ROOT . "/assets/img/fundo-passagem.{$ext}";
            if (is_file($file) && @getimagesize($file) !== false) return $file;
        }
        return null;
    }

    // ------------------------------------------------------------------ passagem

    private static function ticket(string $name, ?string $bg)
    {
        [$w, $h] = [1800, 720];
        $im = self::canvas($w, $h, self::NAVY);
        [$left, $top, $right, $bottom] = [30, 30, 1770, 690];
        $paper = 690;      // onde começa o papel creme
        $tear  = 1410;     // picote entre a passagem e o canhoto

        // Ilustração (ou foto de fundo única) à esquerda, esmaecendo para o papel
        imagefilledrectangle($im, $left, $top, $tear, $bottom, self::rgba($im, self::CREAM));
        if ($bg !== null) {
            self::cover($im, $bg, $left, $top, $paper - $left + 1, $bottom - $top + 1, 0.1);
            for ($x = 430; $x <= $paper; $x++) {
                $t = ($x - 430) / ($paper - 430);
                imageline($im, $x, $top, $x, $bottom, self::rgba($im, self::CREAM, $t * $t * (3 - 2 * $t)));
            }
        } else {
            self::scenery($im, $left, $top, $paper, $bottom);
            for ($x = 500; $x <= $paper; $x++) {
                $t = ($x - 500) / ($paper - 500);
                imageline($im, $x, $top, $x, $bottom, self::rgba($im, self::CREAM, $t * $t * (3 - 2 * $t)));
            }
        }

        // Canhoto
        imagefilledrectangle($im, $tear, $top, $right, $bottom, self::rgba($im, self::NAVY2));

        // Filetes dourados
        $gold = self::rgba($im, [201, 164, 84]);
        imagesetthickness($im, 4);
        imageline($im, $left, $top + 12, $tear - 26, $top + 12, $gold);
        imageline($im, $left, $bottom - 12, $tear - 26, $bottom - 12, $gold);
        imagesetthickness($im, 3);
        imagerectangle($im, $tear + 26, $top + 12, $right - 14, $bottom - 12, $gold);
        imagesetthickness($im, 1);

        // Picote: recortes redondos e linha tracejada
        self::disc($im, $tear, $top, 24, self::NAVY);
        self::disc($im, $tear, $bottom, 24, self::NAVY);
        for ($y = $top + 34; $y < $bottom - 30; $y += 16) {
            imagefilledrectangle($im, $tear - 1, $y, $tear + 1, $y + 8, $gold);
        }
        // Cantos arredondados por fora
        foreach ([[$left, $top], [$right, $top], [$left, $bottom], [$right, $bottom]] as [$cx, $cy]) {
            self::corner($im, $cx, $cy, 22, self::NAVY, $cx === $left ? 1 : -1, $cy === $top ? 1 : -1);
        }

        // ---- Papel: dados da viagem
        $x = 722;
        self::spaced($im, 'Montserrat-SemiBold', 24, $x, 112, self::BRASS, 'BILHETE DE EMBARQUE', 8);
        self::text($im, 'GreatVibes-Regular', 96, $x, 222, self::INK, 'Expresso da Gratidão');

        self::spaced($im, 'Montserrat-SemiBold', 19, $x, 286, self::BRASS, 'PASSAGEIRO(A)', 1);
        self::text($im, 'PlayfairDisplay-Bold', 62, $x, 348, self::INK, $name, 'left', 640);
        imagefilledrectangle($im, $x, 368, 1370, 369, self::rgba($im, [201, 164, 84]));

        $fields = [
            ['ORIGEM', 'Estação 2026', $x, 434], ['DESTINO', 'Sonhos de 2027', 1046, 434],
            ['CLASSE', 'Gratidão', $x, 544],     ['PARTIDA', '25 · 12 · 2026', 1046, 544],
        ];
        foreach ($fields as [$label, $value, $fx, $fy]) {
            self::spaced($im, 'Montserrat-SemiBold', 18, $fx, $fy, self::BRASS, $label, 1);
            self::text($im, 'PlayfairDisplay-Italic', 40, $fx, $fy + 48, self::INK, $value);
        }

        // ---- Canhoto
        $cx = ($tear + 26 + $right - 14) / 2;
        // Logo do CECAPE sobre uma placa clara: o verde da logo some no azul-escuro.
        self::plate($im, (int) $cx - 138, 74, 276, 118, 16, self::CREAM);
        self::paste($im, APP_ROOT . '/assets/img/logo-cecape.png', (int) $cx - 120, 91, 240, 0);
        self::text($im, 'GreatVibes-Regular', 90, $cx, 300, self::GOLD, 'Natal', 'center');
        self::text($im, 'PlayfairDisplay-Bold', 60, $cx, 372, self::GOLD, '2026', 'center');
        self::spaced($im, 'Montserrat-SemiBold', 16, $cx - 70, 446, self::GOLD, 'VAGÃO', 1, 'center');
        self::spaced($im, 'Montserrat-SemiBold', 16, $cx + 70, 446, self::GOLD, 'ASSENTO', 1, 'center');
        self::text($im, 'PlayfairDisplay-Bold', 42, $cx - 70, 496, self::CREAM, 'G', 'center');
        self::star($im, (int) $cx + 70, 480, 20, self::CREAM);
        self::text($im, 'PlayfairDisplay-Italic', 23, $cx, 572, self::GOLD, 'Válido para uma viagem', 'center');
        self::text($im, 'PlayfairDisplay-Italic', 23, $cx, 604, self::GOLD, 'repleta de gratidão', 'center');

        return $im;
    }

    // ------------------------------------------------------------------ desenho

    private static function canvas(int $w, int $h, array $color)
    {
        $im = imagecreatetruecolor($w, $h);
        imagealphablending($im, true);
        imagefill($im, 0, 0, self::rgba($im, $color));
        return $im;
    }

    /** Cor com opacidade de 0 a 1. */
    private static function rgba($im, array $rgb, float $opacity = 1.0): int
    {
        $alpha = (int) round(127 * (1 - max(0, min(1, $opacity))));
        return imagecolorallocatealpha($im, $rgb[0], $rgb[1], $rgb[2], $alpha);
    }

    private static function load(string $file)
    {
        $info = @getimagesize($file);
        if ($info === false || $info[0] * $info[1] > 30_000_000) return null;   // grande demais para a memória
        $image = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
            IMAGETYPE_PNG  => @imagecreatefrompng($file),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file) : false,
            default        => false,
        };
        return $image ?: null;
    }

    /** Preenche a área com a foto, cortando o excesso ($focusY: 0 = topo, 0.5 = centro). */
    private static function cover($im, string $file, int $x, int $y, int $w, int $h, float $focusY = 0.5): void
    {
        $src = self::load($file);
        if ($src === null) return;
        [$sw, $sh] = [imagesx($src), imagesy($src)];
        $scale = max($w / $sw, $h / $sh);
        [$cw, $ch] = [(int) round($w / $scale), (int) round($h / $scale)];
        imagecopyresampled($im, $src, $x, $y, (int) (($sw - $cw) / 2), (int) (($sh - $ch) * $focusY), $w, $h, $cw, $ch);
        imagedestroy($src);
    }

    /** Cola um PNG com transparência. Altura 0 = proporcional. */
    private static function paste($im, string $file, int $x, int $y, int $w, int $h): void
    {
        if (!is_file($file) || ($src = self::load($file)) === null) return;
        if ($h === 0) $h = (int) round($w * imagesy($src) / imagesx($src));
        imagecopyresampled($im, $src, $x, $y, 0, 0, $w, $h, imagesx($src), imagesy($src));
        imagedestroy($src);
    }

    /** Círculo com borda suave (desenha 4× maior e reduz). */
    private static function disc($im, int $cx, int $cy, int $r, array $color): void
    {
        $size = $r * 8;
        $big = imagecreatetruecolor($size, $size);
        imagealphablending($big, false);
        imagesavealpha($big, true);
        imagefill($big, 0, 0, imagecolorallocatealpha($big, 0, 0, 0, 127));
        imagefilledellipse($big, $size / 2, $size / 2, $size - 2, $size - 2, imagecolorallocate($big, ...$color));
        imagecopyresampled($im, $big, $cx - $r, $cy - $r, 0, 0, $r * 2, $r * 2, $size, $size);
        imagedestroy($big);
    }

    /** Retângulo de cantos arredondados. */
    private static function plate($im, int $x, int $y, int $w, int $h, int $r, array $color): void
    {
        $fill = self::rgba($im, $color);
        imagefilledrectangle($im, $x + $r, $y, $x + $w - $r, $y + $h, $fill);
        imagefilledrectangle($im, $x, $y + $r, $x + $w, $y + $h - $r, $fill);
        foreach ([[$x + $r, $y + $r], [$x + $w - $r, $y + $r], [$x + $r, $y + $h - $r], [$x + $w - $r, $y + $h - $r]] as [$cx, $cy]) {
            self::disc($im, $cx, $cy, $r, $color);
        }
    }

    /** Arredonda um canto: pinta de $color o que sobra fora do raio. */
    private static function corner($im, int $x, int $y, int $r, array $color, int $dx, int $dy): void
    {
        $fill = self::rgba($im, $color);
        for ($i = 0; $i < $r; $i++) {
            $cut = (int) ceil($r - sqrt($r * $r - ($r - $i) * ($r - $i)));
            if ($cut > 0) imageline($im, $x, $y + $dy * $i, $x + $dx * ($cut - 1), $y + $dy * $i, $fill);
        }
    }

    /** Ilustração da passagem: noite estrelada, lua, árvore de Natal dourada e neve. */
    private static function scenery($im, int $x0, int $y0, int $x1, int $y1): void
    {
        // Desenha num painel separado para nada vazar para fora da passagem.
        [$w, $h] = [$x1 - $x0 + 1, $y1 - $y0 + 1];
        $panel = self::canvas($w, $h, self::NAVY2);

        for ($y = 0; $y < $h; $y++) {                                  // céu em degradê
            $t = $y / $h;
            imageline($panel, 0, $y, $w, $y, self::rgba($panel, [(int) (14 + 22 * $t), (int) (24 + 34 * $t), (int) (58 + 62 * $t)]));
        }
        self::stars($panel, $w, $h - 170);

        self::disc($panel, 120, 120, 46, [250, 240, 205]);             // lua crescente
        self::disc($panel, 142, 106, 40, [17, 30, 70]);

        imageantialias($panel, true);
        imagefilledellipse($panel, 560, $h + 70, 760, 300, self::rgba($panel, [205, 215, 238]));   // neve
        imagefilledellipse($panel, 170, $h + 50, 820, 300, self::rgba($panel, [232, 238, 250]));

        // Árvore: tronco e três camadas (da base para o topo)
        $cx = 300;
        imagefilledrectangle($panel, $cx - 16, $h - 140, $cx + 16, $h - 88, self::rgba($panel, [124, 92, 30]));
        $tiers = [[$h - 350, $h - 130, 156, [201, 164, 84]], [$h - 440, $h - 250, 118, [217, 182, 102]], [$h - 520, $h - 360, 84, self::GOLD]];
        foreach ($tiers as [$apex, $base, $half, $color]) {
            imagefilledpolygon($panel, [$cx, $apex, $cx + $half, $base, $cx - $half, $base], self::rgba($panel, $color));
        }
        imageantialias($panel, false);
        self::star($panel, $cx, $h - 536, 30, [250, 240, 205]);
        $red = [196, 44, 54];
        foreach ([[-84, -164, $red], [-10, -190, self::CREAM], [70, -158, $red], [-48, -282, self::CREAM], [36, -292, $red], [-6, -392, self::CREAM]] as [$dx, $dy, $color]) {
            self::disc($panel, $cx + $dx, $h + $dy, 10, $color);
        }

        imagecopy($im, $panel, $x0, $y0, 0, 0, $w, $h);
        imagedestroy($panel);
    }

    private static function star($im, int $cx, int $cy, int $r, array $color): void
    {
        $points = [];
        for ($i = 0; $i < 10; $i++) {
            $radius = $i % 2 === 0 ? $r : $r * 0.42;
            $angle = -M_PI / 2 + $i * M_PI / 5;
            $points[] = (int) round($cx + cos($angle) * $radius);
            $points[] = (int) round($cy + sin($angle) * $radius);
        }
        imageantialias($im, true);
        imagefilledpolygon($im, $points, self::rgba($im, $color));
        imageantialias($im, false);
    }

    /** Céu estrelado discreto, para quando não há foto. */
    private static function stars($im, int $w, int $h, int $x0 = 0, int $y0 = 0): void
    {
        mt_srand(2026);
        for ($i = 0; $i < 140; $i++) {
            $color = self::rgba($im, self::WHITE, mt_rand(25, 80) / 100);
            imagefilledellipse($im, mt_rand($x0, $w), mt_rand($y0, $h), $s = mt_rand(2, 5), $s, $color);
        }
        mt_srand();
    }

    // ------------------------------------------------------------------ texto

    private static function font(string $name): string
    {
        return APP_ROOT . "/assets/fonts/{$name}.ttf";
    }

    /** Largura do texto em pixels ($px = altura da fonte em pixels). */
    private static function width(string $font, float $px, string $text): float
    {
        $box = imagettfbbox($px * 0.75, 0, self::font($font), $text);
        return $box === false ? 0 : (float) ($box[2] - $box[0]);
    }

    /**
     * Escreve uma linha. $y é a linha de base. Com $maxWidth, a fonte diminui
     * até o texto caber (nomes compridos). $shadow dá contraste sobre fotos.
     */
    private static function text($im, string $font, float $px, float $x, float $y, array $color, string $text,
                                 string $align = 'left', float $maxWidth = 0, bool $shadow = false): void
    {
        while ($maxWidth > 0 && $px > 20 && self::width($font, $px, $text) > $maxWidth) $px -= 2;
        $width = self::width($font, $px, $text);
        if ($align === 'center') $x -= $width / 2;
        if ($align === 'right')  $x -= $width;
        if ($shadow) {
            foreach ([[0, 3, 0.45], [0, 6, 0.25], [0, 10, 0.12]] as [$sx, $sy, $opacity]) {
                imagettftext($im, $px * 0.75, 0, (int) ($x + $sx), (int) ($y + $sy), self::rgba($im, [4, 8, 24], $opacity), self::font($font), $text);
            }
        }
        imagettftext($im, $px * 0.75, 0, (int) round($x), (int) round($y), self::rgba($im, $color), self::font($font), $text);
    }

    /** Texto com espaçamento entre letras (rótulos em maiúsculas). */
    private static function spaced($im, string $font, float $px, float $x, float $y, array $color, string $text,
                                   float $spacing, string $align = 'left'): void
    {
        $chars = mb_str_split($text);
        $widths = array_map(fn ($c) => self::width($font, $px, $c === ' ' ? 'n' : $c) * ($c === ' ' ? 0.6 : 1), $chars);
        $total = array_sum($widths) + $spacing * (count($chars) - 1);
        if ($align === 'center') $x -= $total / 2;
        $ink = self::rgba($im, $color);
        foreach ($chars as $i => $char) {
            if ($char !== ' ') imagettftext($im, $px * 0.75, 0, (int) round($x), (int) round($y), $ink, self::font($font), $char);
            $x += $widths[$i] + $spacing;
        }
    }

    /** Quebra o texto em linhas que caibam em $maxWidth. */
    private static function wrap(string $font, float $px, string $text, float $maxWidth): array
    {
        $lines = [];
        $line = '';
        foreach (explode(' ', $text) as $word) {
            $try = $line === '' ? $word : "{$line} {$word}";
            if ($line !== '' && self::width($font, $px, $try) > $maxWidth) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $try;
            }
        }
        if ($line !== '') $lines[] = $line;
        return $lines;
    }
}
