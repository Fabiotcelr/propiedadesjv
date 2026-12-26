<?php

/**
 * Versiones ligeras (WebP) de las fotos de /uploads.
 * foto.php crea cada una la primera vez que se pide y la guarda en uploads/_mini; la original no se toca.
 */
declare(strict_types=1);

const FOTO_ANCHOS = [240, 480, 800, 1200, 1600];

function fotoRaiz(): string
{
    return dirname(__DIR__);
}

/** Ruta web de la versión ligera. Imágenes externas o de otras carpetas se devuelven igual. */
function fotoLigera(string $src, int $ancho): string
{
    $rel = ltrim($src, '/');
    if (!preg_match('~^uploads/(?!_mini/).+\.(jpe?g|png|webp)$~i', $rel) || str_contains($rel, '..')) {
        return $src;
    }
    $mini = fotoMiniRuta($rel, $ancho);
    if (is_file(fotoRaiz() . '/' . $mini)) {
        return implode('/', array_map('rawurlencode', explode('/', $mini)));
    }

    return 'foto.php?w=' . $ancho . '&f=' . rawurlencode($rel);
}

function fotoMiniRuta(string $rel, int $ancho): string
{
    return 'uploads/_mini/' . $ancho . '/' . substr($rel, strlen('uploads/')) . '.webp';
}

/** @param list<int> $anchos */
function fotoSrcset(string $src, array $anchos): string
{
    if (fotoLigera($src, $anchos[0]) === $src) {
        return '';
    }

    return implode(', ', array_map(static fn (int $w): string => fotoLigera($src, $w) . ' ' . $w . 'w', $anchos));
}

/** Borra las versiones ligeras de una foto eliminada (ruta absoluta de la original). */
function fotoBorrarMinis(string $rutaAbs): void
{
    $pos = strrpos(str_replace('\\', '/', $rutaAbs), '/uploads/');
    if ($pos === false) {
        return;
    }
    $rel = ltrim(str_replace('\\', '/', substr($rutaAbs, $pos)), '/');
    foreach (FOTO_ANCHOS as $ancho) {
        $mini = fotoRaiz() . '/' . fotoMiniRuta($rel, $ancho);
        if (is_file($mini)) {
            @unlink($mini);
        }
    }
}

/** Crea la versión ligera. Devuelve false si no se puede (se usa entonces la original). */
function fotoCrearMini(string $origen, string $destino, int $ancho): bool
{
    $info = @getimagesize($origen);
    if (!$info || !function_exists('imagewebp') || $info[0] * $info[1] > 24_000_000) {
        return false;
    }
    @ini_set('memory_limit', '256M');
    $img = match ($info[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($origen),
        IMAGETYPE_PNG => @imagecreatefrompng($origen),
        IMAGETYPE_WEBP => @imagecreatefromwebp($origen),
        default => false,
    };
    if (!$img) {
        return false;
    }

    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $giro = [3 => 180, 6 => 270, 8 => 90][(int) (@exif_read_data($origen)['Orientation'] ?? 0)] ?? 0;
        if ($giro) {
            $img = imagerotate($img, $giro, 0) ?: $img;
        }
    }
    if (!imageistruecolor($img)) {
        imagepalettetotruecolor($img);
    }
    if (imagesx($img) > $ancho) {
        $img = imagescale($img, $ancho, -1, IMG_BICUBIC) ?: $img;
    }
    imagealphablending($img, false);
    imagesavealpha($img, true);

    $dir = dirname($destino);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return false;
    }
    $tmp = $destino . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (!@imagewebp($img, $tmp, 78) || !@filesize($tmp)) {
        @unlink($tmp);

        return false;
    }

    return @rename($tmp, $destino);
}
