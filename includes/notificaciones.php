<?php

declare(strict_types=1);

/**
 * Avisa por correo de una nueva consulta, con botón para responder al cliente por WhatsApp.
 * Nunca lanza errores: la consulta ya está guardada en el panel aunque el correo falle.
 *
 * @param array<string, mixed> $lead
 */
function notificarNuevaConsulta(mysqli $conn, array $lead): void
{
    try {
        $destino = siteEmail();
        if (!filter_var($destino, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $limpio = static fn ($v): string => trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) $v));
        $nombre = $limpio($lead['nombre'] ?? '');
        $email = $limpio($lead['email'] ?? '');
        $telefono = $limpio($lead['telefono'] ?? '');
        $mensaje = trim((string) ($lead['mensaje'] ?? ''));
        $propiedadId = (int) ($lead['propiedad_id'] ?? 0);

        $propiedad = '';
        if ($propiedadId > 0) {
            $p = obtenerPropiedad($conn, $propiedadId);
            $propiedad = $p ? $limpio($p['titulo'] . (!empty($p['codigo']) ? ' (' . $p['codigo'] . ')' : '')) : '';
        }

        $llamar = ($lead['tipo_accion'] ?? '') === 'llamar';
        $saludo = 'Hola ' . $nombre . ', te escribimos de ' . SITE_NAME
            . ($propiedad !== '' ? ' por tu interés en ' . $propiedad : ' por tu consulta en nuestra web') . '.';
        $digitos = preg_replace('/\D+/', '', $telefono);

        $intereses = [
            'compra' => 'Comprar', 'venta' => 'Vender', 'arriendo' => 'Arrendar',
            'admin' => 'Administración de su propiedad', 'inversion' => 'Inversión', 'otro' => 'Otro', 'cita' => 'Agendar cita',
        ];
        $interes = $intereses[$lead['interes'] ?? ''] ?? '';
        $filas = [
            'Nombre' => $nombre, 'Teléfono' => $telefono, 'Correo' => $email,
            'Interés' => $interes, 'Propiedad' => $propiedad,
        ];
        $html = '<div style="font-family:Arial,sans-serif;max-width:560px;color:#1b2b4b">'
            . '<h2 style="margin:0 0 12px">' . ($llamar ? 'Un cliente pide que lo llames' : 'Nueva consulta en la web') . '</h2><table cellpadding="6">';
        foreach ($filas as $titulo => $valor) {
            if ($valor !== '') {
                $html .= '<tr><td><strong>' . $titulo . '</strong></td><td>' . e($valor) . '</td></tr>';
            }
        }
        $html .= '</table>';
        if ($mensaje !== '') {
            $html .= '<p style="background:#f4f4f2;padding:12px;border-radius:8px">' . nl2br(e($mensaje)) . '</p>';
        }
        $boton = 'display:inline-block;padding:12px 20px;margin:0 8px 8px 0;border-radius:24px;text-decoration:none;font-weight:bold;';
        if ($digitos !== '') {
            $html .= '<p><a style="' . $boton . 'background:#25d366;color:#ffffff" href="' . e(whatsappLink($digitos, $saludo)) . '">Responder por WhatsApp</a>'
                . '<a style="' . $boton . 'background:#1b2b4b;color:#ffffff" href="tel:+' . e($digitos) . '">Llamar</a></p>';
        }
        $html .= '<p style="font-size:12px;color:#666">También queda guardada en el <a href="' . e(SITE_URL) . '/admin/dashboard.php">panel</a>.</p></div>';

        $host = (string) parse_url(SITE_URL, PHP_URL_HOST);
        $cabeceras = [
            'From' => mb_encode_mimeheader(SITE_NAME, 'UTF-8') . ' <no-reply@' . $host . '>',
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Transfer-Encoding' => 'base64',
        ];
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $cabeceras['Reply-To'] = $email;
        }
        $asunto = mb_encode_mimeheader(($llamar ? 'Llamar a ' : 'Nueva consulta: ') . $nombre, 'UTF-8', 'B', "\r\n");

        if (!mail($destino, $asunto, chunk_split(base64_encode($html)), $cabeceras)) {
            error_log('No se pudo enviar el aviso de nueva consulta.');
        }
    } catch (Throwable $e) {
        error_log('Aviso de nueva consulta: ' . $e->getMessage());
    }
}

/** Enlace para que el cliente continúe la conversación por WhatsApp tras enviar un formulario. */
function whatsappSeguimiento(string $nombre = '', string $propiedad = '', string $consulta = ''): string
{
    return whatsappLinkPublico(
        'Hola' . ($nombre !== '' ? ', soy ' . $nombre : '') . '. Acabo de enviar una consulta en la web'
        . ($propiedad !== '' ? ' sobre: ' . $propiedad : '') . '.'
        . ($consulta !== '' ? "\n\n" . mb_substr($consulta, 0, 500) : '')
    );
}

/** Mensaje directo desde una propiedad: indica si es compra o arriendo, cuál es y su enlace. */
function whatsappMensajePropiedad(array $p): string
{
    $interes = ($p['tipo'] ?? '') === 'arriendo' ? 'tomar en arriendo' : 'comprar';

    return 'Hola, me interesa ' . $interes . ' esta propiedad:' . "\n"
        . $p['titulo'] . ' — ' . ubicacionPropiedad($p)
        . (!empty($p['codigo']) ? "\nCódigo: " . $p['codigo'] : '')
        . "\n" . SITE_URL . '/propiedad.php?id=' . (int) $p['id'];
}

/** Mensaje de los enlaces generales (número del footer y botón flotante). */
function whatsappMensajePagina(): string
{
    return (string) ($GLOBALS['whatsapp_mensaje'] ?? 'Hola, quiero información sobre los servicios de ' . SITE_NAME . '.');
}

function renderBotonSeguimiento(string $nombre = '', string $propiedad = '', string $consulta = ''): void
{
    echo '<a class="btn btn--wa btn--seguimiento" target="_blank" rel="noopener" href="'
        . e(whatsappSeguimiento($nombre, $propiedad, $consulta)) . '">Continuar por WhatsApp</a>';
}
