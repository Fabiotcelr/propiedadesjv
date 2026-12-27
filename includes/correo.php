<?php

declare(strict_types=1);

/**
 * Envío de correo. Con SMTP_USER y SMTP_PASS en el archivo .env sale autenticado desde ese buzón del dominio;
 * sin ellos, o si el buzón falla, usa mail() del servidor, que Hotmail y Gmail suelen rechazar.
 */
function correoSmtpConfig(): ?array
{
    // La contraseña puede ir entre comillas en el .env.
    $leer = static fn (string $k): string => (string) preg_replace('/^(["\'])(.*)\1$/s', '$2', trim((string) getenv($k)));
    $usuario = $leer('SMTP_USER');
    $clave = $leer('SMTP_PASS');
    if ($clave === '' || !filter_var($usuario, FILTER_VALIDATE_EMAIL)) {
        return null;
    }

    return [
        'host' => $leer('SMTP_HOST') ?: 'smtp.hostinger.com',
        'puerto' => (int) $leer('SMTP_PORT') ?: 465,
        'usuario' => $usuario,
        'clave' => $clave,
    ];
}

/** @return array{ok:bool,via:string,error:string} */
function correoEnviar(string $destino, string $asunto, string $html, string $responderA = ''): array
{
    $smtp = correoSmtpConfig();
    $error = '';
    if ($smtp !== null) {
        try {
            correoSmtp($smtp, $destino, $asunto, $html, $responderA);

            return ['ok' => true, 'via' => 'smtp', 'error' => ''];
        } catch (Throwable $e) {
            $error = $e->getMessage();
            error_log('Correo SMTP: ' . $error);
        }
    }

    $de = 'no-reply@' . parse_url(SITE_URL, PHP_URL_HOST);
    $cabeceras = correoCabeceras($de, $responderA) + ['Content-Type' => 'text/html; charset=UTF-8', 'Content-Transfer-Encoding' => 'base64'];
    $ok = mail($destino, correoTexto($asunto), chunk_split(base64_encode($html)), $cabeceras);
    if (!$ok) {
        error_log('Correo: mail() no aceptó el mensaje.');
    }

    return ['ok' => $ok, 'via' => 'mail', 'error' => $error];
}

function correoTexto(string $s): string
{
    return mb_encode_mimeheader((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $s), 'UTF-8', 'B', "\r\n");
}

/** @return array<string,string> */
function correoCabeceras(string $de, string $responderA): array
{
    $cabeceras = ['From' => correoTexto(SITE_NAME) . ' <' . $de . '>', 'MIME-Version' => '1.0'];
    if (filter_var($responderA, FILTER_VALIDATE_EMAIL)) {
        $cabeceras['Reply-To'] = $responderA;
    }

    return $cabeceras;
}

/** Envía por SMTP con TLS y contraseña. Lanza RuntimeException con un motivo que se puede mostrar (nunca la clave). */
function correoSmtp(array $cfg, string $destino, string $asunto, string $html, string $responderA): void
{
    $con = @stream_socket_client('ssl://' . $cfg['host'] . ':' . $cfg['puerto'], $n, $detalle, 8);
    if ($con === false) {
        throw new RuntimeException('No se pudo conectar con ' . $cfg['host'] . ':' . $cfg['puerto'] . '.');
    }
    stream_set_timeout($con, 8);

    $enviar = static function (?string $linea, int $esperado, string $falla) use ($con): void {
        if ($linea !== null) {
            fwrite($con, $linea . "\r\n");
        }
        $respuesta = '';
        do {
            $l = fgets($con, 1024);
            if ($l === false) {
                throw new RuntimeException($falla . ' El servidor no respondió.');
            }
            $respuesta .= $l;
        } while (($l[3] ?? '') === '-');
        if ((int) $respuesta !== $esperado) {
            throw new RuntimeException($falla . ' Respuesta del servidor: ' . trim(mb_substr(mb_scrub($respuesta, 'UTF-8'), 0, 200)));
        }
    };

    try {
        $dominio = (string) parse_url(SITE_URL, PHP_URL_HOST);
        $enviar(null, 220, 'El servidor de correo no aceptó la conexión.');
        $enviar('EHLO ' . $dominio, 250, 'El servidor de correo no aceptó el saludo.');
        $enviar('AUTH LOGIN', 334, 'El servidor no permite iniciar sesión.');
        $enviar(base64_encode($cfg['usuario']), 334, 'El servidor no aceptó el usuario.');
        $enviar(base64_encode($cfg['clave']), 235, 'El buzón o la contraseña no son correctos.');
        $enviar('MAIL FROM:<' . $cfg['usuario'] . '>', 250, 'No se aceptó el remitente.');
        $enviar('RCPT TO:<' . $destino . '>', 250, 'No se aceptó el correo de destino.');
        $enviar('DATA', 354, 'No se aceptó el mensaje.');

        // Versión en texto además del HTML: los filtros de spam desconfían de los correos que solo traen HTML.
        $texto = trim(html_entity_decode(strip_tags((string) preg_replace(['~</td><td>~', '~</(p|h2|tr|div)>|<br ?/?>~'], [': ', "\n"], $html)), ENT_QUOTES, 'UTF-8'));
        $limite = 'jv' . bin2hex(random_bytes(12));
        $cabeceras = correoCabeceras($cfg['usuario'], $responderA) + [
            'To' => '<' . $destino . '>',
            'Subject' => correoTexto($asunto),
            'Date' => date(DATE_RFC2822),
            'Message-ID' => '<' . bin2hex(random_bytes(16)) . '@' . $dominio . '>',
            'Content-Type' => 'multipart/alternative; boundary="' . $limite . '"',
        ];
        $datos = '';
        foreach ($cabeceras as $k => $v) {
            $datos .= $k . ': ' . $v . "\r\n";
        }
        // En base64 ninguna línea empieza por punto, así que no hace falta escaparlas.
        foreach (['text/plain' => $texto, 'text/html' => $html] as $tipo => $cuerpo) {
            $datos .= "\r\n--$limite\r\nContent-Type: $tipo; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($cuerpo));
        }
        $enviar($datos . "\r\n--$limite--\r\n.", 250, 'El servidor rechazó el mensaje.');
        fwrite($con, "QUIT\r\n");
    } finally {
        fclose($con);
    }
}
