<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Lógica de negocio del módulo DefinicionSujetoComparables (DSC).
 *
 * Clase *pura*: no toca sesión, BD ni filesystem.
 * Recibe y devuelve arrays / escalares. La persistencia y la
 * orquestación con $_SESSION se hacen en el Controller.
 *
 * Refactor incremental del ValuatoriaController original: cada método
 * público corresponde 1:1 con una función `private` del Controller.
 */
final class SujetoComparablesService
{
    /** Field IDs del formulario DSC (snapshot del estado). */
    public const FIELD_CODIGO_SUJETO = 'dsc_subject_codigo';
    public const FIELD_CONSECUTIVO = 'dsc_consecutivo';
    public const FIELD_TIPO_AVALUO = 'dsc_tipo_avaluo';
    public const FIELD_TIPO_DERECHO = 'dsc_tipo_derecho';
    public const FIELD_FINALIDAD = 'dsc_finalidad';
    public const FIELD_APLICA_NIIF = 'dsc_aplica_niif';
    public const FIELD_BASE_VALOR = 'dsc_base_valor';
    public const FIELD_NOMBRE_INMUEBLE = 'dsc_nombre_inmueble';
    public const FIELD_SOLICITANTE = 'dsc_subject_titulo';
    public const FIELD_DOC_SOLICITANTE = 'dsc_subject_doc_titular';

    /** Keys del payload donde DSC guarda su snapshot. */
    public const PAYLOAD_BORRADOR_DSC = 'dsc_borrador';
    public const PAYLOAD_COMPARABLES_MEDIA = 'dsc_comparables_media';

    /** Origen que se registra en el historial. */
    public const ORIGEN_HISTORIAL = 'definicion_sujeto_comparables';

    /**
     * Lee el value de un campo del snapshot DSC.
     *
     * Estructura esperada: ['fields' => [fieldId => ['value' => mixed]]].
     * Devuelve '' si el campo no existe o su valor no es escalar.
     *
     * @param array<string,mixed> $saved
     */
    public function valorCampoBorrador(array $saved, string $fieldId): string
    {
        $fields = is_array($saved['fields'] ?? null) ? $saved['fields'] : [];
        $snap = $fields[$fieldId] ?? null;
        if (!is_array($snap)) {
            return '';
        }
        $value = $snap['value'] ?? '';
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * Genera la clave de expediente DSC. Si el consecutivo está vacío,
     * intenta con el campo codigo del sujeto. Si ambos están vacíos,
     * genera un fallback 'DSC-YYYYmmdd-HHMMSS'.
     *
     * @param array<string,mixed> $saved
     */
    public function generarClaveExpediente(string $consecutivo, array $saved): string
    {
        $base = trim($consecutivo);
        if ($base === '') {
            $base = $this->valorCampoBorrador($saved, self::FIELD_CODIGO_SUJETO);
        }
        $base = strtoupper(trim((string) preg_replace('/[^A-Z0-9\-]+/i', '-', $base)));
        $base = trim($base, '-');
        if ($base === '') {
            $base = 'DSC-' . date('Ymd-His');
        }
        return $base;
    }

    /**
     * Resuelve la clave donde persistir el snapshot DSC.
     *
     * Lógica (idéntica al legacy):
     *   1. Si el repo tiene un item con este consecutivo, usa su clave.
     *   2. Si no, mira $activoClave (sesión): si su consecutivo coincide
     *      o está vacío, usa esa clave. Si difiere PERO comparte seq+period
     *      (YYYYMM###), marca `renombrado=true` y `consecutivoAnterior`.
     *   3. Si nada coincide, devuelve '' (el Controller generará una
     *      clave nueva con generarClaveExpediente).
     *
     * @param array<string,mixed> $repo
     * @return array{clave: string, consecutivoAnterior: string, renombrado: bool}
     */
    public function resolverClavePersistencia(array $repo, string $consecutivo, string $activoClave): array
    {
        $consecutivo = trim($consecutivo);
        if ($consecutivo === '') {
            return ['clave' => '', 'consecutivoAnterior' => '', 'renombrado' => false];
        }
        // 1. Buscar por consecutivo en repo.
        foreach ($repo as $clave => $item) {
            if (!is_array($item)) {
                continue;
            }
            $consecutivoItem = trim((string) ($item['consecutivo'] ?? ''));
            if ($consecutivoItem !== '' && strcasecmp($consecutivoItem, $consecutivo) === 0) {
                return ['clave' => (string) $clave, 'consecutivoAnterior' => '', 'renombrado' => false];
            }
        }
        // 2. Mirar clave activa; si cambio el nombre, preservar el mismo registro por periodo+secuencia.
        $consecutivoAnterior = '';
        $renombrado = false;
        $clave = '';
        $periodoSecuencia = $this->extraerPeriodoSecuencia($consecutivo);
        $activo = trim($activoClave);
        if ($activo !== '' && isset($repo[$activo]) && is_array($repo[$activo])) {
            $activoConsecutivo = trim((string) ($repo[$activo]['consecutivo'] ?? ''));
            if ($activoConsecutivo === '' || strcasecmp($activoConsecutivo, $consecutivo) === 0) {
                $clave = $activo;
            } elseif ($periodoSecuencia !== '' && $this->extraerPeriodoSecuencia($activoConsecutivo) === $periodoSecuencia) {
                $clave = $activo;
                $consecutivoAnterior = $activoConsecutivo;
                $renombrado = true;
            }
        }
        if ($clave === '' && $periodoSecuencia !== '') {
            foreach ($repo as $repoClave => $item) {
                if (!is_array($item)) {
                    continue;
                }
                $consecutivoItem = trim((string) ($item['consecutivo'] ?? ''));
                if ($consecutivoItem !== '' && $this->extraerPeriodoSecuencia($consecutivoItem) === $periodoSecuencia) {
                    $clave = (string) $repoClave;
                    $consecutivoAnterior = $consecutivoItem;
                    $renombrado = strcasecmp($consecutivoItem, $consecutivo) !== 0;
                    break;
                }
            }
        }
        return [
            'clave' => $clave,
            'consecutivoAnterior' => $consecutivoAnterior,
            'renombrado' => $renombrado,
        ];
    }

    /**
     * Construye el repoItem DSC a persistir.
     * Preserva campos que el snapshot actual no trae (defensiva: los
     * pasos anteriores pueden tenerlos, el actual no).
     *
     * @param array<string,mixed> $repoItemAnterior
     * @param array<string,mixed> $saved
     * @return array<string,mixed>
     */
    public function construirRepoItem(array $repoItemAnterior, array $saved, string $clave, string $consecutivo, int $uid): array
    {
        $previo = is_array($repoItemAnterior) ? $repoItemAnterior : [];
        $valor = function (string $field, string $defaultKey = '') use ($saved, $previo): string {
            $nuevo = $this->valorCampoBorrador($saved, $field);
            if ($nuevo !== '') {
                return $nuevo;
            }
            if ($defaultKey === '') {
                return '';
            }
            return trim((string) ($previo[$defaultKey] ?? ''));
        };

        $payloadPrevio = is_array($previo['payload'] ?? null) ? $previo['payload'] : [];
        $payload = $payloadPrevio;
        $payload[self::PAYLOAD_BORRADOR_DSC] = $saved;
        if (!isset($payload[self::PAYLOAD_COMPARABLES_MEDIA]) || !is_array($payload[self::PAYLOAD_COMPARABLES_MEDIA])) {
            $payload[self::PAYLOAD_COMPARABLES_MEDIA] = [];
        }
        $nombreAvaluo = $this->valorCampoBorrador($saved, self::FIELD_NOMBRE_INMUEBLE);
        if ($nombreAvaluo !== '') {
            $payload['nombre_avaluo'] = $nombreAvaluo;
        }

        $creadoPor = (int) ($previo['creado_por'] ?? 0);
        if ($creadoPor <= 0) {
            $creadoPor = $uid;
        }

        return [
            'clave' => $clave,
            'nombre_avaluo' => $nombreAvaluo !== '' ? $nombreAvaluo : trim((string) ($previo['nombre_avaluo'] ?? '')),
            'codigo' => $valor(self::FIELD_CODIGO_SUJETO, 'codigo'),
            'consecutivo' => $consecutivo,
            'solicitante' => $valor(self::FIELD_SOLICITANTE, 'solicitante'),
            'destinatario' => trim((string) ($previo['destinatario'] ?? '')),
            'documento_solicitante' => $valor(self::FIELD_DOC_SOLICITANTE, 'documento_solicitante'),
            'documento_destinatario' => trim((string) ($previo['documento_destinatario'] ?? '')),
            'tipo_avaluo' => $valor(self::FIELD_TIPO_AVALUO, 'tipo_avaluo'),
            'tipo_derecho' => $valor(self::FIELD_TIPO_DERECHO, 'tipo_derecho'),
            'finalidad' => $valor(self::FIELD_FINALIDAD, 'finalidad'),
            'aplica_niif' => $valor(self::FIELD_APLICA_NIIF, 'aplica_niif'),
            'marco_niif' => trim((string) ($previo['marco_niif'] ?? '')),
            'base_valor_niif' => trim((string) ($previo['base_valor_niif'] ?? '')),
            'base_valor' => $valor(self::FIELD_BASE_VALOR, 'base_valor'),
            'actualizado_at' => date('Y-m-d H:i:s'),
            'actualizado_por' => $uid,
            'creado_por' => $creadoPor,
            'payload' => $payload,
        ];
    }

    private function extraerPeriodoSecuencia(string $consecutivo): string
    {
        if (preg_match('/_(\d{6})(\d{3})$/', trim($consecutivo), $m) === 1) {
            return $m[1] . $m[2];
        }
        return '';
    }
}
