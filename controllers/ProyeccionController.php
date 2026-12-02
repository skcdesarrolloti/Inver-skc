<?php
declare(strict_types=1);

class ProyeccionController extends BaseController
{
    private Proyeccion $proyeccionModel;

    public function __construct()
    {
        $this->proyeccionModel = new Proyeccion();
    }

    public function index(): void
    {
        requerir_autenticacion();

        $entradas = $this->valoresPorDefecto();
        $resultado = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->validarPostYCsrf('proyeccion')) {
                return;
            }

            $entradas = $this->capturarEntradas();
            $resultado = $this->calcularProyeccion($entradas);

            $this->proyeccionModel->guardar([
                'nombre_proyeccion' => 'Proyeccion ' . date('Y-m-d H:i'),
                'capital_inicial' => $entradas['capital_inicial'],
                'tipo_aporte' => $entradas['tipo_aporte'],
                'aporte_periodico' => $entradas['aporte_periodico'],
                'rentabilidad_anual' => $entradas['rentabilidad_anual'],
                'crecimiento_utilidades' => $entradas['crecimiento_utilidades'],
                'porcentaje_utilidades_capitalizadas' => $entradas['porcentaje_utilidades_capitalizadas'],
                'numero_inmuebles_proyectados' => $entradas['numero_inmuebles_proyectados'],
                'renta_esperada' => $entradas['renta_esperada'],
                'valorizacion_esperada' => $entradas['valorizacion_esperada'],
                'detalle_json' => json_encode($resultado['detalle'], JSON_UNESCAPED_UNICODE),
                'creado_por' => (int)usuario_actual()['id'],
            ]);

            establecer_flash('exito', 'Proyeccion patrimonial guardada exitosamente.');
        }

        if ($resultado === null) {
            $ultima = $this->proyeccionModel->obtenerUltima();

            if ($ultima) {
                $entradas = [
                    'capital_inicial' => (float)$ultima['capital_inicial'],
                    'tipo_aporte' => $ultima['tipo_aporte'],
                    'aporte_periodico' => (float)$ultima['aporte_periodico'],
                    'rentabilidad_anual' => (float)$ultima['rentabilidad_anual'],
                    'crecimiento_utilidades' => (float)$ultima['crecimiento_utilidades'],
                    'porcentaje_utilidades_capitalizadas' => (float)$ultima['porcentaje_utilidades_capitalizadas'],
                    'numero_inmuebles_proyectados' => (int)$ultima['numero_inmuebles_proyectados'],
                    'renta_esperada' => (float)$ultima['renta_esperada'],
                    'valorizacion_esperada' => (float)$ultima['valorizacion_esperada'],
                ];

                $detalle = json_decode((string)$ultima['detalle_json'], true);
                if (is_array($detalle)) {
                    $resultado = [
                        'detalle' => $detalle,
                        'resumen' => $this->resumenDesdeDetalle($detalle),
                    ];
                }
            }
        }

        $this->render('proyeccion/index', [
            'tituloPagina' => 'Proyeccion patrimonial',
            'rutaActiva' => 'proyeccion',
            'entradas' => $entradas,
            'resultado' => $resultado,
        ]);
    }

    private function valoresPorDefecto(): array
    {
        return [
            'capital_inicial' => 4500000000,
            'tipo_aporte' => 'mensual',
            'aporte_periodico' => 25000000,
            'rentabilidad_anual' => 10,
            'crecimiento_utilidades' => 7,
            'porcentaje_utilidades_capitalizadas' => 50,
            'numero_inmuebles_proyectados' => 8,
            'renta_esperada' => 12000000,
            'valorizacion_esperada' => 6,
        ];
    }

    private function capturarEntradas(): array
    {
        return [
            'capital_inicial' => numero_seguro($_POST['capital_inicial'] ?? 0),
            'tipo_aporte' => (($_POST['tipo_aporte'] ?? 'mensual') === 'anual') ? 'anual' : 'mensual',
            'aporte_periodico' => numero_seguro($_POST['aporte_periodico'] ?? 0),
            'rentabilidad_anual' => numero_seguro($_POST['rentabilidad_anual'] ?? 0),
            'crecimiento_utilidades' => numero_seguro($_POST['crecimiento_utilidades'] ?? 0),
            'porcentaje_utilidades_capitalizadas' => numero_seguro($_POST['porcentaje_utilidades_capitalizadas'] ?? 0),
            'numero_inmuebles_proyectados' => (int)numero_seguro($_POST['numero_inmuebles_proyectados'] ?? 0),
            'renta_esperada' => numero_seguro($_POST['renta_esperada'] ?? 0),
            'valorizacion_esperada' => numero_seguro($_POST['valorizacion_esperada'] ?? 0),
        ];
    }

    private function calcularProyeccion(array $entradas): array
    {
        $capital = $entradas['capital_inicial'];
        $aporteAnual = $entradas['tipo_aporte'] === 'mensual'
            ? $entradas['aporte_periodico'] * 12
            : $entradas['aporte_periodico'];

        $rentabilidad = $entradas['rentabilidad_anual'] / 100;
        $crecimientoUtilidades = $entradas['crecimiento_utilidades'] / 100;
        $capitalizacion = $entradas['porcentaje_utilidades_capitalizadas'] / 100;
        $valorizacion = $entradas['valorizacion_esperada'] / 100;
        $valorPromedioInmueble = 320000000;

        $detalle = [];

        for ($anio = 1; $anio <= 10; $anio++) {
            $rendimiento = $capital * $rentabilidad;
            $rentaAnual = $entradas['renta_esperada'] * 12 * pow(1 + $crecimientoUtilidades, $anio - 1);
            $utilidadCapitalizada = $rentaAnual * $capitalizacion;
            $valorizacionCapital = $capital * $valorizacion;

            $capital += $aporteAnual + $rendimiento + $utilidadCapitalizada + $valorizacionCapital;

            $inmueblesEstimados = round(($entradas['numero_inmuebles_proyectados'] / 10) * $anio, 2);
            $valorInmuebles = $inmueblesEstimados * $valorPromedioInmueble * pow(1 + $valorizacion, $anio);
            $valorPatrimonial = $capital + $valorInmuebles;

            $detalle[] = [
                'anio' => $anio,
                'aporte_anual' => round($aporteAnual, 2),
                'rendimiento' => round($rendimiento, 2),
                'utilidad_capitalizada' => round($utilidadCapitalizada, 2),
                'valorizacion' => round($valorizacionCapital, 2),
                'capital_acumulado' => round($capital, 2),
                'inmuebles_estimados' => $inmueblesEstimados,
                'valor_patrimonial' => round($valorPatrimonial, 2),
                'flujo_estimado' => round($rentaAnual, 2),
            ];
        }

        return [
            'detalle' => $detalle,
            'resumen' => $this->resumenDesdeDetalle($detalle),
        ];
    }

    private function resumenDesdeDetalle(array $detalle): array
    {
        $resumen = [
            1 => ['capital' => 0.0, 'patrimonio' => 0.0, 'flujo' => 0.0],
            5 => ['capital' => 0.0, 'patrimonio' => 0.0, 'flujo' => 0.0],
            10 => ['capital' => 0.0, 'patrimonio' => 0.0, 'flujo' => 0.0],
        ];

        foreach ($detalle as $fila) {
            $anio = (int)($fila['anio'] ?? 0);
            if (isset($resumen[$anio])) {
                $resumen[$anio] = [
                    'capital' => (float)$fila['capital_acumulado'],
                    'patrimonio' => (float)$fila['valor_patrimonial'],
                    'flujo' => (float)$fila['flujo_estimado'],
                ];
            }
        }

        return $resumen;
    }
}