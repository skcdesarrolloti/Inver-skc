<?php
declare(strict_types=1);

namespace App\Service;

use PDO;

/**
 * ValuacionCualitativaService: lógica de negocio de la pestaña
 * 4 (variables/subfactores/peritos/calificación) del valuador.
 *
 * Esta clase NO toca $_POST, $_SESSION ni emite headers.
 * Recibe datos puros por argumentos y devuelve resultados puros.
 * El Controller es responsable de la capa HTTP.
 */
final class ValuacionCualitativaService
{
    private const MINIMO_FACTORES_ACTIVOS = 4;

    /** @var array<int,array<string,mixed>> */
    private array $afectaciones;

    /** @var array<int,array<string,mixed>> */
    private array $variablesBase;

    /** @var array<string,string> */
    private array $aliasAfectaciones;

    /**
     * @param array<int,array<string,mixed>> $afectaciones Catálogo de afectaciones.
     * @param array<int,array<string,mixed>> $variablesBase Variables base del catálogo (posesión).
     * @param array<string,string> $aliasAfectaciones Mapa alias_lower => clave_canonica.
     */
    public function __construct(array $afectaciones, array $variablesBase, array $aliasAfectaciones = [])
    {
        $this->afectaciones = $afectaciones;
        $this->variablesBase = $variablesBase;
        $this->aliasAfectaciones = $aliasAfectaciones;
    }

    /**
     * Normaliza el mapa de variables por afectación y valida las reglas de negocio.
     *
     * @param array<string,mixed> $mapaRaw Salida cruda del JSON decodificado.
     * @return array{ok: bool, datos: array<string,array<int,array<string,mixed>>>, errores: array<int,string>}
     */
    public function normalizarYValidar(array $mapaRaw): array
    {
        $errores = [];
        $normalizadoFinal = [];

        foreach ($this->afectaciones as $af) {
            $clave = (string)($af['clave'] ?? '');
            if ($clave === '') {
                continue;
            }

            $rows = $this->extraerFilasParaClave($mapaRaw, $clave);
            $normalizadas = $this->normalizarFilas($rows);
            $normalizadas = $this->filtrarPorCatalogo($normalizadas, $clave);
            $activas = $this->filtrarActivas($normalizadas, $clave);

            // La regla de "minimo N activos" se valida y se informa al usuario
            // (en 7.1 y 7.2) pero NO se rechaza el guardado: el analista
            // puede necesitar guardar una configuracion con menos activos
            // para revisar la alerta y ajustar posteriormente.
            if ($this->requiereMinimo($normalizadas, count($activas))) {
                $errores[] = sprintf(
                    '%s: debe tener como minimo %d factores activos (llevas %d).',
                    (string)($af['nombre'] ?? $clave),
                    self::MINIMO_FACTORES_ACTIVOS,
                    count($activas)
                );
            }

            $normalizadoFinal[$clave] = $normalizadas;
        }

        return [
            'ok' => $errores === [],
            'datos' => $normalizadoFinal,
            'errores' => $errores,
        ];
    }

    /**
     * Cuenta cuántas variables activas hay en una afectación.
     *
     * @param array<int,array<string,mixed>> $variables
     */
    public function contarActivas(array $variables, string $clave): int
    {
        $catalog = $this->catalogCodesPara($clave);
        $activas = $this->filtrarActivas($variables, $clave);
        return count($activas);
    }

    /**
     * @param array<string,mixed> $mapaRaw
     * @return array<int,array<string,mixed>>
     */
    private function extraerFilasParaClave(array $mapaRaw, string $clave): array
    {
        $rows = $mapaRaw[$clave] ?? [];
        if (!is_array($rows)) {
            $rows = [];
        }
        foreach ($mapaRaw as $kRaw => $vRaw) {
            if ((string)$kRaw === $clave) {
                continue;
            }
            if ($this->canonicalizarClaveAfectacion((string)$kRaw) !== $clave || !is_array($vRaw)) {
                continue;
            }
            $rows = array_merge($rows, $vRaw);
        }
        return is_array($rows) ? $rows : [];
    }

    /**
     * @param array<int,mixed> $rows
     * @return array<int,array<string,mixed>>
     */
    private function normalizarFilas(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            if (!is_array($r)) {
                continue;
            }
            $out[] = [
                'codigo_variable' => strtoupper(trim((string)($r['codigo_variable'] ?? ''))),
                'variable_activa' => strtoupper(trim((string)($r['variable_activa'] ?? 'SI'))),
                'nombre' => (string)($r['nombre'] ?? ''),
                'descripcion' => (string)($r['descripcion'] ?? ''),
                'orden' => (int)($r['orden'] ?? 0),
            ];
        }
        return $out;
    }

    /**
     * @param array<int,array<string,mixed>> $normalizadas
     * @return array<int,array<string,mixed>>
     */
    private function filtrarPorCatalogo(array $normalizadas, string $clave): array
    {
        $catalogCodes = $this->catalogCodesPara($clave);
        if ($catalogCodes === []) {
            return $normalizadas;
        }
        return array_values(array_filter(
            $normalizadas,
            static fn(array $r): bool => isset($catalogCodes[strtoupper(trim((string)($r['codigo_variable'] ?? '')))])
        ));
    }

    /**
     * @param array<int,array<string,mixed>> $normalizadas
     * @return array<int,array<string,mixed>>
     */
    private function filtrarActivas(array $normalizadas, string $clave): array
    {
        $catalogCodes = $this->catalogCodesPara($clave);
        return array_values(array_filter(
            $normalizadas,
            static function (array $r) use ($catalogCodes, $clave): bool {
                if (strtoupper(trim((string)($r['variable_activa'] ?? 'SI'))) !== 'SI') {
                    return false;
                }
                if ($clave === 'posesion' && $catalogCodes !== []) {
                    $codigo = strtoupper(trim((string)($r['codigo_variable'] ?? '')));
                    return $codigo !== '' && isset($catalogCodes[$codigo]);
                }
                return true;
            }
        ));
    }

    /**
     * @return array<string,bool>
     */
    private function catalogCodesPara(string $clave): array
    {
        if ($clave !== 'posesion') {
            return [];
        }
        $codes = [];
        foreach ($this->variablesBase as $row) {
            $codigo = strtoupper(trim((string)($row['codigo_variable'] ?? '')));
            if ($codigo !== '') {
                $codes[$codigo] = true;
            }
        }
        return $codes;
    }

    /**
     * @param array<int,array<string,mixed>> $normalizadas
     */
    private function requiereMinimo(array $normalizadas, int $cantidadActivas): bool
    {
        return $normalizadas !== [] && $cantidadActivas < self::MINIMO_FACTORES_ACTIVOS;
    }

    private function canonicalizarClaveAfectacion(string $clave): string
    {
        $k = strtolower(trim($clave));
        if ($k === '') {
            return '';
        }
        $validas = [];
        foreach ($this->afectaciones as $af) {
            $validas[] = (string)($af['clave'] ?? '');
        }
        if (in_array($k, $validas, true)) {
            return $k;
        }
        return (string)($this->aliasAfectaciones[$k] ?? '');
    }
}
