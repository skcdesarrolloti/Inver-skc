<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Service;

use App\ValoracionPropuestas\DTO\CashFlowCalculationConfig;
use App\ValoracionPropuestas\DTO\CashFlowResultSnapshot;

interface CashFlowMasterEngineInterface
{
    public function engineVersion(): string;

    public function calculate(CashFlowCalculationConfig $config): CashFlowResultSnapshot;
}
