<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Service\Financial;

use App\ValoracionPropuestas\Domain\ActivatedFactor;

final class AmountResolver
{
    public function __construct(
        private readonly BasisResolver $basisResolver,
        private readonly IndexationResolver $indexationResolver,
    ) {
    }

    /**
     * @param array<string,mixed> $row
     */
    public function amountForFactor(ActivatedFactor $factor, CalculationContext $context, array $row, int $month): float
    {
        $amount = $factor->amount;
        $method = strtolower((string)($amount->calculationMethodCode ?? 'valor_fijo'));

        if (in_array($method, ['valor_anual_prorrateado', 'annual_prorated'], true)) {
            $value = ((float)$amount->fixedAmount) / 12.0;
        } elseif (in_array($method, ['porcentaje_base', 'percentage_of_base'], true)) {
            if ($amount->baseCode === null) {
                throw new \InvalidArgumentException('El factor porcentual requiere base de calculo.');
            }
            $value = ((float)$amount->percentage) * $this->basisResolver->resolve($context, $amount->baseCode, $row);
        } else {
            $value = (float)$amount->fixedAmount;
        }

        return $this->indexationResolver->indexedValue($context, $value, $factor->indexerCode, $month);
    }
}
