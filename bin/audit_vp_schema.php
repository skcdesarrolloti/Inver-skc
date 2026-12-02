<?php
declare(strict_types=1);

use App\Infrastructure\Database;

$root = dirname(__DIR__);
$GLOBALS['APP_CONFIG'] = require $root . '/config/app.php';
require $root . '/vendor/autoload.php';

$db = Database::getInstance();
$expectedTables = [
    'vp_modelo_versiones',
    'vp_catalogo_opciones',
    'vp_definiciones_factor',
    'vp_factor_aplicabilidad',
    'vp_academia_conceptos',
    'vp_reglas_integridad',
    'vp_analisis_financieros',
    'vp_analisis_fuentes',
    'vp_analisis_parametros',
    'vp_analisis_escenarios_info',
    'vp_analisis_valores_info',
    'vp_analisis_escenarios_contrato',
    'vp_analisis_factores',
    'vp_analisis_financiacion',
    'vp_analisis_tributacion',
    'vp_calculo_snapshots',
    'vp_calculo_metricas',
    'vp_integridad_hallazgos',
];

echo 'DATABASE=' . currentDatabase($db) . PHP_EOL;
section('tables');
printRows(fetchAll(
    $db,
    'SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
     FROM INFORMATION_SCHEMA.TABLES
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME IN (' . placeholders($expectedTables) . ')
     ORDER BY TABLE_NAME',
    $expectedTables
));

section('missing_tables');
$existing = array_column(fetchAll(
    $db,
    'SELECT TABLE_NAME
     FROM INFORMATION_SCHEMA.TABLES
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME IN (' . placeholders($expectedTables) . ')',
    $expectedTables
), 'TABLE_NAME');
printRows(array_map(static fn(string $table): array => ['TABLE_NAME' => $table], array_values(array_diff($expectedTables, $existing))));

section('constraints');
printRows(fetchAll(
    $db,
    'SELECT TABLE_NAME, CONSTRAINT_NAME, CONSTRAINT_TYPE
     FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME IN (' . placeholders($expectedTables) . ')
     ORDER BY TABLE_NAME, CONSTRAINT_TYPE, CONSTRAINT_NAME',
    $expectedTables
));

section('foreign_keys');
printRows(fetchAll(
    $db,
    'SELECT k.TABLE_NAME, k.CONSTRAINT_NAME, k.COLUMN_NAME, k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME,
            rc.UPDATE_RULE, rc.DELETE_RULE
     FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE k
     INNER JOIN INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS rc
        ON rc.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
       AND rc.CONSTRAINT_NAME = k.CONSTRAINT_NAME
       AND rc.TABLE_NAME = k.TABLE_NAME
     WHERE k.TABLE_SCHEMA = DATABASE()
       AND k.TABLE_NAME IN (' . placeholders($expectedTables) . ')
       AND k.REFERENCED_TABLE_NAME IS NOT NULL
     ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME, k.ORDINAL_POSITION',
    $expectedTables
));

section('indexes');
printRows(fetchAll(
    $db,
    'SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE,
            GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX SEPARATOR ",") AS COLUMNS
     FROM INFORMATION_SCHEMA.STATISTICS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME IN (' . placeholders($expectedTables) . ')
     GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE
     ORDER BY TABLE_NAME, INDEX_NAME',
    $expectedTables
));

section('numeric_columns');
printRows(fetchAll(
    $db,
    'SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, COLUMN_TYPE, NUMERIC_PRECISION, NUMERIC_SCALE
     FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME IN (' . placeholders($expectedTables) . ')
       AND DATA_TYPE IN ("decimal", "float", "double", "real")
     ORDER BY TABLE_NAME, ORDINAL_POSITION',
    $expectedTables
));

section('float_like_columns');
printRows(fetchAll(
    $db,
    'SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, COLUMN_TYPE
     FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME IN (' . placeholders($expectedTables) . ')
       AND DATA_TYPE IN ("float", "double", "real")
     ORDER BY TABLE_NAME, ORDINAL_POSITION',
    $expectedTables
));

section('enum_columns');
printRows(fetchAll(
    $db,
    'SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, COLUMN_TYPE
     FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME IN (' . placeholders($expectedTables) . ')
       AND DATA_TYPE = "enum"
     ORDER BY TABLE_NAME, ORDINAL_POSITION',
    $expectedTables
));

section('migration_registry');
printRows(fetchAll(
    $db,
    'SELECT version, description, executed_at
     FROM app_migrations
     WHERE version LIKE "2026_08_25_%"
     ORDER BY version'
));

function section(string $name): void
{
    echo PHP_EOL . '## ' . $name . PHP_EOL;
}

/**
 * @param array<int,array<string,mixed>> $rows
 */
function printRows(array $rows): void
{
    if ($rows === []) {
        echo '(none)' . PHP_EOL;
        return;
    }
    foreach ($rows as $row) {
        echo json_encode($row, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    }
}

/**
 * @param array<int,mixed> $values
 */
function placeholders(array $values): string
{
    return implode(',', array_fill(0, count($values), '?'));
}

/**
 * @param array<int,mixed> $params
 * @return array<int,array<string,mixed>>
 */
function fetchAll(PDO $db, string $sql, array $params = []): array
{
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return is_array($rows) ? $rows : [];
}

function currentDatabase(PDO $db): string
{
    $value = $db->query('SELECT DATABASE()')->fetchColumn();

    return is_scalar($value) ? (string)$value : '';
}
