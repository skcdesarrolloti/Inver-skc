<?php
declare(strict_types=1);

class EmpresaController extends BaseController
{
    private Empresa $empresaModel;

    public function __construct()
    {
        $this->empresaModel = new Empresa();
    }

    public function index(): void
    {
        requerir_autenticacion();

        $empresas = $this->empresaModel->obtenerTodas();
        $subordinada = $this->empresaModel->obtenerSubordinadaPrincipal();

        $datosFormulario = $this->datosFormularioPorDefecto($subordinada);
        $salidaAutomatica = $subordinada ? $this->generarSalidaAutomatica($subordinada) : null;

        $this->render('empresa/index', [
            'tituloPagina' => 'Creacion de empresa de inversiones',
            'rutaActiva' => 'empresa-inversiones',
            'empresas' => $empresas,
            'subordinada' => $subordinada,
            'datosFormulario' => $datosFormulario,
            'resumenSocietario' => $subordinada ? $this->generarResumenSocietario($subordinada) : null,
            'salidaAutomatica' => $salidaAutomatica,
            'mostrarProyectoAsamblea' => ((int)($_GET['generado'] ?? 0) === 1),
        ]);
    }

    public function guardar(): void
    {
        requerir_autenticacion();

        $esAutosave = $this->esSolicitudAutosave();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validar_csrf()) {
            if ($esAutosave) {
                $this->responderJsonGuardado(false, 'La solicitud no es valida o la sesion expiro.', 422);
            }

            establecer_flash('error', 'La solicitud no es valida o la sesion expiro.');
            $this->redirect('empresa-inversiones');
            return;
        }

        $hojaActual = $this->normalizarHojaActual((string)($_POST['hoja_actual_empresa'] ?? 'hoja-1'));

        $nombre = trim((string)($_POST['nombre'] ?? ''));
        if ($nombre === '') {
            $this->manejarErrorGuardado('El nombre de la empresa es obligatorio.', $hojaActual, $esAutosave);
        }

        $capitalAutorizado = numero_seguro($_POST['capital_autorizado'] ?? 0);
        $capitalSuscrito = numero_seguro($_POST['capital_suscrito'] ?? 0);
        $capitalPagado = numero_seguro($_POST['capital_pagado'] ?? 0);
        $numeroAcciones = (int)numero_seguro($_POST['numero_acciones'] ?? 0);
        $valorNominal = numero_seguro($_POST['valor_nominal'] ?? 0);

        if ($capitalAutorizado < $capitalSuscrito || $capitalSuscrito < $capitalPagado) {
            $this->manejarErrorGuardado('Validacion: capital pagado <= suscrito <= autorizado.', $hojaActual, $esAutosave);
        }

        $capitalCalculado = $numeroAcciones * $valorNominal;
        if (abs($capitalCalculado - $capitalSuscrito) > 100) {
            $this->manejarErrorGuardado('Validacion: numero de acciones x valor nominal debe coincidir con capital suscrito.', $hojaActual, $esAutosave);
        }

        $tipoSociedad = $this->normalizarTipoSociedad((string)($_POST['tipo_sociedad'] ?? 'patrimonial'));
        $frecuenciaCapitalizacion = $this->normalizarFrecuencia((string)($_POST['frecuencia_capitalizacion'] ?? 'mensual'));
        $metodoAporte = $this->normalizarMetodoAporte((string)($_POST['metodo_aporte'] ?? 'futuras_capitalizaciones'));
        $origenRecursosAporte = $this->normalizarOrigenRecursosAporte((string)($_POST['origen_recursos_aporte'] ?? 'matriz'));

        $activosObjetivo = $this->normalizarActivosObjetivo((array)($_POST['activos_objetivo'] ?? []));
        $proyectaTraslado = ((string)($_POST['proyecta_traslado_inmuebles'] ?? 'no') === 'si') ? 1 : 0;

        $participacionesNegocios = $this->normalizarParticipacionesNegocios($_POST);
        $participacionesInmuebles = $this->normalizarParticipacionesInmuebles($_POST);

        if (empty($participacionesNegocios)) {
            $participacionesNegocios = $this->parseJsonArrayTexto($_POST['participaciones_negocios_json'] ?? '', []);
        }

        if (empty($participacionesInmuebles)) {
            $participacionesInmuebles = $this->parseJsonArrayTexto($_POST['participaciones_inmuebles_json'] ?? '', []);
        }

        $aporteMensual = numero_seguro($_POST['aporte_mensual_estimado'] ?? 0);
        $aporteAnual = numero_seguro($_POST['aporte_anual_estimado'] ?? 0);
        if ($aporteAnual <= 0) {
            $aporteAnual = $aporteMensual * 12;
        }

        $tasaCrecimientoAporte = numero_seguro($_POST['tasa_crecimiento_aporte'] ?? 0);
        if ($tasaCrecimientoAporte < 0 || $tasaCrecimientoAporte > 100) {
            $this->manejarErrorGuardado('La tasa de crecimiento anual del aporte debe estar entre 0 y 100.', $hojaActual, $esAutosave);
        }

        $incluirCapitalInicial = ((string)($_POST['incluir_capital_inicial'] ?? 'no') === 'si') ? 1 : 0;
        $gastosConstitucionInicial = max(0, numero_seguro($_POST['gastos_constitucion_inicial'] ?? 0));
        $gastosOperativosAnio1 = max(0, numero_seguro($_POST['gastos_operativos_anio1'] ?? ($_POST['costos_anuales_funcionamiento'] ?? 0)));
        $tasaCrecimientoGastos = numero_seguro($_POST['tasa_crecimiento_gastos'] ?? 0);
        if ($tasaCrecimientoGastos < 0 || $tasaCrecimientoGastos > 100) {
            $this->manejarErrorGuardado('La tasa de crecimiento anual de gastos debe estar entre 0 y 100.', $hojaActual, $esAutosave);
        }

        $horizonte = (int)numero_seguro($_POST['horizonte_anios'] ?? 10);
        if ($horizonte <= 0) {
            $horizonte = 10;
        }

        $porcentajeCapitalizacionMatriz = numero_seguro($_POST['porcentaje_capitalizacion_matriz'] ?? ($_POST['porcentaje_minimo_capitalizacion'] ?? 100));
        $porcentajeCapitalizacionSubordinada = numero_seguro($_POST['porcentaje_capitalizacion_subordinada'] ?? 100);
        if (
            $porcentajeCapitalizacionMatriz < 0 || $porcentajeCapitalizacionMatriz > 100
            || $porcentajeCapitalizacionSubordinada < 0 || $porcentajeCapitalizacionSubordinada > 100
        ) {
            $this->manejarErrorGuardado('Los porcentajes de capitalizacion (matriz y subordinada) deben estar entre 0 y 100.', $hojaActual, $esAutosave);
        }

        $activarFnb = ((string)($_POST['activar_fnb'] ?? 'no') === 'si') ? 1 : 0;
        $nivelFnb = $this->normalizarNivelFnb((string)($_POST['nivel_fnb'] ?? 'basico'));
        $tiposOperacionFnb = $this->normalizarTiposFnb((array)($_POST['tipos_operacion_fnb'] ?? []));
        $tasaFnb = numero_seguro($_POST['tasa_fnb'] ?? 0);
        $rentabilidadFnbFormulario = numero_seguro($_POST['rentabilidad_fnb'] ?? $tasaFnb);
        if ($rentabilidadFnbFormulario > 0) {
            $tasaFnb = $rentabilidadFnbFormulario;
        }
        $plazoFnb = numero_seguro($_POST['plazo_fnb'] ?? 0);
        $riesgoFnb = $this->normalizarRiesgoFnb((string)($_POST['riesgo_fnb'] ?? 'medio'));
        $porcentajeFnb = numero_seguro($_POST['porcentaje_fnb'] ?? 0);
        $rotacionFnb = numero_seguro($_POST['rotacion_fnb'] ?? 0);
        $politicaFnb = trim((string)($_POST['politica_fnb'] ?? ''));

        $porcentajeInmobiliario = numero_seguro($_POST['porcentaje_inmobiliario'] ?? 100);
        $rentabilidadInmobiliaria = numero_seguro($_POST['rentabilidad_inmobiliaria'] ?? 0);

        if ($activarFnb !== 1) {
            $nivelFnb = 'basico';
            $tiposOperacionFnb = [];
            $tasaFnb = 0;
            $plazoFnb = 0;
            $riesgoFnb = 'bajo';
            $porcentajeFnb = 0;
            $rotacionFnb = 0;
            $politicaFnb = '';
            $porcentajeInmobiliario = 100;
        }

        if (abs(($porcentajeInmobiliario + $porcentajeFnb) - 100) > 0.01) {
            $this->manejarErrorGuardado('Validacion: % inmobiliario + % FNB debe sumar 100.', $hojaActual, $esAutosave);
        }

        $rentabilidadFnbEfectiva = $tasaFnb * max($rotacionFnb, 0);
        $rentabilidadPonderada = (($rentabilidadInmobiliaria * $porcentajeInmobiliario) + ($rentabilidadFnbEfectiva * $porcentajeFnb)) / 100;

        $capitalFnbAnual = $aporteAnual * ($porcentajeFnb / 100);
        $capitalInmobiliarioAnual = $aporteAnual * ($porcentajeInmobiliario / 100);

        $capitalInicialNeto = ($incluirCapitalInicial === 1) ? max(0, $capitalPagado - $gastosConstitucionInicial) : 0;
        $capitalInicialFnb = $capitalInicialNeto * ($porcentajeFnb / 100);
        $capitalInicialInmobiliario = $capitalInicialNeto * ($porcentajeInmobiliario / 100);

        $gastoAnualFnbBase = $gastosOperativosAnio1 * ($porcentajeFnb / 100);
        $gastoAnualInmBase = $gastosOperativosAnio1 * ($porcentajeInmobiliario / 100);

        $capitalProyectadoFnb = $this->proyectarComponente($capitalInicialFnb, $capitalFnbAnual, $tasaCrecimientoAporte, $rentabilidadFnbEfectiva, $horizonte, $gastoAnualFnbBase, $tasaCrecimientoGastos);
        $capitalProyectadoInmobiliario = $this->proyectarComponente($capitalInicialInmobiliario, $capitalInmobiliarioAnual, $tasaCrecimientoAporte, $rentabilidadInmobiliaria, $horizonte, $gastoAnualInmBase, $tasaCrecimientoGastos);
        $capitalProyectadoTotal = $capitalProyectadoFnb + $capitalProyectadoInmobiliario;

        $simuladorMixto = $this->simularEstrategiaMixta($capitalPagado, $aporteAnual, $tasaCrecimientoAporte, $rentabilidadInmobiliaria, $tasaFnb, $rotacionFnb, $porcentajeInmobiliario, $porcentajeFnb, $gastosOperativosAnio1, $tasaCrecimientoGastos, $incluirCapitalInicial, $gastosConstitucionInicial);

        $conceptoArt319 = trim((string)($_POST['concepto_art_319'] ?? $this->conceptoArt319Defecto()));
        $contabilizacionAportante = trim((string)($_POST['contabilizacion_aportante'] ?? $this->contabilizacionAportanteDefecto()));
        $contabilizacionReceptora = trim((string)($_POST['contabilizacion_receptora'] ?? $this->contabilizacionReceptoraDefecto()));
        $costoTrasladoEmpresa = max(0, numero_seguro($_POST['costo_traslado_empresa'] ?? 0));
        $gastosNotariales = max(0, numero_seguro($_POST['gastos_notariales'] ?? 0));
        $gastosRegistro = max(0, numero_seguro($_POST['gastos_registro'] ?? 0));
        $documentosSoporteDian = trim((string)($_POST['documentos_soporte_dian'] ?? $this->documentosSoporteDianDefecto()));

        $data = [
            'nombre' => $nombre,
            'tipo' => 'subordinada',
            'capital_autorizado' => $capitalAutorizado,
            'capital_suscrito' => $capitalSuscrito,
            'capital_pagado' => $capitalPagado,
            'numero_acciones' => $numeroAcciones,
            'valor_nominal' => $valorNominal,
            'accionista_unico' => trim((string)($_POST['accionista_unico'] ?? 'Inmobiliaria KC SAS')),
            'objeto_social' => trim((string)($_POST['objeto_social'] ?? $this->objetoSocialDefecto())),
            'costos_anuales_funcionamiento' => numero_seguro($_POST['costos_anuales_funcionamiento'] ?? 0),
            'fecha_creacion' => (string)($_POST['fecha_creacion'] ?? date('Y-m-d')),
            'porcentaje_propiedad' => numero_seguro($_POST['porcentaje_propiedad'] ?? 100),
            'estado' => 'en proceso',
            'tipo_sociedad' => $tipoSociedad,
            'objetivo_empresa' => trim((string)($_POST['objetivo_empresa'] ?? $this->objetivoPorDefecto())),
            'estrategia_activos_renta' => ((int)($_POST['estrategia_activos_renta'] ?? 0) === 1) ? 1 : 0,
            'estrategia_activos_valorizacion' => ((int)($_POST['estrategia_activos_valorizacion'] ?? 0) === 1) ? 1 : 0,
            'estrategia_oportunidades' => ((int)($_POST['estrategia_oportunidades'] ?? 0) === 1) ? 1 : 0,
            'estrategia_proyectos_desarrollo' => ((int)($_POST['estrategia_proyectos_desarrollo'] ?? 0) === 1) ? 1 : 0,
            'estrategia_participacion_empresas' => ((int)($_POST['estrategia_participacion_empresas'] ?? 0) === 1) ? 1 : 0,
            'estrategia_analista' => trim((string)($_POST['estrategia_analista'] ?? '')),
            'porcentaje_minimo_capitalizacion' => $porcentajeCapitalizacionMatriz,
            'porcentaje_capitalizacion_matriz' => $porcentajeCapitalizacionMatriz,
            'porcentaje_capitalizacion_subordinada' => $porcentajeCapitalizacionSubordinada,
            'frecuencia_capitalizacion' => $frecuenciaCapitalizacion,
            'metodo_aporte' => $metodoAporte,
            'origen_recursos_aporte' => $origenRecursosAporte,
            'aporte_mensual_estimado' => $aporteMensual,
            'aporte_anual_estimado' => $aporteAnual,
            'tasa_crecimiento_aporte' => $tasaCrecimientoAporte,
            'incluir_capital_inicial' => $incluirCapitalInicial,
            'gastos_constitucion_inicial' => $gastosConstitucionInicial,
            'gastos_operativos_anio1' => $gastosOperativosAnio1,
            'tasa_crecimiento_gastos' => $tasaCrecimientoGastos,
            'rentabilidad_esperada' => $rentabilidadPonderada,
            'horizonte_anios' => $horizonte,
            'activos_objetivo' => json_encode($activosObjetivo, JSON_UNESCAPED_UNICODE),
            'participaciones_negocios_json' => json_encode($participacionesNegocios, JSON_UNESCAPED_UNICODE),
            'participaciones_inmuebles_json' => json_encode($participacionesInmuebles, JSON_UNESCAPED_UNICODE),
            'estrategia_tributaria' => trim((string)($_POST['estrategia_tributaria'] ?? $this->estrategiaTributariaDefecto())),
            'proyecta_traslado_inmuebles' => $proyectaTraslado,
            'metodo_traslado' => $proyectaTraslado ? trim((string)($_POST['metodo_traslado'] ?? 'aporte en especie')) : 'no aplica',
            'fundamento_traslado' => $proyectaTraslado ? trim((string)($_POST['fundamento_traslado'] ?? 'Articulo 319 ET')) : 'no aplica',
            'inmuebles_traslado' => $proyectaTraslado ? trim((string)($_POST['inmuebles_traslado'] ?? '')) : '',
            'concepto_art_319' => $proyectaTraslado ? $conceptoArt319 : '',
            'contabilizacion_aportante' => $proyectaTraslado ? $contabilizacionAportante : '',
            'contabilizacion_receptora' => $proyectaTraslado ? $contabilizacionReceptora : '',
            'costo_traslado_empresa' => $proyectaTraslado ? $costoTrasladoEmpresa : 0,
            'gastos_notariales' => $proyectaTraslado ? $gastosNotariales : 0,
            'gastos_registro' => $proyectaTraslado ? $gastosRegistro : 0,
            'documentos_soporte_dian' => $proyectaTraslado ? $documentosSoporteDian : '',
            'resumen_ejecutivo_auto' => '',
            'impacto_estrategico_auto' => '',
            'capital_proyectado' => $capitalProyectadoTotal,
            'activar_fnb' => $activarFnb,
            'nivel_fnb' => $nivelFnb,
            'tipos_operacion_fnb' => json_encode($tiposOperacionFnb, JSON_UNESCAPED_UNICODE),
            'tasa_fnb' => $tasaFnb,
            'plazo_fnb' => $plazoFnb,
            'riesgo_fnb' => $riesgoFnb,
            'porcentaje_fnb' => $porcentajeFnb,
            'rotacion_fnb' => $rotacionFnb,
            'politica_fnb' => $politicaFnb,
            'porcentaje_inmobiliario' => $porcentajeInmobiliario,
            'rentabilidad_inmobiliaria' => $rentabilidadInmobiliaria,
            'rentabilidad_ponderada' => $rentabilidadPonderada,
            'capital_fnb_anual' => $capitalFnbAnual,
            'capital_inmobiliario_anual' => $capitalInmobiliarioAnual,
            'capital_proyectado_fnb' => $capitalProyectadoFnb,
            'capital_proyectado_inmobiliario' => $capitalProyectadoInmobiliario,
        ];

        $data['resumen_ejecutivo_auto'] = $this->generarResumenEjecutivo($data);
        $data['impacto_estrategico_auto'] = implode("\n", $this->impactosEstrategicos());

        $this->empresaModel->guardarSubordinada($data);

        if ($esAutosave) {
            $this->responderJsonGuardado(true, 'Guardado automatico en Hoja 1.', 200, [
                'estado' => (string)$data['estado'],
                'hoja' => $hojaActual,
            ]);
        }

        $accionFormulario = (string)($_POST['accion_formulario'] ?? 'guardar');
        if ($accionFormulario === 'generar_asamblea') {
            establecer_flash('exito', 'Proyecto para asamblea generado y guardado con estrategia FNB privada.');
            $this->redirect('empresa-inversiones', ['generado' => 1, 'hoja' => $hojaActual]);
        }

        establecer_flash('exito', 'La estructura de la subordinada fue guardada correctamente.');
        $this->redirect('empresa-inversiones', ['hoja' => $hojaActual]);
    }

    private function esSolicitudAutosave(): bool
    {
        return (string)($_POST['autosave_empresa'] ?? '') === '1';
    }

    private function manejarErrorGuardado(string $mensaje, string $hojaActual, bool $esAutosave): void
    {
        if ($esAutosave) {
            $this->responderJsonGuardado(false, $mensaje, 422, ['hoja' => $hojaActual]);
        }

        establecer_flash('error', $mensaje);
        $this->redirect('empresa-inversiones', ['hoja' => $hojaActual]);
    }

    private function responderJsonGuardado(bool $ok, string $mensaje, int $status = 200, array $extra = []): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array_merge([
            'ok' => $ok,
            'mensaje' => $mensaje,
        ], $extra), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    public function descargarPlantillaExcel(): void
    {
        requerir_autenticacion();

        $nombreArchivo = 'plantilla_empresa_inversiones.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo "\xEF\xBB\xBF";

        $salida = fopen('php://output', 'wb');
        if ($salida === false) {
            exit;
        }

        fputcsv($salida, $this->plantillaImportacionCabeceras(), ';');
        fputcsv($salida, $this->filaEjemploImportacion(), ';');

        fclose($salida);
        exit;
    }

    public function importarExcel(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('empresa-inversiones')) {
            return;
        }

        $archivo = $_FILES['archivo_excel'] ?? null;
        if (!is_array($archivo) || ((int)($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK)) {
            establecer_flash('error', 'Debes seleccionar un archivo CSV valido para importar.');
            $this->redirect('empresa-inversiones');
        }

        try {
            $fila = $this->leerFilaCsvDesdeArchivo($archivo);
            $datosFormulario = $this->convertirCsvAFormulario($fila);
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible importar el archivo: ' . $error->getMessage());
            $this->redirect('empresa-inversiones');
        }

        $_POST = array_merge($_POST, $datosFormulario, [
            'accion_formulario' => 'guardar',
            'hoja_actual_empresa' => 'hoja-1',
        ]);

        $this->guardar();
    }

    private function plantillaImportacionCabeceras(): array
    {
        return [
            'nombre', 'accionista_unico', 'tipo_sociedad', 'objetivo_empresa', 'objeto_social',
            'capital_autorizado', 'capital_suscrito', 'capital_pagado', 'numero_acciones', 'valor_nominal',
            'porcentaje_propiedad', 'fecha_creacion', 'costos_anuales_funcionamiento',
            'estrategia_activos_renta', 'estrategia_activos_valorizacion', 'estrategia_oportunidades',
            'estrategia_proyectos_desarrollo', 'estrategia_participacion_empresas', 'estrategia_analista',
            'participaciones_negocios_json', 'participaciones_inmuebles_json', 'activos_objetivo',
            'porcentaje_minimo_capitalizacion', 'porcentaje_capitalizacion_matriz', 'porcentaje_capitalizacion_subordinada',
            'frecuencia_capitalizacion', 'metodo_aporte', 'origen_recursos_aporte',
            'aporte_mensual_estimado', 'aporte_anual_estimado', 'tasa_crecimiento_aporte',
            'incluir_capital_inicial', 'gastos_constitucion_inicial', 'gastos_operativos_anio1', 'tasa_crecimiento_gastos',
            'horizonte_anios', 'rentabilidad_inmobiliaria', 'porcentaje_inmobiliario',
            'activar_fnb', 'nivel_fnb', 'tasa_fnb', 'rentabilidad_fnb', 'plazo_fnb', 'riesgo_fnb',
            'porcentaje_fnb', 'rotacion_fnb', 'tipos_operacion_fnb', 'politica_fnb', 'estrategia_tributaria',
            'proyecta_traslado_inmuebles', 'metodo_traslado', 'fundamento_traslado', 'inmuebles_traslado',
            'concepto_art_319', 'contabilizacion_aportante', 'contabilizacion_receptora',
            'costo_traslado_empresa', 'gastos_notariales', 'gastos_registro', 'documentos_soporte_dian',
        ];
    }

    private function filaEjemploImportacion(): array
    {
        return [
            'Inversiones Inmobiliarias SAS', 'Inmobiliaria KC SAS', 'patrimonial',
            'Construccion de patrimonio inmobiliario y financiero del grupo empresarial.',
            'Objeto social segun estatutos proyectados para la subordinada.',
            '100000000', '10000000', '10000000', '10000', '1000', '100', date('Y-m-d'), '65000000',
            '1', '1', '1', '1', '1', 'Participacion selectiva con sustento tecnico.',
            '[{"nombre":"Proyecto Centro Comercial Norte","tipo":"acciones","porcentaje":20,"valor_inversion":350000000,"fecha_estimada":"2026-09-30","sustento":"Participacion estrategica por flujo estable."}]',
            '[{"descripcion_bien":"Participacion Torre Empresarial Centro","porcentaje_participacion":35,"valor_inversion":1200000000,"fecha_estimada":"2027-03-31","sustento":"Activo prime con renta mensual."}]',
            'apartamentos|locales|bodegas|proyectos',
            '100', '100', '100', 'mensual', 'futuras_capitalizaciones', 'matriz',
            '20000000', '240000000', '8', 'no', '0', '65000000', '5', '10', '10', '70',
            'si', 'estructurado', '12', '12', '8', 'medio', '30', '2',
            'mutuos_privados|compra_cartera|anticipos_flujos|financiacion_negocios_inmobiliarios',
            'Operaciones privadas con recursos propios del grupo.',
            'La sociedad se estructurara para recibir aportes y capitalizaciones periodicas.',
            'si', 'aporte en especie', 'Articulo 319 ET',
            '% participacion casa pie de la popa; % participacion lote zona norte',
            $this->conceptoArt319Defecto(),
            $this->contabilizacionAportanteDefecto(),
            $this->contabilizacionReceptoraDefecto(),
            '35000000', '18000000', '12000000', $this->documentosSoporteDianDefecto(),
        ];
    }

    private function leerFilaCsvDesdeArchivo(array $archivo): array
    {
        $nombre = strtolower(trim((string)($archivo['name'] ?? '')));
        if ($nombre === '' || !str_ends_with($nombre, '.csv')) {
            throw new RuntimeException('El archivo debe estar en formato CSV (guarda tu Excel como CSV UTF-8).');
        }

        $rutaTmp = (string)($archivo['tmp_name'] ?? '');
        if ($rutaTmp === '' || !is_uploaded_file($rutaTmp)) {
            throw new RuntimeException('No se pudo leer el archivo cargado.');
        }

        $lineas = file($rutaTmp, FILE_IGNORE_NEW_LINES);
        if (!is_array($lineas) || empty($lineas)) {
            throw new RuntimeException('El archivo CSV esta vacio.');
        }

        $lineaCabecera = '';
        $lineaDatos = '';
        foreach ($lineas as $linea) {
            $linea = trim((string)$linea);
            if ($linea === '') {
                continue;
            }
            if ($lineaCabecera === '') {
                $lineaCabecera = $linea;
                continue;
            }
            $lineaDatos = $linea;
            break;
        }

        if ($lineaCabecera === '' || $lineaDatos === '') {
            throw new RuntimeException('La plantilla debe tener cabecera y al menos una fila de datos.');
        }

        $delimitador = $this->detectarDelimitadorCsv($lineaCabecera);
        $cabeceraRaw = str_getcsv($lineaCabecera, $delimitador);
        $datosRaw = str_getcsv($lineaDatos, $delimitador);

        if (!is_array($cabeceraRaw) || !is_array($datosRaw) || empty($cabeceraRaw)) {
            throw new RuntimeException('No se pudo interpretar la estructura del CSV.');
        }

        $fila = [];
        foreach ($cabeceraRaw as $indice => $columna) {
            $clave = $this->normalizarCabeceraCsv((string)$columna);
            if ($clave === '') {
                continue;
            }
            $fila[$clave] = trim((string)($datosRaw[$indice] ?? ''));
        }

        return $fila;
    }

    private function detectarDelimitadorCsv(string $linea): string
    {
        $conteo = [';' => substr_count($linea, ';'), ',' => substr_count($linea, ','), "\t" => substr_count($linea, "\t")];
        arsort($conteo);
        $delimitador = (string)array_key_first($conteo);

        return $delimitador !== '' ? $delimitador : ';';
    }

    private function normalizarCabeceraCsv(string $texto): string
    {
        $texto = str_replace("\xEF\xBB\xBF", '', trim($texto));
        $textoUtf = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        if (is_string($textoUtf) && $textoUtf !== '') {
            $texto = $textoUtf;
        }

        $texto = strtolower($texto);
        $texto = preg_replace('/[^a-z0-9]+/', '_', $texto) ?? '';

        return trim($texto, '_');
    }
    private function convertirCsvAFormulario(array $fila): array
    {
        $obtener = static function (array $fuente, string $clave, string $default = ''): string {
            return trim((string)($fuente[$clave] ?? $default));
        };

        $activos = $this->normalizarActivosObjetivo($this->parseListaTexto($obtener($fila, 'activos_objetivo', 'apartamentos|locales|bodegas|proyectos')));
        $tiposFnb = $this->normalizarTiposFnb($this->parseListaTexto($obtener($fila, 'tipos_operacion_fnb', 'mutuos_privados|compra_cartera|anticipos_flujos|financiacion_negocios_inmobiliarios')));

        if (empty($activos)) {
            $activos = ['apartamentos', 'locales', 'bodegas', 'proyectos'];
        }
        if (empty($tiposFnb)) {
            $tiposFnb = ['mutuos_privados', 'compra_cartera', 'anticipos_flujos', 'financiacion_negocios_inmobiliarios'];
        }

        return [
            'nombre' => $obtener($fila, 'nombre', 'Inversiones Inmobiliarias SAS'),
            'accionista_unico' => $obtener($fila, 'accionista_unico', 'Inmobiliaria KC SAS'),
            'tipo_sociedad' => $obtener($fila, 'tipo_sociedad', 'patrimonial'),
            'objetivo_empresa' => $obtener($fila, 'objetivo_empresa', $this->objetivoPorDefecto()),
            'objeto_social' => $obtener($fila, 'objeto_social', $this->objetoSocialDefecto()),
            'capital_autorizado' => $obtener($fila, 'capital_autorizado', '100000000'),
            'capital_suscrito' => $obtener($fila, 'capital_suscrito', '10000000'),
            'capital_pagado' => $obtener($fila, 'capital_pagado', '10000000'),
            'numero_acciones' => $obtener($fila, 'numero_acciones', '10000'),
            'valor_nominal' => $obtener($fila, 'valor_nominal', '1000'),
            'porcentaje_propiedad' => $obtener($fila, 'porcentaje_propiedad', '100'),
            'fecha_creacion' => $obtener($fila, 'fecha_creacion', date('Y-m-d')),
            'costos_anuales_funcionamiento' => $obtener($fila, 'costos_anuales_funcionamiento', '65000000'),
            'estrategia_activos_renta' => (string)$this->aBooleanoCheckbox($obtener($fila, 'estrategia_activos_renta', '1'), 1),
            'estrategia_activos_valorizacion' => (string)$this->aBooleanoCheckbox($obtener($fila, 'estrategia_activos_valorizacion', '1'), 1),
            'estrategia_oportunidades' => (string)$this->aBooleanoCheckbox($obtener($fila, 'estrategia_oportunidades', '1'), 1),
            'estrategia_proyectos_desarrollo' => (string)$this->aBooleanoCheckbox($obtener($fila, 'estrategia_proyectos_desarrollo', '1'), 1),
            'estrategia_participacion_empresas' => (string)$this->aBooleanoCheckbox($obtener($fila, 'estrategia_participacion_empresas', '1'), 1),
            'estrategia_analista' => $obtener($fila, 'estrategia_analista', 'Asignacion de capital por tesis de inversion, con sustentacion tecnica para cada participacion en negocios o activos.'),
            'participaciones_negocios_json' => $this->parseJsonArrayTexto($obtener($fila, 'participaciones_negocios_json', ''), []),
            'participaciones_inmuebles_json' => $this->parseJsonArrayTexto($obtener($fila, 'participaciones_inmuebles_json', ''), []),
            'activos_objetivo' => $activos,
            'porcentaje_minimo_capitalizacion' => $obtener($fila, 'porcentaje_minimo_capitalizacion', '100'),
            'porcentaje_capitalizacion_matriz' => $obtener($fila, 'porcentaje_capitalizacion_matriz', $obtener($fila, 'porcentaje_minimo_capitalizacion', '100')),
            'porcentaje_capitalizacion_subordinada' => $obtener($fila, 'porcentaje_capitalizacion_subordinada', '100'),
            'frecuencia_capitalizacion' => $obtener($fila, 'frecuencia_capitalizacion', 'mensual'),
            'metodo_aporte' => $obtener($fila, 'metodo_aporte', 'futuras_capitalizaciones'),
            'origen_recursos_aporte' => $obtener($fila, 'origen_recursos_aporte', 'matriz'),
            'aporte_mensual_estimado' => $obtener($fila, 'aporte_mensual_estimado', '20000000'),
            'aporte_anual_estimado' => $obtener($fila, 'aporte_anual_estimado', '240000000'),
            'tasa_crecimiento_aporte' => $obtener($fila, 'tasa_crecimiento_aporte', '8'),
            'incluir_capital_inicial' => $this->aBooleanoSiNo($obtener($fila, 'incluir_capital_inicial', 'no'), 'no'),
            'gastos_constitucion_inicial' => $obtener($fila, 'gastos_constitucion_inicial', '0'),
            'gastos_operativos_anio1' => $obtener($fila, 'gastos_operativos_anio1', $obtener($fila, 'costos_anuales_funcionamiento', '65000000')),
            'tasa_crecimiento_gastos' => $obtener($fila, 'tasa_crecimiento_gastos', '5'),
            'horizonte_anios' => $obtener($fila, 'horizonte_anios', '10'),
            'rentabilidad_inmobiliaria' => $obtener($fila, 'rentabilidad_inmobiliaria', '10'),
            'porcentaje_inmobiliario' => $obtener($fila, 'porcentaje_inmobiliario', '70'),
            'activar_fnb' => $this->aBooleanoSiNo($obtener($fila, 'activar_fnb', 'si'), 'si'),
            'nivel_fnb' => $obtener($fila, 'nivel_fnb', 'estructurado'),
            'tasa_fnb' => $obtener($fila, 'tasa_fnb', '12'),
            'rentabilidad_fnb' => $obtener($fila, 'rentabilidad_fnb', $obtener($fila, 'tasa_fnb', '12')),
            'plazo_fnb' => $obtener($fila, 'plazo_fnb', '8'),
            'riesgo_fnb' => $obtener($fila, 'riesgo_fnb', 'medio'),
            'porcentaje_fnb' => $obtener($fila, 'porcentaje_fnb', '30'),
            'rotacion_fnb' => $obtener($fila, 'rotacion_fnb', '2'),
            'tipos_operacion_fnb' => $tiposFnb,
            'politica_fnb' => $obtener($fila, 'politica_fnb', 'Operaciones privadas con recursos propios del grupo.'),
            'estrategia_tributaria' => $obtener($fila, 'estrategia_tributaria', $this->estrategiaTributariaDefecto()),
            'proyecta_traslado_inmuebles' => $this->aBooleanoSiNo($obtener($fila, 'proyecta_traslado_inmuebles', 'no'), 'no'),
            'metodo_traslado' => $obtener($fila, 'metodo_traslado', 'aporte en especie'),
            'fundamento_traslado' => $obtener($fila, 'fundamento_traslado', 'Articulo 319 ET'),
            'inmuebles_traslado' => $obtener($fila, 'inmuebles_traslado', ''),
            'concepto_art_319' => $obtener($fila, 'concepto_art_319', $this->conceptoArt319Defecto()),
            'contabilizacion_aportante' => $obtener($fila, 'contabilizacion_aportante', $this->contabilizacionAportanteDefecto()),
            'contabilizacion_receptora' => $obtener($fila, 'contabilizacion_receptora', $this->contabilizacionReceptoraDefecto()),
            'costo_traslado_empresa' => $obtener($fila, 'costo_traslado_empresa', '0'),
            'gastos_notariales' => $obtener($fila, 'gastos_notariales', '0'),
            'gastos_registro' => $obtener($fila, 'gastos_registro', '0'),
            'documentos_soporte_dian' => $obtener($fila, 'documentos_soporte_dian', $this->documentosSoporteDianDefecto()),
        ];
    }

    private function parseJsonArrayTexto(mixed $valor, array $default = []): array
    {
        if (is_array($valor)) {
            return $valor;
        }

        $texto = trim((string)$valor);
        if ($texto === '') {
            return $default;
        }

        $dec = json_decode($texto, true);
        if (!is_array($dec)) {
            return $default;
        }

        return $dec;
    }

    private function aBooleanoCheckbox(mixed $valor, int $default = 0): int
    {
        $texto = strtolower(trim((string)$valor));
        if ($texto === '') {
            return $default;
        }

        return in_array($texto, ['1', 'si', 's', 'true', 'x', 'yes'], true) ? 1 : 0;
    }

    private function aBooleanoSiNo(mixed $valor, string $default = 'no'): string
    {
        $texto = strtolower(trim((string)$valor));
        if ($texto === '') {
            return $default;
        }

        return in_array($texto, ['1', 'si', 's', 'true', 'x', 'yes'], true) ? 'si' : 'no';
    }

    private function parseListaTexto(?string $texto): array
    {
        $valor = trim((string)$texto);
        if ($valor === '') {
            return [];
        }

        $partes = preg_split('/[|,;]+/', $valor) ?: [];
        $normalizadas = [];

        foreach ($partes as $parte) {
            $item = strtolower(trim((string)$parte));
            if ($item === '') {
                continue;
            }

            $itemUtf = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $item);
            if (is_string($itemUtf) && $itemUtf !== '') {
                $item = $itemUtf;
            }

            $item = preg_replace('/\s+/', '_', $item) ?? '';

            $mapaActivos = ['apartamento' => 'apartamentos', 'apartamentos' => 'apartamentos', 'local' => 'locales', 'locales' => 'locales', 'bodega' => 'bodegas', 'bodegas' => 'bodegas', 'lote' => 'lotes', 'lotes' => 'lotes', 'proyecto' => 'proyectos', 'proyectos' => 'proyectos'];
            $mapaFnb = ['mutuos_privados' => 'mutuos_privados', 'mutuos' => 'mutuos_privados', 'compra_de_cartera' => 'compra_cartera', 'compra_cartera' => 'compra_cartera', 'anticipos_sobre_flujos' => 'anticipos_flujos', 'anticipos_flujos' => 'anticipos_flujos', 'financiacion_de_negocios_inmobiliarios' => 'financiacion_negocios_inmobiliarios', 'financiacion_negocios_inmobiliarios' => 'financiacion_negocios_inmobiliarios', 'inversion_instrumentos_permitidos' => 'inversion_instrumentos_permitidos', 'otros' => 'otros'];

            if (isset($mapaActivos[$item])) {
                $normalizadas[] = $mapaActivos[$item];
                continue;
            }

            if (isset($mapaFnb[$item])) {
                $normalizadas[] = $mapaFnb[$item];
                continue;
            }

            $normalizadas[] = $item;
        }

        return array_values(array_unique($normalizadas));
    }
    private function datosFormularioPorDefecto(?array $empresa): array
    {
        $base = [
            'nombre' => 'Inversiones Inmobiliarias SAS',
            'tipo_sociedad' => 'patrimonial',
            'capital_autorizado' => 100000000,
            'capital_suscrito' => 10000000,
            'capital_pagado' => 10000000,
            'numero_acciones' => 10000,
            'valor_nominal' => 1000,
            'porcentaje_propiedad' => 100,
            'accionista_unico' => 'Inmobiliaria KC SAS',
            'fecha_creacion' => date('Y-m-d'),
            'costos_anuales_funcionamiento' => 65000000,
            'objeto_social' => $this->objetoSocialDefecto(),
            'objetivo_empresa' => $this->objetivoPorDefecto(),
            'estrategia_activos_renta' => 1,
            'estrategia_activos_valorizacion' => 1,
            'estrategia_oportunidades' => 1,
            'estrategia_proyectos_desarrollo' => 1,
            'estrategia_participacion_empresas' => 1,
            'estrategia_analista' => 'Asignacion de capital por tesis de inversion, con sustentacion tecnica para cada participacion en negocios o activos.',
            'porcentaje_minimo_capitalizacion' => 100,
            'porcentaje_capitalizacion_matriz' => 100,
            'porcentaje_capitalizacion_subordinada' => 100,
            'frecuencia_capitalizacion' => 'mensual',
            'metodo_aporte' => 'futuras_capitalizaciones',
            'origen_recursos_aporte' => 'matriz',
            'aporte_mensual_estimado' => 20000000,
            'aporte_anual_estimado' => 240000000,
            'tasa_crecimiento_aporte' => 8,
            'incluir_capital_inicial' => 0,
            'gastos_constitucion_inicial' => 0,
            'gastos_operativos_anio1' => 65000000,
            'tasa_crecimiento_gastos' => 5,
            'rentabilidad_esperada' => 10,
            'horizonte_anios' => 10,
            'activos_objetivo' => ['apartamentos', 'locales', 'bodegas', 'proyectos'],
            'participaciones_negocios_json' => [],
            'participaciones_inmuebles_json' => [],
            'estrategia_tributaria' => $this->estrategiaTributariaDefecto(),
            'proyecta_traslado_inmuebles' => 0,
            'metodo_traslado' => 'aporte en especie',
            'fundamento_traslado' => 'Articulo 319 ET',
            'inmuebles_traslado' => '',
            'concepto_art_319' => $this->conceptoArt319Defecto(),
            'contabilizacion_aportante' => $this->contabilizacionAportanteDefecto(),
            'contabilizacion_receptora' => $this->contabilizacionReceptoraDefecto(),
            'costo_traslado_empresa' => 0,
            'gastos_notariales' => 0,
            'gastos_registro' => 0,
            'documentos_soporte_dian' => $this->documentosSoporteDianDefecto(),
            'capital_proyectado' => 0,
            'activar_fnb' => 1,
            'nivel_fnb' => 'estructurado',
            'tipos_operacion_fnb' => ['mutuos_privados', 'compra_cartera', 'anticipos_flujos', 'financiacion_negocios_inmobiliarios'],
            'tasa_fnb' => 13,
            'plazo_fnb' => 8,
            'riesgo_fnb' => 'medio',
            'porcentaje_fnb' => 30,
            'rotacion_fnb' => 1,
            'politica_fnb' => 'Operaciones privadas con recursos propios o vinculados, sin captacion de recursos del publico.',
            'porcentaje_inmobiliario' => 70,
            'rentabilidad_inmobiliaria' => 10,
            'rentabilidad_ponderada' => 10.9,
            'capital_fnb_anual' => 72000000,
            'capital_inmobiliario_anual' => 168000000,
            'capital_proyectado_fnb' => 0,
            'capital_proyectado_inmobiliario' => 0,
        ];

        if (!$empresa) {
            return $base;
        }

        foreach ($base as $k => $v) {
            if (array_key_exists($k, $empresa) && $empresa[$k] !== null && $empresa[$k] !== '') {
                $base[$k] = $empresa[$k];
            }
        }

        $camposJson = ['activos_objetivo', 'tipos_operacion_fnb', 'participaciones_negocios_json', 'participaciones_inmuebles_json'];
        foreach ($camposJson as $campoJson) {
            $valor = $empresa[$campoJson] ?? null;
            if (is_string($valor) && trim($valor) !== '') {
                $dec = json_decode($valor, true);
                if (is_array($dec)) {
                    $base[$campoJson] = $dec;
                }
            }
        }

        return $base;
    }

    private function generarResumenSocietario(array $empresa): string
    {
        $matriz = trim((string)($empresa['accionista_unico'] ?? 'Inmobiliaria KC SAS'));
        $partes = [];
        $partes[] = 'Se propone constituir ' . ($empresa['nombre'] ?? 'Inversiones Inmobiliarias SAS') . ' como sociedad subordinada de ' . $matriz . '.';
        $partes[] = 'Capital autorizado: ' . formato_moneda($empresa['capital_autorizado'] ?? 0) . ', suscrito: ' . formato_moneda($empresa['capital_suscrito'] ?? 0) . ', pagado: ' . formato_moneda($empresa['capital_pagado'] ?? 0) . '.';
        $partes[] = 'El accionista unico sera ' . ($empresa['accionista_unico'] ?? 'Inmobiliaria KC SAS') . ' con participacion del ' . number_format((float)($empresa['porcentaje_propiedad'] ?? 100), 2, ',', '.') . '%.';
        $partes[] = 'Politica de capitalizacion: matriz ' . number_format((float)($empresa['porcentaje_capitalizacion_matriz'] ?? 100), 2, ',', '.') . '% y subordinada ' . number_format((float)($empresa['porcentaje_capitalizacion_subordinada'] ?? 100), 2, ',', '.') . '% de utilidades netas.';

        if ((int)($empresa['proyecta_traslado_inmuebles'] ?? 0) === 1) {
            $costos = (float)($empresa['costo_traslado_empresa'] ?? 0) + (float)($empresa['gastos_notariales'] ?? 0) + (float)($empresa['gastos_registro'] ?? 0);
            $partes[] = 'Traslado de inmuebles proyectado con fundamento en Articulo 319 ET. Costo total estimado: ' . formato_moneda($costos) . '.';
        }

        $partes[] = 'Objeto social propuesto: ' . (string)($empresa['objeto_social'] ?? '');

        return implode(' ', $partes);
    }

    private function generarSalidaAutomatica(array $empresa): array
    {
        $resumen = trim((string)($empresa['resumen_ejecutivo_auto'] ?? ''));
        if ($resumen === '') {
            $resumen = $this->generarResumenEjecutivo($empresa);
        }

        $impactoTexto = (string)($empresa['impacto_estrategico_auto'] ?? '');
        $impactos = array_filter(array_map('trim', explode("\n", $impactoTexto)));
        if (empty($impactos)) {
            $impactos = $this->impactosEstrategicos();
        }

        $tiposFnb = [];
        if (!empty($empresa['tipos_operacion_fnb']) && is_string($empresa['tipos_operacion_fnb'])) {
            $dec = json_decode($empresa['tipos_operacion_fnb'], true);
            if (is_array($dec)) {
                $tiposFnb = $dec;
            }
        }

        $simuladorMixto = $this->simularEstrategiaMixta(
            (float)($empresa['capital_pagado'] ?? 0),
            (float)($empresa['aporte_anual_estimado'] ?? 0),
            (float)($empresa['tasa_crecimiento_aporte'] ?? 0),
            (float)($empresa['rentabilidad_inmobiliaria'] ?? 0),
            (float)($empresa['tasa_fnb'] ?? 0),
            (float)($empresa['rotacion_fnb'] ?? 0),
            (float)($empresa['porcentaje_inmobiliario'] ?? 100),
            (float)($empresa['porcentaje_fnb'] ?? 0),
            (float)($empresa['gastos_operativos_anio1'] ?? 0),
            (float)($empresa['tasa_crecimiento_gastos'] ?? 0),
            (int)($empresa['incluir_capital_inicial'] ?? 0),
            (float)($empresa['gastos_constitucion_inicial'] ?? 0)
        );

        $matrizGrupo = trim((string)($empresa['accionista_unico'] ?? 'Inmobiliaria KC SAS'));

        return [
            'resumen_ejecutivo' => $resumen,
            'estructura_grupo' => $matrizGrupo . ' -> ' . ($empresa['nombre'] ?? 'Inversiones Inmobiliarias SAS'),
            'impactos' => $impactos,
            'motor_fnb' => [
                'activar_fnb' => ((int)($empresa['activar_fnb'] ?? 0) === 1) ? 'Si' : 'No',
                'nivel_fnb' => ucfirst((string)($empresa['nivel_fnb'] ?? 'basico')),
                'tasa_fnb' => (float)($empresa['tasa_fnb'] ?? 0),
                'riesgo_fnb' => ucfirst((string)($empresa['riesgo_fnb'] ?? 'medio')),
                'rotacion_fnb' => (float)($empresa['rotacion_fnb'] ?? 0),
                'porcentaje_fnb' => (float)($empresa['porcentaje_fnb'] ?? 0),
                'rentabilidad_ponderada' => (float)($empresa['rentabilidad_ponderada'] ?? 0),
                'tipos' => $tiposFnb,
            ],
            'simulador_mixto' => $simuladorMixto,
        ];
    }

    private function generarResumenEjecutivo(array $data): string
    {
        return 'La sociedad sera creada como una empresa patrimonial y de inversion privada, propiedad 100% de la inmobiliaria matriz, con el objetivo de construir un portafolio inmobiliario independiente y complementar su crecimiento mediante una estrategia estructurada de movilidad de capital, orientada a optimizar la liquidez, rotacion y rentabilidad de los recursos.';
    }

    private function impactosEstrategicos(): array
    {
        return ['Separacion de riesgos', 'Construccion de patrimonio', 'Optimizacion tributaria', 'Base para holding futura', 'Optimizacion de liquidez', 'Mayor rotacion del capital', 'Diversificacion de rentabilidad', 'Fortalecimiento patrimonial acelerado'];
    }
    private function proyectarComponente(
        float $capitalInicial,
        float $aporteAnualBase,
        float $tasaCrecimientoAporte,
        float $rentabilidadAnual,
        int $horizonteAnios,
        float $gastoAnualBase = 0,
        float $tasaCrecimientoGastos = 0
    ): float {
        $capital = $capitalInicial;
        $factorAporte = 1 + ($tasaCrecimientoAporte / 100);
        $factorGastos = 1 + ($tasaCrecimientoGastos / 100);
        $aporteAnio = max(0, $aporteAnualBase);
        $gastoAnio = max(0, $gastoAnualBase);

        for ($anio = 1; $anio <= $horizonteAnios; $anio++) {
            // Crecimiento compuesto (exponencial):
            // aporte_anio_n = aporte_anio_(n-1) x (1 + tasa_crecimiento_aporte)
            // gasto_anio_n = gasto_anio_(n-1) x (1 + tasa_crecimiento_gastos)
            if ($anio > 1) {
                $aporteAnio *= $factorAporte;
                $gastoAnio *= $factorGastos;
            }
            $capital = max(0, $capital + $aporteAnio - $gastoAnio);
            $capital *= (1 + ($rentabilidadAnual / 100));
        }

        return round($capital, 2);
    }

    private function simularEstrategiaMixta(
        float $capitalInicial,
        float $aporteAnual,
        float $tasaCrecimientoAporte,
        float $rentabilidadInmobiliaria,
        float $tasaFnb,
        float $rotacionFnb,
        float $porcentajeInmobiliario,
        float $porcentajeFnb,
        float $gastosOperativosAnio1 = 0,
        float $tasaCrecimientoGastos = 0,
        int $incluirCapitalInicial = 0,
        float $gastosConstitucionInicial = 0
    ): array {
        $rentabilidadFnbEfectiva = $tasaFnb * max($rotacionFnb, 0);
        $capitalBase = ($incluirCapitalInicial === 1) ? max(0, $capitalInicial - $gastosConstitucionInicial) : 0;

        $escenarios = [
            'Solo inmobiliario' => ['inmobiliario' => 100, 'fnb' => 0],
            'Solo FNB' => ['inmobiliario' => 0, 'fnb' => 100],
            'Mixto' => ['inmobiliario' => $porcentajeInmobiliario, 'fnb' => $porcentajeFnb],
        ];

        $resultado = [];
        foreach ($escenarios as $nombre => $dist) {
            $rotacionAplicada = ($dist['fnb'] > 0) ? max($rotacionFnb, 0) : 0;
            $rentabilidadAnual = ($rentabilidadInmobiliaria * ($dist['inmobiliario'] / 100)) + ($rentabilidadFnbEfectiva * ($dist['fnb'] / 100));

            $factorAporte = 1 + ($tasaCrecimientoAporte / 100);
            $factorGastos = 1 + ($tasaCrecimientoGastos / 100);
            $capital = $capitalBase;
            $aporteAnio = max(0, $aporteAnual);
            $gastoAnio = max(0, $gastosOperativosAnio1);
            $hitos = [1 => 0.0, 5 => 0.0, 10 => 0.0];

            for ($anio = 1; $anio <= 10; $anio++) {
                // Serie compuesta ano a ano sobre el ultimo valor.
                if ($anio > 1) {
                    $aporteAnio *= $factorAporte;
                    $gastoAnio *= $factorGastos;
                }

                $capital = max(0, $capital + $aporteAnio - $gastoAnio);
                $capital *= (1 + ($rentabilidadAnual / 100));

                if (isset($hitos[$anio])) {
                    $hitos[$anio] = round($capital, 2);
                }
            }

            $resultado[$nombre] = [
                'aporte_anual' => round($aporteAnual, 2),
                'crecimiento_aporte' => round($tasaCrecimientoAporte, 2),
                'rentabilidad_anual' => round($rentabilidadAnual, 2),
                'rotacion_fnb' => round($rotacionAplicada, 2),
                'capital_1' => $hitos[1],
                'capital_5' => $hitos[5],
                'capital_10' => $hitos[10],
            ];
        }

        $recomendacion = 'Solo inmobiliario';
        $mejorCapital = $resultado['Solo inmobiliario']['capital_10'];
        foreach ($resultado as $nombre => $fila) {
            if ($fila['capital_10'] > $mejorCapital) {
                $mejorCapital = $fila['capital_10'];
                $recomendacion = $nombre;
            }
        }

        $alertas = [];
        if ($rentabilidadInmobiliaria <= 0) {
            $alertas[] = 'Debe definir rentabilidad inmobiliaria para simular correctamente.';
        }
        if ($tasaFnb <= 0 || $rotacionFnb <= 0) {
            $alertas[] = 'Debe definir tasa y rotacion FNB para simular correctamente.';
        }

        $resultado['recomendacion'] = ['escenario' => $recomendacion, 'capital_final' => $mejorCapital];
        $resultado['alerta'] = implode(' ', $alertas);

        return $resultado;
    }

    private function normalizarParticipacionesNegocios(array $post): array
    {
        $nombres = (array)($post['participacion_negocio_nombre'] ?? []);
        $tipos = (array)($post['participacion_negocio_tipo'] ?? []);
        $porcentajes = (array)($post['participacion_negocio_porcentaje'] ?? []);
        $valores = (array)($post['participacion_negocio_valor'] ?? []);
        $fechas = (array)($post['participacion_negocio_fecha'] ?? []);
        $sustentos = (array)($post['participacion_negocio_sustento'] ?? []);

        $max = max(count($nombres), count($tipos), count($porcentajes), count($valores), count($fechas), count($sustentos));
        $salida = [];

        for ($i = 0; $i < $max; $i++) {
            $fila = $this->normalizarFilaParticipacion([
                'nombre' => $nombres[$i] ?? '',
                'tipo' => $tipos[$i] ?? '',
                'porcentaje' => $porcentajes[$i] ?? 0,
                'valor_inversion' => $valores[$i] ?? 0,
                'fecha_estimada' => $fechas[$i] ?? '',
                'sustento' => $sustentos[$i] ?? '',
            ]);
            if ($fila !== null) {
                $salida[] = $fila;
            }
        }

        return $salida;
    }

    private function normalizarParticipacionesInmuebles(array $post): array
    {
        $descripciones = (array)($post['participacion_inmueble_descripcion'] ?? []);
        $porcentajes = (array)($post['participacion_inmueble_porcentaje'] ?? []);
        $valores = (array)($post['participacion_inmueble_valor'] ?? []);
        $fechas = (array)($post['participacion_inmueble_fecha'] ?? []);
        $sustentos = (array)($post['participacion_inmueble_sustento'] ?? []);

        $max = max(count($descripciones), count($porcentajes), count($valores), count($fechas), count($sustentos));
        $salida = [];

        for ($i = 0; $i < $max; $i++) {
            $fila = $this->normalizarFilaParticipacion([
                'descripcion_bien' => $descripciones[$i] ?? '',
                'porcentaje_participacion' => $porcentajes[$i] ?? 0,
                'valor_inversion' => $valores[$i] ?? 0,
                'fecha_estimada' => $fechas[$i] ?? '',
                'sustento' => $sustentos[$i] ?? '',
            ]);
            if ($fila !== null) {
                $salida[] = $fila;
            }
        }

        return $salida;
    }
    private function normalizarFilaParticipacion(array $fila): ?array
    {
        $nombre = trim((string)($fila['nombre'] ?? ''));
        $tipo = trim((string)($fila['tipo'] ?? ''));
        $descripcion = trim((string)($fila['descripcion_bien'] ?? ''));
        $sustento = trim((string)($fila['sustento'] ?? ''));

        $porcentaje = numero_seguro($fila['porcentaje'] ?? ($fila['porcentaje_participacion'] ?? 0));
        if ($porcentaje < 0) {
            $porcentaje = 0;
        }

        $valor = numero_seguro($fila['valor_inversion'] ?? 0);
        if ($valor < 0) {
            $valor = 0;
        }

        $fecha = $this->normalizarFechaOpcional((string)($fila['fecha_estimada'] ?? ''));
        $textoPrincipal = $nombre !== '' ? $nombre : $descripcion;
        if ($textoPrincipal === '' && $porcentaje <= 0 && $valor <= 0 && $sustento === '' && $fecha === '') {
            return null;
        }

        $salida = ['valor_inversion' => $valor, 'fecha_estimada' => $fecha, 'sustento' => $sustento];
        if ($nombre !== '' || $tipo !== '' || isset($fila['porcentaje'])) {
            $salida['nombre'] = $nombre;
            $salida['tipo'] = $tipo;
            $salida['porcentaje'] = $porcentaje;
        }
        if ($descripcion !== '' || isset($fila['porcentaje_participacion'])) {
            $salida['descripcion_bien'] = $descripcion;
            $salida['porcentaje_participacion'] = $porcentaje;
        }

        return $salida;
    }

    private function normalizarFechaOpcional(string $fecha): string
    {
        $fecha = trim($fecha);
        if ($fecha === '') {
            return '';
        }

        $ts = strtotime($fecha);
        if ($ts === false) {
            return '';
        }

        return date('Y-m-d', $ts);
    }

    private function normalizarActivosObjetivo(array $activos): array
    {
        $permitidos = ['apartamentos', 'locales', 'bodegas', 'lotes', 'proyectos'];
        $salida = [];

        foreach ($activos as $activo) {
            $valor = trim((string)$activo);
            if ($valor !== '' && in_array($valor, $permitidos, true)) {
                $salida[] = $valor;
            }
        }

        return array_values(array_unique($salida));
    }

    private function normalizarTiposFnb(array $tipos): array
    {
        $permitidos = ['mutuos_privados', 'compra_cartera', 'anticipos_flujos', 'financiacion_negocios_inmobiliarios', 'inversion_instrumentos_permitidos', 'otros'];
        $salida = [];
        foreach ($tipos as $tipo) {
            $valor = trim((string)$tipo);
            if ($valor !== '' && in_array($valor, $permitidos, true)) {
                $salida[] = $valor;
            }
        }

        return array_values(array_unique($salida));
    }

    private function normalizarHojaActual(string $valor): string
    {
        $permitidas = ['hoja-1', 'hoja-2', 'hoja-3', 'hoja-4'];
        return in_array($valor, $permitidas, true) ? $valor : 'hoja-1';
    }

    private function normalizarTipoSociedad(string $valor): string
    {
        $permitidos = ['patrimonial', 'operativa', 'mixta'];
        return in_array($valor, $permitidos, true) ? $valor : 'patrimonial';
    }

    private function normalizarFrecuencia(string $valor): string
    {
        $permitidos = ['mensual', 'trimestral', 'anual'];
        return in_array($valor, $permitidos, true) ? $valor : 'mensual';
    }

    private function normalizarMetodoAporte(string $valor): string
    {
        $permitidos = ['capital_directo', 'futuras_capitalizaciones'];
        return in_array($valor, $permitidos, true) ? $valor : 'futuras_capitalizaciones';
    }

    private function normalizarOrigenRecursosAporte(string $valor): string
    {
        $permitidos = ['matriz', 'subordinada', 'mixto'];
        return in_array($valor, $permitidos, true) ? $valor : 'matriz';
    }

    private function normalizarNivelFnb(string $valor): string
    {
        $permitidos = ['basico', 'estructurado'];
        return in_array($valor, $permitidos, true) ? $valor : 'basico';
    }

    private function normalizarRiesgoFnb(string $valor): string
    {
        $permitidos = ['bajo', 'medio', 'alto'];
        return in_array($valor, $permitidos, true) ? $valor : 'medio';
    }

    private function objetivoPorDefecto(): string
    {
        return 'Construccion de patrimonio inmobiliario, inversion en activos de renta y valorizacion, y consolidacion de un portafolio inmobiliario empresarial independiente de la operacion.';
    }

    private function estrategiaTributariaDefecto(): string
    {
        return 'La sociedad se estructurara para recibir aportes de capital de la inmobiliaria matriz, evitando distribucion de dividendos y optimizando la carga tributaria mediante capitalizacion de utilidades.';
    }

    private function conceptoArt319Defecto(): string
    {
        return 'El articulo 319 del Estatuto Tributario contempla, bajo requisitos legales y de sustancia, la neutralidad fiscal en aportes en especie a sociedades nacionales. La aplicacion concreta debe validarse con asesoria tributaria especializada.';
    }

    private function contabilizacionAportanteDefecto(): string
    {
        return 'Empresa aportante: Debito en inversion en subordinada y credito en propiedad de inversion (o activo trasladado). Los costos del traslado se registran como gasto o mayor valor de inversion segun politica contable.';
    }

    private function contabilizacionReceptoraDefecto(): string
    {
        return 'Empresa receptora: Debito en propiedad de inversion (o activo recibido) y credito en aportes para futuras capitalizaciones o capital social segun formalizacion societaria.';
    }

    private function documentosSoporteDianDefecto(): string
    {
        return 'Acta de asamblea; reforma estatutaria; avaluos tecnicos; escritura publica; certificados de tradicion y libertad; soportes de registro e impuestos; comprobantes contables de ambas empresas; soportes tributarios del Art. 319 ET.';
    }

    private function objetoSocialDefecto(): string
    {
        return "La sociedad tendra como objeto principal la construccion, administracion y crecimiento de un portafolio patrimonial inmobiliario y financiero, orientado a la generacion de valor sostenible en el mediano y largo plazo.\n\n"
            . "Para el cumplimiento de este proposito, la sociedad podra:\n\n"
            . "1. Adquirir, administrar, arrendar, enajenar y explotar bienes inmuebles propios, destinados a renta y valorizacion.\n"
            . "2. Participar en proyectos inmobiliarios, sociedades y vehiculos de inversion relacionados con el sector.\n"
            . "3. Gestionar eficientemente los recursos de la sociedad mediante operaciones financieras privadas con recursos propios.\n"
            . "4. Optimizar la rentabilidad del capital disponible bajo esquemas FNB sin captacion masiva del publico.\n"
            . "5. Administrar portafolios de inversion propios, optimizando liquidez, rotacion y rentabilidad.\n"
            . "6. Recibir aportes de capital de su sociedad matriz y ejecutar capitalizacion progresiva.\n"
            . "7. Realizar aportes en especie, incluyendo bienes inmuebles, conforme a la normatividad vigente.\n\n"
            . "Paragrafo:\n"
            . "Todas las actividades financieras se desarrollaran exclusivamente con recursos propios o de partes vinculadas, bajo esquemas privados y sin captacion no autorizada.";
    }
}


