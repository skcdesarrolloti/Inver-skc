<?php
declare(strict_types=1);

if ($argc < 2) {
    fwrite(STDERR, "Uso: php tools/inspect_xlsx.php archivo.xlsx [termino]\n");
    exit(1);
}

$file = $argv[1];
$term = $argv[2] ?? '';
$zip = new ZipArchive();
if ($zip->open($file) !== true) {
    fwrite(STDERR, "No se pudo abrir: {$file}\n");
    exit(1);
}

$xml = static function (string $path) use ($zip): ?SimpleXMLElement {
    $raw = $zip->getFromName($path);
    if ($raw === false) {
        return null;
    }
    return @simplexml_load_string($raw);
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
if (!$workbook) {
    fwrite(STDERR, "No se pudo leer xl/workbook.xml\n");
    exit(1);
}
$workbook->registerXPathNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');

foreach ($workbook->sheets->sheet as $sheet) {
    $attrs = $sheet->attributes();
    $rattrs = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
    $name = (string)$attrs['name'];
    $path = $rels[(string)$rattrs['id']] ?? '';
    if ($path === '') {
        continue;
    }
    $sheetXml = $xml($path);
    $rows = 0;
    $hits = [];
    if ($sheetXml) {
        foreach ($sheetXml->sheetData->row as $row) {
            $rows++;
            foreach ($row->c as $cell) {
                $cattrs = $cell->attributes();
                $type = (string)($cattrs['t'] ?? '');
                $value = (string)($cell->v ?? '');
                if ($type === 's') {
                    $value = $shared[(int)$value] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = (string)($cell->is->t ?? '');
                }
                if ($term !== '' && stripos($value, $term) !== false) {
                    $hits[] = (string)$cattrs['r'] . '=' . $value;
                }
            }
        }
    }
    echo $name . " | {$path} | filas: {$rows}\n";
    foreach (array_slice($hits, 0, 20) as $hit) {
        echo "  HIT {$hit}\n";
    }
}

$zip->close();
