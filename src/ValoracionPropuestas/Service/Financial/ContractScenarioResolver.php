<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Service\Financial;

use App\ValoracionPropuestas\DTO\CashFlowCalculationConfig;

final class ContractScenarioResolver
{
    /**
     * @return array<string,mixed>
     */
    public function active(CashFlowCalculationConfig $config): array
    {
        return $this->byCode($config, $config->contractScenarioCode);
    }

    /**
     * @return array<string,mixed>
     */
    public function benchmark(CashFlowCalculationConfig $config): array
    {
        $code = (string)($config->analysis->parameters['benchmark_contract_scenario_code'] ?? '');
        if ($code !== '') {
            return $this->byCode($config, $code);
        }
        foreach ($config->contractScenarios as $scenario) {
            if (($scenario['is_benchmark'] ?? false) === true) {
                return $scenario;
            }
        }

        throw new \InvalidArgumentException('No existe escenario benchmark configurado.');
    }

    /**
     * @return array<string,mixed>
     */
    public function byCode(CashFlowCalculationConfig $config, string $code): array
    {
        foreach ($config->contractScenarios as $scenario) {
            if ((string)($scenario['code'] ?? '') === $code) {
                return $scenario;
            }
        }

        throw new \InvalidArgumentException('Escenario contractual no encontrado: ' . $code);
    }
}
