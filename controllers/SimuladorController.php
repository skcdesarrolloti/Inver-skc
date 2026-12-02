<?php
declare(strict_types=1);

class SimuladorController extends BaseController
{
    private Simulacion $simulacionModel;

    public function __construct()
    {
        $this->simulacionModel = new Simulacion();
    }

    public function index(): void
    {
        requerir_autenticacion();

        $entradas = $this->valoresPorDefecto();
        $resultado = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->validarPostYCsrf('simulador')) {
                return;
            }

            $entradas = $this->capturarEntradas();
            $sumaDistribucion = $entradas['porcentaje_dividendos'] + $entradas['porcentaje_reinversion'] + $entradas['porcentaje_subordinada'];

            if ($sumaDistribucion > 100.0001) {
                establecer_flash('error', 'La suma de porcentajes para el escenario mixto no puede superar 100%.');
            } else {
                $resultado = $this->calcularSimulacion($entradas);

                $this->simulacionModel->guardar([
                    'nombre_escenario' => 'Simulacion ' . date('Y-m-d H:i'),
                    'utilidad_antes_impuestos' => $entradas['utilidad_antes_impuestos'],
                    'tasa_impuesto_renta' => $entradas['tasa_impuesto_renta'],
                    'tasa_impuesto_dividendos' => $entradas['tasa_impuesto_dividendos'],
                    'porcentaje_dividendos' => $entradas['porcentaje_dividendos'],
                    'porcentaje_reinversion' => $entradas['porcentaje_reinversion'],
                    'porcentaje_subordinada' => $entradas['porcentaje_subordinada'],
                    'rentabilidad_subordinada' => $entradas['rentabilidad_subordinada'],
                    'crecimiento_utilidades' => $entradas['crecimiento_utilidades'],
                    'resultados_json' => json_encode($resultado, JSON_UNESCAPED_UNICODE),
                    'recomendacion' => $resultado['recomendacion']['titulo'],
                    'creado_por' => (int)usuario_actual()['id'],
                ]);

                establecer_flash('exito', 'Simulacion guardada y lista para analisis de asamblea.');
            }
        }

        if ($resultado === null) {
            $ultima = $this->simulacionModel->obtenerUltima();
            if ($ultima) {
                $entradas = [
                    'utilidad_antes_impuestos' => (float)$ultima['utilidad_antes_impuestos'],
                    'tasa_impuesto_renta' => (float)$ultima['tasa_impuesto_renta'],
                    'tasa_impuesto_dividendos' => (float)$ultima['tasa_impuesto_dividendos'],
                    'porcentaje_dividendos' => (float)$ultima['porcentaje_dividendos'],
                    'porcentaje_reinversion' => (float)$ultima['porcentaje_reinversion'],
                    'porcentaje_subordinada' => (float)$ultima['porcentaje_subordinada'],
                    'rentabilidad_subordinada' => (float)$ultima['rentabilidad_subordinada'],
                    'crecimiento_utilidades' => (float)$ultima['crecimiento_utilidades'],
                ];

                $resultado = json_decode((string)$ultima['resultados_json'], true);
                if (!is_array($resultado)) {
                    $resultado = null;
                }
            }
        }

        $this->render('simulador/index', [
            'tituloPagina' => 'Simulador financiero y tributario',
            'rutaActiva' => 'simulador',
            'entradas' => $entradas,
            'resultado' => $resultado,
        ]);
    }

    private function valoresPorDefecto(): array
    {
        return [
            'utilidad_antes_impuestos' => 1200000000,
            'tasa_impuesto_renta' => 35,
            'tasa_impuesto_dividendos' => 15,
            'porcentaje_dividendos' => 30,
            'porcentaje_reinversion' => 40,
            'porcentaje_subordinada' => 30,
            'rentabilidad_subordinada' => 11,
            'crecimiento_utilidades' => 8,
        ];
    }

    private function capturarEntradas(): array
    {
        return [
            'utilidad_antes_impuestos' => numero_seguro($_POST['utilidad_antes_impuestos'] ?? 0),
            'tasa_impuesto_renta' => numero_seguro($_POST['tasa_impuesto_renta'] ?? 0),
            'tasa_impuesto_dividendos' => numero_seguro($_POST['tasa_impuesto_dividendos'] ?? 0),
            'porcentaje_dividendos' => numero_seguro($_POST['porcentaje_dividendos'] ?? 0),
            'porcentaje_reinversion' => numero_seguro($_POST['porcentaje_reinversion'] ?? 0),
            'porcentaje_subordinada' => numero_seguro($_POST['porcentaje_subordinada'] ?? 0),
            'rentabilidad_subordinada' => numero_seguro($_POST['rentabilidad_subordinada'] ?? 0),
            'crecimiento_utilidades' => numero_seguro($_POST['crecimiento_utilidades'] ?? 0),
        ];
    }

    private function calcularSimulacion(array $entradas): array
    {
        $utilidadNetaInicial = $entradas['utilidad_antes_impuestos'] * (1 - ($entradas['tasa_impuesto_renta'] / 100));
        $crecimiento = $entradas['crecimiento_utilidades'] / 100;
        $rentabilidadSubordinada = $entradas['rentabilidad_subordinada'] / 100;
        $rendimientoReinversion = max($crecimiento, 0.04);
        $tasaDividendos = $entradas['tasa_impuesto_dividendos'];

        $escenarios = [
            'Reparto de dividendos' => ['dividendos' => 100, 'reinversion' => 0, 'subordinada' => 0],
            'Reinversion en inmobiliaria' => ['dividendos' => 0, 'reinversion' => 100, 'subordinada' => 0],
            'Capitalizacion de subordinada' => ['dividendos' => 0, 'reinversion' => 0, 'subordinada' => 100],
            'Escenario mixto' => [
                'dividendos' => $entradas['porcentaje_dividendos'],
                'reinversion' => $entradas['porcentaje_reinversion'],
                'subordinada' => $entradas['porcentaje_subordinada'],
            ],
        ];

        $horizontes = [1, 5, 10];
        $resultados = [];

        foreach ($escenarios as $nombre => $distribucion) {
            foreach ($horizontes as $horizonte) {
                $resultados[$nombre][(string)$horizonte] = $this->proyectarEscenario(
                    $utilidadNetaInicial,
                    $distribucion,
                    $horizonte,
                    $crecimiento,
                    $rendimientoReinversion,
                    $rentabilidadSubordinada,
                    $tasaDividendos
                );
            }
        }

        $mejorEscenario = '';
        $mejorValor = -INF;

        foreach ($resultados as $nombre => $detalleEscenario) {
            $valor10 = (float)$detalleEscenario['10']['valor_total'];
            if ($valor10 > $mejorValor) {
                $mejorValor = $valor10;
                $mejorEscenario = $nombre;
            }
        }

        $detalleRecomendacion = 'La recomendacion prioriza el mayor valor economico acumulado a 10 anos, combinando caja para socios y crecimiento patrimonial.';

        return [
            'utilidad_neta_inicial' => $utilidadNetaInicial,
            'escenarios' => $resultados,
            'recomendacion' => [
                'titulo' => $mejorEscenario,
                'valor_10_anios' => $mejorValor,
                'detalle' => $detalleRecomendacion,
            ],
        ];
    }

    private function proyectarEscenario(
        float $utilidadNetaInicial,
        array $distribucion,
        int $horizonte,
        float $crecimiento,
        float $rendimientoReinversion,
        float $rentabilidadSubordinada,
        float $tasaDividendos
    ): array {
        $cajaNetaSocios = 0.0;
        $valorReinversion = 0.0;
        $valorSubordinada = 0.0;
        $capitalNoAsignado = 0.0;

        for ($anio = 1; $anio <= $horizonte; $anio++) {
            $utilidadAnual = $utilidadNetaInicial * pow(1 + $crecimiento, $anio - 1);

            $montoDividendos = $utilidadAnual * ($distribucion['dividendos'] / 100);
            $montoReinversion = $utilidadAnual * ($distribucion['reinversion'] / 100);
            $montoSubordinada = $utilidadAnual * ($distribucion['subordinada'] / 100);

            $montoAsignado = $montoDividendos + $montoReinversion + $montoSubordinada;
            $montoNoAsignado = max($utilidadAnual - $montoAsignado, 0);
            $periodosRestantes = $horizonte - $anio;

            $cajaNetaSocios += $montoDividendos * (1 - ($tasaDividendos / 100));
            $valorReinversion += $montoReinversion * pow(1 + $rendimientoReinversion, $periodosRestantes);
            $valorSubordinada += $montoSubordinada * pow(1 + $rentabilidadSubordinada, $periodosRestantes);
            $capitalNoAsignado += $montoNoAsignado;
        }

        $valorTotal = $cajaNetaSocios + $valorReinversion + $valorSubordinada + $capitalNoAsignado;

        return [
            'caja_neta_socios' => round($cajaNetaSocios, 2),
            'capital_retenido' => round($valorReinversion, 2),
            'capital_subordinada' => round($valorSubordinada, 2),
            'capital_no_asignado' => round($capitalNoAsignado, 2),
            'valor_total' => round($valorTotal, 2),
        ];
    }
}