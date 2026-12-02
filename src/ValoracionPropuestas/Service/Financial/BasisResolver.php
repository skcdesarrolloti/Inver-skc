<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Service\Financial;

final class BasisResolver
{
    /**
     * @param array<string,mixed> $row
     */
    public function resolve(CalculationContext $context, string $baseCode, array $row): float
    {
        return match ($baseCode) {
            'canon_benchmark' => (float)($row['canon_benchmark'] ?? 0.0),
            'canon_contractual' => (float)($row['canon_theoretical'] ?? 0.0),
            'canon_effective' => (float)($row['canon_effective'] ?? 0.0),
            'purchase_price', 'precio_opcion' => (float)($row['purchase_price_gross'] ?? 0.0) > 0.0
                ? (float)$row['purchase_price_gross']
                : CalculationContext::number($context->scenario, 'purchase_price_base', 0.0),
            'property_value', 'valor_comercial' => (float)($row['market_value'] ?? 0.0),
            'capex' => CalculationContext::number($context->parameters, 'capex_benchmark', 0.0),
            'relet_rent', 'canon_rearriendo' => CalculationContext::number($context->scenario, 'relet_rent_override', CalculationContext::number($context->parameters, 'relet_rent', 0.0)),
            default => $this->resolveConfiguredBase($context, $baseCode),
        };
    }

    private function resolveConfiguredBase(CalculationContext $context, string $baseCode): float
    {
        $bases = $context->parameters['calculation_bases'] ?? [];
        if (is_array($bases) && array_key_exists($baseCode, $bases) && is_numeric($bases[$baseCode])) {
            return (float)$bases[$baseCode];
        }
        if (array_key_exists($baseCode, $context->parameters) && is_numeric($context->parameters[$baseCode])) {
            return (float)$context->parameters[$baseCode];
        }

        throw new \InvalidArgumentException('Base de calculo no configurada: ' . $baseCode);
    }
}
