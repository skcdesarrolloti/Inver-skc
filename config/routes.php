<?php

declare(strict_types=1);

/**
 * Tabla de rutas: ?ruta=<clave> => [Controlador, metodo, argumentos opcionales].
 * index.php la consulta para despachar cada peticion.
 */
return [
    // AuthController
    'login' => [AuthController::class, 'mostrarLogin'],
    'procesar-login' => [AuthController::class, 'procesarLogin'],
    'logout' => [AuthController::class, 'cerrarSesion'],
    'gestion-usuarios' => [AuthController::class, 'gestionUsuarios'],
    'crear-usuario' => [AuthController::class, 'crearUsuario'],
    'actualizar-usuario' => [AuthController::class, 'actualizarUsuario'],
    'eliminar-usuario' => [AuthController::class, 'eliminarUsuario'],

    // DashboardController
    'dashboard' => [DashboardController::class, 'index'],

    // EmpresaController
    'empresa-inversiones' => [EmpresaController::class, 'index'],
    'guardar-empresa' => [EmpresaController::class, 'guardar'],
    'descargar-plantilla-empresa' => [EmpresaController::class, 'descargarPlantillaExcel'],
    'importar-empresa-excel' => [EmpresaController::class, 'importarExcel'],

    // CapitalOptimoController
    'capital-optimo' => [CapitalOptimoController::class, 'index'],

    // ProyectosController
    'proyectos' => [ProyectosController::class, 'index'],
    'proyectos-form' => [ProyectosController::class, 'form'],
    'proyectos-store' => [ProyectosController::class, 'store'],
    'proyectos-rapido-store' => [ProyectosController::class, 'storeRapidoJson'],
    'proyectos-edit' => [ProyectosController::class, 'edit'],
    'proyectos-update' => [ProyectosController::class, 'update'],
    'proyectos-autosave' => [ProyectosController::class, 'autosave'],
    'proyectos-planos-leer' => [ProyectosController::class, 'leerPdfPlano'],
    'proyectos-planos-leer-test' => [ProyectosController::class, 'planosLeerDiagnostico'],
    'proyectos-delete' => [ProyectosController::class, 'delete'],
    'proyectos-show' => [ProyectosController::class, 'show'],
    'proyectos-calcular' => [ProyectosController::class, 'calcular'],
    'proyectos-residual' => [ProyectosController::class, 'residual'],
    'proyectos-config' => [ProyectosController::class, 'config'],
    'proyectos-config-guardar' => [ProyectosController::class, 'configGuardar'],
    'proyectos-config-eliminar' => [ProyectosController::class, 'configEliminar'],
    'proyectos-catalogos' => [ProyectosController::class, 'catalogos'],
    'proyectos-catalogos-guardar' => [ProyectosController::class, 'catalogosGuardar'],
    'proyectos-catalogos-eliminar' => [ProyectosController::class, 'catalogosEliminar'],
    'proyectos-estimar-costos-legales' => [ProyectosController::class, 'estimarCostosLegales'],
    'proyectos-documento-normativo-analizar' => [ProyectosController::class, 'analizarDocumentoNormativo'],

    // ValoracionPropuestasController
    'valoracion-propuestas' => [ValoracionPropuestasController::class, 'index'],
    'valoracion-propuestas-guardar' => [ValoracionPropuestasController::class, 'guardar'],
    'valoracion-propuestas-autosave' => [ValoracionPropuestasController::class, 'autosave'],
    'valoracion-propuestas-master-catalog' => [ValoracionPropuestasController::class, 'masterCatalog'],
    'valoracion-propuestas-master-preview' => [ValoracionPropuestasController::class, 'masterPreview'],
    'valoracion-propuestas-academia' => [ValoracionPropuestasController::class, 'academiaConcepto'],

    // OperacionesEstructuradasController
    'operaciones-estructuradas' => [OperacionesEstructuradasController::class, 'index'],
    'operaciones-estructuradas-form' => [OperacionesEstructuradasController::class, 'form'],
    'operaciones-estructuradas-store' => [OperacionesEstructuradasController::class, 'store'],
    'operaciones-estructuradas-show' => [OperacionesEstructuradasController::class, 'show'],
    'operaciones-estructuradas-edit' => [OperacionesEstructuradasController::class, 'edit'],
    'operaciones-estructuradas-update' => [OperacionesEstructuradasController::class, 'update'],
    'operaciones-estructuradas-duplicar' => [OperacionesEstructuradasController::class, 'duplicar'],
    'operaciones-estructuradas-archivar' => [OperacionesEstructuradasController::class, 'archivar'],
    'operaciones-estructuradas-config' => [OperacionesEstructuradasController::class, 'config'],
    'operaciones-estructuradas-config-guardar' => [OperacionesEstructuradasController::class, 'configGuardar'],
    'operaciones-estructuradas-config-eliminar' => [OperacionesEstructuradasController::class, 'configEliminar'],
    'operaciones-estructuradas-proyectos-json' => [OperacionesEstructuradasController::class, 'proyectosJson'],
    'operaciones-estructuradas-participante-form' => [OperacionesEstructuradasController::class, 'participanteForm'],
    'operaciones-estructuradas-participante-store' => [OperacionesEstructuradasController::class, 'participanteStore'],
    'operaciones-estructuradas-participante-show' => [OperacionesEstructuradasController::class, 'participanteShow'],
    'operaciones-estructuradas-participante-edit' => [OperacionesEstructuradasController::class, 'participanteEdit'],
    'operaciones-estructuradas-participante-update' => [OperacionesEstructuradasController::class, 'participanteUpdate'],
    'operaciones-estructuradas-participante-inactivar' => [OperacionesEstructuradasController::class, 'participanteInactivar'],
    'operaciones-estructuradas-financiacion-guardar' => [OperacionesEstructuradasController::class, 'financiacionGuardar'],
    'operaciones-estructuradas-financiacion-actualizar-proyecto' => [OperacionesEstructuradasController::class, 'financiacionActualizarProyecto'],
    'operaciones-estructuradas-modelo-operador-guardar' => [OperacionesEstructuradasController::class, 'modeloOperadorGuardar'],

    // PatrimonialController
    'gestion-patrimonial' => [PatrimonialController::class, 'index'],
    'patrimonial-guardar' => [PatrimonialController::class, 'guardar'],
    'patrimonial-calcular' => [PatrimonialController::class, 'calcular'],
    'patrimonial-guardar-configuracion' => [PatrimonialController::class, 'guardarConfiguracion'],
    'patrimonial-guardar-borrador' => [PatrimonialController::class, 'guardarBorrador'],
    'patrimonial-calcular-borrador' => [PatrimonialController::class, 'calcularDesdeBorrador'],
    'patrimonial-listar' => [PatrimonialController::class, 'listar'],
    'patrimonial-detalle' => [PatrimonialController::class, 'detalle'],
    'patrimonial-resultados' => [PatrimonialController::class, 'resultados'],
    'patrimonial-descargar-plantilla-maestro' => [PatrimonialController::class, 'descargarPlantillaMaestroCsv'],
    'patrimonial-importar-maestro' => [PatrimonialController::class, 'importarMaestroCsv'],
    'patrimonial-sync-maestro-web' => [PatrimonialController::class, 'sincronizarMaestroWeb'],
    'patrimonial-estimar-costos-adquisicion' => [PatrimonialController::class, 'estimarCostosAdquisicion'],
    'patrimonial-obtener-inmueble' => [PatrimonialController::class, 'obtenerInmuebleDatos'],
    'patrimonial-residual-experto' => [PatrimonialController::class, 'residualExperto'],
    'patrimonial-residual-crear' => [PatrimonialController::class, 'crearResidualExperto'],

    // ValuatoriaController
    'valuatoria-avaluo-posesion' => [ValuatoriaController::class, 'avaluoPosesion'],
    'valuatoria-modelos-multicriterio-critic' => [ValuatoriaController::class, 'modelosMulticriterioCritic'],
    'valuatoria-definicion-sujeto-comparables' => [ValuatoriaController::class, 'definicionSujetoComparables'],
    'valuatoria-definicion-sujeto-comparables-v2' => [ValuatoriaController::class, 'definicionSujetoComparablesV2'],
    'valuatoria-caracterizacion-sector-entorno' => [ValuatoriaController::class, 'caracterizacionSectorEntorno'],
    'valuatoria-caracterizacion-sector-entorno-guardar-barrio' => [ValuatoriaController::class, 'guardarBarrioCaracterizacionSector'],
    'valuatoria-caracterizacion-sector-entorno-guardar-seccion' => [ValuatoriaController::class, 'guardarSeccionCaracterizacionSector'],
    'valuatoria-identificacion-caracteristicas-juridicas' => [ValuatoriaController::class, 'identificacionCaracteristicasJuridicas'],
    'valuatoria-identificacion-caracteristicas-juridicas-analizar' => [ValuatoriaController::class, 'analizarIdentificacionCaracteristicasJuridicas'],
    'valuatoria-identificacion-caracteristicas-juridicas-analizar-texto' => [ValuatoriaController::class, 'analizarTextoIdentificacionCaracteristicasJuridicas'],
    'valuatoria-identificacion-caracteristicas-juridicas-guardar-borrador' => [ValuatoriaController::class, 'guardarBorradorIdentificacionCaracteristicasJuridicas'],
    'valuatoria-identificacion-caracteristicas-juridicas-buscar-matricula' => [ValuatoriaController::class, 'buscarMatriculaIdentificacionCaracteristicasJuridicas'],
    'valuatoria-identificacion-caracteristicas-juridicas-eliminar-matricula' => [ValuatoriaController::class, 'eliminarMatriculaIdentificacionCaracteristicasJuridicas'],
    'valuatoria-identificacion-caracteristicas-juridicas-diagnostico' => [ValuatoriaController::class, 'diagnosticoIdentificacionCaracteristicasJuridicas'],
    'valuatoria-identificacion-caracteristicas-juridicas-diagnostico-log' => [ValuatoriaController::class, 'diagnosticoLogIdentificacionCaracteristicasJuridicas'],
    'valuatoria-caracteristicas-agrupacion-ph' => [ValuatoriaController::class, 'caracteristicasAgrupacionPh'],
    'valuatoria-caracteristicas-agrupacion-ph-analizar' => [ValuatoriaController::class, 'analizarCaracteristicasAgrupacionPh'],
    'valuatoria-caracteristicas-agrupacion-ph-analizar-texto' => [ValuatoriaController::class, 'analizarTextoCaracteristicasAgrupacionPh'],
    'valuatoria-caracteristicas-agrupacion-ph-guardar-borrador' => [ValuatoriaController::class, 'guardarBorradorCaracteristicasAgrupacionPh'],
    'valuatoria-caracteristicas-agrupacion-ph-buscar' => [ValuatoriaController::class, 'buscarCaracteristicasAgrupacionPh'],
    'valuatoria-caracteristicas-agrupacion-ph-eliminar' => [ValuatoriaController::class, 'eliminarCaracteristicasAgrupacionPh'],
    'valuatoria-definicion-sujeto-comparables-guardar-borrador' => [ValuatoriaController::class, 'guardarBorradorDefinicionSujetoComparables'],
    'valuatoria-definicion-sujeto-comparables-listar-consecutivos' => [ValuatoriaController::class, 'listarConsecutivosDefinicionSujetoComparables'],
    'valuatoria-definicion-sujeto-comparables-cargar-consecutivo' => [ValuatoriaController::class, 'cargarConsecutivoDefinicionSujetoComparables'],
    'valuatoria-definicion-sujeto-comparables-eliminar-consecutivo' => [ValuatoriaController::class, 'eliminarConsecutivoDefinicionSujetoComparables'],
    'valuatoria-definicion-sujeto-comparables-exportar-docx' => [ValuatoriaController::class, 'exportarDocxDefinicionSujetoComparables'],
    'valuatoria-informe-tecnico-avaluo' => [ValuatoriaController::class, 'informeTecnicoAvaluo'],
    'valuatoria-valoracion-cualitativa' => [ValuatoriaController::class, 'valoracionCualitativa'],
    'valuatoria-valoracion-cualitativa-guardar-variables' => [ValuatoriaController::class, 'guardarVariablesValoracionCualitativa'],
    'valuatoria-valoracion-cualitativa-guardar-subfactores' => [ValuatoriaController::class, 'guardarSubfactoresValoracionCualitativa'],
    'valuatoria-valoracion-cualitativa-guardar-peritos' => [ValuatoriaController::class, 'guardarPeritosValoracionCualitativa'],
    'valuatoria-valoracion-cualitativa-guardar-calificacion' => [ValuatoriaController::class, 'guardarCalificacionValoracionCualitativa'],
    'valuatoria-valoracion-cualitativa-limpiar-calificaciones' => [ValuatoriaController::class, 'limpiarCalificacionesValoracionCualitativa'],
    'valuatoria-valoracion-cualitativa-guardar-calificacion-subfactores' => [ValuatoriaController::class, 'guardarCalificacionSubfactoresValoracionCualitativa'],
    'valuatoria-valoracion-cualitativa-limpiar-calificaciones-subfactores' => [ValuatoriaController::class, 'limpiarCalificacionesSubfactoresValoracionCualitativa'],
    'valuatoria-valoracion-cualitativa-guardar-entregable' => [ValuatoriaController::class, 'guardarEntregableValoracionCualitativa'],
    'valuatoria-avaluo-posesion-guardar-escala-absoluta' => [ValuatoriaController::class, 'guardarEscalaAbsolutaPosesion'],
    'valuatoria-avaluo-posesion-guardar-resultado' => [ValuatoriaController::class, 'guardarResultadoPosesion'],
    'valuatoria-avaluo-posesion-guardar-informe' => [ValuatoriaController::class, 'guardarInformePosesion'],
    'valuatoria-avaluo-posesion-v1' => [ValuatoriaController::class, 'avaluoPosesionV1'],
    'valuatoria-avaluo-posesion-guardar-borrador' => [ValuatoriaController::class, 'guardarBorradorAvaluoPosesion'],
    'valuatoria-avaluo-posesion-set-avaluo-referencia' => [ValuatoriaController::class, 'setAvaluoReferenciaAvaluoPosesion'],
    'valuatoria-avaluo-posesion-crear-avaluo-rapido' => [ValuatoriaController::class, 'crearAvaluoRapidoAvaluoPosesion'],
    'valuatoria-avaluo-posesion-buscar-avaluo' => [ValuatoriaController::class, 'buscarAvaluoAvaluoPosesion'],
    'valuatoria-avaluo-posesion-actualizar-avaluo' => [ValuatoriaController::class, 'actualizarAvaluoRapidoAvaluoPosesion'],
    'valuatoria-avaluo-posesion-eliminar-avaluo' => [ValuatoriaController::class, 'eliminarAvaluoReferenciaAvaluoPosesion'],
    'valuatoria-avaluo-posesion-reset-completo' => [ValuatoriaController::class, 'resetCompletoAvaluoPosesion'],
    'valuatoria-avaluo-posesion-inicializar-demo' => [ValuatoriaController::class, 'inicializarDemoAvaluoPosesion'],
    'valuatoria-avaluo-posesion-subir-checklist-documental' => [ValuatoriaController::class, 'subirChecklistDocumentalAvaluoPosesion'],
    'valuatoria-avaluo-posesion-eliminar-checklist-documental' => [ValuatoriaController::class, 'eliminarChecklistDocumentalAvaluoPosesion'],
    'valuatoria-avaluo-posesion-subir-raad-perito' => [ValuatoriaController::class, 'subirRaadPeritosResponsables'],
    'valuatoria-avaluo-posesion-guardar-consultor' => [ValuatoriaController::class, 'guardarConsultorAvaluoPosesion'],
    'valuatoria-avaluo-posesion-eliminar-consultor' => [ValuatoriaController::class, 'eliminarConsultorAvaluoPosesion'],
    'valuatoria-avaluo-posesion-listar-consultores' => [ValuatoriaController::class, 'listarConsultoresAvaluoPosesion'],
    'valuatoria-avaluo-posesion-guardar-contexto' => [ValuatoriaController::class, 'guardarContextoAvaluoPosesion'],
    'valuatoria-avaluo-posesion-cargar-contexto' => [ValuatoriaController::class, 'cargarContextoAvaluoPosesion'],
    'valuatoria-avaluo-posesion-v1-guardar-borrador' => [ValuatoriaController::class, 'guardarBorradorAvaluoPosesionV1'],
    'valuatoria-avaluo-posesion-analizar-documento' => [ValuatoriaController::class, 'analizarDocumentoAvaluoPosesion'],
    'valuatoria-avaluos-urbanos' => [ValuatoriaController::class, 'avaluosUrbanos'],
    'valuatoria-avaluos-urbanos-guardar-borrador' => [ValuatoriaController::class, 'guardarBorradorAvaluosUrbanos'],
    'valuatoria-avaluos-urbanos-subir-foto-comparable' => [ValuatoriaController::class, 'subirFotoComparableAvaluoUrbano'],
    'valuatoria-avaluos-urbanos-importar-foto-url' => [ValuatoriaController::class, 'importarFotoComparableDesdeUrlAvaluoUrbano'],
    'valuatoria-avaluos-urbanos-subir-foto-sujeto' => [ValuatoriaController::class, 'subirFotoSujetoAvaluoUrbano'],
    'valuatoria-avaluos-urbanos-importar-foto-sujeto-url' => [ValuatoriaController::class, 'importarFotoSujetoDesdeUrlAvaluoUrbano'],
    'valuatoria-avaluos-urbanos-eliminar-foto-sujeto' => [ValuatoriaController::class, 'eliminarFotoSujetoAvaluoUrbano'],
    'valuatoria-avaluos-urbanos-actualizar-rotulo-foto-sujeto' => [ValuatoriaController::class, 'actualizarRotuloFotoSujetoAvaluoUrbano'],
    'valuatoria-avaluos-urbanos-guardar-sispac-personalizado' => [ValuatoriaController::class, 'guardarSispacPersonalizado'],
    'valuatoria-avaluos-urbanos-eliminar-sispac-personalizado' => [ValuatoriaController::class, 'eliminarSispacPersonalizado'],

    // CreditoPrivadoController
    'credito-privado' => [CreditoPrivadoController::class, 'index'],
    'documento-credito' => [CreditoPrivadoController::class, 'documento'],
    'cotizacion-credito' => [CreditoPrivadoController::class, 'cotizacion'],
    'exportar-reporte-contable-credito' => [CreditoPrivadoController::class, 'exportarReporteContable'],

    // ControlDocumentalController
    'control-documental-pagare' => [ControlDocumentalController::class, 'index'],
    'descargar-documento-expediente' => [ControlDocumentalController::class, 'descargarDocumento'],
    'webhook-firma-digital' => [ControlDocumentalController::class, 'webhookFirmaDigital'],

    // SimuladorController
    'simulador' => [SimuladorController::class, 'index'],

    // ProyeccionController
    'proyeccion' => [ProyeccionController::class, 'index'],

    // InformeController
    'informe-gri' => [InformeController::class, 'index'],
    'guardar-informe-gri' => [InformeController::class, 'guardar'],
    'vista-previa-informe' => [InformeController::class, 'preview'],
    'imprimir-informe' => [InformeController::class, 'imprimir'],

    // PlaceholderController
    'modulo-contable' => [PlaceholderController::class, 'mostrar', [
        'Contabilidad basica del grupo',
        'Modulo preparado para registrar aportes a subordinadas, futuras capitalizaciones y traslados en especie con enfoque pedagogico.',
    ]],
    'traslado-inmuebles' => [PlaceholderController::class, 'mostrar', [
        'Traslado de inmuebles',
        'Modulo listo para construir comparativos entre venta y aporte en especie bajo articulo 319 ET.',
    ]],
    'documentos' => [PlaceholderController::class, 'mostrar', [
        'Documentos automaticos',
        'Generador de propuestas de asamblea, politica de capitalizacion, estatutos y resumen ejecutivo para accionistas.',
    ]],

    // ConfiguracionController
    'configuracion' => [ConfiguracionController::class, 'index'],
    'config-creditos' => [ConfiguracionController::class, 'index'],
    'config-patrimonial' => [ConfiguracionController::class, 'index'],
    'guardar-configuracion' => [ConfiguracionController::class, 'index'],
];
