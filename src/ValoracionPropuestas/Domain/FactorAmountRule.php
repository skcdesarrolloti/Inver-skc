<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Domain;

final class FactorAmountRule
{
    public readonly ?string $fixedAmount;
    public readonly ?string $percentage;

    public function __construct(
        int|float|string|null $fixedAmount,
        int|float|string|null $percentage,
        public readonly ?string $baseCode,
        public readonly ?string $calculationMethodCode,
    ) {
        if ($fixedAmount === null && $percentage === null) {
            throw new \InvalidArgumentException('Un factor debe definir monto fijo o porcentaje.');
        }
        $this->fixedAmount = $this->normalizeDecimal($fixedAmount, 'fixedAmount');
        $this->percentage = $this->normalizeDecimal($percentage, 'percentage');
    }

    /**
     * @return array<string,string|null>
     */
    public function toArray(): array
    {
        return [
            'fixed_amount' => $this->fixedAmount,
            'percentage' => $this->percentage,
            'base_code' => $this->baseCode,
            'calculation_method_code' => $this->calculationMethodCode,
        ];
    }

    private function normalizeDecimal(int|float|string|null $value, string $field): ?string
    {
        if ($value === null) {
            return null;
        }
        if (!is_numeric($value)) {
            throw new \InvalidArgumentException('Valor decimal invalido para ' . $field . '.');
        }

        return (string)$value;
    }
}
