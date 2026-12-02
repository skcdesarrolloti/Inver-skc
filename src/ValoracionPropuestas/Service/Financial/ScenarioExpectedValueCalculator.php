<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Service\Financial;

final class ScenarioExpectedValueCalculator
{
    /**
     * @param array<int,array{probability:float,value:float}> $weightedValues
     */
    public function expectedValue(array $weightedValues, float $tolerance = 0.000001): float
    {
        $probabilitySum = 0.0;
        $value = 0.0;
        foreach ($weightedValues as $row) {
            $probabilitySum += $row['probability'];
            $value += $row['probability'] * $row['value'];
        }
        if (abs($probabilitySum - 1.0) > $tolerance) {
            throw new \InvalidArgumentException('Las probabilidades mutuamente excluyentes deben sumar 1.');
        }

        return $value;
    }
}
