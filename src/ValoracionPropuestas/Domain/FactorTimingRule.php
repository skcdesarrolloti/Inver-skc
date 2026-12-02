<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Domain;

final class FactorTimingRule
{
    public function __construct(
        public readonly string $timingMode,
        public readonly ?string $startDate = null,
        public readonly ?string $endDate = null,
        public readonly ?int $startMonth = null,
        public readonly ?int $endMonth = null,
        public readonly ?string $eventReferenceCode = null,
        public readonly ?int $eventOffsetMonths = null,
        public readonly ?int $frequencyMonths = null,
    ) {
        if (trim($timingMode) === '') {
            throw new \InvalidArgumentException('Un factor debe declarar modo de tiempo.');
        }
        if ($frequencyMonths !== null && $frequencyMonths < 1) {
            throw new \InvalidArgumentException('La frecuencia mensual debe ser positiva.');
        }
    }

    /**
     * @return array<string,int|string|null>
     */
    public function toArray(): array
    {
        return [
            'timing_mode' => $this->timingMode,
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'start_month' => $this->startMonth,
            'end_month' => $this->endMonth,
            'event_reference_code' => $this->eventReferenceCode,
            'event_offset_months' => $this->eventOffsetMonths,
            'frequency_months' => $this->frequencyMonths,
        ];
    }
}
