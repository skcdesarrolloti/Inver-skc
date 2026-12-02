<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Service\Financial;

final class FlowScenarioCalculator
{
    public function __construct(
        private readonly CanonRouteResolver $canonRouteResolver,
        private readonly IndexationResolver $indexationResolver,
        private readonly FactorEvaluator $factorEvaluator,
        private readonly DebtServiceCalculator $debtServiceCalculator,
    ) {
    }

    /**
     * @return array{rows:array<int,array<string,mixed>>,cash_flows:array<int,float>}
     */
    public function calculate(CalculationContext $context): array
    {
        $rows = [];
        $abonoAcumulado = 0.0;
        $canonRoute = (string)($context->scenario['canon_route_code'] ?? '');
        if ($canonRoute === '') {
            throw new \InvalidArgumentException('El escenario contractual requiere ruta de canon.');
        }

        for ($month = 0; $month <= $context->horizonMonths; $month++) {
            $marketValue = $this->marketValue($context, $month);
            $canonTheoretical = $this->canonRouteResolver->amount($context, $canonRoute, $month);
            $canonEffective = $this->effectiveCanon($context, $canonTheoretical, $month);
            $abonoCanon = $this->purchaseCredit($context, $canonEffective, $month);
            $abonoAcumulado += $abonoCanon;
            $purchasePriceGross = $this->purchasePriceGross($context, $marketValue, $month);
            $terminalOrSale = $this->terminalOrSale($context, $marketValue, $purchasePriceGross, $abonoAcumulado, $month);
            $depositPremium = $this->depositAndPremium($context, $month);
            $indemnity = $month === (int)($context->scenario['event_month'] ?? 0)
                ? CalculationContext::number($context->scenario, 'indemnity', 0.0) - CalculationContext::number($context->scenario, 'event_cost', 0.0)
                : 0.0;
            $solverTrueUp = $this->contractualPayment($context, $month);

            $rows[$month] = [
                'month' => $month,
                'year' => $month === 0 ? 0 : (int)ceil($month / 12),
                'date' => $this->dateForMonth($context, $month),
                'discount_factor' => 1.0 / ((1.0 + $context->discountRateMonthly) ** $month),
                'canon_theoretical' => $canonTheoretical,
                'canon_effective' => $canonEffective,
                'canon_benchmark' => $this->canonRouteResolver->amount($context, (string)($context->parameters['benchmark_canon_route_code'] ?? 'benchmark'), $month),
                'opex_core' => $this->coreOpex($context, $month),
                'market_value' => $marketValue,
                'purchase_credit_from_rent' => $abonoCanon,
                'purchase_credit_accumulated' => $abonoAcumulado,
                'purchase_price_gross' => $purchasePriceGross,
                'sale_or_terminal_net' => $terminalOrSale,
                'additional_factors' => 0.0,
                'indemnity_event_cost' => $indemnity,
                'solver_trueup_guarantee' => $solverTrueUp,
                'deposit_premium_imputable' => $depositPremium,
                'financing_disbursement' => 0.0,
                'debt_interest' => 0.0,
                'debt_principal' => 0.0,
                'debt_service' => 0.0,
                'taxation' => 0.0,
                'factor_details' => [],
            ];
        }

        $rows = $this->factorEvaluator->apply($context, $rows);
        $rows = $this->debtServiceCalculator->apply($context, $rows);

        $cashFlows = [];
        $nominalAccumulated = 0.0;
        $discountedAccumulated = 0.0;
        foreach ($rows as $month => $row) {
            $cashFlowBeforeDebt = $this->baseInvestment($context, $month)
                + $row['canon_effective']
                + $row['opex_core']
                + $row['sale_or_terminal_net']
                + $row['additional_factors']
                + $row['indemnity_event_cost']
                + $row['solver_trueup_guarantee']
                + $row['deposit_premium_imputable']
                + $row['taxation'];
            $cashFlowTotal = $cashFlowBeforeDebt + $row['financing_disbursement'] - $row['debt_service'];
            $presentValue = $cashFlowTotal * $row['discount_factor'];
            $nominalAccumulated += $cashFlowTotal;
            $discountedAccumulated += $presentValue;

            $rows[$month]['cash_flow_before_debt'] = $cashFlowBeforeDebt;
            $rows[$month]['cash_flow_total'] = $cashFlowTotal;
            $rows[$month]['present_value'] = $presentValue;
            $rows[$month]['nominal_accumulated'] = $nominalAccumulated;
            $rows[$month]['discounted_accumulated'] = $discountedAccumulated;
            $rows[$month]['dscr'] = $row['debt_service'] > 0.0 ? $cashFlowBeforeDebt / $row['debt_service'] : null;
            $cashFlows[$month] = $cashFlowTotal;
        }

        return ['rows' => array_values($rows), 'cash_flows' => $cashFlows];
    }

    private function marketValue(CalculationContext $context, int $month): float
    {
        return CalculationContext::number($context->parameters, 'property_value', 0.0)
            * (1.0 + CalculationContext::number($context->parameters, 'property_appreciation_annual', 0.0)) ** ($month / 12.0);
    }

    private function effectiveCanon(CalculationContext $context, float $theoretical, int $month): float
    {
        $eventMonth = (int)($context->scenario['event_month'] ?? 0);
        $stop = (bool)($context->scenario['stop_rent_after_event'] ?? false);
        $relet = (bool)($context->scenario['relet_after_event'] ?? false);
        if ($month === 0 || !$stop || $month <= $eventMonth) {
            return $month === 0 ? 0.0 : $theoretical;
        }
        if (!$relet) {
            return 0.0;
        }
        $vacancy = (int)($context->scenario['vacancy_months'] ?? ($context->parameters['vacancy_months'] ?? 0));
        if ($month <= $eventMonth + $vacancy) {
            return 0.0;
        }
        $reletRent = CalculationContext::number($context->scenario, 'relet_rent_override', CalculationContext::number($context->parameters, 'relet_rent', 0.0));
        $growth = CalculationContext::number($context->parameters, 'canon_growth_annual', 0.0);
        $loss = CalculationContext::number($context->parameters, 'collection_loss_rate', 0.0);

        return $reletRent * (1.0 - $loss) * (1.0 + $growth) ** max(0, intdiv($month - ($eventMonth + $vacancy + 1), 12));
    }

    private function coreOpex(CalculationContext $context, int $month): float
    {
        if ($month === 0) {
            return 0.0;
        }
        if (($context->scenario['stop_rent_after_event'] ?? false) === true
            && ($context->scenario['relet_after_event'] ?? false) === false
            && $month > (int)($context->scenario['event_month'] ?? 0)) {
            return 0.0;
        }

        return -CalculationContext::number($context->parameters, 'owner_opex_annual', 0.0) / 12.0;
    }

    private function purchaseCredit(CalculationContext $context, float $canonEffective, int $month): float
    {
        $start = (int)($context->scenario['purchase_credit_start_month'] ?? 1);
        $end = (int)($context->scenario['purchase_credit_end_month'] ?? $context->horizonMonths);
        if ($month <= 0 || $month < $start || $month > $end) {
            return 0.0;
        }

        return $canonEffective * CalculationContext::number($context->scenario, 'purchase_credit_percent', 0.0);
    }

    private function purchasePriceGross(CalculationContext $context, float $marketValue, int $month): float
    {
        $eventMonth = (int)($context->scenario['event_month'] ?? 0);
        $method = (string)($context->scenario['purchase_price_method'] ?? 'none');
        if ($month !== $eventMonth || $method === 'none' || $method === 'Ninguno') {
            return 0.0;
        }
        $base = CalculationContext::number($context->scenario, 'purchase_price_base', 0.0);

        return match ($method) {
            'fixed', 'Fijo', 'equilibrium', 'Equilibrio', 'custom', 'Personalizado' => $base,
            'market_value', 'Valor mercado' => $marketValue,
            'indexed', 'Indexado' => $this->indexationResolver->indexedValue($context, $base, (string)($context->scenario['purchase_indexer_code'] ?? ''), $month),
            default => throw new \InvalidArgumentException('Metodo de precio de compra no configurado: ' . $method),
        };
    }

    private function terminalOrSale(CalculationContext $context, float $marketValue, float $purchasePriceGross, float $abonoAcumulado, int $month): float
    {
        if ($purchasePriceGross > 0.0) {
            $salesCost = CalculationContext::number($context->parameters, 'sales_cost_rate', 0.0);

            return $purchasePriceGross * (1.0 - $salesCost) - $abonoAcumulado;
        }
        $outcome = (string)($context->scenario['outcome'] ?? '');
        if ($month === $context->horizonMonths && in_array($outcome, ['Retiene', 'No compra', 'Licencia negada', 'Terminación anticipada', 'Incumplimiento', 'retains', 'no_purchase', 'license_denied'], true)) {
            return $marketValue + ($outcome === 'No compra' || $outcome === 'no_purchase'
                ? CalculationContext::number($context->parameters, 'residual_improvements_value', 0.0)
                : 0.0);
        }

        return 0.0;
    }

    private function depositAndPremium(CalculationContext $context, int $month): float
    {
        if (($context->scenario['is_benchmark'] ?? false) === true) {
            return 0.0;
        }

        $deposit = CalculationContext::number($context->parameters, 'deposit', 0.0);
        $premium = CalculationContext::number($context->scenario, 'premium_imputable', 0.0);
        $eventMonth = (int)($context->scenario['event_month'] ?? 0);
        $stop = (bool)($context->scenario['stop_rent_after_event'] ?? false);
        $method = (string)($context->scenario['purchase_price_method'] ?? 'none');
        if ($month === 0) {
            return $deposit + $premium;
        }
        if ($month === $eventMonth && $stop) {
            return -$deposit - ($method !== 'none' && $method !== 'Ninguno' ? $premium : 0.0);
        }
        if ($month === $context->horizonMonths && !$stop) {
            return -$deposit;
        }

        return 0.0;
    }

    private function contractualPayment(CalculationContext $context, int $month): float
    {
        foreach (($context->scenario['contractual_payments'] ?? []) as $payment) {
            if (is_array($payment) && (int)($payment['month'] ?? -1) === $month) {
                return CalculationContext::number($payment, 'amount', 0.0);
            }
        }

        return 0.0;
    }

    private function baseInvestment(CalculationContext $context, int $month): float
    {
        if ($month !== 0) {
            return 0.0;
        }
        $capex = ($context->scenario['is_benchmark'] ?? false) === true
            ? CalculationContext::number($context->parameters, 'capex_benchmark', 0.0)
            : 0.0;

        return -CalculationContext::number($context->parameters, 'property_value', 0.0) - $capex;
    }

    private function dateForMonth(CalculationContext $context, int $month): ?string
    {
        $startDate = $context->config->analysis->startDate;
        if ($startDate === null || $startDate === '') {
            return null;
        }

        return (new \DateTimeImmutable($startDate))->modify('+' . $month . ' months')->format('Y-m-d');
    }
}
