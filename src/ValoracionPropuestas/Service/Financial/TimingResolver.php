<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Service\Financial;

use App\ValoracionPropuestas\Domain\ActivatedFactor;

final class TimingResolver
{
    /**
     * @return int[]
     */
    public function monthsForFactor(ActivatedFactor $factor, CalculationContext $context): array
    {
        $timing = $factor->timing;
        $mode = $this->normalize((string)$timing->timingMode);
        $start = $timing->startMonth;
        $end = $timing->endMonth;

        if ($mode === 'fecha_real') {
            $start = $this->monthFromDate($context, $timing->startDate);
            $end = $timing->endDate !== null ? $this->monthFromDate($context, $timing->endDate) : $start;
        } elseif ($mode === 'evento_contractual') {
            $eventMonth = (int)($context->scenario['event_month'] ?? 0);
            $offset = $timing->eventOffsetMonths ?? 0;
            $start = $eventMonth + $offset;
            $end = $timing->endMonth !== null ? $timing->endMonth : $start;
        }

        if ($start === null) {
            throw new \InvalidArgumentException('No fue posible resolver mes inicial para factor ' . $factor->instanceCode);
        }
        $end ??= $start;
        $frequency = $timing->frequencyMonths ?? 1;
        $months = [];
        for ($month = $start; $month <= $end; $month += $frequency) {
            if ($month >= 0 && $month <= $context->horizonMonths) {
                $months[] = $month;
            }
        }

        return $months;
    }

    public function monthFromDate(CalculationContext $context, ?string $date): int
    {
        if ($date === null || $date === '') {
            throw new \InvalidArgumentException('Fecha real requerida para resolver temporalidad.');
        }
        $startDate = $context->config->analysis->startDate;
        if ($startDate === null || $startDate === '') {
            throw new \InvalidArgumentException('Fecha inicial del analisis requerida para temporalidad por fecha real.');
        }

        $start = new \DateTimeImmutable($startDate);
        $target = new \DateTimeImmutable($date);
        $months = ((int)$target->format('Y') - (int)$start->format('Y')) * 12
            + ((int)$target->format('n') - (int)$start->format('n'));

        return max(0, $months);
    }

    private function normalize(string $value): string
    {
        $value = strtolower(trim($value));
        $value = str_replace([' ', '-'], '_', $value);
        $value = strtr($value, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o']);

        return $value;
    }
}
