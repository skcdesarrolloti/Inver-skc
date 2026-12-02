<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Service\Financial;

use App\ValoracionPropuestas\DTO\CashFlowCalculationConfig;

final class CalculationContext
{
    /**
     * @param array<string,mixed> $parameters
     * @param array<string,mixed> $scenario
     */
    public function __construct(
        public readonly CashFlowCalculationConfig $config,
        public readonly array $parameters,
        public readonly array $scenario,
        public readonly int $horizonMonths,
        public readonly float $discountRateMonthly,
        public readonly float $mirrFinanceRateMonthly,
        public readonly float $mirrReinvestmentRateMonthly,
    ) {
    }

    public static function fromConfig(CashFlowCalculationConfig $config, array $scenario): self
    {
        $parameters = $config->analysis->parameters;
        $horizon = (int)($config->analysis->horizonMonths ?? ($parameters['horizon_months'] ?? 0));
        if ($horizon < 1) {
            throw new \InvalidArgumentException('El horizonte de calculo debe ser positivo.');
        }

        $annualDiscount = self::number($parameters, 'discount_rate_annual', 0.0);
        $annualFinance = self::number($parameters, 'mirr_finance_rate_annual', $annualDiscount);
        $annualReinvestment = self::number($parameters, 'mirr_reinvestment_rate_annual', $annualDiscount);

        return new self(
            $config,
            $parameters,
            $scenario,
            $horizon,
            self::monthlyEquivalent($annualDiscount),
            self::monthlyEquivalent($annualFinance),
            self::monthlyEquivalent($annualReinvestment),
        );
    }

    /**
     * @param array<string,mixed> $source
     */
    public static function number(array $source, string $key, float $default = 0.0): float
    {
        if (!array_key_exists($key, $source) || $source[$key] === null || $source[$key] === '') {
            return $default;
        }
        if (!is_numeric($source[$key])) {
            throw new \InvalidArgumentException('Parametro numerico invalido: ' . $key);
        }

        return (float)$source[$key];
    }

    public static function monthlyEquivalent(float $annualEffectiveRate): float
    {
        return (1.0 + $annualEffectiveRate) ** (1.0 / 12.0) - 1.0;
    }
}
