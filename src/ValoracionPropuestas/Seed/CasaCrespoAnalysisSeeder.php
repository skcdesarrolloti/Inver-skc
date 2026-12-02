<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Seed;

use App\ValoracionPropuestas\Domain\ActivatedFactor;
use App\ValoracionPropuestas\Domain\FactorAmountRule;
use App\ValoracionPropuestas\Domain\FactorTimingRule;
use App\ValoracionPropuestas\Domain\FinancialAnalysis;
use App\ValoracionPropuestas\Domain\ModelVersionRef;
use App\ValoracionPropuestas\Repository\AnalysisRepository;
use App\ValoracionPropuestas\Repository\CatalogRepository;
use App\ValoracionPropuestas\Service\CashFlowMasterEngine;

final class CasaCrespoAnalysisSeeder
{
    public function __construct(
        private readonly AnalysisRepository $analyses,
        private readonly CatalogRepository $catalog,
    ) {
    }

    public function run(string $activeScenario = 'S02'): int
    {
        $model = $this->catalog->findModelVersion(LeaseOptionMasterV1Seeder::MODEL_CODE);
        if ($model === null) {
            throw new \RuntimeException('Ejecute primero LeaseOptionMasterV1Seeder.');
        }

        $analysis = new FinancialAnalysis(
            userId: 1,
            analysisKey: CasaCrespoRegressionData::ANALYSIS_KEY,
            name: 'Casa Crespo regression fixture',
            modelVersion: new ModelVersionRef($model->code, $model->semanticVersion, $model->engineVersion, $model->status),
            currency: 'COP',
            startDate: '2026-01-01',
            valuationDate: '2026-01-01',
            horizonMonths: 180,
            activeInformationScenarioCode: CasaCrespoRegressionData::INFORMATION_SCENARIO,
            activeContractScenarioCode: $activeScenario,
            catalogSnapshot: $this->catalog->snapshotForModelVersion($model->code),
            parameters: CasaCrespoRegressionData::parameters(),
        );

        $analysisId = $this->analyses->upsertAnalysis($analysis);
        $sourceId = $this->analyses->upsertSource($analysisId, [
            'codigo' => 'EXCEL_CASA_CRESPO_V1',
            'tipo' => 'excel_especificacion',
            'titulo' => 'Modelo Financiero Casa Crespo maestro robusto final',
            'fecha_referencia' => '2026-08-25',
            'notas' => 'Fuente de regresion funcional; no dependencia runtime.',
            'metadata' => ['version' => 'v1', 'checksum_documental' => null],
        ]);

        $this->analyses->upsertInformationScenario($analysisId, [
            'code' => CasaCrespoRegressionData::INFORMATION_SCENARIO,
            'name' => 'Informacion actual',
            'order' => 1,
            'metadata' => ['source' => 'EXCEL_CASA_CRESPO_V1'],
        ]);
        $this->analyses->upsertParameter($analysisId, [
            'namespace' => 'engine',
            'codigo' => 'engine_config',
            'tipo_valor' => 'json',
            'value' => CasaCrespoRegressionData::parameters(),
            'metadata' => ['source' => 'fixture_regression'],
        ], $sourceId);
        foreach (CasaCrespoRegressionData::contractScenarios() as $scenario) {
            $this->analyses->upsertContractScenario($analysisId, $scenario);
        }
        $this->analyses->upsertFinancing($analysisId, ['codigo' => 'principal', 'active' => false]);
        $this->analyses->upsertTaxation($analysisId, ['codigo' => 'principal', 'active' => false, 'basis' => 'pre_tax']);

        $this->analyses->upsertActivatedFactor($analysisId, new ActivatedFactor(
            definitionCode: 'F045',
            instanceCode: 'CASA_CRESPO_F045_FUENTE_PENDIENTE',
            name: 'Mantenimiento mayor anual pendiente de fuente',
            flowRoute: 'event',
            sign: -1,
            amount: new FactorAmountRule(0, null, null, 'valor_fijo'),
            timing: new FactorTimingRule('mes_proyecto', startMonth: 12, endMonth: 180, frequencyMonths: 12),
            informationScenarioCode: CasaCrespoRegressionData::INFORMATION_SCENARIO,
            contractScenarioCode: null,
            sourceCode: null,
            indexerCode: null,
            active: true,
            notes: 'Fixture para demostrar FUENTES PENDIENTES sin alterar regresion numerica.',
            trace: ['source_required' => true, 'group' => 'CAPEX'],
            effectiveSnapshot: ['catalog_definition_code' => 'F045', 'amount' => 0],
        ));

        return $analysisId;
    }
}
