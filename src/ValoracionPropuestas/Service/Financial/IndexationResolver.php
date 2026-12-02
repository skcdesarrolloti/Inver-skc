<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Service\Financial;

final class IndexationResolver
{
    public function indexedValue(CalculationContext $context, float $base, ?string $indexerCode, int $month): float
    {
        if ($indexerCode === null || $indexerCode === '' || strcasecmp($indexerCode, 'none') === 0 || strcasecmp($indexerCode, 'Ninguno') === 0) {
            return $base;
        }

        $indexers = $context->parameters['indexers'] ?? [];
        if (!is_array($indexers) || !isset($indexers[$indexerCode]) || !is_array($indexers[$indexerCode])) {
            throw new \InvalidArgumentException('Indexador no configurado: ' . $indexerCode);
        }

        $rate = CalculationContext::number($indexers[$indexerCode], 'annual_rate', 0.0);

        return $base * (1.0 + $rate) ** ($month / 12.0);
    }
}
