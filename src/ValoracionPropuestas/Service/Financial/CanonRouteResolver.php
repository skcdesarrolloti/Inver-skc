<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Service\Financial;

final class CanonRouteResolver
{
    public function amount(CalculationContext $context, string $routeCode, int $month): float
    {
        if ($month === 0) {
            return 0.0;
        }

        $routes = $context->parameters['canon_routes'] ?? [];
        if (!is_array($routes) || !isset($routes[$routeCode]) || !is_array($routes[$routeCode])) {
            throw new \InvalidArgumentException('Ruta de canon no configurada: ' . $routeCode);
        }

        $route = $routes[$routeCode];
        $base = 0.0;
        if (isset($route['base_route'])) {
            $base = $this->amount($context, (string)$route['base_route'], $month);
        }

        foreach (($route['segments'] ?? []) as $segment) {
            if (!is_array($segment)) {
                continue;
            }
            $from = (int)($segment['from_month'] ?? 1);
            $to = (int)($segment['to_month'] ?? $context->horizonMonths);
            if ($month < $from || $month > $to) {
                continue;
            }
            $amount = CalculationContext::number($segment, 'amount', 0.0);
            $rate = $this->growthRate($context, $segment);
            $origin = (int)($segment['growth_origin_month'] ?? $from);
            $base += $amount * (1.0 + $rate) ** max(0, intdiv($month - $origin, 12));
        }

        foreach (($route['adjustments'] ?? []) as $adjustment) {
            if (!is_array($adjustment)) {
                continue;
            }
            $from = (int)($adjustment['from_month'] ?? 1);
            $to = (int)($adjustment['to_month'] ?? $context->horizonMonths);
            if ($month < $from || $month > $to) {
                continue;
            }
            $amount = CalculationContext::number($adjustment, 'amount', 0.0);
            $rate = $this->growthRate($context, $adjustment);
            $origin = (int)($adjustment['growth_origin_month'] ?? $from);
            $base += $amount * (1.0 + $rate) ** max(0, intdiv($month - $origin, 12));
        }

        $loss = CalculationContext::number($context->parameters, 'collection_loss_rate', 0.0);

        return $base * (1.0 - $loss);
    }

    /**
     * @param array<string,mixed> $source
     */
    private function growthRate(CalculationContext $context, array $source): float
    {
        if (isset($source['growth_rate'])) {
            return CalculationContext::number($source, 'growth_rate', 0.0);
        }

        $code = (string)($source['growth_rate_code'] ?? 'canon_growth_annual');

        return CalculationContext::number($context->parameters, $code, 0.0);
    }
}
