<?php

declare(strict_types=1);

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
    ];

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

/** @return array{contact_email:string,contact_whatsapp:string,contact_phone_display:string} */
function siteConfigValores(): array
{
    return [
        'contact_email' => siteEmail(),
        'contact_whatsapp' => sitePhoneRaw(),
        'contact_phone_display' => sitePhone(),
    ];
}
