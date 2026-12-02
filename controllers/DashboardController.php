<?php
declare(strict_types=1);

class DashboardController extends BaseController
{
    private Simulacion $simulacionModel;
    private Proyeccion $proyeccionModel;
    private Empresa $empresaModel;
    private Inmueble $inmuebleModel;
    private Configuracion $configuracionModel;
    private InformeGRI $informeModel;

    public function __construct()
    {
        $this->simulacionModel = new Simulacion();
        $this->proyeccionModel = new Proyeccion();
        $this->empresaModel = new Empresa();
        $this->inmuebleModel = new Inmueble();
        $this->configuracionModel = new Configuracion();
        $this->informeModel = new InformeGRI();
    }

    public function index(): void
    {
        requerir_autenticacion();

        $config = $this->configuracionModel->obtenerTodo();
        $ultimaSimulacion = $this->simulacionModel->obtenerUltima();
        $ultimaProyeccion = $this->proyeccionModel->obtenerUltima();
        $subordinada = $this->empresaModel->obtenerSubordinadaPrincipal();
        $resumenInmuebles = $this->inmuebleModel->resumenGeneral();
        $ultimoInforme = $this->informeModel->obtenerUltimo();

        $utilidadAntesImpuestos = (float)($ultimaSimulacion['utilidad_antes_impuestos'] ?? ($config['utilidad_antes_impuestos_default'] ?? 1200000000));
        $tasaRenta = (float)($ultimaSimulacion['tasa_impuesto_renta'] ?? ($config['tasa_renta_default'] ?? 35));
        $utilidadNeta = $utilidadAntesImpuestos * (1 - ($tasaRenta / 100));

        $dividendosProyectados = $utilidadNeta * ((float)($config['porcentaje_dividendos_default'] ?? 30) / 100);
        $reinversionProyectada = $utilidadNeta * ((float)($config['porcentaje_reinversion_default'] ?? 40) / 100);
        $capitalSubordinada = $utilidadNeta * ((float)($config['porcentaje_subordinada_default'] ?? 30) / 100);

        if ($ultimaSimulacion && !empty($ultimaSimulacion['resultados_json'])) {
            $resultados = json_decode((string)$ultimaSimulacion['resultados_json'], true);
            if (isset($resultados['escenarios']['Escenario mixto']['1'])) {
                $escenarioMixto = $resultados['escenarios']['Escenario mixto']['1'];
                $dividendosProyectados = (float)$escenarioMixto['caja_neta_socios'];
                $reinversionProyectada = (float)$escenarioMixto['capital_retenido'];
                $capitalSubordinada = (float)$escenarioMixto['capital_subordinada'];
            }
        }

        $patrimonio = [
            1 => 0.0,
            5 => 0.0,
            10 => 0.0,
        ];
        $labelsGrafica = [];
        $valoresGrafica = [];

        if ($ultimaProyeccion && !empty($ultimaProyeccion['detalle_json'])) {
            $detalle = json_decode((string)$ultimaProyeccion['detalle_json'], true);

            if (is_array($detalle)) {
                foreach ($detalle as $fila) {
                    $anio = (int)($fila['anio'] ?? 0);
                    $valorPatrimonial = (float)($fila['valor_patrimonial'] ?? 0);

                    if ($anio > 0) {
                        $labelsGrafica[] = 'Ano ' . $anio;
                        $valoresGrafica[] = round($valorPatrimonial, 2);
                    }

                    if (in_array($anio, [1, 5, 10], true)) {
                        $patrimonio[$anio] = $valorPatrimonial;
                    }
                }
            }
        }

        if (empty($labelsGrafica)) {
            $base = (float)($config['capital_inicial_default'] ?? 4500000000);
            $crecimiento = (float)($config['crecimiento_proyeccion_default'] ?? 12) / 100;

            for ($anio = 1; $anio <= 10; $anio++) {
                $valor = $base * pow(1 + $crecimiento, $anio);
                $labelsGrafica[] = 'Ano ' . $anio;
                $valoresGrafica[] = round($valor, 2);

                if (in_array($anio, [1, 5, 10], true)) {
                    $patrimonio[$anio] = $valor;
                }
            }
        }

        $estadoGrupo = $this->evaluarEstadoGrupo($subordinada, $ultimaSimulacion, $ultimaProyeccion, $ultimoInforme);

        $this->render('dashboard/index', [
            'tituloPagina' => 'Dashboard principal',
            'rutaActiva' => 'dashboard',
            'utilidadAntesImpuestos' => $utilidadAntesImpuestos,
            'utilidadNeta' => $utilidadNeta,
            'dividendosProyectados' => $dividendosProyectados,
            'reinversionProyectada' => $reinversionProyectada,
            'capitalSubordinada' => $capitalSubordinada,
            'patrimonio' => $patrimonio,
            'totalInmuebles' => $resumenInmuebles['total_inmuebles'],
            'valorPatrimonialInmuebles' => $resumenInmuebles['valor_patrimonial'],
            'estadoGrupo' => $estadoGrupo,
            'labelsGrafica' => $labelsGrafica,
            'valoresGrafica' => $valoresGrafica,
            'subordinada' => $subordinada,
            'simulacionDisponible' => $ultimaSimulacion !== null,
            'proyeccionDisponible' => $ultimaProyeccion !== null,
        ]);
    }

    private function evaluarEstadoGrupo(?array $subordinada, ?array $simulacion, ?array $proyeccion, ?array $informe): array
    {
        $avance = 0;
        $hitos = [];

        if ($subordinada) {
            $avance += 25;
            $hitos[] = 'Subordinada estructurada';
        }

        if ($simulacion) {
            $avance += 25;
            $hitos[] = 'Politica financiera simulada';
        }

        if ($proyeccion) {
            $avance += 25;
            $hitos[] = 'Proyeccion patrimonial registrada';
        }

        if ($informe) {
            $avance += 25;
            $hitos[] = 'Informe GRI en borrador';
        }

        $nivel = 'Inicial';
        if ($avance >= 75) {
            $nivel = 'Consolidacion estrategica';
        } elseif ($avance >= 50) {
            $nivel = 'En desarrollo';
        } elseif ($avance >= 25) {
            $nivel = 'Planeacion activa';
        }

        return [
            'avance' => $avance,
            'nivel' => $nivel,
            'hitos' => $hitos,
        ];
    }
}