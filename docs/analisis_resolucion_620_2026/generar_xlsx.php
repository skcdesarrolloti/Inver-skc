<?php

/**
 * Generador de Excel (.xlsx) a partir de los CSV del analisis R 620/2026.
 * Sin dependencias externas (usa solo ZipArchive de PHP).
 * Ejecutar desde CLI:  php analisis_resolucion_620_2026/generar_xlsx.php
 */

declare(strict_types=1);
$base = __DIR__;
$out  = $base . DIRECTORY_SEPARATOR . 'Analisis_R620_2026_InversKC.xlsx';

if (!class_exists('ZipArchive')) {
  fwrite(STDERR, "ERROR: ZipArchive no esta disponible.\n");
  exit(1);
}

/** Lee CSV a matriz de filas (asociativas). */
function leer_csv(string $ruta): array
{
  if (!is_file($ruta)) return [];
  $rows = [];
  $fh = fopen($ruta, 'r');
  if (!$fh) return [];
  $header = null;
  while (($line = fgets($fh)) !== false) {
    // Manejo de saltos de linea y comillas dobles
    $fields = str_getcsv($line, ',', '"');
    if ($header === null) {
      $header = $fields;
      continue;
    }
    if (count($fields) < count($header)) {
      // Rellenar
      $fields = array_pad($fields, count($header), '');
    } elseif (count($fields) > count($header)) {
      $fields = array_slice($fields, 0, count($header));
    }
    $row = array_combine($header, $fields);
    if ($row === false) continue;
    $rows[] = $row;
  }
  fclose($fh);
  return $rows;
}

/** Escapa XML. */
function xe(string $s): string
{
  return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

/** Convierte valor a tipo Excel simple. */
function cellTypeAndValue($v): array
{
  if ($v === null || $v === '') return ['', 's'];
  $trim = trim((string)$v);
  if ($trim === '') return ['', 's'];
  if (is_numeric($trim)) {
    // Detectar enteros vs floats
    if ((string)(int)$trim === $trim) return [(string)(int)$trim, 'n'];
    if ((float)$trim == (float)$trim) return [(string)(float)$trim, 'n'];
  }
  return [$trim, 's'];
}

/** Genera XML de hoja con tabla (encabezado + filas). */
function sheet_xml(string $sheetName, array $headers, array $rows): string
{
  $nameEsc = xe($sheetName);
  // Limitar longitud de nombre de hoja a 31 chars
  if (strlen($sheetName) > 31) {
    $nameEsc = xe(substr($sheetName, 0, 31));
  }

  // Calcular anchos de columna segun longitud maxima
  $colCount = max(1, count($headers));
  $widths = array_fill(0, $colCount, 12);
  foreach ($headers as $i => $h) {
    $w = max(strlen((string)$h), 8);
    foreach ($rows as $r) {
      $v = (string)($r[$h] ?? '');
      $w = max($w, strlen($v));
    }
    if ($w > 60) $w = 60;
    $widths[$i] = $w + 2;
  }

  $cols = '';
  foreach ($widths as $i => $w) {
    $colLetter = '';
    $n = $i;
    do {
      $colLetter = chr(65 + ($n % 26)) . $colLetter;
      $n = intdiv($n, 26) - 1;
    } while ($n >= 0);
    $cols .= '<col min="1" max="' . $colLetter . '" width="' . $w . '" customWidth="1"/>';
  }

  $rowsXml = '';
  // Encabezado (row 1)
  $cellsHeader = '';
  foreach ($headers as $i => $h) {
    $colLetter = '';
    $n = $i;
    do {
      $colLetter = chr(65 + ($n % 26)) . $colLetter;
      $n = intdiv($n, 26) - 1;
    } while ($n >= 0);
    $cellsHeader .= '<c r="' . $colLetter . '1" t="inlineStr"><is><t xml:space="preserve">' . xe((string)$h) . '</t></is></c>';
  }
  $rowsXml .= '<row r="1" ht="22" customHeight="1">' . $cellsHeader . '</row>';

  // Filas
  $rowNum = 2;
  foreach ($rows as $r) {
    $cellsRow = '';
    $i = 0;
    foreach ($headers as $h) {
      $colLetter = '';
      $n = $i;
      do {
        $colLetter = chr(65 + ($n % 26)) . $colLetter;
        $n = intdiv($n, 26) - 1;
      } while ($n >= 0);
      [$val, $typ] = cellTypeAndValue($r[$h] ?? '');
      if ($typ === 'n' && $val !== '') {
        $cellsRow .= '<c r="' . $colLetter . $rowNum . '"><v>' . xe($val) . '</v></c>';
      } else {
        $cellsRow .= '<c r="' . $colLetter . $rowNum . '" t="inlineStr"><is><t xml:space="preserve">' . xe($val) . '</t></is></c>';
      }
      $i++;
    }
    $rowsXml .= '<row r="' . $rowNum . '">' . $cellsRow . '</row>';
    $rowNum++;
  }

  $dimension = 'A1:' . $colLetter . max(1, count($rows));

  return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
    . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
    . '<sheetViews><sheetView tabSelected="0" workbookViewId="0"/></sheetViews>'
    . '<sheetFormatPr defaultRowHeight="15"/>'
    . '<cols>' . $cols . '</cols>'
    . '<sheetData>' . $rowsXml . '</sheetData>'
    . '</worksheet>';
}

// 1) Leer todos los CSV
$hojas = [
  '00_Indice'           => $base . DIRECTORY_SEPARATOR . '00_indice_y_contexto.csv',
  '01_Comparacion'      => $base . DIRECTORY_SEPARATOR . '01_comparacion_estado_actual.csv',
  '02_Brechas'          => $base . DIRECTORY_SEPARATOR . '02_brechas_y_impacto.csv',
  '03_Recomendaciones'  => $base . DIRECTORY_SEPARATOR . '03_recomendaciones_priorizadas.csv',
  '04_Checklist'        => $base . DIRECTORY_SEPARATOR . '04_checklist_ejecutivo.csv',
];

$ordenHojas = array_keys($hojas);
$sheetsXml = [];
$idx = 1;
foreach ($ordenHojas as $sheetName) {
  $rows = leer_csv($hojas[$sheetName]);
  $headers = $rows ? array_keys($rows[0]) : ['vacio'];
  $sheetsXml[] = [
    'name' => $sheetName,
    'rid'  => 'rId' . (100 + $idx),
    'xml'  => sheet_xml($sheetName, $headers, $rows),
  ];
  $idx++;
}

// 2) Construir [Content_Types].xml
$contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
  . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
  . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
  . '<Default Extension="xml" ContentType="application/xml"/>'
  . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
foreach ($sheetsXml as $s) {
  $contentTypes .= '<Override PartName="/xl/worksheets/sheet' . ($s['rid'] === 'rId101' ? '1' : substr($s['rid'], 3)) . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
}
$contentTypes .= '</Types>';

// 3) Construir _rels/.rels
$rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
  . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
  . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
  . '</Relationships>';

// 4) Construir xl/_rels/workbook.xml.rels
$wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
  . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
foreach ($sheetsXml as $i => $s) {
  $wbRels .= '<Relationship Id="' . $s['rid'] . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . ($i + 1) . '.xml"/>';
}
$wbRels .= '</Relationships>';

// 5) Construir xl/workbook.xml
$workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
  . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
  . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" '
  . 'xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006">'
  . '<workbookPr/>'
  . '<sheets>';
foreach ($sheetsXml as $i => $s) {
  $sn = strlen($s['name']) > 31 ? substr($s['name'], 0, 31) : $s['name'];
  $workbook .= '<sheet name="' . xe($sn) . '" sheetId="' . ($i + 1) . '" r:id="' . $s['rid'] . '"/>';
}
$workbook .= '</sheets></workbook>';

// 6) Crear el archivo ZIP (XLSX)
$zip = new ZipArchive();
if ($zip->open($out, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
  fwrite(STDERR, "ERROR: No se pudo crear el archivo $out\n");
  exit(1);
}
$zip->addFromString('[Content_Types].xml', $contentTypes);
$zip->addFromString('_rels/.rels', $rels);
$zip->addFromString('xl/workbook.xml', $workbook);
$zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);
foreach ($sheetsXml as $i => $s) {
  $zip->addFromString('xl/worksheets/sheet' . ($i + 1) . '.xml', $s['xml']);
}
$zip->close();

echo "OK: Archivo Excel generado correctamente:\n";
echo "  $out\n";
echo "Tamano: " . number_format(filesize($out) / 1024, 2) . " KB\n";
echo "Hojas: " . count($sheetsXml) . "\n";
