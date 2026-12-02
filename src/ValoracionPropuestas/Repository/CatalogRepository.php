<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Repository;

use App\ValoracionPropuestas\Domain\ModelVersionRef;
use PDO;

final class CatalogRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function findModelVersion(string $code): ?ModelVersionRef
    {
        $stmt = $this->db->prepare(
            'SELECT codigo, version_semantica, version_motor, estado
             FROM vp_modelo_versiones
             WHERE codigo = :code
             LIMIT 1'
        );
        $stmt->execute([':code' => $code]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return null;
        }

        return new ModelVersionRef(
            (string)$row['codigo'],
            (string)$row['version_semantica'],
            (string)$row['version_motor'],
            (string)$row['estado'],
        );
    }

    /**
     * Devuelve el catalogo efectivo usado para congelar una instancia historica.
     *
     * @return array<string,mixed>
     */
    public function snapshotForModelVersion(string $modelVersionCode): array
    {
        $version = $this->fetchOne(
            'SELECT * FROM vp_modelo_versiones WHERE codigo = :code LIMIT 1',
            [':code' => $modelVersionCode]
        );
        if ($version === null) {
            throw new \InvalidArgumentException('Version de modelo no existe: ' . $modelVersionCode);
        }

        $modelId = (int)$version['id'];

        return [
            'model_version' => $this->decodeRowJson($version, ['definicion_snapshot_json']),
            'catalog_options' => $this->decodeRowsJson(
                $this->fetchAll(
                    'SELECT * FROM vp_catalogo_opciones
                     WHERE modelo_version_id = :id
                     ORDER BY grupo, orden, codigo',
                    [':id' => $modelId]
                ),
                ['configuracion_json']
            ),
            'factor_definitions' => $this->decodeRowsJson(
                $this->fetchAll(
                    'SELECT * FROM vp_definiciones_factor
                     WHERE modelo_version_id = :id
                     ORDER BY grupo_codigo, codigo',
                    [':id' => $modelId]
                ),
                ['integridad_tags_json', 'metadata_json']
            ),
            'factor_applicability' => $this->decodeRowsJson(
                $this->fetchAll(
                    'SELECT fa.*
                     FROM vp_factor_aplicabilidad fa
                     INNER JOIN vp_definiciones_factor f ON f.id = fa.factor_definicion_id
                     WHERE f.modelo_version_id = :id
                     ORDER BY f.codigo, fa.dimension_tipo, fa.dimension_codigo',
                    [':id' => $modelId]
                ),
                ['condicion_json']
            ),
            'academy' => $this->decodeRowsJson(
                $this->fetchAll(
                    'SELECT * FROM vp_academia_conceptos
                     WHERE modelo_version_id = :id
                     ORDER BY categoria, codigo',
                    [':id' => $modelId]
                ),
                ['referencias_json']
            ),
            'integrity_rules' => $this->decodeRowsJson(
                $this->fetchAll(
                    'SELECT * FROM vp_reglas_integridad
                     WHERE modelo_version_id = :id
                     ORDER BY alcance, codigo',
                    [':id' => $modelId]
                ),
                ['regla_json']
            ),
        ];
    }

    /**
     * @param array<string,mixed> $params
     * @return array<string,mixed>|null
     */
    private function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string,mixed> $params
     * @return array<int,array<string,mixed>>
     */
    private function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return is_array($rows) ? $rows : [];
    }

    /**
     * @param array<string,mixed> $row
     * @param string[] $jsonFields
     * @return array<string,mixed>
     */
    private function decodeRowJson(array $row, array $jsonFields): array
    {
        foreach ($jsonFields as $field) {
            if (array_key_exists($field, $row)) {
                $row[$field] = $this->decodeJson($row[$field]);
            }
        }

        return $row;
    }

    /**
     * @param array<int,array<string,mixed>> $rows
     * @param string[] $jsonFields
     * @return array<int,array<string,mixed>>
     */
    private function decodeRowsJson(array $rows, array $jsonFields): array
    {
        return array_map(fn(array $row): array => $this->decodeRowJson($row, $jsonFields), $rows);
    }

    private function decodeJson(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value)) {
            return $value;
        }

        return json_decode($value, true, 512, JSON_THROW_ON_ERROR);
    }
}
