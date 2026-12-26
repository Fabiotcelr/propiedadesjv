<?php

declare(strict_types=1);

/** Contratos del panel: arma el texto desde data/contratos.php y lo entrega en PDF o Word. */

/** @return array{contratos:array<string,array>,campos:array<string,array>} */
function contratosDatos(): array
{
    static $datos = null;

    return $datos ??= require __DIR__ . '/../data/contratos.php';
}

/** Limpia lo enviado en el formulario y deja solo los campos de ese contrato. @return array<string,string> */
function contratoLimpiar(string $tipo, array $entrada): array
{
    ['contratos' => $contratos, 'campos' => $campos] = contratosDatos();
    $limpio = [];
    foreach (array_merge(...array_values($contratos[$tipo]['campos'])) as $campo) {
        [, $clase, $extra] = $campos[$campo];
        $valor = is_string($entrada[$campo] ?? null) ? $entrada[$campo] : '';
        $valor = mb_scrub(str_replace("\r", '', $valor), 'UTF-8');
        $valor = trim((string) preg_replace($clase === 'largo' ? '/[^\P{C}\n]/u' : '/\p{C}+/u', ' ', $valor));
        $valor = mb_substr($valor, 0, $clase === 'largo' ? 3000 : 250);
        $valor = match ($clase) {
            'dinero' => ltrim((string) preg_replace('/\D/', '', $valor), '0'),
            'numero' => (string) preg_replace('/[^\d.,]/', '', $valor),
            'fecha' => preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valor, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $valor : '',
            'lista' => isset($extra[$valor]) ? $valor : '',
            default => $valor,
        };
        if ($valor !== '') {
            $limpio[$campo] = $valor;
        }
    }

    return $limpio;
}

/** Texto de un campo para el contrato; si está vacío, una línea para llenar a mano. */
function contratoValor(string $campo, array $datos): string
{
    $clase = contratosDatos()['campos'][$campo][1] ?? 'texto';
    $valor = (string) ($datos[$campo] ?? '');
    if ($valor === '') {
        return match ($clase) {
            'dinero' => '$ __________________',
            'numero' => '______',
            'fecha' => '____ de ______________ de ______',
            'largo' => implode("\n", array_fill(0, $campo === 'inventario' ? 9 : 2, str_repeat('_', 70))),
            default => str_repeat('_', 26),
        };
    }
    if ($clase === 'dinero') {
        return '$' . strrev(implode('.', str_split(strrev($valor), 3))) . ' COP';
    }
    if ($clase === 'fecha') {
        $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        [$a, $m, $d] = array_map('intval', explode('-', $valor));

        return $d . ' de ' . $meses[$m - 1] . ' de ' . $a;
    }

    return $valor;
}

/** Datos de la empresa guardados en el panel. @return array<string,string> */
function contratoEmpresa(): array
{
    $empresa = [];
    foreach (['nombre', 'representante', 'cedula', 'nit', 'direccion', 'matricula'] as $clave) {
        $empresa[$clave] = trim((string) siteConfigObtener('contrato_' . $clave));
    }
    $empresa['nombre'] = $empresa['nombre'] !== '' ? $empresa['nombre'] : SITE_NAME;

    return $empresa;
}

function contratoTextoEmpresa(array $emp): string
{
    $linea = str_repeat('_', 26);
    $persona = ($emp['representante'] ?: $linea) . ', con C.C. ' . ($emp['cedula'] ?: $linea);
    // Sin NIT todavía no hay empresa constituida: contrata la persona, con su nombre comercial.
    $texto = $emp['nit'] !== ''
        ? $emp['nombre'] . ', con NIT ' . $emp['nit'] . ', representada por ' . $persona
        : $persona . ', quien actúa en nombre propio y usa el nombre comercial ' . $emp['nombre'];
    if ($emp['matricula'] !== '') {
        $texto .= ', con matrícula de arrendador No. ' . $emp['matricula'];
    }

    return $texto . ', dirección ' . ($emp['direccion'] ?: $linea) . ', teléfono ' . sitePhone() . ' y correo ' . siteEmail();
}

/**
 * Contrato listo para mostrar o descargar.
 *
 * @return array{titulo:string,empresa:string,partes:list<array{0:string,1:string}>,clausulas:list<array{0:string,1:string}>,cierre:string,firmas:list<array{0:string,1:string,2:string}>}
 */
function contratoArmar(string $tipo, array $datos): array
{
    $plantilla = contratosDatos()['contratos'][$tipo];
    $emp = contratoEmpresa();
    $enBlanco = $datos === [];
    $visible = static fn (string $campo): bool => $enBlanco || ($datos[$campo] ?? '') !== '';
    $reemplazar = static function (string $texto) use ($datos, $emp): string {
        // Una sola pasada: lo que escriba el usuario nunca se vuelve a interpretar como plantilla.
        $texto = (string) preg_replace_callback(
            '/\{(\w+)\}/',
            static fn (array $m): string => $m[1] === 'empresa_nombre' ? $emp['nombre'] : contratoValor($m[1], $datos),
            $texto
        );

        return (string) preg_replace('/(?<!\.)\.\.(?!\.)/', '.', $texto);
    };
    $firmaEmpresa = static fn (string $clave): bool => $clave === 'empresa'
        || ($clave === 'arrendador' && ($datos['arrienda_quien'] ?? '') === 'empresa');

    $partes = [];
    foreach ($plantilla['partes'] as $clave => $rol) {
        $partes[] = [$rol, $firmaEmpresa($clave)
            ? contratoTextoEmpresa($emp) . ($clave === 'arrendador' ? ', como administrador del inmueble y por encargo de su propietario.' : '.')
            : $reemplazar("{{$clave}_nombre}, con documento {{$clave}_documento}, dirección {{$clave}_direccion}, teléfono {{$clave}_telefono} y correo {{$clave}_correo}.")];
    }

    $clausulas = [];
    foreach ($plantilla['clausulas'] as $c) {
        if (!isset($c[2]) || $visible($c[2])) {
            $clausulas[] = [$c[0], $reemplazar($c[1])];
        }
    }

    $firmas = [];
    foreach ($plantilla['firmas'] as $clave => $rol) {
        if ($clave === 'codeudor' && !$visible('codeudor_nombre')) {
            continue;
        }
        $firmas[] = $firmaEmpresa($clave)
            ? [$rol, $emp['representante'], $emp['cedula'] !== '' ? 'C.C. ' . $emp['cedula'] : '']
            : [$rol, $datos[$clave . '_nombre'] ?? '', $datos[$clave . '_documento'] ?? ''];
    }

    return [
        'titulo' => $plantilla['titulo'],
        'empresa' => $emp['nombre'],
        'partes' => $partes,
        'clausulas' => $clausulas,
        'cierre' => $reemplazar('Las partes leyeron y entendieron este documento. Lo firman en {firma_ciudad}, el {firma_fecha}, con una copia para cada una.'),
        'firmas' => $firmas,
    ];
}

function contratoPdf(array $doc): string
{
    require_once __DIR__ . '/lib/fpdf/fpdf.php';
    $t = static fn (string $s): string => (string) mb_convert_encoding($s, 'Windows-1252', 'UTF-8');

    $pdf = new class ('P', 'mm', 'Letter') extends FPDF {
        public string $marca = '';

        public function Header(): void
        {
            $this->SetFont('Helvetica', 'B', 9);
            $this->SetTextColor(110, 110, 110);
            $this->Cell(0, 5, $this->marca, 0, 1, 'R');
            $this->SetDrawColor(201, 162, 39);
            $this->Line(22, 21, 194, 21);
            $this->SetDrawColor(0, 0, 0);
            $this->SetTextColor(0, 0, 0);
            $this->SetY(27);
        }

        public function Footer(): void
        {
            $this->SetY(-15);
            $this->SetFont('Helvetica', '', 8);
            $this->SetTextColor(110, 110, 110);
            $this->Cell(0, 5, mb_convert_encoding('Página ', 'Windows-1252', 'UTF-8') . $this->PageNo() . ' de {nb}', 0, 0, 'C');
            $this->SetTextColor(0, 0, 0);
        }

        public function reservar(float $alto): void
        {
            if ($this->GetY() + $alto > $this->PageBreakTrigger) {
                $this->AddPage();
            }
        }
    };
    $pdf->marca = $t($doc['empresa']);
    $pdf->AliasNbPages();
    $pdf->SetTitle($doc['titulo'], true);
    $pdf->SetMargins(22, 14, 22);
    $pdf->SetAutoPageBreak(true, 22);
    $pdf->AddPage();
    $pdf->SetFont('Helvetica', 'B', 14);
    $pdf->MultiCell(0, 7, $t($doc['titulo']), 0, 'C');
    $pdf->Ln(4);

    foreach ($doc['partes'] as [$rol, $texto]) {
        $pdf->SetFont('Helvetica', '', 10.5);
        $pdf->reservar(16);
        $pdf->SetFont('Helvetica', 'B', 10.5);
        $pdf->Cell(0, 5.5, $t($rol), 0, 1);
        $pdf->SetFont('Helvetica', '', 10.5);
        $pdf->MultiCell(0, 5.5, $t($texto), 0, 'L');
        $pdf->Ln(2);
    }
    $pdf->Ln(1);
    $ultima = count($doc['clausulas']) - 1;
    $altoFirmas = 12 + 31 * (int) ceil(count($doc['firmas']) / 2);
    foreach ($doc['clausulas'] as $i => [$titulo, $texto]) {
        // La última cláusula, el cierre y las firmas van juntos: así no queda una hoja solo con firmas.
        $pdf->reservar($i === $ultima ? 20 + $altoFirmas : 18);
        $pdf->SetFont('Helvetica', 'B', 10.5);
        $pdf->Cell(0, 5.5, $t(($i + 1) . '. ' . $titulo), 0, 1);
        $pdf->SetFont('Helvetica', '', 10.5);
        $pdf->MultiCell(0, 5.5, $t($texto), 0, 'L');
        $pdf->Ln(2.5);
    }

    $pdf->reservar($altoFirmas);
    $pdf->MultiCell(0, 5.5, $t($doc['cierre']), 0, 'L');
    foreach (array_chunk($doc['firmas'], 2) as $fila) {
        $y = $pdf->GetY() + 15;
        foreach ($fila as $i => [$rol, $nombre, $documento]) {
            $x = 22 + $i * 90;
            $pdf->Line($x, $y, $x + 78, $y);
            foreach ([['B', $rol], ['', 'Nombre: ' . $nombre], ['', 'Documento: ' . $documento]] as $n => [$estilo, $linea]) {
                $pdf->SetFont('Helvetica', $estilo, 9.5);
                $linea = $t($linea);
                while ($pdf->GetStringWidth($linea) > 78) {
                    $linea = substr($linea, 0, -1);
                }
                $pdf->SetXY($x, $y + 1 + $n * 5);
                $pdf->Cell(80, 5, $linea);
            }
        }
        $pdf->SetY($y + 16);
    }

    return $pdf->Output('S');
}

function contratoDocx(array $doc): string
{
    $x = static fn (string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $texto = static fn (string $s): string => implode('<w:br/>', array_map(
        static fn (string $l): string => '<w:t xml:space="preserve">' . $x($l) . '</w:t>',
        explode("\n", $s)
    ));
    $p = static fn (string $s, string $estilo = '', string $extra = ''): string => '<w:p><w:pPr>' . ($estilo !== '' ? '<w:pStyle w:val="' . $estilo . '"/>' : '') . $extra . '</w:pPr><w:r>' . $texto($s) . '</w:r></w:p>';

    $cuerpo = $p($doc['titulo'], 'Title');
    foreach ($doc['partes'] as [$rol, $t]) {
        $cuerpo .= $p($rol, 'Heading1') . $p($t);
    }
    foreach ($doc['clausulas'] as $i => [$titulo, $t]) {
        $cuerpo .= $p(($i + 1) . '. ' . $titulo, 'Heading1') . $p($t, '', $i === count($doc['clausulas']) - 1 ? '<w:keepNext/>' : '');
    }
    $cuerpo .= $p($doc['cierre'], '', '<w:keepNext/>');
    $cuerpo .= '<w:tbl><w:tblPr><w:tblW w:w="9700" w:type="dxa"/><w:tblLayout w:type="fixed"/></w:tblPr><w:tblGrid><w:gridCol w:w="4850"/><w:gridCol w:w="4850"/></w:tblGrid>';
    foreach (array_chunk($doc['firmas'], 2) as $fila) {
        $cuerpo .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>';
        foreach (array_pad($fila, 2, null) as $f) {
            $cuerpo .= '<w:tc><w:tcPr><w:tcW w:w="4850" w:type="dxa"/></w:tcPr>' . ($f === null ? '<w:p/>'
                : $p(str_repeat('_', 34), '', '<w:keepNext/><w:spacing w:before="900" w:after="0"/>')
                . $p($f[0], 'Heading1', '<w:spacing w:before="0" w:after="0"/>')
                . $p('Nombre: ' . $f[1] . "\nDocumento: " . $f[2])) . '</w:tc>';
        }
        $cuerpo .= '</w:tr>';
    }
    $cuerpo .= '</w:tbl><w:p/>';

    $ns = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"';
    $cab = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    $mime = 'application/vnd.openxmlformats-officedocument.wordprocessingml.';
    $campo = static fn (string $c): string => '<w:fldSimple w:instr="' . $c . '"><w:r><w:t>1</w:t></w:r></w:fldSimple>';
    $archivos = [
        '[Content_Types].xml' => $cab . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="' . $mime . 'document.main+xml"/><Override PartName="/word/styles.xml" ContentType="' . $mime . 'styles+xml"/><Override PartName="/word/header1.xml" ContentType="' . $mime . 'header+xml"/><Override PartName="/word/footer1.xml" ContentType="' . $mime . 'footer+xml"/></Types>',
        '_rels/.rels' => $cab . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $rel . '/officeDocument" Target="word/document.xml"/></Relationships>',
        'word/_rels/document.xml.rels' => $cab . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $rel . '/styles" Target="styles.xml"/><Relationship Id="rId2" Type="' . $rel . '/header" Target="header1.xml"/><Relationship Id="rId3" Type="' . $rel . '/footer" Target="footer1.xml"/></Relationships>',
        'word/styles.xml' => $cab . '<w:styles ' . $ns . '><w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:cs="Arial"/><w:sz w:val="21"/><w:lang w:val="es-CO"/></w:rPr></w:rPrDefault><w:pPrDefault><w:pPr><w:spacing w:after="120" w:line="276" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>'
            . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/></w:style>'
            . '<w:style w:type="paragraph" w:styleId="Title"><w:name w:val="Title"/><w:basedOn w:val="Normal"/><w:pPr><w:spacing w:after="240"/><w:jc w:val="center"/></w:pPr><w:rPr><w:b/><w:sz w:val="28"/></w:rPr></w:style>'
            . '<w:style w:type="paragraph" w:styleId="Heading1"><w:name w:val="heading 1"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:pPr><w:keepNext/><w:spacing w:before="120" w:after="40"/><w:outlineLvl w:val="0"/></w:pPr><w:rPr><w:b/></w:rPr></w:style></w:styles>',
        'word/header1.xml' => $cab . '<w:hdr ' . $ns . '>' . $p($doc['empresa'], '', '<w:pBdr><w:bottom w:val="single" w:sz="6" w:space="4" w:color="C9A227"/></w:pBdr><w:jc w:val="right"/>') . '</w:hdr>',
        'word/footer1.xml' => $cab . '<w:ftr ' . $ns . '><w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:t xml:space="preserve">Página </w:t></w:r>' . $campo('PAGE') . '<w:r><w:t xml:space="preserve"> de </w:t></w:r>' . $campo('NUMPAGES') . '</w:p></w:ftr>',
        'word/document.xml' => $cab . '<w:document ' . $ns . '><w:body>' . $cuerpo . '<w:sectPr><w:headerReference w:type="default" r:id="rId2"/><w:footerReference w:type="default" r:id="rId3"/><w:pgSz w:w="12240" w:h="15840"/><w:pgMar w:top="1417" w:right="1247" w:bottom="1247" w:left="1247" w:header="700" w:footer="600" w:gutter="0"/></w:sectPr></w:body></w:document>',
    ];

    $ruta = (string) tempnam(sys_get_temp_dir(), 'jvdoc');
    $zip = new ZipArchive();
    if ($zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('No se pudo crear el archivo Word.');
    }
    foreach ($archivos as $nombre => $contenido) {
        $zip->addFromString($nombre, $contenido);
    }
    $zip->close();
    $bytes = (string) file_get_contents($ruta);
    unlink($ruta);

    return $bytes;
}

// ——— Contratos guardados ———

function contratosTabla(mysqli $conn): void
{
    $conn->query(
        'CREATE TABLE IF NOT EXISTS contratos_generados (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tipo VARCHAR(40) NOT NULL,
            nombre VARCHAR(200) NOT NULL,
            datos MEDIUMTEXT NOT NULL,
            usuario_id INT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_usuario (usuario_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}

/** El administrador ve todos; el agente, solo los suyos. @return list<array<string,mixed>> */
function contratosListar(mysqli $conn, int $usuario, bool $esAdmin): array
{
    contratosTabla($conn);
    $st = $conn->prepare(
        'SELECT c.id, c.tipo, c.nombre, c.updated_at, u.nombre AS autor
         FROM contratos_generados c LEFT JOIN usuarios u ON u.id = c.usuario_id
         WHERE ? = 1 OR c.usuario_id = ? ORDER BY c.updated_at DESC, c.id DESC LIMIT 300'
    );
    $todo = $esAdmin ? 1 : 0;
    $st->bind_param('ii', $todo, $usuario);
    $st->execute();

    return $st->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** @return array{id:int,tipo:string,nombre:string,datos:array<string,string>}|null */
function contratoObtener(mysqli $conn, int $id, int $usuario, bool $esAdmin): ?array
{
    contratosTabla($conn);
    $st = $conn->prepare('SELECT id, tipo, nombre, datos, usuario_id FROM contratos_generados WHERE id = ?');
    $st->bind_param('i', $id);
    $st->execute();
    $fila = $st->get_result()->fetch_assoc();
    if (!$fila || (!$esAdmin && (int) $fila['usuario_id'] !== $usuario) || !isset(contratosDatos()['contratos'][$fila['tipo']])) {
        return null;
    }
    $fila['datos'] = (array) json_decode((string) $fila['datos'], true);

    return $fila;
}

/** Crea ($id = 0) o actualiza. El permiso se revisa antes con contratoObtener(). */
function contratoGuardar(mysqli $conn, int $id, string $tipo, array $datos, int $usuario): int
{
    contratosTabla($conn);
    $nombre = '';
    foreach (array_keys(contratosDatos()['contratos'][$tipo]['firmas']) as $clave) {
        if ($clave !== 'empresa' && ($datos[$clave . '_nombre'] ?? '') !== '') {
            $nombre .= ($nombre !== '' ? ' / ' : '') . $datos[$clave . '_nombre'];
        }
    }
    $nombre = mb_substr($nombre !== '' ? $nombre : 'Sin nombre', 0, 200);
    $json = json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    if ($id > 0) {
        $st = $conn->prepare('UPDATE contratos_generados SET nombre = ?, datos = ? WHERE id = ?');
        $st->bind_param('ssi', $nombre, $json, $id);
        $st->execute();

        return $id;
    }
    $st = $conn->prepare('INSERT INTO contratos_generados (tipo, nombre, datos, usuario_id) VALUES (?, ?, ?, ?)');
    $st->bind_param('sssi', $tipo, $nombre, $json, $usuario);
    $st->execute();

    return (int) $conn->insert_id;
}

function contratoEliminar(mysqli $conn, int $id): void
{
    $st = $conn->prepare('DELETE FROM contratos_generados WHERE id = ?');
    $st->bind_param('i', $id);
    $st->execute();
}
