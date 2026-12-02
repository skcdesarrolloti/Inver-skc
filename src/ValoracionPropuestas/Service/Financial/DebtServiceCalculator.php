<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Service\Financial;

final class DebtServiceCalculator
{
    /**
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<string,mixed>>
     */
    public function apply(CalculationContext $context, array $rows): array
    {
        $financing = $context->config->financing;
        if (($financing['active'] ?? false) !== true) {
            return $rows;
        }

        $principal = CalculationContext::number($financing, 'principal', 0.0);
        $annualRate = CalculationContext::number($financing, 'annual_rate', 0.0);
        $termMonths = (int)($financing['term_months'] ?? 0);
        $startMonth = (int)($financing['start_month'] ?? 0);
        if ($principal <= 0.0 || $termMonths < 1) {
            return $rows;
        }

        $monthlyRate = CalculationContext::monthlyEquivalent($annualRate);
        $payment = $monthlyRate === 0.0
            ? $principal / $termMonths
            : $principal * ($monthlyRate * (1.0 + $monthlyRate) ** $termMonths) / ((1.0 + $monthlyRate) ** $termMonths - 1.0);

        $balance = $principal;
        if (isset($rows[$startMonth])) {
            $rows[$startMonth]['financing_disbursement'] += $principal;
        }

        for ($i = 1; $i <= $termMonths; $i++) {
            $month = $startMonth + $i;
            if (!isset($rows[$month])) {
                break;
            }
            $interest = $balance * $monthlyRate;
            $principalPayment = min($balance, $payment - $interest);
            $balance -= $principalPayment;
            $rows[$month]['debt_interest'] += $interest;
            $rows[$month]['debt_principal'] += $principalPayment;
            $rows[$month]['debt_service'] += $interest + $principalPayment;
        }

        return $rows;
    }
}
