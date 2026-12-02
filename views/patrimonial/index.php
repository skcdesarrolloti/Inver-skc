<?php
$evaluaciones = $evaluaciones ?? [];
$detalle = $evaluacionDetalle ?? null;
$resultados = $resultadosDetalle ?? null;
$resumen = $resumenPatrimonial ?? ['total' => 0, 'recomendadas_invertir' => 0, 'vpn_positivo' => 0, 'valor_portafolio' => 0];
$config = $configPatrimonial ?? [];
$catalogos = $catalogosPatrimonial ?? [];
$capitulos = $capitulosPatrimonial ?? [];
$seccionActiva = (string)($seccionPatrimonialActiva ?? 'operacion');
$borrador = $borradorPatrimonial ?? [];
$flujo = $flujoPatrimonial ?? [];
$importancias = $importanciasPatrimonial ?? [];
$paramGastos = $paramGastosPatrimonial ?? [];
$ipcSync = is_array($ipcSyncPatrimonial ?? null) ? (array)$ipcSyncPatrimonial : [];
$syncInmueblesUltimaOkAt = trim((string)($syncInmueblesUltimaOkAtPatrimonial ?? ''));
$syncInmueblesUltimoResultado = trim((string)($syncInmueblesUltimoResultadoPatrimonial ?? ''));
$syncClientesUltimaOkAt = trim((string)($syncClientesUltimaOkAtPatrimonial ?? ''));
$syncClientesUltimoResultado = trim((string)($syncClientesUltimoResultadoPatrimonial ?? ''));
$syncClientesUltimoError = trim((string)($syncClientesUltimoErrorPatrimonial ?? ''));

$academia = [];
foreach ($capitulos as $capitulo) {
  $idCap = (string)($capitulo['id'] ?? '');
  if ($idCap !== '') {
    $academia[$idCap] = (string)($capitulo['texto'] ?? '');
  }
}

$tiposActivo = (array)($catalogos['tipos_activo'] ?? []);
$categorias = (array)($catalogos['categorias'] ?? []);
$usos = (array)($catalogos['usos'] ?? []);
$ciudades = (array)($catalogos['ciudades'] ?? []);
$frecuencias = (array)($catalogos['frecuencias'] ?? []);
$objetivosInversion = (array)($catalogos['objetivos_inversion'] ?? []);
$perfilesRiesgo = (array)($catalogos['perfiles_riesgo'] ?? []);
$prioridadesDecision = (array)($catalogos['prioridades_decision'] ?? []);
$fuentesValorComercial = (array)($catalogos['fuentes_valor_comercial'] ?? []);
$estadosOcupacionales = (array)($catalogos['estados_ocupacionales'] ?? []);
$pertenenciaPhCatalogo = (array)($catalogos['pertenencia_ph'] ?? []);
$gastosOperativosCatalogo = (array)($catalogos['gastos_operativos'] ?? []);
$plantillasGastoCatalogo = (array)($catalogos['plantillas_gasto'] ?? []);
$plantillasGastoMapa = (array)($catalogos['plantillas_gasto_mapa'] ?? []);
$clientesContextoPatrimonial = (array)($clientesPatrimonialContexto ?? []);
$inmueblesContextoPatrimonial = (array)($inmueblesPatrimonialContexto ?? []);
$origenContextoPatrimonial = (string)($origenContextoPatrimonial ?? 'sistema');
$resumenMaestroPatrimonial = (array)($resumenMaestroPatrimonial ?? []);
$usarMaestroClientesPatrimonial = (bool)($usarMaestroClientesPatrimonial ?? false);
$usarMaestroInmueblesPatrimonial = (bool)($usarMaestroInmueblesPatrimonial ?? false);
if ($tiposActivo === []) {
  $tiposActivo = ['Inmueble'];
}
if ($categorias === []) {
  $categorias = ['Residencial'];
}
if ($usos === []) {
  $usos = ['Renta'];
}
if ($ciudades === []) {
  $ciudades = ['Bogota'];
}
if ($frecuencias === []) {
  $frecuencias = ['mensual'];
}
if ($objetivosInversion === []) {
  $objetivosInversion = [
    ['codigo' => 'renta', 'etiqueta' => 'Renta', 'ayuda' => 'Prioriza flujo periodico por arrendamientos y estabilidad mensual de caja.'],
  ];
}
if ($perfilesRiesgo === []) {
  $perfilesRiesgo = [
    ['codigo' => 'moderado', 'etiqueta' => 'Moderado', 'ayuda' => 'Balancea retorno esperado y control de riesgo.'],
  ];
}
if ($prioridadesDecision === []) {
  $prioridadesDecision = [
    ['codigo' => 'rentabilidad', 'etiqueta' => 'Rentabilidad', 'ayuda' => 'La decision se orienta a maximizar VPN, TIR y ROI.'],
  ];
}
if ($fuentesValorComercial === []) {
  $fuentesValorComercial = [
    ['codigo' => 'avaluo_externo', 'etiqueta' => 'Avaluo externo', 'ayuda' => 'Valor soportado por avaluador independiente o firma especializada.'],
  ];
}
if ($estadosOcupacionales === []) {
  $estadosOcupacionales = [
    ['codigo' => 'ocupado_total', 'etiqueta' => 'Ocupado 100%', 'ayuda' => 'Activo con ocupacion plena y estabilidad operativa.'],
  ];
}
if ($pertenenciaPhCatalogo === []) {
  $pertenenciaPhCatalogo = [
    ['codigo' => 'si', 'etiqueta' => 'Pertenece a PH', 'ayuda' => 'Aplica area privada.'],
    ['codigo' => 'no', 'etiqueta' => 'No pertenece a PH', 'ayuda' => 'No aplica area privada.'],
  ];
}
if ($gastosOperativosCatalogo === []) {
  $gastosOperativosCatalogo = [
    ['codigo' => 'servicios_no_recuperables', 'etiqueta' => 'Servicios no recuperables', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 1.0, 'ayuda' => 'Servicios publicos o cuotas que no se trasladan al arrendatario.'],
  ];
}
if ($plantillasGastoCatalogo === []) {
  $plantillasGastoCatalogo = [
    ['codigo' => 'general_mixto', 'etiqueta' => 'General mixto', 'tipos' => ['*'], 'descripcion' => 'Plantilla general para activos sin tipologia especifica.'],
  ];
}
if (!is_array($plantillasGastoMapa) || $plantillasGastoMapa === []) {
  $plantillasGastoMapa = [];
}

$valor = static function (string $clave, mixed $default = '') use ($borrador): mixed {
  return array_key_exists($clave, $borrador) ? $borrador[$clave] : $default;
};
$formatoMilesEntero = static function (mixed $numero): string {
  return number_format((float)$numero, 0, ',', '.');
};
$formatoFechaHora = static function (string $fechaHora): string {
  $v = trim($fechaHora);
  if ($v === '') {
    return '';
  }
  try {
    $dt = new DateTime($v);
    return $dt->format('d/m/Y H:i');
  } catch (Throwable) {
    return $v;
  }
};

$ayudaCatalogoSeleccionada = static function (array $items, string $codigoActual): string {
  foreach ($items as $item) {
    if ((string)($item['codigo'] ?? '') === $codigoActual) {
      $ayuda = trim((string)($item['ayuda'] ?? ''));
      if ($ayuda !== '') {
        return $ayuda;
      }
    }
  }
  foreach ($items as $item) {
    $ayuda = trim((string)($item['ayuda'] ?? ''));
    if ($ayuda !== '') {
      return $ayuda;
    }
  }
  return 'Sin descripcion academica configurada para esta opcion.';
};

$faltantes = (array)($flujo['faltantes_calculo'] ?? []);
$listoCalculo = $faltantes === [];
?>

<section class="card border-0 shadow-sm mb-4" id="patrimonial-academia">
  <div class="card-body p-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
      <div>
        <h2 class="h5 mb-1">Gestion Patrimonial - flujo de calculo</h2>
        <?php if ($seccionActiva !== 'cap2'): ?>
          <p class="small text-secondary mb-0">Primero se diligencian capitulos 1 a 4. La evaluacion final queda en la hoja 5.</p>
        <?php endif; ?>
      </div>
      <a class="btn btn-sm btn-outline-primary" href="<?= e(ruta_url('config-patrimonial', ['seccion_config' => 'cfg-patrimonial'])) ?>#cfg-patrimonial">
        <i class="bi bi-gear"></i> Config patrimonial
      </a>
    </div>
    <?php if (!in_array($seccionActiva, ['cap1', 'cap2'], true)): ?>
      <div class="row g-2 mt-3">
        <div class="col-6 col-lg-3">
          <div class="border rounded p-2"><small>Evaluaciones</small>
            <div class="fw-bold"><?= e((string)$resumen['total']) ?></div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="border rounded p-2"><small>Recomendadas invertir</small>
            <div class="fw-bold text-success"><?= e((string)$resumen['recomendadas_invertir']) ?></div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="border rounded p-2"><small>VPN positivo</small>
            <div class="fw-bold text-primary"><?= e((string)$resumen['vpn_positivo']) ?></div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="border rounded p-2"><small>Valor portafolio</small>
            <div class="fw-bold"><?= e(formato_moneda($resumen['valor_portafolio'] ?? 0)) ?></div>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php
$capituloCard = static function (string $capId, string $titulo) use ($importancias, $academia): void {
  $importancia = trim((string)($importancias[$capId] ?? ''));
  $textoAcademia = trim((string)($academia[$capId] ?? ''));
?>
  <div class="card-header bg-white border-0 pt-4 px-4">
    <h3 class="h6 mb-1"><?= e($titulo) ?></h3>
  </div>
  <div class="card-body px-4 pb-4">
    <div class="alert alert-primary border"><strong>Importancia:</strong> <?= e($importancia !== '' ? $importancia : 'Sin importancia configurada.') ?></div>
    <div class="alert alert-light border small"><?= nl2br(e($textoAcademia !== '' ? $textoAcademia : 'Sin academia configurada.')) ?></div>
  <?php
};
  ?>

  <?php if ($seccionActiva === 'cap1'): ?>
    <section class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white border-0 pt-4 px-4">
        <h3 class="h6 mb-1">1. Memoria descriptiva y encargo</h3>
      </div>
      <div class="card-body px-4 pb-4">
        <div class="accordion mb-3" id="cap1_academia">
          <div class="accordion-item">
            <h2 class="accordion-header" id="cap1_vision_head">
              <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#cap1_vision_body" aria-expanded="true" aria-controls="cap1_vision_body">
                1.1 Solicitud y alcance del avaluo (NTS I 01 / NTS S 03)
              </button>
            </h2>
            <div id="cap1_vision_body" class="accordion-collapse collapse show" aria-labelledby="cap1_vision_head" data-bs-parent="#cap1_academia">
              <div class="accordion-body small">
                Este bloque formaliza el inicio tecnico del informe: quien solicita, para que se solicita y cual es el alcance profesional del estudio.
                <ul class="mt-2 mb-0">
                  <li>Identifica solicitante, destinatario y uso previsto de la valuacion.</li>
                  <li>Define alcance del encargo, limite del informe y aplicacion del resultado.</li>
                  <li>Deja trazabilidad normativa para auditoria tecnica del proceso.</li>
                </ul>
              </div>
            </div>
          </div>
          <div class="accordion-item">
            <h2 class="accordion-header" id="cap1_proposito_head">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cap1_proposito_body" aria-expanded="false" aria-controls="cap1_proposito_body">
                1.2 Encargo valuatorio y base de valor
              </button>
            </h2>
            <div id="cap1_proposito_body" class="accordion-collapse collapse" aria-labelledby="cap1_proposito_head" data-bs-parent="#cap1_academia">
              <div class="accordion-body small">
                Se alinea el modelo operativo con el estandar del informe tecnico: base de valor de mercado, fecha de aplicacion y condiciones contingentes o restrictivas.
                <ul class="mt-2 mb-0">
                  <li>Base recomendada: valor de mercado con sustento verificable.</li>
                  <li>Fecha de aplicacion: deja claro el corte tecnico del resultado.</li>
                  <li>Condiciones especiales: documenta supuestos y restricciones del encargo.</li>
                </ul>
              </div>
            </div>
          </div>
          <div class="accordion-item">
            <h2 class="accordion-header" id="cap1_ambientacion_head">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cap1_ambientacion_body" aria-expanded="false" aria-controls="cap1_ambientacion_body">
                1.3 Localizacion, objeto y tipo de avaluo
              </button>
            </h2>
            <div id="cap1_ambientacion_body" class="accordion-collapse collapse" aria-labelledby="cap1_ambientacion_head" data-bs-parent="#cap1_academia">
              <div class="accordion-body small">
                Este bloque resume la identificacion formal del bien y el objetivo comercial de la medicion.
                <ul class="mt-2 mb-0">
                  <li>Localizacion y direccion oficial del inmueble objeto de estudio.</li>
                  <li>Objeto del avaluo: comercial, financiero, juridico, contable u otro.</li>
                  <li>Tipo de derecho y tipo de inmueble que representa el bien valuado.</li>
                  <li>Destinacion actual y tipo de avaluo aplicado.</li>
                </ul>
              </div>
            </div>
          </div>
          <div class="accordion-item">
            <h2 class="accordion-header" id="cap1_tips_head">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cap1_tips_body" aria-expanded="false" aria-controls="cap1_tips_body">
                1.4 Fechas y documentos soporte
              </button>
            </h2>
            <div id="cap1_tips_body" class="accordion-collapse collapse" aria-labelledby="cap1_tips_head" data-bs-parent="#cap1_academia">
              <div class="accordion-body small">
                <ul class="mb-2">
                  <li>Registra fechas clave: solicitud, visita, informe y fecha de aplicacion.</li>
                  <li>Consolida soportes: escritura, certificado, reglamento PH, factura predial y licencias.</li>
                  <li>Declara ausencias documentales cuando aplique para control de riesgo tecnico.</li>
                </ul>
                <div class="small text-secondary mb-1">Ruta operativa del flujo patrimonial:</div>
                <ul class="mb-0">
                  <li>Capitulo 2: informe del sector + cliente + propiedad + datos maestros.</li>
                  <li>Capitulo 3: construye ingresos, egresos y proyecciones financieras.</li>
                  <li>Capitulo 4: parametriza objetivo, riesgo, prioridad y umbrales.</li>
                  <li>Capitulo 5: calcula resultado final y soporta recomendacion comercial.</li>
                </ul>
              </div>
            </div>
          </div>
        </div>
        <div class="d-flex justify-content-end">
          <a class="btn btn-primary" href="<?= e(ruta_url('gestion-patrimonial', ['seccion_patrimonial' => 'cap2'])) ?>">Ir a 2. Informe del sector y datos</a>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($seccionActiva === 'cap2'): ?>
    <section class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white border-0 pt-4 px-4">
        <h3 class="h6 mb-1">2. Informe del sector y modelo de datos</h3>
      </div>
      <div class="card-body px-4 pb-4">
        <?php
        $labelCampoCap2 = static function (string $for, string $texto, string $ayuda = '', bool $obligatorio = false): string {
          $html = '<label class="form-label d-flex align-items-center gap-2" for="' . e($for) . '">';
          $html .= '<span>' . e($texto);
          if ($obligatorio) {
            $html .= ' <span class="text-danger">*</span>';
          }
          $html .= '</span>';
          if ($ayuda !== '') {
            $html .= '<i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="' . e($ayuda) . '"></i>';
          }
          $html .= '</label>';
          return $html;
        };
        ?>
        <?php
        $ultimaActualizacionClientesMaestro = '';
        foreach ($clientesContextoPatrimonial as $cliTmpFecha) {
          $fTmp = trim((string)($cliTmpFecha['updated_at'] ?? ''));
          if ($fTmp !== '') {
            $ultimaActualizacionClientesMaestro = $fTmp;
            break;
          }
        }
        ?>
        <?php
        $ultimaActualizacionInmueblesMaestro = '';
        foreach ($inmueblesContextoPatrimonial as $inmTmpFecha) {
          $fTmp = trim((string)($inmTmpFecha['updated_at'] ?? ''));
          if ($fTmp !== '') {
            $ultimaActualizacionInmueblesMaestro = $fTmp;
            break;
          }
        }
        $historialSegmentosCatalogo = [
          'inversionista' => 'Inversionista',
          'usuario_final' => 'Usuario final',
          'arrendatario' => 'Arrendatario',
          'empresa' => 'Empresa',
          'comerciante' => 'Comerciante',
          'fondo' => 'Fondo',
          'constructor' => 'Constructor',
          'otro' => 'Otro',
        ];
        $historialAjustesCatalogo = [
          'precio' => 'Precio',
          'fotos' => 'Fotos',
          'descripcion' => 'Descripcion',
          'canal' => 'Canal',
          'asesor' => 'Asesor',
          'segmento' => 'Segmento',
          'tipo_negocio' => 'Tipo de negocio',
          'uso' => 'Uso / destino',
        ];
        $historialObjecionesCatalogo = [
          'precio_alto' => 'Precio alto',
          'ubicacion' => 'Ubicacion',
          'area_insuficiente' => 'Area insuficiente',
          'estado_fisico' => 'Estado fisico',
          'administracion_alta' => 'Administracion alta',
          'baja_rentabilidad' => 'Baja rentabilidad',
          'parqueadero' => 'Parqueadero',
          'norma_uso' => 'Norma o uso',
          'financiacion' => 'Financiacion',
          'comparacion_opcion' => 'Comparacion con otra opcion',
          'falta_valorizacion' => 'Falta de valorizacion percibida',
          'no_ajusta_perfil' => 'Inmueble no se ajusta al perfil',
        ];
        $historialCuadroAcademico = [
          ['variable' => 'Veces que se ha ofrecido', 'indicador' => 'Presentaciones del inmueble', 'formula' => 'Conteo de gestiones de presentacion', 'fuente' => 'CRM / historial comercial', 'unidad' => 'Numero'],
          ['variable' => 'Clientes unicos impactados', 'indicador' => 'Clientes distintos', 'formula' => 'Conteo de clientes distintos asociados al inmueble', 'fuente' => 'CRM', 'unidad' => 'Numero'],
          ['variable' => 'Contactos recibidos', 'indicador' => 'Leads totales', 'formula' => 'Llamadas + formularios + correo + WhatsApp', 'fuente' => 'CRM / web', 'unidad' => 'Numero'],
          ['variable' => 'Interesados calificados', 'indicador' => 'Interes real validado', 'formula' => 'Conteo con perfil comercial minimo', 'fuente' => 'CRM / asesor', 'unidad' => 'Numero'],
          ['variable' => 'Visitas efectivas', 'indicador' => 'Visitas realizadas', 'formula' => 'Conteo de visitas cumplidas', 'fuente' => 'Agenda / CRM', 'unidad' => 'Numero'],
          ['variable' => 'Cierres logrados', 'indicador' => 'Negocios cerrados', 'formula' => 'Conteo de cierres del inmueble', 'fuente' => 'Sistema comercial / contratos', 'unidad' => 'Numero'],
          ['variable' => 'Tasa de interes comercial', 'indicador' => 'Conversion contacto-interes', 'formula' => 'Interesados / contactos * 100', 'fuente' => 'CRM', 'unidad' => '%'],
          ['variable' => 'Tasa de visita', 'indicador' => 'Conversion interes-visita', 'formula' => 'Visitas efectivas / interesados * 100', 'fuente' => 'CRM / agenda', 'unidad' => '%'],
          ['variable' => 'Tasa de cierre', 'indicador' => 'Conversion interes-cierre', 'formula' => 'Cierres / interesados * 100', 'fuente' => 'Sistema comercial', 'unidad' => '%'],
          ['variable' => 'Objeciones frecuentes', 'indicador' => 'Frecuencia por codigo', 'formula' => 'Conteo por codigo de objecion', 'fuente' => 'CRM / formulario', 'unidad' => 'Numero y %'],
          ['variable' => 'Cambios de precio', 'indicador' => 'Ajustes de precio', 'formula' => 'Conteo de cambios de precio', 'fuente' => 'Historial inmueble', 'unidad' => 'Numero'],
          ['variable' => 'Variacion acumulada de precio', 'indicador' => 'Cambio porcentual', 'formula' => '(Precio actual - inicial) / inicial * 100', 'fuente' => 'Historial inmueble', 'unidad' => '%'],
          ['variable' => 'Tiempo en inventario', 'indicador' => 'Antiguedad comercial', 'formula' => 'Fecha actual - fecha subida', 'fuente' => 'Sistema inmuebles', 'unidad' => 'Dias'],
          ['variable' => 'Dias sin gestion', 'indicador' => 'Inactividad comercial', 'formula' => 'Fecha actual - ultima gestion', 'fuente' => 'CRM / bitacora', 'unidad' => 'Dias'],
          ['variable' => 'Intensidad de gestion', 'indicador' => 'Acciones comerciales totales', 'formula' => 'Llamadas + correos + mensajes + visitas + seguimientos', 'fuente' => 'CRM / bitacora', 'unidad' => 'Numero'],
          ['variable' => 'Efectividad por canal', 'indicador' => 'Conversion por origen de lead', 'formula' => 'Resultados / contactos del canal * 100', 'fuente' => 'CRM / fuente lead', 'unidad' => '%'],
        ];
        $historialSegmentosSel = $valor('hist_segmentos_impactados', []);
        if (!is_array($historialSegmentosSel)) {
          $historialSegmentosSel = $historialSegmentosSel !== '' ? explode(',', (string)$historialSegmentosSel) : [];
        }
        $historialSegmentosSel = array_map(static fn($v): string => strtolower(trim((string)$v)), $historialSegmentosSel);
        $historialAjustesSel = $valor('hist_tipos_ajuste', []);
        if (!is_array($historialAjustesSel)) {
          $historialAjustesSel = $historialAjustesSel !== '' ? explode(',', (string)$historialAjustesSel) : [];
        }
        $historialAjustesSel = array_map(static fn($v): string => strtolower(trim((string)$v)), $historialAjustesSel);
        $historialObjFreq = $valor('hist_objecion_frecuencia', []);
        if (!is_array($historialObjFreq)) {
          $historialObjFreq = [];
        }
        $historialObjPart = $valor('hist_objecion_participacion', []);
        if (!is_array($historialObjPart)) {
          $historialObjPart = [];
        }
        ?>
        <div class="alert alert-info border mb-3">
          Este capitulo organiza inmuebles e inversionistas para convertir la informacion en oportunidades reales de negocio. Aqui se estructuran las bases para analisis financiero (cap. 3), motor de decision (cap. 4) y evaluacion final (hoja 5).
        </div>
        <div class="alert alert-light border mb-3 small">
          <div class="fw-semibold mb-2">Cobertura de modelo documental (capitulo 2 del informe tecnico):</div>
          <div class="row g-1">
            <div class="col-md-6">2.1 Localizacion</div>
            <div class="col-md-6">2.2 Servicios publicos del sector</div>
            <div class="col-md-6">2.3 Uso predominante</div>
            <div class="col-md-6">2.4 Normatividad urbanistica</div>
            <div class="col-md-6">2.5 Vias de acceso</div>
            <div class="col-md-6">2.6 Amoblamiento urbano</div>
            <div class="col-md-6">2.7 Estratificacion socioeconomica</div>
            <div class="col-md-6">2.8 Legalidad de la construccion</div>
            <div class="col-md-6">2.9 Topografia</div>
            <div class="col-md-6">2.10 Servicio de transporte</div>
            <div class="col-md-12">2.11 Edificaciones importantes del sector</div>
          </div>
          <div class="mt-2 text-secondary">Estos numerales se construyen con los bloques operativos y asistentes tecnicos de esta misma hoja.</div>
        </div>
        <details class="mb-3">
          <summary class="fw-semibold">Matriz de homologacion (modelo docx vs formulario patrimonial)</summary>
          <div class="table-responsive mt-2">
            <table class="table table-sm table-bordered align-middle small mb-0">
              <thead class="table-light">
                <tr>
                  <th style="min-width:130px;">Capitulo modelo</th>
                  <th style="min-width:220px;">Numeral docx</th>
                  <th style="min-width:280px;">En gestion patrimonial</th>
                  <th>Salida / evidencia en informe</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td>Capitulo 1</td>
                  <td>1.1, 1.2, 1.2.1-1.2.6</td>
                  <td>Acordeon de apertura en hoja 1 (solicitud, alcance, encargo y base de valor)</td>
                  <td>Memoria descriptiva inicial con trazabilidad normativa del encargo valuatorio.</td>
                </tr>
                <tr>
                  <td>Capitulo 1</td>
                  <td>1.3-1.8</td>
                  <td>Contexto cliente + propiedad (cap2-operativo-cliente y cap2-operativo-inmueble)</td>
                  <td>Identificacion del bien, objeto, tipo de avaluo, derecho y destinacion actual.</td>
                </tr>
                <tr>
                  <td>Capitulo 1</td>
                  <td>1.9-1.10</td>
                  <td>Bloques de soporte documental y bitacora operativa del formulario</td>
                  <td>Fechas clave y documentos aportados para respaldo de auditoria tecnica.</td>
                </tr>
                <tr>
                  <td>Capitulo 2</td>
                  <td>2.1-2.4</td>
                  <td>Localizacion, uso predominante y normatividad (asistentes sectoriales)</td>
                  <td>Caracterizacion territorial y regulatoria del entorno del inmueble.</td>
                </tr>
                <tr>
                  <td>Capitulo 2</td>
                  <td>2.5-2.7</td>
                  <td>Vias, amoblamiento y estratificacion (bloques sector + listas asistidas)</td>
                  <td>Lectura de accesibilidad, equipamiento y nivel socioeconomico del sector.</td>
                </tr>
                <tr>
                  <td>Capitulo 2</td>
                  <td>2.8-2.11</td>
                  <td>Legalidad, topografia, transporte y edificaciones importantes</td>
                  <td>Soporte tecnico del entorno para sustentar riesgo y potencial comercial.</td>
                </tr>
                <tr>
                  <td>Capitulo 3</td>
                  <td>3.1-3.6</td>
                  <td>Base descriptiva consolidada en capitulo 2 + sincronizacion automatica a capitulo 3</td>
                  <td>Descripcion del inmueble (tipo, uso, ubicacion, terreno, construccion y PH) lista para analisis financiero.</td>
                </tr>
                <tr>
                  <td>Capitulo 3 (financiero en este flujo)</td>
                  <td>Equivalencia operativa interna</td>
                  <td>Hoja 3: inversion inicial, ingresos, proyecciones de ingresos y egresos</td>
                  <td>Serie de caja, VPN, TIR, ROI y payback para decision comercial del activo.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </details>
        <form id="form-cap2-patrimonial" method="POST" action="<?= e(ruta_url('patrimonial-guardar-borrador')) ?>" class="row g-3">
          <?= input_csrf() ?>
          <input type="hidden" name="seccion_patrimonial" value="cap2">
          <input type="hidden" name="siguiente_seccion" value="cap3">
          <input type="hidden" id="cliente_contexto_nombre" name="cliente_contexto_nombre" value="<?= e((string)$valor('cliente_contexto_nombre', '')) ?>">
          <input type="hidden" id="cliente_contexto_identificacion" name="cliente_contexto_identificacion" value="<?= e((string)$valor('cliente_contexto_identificacion', '')) ?>">
          <input type="hidden" id="inmueble_contexto_nombre" name="inmueble_contexto_nombre" value="<?= e((string)$valor('inmueble_contexto_nombre', '')) ?>">
          <input type="hidden" id="inmueble_contexto_propietario" name="inmueble_contexto_propietario" value="<?= e((string)$valor('inmueble_contexto_propietario', '')) ?>">
          <?php
          $clienteContextoSel = (int)numero_seguro($valor('cliente_contexto_id', 0));
          $inmuebleContextoSel = (int)numero_seguro($valor('inmueble_contexto_id', 0));
          $clienteOrigenActual = strtolower(trim((string)$valor('cliente_origen', $clienteContextoSel > 0 ? 'bd' : 'manual')));
          if (!in_array($clienteOrigenActual, ['bd', 'manual'], true)) {
            $clienteOrigenActual = 'bd';
          }
          $requerimientoOrigenActual = strtolower(trim((string)$valor('requerimiento_origen', 'manual')));
          if (!in_array($requerimientoOrigenActual, ['inmobiliaria', 'manual'], true)) {
            $requerimientoOrigenActual = 'manual';
          }
          ?>
          <div class="col-12">
            <div class="accordion" id="acordeon_cap2_operativo">
              <div class="accordion-item mb-3">
                <h2 class="accordion-header" id="cap2-operativo-cliente-head">
                  <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cap2-operativo-cliente-body" aria-expanded="false" aria-controls="cap2-operativo-cliente-body">
                    CLIENTES INVERSIONISTAS
                  </button>
                </h2>
                <div id="cap2-operativo-cliente-body" class="accordion-collapse collapse" aria-labelledby="cap2-operativo-cliente-head" data-bs-parent="#acordeon_cap2_operativo">
                  <div class="accordion-body">
                    <div class="row g-3">
                      <div class="col-12">
                        <div class="alert alert-info border mb-0">
                          <strong>Separacion de contexto:</strong> aqui defines <strong>Cliente (demanda)</strong> y <strong>Propiedad (oferta)</strong> como entidades independientes.
                          <div class="mt-2 d-flex flex-wrap gap-2">
                            <span class="badge text-bg-light">Origen contexto: <?= e(strtoupper($origenContextoPatrimonial)) ?></span>
                            <span class="badge <?= $usarMaestroClientesPatrimonial ? 'text-bg-success' : 'text-bg-secondary' ?>">
                              Clientes: <?= $usarMaestroClientesPatrimonial ? 'maestro patrimonial' : 'base sistema' ?>
                            </span>
                            <span class="badge <?= $usarMaestroInmueblesPatrimonial ? 'text-bg-success' : 'text-bg-secondary' ?>">
                              Inmuebles: <?= $usarMaestroInmueblesPatrimonial ? 'maestro patrimonial' : 'base sistema' ?>
                            </span>
                          </div>
                        </div>
                      </div>
                      <div class="col-12">
                        <div class="border rounded p-3 bg-light-subtle">
                          <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                            <div>
                              <div class="fw-semibold">Carga y actualizacion de clientes inversionistas</div>
                              <small class="text-secondary d-block">Puedes sincronizar desde web o subir CSV de clientes para actualizar el maestro.</small>
                              <small class="text-secondary d-block">
                                Ultima sync web:
                                <strong><?= e($syncClientesUltimaOkAt !== '' ? $formatoFechaHora($syncClientesUltimaOkAt) : 'sin registro') ?></strong>
                              </small>
                              <?php if ($syncClientesUltimoResultado !== ''): ?>
                                <small class="text-secondary d-block">Resultado: <?= e($syncClientesUltimoResultado) ?></small>
                              <?php endif; ?>
                              <small class="text-secondary d-block">
                                Ultima actualizacion de registros:
                                <strong><?= e($ultimaActualizacionClientesMaestro !== '' ? $formatoFechaHora($ultimaActualizacionClientesMaestro) : 'sin registro') ?></strong>
                              </small>
                              <?php if ($syncClientesUltimoError !== ''): ?>
                                <small class="text-danger d-block">Ultimo error: <?= e($syncClientesUltimoError) ?></small>
                              <?php endif; ?>
                            </div>
                            <div class="d-flex gap-2 flex-wrap">
                              <button class="btn btn-sm btn-outline-primary" type="submit" form="form_sync_clientes_cap2">
                                <i class="bi bi-cloud-arrow-down me-1"></i> Sincronizar clientes web
                              </button>
                              <a class="btn btn-sm btn-outline-secondary" href="<?= e(ruta_url('patrimonial-descargar-plantilla-maestro', ['tipo' => 'clientes'])) ?>">
                                <i class="bi bi-download me-1"></i> Plantilla CSV
                              </a>
                            </div>
                          </div>
                          <div class="row g-2 mt-2">
                            <div class="col-12 col-md-8">
                              <input type="file" class="form-control" id="archivo_clientes_cap2" name="archivo_excel" accept=".csv,.txt" required form="form_importar_clientes_cap2">
                            </div>
                            <div class="col-12 col-md-4 d-grid">
                              <button type="submit" class="btn btn-primary" form="form_importar_clientes_cap2">
                                <i class="bi bi-upload me-1"></i> Subir clientes (CSV)
                              </button>
                            </div>
                          </div>
                        </div>
                      </div>
                      <div class="col-md-4">
                        <?= $labelCampoCap2('cliente_origen', 'Origen cliente', 'Define si el cliente se toma del maestro (BD) o se crea manual para casos directos.') ?>
                        <select class="form-select" id="cliente_origen" name="cliente_origen">
                          <option value="bd" <?= $clienteOrigenActual === 'bd' ? 'selected' : '' ?>>Base de datos</option>
                          <option value="manual" <?= $clienteOrigenActual === 'manual' ? 'selected' : '' ?>>Manual</option>
                        </select>
                        <small class="text-secondary d-block mt-1">Recomendado: BD cuando exista en la inmobiliaria; manual para captacion directa.</small>
                      </div>
                      <div class="col-md-8 js-cliente-modo-bd" <?= $clienteOrigenActual === 'manual' ? 'style="display:none;"' : '' ?>>
                        <?= $labelCampoCap2('cliente_contexto_id', 'Cliente en contexto (demanda)', 'Cliente interesado para quien se preparara la recomendacion. Se conserva separado de la propiedad evaluada.') ?>
                        <select class="form-select" id="cliente_contexto_id" name="cliente_contexto_id">
                          <option value="">Sin cliente seleccionado</option>
                          <?php foreach ($clientesContextoPatrimonial as $cliCtx): ?>
                            <?php
                            $idCliCtx = (int)($cliCtx['id'] ?? 0);
                            if ($idCliCtx <= 0) {
                              continue;
                            }
                            $nombreCliCtx = trim((string)($cliCtx['nombre_completo'] ?? ''));
                            $codigoCliCtx = trim((string)($cliCtx['codigo_cliente'] ?? ($cliCtx['codigo'] ?? '')));
                            $docCliCtx = trim((string)($cliCtx['identificacion'] ?? ''));
                            $tipoCliCtx = trim((string)($cliCtx['tipo_cliente'] ?? ''));
                            $telefonoCliCtx = trim((string)($cliCtx['telefono'] ?? ''));
                            $correoCliCtx = trim((string)($cliCtx['correo'] ?? ''));
                            ?>
                            <option
                              value="<?= e((string)$idCliCtx) ?>"
                              data-nombre="<?= e($nombreCliCtx) ?>"
                              data-codigo="<?= e($codigoCliCtx) ?>"
                              data-identificacion="<?= e($docCliCtx) ?>"
                              data-tipo="<?= e($tipoCliCtx) ?>"
                              data-telefono="<?= e($telefonoCliCtx) ?>"
                              data-correo="<?= e($correoCliCtx) ?>"
                              <?= $clienteContextoSel === $idCliCtx ? 'selected' : '' ?>>
                              <?= e($nombreCliCtx !== '' ? $nombreCliCtx : ('Cliente #' . $idCliCtx)) ?>
                              <?= $docCliCtx !== '' ? ' - ' . e($docCliCtx) : '' ?>
                              <?= $tipoCliCtx !== '' ? ' (' . e(ucfirst($tipoCliCtx)) . ')' : '' ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                        <div class="input-group mt-2">
                          <input type="text" class="form-control" id="busqueda_cliente_contexto" placeholder="Buscar cliente por nombre, codigo, ID o tipo">
                          <button type="button" class="btn btn-outline-primary" id="btn_buscar_cliente_contexto">Buscar</button>
                          <button type="button" class="btn btn-outline-secondary" id="btn_limpiar_cliente_contexto">Limpiar</button>
                        </div>
                        <small class="text-secondary d-block mt-1" id="resumen_cliente_contexto">Selecciona cliente de demanda para contexto comercial de la evaluacion.</small>
                      </div>
                      <div class="col-12 js-cliente-modo-manual" <?= $clienteOrigenActual === 'manual' ? '' : 'style="display:none;"' ?>>
                        <div class="row g-3">
                          <div class="col-md-4">
                            <?= $labelCampoCap2('cliente_manual_nombre', 'Nombre cliente (manual)', 'Nombre del cliente cuando no existe en base de datos.') ?>
                            <input type="text" class="form-control" id="cliente_manual_nombre" name="cliente_manual_nombre" value="<?= e((string)$valor('cliente_manual_nombre', '')) ?>">
                          </div>
                          <div class="col-md-4">
                            <?= $labelCampoCap2('cliente_manual_identificacion', 'ID cliente (manual)', 'Documento o identificacion del cliente directo.') ?>
                            <input type="text" class="form-control" id="cliente_manual_identificacion" name="cliente_manual_identificacion" value="<?= e((string)$valor('cliente_manual_identificacion', '')) ?>">
                          </div>
                          <div class="col-md-4">
                            <?= $labelCampoCap2('cliente_manual_telefono', 'Telefono cliente (manual)') ?>
                            <input type="text" class="form-control" id="cliente_manual_telefono" name="cliente_manual_telefono" value="<?= e((string)$valor('cliente_manual_telefono', '')) ?>">
                          </div>
                          <div class="col-md-6">
                            <?= $labelCampoCap2('cliente_manual_correo', 'Correo cliente (manual)') ?>
                            <input type="email" class="form-control" id="cliente_manual_correo" name="cliente_manual_correo" value="<?= e((string)$valor('cliente_manual_correo', '')) ?>">
                          </div>
                          <div class="col-md-6">
                            <?= $labelCampoCap2('cliente_manual_tipo', 'Tipo cliente (manual)') ?>
                            <input type="text" class="form-control" id="cliente_manual_tipo" name="cliente_manual_tipo" value="<?= e((string)$valor('cliente_manual_tipo', 'propietario')) ?>">
                          </div>
                        </div>
                      </div>
                      <div class="col-md-4">
                        <?= $labelCampoCap2('requerimiento_origen', 'Origen requerimiento', 'Define si la necesidad del inmueble viene de la inmobiliaria o de captura manual.') ?>
                        <select class="form-select" id="requerimiento_origen" name="requerimiento_origen">
                          <option value="inmobiliaria" <?= $requerimientoOrigenActual === 'inmobiliaria' ? 'selected' : '' ?>>Desde inmobiliaria</option>
                          <option value="manual" <?= $requerimientoOrigenActual === 'manual' ? 'selected' : '' ?>>Manual directo</option>
                        </select>
                      </div>
                      <div class="col-md-8 js-req-modo-inmobiliaria" <?= $requerimientoOrigenActual === 'inmobiliaria' ? '' : 'style="display:none;"' ?>>
                        <div class="row g-3">
                          <div class="col-md-4">
                            <?= $labelCampoCap2('requerimiento_codigo', 'Codigo requerimiento', 'Consecutivo o referencia del requerimiento registrado en la inmobiliaria.') ?>
                            <input type="text" class="form-control" id="requerimiento_codigo" name="requerimiento_codigo" value="<?= e((string)$valor('requerimiento_codigo', '')) ?>">
                          </div>
                          <div class="col-md-8">
                            <?= $labelCampoCap2('requerimiento_descripcion', 'Necesidad inmobiliaria', 'Describe la necesidad a satisfacer con la propiedad a ofertar.') ?>
                            <input type="text" class="form-control" id="requerimiento_descripcion" name="requerimiento_descripcion" value="<?= e((string)$valor('requerimiento_descripcion', '')) ?>">
                          </div>
                        </div>
                      </div>
                      <div class="col-12 js-req-modo-manual" <?= $requerimientoOrigenActual === 'manual' ? '' : 'style="display:none;"' ?>>
                        <div class="row g-3">
                          <div class="col-md-3">
                            <?= $labelCampoCap2('requerimiento_tipo_inmueble', 'Tipo inmueble requerido') ?>
                            <input type="text" class="form-control" id="requerimiento_tipo_inmueble" name="requerimiento_tipo_inmueble" value="<?= e((string)$valor('requerimiento_tipo_inmueble', '')) ?>" placeholder="Ej: Apartamento, Local, Lote">
                          </div>
                          <div class="col-md-3">
                            <?= $labelCampoCap2('requerimiento_ciudad', 'Ciudad requerida') ?>
                            <input type="text" class="form-control" id="requerimiento_ciudad" name="requerimiento_ciudad" value="<?= e((string)$valor('requerimiento_ciudad', '')) ?>">
                          </div>
                          <div class="col-md-3">
                            <?= $labelCampoCap2('requerimiento_presupuesto', 'Presupuesto maximo (COP)') ?>
                            <input type="text" inputmode="numeric" autocomplete="off" class="form-control js-money-input" id="requerimiento_presupuesto" name="requerimiento_presupuesto" value="<?= e($formatoMilesEntero($valor('requerimiento_presupuesto', '0'))) ?>">
                          </div>
                          <div class="col-md-3">
                            <?= $labelCampoCap2('requerimiento_area_min_m2', 'Area minima (m2)') ?>
                            <input type="number" min="0" step="0.01" class="form-control" id="requerimiento_area_min_m2" name="requerimiento_area_min_m2" value="<?= e((string)$valor('requerimiento_area_min_m2', '0')) ?>">
                          </div>
                          <div class="col-12">
                            <?= $labelCampoCap2('requerimiento_notas', 'Notas del requerimiento') ?>
                            <textarea class="form-control" id="requerimiento_notas" name="requerimiento_notas" rows="2"><?= e((string)$valor('requerimiento_notas', '')) ?></textarea>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="accordion-item mb-3">
                <h2 class="accordion-header" id="cap2-operativo-mercado-head">
                  <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cap2-operativo-mercado-body" aria-expanded="false" aria-controls="cap2-operativo-mercado-body">
                    VARIABLES COMPLEMENTARIAS DE MERCADO
                  </button>
                </h2>
                <div id="cap2-operativo-mercado-body" class="accordion-collapse collapse" aria-labelledby="cap2-operativo-mercado-head" data-bs-parent="#acordeon_cap2_operativo">
                  <div class="accordion-body">
                    <div class="alert alert-info border mb-3">
                      <strong>Variables complementarias del mercado:</strong> Las variables complementarias del mercado permiten validar estadísticamente si el precio del inmueble en venta o arriendo se encuentra ajustado a los valores observables del mercado. Para ello, el sistema analiza una muestra de comparables y calcula indicadores de tendencia central, dispersión y consistencia, con el fin de determinar si el activo se ubica dentro de parámetros razonables de mercado y aportar mayor objetividad a su evaluación comercial y financiera.
                    </div>
                    <div class="row g-3">
                      <div class="col-12">
                        <h6 class="fw-semibold text-secondary">Precio de venta - Validacion m²</h6>
                      </div>
                      <div class="col-md-4">
                        <label class="form-label small" for="precio_venta_m2_zona">Precio m² zona (COP)</label>
                        <input type="number" min="0" step="0.01" class="form-control" id="precio_venta_m2_zona" name="precio_venta_m2_zona" value="<?= e(number_format((float)$valor('precio_venta_m2_zona', '0'), 2, '.', '')) ?>">
                      </div>
                      <div class="col-md-4">
                        <label class="form-label small" for="precio_venta_m2_minimo">Rango minimo (COP)</label>
                        <input type="number" min="0" step="0.01" class="form-control" id="precio_venta_m2_minimo" name="precio_venta_m2_minimo" value="<?= e(number_format((float)$valor('precio_venta_m2_minimo', '0'), 2, '.', '')) ?>">
                      </div>
                      <div class="col-md-4">
                        <label class="form-label small" for="precio_venta_m2_maximo">Rango maximo (COP)</label>
                        <input type="number" min="0" step="0.01" class="form-control" id="precio_venta_m2_maximo" name="precio_venta_m2_maximo" value="<?= e(number_format((float)$valor('precio_venta_m2_maximo', '0'), 2, '.', '')) ?>">
                      </div>
                      <div class="col-md-3">
                        <label class="form-label small" for="precio_venta_m2_fuente">Fuente</label>
                        <select class="form-select" id="precio_venta_m2_fuente" name="precio_venta_m2_fuente">
                          <option value="">Sin asignar</option>
                          <option value="propia_pagina" <?= $valor('precio_venta_m2_fuente', '') === 'propia_pagina' ? 'selected' : '' ?>>Propia página</option>
                          <option value="m2" <?= $valor('precio_venta_m2_fuente', '') === 'm2' ? 'selected' : '' ?>>M2.com</option>
                          <option value="propit" <?= $valor('precio_venta_m2_fuente', '') === 'propit' ? 'selected' : '' ?>>Propit.com</option>
                          <option value="finca_raiz" <?= $valor('precio_venta_m2_fuente', '') === 'finca_raiz' ? 'selected' : '' ?>>Finca Raiz</option>
                          <option value="avaluador" <?= $valor('precio_venta_m2_fuente', '') === 'avaluador' ? 'selected' : '' ?>>Avaluador profes.</option>
                        </select>
                      </div>
                      <div class="col-md-3">
                        <label class="form-label small" for="precio_venta_confiabilidad_pct">Confiabilidad %</label>
                        <input type="number" min="0" max="100" step="0.5" class="form-control" id="precio_venta_confiabilidad_pct" name="precio_venta_confiabilidad_pct" value="<?= e((string)$valor('precio_venta_confiabilidad_pct', '0')) ?>">
                      </div>
                      <div class="col-md-3">
                        <label class="form-label small" for="precio_venta_comparables">Comparables</label>
                        <input type="number" min="0" max="999" class="form-control" id="precio_venta_comparables" name="precio_venta_comparables" value="<?= e((string)$valor('precio_venta_comparables', '0')) ?>">
                      </div>
                      <div class="col-md-3">
                        <label class="form-label small" for="precio_venta_tendencia">Tendencia</label>
                        <select class="form-select" id="precio_venta_tendencia" name="precio_venta_tendencia">
                          <option value="">Sin asignar</option>
                          <option value="subiendo" <?= $valor('precio_venta_tendencia', '') === 'subiendo' ? 'selected' : '' ?>>Subiendo</option>
                          <option value="estable" <?= $valor('precio_venta_tendencia', '') === 'estable' ? 'selected' : '' ?>>Estable</option>
                          <option value="bajando" <?= $valor('precio_venta_tendencia', '') === 'bajando' ? 'selected' : '' ?>>Bajando</option>
                        </select>
                      </div>
                      <div class="col-12">
                        <h6 class="fw-semibold text-secondary mt-2">Canon de arriendo - Validacion m² mes</h6>
                      </div>
                      <div class="col-md-4">
                        <label class="form-label small" for="canon_m2_mes_zona">Canon m² mes (COP)</label>
                        <input type="number" min="0" step="0.01" class="form-control" id="canon_m2_mes_zona" name="canon_m2_mes_zona" value="<?= e(number_format((float)$valor('canon_m2_mes_zona', '0'), 2, '.', '')) ?>">
                      </div>
                      <div class="col-md-4">
                        <label class="form-label small" for="canon_m2_mes_minimo">Rango minimo (COP)</label>
                        <input type="number" min="0" step="0.01" class="form-control" id="canon_m2_mes_minimo" name="canon_m2_mes_minimo" value="<?= e(number_format((float)$valor('canon_m2_mes_minimo', '0'), 2, '.', '')) ?>">
                      </div>
                      <div class="col-md-4">
                        <label class="form-label small" for="canon_m2_mes_maximo">Rango maximo (COP)</label>
                        <input type="number" min="0" step="0.01" class="form-control" id="canon_m2_mes_maximo" name="canon_m2_mes_maximo" value="<?= e(number_format((float)$valor('canon_m2_mes_maximo', '0'), 2, '.', '')) ?>">
                      </div>
                      <div class="col-md-3">
                        <label class="form-label small" for="canon_m2_mes_fuente">Fuente</label>
                        <select class="form-select" id="canon_m2_mes_fuente" name="canon_m2_mes_fuente">
                          <option value="">Sin asignar</option>
                          <option value="propia_pagina" <?= $valor('canon_m2_mes_fuente', '') === 'propia_pagina' ? 'selected' : '' ?>>Propia página</option>
                          <option value="m2" <?= $valor('canon_m2_mes_fuente', '') === 'm2' ? 'selected' : '' ?>>M2.com</option>
                          <option value="propit" <?= $valor('canon_m2_mes_fuente', '') === 'propit' ? 'selected' : '' ?>>Propit.com</option>
                          <option value="finca_raiz" <?= $valor('canon_m2_mes_fuente', '') === 'finca_raiz' ? 'selected' : '' ?>>Finca Raiz</option>
                          <option value="administrador" <?= $valor('canon_m2_mes_fuente', '') === 'administrador' ? 'selected' : '' ?>>Administrador</option>
                        </select>
                      </div>
                      <div class="col-md-3">
                        <label class="form-label small" for="canon_confiabilidad_pct">Confiabilidad %</label>
                        <input type="number" min="0" max="100" step="0.5" class="form-control" id="canon_confiabilidad_pct" name="canon_confiabilidad_pct" value="<?= e((string)$valor('canon_confiabilidad_pct', '0')) ?>">
                      </div>
                      <div class="col-md-3">
                        <label class="form-label small" for="canon_comparables">Comparables</label>
                        <input type="number" min="0" max="999" class="form-control" id="canon_comparables" name="canon_comparables" value="<?= e((string)$valor('canon_comparables', '0')) ?>">
                      </div>
                      <div class="col-md-3">
                        <label class="form-label small" for="canon_tendencia">Tendencia</label>
                        <select class="form-select" id="canon_tendencia" name="canon_tendencia">
                          <option value="">Sin asignar</option>
                          <option value="subiendo" <?= $valor('canon_tendencia', '') === 'subiendo' ? 'selected' : '' ?>>Subiendo</option>
                          <option value="estable" <?= $valor('canon_tendencia', '') === 'estable' ? 'selected' : '' ?>>Estable</option>
                          <option value="bajando" <?= $valor('canon_tendencia', '') === 'bajando' ? 'selected' : '' ?>>Bajando</option>
                        </select>
                      </div>
                      <div class="col-12">
                        <h6 class="fw-semibold text-secondary mt-2">Contexto de zona</h6>
                      </div>
                      <div class="col-md-4">
                        <label class="form-label small" for="infraestructura_puntaje">Infraestructura (0-10)</label>
                        <input type="number" min="0" max="10" step="0.5" class="form-control" id="infraestructura_puntaje" name="infraestructura_puntaje" value="<?= e((string)$valor('infraestructura_puntaje', '0')) ?>">
                      </div>
                      <div class="col-md-4">
                        <label class="form-label small" for="valorization_proyectada_5a_pct">Valorizacion 5 anos %</label>
                        <input type="number" min="0" max="100" step="0.1" class="form-control" id="valorization_proyectada_5a_pct" name="valorization_proyectada_5a_pct" value="<?= e((string)$valor('valorization_proyectada_5a_pct', '0')) ?>">
                      </div>
                      <div class="col-md-4">
                        <label class="form-label small" for="tiempo_promedio_mercado_dias">Tiempo promedio mercado (dias)</label>
                        <input type="number" min="0" max="999" class="form-control" id="tiempo_promedio_mercado_dias" name="tiempo_promedio_mercado_dias" value="<?= e((string)$valor('tiempo_promedio_mercado_dias', '0')) ?>">
                      </div>
                      <div class="col-md-3">
                        <label class="form-label small" for="estrato">Estrato (1-6)</label>
                        <input type="number" min="1" max="6" class="form-control" id="estrato" name="estrato" value="<?= e((string)$valor('estrato', '0')) ?>">
                      </div>
                      <div class="col-md-3">
                        <label class="form-label small" for="rotacion_anual_pct">Rotacion anual %</label>
                        <input type="number" min="0" max="100" step="0.1" class="form-control" id="rotacion_anual_pct" name="rotacion_anual_pct" value="<?= e((string)$valor('rotacion_anual_pct', '0')) ?>">
                      </div>
                      <div class="col-md-6">
                        <label class="form-label small" for="segmento">Segmento de mercado</label>
                        <input type="text" class="form-control" id="segmento" name="segmento" placeholder="Ej: residencial_lujo, comercial_mixto" value="<?= e((string)$valor('segmento', '')) ?>">
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="accordion-item mb-3">
                <h2 class="accordion-header" id="cap2-operativo-historial-head">
                  <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cap2-operativo-historial-body" aria-expanded="false" aria-controls="cap2-operativo-historial-body">
                    HISTORIAL COMERCIAL E INTERACCIONES
                  </button>
                </h2>
                <div id="cap2-operativo-historial-body" class="accordion-collapse collapse" aria-labelledby="cap2-operativo-historial-head" data-bs-parent="#acordeon_cap2_operativo">
                  <div class="accordion-body">
                    <div class="d-flex flex-column gap-2" id="cap2_historial_factores">
                      <details class="border rounded p-2 bg-light-subtle" open>
                        <summary class="fw-semibold">Academia y marco de medicion</summary>
                        <div class="pt-2">
                          <div class="alert alert-info border mb-3">
                            <strong>Academia del modulo:</strong> este bloque mide trazabilidad comercial real del inmueble (exposicion, interes, conversion, objeciones, ajustes y permanencia).
                            No registra percepciones: registra evidencias medibles para soportar decisiones comerciales.
                          </div>
                          <div class="table-responsive mb-3">
                            <table class="table table-sm table-bordered align-middle mb-0">
                              <thead class="table-light">
                                <tr>
                                  <th>Variable</th>
                                  <th>Indicador objetivo</th>
                                  <th>Formula o criterio</th>
                                  <th>Fuente interna</th>
                                  <th>Unidad</th>
                                </tr>
                              </thead>
                              <tbody>
                                <?php foreach ($historialCuadroAcademico as $filaAcademica): ?>
                                  <tr>
                                    <td><?= e((string)($filaAcademica['variable'] ?? '')) ?></td>
                                    <td><?= e((string)($filaAcademica['indicador'] ?? '')) ?></td>
                                    <td><?= e((string)($filaAcademica['formula'] ?? '')) ?></td>
                                    <td><?= e((string)($filaAcademica['fuente'] ?? '')) ?></td>
                                    <td><?= e((string)($filaAcademica['unidad'] ?? '')) ?></td>
                                  </tr>
                                <?php endforeach; ?>
                              </tbody>
                            </table>
                          </div>
                        </div>
                      </details>

                      <details class="border rounded p-2 bg-white">
                        <summary class="fw-semibold">1) Exposicion comercial</summary>
                        <div class="pt-2">
                          <h6 class="mb-2">1. Exposicion comercial</h6>
                          <p class="text-secondary small mb-3">Mide cuantas veces se ha movido el inmueble en la operacion y a que segmentos se ha presentado.</p>
                          <div class="row g-3">
                            <div class="col-md-4">
                              <?= $labelCampoCap2('hist_presentaciones_total', 'Presentaciones del inmueble', 'Conteo de veces que el inmueble fue presentado comercialmente.') ?>
                              <input type="number" min="0" step="1" class="form-control js-hist-num" id="hist_presentaciones_total" name="hist_presentaciones_total" value="<?= e((string)$valor('hist_presentaciones_total', '0')) ?>">
                            </div>
                            <div class="col-md-4">
                              <?= $labelCampoCap2('hist_clientes_unicos', 'Clientes unicos impactados', 'Conteo de clientes distintos a los que se presento el inmueble.') ?>
                              <input type="number" min="0" step="1" class="form-control js-hist-num" id="hist_clientes_unicos" name="hist_clientes_unicos" value="<?= e((string)$valor('hist_clientes_unicos', '0')) ?>">
                            </div>
                            <div class="col-md-4">
                              <?= $labelCampoCap2('hist_cotizaciones_enviadas', 'Cotizaciones / propuestas enviadas', 'Conteo de propuestas comerciales emitidas para este inmueble.') ?>
                              <input type="number" min="0" step="1" class="form-control js-hist-num" id="hist_cotizaciones_enviadas" name="hist_cotizaciones_enviadas" value="<?= e((string)$valor('hist_cotizaciones_enviadas', '0')) ?>">
                            </div>
                            <div class="col-12">
                              <label class="form-label d-flex align-items-center gap-2">
                                <span>Segmentos de cliente impactados</span>
                                <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="Catalogo cerrado para medir distribucion por tipo de cliente."></i>
                              </label>
                              <div class="d-flex flex-wrap gap-3">
                                <?php foreach ($historialSegmentosCatalogo as $segCodigo => $segEtiqueta): ?>
                                  <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="hist_segmento_<?= e($segCodigo) ?>" name="hist_segmentos_impactados[]" value="<?= e($segCodigo) ?>" <?= in_array($segCodigo, $historialSegmentosSel, true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="hist_segmento_<?= e($segCodigo) ?>"><?= e($segEtiqueta) ?></label>
                                  </div>
                                <?php endforeach; ?>
                              </div>
                            </div>
                          </div>
                        </div>
                      </details>

                      <details class="border rounded p-2 bg-white">
                        <summary class="fw-semibold">2) Respuesta del mercado</summary>
                        <div class="pt-2">
                          <h6 class="mb-2">2. Respuesta del mercado</h6>
                          <p class="text-secondary small mb-3">Mide interes real generado por el activo.</p>
                          <div class="row g-3">
                            <div class="col-md-4">
                              <?= $labelCampoCap2('hist_contactos_recibidos', 'Contactos recibidos', 'Leads entrantes por llamadas, formularios, correo o WhatsApp.') ?>
                              <input type="number" min="0" step="1" class="form-control js-hist-num js-hist-conversion-base" id="hist_contactos_recibidos" name="hist_contactos_recibidos" value="<?= e((string)$valor('hist_contactos_recibidos', '0')) ?>">
                            </div>
                            <div class="col-md-4">
                              <?= $labelCampoCap2('hist_interesados_calificados', 'Interesados calificados', 'Leads con perfil valido y potencial real.') ?>
                              <input type="number" min="0" step="1" class="form-control js-hist-num js-hist-conversion-base" id="hist_interesados_calificados" name="hist_interesados_calificados" value="<?= e((string)$valor('hist_interesados_calificados', '0')) ?>">
                            </div>
                            <div class="col-md-4">
                              <?= $labelCampoCap2('hist_visitas_agendadas', 'Visitas agendadas', 'Visitas programadas con fecha.') ?>
                              <input type="number" min="0" step="1" class="form-control js-hist-num" id="hist_visitas_agendadas" name="hist_visitas_agendadas" value="<?= e((string)$valor('hist_visitas_agendadas', '0')) ?>">
                            </div>
                            <div class="col-md-4">
                              <?= $labelCampoCap2('hist_visitas_efectivas', 'Visitas efectivas', 'Solo visitas realizadas y cumplidas.') ?>
                              <input type="number" min="0" step="1" class="form-control js-hist-num js-hist-conversion-base" id="hist_visitas_efectivas" name="hist_visitas_efectivas" value="<?= e((string)$valor('hist_visitas_efectivas', '0')) ?>">
                            </div>
                            <div class="col-md-4">
                              <?= $labelCampoCap2('hist_ofertas_recibidas', 'Ofertas recibidas', 'Manifestaciones formales de interes economico.') ?>
                              <input type="number" min="0" step="1" class="form-control js-hist-num" id="hist_ofertas_recibidas" name="hist_ofertas_recibidas" value="<?= e((string)$valor('hist_ofertas_recibidas', '0')) ?>">
                            </div>
                            <div class="col-md-4">
                              <?= $labelCampoCap2('hist_cierres_logrados', 'Cierres logrados', 'Negocios cerrados sobre este inmueble.') ?>
                              <input type="number" min="0" step="1" class="form-control js-hist-num js-hist-conversion-base" id="hist_cierres_logrados" name="hist_cierres_logrados" value="<?= e((string)$valor('hist_cierres_logrados', '0')) ?>">
                            </div>
                          </div>
                        </div>
                      </details>

                      <details class="border rounded p-2 bg-white">
                        <summary class="fw-semibold">3) Conversion comercial</summary>
                        <div class="pt-2">
                          <h6 class="mb-2">3. Conversion comercial</h6>
                          <p class="text-secondary small mb-3">El sistema calcula automaticamente las tasas del embudo y efectividad por canal.</p>
                          <div class="row g-3 mb-2">
                            <div class="col-md-4">
                              <?= $labelCampoCap2('hist_tasa_interes_pct', 'Tasa de interes (%)', 'Interesados / contactos * 100') ?>
                              <input type="number" step="0.0001" class="form-control" id="hist_tasa_interes_pct" name="hist_tasa_interes_pct" value="<?= e((string)$valor('hist_tasa_interes_pct', '0')) ?>" readonly>
                            </div>
                            <div class="col-md-4">
                              <?= $labelCampoCap2('hist_tasa_visita_pct', 'Tasa de visita (%)', 'Visitas efectivas / interesados * 100') ?>
                              <input type="number" step="0.0001" class="form-control" id="hist_tasa_visita_pct" name="hist_tasa_visita_pct" value="<?= e((string)$valor('hist_tasa_visita_pct', '0')) ?>" readonly>
                            </div>
                            <div class="col-md-4">
                              <?= $labelCampoCap2('hist_tasa_cierre_pct', 'Tasa de cierre (%)', 'Cierres / interesados * 100') ?>
                              <input type="number" step="0.0001" class="form-control" id="hist_tasa_cierre_pct" name="hist_tasa_cierre_pct" value="<?= e((string)$valor('hist_tasa_cierre_pct', '0')) ?>" readonly>
                            </div>
                          </div>
                          <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                              <thead>
                                <tr>
                                  <th>Canal</th>
                                  <th>Contactos</th>
                                  <th>Resultados (interesados o cierres)</th>
                                  <th>Efectividad (%)</th>
                                </tr>
                              </thead>
                              <tbody>
                                <?php
                                $canales = [
                                  'web' => 'Web directa',
                                  'portal' => 'Portal inmobiliario',
                                  'whatsapp' => 'WhatsApp',
                                  'referidos' => 'Referidos',
                                  'broker' => 'Broker / aliado',
                                ];
                                foreach ($canales as $canalCodigo => $canalNombre):
                                  $kCont = 'hist_canal_' . $canalCodigo . '_contactos';
                                  $kRes = 'hist_canal_' . $canalCodigo . '_resultados';
                                  $kEf = 'hist_canal_' . $canalCodigo . '_efectividad_pct';
                                ?>
                                  <tr>
                                    <td><?= e($canalNombre) ?></td>
                                    <td><input type="number" min="0" step="1" class="form-control form-control-sm js-hist-num js-hist-canal-contactos" data-canal="<?= e($canalCodigo) ?>" id="<?= e($kCont) ?>" name="<?= e($kCont) ?>" value="<?= e((string)$valor($kCont, '0')) ?>"></td>
                                    <td><input type="number" min="0" step="1" class="form-control form-control-sm js-hist-num js-hist-canal-resultados" data-canal="<?= e($canalCodigo) ?>" id="<?= e($kRes) ?>" name="<?= e($kRes) ?>" value="<?= e((string)$valor($kRes, '0')) ?>"></td>
                                    <td><input type="number" step="0.0001" class="form-control form-control-sm" id="<?= e($kEf) ?>" name="<?= e($kEf) ?>" value="<?= e((string)$valor($kEf, '0')) ?>" readonly></td>
                                  </tr>
                                <?php endforeach; ?>
                              </tbody>
                            </table>
                          </div>
                        </div>
                      </details>

                      <details class="border rounded p-2 bg-white">
                        <summary class="fw-semibold">4) Objeciones del mercado</summary>
                        <div class="pt-2">
                          <h6 class="mb-2">4. Objeciones del mercado</h6>
                          <p class="text-secondary small mb-3">Usa codigos cerrados para evitar subjetividad. El sistema calcula participacion por objecion.</p>
                          <div class="table-responsive mb-2">
                            <table class="table table-sm align-middle mb-0">
                              <thead>
                                <tr>
                                  <th>Codigo de objecion</th>
                                  <th>Frecuencia</th>
                                  <th>Participacion (%)</th>
                                </tr>
                              </thead>
                              <tbody>
                                <?php foreach ($historialObjecionesCatalogo as $objCode => $objLabel): ?>
                                  <?php
                                  $objVal = (int)numero_seguro($historialObjFreq[$objCode] ?? 0);
                                  $objPart = (float)numero_seguro(($historialObjPart[$objCode] ?? 0));
                                  ?>
                                  <tr>
                                    <td><?= e($objLabel) ?></td>
                                    <td>
                                      <input type="number" min="0" step="1" class="form-control form-control-sm js-hist-num js-hist-obj-freq" data-obj-code="<?= e($objCode) ?>" name="hist_objecion_frecuencia[<?= e($objCode) ?>]" id="hist_objecion_<?= e($objCode) ?>" value="<?= e((string)$objVal) ?>">
                                    </td>
                                    <td>
                                      <input type="number" step="0.0001" class="form-control form-control-sm" id="hist_objecion_part_<?= e($objCode) ?>" name="hist_objecion_participacion[<?= e($objCode) ?>]" value="<?= e((string)$objPart) ?>" readonly>
                                    </td>
                                  </tr>
                                <?php endforeach; ?>
                              </tbody>
                            </table>
                          </div>
                          <div class="row g-3">
                            <div class="col-md-4">
                              <?= $labelCampoCap2('hist_objecion_total', 'Total objeciones', 'Suma automatica de todas las frecuencias registradas.') ?>
                              <input type="number" min="0" step="1" class="form-control" id="hist_objecion_total" name="hist_objecion_total" value="<?= e((string)$valor('hist_objecion_total', '0')) ?>" readonly>
                            </div>
                            <div class="col-md-8">
                              <?= $labelCampoCap2('hist_obj_observacion', 'Observacion adicional', 'Campo opcional. No reemplaza la codificacion objetiva de objeciones.') ?>
                              <input type="text" class="form-control" id="hist_obj_observacion" name="hist_obj_observacion" value="<?= e((string)$valor('hist_obj_observacion', '')) ?>">
                            </div>
                          </div>
                        </div>
                      </details>

                      <details class="border rounded p-2 bg-white">
                        <summary class="fw-semibold">5) Ajustes comerciales</summary>
                        <div class="pt-2">
                          <h6 class="mb-2">5. Ajustes comerciales</h6>
                          <p class="text-secondary small mb-3">Mide cambios aplicados para mover el inmueble y su impacto en precio.</p>
                          <div class="row g-3">
                            <div class="col-md-3">
                              <?= $labelCampoCap2('hist_cambios_precio_num', 'Numero de cambios de precio') ?>
                              <input type="number" min="0" step="1" class="form-control js-hist-num" id="hist_cambios_precio_num" name="hist_cambios_precio_num" value="<?= e((string)$valor('hist_cambios_precio_num', '0')) ?>">
                            </div>
                            <div class="col-md-3">
                              <?= $labelCampoCap2('hist_precio_inicial', 'Precio inicial (COP)') ?>
                              <input type="text" inputmode="numeric" autocomplete="off" class="form-control js-money-input js-hist-money" id="hist_precio_inicial" name="hist_precio_inicial" value="<?= e($formatoMilesEntero($valor('hist_precio_inicial', '0'))) ?>">
                            </div>
                            <div class="col-md-3">
                              <?= $labelCampoCap2('hist_precio_actual', 'Precio actual (COP)') ?>
                              <input type="text" inputmode="numeric" autocomplete="off" class="form-control js-money-input js-hist-money" id="hist_precio_actual" name="hist_precio_actual" value="<?= e($formatoMilesEntero($valor('hist_precio_actual', '0'))) ?>">
                            </div>
                            <div class="col-md-3">
                              <?= $labelCampoCap2('hist_variacion_precio_pct', 'Variacion acumulada de precio (%)', '(Precio actual - precio inicial) / precio inicial * 100') ?>
                              <input type="number" step="0.0001" class="form-control" id="hist_variacion_precio_pct" name="hist_variacion_precio_pct" value="<?= e((string)$valor('hist_variacion_precio_pct', '0')) ?>" readonly>
                            </div>
                            <div class="col-md-4">
                              <?= $labelCampoCap2('hist_cambios_estrategia_num', 'Numero de cambios de estrategia') ?>
                              <input type="number" min="0" step="1" class="form-control js-hist-num" id="hist_cambios_estrategia_num" name="hist_cambios_estrategia_num" value="<?= e((string)$valor('hist_cambios_estrategia_num', '0')) ?>">
                            </div>
                            <div class="col-md-4">
                              <?= $labelCampoCap2('hist_fecha_ultimo_ajuste', 'Fecha ultimo ajuste') ?>
                              <input type="date" class="form-control js-hist-date" id="hist_fecha_ultimo_ajuste" name="hist_fecha_ultimo_ajuste" value="<?= e((string)$valor('hist_fecha_ultimo_ajuste', '')) ?>">
                            </div>
                            <div class="col-12">
                              <label class="form-label d-flex align-items-center gap-2">
                                <span>Tipo de ajuste aplicado</span>
                                <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="Catalogo cerrado de ajustes para trazabilidad comercial estandarizada."></i>
                              </label>
                              <div class="d-flex flex-wrap gap-3">
                                <?php foreach ($historialAjustesCatalogo as $ajCodigo => $ajEtiqueta): ?>
                                  <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="hist_ajuste_<?= e($ajCodigo) ?>" name="hist_tipos_ajuste[]" value="<?= e($ajCodigo) ?>" <?= in_array($ajCodigo, $historialAjustesSel, true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="hist_ajuste_<?= e($ajCodigo) ?>"><?= e($ajEtiqueta) ?></label>
                                  </div>
                                <?php endforeach; ?>
                              </div>
                            </div>
                          </div>
                        </div>
                      </details>

                      <details class="border rounded p-2 bg-white">
                        <summary class="fw-semibold">6) Permanencia y trazabilidad</summary>
                        <div class="pt-2">
                          <h6 class="mb-2">6. Permanencia y trazabilidad</h6>
                          <p class="text-secondary small mb-3">Controla antiguedad en inventario, actividad reciente y ritmo comercial del inmueble.</p>
                          <div class="row g-3">
                            <div class="col-md-3">
                              <?= $labelCampoCap2('hist_fecha_subida_sistema', 'Fecha subida al sistema') ?>
                              <input type="date" class="form-control js-hist-date" id="hist_fecha_subida_sistema" name="hist_fecha_subida_sistema" value="<?= e((string)$valor('hist_fecha_subida_sistema', '')) ?>">
                            </div>
                            <div class="col-md-3">
                              <?= $labelCampoCap2('hist_dias_inventario', 'Dias en inventario') ?>
                              <input type="number" min="0" step="1" class="form-control" id="hist_dias_inventario" name="hist_dias_inventario" value="<?= e((string)$valor('hist_dias_inventario', '0')) ?>" readonly>
                            </div>
                            <div class="col-md-3">
                              <?= $labelCampoCap2('hist_fecha_ultima_gestion', 'Fecha ultima gestion') ?>
                              <input type="date" class="form-control js-hist-date" id="hist_fecha_ultima_gestion" name="hist_fecha_ultima_gestion" value="<?= e((string)$valor('hist_fecha_ultima_gestion', '')) ?>">
                            </div>
                            <div class="col-md-3">
                              <?= $labelCampoCap2('hist_dias_sin_gestion', 'Dias sin gestion') ?>
                              <input type="number" min="0" step="1" class="form-control" id="hist_dias_sin_gestion" name="hist_dias_sin_gestion" value="<?= e((string)$valor('hist_dias_sin_gestion', '0')) ?>" readonly>
                            </div>
                            <div class="col-md-3">
                              <?= $labelCampoCap2('hist_fecha_ultima_visita', 'Fecha ultima visita') ?>
                              <input type="date" class="form-control js-hist-date" id="hist_fecha_ultima_visita" name="hist_fecha_ultima_visita" value="<?= e((string)$valor('hist_fecha_ultima_visita', '')) ?>">
                            </div>
                            <div class="col-md-3">
                              <?= $labelCampoCap2('hist_dias_desde_ultima_visita', 'Dias desde ultima visita') ?>
                              <input type="number" min="0" step="1" class="form-control" id="hist_dias_desde_ultima_visita" name="hist_dias_desde_ultima_visita" value="<?= e((string)$valor('hist_dias_desde_ultima_visita', '0')) ?>" readonly>
                            </div>
                            <div class="col-md-3">
                              <?= $labelCampoCap2('hist_fecha_ultimo_cambio_precio', 'Fecha ultimo cambio de precio') ?>
                              <input type="date" class="form-control js-hist-date" id="hist_fecha_ultimo_cambio_precio" name="hist_fecha_ultimo_cambio_precio" value="<?= e((string)$valor('hist_fecha_ultimo_cambio_precio', '')) ?>">
                            </div>
                            <div class="col-md-3">
                              <?= $labelCampoCap2('hist_dias_desde_cambio_precio', 'Dias desde ultimo cambio precio') ?>
                              <input type="number" min="0" step="1" class="form-control" id="hist_dias_desde_cambio_precio" name="hist_dias_desde_cambio_precio" value="<?= e((string)$valor('hist_dias_desde_cambio_precio', '0')) ?>" readonly>
                            </div>
                            <div class="col-md-2">
                              <?= $labelCampoCap2('hist_acc_llamadas', 'Llamadas') ?>
                              <input type="number" min="0" step="1" class="form-control js-hist-num js-hist-accion" id="hist_acc_llamadas" name="hist_acc_llamadas" value="<?= e((string)$valor('hist_acc_llamadas', '0')) ?>">
                            </div>
                            <div class="col-md-2">
                              <?= $labelCampoCap2('hist_acc_correos', 'Correos') ?>
                              <input type="number" min="0" step="1" class="form-control js-hist-num js-hist-accion" id="hist_acc_correos" name="hist_acc_correos" value="<?= e((string)$valor('hist_acc_correos', '0')) ?>">
                            </div>
                            <div class="col-md-2">
                              <?= $labelCampoCap2('hist_acc_mensajes', 'Mensajes') ?>
                              <input type="number" min="0" step="1" class="form-control js-hist-num js-hist-accion" id="hist_acc_mensajes" name="hist_acc_mensajes" value="<?= e((string)$valor('hist_acc_mensajes', '0')) ?>">
                            </div>
                            <div class="col-md-2">
                              <?= $labelCampoCap2('hist_acc_visitas', 'Visitas') ?>
                              <input type="number" min="0" step="1" class="form-control js-hist-num js-hist-accion" id="hist_acc_visitas" name="hist_acc_visitas" value="<?= e((string)$valor('hist_acc_visitas', '0')) ?>">
                            </div>
                            <div class="col-md-2">
                              <?= $labelCampoCap2('hist_acc_seguimientos', 'Seguimientos') ?>
                              <input type="number" min="0" step="1" class="form-control js-hist-num js-hist-accion" id="hist_acc_seguimientos" name="hist_acc_seguimientos" value="<?= e((string)$valor('hist_acc_seguimientos', '0')) ?>">
                            </div>
                            <div class="col-md-2">
                              <?= $labelCampoCap2('hist_intensidad_gestion_total', 'Intensidad gestion total', 'Suma automatica de llamadas + correos + mensajes + visitas + seguimientos.') ?>
                              <input type="number" min="0" step="1" class="form-control" id="hist_intensidad_gestion_total" name="hist_intensidad_gestion_total" value="<?= e((string)$valor('hist_intensidad_gestion_total', '0')) ?>" readonly>
                            </div>
                          </div>
                        </div>
                      </details>
                    </div>
                  </div>
                </div>
              </div>
              <div class="accordion-item">
                <h2 class="accordion-header" id="cap2-operativo-inmueble-head">
                  <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#cap2-operativo-inmueble-body" aria-expanded="true" aria-controls="cap2-operativo-inmueble-body">
                    INMUEBLES
                  </button>
                </h2>
                <div id="cap2-operativo-inmueble-body" class="accordion-collapse collapse show" aria-labelledby="cap2-operativo-inmueble-head" data-bs-parent="#acordeon_cap2_operativo">
                  <div class="accordion-body">
                    <div class="row g-3">
                      <div class="col-12">
                        <div class="border rounded p-3 bg-light-subtle">
                          <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                            <div>
                              <div class="fw-semibold">Carga y actualizacion de inmuebles</div>
                              <small class="text-secondary d-block">Puedes sincronizar desde web o subir CSV de inmuebles para actualizar el maestro.</small>
                              <small class="text-secondary d-block mt-1">
                                Ultima sync web: <strong><?= e($syncInmueblesUltimaOkAt !== '' ? $formatoFechaHora($syncInmueblesUltimaOkAt) : 'sin registro') ?></strong>
                                <?php if ($syncInmueblesUltimoResultado !== ''): ?>
                                  | Resultado: <?= e($syncInmueblesUltimoResultado) ?>
                                <?php endif; ?>
                              </small>
                              <small class="text-secondary d-block">
                                Ultima actualizacion de registros: <strong><?= e($ultimaActualizacionInmueblesMaestro !== '' ? $formatoFechaHora($ultimaActualizacionInmueblesMaestro) : 'sin registro') ?></strong>
                              </small>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                              <button class="btn btn-sm btn-outline-primary" type="submit" form="form_sync_inmuebles_cap2">
                                <i class="bi bi-cloud-arrow-down me-1"></i> Sincronizar web
                              </button>
                              <a class="btn btn-sm btn-outline-secondary" href="<?= e(ruta_url('patrimonial-descargar-plantilla-maestro', ['tipo' => 'inmuebles_arriendo_venta'])) ?>">
                                <i class="bi bi-download me-1"></i> Plantilla CSV
                              </a>
                            </div>
                          </div>
                          <div class="row g-2 mt-2">
                            <div class="col-12 col-md-8">
                              <input type="file" class="form-control" id="archivo_inmuebles_cap2" name="archivo_excel" accept=".csv,.txt" required form="form_importar_inmuebles_cap2">
                            </div>
                            <div class="col-12 col-md-4 d-grid">
                              <button type="submit" class="btn btn-primary" form="form_importar_inmuebles_cap2">
                                <i class="bi bi-upload me-1"></i> Subir inmuebles (CSV)
                              </button>
                            </div>
                          </div>
                        </div>
                      </div>
                      <div class="col-12">
                        <?= $labelCampoCap2('inmueble_contexto_id', 'Propiedad en contexto', 'Inmueble a valorar con su propietario asociado. Desde aqui puedes cargar datos base al modelo financiero.') ?>
                        <div class="row g-2 align-items-end">
                          <div class="col-12 col-xl-8">
                            <select class="form-select" id="inmueble_contexto_id" name="inmueble_contexto_id">
                              <option value="">Sin propiedad seleccionada</option>
                              <?php foreach ($inmueblesContextoPatrimonial as $inmCtx): ?>
                                <?php
                                $idInmCtx = (int)($inmCtx['id'] ?? 0);
                                if ($idInmCtx <= 0) {
                                  continue;
                                }
                                $nombreInmCtx = trim((string)($inmCtx['nombre'] ?? ''));
                                $codigoInmCtx = trim((string)($inmCtx['codigo_inmueble'] ?? ($inmCtx['codigo'] ?? '')));
                                $ciudadInmCtx = trim((string)($inmCtx['ciudad'] ?? ''));
                                $barrioInmCtx = trim((string)($inmCtx['barrio'] ?? ''));
                                $direccionInmCtx = trim((string)($inmCtx['direccion'] ?? ''));
                                $valorComInmCtx = (float)($inmCtx['valor_comercial'] ?? 0);
                                $valorFisInmCtx = (float)($inmCtx['valor_fiscal'] ?? 0);
                                $tipoUsoInmCtx = trim((string)($inmCtx['tipo_uso'] ?? ''));
                                $estadoInmCtx = trim((string)($inmCtx['estado'] ?? ''));
                                $categoriaInmCtx = trim((string)($inmCtx['categoria'] ?? ''));
                                $tipoActivoInmCtx = trim((string)($inmCtx['tipo_activo'] ?? 'Inmueble'));
                                $propietarioInmCtx = trim((string)($inmCtx['propietario_nombre'] ?? ($inmCtx['cliente_nombre'] ?? ($inmCtx['propietario'] ?? ''))));
                                $propietarioIdInmCtx = trim((string)($inmCtx['propietario_identificacion'] ?? ($inmCtx['cliente_identificacion'] ?? '')));
                                $areaM2InmCtx = (float)($inmCtx['area_m2'] ?? 0);
                                $fuenteInmCtx = trim((string)($inmCtx['fuente'] ?? ''));
                                $canonInmCtx = (float)($inmCtx['canon_mensual'] ?? 0);
                                $otrosIngInmCtx = (float)($inmCtx['otros_ingresos_anuales'] ?? 0);
                                $gastosInmCtx = (float)($inmCtx['gastos_anuales'] ?? 0);
                                $vacanciaInmCtx = (float)($inmCtx['vacancia_pct'] ?? 0);
                                $rentBrutaInmCtx = (float)($inmCtx['rentabilidad_bruta_pct'] ?? 0);
                                $rentNetaInmCtx = (float)($inmCtx['rentabilidad_neta_pct'] ?? 0);
                                $ingEfectivosInmCtx = (float)($inmCtx['ingresos_anuales_efectivos'] ?? 0);
                                $updatedAtInmCtx = trim((string)($inmCtx['updated_at'] ?? ''));
                                ?>
                                <option
                                  value="<?= e((string)$idInmCtx) ?>"
                                  data-nombre="<?= e($nombreInmCtx) ?>"
                                  data-codigo="<?= e($codigoInmCtx) ?>"
                                  data-ciudad="<?= e($ciudadInmCtx) ?>"
                                  data-barrio="<?= e($barrioInmCtx) ?>"
                                  data-direccion="<?= e($direccionInmCtx) ?>"
                                  data-area-m2="<?= e(number_format($areaM2InmCtx, 2, '.', '')) ?>"
                                  data-fuente="<?= e($fuenteInmCtx) ?>"
                                  data-valor-comercial="<?= e(number_format($valorComInmCtx, 0, '.', '')) ?>"
                                  data-valor-catastral="<?= e(number_format($valorFisInmCtx, 0, '.', '')) ?>"
                                  data-tipo-uso="<?= e($tipoUsoInmCtx) ?>"
                                  data-estado="<?= e($estadoInmCtx) ?>"
                                  data-categoria="<?= e($categoriaInmCtx) ?>"
                                  data-tipo-activo="<?= e($tipoActivoInmCtx) ?>"
                                  data-propietario="<?= e($propietarioInmCtx) ?>"
                                  data-propietario-id="<?= e($propietarioIdInmCtx) ?>"
                                  data-canon-mensual="<?= e(number_format($canonInmCtx, 0, '.', '')) ?>"
                                  data-otros-ingresos-anuales="<?= e(number_format($otrosIngInmCtx, 0, '.', '')) ?>"
                                  data-gastos-anuales="<?= e(number_format($gastosInmCtx, 0, '.', '')) ?>"
                                  data-vacancia-pct="<?= e(number_format($vacanciaInmCtx, 4, '.', '')) ?>"
                                  data-rentabilidad-bruta-pct="<?= e(number_format($rentBrutaInmCtx, 4, '.', '')) ?>"
                                  data-rentabilidad-neta-pct="<?= e(number_format($rentNetaInmCtx, 4, '.', '')) ?>"
                                  data-ingresos-efectivos="<?= e(number_format($ingEfectivosInmCtx, 0, '.', '')) ?>"
                                  data-updated-at="<?= e($updatedAtInmCtx) ?>"
                                  <?= $inmuebleContextoSel === $idInmCtx ? 'selected' : '' ?>>
                                  <?= e($nombreInmCtx !== '' ? $nombreInmCtx : ('Inmueble #' . $idInmCtx)) ?>
                                  <?= $codigoInmCtx !== '' ? ' | Cod. ' . e($codigoInmCtx) : '' ?>
                                  <?= $ciudadInmCtx !== '' ? ' | ' . e($ciudadInmCtx) : '' ?>
                                  <?= $barrioInmCtx !== '' ? ' | B. ' . e($barrioInmCtx) : '' ?>
                                  <?= $propietarioInmCtx !== '' ? ' | Prop. ' . e($propietarioInmCtx) : '' ?>
                                  <?= $valorComInmCtx > 0 ? ' | ' . e(formato_moneda($valorComInmCtx)) : '' ?>
                                </option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                          <div class="col-12 col-sm-6 col-xl-4 d-grid">
                            <button type="button" class="btn btn-outline-primary" id="btn_traer_inmueble_contexto">Traer datos del inmueble</button>
                          </div>
                        </div>
                        <div class="border rounded p-3 bg-light-subtle mt-3">
                          <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                            <div>
                              <div class="fw-semibold">Filtros de busqueda de propiedades</div>
                              <small class="text-secondary">Puedes combinar filtros para ubicar rapidamente el inmueble a evaluar.</small>
                            </div>
                            <small class="text-secondary" id="resumen_filtros_inmueble">Sin filtros aplicados.</small>
                          </div>
                          <div class="row g-2 mt-1">
                            <div class="col-12 col-md-6 col-xl-4">
                              <label class="form-label small text-secondary mb-1" for="busq_inm_codigo">Codigo</label>
                              <input type="text" class="form-control" id="busq_inm_codigo" placeholder="Ej: 12345">
                            </div>
                            <div class="col-12 col-md-6 col-xl-4">
                              <label class="form-label small text-secondary mb-1" for="busq_inm_propietario">Propietario</label>
                              <input type="text" class="form-control" id="busq_inm_propietario" placeholder="Nombre del propietario">
                            </div>
                            <div class="col-12 col-md-6 col-xl-4">
                              <label class="form-label small text-secondary mb-1" for="busq_inm_tipo">Tipo de inmueble</label>
                              <input type="text" class="form-control" id="busq_inm_tipo" placeholder="Ej: Apartamento, Local, Lote">
                            </div>
                            <div class="col-12 col-md-6 col-xl-4">
                              <label class="form-label small text-secondary mb-1" for="busq_inm_categoria">Categoria</label>
                              <input type="text" class="form-control" id="busq_inm_categoria" placeholder="Ej: Arriendo/Venta">
                            </div>
                            <div class="col-12 col-md-6 col-xl-4">
                              <label class="form-label small text-secondary mb-1" for="busq_inm_barrio">Barrio</label>
                              <input type="text" class="form-control" id="busq_inm_barrio" placeholder="Barrio o zona">
                            </div>
                            <div class="col-12 col-md-6 col-xl-4">
                              <label class="form-label small text-secondary mb-1" for="busq_inm_estado">Estado</label>
                              <input type="text" class="form-control" id="busq_inm_estado" placeholder="Ej: Publico">
                            </div>
                          </div>
                          <div class="d-flex justify-content-end flex-wrap gap-2 mt-3">
                            <button type="button" class="btn btn-outline-primary px-4" id="btn_buscar_inmueble_contexto">Buscar</button>
                            <button type="button" class="btn btn-outline-secondary px-4" id="btn_limpiar_inmueble_contexto">Limpiar</button>
                          </div>
                        </div>
                        <small class="text-secondary d-block mt-2" id="resumen_inmueble_contexto">Selecciona propiedad (con propietario) y usa el boton para precargar datos base en la valoracion.</small>
                      </div>
                      <div class="col-12">
                        <div class="border rounded p-3 bg-white">
                          <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                            <div>
                              <div class="fw-semibold">Inmuebles sincronizados (universo de oferta en este modulo)</div>
                              <small class="text-secondary">Filtra arriba y selecciona el inmueble para pasarlo al contexto de evaluacion.</small>
                            </div>
                            <small class="text-secondary" id="contador_inmuebles_catalogo">Mostrando <?= e((string)min(4, count($inmueblesContextoPatrimonial))) ?> de <?= e((string)count($inmueblesContextoPatrimonial)) ?> inmuebles (maximo 4).</small>
                          </div>
                          <?php if ($inmueblesContextoPatrimonial === []): ?>
                            <div class="text-center text-secondary py-3">No hay inmuebles cargados. Usa "Sincronizar web" o "Subir inmuebles (CSV)" en este bloque.</div>
                          <?php else: ?>
                            <div class="row g-2 mt-1" id="lista_inmuebles_catalogo">
                              <?php foreach ($inmueblesContextoPatrimonial as $inmLista): ?>
                                <?php
                                $idLista = (int)($inmLista['id'] ?? 0);
                                if ($idLista <= 0) {
                                  continue;
                                }
                                $codigoLista = trim((string)($inmLista['codigo_inmueble'] ?? ($inmLista['codigo'] ?? '')));
                                $nombreLista = trim((string)($inmLista['nombre'] ?? ''));
                                $ciudadLista = trim((string)($inmLista['ciudad'] ?? ''));
                                $barrioLista = trim((string)($inmLista['barrio'] ?? ''));
                                $estadoLista = trim((string)($inmLista['estado'] ?? ''));
                                $categoriaLista = trim((string)($inmLista['categoria'] ?? ''));
                                $tipoLista = trim((string)($inmLista['tipo_activo'] ?? ''));
                                $propietarioLista = trim((string)($inmLista['propietario_nombre'] ?? ($inmLista['cliente_nombre'] ?? ($inmLista['propietario'] ?? ''))));
                                $valorLista = (float)($inmLista['valor_comercial'] ?? 0);
                                $canonLista = (float)($inmLista['canon_mensual'] ?? 0);
                                $areaLista = (float)($inmLista['area_m2'] ?? 0);
                                $vacanciaLista = (float)($inmLista['vacancia_pct'] ?? 0);
                                $updatedLista = trim((string)($inmLista['updated_at'] ?? ''));
                                ?>
                                <div
                                  class="col-12 col-xl-6 js-inmueble-catalogo-item"
                                  data-codigo="<?= e(strtolower($codigoLista)) ?>"
                                  data-propietario="<?= e(strtolower($propietarioLista)) ?>"
                                  data-tipo="<?= e(strtolower($tipoLista)) ?>"
                                  data-categoria="<?= e(strtolower($categoriaLista)) ?>"
                                  data-barrio="<?= e(strtolower($barrioLista)) ?>"
                                  data-ciudad="<?= e(strtolower($ciudadLista)) ?>"
                                  data-estado="<?= e(strtolower($estadoLista)) ?>">
                                  <div class="border rounded p-2 h-100 bg-light-subtle">
                                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                      <div class="small">
                                        <span class="badge text-bg-light">Cod. <?= e($codigoLista !== '' ? $codigoLista : '-') ?></span>
                                        <?php if ($estadoLista !== ''): ?>
                                          <span class="badge text-bg-light"><?= e($estadoLista) ?></span>
                                        <?php endif; ?>
                                        <?php if ($categoriaLista !== ''): ?>
                                          <span class="badge text-bg-light"><?= e($categoriaLista) ?></span>
                                        <?php endif; ?>
                                      </div>
                                      <button type="button" class="btn btn-sm btn-outline-primary js-usar-inmueble-catalogo" data-inmueble-id="<?= e((string)$idLista) ?>">Seleccionar</button>
                                    </div>
                                    <div class="fw-semibold mt-2"><?= e($nombreLista !== '' ? $nombreLista : ('Inmueble #' . $idLista)) ?></div>
                                    <div class="small text-secondary mt-1">
                                      <span class="fw-semibold text-dark">Propietario:</span> <?= e($propietarioLista !== '' ? $propietarioLista : '-') ?>
                                      <span class="mx-1">|</span>
                                      <span class="fw-semibold text-dark">Ubicacion:</span> <?= e(trim($ciudadLista . ($barrioLista !== '' ? ' - ' . $barrioLista : '')) !== '' ? trim($ciudadLista . ($barrioLista !== '' ? ' - ' . $barrioLista : '')) : '-') ?>
                                    </div>
                                    <div class="small mt-2 d-flex flex-wrap gap-2">
                                      <span class="badge text-bg-light">Venta: <?= e($valorLista > 0 ? formato_moneda($valorLista) : '$0') ?></span>
                                      <span class="badge text-bg-light">Canon: <?= e($canonLista > 0 ? formato_moneda($canonLista) : '$0') ?></span>
                                      <span class="badge text-bg-light">Area: <?= e(number_format($areaLista, 2, ',', '.')) ?> m2</span>
                                      <span class="badge text-bg-light">Vacancia: <?= e(number_format($vacanciaLista, 2, ',', '.')) ?>%</span>
                                      <?php if ($updatedLista !== ''): ?>
                                        <span class="badge text-bg-light">Act.: <?= e($formatoFechaHora($updatedLista)) ?></span>
                                      <?php endif; ?>
                                      <?php if ($tipoLista !== ''): ?>
                                        <span class="badge text-bg-light">Tipo: <?= e($tipoLista) ?></span>
                                      <?php endif; ?>
                                    </div>
                                  </div>
                                </div>
                              <?php endforeach; ?>
                            </div>
                            <small class="text-secondary d-block mt-2" id="mensaje_inmuebles_catalogo">Usa "Seleccionar" para enviar el inmueble al contexto y luego "Traer datos del inmueble".</small>
                          <?php endif; ?>
                        </div>
                      </div>
                      <div class="col-12">
                        <div class="border rounded p-3 bg-light-subtle">
                          <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                            <div>
                              <div class="fw-semibold">Ficha de datos relevantes del inmueble seleccionado</div>
                              <small class="text-secondary">Datos fuente del inmueble para analisis. Esta ficha se actualiza al seleccionar una opcion del listado.</small>
                            </div>
                          </div>
                          <div class="row g-2 small mt-1">
                            <div class="col-6 col-xl-3"><span class="text-secondary">Codigo</span>
                              <div class="fw-semibold" id="ctx_det_codigo">-</div>
                            </div>
                            <div class="col-6 col-xl-3"><span class="text-secondary">Tipo activo</span>
                              <div class="fw-semibold" id="ctx_det_tipo">-</div>
                            </div>
                            <div class="col-6 col-xl-3"><span class="text-secondary">Categoria</span>
                              <div class="fw-semibold" id="ctx_det_categoria">-</div>
                            </div>
                            <div class="col-6 col-xl-3"><span class="text-secondary">Uso</span>
                              <div class="fw-semibold" id="ctx_det_uso">-</div>
                            </div>
                            <div class="col-6 col-xl-3"><span class="text-secondary">Estado</span>
                              <div class="fw-semibold" id="ctx_det_estado">-</div>
                            </div>
                            <div class="col-6 col-xl-3"><span class="text-secondary">Ciudad</span>
                              <div class="fw-semibold" id="ctx_det_ciudad">-</div>
                            </div>
                            <div class="col-6 col-xl-3"><span class="text-secondary">Barrio</span>
                              <div class="fw-semibold" id="ctx_det_barrio">-</div>
                            </div>
                            <div class="col-6 col-xl-3"><span class="text-secondary">Area (m2)</span>
                              <div class="fw-semibold" id="ctx_det_area_m2">0,00</div>
                            </div>
                            <div class="col-12"><span class="text-secondary">Direccion</span>
                              <div class="fw-semibold" id="ctx_det_direccion">-</div>
                            </div>
                            <div class="col-12 col-xl-6"><span class="text-secondary">Propietario</span>
                              <div class="fw-semibold" id="ctx_det_propietario">-</div>
                            </div>
                            <div class="col-6 col-xl-3"><span class="text-secondary">ID propietario</span>
                              <div class="fw-semibold" id="ctx_det_propietario_id">-</div>
                            </div>
                            <div class="col-6 col-xl-3"><span class="text-secondary">Fuente</span>
                              <div class="fw-semibold" id="ctx_det_fuente">-</div>
                            </div>
                            <div class="col-6 col-xl-3"><span class="text-secondary">Actualizado</span>
                              <div class="fw-semibold" id="ctx_det_actualizado">-</div>
                            </div>
                            <div class="col-6 col-xl-3"><span class="text-secondary">Valor comercial</span>
                              <div class="fw-semibold" id="ctx_det_valor_comercial">$0</div>
                            </div>
                            <div class="col-6 col-xl-3"><span class="text-secondary">Valor catastral</span>
                              <div class="fw-semibold" id="ctx_det_valor_catastral">$0</div>
                            </div>
                            <div class="col-6 col-xl-3"><span class="text-secondary">Canon mensual</span>
                              <div class="fw-semibold" id="ctx_det_canon_mensual">$0</div>
                            </div>
                            <div class="col-6 col-xl-3"><span class="text-secondary">Vacancia (%)</span>
                              <div class="fw-semibold" id="ctx_det_vacancia">0,00%</div>
                            </div>
                            <div class="col-6 col-xl-3"><span class="text-secondary">Otros ingresos anuales</span>
                              <div class="fw-semibold" id="ctx_det_otros_ingresos">$0</div>
                            </div>
                            <div class="col-6 col-xl-3"><span class="text-secondary">Gastos anuales</span>
                              <div class="fw-semibold" id="ctx_det_gastos_anuales">$0</div>
                            </div>
                            <div class="col-6 col-xl-3"><span class="text-secondary">Rentabilidad bruta</span>
                              <div class="fw-semibold" id="ctx_det_rent_bruta">0,00%</div>
                            </div>
                            <div class="col-6 col-xl-3"><span class="text-secondary">Rentabilidad neta</span>
                              <div class="fw-semibold" id="ctx_det_rent_neta">0,00%</div>
                            </div>
                          </div>
                        </div>
                      </div>
                      <div class="col-12 d-none" aria-hidden="true">
                        <input type="hidden" id="nombre_activo" name="nombre_activo" value="<?= e((string)$valor('nombre_activo', '')) ?>">
                        <input type="hidden" id="tipo_activo" name="tipo_activo" value="<?= e((string)$valor('tipo_activo', 'Inmueble')) ?>">
                        <input type="hidden" id="categoria" name="categoria" value="<?= e((string)$valor('categoria', '')) ?>">
                        <input type="hidden" id="uso" name="uso" value="<?= e((string)$valor('uso', 'Renta')) ?>">
                        <input type="hidden" id="ciudad" name="ciudad" value="<?= e((string)$valor('ciudad', '')) ?>">
                        <input type="hidden" id="fecha_analisis" name="fecha_analisis" value="<?= e((string)$valor('fecha_analisis', date('Y-m-d'))) ?>">
                        <input type="hidden" id="valor_comercial" name="valor_comercial" value="<?= e((string)numero_seguro($valor('valor_comercial', '0'))) ?>">
                        <input type="hidden" id="valor_catastral" name="valor_catastral" value="<?= e((string)numero_seguro($valor('valor_catastral', '0'))) ?>">
                        <input type="hidden" id="valor_salida" name="valor_salida" value="<?= e((string)numero_seguro($valor('valor_salida', '0'))) ?>">
                        <input type="hidden" id="horizonte" name="horizonte" value="<?= e((string)$valor('horizonte', '10')) ?>">
                        <input type="hidden" id="pertenece_ph" name="pertenece_ph" value="<?= e((string)$valor('pertenece_ph', 'no')) ?>">
                        <input type="hidden" id="area_terreno_m2" name="area_terreno_m2" value="<?= e((string)$valor('area_terreno_m2', '0')) ?>">
                        <input type="hidden" id="area_construida_m2" name="area_construida_m2" value="<?= e((string)$valor('area_construida_m2', (string)$valor('area_m2', '0'))) ?>">
                        <input type="hidden" id="area_privada_m2" name="area_privada_m2" value="<?= e((string)$valor('area_privada_m2', '0')) ?>">
                        <input type="hidden" id="antiguedad_anios" name="antiguedad_anios" value="<?= e((string)$valor('antiguedad_anios', '0')) ?>">
                        <input type="hidden" id="fecha_avaluo" name="fecha_avaluo" value="<?= e((string)$valor('fecha_avaluo', '')) ?>">
                        <input type="hidden" id="fuente_valor_comercial" name="fuente_valor_comercial" value="<?= e((string)$valor('fuente_valor_comercial', '')) ?>">
                        <input type="hidden" id="estado_ocupacional" name="estado_ocupacional" value="<?= e((string)$valor('estado_ocupacional', '')) ?>">
                        <input type="hidden" id="vacancia_pct" name="vacancia_pct" value="<?= e((string)$valor('vacancia_pct', '0')) ?>">
                        <input type="hidden" id="observaciones_activo" name="observaciones_activo" value="<?= e((string)$valor('observaciones_activo', '')) ?>">
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-12 d-flex justify-content-end"><button class="btn btn-primary">Guardar y continuar</button></div>
        </form>
        <form id="form_sync_clientes_cap2" method="POST" action="<?= e(ruta_url('patrimonial-sync-maestro-web')) ?>" class="d-none" aria-hidden="true">
          <?= input_csrf() ?>
          <input type="hidden" name="redirect_seccion" value="cap2">
          <input type="hidden" name="sync_tipo" value="clientes">
        </form>
        <form id="form_sync_inmuebles_cap2" method="POST" action="<?= e(ruta_url('patrimonial-sync-maestro-web')) ?>" class="d-none" aria-hidden="true">
          <?= input_csrf() ?>
          <input type="hidden" name="redirect_seccion" value="cap2">
          <input type="hidden" name="sync_tipo" value="inmuebles">
        </form>
        <form id="form_importar_clientes_cap2" method="POST" action="<?= e(ruta_url('patrimonial-importar-maestro')) ?>" enctype="multipart/form-data" class="d-none" aria-hidden="true">
          <?= input_csrf() ?>
          <input type="hidden" name="redirect_seccion" value="cap2">
          <input type="hidden" name="tipo_maestro" value="clientes">
        </form>
        <form id="form_importar_inmuebles_cap2" method="POST" action="<?= e(ruta_url('patrimonial-importar-maestro')) ?>" enctype="multipart/form-data" class="d-none" aria-hidden="true">
          <?= input_csrf() ?>
          <input type="hidden" name="redirect_seccion" value="cap2">
          <input type="hidden" name="tipo_maestro" value="inmuebles_arriendo_venta">
        </form>
        <script>
          (function() {
            const limpiarNumero = function(valor) {
              return String(valor || '').replace(/[^\d]/g, '');
            };

            const formatearMiles = function(valor) {
              const limpio = limpiarNumero(valor);
              if (limpio === '') {
                return '';
              }
              return limpio.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            };

            const toNum = function(valor, defecto) {
              const n = Number(String(valor || '').replace(',', '.'));
              return Number.isFinite(n) ? n : (Number(defecto || 0));
            };

            const formatearPorcentaje = function(valor) {
              const n = toNum(valor, 0);
              return n.toLocaleString('es-CO', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
              }) + '%';
            };
            const formatearFechaHora = function(valor) {
              const txt = String(valor || '').trim();
              if (txt === '') {
                return '-';
              }
              const normalizado = txt.replace(' ', 'T');
              const dt = new Date(normalizado);
              if (isNaN(dt.getTime())) {
                return txt;
              }
              const d = String(dt.getDate()).padStart(2, '0');
              const m = String(dt.getMonth() + 1).padStart(2, '0');
              const y = dt.getFullYear();
              const hh = String(dt.getHours()).padStart(2, '0');
              const mm = String(dt.getMinutes()).padStart(2, '0');
              return d + '/' + m + '/' + y + ' ' + hh + ':' + mm;
            };

            const refrescarPanelRentabilidadContexto = function(opcion) {
              const porId = function(id) {
                return document.getElementById(id);
              };
              const setTxt = function(id, valor) {
                const el = porId(id);
                if (el) {
                  el.textContent = valor;
                }
              };
              const formatearNumero = function(valor, decimales) {
                const n = toNum(valor, 0);
                return n.toLocaleString('es-CO', {
                  minimumFractionDigits: decimales,
                  maximumFractionDigits: decimales
                });
              };
              if (!opcion || String(opcion.value || '') === '') {
                setTxt('ctx_det_codigo', '-');
                setTxt('ctx_det_tipo', '-');
                setTxt('ctx_det_categoria', '-');
                setTxt('ctx_det_uso', '-');
                setTxt('ctx_det_estado', '-');
                setTxt('ctx_det_ciudad', '-');
                setTxt('ctx_det_barrio', '-');
                setTxt('ctx_det_area_m2', '0,00');
                setTxt('ctx_det_direccion', '-');
                setTxt('ctx_det_propietario', '-');
                setTxt('ctx_det_propietario_id', '-');
                setTxt('ctx_det_fuente', '-');
                setTxt('ctx_det_actualizado', '-');
                setTxt('ctx_det_valor_comercial', '$0');
                setTxt('ctx_det_valor_catastral', '$0');
                setTxt('ctx_det_canon_mensual', '$0');
                setTxt('ctx_det_vacancia', '0,00%');
                setTxt('ctx_det_otros_ingresos', '$0');
                setTxt('ctx_det_gastos_anuales', '$0');
                setTxt('ctx_det_rent_bruta', '0,00%');
                setTxt('ctx_det_rent_neta', '0,00%');
                return;
              }
              const codigo = String(opcion.getAttribute('data-codigo') || '').trim();
              const tipo = String(opcion.getAttribute('data-tipo-activo') || '').trim();
              const categoria = String(opcion.getAttribute('data-categoria') || '').trim();
              const uso = String(opcion.getAttribute('data-tipo-uso') || '').trim();
              const estado = String(opcion.getAttribute('data-estado') || '').trim();
              const ciudad = String(opcion.getAttribute('data-ciudad') || '').trim();
              const barrio = String(opcion.getAttribute('data-barrio') || '').trim();
              const areaM2 = String(opcion.getAttribute('data-area-m2') || '0').trim();
              const direccion = String(opcion.getAttribute('data-direccion') || '').trim();
              const propietario = String(opcion.getAttribute('data-propietario') || '').trim();
              const propietarioId = String(opcion.getAttribute('data-propietario-id') || '').trim();
              const fuente = String(opcion.getAttribute('data-fuente') || '').trim();
              const valorComercial = String(opcion.getAttribute('data-valor-comercial') || '0');
              const valorCatastral = String(opcion.getAttribute('data-valor-catastral') || '0');
              const canonMensual = String(opcion.getAttribute('data-canon-mensual') || '0');
              const vacanciaPct = String(opcion.getAttribute('data-vacancia-pct') || '0');
              const otrosIngresos = String(opcion.getAttribute('data-otros-ingresos-anuales') || '0');
              const gastosAnuales = String(opcion.getAttribute('data-gastos-anuales') || '0');
              const rentBruta = String(opcion.getAttribute('data-rentabilidad-bruta-pct') || '0');
              const rentNeta = String(opcion.getAttribute('data-rentabilidad-neta-pct') || '0');
              const actualizado = String(opcion.getAttribute('data-updated-at') || '').trim();

              setTxt('ctx_det_codigo', codigo !== '' ? codigo : '-');
              setTxt('ctx_det_tipo', tipo !== '' ? tipo : '-');
              setTxt('ctx_det_categoria', categoria !== '' ? categoria : '-');
              setTxt('ctx_det_uso', uso !== '' ? uso : '-');
              setTxt('ctx_det_estado', estado !== '' ? estado : '-');
              setTxt('ctx_det_ciudad', ciudad !== '' ? ciudad : '-');
              setTxt('ctx_det_barrio', barrio !== '' ? barrio : '-');
              setTxt('ctx_det_area_m2', formatearNumero(areaM2, 2));
              setTxt('ctx_det_direccion', direccion !== '' ? direccion : '-');
              setTxt('ctx_det_propietario', propietario !== '' ? propietario : '-');
              setTxt('ctx_det_propietario_id', propietarioId !== '' ? propietarioId : '-');
              setTxt('ctx_det_fuente', fuente !== '' ? fuente : '-');
              setTxt('ctx_det_actualizado', formatearFechaHora(actualizado));
              setTxt('ctx_det_valor_comercial', '$' + formatearMiles(valorComercial));
              setTxt('ctx_det_valor_catastral', '$' + formatearMiles(valorCatastral));
              setTxt('ctx_det_canon_mensual', '$' + formatearMiles(canonMensual));
              setTxt('ctx_det_vacancia', formatearPorcentaje(vacanciaPct));
              setTxt('ctx_det_otros_ingresos', '$' + formatearMiles(otrosIngresos));
              setTxt('ctx_det_gastos_anuales', '$' + formatearMiles(gastosAnuales));
              setTxt('ctx_det_rent_bruta', formatearPorcentaje(rentBruta));
              setTxt('ctx_det_rent_neta', formatearPorcentaje(rentNeta));
            };

            const seleccionarOpcionPorTexto = function(select, candidatos) {
              if (!select || !select.options || !Array.isArray(candidatos) || candidatos.length === 0) {
                return false;
              }
              const normalizados = candidatos
                .map(function(item) {
                  return String(item || '').trim().toLowerCase();
                })
                .filter(function(item) {
                  return item !== '';
                });
              if (normalizados.length === 0) {
                return false;
              }
              for (let i = 0; i < select.options.length; i += 1) {
                const opt = select.options[i];
                const valor = String(opt.value || '').trim().toLowerCase();
                const texto = String(opt.textContent || '').trim().toLowerCase();
                const coincide = normalizados.some(function(cand) {
                  return cand === valor || cand === texto || texto.indexOf(cand) >= 0 || valor.indexOf(cand) >= 0;
                });
                if (coincide) {
                  select.value = opt.value;
                  return true;
                }
              }
              return false;
            };

            const buscarPrimeraCoincidenciaEnSelect = function(select, termino, extraCampos) {
              if (!select || !select.options) {
                return null;
              }
              const q = String(termino || '').trim().toLowerCase();
              if (q === '') {
                return null;
              }
              const extras = Array.isArray(extraCampos) ? extraCampos : [];
              for (let i = 0; i < select.options.length; i += 1) {
                const opt = select.options[i];
                if (String(opt.value || '') === '') {
                  continue;
                }
                let bolsa = String(opt.textContent || '').toLowerCase();
                extras.forEach(function(campo) {
                  bolsa += ' ' + String(opt.getAttribute(campo) || '').toLowerCase();
                });
                if (bolsa.indexOf(q) >= 0) {
                  return opt;
                }
              }
              return null;
            };

            const sincronizarModoRequerimiento = function() {
              const origen = document.getElementById('requerimiento_origen');
              const bloquesInmo = document.querySelectorAll('.js-req-modo-inmobiliaria');
              const bloquesManual = document.querySelectorAll('.js-req-modo-manual');
              if (!origen) {
                return;
              }
              const esInmobiliaria = String(origen.value || '').toLowerCase() === 'inmobiliaria';
              bloquesInmo.forEach(function(el) {
                el.style.display = esInmobiliaria ? '' : 'none';
              });
              bloquesManual.forEach(function(el) {
                el.style.display = esInmobiliaria ? 'none' : '';
              });
            };

            const sincronizarClienteManualEnContexto = function() {
              const hiddenNombre = document.getElementById('cliente_contexto_nombre');
              const hiddenIdent = document.getElementById('cliente_contexto_identificacion');
              const resumen = document.getElementById('resumen_cliente_contexto');
              const nombre = document.getElementById('cliente_manual_nombre');
              const identificacion = document.getElementById('cliente_manual_identificacion');
              const tipo = document.getElementById('cliente_manual_tipo');
              const telefono = document.getElementById('cliente_manual_telefono');
              if (!hiddenNombre || !hiddenIdent || !resumen || !nombre || !identificacion) {
                return;
              }
              const nombreVal = String(nombre.value || '').trim();
              const identVal = String(identificacion.value || '').trim();
              const tipoVal = tipo ? String(tipo.value || '').trim() : '';
              const telVal = telefono ? String(telefono.value || '').trim() : '';
              hiddenNombre.value = nombreVal;
              hiddenIdent.value = identVal;
              const partes = [];
              if (nombreVal !== '') {
                partes.push(nombreVal);
              }
              if (identVal !== '') {
                partes.push('ID ' + identVal);
              }
              if (tipoVal !== '') {
                partes.push('Tipo ' + tipoVal);
              }
              if (telVal !== '') {
                partes.push('Tel. ' + telVal);
              }
              resumen.textContent = partes.length > 0 ?
                ('Cliente manual: ' + partes.join(' | ')) :
                'Completa los datos del cliente manual para contexto comercial.';
            };

            const sincronizarContextoCliente = function() {
              const origenCliente = document.getElementById('cliente_origen');
              if (origenCliente && String(origenCliente.value || '').toLowerCase() === 'manual') {
                sincronizarClienteManualEnContexto();
                return;
              }
              const select = document.getElementById('cliente_contexto_id');
              const resumen = document.getElementById('resumen_cliente_contexto');
              const hiddenNombre = document.getElementById('cliente_contexto_nombre');
              const hiddenIdent = document.getElementById('cliente_contexto_identificacion');
              if (!select || !resumen || !hiddenNombre || !hiddenIdent) {
                return;
              }
              const opcion = select.options[select.selectedIndex];
              if (!opcion || String(opcion.value || '') === '') {
                hiddenNombre.value = '';
                hiddenIdent.value = '';
                resumen.textContent = 'Selecciona cliente de demanda para contexto comercial de la evaluacion.';
                return;
              }
              const nombre = String(opcion.getAttribute('data-nombre') || '').trim();
              const identificacion = String(opcion.getAttribute('data-identificacion') || '').trim();
              const tipo = String(opcion.getAttribute('data-tipo') || '').trim();
              const telefono = String(opcion.getAttribute('data-telefono') || '').trim();
              hiddenNombre.value = nombre;
              hiddenIdent.value = identificacion;
              const partes = [];
              if (nombre !== '') {
                partes.push(nombre);
              }
              if (identificacion !== '') {
                partes.push('ID ' + identificacion);
              }
              if (tipo !== '') {
                partes.push('Tipo ' + tipo);
              }
              if (telefono !== '') {
                partes.push('Tel. ' + telefono);
              }
              resumen.textContent = partes.length > 0 ?
                ('Cliente demanda: ' + partes.join(' | ')) :
                'Cliente demanda seleccionado.';
            };

            const sincronizarModoCliente = function() {
              const origen = document.getElementById('cliente_origen');
              const selectCliente = document.getElementById('cliente_contexto_id');
              const bloquesBd = document.querySelectorAll('.js-cliente-modo-bd');
              const bloquesManual = document.querySelectorAll('.js-cliente-modo-manual');
              if (!origen) {
                return;
              }
              const esManual = String(origen.value || '').toLowerCase() === 'manual';
              bloquesBd.forEach(function(el) {
                el.style.display = esManual ? 'none' : '';
              });
              bloquesManual.forEach(function(el) {
                el.style.display = esManual ? '' : 'none';
              });
              if (esManual) {
                if (selectCliente) {
                  selectCliente.value = '';
                }
                sincronizarClienteManualEnContexto();
              } else {
                sincronizarContextoCliente();
              }
            };

            const sincronizarContextoInmueble = function() {
              const select = document.getElementById('inmueble_contexto_id');
              const resumen = document.getElementById('resumen_inmueble_contexto');
              const hiddenNombre = document.getElementById('inmueble_contexto_nombre');
              const hiddenPropietario = document.getElementById('inmueble_contexto_propietario');
              if (!select || !resumen || !hiddenNombre || !hiddenPropietario) {
                return null;
              }
              const opcion = select.options[select.selectedIndex];
              if (!opcion || String(opcion.value || '') === '') {
                hiddenNombre.value = '';
                hiddenPropietario.value = '';
                resumen.textContent = 'Selecciona propiedad (con propietario) y usa el boton para precargar datos base en la valoracion.';
                refrescarPanelRentabilidadContexto(null);
                return null;
              }
              const nombre = String(opcion.getAttribute('data-nombre') || '').trim();
              const propietario = String(opcion.getAttribute('data-propietario') || '').trim();
              const estado = String(opcion.getAttribute('data-estado') || '').trim();
              const tipoUso = String(opcion.getAttribute('data-tipo-uso') || '').trim();
              const valorCom = String(opcion.getAttribute('data-valor-comercial') || '').trim();
              hiddenNombre.value = nombre;
              hiddenPropietario.value = propietario;
              const partes = [];
              if (nombre !== '') {
                partes.push(nombre);
              }
              if (propietario !== '') {
                partes.push('Propietario: ' + propietario);
              }
              if (tipoUso !== '') {
                partes.push('Uso origen: ' + tipoUso);
              }
              if (estado !== '') {
                partes.push('Estado: ' + estado);
              }
              if (valorCom !== '' && !isNaN(Number(valorCom))) {
                partes.push('Valor comercial: $' + formatearMiles(valorCom));
              }
              resumen.textContent = partes.length > 0 ?
                ('Propiedad contexto: ' + partes.join(' | ')) :
                'Propiedad contexto seleccionada.';
              refrescarPanelRentabilidadContexto(opcion);
              return opcion;
            };

            const limpiarCamposCap2DesdeContextoInmueble = function() {
              const setVal = function(id, valorDefecto) {
                const el = document.getElementById(id);
                if (el) {
                  el.value = valorDefecto;
                }
              };
              const hoy = new Date();
              const hoyIso = hoy.getFullYear() + '-' + String(hoy.getMonth() + 1).padStart(2, '0') + '-' + String(hoy.getDate()).padStart(2, '0');
              setVal('nombre_activo', '');
              setVal('tipo_activo', 'Inmueble');
              setVal('categoria', '');
              setVal('uso', 'Renta');
              setVal('ciudad', '');
              setVal('fecha_analisis', hoyIso);
              setVal('valor_comercial', '0');
              setVal('valor_catastral', '0');
              setVal('valor_salida', '0');
              setVal('horizonte', '10');
              setVal('pertenece_ph', 'no');
              setVal('area_terreno_m2', '0');
              setVal('area_construida_m2', '0');
              setVal('area_privada_m2', '0');
              setVal('antiguedad_anios', '0');
              setVal('fecha_avaluo', '');
              setVal('fuente_valor_comercial', '');
              setVal('estado_ocupacional', '');
              setVal('vacancia_pct', '0');
              setVal('observaciones_activo', '');

              const inputVacancia = document.getElementById('vacancia_pct');
              if (inputVacancia) {
                inputVacancia.setAttribute('data-manual', '0');
              }
              refrescarPanelRentabilidadContexto(null);
            };

            const aplicarDatosInmuebleContexto = function() {
              const opcion = sincronizarContextoInmueble();
              const resumen = document.getElementById('resumen_inmueble_contexto');
              if (!opcion || String(opcion.value || '') === '') {
                if (resumen) {
                  resumen.textContent = 'Selecciona una propiedad antes de traer datos al modelo.';
                }
                return;
              }

              const nombre = String(opcion.getAttribute('data-nombre') || '').trim();
              const valorCom = String(opcion.getAttribute('data-valor-comercial') || '').trim();
              const valorCat = String(opcion.getAttribute('data-valor-catastral') || '').trim();
              const tipoUso = String(opcion.getAttribute('data-tipo-uso') || '').trim().toLowerCase();
              const categoria = String(opcion.getAttribute('data-categoria') || '').trim();
              const tipoActivoData = String(opcion.getAttribute('data-tipo-activo') || '').trim();
              const ciudadData = String(opcion.getAttribute('data-ciudad') || '').trim();
              const estadoData = String(opcion.getAttribute('data-estado') || '').trim();
              const fuenteData = String(opcion.getAttribute('data-fuente') || '').trim();
              const areaM2Data = String(opcion.getAttribute('data-area-m2') || '').trim();
              const vacanciaPct = String(opcion.getAttribute('data-vacancia-pct') || '').trim();
              const hoy = new Date();
              const hoyIso = hoy.getFullYear() + '-' + String(hoy.getMonth() + 1).padStart(2, '0') + '-' + String(hoy.getDate()).padStart(2, '0');
              const normalizarNumero = function(valor, decimales) {
                const n = Number(String(valor || '').replace(',', '.'));
                if (!Number.isFinite(n)) {
                  return '0';
                }
                const limpio = Math.max(0, n);
                if (typeof decimales === 'number') {
                  return limpio.toFixed(decimales);
                }
                return String(Math.round(limpio));
              };
              const mapearUsoModelo = function(tipoUsoRaw) {
                const tipoNorm = String(tipoUsoRaw || '').toLowerCase();
                const tieneArriendo = tipoNorm.indexOf('arriendo') >= 0 || tipoNorm.indexOf('renta') >= 0;
                const tieneVenta = tipoNorm.indexOf('venta') >= 0 || tipoNorm.indexOf('valoriz') >= 0;
                if (tieneArriendo && tieneVenta) {
                  return 'Mixto';
                }
                if (tieneArriendo) {
                  return 'Renta';
                }
                if (tieneVenta) {
                  return 'Valorizacion';
                }
                return 'Renta';
              };

              const inputNombre = document.getElementById('nombre_activo');
              const inputTipoActivo = document.getElementById('tipo_activo');
              const inputCategoria = document.getElementById('categoria');
              const inputUso = document.getElementById('uso');
              const inputCiudad = document.getElementById('ciudad');
              const inputFechaAnalisis = document.getElementById('fecha_analisis');
              const inputValorCom = document.getElementById('valor_comercial');
              const inputValorCat = document.getElementById('valor_catastral');
              const inputValorSalida = document.getElementById('valor_salida');
              const inputHorizonte = document.getElementById('horizonte');
              const inputPertenecePh = document.getElementById('pertenece_ph');
              const inputAreaConstruida = document.getElementById('area_construida_m2');
              const inputAreaTerreno = document.getElementById('area_terreno_m2');
              const inputAreaPrivada = document.getElementById('area_privada_m2');
              const inputFuente = document.getElementById('fuente_valor_comercial');
              const inputEstado = document.getElementById('estado_ocupacional');
              if (inputNombre && nombre !== '') {
                inputNombre.value = nombre;
              }
              if (inputTipoActivo) {
                inputTipoActivo.value = tipoActivoData !== '' ? tipoActivoData : (inputTipoActivo.value || 'Inmueble');
              }
              if (inputCategoria) {
                inputCategoria.value = categoria !== '' ? categoria : inputCategoria.value;
              }
              if (inputUso) {
                inputUso.value = mapearUsoModelo(tipoUso);
              }
              if (inputCiudad) {
                inputCiudad.value = ciudadData !== '' ? ciudadData : inputCiudad.value;
              }
              if (inputFechaAnalisis && String(inputFechaAnalisis.value || '').trim() === '') {
                inputFechaAnalisis.value = hoyIso;
              }
              if (inputValorCom && valorCom !== '') {
                inputValorCom.value = normalizarNumero(valorCom);
              }
              if (inputValorCat && valorCat !== '') {
                inputValorCat.value = normalizarNumero(valorCat);
              }
              if (inputValorSalida && String(inputValorSalida.value || '').trim() === '') {
                inputValorSalida.value = '0';
              }
              if (inputHorizonte && Number(String(inputHorizonte.value || '').trim()) <= 0) {
                inputHorizonte.value = '10';
              }
              if (inputPertenecePh) {
                inputPertenecePh.value = 'no';
              }
              if (inputFuente) {
                inputFuente.value = fuenteData !== '' ? fuenteData : inputFuente.value;
              }
              if (inputEstado) {
                inputEstado.value = estadoData !== '' ? estadoData : inputEstado.value;
              }

              const selectUso = document.getElementById('uso');
              const selectCategoria = document.getElementById('categoria');
              const selectCiudad = document.getElementById('ciudad');
              if (selectUso) {
                if (tipoUso === 'arriendo') {
                  seleccionarOpcionPorTexto(selectUso, ['renta', 'arrendamiento']);
                } else if (tipoUso === 'mixto') {
                  seleccionarOpcionPorTexto(selectUso, ['mixto']);
                } else if (tipoUso === 'operativo') {
                  const ok = seleccionarOpcionPorTexto(selectUso, ['valorizacion', 'preservacion']);
                  if (!ok) {
                    seleccionarOpcionPorTexto(selectUso, ['mixto']);
                  }
                }
              }
              const selectTipoActivo = document.getElementById('tipo_activo');
              if (selectTipoActivo) {
                const okTipo = tipoActivoData !== '' ? seleccionarOpcionPorTexto(selectTipoActivo, [tipoActivoData]) : false;
                if (!okTipo) {
                  seleccionarOpcionPorTexto(selectTipoActivo, ['inmueble']);
                }
                sincronizarTipoActivo();
              }
              if (selectCategoria && categoria !== '') {
                seleccionarOpcionPorTexto(selectCategoria, [categoria]);
              }
              if (selectCiudad && ciudadData !== '') {
                seleccionarOpcionPorTexto(selectCiudad, [ciudadData]);
              }
              const selectFuenteValor = document.getElementById('fuente_valor_comercial');
              if (selectFuenteValor) {
                const candidatosFuente = fuenteData !== '' ?
                  [fuenteData, 'web', 'sucasa', 'api', 'interno'] :
                  ['web', 'sucasa', 'api', 'contabilidad', 'erp', 'interno'];
                seleccionarOpcionPorTexto(selectFuenteValor, candidatosFuente);
                sincronizarAyuda(selectFuenteValor);
              }
              const selectEstado = document.getElementById('estado_ocupacional');
              if (selectEstado && estadoData !== '') {
                seleccionarOpcionPorTexto(selectEstado, [estadoData, 'ocupado', 'publico', 'activo']);
                sincronizarAyuda(selectEstado);
              }
              const inputVacancia = document.getElementById('vacancia_pct');
              if (inputVacancia && vacanciaPct !== '' && !isNaN(Number(vacanciaPct))) {
                inputVacancia.value = normalizarNumero(vacanciaPct, 4);
                inputVacancia.setAttribute('data-manual', '0');
              }
              if (areaM2Data !== '' && !isNaN(Number(areaM2Data))) {
                const areaNum = Number(areaM2Data);
                if (inputAreaConstruida && (!inputAreaConstruida.value || Number(inputAreaConstruida.value) <= 0)) {
                  inputAreaConstruida.value = normalizarNumero(areaNum, 2);
                }
                if (inputAreaTerreno && (!inputAreaTerreno.value || Number(inputAreaTerreno.value) <= 0)) {
                  inputAreaTerreno.value = normalizarNumero(areaNum, 2);
                }
                if (inputAreaPrivada && (!inputAreaPrivada.value || Number(inputAreaPrivada.value) <= 0)) {
                  inputAreaPrivada.value = normalizarNumero(areaNum, 2);
                }
              }

              if (resumen) {
                resumen.textContent = 'Datos del inmueble cargados al modelo (variables internas para capitulos 3, 4 y 5 actualizadas).';
              }

              // Auto-cargar datos de Cap3 y Cap4 desde endpoint JSON
              precargarCap3Cap4DesdeFuente();
            };

            const precargarCap3Cap4DesdeFuente = function() {
              const selectInmueble = document.getElementById('inmueble_contexto_id');
              if (!selectInmueble) {
                return;
              }

              const inmuebleId = String(selectInmueble.value || '').trim();
              if (inmuebleId === '' || inmuebleId === '0') {
                return;
              }

              const url = 'index.php?ruta=patrimonial-obtener-inmueble&id=' + encodeURIComponent(inmuebleId);

              fetch(url, {
                  method: 'GET',
                  credentials: 'same-origin',
                  headers: {
                    'Accept': 'application/json'
                  }
                })
                .then(response => response.json())
                .then(data => {
                  if (!data.exito) {
                    console.warn('Error cargando datos del inmueble:', data.msg);
                    return;
                  }

                  // Pre popular Cap3
                  if (data.cap3_prepoblado) {
                    const cap3 = data.cap3_prepoblado;
                    const campos3 = ['inversion_valor_compra', 'inversion_tasa_notaria_pct', 'inversion_tasa_registro_pct',
                      'inversion_tasa_impuestos_pct', 'inversion_costo_notaria', 'inversion_costo_registro',
                      'inversion_costo_impuestos', 'canon', 'otros_ingresos', 'ocupacion',
                      'incremento_contrato_anio1_pct', 'puntos_adicionales_ingresos_pct', 'crecimiento_ingresos',
                      'administracion', 'predial', 'seguros', 'mantenimiento', 'capex', 'otros_egresos',
                      'escenario_egresos', 'crecimiento_egresos_escenario_pct'
                    ];

                    campos3.forEach(campo => {
                      const input = document.getElementById(campo);
                      if (input && cap3.hasOwnProperty(campo)) {
                        const valor = cap3[campo];
                        if (valor !== null && valor !== undefined && valor !== '') {
                          input.value = String(valor);
                          input.dispatchEvent(new Event('change', {
                            bubbles: true
                          }));
                        }
                      }
                    });
                  }

                  // Pre popular Cap4
                  if (data.cap4_prepoblado) {
                    const cap4 = data.cap4_prepoblado;
                    const campos4 = ['objetivo_inversion', 'perfil_riesgo_objetivo', 'prioridad_decision',
                      'criterio_riesgo', 'nivel_exigencia', 'tasa_descuento', 'tasa_objetivo',
                      'umbral_vpn_min', 'umbral_tir_min', 'umbral_roi_min', 'umbral_payback_max'
                    ];

                    campos4.forEach(campo => {
                      const input = document.getElementById(campo);
                      if (input && cap4.hasOwnProperty(campo)) {
                        const valor = cap4[campo];
                        if (valor !== null && valor !== undefined && valor !== '') {
                          input.value = String(valor);
                          input.dispatchEvent(new Event('change', {
                            bubbles: true
                          }));
                        }
                      }
                    });
                  }

                  // Pre popular variables de mercado en Cap2
                  if (data.variables_mercado) {
                    const vm = data.variables_mercado;
                    const camposMercado = ['precio_venta_m2_zona', 'precio_venta_m2_minimo', 'precio_venta_m2_maximo',
                      'precio_venta_m2_fuente', 'precio_venta_confiabilidad_pct', 'precio_venta_tendencia',
                      'canon_m2_mes_zona', 'canon_m2_mes_minimo', 'canon_m2_mes_maximo', 'canon_m2_mes_fuente',
                      'canon_confiabilidad_pct', 'canon_tendencia', 'infraestructura_puntaje',
                      'valorization_proyectada_5a_pct', 'tiempo_promedio_mercado_dias', 'estrato', 'rotacion_anual_pct', 'segmento'
                    ];

                    camposMercado.forEach(campo => {
                      const input = document.getElementById(campo);
                      if (input && vm.hasOwnProperty(campo)) {
                        const valor = vm[campo];
                        if (valor !== null && valor !== undefined && valor !== '') {
                          input.value = String(valor);
                          input.dispatchEvent(new Event('change', {
                            bubbles: true
                          }));
                        }
                      }
                    });
                  }

                  console.log('Cap3, Cap4 y variables de mercado pre-cargadas desde endpoint JSON');
                })
                .catch(error => {
                  console.error('Error en precarga de datos:', error);
                });
            };

            const sincronizarAyuda = function(select) {
              if (!select || !select.options) {
                return;
              }
              const targetSelector = select.getAttribute('data-ayuda-target');
              if (!targetSelector) {
                return;
              }
              const target = document.querySelector(targetSelector);
              if (!target) {
                return;
              }
              const opcion = select.options[select.selectedIndex];
              const ayuda = opcion ? String(opcion.getAttribute('data-ayuda') || '').trim() : '';
              target.textContent = ayuda !== '' ? ayuda : 'Sin descripcion academica configurada para esta opcion.';
            };

            const sincronizarPh = function() {
              const select = document.getElementById('pertenece_ph');
              const bloquePrivada = document.querySelector('.js-ph-area-privada-wrap');
              const inputPrivada = document.querySelector('.js-ph-area-privada-input');
              const bloquesNoPh = document.querySelectorAll('.js-no-ph-area-wrap');
              const inputsNoPh = document.querySelectorAll('.js-no-ph-area-input');
              if (!select || !bloquePrivada || !inputPrivada) {
                return;
              }
              const valor = String(select.value || '').toLowerCase();
              const esPh = valor === 'si' || valor === 's' || valor === '1' || valor.indexOf('pertenece') >= 0 || valor === 'ph';

              bloquePrivada.style.display = esPh ? '' : 'none';
              inputPrivada.disabled = !esPh;
              if (!esPh) {
                inputPrivada.value = '0';
              }

              bloquesNoPh.forEach(function(bloque) {
                bloque.style.display = esPh ? 'none' : '';
              });
              inputsNoPh.forEach(function(input) {
                input.disabled = esPh;
                if (esPh) {
                  input.value = '0';
                }
              });

              sincronizarTipoActivo();
            };

            const sincronizarTipoActivo = function() {
              const selectTipo = document.getElementById('tipo_activo');
              const selectPh = document.getElementById('pertenece_ph');
              const wrapConstruida = document.querySelector('.js-area-construida-wrap');
              const inputConstruida = document.getElementById('area_construida_m2');
              const ayudaTipo = document.getElementById('ayuda_tipo_activo_base');
              if (!selectTipo || !selectPh || !wrapConstruida || !inputConstruida) {
                return;
              }
              const tipo = String(selectTipo.value || '').toLowerCase();
              const valorPh = String(selectPh.value || '').toLowerCase();
              const esPh = valorPh === 'si' || valorPh === 's' || valorPh === '1' || valorPh.indexOf('pertenece') >= 0 || valorPh === 'ph';
              const esLote = tipo.indexOf('lote') >= 0;
              if (ayudaTipo) {
                if (esLote) {
                  ayudaTipo.textContent = 'Regla modelo: tipo Lote detectado. El analisis por m2 se calcula con area de terreno.';
                } else if (esPh) {
                  ayudaTipo.textContent = 'Regla modelo: activo en PH. El analisis por m2 se calcula con area privada.';
                } else {
                  ayudaTipo.textContent = 'Regla modelo: el analisis por m2 usa area construida (si no hay, toma area de terreno).';
                }
              }
              if (!esPh && esLote) {
                wrapConstruida.style.display = 'none';
                inputConstruida.disabled = true;
                inputConstruida.value = '0';
              } else if (!esPh) {
                wrapConstruida.style.display = '';
                inputConstruida.disabled = false;
              }
            };

            const sincronizarVacanciaPorEstado = function(forzar) {
              const selectEstado = document.getElementById('estado_ocupacional');
              const inputVacancia = document.getElementById('vacancia_pct');
              if (!selectEstado || !selectEstado.options || !inputVacancia) {
                return;
              }
              const opcion = selectEstado.options[selectEstado.selectedIndex];
              const vacanciaData = opcion ? String(opcion.getAttribute('data-vacancia') || '').trim() : '';
              const esNumero = vacanciaData !== '' && !isNaN(Number(vacanciaData));
              const manual = inputVacancia.getAttribute('data-manual') === '1';
              if (esNumero && (forzar || !manual || inputVacancia.value.trim() === '')) {
                inputVacancia.value = String(Number(vacanciaData));
              }
            };

            const leerNumeroSimple = function(id) {
              const el = document.getElementById(id);
              if (!el) {
                return 0;
              }
              let raw = String(el.value || '').trim();
              if (raw === '') {
                return 0;
              }
              raw = raw.replace(',', '.');
              const n = Number(raw);
              if (!Number.isFinite(n)) {
                return 0;
              }
              return Math.max(0, n);
            };

            const leerNumeroMoneda = function(id) {
              const el = document.getElementById(id);
              if (!el) {
                return 0;
              }
              const limpio = limpiarNumero(String(el.value || ''));
              if (limpio === '') {
                return 0;
              }
              const n = Number(limpio);
              if (!Number.isFinite(n)) {
                return 0;
              }
              return Math.max(0, n);
            };

            const escribirDecimal = function(id, valor, decimales) {
              const el = document.getElementById(id);
              if (!el) {
                return;
              }
              const n = Number(valor);
              if (!Number.isFinite(n)) {
                el.value = '0';
                return;
              }
              const d = typeof decimales === 'number' ? decimales : 4;
              el.value = n.toFixed(d);
            };

            const escribirEntero = function(id, valor) {
              const el = document.getElementById(id);
              if (!el) {
                return;
              }
              const n = Number(valor);
              el.value = Number.isFinite(n) ? String(Math.max(0, Math.round(n))) : '0';
            };

            const porcentajeSeguro = function(num, den) {
              const n = Number(num);
              const d = Number(den);
              if (!Number.isFinite(n) || !Number.isFinite(d) || d <= 0) {
                return 0;
              }
              return (n / d) * 100;
            };

            const diasDesdeIso = function(fechaIso) {
              const txt = String(fechaIso || '').trim();
              if (!/^\d{4}-\d{2}-\d{2}$/.test(txt)) {
                return 0;
              }
              const fecha = new Date(txt + 'T00:00:00');
              if (isNaN(fecha.getTime())) {
                return 0;
              }
              const hoy = new Date();
              hoy.setHours(0, 0, 0, 0);
              const ms = hoy.getTime() - fecha.getTime();
              if (!Number.isFinite(ms) || ms < 0) {
                return 0;
              }
              return Math.floor(ms / 86400000);
            };

            const recalcularHistorialComercial = function() {
              const contactos = leerNumeroSimple('hist_contactos_recibidos');
              const interesados = leerNumeroSimple('hist_interesados_calificados');
              const visitasEfectivas = leerNumeroSimple('hist_visitas_efectivas');
              const cierres = leerNumeroSimple('hist_cierres_logrados');
              escribirDecimal('hist_tasa_interes_pct', porcentajeSeguro(interesados, contactos), 4);
              escribirDecimal('hist_tasa_visita_pct', porcentajeSeguro(visitasEfectivas, interesados), 4);
              escribirDecimal('hist_tasa_cierre_pct', porcentajeSeguro(cierres, interesados), 4);

              ['web', 'portal', 'whatsapp', 'referidos', 'broker'].forEach(function(canal) {
                const c = leerNumeroSimple('hist_canal_' + canal + '_contactos');
                const r = leerNumeroSimple('hist_canal_' + canal + '_resultados');
                escribirDecimal('hist_canal_' + canal + '_efectividad_pct', porcentajeSeguro(r, c), 4);
              });

              const objFreqInputs = Array.from(document.querySelectorAll('.js-hist-obj-freq'));
              let totalObj = 0;
              objFreqInputs.forEach(function(input) {
                const raw = Number(String(input.value || '').replace(',', '.'));
                const val = Number.isFinite(raw) ? Math.max(0, Math.round(raw)) : 0;
                totalObj += val;
              });
              escribirEntero('hist_objecion_total', totalObj);
              objFreqInputs.forEach(function(input) {
                const codigo = String(input.getAttribute('data-obj-code') || '').trim();
                if (codigo === '') {
                  return;
                }
                const raw = Number(String(input.value || '').replace(',', '.'));
                const val = Number.isFinite(raw) ? Math.max(0, Math.round(raw)) : 0;
                const part = porcentajeSeguro(val, totalObj);
                escribirDecimal('hist_objecion_part_' + codigo, part, 4);
              });

              const precioInicial = leerNumeroMoneda('hist_precio_inicial');
              const precioActual = leerNumeroMoneda('hist_precio_actual');
              const variacion = precioInicial > 0 ? ((precioActual - precioInicial) / precioInicial) * 100 : 0;
              escribirDecimal('hist_variacion_precio_pct', variacion, 4);

              const fechaSubida = document.getElementById('hist_fecha_subida_sistema');
              const fechaGestion = document.getElementById('hist_fecha_ultima_gestion');
              const fechaVisita = document.getElementById('hist_fecha_ultima_visita');
              const fechaCambioPrecio = document.getElementById('hist_fecha_ultimo_cambio_precio');
              escribirEntero('hist_dias_inventario', diasDesdeIso(fechaSubida ? fechaSubida.value : ''));
              escribirEntero('hist_dias_sin_gestion', diasDesdeIso(fechaGestion ? fechaGestion.value : ''));
              escribirEntero('hist_dias_desde_ultima_visita', diasDesdeIso(fechaVisita ? fechaVisita.value : ''));
              escribirEntero('hist_dias_desde_cambio_precio', diasDesdeIso(fechaCambioPrecio ? fechaCambioPrecio.value : ''));

              const intensidad =
                leerNumeroSimple('hist_acc_llamadas') +
                leerNumeroSimple('hist_acc_correos') +
                leerNumeroSimple('hist_acc_mensajes') +
                leerNumeroSimple('hist_acc_visitas') +
                leerNumeroSimple('hist_acc_seguimientos');
              escribirEntero('hist_intensidad_gestion_total', intensidad);
            };

            const iniciar = function() {
              const form = document.getElementById('form-cap2-patrimonial');
              const selectClienteContexto = document.getElementById('cliente_contexto_id');
              const selectInmuebleContexto = document.getElementById('inmueble_contexto_id');
              const btnTraerInmueble = document.getElementById('btn_traer_inmueble_contexto');
              const inputBuscarCliente = document.getElementById('busqueda_cliente_contexto');
              const btnBuscarCliente = document.getElementById('btn_buscar_cliente_contexto');
              const btnLimpiarCliente = document.getElementById('btn_limpiar_cliente_contexto');
              const selectClienteOrigen = document.getElementById('cliente_origen');
              const clienteManualInputs = [
                document.getElementById('cliente_manual_nombre'),
                document.getElementById('cliente_manual_identificacion'),
                document.getElementById('cliente_manual_tipo'),
                document.getElementById('cliente_manual_telefono'),
                document.getElementById('cliente_manual_correo')
              ].filter(Boolean);
              const selectRequerimientoOrigen = document.getElementById('requerimiento_origen');
              const inputBusqCodigoInmueble = document.getElementById('busq_inm_codigo');
              const inputBusqPropietarioInmueble = document.getElementById('busq_inm_propietario');
              const inputBusqTipoInmueble = document.getElementById('busq_inm_tipo');
              const inputBusqCategoriaInmueble = document.getElementById('busq_inm_categoria');
              const inputBusqBarrioInmueble = document.getElementById('busq_inm_barrio');
              const inputBusqEstadoInmueble = document.getElementById('busq_inm_estado');
              const resumenFiltrosInmueble = document.getElementById('resumen_filtros_inmueble');
              const contadorCatalogoInmuebles = document.getElementById('contador_inmuebles_catalogo');
              const mensajeCatalogoInmuebles = document.getElementById('mensaje_inmuebles_catalogo');
              const itemsCatalogoInmuebles = Array.from(document.querySelectorAll('.js-inmueble-catalogo-item'));
              const botonesUsarInmuebleCatalogo = Array.from(document.querySelectorAll('.js-usar-inmueble-catalogo'));
              const btnBuscarInmueble = document.getElementById('btn_buscar_inmueble_contexto');
              const btnLimpiarInmueble = document.getElementById('btn_limpiar_inmueble_contexto');
              const acordeonCap2 = document.getElementById('acordeon_cap2_operativo');
              const itemClienteCap2 = document.getElementById('cap2-operativo-cliente-head') ? document.getElementById('cap2-operativo-cliente-head').closest('.accordion-item') : null;
              const itemInmuebleCap2 = document.getElementById('cap2-operativo-inmueble-head') ? document.getElementById('cap2-operativo-inmueble-head').closest('.accordion-item') : null;
              let ultimoInmuebleContextoSeleccionado = selectInmuebleContexto ? String(selectInmuebleContexto.value || '') : '';

              if (acordeonCap2 && itemInmuebleCap2 && itemClienteCap2 && acordeonCap2.firstElementChild === itemClienteCap2) {
                acordeonCap2.insertBefore(itemInmuebleCap2, itemClienteCap2);
              }

              const buscarClienteContexto = function() {
                if (!selectClienteContexto || !inputBuscarCliente) {
                  return;
                }
                const resumen = document.getElementById('resumen_cliente_contexto');
                const termino = String(inputBuscarCliente.value || '').trim();
                if (termino === '') {
                  if (resumen) {
                    resumen.textContent = 'Escribe un termino para buscar cliente de demanda (nombre, codigo, ID o tipo).';
                  }
                  return;
                }
                const op = buscarPrimeraCoincidenciaEnSelect(
                  selectClienteContexto,
                  termino,
                  ['data-nombre', 'data-codigo', 'data-identificacion', 'data-tipo', 'data-telefono', 'data-correo']
                );
                if (!op) {
                  if (resumen) {
                    resumen.textContent = 'No se encontro cliente de demanda con ese criterio de busqueda.';
                  }
                  return;
                }
                selectClienteContexto.value = op.value;
                sincronizarContextoCliente();
              };

              const onCambioInmuebleContexto = function() {
                if (!selectInmuebleContexto) {
                  return;
                }
                const previo = ultimoInmuebleContextoSeleccionado;
                sincronizarContextoInmueble();
                const actual = String(selectInmuebleContexto.value || '');
                if (previo !== '' && actual === '') {
                  limpiarCamposCap2DesdeContextoInmueble();
                }
                ultimoInmuebleContextoSeleccionado = actual;
              };

              const limpiarContextoInmuebleSeleccionado = function(mensaje) {
                if (!selectInmuebleContexto) {
                  return;
                }
                const resumen = document.getElementById('resumen_inmueble_contexto');
                const tieneSeleccion = String(selectInmuebleContexto.value || '') !== '';
                if (tieneSeleccion) {
                  selectInmuebleContexto.value = '';
                  onCambioInmuebleContexto();
                } else {
                  sincronizarContextoInmueble();
                }
                if (resumen && typeof mensaje === 'string' && mensaje.trim() !== '') {
                  resumen.textContent = mensaje;
                }
              };

              const obtenerCriteriosBusquedaInmueble = function() {
                const criterioCodigo = String(inputBusqCodigoInmueble ? inputBusqCodigoInmueble.value : '').trim().toLowerCase();
                const criterioPropietario = String(inputBusqPropietarioInmueble ? inputBusqPropietarioInmueble.value : '').trim().toLowerCase();
                const criterioTipo = String(inputBusqTipoInmueble ? inputBusqTipoInmueble.value : '').trim().toLowerCase();
                const criterioCategoria = String(inputBusqCategoriaInmueble ? inputBusqCategoriaInmueble.value : '').trim().toLowerCase();
                const criterioBarrio = String(inputBusqBarrioInmueble ? inputBusqBarrioInmueble.value : '').trim().toLowerCase();
                const criterioEstado = String(inputBusqEstadoInmueble ? inputBusqEstadoInmueble.value : '').trim().toLowerCase();
                const sinCriterios = criterioCodigo === '' &&
                  criterioPropietario === '' &&
                  criterioTipo === '' &&
                  criterioCategoria === '' &&
                  criterioBarrio === '' &&
                  criterioEstado === '';
                return {
                  codigo: criterioCodigo,
                  propietario: criterioPropietario,
                  tipo: criterioTipo,
                  categoria: criterioCategoria,
                  barrio: criterioBarrio,
                  estado: criterioEstado,
                  sinCriterios: sinCriterios
                };
              };

              const obtenerCoincidenciasInmueble = function(criterios) {
                if (!selectInmuebleContexto) {
                  return [];
                }
                const criteriosUsados = criterios || obtenerCriteriosBusquedaInmueble();
                const opciones = Array.from(selectInmuebleContexto.options || []);
                const resultados = [];
                for (let i = 0; i < opciones.length; i++) {
                  const opcion = opciones[i];
                  if (!opcion || String(opcion.value || '') === '') {
                    continue;
                  }
                  const getAttr = function(attr) {
                    return String(opcion.getAttribute(attr) || '').toLowerCase();
                  };
                  const codigo = getAttr('data-codigo');
                  const propietario = getAttr('data-propietario');
                  const tipo = getAttr('data-tipo-activo');
                  const categoria = getAttr('data-categoria');
                  const barrio = getAttr('data-barrio');
                  const direccion = getAttr('data-direccion');
                  const estado = getAttr('data-estado');
                  const coincide = (
                    (criteriosUsados.codigo === '' || codigo.indexOf(criteriosUsados.codigo) >= 0) &&
                    (criteriosUsados.propietario === '' || propietario.indexOf(criteriosUsados.propietario) >= 0) &&
                    (criteriosUsados.tipo === '' || tipo.indexOf(criteriosUsados.tipo) >= 0) &&
                    (criteriosUsados.categoria === '' || categoria.indexOf(criteriosUsados.categoria) >= 0) &&
                    (criteriosUsados.barrio === '' || barrio.indexOf(criteriosUsados.barrio) >= 0 || direccion.indexOf(criteriosUsados.barrio) >= 0) &&
                    (criteriosUsados.estado === '' || estado.indexOf(criteriosUsados.estado) >= 0)
                  );
                  if (coincide) {
                    resultados.push(opcion);
                  }
                }
                return resultados;
              };

              const sincronizarListadoCatalogoInmuebles = function(criterios) {
                if (!Array.isArray(itemsCatalogoInmuebles) || itemsCatalogoInmuebles.length === 0) {
                  return {
                    visibles: 0,
                    coincidencias: 0,
                    total: 0,
                    maximo: 4
                  };
                }
                const criteriosUsados = criterios || obtenerCriteriosBusquedaInmueble();
                const maximoVisibles = 4;
                let visibles = 0;
                let coincidencias = 0;
                itemsCatalogoInmuebles.forEach(function(item) {
                  const codigo = String(item.getAttribute('data-codigo') || '').toLowerCase();
                  const propietario = String(item.getAttribute('data-propietario') || '').toLowerCase();
                  const tipo = String(item.getAttribute('data-tipo') || '').toLowerCase();
                  const categoria = String(item.getAttribute('data-categoria') || '').toLowerCase();
                  const barrio = String(item.getAttribute('data-barrio') || '').toLowerCase();
                  const ciudad = String(item.getAttribute('data-ciudad') || '').toLowerCase();
                  const estado = String(item.getAttribute('data-estado') || '').toLowerCase();
                  const coincide = (
                    (criteriosUsados.codigo === '' || codigo.indexOf(criteriosUsados.codigo) >= 0) &&
                    (criteriosUsados.propietario === '' || propietario.indexOf(criteriosUsados.propietario) >= 0) &&
                    (criteriosUsados.tipo === '' || tipo.indexOf(criteriosUsados.tipo) >= 0) &&
                    (criteriosUsados.categoria === '' || categoria.indexOf(criteriosUsados.categoria) >= 0) &&
                    (criteriosUsados.barrio === '' || barrio.indexOf(criteriosUsados.barrio) >= 0 || ciudad.indexOf(criteriosUsados.barrio) >= 0) &&
                    (criteriosUsados.estado === '' || estado.indexOf(criteriosUsados.estado) >= 0)
                  );
                  if (coincide) {
                    coincidencias += 1;
                  }
                  const mostrar = coincide && visibles < maximoVisibles;
                  item.style.display = mostrar ? '' : 'none';
                  if (mostrar) {
                    visibles += 1;
                  }
                });
                if (contadorCatalogoInmuebles) {
                  contadorCatalogoInmuebles.textContent = 'Mostrando ' + visibles + ' de ' + coincidencias + ' coincidencias (maximo 4).';
                }
                if (mensajeCatalogoInmuebles) {
                  if (coincidencias === 0) {
                    mensajeCatalogoInmuebles.textContent = 'No hay inmuebles que cumplan con los filtros actuales.';
                  } else if (coincidencias > maximoVisibles) {
                    mensajeCatalogoInmuebles.textContent = 'Se muestran solo las primeras 4 coincidencias para mantener la pantalla limpia. Ajusta filtros para afinar.';
                  } else {
                    mensajeCatalogoInmuebles.textContent = 'Usa "Seleccionar" para enviar el inmueble al contexto y luego "Traer datos del inmueble".';
                  }
                }
                return {
                  visibles: visibles,
                  coincidencias: coincidencias,
                  total: itemsCatalogoInmuebles.length,
                  maximo: maximoVisibles,
                };
              };

              const actualizarResumenFiltrosInmueble = function(mensaje) {
                if (!resumenFiltrosInmueble || !selectInmuebleContexto) {
                  return;
                }
                const criterios = obtenerCriteriosBusquedaInmueble();
                if (typeof mensaje === 'string' && mensaje.trim() !== '') {
                  resumenFiltrosInmueble.textContent = mensaje;
                  sincronizarListadoCatalogoInmuebles(criterios);
                  return;
                }
                const totalOpciones = Array.from(selectInmuebleContexto.options || []).filter(function(op) {
                  return op && String(op.value || '') !== '';
                }).length;
                if (criterios.sinCriterios) {
                  const estadoListadoSinFiltros = sincronizarListadoCatalogoInmuebles(criterios);
                  resumenFiltrosInmueble.textContent = 'Sin filtros aplicados. Mostrando ' + estadoListadoSinFiltros.visibles + ' de ' + totalOpciones + ' propiedades (maximo 4).';
                  return;
                }
                const coincidencias = obtenerCoincidenciasInmueble(criterios).length;
                resumenFiltrosInmueble.textContent = 'Coincidencias: ' + coincidencias + ' de ' + totalOpciones + ' propiedades.';
                sincronizarListadoCatalogoInmuebles(criterios);
              };

              const buscarInmuebleContexto = function() {
                if (!selectInmuebleContexto) {
                  return;
                }
                const resumen = document.getElementById('resumen_inmueble_contexto');
                const criterios = obtenerCriteriosBusquedaInmueble();
                limpiarContextoInmuebleSeleccionado('Contexto anterior limpiado. Ejecutando nueva busqueda...');
                if (criterios.sinCriterios) {
                  if (resumen) {
                    resumen.textContent = 'Define al menos un criterio: codigo, propietario, tipo, categoria, barrio o estado.';
                  }
                  actualizarResumenFiltrosInmueble();
                  return;
                }
                const coincidencias = obtenerCoincidenciasInmueble(criterios);
                if (coincidencias.length === 0) {
                  if (resumen) {
                    resumen.textContent = 'No se encontro inmueble con los filtros indicados.';
                  }
                  actualizarResumenFiltrosInmueble();
                  return;
                }
                if (resumen) {
                  resumen.textContent = 'Coincidencias encontradas: ' + coincidencias.length + '. Selecciona una tarjeta y luego pulsa "Traer datos del inmueble".';
                }
                actualizarResumenFiltrosInmueble();
              };

              const selects = document.querySelectorAll('.js-pat-ayuda-select[data-ayuda-target]');
              selects.forEach(function(select) {
                sincronizarAyuda(select);
                select.addEventListener('change', function() {
                  sincronizarAyuda(select);
                });
              });

              const selectPh = document.getElementById('pertenece_ph');
              if (selectPh) {
                sincronizarPh();
                selectPh.addEventListener('change', sincronizarPh);
              }
              const selectTipo = document.getElementById('tipo_activo');
              if (selectTipo) {
                selectTipo.addEventListener('change', sincronizarTipoActivo);
                sincronizarTipoActivo();
              }
              const selectEstado = document.getElementById('estado_ocupacional');
              const inputVacancia = document.getElementById('vacancia_pct');
              const hiddenInmuebleContexto = document.getElementById('inmueble_contexto_nombre');
              if (inputVacancia) {
                inputVacancia.setAttribute('data-manual', '0');
                inputVacancia.addEventListener('input', function() {
                  inputVacancia.setAttribute('data-manual', '1');
                });
              }
              if (selectEstado) {
                sincronizarVacanciaPorEstado(false);
                selectEstado.addEventListener('change', function() {
                  sincronizarAyuda(selectEstado);
                  sincronizarVacanciaPorEstado(false);
                });
              }

              if (selectClienteContexto) {
                sincronizarContextoCliente();
                selectClienteContexto.addEventListener('change', sincronizarContextoCliente);
              }
              if (selectClienteOrigen) {
                sincronizarModoCliente();
                selectClienteOrigen.addEventListener('change', sincronizarModoCliente);
              }
              if (clienteManualInputs.length > 0) {
                clienteManualInputs.forEach(function(input) {
                  input.addEventListener('input', function() {
                    const origen = document.getElementById('cliente_origen');
                    if (origen && String(origen.value || '').toLowerCase() === 'manual') {
                      sincronizarClienteManualEnContexto();
                    }
                  });
                });
              }
              if (selectRequerimientoOrigen) {
                sincronizarModoRequerimiento();
                selectRequerimientoOrigen.addEventListener('change', sincronizarModoRequerimiento);
              }
              if (selectInmuebleContexto) {
                const huboContextoInmuebleHuerfano = String(selectInmuebleContexto.value || '') === '' &&
                  hiddenInmuebleContexto &&
                  String(hiddenInmuebleContexto.value || '').trim() !== '';
                sincronizarContextoInmueble();
                actualizarResumenFiltrosInmueble();
                ultimoInmuebleContextoSeleccionado = String(selectInmuebleContexto.value || '');
                if (huboContextoInmuebleHuerfano) {
                  limpiarCamposCap2DesdeContextoInmueble();
                }
                selectInmuebleContexto.addEventListener('change', onCambioInmuebleContexto);
              }
              if (btnTraerInmueble) {
                btnTraerInmueble.addEventListener('click', aplicarDatosInmuebleContexto);
              }
              if (btnBuscarCliente) {
                btnBuscarCliente.addEventListener('click', buscarClienteContexto);
              }
              if (inputBuscarCliente) {
                inputBuscarCliente.addEventListener('keydown', function(ev) {
                  if (ev.key === 'Enter') {
                    ev.preventDefault();
                    buscarClienteContexto();
                  }
                });
              }
              if (btnLimpiarCliente) {
                btnLimpiarCliente.addEventListener('click', function() {
                  if (!selectClienteContexto) {
                    return;
                  }
                  selectClienteContexto.value = '';
                  sincronizarContextoCliente();
                  const origen = document.getElementById('cliente_origen');
                  if (origen && String(origen.value || '').toLowerCase() === 'manual') {
                    const nombre = document.getElementById('cliente_manual_nombre');
                    const id = document.getElementById('cliente_manual_identificacion');
                    const tipo = document.getElementById('cliente_manual_tipo');
                    const tel = document.getElementById('cliente_manual_telefono');
                    const mail = document.getElementById('cliente_manual_correo');
                    if (nombre) {
                      nombre.value = '';
                    }
                    if (id) {
                      id.value = '';
                    }
                    if (tipo) {
                      tipo.value = '';
                    }
                    if (tel) {
                      tel.value = '';
                    }
                    if (mail) {
                      mail.value = '';
                    }
                    sincronizarClienteManualEnContexto();
                  }
                  if (inputBuscarCliente) {
                    inputBuscarCliente.value = '';
                  }
                });
              }
              if (btnBuscarInmueble) {
                btnBuscarInmueble.addEventListener('click', buscarInmuebleContexto);
              }
              if (botonesUsarInmuebleCatalogo.length > 0) {
                botonesUsarInmuebleCatalogo.forEach(function(btn) {
                  btn.addEventListener('click', function() {
                    if (!selectInmuebleContexto) {
                      return;
                    }
                    const id = String(btn.getAttribute('data-inmueble-id') || '').trim();
                    if (id === '') {
                      return;
                    }
                    selectInmuebleContexto.value = id;
                    onCambioInmuebleContexto();
                    const resumen = document.getElementById('resumen_inmueble_contexto');
                    const opcion = selectInmuebleContexto.options[selectInmuebleContexto.selectedIndex] || null;
                    if (resumen && opcion) {
                      resumen.textContent = 'Propiedad seleccionada desde listado: ' + String(opcion.textContent || '').trim() + '.';
                    }
                  });
                });
              }
              const inputsBusquedaInmueble = [
                inputBusqCodigoInmueble,
                inputBusqPropietarioInmueble,
                inputBusqTipoInmueble,
                inputBusqCategoriaInmueble,
                inputBusqBarrioInmueble,
                inputBusqEstadoInmueble
              ].filter(Boolean);
              inputsBusquedaInmueble.forEach(function(input) {
                input.addEventListener('input', function() {
                  limpiarContextoInmuebleSeleccionado('Cambiaste filtros. Contexto anterior limpiado para evitar mezclar inmuebles.');
                  actualizarResumenFiltrosInmueble();
                });
                input.addEventListener('keydown', function(ev) {
                  if (ev.key === 'Enter') {
                    ev.preventDefault();
                    buscarInmuebleContexto();
                  }
                });
              });
              if (btnLimpiarInmueble) {
                btnLimpiarInmueble.addEventListener('click', function() {
                  if (!selectInmuebleContexto) {
                    return;
                  }
                  selectInmuebleContexto.value = '';
                  onCambioInmuebleContexto();
                  if (inputBusqCodigoInmueble) {
                    inputBusqCodigoInmueble.value = '';
                  }
                  if (inputBusqPropietarioInmueble) {
                    inputBusqPropietarioInmueble.value = '';
                  }
                  if (inputBusqTipoInmueble) {
                    inputBusqTipoInmueble.value = '';
                  }
                  if (inputBusqCategoriaInmueble) {
                    inputBusqCategoriaInmueble.value = '';
                  }
                  if (inputBusqBarrioInmueble) {
                    inputBusqBarrioInmueble.value = '';
                  }
                  if (inputBusqEstadoInmueble) {
                    inputBusqEstadoInmueble.value = '';
                  }
                  const resumen = document.getElementById('resumen_inmueble_contexto');
                  if (resumen) {
                    resumen.textContent = 'Contexto de propiedad limpiado. Los campos del activo fueron reiniciados.';
                  }
                  actualizarResumenFiltrosInmueble();
                });
              }

              const camposHistorial = Array.from(document.querySelectorAll(
                '.js-hist-num, .js-hist-date, .js-hist-obj-freq, .js-hist-canal-contactos, .js-hist-canal-resultados, .js-hist-accion'
              ));
              camposHistorial.forEach(function(input) {
                input.addEventListener('input', recalcularHistorialComercial);
                input.addEventListener('change', recalcularHistorialComercial);
              });

              const moneyInputs = document.querySelectorAll('.js-money-input');
              moneyInputs.forEach(function(input) {
                input.value = formatearMiles(input.value);
                input.addEventListener('input', function() {
                  const caretAtEnd = input.selectionStart === input.value.length;
                  input.value = formatearMiles(input.value);
                  if (caretAtEnd) {
                    input.setSelectionRange(input.value.length, input.value.length);
                  }
                  if (input.classList.contains('js-hist-money')) {
                    recalcularHistorialComercial();
                  }
                });
                input.addEventListener('blur', function() {
                  if (input.value.trim() === '') {
                    input.value = '0';
                    if (input.classList.contains('js-hist-money')) {
                      recalcularHistorialComercial();
                    }
                    return;
                  }
                  input.value = formatearMiles(input.value);
                  if (input.classList.contains('js-hist-money')) {
                    recalcularHistorialComercial();
                  }
                });
              });

              recalcularHistorialComercial();

              if (form) {
                form.addEventListener('submit', function() {
                  moneyInputs.forEach(function(input) {
                    const limpio = limpiarNumero(input.value);
                    input.value = limpio === '' ? '0' : limpio;
                  });
                });
              }
            };

            if (document.readyState === 'loading') {
              document.addEventListener('DOMContentLoaded', iniciar);
              return;
            }
            iniciar();
          })();
        </script>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($seccionActiva === 'cap3'): ?>
    <section class="card border-0 shadow-sm mb-4">
      <?php $capituloCard('cap3', '3. Logica financiera detallada'); ?>
      <div class="alert alert-warning border small mb-3">
        <div class="fw-semibold mb-1">Trazabilidad con el modelo documental recibido</div>
        <div>En el informe tecnico, el capitulo 3 corresponde a descripcion general del inmueble (tipo, uso, ubicacion, terreno, construccion y PH).</div>
        <div class="mt-1">En este flujo patrimonial, esa base descriptiva se consolida en capitulo 2 y alimenta automaticamente esta hoja financiera para proyectar ingresos, egresos y caja.</div>
      </div>
      <?php
      $vacanciaCap2 = max(0.0, min(100.0, (float)$valor('vacancia_pct', '0')));
      $ocupacionCap3 = max(0.0, 100.0 - $vacanciaCap2);
      $frecuenciaCap3 = (string)$valor('frecuencia', $frecuencias[0] ?? 'mensual');
      $factorCap3 = match (strtolower($frecuenciaCap3)) {
        'anual' => 1,
        'trimestral' => 4,
        'semestral' => 2,
        default => 12,
      };
      $canonCap3 = max(0.0, (float)$valor('canon', '0'));
      $otrosIngresosCap3 = max(0.0, (float)$valor('otros_ingresos', '0'));
      $ingresoBrutoCap3 = (($canonCap3 * $factorCap3) * ($ocupacionCap3 / 100)) + ($otrosIngresosCap3 * $factorCap3);
      $valorComercialCap3 = max(0.0, (float)$valor('valor_comercial', '0'));
      $valorCatastralCap3 = max(0.0, (float)$valor('valor_catastral', '0'));
      $valorSalidaCap3 = max(0.0, (float)$valor('valor_salida', '0'));
      $inversionModoCostosCap3 = strtolower(trim((string)$valor('inversion_modo_costos', 'estimado_api')));
      if (!in_array($inversionModoCostosCap3, ['estimado_api', 'manual'], true)) {
        $inversionModoCostosCap3 = 'estimado_api';
      }
      $inversionValorCompraCap3 = max(0.0, (float)$valor('inversion_valor_compra', (string)$valorComercialCap3));
      $inversionTasaNotariaPctCap3 = max(0.0, (float)$valor('inversion_tasa_notaria_pct', '0.3000'));
      $inversionTasaRegistroPctCap3 = max(0.0, (float)$valor('inversion_tasa_registro_pct', '1.6700'));
      $inversionTasaImpuestosPctCap3 = max(0.0, (float)$valor('inversion_tasa_impuestos_pct', '1.0000'));
      $inversionTasaComisionPctCap3 = max(0.0, (float)$valor('inversion_tasa_comision_pct', '0.0000'));
      $inversionCostoNotariaCap3 = trim((string)$valor('inversion_costo_notaria', '')) !== ''
        ? max(0.0, (float)$valor('inversion_costo_notaria', '0'))
        : max(0.0, $inversionValorCompraCap3 * ($inversionTasaNotariaPctCap3 / 100.0));
      $inversionCostoRegistroCap3 = trim((string)$valor('inversion_costo_registro', '')) !== ''
        ? max(0.0, (float)$valor('inversion_costo_registro', '0'))
        : max(0.0, $inversionValorCompraCap3 * ($inversionTasaRegistroPctCap3 / 100.0));
      $inversionCostoImpuestosCap3 = trim((string)$valor('inversion_costo_impuestos', '')) !== ''
        ? max(0.0, (float)$valor('inversion_costo_impuestos', '0'))
        : max(0.0, $inversionValorCompraCap3 * ($inversionTasaImpuestosPctCap3 / 100.0));
      $inversionCostoComisionCap3 = trim((string)$valor('inversion_costo_comision', '')) !== ''
        ? max(0.0, (float)$valor('inversion_costo_comision', '0'))
        : max(0.0, $inversionValorCompraCap3 * ($inversionTasaComisionPctCap3 / 100.0));
      $inversionCostoEstudioTitulosCap3 = max(0.0, (float)$valor('inversion_costo_estudio_titulos', '0'));
      $inversionCostoAdecuacionesCap3 = max(0.0, (float)$valor('inversion_costo_adecuaciones', '0'));
      $inversionCostoOtrosCap3 = max(0.0, (float)$valor('inversion_costo_otros', '0'));
      $inversionCostosIncurridosCap3 = trim((string)$valor('inversion_costos_incurridos_total', '')) !== ''
        ? max(0.0, (float)$valor('inversion_costos_incurridos_total', '0'))
        : ($inversionCostoNotariaCap3 + $inversionCostoRegistroCap3 + $inversionCostoImpuestosCap3 + $inversionCostoComisionCap3 + $inversionCostoEstudioTitulosCap3 + $inversionCostoAdecuacionesCap3 + $inversionCostoOtrosCap3);
      $inversionInicialTotalCap3 = trim((string)$valor('inversion_inicial_total', '')) !== ''
        ? max(0.0, (float)$valor('inversion_inicial_total', '0'))
        : ($inversionValorCompraCap3 + $inversionCostosIncurridosCap3);
      $horizonteCap3 = max(1, min(40, (int)$valor('horizonte', '10')));
      $areaAnalisisCap3 = max(0.0, (float)$valor('area_m2', '0'));
      $detalleGastosGuardado = $valor('gastos_operativos_detalle', []);
      if (!is_array($detalleGastosGuardado)) {
        $detalleGastosGuardado = [];
      }
      $detalleGastosMapa = [];
      foreach ($detalleGastosGuardado as $itemDetalleGuardado) {
        $codigoDetalle = trim((string)($itemDetalleGuardado['codigo'] ?? ''));
        if ($codigoDetalle === '') {
          continue;
        }
        $detalleGastosMapa[$codigoDetalle] = is_array($itemDetalleGuardado) ? $itemDetalleGuardado : [];
      }
      $usarDetalleOtrosCap3 = (string)$valor('usar_detalle_otros_egresos', '1') === '1';
      $detalleTieneDatosCap3 = $detalleGastosMapa !== [];
      $tipoActivoCap3 = strtolower(trim((string)$valor('tipo_activo', '')));
      $gastosPlantillaCodigoCap3 = strtolower(trim((string)$valor('gastos_plantilla_codigo', '')));
      $plantillasIndexCap3 = [];
      foreach ($plantillasGastoCatalogo as $plantillaTmp) {
        $codigoPlantillaTmp = strtolower(trim((string)($plantillaTmp['codigo'] ?? '')));
        if ($codigoPlantillaTmp === '') {
          continue;
        }
        $plantillasIndexCap3[$codigoPlantillaTmp] = is_array($plantillaTmp) ? $plantillaTmp : [];
      }
      if ($gastosPlantillaCodigoCap3 !== '' && !isset($plantillasIndexCap3[$gastosPlantillaCodigoCap3])) {
        $gastosPlantillaCodigoCap3 = '';
      }
      if ($gastosPlantillaCodigoCap3 === '' && $tipoActivoCap3 !== '') {
        foreach ($plantillasGastoCatalogo as $plantillaTmp) {
          $codigoPlantillaTmp = strtolower(trim((string)($plantillaTmp['codigo'] ?? '')));
          if ($codigoPlantillaTmp === '') {
            continue;
          }
          $tiposPlantillaTmp = is_array($plantillaTmp['tipos'] ?? null) ? $plantillaTmp['tipos'] : [];
          $tiposNormTmp = array_map(static fn($item): string => strtolower(trim((string)$item)), $tiposPlantillaTmp);
          if (in_array('*', $tiposNormTmp, true) || in_array($tipoActivoCap3, $tiposNormTmp, true)) {
            $gastosPlantillaCodigoCap3 = $codigoPlantillaTmp;
            break;
          }
        }
      }
      $plantillaActivaCap3 = is_array($plantillasIndexCap3[$gastosPlantillaCodigoCap3] ?? null) ? $plantillasIndexCap3[$gastosPlantillaCodigoCap3] : [];
      $plantillaDescripcionCap3 = trim((string)($plantillaActivaCap3['descripcion'] ?? ''));
      $plantillaTiposCap3 = is_array($plantillaActivaCap3['tipos'] ?? null) ? $plantillaActivaCap3['tipos'] : [];

      $adminPct = max(0.0, (float)$valor('admin_pct_sugerido', (string)($paramGastos['admin_pct'] ?? 8)));
      $predialMetodo = (string)$valor('predial_metodo', 'tasa_catastral');
      if (!in_array($predialMetodo, ['factura', 'tasa_catastral'], true)) {
        $predialMetodo = 'tasa_catastral';
      }
      $predialFactura = max(0.0, (float)$valor('predial_factura_valor', '0'));
      $predialTasa = max(0.0, (float)$valor('predial_tasa_pct', (string)($paramGastos['predial_tasa_pct'] ?? 1)));

      $segurosMetodo = (string)$valor('seguros_metodo', 'tasa_comercial');
      if (!in_array($segurosMetodo, ['factura', 'tasa_comercial'], true)) {
        $segurosMetodo = 'tasa_comercial';
      }
      $segurosFactura = max(0.0, (float)$valor('seguros_factura_valor', '0'));
      $segurosTasa = max(0.0, (float)$valor('seguros_tasa_pct', (string)($paramGastos['seguros_tasa_pct'] ?? 0.35)));

      $mantenimientoPct = max(0.0, (float)$valor('mantenimiento_pct_sugerido', (string)($paramGastos['mantenimiento_pct'] ?? 1.2)));
      $capexPct = max(0.0, (float)$valor('capex_pct_sugerido', (string)($paramGastos['capex_pct'] ?? 0.8)));
      $otrosPct = max(0.0, (float)$valor('otros_pct_sugerido', (string)($paramGastos['otros_pct'] ?? 1.5)));

      $sugAdmin = $ingresoBrutoCap3 * ($adminPct / 100);
      $sugPredial = $predialMetodo === 'factura' ? $predialFactura : ($valorCatastralCap3 * ($predialTasa / 100));
      $sugSeguros = $segurosMetodo === 'factura' ? $segurosFactura : ($valorComercialCap3 * ($segurosTasa / 100));
      $sugMantenimiento = $valorComercialCap3 * ($mantenimientoPct / 100);
      $sugCapex = $valorComercialCap3 * ($capexPct / 100);
      $sugOtros = $ingresoBrutoCap3 * ($otrosPct / 100);

      $administracionCap3 = max(0.0, (float)$valor('administracion', (string)$sugAdmin));
      $predialCap3 = max(0.0, (float)$valor('predial', (string)$sugPredial));
      $segurosCap3 = max(0.0, (float)$valor('seguros', (string)$sugSeguros));
      $mantenimientoCap3 = max(0.0, (float)$valor('mantenimiento', (string)$sugMantenimiento));
      $capexCap3 = max(0.0, (float)$valor('capex', (string)$sugCapex));
      $otrosEgresosCap3 = max(0.0, (float)$valor('otros_egresos', (string)$sugOtros));

      $ipcProyectadoCap3 = max(0.0, (float)$valor('ipc_proyectado_pct', $config['inflacion'] ?? 5));
      $puntosIngCap3 = (float)$valor('puntos_adicionales_ingresos_pct', 0);
      $incrementoContratoAnio1Cap3 = (float)$valor('incremento_contrato_anio1_pct', $ipcProyectadoCap3);
      $ipcModoCap3 = strtolower(trim((string)$valor('ipc_modo', 'automatico')));
      if (!in_array($ipcModoCap3, ['automatico', 'manual'], true)) {
        $ipcModoCap3 = 'automatico';
      }
      $ipcMetodoCap3 = strtolower(trim((string)$valor('ipc_metodo', 'mejor_error')));
      if (!in_array($ipcMetodoCap3, ['mejor_error', 'promedio_movil', 'promedio_ponderado', 'suavizamiento_exp', 'tendencia_lineal', 'drift'], true)) {
        $ipcMetodoCap3 = 'promedio_movil';
      }
      if ($ipcMetodoCap3 === 'mejor_error') {
        $ipcMetodoCap3 = 'promedio_movil';
      }
      $ipcAjusteAnualCap3 = (float)$valor('ipc_ajuste_anual_pp', 0);
      $ipcHistoricoCap3 = $valor('ipc_historial', []);
      if (!is_array($ipcHistoricoCap3) || $ipcHistoricoCap3 === []) {
        $ipcHistoricoCap3 = is_array($ipcHistoricoDefectoPatrimonial ?? null) ? $ipcHistoricoDefectoPatrimonial : [];
      }
      $ipcProyeccionCap3 = $valor('ipc_proyeccion', []);
      if (!is_array($ipcProyeccionCap3)) {
        $ipcProyeccionCap3 = [];
      }
      $descuentosAnalistaCap3 = $valor('descuentos_analista_ingresos', []);
      if (!is_array($descuentosAnalistaCap3)) {
        $descuentosAnalistaCap3 = [];
      }
      $descuentoAnio2Cap3 = 0.0;
      foreach ($descuentosAnalistaCap3 as $filaDesc) {
        if ((int)($filaDesc['anio'] ?? 0) === 2) {
          $descuentoAnio2Cap3 = max(-95.0, min(100.0, (float)($filaDesc['valor'] ?? 0)));
          break;
        }
      }
      $escenariosEgresosCap3 = [
        'base' => [
          'etiqueta' => 'Base (IPC fijo)',
          'valor' => max(0.0, (float)($paramGastos['escenario_base_pct'] ?? ($config['crecimiento_egresos'] ?? 4))),
        ],
        'conservador' => [
          'etiqueta' => 'Conservador',
          'valor' => max(0.0, (float)($paramGastos['escenario_conservador_pct'] ?? 6)),
        ],
        'estres' => [
          'etiqueta' => 'Estres',
          'valor' => max(0.0, (float)($paramGastos['escenario_estres_pct'] ?? 8)),
        ],
        'manual' => [
          'etiqueta' => 'Manual',
          'valor' => max(0.0, (float)($paramGastos['escenario_base_pct'] ?? ($config['crecimiento_egresos'] ?? 4))),
        ],
      ];
      $escenarioEgresosCap3 = strtolower(trim((string)$valor('escenario_egresos', 'base')));
      if (!isset($escenariosEgresosCap3[$escenarioEgresosCap3])) {
        $escenarioEgresosCap3 = 'base';
      }
      $egresosModoCap3 = strtolower(trim((string)$valor('egresos_modo', 'porcentaje_constante')));
      if (!in_array($egresosModoCap3, ['porcentaje_constante', 'valor_fijo_anual', 'porcentaje_anual_manual'], true)) {
        $egresosModoCap3 = 'porcentaje_constante';
      }
      $egresosProyeccionCap3 = $valor('egresos_proyeccion', []);
      if (!is_array($egresosProyeccionCap3)) {
        $egresosProyeccionCap3 = [];
      }
      $crecIngresosBaseCap3 = $ipcProyectadoCap3 + $puntosIngCap3;
      $crecIngresosAplicadoDefectoCap3 = $horizonteCap3 > 1
        ? max(-95.0, min(100.0, $ipcProyectadoCap3 + $puntosIngCap3 - $descuentoAnio2Cap3))
        : max(-95.0, $crecIngresosBaseCap3);
      $crecIngresosCap3 = (float)$valor('crecimiento_ingresos', $crecIngresosAplicadoDefectoCap3);
      $crecEgresosEscenarioCap3 = (float)$valor('crecimiento_egresos_escenario_pct', (string)$escenariosEgresosCap3[$escenarioEgresosCap3]['valor']);
      $crecEgresosCap3 = (float)$valor('crecimiento_egresos', $crecEgresosEscenarioCap3);

      $egresoBaseCap3 = $administracionCap3 + $predialCap3 + $segurosCap3 + $mantenimientoCap3 + $capexCap3 + $otrosEgresosCap3;
      $flujoAnio1Cap3 = $ingresoBrutoCap3 - $egresoBaseCap3;
      $margenCap3 = $ingresoBrutoCap3 > 0 ? ($flujoAnio1Cap3 / $ingresoBrutoCap3) * 100 : 0;
      $ipcSyncEstado = strtolower(trim((string)($ipcSync['estado'] ?? '')));
      $ipcSyncBadgeClass = match ($ipcSyncEstado) {
        'sincronizado', 'sincronizado_sin_persistencia' => 'bg-success-subtle text-success border border-success-subtle',
        'cache', 'manual', 'defecto' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        default => 'bg-danger-subtle text-danger border border-danger-subtle',
      };
      $ipcSyncEstadoTexto = trim((string)($ipcSync['mensaje'] ?? ''));
      if ($ipcSyncEstadoTexto === '') {
        $ipcSyncEstadoTexto = 'Estado de sincronizacion IPC no disponible.';
      }
      $ipcSyncFuenteTxt = trim((string)($ipcSync['fuente'] ?? ''));
      $ipcSyncUltimoOkTxt = trim((string)($ipcSync['ultimo_ok'] ?? ''));
      $ipcSyncPeriodoTxt = trim((string)($ipcSync['ultimo_periodo'] ?? ''));
      ?>
      <div class="alert alert-light border small mb-3">
        <strong>Regla del modelo:</strong> en esta hoja ya no se digita ocupacion. Se toma automaticamente desde vacancia del capitulo 2.
        Formula: <code>ocupacion = 100 - vacancia</code>.
      </div>

      <div class="accordion mb-3" id="acordeon-academia-cap3">
        <div class="accordion-item">
          <h2 class="accordion-header" id="cap3-academia-head">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cap3-academia-body" aria-expanded="false" aria-controls="cap3-academia-body">
              Academia rapida (impacto de variables)
            </button>
          </h2>
          <div id="cap3-academia-body" class="accordion-collapse collapse" aria-labelledby="cap3-academia-head" data-bs-parent="#acordeon-academia-cap3">
            <div class="accordion-body small">
              <p class="mb-2"><strong>Canon + frecuencia + ocupacion:</strong> construyen el ingreso bruto anual base.</p>
              <p class="mb-2"><strong>Ingresos:</strong> ano 1 conserva pacto contractual. Desde ano 2 se aplica: IPC proyectado + puntos contractuales - descuento del analista.</p>
              <p class="mb-2"><strong>Predial:</strong> se puede cargar por factura o estimar por tasa sobre valor catastral.</p>
              <p class="mb-2"><strong>Seguros:</strong> se puede cargar por factura/poliza o estimar por tasa sobre valor comercial.</p>
              <p class="mb-2"><strong>Gastos detallados:</strong> cada rubro permite elegir base de calculo automatica o manual, y el analista puede sobreescribir el valor final.</p>
              <p class="mb-0"><strong>Trazabilidad:</strong> se guarda historico IPC, metodo de pronostico, error estadistico y serie final usada para calcular.</p>
            </div>
          </div>
        </div>
      </div>

      <form id="form-cap3-patrimonial" method="POST" action="<?= e(ruta_url('patrimonial-guardar-borrador')) ?>" class="row g-3" novalidate>
        <?= input_csrf() ?>
        <input type="hidden" name="seccion_patrimonial" value="cap3">
        <input type="hidden" name="siguiente_seccion" value="cap4">
        <input type="hidden" id="cap3_ref_valor_comercial" value="<?= e(number_format($valorComercialCap3, 4, '.', '')) ?>">
        <input type="hidden" id="cap3_ref_valor_catastral" value="<?= e(number_format($valorCatastralCap3, 4, '.', '')) ?>">
        <input type="hidden" id="cap3_ref_horizonte" value="<?= e((string)$horizonteCap3) ?>">
        <input type="hidden" id="cap3_ref_valor_salida" value="<?= e(number_format($valorSalidaCap3, 4, '.', '')) ?>">
        <input type="hidden" id="cap3_ref_area_m2" value="<?= e(number_format($areaAnalisisCap3, 4, '.', '')) ?>">
        <input type="hidden" id="cap3_estimar_costos_url" value="<?= e(ruta_url('patrimonial-estimar-costos-adquisicion')) ?>">
        <input type="hidden" id="gastos_detalle_total" name="gastos_detalle_total" value="0">
        <input type="hidden" id="cap3_detalle_tiene_datos" value="<?= $detalleTieneDatosCap3 ? '1' : '0' ?>">
        <input type="hidden" id="ipc_historial_json" name="ipc_historial_json" value='<?= e((string)json_encode($ipcHistoricoCap3, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>'>
        <input type="hidden" id="ipc_proyeccion_json" name="ipc_proyeccion_json" value='<?= e((string)json_encode($ipcProyeccionCap3, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>'>
        <input type="hidden" id="descuentos_ingresos_json" name="descuentos_ingresos_json" value='<?= e((string)json_encode($descuentosAnalistaCap3, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>'>
        <input type="hidden" id="egresos_proyeccion_json" name="egresos_proyeccion_json" value='<?= e((string)json_encode($egresosProyeccionCap3, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>'>

        <div class="col-12">
          <div class="alert alert-info border mb-2">
            <div class="fw-semibold mb-1">Separacion didactica del capitulo 3</div>
            <p class="small mb-0">1) Definir inversion inicial (compra + costos incurridos). 2) Capturar ingreso actual. 3) Proyectar ingresos. 4) Proyectar y estructurar egresos. Las tasas de evaluacion y umbrales se configuran en capitulo 4.</p>
          </div>
          <div class="accordion" id="cap3_bloques_accordion">
            <div class="accordion-item border">
              <h2 class="accordion-header" id="cap3_head_inversion_inicial">
                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#cap3_inversion_inicial" aria-expanded="true" aria-controls="cap3_inversion_inicial">
                  <span class="fw-semibold">1) Inversion inicial y costos incurridos</span>
                  <span class="badge text-bg-dark ms-2">Base del flujo</span>
                </button>
              </h2>
              <div id="cap3_inversion_inicial" class="accordion-collapse collapse show" aria-labelledby="cap3_head_inversion_inicial" data-bs-parent="#cap3_bloques_accordion">
                <div class="accordion-body">
                  <div class="alert alert-light border small mb-3">
                    Este bloque define el <strong>flujo ano 0</strong> del proyecto: valor de compra + costos de adquisicion (notaria, registro, impuestos, comision y otros).
                  </div>
                  <div class="row g-3">
                    <div class="col-lg-3">
                      <label class="form-label d-flex align-items-center gap-2">
                        <span>Modo costos adquisicion</span>
                        <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" title="Estimado API: calcula por tasas y puede consultar API externa si esta configurada. Manual: editas directamente los costos."></i>
                      </label>
                      <select class="form-select js-cap3-recalc" id="inversion_modo_costos" name="inversion_modo_costos">
                        <option value="estimado_api" <?= $inversionModoCostosCap3 === 'estimado_api' ? 'selected' : '' ?>>Estimado API</option>
                        <option value="manual" <?= $inversionModoCostosCap3 === 'manual' ? 'selected' : '' ?>>Manual</option>
                      </select>
                    </div>
                    <div class="col-lg-5">
                      <label class="form-label d-flex align-items-center gap-2">
                        <span>Valor compra del inmueble</span>
                        <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" title="Precio base de adquisicion antes de costos notariales/registro/impuestos y otros costos de cierre."></i>
                      </label>
                      <input type="text" inputmode="numeric" autocomplete="off" id="inversion_valor_compra" name="inversion_valor_compra" class="form-control text-end js-cap3-money js-cap3-recalc" value="<?= e($formatoMilesEntero($inversionValorCompraCap3)) ?>">
                    </div>
                    <div class="col-lg-4 d-flex align-items-end">
                      <div class="w-100">
                        <button type="button" class="btn btn-outline-primary w-100" id="cap3_calcular_costos_api">Calcular costos (API / local)</button>
                        <small class="text-secondary d-block mt-1" id="cap3_api_costos_estado"></small>
                      </div>
                    </div>

                    <div class="col-md-3">
                      <label class="form-label">Tasa notaria (%)</label>
                      <input type="number" min="0" step="0.0001" class="form-control js-cap3-recalc" id="inversion_tasa_notaria_pct" name="inversion_tasa_notaria_pct" value="<?= e(number_format($inversionTasaNotariaPctCap3, 4, '.', '')) ?>">
                    </div>
                    <div class="col-md-3">
                      <label class="form-label">Tasa registro (%)</label>
                      <input type="number" min="0" step="0.0001" class="form-control js-cap3-recalc" id="inversion_tasa_registro_pct" name="inversion_tasa_registro_pct" value="<?= e(number_format($inversionTasaRegistroPctCap3, 4, '.', '')) ?>">
                    </div>
                    <div class="col-md-3">
                      <label class="form-label">Tasa impuestos (%)</label>
                      <input type="number" min="0" step="0.0001" class="form-control js-cap3-recalc" id="inversion_tasa_impuestos_pct" name="inversion_tasa_impuestos_pct" value="<?= e(number_format($inversionTasaImpuestosPctCap3, 4, '.', '')) ?>">
                    </div>
                    <div class="col-md-3">
                      <label class="form-label">Tasa comision (%)</label>
                      <input type="number" min="0" step="0.0001" class="form-control js-cap3-recalc" id="inversion_tasa_comision_pct" name="inversion_tasa_comision_pct" value="<?= e(number_format($inversionTasaComisionPctCap3, 4, '.', '')) ?>">
                    </div>

                    <div class="col-md-3">
                      <label class="form-label">Costo notaria</label>
                      <input type="text" inputmode="numeric" autocomplete="off" id="inversion_costo_notaria" name="inversion_costo_notaria" class="form-control text-end js-cap3-money js-cap3-recalc" value="<?= e($formatoMilesEntero($inversionCostoNotariaCap3)) ?>">
                    </div>
                    <div class="col-md-3">
                      <label class="form-label">Costo registro</label>
                      <input type="text" inputmode="numeric" autocomplete="off" id="inversion_costo_registro" name="inversion_costo_registro" class="form-control text-end js-cap3-money js-cap3-recalc" value="<?= e($formatoMilesEntero($inversionCostoRegistroCap3)) ?>">
                    </div>
                    <div class="col-md-3">
                      <label class="form-label">Costo impuestos</label>
                      <input type="text" inputmode="numeric" autocomplete="off" id="inversion_costo_impuestos" name="inversion_costo_impuestos" class="form-control text-end js-cap3-money js-cap3-recalc" value="<?= e($formatoMilesEntero($inversionCostoImpuestosCap3)) ?>">
                    </div>
                    <div class="col-md-3">
                      <label class="form-label">Costo comision</label>
                      <input type="text" inputmode="numeric" autocomplete="off" id="inversion_costo_comision" name="inversion_costo_comision" class="form-control text-end js-cap3-money js-cap3-recalc" value="<?= e($formatoMilesEntero($inversionCostoComisionCap3)) ?>">
                    </div>

                    <div class="col-md-4">
                      <label class="form-label">Estudio de titulos</label>
                      <input type="text" inputmode="numeric" autocomplete="off" id="inversion_costo_estudio_titulos" name="inversion_costo_estudio_titulos" class="form-control text-end js-cap3-money js-cap3-recalc" value="<?= e($formatoMilesEntero($inversionCostoEstudioTitulosCap3)) ?>">
                    </div>
                    <div class="col-md-4">
                      <label class="form-label">Adecuaciones iniciales</label>
                      <input type="text" inputmode="numeric" autocomplete="off" id="inversion_costo_adecuaciones" name="inversion_costo_adecuaciones" class="form-control text-end js-cap3-money js-cap3-recalc" value="<?= e($formatoMilesEntero($inversionCostoAdecuacionesCap3)) ?>">
                    </div>
                    <div class="col-md-4">
                      <label class="form-label">Otros costos cierre</label>
                      <input type="text" inputmode="numeric" autocomplete="off" id="inversion_costo_otros" name="inversion_costo_otros" class="form-control text-end js-cap3-money js-cap3-recalc" value="<?= e($formatoMilesEntero($inversionCostoOtrosCap3)) ?>">
                    </div>

                    <div class="col-md-6">
                      <label class="form-label fw-semibold">Costos incurridos total</label>
                      <input type="text" id="inversion_costos_incurridos_total" name="inversion_costos_incurridos_total" class="form-control text-end js-cap3-money bg-light" value="<?= e($formatoMilesEntero($inversionCostosIncurridosCap3)) ?>" readonly>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label fw-semibold">Inversion inicial total (ano 0)</label>
                      <input type="text" id="inversion_inicial_total" name="inversion_inicial_total" class="form-control text-end js-cap3-money bg-light" value="<?= e($formatoMilesEntero($inversionInicialTotalCap3)) ?>" readonly>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="accordion-item border">
              <h2 class="accordion-header" id="cap3_head_ingresos_base">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cap3_ingresos_base" aria-expanded="false" aria-controls="cap3_ingresos_base">
                  <span class="fw-semibold">2) Ingresos base del activo</span>
                  <span class="badge text-bg-primary ms-2">Captura actual</span>
                </button>
              </h2>
              <div id="cap3_ingresos_base" class="accordion-collapse collapse" aria-labelledby="cap3_head_ingresos_base" data-bs-parent="#cap3_bloques_accordion">
                <div class="accordion-body">
                  <div class="alert alert-light border small mb-3">Aqui solo registras el ingreso del momento presente. No define crecimiento futuro.</div>
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label d-flex align-items-center gap-2">
                        <span>Canon</span>
                        <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" title="Canon periodico usado para proyectar ingreso anual."></i>
                      </label>
                      <input type="text" inputmode="numeric" autocomplete="off" id="canon" class="form-control text-end js-cap3-money js-cap3-recalc" name="canon" value="<?= e($formatoMilesEntero($canonCap3)) ?>" required>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label">Frecuencia</label>
                      <select class="form-select js-cap3-recalc" id="frecuencia" name="frecuencia">
                        <?php foreach ($frecuencias as $op): ?>
                          <option value="<?= e((string)$op) ?>" <?= (string)$valor('frecuencia', $frecuencias[0]) === (string)$op ? 'selected' : '' ?>><?= e((string)$op) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label">Otros ingresos</label>
                      <input type="text" inputmode="numeric" autocomplete="off" id="otros_ingresos" class="form-control text-end js-cap3-money js-cap3-recalc" name="otros_ingresos" value="<?= e($formatoMilesEntero($otrosIngresosCap3)) ?>">
                    </div>
                    <div class="col-md-6">
                      <label class="form-label">Ocupacion efectiva (%)</label>
                      <input type="number" step="0.01" class="form-control" id="ocupacion" name="ocupacion" value="<?= e(number_format($ocupacionCap3, 4, '.', '')) ?>" readonly>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label">Vacancia referencia (%)</label>
                      <input type="number" step="0.01" class="form-control" value="<?= e(number_format($vacanciaCap2, 4, '.', '')) ?>" readonly>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="accordion-item border">
              <h2 class="accordion-header" id="cap3_head_proy_ingresos">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cap3_proy_ingresos" aria-expanded="false" aria-controls="cap3_proy_ingresos">
                  <span class="fw-semibold">3) Proyeccion de ingresos</span>
                  <span class="badge text-bg-success ms-2">Solo ingresos futuros</span>
                </button>
              </h2>
              <div id="cap3_proy_ingresos" class="accordion-collapse collapse" aria-labelledby="cap3_head_proy_ingresos" data-bs-parent="#cap3_bloques_accordion">
                <div class="accordion-body">
                  <div class="alert alert-light border small mb-3">Aqui defines el crecimiento de ingresos para anos futuros. No se configuran egresos en este bloque.</div>
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label d-flex align-items-center gap-2">
                        <span>Incremento pactado ano 1 (%)</span>
                        <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" title="Registro del pacto del primer ano de contrato. La proyeccion del modelo inicia en el ano 2."></i>
                      </label>
                      <input type="number" step="0.01" class="form-control js-cap3-recalc" id="incremento_contrato_anio1_pct" name="incremento_contrato_anio1_pct" value="<?= e(number_format($incrementoContratoAnio1Cap3, 4, '.', '')) ?>">
                    </div>
                    <div class="col-md-4">
                      <label class="form-label d-flex align-items-center gap-2">
                        <span>Puntos adicionales ingresos (%)</span>
                        <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" title="Margen comercial sobre el incremento base. Puede ser positivo o negativo (descuento) segun negociacion con arrendatario."></i>
                      </label>
                      <input type="number" step="0.01" class="form-control js-cap3-recalc" id="puntos_adicionales_ingresos_pct" name="puntos_adicionales_ingresos_pct" value="<?= e(number_format($puntosIngCap3, 4, '.', '')) ?>">
                    </div>
                    <div class="col-md-4">
                      <label class="form-label d-flex align-items-center gap-2">
                        <span>Incremento aplicado ano 2 (%)</span>
                        <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" title="Se calcula como: IPC proyectado ano 2 + puntos contractuales - ajuste del analista del ano 2. Si el ajuste es negativo, el incremento final sube."></i>
                      </label>
                      <input type="number" step="0.0001" class="form-control" id="incremento_total_contrato_pct" value="<?= e(number_format($ipcProyectadoCap3 + $puntosIngCap3 - $descuentoAnio2Cap3, 4, '.', '')) ?>" readonly>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label d-flex align-items-center gap-2">
                        <span>Modo IPC futuro</span>
                        <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" title="Automatico: calcula IPC con metodos estadisticos. Manual: el analista define IPC ano por ano."></i>
                      </label>
                      <select class="form-select js-cap3-recalc" id="ipc_modo" name="ipc_modo">
                        <option value="automatico" <?= $ipcModoCap3 === 'automatico' ? 'selected' : '' ?>>Automatico (estadistico)</option>
                        <option value="manual" <?= $ipcModoCap3 === 'manual' ? 'selected' : '' ?>>Manual (ano por ano)</option>
                      </select>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label d-flex align-items-center gap-2">
                        <span>Metodo pronostico IPC</span>
                        <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" title="En modo automatico, el sistema asigna por defecto el metodo con menor error tipico (RMSE)."></i>
                      </label>
                      <select class="form-select js-cap3-recalc" id="ipc_metodo" name="ipc_metodo">
                        <option value="promedio_movil" <?= $ipcMetodoCap3 === 'promedio_movil' ? 'selected' : '' ?>>Promedio movil</option>
                        <option value="promedio_ponderado" <?= $ipcMetodoCap3 === 'promedio_ponderado' ? 'selected' : '' ?>>Promedio ponderado</option>
                        <option value="suavizamiento_exp" <?= $ipcMetodoCap3 === 'suavizamiento_exp' ? 'selected' : '' ?>>Suavizamiento exponencial</option>
                        <option value="tendencia_lineal" <?= $ipcMetodoCap3 === 'tendencia_lineal' ? 'selected' : '' ?>>Tendencia lineal</option>
                        <option value="drift" <?= $ipcMetodoCap3 === 'drift' ? 'selected' : '' ?>>Drift anual</option>
                      </select>
                      <small class="form-text text-success" id="ipc_metodo_auto_info"></small>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label d-flex align-items-center gap-2">
                        <span>Ajuste analista IPC (+/- pp)</span>
                        <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" title="Ajuste anual sobre IPC para negociacion comercial. Si el cliente solicita no aumento o descuento, puedes reducir este valor o los puntos adicionales."></i>
                      </label>
                      <input type="number" step="0.01" class="form-control js-cap3-recalc" id="ipc_ajuste_anual_pp" name="ipc_ajuste_anual_pp" value="<?= e(number_format($ipcAjusteAnualCap3, 4, '.', '')) ?>">
                    </div>
                    <div class="col-md-3">
                      <label class="form-label d-flex align-items-center gap-2">
                        <span>IPC base proyeccion (%)</span>
                        <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" title="Referencia del siguiente ano. Se actualiza desde la serie IPC proyectada."></i>
                      </label>
                      <input type="number" step="0.01" class="form-control js-cap3-recalc" id="ipc_proyectado_pct" name="ipc_proyectado_pct" value="<?= e(number_format($ipcProyectadoCap3, 4, '.', '')) ?>">
                    </div>
                    <div class="col-md-4">
                      <label class="form-label d-flex align-items-center gap-2">
                        <span>Crec. ingresos aplicado ano 2 (%)</span>
                        <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" title="Valor final aplicado al ano 2: IPC proyectado + puntos contractuales - ajuste del analista del ano 2."></i>
                      </label>
                      <input type="number" step="0.0001" class="form-control" id="crecimiento_ingresos" name="crecimiento_ingresos" value="<?= e(number_format($crecIngresosCap3, 4, '.', '')) ?>" readonly>
                    </div>
                  </div>
                  <hr class="my-3">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="mb-0">Impacto de decision en incrementos (serie desde ano 2)</h6>
                    <small class="text-secondary">Visual para analista</small>
                  </div>
                  <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                      <thead>
                        <tr>
                          <th>Ano de flujo</th>
                          <th class="text-end">IPC proyectado (%)</th>
                          <th class="text-end">Puntos contractuales (%)</th>
                          <th class="text-end">Sub total incremento (%)</th>
                          <th class="text-end">
                            <span class="d-inline-flex align-items-center gap-1 justify-content-end">
                              <span>Ajuste del analista (%)</span>
                              <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" title="Positivo: reduce el incremento final. Negativo: aumenta el incremento final. Formula: incremento final = IPC + puntos contractuales - ajuste."></i>
                            </span>
                          </th>
                          <th class="text-end">Incremento ajustado modelo (%)</th>
                        </tr>
                      </thead>
                      <tbody id="ipc_proyeccion_tbody"></tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>

            <div class="accordion-item border">
              <h2 class="accordion-header" id="cap3_head_proy_egresos">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cap3_proy_egresos" aria-expanded="false" aria-controls="cap3_proy_egresos">
                  <span class="fw-semibold">4) Proyeccion de egresos</span>
                  <span class="badge text-bg-warning ms-2">Solo costos y gastos</span>
                </button>
              </h2>
              <div id="cap3_proy_egresos" class="accordion-collapse collapse" aria-labelledby="cap3_head_proy_egresos" data-bs-parent="#cap3_bloques_accordion">
                <div class="accordion-body">
                  <div class="alert alert-light border small mb-3">Aqui solo defines como creceran costos y gastos. No afecta directamente la captura de ingresos base.</div>
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label d-flex align-items-center gap-2">
                        <span>Escenario crecimiento egresos</span>
                        <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" title="Selecciona el escenario para costos y gastos. Puedes ajustar manualmente el porcentaje aplicado."></i>
                      </label>
                      <select class="form-select js-cap3-recalc" id="escenario_egresos" name="escenario_egresos">
                        <?php foreach ($escenariosEgresosCap3 as $codigoEscenario => $escenarioData): ?>
                          <option value="<?= e($codigoEscenario) ?>" data-rate="<?= e(number_format((float)$escenarioData['valor'], 4, '.', '')) ?>" <?= $escenarioEgresosCap3 === $codigoEscenario ? 'selected' : '' ?>>
                            <?= e((string)$escenarioData['etiqueta']) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label d-flex align-items-center gap-2">
                        <span>Crec. egresos escenario (%)</span>
                        <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" title="Valor editable para proyectar egresos segun el escenario seleccionado."></i>
                      </label>
                      <input type="number" min="0" step="0.01" class="form-control js-cap3-recalc" id="crecimiento_egresos_escenario_pct" name="crecimiento_egresos_escenario_pct" value="<?= e(number_format($crecEgresosEscenarioCap3, 4, '.', '')) ?>">
                    </div>
                    <div class="col-md-4">
                      <label class="form-label d-flex align-items-center gap-2">
                        <span>Modo proyeccion egresos</span>
                        <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" title="Constante: un solo % anual. Valor fijo: mismo valor cada ano. Manual: % ano por ano definido por analista."></i>
                      </label>
                      <select class="form-select js-cap3-recalc" id="egresos_modo" name="egresos_modo">
                        <option value="porcentaje_constante" <?= $egresosModoCap3 === 'porcentaje_constante' ? 'selected' : '' ?>>% constante anual</option>
                        <option value="valor_fijo_anual" <?= $egresosModoCap3 === 'valor_fijo_anual' ? 'selected' : '' ?>>Valor fijo anual</option>
                        <option value="porcentaje_anual_manual" <?= $egresosModoCap3 === 'porcentaje_anual_manual' ? 'selected' : '' ?>>% manual ano a ano</option>
                      </select>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label d-flex align-items-center gap-2">
                        <span>Crec. egresos aplicado (%)</span>
                        <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" title="Tasa anual de egresos usada por el modelo financiero para la proyeccion."></i>
                      </label>
                      <input type="number" step="0.0001" class="form-control" id="crecimiento_egresos" name="crecimiento_egresos" value="<?= e(number_format($crecEgresosCap3, 4, '.', '')) ?>" readonly>
                    </div>
                  </div>
                </div>
              </div>
            </div>

          </div>
        </div>

        <div class="col-12 order-5">
          <div class="card border">
            <div class="card-body p-3">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="mb-0">Submodulo IPC proyectado y trazabilidad</h6>
                <div class="d-flex flex-column align-items-end gap-1">
                  <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="ipc_sync_ahora">Sincronizar IPC ahora</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="ipc_recalcular_metodos">Recalcular proyeccion IPC</button>
                  </div>
                  <small id="ipc_recalculo_estado" class="text-secondary"></small>
                </div>
              </div>
              <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                <span class="badge <?= e($ipcSyncBadgeClass) ?>">Estado IPC: <?= e($ipcSyncEstado !== '' ? strtoupper($ipcSyncEstado) : 'N/D') ?></span>
                <?php if ($ipcSyncFuenteTxt !== ''): ?>
                  <small class="text-secondary">Fuente: <?= e($ipcSyncFuenteTxt) ?></small>
                <?php endif; ?>
                <?php if ($ipcSyncPeriodoTxt !== ''): ?>
                  <small class="text-secondary">Ultimo periodo: <?= e($ipcSyncPeriodoTxt) ?></small>
                <?php endif; ?>
                <?php if ($ipcSyncUltimoOkTxt !== ''): ?>
                  <small class="text-secondary">Ultima sync OK: <?= e($ipcSyncUltimoOkTxt) ?></small>
                <?php endif; ?>
              </div>
              <div class="alert alert-light border small mb-3"><?= e($ipcSyncEstadoTexto) ?></div>
              <div id="ipc_muestra_info" class="small text-secondary mb-2"></div>
              <p class="small text-secondary mb-3">
                Regla aplicada en la serie (desde ano 2): IPC proyectado + puntos contractuales - ajuste del analista. Si el ajuste es negativo, incrementa la tasa final. El ano 1 corresponde al contrato base. El modelo usa toda la serie periodica disponible (mensual/trimestral) y calcula RMSE para sustentar el metodo estadistico.
              </p>
              <div class="row g-3">
                <div class="col-lg-5">
                  <div class="table-responsive">
                    <table class="table table-sm align-middle">
                      <thead>
                        <tr>
                          <th>Periodo</th>
                          <th>IPC historico (%)</th>
                        </tr>
                      </thead>
                      <tbody id="ipc_historial_tbody"></tbody>
                    </table>
                  </div>
                </div>
                <div class="col-lg-7">
                  <div class="table-responsive mb-2">
                    <table class="table table-sm align-middle">
                      <thead>
                        <tr>
                          <th>Metodo</th>
                          <th class="text-end">Error RMSE</th>
                          <th class="text-end">Prox periodo</th>
                          <th class="text-end">Prob. ocurrencia</th>
                          <th class="text-end">Semaforo</th>
                        </tr>
                      </thead>
                      <tbody id="ipc_metodos_tbody"></tbody>
                    </table>
                  </div>
                  <div id="ipc_confiabilidad_alerta" class="small mb-2"></div>
                  <small class="text-secondary">La tabla de impacto anual de incrementos se visualiza en <strong>2) Proyeccion de ingresos</strong>.</small>
                </div>
              </div>
              <div class="card border mt-3">
                <div class="card-body p-3">
                  <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-2">
                    <h6 class="mb-0">Grafica gerencial IPC: historico y tendencia</h6>
                    <small class="text-secondary" id="cap3_ipc_chart_summary">Sin datos</small>
                  </div>
                  <div style="position:relative;height:280px;">
                    <canvas id="cap3_ipc_chart"></canvas>
                  </div>
                  <small class="text-secondary d-block mt-2">
                    Barras: historico anual promedio derivado de serie periodica. Linea roja: tendencia suavizada. Linea naranja: proyeccion usada por el modelo.
                  </small>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="col-12" id="cap3_egresos_manual_wrap">
          <div class="card border">
            <div class="card-body p-3">
              <h6 class="mb-1">Serie manual de crecimiento de egresos (% ano a ano)</h6>
              <p class="small text-secondary mb-2">Solo aplica cuando el modo es <strong>% manual ano a ano</strong>.</p>
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Ano de flujo</th>
                      <th class="text-end">% egresos</th>
                    </tr>
                  </thead>
                  <tbody id="egresos_proyeccion_tbody"></tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <div class="col-12">
          <div class="card border">
            <div class="card-body p-3">
              <div class="row g-2 align-items-end mb-3">
                <div class="col-lg-8">
                  <label class="form-label d-flex align-items-center gap-2" for="gastos_plantilla_codigo">
                    <span>Plantilla de gasto por tipo de inmueble</span>
                    <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" title="Carga una guia de rubros y porcentajes sugeridos segun la tipologia del activo. Luego puedes ajustar cada valor manualmente."></i>
                  </label>
                  <select class="form-select" id="gastos_plantilla_codigo" name="gastos_plantilla_codigo">
                    <option value="">Sin plantilla (manual)</option>
                    <?php foreach ($plantillasGastoCatalogo as $plantillaGasto): ?>
                      <?php
                      $codigoPlantilla = strtolower(trim((string)($plantillaGasto['codigo'] ?? '')));
                      if ($codigoPlantilla === '') {
                        continue;
                      }
                      $etiquetaPlantilla = trim((string)($plantillaGasto['etiqueta'] ?? $codigoPlantilla));
                      $descPlantilla = trim((string)($plantillaGasto['descripcion'] ?? ''));
                      $tiposPlantilla = is_array($plantillaGasto['tipos'] ?? null) ? $plantillaGasto['tipos'] : [];
                      $tiposPlantillaTexto = implode(', ', array_map(static fn($item): string => ucfirst((string)$item), $tiposPlantilla));
                      ?>
                      <option
                        value="<?= e($codigoPlantilla) ?>"
                        data-descripcion="<?= e($descPlantilla) ?>"
                        data-tipos="<?= e($tiposPlantillaTexto) ?>"
                        <?= $gastosPlantillaCodigoCap3 === $codigoPlantilla ? 'selected' : '' ?>>
                        <?= e($etiquetaPlantilla) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <small class="text-secondary d-block mt-1" id="ayuda_gastos_plantilla">
                    <?= e($plantillaDescripcionCap3 !== '' ? $plantillaDescripcionCap3 : 'Selecciona una plantilla para cargar una guia base de gastos.') ?>
                  </small>
                  <small class="text-secondary d-block" id="tipos_gastos_plantilla">
                    <?= e($plantillaTiposCap3 !== [] ? ('Aplica a: ' . implode(', ', array_map(static fn($item): string => ucfirst((string)$item), $plantillaTiposCap3))) : '') ?>
                  </small>
                </div>
                <div class="col-lg-4 d-grid">
                  <button type="button" class="btn btn-outline-primary" id="cap3_aplicar_plantilla">Aplicar plantilla al detalle</button>
                </div>
              </div>
              <small class="text-secondary d-block mb-2" id="cap3_estado_plantilla"></small>
              <div id="cap3_matriz_resumen_legacy" class="d-none">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <h4 class="h6 mb-0">Matriz de gastos sugeridos</h4>
                  <button type="button" class="btn btn-sm btn-outline-primary" id="cap3_aplicar_sugeridos">Aplicar sugeridos</button>
                </div>
                <div class="table-responsive">
                  <table class="table table-sm align-middle mb-0">
                    <thead>
                      <tr>
                        <th>Rubro</th>
                        <th>Base</th>
                        <th>Parametro</th>
                        <th>Sugerido</th>
                        <th>Final</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td>Administracion</td>
                        <td id="base_admin"><?= e(formato_moneda($ingresoBrutoCap3)) ?></td>
                        <td>
                          <div class="input-group input-group-sm"><input type="number" step="0.01" min="0" class="form-control js-cap3-recalc" id="admin_pct_sugerido" name="admin_pct_sugerido" value="<?= e(number_format($adminPct, 4, '.', '')) ?>"><span class="input-group-text">%</span></div>
                        </td>
                        <td><input type="text" id="sug_admin" class="form-control form-control-sm text-end" value="<?= e($formatoMilesEntero($sugAdmin)) ?>" readonly></td>
                        <td><input type="text" id="administracion" name="administracion" class="form-control form-control-sm text-end js-cap3-money js-cap3-recalc-final" value="<?= e($formatoMilesEntero($administracionCap3)) ?>"></td>
                      </tr>
                      <tr>
                        <td>Predial</td>
                        <td id="base_predial"><?= e($predialMetodo === 'factura' ? 'Factura anual' : formato_moneda($valorCatastralCap3)) ?></td>
                        <td>
                          <select class="form-select form-select-sm mb-1 js-cap3-recalc" id="predial_metodo" name="predial_metodo">
                            <option value="tasa_catastral" <?= $predialMetodo === 'tasa_catastral' ? 'selected' : '' ?>>Tasa x catastral</option>
                            <option value="factura" <?= $predialMetodo === 'factura' ? 'selected' : '' ?>>Factura</option>
                          </select>
                          <div id="predial_tasa_wrap" <?= $predialMetodo === 'factura' ? 'style="display:none;"' : '' ?>>
                            <div class="input-group input-group-sm"><input type="number" step="0.0001" min="0" id="predial_tasa_pct" name="predial_tasa_pct" class="form-control js-cap3-recalc" value="<?= e(number_format($predialTasa, 4, '.', '')) ?>"><span class="input-group-text">%</span></div>
                          </div>
                          <div id="predial_factura_wrap" class="mt-1" <?= $predialMetodo === 'factura' ? '' : 'style="display:none;"' ?>><input type="text" id="predial_factura_valor" name="predial_factura_valor" class="form-control form-control-sm text-end js-cap3-money js-cap3-recalc" value="<?= e($formatoMilesEntero($predialFactura)) ?>"></div>
                        </td>
                        <td><input type="text" id="sug_predial" class="form-control form-control-sm text-end" value="<?= e($formatoMilesEntero($sugPredial)) ?>" readonly></td>
                        <td><input type="text" id="predial" name="predial" class="form-control form-control-sm text-end js-cap3-money js-cap3-recalc-final" value="<?= e($formatoMilesEntero($predialCap3)) ?>"></td>
                      </tr>
                      <tr>
                        <td>Seguros</td>
                        <td id="base_seguros"><?= e($segurosMetodo === 'factura' ? 'Factura anual' : formato_moneda($valorComercialCap3)) ?></td>
                        <td>
                          <select class="form-select form-select-sm mb-1 js-cap3-recalc" id="seguros_metodo" name="seguros_metodo">
                            <option value="tasa_comercial" <?= $segurosMetodo === 'tasa_comercial' ? 'selected' : '' ?>>Tasa x comercial</option>
                            <option value="factura" <?= $segurosMetodo === 'factura' ? 'selected' : '' ?>>Factura</option>
                          </select>
                          <div id="seguros_tasa_wrap" <?= $segurosMetodo === 'factura' ? 'style="display:none;"' : '' ?>>
                            <div class="input-group input-group-sm"><input type="number" step="0.0001" min="0" id="seguros_tasa_pct" name="seguros_tasa_pct" class="form-control js-cap3-recalc" value="<?= e(number_format($segurosTasa, 4, '.', '')) ?>"><span class="input-group-text">%</span></div>
                          </div>
                          <div id="seguros_factura_wrap" class="mt-1" <?= $segurosMetodo === 'factura' ? '' : 'style="display:none;"' ?>><input type="text" id="seguros_factura_valor" name="seguros_factura_valor" class="form-control form-control-sm text-end js-cap3-money js-cap3-recalc" value="<?= e($formatoMilesEntero($segurosFactura)) ?>"></div>
                        </td>
                        <td><input type="text" id="sug_seguros" class="form-control form-control-sm text-end" value="<?= e($formatoMilesEntero($sugSeguros)) ?>" readonly></td>
                        <td><input type="text" id="seguros" name="seguros" class="form-control form-control-sm text-end js-cap3-money js-cap3-recalc-final" value="<?= e($formatoMilesEntero($segurosCap3)) ?>"></td>
                      </tr>
                      <tr>
                        <td>Mantenimiento</td>
                        <td><?= e(formato_moneda($valorComercialCap3)) ?></td>
                        <td>
                          <div class="input-group input-group-sm"><input type="number" step="0.01" min="0" class="form-control js-cap3-recalc" id="mantenimiento_pct_sugerido" name="mantenimiento_pct_sugerido" value="<?= e(number_format($mantenimientoPct, 4, '.', '')) ?>"><span class="input-group-text">%</span></div>
                        </td>
                        <td><input type="text" id="sug_mantenimiento" class="form-control form-control-sm text-end" value="<?= e($formatoMilesEntero($sugMantenimiento)) ?>" readonly></td>
                        <td><input type="text" id="mantenimiento" name="mantenimiento" class="form-control form-control-sm text-end js-cap3-money js-cap3-recalc-final" value="<?= e($formatoMilesEntero($mantenimientoCap3)) ?>"></td>
                      </tr>
                      <tr>
                        <td>CAPEX</td>
                        <td><?= e(formato_moneda($valorComercialCap3)) ?></td>
                        <td>
                          <div class="input-group input-group-sm"><input type="number" step="0.01" min="0" class="form-control js-cap3-recalc" id="capex_pct_sugerido" name="capex_pct_sugerido" value="<?= e(number_format($capexPct, 4, '.', '')) ?>"><span class="input-group-text">%</span></div>
                        </td>
                        <td><input type="text" id="sug_capex" class="form-control form-control-sm text-end" value="<?= e($formatoMilesEntero($sugCapex)) ?>" readonly></td>
                        <td><input type="text" id="capex" name="capex" class="form-control form-control-sm text-end js-cap3-money js-cap3-recalc-final" value="<?= e($formatoMilesEntero($capexCap3)) ?>"></td>
                      </tr>
                      <tr>
                        <td>Otros egresos (resumen)</td>
                        <td id="base_otros"><?= e(formato_moneda($ingresoBrutoCap3)) ?></td>
                        <td>
                          <div class="input-group input-group-sm"><input type="number" step="0.01" min="0" class="form-control js-cap3-recalc" id="otros_pct_sugerido" name="otros_pct_sugerido" value="<?= e(number_format($otrosPct, 4, '.', '')) ?>"><span class="input-group-text">%</span></div>
                        </td>
                        <td><input type="text" id="sug_otros" class="form-control form-control-sm text-end" value="<?= e($formatoMilesEntero($sugOtros)) ?>" readonly></td>
                        <td><input type="text" id="otros_egresos" name="otros_egresos" class="form-control form-control-sm text-end js-cap3-money js-cap3-recalc-final" value="<?= e($formatoMilesEntero($otrosEgresosCap3)) ?>"></td>
                      </tr>
                    </tbody>
                  </table>
                </div>
                <small class="text-secondary d-block mt-2">Si no tienes factura real, usa sugeridos. Luego ajusta cuando tengas soporte.</small>
              </div>
            </div>
          </div>
        </div>

        <div class="col-12">
          <div class="card border">
            <div class="card-body p-3">
              <div class="d-flex justify-content-between align-items-center mb-2 gap-2 flex-wrap">
                <h4 class="h6 mb-0">Detalle ampliado de gastos operativos</h4>
                <button type="button" class="btn btn-sm btn-outline-primary" id="cap3_aplicar_sugeridos_detalle">Aplicar sugeridos detalle</button>
              </div>
              <p class="small text-secondary mb-2">
                Este es el componente unico de egresos. Desde aqui se alimentan los rubros base (administracion, predial, seguros, mantenimiento y CAPEX) y el restante pasa a "Otros egresos".
              </p>
              <div class="alert alert-light border small mb-2">
                <strong>Guia:</strong> la comision de la inmobiliaria corresponde al rubro <strong>Comision inmobiliaria (administracion)</strong>.
              </div>
              <input type="hidden" name="usar_detalle_otros_egresos" value="1">
              <div class="form-check form-switch mb-2">
                <input class="form-check-input js-cap3-recalc" type="checkbox" id="usar_detalle_otros_egresos" name="usar_detalle_otros_egresos_flag" value="1" checked disabled>
                <label class="form-check-label" for="usar_detalle_otros_egresos">Siempre activo: esta tabla unica controla todos los egresos del modelo</label>
              </div>
              <style>
                .cap3-gastos-detalle-wrap {
                  overflow-x: auto;
                  position: relative;
                }

                .cap3-gastos-detalle-table {
                  min-width: 1560px;
                  table-layout: auto;
                }

                .cap3-gastos-detalle-table th,
                .cap3-gastos-detalle-table td {
                  vertical-align: top;
                }

                .cap3-gastos-detalle-table .form-control-sm,
                .cap3-gastos-detalle-table .form-select-sm {
                  min-height: 38px;
                  font-size: 0.98rem;
                }

                .cap3-gastos-detalle-table .js-gd-base-manual,
                .cap3-gastos-detalle-table .js-gd-final {
                  min-width: 170px;
                }

                .cap3-gastos-detalle-table .js-gd-sugerido {
                  min-width: 170px;
                  font-weight: 600;
                  background: #f8fbff;
                }

                .cap3-gastos-detalle-table .js-gd-pct {
                  min-width: 120px;
                }

                .cap3-gastos-detalle-table .js-gd-aplica,
                .cap3-gastos-detalle-table .js-gd-base {
                  min-width: 140px;
                }

                .cap3-gastos-detalle-table .col-gasto {
                  min-width: 280px;
                }

                .cap3-gastos-detalle-table .col-aprobar {
                  min-width: 90px;
                  text-align: center;
                }

                .cap3-gastos-detalle-table .col-impacta {
                  min-width: 150px;
                }

                .cap3-gastos-detalle-table .col-academia {
                  min-width: 340px;
                }

                .cap3-gastos-detalle-table .form-check {
                  justify-content: center;
                }

                .cap3-gastos-detalle-table .col-sticky-left {
                  position: sticky;
                  left: 0;
                  background: #fff;
                  z-index: 2;
                  box-shadow: 2px 0 0 rgba(13, 110, 253, 0.10);
                }

                .cap3-gastos-detalle-table th.col-sticky-left {
                  z-index: 5;
                  background: #fff;
                }

                .cap3-gastos-detalle-table .col-sticky-right-sug {
                  position: sticky;
                  right: 190px;
                  background: #f8fbff;
                  z-index: 3;
                  box-shadow: -2px 0 0 rgba(13, 110, 253, 0.10);
                  min-width: 190px;
                }

                .cap3-gastos-detalle-table .col-sticky-right-final {
                  position: sticky;
                  right: 0;
                  background: #fff;
                  z-index: 4;
                  box-shadow: -2px 0 0 rgba(13, 110, 253, 0.18);
                  min-width: 190px;
                }

                .cap3-gastos-detalle-table th.col-sticky-right-sug,
                .cap3-gastos-detalle-table th.col-sticky-right-final {
                  z-index: 6;
                }
              </style>
              <div class="small text-secondary mb-2">Desliza horizontalmente para ver todo el detalle. Las columnas <strong>Sugerido</strong> y <strong>Final anual</strong> quedan fijas para validar resultados.</div>
              <div class="table-responsive cap3-gastos-detalle-wrap">
                <table class="table table-sm mb-0 cap3-gastos-detalle-table">
                  <colgroup>
                    <col class="col-gasto">
                    <col class="col-aprobar">
                    <col style="min-width: 110px;">
                    <col style="min-width: 150px;">
                    <col style="min-width: 180px;">
                    <col style="min-width: 130px;">
                    <col style="min-width: 190px;">
                    <col style="min-width: 190px;">
                    <col class="col-impacta">
                    <col class="col-academia">
                  </colgroup>
                  <thead>
                    <tr>
                      <th class="col-sticky-left">Gasto</th>
                      <th>
                        <span class="d-inline-flex align-items-center gap-1">
                          <span>Aprobar</span>
                          <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" title="Marca solo los rubros que deseas copiar automaticamente de Sugerido a Final anual."></i>
                        </span>
                      </th>
                      <th>Aplica</th>
                      <th>Base</th>
                      <th>Valor base</th>
                      <th>% sugerido</th>
                      <th class="col-sticky-right-sug">Sugerido</th>
                      <th class="col-sticky-right-final">
                        <span class="d-inline-flex align-items-center gap-1">
                          <span>Final anual</span>
                          <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" title="Digita el valor definitivo anual en COP para este gasto. Si tienes factura o contrato, usa ese valor. Si no, usa el sugerido como base."></i>
                        </span>
                      </th>
                      <th>Impacta en</th>
                      <th>Academia</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($gastosOperativosCatalogo as $gastoItem): ?>
                      <?php
                      $gastoCodigo = trim((string)($gastoItem['codigo'] ?? ''));
                      if ($gastoCodigo === '') {
                        continue;
                      }
                      $gastoEtiqueta = trim((string)($gastoItem['etiqueta'] ?? $gastoCodigo));
                      if ($gastoEtiqueta === '') {
                        $gastoEtiqueta = $gastoCodigo;
                      }
                      $gastoAyuda = trim((string)($gastoItem['ayuda'] ?? ''));
                      if ($gastoCodigo === 'comision_administracion') {
                        $gastoEtiqueta = 'Comision inmobiliaria (administracion)';
                        if ($gastoAyuda === '') {
                          $gastoAyuda = 'Porcentaje que cobra la inmobiliaria por administrar el inmueble y su cartera.';
                        }
                      }
                      $gastoBaseDefault = strtolower(trim((string)($gastoItem['base_default'] ?? 'ingreso_bruto')));
                      if (!in_array($gastoBaseDefault, ['ingreso_bruto', 'canon_anual', 'valor_comercial', 'valor_catastral', 'area_m2', 'manual'], true)) {
                        $gastoBaseDefault = 'ingreso_bruto';
                      }
                      $gastoPctDefault = max(0.0, (float)($gastoItem['pct_sugerido'] ?? 0));
                      $gastoGuardado = is_array($detalleGastosMapa[$gastoCodigo] ?? null) ? $detalleGastosMapa[$gastoCodigo] : [];
                      $gastoAplica = strtolower(trim((string)($gastoGuardado['aplica'] ?? 'si'))) === 'no' ? 'no' : 'si';
                      $gastoBaseSel = strtolower(trim((string)($gastoGuardado['base'] ?? $gastoBaseDefault)));
                      if (!in_array($gastoBaseSel, ['ingreso_bruto', 'canon_anual', 'valor_comercial', 'valor_catastral', 'area_m2', 'manual'], true)) {
                        $gastoBaseSel = $gastoBaseDefault;
                      }
                      $gastoBaseManual = max(0.0, (float)($gastoGuardado['base_manual'] ?? 0));
                      $gastoPctSel = max(0.0, (float)($gastoGuardado['pct_sugerido'] ?? $gastoPctDefault));
                      $gastoFinal = max(0.0, (float)($gastoGuardado['valor_final'] ?? 0));
                      $impactaEn = match ($gastoCodigo) {
                        'comision_administracion' => 'Administracion',
                        'predial_principal' => 'Predial',
                        'seguros_principales' => 'Seguros',
                        'mantenimiento_base' => 'Mantenimiento',
                        'capex_base' => 'CAPEX',
                        default => 'Otros egresos',
                      };
                      ?>
                      <tr class="js-gasto-det-row" data-gasto-codigo="<?= e($gastoCodigo) ?>">
                        <td class="fw-semibold col-sticky-left">
                          <?= e($gastoEtiqueta) ?>
                          <input type="hidden" name="gastos_detalle_codigo[]" value="<?= e($gastoCodigo) ?>">
                          <input type="hidden" name="gastos_detalle_etiqueta[]" value="<?= e($gastoEtiqueta) ?>">
                        </td>
                        <td>
                          <div class="form-check d-flex justify-content-center m-0">
                            <input class="form-check-input js-gd-aprobar js-cap3-recalc" type="checkbox" value="1" title="Copiar sugerido a final anual para este rubro">
                          </div>
                        </td>
                        <td>
                          <select class="form-select form-select-sm js-gd-aplica js-cap3-recalc" name="gastos_detalle_aplica[]">
                            <option value="si" <?= $gastoAplica === 'si' ? 'selected' : '' ?>>Si</option>
                            <option value="no" <?= $gastoAplica === 'no' ? 'selected' : '' ?>>No</option>
                          </select>
                        </td>
                        <td>
                          <select class="form-select form-select-sm js-gd-base js-cap3-recalc" name="gastos_detalle_base[]">
                            <option value="ingreso_bruto" <?= $gastoBaseSel === 'ingreso_bruto' ? 'selected' : '' ?>>Ingreso bruto anual</option>
                            <option value="canon_anual" <?= $gastoBaseSel === 'canon_anual' ? 'selected' : '' ?>>Canon anual</option>
                            <option value="valor_comercial" <?= $gastoBaseSel === 'valor_comercial' ? 'selected' : '' ?>>Valor comercial</option>
                            <option value="valor_catastral" <?= $gastoBaseSel === 'valor_catastral' ? 'selected' : '' ?>>Valor catastral</option>
                            <option value="area_m2" <?= $gastoBaseSel === 'area_m2' ? 'selected' : '' ?>>Area m2</option>
                            <option value="manual" <?= $gastoBaseSel === 'manual' ? 'selected' : '' ?>>Manual</option>
                          </select>
                        </td>
                        <td><input type="text" name="gastos_detalle_base_manual[]" class="form-control form-control-sm text-end js-cap3-money js-gd-base-manual js-cap3-recalc" value="<?= e($formatoMilesEntero($gastoBaseManual)) ?>"></td>
                        <td><input type="number" min="0" step="0.0001" name="gastos_detalle_pct[]" class="form-control form-control-sm js-gd-pct js-cap3-recalc" value="<?= e(number_format($gastoPctSel, 4, '.', '')) ?>"></td>
                        <td class="col-sticky-right-sug"><input type="text" class="form-control form-control-sm text-end js-gd-sugerido" value="0" readonly></td>
                        <td class="col-sticky-right-final"><input type="text" name="gastos_detalle_final[]" class="form-control form-control-sm text-end js-cap3-money js-gd-final js-cap3-recalc-final" value="<?= e($formatoMilesEntero($gastoFinal)) ?>" placeholder="Valor anual COP" title="Valor definitivo anual en COP"></td>
                        <td><small class="text-secondary"><?= e($impactaEn) ?></small></td>
                        <td><small class="text-secondary"><?= e($gastoAyuda !== '' ? $gastoAyuda : 'Sin academia para este gasto.') ?></small></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <small class="text-secondary d-block mt-2">
                En <strong>Final anual</strong> digita el valor definitivo en COP del ano completo (no mensual). Si no tienes dato real, puedes copiar el valor <strong>Sugerido</strong> y luego ajustarlo.
              </small>
              <small class="text-secondary d-block">
                Marca <strong>Aprobar</strong> en los rubros que quieras pasar en automatico de <strong>Sugerido</strong> a <strong>Final anual</strong>.
              </small>
              <div class="d-flex justify-content-end mt-2">
                <small class="text-secondary">Total detalle anual: <strong id="cap3_total_detalle_gastos"><?= e(formato_moneda(0)) ?></strong></small>
              </div>
            </div>
          </div>
        </div>

        <div class="col-12">
          <div class="card border">
            <div class="card-body p-3">
              <h4 class="h6 mb-2">Flujo proyectado visible del modelo</h4>
              <div class="row g-2 mb-2">
                <div class="col-6 col-lg-3">
                  <div class="border rounded p-2"><small>Inversion inicial ano 0</small>
                    <div class="fw-semibold" id="kpi_inversion"><?= e(formato_moneda($inversionInicialTotalCap3)) ?></div>
                  </div>
                </div>
                <div class="col-6 col-lg-3">
                  <div class="border rounded p-2"><small>Ingreso base anual</small>
                    <div class="fw-semibold" id="kpi_ingreso"><?= e(formato_moneda($ingresoBrutoCap3)) ?></div>
                  </div>
                </div>
                <div class="col-6 col-lg-3">
                  <div class="border rounded p-2"><small>Egreso base anual</small>
                    <div class="fw-semibold" id="kpi_egreso"><?= e(formato_moneda($egresoBaseCap3)) ?></div>
                  </div>
                </div>
                <div class="col-6 col-lg-3">
                  <div class="border rounded p-2"><small>Flujo neto ano 1</small>
                    <div class="fw-semibold" id="kpi_flujo"><?= e(formato_moneda($flujoAnio1Cap3)) ?></div>
                  </div>
                </div>
                <div class="col-6 col-lg-3">
                  <div class="border rounded p-2"><small>Margen ano 1</small>
                    <div class="fw-semibold" id="kpi_margen"><?= e(number_format($margenCap3, 2, ',', '.')) ?>%</div>
                  </div>
                </div>
              </div>
              <small class="text-secondary d-block mb-2">La serie incorpora <strong>ano 0</strong> como salida de caja inicial (inversion total). Desde el ano 1 se proyectan ingresos/egresos.</small>
              <div class="table-responsive">
                <table class="table table-sm mb-0">
                  <thead>
                    <tr>
                      <th>Ano</th>
                      <th>Ingreso</th>
                      <th>Egreso</th>
                      <th>Flujo neto</th>
                    </tr>
                  </thead>
                  <tbody id="cap3_flujo_tbody"></tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <div class="col-12 d-flex justify-content-end order-6"><button type="submit" class="btn btn-primary">Guardar y continuar</button></div>
      </form>
      <script>
        (function() {
          const byId = (id) => document.getElementById(id);
          const moneyInputs = () => document.querySelectorAll('.js-cap3-money');
          const clean = (v) => String(v || '').replace(/[^\d]/g, '');
          const parseNumeric = (v) => {
            if (typeof v === 'number') {
              return Number.isFinite(v) ? v : 0;
            }
            let texto = String(v || '').trim();
            if (texto === '') {
              return 0;
            }
            texto = texto.replace(/[^0-9,.-]/g, '');
            if (texto === '' || texto === '-' || texto === ',' || texto === '.') {
              return 0;
            }
            const tienePunto = texto.includes('.');
            const tieneComa = texto.includes(',');
            if (tienePunto && tieneComa) {
              const ultimaComa = texto.lastIndexOf(',');
              const ultimoPunto = texto.lastIndexOf('.');
              if (ultimaComa > ultimoPunto) {
                texto = texto.replace(/\./g, '').replace(',', '.');
              } else {
                texto = texto.replace(/,/g, '');
              }
            } else if (tieneComa && !tienePunto) {
              if (/^-?\d{1,3}(,\d{3})+$/.test(texto)) {
                texto = texto.replace(/,/g, '');
              } else {
                texto = texto.replace(',', '.');
              }
            } else if (tienePunto && !tieneComa) {
              if (/^-?\d{1,3}(\.\d{3})+$/.test(texto)) {
                texto = texto.replace(/\./g, '');
              }
            }
            const n = Number(texto);
            return Number.isFinite(n) ? n : 0;
          };
          const toMoney = (v) => Math.round(Math.max(0, parseNumeric(v)));
          const format = (v) => {
            const numero = toMoney(v);
            return Math.round(numero).toLocaleString('es-CO');
          };
          const asMoney = (v) => '$' + Number(v || 0).toLocaleString('es-CO', {
            maximumFractionDigits: 0
          });
          const toNum = (id, d) => {
            const n = Number(String((byId(id)?.value || d)).replace(',', '.'));
            return Number.isNaN(n) ? d : n;
          };
          const normalizarTexto = (v) => String(v || '').trim().toLowerCase();
          const clampPct = (n) => Math.max(-95, Math.min(100, Number(n || 0)));
          const clampAjuste = (n) => Math.max(-95, Math.min(100, Number(n || 0)));
          const parseJson = (txt, def = []) => {
            try {
              const v = JSON.parse(String(txt || ''));
              return Array.isArray(v) ? v : def;
            } catch (e) {
              return def;
            }
          };
          const plantillasGasto = <?= json_encode($plantillasGastoMapa, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}' ?>;
          const horizonteFlujo = () => Math.max(1, Math.min(40, Math.round(toNum('cap3_ref_horizonte', 10))));
          const ipcHistorialDefecto = <?= json_encode($ipcHistoricoCap3, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]' ?>;
          let ipcHistorial = parseJson(byId('ipc_historial_json')?.value, ipcHistorialDefecto);
          let ipcProyeccion = parseJson(byId('ipc_proyeccion_json')?.value, []);
          let descuentosIngresos = parseJson(byId('descuentos_ingresos_json')?.value, []);
          let egresosProyeccion = parseJson(byId('egresos_proyeccion_json')?.value, []);
          let ipcChart = null;
          let ipcMetodoOverrideManual = false;
          const factor = () => {
            const f = String(byId('frecuencia')?.value || 'mensual').toLowerCase();
            if (f === 'anual') return 1;
            if (f === 'trimestral') return 4;
            if (f === 'semestral') return 2;
            return 12;
          };
          const crecimientoAplicado = (basePct, tendenciaPct, horizonte) => {
            const h = Math.max(1, Math.min(40, Math.round(horizonte || 1)));
            if (h <= 1) return Math.max(-95, basePct);
            return Math.max(-95, basePct + tendenciaPct);
          };
          const parsearPeriodoSerie = (item) => {
            const rawPeriodo = String(item?.periodo || '').trim();
            if (rawPeriodo !== '') {
              let m = rawPeriodo.match(/^(\d{4})[-\/](\d{1,2})$/);
              if (m) {
                const anio = Number(m[1]);
                const subperiodo = Math.max(1, Math.min(12, Number(m[2])));
                return {
                  clave: String(anio).padStart(4, '0') + '-' + String(subperiodo).padStart(2, '0'),
                  anio,
                  subperiodo,
                  frecuencia: 'mensual',
                  etiqueta: String(anio).padStart(4, '0') + '-' + String(subperiodo).padStart(2, '0')
                };
              }
              m = rawPeriodo.match(/^(\d{4})\s*[-\/]?\s*[TQ]\s*([1-4])$/i);
              if (m) {
                const anio = Number(m[1]);
                const subperiodo = Math.max(1, Math.min(4, Number(m[2])));
                return {
                  clave: String(anio).padStart(4, '0') + '-T' + String(subperiodo),
                  anio,
                  subperiodo,
                  frecuencia: 'trimestral',
                  etiqueta: String(anio).padStart(4, '0') + '-T' + String(subperiodo)
                };
              }
              m = rawPeriodo.match(/^(\d{4})$/);
              if (m) {
                const anio = Number(m[1]);
                return {
                  clave: String(anio).padStart(4, '0'),
                  anio,
                  subperiodo: 1,
                  frecuencia: 'anual',
                  etiqueta: String(anio).padStart(4, '0')
                };
              }
            }

            const anio = Math.round(Number(item?.anio ?? 0));
            if (!Number.isFinite(anio) || anio < 2000 || anio > 2100) return null;
            const frecuenciaRaw = normalizarTexto(item?.frecuencia || '');
            const mes = Math.round(Number(item?.mes ?? 0));
            const trimestre = Math.round(Number(item?.trimestre ?? 0));
            if (mes >= 1 && mes <= 12) {
              return {
                clave: String(anio).padStart(4, '0') + '-' + String(mes).padStart(2, '0'),
                anio,
                subperiodo: mes,
                frecuencia: 'mensual',
                etiqueta: String(anio).padStart(4, '0') + '-' + String(mes).padStart(2, '0')
              };
            }
            if (trimestre >= 1 && trimestre <= 4) {
              return {
                clave: String(anio).padStart(4, '0') + '-T' + String(trimestre),
                anio,
                subperiodo: trimestre,
                frecuencia: 'trimestral',
                etiqueta: String(anio).padStart(4, '0') + '-T' + String(trimestre)
              };
            }
            if (frecuenciaRaw === 'mensual') {
              return {
                clave: String(anio).padStart(4, '0') + '-12',
                anio,
                subperiodo: 12,
                frecuencia: 'mensual',
                etiqueta: String(anio).padStart(4, '0') + '-12'
              };
            }
            if (frecuenciaRaw === 'trimestral') {
              return {
                clave: String(anio).padStart(4, '0') + '-T4',
                anio,
                subperiodo: 4,
                frecuencia: 'trimestral',
                etiqueta: String(anio).padStart(4, '0') + '-T4'
              };
            }
            return {
              clave: String(anio).padStart(4, '0'),
              anio,
              subperiodo: 1,
              frecuencia: 'anual',
              etiqueta: String(anio).padStart(4, '0')
            };
          };
          const normalizarSerie = (serieRaw) => {
            const mapa = new Map();
            (Array.isArray(serieRaw) ? serieRaw : []).forEach((it) => {
              const periodo = parsearPeriodoSerie(it);
              if (!periodo) return;
              const valor = clampPct(Number(it?.valor ?? 0));
              mapa.set(periodo.clave, {
                periodo: periodo.clave,
                anio: periodo.anio,
                subperiodo: periodo.subperiodo,
                frecuencia: periodo.frecuencia,
                etiqueta: periodo.etiqueta,
                valor,
              });
            });
            return Array.from(mapa.values())
              .sort((a, b) => {
                if (a.anio !== b.anio) return a.anio - b.anio;
                if (a.subperiodo !== b.subperiodo) return a.subperiodo - b.subperiodo;
                return String(a.periodo || '').localeCompare(String(b.periodo || ''));
              });
          };
          const frecuenciaSerie = (serieRaw) => {
            const serie = Array.isArray(serieRaw) ? serieRaw : [];
            const cont = {
              mensual: 0,
              trimestral: 0,
              anual: 0
            };
            serie.forEach((it) => {
              const f = normalizarTexto(it?.frecuencia || '');
              if (f === 'mensual') cont.mensual += 1;
              else if (f === 'trimestral') cont.trimestral += 1;
              else cont.anual += 1;
            });
            if (cont.mensual >= cont.trimestral && cont.mensual >= cont.anual) {
              return {
                codigo: 'mensual',
                periodosPorAnio: 12,
                etiqueta: 'mensual'
              };
            }
            if (cont.trimestral >= cont.anual) {
              return {
                codigo: 'trimestral',
                periodosPorAnio: 4,
                etiqueta: 'trimestral'
              };
            }
            return {
              codigo: 'anual',
              periodosPorAnio: 1,
              etiqueta: 'anual'
            };
          };
          const agregarAnualPromedio = (serieRaw) => {
            const serie = Array.isArray(serieRaw) ? serieRaw : [];
            const mapa = new Map();
            serie.forEach((it) => {
              const anio = Number(it?.anio || 0);
              const valor = Number(it?.valor || 0);
              if (!Number.isFinite(anio) || !Number.isFinite(valor)) return;
              if (!mapa.has(anio)) mapa.set(anio, []);
              mapa.get(anio).push(valor);
            });
            return Array.from(mapa.entries())
              .sort((a, b) => Number(a[0]) - Number(b[0]))
              .map(([anio, valores]) => {
                const arr = Array.isArray(valores) ? valores : [];
                const prom = arr.length > 0 ? (arr.reduce((acc, v) => acc + Number(v || 0), 0) / arr.length) : 0;
                return {
                  anio: Number(anio),
                  valor: Number(prom.toFixed(4))
                };
              });
          };
          const normalizarSerieFlujo = (serieRaw, min = -95, max = 100) => {
            const h = horizonteFlujo();
            const mapa = new Map();
            (Array.isArray(serieRaw) ? serieRaw : []).forEach((it) => {
              const anio = Math.round(Number(it?.anio ?? 0));
              if (!Number.isFinite(anio) || anio < 2 || anio > h) return;
              let valor = Number(it?.valor ?? 0);
              if (!Number.isFinite(valor)) valor = 0;
              valor = Math.max(min, Math.min(max, valor));
              mapa.set(anio, valor);
            });
            const salida = [];
            for (let a = 2; a <= h; a += 1) {
              salida.push({
                anio: a,
                valor: mapa.has(a) ? Number(mapa.get(a)) : 0
              });
            }
            return salida;
          };
          const serieTendencia = (valores, ventana = 3) => {
            const data = Array.isArray(valores) ? valores : [];
            const salida = [];
            for (let i = 0; i < data.length; i += 1) {
              const inicio = Math.max(0, i - (ventana - 1));
              const muestra = data.slice(inicio, i + 1).filter((v) => typeof v === 'number' && Number.isFinite(v));
              if (muestra.length === 0) {
                salida.push(null);
                continue;
              }
              const promedio = muestra.reduce((a, b) => a + b, 0) / muestra.length;
              salida.push(Number(promedio.toFixed(4)));
            }
            return salida;
          };
          const renderIpcChart = () => {
            const canvas = byId('cap3_ipc_chart');
            if (!canvas || typeof window.Chart === 'undefined') {
              return;
            }

            const histPeriodica = normalizarSerie(ipcHistorial);
            const hist = agregarAnualPromedio(histPeriodica);
            const freqInfo = frecuenciaSerie(histPeriodica);
            const muestraInfo = byId('ipc_muestra_info');
            if (muestraInfo) {
              const totalObs = histPeriodica.length;
              const ini = totalObs > 0 ? String(histPeriodica[0].etiqueta || histPeriodica[0].periodo || '') : 'N/D';
              const fin = totalObs > 0 ? String(histPeriodica[totalObs - 1].etiqueta || histPeriodica[totalObs - 1].periodo || '') : 'N/D';
              muestraInfo.textContent = totalObs > 0 ?
                ('Muestra estadistica: ' + totalObs + ' observaciones (' + freqInfo.etiqueta + ') desde ' + ini + ' hasta ' + fin + '.') :
                'Muestra estadistica: sin observaciones de IPC disponibles.';
            }

            const proy = (Array.isArray(ipcProyeccion) ? ipcProyeccion : [])
              .map((it) => ({
                anio: Math.round(Number(it?.anio || 0)),
                valor: clampPct(Number(it?.valor || 0)),
              }))
              .filter((it) => Number.isFinite(it.anio) && it.anio >= 2);
            const ultimoAnioHist = hist.length > 0 ? Number(hist[hist.length - 1].anio || (new Date().getFullYear() - 1)) : (new Date().getFullYear() - 1);
            const proyOrdenada = proy.slice().sort((a, b) => a.anio - b.anio);
            const proyConAnioCalendario = proyOrdenada.map((it, idx) => ({
              anioCalendario: ultimoAnioHist + idx + 1,
              valor: it.valor,
            }));

            const labelsHist = hist.map((it) => String(it.anio));
            const labelsProy = proyConAnioCalendario.map((it) => String(it.anioCalendario));
            const labels = labelsHist.concat(labelsProy);
            const histValores = hist.map((it) => Number(it.valor || 0));
            const proyValores = proyConAnioCalendario.map((it) => Number(it.valor || 0));
            const tendenciaHist = serieTendencia(histValores, 3);

            const dataHist = histValores.concat(new Array(labelsProy.length).fill(null));
            const dataTrend = tendenciaHist.concat(new Array(labelsProy.length).fill(null));
            const dataProy = new Array(labelsHist.length).fill(null).concat(proyValores);

            if (ipcChart && typeof ipcChart.destroy === 'function') {
              ipcChart.destroy();
            }

            ipcChart = new window.Chart(canvas, {
              type: 'bar',
              data: {
                labels,
                datasets: [{
                    type: 'bar',
                    label: 'Historico anual promedio',
                    data: dataHist,
                    backgroundColor: 'rgba(128, 128, 128, 0.55)',
                    borderColor: 'rgba(105, 105, 105, 0.95)',
                    borderWidth: 1,
                  },
                  {
                    type: 'line',
                    label: 'Tendencia',
                    data: dataTrend,
                    borderColor: '#c0392b',
                    backgroundColor: 'rgba(192, 57, 43, 0.1)',
                    borderWidth: 2,
                    tension: 0.25,
                    pointRadius: 2,
                    spanGaps: true,
                  },
                  {
                    type: 'line',
                    label: 'Proyeccion modelo',
                    data: dataProy,
                    borderColor: '#f39c12',
                    backgroundColor: 'rgba(243, 156, 18, 0.14)',
                    borderDash: [6, 4],
                    borderWidth: 2,
                    tension: 0.2,
                    pointRadius: 2,
                    spanGaps: true,
                  },
                ],
              },
              options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                  mode: 'index',
                  intersect: false
                },
                plugins: {
                  legend: {
                    position: 'top'
                  },
                  tooltip: {
                    callbacks: {
                      label: function(ctx) {
                        const valor = Number(ctx.parsed.y || 0);
                        return String(ctx.dataset.label || '') + ': ' + valor.toFixed(4) + '%';
                      },
                    },
                  },
                },
                scales: {
                  y: {
                    ticks: {
                      callback: function(v) {
                        return Number(v || 0).toFixed(1) + '%';
                      },
                    },
                    grid: {
                      color: 'rgba(20,60,105,.08)'
                    },
                  },
                  x: {
                    grid: {
                      color: 'rgba(20,60,105,.05)'
                    },
                  },
                },
              },
            });

            const summary = byId('cap3_ipc_chart_summary');
            if (summary) {
              if (histValores.length > 0 && histPeriodica.length > 0) {
                const ultimoHist = histValores[histValores.length - 1];
                const ultimoAnio = labelsHist[labelsHist.length - 1];
                const ultimoPeriodo = String(histPeriodica[histPeriodica.length - 1].etiqueta || histPeriodica[histPeriodica.length - 1].periodo || ultimoAnio);
                const prox = proyValores.length > 0 ? proyValores[0] : null;
                summary.textContent = prox === null ?
                  ('Ultimo dato: ' + ultimoPeriodo + ' | promedio anual ' + ultimoAnio + ': ' + Number(ultimoHist || 0).toFixed(4) + '%') :
                  ('Ultimo dato: ' + ultimoPeriodo + ' | promedio anual ' + ultimoAnio + ': ' + Number(ultimoHist || 0).toFixed(4) + '% | Prox: ' + Number(prox || 0).toFixed(4) + '%');
              } else {
                summary.textContent = 'Sin datos historicos IPC';
              }
            }
          };
          const forecastMetodoSerie = (serieRaw, metodo) => {
            const serie = (Array.isArray(serieRaw) ? serieRaw : [])
              .map((v) => Number(v))
              .filter((v) => Number.isFinite(v));
            const n = serie.length;
            if (n === 0) return 0;
            if (n === 1) return serie[0];
            if (metodo === 'promedio_movil') {
              const m = serie.slice(Math.max(0, n - 3));
              return m.reduce((a, b) => a + b, 0) / m.length;
            }
            if (metodo === 'promedio_ponderado') {
              const m = serie.slice(Math.max(0, n - 3));
              const pesos = m.length === 1 ? [1] : (m.length === 2 ? [0.4, 0.6] : [0.2, 0.3, 0.5]);
              const sumaPesos = pesos.reduce((a, b) => a + b, 0);
              return m.reduce((acc, v, idx) => acc + (v * pesos[idx]), 0) / sumaPesos;
            }
            if (metodo === 'suavizamiento_exp') {
              const alpha = 0.35;
              let s = serie[0];
              for (let i = 1; i < n; i += 1) {
                s = alpha * serie[i] + (1 - alpha) * s;
              }
              return s;
            }
            if (metodo === 'tendencia_lineal') {
              const xs = Array.from({
                length: n
              }, (_, i) => i + 1);
              const sumX = xs.reduce((a, b) => a + b, 0);
              const sumY = serie.reduce((a, b) => a + b, 0);
              const sumXY = xs.reduce((acc, x, i) => acc + (x * serie[i]), 0);
              const sumX2 = xs.reduce((acc, x) => acc + (x * x), 0);
              const den = (n * sumX2) - (sumX * sumX);
              if (den === 0) return serie[n - 1];
              const b = ((n * sumXY) - (sumX * sumY)) / den;
              const a = (sumY - (b * sumX)) / n;
              return a + (b * (n + 1));
            }
            if (metodo === 'drift') {
              return serie[n - 1] + ((serie[n - 1] - serie[0]) / Math.max(1, (n - 1)));
            }
            return serie[n - 1];
          };
          const forecastMetodo = (hist, metodo) => {
            const serie = normalizarSerie(hist).map((x) => Number(x.valor || 0));
            return forecastMetodoSerie(serie, metodo);
          };
          const metodosIpc = [{
              codigo: 'promedio_movil',
              etiqueta: 'Promedio movil'
            },
            {
              codigo: 'promedio_ponderado',
              etiqueta: 'Promedio ponderado'
            },
            {
              codigo: 'suavizamiento_exp',
              etiqueta: 'Suavizamiento exponencial'
            },
            {
              codigo: 'tendencia_lineal',
              etiqueta: 'Tendencia lineal'
            },
            {
              codigo: 'drift',
              etiqueta: 'Drift'
            },
          ];
          const metricasIpc = (hist) => {
            const serie = normalizarSerie(hist);
            return metodosIpc.map((met) => {
              const errs = [];
              for (let i = 3; i < serie.length; i += 1) {
                const train = serie.slice(0, i).map((it) => Number(it?.valor || 0));
                const pred = forecastMetodoSerie(train, met.codigo);
                const real = Number(serie[i].valor || 0);
                errs.push(Math.pow(real - pred, 2));
              }
              const rmse = errs.length > 0 ?
                Math.sqrt(errs.reduce((a, b) => a + b, 0) / errs.length) :
                null;
              const prox = clampPct(forecastMetodoSerie(serie.map((it) => Number(it?.valor || 0)), met.codigo));
              return {
                ...met,
                rmse,
                prox
              };
            });
          };
          const metodoGanadorIpc = (hist) => {
            const mets = metricasIpc(hist).filter((m) => m.rmse !== null);
            if (mets.length === 0) return 'promedio_movil';
            mets.sort((a, b) => Number(a.rmse) - Number(b.rmse));
            return mets[0].codigo;
          };
          const probabilidadesMetodosIpc = (mets) => {
            const salida = new Map();
            const validos = (Array.isArray(mets) ? mets : [])
              .map((m) => ({
                codigo: String(m?.codigo || ''),
                rmse: m?.rmse === null ? null : Number(m?.rmse)
              }))
              .filter((m) => m.codigo !== '' && m.rmse !== null && Number.isFinite(m.rmse) && m.rmse >= 0);
            if (validos.length === 0) {
              return salida;
            }
            const eps = 0.000001;
            const ponderados = validos.map((m) => ({
              codigo: m.codigo,
              peso: 1 / (m.rmse + eps)
            }));
            const total = ponderados.reduce((acc, it) => acc + Number(it.peso || 0), 0);
            if (!(total > 0)) {
              return salida;
            }
            ponderados.forEach((it) => {
              salida.set(it.codigo, (Number(it.peso || 0) / total) * 100);
            });
            return salida;
          };
          const semaforoProbabilidadIpc = (prob, maxProb) => {
            if (prob === null || !Number.isFinite(prob) || prob < 0 || !Number.isFinite(maxProb) || maxProb <= 0) {
              return {
                etiqueta: 'N/D',
                clase: 'bg-secondary-subtle text-secondary border border-secondary-subtle'
              };
            }
            const ratio = prob / maxProb;
            if (ratio >= 0.85) {
              return {
                etiqueta: 'Verde',
                clase: 'bg-success-subtle text-success border border-success-subtle'
              };
            }
            if (ratio >= 0.60) {
              return {
                etiqueta: 'Amarillo',
                clase: 'bg-warning-subtle text-warning border border-warning-subtle'
              };
            }
            return {
              etiqueta: 'Rojo',
              clase: 'bg-danger-subtle text-danger border border-danger-subtle'
            };
          };
          const construirProyeccionIpc = () => {
            const h = horizonteFlujo();
            if (h <= 1) return [];
            const modo = String(byId('ipc_modo')?.value || 'automatico');
            const metodoSel = String(byId('ipc_metodo')?.value || metodoGanadorIpc(ipcHistorial));
            const ajuste = toNum('ipc_ajuste_anual_pp', 0);
            const hist = normalizarSerie(ipcHistorial);
            const metodoReal = metodosIpc.some((m) => m.codigo === metodoSel) ? metodoSel : metodoGanadorIpc(hist);
            if (modo === 'manual') {
              return normalizarSerieFlujo(ipcProyeccion, -95, 100)
                .filter((it) => it.anio >= 2 && it.anio <= h)
                .map((it) => ({
                  anio: it.anio,
                  valor: clampPct(it.valor)
                }));
            }

            if (hist.length === 0) {
              const base = clampPct(toNum('ipc_proyectado_pct', 0) + ajuste);
              const salida = [];
              for (let a = 2; a <= h; a += 1) {
                salida.push({
                  anio: a,
                  valor: base
                });
              }
              return salida;
            }

            const infoFreq = frecuenciaSerie(hist);
            const periodosPorAnio = Math.max(1, Number(infoFreq.periodosPorAnio || 1));
            const historialExtendidoValores = hist.map((it) => Number(it?.valor || 0));
            const totalPasos = Math.max(1, (h - 1) * periodosPorAnio);
            const proyPeriodica = [];

            for (let paso = 1; paso <= totalPasos; paso += 1) {
              const pred = clampPct(forecastMetodoSerie(historialExtendidoValores, metodoReal));
              historialExtendidoValores.push(pred);
              proyPeriodica.push(pred);
            }

            const proy = [];
            for (let a = 2; a <= h; a += 1) {
              const inicio = (a - 2) * periodosPorAnio;
              const fin = inicio + periodosPorAnio;
              const tramo = proyPeriodica.slice(inicio, fin);
              const promedio = tramo.length > 0 ?
                (tramo.reduce((acc, v) => acc + Number(v || 0), 0) / tramo.length) :
                (proyPeriodica.length > 0 ? Number(proyPeriodica[proyPeriodica.length - 1]) : toNum('ipc_proyectado_pct', 0));
              proy.push({
                anio: a,
                valor: clampPct(promedio + ajuste)
              });
            }
            return proy;
          };
          const serializar = (v) => JSON.stringify(v || []);
          const renderIpcHistorial = () => {
            const tbody = byId('ipc_historial_tbody');
            if (!tbody) return;
            const histNorm = normalizarSerie(ipcHistorial);
            const filas = histNorm;
            ipcHistorial = filas;
            tbody.innerHTML = filas.map((f, idx) => (
              '<tr><td>' + String(f.etiqueta || f.periodo || '') + '</td><td><input type="number" step="0.0001" class="form-control form-control-sm text-end js-ipc-hist" data-idx="' + idx + '" value="' + Number(f.valor || 0).toFixed(4) + '"></td></tr>'
            )).join('');
          };
          const renderIpcMetodos = () => {
            const tbody = byId('ipc_metodos_tbody');
            if (!tbody) return;
            const mets = metricasIpc(ipcHistorial);
            const ganador = metodoGanadorIpc(ipcHistorial);
            const modoIpc = String(byId('ipc_modo')?.value || 'automatico');
            const selectMetodo = byId('ipc_metodo');
            const leyendaMetodo = byId('ipc_metodo_auto_info');
            const ganadorData = mets.find((m) => m.codigo === ganador) || null;
            const mapaProb = probabilidadesMetodosIpc(mets);
            const maxProb = (() => {
              const valores = Array.from(mapaProb.values()).filter((v) => Number.isFinite(v));
              return valores.length > 0 ? Math.max(...valores) : 0;
            })();
            const alertaConfiabilidad = byId('ipc_confiabilidad_alerta');
            if (alertaConfiabilidad) {
              if (maxProb <= 0) {
                alertaConfiabilidad.textContent = 'Confiabilidad estadistica no disponible: faltan observaciones historicas para comparar metodos.';
                alertaConfiabilidad.className = 'small mb-2 text-secondary';
              } else if (maxProb < 30) {
                alertaConfiabilidad.textContent = 'Confiabilidad estadistica baja: la mejor probabilidad de ocurrencia esta en ' + maxProb.toFixed(2) + '%. Recomendado contrastar con criterio analista.';
                alertaConfiabilidad.className = 'small mb-2 text-danger fw-semibold';
              } else if (maxProb < 45) {
                alertaConfiabilidad.textContent = 'Confiabilidad estadistica media: la mejor probabilidad de ocurrencia esta en ' + maxProb.toFixed(2) + '%.';
                alertaConfiabilidad.className = 'small mb-2 text-warning fw-semibold';
              } else {
                alertaConfiabilidad.textContent = 'Confiabilidad estadistica aceptable: la mejor probabilidad de ocurrencia esta en ' + maxProb.toFixed(2) + '%.';
                alertaConfiabilidad.className = 'small mb-2 text-success fw-semibold';
              }
            }
            if (selectMetodo && modoIpc === 'automatico') {
              const metodoActual = String(selectMetodo.value || '');
              const metodoActualValido = metodosIpc.some((m) => m.codigo === metodoActual);
              if (!ipcMetodoOverrideManual || !metodoActualValido) {
                selectMetodo.value = ganador;
              }
            }
            if (leyendaMetodo) {
              const metodoActivo = String(selectMetodo?.value || ganador);
              const metodoActivoData = mets.find((m) => m.codigo === metodoActivo) || null;
              if (modoIpc === 'automatico' && metodoActivo === ganador && ganadorData && ganadorData.rmse !== null) {
                leyendaMetodo.textContent = 'Este es el metodo de pronostico que genera el menor error tipico: ' +
                  ganadorData.etiqueta + ' (RMSE ' + Number(ganadorData.rmse).toFixed(4) + ').';
                leyendaMetodo.className = 'form-text text-success';
              } else if (modoIpc === 'automatico' && metodoActivo !== ganador && ganadorData && metodoActivoData) {
                const rmseAnalista = metodoActivoData.rmse === null ? 'N/D' : Number(metodoActivoData.rmse).toFixed(4);
                const rmseGanador = ganadorData.rmse === null ? 'N/D' : Number(ganadorData.rmse).toFixed(4);
                const diffRmse = (metodoActivoData.rmse !== null && ganadorData.rmse !== null) ?
                  Math.max(0, Number(metodoActivoData.rmse) - Number(ganadorData.rmse)) :
                  null;
                const probAnalista = mapaProb.has(metodoActivo) ? Number(mapaProb.get(metodoActivo)) : null;
                const probGanador = mapaProb.has(ganador) ? Number(mapaProb.get(ganador)) : null;
                const diffProb = (probAnalista !== null && probGanador !== null) ?
                  Math.max(0, probGanador - probAnalista) :
                  null;
                const diffRmseTxt = diffRmse === null ? 'N/D' : diffRmse.toFixed(4);
                const diffProbTxt = diffProb === null ? 'N/D' : diffProb.toFixed(2);
                leyendaMetodo.textContent = 'Estas tomando un metodo de pronostico que se aleja del mejor (' + ganadorData.etiqueta +
                  ') en ' + diffRmseTxt + ' puntos RMSE y ' + diffProbTxt +
                  ' puntos de probabilidad de ocurrencia.';
                leyendaMetodo.className = 'form-text text-warning';
              } else if (modoIpc === 'automatico') {
                leyendaMetodo.textContent = 'No hay historico suficiente para estimar error tipico. Se usa el primer metodo disponible.';
                leyendaMetodo.className = 'form-text text-secondary';
              } else {
                leyendaMetodo.textContent = 'Modo manual activo: el analista controla la serie IPC periodo a periodo.';
                leyendaMetodo.className = 'form-text text-secondary';
              }
            }
            tbody.innerHTML = mets.map((m) => {
              const rmse = m.rmse === null ? 'N/D' : Number(m.rmse).toFixed(4);
              const badge = m.codigo === ganador ? ' <span class="badge bg-success-subtle text-success border border-success-subtle">Mejor</span>' : '';
              const prob = mapaProb.has(m.codigo) ? Number(mapaProb.get(m.codigo)) : null;
              const semaforo = semaforoProbabilidadIpc(prob, maxProb);
              const probTxt = prob === null ? 'N/D' : (prob.toFixed(2) + '%');
              return '<tr>' +
                '<td>' + m.etiqueta + badge + '</td>' +
                '<td class="text-end">' + rmse + '</td>' +
                '<td class="text-end">' + Number(m.prox || 0).toFixed(4) + '</td>' +
                '<td class="text-end">' + probTxt + '</td>' +
                '<td class="text-end"><span class="badge ' + semaforo.clase + '">' + semaforo.etiqueta + '</span></td>' +
                '</tr>';
            }).join('');
          };
          const renderEgresosProyeccion = () => {
            const wrap = byId('cap3_egresos_manual_wrap');
            const tbody = byId('egresos_proyeccion_tbody');
            if (!wrap || !tbody) return;
            const h = horizonteFlujo();
            const modo = String(byId('egresos_modo')?.value || 'porcentaje_constante');
            wrap.style.display = modo === 'porcentaje_anual_manual' ? '' : 'none';
            const mapa = new Map((Array.isArray(egresosProyeccion) ? egresosProyeccion : []).map((it) => [Math.round(Number(it?.anio || 0)), Number(it?.valor || 0)]));
            const filas = [];
            for (let a = 2; a <= h; a += 1) {
              const val = mapa.has(a) ? Number(mapa.get(a)) : toNum('crecimiento_egresos_escenario_pct', 0);
              filas.push({
                anio: a,
                valor: clampPct(val)
              });
            }
            egresosProyeccion = filas;
            tbody.innerHTML = filas.map((f, idx) => (
              '<tr><td>' + f.anio + '</td><td><input type="number" step="0.0001" class="form-control form-control-sm text-end js-egreso-manual" data-idx="' + idx + '" value="' + Number(f.valor || 0).toFixed(4) + '"></td></tr>'
            )).join('');
          };
          const renderIpcProyeccion = () => {
            const tbody = byId('ipc_proyeccion_tbody');
            if (!tbody) return;
            const modo = String(byId('ipc_modo')?.value || 'automatico');
            const h = horizonteFlujo();
            const puntos = toNum('puntos_adicionales_ingresos_pct', 0);
            ipcProyeccion = construirProyeccionIpc();
            descuentosIngresos = normalizarSerieFlujo(descuentosIngresos, -95, 100);
            const mapaIpc = new Map(ipcProyeccion.map((it) => [Number(it.anio), Number(it.valor)]));
            const mapaDesc = new Map(descuentosIngresos.map((it) => [Number(it.anio), Number(it.valor)]));
            const filas = [];
            for (let a = 2; a <= h; a += 1) {
              const ipcVal = clampPct(mapaIpc.has(a) ? Number(mapaIpc.get(a)) : toNum('ipc_proyectado_pct', 0));
              const subtotal = clampPct(ipcVal + puntos);
              const descuento = clampAjuste(mapaDesc.has(a) ? Number(mapaDesc.get(a)) : 0);
              const tasaFinal = clampPct(subtotal - descuento);
              filas.push({
                anio: a,
                ipc: ipcVal,
                puntos,
                subtotal,
                descuento,
                final: tasaFinal,
              });
            }
            ipcProyeccion = filas.map((f) => ({
              anio: f.anio,
              valor: f.ipc
            }));
            descuentosIngresos = filas.map((f) => ({
              anio: f.anio,
              valor: f.descuento
            }));
            tbody.innerHTML = filas.map((f, idx) => {
              const disabled = modo === 'manual' ? '' : 'readonly';
              return '<tr>' +
                '<td>' + f.anio + '</td>' +
                '<td><input type="number" step="0.0001" class="form-control form-control-sm text-end js-ipc-proy" data-idx="' + idx + '" value="' + Number(f.ipc || 0).toFixed(4) + '" ' + disabled + '></td>' +
                '<td class="text-end">' + Number(f.puntos || 0).toFixed(4) + '</td>' +
                '<td class="text-end">' + Number(f.subtotal || 0).toFixed(4) + '</td>' +
                '<td><input type="number" step="0.0001" class="form-control form-control-sm text-end js-ipc-desc" data-idx="' + idx + '" value="' + Number(f.descuento || 0).toFixed(4) + '" title="Positivo: reduce incremento. Negativo: aumenta incremento."></td>' +
                '<td class="text-end fw-semibold">' + Number(f.final || 0).toFixed(4) + '</td>' +
                '</tr>';
            }).join('');
            if (byId('ipc_proyectado_pct')) {
              const primerIpc = filas.length > 0 ? Number(filas[0].ipc || 0) : toNum('ipc_proyectado_pct', 0);
              byId('ipc_proyectado_pct').value = Number(primerIpc).toFixed(4);
            }
          };
          const sugeridos = {
            administracion: 0,
            predial: 0,
            seguros: 0,
            mantenimiento: 0,
            capex: 0,
            otros_egresos: 0
          };
          const setSelectValue = (selectEl, valor) => {
            if (!selectEl) return;
            const valorTexto = String(valor || '');
            const existe = Array.from(selectEl.options || []).some((opt) => String(opt.value || '') === valorTexto);
            if (existe) {
              selectEl.value = valorTexto;
            }
          };
          const actualizarInfoPlantilla = () => {
            const select = byId('gastos_plantilla_codigo');
            const ayuda = byId('ayuda_gastos_plantilla');
            const tipos = byId('tipos_gastos_plantilla');
            if (!select) return;
            const opcion = select.selectedOptions && select.selectedOptions.length ? select.selectedOptions[0] : null;
            const descripcion = String(opcion?.dataset?.descripcion || '').trim();
            const tiposTexto = String(opcion?.dataset?.tipos || '').trim();
            if (ayuda) {
              ayuda.textContent = descripcion !== '' ? descripcion : 'Selecciona una plantilla para cargar una guia base de gastos.';
            }
            if (tipos) {
              tipos.textContent = tiposTexto !== '' ? ('Aplica a: ' + tiposTexto) : '';
            }
          };
          const baseDetalle = (codigoBase, refs) => {
            switch (codigoBase) {
              case 'canon_anual':
                return refs.canonAnual;
              case 'valor_comercial':
                return refs.valorComercial;
              case 'valor_catastral':
                return refs.valorCatastral;
              case 'area_m2':
                return refs.areaM2;
              case 'manual':
                return refs.manual;
              case 'ingreso_bruto':
              default:
                return refs.ingresoBruto;
            }
          };
          const recalcDetalleGastos = (refs) => {
            let totalFinal = 0;
            document.querySelectorAll('.js-gasto-det-row').forEach((row) => {
              const aplica = String(row.querySelector('.js-gd-aplica')?.value || 'si').toLowerCase() === 'no' ? 'no' : 'si';
              const baseSel = String(row.querySelector('.js-gd-base')?.value || 'ingreso_bruto').toLowerCase();
              const pct = Math.max(0, Number(String(row.querySelector('.js-gd-pct')?.value || '0').replace(',', '.')) || 0);
              const baseManualInput = row.querySelector('.js-gd-base-manual');
              const finalInput = row.querySelector('.js-gd-final');
              const sugInput = row.querySelector('.js-gd-sugerido');
              const aprobarInput = row.querySelector('.js-gd-aprobar');
              const manualVal = toMoney(baseManualInput?.value || '0');

              const baseVal = aplica === 'si' ?
                baseDetalle(baseSel, {
                  ...refs,
                  manual: manualVal
                }) :
                0;

              if (baseManualInput) {
                if (baseSel === 'manual') {
                  baseManualInput.readOnly = false;
                  baseManualInput.classList.remove('bg-light');
                } else {
                  baseManualInput.readOnly = true;
                  baseManualInput.classList.add('bg-light');
                  baseManualInput.value = format(baseVal);
                }
              }

              const sugerido = baseVal * (pct / 100);
              if (sugInput) {
                sugInput.value = format(sugerido);
              }

              if (aprobarInput && finalInput) {
                const aprobadoActual = !!aprobarInput.checked;
                const aprobadoPrevio = String(row.getAttribute('data-aprobado') || '0') === '1';
                if (aprobadoActual && aplica === 'si') {
                  finalInput.value = format(sugerido);
                  finalInput.readOnly = true;
                  finalInput.classList.add('bg-light');
                } else {
                  finalInput.readOnly = false;
                  finalInput.classList.remove('bg-light');
                  if (aprobadoPrevio && !aprobadoActual) {
                    finalInput.value = '';
                  }
                }
                row.setAttribute('data-aprobado', aprobadoActual ? '1' : '0');
              }

              let finalVal = toMoney(finalInput?.value || '0');
              if (aplica !== 'si') {
                finalVal = 0;
                if (finalInput) {
                  finalInput.value = '0';
                }
              } else {
                totalFinal += finalVal;
              }
            });
            if (byId('cap3_total_detalle_gastos')) {
              byId('cap3_total_detalle_gastos').textContent = asMoney(totalFinal);
            }
            if (byId('gastos_detalle_total')) {
              byId('gastos_detalle_total').value = String(Math.round(totalFinal));
            }
            return totalFinal;
          };
          const valorFinalDetallePorCodigo = (codigo) => {
            const objetivo = normalizarTexto(codigo);
            if (objetivo === '') return 0;
            const filas = Array.from(document.querySelectorAll('.js-gasto-det-row'));
            const fila = filas.find((row) => {
              const c = normalizarTexto(row.getAttribute('data-gasto-codigo') || row.querySelector('input[name="gastos_detalle_codigo[]"]')?.value || '');
              return c === objetivo;
            });
            if (!fila) return 0;
            const aplica = String(fila.querySelector('.js-gd-aplica')?.value || 'si').toLowerCase() === 'no' ? 'no' : 'si';
            if (aplica !== 'si') return 0;
            return toMoney(fila.querySelector('.js-gd-final')?.value || '0');
          };
          const sincronizarRubrosBaseDesdeDetalle = (totalDetalle) => {
            const administracion = valorFinalDetallePorCodigo('comision_administracion');
            const predial = valorFinalDetallePorCodigo('predial_principal');
            const seguros = valorFinalDetallePorCodigo('seguros_principales');
            const mantenimiento = valorFinalDetallePorCodigo('mantenimiento_base');
            const capex = valorFinalDetallePorCodigo('capex_base');
            const sumaBase = administracion + predial + seguros + mantenimiento + capex;
            const otros = Math.max(0, toMoney(totalDetalle) - sumaBase);

            if (byId('administracion')) byId('administracion').value = format(administracion);
            if (byId('predial')) byId('predial').value = format(predial);
            if (byId('seguros')) byId('seguros').value = format(seguros);
            if (byId('mantenimiento')) byId('mantenimiento').value = format(mantenimiento);
            if (byId('capex')) byId('capex').value = format(capex);
            if (byId('otros_egresos')) {
              byId('otros_egresos').value = format(otros);
              byId('otros_egresos').readOnly = true;
              byId('otros_egresos').classList.add('bg-light');
            }
            if (byId('usar_detalle_otros_egresos')) {
              byId('usar_detalle_otros_egresos').checked = true;
            }
          };

          const toggleMethods = () => {
            const pm = byId('predial_metodo')?.value || 'tasa_catastral';
            const sm = byId('seguros_metodo')?.value || 'tasa_comercial';
            if (byId('predial_tasa_wrap')) byId('predial_tasa_wrap').style.display = pm === 'factura' ? 'none' : '';
            if (byId('predial_factura_wrap')) byId('predial_factura_wrap').style.display = pm === 'factura' ? '' : 'none';
            if (byId('seguros_tasa_wrap')) byId('seguros_tasa_wrap').style.display = sm === 'factura' ? 'none' : '';
            if (byId('seguros_factura_wrap')) byId('seguros_factura_wrap').style.display = sm === 'factura' ? '' : 'none';
          };
          const toggleModoCostosAdquisicion = () => {
            const modo = String(byId('inversion_modo_costos')?.value || 'estimado_api').toLowerCase();
            const idsAuto = ['inversion_costo_notaria', 'inversion_costo_registro', 'inversion_costo_impuestos', 'inversion_costo_comision'];
            idsAuto.forEach((id) => {
              const input = byId(id);
              if (!(input instanceof HTMLInputElement)) return;
              input.readOnly = modo === 'estimado_api';
              input.classList.toggle('bg-light', modo === 'estimado_api');
            });
          };
          const recalcInversionInicial = () => {
            const valorCompra = toMoney(byId('inversion_valor_compra')?.value || 0);
            const tasaNotaria = Math.max(0, toNum('inversion_tasa_notaria_pct', 0));
            const tasaRegistro = Math.max(0, toNum('inversion_tasa_registro_pct', 0));
            const tasaImpuestos = Math.max(0, toNum('inversion_tasa_impuestos_pct', 0));
            const tasaComision = Math.max(0, toNum('inversion_tasa_comision_pct', 0));
            const modo = String(byId('inversion_modo_costos')?.value || 'estimado_api').toLowerCase();

            if (modo === 'estimado_api') {
              if (byId('inversion_costo_notaria')) byId('inversion_costo_notaria').value = format(valorCompra * (tasaNotaria / 100));
              if (byId('inversion_costo_registro')) byId('inversion_costo_registro').value = format(valorCompra * (tasaRegistro / 100));
              if (byId('inversion_costo_impuestos')) byId('inversion_costo_impuestos').value = format(valorCompra * (tasaImpuestos / 100));
              if (byId('inversion_costo_comision')) byId('inversion_costo_comision').value = format(valorCompra * (tasaComision / 100));
            }

            const costoNotaria = toMoney(byId('inversion_costo_notaria')?.value || 0);
            const costoRegistro = toMoney(byId('inversion_costo_registro')?.value || 0);
            const costoImpuestos = toMoney(byId('inversion_costo_impuestos')?.value || 0);
            const costoComision = toMoney(byId('inversion_costo_comision')?.value || 0);
            const costoTitulos = toMoney(byId('inversion_costo_estudio_titulos')?.value || 0);
            const costoAdecuaciones = toMoney(byId('inversion_costo_adecuaciones')?.value || 0);
            const costoOtros = toMoney(byId('inversion_costo_otros')?.value || 0);
            const costosTotal = costoNotaria + costoRegistro + costoImpuestos + costoComision + costoTitulos + costoAdecuaciones + costoOtros;
            const inversionTotal = valorCompra + costosTotal;

            if (byId('inversion_costos_incurridos_total')) byId('inversion_costos_incurridos_total').value = format(costosTotal);
            if (byId('inversion_inicial_total')) byId('inversion_inicial_total').value = format(inversionTotal);
            if (byId('kpi_inversion')) byId('kpi_inversion').textContent = asMoney(inversionTotal);
            return {
              valorCompra,
              costosTotal,
              inversionTotal
            };
          };
          const calcularCostosAdquisicionApi = async () => {
            const form = byId('form-cap3-patrimonial');
            const url = String(byId('cap3_estimar_costos_url')?.value || '').trim();
            const estado = byId('cap3_api_costos_estado');
            if (!(form instanceof HTMLFormElement) || url === '') {
              if (estado) estado.textContent = 'No hay endpoint configurado para estimar costos.';
              return;
            }
            if (estado) {
              estado.className = 'text-secondary d-block mt-1';
              estado.textContent = 'Calculando costos...';
            }
            const payload = new FormData(form);
            payload.set('seccion_patrimonial', 'cap3');
            try {
              const respuesta = await fetch(url, {
                method: 'POST',
                body: payload,
                headers: {
                  'X-Requested-With': 'XMLHttpRequest'
                },
              });
              const data = await respuesta.json();
              if (!respuesta.ok || !data || data.ok !== true) {
                throw new Error(String(data?.mensaje || 'No se pudo estimar costos.'));
              }
              const est = data.estimado || {};
              const setMoney = (id, valor) => {
                const input = byId(id);
                if (input) input.value = format(Number(valor || 0));
              };
              const setPct = (id, valor) => {
                const input = byId(id);
                if (input) input.value = Number(valor || 0).toFixed(4);
              };
              setPct('inversion_tasa_notaria_pct', est.notaria_pct);
              setPct('inversion_tasa_registro_pct', est.registro_pct);
              setPct('inversion_tasa_impuestos_pct', est.impuestos_pct);
              setPct('inversion_tasa_comision_pct', est.comision_pct);
              setMoney('inversion_costo_notaria', est.notaria);
              setMoney('inversion_costo_registro', est.registro);
              setMoney('inversion_costo_impuestos', est.impuestos);
              setMoney('inversion_costo_comision', est.comision);
              setMoney('inversion_costos_incurridos_total', est.costos_total);
              setMoney('inversion_inicial_total', est.inversion_inicial_total);
              recalc();
              if (estado) {
                estado.className = 'text-success d-block mt-1';
                estado.textContent = String(data.mensaje || 'Costos actualizados.') + (data.api_error ? ' ' + String(data.api_error) : '');
              }
            } catch (error) {
              recalc();
              if (estado) {
                estado.className = 'text-danger d-block mt-1';
                estado.textContent = (error instanceof Error ? error.message : 'Error al consultar costos.');
              }
            }
          };

          const recalc = () => {
            toggleModoCostosAdquisicion();
            const inversionInicialData = recalcInversionInicial();
            const canon = toMoney(byId('canon')?.value);
            const otrosIng = toMoney(byId('otros_ingresos')?.value);
            const ocu = toNum('ocupacion', 0);
            const factorFrecuencia = factor();
            const canonAnual = canon * factorFrecuencia;
            const ingreso = (canonAnual * (ocu / 100)) + (otrosIng * factorFrecuencia);
            const ipc = Math.max(0, toNum('ipc_proyectado_pct', 0));
            const puntosIng = toNum('puntos_adicionales_ingresos_pct', 0);
            const descuentosNorm = normalizarSerieFlujo(descuentosIngresos, -95, 100);
            const descuentosMap = new Map(descuentosNorm.map((it) => [Number(it.anio), Number(it.valor)]));
            const descuentoAnio2 = clampAjuste(descuentosMap.has(2) ? Number(descuentosMap.get(2)) : 0);
            const incrementoContratoTotal = clampPct((ipc + puntosIng) - descuentoAnio2);
            const h = horizonteFlujo();
            const baseIngresos = ipc + puntosIng;
            const crecIngresos = h > 1 ? incrementoContratoTotal : crecimientoAplicado(baseIngresos, 0, h);
            const crecEgresos = Math.max(0, toNum('crecimiento_egresos_escenario_pct', 0));
            if (byId('incremento_total_contrato_pct')) byId('incremento_total_contrato_pct').value = incrementoContratoTotal.toFixed(4);
            if (byId('crecimiento_ingresos')) byId('crecimiento_ingresos').value = crecIngresos.toFixed(4);
            if (byId('crecimiento_egresos')) byId('crecimiento_egresos').value = crecEgresos.toFixed(4);

            renderIpcHistorial();
            renderIpcMetodos();
            renderIpcProyeccion();
            renderIpcChart();
            renderEgresosProyeccion();

            const vCom = toNum('cap3_ref_valor_comercial', 0);
            const vCat = toNum('cap3_ref_valor_catastral', 0);
            const areaM2 = toNum('cap3_ref_area_m2', 0);
            const pMetodo = byId('predial_metodo')?.value || 'tasa_catastral';
            const sMetodo = byId('seguros_metodo')?.value || 'tasa_comercial';

            sugeridos.administracion = ingreso * (Math.max(0, toNum('admin_pct_sugerido', 0)) / 100);
            sugeridos.predial = pMetodo === 'factura' ? toMoney(byId('predial_factura_valor')?.value) : vCat * (Math.max(0, toNum('predial_tasa_pct', 0)) / 100);
            sugeridos.seguros = sMetodo === 'factura' ? toMoney(byId('seguros_factura_valor')?.value) : vCom * (Math.max(0, toNum('seguros_tasa_pct', 0)) / 100);
            sugeridos.mantenimiento = vCom * (Math.max(0, toNum('mantenimiento_pct_sugerido', 0)) / 100);
            sugeridos.capex = vCom * (Math.max(0, toNum('capex_pct_sugerido', 0)) / 100);
            sugeridos.otros_egresos = ingreso * (Math.max(0, toNum('otros_pct_sugerido', 0)) / 100);

            if (byId('sug_admin')) byId('sug_admin').value = format(sugeridos.administracion);
            if (byId('sug_predial')) byId('sug_predial').value = format(sugeridos.predial);
            if (byId('sug_seguros')) byId('sug_seguros').value = format(sugeridos.seguros);
            if (byId('sug_mantenimiento')) byId('sug_mantenimiento').value = format(sugeridos.mantenimiento);
            if (byId('sug_capex')) byId('sug_capex').value = format(sugeridos.capex);
            if (byId('sug_otros')) byId('sug_otros').value = format(sugeridos.otros_egresos);

            if (byId('base_admin')) byId('base_admin').textContent = asMoney(ingreso);
            if (byId('base_otros')) byId('base_otros').textContent = asMoney(ingreso);
            if (byId('base_predial')) byId('base_predial').textContent = pMetodo === 'factura' ? 'Factura anual' : asMoney(vCat);
            if (byId('base_seguros')) byId('base_seguros').textContent = sMetodo === 'factura' ? 'Factura anual' : asMoney(vCom);

            const totalDetalle = recalcDetalleGastos({
              ingresoBruto: ingreso,
              canonAnual,
              valorComercial: vCom,
              valorCatastral: vCat,
              areaM2,
            });
            sincronizarRubrosBaseDesdeDetalle(totalDetalle);

            const egreso = toMoney(byId('administracion')?.value) + toMoney(byId('predial')?.value) + toMoney(byId('seguros')?.value) +
              toMoney(byId('mantenimiento')?.value) + toMoney(byId('capex')?.value) + toMoney(byId('otros_egresos')?.value);
            const flujo1 = ingreso - egreso;
            const margen = ingreso > 0 ? (flujo1 / ingreso) * 100 : 0;
            const inversionInicial = Math.max(0, Number(inversionInicialData?.inversionTotal || 0));

            if (byId('kpi_ingreso')) byId('kpi_ingreso').textContent = asMoney(ingreso);
            if (byId('kpi_egreso')) byId('kpi_egreso').textContent = asMoney(egreso);
            if (byId('kpi_flujo')) byId('kpi_flujo').textContent = asMoney(flujo1);
            if (byId('kpi_margen')) byId('kpi_margen').textContent = margen.toFixed(2).replace('.', ',') + '%';

            const ipcMap = new Map((Array.isArray(ipcProyeccion) ? ipcProyeccion : []).map((it) => [Math.round(Number(it?.anio || 0)), Number(it?.valor || 0)]));
            const egresosMap = new Map((Array.isArray(egresosProyeccion) ? egresosProyeccion : []).map((it) => [Math.round(Number(it?.anio || 0)), Number(it?.valor || 0)]));
            const egresosModo = String(byId('egresos_modo')?.value || 'porcentaje_constante');
            if (byId('ipc_historial_json')) byId('ipc_historial_json').value = serializar(normalizarSerie(ipcHistorial));
            if (byId('ipc_proyeccion_json')) byId('ipc_proyeccion_json').value = serializar((Array.isArray(ipcProyeccion) ? ipcProyeccion : []).map((it) => ({
              anio: Math.round(Number(it?.anio || 0)),
              valor: clampPct(Number(it?.valor || 0))
            })));
            if (byId('descuentos_ingresos_json')) byId('descuentos_ingresos_json').value = serializar((Array.isArray(descuentosIngresos) ? descuentosIngresos : []).map((it) => ({
              anio: Math.round(Number(it?.anio || 0)),
              valor: clampAjuste(Number(it?.valor || 0))
            })));
            if (byId('egresos_proyeccion_json')) byId('egresos_proyeccion_json').value = serializar((Array.isArray(egresosProyeccion) ? egresosProyeccion : []).map((it) => ({
              anio: Math.round(Number(it?.anio || 0)),
              valor: clampPct(Number(it?.valor || 0))
            })));

            const vSalida = toNum('cap3_ref_valor_salida', 0);
            const gE = crecEgresos / 100;
            const tb = byId('cap3_flujo_tbody');
            if (tb) {
              tb.innerHTML = '';
              const tr0 = document.createElement('tr');
              tr0.innerHTML = '<td>0</td><td>' + asMoney(0) + '</td><td>' + asMoney(inversionInicial) + '</td><td>' + asMoney(-inversionInicial) + '</td>';
              tb.appendChild(tr0);
              let ingresoAnual = ingreso;
              let egresoAnual = egreso;
              for (let a = 1; a <= h; a += 1) {
                if (a > 1) {
                  const ipcAnual = ipcMap.has(a) ? Number(ipcMap.get(a)) : ipc;
                  const descuentoAnual = clampAjuste(descuentosMap.has(a) ? Number(descuentosMap.get(a)) : 0);
                  const tasaIngresoAnual = clampPct((ipcAnual + puntosIng) - descuentoAnual);
                  ingresoAnual *= (1 + (tasaIngresoAnual / 100));

                  if (egresosModo === 'valor_fijo_anual') {
                    egresoAnual = egreso;
                  } else if (egresosModo === 'porcentaje_anual_manual') {
                    const tasaEgreso = clampPct(egresosMap.has(a) ? Number(egresosMap.get(a)) : crecEgresos);
                    egresoAnual *= (1 + (tasaEgreso / 100));
                  } else {
                    egresoAnual *= (1 + gE);
                  }
                }
                let flA = ingresoAnual - egresoAnual;
                if (a === h) flA += vSalida;
                const tr = document.createElement('tr');
                tr.innerHTML = '<td>' + a + '</td><td>' + asMoney(ingresoAnual) + '</td><td>' + asMoney(egresoAnual) + '</td><td>' + asMoney(flA) + '</td>';
                tb.appendChild(tr);
              }
            }
          };
          const marcarEstadoRecalculo = (ok = true, detalle = '') => {
            const estado = byId('ipc_recalculo_estado');
            if (!estado) return;
            const hora = new Date().toLocaleTimeString('es-CO', {
              hour: '2-digit',
              minute: '2-digit',
              second: '2-digit'
            });
            if (ok) {
              estado.className = 'text-success';
              estado.textContent = 'Recalculado ' + hora;
            } else {
              estado.className = 'text-danger';
              estado.textContent = 'Error al recalcular: ' + (detalle || 'revisa consola');
            }
          };
          const ejecutarRecalculoIpc = () => {
            try {
              recalc();
              marcarEstadoRecalculo(true);
            } catch (error) {
              const msg = (error && error.message) ? String(error.message) : 'fallo no controlado';
              marcarEstadoRecalculo(false, msg);
              if (window && window.console && typeof window.console.error === 'function') {
                window.console.error('[IPC Recalculo]', error);
              }
            }
          };
          if (typeof window !== 'undefined') {
            window.__cap3RecalcularIpc = ejecutarRecalculoIpc;
          }

          const applySug = () => {
            ['administracion', 'predial', 'seguros', 'mantenimiento', 'capex', 'otros_egresos'].forEach((id) => {
              if (byId(id)) byId(id).value = format(sugeridos[id] || 0);
            });
            recalc();
          };
          const applySugDetalle = () => {
            document.querySelectorAll('.js-gasto-det-row').forEach((row) => {
              const aplica = String(row.querySelector('.js-gd-aplica')?.value || 'si').toLowerCase() === 'no' ? 'no' : 'si';
              const aprobar = !!row.querySelector('.js-gd-aprobar')?.checked;
              const sug = toMoney(row.querySelector('.js-gd-sugerido')?.value || '0');
              const finalInput = row.querySelector('.js-gd-final');
              if (!finalInput) return;
              if (aplica === 'si' && aprobar) {
                finalInput.value = format(sug);
              }
            });
            recalc();
          };
          const aplicarPlantilla = (codigoPlantilla, sincronizarFinal = true) => {
            const codigo = normalizarTexto(codigoPlantilla);
            const estado = byId('cap3_estado_plantilla');
            if (codigo === '') {
              if (estado) estado.textContent = 'Selecciona una plantilla para aplicar.';
              return;
            }

            const plantilla = (plantillasGasto && typeof plantillasGasto === 'object') ? plantillasGasto[codigo] : null;
            if (!plantilla || typeof plantilla !== 'object') {
              if (estado) estado.textContent = 'La plantilla seleccionada no tiene configuracion valida.';
              return;
            }
            const items = plantilla.items && typeof plantilla.items === 'object' ? plantilla.items : {};
            let tocados = 0;

            document.querySelectorAll('.js-gasto-det-row').forEach((row) => {
              const codigoInput = row.querySelector('input[name="gastos_detalle_codigo[]"]');
              const codigoGasto = normalizarTexto(codigoInput?.value || '');
              if (codigoGasto === '') {
                return;
              }
              const item = items[codigoGasto];
              if (!item || typeof item !== 'object') {
                return;
              }

              const aplicaSelect = row.querySelector('.js-gd-aplica');
              const baseSelect = row.querySelector('.js-gd-base');
              const pctInput = row.querySelector('.js-gd-pct');

              setSelectValue(aplicaSelect, normalizarTexto(item.aplica || 'si') === 'no' ? 'no' : 'si');
              setSelectValue(baseSelect, normalizarTexto(item.base || 'ingreso_bruto'));
              if (pctInput) {
                const pctValor = Math.max(0, Number(item.pct_sugerido || 0));
                pctInput.value = Number.isFinite(pctValor) ? pctValor.toFixed(4) : '0.0000';
              }
              tocados += 1;
            });

            recalc();

            if (sincronizarFinal) {
              document.querySelectorAll('.js-gasto-det-row').forEach((row) => {
                const codigoInput = row.querySelector('input[name="gastos_detalle_codigo[]"]');
                const codigoGasto = normalizarTexto(codigoInput?.value || '');
                const item = items[codigoGasto];
                if (!item || typeof item !== 'object') {
                  return;
                }
                const aplica = String(row.querySelector('.js-gd-aplica')?.value || 'si').toLowerCase() === 'no' ? 'no' : 'si';
                const sugValor = toMoney(row.querySelector('.js-gd-sugerido')?.value || '0');
                const finalInput = row.querySelector('.js-gd-final');
                if (!finalInput) return;
                finalInput.value = aplica === 'si' ? format(sugValor) : '0';
              });
              recalc();
            }

            if (estado) {
              const etiqueta = String(plantilla.etiqueta || codigo);
              estado.textContent = tocados > 0 ?
                ('Plantilla aplicada: ' + etiqueta + ' (' + tocados + ' rubros actualizados).') :
                ('Plantilla aplicada: ' + etiqueta + '. No hubo rubros coincidentes en el detalle.');
            }
          };

          const init = () => {
            try {
              const currentUrl = new URL(window.location.href);
              if (currentUrl.searchParams.get('ipc_sync_forzar') === '1') {
                currentUrl.searchParams.delete('ipc_sync_forzar');
                window.history.replaceState({}, '', currentUrl.toString());
              }
            } catch (e) {}
            moneyInputs().forEach((i) => {
              i.value = format(i.value);
              i.addEventListener('focus', () => {
                const numero = toMoney(i.value);
                i.value = numero > 0 ? String(numero) : '';
                i.select();
              });
              i.addEventListener('input', () => {
                // En digitacion solo mantenemos numeros para evitar concatenaciones con separadores previos.
                const limpio = clean(i.value);
                if (String(i.value || '') !== limpio) {
                  i.value = limpio;
                }
              });
              i.addEventListener('blur', () => {
                if (String(i.value || '').trim() === '') i.value = '0';
                i.value = format(i.value);
              });
            });
            document.querySelectorAll('.js-cap3-recalc, .js-cap3-recalc-final').forEach((el) => {
              el.addEventListener('change', () => {
                if (el.id === 'ipc_metodo') {
                  ipcMetodoOverrideManual = true;
                } else if (el.id === 'ipc_modo') {
                  const modoIpc = String(byId('ipc_modo')?.value || 'automatico');
                  if (modoIpc === 'automatico') {
                    ipcMetodoOverrideManual = false;
                  }
                }
                toggleMethods();
                recalc();
              });
              el.addEventListener('input', recalc);
            });
            document.addEventListener('change', (ev) => {
              const target = ev.target;
              if (!(target instanceof HTMLElement)) return;
              if (target.classList.contains('js-ipc-hist')) {
                const idx = Number(target.getAttribute('data-idx') || '-1');
                if (Number.isInteger(idx) && idx >= 0 && idx < ipcHistorial.length) {
                  ipcHistorial[idx].valor = clampPct(Number((target).value || 0));
                  recalc();
                }
                return;
              }
              if (target.classList.contains('js-ipc-proy')) {
                const modo = String(byId('ipc_modo')?.value || 'automatico');
                if (modo !== 'manual') return;
                const idx = Number(target.getAttribute('data-idx') || '-1');
                if (Number.isInteger(idx) && idx >= 0 && idx < ipcProyeccion.length) {
                  ipcProyeccion[idx].valor = clampPct(Number((target).value || 0));
                  recalc();
                }
                return;
              }
              if (target.classList.contains('js-ipc-desc')) {
                const idx = Number(target.getAttribute('data-idx') || '-1');
                if (Number.isInteger(idx) && idx >= 0) {
                  descuentosIngresos = normalizarSerieFlujo(descuentosIngresos, -95, 100);
                  if (idx < descuentosIngresos.length) {
                    descuentosIngresos[idx].valor = clampAjuste(Number((target).value || 0));
                    recalc();
                  }
                }
                return;
              }
              if (target.classList.contains('js-egreso-manual')) {
                const idx = Number(target.getAttribute('data-idx') || '-1');
                if (Number.isInteger(idx) && idx >= 0 && idx < egresosProyeccion.length) {
                  egresosProyeccion[idx].valor = clampPct(Number((target).value || 0));
                  recalc();
                }
              }
            });
            byId('ipc_recalcular_metodos')?.addEventListener('click', ejecutarRecalculoIpc);
            byId('ipc_sync_ahora')?.addEventListener('click', () => {
              try {
                const url = new URL(window.location.href);
                url.searchParams.set('ipc_sync_forzar', '1');
                window.location.href = url.toString();
              } catch (error) {
                marcarEstadoRecalculo(false, 'no se pudo construir URL de sincronizacion');
              }
            });
            byId('cap3_calcular_costos_api')?.addEventListener('click', (ev) => {
              ev.preventDefault();
              calcularCostosAdquisicionApi();
            });
            byId('inversion_modo_costos')?.addEventListener('change', () => {
              recalc();
            });
            document.addEventListener('click', (ev) => {
              const target = ev.target;
              if (!(target instanceof HTMLElement)) return;
              if (target.id === 'ipc_recalcular_metodos') {
                ev.preventDefault();
                ejecutarRecalculoIpc();
              }
            });
            byId('escenario_egresos')?.addEventListener('change', () => {
              const input = byId('crecimiento_egresos_escenario_pct');
              const selected = byId('escenario_egresos')?.selectedOptions?.[0];
              const escenario = byId('escenario_egresos')?.value || 'base';
              if (input && selected && escenario !== 'manual') {
                const rate = Number(String(selected.dataset?.rate || '0').replace(',', '.'));
                if (!Number.isNaN(rate)) {
                  input.value = rate.toFixed(4);
                }
              }
              recalc();
            });
            byId('cap3_aplicar_sugeridos')?.addEventListener('click', applySug);
            byId('cap3_aplicar_sugeridos_detalle')?.addEventListener('click', applySugDetalle);
            byId('gastos_plantilla_codigo')?.addEventListener('change', () => {
              actualizarInfoPlantilla();
              if (byId('cap3_estado_plantilla')) {
                byId('cap3_estado_plantilla').textContent = '';
              }
            });
            byId('cap3_aplicar_plantilla')?.addEventListener('click', () => {
              const codigo = byId('gastos_plantilla_codigo')?.value || '';
              aplicarPlantilla(codigo, true);
            });
            byId('form-cap3-patrimonial')?.addEventListener('submit', (ev) => {
              const form = ev.currentTarget instanceof HTMLFormElement ? ev.currentTarget : byId('form-cap3-patrimonial');
              const inputNext = form ? form.querySelector('input[name=\"siguiente_seccion\"]') : null;
              if (inputNext instanceof HTMLInputElement) {
                inputNext.value = 'cap4';
              }
              moneyInputs().forEach((i) => {
                i.value = String(toMoney(i.value));
              });
              if (byId('ipc_historial_json')) byId('ipc_historial_json').value = serializar(normalizarSerie(ipcHistorial));
              if (byId('ipc_proyeccion_json')) byId('ipc_proyeccion_json').value = serializar((Array.isArray(ipcProyeccion) ? ipcProyeccion : []).map((it) => ({
                anio: Math.round(Number(it?.anio || 0)),
                valor: clampPct(Number(it?.valor || 0))
              })));
              if (byId('descuentos_ingresos_json')) byId('descuentos_ingresos_json').value = serializar((Array.isArray(descuentosIngresos) ? descuentosIngresos : []).map((it) => ({
                anio: Math.round(Number(it?.anio || 0)),
                valor: clampAjuste(Number(it?.valor || 0))
              })));
              if (byId('egresos_proyeccion_json')) byId('egresos_proyeccion_json').value = serializar((Array.isArray(egresosProyeccion) ? egresosProyeccion : []).map((it) => ({
                anio: Math.round(Number(it?.anio || 0)),
                valor: clampPct(Number(it?.valor || 0))
              })));
            });
            const metodoInicial = String(byId('ipc_metodo')?.value || '');
            const ganadorInicial = metodoGanadorIpc(ipcHistorial);
            if (metodoInicial !== '' && metodoInicial !== ganadorInicial) {
              ipcMetodoOverrideManual = true;
            }
            toggleMethods();
            actualizarInfoPlantilla();
            const detalleTieneDatos = String(byId('cap3_detalle_tiene_datos')?.value || '0') === '1';
            const plantillaInicial = String(byId('gastos_plantilla_codigo')?.value || '').trim();
            if (!detalleTieneDatos && plantillaInicial !== '') {
              aplicarPlantilla(plantillaInicial, true);
            } else {
              recalc();
            }
          };

          if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
          } else {
            init();
          }
        })();
      </script>
  </div>
  </section>
<?php endif; ?>

<?php if ($seccionActiva === 'cap4'): ?>
  <section class="card border-0 shadow-sm mb-4">
    <?php $capituloCard('cap4', '4. Motor de decision'); ?>
    <?php
    $criteriosRiesgoCap4 = [
      'conservador' => ['etiqueta' => 'Conservador', 'ayuda' => 'Endurece umbrales efectivos y exige mayor calidad de flujo y ocupacion.'],
      'moderado' => ['etiqueta' => 'Moderado', 'ayuda' => 'Usa balance entre retorno y riesgo para decision de inversion.'],
      'agresivo' => ['etiqueta' => 'Agresivo', 'ayuda' => 'Tolera mayor volatilidad y flexibiliza umbrales efectivos de retorno.'],
    ];
    $nivelesExigenciaCap4 = [
      'estricto' => ['etiqueta' => 'Estricto', 'ayuda' => 'Eleva exigencia de retorno y reduce ventana de recuperacion.'],
      'medio' => ['etiqueta' => 'Medio', 'ayuda' => 'Nivel recomendado por defecto: equilibrio entre retorno y riesgo.'],
      'flexible' => ['etiqueta' => 'Flexible', 'ayuda' => 'Permite mas elasticidad en retorno y recuperacion del capital.'],
    ];
    $criterioRiesgoCap4 = strtolower(trim((string)$valor('criterio_riesgo', (string)$valor('perfil_riesgo_objetivo', 'moderado'))));
    if (!array_key_exists($criterioRiesgoCap4, $criteriosRiesgoCap4)) {
      $criterioRiesgoCap4 = 'moderado';
    }
    $nivelExigenciaCap4 = strtolower(trim((string)$valor('nivel_exigencia', 'medio')));
    if (!array_key_exists($nivelExigenciaCap4, $nivelesExigenciaCap4)) {
      $nivelExigenciaCap4 = 'medio';
    }
    $tasaDescuentoCap4 = max(0.01, (float)$valor('tasa_descuento', $config['tasa_descuento_base'] ?? 12));
    $tasaObjetivoCap4 = max(0.01, (float)$valor('tasa_objetivo', $config['tasa_objetivo'] ?? 18));
    $umbralVpnCap4 = (float)$valor('umbral_vpn_min', '0');
    $umbralTirCap4 = (float)$valor('umbral_tir_min', '0');
    $umbralRoiCap4 = (float)$valor('umbral_roi_min', '0');
    $umbralPaybackCap4 = max(0.0, (float)$valor('umbral_payback_max', '0'));
    $objetivoMotorCap4 = strtolower(trim((string)$valor('objetivo_inversion', 'renta')));
    $perfilMotorCap4 = strtolower(trim((string)$valor('perfil_riesgo_objetivo', 'moderado')));
    $prioridadMotorCap4 = strtolower(trim((string)$valor('prioridad_decision', 'rentabilidad')));
    if (!in_array($objetivoMotorCap4, ['renta', 'valorizacion', 'mixto', 'preservacion'], true)) {
      $objetivoMotorCap4 = 'renta';
    }
    if (!in_array($perfilMotorCap4, ['conservador', 'moderado', 'agresivo'], true)) {
      $perfilMotorCap4 = 'moderado';
    }
    if (!in_array($prioridadMotorCap4, ['rentabilidad', 'liquidez', 'equilibrio', 'seguridad'], true)) {
      $prioridadMotorCap4 = 'rentabilidad';
    }
    $valorComercialCap4 = max(0.0, (float)$valor('valor_comercial', '0'));
    $perfilPoliticaCap4 = [
      'conservador' => ['tir_delta' => 1.8, 'roi_delta' => 1.0, 'vpn_mult' => 0.015, 'payback_base' => 8.0],
      'moderado' => ['tir_delta' => 0.0, 'roi_delta' => 0.0, 'vpn_mult' => 0.0, 'payback_base' => 10.0],
      'agresivo' => ['tir_delta' => -1.2, 'roi_delta' => -0.6, 'vpn_mult' => -0.003, 'payback_base' => 13.0],
    ];
    $objetivoPoliticaCap4 = [
      'renta' => ['tir_delta' => 0.2, 'roi_delta' => 0.1, 'vpn_mult' => 0.0],
      'valorizacion' => ['tir_delta' => -0.2, 'roi_delta' => -0.3, 'vpn_mult' => 0.0],
      'mixto' => ['tir_delta' => 0.0, 'roi_delta' => 0.0, 'vpn_mult' => 0.0],
      'preservacion' => ['tir_delta' => 0.9, 'roi_delta' => 0.7, 'vpn_mult' => 0.012],
    ];
    $prioridadPoliticaCap4 = [
      'rentabilidad' => ['tir_delta' => 0.8, 'roi_delta' => 0.8, 'payback_delta' => 0.0, 'vpn_mult' => 0.0],
      'liquidez' => ['tir_delta' => -0.4, 'roi_delta' => -0.2, 'payback_delta' => -2.0, 'vpn_mult' => 0.0],
      'equilibrio' => ['tir_delta' => 0.1, 'roi_delta' => 0.1, 'payback_delta' => -0.5, 'vpn_mult' => 0.004],
      'seguridad' => ['tir_delta' => 0.5, 'roi_delta' => 0.3, 'payback_delta' => -1.2, 'vpn_mult' => 0.01],
    ];
    $perfilSelCap4 = $perfilPoliticaCap4[$perfilMotorCap4];
    $objetivoSelCap4 = $objetivoPoliticaCap4[$objetivoMotorCap4];
    $prioridadSelCap4 = $prioridadPoliticaCap4[$prioridadMotorCap4];
    $tirPoliticaCap4 = max(0.0, $tasaObjetivoCap4 + (float)$perfilSelCap4['tir_delta'] + (float)$objetivoSelCap4['tir_delta'] + (float)$prioridadSelCap4['tir_delta']);
    $roiPoliticaCap4 = max(0.0, (float)$perfilSelCap4['roi_delta'] + (float)$objetivoSelCap4['roi_delta'] + (float)$prioridadSelCap4['roi_delta']);
    $vpnMultCap4 = max(-0.005, (float)$perfilSelCap4['vpn_mult'] + (float)$objetivoSelCap4['vpn_mult'] + (float)$prioridadSelCap4['vpn_mult']);
    $vpnPoliticaCap4 = $valorComercialCap4 * $vpnMultCap4;
    $paybackPoliticaCap4 = max(2.0, (float)$perfilSelCap4['payback_base'] + (float)$prioridadSelCap4['payback_delta']);
    $tirEfectivaCap4 = $umbralTirCap4 > 0 ? max($tasaObjetivoCap4, $umbralTirCap4) : max($tasaObjetivoCap4, $tirPoliticaCap4);
    $roiEfectivaCap4 = $umbralRoiCap4 > 0 ? max(0.0, $umbralRoiCap4) : $roiPoliticaCap4;
    $vpnEfectivaCap4 = abs($umbralVpnCap4) > 0.0000001 ? $umbralVpnCap4 : $vpnPoliticaCap4;
    $paybackEfectivaCap4 = $umbralPaybackCap4 > 0 ? max(2.0, $umbralPaybackCap4) : $paybackPoliticaCap4;
    $tirFuenteCap4 = $umbralTirCap4 > 0 ? 'Manual cap4' : 'Politica estrategica';
    $roiFuenteCap4 = $umbralRoiCap4 > 0 ? 'Manual cap4' : 'Politica estrategica';
    $vpnFuenteCap4 = abs($umbralVpnCap4) > 0.0000001 ? 'Manual cap4' : 'Politica estrategica';
    $paybackFuenteCap4 = $umbralPaybackCap4 > 0 ? 'Manual cap4' : 'Politica estrategica';
    $tirBaseCap4 = $tirEfectivaCap4;
    $ayudaCriterioCap4 = $criteriosRiesgoCap4[$criterioRiesgoCap4]['ayuda'] ?? 'Sin ayuda configurada.';
    $ayudaNivelCap4 = $nivelesExigenciaCap4[$nivelExigenciaCap4]['ayuda'] ?? 'Sin ayuda configurada.';
    $impactosObjetivoCap4 = [
      'renta' => 'Impacto: exige mayor flujo anual y ocupacion sostenida.',
      'valorizacion' => 'Impacto: da mayor peso al valor de salida al final del horizonte.',
      'mixto' => 'Impacto: balancea caja y valorizacion con exigencia intermedia.',
      'preservacion' => 'Impacto: refuerza proteccion de capital y control de riesgo.',
    ];
    $impactosPerfilCap4 = [
      'conservador' => 'Impacto: endurece umbrales de retorno y acorta payback permitido.',
      'moderado' => 'Impacto: mantiene equilibrio entre retorno y riesgo.',
      'agresivo' => 'Impacto: flexibiliza umbrales y tolera mayor volatilidad.',
    ];
    $impactosPrioridadCap4 = [
      'rentabilidad' => 'Impacto: pondera mas TIR, ROI y VPN.',
      'liquidez' => 'Impacto: prioriza recuperacion rapida del capital.',
      'equilibrio' => 'Impacto: exige balance entre retorno y liquidez.',
      'seguridad' => 'Impacto: fortalece control de riesgo operativo y juridico.',
    ];
    $ayudaObjetivoCap4 = $ayudaCatalogoSeleccionada($objetivosInversion, $objetivoMotorCap4);
    $ayudaPerfilCap4 = $ayudaCatalogoSeleccionada($perfilesRiesgo, $perfilMotorCap4);
    $ayudaPrioridadCap4 = $ayudaCatalogoSeleccionada($prioridadesDecision, $prioridadMotorCap4);
    $impactoObjetivoCap4 = (string)($impactosObjetivoCap4[$objetivoMotorCap4] ?? 'Impacto no definido para esta opcion.');
    $impactoPerfilCap4 = (string)($impactosPerfilCap4[$perfilMotorCap4] ?? 'Impacto no definido para esta opcion.');
    $impactoPrioridadCap4 = (string)($impactosPrioridadCap4[$prioridadMotorCap4] ?? 'Impacto no definido para esta opcion.');
    ?>
    <div class="alert alert-light border small mb-3">
      <strong>Logica del capitulo 4:</strong> aqui defines reglas de decision y sensibilidad de escenario. El motor compara resultados de la seccion de evaluacion (VPN, TIR, ROI, flujo y payback) contra estos umbrales para recomendar
      <strong>Invertir</strong>, <strong>Financiar</strong>, <strong>Vender</strong>, <strong>Desarrollar</strong> o <strong>Descartar</strong>.
      <br>
      <strong>Jerarquia profesional:</strong> este capitulo fija politica base y umbral final. Cuando un umbral manual esta diligenciado, ese valor manda.
    </div>
    <div class="accordion mb-3" id="cap4_academia_accordion">
      <div class="accordion-item border">
        <h2 class="accordion-header" id="cap4_academia_head">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cap4_academia_body" aria-expanded="false" aria-controls="cap4_academia_body">
            Academia del motor de decision (leer antes de parametrizar)
          </button>
        </h2>
        <div id="cap4_academia_body" class="accordion-collapse collapse" aria-labelledby="cap4_academia_head" data-bs-parent="#cap4_academia_accordion">
          <div class="accordion-body small">
            <p class="mb-2"><strong>1) Tasa descuento (%):</strong> solo se usa para calcular <strong>VPN</strong>. Si sube la tasa descuento, normalmente baja el VPN.</p>
            <p class="mb-2"><strong>2) Tasa objetivo (%):</strong> retorno minimo comercial esperado por la inversion (meta de negocio).</p>
            <p class="mb-2"><strong>3) Cruce TIR:</strong> la exigencia real del motor es <code>TIR minima base = max(Tasa objetivo, Umbral TIR min)</code>.</p>
            <p class="mb-2"><strong>Ejemplo clave:</strong> si Tasa objetivo = 18% y Umbral TIR min = 16%, la TIR exigida sigue en 18%. Si Umbral TIR min = 20%, la exigencia sube a 20%.</p>
            <p class="mb-2"><strong>4) Umbral VPN min (COP):</strong> es un corte de aprobacion, no la VPN calculada. Si lo dejas en 0, acepta proyectos con VPN >= 0. Si lo subes (ej. 50.000.000), exige creacion minima de valor.</p>
            <p class="mb-2"><strong>5) Umbral ROI min (%):</strong> piso adicional de rentabilidad acumulada sobre la inversion.</p>
            <p class="mb-2"><strong>6) Umbral Payback max (anos):</strong> tiempo maximo permitido para recuperar capital. Si pones 0, el motor usa politica interna segun perfil/prioridad.</p>
            <p class="mb-2"><strong>7) Nivel de exigencia y criterio de riesgo:</strong> son atajos para sugerir umbrales visibles en este formulario.</p>
            <p class="mb-0"><code>Estricto/medio/flexible</code> y <code>conservador/moderado/agresivo</code> no agregan castigos ocultos en el calculo final; solo ajustan los valores que ves en capitulo 4.</p>
          </div>
        </div>
      </div>
    </div>
    <form id="form-cap4-patrimonial" method="POST" action="<?= e(ruta_url('patrimonial-guardar-borrador')) ?>" class="row g-3">
      <?= input_csrf() ?>
      <input type="hidden" name="seccion_patrimonial" value="cap4">
      <input type="hidden" name="siguiente_seccion" value="operacion">
      <div class="col-md-4">
        <label class="form-label d-flex align-items-center gap-2">
          <span>Objetivo inversion</span>
          <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="Define la meta estrategica de la evaluacion patrimonial."></i>
        </label>
        <select class="form-select js-cap4-sync js-cap4-ayuda-select" id="cap4_objetivo_inversion" name="objetivo_inversion" data-ayuda-target="#cap4_ayuda_objetivo" data-impacto-target="#cap4_impacto_objetivo">
          <?php foreach ($objetivosInversion as $op): ?>
            <?php $codigo = (string)($op['codigo'] ?? ''); ?>
            <?php if ($codigo === '') {
              continue;
            } ?>
            <option value="<?= e($codigo) ?>" data-ayuda="<?= e((string)($op['ayuda'] ?? '')) ?>" data-impacto="<?= e((string)($impactosObjetivoCap4[$codigo] ?? 'Impacto no definido para esta opcion.')) ?>" <?= $objetivoMotorCap4 === $codigo ? 'selected' : '' ?>>
              <?= e((string)($op['etiqueta'] ?? $codigo)) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <small class="text-secondary d-block mt-1" id="cap4_ayuda_objetivo"><?= e($ayudaObjetivoCap4) ?></small>
        <small class="d-block mt-1 fw-semibold text-dark" id="cap4_impacto_objetivo"><?= e($impactoObjetivoCap4) ?></small>
      </div>
      <div class="col-md-4">
        <label class="form-label d-flex align-items-center gap-2">
          <span>Perfil riesgo objetivo</span>
          <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="Define tolerancia de riesgo esperada para la recomendacion."></i>
        </label>
        <select class="form-select js-cap4-sync js-cap4-ayuda-select" id="cap4_perfil_riesgo_objetivo" name="perfil_riesgo_objetivo" data-ayuda-target="#cap4_ayuda_perfil" data-impacto-target="#cap4_impacto_perfil">
          <?php foreach ($perfilesRiesgo as $op): ?>
            <?php $codigo = (string)($op['codigo'] ?? ''); ?>
            <?php if ($codigo === '') {
              continue;
            } ?>
            <option value="<?= e($codigo) ?>" data-ayuda="<?= e((string)($op['ayuda'] ?? '')) ?>" data-impacto="<?= e((string)($impactosPerfilCap4[$codigo] ?? 'Impacto no definido para esta opcion.')) ?>" <?= $perfilMotorCap4 === $codigo ? 'selected' : '' ?>>
              <?= e((string)($op['etiqueta'] ?? $codigo)) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <small class="text-secondary d-block mt-1" id="cap4_ayuda_perfil"><?= e($ayudaPerfilCap4) ?></small>
        <small class="d-block mt-1 fw-semibold text-dark" id="cap4_impacto_perfil"><?= e($impactoPerfilCap4) ?></small>
      </div>
      <div class="col-md-4">
        <label class="form-label d-flex align-items-center gap-2">
          <span>Prioridad decision</span>
          <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="Establece el criterio principal para el motor (retorno, liquidez, equilibrio o seguridad)."></i>
        </label>
        <select class="form-select js-cap4-sync js-cap4-ayuda-select" id="cap4_prioridad_decision" name="prioridad_decision" data-ayuda-target="#cap4_ayuda_prioridad" data-impacto-target="#cap4_impacto_prioridad">
          <?php foreach ($prioridadesDecision as $op): ?>
            <?php $codigo = (string)($op['codigo'] ?? ''); ?>
            <?php if ($codigo === '') {
              continue;
            } ?>
            <option value="<?= e($codigo) ?>" data-ayuda="<?= e((string)($op['ayuda'] ?? '')) ?>" data-impacto="<?= e((string)($impactosPrioridadCap4[$codigo] ?? 'Impacto no definido para esta opcion.')) ?>" <?= $prioridadMotorCap4 === $codigo ? 'selected' : '' ?>>
              <?= e((string)($op['etiqueta'] ?? $codigo)) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <small class="text-secondary d-block mt-1" id="cap4_ayuda_prioridad"><?= e($ayudaPrioridadCap4) ?></small>
        <small class="d-block mt-1 fw-semibold text-dark" id="cap4_impacto_prioridad"><?= e($impactoPrioridadCap4) ?></small>
      </div>
      <div class="col-md-6">
        <label class="form-label d-flex align-items-center gap-2">
          <span>Criterio riesgo (motor)</span>
          <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="Control de riesgo operativo del motor de decision."></i>
        </label>
        <select class="form-select js-cap4-sync js-cap4-ayuda-select" id="cap4_criterio_riesgo" name="criterio_riesgo" data-ayuda-target="#cap4_ayuda_criterio" data-impacto-target="#cap4_impacto_criterio">
          <?php foreach ($criteriosRiesgoCap4 as $codigo => $def): ?>
            <option value="<?= e($codigo) ?>" data-ayuda="<?= e((string)$def['ayuda']) ?>" data-impacto="<?= e('Impacto: ' . (string)$def['ayuda']) ?>" <?= $criterioRiesgoCap4 === $codigo ? 'selected' : '' ?>>
              <?= e((string)$def['etiqueta']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <small class="text-secondary d-block mt-1" id="cap4_ayuda_criterio"><?= e($ayudaCriterioCap4) ?></small>
        <small class="d-block mt-1 fw-semibold text-dark" id="cap4_impacto_criterio">Impacto: <?= e($ayudaCriterioCap4) ?></small>
      </div>
      <div class="col-md-6">
        <label class="form-label d-flex align-items-center gap-2">
          <span>Nivel exigencia (motor)</span>
          <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="Define severidad sugerida para umbrales de TIR/ROI/Payback."></i>
        </label>
        <select class="form-select js-cap4-sync js-cap4-ayuda-select" id="cap4_nivel_exigencia" name="nivel_exigencia" data-ayuda-target="#cap4_ayuda_nivel" data-impacto-target="#cap4_impacto_nivel">
          <?php foreach ($nivelesExigenciaCap4 as $codigo => $def): ?>
            <option value="<?= e($codigo) ?>" data-ayuda="<?= e((string)$def['ayuda']) ?>" data-impacto="<?= e('Impacto: ' . (string)$def['ayuda']) ?>" <?= $nivelExigenciaCap4 === $codigo ? 'selected' : '' ?>>
              <?= e((string)$def['etiqueta']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <small class="text-secondary d-block mt-1" id="cap4_ayuda_nivel"><?= e($ayudaNivelCap4) ?></small>
        <small class="d-block mt-1 fw-semibold text-dark" id="cap4_impacto_nivel">Impacto: <?= e($ayudaNivelCap4) ?></small>
      </div>
      <div class="col-md-3">
        <label class="form-label d-flex align-items-center gap-2">
          <span>Tasa descuento (%)</span>
          <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="Costo de oportunidad / tasa para descontar los flujos futuros y calcular VPN."></i>
        </label>
        <input type="number" min="0.01" step="0.0001" class="form-control js-cap4-sync" id="cap4_tasa_descuento" name="tasa_descuento" value="<?= e(number_format($tasaDescuentoCap4, 4, '.', '')) ?>" required>
      </div>
      <div class="col-md-3">
        <label class="form-label d-flex align-items-center gap-2">
          <span>Tasa objetivo (%)</span>
          <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="Retorno minimo objetivo para considerar el activo atractivo en rentabilidad."></i>
        </label>
        <input type="number" min="0.01" step="0.0001" class="form-control js-cap4-sync" id="cap4_tasa_objetivo" name="tasa_objetivo" value="<?= e(number_format($tasaObjetivoCap4, 4, '.', '')) ?>" required>
      </div>
      <div class="col-12">
        <div class="alert alert-light border small mb-0">
          <strong>Cruce de tasas (clave):</strong>
          <br>
          <span id="cap4_prev_cruce_tir">TIR minima base = max(Tasa objetivo, Umbral TIR min).</span>
          <br>
          <span id="cap4_prev_cruce_vpn">Tasa descuento afecta el VPN: a mayor tasa descuento, menor VPN esperado.</span>
        </div>
      </div>
      <div class="col-md-3">
        <label class="form-label d-flex align-items-center gap-2">
          <span>Umbral VPN min (COP)</span>
          <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="Valor presente neto minimo aceptable. Si VPN real queda por debajo, el motor restringe inversion."></i>
        </label>
        <input type="number" step="1000" class="form-control js-cap4-sync" id="cap4_umbral_vpn_min" name="umbral_vpn_min" value="<?= e(number_format($umbralVpnCap4, 0, '.', '')) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label d-flex align-items-center gap-2">
          <span>Umbral TIR min (%)</span>
          <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="TIR minima adicional por politica del analista. El motor usa el mayor entre Tasa objetivo y este umbral."></i>
        </label>
        <input type="number" step="0.0001" class="form-control js-cap4-sync" id="cap4_umbral_tir_min" name="umbral_tir_min" value="<?= e(number_format($umbralTirCap4, 4, '.', '')) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label d-flex align-items-center gap-2">
          <span>Umbral ROI min (%)</span>
          <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="ROI minimo requerido para recomendacion positiva del motor."></i>
        </label>
        <input type="number" step="0.0001" class="form-control js-cap4-sync" id="cap4_umbral_roi_min" name="umbral_roi_min" value="<?= e(number_format($umbralRoiCap4, 4, '.', '')) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label d-flex align-items-center gap-2">
          <span>Umbral Payback max (anos)</span>
          <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="Limite maximo de recuperacion del capital. Si se deja en 0, el motor usa su politica base por perfil/prioridad."></i>
        </label>
        <input type="number" min="0" step="0.01" class="form-control js-cap4-sync" id="cap4_umbral_payback_max" name="umbral_payback_max" value="<?= e(number_format($umbralPaybackCap4, 2, '.', '')) ?>">
      </div>
      <div class="col-12">
        <div class="alert alert-primary border mb-0">
          <div class="fw-semibold mb-2">Previsualizacion de regla base (capitulo 4)</div>
          <div class="row g-2 small">
            <div class="col-md-3">TIR minima efectiva: <strong id="cap4_prev_tir_base"><?= e(number_format($tirEfectivaCap4, 4, ',', '.')) ?>%</strong></div>
            <div class="col-md-3">ROI minimo efectivo: <strong id="cap4_prev_roi_base"><?= e(number_format($roiEfectivaCap4, 4, ',', '.')) ?>%</strong></div>
            <div class="col-md-3">VPN minimo efectivo: <strong id="cap4_prev_vpn_base"><?= e(formato_moneda($vpnEfectivaCap4)) ?></strong></div>
            <div class="col-md-3">Payback maximo efectivo: <strong id="cap4_prev_payback_base"><?= e(number_format($paybackEfectivaCap4, 2, ',', '.') . ' anos') ?></strong></div>
            <div class="col-md-12">Control activo: <strong id="cap4_prev_criterio_impacto">Criterio <?= e($criterioRiesgoCap4) ?> y nivel <?= e($nivelExigenciaCap4) ?> definidos en este capitulo.</strong></div>
          </div>
          <small class="d-block mt-2">
            Esta vista resume la exigencia efectiva del capitulo 4. Si un umbral queda en cero, el motor toma politica base de este mismo capitulo para esa variable.
          </small>
        </div>
      </div>
      <div class="col-12">
        <div id="cap4_fuente_umbral" class="table-responsive border rounded p-2"
          data-valor-comercial="<?= e(number_format($valorComercialCap4, 6, '.', '')) ?>"
          data-tir-politica="<?= e(number_format($tirPoliticaCap4, 6, '.', '')) ?>"
          data-roi-politica="<?= e(number_format($roiPoliticaCap4, 6, '.', '')) ?>"
          data-vpn-politica="<?= e(number_format($vpnPoliticaCap4, 6, '.', '')) ?>"
          data-payback-politica="<?= e(number_format($paybackPoliticaCap4, 6, '.', '')) ?>">
          <table class="table table-sm align-middle mb-0">
            <thead>
              <tr>
                <th>Variable</th>
                <th>Base estrategica</th>
                <th>Umbral manual cap4</th>
                <th>Efectivo final</th>
                <th>Fuente activa</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>VPN minimo (COP)</td>
                <td id="cap4_src_vpn_pol"><?= e(formato_moneda($vpnPoliticaCap4)) ?></td>
                <td id="cap4_src_vpn_man"><?= e(formato_moneda($umbralVpnCap4)) ?></td>
                <td id="cap4_src_vpn_eff"><?= e(formato_moneda($vpnEfectivaCap4)) ?></td>
                <td id="cap4_src_vpn_fuente"><span class="badge bg-<?= $vpnFuenteCap4 === 'Manual cap4' ? 'warning text-dark' : 'info text-dark' ?>"><?= e($vpnFuenteCap4) ?></span></td>
              </tr>
              <tr>
                <td>TIR minima (%)</td>
                <td id="cap4_src_tir_pol"><?= e(number_format($tirPoliticaCap4, 4, ',', '.')) ?>%</td>
                <td id="cap4_src_tir_man"><?= e(number_format($umbralTirCap4, 4, ',', '.')) ?>%</td>
                <td id="cap4_src_tir_eff"><?= e(number_format($tirEfectivaCap4, 4, ',', '.')) ?>%</td>
                <td id="cap4_src_tir_fuente"><span class="badge bg-<?= $tirFuenteCap4 === 'Manual cap4' ? 'warning text-dark' : 'info text-dark' ?>"><?= e($tirFuenteCap4) ?></span></td>
              </tr>
              <tr>
                <td>ROI minimo (%)</td>
                <td id="cap4_src_roi_pol"><?= e(number_format($roiPoliticaCap4, 4, ',', '.')) ?>%</td>
                <td id="cap4_src_roi_man"><?= e(number_format($umbralRoiCap4, 4, ',', '.')) ?>%</td>
                <td id="cap4_src_roi_eff"><?= e(number_format($roiEfectivaCap4, 4, ',', '.')) ?>%</td>
                <td id="cap4_src_roi_fuente"><span class="badge bg-<?= $roiFuenteCap4 === 'Manual cap4' ? 'warning text-dark' : 'info text-dark' ?>"><?= e($roiFuenteCap4) ?></span></td>
              </tr>
              <tr>
                <td>Payback max (anos)</td>
                <td id="cap4_src_pay_pol"><?= e(number_format($paybackPoliticaCap4, 2, ',', '.')) ?></td>
                <td id="cap4_src_pay_man"><?= e(number_format($umbralPaybackCap4, 2, ',', '.')) ?></td>
                <td id="cap4_src_pay_eff"><?= e(number_format($paybackEfectivaCap4, 2, ',', '.')) ?></td>
                <td id="cap4_src_pay_fuente"><span class="badge bg-<?= $paybackFuenteCap4 === 'Manual cap4' ? 'warning text-dark' : 'info text-dark' ?>"><?= e($paybackFuenteCap4) ?></span></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
      <div class="col-12">
        <div class="accordion" id="cap4_sensibilidad_academia">
          <div class="accordion-item border">
            <h2 class="accordion-header" id="cap4_sens_head">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cap4_sens_body" aria-expanded="false" aria-controls="cap4_sens_body">
                Academia de sensibilidad y escenarios (capitulo 4)
              </button>
            </h2>
            <div id="cap4_sens_body" class="accordion-collapse collapse" aria-labelledby="cap4_sens_head" data-bs-parent="#cap4_sensibilidad_academia">
              <div class="accordion-body small">
                <p class="mb-2"><strong>Para que sirve:</strong> estresa el resultado financiero antes de decidir. Permite ver que pasa si cambian ingresos, egresos y valor de salida.</p>
                <p class="mb-2"><strong>Donde impacta:</strong> el escenario se aplica justo antes del calculo final (VPN, TIR, ROI y payback).</p>
                <p class="mb-2"><strong>Cruce con variables del modelo:</strong></p>
                <p class="mb-1"><code>Ingresos ajustados = Ingresos base x (1 +/- Sens. ingresos%)</code></p>
                <p class="mb-1"><code>Egresos ajustados = Egresos base x (1 + Sens. egresos%)</code> (en conservador)</p>
                <p class="mb-1"><code>Valor salida ajustado = Valor salida x (1 +/- Sens. salida%)</code></p>
                <p class="mb-2">La sensibilidad cruza con los datos ya definidos en capitulos 2 y 3 (canon, otros ingresos, egresos y valor de salida).</p>
                <p class="mb-2"><strong>Escenarios sugeridos:</strong> Base (0/0/0), Conservador (5/8/5), Agresivo (5/0/5).</p>
                <p class="mb-0"><strong>De donde construir escenarios:</strong> historico real del activo, vacancia observada, comportamiento de gastos y criterio comercial del analista.</p>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <label class="form-label d-flex align-items-center gap-2">
          <span>Escenario</span>
          <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="Base: no ajusta. Conservador: reduce ingresos/sube egresos. Agresivo: sube ingresos y valor de salida."></i>
        </label>
        <?php $escenarioCap4 = strtolower(trim((string)$valor('escenario', 'base'))); ?>
        <select id="cap4_escenario" class="form-select" name="escenario">
          <option value="base" <?= $escenarioCap4 === 'base' ? 'selected' : '' ?>>Base</option>
          <option value="conservador" <?= $escenarioCap4 === 'conservador' ? 'selected' : '' ?>>Conservador</option>
          <option value="agresivo" <?= $escenarioCap4 === 'agresivo' ? 'selected' : '' ?>>Agresivo</option>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label d-flex align-items-center gap-2">
          <span>Sens. ingresos (%)</span>
          <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="Porcentaje de ajuste para ingresos del escenario."></i>
        </label>
        <input id="cap4_sens_ing" type="number" min="0" step="0.01" class="form-control" name="sensibilidad_ingresos_pct" value="<?= e((string)$valor('sensibilidad_ingresos_pct', '0')) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label d-flex align-items-center gap-2">
          <span>Sens. egresos (%)</span>
          <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="Porcentaje de ajuste para egresos del escenario."></i>
        </label>
        <input id="cap4_sens_egr" type="number" min="0" step="0.01" class="form-control" name="sensibilidad_egresos_pct" value="<?= e((string)$valor('sensibilidad_egresos_pct', '0')) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label d-flex align-items-center gap-2">
          <span>Sens. salida (%)</span>
          <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="Porcentaje de ajuste sobre valor de salida para estresar VPN/TIR."></i>
        </label>
        <input id="cap4_sens_sal" type="number" min="0" step="0.01" class="form-control" name="sensibilidad_salida_pct" value="<?= e((string)$valor('sensibilidad_salida_pct', '0')) ?>">
      </div>
      <div class="col-md-8">
        <label class="form-label d-flex align-items-center gap-2">
          <span>Nota de escenario</span>
          <i class="bi bi-question-circle text-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="Justifica la decision del escenario para comite o gerencia."></i>
        </label>
        <textarea class="form-control" name="nota_config_avanzada" rows="2"><?= e((string)$valor('nota_config_avanzada', '')) ?></textarea>
      </div>
      <div class="col-md-4 d-flex align-items-end">
        <button type="button" id="cap4_btn_sugerencia_escenario" class="btn btn-outline-primary w-100">Aplicar sugerencia del escenario</button>
      </div>
      <div class="col-12">
        <div class="alert alert-info border small mb-0">
          <strong>Impacto estimado del escenario:</strong>
          <div class="row g-2 mt-1">
            <div class="col-md-3">Ingresos: <strong id="cap4_sens_prev_ing">Sin ajuste</strong></div>
            <div class="col-md-3">Egresos: <strong id="cap4_sens_prev_egr">Sin ajuste</strong></div>
            <div class="col-md-3">Valor salida: <strong id="cap4_sens_prev_sal">Sin ajuste</strong></div>
            <div class="col-md-3">Formula aplicada: <strong id="cap4_sens_prev_formula">Base</strong></div>
          </div>
        </div>
      </div>
      <div class="col-12 d-flex justify-content-end"><button class="btn btn-primary">Guardar y continuar</button></div>
    </form>
    <script>
      (function() {
        const byId = (id) => document.getElementById(id);
        const toNum = (id, d = 0) => {
          const n = Number(String(byId(id)?.value || d).replace(',', '.'));
          return Number.isFinite(n) ? n : d;
        };
        const asMoney = (v) => '$' + Number(v || 0).toLocaleString('es-CO', {
          maximumFractionDigits: 0
        });
        const asPct = (v, d = 4) => Number(v || 0).toFixed(d).replace('.', ',') + '%';
        const asBadgeFuente = (txt) => {
          const esManual = String(txt || '').toLowerCase().indexOf('manual') >= 0;
          const cls = esManual ? 'bg-warning text-dark' : 'bg-info text-dark';
          return '<span class="badge ' + cls + '">' + txt + '</span>';
        };
        const fuenteBox = byId('cap4_fuente_umbral');
        const valorComercialModelo = Number(fuenteBox?.dataset?.valorComercial || 0);
        const perfilPoliticaMotor = {
          conservador: {
            tirDelta: 1.8,
            roiDelta: 1.0,
            vpnMult: 0.015,
            paybackBase: 8.0
          },
          moderado: {
            tirDelta: 0.0,
            roiDelta: 0.0,
            vpnMult: 0.0,
            paybackBase: 10.0
          },
          agresivo: {
            tirDelta: -1.2,
            roiDelta: -0.6,
            vpnMult: -0.003,
            paybackBase: 13.0
          }
        };
        const objetivoPoliticaMotor = {
          renta: {
            tirDelta: 0.2,
            roiDelta: 0.1,
            vpnMult: 0.0
          },
          valorizacion: {
            tirDelta: -0.2,
            roiDelta: -0.3,
            vpnMult: 0.0
          },
          mixto: {
            tirDelta: 0.0,
            roiDelta: 0.0,
            vpnMult: 0.0
          },
          preservacion: {
            tirDelta: 0.9,
            roiDelta: 0.7,
            vpnMult: 0.012
          }
        };
        const prioridadPoliticaMotor = {
          rentabilidad: {
            tirDelta: 0.8,
            roiDelta: 0.8,
            paybackDelta: 0.0,
            vpnMult: 0.0
          },
          liquidez: {
            tirDelta: -0.4,
            roiDelta: -0.2,
            paybackDelta: -2.0,
            vpnMult: 0.0
          },
          equilibrio: {
            tirDelta: 0.1,
            roiDelta: 0.1,
            paybackDelta: -0.5,
            vpnMult: 0.004
          },
          seguridad: {
            tirDelta: 0.5,
            roiDelta: 0.3,
            paybackDelta: -1.2,
            vpnMult: 0.01
          }
        };
        const politicaActual = () => {
          const tasaObjetivo = Math.max(0, toNum('cap4_tasa_objetivo', 0));
          const perfil = String(byId('cap4_perfil_riesgo_objetivo')?.value || 'moderado');
          const objetivo = String(byId('cap4_objetivo_inversion')?.value || 'renta');
          const prioridad = String(byId('cap4_prioridad_decision')?.value || 'rentabilidad');
          const cfgPerfil = perfilPoliticaMotor[perfil] || perfilPoliticaMotor.moderado;
          const cfgObjetivo = objetivoPoliticaMotor[objetivo] || objetivoPoliticaMotor.renta;
          const cfgPrioridad = prioridadPoliticaMotor[prioridad] || prioridadPoliticaMotor.rentabilidad;
          const tir = Math.max(0, tasaObjetivo + Number(cfgPerfil.tirDelta || 0) + Number(cfgObjetivo.tirDelta || 0) + Number(cfgPrioridad.tirDelta || 0));
          const roi = Math.max(0, Number(cfgPerfil.roiDelta || 0) + Number(cfgObjetivo.roiDelta || 0) + Number(cfgPrioridad.roiDelta || 0));
          const vpnMult = Math.max(-0.005, Number(cfgPerfil.vpnMult || 0) + Number(cfgObjetivo.vpnMult || 0) + Number(cfgPrioridad.vpnMult || 0));
          const vpn = Number(valorComercialModelo || 0) * vpnMult;
          const payback = Math.max(2, Number(cfgPerfil.paybackBase || 2) + Number(cfgPrioridad.paybackDelta || 0));
          return {
            tir,
            roi,
            vpn,
            payback
          };
        };
        const presetNivel = {
          estricto: {
            tirDelta: 2.0,
            roiDelta: -4.0,
            payback: 7.0
          },
          medio: {
            tirDelta: 0.0,
            roiDelta: -8.0,
            payback: 10.0
          },
          flexible: {
            tirDelta: -2.0,
            roiDelta: -11.0,
            payback: 13.0
          }
        };
        const criterioAjusteUmbrales = {
          conservador: {
            tir: 0.5,
            roi: 0.5,
            payback: -1.0
          },
          moderado: {
            tir: 0.0,
            roi: 0.0,
            payback: 0.0
          },
          agresivo: {
            tir: -0.5,
            roi: -0.5,
            payback: 1.0
          }
        };
        const sugerenciasEscenario = {
          base: {
            ing: 0.0,
            egr: 0.0,
            sal: 0.0
          },
          conservador: {
            ing: 5.0,
            egr: 8.0,
            sal: 5.0
          },
          agresivo: {
            ing: 5.0,
            egr: 0.0,
            sal: 5.0
          }
        };
        const pctTxt = (v) => Number(v || 0).toFixed(2).replace('.', ',') + '%';
        const syncAyudaSelect = (select) => {
          if (!select) return;
          const opt = select.options[select.selectedIndex];
          const ayuda = opt ? String(opt.getAttribute('data-ayuda') || '').trim() : '';
          const impacto = opt ? String(opt.getAttribute('data-impacto') || '').trim() : '';
          const ayudaTarget = String(select.getAttribute('data-ayuda-target') || '').trim();
          const impactoTarget = String(select.getAttribute('data-impacto-target') || '').trim();
          if (ayudaTarget !== '') {
            const nodeAyuda = document.querySelector(ayudaTarget);
            if (nodeAyuda) nodeAyuda.textContent = ayuda !== '' ? ayuda : 'Sin descripcion academica configurada para esta opcion.';
          }
          if (impactoTarget !== '') {
            const nodeImpacto = document.querySelector(impactoTarget);
            if (nodeImpacto) nodeImpacto.textContent = impacto !== '' ? impacto : 'Impacto no definido para esta opcion.';
          }
        };
        const initAyudasCap4 = () => {
          const selectsAyuda = document.querySelectorAll('.js-cap4-ayuda-select');
          selectsAyuda.forEach((select) => {
            syncAyudaSelect(select);
            select.addEventListener('change', () => syncAyudaSelect(select));
          });
        };
        const renderSensibilidad = () => {
          const escenario = String(byId('cap4_escenario')?.value || 'base');
          const ing = Math.max(0, toNum('cap4_sens_ing', 0));
          const egr = Math.max(0, toNum('cap4_sens_egr', 0));
          const sal = Math.max(0, toNum('cap4_sens_sal', 0));
          const elIng = byId('cap4_sens_prev_ing');
          const elEgr = byId('cap4_sens_prev_egr');
          const elSal = byId('cap4_sens_prev_sal');
          const elFor = byId('cap4_sens_prev_formula');
          if (escenario === 'conservador') {
            if (elIng) elIng.textContent = '-' + pctTxt(ing);
            if (elEgr) elEgr.textContent = '+' + pctTxt(egr);
            if (elSal) elSal.textContent = '-' + pctTxt(sal);
            if (elFor) elFor.textContent = 'Conservador: Ing(-), Egr(+), Sal(-)';
          } else if (escenario === 'agresivo') {
            if (elIng) elIng.textContent = '+' + pctTxt(ing);
            if (elEgr) elEgr.textContent = '0,00% (sin ajuste)';
            if (elSal) elSal.textContent = '+' + pctTxt(sal);
            if (elFor) elFor.textContent = 'Agresivo: Ing(+), Egr(=), Sal(+)';
          } else {
            if (elIng) elIng.textContent = '0,00%';
            if (elEgr) elEgr.textContent = '0,00%';
            if (elSal) elSal.textContent = '0,00%';
            if (elFor) elFor.textContent = 'Base: sin ajustes';
          }
        };
        const aplicarSugerenciaEscenario = () => {
          const escenario = String(byId('cap4_escenario')?.value || 'base');
          const sug = sugerenciasEscenario[escenario] || sugerenciasEscenario.base;
          const iIng = byId('cap4_sens_ing');
          const iEgr = byId('cap4_sens_egr');
          const iSal = byId('cap4_sens_sal');
          if (iIng) iIng.value = Number(sug.ing || 0).toFixed(2);
          if (iEgr) iEgr.value = Number(sug.egr || 0).toFixed(2);
          if (iSal) iSal.value = Number(sug.sal || 0).toFixed(2);
          renderSensibilidad();
        };
        const sugeridosCap4 = () => {
          const nivelSel = byId('cap4_nivel_exigencia');
          const criterioSel = byId('cap4_criterio_riesgo');
          const nivel = nivelSel ? String(nivelSel.value || 'medio') : 'medio';
          const criterio = criterioSel ? String(criterioSel.value || 'moderado') : 'moderado';
          const cfgNivel = presetNivel[nivel] || presetNivel.medio;
          const cfgCriterio = criterioAjusteUmbrales[criterio] || criterioAjusteUmbrales.moderado;
          const tasaObjetivo = Math.max(0, toNum('cap4_tasa_objetivo', 0));
          const tir = Math.max(0, tasaObjetivo + Number(cfgNivel.tirDelta || 0) + Number(cfgCriterio.tir || 0));
          const roi = Math.max(0, tasaObjetivo + Number(cfgNivel.roiDelta || 0) + Number(cfgCriterio.roi || 0));
          const payback = Math.max(0, Number(cfgNivel.payback || 0) + Number(cfgCriterio.payback || 0));
          return {
            tir,
            roi,
            payback
          };
        };
        const aplicarNivel = (forzar = false) => {
          const nivelSel = byId('cap4_nivel_exigencia');
          if (!nivelSel) return;
          const {
            tir: tirSug,
            roi: roiSug,
            payback: paybackSug
          } = sugeridosCap4();
          const inTir = byId('cap4_umbral_tir_min');
          const inRoi = byId('cap4_umbral_roi_min');
          const inPay = byId('cap4_umbral_payback_max');
          if (inTir && (forzar || Math.abs(toNum('cap4_umbral_tir_min', 0)) <= 0.0000001)) inTir.value = tirSug.toFixed(4);
          if (inRoi && (forzar || Math.abs(toNum('cap4_umbral_roi_min', 0)) <= 0.0000001)) inRoi.value = roiSug.toFixed(4);
          if (inPay && (forzar || Math.abs(toNum('cap4_umbral_payback_max', 0)) <= 0.0000001)) inPay.value = paybackSug.toFixed(2);
        };
        const syncCap4 = () => {
          const politica = politicaActual();
          const tasaObjetivo = Math.max(0, toNum('cap4_tasa_objetivo', 0));
          const tasaDescuento = Math.max(0, toNum('cap4_tasa_descuento', 0));
          const umbralTir = Math.max(0, toNum('cap4_umbral_tir_min', 0));
          const umbralRoi = Math.max(0, toNum('cap4_umbral_roi_min', 0));
          const umbralVpn = toNum('cap4_umbral_vpn_min', 0);
          const umbralPayback = Math.max(0, toNum('cap4_umbral_payback_max', 0));
          const tirEfectiva = umbralTir > 0 ? Math.max(tasaObjetivo, umbralTir) : Math.max(tasaObjetivo, Number(politica.tir || 0));
          const roiEfectiva = umbralRoi > 0 ? umbralRoi : Math.max(0, Number(politica.roi || 0));
          const vpnEfectiva = Math.abs(umbralVpn) > 0.0000001 ? umbralVpn : Number(politica.vpn || 0);
          const paybackEfectivo = umbralPayback > 0 ? Math.max(2, umbralPayback) : Math.max(2, Number(politica.payback || 2));
          const fuenteTir = umbralTir > 0 ? 'Manual cap4' : 'Politica estrategica';
          const fuenteRoi = umbralRoi > 0 ? 'Manual cap4' : 'Politica estrategica';
          const fuenteVpn = Math.abs(umbralVpn) > 0.0000001 ? 'Manual cap4' : 'Politica estrategica';
          const fuentePay = umbralPayback > 0 ? 'Manual cap4' : 'Politica estrategica';
          const criterioSel = byId('cap4_criterio_riesgo');
          const nivelSel = byId('cap4_nivel_exigencia');
          const criterio = criterioSel ? String(criterioSel.value || 'moderado') : 'moderado';
          const nivel = nivelSel ? String(nivelSel.value || 'medio') : 'medio';

          const elTir = byId('cap4_prev_tir_base');
          const elRoi = byId('cap4_prev_roi_base');
          const elVpn = byId('cap4_prev_vpn_base');
          const elPayback = byId('cap4_prev_payback_base');
          const elImpacto = byId('cap4_prev_criterio_impacto');
          if (elTir) elTir.textContent = asPct(tirEfectiva, 4);
          if (elRoi) elRoi.textContent = asPct(roiEfectiva, 4);
          if (elVpn) elVpn.textContent = asMoney(vpnEfectiva);
          if (elPayback) elPayback.textContent = Number(paybackEfectivo).toFixed(2).replace('.', ',') + ' anos';
          if (elImpacto) {
            elImpacto.textContent = 'Criterio ' + criterio + ' y nivel ' + nivel + ' definidos en este capitulo.';
          }
          const cruceTir = byId('cap4_prev_cruce_tir');
          if (cruceTir) {
            if (umbralTir > 0) {
              cruceTir.textContent = 'TIR efectiva (manual): max(Tasa objetivo, Umbral TIR) = ' + asPct(tirEfectiva, 4) + '.';
            } else {
              cruceTir.textContent = 'TIR efectiva (politica estrategica): max(Tasa objetivo, TIR base estrategica) = ' + asPct(tirEfectiva, 4) + '.';
            }
          }
          const cruceVpn = byId('cap4_prev_cruce_vpn');
          if (cruceVpn) {
            cruceVpn.textContent = 'VPN usa Tasa descuento (' + asPct(tasaDescuento, 4) + ') para su calculo; el umbral de decision activo es ' + asMoney(vpnEfectiva) + ' [' + fuenteVpn + '].';
          }
          const sVpnPol = byId('cap4_src_vpn_pol');
          const sVpnMan = byId('cap4_src_vpn_man');
          const sVpnEff = byId('cap4_src_vpn_eff');
          const sVpnFte = byId('cap4_src_vpn_fuente');
          const sTirPol = byId('cap4_src_tir_pol');
          const sTirMan = byId('cap4_src_tir_man');
          const sTirEff = byId('cap4_src_tir_eff');
          const sTirFte = byId('cap4_src_tir_fuente');
          const sRoiPol = byId('cap4_src_roi_pol');
          const sRoiMan = byId('cap4_src_roi_man');
          const sRoiEff = byId('cap4_src_roi_eff');
          const sRoiFte = byId('cap4_src_roi_fuente');
          const sPayPol = byId('cap4_src_pay_pol');
          const sPayMan = byId('cap4_src_pay_man');
          const sPayEff = byId('cap4_src_pay_eff');
          const sPayFte = byId('cap4_src_pay_fuente');
          if (sVpnPol) sVpnPol.textContent = asMoney(politica.vpn);
          if (sVpnMan) sVpnMan.textContent = asMoney(umbralVpn);
          if (sVpnEff) sVpnEff.textContent = asMoney(vpnEfectiva);
          if (sVpnFte) sVpnFte.innerHTML = asBadgeFuente(fuenteVpn);
          if (sTirPol) sTirPol.textContent = asPct(politica.tir, 4);
          if (sTirMan) sTirMan.textContent = asPct(umbralTir, 4);
          if (sTirEff) sTirEff.textContent = asPct(tirEfectiva, 4);
          if (sTirFte) sTirFte.innerHTML = asBadgeFuente(fuenteTir);
          if (sRoiPol) sRoiPol.textContent = asPct(politica.roi, 4);
          if (sRoiMan) sRoiMan.textContent = asPct(umbralRoi, 4);
          if (sRoiEff) sRoiEff.textContent = asPct(roiEfectiva, 4);
          if (sRoiFte) sRoiFte.innerHTML = asBadgeFuente(fuenteRoi);
          if (sPayPol) sPayPol.textContent = Number(politica.payback || 0).toFixed(2).replace('.', ',');
          if (sPayMan) sPayMan.textContent = Number(umbralPayback || 0).toFixed(2).replace('.', ',');
          if (sPayEff) sPayEff.textContent = Number(paybackEfectivo || 0).toFixed(2).replace('.', ',');
          if (sPayFte) sPayFte.innerHTML = asBadgeFuente(fuentePay);
          renderSensibilidad();
        };

        const init = () => {
          initAyudasCap4();
          const nivelSel = byId('cap4_nivel_exigencia');
          const criterioSel = byId('cap4_criterio_riesgo');
          if (nivelSel) {
            const umbralTirInicial = Math.abs(toNum('cap4_umbral_tir_min', 0));
            const umbralRoiInicial = Math.abs(toNum('cap4_umbral_roi_min', 0));
            const umbralPayInicial = Math.abs(toNum('cap4_umbral_payback_max', 0));
            if (umbralTirInicial <= 0.0000001 && umbralRoiInicial <= 0.0000001 && umbralPayInicial <= 0.0000001) {
              aplicarNivel(true);
            } else {
              aplicarNivel(false);
            }
            nivelSel.addEventListener('change', () => {
              aplicarNivel(true);
              syncCap4();
            });
          }
          if (criterioSel) {
            criterioSel.addEventListener('change', () => {
              aplicarNivel(true);
              syncCap4();
            });
          }
          document.querySelectorAll('.js-cap4-sync').forEach((el) => {
            el.addEventListener('input', syncCap4);
            el.addEventListener('change', syncCap4);
          });
          ['cap4_escenario', 'cap4_sens_ing', 'cap4_sens_egr', 'cap4_sens_sal'].forEach((id) => {
            const el = byId(id);
            if (!el) return;
            el.addEventListener('input', renderSensibilidad);
            el.addEventListener('change', renderSensibilidad);
          });
          const btnSug = byId('cap4_btn_sugerencia_escenario');
          if (btnSug) {
            btnSug.addEventListener('click', aplicarSugerenciaEscenario);
          }
          syncCap4();
        };
        if (document.readyState === 'loading') {
          document.addEventListener('DOMContentLoaded', init);
        } else {
          init();
        }
      })();
    </script>
    </div>
  </section>
<?php endif; ?>

<?php if ($seccionActiva === 'operacion'): ?>
  <section class="card border-0 shadow-sm mb-4" id="patrimonial-operacion">
    <div class="card-header bg-white border-0 pt-4 px-4">
      <h3 class="h6 mb-1">5. Evaluacion de activos (resultado)</h3>
    </div>
    <div class="card-body px-4 pb-4">
      <div class="card border mb-3">
        <div class="card-body py-3 d-flex justify-content-between align-items-start flex-wrap gap-3">
          <div>
            <div class="fw-semibold">Sincronizacion maestro inmobiliario (control operativo)</div>
            <div class="small text-secondary">
              Ultima sincronizacion web:
              <strong><?= e($syncInmueblesUltimaOkAt !== '' ? $formatoFechaHora($syncInmueblesUltimaOkAt) : 'sin registro') ?></strong>
              <?php if ($syncInmueblesUltimoResultado !== ''): ?>
                <br>Resultado: <?= e($syncInmueblesUltimoResultado) ?>
              <?php endif; ?>
            </div>
          </div>
          <form method="POST" action="<?= e(ruta_url('patrimonial-sync-maestro-web')) ?>" class="d-flex gap-2">
            <?= input_csrf() ?>
            <input type="hidden" name="redirect_seccion" value="operacion">
            <input type="hidden" name="sync_tipo" value="inmuebles">
            <button class="btn btn-sm btn-outline-primary" type="submit">
              <i class="bi bi-cloud-arrow-down me-1"></i> Sincronizar web
            </button>
          </form>
        </div>
      </div>
      <?php
      $inmuebleSelOperacionId = max(0, (int)numero_seguro($valor('inmueble_contexto_id', 0)));
      $inmuebleSelOperacion = null;
      if ($inmuebleSelOperacionId > 0) {
        foreach ($inmueblesContextoPatrimonial as $inmTmpOperacion) {
          if ((int)($inmTmpOperacion['id'] ?? 0) === $inmuebleSelOperacionId) {
            $inmuebleSelOperacion = $inmTmpOperacion;
            break;
          }
        }
      }
      $nombreSelOperacion = trim((string)($inmuebleSelOperacion['nombre'] ?? $valor('inmueble_contexto_nombre', '')));
      $propSelOperacion = trim((string)($inmuebleSelOperacion['propietario_nombre'] ?? ($inmuebleSelOperacion['cliente_nombre'] ?? ($inmuebleSelOperacion['propietario'] ?? $valor('inmueble_contexto_propietario', '')))));
      $codSelOperacion = trim((string)($inmuebleSelOperacion['codigo_inmueble'] ?? ($inmuebleSelOperacion['codigo'] ?? '')));
      $ciudadSelOperacion = trim((string)($inmuebleSelOperacion['ciudad'] ?? ''));
      $barrioSelOperacion = trim((string)($inmuebleSelOperacion['barrio'] ?? ''));
      $ventaSelOperacion = (float)($inmuebleSelOperacion['valor_comercial'] ?? 0);
      $canonSelOperacion = (float)($inmuebleSelOperacion['canon_mensual'] ?? 0);
      ?>
      <div class="card border mb-3">
        <div class="card-body py-3">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <div>
              <h4 class="h6 mb-1">Propiedad seleccionada desde modulo 2</h4>
              <p class="small text-secondary mb-0">Hoja 5 solo analiza el inmueble elegido en "Modelo de datos".</p>
            </div>
          </div>
          <?php if ($nombreSelOperacion === ''): ?>
            <div class="alert alert-warning border mb-0">Aun no has seleccionado una propiedad en el modulo 2. Ve a "2. Modelo de datos" y define el inmueble en contexto.</div>
          <?php else: ?>
            <div class="row g-2">
              <div class="col-12 col-xl-8">
                <div class="border rounded p-2 h-100 bg-light-subtle">
                  <div class="fw-semibold"><?= e($nombreSelOperacion) ?></div>
                  <div class="small text-secondary mt-1">
                    <span class="fw-semibold text-dark">Codigo:</span> <?= e($codSelOperacion !== '' ? $codSelOperacion : '-') ?>
                    <span class="mx-1">|</span>
                    <span class="fw-semibold text-dark">Propietario:</span> <?= e($propSelOperacion !== '' ? $propSelOperacion : '-') ?>
                    <span class="mx-1">|</span>
                    <span class="fw-semibold text-dark">Ubicacion:</span> <?= e(trim($ciudadSelOperacion . ($barrioSelOperacion !== '' ? ' - ' . $barrioSelOperacion : '')) !== '' ? trim($ciudadSelOperacion . ($barrioSelOperacion !== '' ? ' - ' . $barrioSelOperacion : '')) : '-') ?>
                  </div>
                </div>
              </div>
              <div class="col-6 col-xl-2">
                <div class="border rounded p-2 h-100 bg-light-subtle">
                  <small class="text-secondary d-block">Venta</small>
                  <div class="fw-semibold"><?= e($ventaSelOperacion > 0 ? formato_moneda($ventaSelOperacion) : '$0') ?></div>
                </div>
              </div>
              <div class="col-6 col-xl-2">
                <div class="border rounded p-2 h-100 bg-light-subtle">
                  <small class="text-secondary d-block">Canon</small>
                  <div class="fw-semibold"><?= e($canonSelOperacion > 0 ? formato_moneda($canonSelOperacion) : '$0') ?></div>
                </div>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($listoCalculo): ?>
        <div class="alert alert-success border">Flujo completo. Ya puedes calcular la evaluacion final.</div>
      <?php else: ?>
        <div class="alert alert-warning border">Faltan datos para calcular: <?= e(implode(', ', $faltantes)) ?>.</div>
      <?php endif; ?>
      <form method="POST" action="<?= e(ruta_url('patrimonial-calcular-borrador')) ?>" class="d-flex gap-2 justify-content-end">
        <?= input_csrf() ?>
        <button class="btn btn-primary" <?= $listoCalculo ? '' : 'disabled' ?>>Calcular evaluacion final</button>
      </form>
    </div>
  </section>
<?php endif; ?>

<?php if (in_array($seccionActiva, ['operacion', 'historial'], true)): ?>
  <section class="card border-0 shadow-sm mb-4" id="patrimonial-historial">
    <div class="card-header bg-white border-0 pt-4 px-4">
      <h3 class="h6 mb-1">6. Historial de evaluaciones</h3>
    </div>
    <div class="card-body px-4 pb-4">
      <div class="table-responsive">
        <table class="table table-sm align-middle">
          <thead>
            <tr>
              <th>ID</th>
              <th>Activo</th>
              <th>VPN</th>
              <th>TIR</th>
              <th>Recomendacion</th>
              <th class="text-end">Accion</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($evaluaciones === []): ?>
              <tr>
                <td colspan="6" class="text-center text-secondary py-4">Aun no hay evaluaciones registradas.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($evaluaciones as $fila): ?>
                <?php $idEval = (int)($fila['id'] ?? 0); ?>
                <tr>
                  <td>#<?= e((string)$idEval) ?></td>
                  <td><?= e((string)($fila['nombre_activo'] ?? '')) ?></td>
                  <td><?= e(formato_moneda($fila['vpn'] ?? 0)) ?></td>
                  <td><?= e(number_format((float)($fila['tir'] ?? 0), 2, ',', '.')) ?>%</td>
                  <td><?= e((string)($fila['recomendacion'] ?? '-')) ?></td>
                  <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(ruta_url('gestion-patrimonial', ['id' => $idEval, 'seccion_patrimonial' => 'historial'])) ?>#patrimonial-historial">Ver</a></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
<?php endif; ?>

<?php if ($detalle && $resultados): ?>
  <section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-0 pt-4 px-4">
      <h3 class="h6 mb-1">Detalle evaluacion #<?= e((string)($detalle['id'] ?? 0)) ?></h3>
    </div>
    <div class="card-body px-4 pb-4">
      <div class="row g-2 mb-3">
        <div class="col-6 col-lg-2">
          <div class="border rounded p-2"><small>VPN</small>
            <div class="fw-bold"><?= e(formato_moneda($resultados['vpn'] ?? 0)) ?></div>
          </div>
        </div>
        <div class="col-6 col-lg-2">
          <div class="border rounded p-2"><small>TIR</small>
            <div class="fw-bold"><?= e(number_format((float)($resultados['tir'] ?? 0), 2, ',', '.')) ?>%</div>
          </div>
        </div>
        <div class="col-6 col-lg-2">
          <div class="border rounded p-2"><small>ROI</small>
            <div class="fw-bold"><?= e(number_format((float)($resultados['roi'] ?? 0), 2, ',', '.')) ?>%</div>
          </div>
        </div>
        <div class="col-6 col-lg-2">
          <div class="border rounded p-2"><small>Payback</small>
            <div class="fw-bold"><?= e($resultados['payback'] !== null ? number_format((float)$resultados['payback'], 2, ',', '.') : 'N/A') ?></div>
          </div>
        </div>
        <div class="col-6 col-lg-4">
          <div class="border rounded p-2"><small>Decision</small>
            <div class="fw-bold"><?= e((string)($resultados['recomendacion'] ?? '-')) ?></div>
          </div>
        </div>
      </div>
      <div class="alert alert-light border small mb-3">
        <strong>Capitulo 4 aplicado:</strong>
        Objetivo <?= e((string)($detalle['objetivo_inversion'] ?? 'renta')) ?> |
        Perfil <?= e((string)($detalle['perfil_riesgo_objetivo'] ?? 'moderado')) ?> |
        Prioridad <?= e((string)($detalle['prioridad_decision'] ?? 'rentabilidad')) ?>
      </div>
      <div class="alert alert-light border small mb-3">
        <strong>Contexto separado:</strong>
        Cliente demanda <?= e((string)($detalle['cliente_contexto_nombre'] ?? 'Sin cliente')) ?>
        <?php if (trim((string)($detalle['cliente_contexto_identificacion'] ?? '')) !== ''): ?>
          (ID <?= e((string)$detalle['cliente_contexto_identificacion']) ?>)
        <?php endif; ?>
        |
        Propiedad <?= e((string)($detalle['inmueble_contexto_nombre'] ?? 'Sin propiedad')) ?>
        <?php if (trim((string)($detalle['inmueble_contexto_propietario'] ?? '')) !== ''): ?>
          (Propietario <?= e((string)$detalle['inmueble_contexto_propietario']) ?>)
        <?php endif; ?>
      </div>
      <div class="alert alert-light border small mb-3">
        <strong>Datos maestros capitulo 2:</strong>
        Valor comercial <?= e(formato_moneda($detalle['valor_comercial'] ?? 0)) ?> |
        Valor catastral <?= e(formato_moneda($detalle['valor_catastral'] ?? 0)) ?> |
        Valor salida <?= e(formato_moneda($detalle['valor_salida'] ?? 0)) ?> |
        Horizonte <?= e((string)($detalle['horizonte'] ?? 0)) ?> anos
      </div>
      <div class="alert alert-light border small mb-3">
        <strong>Metraje del activo:</strong>
        PH <?= e((string)($detalle['pertenece_ph'] ?? 'no')) ?> |
        Area terreno <?= e(number_format((float)($detalle['area_terreno_m2'] ?? 0), 2, ',', '.')) ?> m2 |
        Area construida <?= e(number_format((float)($detalle['area_construida_m2'] ?? ($detalle['area_m2'] ?? 0)), 2, ',', '.')) ?> m2 |
        Area privada <?= e(number_format((float)($detalle['area_privada_m2'] ?? 0), 2, ',', '.')) ?> m2 |
        Vacancia <?= e(number_format((float)($detalle['vacancia_pct'] ?? 0), 2, ',', '.')) ?>%
      </div>
      <?php if ((float)($resultados['area_referencia_m2'] ?? 0) > 0): ?>
        <div class="alert alert-light border small mb-3">
          <strong>Indicadores por m2:</strong>
          Flujo promedio/m2 <?= e(formato_moneda($resultados['flujo_m2'] ?? 0)) ?> |
          VPN/m2 <?= e(formato_moneda($resultados['vpn_m2'] ?? 0)) ?>
        </div>
      <?php endif; ?>
      <div class="alert alert-info border"><strong>Explicacion:</strong> <?= e((string)($resultados['explicacion'] ?? 'Sin explicacion.')) ?></div>
    </div>
  </section>
<?php endif; ?>
