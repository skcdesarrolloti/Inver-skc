<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\DTO;

use App\ValoracionPropuestas\Support\CanonicalJson;

final class CashFlowResultSnapshot
{
    /**
     * @param array<int,array<string,mixed>> $monthlyFlow
     * @param array<string,mixed> $metrics
     * @param array<string,mixed> $integrity
     * @param array<string,mixed> $effectiveParameters
     * @param array<int,array<string,mixed>> $effectiveFactors
     */
    public function __construct(
        public readonly string $calculationKey,
        public readonly string $engineVersion,
        public readonly string $modelVersionCode,
        public readonly string $informationScenarioCode,
        public readonly string $contractScenarioCode,
        public readonly string $calculatedAt,
        public readonly array $monthlyFlow,
        public readonly array $metrics,
        public readonly array $integrity = [],
        public readonly array $effectiveParameters = [],
        public readonly array $effectiveFactors = [],
    ) {
        foreach ([
            'calculationKey' => $calculationKey,
            'engineVersion' => $engineVersion,
            'modelVersionCode' => $modelVersionCode,
            'informationScenarioCode' => $informationScenarioCode,
            'contractScenarioCode' => $contractScenarioCode,
            'calculatedAt' => $calculatedAt,
        ] as $field => $value) {
            if (trim($value) === '') {
                throw new \InvalidArgumentException('CashFlowResultSnapshot requiere ' . $field . '.');
            }
        }
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'calculation_key' => $this->calculationKey,
            'engine_version' => $this->engineVersion,
            'model_version_code' => $this->modelVersionCode,
            'information_scenario_code' => $this->informationScenarioCode,
            'contract_scenario_code' => $this->contractScenarioCode,
            'calculated_at' => $this->calculatedAt,
            'monthly_flow' => $this->monthlyFlow,
            'metrics' => $this->metrics,
            'integrity' => $this->integrity,
            'effective_parameters' => $this->effectiveParameters,
            'effective_factors' => $this->effectiveFactors,
        ];
    }

    public function checksum(array $inputSnapshot): string
    {
        return CanonicalJson::hash($this->checksumPayload($inputSnapshot));
    }

    /**
     * El checksum protege el contenido economico reproducible. Se excluyen
     * campos tecnicos de ejecucion que pueden variar sin cambiar el calculo.
     *
     * @param array<string,mixed> $inputSnapshot
     * @return array<string,mixed>
     */
    public function checksumPayload(array $inputSnapshot): array
    {
        $input = $this->withoutTechnicalFields($inputSnapshot);
        foreach (['calculation_key', 'calculated_at', 'preview'] as $technicalKey) {
            unset($input['overrides'][$technicalKey]);
        }
        if (($input['overrides'] ?? []) === []) {
            unset($input['overrides']);
        }

        $result = $this->withoutTechnicalFields($this->toArray());
        unset($result['calculation_key'], $result['calculated_at']);

        return [
            'checksum_schema' => 'cash_flow_economic_payload_v1',
            'input' => $input,
            'result' => $result,
        ];
    }

    private function withoutTechnicalFields(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        if (array_is_list($value)) {
            return array_map([$this, 'withoutTechnicalFields'], $value);
        }

        $technicalKeys = [
            'id' => true,
            'creado_at' => true,
            'actualizado_at' => true,
            'created_at' => true,
            'updated_at' => true,
            'calculado_at' => true,
            'calculated_at' => true,
        ];
        $clean = [];
        foreach ($value as $key => $item) {
            $keyString = (string)$key;
            if (isset($technicalKeys[$keyString]) || str_ends_with($keyString, '_id')) {
                continue;
            }
            $clean[$keyString] = $this->withoutTechnicalFields($item);
        }

        return $clean;
    }
}
