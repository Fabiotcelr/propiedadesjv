<?php

declare(strict_types=1);

/**
 * Genera plantilla .xlsx (Propiedades + Opciones) sin dependencias externas.
 */
final class XlsxPlantillaPropiedades
{
    private const GOLD = 'FFC9A84C';
    private const WHITE = 'FFFFFFFF';

    /** @return list<string> */
    public static function columnas(): array
    {
        return [
            'titulo',
            'precio',
            'moneda',
            'tipo',
            'categoria',
            'ciudad',
            'barrio',
            'unidad_area',
            'area_total',
            'area_construida',
            'habitaciones',
            'banos',
            'parqueadero',
            'estrato',
            'descripcion',
            'whatsapp',
            'activo',
            'destacada',
        ];
    }

    /** @return list<string> */
    public static function columnasObligatorias(): array
    {
        return [
            'titulo', 'precio', 'moneda', 'tipo', 'categoria', 'ciudad',
            'unidad_area', 'area_total', 'parqueadero', 'activo', 'destacada',
        ];
    }

    /** @return list<string> */
    public static function encabezados(): array
    {
        $ob = array_flip(self::columnasObligatorias());
        $out = [];
        foreach (self::columnas() as $col) {
            $out[] = isset($ob[$col]) ? $col . '*' : $col;
        }

        return $out;
    }

    /** @return list<string> */
    public static function filaEjemplo(): array
    {
        return [
            'Apartamento en Laureles · 3 habitaciones',
            '450000000',
            'COP',
            'venta',
            'Apartamento',
            'Medellín',
            'Laureles',
            'metros',
            '120',
            '95',
            '3',
            '2',
            'Si',
            '5',
            'Amplio apartamento en zona residencial, cerca a transporte y comercio.',
            '573001234567',
            'Si',
            'No',
        ];
    }

    public static function enviarDescarga(): void
    {
        if (!class_exists('ZipArchive')) {
            http_response_code(500);
            exit('ZipArchive no disponible en el servidor.');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'jvxlsx');
        if ($tmp === false) {
            http_response_code(500);
            exit('No se pudo crear archivo temporal.');
        }

        $path = $tmp . '.xlsx';
        @unlink($tmp);

        $gen = new self();
        if (!$gen->escribir($path)) {
            @unlink($path);
            http_response_code(500);
            exit('Error al generar la plantilla Excel.');
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="plantilla-propiedades-jv.xlsx"');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Content-Length: ' . (string) filesize($path));
        readfile($path);
        @unlink($path);
        exit;
    }

    public function escribir(string $path): bool
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return false;
        }

        $shared = $this->buildSharedStrings();
        $styles = $this->buildStyles();
        $sheet1 = $this->buildSheetPropiedades($shared['index']);
        $sheet2 = $this->buildSheetOpciones();

        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->relsRoot());
        $zip->addFromString('xl/workbook.xml', $this->workbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRels());
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->addFromString('xl/sharedStrings.xml', $shared['xml']);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet1);
        $zip->addFromString('xl/worksheets/sheet2.xml', $sheet2);

        return $zip->close();
    }

    /** @return array{xml:string,strings:list<string>,index:callable} */
    private function buildSharedStrings(): array
    {
        $strings = [];
        $index = static function (string $s) use (&$strings): int {
            $key = array_search($s, $strings, true);
            if ($key !== false) {
                return (int) $key;
            }
            $strings[] = $s;

            return count($strings) - 1;
        };

        foreach (self::encabezados() as $h) {
            $index($h);
        }
        foreach (self::filaEjemplo() as $v) {
            $index($v);
        }

        $si = '';
        foreach ($strings as $s) {
            $si .= '<si><t xml:space="preserve">' . htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</t></si>';
        }

        return [
            'strings' => $strings,
            'index' => $index,
            'xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="'
                . count($strings) . '" uniqueCount="' . count($strings) . '">' . $si . '</sst>',
        ];
    }

    /** @return array<string, list<string>> */
    private static function listasOpciones(): array
    {
        $cats = [];
        foreach (categorias() as $label) {
            $cats[] = $label;
        }

        return [
            'tipo' => ['venta', 'arriendo'],
            'categoria' => $cats,
            'moneda' => ['COP', 'USD'],
            'unidad_area' => ['metros', 'hectareas'],
            'si_no' => ['Si', 'No'],
        ];
    }

    /** @param callable(string):int $idx */
    private function buildSheetPropiedades(callable $idx): string
    {
        $rows = '';
        $cols = self::columnas();
        $headers = self::encabezados();
        $example = self::filaEjemplo();

        $cells = '';
        foreach ($headers as $c => $h) {
            $cells .= $this->cellString($c, 1, $idx($h), 1);
        }
        $rows .= '<row r="1" ht="22" customHeight="1">' . $cells . '</row>';

        $cells = '';
        foreach ($example as $c => $v) {
            $cells .= $this->cellString($c, 2, $idx($v), 2);
        }
        $rows .= '<row r="2">' . $cells . '</row>';

        for ($r = 3; $r <= 200; $r++) {
            $cells = '';
            foreach ($cols as $c => $_) {
                $cells .= $this->cellEmpty($c, $r, 2);
            }
            $rows .= '<row r="' . $r . '">' . $cells . '</row>';
        }

        $validations = $this->dataValidations();

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetViews><sheetView tabSelected="1" workbookViewId="0">'
            . '<selection activeCell="A2" sqref="A2"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . '<cols>'
            . '<col min="1" max="1" width="42" customWidth="1"/>'
            . '<col min="2" max="2" width="14" customWidth="1"/>'
            . '<col min="3" max="18" width="16" customWidth="1"/>'
            . '</cols>'
            . '<sheetData>' . $rows . '</sheetData>'
            . $validations
            . '<sheetProtection sheet="1" objects="1" scenarios="1" selectLockedCells="1" selectUnlockedCells="1"/>'
            . '</worksheet>';
    }

    private function buildSheetOpciones(): string
    {
        $listas = self::listasOpciones();
        $rows = '';
        $r = 1;
        $headers = ['tipo', 'categoria', 'moneda', 'unidad_area', 'parqueadero', 'activo_destacada'];
        $cells = '';
        foreach ($headers as $c => $h) {
            $cells .= $this->cellInline($c, $r, $h, 1);
        }
        $rows .= '<row r="1">' . $cells . '</row>';

        $maxRows = max(
            count($listas['tipo']),
            count($listas['categoria']),
            count($listas['moneda']),
            count($listas['unidad_area']),
            count($listas['si_no'])
        );

        for ($i = 0; $i < $maxRows; $i++) {
            $r = $i + 2;
            $cells = '';
            $cells .= $this->cellInline(0, $r, $listas['tipo'][$i] ?? '', 3);
            $cells .= $this->cellInline(1, $r, $listas['categoria'][$i] ?? '', 3);
            $cells .= $this->cellInline(2, $r, $listas['moneda'][$i] ?? '', 3);
            $cells .= $this->cellInline(3, $r, $listas['unidad_area'][$i] ?? '', 3);
            $cells .= $this->cellInline(4, $r, $listas['si_no'][$i] ?? '', 3);
            $cells .= $this->cellInline(5, $r, $listas['si_no'][$i] ?? '', 3);
            $rows .= '<row r="' . $r . '">' . $cells . '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetData>' . $rows . '</sheetData>'
            . '<sheetProtection sheet="1" objects="1" scenarios="1"/>'
            . '</worksheet>';
    }

    private function dataValidations(): string
    {
        $catEnd = count(categorias()) + 1;
        $items = [
            ['D2:D200', 'Opciones!$A$2:$A$3'],
            ['E2:E200', 'Opciones!$B$2:$B$' . $catEnd],
            ['C2:C200', 'Opciones!$C$2:$C$3'],
            ['H2:H200', 'Opciones!$D$2:$D$3'],
            ['M2:M200', 'Opciones!$E$2:$E$3'],
            ['Q2:Q200', 'Opciones!$F$2:$F$3'],
            ['R2:R200', 'Opciones!$F$2:$F$3'],
        ];

        $xml = '<dataValidations count="' . count($items) . '">';
        foreach ($items as [$range, $formula]) {
            $xml .= '<dataValidation type="list" allowBlank="1" showInputMessage="1" showErrorMessage="1" '
                . 'sqref="' . $range . '" errorTitle="Valor no válido" '
                . 'error="Selecciona un valor de la lista desplegable.">'
                . '<formula1>' . htmlspecialchars($formula, ENT_XML1) . '</formula1>'
                . '</dataValidation>';
        }
        $xml .= '</dataValidations>';

        return $xml;
    }

    private function cellString(int $col, int $row, int $stringIndex, int $style): string
    {
        $ref = $this->colLetter($col) . $row;

        return '<c r="' . $ref . '" s="' . $style . '" t="s"><v>' . $stringIndex . '</v></c>';
    }

    private function cellInline(int $col, int $row, string $value, int $style): string
    {
        $ref = $this->colLetter($col) . $row;
        if ($value === '') {
            return '<c r="' . $ref . '" s="' . $style . '"/>';
        }

        return '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t>'
            . htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8')
            . '</t></is></c>';
    }

    private function cellEmpty(int $col, int $row, int $style): string
    {
        return '<c r="' . $this->colLetter($col) . $row . '" s="' . $style . '"/>';
    }

    private function colLetter(int $col): string
    {
        $col++;
        $letter = '';
        while ($col > 0) {
            $col--;
            $letter = chr(65 + ($col % 26)) . $letter;
            $col = intdiv($col, 26);
        }

        return $letter;
    }

    private function buildStyles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF1B2B4B"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="' . self::GOLD . '"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="4">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyProtection="1">'
            . '<protection locked="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyProtection="1">'
            . '<protection locked="0"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyProtection="1">'
            . '<protection locked="1"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
            . '</Types>';
    }

    private function relsRoot(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="Propiedades" sheetId="1" r:id="rId1"/>'
            . '<sheet name="Opciones" sheetId="2" state="hidden" r:id="rId2"/>'
            . '</sheets>'
            . '</workbook>';
    }

    private function workbookRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '<Relationship Id="rId4" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>'
            . '</Relationships>';
    }
}

/**
 * Lee hoja "Propiedades" de un .xlsx
 *
 * @return array{ok:bool,error?:string,rows?:list<array<string,string>>}
 */
function adminImportXlsxLeerArchivo(string $rutaTmp): array
{
    if (!class_exists('ZipArchive')) {
        return ['ok' => false, 'error' => 'ZipArchive no disponible para leer Excel.'];
    }

    $zip = new ZipArchive();
    if ($zip->open($rutaTmp) !== true) {
        return ['ok' => false, 'error' => 'No se pudo abrir el archivo Excel.'];
    }

    $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();

    if ($sheetXml === false) {
        return ['ok' => false, 'error' => 'No se encontró la hoja Propiedades.'];
    }

    $strings = [];
    if ($sharedXml !== false) {
        $sst = @simplexml_load_string($sharedXml);
        if ($sst) {
            foreach ($sst->si as $si) {
                if (isset($si->t)) {
                    $strings[] = (string) $si->t;
                } elseif (isset($si->r)) {
                    $text = '';
                    foreach ($si->r as $run) {
                        $text .= (string) $run->t;
                    }
                    $strings[] = $text;
                } else {
                    $strings[] = '';
                }
            }
        }
    }

    $sheet = @simplexml_load_string($sheetXml);
    if (!$sheet || !isset($sheet->sheetData->row)) {
        return ['ok' => false, 'error' => 'Hoja Propiedades vacía o ilegible.'];
    }

    $grid = [];
    $maxCol = 0;
    foreach ($sheet->sheetData->row as $row) {
        $r = (int) ($row['r'] ?? 0);
        foreach ($row->c as $c) {
            $ref = (string) ($c['r'] ?? '');
            if (!preg_match('/^([A-Z]+)(\d+)$/', $ref, $m)) {
                continue;
            }
            $colIndex = adminXlsxColIndex($m[1]);
            $rowIndex = (int) $m[2];
            $val = adminXlsxCellValue($c, $strings);
            $grid[$rowIndex][$colIndex] = trim($val);
            $maxCol = max($maxCol, $colIndex);
        }
    }

    if ($grid === []) {
        return ['ok' => false, 'error' => 'El Excel no contiene datos.'];
    }

    ksort($grid);
    $headerRow = $grid[1] ?? null;
    if ($headerRow === null) {
        return ['ok' => false, 'error' => 'Falta la fila de encabezados.'];
    }

    $header = [];
    for ($c = 0; $c <= $maxCol; $c++) {
        $raw = $headerRow[$c] ?? '';
        $name = strtolower(trim(str_replace('*', '', $raw)));
        if ($name !== '') {
            $header[$c] = $name;
        }
    }

    $columnasEsperadas = adminImportColumnas();
    foreach ($columnasEsperadas as $col) {
        if (!in_array($col, $header, true)) {
            return ['ok' => false, 'error' => 'Falta la columna obligatoria: ' . $col];
        }
    }

    $rows = [];
    $numFila = 1;
    foreach ($grid as $rowNum => $cells) {
        if ($rowNum <= 1) {
            continue;
        }
        $numFila = (int) $rowNum;
        $assoc = [];
        $allEmpty = true;
        foreach ($header as $c => $name) {
            $v = trim((string) ($cells[$c] ?? ''));
            $assoc[$name] = $v;
            if ($v !== '') {
                $allEmpty = false;
            }
        }
        if ($allEmpty) {
            continue;
        }
        $assoc['_fila'] = (string) $numFila;
        $rows[] = $assoc;
    }

    if ($rows === []) {
        return ['ok' => false, 'error' => 'No hay filas de datos en la hoja Propiedades.'];
    }

    return ['ok' => true, 'rows' => $rows];
}

function adminXlsxColIndex(string $letters): int
{
    $letters = strtoupper($letters);
    $n = 0;
    $len = strlen($letters);
    for ($i = 0; $i < $len; $i++) {
        $n = $n * 26 + (ord($letters[$i]) - 64);
    }

    return $n - 1;
}

/** @param SimpleXMLElement $c */
function adminXlsxCellValue(SimpleXMLElement $c, array $strings): string
{
    $t = (string) ($c['t'] ?? '');
    if ($t === 's') {
        $i = (int) ($c->v ?? 0);

        return $strings[$i] ?? '';
    }
    if ($t === 'inlineStr') {
        return (string) ($c->is->t ?? '');
    }

    return (string) ($c->v ?? '');
}
