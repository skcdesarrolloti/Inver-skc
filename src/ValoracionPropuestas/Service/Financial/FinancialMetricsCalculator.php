<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Service\Financial;

final class FinancialMetricsCalculator
{
    /**
     * @param float[] $cashFlows
     * @param float[]|null $benchmarkCashFlows
     * @param array<int,array<string,mixed>> $rows
     * @return array<string,mixed>
     */
    public function metrics(
        array $cashFlows,
        float $discountRateMonthly,
        float $mirrFinanceRateMonthly,
        float $mirrReinvestmentRateMonthly,
        ?array $benchmarkCashFlows = null,
        array $rows = [],
    ): array {
        $npv = $this->npv($cashFlows, $discountRateMonthly);
        $benchmarkNpv = $benchmarkCashFlows !== null ? $this->npv($benchmarkCashFlows, $discountRateMonthly) : null;
        $monthlyIrr = $this->irr($cashFlows);
        $monthlyMirr = $this->mirr($cashFlows, $mirrFinanceRateMonthly, $mirrReinvestmentRateMonthly);

        return [
            'vpn' => ['value' => $npv, 'unit' => 'COP'],
            'vpn_benchmark' => ['value' => $benchmarkNpv, 'unit' => 'COP'],
            'delta_vpn' => ['value' => $benchmarkNpv === null ? null : $npv - $benchmarkNpv, 'unit' => 'COP'],
            'tir_mensual' => ['value' => $monthlyIrr],
            'tir_anual' => ['value' => $monthlyIrr === null ? null : (1.0 + $monthlyIrr) ** 12 - 1.0],
            'mirr_mensual' => ['value' => $monthlyMirr],
            'mirr_anual' => ['value' => $monthlyMirr === null ? null : (1.0 + $monthlyMirr) ** 12 - 1.0],
            'payback_simple' => ['value' => $this->payback($cashFlows)],
            'payback_descontado' => ['value' => $this->discountedPayback($cashFlows, $discountRateMonthly)],
            'indice_rentabilidad' => ['value' => $this->profitabilityIndex($cashFlows, $discountRateMonthly)],
            'dscr_minimo' => ['value' => $this->minimumDscr($rows)],
        ];
    }

    /** @param float[] $cashFlows */
    public function npv(array $cashFlows, float $rate): float
    {
        $total = 0.0;
        foreach ($cashFlows as $period => $cashFlow) {
            $total += $cashFlow / ((1.0 + $rate) ** $period);
        }

        return $total;
    }

    /** @param float[] $cashFlows */
    public function irr(array $cashFlows): ?float
    {
        $hasPositive = false;
        $hasNegative = false;
        foreach ($cashFlows as $cashFlow) {
            $hasPositive = $hasPositive || $cashFlow > 0.0;
            $hasNegative = $hasNegative || $cashFlow < 0.0;
        }
        if (!$hasPositive || !$hasNegative) {
            return null;
        }

        $low = -0.90;
        $high = 1.0;
        $lowValue = $this->npv($cashFlows, $low);
        $highValue = $this->npv($cashFlows, $high);
        while ($lowValue * $highValue > 0.0 && $high < 1000.0) {
            $high *= 2.0;
            $highValue = $this->npv($cashFlows, $high);
        }
        if ($lowValue * $highValue > 0.0) {
            return null;
        }

        for ($i = 0; $i < 200; $i++) {
            $mid = ($low + $high) / 2.0;
            $midValue = $this->npv($cashFlows, $mid);
            if (abs($midValue) < 0.0001) {
                return $mid;
            }
            if ($lowValue * $midValue <= 0.0) {
                $high = $mid;
                $highValue = $midValue;
            } else {
                $low = $mid;
                $lowValue = $midValue;
            }
        }

        return ($low + $high) / 2.0;
    }

    /** @param float[] $cashFlows */
    public function mirr(array $cashFlows, float $financeRate, float $reinvestmentRate): ?float
    {
        $periods = count($cashFlows) - 1;
        if ($periods < 1) {
            return null;
        }

        $presentNegative = 0.0;
        $futurePositive = 0.0;
        foreach ($cashFlows as $period => $cashFlow) {
            if ($cashFlow < 0.0) {
                $presentNegative += $cashFlow / ((1.0 + $financeRate) ** $period);
            } elseif ($cashFlow > 0.0) {
                $futurePositive += $cashFlow * ((1.0 + $reinvestmentRate) ** ($periods - $period));
            }
        }
        if ($presentNegative === 0.0 || $futurePositive <= 0.0) {
            return null;
        }

        return ($futurePositive / abs($presentNegative)) ** (1.0 / $periods) - 1.0;
    }

    /** @param float[] $cashFlows */
    public function payback(array $cashFlows): int|string
    {
        $accumulated = 0.0;
        foreach ($cashFlows as $period => $cashFlow) {
            $accumulated += $cashFlow;
            if ($accumulated >= 0.0) {
                return (int)$period;
            }
        }

        return 'NO_RECUPERA';
    }

    /** @param float[] $cashFlows */
    public function discountedPayback(array $cashFlows, float $rate): int|string
    {
        $accumulated = 0.0;
        foreach ($cashFlows as $period => $cashFlow) {
            $accumulated += $cashFlow / ((1.0 + $rate) ** $period);
            if ($accumulated >= 0.0) {
                return (int)$period;
            }
        }

        return 'NO_RECUPERA';
    }

    /** @param float[] $cashFlows */
    public function profitabilityIndex(array $cashFlows, float $rate): ?float
    {
        $positive = 0.0;
        $negative = 0.0;
        foreach ($cashFlows as $period => $cashFlow) {
            $presentValue = $cashFlow / ((1.0 + $rate) ** $period);
            if ($presentValue > 0.0) {
                $positive += $presentValue;
            } elseif ($presentValue < 0.0) {
                $negative += $presentValue;
            }
        }

        return $negative < 0.0 ? $positive / abs($negative) : null;
    }

    /**
     * @param array<int,array<string,mixed>> $rows
     */
    private function minimumDscr(array $rows): float|string
    {
        $values = [];
        foreach ($rows as $row) {
            $service = (float)($row['debt_service'] ?? 0.0);
            if ($service > 0.0) {
                $values[] = (float)($row['cash_flow_before_debt'] ?? 0.0) / $service;
            }
        }

        return $values === [] ? 'N/A' : min($values);
    }
}
