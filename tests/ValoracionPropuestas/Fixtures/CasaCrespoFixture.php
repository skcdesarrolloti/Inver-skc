<?php
declare(strict_types=1);

namespace App\Tests\ValoracionPropuestas\Fixtures;

use App\ValoracionPropuestas\Domain\FinancialAnalysis;
use App\ValoracionPropuestas\Domain\ModelVersionRef;
use App\ValoracionPropuestas\DTO\CashFlowCalculationConfig;
use App\ValoracionPropuestas\Seed\CasaCrespoRegressionData;
use App\ValoracionPropuestas\Service\CashFlowMasterEngine;

final class CasaCrespoFixture
{
    public static function config(string $scenarioCode): CashFlowCalculationConfig
    {
        $parameters = CasaCrespoRegressionData::parameters();

        return new CashFlowCalculationConfig(
            analysis: new FinancialAnalysis(
                userId: 1,
                analysisKey: 'CASA_CRESPO_REGRESSION',
                name: 'Casa Crespo regression fixture',
                modelVersion: new ModelVersionRef('lease_option_master_v1', '1.0.0', CashFlowMasterEngine::VERSION),
                currency: 'COP',
                horizonMonths: 180,
                activeInformationScenarioCode: 'INFO_ACTUAL',
                activeContractScenarioCode: $scenarioCode,
                catalogSnapshot: ['fixture' => 'Casa Crespo'],
                parameters: $parameters,
            ),
            informationScenarioCode: 'INFO_ACTUAL',
            contractScenarioCode: $scenarioCode,
            informationScenarios: [
                ['code' => 'INFO_ACTUAL', 'name' => 'Informacion actual'],
            ],
            contractScenarios: self::contractScenarios(),
            financing: ['active' => false],
            taxation: ['active' => false, 'basis' => 'pre_tax'],
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function contractScenarios(): array
    {
        return CasaCrespoRegressionData::contractScenarios();
    }
}
