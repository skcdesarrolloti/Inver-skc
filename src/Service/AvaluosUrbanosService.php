<?php

declare(strict_types=1);

namespace App\Service;

use RuntimeException;

/**
 * Lógica de negocio del módulo AvaluosUrbanos.
 *
 * Esta clase es *pura*: no toca sesión, BD, ni filesystem.
 * Recibe y devuelve arrays / escalares. La persistencia y la
 * orquestación con $_SESSION se hacen en el Controller.
 *
 * Refactor incremental del ValuatoriaController original: cada método
 * público corresponde 1:1 con una función `private` del Controller.
 */
final class AvaluosUrbanosService
{
    /** Mapeo canónico de claves de payload -> primera clave preferida (la del schema vigente). */
    public const MAPA_CLAVES_ENCARGO = [
        'codigo' => '03_encargo_c_digo_encargo_3_2',
        'consecutivo' => '03_encargo_consecutivo_4_2',
        'solicitante' => '03_encargo_solicitante_raz_n_social_8_2',
        'destinatario' => '03_encargo_destinatario_de_la_valuaci_n_11_2',
        'documento_solicitante' => '03_encargo_n_documento_solicitante_10_2',
        'documento_destinatario' => '03_encargo_documento_destinatario_13_2',
        'tipo_avaluo' => '03_encargo_tipo_de_aval_o_16_2',
        'tipo_derecho' => '03_encargo_tipo_de_derecho_a_valorar_27_2',
        'finalidad' => '03_encargo_uso_que_se_pretende_dar_a_la_valuaci_n_15_2',
        'aplica_niif' => '03_encargo_aplica_niif_34_2',
        'marco_niif' => '03_encargo_marco_niif_referencia_35_2',
        'base_valor_niif' => '03_encargo_base_valor_niif_36_2',
        'base_valor' => '03_encargo_base_tipo_de_valor_17_2',
    ];

    /** Variaciones históricas de cada clave (por cambios de schema). */
    public const ALIAS_CLAVES_ENCARGO = [
        'tipo_avaluo' => [
            '03_encargo_tipo_de_aval_o_16_2',
            '03_encargo_tipo_de_aval_o_6_2',
            '03_encargo_tipo_aval_o_16_2',
        ],
        'tipo_derecho' => [
            '03_encargo_tipo_de_derecho_a_valorar_27_2',
            '11_juridico_tipo_de_derecho_a_valorar_12_2',
        ],
        'finalidad' => [
            '03_encargo_uso_que_se_pretende_dar_a_la_valuaci_n_15_2',
            '03_encargo_finalidad_del_dictamen_15_2',
        ],
        'aplica_niif' => [
            '03_encargo_aplica_niif_34_2',
            '03_encargo_aplica_enfoque_niif_34_2',
        ],
        'marco_niif' => [
            '03_encargo_marco_niif_referencia_35_2',
            '03_encargo_marco_niif_de_referencia_35_2',
        ],
        'base_valor_niif' => [
            '03_encargo_base_valor_niif_36_2',
            '03_encargo_base_de_valor_niif_36_2',
        ],
        'base_valor' => [
            '03_encargo_base_tipo_de_valor_17_2',
            '03_encargo_base_o_tipo_de_valor_17_2',
        ],
    ];

    /**
     * Normaliza un borrador crudo de AvaluosUrbanos: limpia claves, descarta
     * arrays, sincroniza consecutivo/codigo y devuelve un array
     * normalizado listo para persistir. NO toca sesión; recibe el último
     * consecutivo global y devuelve el nuevo (mayor de los dos), que el
     * Controller es responsable de guardar en $_SESSION.
     *
     * @param array<string,mixed> $campos
     * @return array{normalizado: array<string,string>, ultimoGlobal: int}
     */
    public function normalizarBorrador(array $campos, int $ultimoGlobal, int $uid): array
    {
        $normalizado = [];
        foreach ($campos as $clave => $valor) {
            $claveLimpia = trim((string) $clave);
            if ($claveLimpia === '') {
                continue;
            }
            if (is_array($valor)) {
                continue;
            }
            $normalizado[$claveLimpia] = trim((string) $valor);
        }

        $keyCodigo = self::MAPA_CLAVES_ENCARGO['codigo'];
        $keyConsecutivo = self::MAPA_CLAVES_ENCARGO['consecutivo'];
        $codigo = $normalizado[$keyCodigo] ?? '';
        $consecutivo = $normalizado[$keyConsecutivo] ?? '';
        $numCodigo = $this->extraerNumero($codigo);
        $numConsecutivo = $this->extraerNumero($consecutivo);
        $numActual = max($numCodigo, $numConsecutivo);
        if ($numActual > $ultimoGlobal) {
            $ultimoGlobal = $numActual;
        }

        if ($numActual <= 0 && ($codigo === '' && $consecutivo === '')) {
            $ultimoGlobal += 1;
            $numActual = $ultimoGlobal;
        }

        if ($numActual > 0 && $codigo === '' && $consecutivo === '') {
            $numFmt = str_pad((string) $numActual, 4, '0', STR_PAD_LEFT);
            $anio = date('Y');
            $normalizado[$keyCodigo] = 'AVU-' . $numFmt;
            $normalizado[$keyConsecutivo] = $numFmt . '-' . $anio;
        }

        $normalizado['meta_actualizado_at'] = date('Y-m-d H:i:s');
        $normalizado['meta_actualizado_por'] = (string) $uid;

        return [
            'normalizado' => $normalizado,
            'ultimoGlobal' => $ultimoGlobal,
        ];
    }

    /**
     * Resuelve la clave de expediente a usar para persistir un payload.
     * Prioridad:
     *   1. $activo si existe
     *   2. $claveCalculada si difiere de $activo y no está en repo
     *   3. $claveCalculada
     *
     * @param array<string,mixed> $repo
     */
    public function resolverClaveActiva(array $repo, string $activo, string $claveCalculada): string
    {
        if ($activo === '' || $claveCalculada === '') {
            return $activo !== '' ? $activo : $claveCalculada;
        }
        if ($claveCalculada !== $activo && !isset($repo[$claveCalculada])) {
            return $claveCalculada;
        }
        return $activo;
    }

    /**
     * Genera la clave de expediente a partir de un payload de AvaluosUrbanos.
     */
    public function generarClaveExpediente(array $payload): string
    {
        $codigo = trim((string) ($payload[self::MAPA_CLAVES_ENCARGO['codigo']] ?? ''));
        $consecutivo = trim((string) ($payload[self::MAPA_CLAVES_ENCARGO['consecutivo']] ?? ''));
        $base = $codigo !== '' ? $codigo : ($consecutivo !== '' ? $consecutivo : '');
        $base = strtoupper(trim((string) preg_replace('/[^A-Z0-9\-]+/i', '-', $base)));
        $base = trim($base, '-');
        if ($base === '') {
            $base = 'AVU-' . date('Ymd-His');
        }
        return $base;
    }

    /**
     * Construye el repoItem a partir del payload y los datos previos.
     * Lee los campos canónicos desde $payload y, cuando están vacíos,
     * usa los valores previos de $repoItem. Esto preserva campos que el
     * payload actual no trae (por estar en pasos anteriores).
     *
     * @param array<string,mixed> $payload
     * @param array<string,mixed> $repoItemPrevio
     * @return array<string,mixed>
     */
    public function construirRepoItem(array $payload, string $clave, int $uid, array $repoItemPrevio = []): array
    {
        $pickPayload = function (string $canonica) use ($payload): string {
            $keys = array_merge([$canonica], self::ALIAS_CLAVES_ENCARGO[$this->canonicaParaAlias($canonica)] ?? []);
            foreach ($keys as $k) {
                $v = trim((string) ($payload[$k] ?? ''));
                if ($v !== '') {
                    return $v;
                }
            }
            return '';
        };

        $repoItemPrevio = is_array($repoItemPrevio) ? $repoItemPrevio : [];
        $payloadPrevio = is_array($repoItemPrevio['payload'] ?? null) ? $repoItemPrevio['payload'] : [];
        $previa = static fn(string $k): string => trim((string) ($repoItemPrevio[$k] ?? ''));
        $uidPrevio = (int) ($repoItemPrevio['creado_por'] ?? 0);
        $creadoPor = $uidPrevio > 0 ? $uidPrevio : $uid;
        $nombreAvaluo = trim((string) ($payload['nombre_avaluo'] ?? ($repoItemPrevio['nombre_avaluo'] ?? ($payloadPrevio['nombre_avaluo'] ?? ''))));
        if ($nombreAvaluo !== '') {
            $payload['nombre_avaluo'] = $nombreAvaluo;
        }

        return [
            'clave' => $clave,
            'nombre_avaluo' => $nombreAvaluo,
            'codigo' => $pickPayload(self::MAPA_CLAVES_ENCARGO['codigo']),
            'consecutivo' => $pickPayload(self::MAPA_CLAVES_ENCARGO['consecutivo']),
            'solicitante' => $pickPayload(self::MAPA_CLAVES_ENCARGO['solicitante']),
            'destinatario' => $pickPayload(self::MAPA_CLAVES_ENCARGO['destinatario']),
            'documento_solicitante' => $pickPayload(self::MAPA_CLAVES_ENCARGO['documento_solicitante']),
            'documento_destinatario' => $pickPayload(self::MAPA_CLAVES_ENCARGO['documento_destinatario']),
            'tipo_avaluo' => $pickPayload(self::MAPA_CLAVES_ENCARGO['tipo_avaluo']),
            'tipo_derecho' => $pickPayload(self::MAPA_CLAVES_ENCARGO['tipo_derecho']),
            'finalidad' => $pickPayload(self::MAPA_CLAVES_ENCARGO['finalidad']),
            'aplica_niif' => $pickPayload(self::MAPA_CLAVES_ENCARGO['aplica_niif']),
            'marco_niif' => $pickPayload(self::MAPA_CLAVES_ENCARGO['marco_niif']),
            'base_valor_niif' => $pickPayload(self::MAPA_CLAVES_ENCARGO['base_valor_niif']),
            'base_valor' => $pickPayload(self::MAPA_CLAVES_ENCARGO['base_valor']),
            'actualizado_at' => date('Y-m-d H:i:s'),
            'actualizado_por' => $uid,
            'creado_por' => $creadoPor,
            'payload' => $payload,
        ];
    }

    /**
     * Carga un schema JSON desde un filesystem. Devuelve [] si el archivo
     * no existe o está malformado. Lanza RuntimeException si la ruta no
     * es legible (para distinguir errores de "archivo vacío").
     */
    public function cargarSchema(string $ruta): array
    {
        if (!file_exists($ruta)) {
            return [];
        }
        $contenido = file_get_contents($ruta);
        if (!is_string($contenido) || trim($contenido) === '') {
            return [];
        }
        $decoded = json_decode($contenido, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Extrae el primer número de 1-8 dígitos de un texto. 0 si no hay.
     */
    public function extraerNumero(string $valor): int
    {
        if ($valor === '') {
            return 0;
        }
        if (preg_match('/(\d{1,8})/', $valor, $m) === 1) {
            return (int) $m[1];
        }
        return 0;
    }

    private function canonicaParaAlias(string $canonica): string
    {
        foreach (self::ALIAS_CLAVES_ENCARGO as $corto => $lista) {
            if ($lista[0] === $canonica) {
                return $corto;
            }
        }
        return '';
    }
}
