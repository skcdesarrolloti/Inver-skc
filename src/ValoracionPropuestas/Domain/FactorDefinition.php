<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Domain;

final class FactorDefinition
{
    /**
     * @param array<string,mixed> $metadata
     */
    public function __construct(
        public readonly string $code,
        public readonly string $name,
        public readonly string $flowRoute,
        public readonly int $defaultSign,
        public readonly ?string $groupCode = null,
        public readonly ?string $defaultCalculationMethodCode = null,
        public readonly ?string $defaultBaseCode = null,
        public readonly ?string $defaultTimingMode = null,
        public readonly ?string $defaultIndexerCode = null,
        public readonly bool $isDebtService = false,
        public readonly bool $isTax = false,
        public readonly ?string $academyCode = null,
        public readonly array $metadata = [],
    ) {
        foreach (['code' => $code, 'name' => $name, 'flowRoute' => $flowRoute] as $field => $value) {
            if (trim($value) === '') {
                throw new \InvalidArgumentException('FactorDefinition requiere ' . $field . '.');
            }
        }
        if (!in_array($defaultSign, [-1, 1], true)) {
            throw new \InvalidArgumentException('El signo de factor debe ser 1 o -1.');
        }
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'flow_route' => $this->flowRoute,
            'default_sign' => $this->defaultSign,
            'group_code' => $this->groupCode,
            'default_calculation_method_code' => $this->defaultCalculationMethodCode,
            'default_base_code' => $this->defaultBaseCode,
            'default_timing_mode' => $this->defaultTimingMode,
            'default_indexer_code' => $this->defaultIndexerCode,
            'is_debt_service' => $this->isDebtService,
            'is_tax' => $this->isTax,
            'academy_code' => $this->academyCode,
            'metadata' => $this->metadata,
        ];
    }
}
