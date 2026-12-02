<?php
declare(strict_types=1);

class ProyectoCalculator
{
    public static function money(float|int|string|null $value): float
    {
        return (float)($value ?? 0);
    }

    public static function sumByCategory(array $costos, string $categoria): float
    {
        $sum = 0.0;
        foreach ($costos as $costo) {
            if (($costo['categoria'] ?? '') === $categoria) {
                $sum += self::money($costo['valor'] ?? 0);
            }
        }
        return round($sum, 2);
    }

    public static function calcularIngresosTipologias(array $tipologias): float
    {
        $total = 0.0;
        foreach ($tipologias as &$tipologia) {
            $cantidad = (int)($tipologia['cantidad'] ?? 0);
            $areaUnidad = self::money($tipologia['area_unidad'] ?? 0);
            $precioUnitario = self::money($tipologia['precio_unitario'] ?? 0);
            $precioM2 = self::money($tipologia['precio_m2'] ?? 0);

            $tipologia['area_total'] = round($cantidad * $areaUnidad, 2);

            if ($precioUnitario <= 0 && $precioM2 > 0) {
                $precioUnitario = $areaUnidad * $precioM2;
                $tipologia['precio_unitario'] = round($precioUnitario, 2);
            }

            $tipologia['ingreso_total'] = round($cantidad * $precioUnitario, 2);
            $total += $tipologia['ingreso_total'];
        }
        return round($total, 2);
    }

    public static function calcularResumenProyecto(array $proyecto, array $tipologias, array $costos): array
    {
        $ingresosTotales = self::calcularIngresosTipologias($tipologias);
        $valorTerreno = self::money($proyecto['valor_terreno'] ?? 0);
        $costoDemolicion = self::money($proyecto['costo_demolicion'] ?? 0);
        $costoAdecuacion = self::money($proyecto['costo_adecuacion_inicial'] ?? 0);
        $costoGravamenes = self::money($proyecto['costo_gravamenes'] ?? 0);
        $costoSaneamiento = self::money($proyecto['costo_saneamiento'] ?? 0);

        $costoDirecto = self::sumByCategory($costos, 'directo');
        $costoIndirecto = self::sumByCategory($costos, 'indirecto');
        $costoFinanciero = self::sumByCategory($costos, 'financiero');
        $otrosCostos = self::sumByCategory($costos, 'otro') + $costoGravamenes + $costoSaneamiento;

        $costoTotal = $valorTerreno + $costoDemolicion + $costoAdecuacion + $costoDirecto + $costoIndirecto + $costoFinanciero + $otrosCostos;
        $utilidad = $ingresosTotales - $costoTotal;
        $margen = $ingresosTotales > 0 ? ($utilidad / $ingresosTotales) : 0;

        return [
            'ingresos_totales' => round($ingresosTotales, 2),
            'costo_directo_total' => round($costoDirecto, 2),
            'costo_indirecto_total' => round($costoIndirecto, 2),
            'costo_financiero_total' => round($costoFinanciero, 2),
            'otros_costos_total' => round($otrosCostos, 2),
            'costo_total_proyecto' => round($costoTotal, 2),
            'utilidad_proyecto' => round($utilidad, 2),
            'margen_proyecto' => round($margen, 6),
        ];
    }

    public static function calcularVPN(array $flujos, float $tasa): float
    {
        $vpn = 0.0;
        foreach ($flujos as $i => $flujo) {
            $vpn += self::money($flujo) / pow(1 + $tasa, $i);
        }
        return round($vpn, 2);
    }

    public static function calcularTIR(array $flujos, float $guess = 0.15): float
    {
        $rate = $guess;
        $iterations = 1000;
        $tolerance = 1.0e-7;

        for ($i = 0; $i < $iterations; $i++) {
            $npv = 0.0;
            $derivative = 0.0;

            foreach ($flujos as $t => $flujo) {
                $cash = self::money($flujo);
                $npv += $cash / pow(1 + $rate, $t);
                if ($t > 0) {
                    $derivative -= $t * $cash / pow(1 + $rate, $t + 1);
                }
            }

            if (abs($derivative) < $tolerance) {
                break;
            }

            $newRate = $rate - ($npv / $derivative);

            if (abs($newRate - $rate) < $tolerance) {
                $rate = $newRate;
                break;
            }

            $rate = $newRate;
        }

        return round($rate, 8);
    }

    public static function calcularPaybackMeses(array $flujos): ?int
    {
        $acumulado = 0.0;
        foreach ($flujos as $i => $flujo) {
            $acumulado += self::money($flujo);
            if ($acumulado >= 0) {
                return (int)$i;
            }
        }
        return null;
    }

    public static function construirFlujosBasicos(array $cronograma): array
    {
        $flujos = [];
        foreach ($cronograma as $fila) {
            $ingreso = self::money($fila['ingreso'] ?? 0);
            $egreso = self::money($fila['egreso'] ?? 0);
            $flujos[] = round($ingreso - $egreso, 2);
        }
        return $flujos;
    }

    /**
     * Alias de compatibilidad con plantilla v2.
     * Calcula y persiste flujo neto/descontado por periodo.
     */
    public static function construirFlujosDesdeCronograma(array &$cronograma, float $tasa): array
    {
        $flujos = [];
        foreach ($cronograma as $i => &$fila) {
            $ingreso = self::money($fila['ingreso'] ?? 0);
            $egreso = self::money($fila['egreso'] ?? 0);
            $flujoNeto = round($ingreso - $egreso, 2);
            $fila['flujo_neto'] = $flujoNeto;
            $fila['flujo_descuento'] = round($flujoNeto / pow(1 + $tasa, $i), 2);
            $flujos[] = $flujoNeto;
        }
        unset($fila);

        return $flujos;
    }

    public static function calcularResidualEstatico(array $residual): array
    {
        $ingresos = self::money($residual['total_ingresos'] ?? 0);
        $costos = self::money($residual['costo_total_proyecto'] ?? 0);
        $tipoUtilidad = $residual['tipo_utilidad'] ?? 'sobre_ventas';
        $porcentajeUtilidad = self::money($residual['porcentaje_utilidad'] ?? 0);
        $areaLote = self::money($residual['area_lote'] ?? 0);
        $valorComercial = self::money($residual['valor_comercial_referencia'] ?? 0);

        $utilidadPromotor = ($tipoUtilidad === 'sobre_costos')
            ? $costos * $porcentajeUtilidad
            : $ingresos * $porcentajeUtilidad;

        $valorResidual = $ingresos - $costos - $utilidadPromotor;
        $valorResidualM2 = $areaLote > 0 ? $valorResidual / $areaLote : 0;
        $diferencia = $valorResidual - $valorComercial;

        return [
            'utilidad_promotor' => round($utilidadPromotor, 2),
            'valor_residual_total' => round($valorResidual, 2),
            'valor_residual_m2' => round($valorResidualM2, 2),
            'diferencia_vs_mercado' => round($diferencia, 2),
            'indicador_viabilidad' => self::interpretarResidual($valorResidual, $valorComercial),
        ];
    }

    public static function calcularResidualDinamico(array $residual, array $flujos): array
    {
        $tasa = self::money($residual['tasa_descuento'] ?? 0.12);
        $areaLote = self::money($residual['area_lote'] ?? 0);
        $valorComercial = self::money($residual['valor_comercial_referencia'] ?? 0);

        $vpn = self::calcularVPN($flujos, $tasa);
        $valorResidualM2 = $areaLote > 0 ? $vpn / $areaLote : 0;
        $diferencia = $vpn - $valorComercial;

        return [
            'utilidad_promotor' => self::money($residual['utilidad_promotor'] ?? 0),
            'valor_residual_total' => round($vpn, 2),
            'valor_residual_m2' => round($valorResidualM2, 2),
            'diferencia_vs_mercado' => round($diferencia, 2),
            'indicador_viabilidad' => self::interpretarResidual($vpn, $valorComercial),
        ];
    }

    public static function interpretarResidual(float $residual, float $valorComercial): string
    {
        if ($valorComercial <= 0) return 'sin_referencia';
        if ($residual < $valorComercial) return 'no_viable';
        if ($residual > $valorComercial) return 'oportunidad';
        return 'equilibrio';
    }
}
