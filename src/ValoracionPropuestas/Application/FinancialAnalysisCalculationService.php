<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Application;

use App\ValoracionPropuestas\DTO\CashFlowCalculationConfig;
use App\ValoracionPropuestas\DTO\CashFlowResultSnapshot;
use App\ValoracionPropuestas\Repository\AnalysisRepository;
use App\ValoracionPropuestas\Service\CashFlowMasterEngineInterface;
use PDOException;

final class FinancialAnalysisCalculationService
{
    public function __construct(
        private readonly AnalysisRepository $analyses,
        private readonly FinancialAnalysisAssembler $assembler,
        private readonly IntegrityService $integrity,
        private readonly CashFlowMasterEngineInterface $engine,
    ) {
    }

    public function preview(int $analysisId, ?string $informationScenarioCode = null, ?string $contractScenarioCode = null): CashFlowResultSnapshot
    {
        $config = $this->assembler->assemble($analysisId, $informationScenarioCode, $contractScenarioCode);
        $integrity = $this->integrity->evaluate($config);

        return $this->engine->calculate($config->withOverrides([
            'preview' => true,
            'integrity' => $integrity,
        ]));
    }

    public function calculateAndSave(
        int $analysisId,
        ?string $informationScenarioCode = null,
        ?string $contractScenarioCode = null,
        ?string $calculationKey = null
    ): int {
        $attempts = 0;
        do {
            $attempts++;
            $key = $calculationKey ?? $this->analyses->nextCalculationKey($analysisId);
            try {
                return $this->calculateAndSaveOnce($analysisId, $informationScenarioCode, $contractScenarioCode, $key);
            } catch (PDOException $error) {
                if ($calculationKey !== null || $attempts >= 2 || !$this->isDuplicateCalculationKey($error)) {
                    throw $error;
                }
            }
        } while ($attempts < 2);

        throw new \RuntimeException('No fue posible guardar el calculo con una clave unica.');
    }

    private function calculateAndSaveOnce(
        int $analysisId,
        ?string $informationScenarioCode,
        ?string $contractScenarioCode,
        string $calculationKey
    ): int {
        $config = $this->assembler->assemble($analysisId, $informationScenarioCode, $contractScenarioCode);
        $integrity = $this->integrity->evaluate($config);
        if ($integrity['blocking_errors'] > 0) {
            throw new \RuntimeException('No se guarda calculo oficial con errores bloqueantes de integridad.');
        }

        $snapshot = $this->engine->calculate($config->withOverrides([
            'calculation_key' => $calculationKey,
            'calculated_at' => date('Y-m-d H:i:s'),
            'integrity' => $integrity,
        ]));

        return $this->analyses->saveCalculationSnapshot($analysisId, $config, $snapshot);
    }

    private function isDuplicateCalculationKey(PDOException $error): bool
    {
        return str_contains($error->getMessage(), 'uq_vp_calculo_snapshots_key')
            || str_contains($error->getMessage(), 'Duplicate entry');
    }
}
