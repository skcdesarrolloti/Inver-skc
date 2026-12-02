<?php
declare(strict_types=1);

namespace App\Service;

use InvalidArgumentException;

/**
 * Calculo autoritativo del numeral 9 del avaluo de posesion.
 *
 * La clase no conoce HTTP, sesion ni base de datos. Recibe matrices y datos
 * puros para que el mismo calculo pueda verificarse con pruebas unitarias.
 */
final class PosesionAHPService
{
    public const LEVELS = [
        'muy_desfavorable',
        'desfavorable',
        'intermedio',
        'favorable',
        'muy_favorable',
    ];

    /** @var array<int,float> */
    private const RI = [
        1 => 0.0,
        2 => 0.0,
        3 => 0.58,
        4 => 0.90,
        5 => 1.12,
        6 => 1.24,
        7 => 1.32,
        8 => 1.41,
        9 => 1.45,
        10 => 1.49,
    ];

    /**
     * @param array<int,array<int,mixed>> $matrix
     * @return array{weights:array<int,float>,lambda_max:float,ci:float,ri:float,cr:float,n:int}
     */
    public function analyzeMatrix(array $matrix): array
    {
        $matrix = $this->normalizeMatrix($matrix);
        $n = count($matrix);
        $geometricRows = [];
        foreach ($matrix as $row) {
            $logSum = 0.0;
            foreach ($row as $value) {
                $logSum += log($value);
            }
            $geometricRows[] = exp($logSum / $n);
        }
        $sum = array_sum($geometricRows);
        if ($sum <= 0.0) {
            throw new InvalidArgumentException('La matriz no produce prioridades validas.');
        }
        $weights = array_map(static fn(float $v): float => $v / $sum, $geometricRows);
        $aw = [];
        foreach ($matrix as $i => $row) {
            $total = 0.0;
            foreach ($row as $j => $value) {
                $total += $value * $weights[$j];
            }
            $aw[$i] = $total;
        }
        $lambdaRows = [];
        foreach ($weights as $i => $weight) {
            $lambdaRows[] = $weight > 0.0 ? $aw[$i] / $weight : 0.0;
        }
        $lambdaMax = array_sum($lambdaRows) / $n;
        $ci = $n > 2 ? max(0.0, ($lambdaMax - $n) / ($n - 1)) : 0.0;
        $ri = self::RI[$n] ?? 1.49;
        $cr = $ri > 0.0 ? $ci / $ri : 0.0;

        return [
            'weights' => $weights,
            'lambda_max' => $lambdaMax,
            'ci' => $ci,
            'ri' => $ri,
            'cr' => $cr,
            'n' => $n,
        ];
    }

    /**
     * Agrega juicios individuales mediante media geometrica celda a celda.
     *
     * @param array<int,array<int,array<int,mixed>>> $matrices
     * @return array<int,array<int,float>>
     */
    public function aggregateMatrices(array $matrices): array
    {
        if ($matrices === []) {
            throw new InvalidArgumentException('Se requiere al menos una matriz para consolidar.');
        }
        $normalized = array_map(fn(array $m): array => $this->normalizeMatrix($m), $matrices);
        $n = count($normalized[0]);
        foreach ($normalized as $matrix) {
            if (count($matrix) !== $n) {
                throw new InvalidArgumentException('Las matrices del panel deben tener la misma dimension.');
            }
        }
        $out = [];
        $count = count($normalized);
        for ($i = 0; $i < $n; $i++) {
            $out[$i] = [];
            for ($j = 0; $j < $n; $j++) {
                $logSum = 0.0;
                foreach ($normalized as $matrix) {
                    $logSum += log($matrix[$i][$j]);
                }
                $out[$i][$j] = exp($logSum / $count);
            }
        }
        return $out;
    }

    /**
     * @param array<int,float|int|string> $weights
     * @return array<int,float>
     */
    public function aggregatePriorityVectors(array $weights): array
    {
        $clean = array_map('floatval', $weights);
        $sum = array_sum($clean);
        if ($sum <= 0.0) {
            throw new InvalidArgumentException('El vector de prioridades no tiene suma positiva.');
        }
        return array_map(static fn(float $v): float => $v / $sum, $clean);
    }

    /**
     * @param array<int,array<int,float|int|string>> $vectors
     * @return array<int,float>
     */
    public function aggregateVectorsGeometric(array $vectors): array
    {
        if ($vectors === []) {
            throw new InvalidArgumentException('No hay vectores para consolidar.');
        }
        $n = count($vectors[0]);
        $geometric = array_fill(0, $n, 0.0);
        for ($i = 0; $i < $n; $i++) {
            $logSum = 0.0;
            foreach ($vectors as $vector) {
                if (count($vector) !== $n || (float)$vector[$i] <= 0.0) {
                    throw new InvalidArgumentException('Los vectores deben ser positivos y de igual dimension.');
                }
                $logSum += log((float)$vector[$i]);
            }
            $geometric[$i] = exp($logSum / count($vectors));
        }
        return $this->aggregatePriorityVectors($geometric);
    }

    /**
     * @param array<int,float|int|string> $priorities
     * @return array<string,float>
     */
    public function idealizeLevelPriorities(array $priorities): array
    {
        if (count($priorities) !== count(self::LEVELS)) {
            throw new InvalidArgumentException('La escala absoluta debe contener cinco prioridades.');
        }
        $values = array_map('floatval', array_values($priorities));
        $max = max($values);
        if ($max <= 0.0) {
            throw new InvalidArgumentException('Las prioridades de nivel deben ser positivas.');
        }
        $out = [];
        foreach (self::LEVELS as $idx => $level) {
            $out[$level] = $values[$idx] / $max;
        }
        return $out;
    }

    public function globalWeight(float $factorNeutralWeight, float $subfactorLocalNeutralWeight): float
    {
        if ($factorNeutralWeight <= 0.0 || $subfactorLocalNeutralWeight <= 0.0
            || $factorNeutralWeight > 1.0 || $subfactorLocalNeutralWeight > 1.0) {
            throw new InvalidArgumentException('Los pesos Neutral del factor y subfactor deben estar en (0, 1].');
        }
        return $factorNeutralWeight * $subfactorLocalNeutralWeight;
    }

    /**
     * @param array<int,array<string,mixed>> $weightRows
     * @param array<string,array<string,mixed>> $ratings Map codigo_subfactor => calificacion.
     * @param array<string,float|int|string> $idealizedLevels
     * @return array{coefficient:float,affectation:float,base_value:float,possession_value:float,global_weight_sum:float,rows:array<int,array<string,mixed>>}
     */
    public function calculateResult(
        array $weightRows,
        array $ratings,
        array $idealizedLevels,
        float $baseValue
    ): array {
        if ($baseValue <= 0.0) {
            throw new InvalidArgumentException('El valor urbano digitado debe ser mayor que cero.');
        }
        if ($weightRows === []) {
            throw new InvalidArgumentException('No existen ponderaciones neutrales para calcular.');
        }
        $rows = [];
        $weightSum = 0.0;
        $coefficient = 0.0;
        foreach ($weightRows as $row) {
            $code = strtoupper(trim((string)($row['subfactor_code'] ?? '')));
            $weight = (float)($row['global_weight'] ?? 0.0);
            if ($code === '' || $weight <= 0.0) {
                throw new InvalidArgumentException('Existe un subfactor sin codigo o peso global valido.');
            }
            $rating = $ratings[$code] ?? null;
            if (!is_array($rating)) {
                throw new InvalidArgumentException('Falta calificar el subfactor ' . $code . '.');
            }
            $level = strtolower(trim((string)($rating['level'] ?? '')));
            if (!in_array($level, self::LEVELS, true) || !isset($idealizedLevels[$level])) {
                throw new InvalidArgumentException('La categoria de ' . $code . ' no es valida.');
            }
            $evidence = trim((string)($rating['evidence'] ?? ''));
            $source = trim((string)($rating['source'] ?? ''));
            $justification = trim((string)($rating['justification'] ?? ''));
            $missingSupport = [];
            if ($source === '') {
                $missingSupport[] = 'fuente';
            }
            if ($evidence === '') {
                $missingSupport[] = 'evidencia observada';
            }
            if ($justification === '') {
                $missingSupport[] = 'justificacion tecnica';
            }
            if ($missingSupport !== []) {
                throw new InvalidArgumentException('Falta ' . implode(', ', $missingSupport) . ' del subfactor ' . $code . '.');
            }
            $levelPriority = (float)$idealizedLevels[$level];
            $contribution = $weight * $levelPriority;
            $weightSum += $weight;
            $coefficient += $contribution;
            $rows[] = array_merge($row, [
                'level' => $level,
                'level_priority' => $levelPriority,
                'evidence' => $evidence,
                'source' => $source,
                'justification' => $justification,
                'contribution' => $contribution,
            ]);
        }
        if (abs($weightSum - 1.0) > 0.001) {
            throw new InvalidArgumentException('Los pesos globales neutrales deben sumar 1,0000.');
        }
        $coefficient = max(0.0, min(1.0, $coefficient));
        $affectation = 1.0 - $coefficient;

        return [
            'coefficient' => $coefficient,
            'affectation' => $affectation,
            'base_value' => $baseValue,
            'possession_value' => $baseValue * $coefficient,
            'global_weight_sum' => $weightSum,
            'rows' => $rows,
        ];
    }

    /**
     * Convierte la ponderacion AHP Neutral y la valoracion probatoria por
     * subfactor en un unico coeficiente monetario. La incidencia del panel se
     * conserva como control de consenso; el porcentaje monetario se obtiene
     * unicamente con el grado favorable D sustentado por subfactor.
     *
     * En subfactores directos y mixtos, el grado digitado por el perito ya se
     * lee como D favorable. En subfactores inversos, el perito digita el riesgo
     * u oposicion observada y el sistema usa su complemento: D = 1 - riesgo.
     *
     * @param array<int,array<string,mixed>> $weightRows
     * @param array<string,array<string,mixed>> $ratings
     * @param array<int,string> $consultantIds
     * @return array{coefficient:float,affectation:float,complement:float,base_value:float,possession_value:float,remaining_value:float,global_weight_sum:float,rows:array<int,array<string,mixed>>}
     */
    public function calculateIncidenceResult(
        array $weightRows,
        array $ratings,
        array $consultantIds,
        float $baseValue
    ): array {
        if ($baseValue <= 0.0) {
            throw new InvalidArgumentException('El valor urbano digitado debe ser mayor que cero.');
        }
        if ($weightRows === []) {
            throw new InvalidArgumentException('No existen ponderaciones neutrales para calcular.');
        }
        $consultantIds = array_values(array_unique(array_filter(array_map('trim', $consultantIds))));
        if ($consultantIds === []) {
            throw new InvalidArgumentException('No hay consultores activos para consolidar la incidencia.');
        }

        $rows = [];
        $weightSum = 0.0;
        $coefficient = 0.0;
        foreach ($weightRows as $row) {
            $code = strtoupper(trim((string)($row['subfactor_code'] ?? '')));
            $weight = (float)($row['global_weight'] ?? 0.0);
            if ($code === '' || $weight <= 0.0) {
                throw new InvalidArgumentException('Existe un subfactor sin codigo o peso global valido.');
            }
            $rating = $ratings[$code] ?? null;
            if (!is_array($rating)) {
                throw new InvalidArgumentException('Falta valorar el subfactor ' . $code . '.');
            }
            $incidences = is_array($rating['consultant_incidence'] ?? null)
                ? $rating['consultant_incidence']
                : [];
            $cleanIncidences = [];
            foreach ($consultantIds as $consultantId) {
                if (!array_key_exists($consultantId, $incidences) || $incidences[$consultantId] === '' || $incidences[$consultantId] === null || !is_numeric($incidences[$consultantId])) {
                    throw new InvalidArgumentException('Falta la incidencia individual de un consultor para ' . $code . '.');
                }
                $value = (float)$incidences[$consultantId];
                if (!is_finite($value) || $value < 0.0 || $value > 1.0) {
                    throw new InvalidArgumentException('La incidencia consultada de ' . $code . ' debe estar entre 0 % y 100 %.');
                }
                $cleanIncidences[$consultantId] = $value;
            }
            $consultedIncidence = array_sum($cleanIncidences) / count($cleanIncidences);
            $sortedIncidences = array_values($cleanIncidences);
            sort($sortedIncidences, SORT_NUMERIC);
            $middle = intdiv(count($sortedIncidences), 2);
            $medianIncidence = count($sortedIncidences) % 2 === 1
                ? (float)$sortedIncidences[$middle]
                : ((float)$sortedIncidences[$middle - 1] + (float)$sortedIncidences[$middle]) / 2.0;
            $variance = 0.0;
            foreach ($sortedIncidences as $incidenceValue) {
                $variance += ((float)$incidenceValue - $consultedIncidence) ** 2;
            }
            $standardDeviation = sqrt($variance / count($sortedIncidences));
            $incidenceRange = (float)$sortedIncidences[count($sortedIncidences) - 1] - (float)$sortedIncidences[0];
            if ($incidenceRange <= 0.15) {
                $consensusLevel = 'green';
                $consensusReading = 'Consenso alto';
            } elseif ($incidenceRange <= 0.30) {
                $consensusLevel = 'yellow';
                $consensusReading = 'Consenso moderado: revisar criterios';
            } else {
                $consensusLevel = 'red';
                $consensusReading = 'Dispersion alta: revisar y explicar diferencias';
            }
            $divergenceJustification = trim((string)($rating['divergence_justification'] ?? ''));
            if ($consensusLevel === 'red' && $divergenceJustification === '') {
                throw new InvalidArgumentException(
                    'El semaforo estadistico de ' . $code . ' esta en rojo. Debe justificar tecnicamente la divergencia antes de guardar o cerrar.'
                );
            }
            if (!array_key_exists('observed_degree', $rating) || $rating['observed_degree'] === '' || $rating['observed_degree'] === null || !is_numeric($rating['observed_degree'])) {
                throw new InvalidArgumentException('Falta el grado observado por el perito para ' . $code . '.');
            }
            $enteredObservedDegree = (float)$rating['observed_degree'];
            if (!is_finite($enteredObservedDegree) || $enteredObservedDegree < 0.0 || $enteredObservedDegree > 1.0) {
                throw new InvalidArgumentException('El grado observado de ' . $code . ' debe estar entre 0 % y 100 %.');
            }
            $nature = $this->normalizeNature((string)($row['nature'] ?? $row['naturaleza_subfactor'] ?? 'Directa'));
            $favorableDegree = $this->favorableDegreeFromNature($enteredObservedDegree, $nature);
            $evidence = trim((string)($rating['evidence'] ?? ''));
            $source = trim((string)($rating['source'] ?? ''));
            $justification = trim((string)($rating['justification'] ?? ''));
            $missingSupport = [];
            if ($source === '') {
                $missingSupport[] = 'fuente';
            }
            if ($evidence === '') {
                $missingSupport[] = 'evidencia observada';
            }
            if ($justification === '') {
                $missingSupport[] = 'justificacion tecnica';
            }
            if ($missingSupport !== []) {
                throw new InvalidArgumentException('Falta ' . implode(', ', $missingSupport) . ' del subfactor ' . $code . '.');
            }

            $contribution = $weight * $favorableDegree;
            $weightSum += $weight;
            $coefficient += $contribution;
            $rows[] = array_merge($row, [
                'nature' => $nature,
                'consultant_incidence' => $cleanIncidences,
                'consulted_incidence' => $consultedIncidence,
                'consensus' => [
                    'count' => count($cleanIncidences),
                    'mean' => $consultedIncidence,
                    'median' => $medianIncidence,
                    'standard_deviation' => $standardDeviation,
                    'range' => $incidenceRange,
                    'color' => $consensusLevel,
                    'reading' => $consensusReading,
                    'requires_justification' => $consensusLevel === 'red',
                ],
                'divergence_justification' => $divergenceJustification,
                'observed_degree' => $favorableDegree,
                'entered_observed_degree' => $enteredObservedDegree,
                'favorable_degree' => $favorableDegree,
                'degree_conversion' => [
                    'nature' => $nature,
                    'entered_observed_degree' => $enteredObservedDegree,
                    'favorable_degree' => $favorableDegree,
                    'formula' => $nature === 'Inversa'
                        ? 'D favorable = 1 - riesgo/oposicion observada'
                        : 'D favorable = grado observado sustentado',
                ],
                'recovered_intensity_applied' => false,
                'evidence' => $evidence,
                'source' => $source,
                'justification' => $justification,
                'contribution' => $contribution,
            ]);
        }
        if (abs($weightSum - 1.0) > 0.001) {
            throw new InvalidArgumentException('Los pesos globales neutrales deben sumar 1,0000.');
        }
        $coefficient = max(0.0, min(1.0, $coefficient));
        $complement = 1.0 - $coefficient;

        return [
            'method' => 'subfactor_favorable_degree_by_nature_v3',
            'coefficient' => $coefficient,
            'affectation' => $coefficient,
            'complement' => $complement,
            'base_value' => $baseValue,
            'possession_value' => $baseValue * $coefficient,
            'remaining_value' => $baseValue * $complement,
            'global_weight_sum' => $weightSum,
            'rows' => $rows,
        ];
    }

    private function normalizeNature(string $nature): string
    {
        $normalized = strtolower(trim($nature));
        if (str_contains($normalized, 'invers')) {
            return 'Inversa';
        }
        if (str_contains($normalized, 'mixt')) {
            return 'Mixta';
        }
        return 'Directa';
    }

    private function favorableDegreeFromNature(float $enteredObservedDegree, string $nature): float
    {
        if ($nature === 'Inversa') {
            return max(0.0, min(1.0, 1.0 - $enteredObservedDegree));
        }
        return $enteredObservedDegree;
    }

    public function consistencyThreshold(int $n): float
    {
        if ($n <= 2) {
            return 0.0;
        }
        if ($n === 3) {
            return 0.05;
        }
        if ($n === 4) {
            return 0.09;
        }
        return 0.10;
    }

    /**
     * @param array<int,array<int,mixed>> $matrix
     * @return array<int,array<int,float>>
     */
    private function normalizeMatrix(array $matrix): array
    {
        $n = count($matrix);
        if ($n < 1 || $n > 10) {
            throw new InvalidArgumentException('La matriz AHP tiene una dimension no permitida.');
        }
        $out = [];
        for ($i = 0; $i < $n; $i++) {
            if (!isset($matrix[$i]) || !is_array($matrix[$i]) || count($matrix[$i]) !== $n) {
                throw new InvalidArgumentException('La matriz AHP debe ser cuadrada.');
            }
            $out[$i] = [];
            for ($j = 0; $j < $n; $j++) {
                $value = (float)$matrix[$i][$j];
                if (!is_finite($value) || $value <= 0.0) {
                    throw new InvalidArgumentException('Todos los juicios AHP deben ser positivos.');
                }
                if ($value < (1.0 / 9.0) - 0.000001 || $value > 9.0 + 0.000001) {
                    throw new InvalidArgumentException('Los juicios AHP deben permanecer entre 1/9 y 9.');
                }
                if ($i === $j && abs($value - 1.0) > 0.000001) {
                    throw new InvalidArgumentException('La diagonal de una matriz AHP debe ser uno.');
                }
                $out[$i][$j] = $value;
            }
        }
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                if (abs(($out[$i][$j] * $out[$j][$i]) - 1.0) > 0.001) {
                    throw new InvalidArgumentException('La matriz AHP no cumple reciprocidad.');
                }
            }
        }
        return $out;
    }
}
