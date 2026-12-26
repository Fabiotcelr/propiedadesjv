<?php

declare(strict_types=1);

/** Redes que se editan en el panel: clave => [nombre, dominios válidos, inicio del enlace para un @usuario]. */
const SITE_REDES = [
    'social_facebook' => ['Facebook', ['facebook.com', 'fb.com', 'fb.me'], 'https://www.facebook.com/'],
    'social_instagram' => ['Instagram', ['instagram.com'], 'https://www.instagram.com/'],
    'social_tiktok' => ['TikTok', ['tiktok.com'], 'https://www.tiktok.com/@'],
];

/** Redes con enlace guardado. @return array<string,string> nombre => enlace */
function siteRedes(): array
{
    $redes = [];
    foreach (SITE_REDES as $clave => [$nombre]) {
        if (siteConfigObtener($clave) !== '') {
            $redes[$nombre] = siteConfigObtener($clave);
        }
    }

    return $redes;
}

/** Convierte un enlace o @usuario en un enlace https de esa red. '' si está vacío, null si no es válido. */
function siteRedNormalizar(string $clave, string $texto): ?string
{
    [, $dominios, $base] = SITE_REDES[$clave];
    $texto = trim($texto);
    if ($texto === '') {
        return '';
    }
    if (preg_match('/^@?([A-Za-z0-9._-]{2,60})$/', $texto, $m) && !in_array(strtolower($m[1]), $dominios, true)) {
        return $base . $m[1];
    }

    $partes = parse_url(preg_match('~^https?://~i', $texto) ? $texto : 'https://' . $texto);
    $host = strtolower((string) ($partes['host'] ?? ''));
    $ruta = (string) ($partes['path'] ?? '');
    $valido = array_filter($dominios, static fn (string $d): bool => $host === $d || str_ends_with($host, '.' . $d));
    if (!$valido || isset($partes['user']) || !preg_match('~^/[^\s"<>\\\\]{2,}$~u', $ruta)) {
        return null;
    }

    // Se descarta el rastreo (?igsh=…), salvo el id de las páginas de Facebook sin nombre propio.
    parse_str((string) ($partes['query'] ?? ''), $query);
    $id = is_string($query['id'] ?? null) && ctype_digit($query['id']) ? $query['id'] : '';
    if ($ruta === '/profile.php') {
        if ($id === '') {
            return null;
        }
        $ruta .= '?id=' . $id;
    }

    $url = 'https://' . $host . $ruta;

    return strlen($url) <= 250 ? $url : null;
}

/** Carga configuración de contacto desde BD (fallback: config/app.php). */
function siteConfigCargar(mysqli $conn): void
{
    if (!empty($GLOBALS['site_config_loaded'])) {
        return;
    }

    $defaults = [
        'contact_email' => defined('SITE_EMAIL') ? SITE_EMAIL : '',
        'contact_whatsapp' => defined('SITE_PHONE_RAW') ? SITE_PHONE_RAW : '',
        'contact_phone_display' => defined('SITE_PHONE') ? SITE_PHONE : '',
        // Datos de la empresa que se imprimen en los contratos (panel → Contratos)
        'contrato_nombre' => defined('SITE_NAME') ? SITE_NAME : '',
        'contrato_representante' => defined('SITE_RESPONSABLE') ? SITE_RESPONSABLE : '',
        'contrato_cedula' => '',
        'contrato_nit' => '',
        'contrato_direccion' => defined('SITE_ADDRESS') ? SITE_ADDRESS : '',
        'contrato_matricula' => '',
    ] + array_fill_keys(array_keys(SITE_REDES), '');

    $config = $defaults;

    try {
        $res = $conn->query('SELECT clave, valor FROM site_config');
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $k = (string) ($row['clave'] ?? '');
                if ($k !== '' && array_key_exists($k, $defaults)) {
                    $config[$k] = (string) ($row['valor'] ?? '');
                }
            }
        }
    } catch (Throwable $e) {
        // Tabla aún no migrada
    }

    $GLOBALS['site_config'] = $config;
    $GLOBALS['site_config_loaded'] = true;
}

function siteConfigObtener(string $clave): string
{
    return trim((string) ($GLOBALS['site_config'][$clave] ?? ''));
}

function siteEmail(): string
{
    $v = siteConfigObtener('contact_email');

    return $v !== '' ? $v : (defined('SITE_EMAIL') ? SITE_EMAIL : '');
}

function sitePhoneRaw(): string
{
    $v = preg_replace('/\D+/', '', siteConfigObtener('contact_whatsapp'));
    if ($v !== '') {
        return $v;
    }

    return defined('SITE_PHONE_RAW') ? SITE_PHONE_RAW : '';
}

function telefonoDisplayDesdeRaw(string $raw): string
{
    $raw = preg_replace('/\D+/', '', $raw);
    if ($raw === '') {
        return '';
    }
    if (str_starts_with($raw, '57') && strlen($raw) >= 12) {
        return '+' . substr($raw, 0, 2) . ' ' . substr($raw, 2, 3) . ' ' . substr($raw, 5, 3) . ' ' . substr($raw, 8);
    }

    return '+' . $raw;
}

function sitePhone(): string
{
    $display = siteConfigObtener('contact_phone_display');
    if ($display !== '') {
        return $display;
    }

    $formatted = telefonoDisplayDesdeRaw(sitePhoneRaw());
    if ($formatted !== '') {
        return $formatted;
    }

    return defined('SITE_PHONE') ? SITE_PHONE : '';
}

/** @return array<string,string> */
function siteConfigValores(): array
{
    return [
        'contact_email' => siteEmail(),
        'contact_whatsapp' => sitePhoneRaw(),
        'contact_phone_display' => sitePhone(),
    ] + array_map('siteConfigObtener', array_combine(array_keys(SITE_REDES), array_keys(SITE_REDES)));
}
