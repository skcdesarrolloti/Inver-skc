<?php
declare(strict_types=1);

if ($argc < 5) {
    fwrite(STDERR, "Uso: php tools/dump_xlsx_range.php archivo.xlsx hoja fila_inicio fila_fin\n");
    exit(1);
}

$file = $argv[1];
$sheetName = $argv[2];
$startRow = (int)$argv[3];
$endRow = (int)$argv[4];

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
        $shared[] = implode('', $parts);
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
    fwrite(STDERR, "No se encontro hoja: {$sheetName}\n");
    exit(1);
}

$sheetXml = $xml($target);
foreach ($sheetXml?->sheetData->row ?? [] as $row) {
    $r = (int)$row->attributes()['r'];
    if ($r < $startRow || $r > $endRow) {
        continue;
    }
    $values = [];
    foreach ($row->c as $cell) {
        $attrs = $cell->attributes();
        $ref = (string)$attrs['r'];
        $col = preg_replace('/\d+/', '', $ref);
        $type = (string)($attrs['t'] ?? '');
        $value = (string)($cell->v ?? '');
        if ($type === 's') {
            $value = $shared[(int)$value] ?? '';
        } elseif ($type === 'inlineStr') {
            $value = (string)($cell->is->t ?? '');
        }
        if ($value !== '') {
            $values[] = "{$col}={$value}";
        }
    }
    echo $r . "\t" . implode("\t", $values) . "\n";
}

$zip->close();
