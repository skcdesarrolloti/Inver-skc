<?php
declare(strict_types=1);

if ($argc < 3) {
    fwrite(STDERR, "Uso: php tools/rebuild_apu_presupuesto_base.php archivo.xlsx salida.json\n");
    exit(1);
}

$file = $argv[1];
$out = $argv[2];
$sheetName = 'F5_2 APU';

$zip = new ZipArchive();
if ($zip->open($file) !== true) {
    fwrite(STDERR, "No se pudo abrir: {$file}\n");
    exit(1);
}

$xml = static function (string $path) use ($zip): ?SimpleXMLElement {
    $raw = $zip->getFromName($path);
    return $raw === false ? null : @simplexml_load_string($raw);
};

$shared = [];
$sst = $xml('xl/sharedStrings.xml');
if ($sst) {
    foreach ($sst->si as $si) {
        $parts = [];
        if (isset($si->t)) {
            $parts[] = (string)$si->t;
        }
        foreach ($si->r ?? [] as $r) {
            $parts[] = (string)($r->t ?? '');
        }
        $shared[] = trim(implode('', $parts));
    }
}

$rels = [];
$relsXml = $xml('xl/_rels/workbook.xml.rels');
if ($relsXml) {
    foreach ($relsXml->Relationship as $rel) {
        $attrs = $rel->attributes();
        $rels[(string)$attrs['Id']] = 'xl/' . ltrim((string)$attrs['Target'], '/');
    }
}

$workbook = $xml('xl/workbook.xml');
$target = '';
foreach ($workbook?->sheets->sheet ?? [] as $sheet) {
    $attrs = $sheet->attributes();
    if ((string)$attrs['name'] !== $sheetName) {
        continue;
    }
    $rattrs = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
    $target = $rels[(string)$rattrs['id']] ?? '';
    break;
}
if ($target === '') {
    fwrite(STDERR, "No se encontro hoja {$sheetName}\n");
    exit(1);
}

$cellValue = static function (SimpleXMLElement $cell) use ($shared): string {
    $attrs = $cell->attributes();
    $type = (string)($attrs['t'] ?? '');
    $value = (string)($cell->v ?? '');
    if ($type === 's') {
        return trim($shared[(int)$value] ?? '');
    }
    if ($type === 'inlineStr') {
        return trim((string)($cell->is->t ?? ''));
    }
    return trim($value);
};

$toNumber = static function (string $value): float {
    $value = trim($value);
    if ($value === '' || $value === '-') {
        return 0.0;
    }
    $value = str_replace(['$', ' '], '', $value);
    if (str_contains($value, ',') && str_contains($value, '.')) {
        $value = str_replace('.', '', $value);
        $value = str_replace(',', '.', $value);
    } elseif (str_contains($value, ',')) {
        $value = str_replace(',', '.', $value);
    }
    return is_numeric($value) ? (float)$value : 0.0;
};

$normalizeCode = static function (string $raw, string $kind): string {
    $raw = trim($raw);
    if ($raw === '') {
        return '';
    }
    if (preg_match('/^\d+(?:,\d+)?$/', $raw)) {
        return $raw;
    }
    if (!is_numeric($raw)) {
        return str_replace('.', ',', $raw);
    }
    $num = (float)$raw;
    $main = (int)floor($num + 1.0E-9);
    $frac = max(0.0, $num - $main);
    if ($kind === 'capitulo') {
        return (string)$main;
    }
    if ($kind === 'grupo') {
        return $main . ',' . str_pad((string)(int)round($frac * 100), 2, '0', STR_PAD_LEFT);
    }
    return $main . ',' . str_pad((string)(int)round($frac * 10000), 4, '0', STR_PAD_LEFT);
};

$sheetXml = $xml($target);
$apus = [];
$current = null;
foreach ($sheetXml?->sheetData->row ?? [] as $row) {
    $fila = (int)$row->attributes()['r'];
    $cells = [];
    foreach ($row->c as $cell) {
        $ref = (string)$cell->attributes()['r'];
        $col = preg_replace('/\d+/', '', $ref);
        $cells[$col] = $cellValue($cell);
    }
    $codeRaw = $cells['B'] ?? '';
    $desc = $cells['C'] ?? '';
    if ($codeRaw === '' || $desc === '') {
        continue;
    }
    $unidad = $cells['D'] ?? '';
    $valorUnitario = $toNumber($cells['I'] ?? '');
    $cantidadObra = $toNumber($cells['J'] ?? '');
    $isApu = $unidad !== '' && $valorUnitario >= 0 && is_numeric($codeRaw) && (float)$codeRaw > 0 && (float)$codeRaw < 100;
    if ($isApu) {
        if ($current !== null) {
            $apus[] = $current;
        }
        $codigo = $normalizeCode($codeRaw, 'item');
        $current = [
            'partida_codigo' => $codigo,
            'codigo' => $codigo,
            'nombre' => $desc,
            'unidad' => $unidad,
            'cantidad_obra' => $cantidadObra,
            'valor_unitario_excel' => round($valorUnitario, 2),
            'activo' => false,
            'componentes' => [],
            'hoja_origen' => $sheetName,
            'fila_origen' => $fila,
        ];
        continue;
    }
    if ($current === null) {
        continue;
    }
    $precio = $toNumber($cells['E'] ?? '');
    $cantidad = $toNumber($cells['F'] ?? '');
    $desperdicio = $toNumber($cells['G'] ?? '');
    $total = $toNumber($cells['H'] ?? '');
    $current['componentes'][] = [
        'codigo_insumo' => $normalizeCode($codeRaw, 'insumo'),
        'descripcion' => $desc,
        'unidad' => $unidad,
        'cantidad' => $cantidad,
        'precio_unitario' => $precio,
        'desperdicio' => $desperdicio,
        'total' => round($total, 2),
        'fuente_precio' => 'F5_1 Insumos',
        'hoja_origen' => $sheetName,
        'fila_origen' => $fila,
    ];
}
if ($current !== null) {
    $apus[] = $current;
}

foreach ($apus as &$apu) {
    $apu['valor_unitario'] = round(array_sum(array_map(static fn(array $item): float => (float)$item['total'], $apu['componentes'])), 2);
    $apu['valor_total'] = 0;
}
unset($apu);

$payload = [
    'fuente' => basename($file),
    'hoja' => $sheetName,
    'fecha_extraccion' => date('Y-m-d'),
    'nota' => 'APU base extraidos de F5_2 APU. Los componentes conservan codigo de insumo para actualizacion desde F5_1 Insumos.',
    'apus' => $apus,
];

if (!is_dir(dirname($out))) {
    mkdir(dirname($out), 0777, true);
}
file_put_contents($out, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo 'APU extraidos: ' . count($apus) . PHP_EOL;
echo 'Componentes: ' . array_sum(array_map(static fn(array $apu): int => count($apu['componentes']), $apus)) . PHP_EOL;

$zip->close();
