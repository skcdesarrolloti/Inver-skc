<?php
$cseTextoSeguro = static function ($valor, string $default = ''): string {
    if ($valor === null) {
        return $default;
    }
    if (is_array($valor)) {
        $partes = [];
        array_walk_recursive($valor, static function ($item) use (&$partes): void {
            if (is_scalar($item)) {
                $txt = trim((string)$item);
                if ($txt !== '') {
                    $partes[] = $txt;
                }
            }
        });
        $texto = trim(implode(', ', array_unique($partes)));
        return $texto !== '' ? $texto : $default;
    }
    if (is_object($valor) && !method_exists($valor, '__toString')) {
        return $default;
    }
    $texto = trim((string)$valor);
    return $texto !== '' ? $texto : $default;
};
$cseNormalizarFilaTexto = static function (array $row) use ($cseTextoSeguro): array {
    foreach ($row as $key => $value) {
        if (is_array($value) && str_ends_with((string)$key, '_json')) {
            $row[$key] = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
            continue;
        }
        if (is_array($value) || (is_object($value) && !method_exists($value, '__toString'))) {
            $row[$key] = $cseTextoSeguro($value);
        }
    }
    return $row;
};
$cseNormalizarFilasTexto = static function (array $rows) use ($cseNormalizarFilaTexto): array {
    return array_map(static fn($row) => is_array($row) ? $cseNormalizarFilaTexto($row) : $row, $rows);
};
$cseNormalizarMapaFilasTexto = static function (array $mapa) use ($cseNormalizarFilasTexto): array {
    foreach ($mapa as $key => $rows) {
        $mapa[$key] = is_array($rows) ? $cseNormalizarFilasTexto($rows) : [];
    }
    return $mapa;
};

$tituloVista = $cseTextoSeguro($titulo ?? 'Caracterizacion del Sector y Entorno', 'Caracterizacion del Sector y Entorno');
$rutaGuardarBarrio = ruta_url('valuatoria-caracterizacion-sector-entorno-guardar-barrio');
$rutaGuardarSeccion = ruta_url('valuatoria-caracterizacion-sector-entorno-guardar-seccion');
$barrioActivoId = $cseTextoSeguro($cseBarrioActivoId ?? '');
$tabActivo = $cseTextoSeguro($_GET['cse_tab'] ?? 'cse1');
if ($tabActivo === '') {
    $tabActivo = 'cse1';
}

$submenus = [
    ['id' => 'cse1', 'label' => '1. Banco de fichas'],
    ['id' => 'cse2', 'label' => '2. Ficha barrial'],
    ['id' => 'cse3', 'label' => '3. Fuentes y soporte'],
    ['id' => 'cse4', 'label' => '4. Validacion de campo'],
    ['id' => 'cse5', 'label' => '5. Integracion con avaluos'],
    ['id' => 'cse6', 'label' => '6. Control y trazabilidad'],
];

$reglas = [
    ['codigo' => 'R1', 'texto' => 'No redactar por ahora el contenido tecnico de Crespo; construir solamente la estructura funcional.'],
    ['codigo' => 'R2', 'texto' => 'El submodulo opera como banco reutilizable de fichas por barrio, no como texto aislado de un solo avaluo.'],
    ['codigo' => 'R3', 'texto' => 'Cada ficha maneja estado, version, fecha de actualizacion y responsable tecnico.'],
    ['codigo' => 'R4', 'texto' => 'El avaluo podra seleccionar un barrio y llamar su ficha validada.'],
    ['codigo' => 'R5', 'texto' => 'El expediente debe conservar la version utilizada, aunque la ficha maestra cambie despues.'],
    ['codigo' => 'R6', 'texto' => 'La informacion barrial siempre exige validacion de campo para el caso particular del inmueble.'],
    ['codigo' => 'R7', 'texto' => 'La arquitectura debe contemplar mapas, imagen satelital, vias y registro fotografico.'],
    ['codigo' => 'R8', 'texto' => 'Todo debe quedar preparado para integrarse despues al informe tecnico de avaluo, sin cambiar su metodologia base.'],
];

$maestraBarrios = is_array($cseBarrios ?? null) ? $cseNormalizarFilasTexto($cseBarrios) : [];
$cseNombresBarrios = [];
foreach ($maestraBarrios as $row) {
    $nombreBarrio = trim((string)($row['nombre_oficial_barrio'] ?? ''));
    if ($nombreBarrio !== '') {
        $cseNombresBarrios[$nombreBarrio] = $nombreBarrio;
    }
}
natcasesort($cseNombresBarrios);
$cseNombresBarrios = array_values($cseNombresBarrios);

$seccionesFicha = [
    '01' => 'Identificacion y localizacion',
    '03' => 'Servicios publicos',
    '04' => 'Uso predominante',
    '05' => 'Normatividad urbanistica',
    '06' => 'Vias y senalizacion vial',
    '07' => 'Amoblamiento urbano',
    '08' => 'Estratificacion socioeconomica',
    '09' => 'Legalidad de la construccion',
    '10' => 'Topografia',
    '11' => 'Transporte',
    '12' => 'Edificaciones importantes',
    '13' => 'Externalidades',
    '14' => 'Soporte grafico',
    '15' => 'Conclusion sectorial',
    '16' => 'Consideraciones generales del sector',
    '17' => 'Impresion del documento',
];
$fichaPiloto = is_array($cseFichaPiloto ?? null) ? $cseNormalizarFilaTexto($cseFichaPiloto) : [];
$seccionesPiloto = is_array($cseSeccionesPiloto ?? null) ? $cseNormalizarFilasTexto($cseSeccionesPiloto) : [];
$nombreBarrioActivo = $cseTextoSeguro($fichaPiloto['nombre_oficial_barrio'] ?? '');
$cseNormatividadDefaultsBarrioActivo = is_array($cseNormatividadDefaultsBarrioActivo ?? null) ? $cseNormalizarFilaTexto($cseNormatividadDefaultsBarrioActivo) : [];
$csePotUsosMatrix = is_array($csePotUsosMatrix ?? null) ? $csePotUsosMatrix : [];

$tiposSoporte = [
    ['tipo' => 'Mapa de localizacion del barrio', 'uso' => 'Presentar su ubicacion dentro de Cartagena.'],
    ['tipo' => 'Mapa de delimitacion', 'uso' => 'Identificar el perimetro o ambito territorial analizado.'],
    ['tipo' => 'Imagen satelital', 'uso' => 'Complementar la lectura espacial del entorno.'],
    ['tipo' => 'Imagen de vias principales', 'uso' => 'Mostrar ejes de acceso y conectividad relevantes.'],
    ['tipo' => 'Imagen de vias secundarias o entorno inmediato', 'uso' => 'Acompanhar la lectura de accesibilidad interna.'],
    ['tipo' => 'Imagen de equipamientos destacados', 'uso' => 'Documentar elementos relevantes del entorno.'],
    ['tipo' => 'Imagen ambiental o de riesgo', 'uso' => 'Evidenciar condiciones especiales del sector.'],
    ['tipo' => 'Registro fotografico de campo', 'uso' => 'Respaldar la observacion actual del analista.'],
    ['tipo' => 'Externalidades positivas o negativas', 'uso' => 'Soportar atributos o afectaciones observables.'],
];

$fuentesCatalogo = is_array($cseFuentesCatalogo ?? null) ? $cseNormalizarFilasTexto($cseFuentesCatalogo) : [];
$fuentesFichaPiloto = is_array($cseFuentesFichaPiloto ?? null) ? $cseNormalizarMapaFilasTexto($cseFuentesFichaPiloto) : [];
$validacionesPiloto = is_array($cseValidacionesPiloto ?? null) ? $cseNormalizarFilasTexto($cseValidacionesPiloto) : [];
$integracionesPiloto = is_array($cseIntegracionesPiloto ?? null) ? $cseNormalizarFilasTexto($cseIntegracionesPiloto) : [];
$expedientesRelacionables = is_array($cseExpedientesRelacionables ?? null) ? $cseNormalizarFilasTexto($cseExpedientesRelacionables) : [];
$controlRevisionPiloto = is_array($cseControlRevisionPiloto ?? null) ? $cseNormalizarFilasTexto($cseControlRevisionPiloto) : [];
$semaforoActivo = is_array($cseSemaforoActivo ?? null) ? $cseNormalizarFilaTexto($cseSemaforoActivo) : [];
$flashExito = obtener_flash('exito');
$flashError = obtener_flash('error');
$cseResolverMediaUrl = static function ($valor) use ($cseTextoSeguro): string {
    $url = $cseTextoSeguro($valor);
    if ($url === '') {
        return '';
    }
    if (preg_match('~^(https?:)?//~i', $url) || str_starts_with($url, 'data:image/')) {
        return $url;
    }
    return '/' . ltrim($url, '/');
};
$cseEsImagen = static function ($valor) use ($cseTextoSeguro): bool {
    $url = $cseTextoSeguro($valor);
    if ($url === '') {
        return false;
    }
    if (str_starts_with($url, 'data:image/')) {
        return true;
    }
    $path = (string)parse_url($url, PHP_URL_PATH);
    return (bool)preg_match('/\.(png|jpe?g|webp|gif|svg)$/i', $path);
};
$cseColorConAlpha = static function ($color, string $alpha = '22') use ($cseTextoSeguro): string {
    $color = $cseTextoSeguro($color);
    if ($color === '') {
        return '#dbeafe';
    }
    if (preg_match('/^#[0-9a-f]{6}$/i', $color)) {
        return $color . $alpha;
    }
    return $color;
};
$cseFormatearMedida = static function ($valor, int $decimales = 2): string {
    if (is_array($valor)) {
        $valor = implode(', ', array_filter(array_map(static fn($item) => is_scalar($item) ? trim((string)$item) : '', $valor)));
    }
    $txt = trim((string)$valor);
    if ($txt === '') {
        return '';
    }
    $num = str_replace([' ', ','], ['', '.'], $txt);
    if (!is_numeric($num)) {
        return $txt;
    }
    return number_format((float)$num, $decimales, ',', '.');
};
$cseTexto = static function ($valor, string $default = ''): string {
    if ($valor === null) {
        return $default;
    }
    if (is_array($valor)) {
        $partes = [];
        array_walk_recursive($valor, static function ($item) use (&$partes): void {
            if (is_scalar($item)) {
                $txt = trim((string)$item);
                if ($txt !== '') {
                    $partes[] = $txt;
                }
            }
        });
        $texto = trim(implode(', ', array_unique($partes)));
        return $texto !== '' ? $texto : $default;
    }
    if (is_object($valor) && !method_exists($valor, '__toString')) {
        return $default;
    }
    $texto = trim((string)$valor);
    return $texto !== '' ? $texto : $default;
};
$cseValor = static function (array $row, string $key, string $default = 'Pendiente') use ($cseTexto): string {
    return $cseTexto($row[$key] ?? '', $default);
};
$cseCamposLista = [
    'vias_seleccionadas',
    'senalizacion_estado',
    'senalizacion_seleccionada',
    'vias_detalle',
    'tipos_transporte_identificados',
    'infraestructura_transporte_identificada',
    'categorias_edificaciones',
    'edificaciones_registro',
    'externalidades_positivas',
    'externalidades_negativas',
    'externalidades_registro',
    'soportes_fotograficos',
];
$cseNormalizarDatosTexto = static function (array $datos) use ($cseCamposLista, $cseTexto): array {
    foreach ($datos as $key => $value) {
        if (is_array($value) && !in_array((string)$key, $cseCamposLista, true)) {
            $datos[$key] = $cseTexto($value);
        }
    }
    return $datos;
};
$cseNormalizarCodigoSeccion = static function ($valor): string {
    return str_pad(trim((string)$valor), 2, '0', STR_PAD_LEFT);
};
$cseServiciosSectorDefault = [
    'acueducto' => 'SI',
    'acueducto_detalle' => 'Aguas de Cartagena',
    'alcantarillado' => 'SI',
    'alcantarillado_detalle' => 'Aguas de Cartagena S.A. E.S.P. - Acuacar',
    'energia' => 'SI',
    'energia_detalle' => 'Afinia - Grupo EPM',
    'gas' => 'SI',
    'gas_detalle' => 'Surtigas S.A. E.S.P.',
    'internet' => 'SI',
    'internet_detalle' => 'Claro, Movistar, Tigo, DirecTV, ETB y otros segun cobertura',
    'aseo' => 'SI',
    'aseo_detalle' => 'Pacaribe, Veolia',
    'aguas_lluvias' => 'Drenaje pluvial urbano',
    'aguas_lluvias_detalle' => 'No se identifica como servicio publico domiciliario individual. Depende de infraestructura urbana y manejo distrital. No obstante, no tienen problemas de inundacion por lo que el sector tiene pendientes pronunciadas, las cuales hacen que la evacuacion de las mismas sea muy rapida.',
    'fuente_servicios' => 'Base urbana de Cartagena y validacion del analista.',
];
$cseOpcionesCoberturaServicio = ['SI', 'NO', 'PARCIAL', 'NO VERIFICADO'];
$cseOpcionesFuenteServicios = [
    'Base automatica del sistema',
    'Observacion de campo',
    'Factura o recibo',
    'Prestador del servicio',
    'Consulta web oficial',
    'Validacion del analista',
];
$cseOpcionesPrestadorAcueducto = ['Aguas de Cartagena S.A. E.S.P. - Acuacar', 'No verificado'];
$cseOpcionesPrestadorEnergia = ['Afinia - Grupo EPM', 'No verificado'];
$cseOpcionesPrestadorGas = ['Surtigas S.A. E.S.P.', 'No verificado'];
$cseOpcionesPrestadorInternet = [
    'Claro',
    'Movistar',
    'Tigo',
    'DirecTV',
    'ETB',
    'Otros segun cobertura',
    'No verificado',
];
$cseOpcionesPrestadorAseo = [
    'Pacaribe',
    'Veolia',
    'No verificado',
];
$cseOpcionesDiagnosticoPluvial = [
    'Drenaje pluvial urbano',
    'Infraestructura pluvial sectorial',
    'Manejo urbano distrital',
    'Condicion mixta / combinada',
    'No verificado',
];
$cseOpcionesAguasLluvias = [
    'No se identifica como servicio publico domiciliario individual. Depende de infraestructura urbana y manejo distrital. No obstante, no tienen problemas de inundacion por lo que el sector tiene pendientes pronunciadas, las cuales hacen que la evacuacion de las mismas sea muy rapida.',
    'El manejo de aguas lluvias en Cartagena responde a infraestructura pluvial urbana y drenaje superficial; su suficiencia debe verificarse tecnicamente por predio, sector y epoca de lluvias.',
    'Responsable institucional: Distrito / Secretaria de Infraestructura / Planeacion / entidades ejecutoras segun proyecto.',
    'Riesgo a validar: encharcamiento, inundacion, insuficiencia de canales, obstruccion por sedimentos, baja pendiente, influencia de mareas o cercania a cuerpos de agua, segun el sector.',
    'Verificar en campo cunetas, canales, box culverts, rejillas, pendientes, cota del predio, evidencia de humedad, marcas de inundacion y testimonios del sector cuando aplique.',
    'Incidencia valuatoria variable segun afectacion a accesibilidad, uso, operacion, estabilidad del terreno o costos de adecuacion.',
    'No verificado',
];
$cseUsoPredominanteDefault = [
    'descripcion_general_sector' => 'En el sector se combinan diferentes usos del suelo con predominio del uso comercial, seguido del institucional y por ultimo del residencial.',
    'uso_predominante' => 'Comercial',
    'usos_complementarios' => 'Institucional / dotacional',
    'actividad_economica_predominante' => 'Comercial',
    'fuente_uso_predominante' => 'Lectura sectorial del analista y contraste con entorno observado.',
];
$cseOpcionesUsoSector = [
    'Residencial',
    'Comercial',
    'Industrial',
    'Institucional / dotacional',
    'Mixto',
    'Turistico',
    'Portuario',
    'Recreacional',
    'Logistico',
];
$cseOpcionesActividadEconomica = [
    'Comercial',
    'Servicios',
    'Residencial',
    'Turismo',
    'Institucional',
    'Logistica',
    'Industrial',
    'Portuaria',
    'Mixta',
];
$cseOpcionesFuenteUso = [
    'Lectura sectorial del analista',
    'Observacion de campo',
    'Cartografia base',
    'Norma urbanistica',
    'Consulta web oficial',
];
$cseOpcionesClasificacionSuelo = [
    'Suelo urbano',
    'Suelo de expansion urbana',
    'Suelo suburbano',
    'Pendiente de validar',
];
$cseOpcionesTratamientoUrbanistico = [
    'Conservacion historica',
    'Conservacion urbanistica',
    'Renovacion urbana',
    'Consolidacion',
    'Mejoramiento integral',
    'Desarrollo',
    'Redesarrollo',
    'Plan parcial',
    'Pendiente de validar',
];
$cseOpcionesAreaActividad = [
    'Area de actividad especializada',
    'Area de actividad mixta',
    'Plan parcial / reglamentacion posterior',
    'Pendiente de validar en PFU 5/5',
];
$cseOpcionesUsoNormativo = [
    'Residencial',
    'Comercial',
    'Institucional',
    'Industrial',
    'Turistico',
    'Portuario',
    'Mixto',
    'Pendiente de validar',
];
$cseOpcionesFuenteNormativa = [
    'MIDAS Cartagena',
    'Cartografia POT vigente',
    'Decreto 0977 de 2001',
    'Acuerdo 006 de 2003',
    'Consulta normativa oficial',
];
$cseCatalogoViasAcceso = [
    'Via arterial / principal',
    'Via colectora',
    'Via local',
    'Via de conexion interbarrial',
    'Troncal de transporte masivo',
    'Via peatonal',
    'Via perimetral',
    'Acceso barrial',
];
$cseDefinicionesViasAcceso = [
    'Via arterial / principal' => 'Eje de mayor jerarquia que sirve como acceso principal al barrio o corredor dominante del sector.',
    'Via colectora' => 'Via que recoge trafico de vias locales y lo conduce hacia arterias o avenidas principales.',
    'Via local' => 'Via interna del barrio, de servicio barrial y trafico bajo o moderado.',
    'Via de conexion interbarrial' => 'Via que enlaza directamente el barrio con otros barrios vecinos.',
    'Troncal de transporte masivo' => 'Corredor estructurante del sistema de transporte masivo.',
    'Via peatonal' => 'Corredor de circulacion peatonal sin prioridad vehicular.',
    'Via perimetral' => 'Via que bordea el barrio o su limite inmediato.',
    'Acceso barrial' => 'Eje que entra al barrio desde una via mayor y distribuye el acceso hacia su interior.',
];
$cseCatalogoValoresVia = [
    'numero_calzadas' => ['Una calzada', 'Dos calzadas', 'Tres o mas calzadas'],
    'numero_carriles' => ['Un carril', 'Dos carriles', 'Tres carriles', 'Cuatro o mas carriles'],
    'separador_central' => ['Si', 'No'],
    'sardineles' => ['Si', 'No'],
    'andenes' => ['Si', 'No'],
    'sentido_vial' => ['Doble sentido', 'Un solo sentido'],
    'bulevar' => ['Si', 'No'],
    'estado_conservacion' => ['Bueno', 'Regular', 'Malo'],
    'corredor_actividad' => ['Si', 'Parcial', 'No', 'Pendiente de validar'],
    'tipo_corredor_actividad' => ['Comercial', 'Mixto', 'Servicios', 'Institucional', 'Turistico', 'Pendiente de validar'],
];
$cseOpcionesEstadoSenalizacion = ['Si', 'No', 'No aplica', 'No se presenta', 'Pendiente de validar'];
$cseCatalogoSenalizacionVial = [
    'senal_reglamentarias' => ['titulo' => 'Senales reglamentarias', 'guia' => 'PARE, ceda el paso, prohibiciones, sentidos de circulacion, limites y obligaciones.'],
    'senal_preventivas' => ['titulo' => 'Senales preventivas', 'guia' => 'Curvas, cruces, zonas escolares, advertencias de riesgo o precaucion.'],
    'senal_informativas' => ['titulo' => 'Senales informativas', 'guia' => 'Orientacion, destinos, servicios, referencias urbanas y localizacion.'],
    'senal_peatonales' => ['titulo' => 'Senalizacion peatonal', 'guia' => 'Cruces peatonales, pasos seguros, prioridad peatonal o zonas de cruce.'],
    'senal_ciclista' => ['titulo' => 'Senalizacion para cicloinfraestructura', 'guia' => 'Ciclorutas, pasos de bicicletas, prioridad ciclista o cicloparqueo.'],
    'demarcacion_horizontal' => ['titulo' => 'Demarcaciones horizontales', 'guia' => 'Lineas de carril, cebras, flechas, bordes y pintura vial.'],
    'semaforos_control' => ['titulo' => 'Semaforos / control luminoso', 'guia' => 'Semaforos vehiculares o peatonales en intersecciones o cruces cercanos.'],
    'reductores_velocidad' => ['titulo' => 'Reductores de velocidad', 'guia' => 'Policias acostados, resaltos o elementos fisicos para control de velocidad.'],
    'nomenclatura_vial' => ['titulo' => 'Nomenclatura vial visible', 'guia' => 'Placas o identificacion de calles, carreras, diagonales o transversales.'],
    'paraderos_senalizados' => ['titulo' => 'Paraderos senalizados', 'guia' => 'Paradas formales con aviso o elemento de identificacion del servicio.'],
];
$cseCategoriasInventarioAmoblamiento = [
    'recreacion_deporte' => [
        'titulo' => 'Recreacion y deporte',
        'alcance' => 'Incluye elementos para juego, actividad fisica, permanencia activa y esparcimiento barrial.',
        'ejemplos' => 'Parques, plazoletas, juegos y soportes para actividad fisica o practica deportiva.',
        'items' => ['Parque', 'Parque infantil', 'Juegos para ninos', 'Gimnasio biosaludable', 'Cancha multiple', 'Escenario deportivo', 'Plazoleta / plaza dura'],
    ],
    'movilidad_transporte' => [
        'titulo' => 'Movilidad y transporte',
        'alcance' => 'Agrupa apoyos para desplazamiento peatonal, ciclista y acceso al transporte publico.',
        'ejemplos' => 'Paraderos, ciclorutas y elementos que facilitan accesibilidad y conectividad urbana.',
        'items' => ['Bicicleteros', 'Cicloparqueadero', 'Cicloruta', 'Paradero de transporte', 'Estacion de transporte masivo', 'Sendero peatonal', 'Cruce peatonal seguro'],
    ],
    'espacio_publico_paisaje' => [
        'titulo' => 'Espacio publico y paisaje urbano',
        'alcance' => 'Corresponde a elementos de estancia, imagen urbana, vegetacion y cualificacion del espacio publico.',
        'ejemplos' => 'Bulevares, bancas, monumentos, vegetacion y elementos de orientacion o permanencia.',
        'items' => ['Alameda / Bulevar', 'Escultura / monumento', 'Mobiliario urbano (bancas)', 'Zona verde', 'Jardineras urbanas', 'Senaletica urbana / directorio'],
    ],
    'limpieza_orden' => [
        'titulo' => 'Limpieza, residuos y control del espacio',
        'alcance' => 'Reune elementos para manejo de residuos, delimitacion fisica y organizacion del uso del espacio.',
        'ejemplos' => 'Canecas, contenedores, puntos de reciclaje y apoyos para manejo ordenado del espacio.',
        'items' => ['Canecas publicas', 'Contenedor de residuos', 'Punto de reciclaje'],
    ],
    'accesibilidad_seguridad' => [
        'titulo' => 'Accesibilidad y seguridad',
        'alcance' => 'Incluye elementos que mejoran inclusion, control, vigilancia y condiciones seguras de uso.',
        'ejemplos' => 'Rampas, iluminacion peatonal, bolardos y apoyos para seguridad o movilidad universal.',
        'items' => ['Iluminacion peatonal', 'Bolardos', 'Rampa de accesibilidad universal', 'Guias podotactiles', 'Pasamanos / barandas de apoyo', 'Camaras de seguridad'],
    ],
];
$cseCatalogoAmoblamiento = [];
foreach ($cseCategoriasInventarioAmoblamiento as $categoriaInventarioTmp) {
    foreach ((array)($categoriaInventarioTmp['items'] ?? []) as $itemInventarioTmp) {
        $itemInventarioTmp = trim((string)$itemInventarioTmp);
        if ($itemInventarioTmp !== '' && !in_array($itemInventarioTmp, $cseCatalogoAmoblamiento, true)) {
            $cseCatalogoAmoblamiento[] = $itemInventarioTmp;
        }
    }
}
$cseOpcionesEstratoPredominante = ['1', '2', '3', '4', '5', '6', 'Mixto', 'En transicion', 'No Aplica Estrato', 'Pendiente de validar'];
$cseOpcionesFuenteEstratificacion = [
    'Certificado de estratificacion / Planeacion Distrital',
    'MIDAS / cartografia oficial',
    'Factura de servicios publicos verificada',
    'Cruce predial / catastral',
    'Observacion de campo',
    'No verificado',
];
$cseOpcionesHomogeneidadEstrato = [
    'Homogeneo',
    'Predominio con transicion',
    'Mixto',
    'Pendiente de validar',
];
$cseFilasDotacionUrbana = [
    'educativo' => ['titulo' => 'Educativo', 'alcance' => 'No corresponde a amoblamiento puntual, sino a equipamientos y dotacion de apoyo a procesos de educacion y formacion.', 'ejemplos' => 'Colegios, jardines, bibliotecas, aulas complementarias o mobiliario pedagogico.', 'descripcion' => 'Registre si existen equipamientos o dotacion educativa cercana.'],
    'sanitario' => ['titulo' => 'Sanitario', 'alcance' => 'Servicios de salud, atencion medica, saneamiento y apoyos asociados a condiciones sanitarias del sector.', 'ejemplos' => 'Hospitales, puestos de salud, droguerias, centros medicos o baterias sanitarias publicas.', 'descripcion' => 'Registre si el sector cuenta con equipamientos sanitarios o servicios asociados.'],
    'administrativo' => ['titulo' => 'Administrativo', 'alcance' => 'Dependencias de control, atencion ciudadana, seguridad administrativa o gestion publica local.', 'ejemplos' => 'CAI, alcaldia local, inspecciones, casas de justicia o oficinas de atencion.', 'descripcion' => 'Dotacion administrativa: CAI, alcaldia local, inspecciones u oficinas de atencion.'],
    'institucional' => ['titulo' => 'Institucional', 'alcance' => 'Equipamientos oficiales o de servicio publico que sostienen el funcionamiento urbano del sector.', 'ejemplos' => 'Sedes oficiales, oficinas publicas, centros institucionales o equipamientos de servicio.', 'descripcion' => 'Dotacion institucional relevante para el funcionamiento urbano del sector.'],
    'religioso' => ['titulo' => 'Religioso', 'alcance' => 'Templos, iglesias, centros de culto o equipamientos vinculados a actividades religiosas.', 'ejemplos' => 'Iglesias, parroquias, capillas, salones parroquiales o centros de culto.', 'descripcion' => 'Presencia de iglesias, templos u otros equipamientos religiosos.'],
    'social' => ['titulo' => 'Social', 'alcance' => 'Equipamientos comunitarios, culturales o de encuentro que fortalecen cohesion social y permanencia.', 'ejemplos' => 'Salones comunales, centros culturales, hogares comunitarios o casas comunitarias.', 'descripcion' => 'Equipamientos sociales o comunitarios que aporten a la habitabilidad del entorno.'],
    'financiero' => ['titulo' => 'Financiero', 'alcance' => 'Servicios bancarios, corresponsales, cajeros u otros puntos de transaccion y apoyo economico.', 'ejemplos' => 'Bancos, cajeros, corresponsales bancarios, cooperativas o puntos de recaudo.', 'descripcion' => 'Servicios y equipamientos financieros: bancos, corresponsales, cajeros, etc.'],
    'recreativo' => ['titulo' => 'Recreativo', 'alcance' => 'Espacios y elementos para juego, permanencia, esparcimiento y disfrute del espacio publico.', 'ejemplos' => 'Parques, plazoletas, zonas verdes, juegos infantiles o areas de estancia.', 'descripcion' => 'Parques, zonas verdes, juegos infantiles o amoblamiento recreativo.'],
    'deportivo' => ['titulo' => 'Deportivo', 'alcance' => 'Equipamientos o soportes para practica deportiva, actividad fisica o movilidad activa.', 'ejemplos' => 'Canchas, polideportivos, gimnasios al aire libre, cicloparqueaderos o ciclorutas.', 'descripcion' => 'Canchas, polideportivos o equipamientos deportivos.'],
    'turistico' => ['titulo' => 'Turistico', 'alcance' => 'Hitos, referentes o servicios que aportan valor de visita, orientacion o interes para usuarios externos.', 'ejemplos' => 'Monumentos, hitos urbanos, rutas de interes, puntos de informacion o atractivos para visitantes.', 'descripcion' => 'Oferta turistica o hitos de interes para visitantes.'],
];
$cseNormatividadSectorDefault = [
    'norma_base' => 'Decreto 0977 de 2001 (POT de Cartagena)',
    'acto_complementario' => 'Acuerdo 006 de 2003',
    'fuente_normativa' => 'MIDAS Cartagena',
    'cartografia_oficial' => 'PFG 5/5 Clasificacion del suelo | PFU 2/5 Tratamientos urbanisticos | PFU 5/5 Usos del suelo',
    'clasificacion_suelo' => 'Suelo urbano',
    'clasificacion_suelo_capa' => 'PFG 5/5 Clasificacion del suelo',
    'clasificacion_suelo_fuente_url' => 'https://seguimientopot.cartagena.gov.co/normativa/pfg55clasificacion-del-suelo-909',
    'clasificacion_suelo_evidencia_url' => '',
    'clasificacion_suelo_evidencia_pie' => 'Evidencia cartografica de clasificacion del suelo del barrio.',
    'clasificacion_suelo_color' => '#4f86c6',
    'clasificacion_suelo_leyenda' => 'Suelo urbano',
    'midas_infografia_fuente_url' => 'https://midas.cartagena.gov.co/Content/Switcher',
    'midas_infografia_resumen' => '',
    'midas_infografia_items' => [],
    'tratamiento_urbanistico' => 'Pendiente de validar',
    'area_actividad' => 'Pendiente de validar en PFU 5/5',
    'uso_principal_sector' => 'Pendiente de validar',
    'usos_compatibles_sector' => '',
    'usos_restringidos_sector' => '',
    'usos_prohibidos_sector' => '',
    'restricciones_sectoriales' => '',
    'soporte_normativo_sector' => '',
];
$cseEstratificacionSectorDefault = [
    'fuente_estratificacion' => 'No verificado',
    'estrato_predominante' => '',
    'homogeneidad_estrato' => 'Pendiente de validar',
    'porcentaje_estrato_1' => '',
    'porcentaje_estrato_2' => '',
    'porcentaje_estrato_3' => '',
    'porcentaje_estrato_4' => '',
    'porcentaje_estrato_5' => '',
    'porcentaje_estrato_6' => '',
    'porcentaje_no_residencial' => '',
    'observacion_transicion' => '',
    'comentario_estratificacion' => '',
];
$cseOpcionesFuenteLegalidad = [
    'Observacion de campo',
    'Revision documental parcial',
    'Consulta urbanistica general',
    'Informacion suministrada por terceros',
    'No verificado',
];
$cseOpcionesEstadoLegalidad = [
    'No verificable a escala sectorial',
    'Consolidado sin verificacion individual',
    'Con desarrollo por iniciativa particular',
    'Pendiente de validar',
];
$cseLegalidadSectorDefault = [
    'fuente_legalidad' => 'Observacion de campo',
    'estado_legalidad_sector' => 'No verificable a escala sectorial',
    'observacion_legalidad' => '',
    'comentario_legalidad' => '',
];
$cseTopografiaSectorDefault = [
    'observacion_topografia' => '',
    'comentario_topografia' => '',
];
$cseOpcionesServicioTransporte = [
    'Transporte publico colectivo',
    'Transporte masivo y colectivo',
    'Transporte publico colectivo, taxi y rutas complementarias',
    'Pendiente de validar',
];
$cseOpcionesCoberturaTransporte = [
    'Cobertura funcional del sector',
    'Cobertura parcial',
    'Cobertura amplia con conexion urbana',
    'Pendiente de validar',
];
$cseOpcionesPresenciaTransporte = ['Si', 'No', 'Parcial', 'Pendiente de validar'];
$cseCatalogoTiposTransporte = [
    'Transcaribe troncal (masivo)',
    'Transcaribe alimentador',
    'Bus urbano',
    'Buseta / colectivo',
    'Taxi',
    'Mototaxi',
    'Transporte especial',
    'Intermunicipal',
    'Bicicleta / micromovilidad',
    'Peatonal',
];
$cseCatalogoInfraestructuraTransporte = [
    'Troncal de transporte masivo',
    'Paradero de transporte',
    'Estacion de transporte masivo',
    'Via arterial',
    'Avenida principal',
    'Avenida secundaria',
    'Via colectora',
    'Via local',
    'Via de conexion interbarrial',
    'Via peatonal',
    'Cicloruta',
    'Andenes continuos',
    'Puente peatonal',
    'Semaforos vehiculares',
    'Semaforos peatonales',
    'Reductores de velocidad',
    'Senalizacion de paradero',
    'Bahias de ascenso y descenso',
];
$cseCategoriasEdificacionesImportantes = [
    'Salud',
    'Educacion',
    'Comercio ancla',
    'Institucional',
    'Recreativo / deportivo',
    'Religioso',
    'Seguridad',
    'Transporte',
    'Turistico / cultural',
    'Empresarial / oficinas',
    'Industrial / logistico',
    'Servicios',
];
$cseOpcionesInfluenciaEdificacion = [
    'Hito sectorial',
    'Cobertura barrial',
    'Cobertura zonal',
    'Cobertura distrital',
    'Referencia inmediata',
    'Apoyo complementario',
];
$cseOpcionesReferenciaEdificacion = [
    'Sobre via principal',
    'Sobre via secundaria',
    'Esquina',
    'Frente a parque',
    'Frente a corredor comercial',
    'Contiguo a equipamiento',
    'Interior del sector',
    'Borde del barrio',
    'Acceso principal del barrio',
    'Cercano a estacion o paradero',
];
$cseOpcionesCercaniaEdificacion = [
    'Inmediata',
    'Muy cercana',
    'Cercana',
    'A dos cuadras',
    'A tres a cinco cuadras',
    'Dentro del sector',
    'En el entorno ampliado',
];
$cseOpcionesImpactoEdificacion = [
    'Ancla comercial',
    'Hito urbano',
    'Apoyo institucional',
    'Referencia barrial',
    'Equipamiento de cobertura zonal',
    'Generador de flujo',
    'Apoyo a la habitabilidad',
    'Referencia de accesibilidad',
    'Apoyo complementario del sector',
];
$cseFilasEdificacionesImportantes = ['1', '2', '3', '4', '5', '6'];
$cseCatalogoExternalidadesPositivas = [
    'Cercania a parques o zonas verdes',
    'Buena conectividad urbana',
    'Proximidad a equipamientos relevantes',
    'Presencia de comercio y servicios consolidados',
    'Entorno residencial consolidado',
    'Renovacion o mejoramiento urbano cercano',
    'Buena imagen urbana del sector',
    'Baja conflictividad de usos',
    'Accesibilidad peatonal favorable',
    'Apoyo de transporte y movilidad',
];
$cseCatalogoExternalidadesNegativas = [
    'Ruido alto',
    'Congestion vehicular',
    'Contaminacion visual',
    'Olores o emisiones',
    'Inseguridad percibida',
    'Proximidad a usos conflictivos',
    'Riesgo de inundacion o encharcamiento',
    'Deficiencia ambiental o de aseo',
    'Actividades nocturnas molestas',
    'Afectacion por trafico pesado',
];
$cseOpcionesFactorExternalidad = [
    'Parque o zona verde',
    'Vista urbana favorable',
    'Vista paisajistica',
    'Equipamiento cercano',
    'Comercio de apoyo',
    'Corredor comercial activo',
    'Buena conectividad vial',
    'Buena accesibilidad peatonal',
    'Cobertura de transporte',
    'Bajo nivel de conflictividad',
    'Ruido vehicular',
    'Congestion vial',
    'Trafico pesado',
    'Contaminacion visual',
    'Olores o emisiones',
    'Uso conflictivo cercano',
    'Actividad nocturna',
    'Inseguridad percibida',
    'Riesgo de inundacion',
    'Encharcamiento',
    'Deficiencia de aseo',
];
$cseOpcionesReferenciaExternalidad = [
    'Frente al inmueble tipo',
    'Sobre via principal',
    'Sobre corredor secundario',
    'En acceso al barrio',
    'En borde del sector',
    'En interior del barrio',
    'En esquina relevante',
    'En entorno inmediato',
    'En radio cercano',
    'En tramo puntual',
];
$cseOpcionesIntensidadExternalidad = ['Baja', 'Media', 'Alta'];
$cseOpcionesAlcanceExternalidad = ['Inmediata', 'Sectorial', 'Barrial', 'Zonal'];
$cseOpcionesEfectoExternalidad = [
    'Favorece la imagen urbana',
    'Refuerza la habitabilidad',
    'Mejora la accesibilidad',
    'Aumenta el flujo peatonal',
    'Aumenta el flujo vehicular',
    'Apoya la actividad comercial',
    'Genera referencia barrial',
    'Condiciona la lectura residencial',
    'Afecta la tranquilidad',
    'Afecta la habitabilidad',
    'Afecta la movilidad local',
    'Introduce riesgo o alerta',
];
$cseFilasExternalidades = ['1', '2', '3', '4', '5', '6'];
$cseCatalogoTiposSoporteGrafico = [
    'Acceso principal al barrio',
    'Via principal o corredor estructurante',
    'Entorno residencial tipico',
    'Entorno comercial o mixto',
    'Equipamiento o edificacion importante',
    'Espacio publico o amoblamiento',
    'Transporte y movilidad',
    'Externalidad positiva',
    'Externalidad negativa',
    'Soporte ambiental o riesgo',
    'Panoramica general del sector',
    'Otro soporte relevante',
];
$cseOpcionesTemaSoporteGrafico = [
    'Accesibilidad',
    'Movilidad',
    'Uso del suelo',
    'Edificaciones importantes',
    'Externalidades positivas',
    'Externalidades negativas',
    'Espacio publico',
    'Amoblamiento urbano',
    'Condicion ambiental',
    'Riesgo',
    'Imagen urbana',
];
$cseOpcionesElementoSoporteGrafico = [
    'Acceso principal',
    'Acceso secundario',
    'Corredor vial principal',
    'Via interna representativa',
    'Interseccion relevante',
    'Anden o circulacion peatonal',
    'Paradero o punto de ascenso',
    'Ruta o flujo de transporte',
    'Equipamiento educativo',
    'Equipamiento en salud',
    'Equipamiento religioso',
    'Equipamiento deportivo',
    'Parque o zona verde',
    'Espacio publico',
    'Amoblamiento urbano',
    'Edificacion ancla',
    'Externalidad positiva',
    'Externalidad negativa',
    'Condicion ambiental',
    'Punto de riesgo',
    'Panoramica del sector',
];
$cseOpcionesSentidoToma = [
    'Frontal',
    'Panoramica',
    'Lateral',
    'Esquina a esquina',
    'Desde acceso',
    'Desde interior del sector',
    'Desde corredor principal',
    'Detalle puntual',
];
$cseOpcionesObservacionSoporteGrafico = [
    'Registrar estado fisico',
    'Registrar flujo vehicular',
    'Registrar flujo peatonal',
    'Registrar cobertura del entorno',
    'Registrar hito urbano',
    'Registrar equipamiento',
    'Registrar soporte de transporte',
    'Registrar externalidad positiva',
    'Registrar externalidad negativa',
    'Registrar condicion ambiental',
    'Registrar riesgo o afectacion',
    'Registrar lectura panoramica',
];
$cseFilasSoporteGrafico = ['1', '2', '3', '4', '5', '6', '7', '8'];
$cseOpcionesConclusionAptitud = [
    'Favorable para soporte de avaluos',
    'Favorable con validacion puntual',
    'Requiere validacion complementaria',
    'Lectura preliminar en construccion',
];
$cseOpcionesConclusionDinamica = [
    'Residencial consolidada',
    'Residencial con comercio de apoyo',
    'Mixta',
    'Comercial',
    'Institucional / dotacional',
    'Turistica',
    'En transformacion',
];
$cseOpcionesConclusionTendencia = [
    'Estable',
    'En consolidacion',
    'En renovacion',
    'Con presion de cambio de uso',
    'Con mejora progresiva',
    'Con afectaciones persistentes',
];
$cseTransporteSectorDefault = [
    'servicio_transporte_predominante' => 'Transporte publico colectivo',
    'cobertura_transporte_sector' => 'Cobertura funcional del sector',
    'tipos_transporte_identificados' => [],
    'infraestructura_transporte_identificada' => [],
    'detalle_tipos_transporte' => '',
    'rutas_transporte_masivo' => 'Si',
    'detalle_rutas_transporte' => '',
    'paraderos_transporte_masivo' => 'Si',
    'detalle_paraderos_transporte' => '',
    'infraestructura_vial_soporte' => 'Si',
    'detalle_infraestructura_vial' => '',
    'proyectos_infraestructura_vial' => 'Pendiente de validar',
    'detalle_proyectos_viales' => '',
    'observacion_transporte' => '',
    'comentario_transporte' => '',
];
$cseEdificacionesImportantesDefault = [
    'categorias_edificaciones' => [],
    'edificaciones_registro' => [],
    'edificaciones_ancla' => '',
    'observacion_edificaciones' => '',
    'comentario_edificaciones' => '',
];
$cseExternalidadesDefault = [
    'externalidades_positivas' => [],
    'externalidades_negativas' => [],
    'externalidades_registro' => [],
    'observacion_externalidades' => '',
    'comentario_externalidades' => '',
];
$cseSoporteGraficoDefault = [
    'soportes_fotograficos' => [],
    'observacion_soporte_grafico' => '',
    'comentario_soporte_grafico' => '',
];
$cseConclusionSectorialDefault = [
    'aptitud_sector_avaluo' => 'Favorable con validacion puntual',
    'dinamica_sectorial' => '',
    'tendencia_sector' => '',
    'fortalezas_sector' => '',
    'condicionantes_sector' => '',
    'recomendacion_analista' => '',
    'comentario_conclusion_sectorial' => '',
];
$cseConsideracionesGeneralesDefault = [
    'literal_a_localizacion' => '',
    'literal_b_vecindario' => '',
    'literal_c_accesibilidad' => '',
    'literal_d_actividad_constructora' => '',
    'literal_e_amenazas' => '',
    'literal_f_desarrollo' => '',
    'literal_g_servicios' => '',
    'literal_h_uso_suelo' => '',
    'comentario_consideraciones_generales' => '',
];
$cseImpresionDocumentoDefault = [
    'criterio_editorial' => '',
    'instruccion_analista' => '',
    'redaccion_apertura' => '',
    'redaccion_cierre' => '',
    'cap9_apertura' => '',
    'cap9_cierre' => '',
    'cap9_politica_avaluo' => '',
    'nota_calidad_impresion' => '',
    'numeral_adicional_codigo' => '',
    'numeral_adicional_titulo' => '',
    'numeral_adicional_alcance' => '',
];
$cseMatrizImpresionBase = [
    ['numeral' => '2.1', 'codigo' => '01', 'titulo' => 'Localizacion del sector', 'salida' => 'Ubicacion barrial, localidad, comuna, microsector y referencias espaciales del entorno.'],
    ['numeral' => '2.2', 'codigo' => '03', 'titulo' => 'Servicios publicos del sector', 'salida' => 'Cobertura y lectura general de servicios publicos y soporte operativo del sector.'],
    ['numeral' => '2.3', 'codigo' => '04', 'titulo' => 'Uso predominante', 'salida' => 'Uso dominante, usos complementarios y actividad economica del entorno.'],
    ['numeral' => '2.4', 'codigo' => '05', 'titulo' => 'Normatividad urbanistica del sector', 'salida' => 'Marco normativo, tratamiento, uso principal y restricciones sectoriales.'],
    ['numeral' => '2.5', 'codigo' => '06', 'titulo' => 'Vias y senalizacion vial', 'salida' => 'Lectura de accesibilidad, vias estructurantes y condiciones de senalizacion del sector.'],
    ['numeral' => '2.6', 'codigo' => '07', 'titulo' => 'Amoblamiento urbano', 'salida' => 'Inventario sectorial de amoblamiento, dotacion y apoyos funcionales del entorno.'],
    ['numeral' => '2.7', 'codigo' => '08', 'titulo' => 'Estratificacion socioeconomica', 'salida' => 'Estrato predominante, homogeneidad y transiciones del sector.'],
    ['numeral' => '2.8', 'codigo' => '09', 'titulo' => 'Legalidad de la construccion', 'salida' => 'Lectura prudente y general del patron edificatorio del sector.'],
    ['numeral' => '2.9', 'codigo' => '10', 'titulo' => 'Topografia', 'salida' => 'Condicion topografica y lectura tecnica del relieve del sector.'],
    ['numeral' => '2.10', 'codigo' => '11', 'titulo' => 'Servicio de transporte', 'salida' => 'Cobertura, modalidades e infraestructura de transporte y movilidad.'],
    ['numeral' => '2.11', 'codigo' => '12', 'titulo' => 'Edificaciones importantes', 'salida' => 'Hitos, equipamientos y edificaciones relevantes para la lectura urbana.'],
    ['numeral' => '2.12', 'codigo' => '13', 'titulo' => 'Externalidades', 'salida' => 'Factores positivos y negativos que inciden en la lectura del entorno.'],
    ['numeral' => '2.13', 'codigo' => '14', 'titulo' => 'Soporte grafico', 'salida' => 'Plan fotografico, anexos normativos y trazabilidad visual del sector.'],
    ['numeral' => '2.14', 'codigo' => '15', 'titulo' => 'Conclusion sectorial', 'salida' => 'Cierre ejecutivo de la lectura urbana del barrio como soporte para avaluos.'],
    ['numeral' => '2.15', 'codigo' => '16', 'titulo' => 'Consideraciones generales del sector', 'salida' => 'Traduccion final de la ficha al lenguaje tecnico del entregable.'],
];
$cseMatrizCap9Base = [
    ['numeral' => '9.1.1', 'campo' => 'literal_a_localizacion', 'titulo' => 'Con relación a su localización', 'fuente' => '16 - Consideraciones generales del sector / Literal A'],
    ['numeral' => '9.1.2', 'campo' => 'literal_b_vecindario', 'titulo' => 'Con relación al vecindario', 'fuente' => '16 - Consideraciones generales del sector / Literal B'],
    ['numeral' => '9.1.3', 'campo' => 'literal_c_accesibilidad', 'titulo' => 'Con relación a accesibilidad', 'fuente' => '16 - Consideraciones generales del sector / Literal C'],
    ['numeral' => '9.1.4', 'campo' => 'literal_d_actividad_constructora', 'titulo' => 'Con relación a la actividad constructora', 'fuente' => '16 - Consideraciones generales del sector / Literal D'],
    ['numeral' => '9.1.5', 'campo' => 'literal_e_amenazas', 'titulo' => 'Con relación a inundaciones, deslizamientos, etc.', 'fuente' => '16 - Consideraciones generales del sector / Literal E'],
    ['numeral' => '9.1.6', 'campo' => 'literal_f_desarrollo', 'titulo' => 'Con relación al desarrollo', 'fuente' => '16 - Consideraciones generales del sector / Literal F'],
    ['numeral' => '9.1.7', 'campo' => 'literal_g_servicios', 'titulo' => 'Disponibilidad de servicios', 'fuente' => '16 - Consideraciones generales del sector / Literal G'],
    ['numeral' => '9.1.8', 'campo' => 'literal_h_uso_suelo', 'titulo' => 'Uso del suelo', 'fuente' => '16 - Consideraciones generales del sector / Literal H'],
];
$cseAnexarValorSiFalta = static function (array $opciones, $valor): array {
    $valor = trim((string)$valor);
    if ($valor !== '' && !in_array($valor, $opciones, true)) {
        $opciones[] = $valor;
    }
    return $opciones;
};
$cseNormalizarListaUsos = static function ($valor): array {
    if (is_array($valor)) {
        $items = $valor;
    } else {
        $items = preg_split('/\s*[;,|]\s*|\s*\/\s*/', trim((string)$valor)) ?: [];
    }
    $items = array_values(array_filter(array_map(static fn($item) => trim((string)$item), $items), static fn($item) => $item !== ''));
    return array_slice(array_unique($items), 0, 3);
};
$cseNormalizarListaTextoLibre = static function ($valor): array {
    if (is_array($valor)) {
        $items = $valor;
    } else {
        $items = preg_split('/\s*[;,|]\s*|\s*\/\s*/', trim((string)$valor)) ?: [];
    }
    return array_values(array_filter(array_map(static fn($item) => trim((string)$item), $items), static fn($item) => $item !== ''));
};

$validacionesCampo = [
    'Uso predominante observado del entorno',
    'Estado y funcionalidad de vias de acceso',
    'Accesibilidad peatonal y vehicular',
    'Movilidad y transporte observable',
    'Infraestructura urbana visible',
    'Equipamientos y servicios del entorno inmediato',
    'Condiciones ambientales observables',
    'Riesgos o afectaciones visibles',
    'Externalidades positivas',
    'Externalidades negativas',
    'Dinamica comercial o residencial observable',
    'Registro fotografico y ubicacion de evidencias',
];

$fasesImplementacion = [
    'Crear el submenu Caracterizacion del Sector y Entorno dentro de Gestion Valuatoria.',
    'Crear la pantalla Banco de Fichas Sectoriales de Cartagena.',
    'Crear la tabla maestra de barrios y sus controles de estado y version.',
    'Crear la plantilla unica de ficha barrial con los titulos definidos.',
    'Crear el registro piloto Crespo, sin desarrollar aun sus contenidos.',
    'Preparar el vinculo para que un avaluo seleccione barrio e incorpore ficha validada.',
    'Investigar y aprobar el contenido tecnico de Crespo antes de replicar otros barrios.',
];
?>

<style>
.cse-shell{--cse-blue:#173f82;--cse-line:#c9d7f0;--cse-soft:#eef5ff;--cse-ink:#26415f;color:#223a61}.cse-header{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;margin-bottom:24px}.cse-eyebrow{margin:0 0 8px;font-size:.8rem;text-transform:uppercase;letter-spacing:.08em;font-weight:700;color:var(--cse-blue)}.cse-lead{max-width:980px;color:#506886}.cse-status-panel,.cse-mini-badges,.cse-tabs,.cse-form-actions{display:flex;flex-wrap:wrap;gap:10px}.cse-status-panel,.cse-mini-badges{justify-content:flex-end}.cse-status-pill,.cse-mini-pill,.cse-tab{border:1px solid var(--cse-line);background:#fff;color:var(--cse-blue);border-radius:999px;padding:8px 14px;font-weight:700}.cse-tab{padding:10px 16px}.cse-tab.is-active{background:var(--cse-blue);color:#fff;border-color:var(--cse-blue)}.cse-warning,.cse-note{border:1px solid var(--cse-line);background:var(--cse-soft);color:var(--cse-ink);border-radius:20px;padding:16px 18px}.cse-grid-top,.cse-kpi-row{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}.cse-two-col,.cse-meta{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.cse-panel,.cse-hero-card,.cse-box,.cse-kpi,.cse-validate-card{border:1px solid var(--cse-line);background:#fff;border-radius:22px;padding:18px;box-shadow:0 16px 44px rgba(23,63,130,.06)}.cse-panel{border-radius:26px;background:linear-gradient(180deg,#fff 0%,#f8fbff 100%);padding:22px;box-shadow:0 18px 54px rgba(23,63,130,.07)}.cse-panel[hidden]{display:none!important}.cse-panel-head{display:flex;justify-content:space-between;align-items:flex-start;gap:18px;margin-bottom:18px}.cse-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.cse-form-span,.cse-form-actions{grid-column:1/-1}.cse-table-wrap{border:1px solid var(--cse-line);border-radius:20px;overflow:auto;background:#fff}.cse-table{margin-bottom:0}.cse-table thead th{background:#8ea5d6;color:#fff;border-color:#6f8cc7;vertical-align:middle;white-space:nowrap}.cse-table tbody td{color:#284363;vertical-align:top}.cse-meta{margin:0}.cse-meta div{border:1px solid var(--cse-line);border-radius:16px;padding:12px;background:#f8fbff}.cse-meta dt{margin:0 0 4px;font-size:.78rem;text-transform:uppercase;color:#587198}.cse-meta dd{margin:0;color:#223a61;font-weight:600}.cse-autosave-pill{display:inline-flex;align-items:center;border-radius:999px;padding:6px 12px;font-size:.88rem;font-weight:700;border:1px solid var(--cse-line);background:#fff;color:#35506f}.cse-autosave-pill.is-saving{color:#1d4ed8;border-color:#b9d0ff;background:#edf4ff}.cse-autosave-pill.is-saved{color:#166534;border-color:#9dd8b2;background:#effcf3}.cse-autosave-pill.is-error{color:#b42318;border-color:#f1b0a7;background:#fff1ef}@media(max-width:1200px){.cse-grid-top,.cse-kpi-row,.cse-two-col,.cse-form-grid{grid-template-columns:1fr 1fr}}@media(max-width:900px){.cse-header,.cse-panel-head{flex-direction:column}.cse-grid-top,.cse-kpi-row,.cse-two-col,.cse-form-grid,.cse-meta{grid-template-columns:1fr}}
</style>

<style>
.cse-shell{max-width:1560px;margin:0 auto;padding-left:12px;padding-right:12px}.cse-shell--empty{padding-top:4px}.cse-shell--empty .cse-header{border:1px solid #d7e4fb;border-radius:28px;background:linear-gradient(135deg,#f7fbff 0%,#eef5ff 55%,#fff 100%);padding:24px;box-shadow:0 18px 54px rgba(23,63,130,.08)}.cse-barrio-picker{position:relative}.cse-barrio-searchbox{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px}.cse-barrio-input{min-height:44px!important;border-radius:14px!important;border:1px solid #b9cbee!important;padding:10px 12px!important;box-shadow:0 8px 20px rgba(23,63,130,.06)!important}.cse-barrio-searchbox .btn,.cse-form-actions .btn{border-radius:14px!important;padding:9px 14px!important;font-weight:700!important}.cse-form-actions .btn-primary{background:#173f82!important;border-color:#173f82!important;color:#fff!important}.cse-barrio-results{position:absolute;z-index:30;top:calc(100% + 8px);left:0;right:0;max-height:280px;overflow:auto;border:1px solid #bfd0ef;border-radius:18px;background:#fff;box-shadow:0 24px 60px rgba(15,42,82,.18);padding:8px}.cse-barrio-option{width:100%;display:flex;align-items:center;border:0;border-radius:12px;background:#fff;color:#163763;padding:10px 12px;font-weight:700;text-align:left}.cse-barrio-option:hover,.cse-barrio-option:focus{background:#eef5ff;outline:0}.cse-barrio-empty{padding:12px;color:#64748b;font-weight:600}@media(max-width:700px){.cse-barrio-searchbox{grid-template-columns:1fr}.cse-shell{padding-left:6px;padding-right:6px}.cse-shell--empty .cse-header{padding:18px}}
</style>

<section class="container-fluid cse-shell<?= $barrioActivoId === '' ? ' cse-shell--empty' : '' ?>">
    <div class="cse-header">
        <div>
            <p class="cse-eyebrow">Gestion Valuatoria</p>
            <h1 class="mb-2"><?= e($tituloVista) ?></h1>
            <p class="cse-lead mb-0">
                Banco de Fichas Sectoriales de Cartagena. Este submodulo no cambia la presentacion del informe de avaluos:
                construye la base maestra por barrio que despues nutrira automaticamente los capitulos sectoriales del expediente.
            </p>
        </div>
        <div class="cse-status-panel">
            <span class="cse-status-pill">Submenu aprobado</span>
            <span class="cse-status-pill">Piloto: Crespo</span>
            <span class="cse-status-pill">Alcance V1: estructura funcional</span>
        </div>
    </div>

    <div class="cse-warning mb-4">
        <strong>Instruccion de alcance:</strong>
        En esta etapa solo construimos la arquitectura del banco de fichas, sus secciones, vinculos y controles.
        No se redacta aun la caracterizacion tecnica de Crespo ni se diligencia informacion sectorial definitiva.
    </div>

    <?php if ($flashExito): ?>
        <div class="alert alert-success shadow-sm" role="alert"><?= e($flashExito) ?></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger shadow-sm" role="alert"><?= e($flashError) ?></div>
    <?php endif; ?>

    <div class="cse-grid-top mb-4">
        <article class="cse-hero-card">
            <h2 class="h5 mb-2">Idea central</h2>
            <p class="mb-0">
                Se construye una <strong>ficha sectorial por barrio</strong>. Cuando un avaluo identifique el barrio del inmueble,
                el sistema podra traer la ficha validada vigente sin rehacer toda la investigacion desde cero.
            </p>
        </article>
        <article class="cse-hero-card">
            <h2 class="h5 mb-2">Control indispensable</h2>
            <p class="mb-0">
                Una ficha actualizada nunca debe modificar automaticamente un avaluo historico. Cada expediente debe conservar
                la <strong>version o instantanea</strong> utilizada en la fecha del informe.
            </p>
        </article>
        <article class="cse-hero-card">
            <h2 class="h5 mb-2">Relacion con el modulo de avaluos</h2>
            <p class="mb-0">
                Este banco prepara informacion para el avaluo, pero <strong>no sustituye</strong> la validacion puntual del analista
                ni cambia la metodologia del entregable ya definida en Avaluos Urbanos.
            </p>
        </article>
    </div>

    <div class="cse-tabs mb-4" role="tablist" aria-label="Submenu interno del banco sectorial">
        <?php foreach ($submenus as $index => $tab): ?>
            <?php $esActiva = $tab['id'] === $tabActivo || ($index === 0 && !in_array($tabActivo, array_column($submenus, 'id'), true)); ?>
            <button
                type="button"
                class="cse-tab<?= $esActiva ? ' is-active' : '' ?>"
                data-cse-tab="<?= e($tab['id']) ?>"
                aria-selected="<?= $esActiva ? 'true' : 'false' ?>"
            ><?= e($tab['label']) ?></button>
        <?php endforeach; ?>
    </div>
    <script>
    (function(){
        var cseBarriosDisponibles = <?= json_encode($cseNombresBarrios, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR) ?: '[]' ?>;
        function setGroupActive(buttonSelector, panelSelector, buttonAttr, panelAttr, id){
            document.querySelectorAll(buttonSelector).forEach(function(button){
                var active = button.getAttribute(buttonAttr) === id;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            document.querySelectorAll(panelSelector).forEach(function(panel){
                var active = panel.getAttribute(panelAttr) === id;
                panel.classList.toggle('is-active', active);
                panel.hidden = !active;
            });
        }
        document.addEventListener('click', function(event){
            var tab = event.target.closest('[data-cse-tab]');
            if(tab){
                event.preventDefault();
                setGroupActive('[data-cse-tab]', '[data-cse-panel]', 'data-cse-tab', 'data-cse-panel', tab.getAttribute('data-cse-tab'));
                return;
            }
            var subtab = event.target.closest('[data-cse-subtab]');
            if(subtab){
                event.preventDefault();
                setGroupActive('[data-cse-subtab]', '[data-cse-subpanel]', 'data-cse-subtab', 'data-cse-subpanel', subtab.getAttribute('data-cse-subtab'));
                return;
            }
            var printTab = event.target.closest('[data-cse-print-tab]');
            if(printTab){
                event.preventDefault();
                setGroupActive('[data-cse-print-tab]', '[data-cse-print-panel]', 'data-cse-print-tab', 'data-cse-print-panel', printTab.getAttribute('data-cse-print-tab'));
            }
        });
        function normalizarBarrio(valor){
            return String(valor || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
        }
        function initBarrioPicker(){
            var picker = document.querySelector('[data-cse-barrio-picker]');
            if(!picker || picker.dataset.bound === '1') return;
            var input = picker.querySelector('[data-cse-barrio-input]');
            var results = picker.querySelector('[data-cse-barrio-results]');
            var clear = picker.querySelector('[data-cse-barrio-clear]');
            if(!input || !results) return;
            picker.dataset.bound = '1';
            function hide(){ results.hidden = true; }
            function render(){
                var q = normalizarBarrio(input.value);
                var matches = cseBarriosDisponibles.filter(function(nombre){
                    return !q || normalizarBarrio(nombre).indexOf(q) !== -1;
                }).slice(0, 18);
                results.innerHTML = '';
                if(!matches.length){
                    var empty = document.createElement('div');
                    empty.className = 'cse-barrio-empty';
                    empty.textContent = 'No hay barrios que coincidan con la busqueda.';
                    results.appendChild(empty);
                    results.hidden = false;
                    return;
                }
                matches.forEach(function(nombre){
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'cse-barrio-option';
                    btn.textContent = nombre;
                    btn.addEventListener('click', function(){
                        input.value = nombre;
                        hide();
                        input.focus();
                    });
                    results.appendChild(btn);
                });
                results.hidden = false;
            }
            input.addEventListener('focus', render);
            input.addEventListener('input', render);
            input.addEventListener('keydown', function(event){
                if(event.key === 'Escape') hide();
                if(event.key === 'ArrowDown'){
                    var first = results.querySelector('.cse-barrio-option');
                    if(first){ event.preventDefault(); first.focus(); }
                }
            });
            if(clear){
                clear.addEventListener('click', function(){
                    input.value = '';
                    render();
                    input.focus();
                });
            }
            document.addEventListener('click', function(event){
                if(!picker.contains(event.target)) hide();
            });
        }
        if(document.readyState === 'loading'){
            document.addEventListener('DOMContentLoaded', initBarrioPicker);
        }else{
            initBarrioPicker();
        }
    })();
    </script>

    <div class="cse-panel<?= $tabActivo === 'cse1' || !in_array($tabActivo, array_column($submenus, 'id'), true) ? ' is-active' : '' ?>" data-cse-panel="cse1"<?= $tabActivo !== 'cse1' && in_array($tabActivo, array_column($submenus, 'id'), true) ? ' hidden' : '' ?>>
        <div class="cse-panel-head">
            <div>
                <h2 class="h4 mb-1">Banco de Fichas Sectoriales de Cartagena</h2>
                <p class="text-secondary mb-0">Pantalla principal para administrar el listado maestro de barrios, su estado de desarrollo y su disponibilidad para futuros avaluos.</p>
            </div>
            <div class="cse-mini-badges">
                <span class="cse-mini-pill">Unidad de trabajo: Ficha Sectorial del Barrio</span>
                <span class="cse-mini-pill">Barrio activo: <?= e($nombreBarrioActivo !== '' ? $nombreBarrioActivo : 'Ninguno') ?></span>
            </div>
        </div>

        <div class="cse-two-col mb-4">
            <article class="cse-box">
                <h3 class="h6 mb-3">Buscar y abrir barrio</h3>
                <p class="text-secondary mb-3">Esta es la ruta principal. Escribes o seleccionas el barrio y el sistema abre directamente su ficha con localidad, UCG y controles ya preparados.</p>
                <form method="get" action="index.php" class="cse-form-grid">
                    <input type="hidden" name="ruta" value="valuatoria-caracterizacion-sector-entorno">
                    <input type="hidden" name="cse_tab" value="cse2">
                    <div class="cse-form-span cse-barrio-picker" data-cse-barrio-picker>
                        <label class="form-label" for="cse-buscar-barrio">Barrio</label>
                        <div class="cse-barrio-searchbox">
                            <input class="form-control cse-barrio-input" type="text" name="barrio" id="cse-buscar-barrio" value="" placeholder="Busca por nombre del barrio" autocomplete="off" required data-cse-barrio-input>
                            <button type="button" class="btn btn-outline-secondary" data-cse-barrio-clear>Limpiar</button>
                        </div>
                        <div class="cse-barrio-results" data-cse-barrio-results hidden></div>
                        <small class="text-secondary d-block mt-2">Escribe al menos una letra o abre la lista para seleccionar un barrio sin salir de esta pantalla.</small>
                    </div>
                    <div class="cse-form-actions">
                        <button type="submit" class="btn btn-primary">Abrir ficha del barrio</button>
                        <?php if ($nombreBarrioActivo !== ''): ?>
                            <a class="btn btn-outline-secondary" href="<?= e(ruta_url('valuatoria-caracterizacion-sector-entorno', ['cse_tab' => 'cse1'])) ?>">Cerrar ficha activa</a>
                        <?php endif; ?>
                    </div>
                </form>
            </article>
            <article class="cse-box">
                <h3 class="h6 mb-3">Como funciona ahora</h3>
                <ol class="cse-seq">
                    <li>El banco ya trae la <strong>base local de barrios de Cartagena</strong> con barrio, UCG y localidad.</li>
                    <li>Usa <strong>Abrir ficha</strong> para trabajar el barrio que necesites.</li>
                    <li>La caja de busqueda reemplaza la necesidad de recorrer una tabla larga a pie.</li>
                    <li>Si un registro falla, ahora veras el mensaje exacto arriba de la pantalla.</li>
                    <li>La columna de <strong>codigo oficial de fuente</strong> queda preparada, pero solo se llenara cuando conectemos una fuente real que lo entregue.</li>
                </ol>
            </article>
        </div>

        <div class="cse-box mb-4">
            <h3 class="h6 mb-3">Barrio seleccionado</h3>
            <?php if ($nombreBarrioActivo !== ''): ?>
                <div class="cse-inline-help mb-3">Si ves un barrio aqui, es porque la URL actual todavia tiene una ficha abierta. Usa <strong>Cerrar ficha activa</strong> para volver al estado sin seleccion.</div>
            <?php endif; ?>
            <dl class="cse-meta">
                <div><dt>Barrio</dt><dd><?= e($nombreBarrioActivo !== '' ? $nombreBarrioActivo : 'Ninguno seleccionado') ?></dd></div>
                <div><dt>Codigo oficial de fuente</dt><dd><?= e($cseValor($fichaPiloto, 'codigo_barrio_oficial', 'Pendiente de conectar fuente oficial')) ?></dd></div>
                <div><dt>Consecutivo fuente</dt><dd><?= e($cseValor($fichaPiloto, 'consecutivo_fuente')) ?></dd></div>
                <div><dt>gId fuente</dt><dd><?= e($cseValor($fichaPiloto, 'gid_fuente')) ?></dd></div>
                <div><dt>cod_ucg fuente</dt><dd><?= e($cseValor($fichaPiloto, 'cod_ucg_fuente')) ?></dd></div>
                <div><dt>Localidad</dt><dd><?= e($cseValor($fichaPiloto, 'localidad')) ?></dd></div>
                <div><dt>UCG / Comuna</dt><dd><?= e($cseValor($fichaPiloto, 'ucg')) ?></dd></div>
                <div><dt>Fuente base</dt><dd><?= e($cseValor($fichaPiloto, 'origen_ultima_sincronizacion')) ?></dd></div>
                <div><dt>Fecha de fuente</dt><dd><?= e($cseValor($fichaPiloto, 'ultima_sincronizacion_fuentes')) ?></dd></div>
            </dl>
        </div>

        <div class="cse-kpi-row">
            <article class="cse-kpi">
                <span class="cse-kpi-label">Tabla maestra de barrios</span>
                <strong><?= e((string)count($maestraBarrios)) ?> registro<?= count($maestraBarrios) === 1 ? '' : 's' ?></strong>
                <small>Lista oficial lista para crecer barrio por barrio.</small>
            </article>
            <article class="cse-kpi">
                <span class="cse-kpi-label">Ficha piloto</span>
                <strong><?= e($nombreBarrioActivo !== '' ? $nombreBarrioActivo : 'Sin barrio abierto') ?></strong>
                <small>El banco queda en blanco hasta que selecciones un barrio.</small>
            </article>
            <article class="cse-kpi">
                <span class="cse-kpi-label">Automatizacion preparada</span>
                <strong><?= e((string)count(array_filter($maestraBarrios, static fn($r): bool => strtoupper((string)($r['automatizacion_habilitada'] ?? 'NO')) === 'SI'))) ?> barrio(s)</strong>
                <small>Con campo de ultima sincronizacion y fecha para fuentes externas.</small>
            </article>
        </div>

        <div class="table-responsive cse-table-wrap">
            <details class="cse-details">
                <summary>Ver listado completo de barrios</summary>
                <div class="table-responsive mt-3">
                    <table class="table table-sm align-middle cse-table">
                        <thead>
                            <tr>
                                <th>Codigo oficial de fuente</th>
                                <th>Consecutivo fuente</th>
                                <th>gId fuente</th>
                                <th>cod_ucg fuente</th>
                                <th>Nombre oficial del barrio</th>
                                <th>Localidad</th>
                                <th>UCG</th>
                                <th>Estado de ficha</th>
                                <th>Version vigente</th>
                                <th>% completado</th>
                                <th>Confianza</th>
                                <th>Fecha de ultima actualizacion</th>
                                <th>Ultima sincronizacion de fuentes</th>
                                <th>Origen de sincronizacion</th>
                                <th>Automatizacion</th>
                                <th>Responsable tecnico</th>
                                <th>Disponibilidad para avaluos</th>
                                <th>Accion</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($maestraBarrios as $row): ?>
                                <tr>
                                    <td><?= e($cseValor($row, 'codigo_barrio_oficial')) ?></td>
                                    <td><?= e($cseValor($row, 'consecutivo_fuente')) ?></td>
                                    <td><?= e($cseValor($row, 'gid_fuente')) ?></td>
                                    <td><?= e($cseValor($row, 'cod_ucg_fuente')) ?></td>
                                    <td><strong><?= e((string)($row['nombre_oficial_barrio'] ?? '')) ?></strong></td>
                                    <td><?= e((string)($row['localidad'] ?? '')) ?></td>
                                    <td><?= e((string)($row['ucg'] ?? '')) ?></td>
                                    <td><span class="cse-badge-state is-build"><?= e((string)($row['estado_ficha'] ?? 'Pendiente')) ?></span></td>
                                    <td><?= e((string)($row['version_vigente'] ?? '0.1')) ?></td>
                                    <td><?= e((string)($row['cse_porcentaje_completo'] ?? 0)) ?>%</td>
                                    <td><span class="cse-trust-pill is-<?= strtolower((string)($row['cse_confianza_nivel'] ?? 'rojo')) ?>"><?= e((string)($row['cse_confianza_nivel'] ?? 'ROJO')) ?></span></td>
                                    <td><?= e($cseValor($row, 'fecha_ultima_actualizacion')) ?></td>
                                    <td><?= e($cseValor($row, 'ultima_sincronizacion_fuentes')) ?></td>
                                    <td><?= e($cseValor($row, 'origen_ultima_sincronizacion', 'Pendiente de configurar')) ?></td>
                                    <td><?= strtoupper((string)($row['automatizacion_habilitada'] ?? 'NO')) === 'SI' ? 'Preparada' : 'Manual' ?></td>
                                    <td><?= e($cseValor($row, 'responsable_tecnico', 'Pendiente de asignar')) ?></td>
                                    <td><?= strtoupper((string)($row['disponibilidad_avaluos'] ?? 'NO')) === 'SI' ? 'Habilitada' : 'No habilitada' ?></td>
                                    <td>
                                        <a class="btn btn-sm btn-outline-primary" href="<?= e(ruta_url('valuatoria-caracterizacion-sector-entorno', ['barrio' => (string)($row['nombre_oficial_barrio'] ?? ''), 'cse_tab' => 'cse2'])) ?>">
                                            Abrir ficha
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        </div>
    </div>

    <div class="cse-panel<?= $tabActivo === 'cse2' ? ' is-active' : '' ?>" data-cse-panel="cse2"<?= $tabActivo !== 'cse2' ? ' hidden' : '' ?>>
        <div class="cse-panel-head">
            <div>
                <h2 class="h4 mb-1">Ficha sectorial del barrio: <?= e($nombreBarrioActivo !== '' ? $nombreBarrioActivo : 'sin seleccionar') ?></h2>
                <p class="text-secondary mb-0">Plantilla unica de ficha barrial. En esta version solo se construyen titulos, controles y puntos de llenado futuro.</p>
            </div>
            <div class="cse-mini-badges">
                <span class="cse-mini-pill">ID barrio: <?= e($barrioActivoId !== '' ? $barrioActivoId : 'Pendiente') ?></span>
                <span class="cse-mini-pill">Estado: <?= e((string)($fichaPiloto['estado_ficha'] ?? 'Pendiente')) ?></span>
                <span class="cse-mini-pill">Version: <?= e((string)($fichaPiloto['version_vigente'] ?? '0.1')) ?></span>
                <?php if ($barrioActivoId !== ''): ?>
                    <span class="cse-trust-pill is-<?= strtolower((string)($semaforoActivo['nivel'] ?? 'rojo')) ?>"><?= e((string)($semaforoActivo['nivel'] ?? 'ROJO')) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($barrioActivoId === ''): ?>
            <div class="alert alert-info">Selecciona un barrio desde el Banco de fichas para abrir su contenido. El sistema ya no abre uno por defecto.</div>
        <?php else: ?>
        <div class="cse-box cse-box-soft mb-3">
            <strong>Semaforo de confianza:</strong>
            <span class="cse-trust-pill is-<?= strtolower((string)($semaforoActivo['nivel'] ?? 'rojo')) ?>"><?= e((string)($semaforoActivo['nivel'] ?? 'ROJO')) ?></span>
            <span class="d-block text-secondary mt-2"><?= e((string)($semaforoActivo['texto'] ?? 'Pendiente de validar')) ?></span>
            <div class="cse-section-flags mt-2">
                <span class="cse-flag">Cartografia: <?= e((string)($semaforoActivo['cartografia'] ?? 'PENDIENTE')) ?></span>
                <span class="cse-flag">Coordenadas: <?= e((string)($semaforoActivo['coordenadas'] ?? 'PENDIENTE')) ?></span>
            </div>
        </div>
        <div class="cse-two-col">
            <article class="cse-box">
                <h3 class="h6 mb-3">Metadatos de la ficha</h3>
                <dl class="cse-meta">
                    <div><dt>Barrio</dt><dd><?= e((string)($fichaPiloto['nombre_oficial_barrio'] ?? 'Crespo')) ?></dd></div>
                    <div><dt>Estado</dt><dd><?= e((string)($fichaPiloto['estado_ficha'] ?? 'En construccion')) ?></dd></div>
                    <div><dt>Version vigente</dt><dd><?= e((string)($fichaPiloto['version_vigente'] ?? '0.1')) ?></dd></div>
                    <div><dt>Fecha de actualizacion</dt><dd><?= e($cseValor($fichaPiloto, 'fecha_ultima_actualizacion')) ?></dd></div>
                    <div><dt>Responsable tecnico</dt><dd><?= e($cseValor($fichaPiloto, 'responsable_tecnico')) ?></dd></div>
                    <div><dt>Disponible para avaluos</dt><dd><?= strtoupper((string)($fichaPiloto['disponibilidad_avaluos'] ?? 'NO')) === 'SI' ? 'Si' : 'No, hasta validar estructura y fuentes' ?></dd></div>
                </dl>
            </article>
            <article class="cse-box">
                <h3 class="h6 mb-3">Logica operativa del banco</h3>
                <ol class="cse-seq">
                    <li>Tabla maestra de barrios</li>
                    <li>Ficha estructurada, versionada y soportada</li>
                    <li>Seleccion del barrio dentro del avaluo</li>
                    <li>Llamado de la ficha validada vigente</li>
                    <li>Validacion puntual del analista</li>
                    <li>Trazabilidad de la version usada en el expediente</li>
                </ol>
            </article>
        </div>

        <div class="cse-box mb-3">
            <div class="cse-section-flags">
                <span class="cse-flag">Las secciones 01 y 02 se abren automaticas al cargar el barrio.</span>
                <span class="cse-flag">Si cambias de barrio, vuelve a entrar con "Abrir ficha" para refrescar su base automatica.</span>
            </div>
        </div>

        <?php $seccionActiva = $cseNormalizarCodigoSeccion($_GET['cse_seccion'] ?? '01'); ?>
        <div class="cse-subtabs" role="tablist" aria-label="Secciones de la ficha barrial">
            <?php foreach ($seccionesFicha as $codigoBtn => $tituloBtn): ?>
                <?php $codigoBtn = $cseNormalizarCodigoSeccion($codigoBtn); ?>
                <button type="button"
                        class="cse-subtab<?= $codigoBtn === $seccionActiva ? ' is-active' : '' ?>"
                        data-cse-subtab="<?= e($codigoBtn) ?>"
                        aria-selected="<?= $codigoBtn === $seccionActiva ? 'true' : 'false' ?>">
                    <span class="cse-acc-code"><?= e($codigoBtn) ?></span>
                    <span><?= e($tituloBtn) ?></span>
                </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="cse-section-panes">
            <?php
            $catalogoSecciones = [];
            foreach ($seccionesPiloto as $row) {
                $catalogoSecciones[$cseNormalizarCodigoSeccion($row['codigo_seccion'] ?? '')] = $row;
            }
            foreach ($seccionesFicha as $codigo => $tituloSeccion):
                $codigo = $cseNormalizarCodigoSeccion($codigo);
                $secDb = $catalogoSecciones[$codigo] ?? [];
                $datosEstructurados = [];
                $datosJson = trim((string)($secDb['datos_estructurados_json'] ?? ''));
                if ($datosJson !== '') {
                    $tmpDatos = json_decode($datosJson, true);
                    if (is_array($tmpDatos)) {
                        $datosEstructurados = $cseNormalizarDatosTexto($tmpDatos);
                    }
                }
                if ($codigo === '01') {
                    $barrioMeta = strtoupper(trim((string)($datosEstructurados['barrio'] ?? ($fichaPiloto['nombre_oficial_barrio'] ?? ''))));
                    if ($barrioMeta === 'CRESPO') {
                        if (trim((string)($datosEstructurados['norte'] ?? '')) === '') {
                            $datosEstructurados['norte'] = 'Avenida Santander.';
                        }
                        if (trim((string)($datosEstructurados['sur'] ?? '')) === '') {
                            $datosEstructurados['sur'] = 'Calle 70 y sectores de Cabrero y Marbella.';
                        }
                        if (trim((string)($datosEstructurados['este'] ?? '')) === '') {
                            $datosEstructurados['este'] = 'Cienaga de la Virgen.';
                        }
                        if (trim((string)($datosEstructurados['oeste'] ?? '')) === '') {
                            $datosEstructurados['oeste'] = 'Mar Caribe.';
                        }
                        if (trim((string)($datosEstructurados['mapa_delimitacion_url'] ?? '')) === '') {
                            $datosEstructurados['mapa_delimitacion_url'] = 'https://midas.cartagena.gov.co/';
                        }
                        if (trim((string)($datosEstructurados['delimitacion_source'] ?? '')) === '') {
                            $datosEstructurados['delimitacion_source'] = 'MIDAS - Mapa Interactivo Digital de Asuntos del Suelo (Geoportal Cartagena), citado en Avaluo IPARNC-01-0444.2 de la ANI.';
                        }
                    }
                    $datos02Merge = [];
                    $datos02MergeJson = trim((string)($catalogoSecciones['02']['datos_estructurados_json'] ?? ''));
                    if ($datos02MergeJson !== '') {
                        $tmp02Merge = json_decode($datos02MergeJson, true);
                        if (is_array($tmp02Merge)) {
                            $datos02Merge = $cseNormalizarDatosTexto($tmp02Merge);
                        }
                    }
                    foreach ([
                        'imagen_satelital_url',
                        'area_hectareas',
                        'perimetro_metros',
                        'figura_delimitacion_url',
                        'figura_satelital_url',
                        'pie_figura_delimitacion',
                        'pie_figura_satelital',
                    ] as $campoFusion) {
                        if ($cseTexto($datosEstructurados[$campoFusion] ?? '') === '' && $cseTexto($datos02Merge[$campoFusion] ?? '') !== '') {
                            $datosEstructurados[$campoFusion] = $cseTexto($datos02Merge[$campoFusion] ?? '');
                        }
                    }
                }
                if ($codigo === '03') {
                    $barrioMeta03 = strtoupper(trim((string)($datosEstructurados['barrio'] ?? ($fichaPiloto['nombre_oficial_barrio'] ?? ''))));
                    if ($barrioMeta03 === 'CRESPO') {
                        foreach ($cseServiciosSectorDefault as $k => $v) {
                            if (trim((string)($datosEstructurados[$k] ?? '')) === '') {
                                $datosEstructurados[$k] = $v;
                            }
                        }
                    }
                }
                if ($codigo === '04') {
                    $barrioMeta04 = strtoupper(trim((string)($datosEstructurados['barrio'] ?? ($fichaPiloto['nombre_oficial_barrio'] ?? ''))));
                    if (in_array($barrioMeta04, ['CRESPO', 'PIE DE LA POPA'], true)) {
                        foreach ($cseUsoPredominanteDefault as $k => $v) {
                            if (trim((string)($datosEstructurados[$k] ?? '')) === '') {
                                if ($barrioMeta04 === 'PIE DE LA POPA') {
                                    $piePopaDefaults = [
                                        'descripcion_general_sector' => 'En el sector predomina el uso residencial, complementado por comercio de apoyo, servicios e infraestructura institucional cercana.',
                                        'uso_predominante' => 'Residencial',
                                        'usos_complementarios' => '1) Comercial; 2) Institucional / dotacional; 3) Mixto',
                                        'actividad_economica_predominante' => 'Servicios',
                                        'fuente_uso_predominante' => 'Lectura sectorial del analista y contraste con entorno observado.',
                                    ];
                                    $datosEstructurados[$k] = $piePopaDefaults[$k] ?? $v;
                                } else {
                                    $datosEstructurados[$k] = $v;
                                }
                            }
                        }
                    }
                    if ($barrioMeta04 === 'MAMONAL') {
                        $datosEstructurados['descripcion_general_sector'] = 'En el sector predomina un uso mixto con fuerte componente industrial y comercial, complementado por presencia portuaria/logistica y por una franja residencial secundaria identificada en la lectura MIDAS.';
                        $datosEstructurados['uso_predominante'] = 'Mixto';
                        $datosEstructurados['uso_complementario_1'] = 'Portuario';
                        $datosEstructurados['uso_complementario_2'] = 'Residencial';
                        $datosEstructurados['uso_complementario_3'] = 'Comercial';
                        $datosEstructurados['usos_complementarios'] = '1) Portuario; 2) Residencial; 3) Comercial';
                        $datosEstructurados['actividad_economica_predominante'] = 'Industrial';
                        $datosEstructurados['fuente_uso_predominante'] = 'Base automatica del sistema';
                    }
                }
                if ($codigo === '05') {
                    $normatividadBarrioActiva = array_merge($cseNormatividadSectorDefault, $cseNormatividadDefaultsBarrioActivo);
                    foreach ($normatividadBarrioActiva as $k => $v) {
                        if (trim((string)($datosEstructurados[$k] ?? '')) === '') {
                            $datosEstructurados[$k] = $v;
                        }
                    }
                }
                $ucgBarrioActivo = trim((string)($fichaPiloto['ucg'] ?? ''));
                if (($datosEstructurados['barrio'] ?? '') === '') {
                    $datosEstructurados['barrio'] = (string)($fichaPiloto['nombre_oficial_barrio'] ?? '');
                }
                if (($datosEstructurados['localidad'] ?? '') === '') {
                    $datosEstructurados['localidad'] = (string)($fichaPiloto['localidad'] ?? '');
                }
                if (($datosEstructurados['comuna'] ?? '') === '' && $ucgBarrioActivo !== '') {
                    $datosEstructurados['comuna'] = 'UCG ' . preg_replace('/^UCG\\s*/i', '', $ucgBarrioActivo);
                }
                $datosEstructurados = $cseNormalizarDatosTexto($datosEstructurados);
                $datosEstructurados['pais'] = $cseTexto($datosEstructurados['pais'] ?? '', 'Colombia');
                $datosEstructurados['departamento'] = $cseTexto($datosEstructurados['departamento'] ?? '', 'Bolivar');
                $datosEstructurados['municipio_distrito'] = $cseTexto($datosEstructurados['municipio_distrito'] ?? '', 'Cartagena de Indias');
                if (($datosEstructurados['mapa_barrio_url'] ?? '') === '' && ($datosEstructurados['barrio'] ?? '') !== '') {
                    $datosEstructurados['mapa_barrio_url'] = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($cseTexto($datosEstructurados['barrio']) . ', Cartagena de Indias, Bolivar, Colombia');
                }
            ?>
                <section class="cse-section-pane<?= $codigo === $seccionActiva ? ' is-active' : '' ?>" data-cse-subpanel="<?= e($codigo) ?>"<?= $codigo === $seccionActiva ? '' : ' hidden' ?>>
                    <div class="cse-pane-head">
                        <div class="cse-pane-title">
                            <span class="cse-acc-code"><?= e($codigo) ?></span>
                            <h3><?= e($tituloSeccion) ?></h3>
                        </div>
                    </div>
                            <div class="cse-box cse-box-soft mt-3">
                                <strong>Guardado permanente en base de datos.</strong>
                                <span class="d-block text-secondary mt-1">Puedes editar esta ficha las veces que necesites. Ultima actualizacion: <span data-cse-updated-at><?= e($cseValor($secDb, 'fecha_actualizacion')) ?></span>.</span>
                            </div>
                            <div class="cse-edit-block mt-3">
                                <h4 class="h6 mb-3"><?= $codigo === '01' ? 'Datos del sector' : 'Datos editables' ?></h4>
                                <form method="post" action="<?= e($rutaGuardarSeccion) ?>" class="cse-form-grid" enctype="multipart/form-data" autocomplete="off">
                                    <?= input_csrf() ?>
                                    <input type="hidden" name="id_barrio" value="<?= e($barrioActivoId) ?>">
                                    <input type="hidden" name="codigo_seccion" value="<?= e($codigo) ?>">
                                    <?php if ($codigo === '01'): ?>
                                        <div class="cse-form-span">
                                            <div class="cse-section-flags">
                                                <span class="cse-flag">Barrio tomado desde metadatos: <?= e((string)$datosEstructurados['barrio']) ?></span>
                                                <span class="cse-flag">Localidad: <?= e((string)$datosEstructurados['localidad']) ?></span>
                                                <span class="cse-flag">Comuna / UCG: <?= e((string)$datosEstructurados['comuna']) ?></span>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="form-label" for="pais-<?= e($codigo) ?>">Pais</label>
                                            <input class="form-control" type="text" name="pais" id="pais-<?= e($codigo) ?>" value="<?= e((string)$datosEstructurados['pais']) ?>" readonly>
                                        </div>
                                        <div>
                                            <label class="form-label" for="departamento-<?= e($codigo) ?>">Departamento</label>
                                            <input class="form-control" type="text" name="departamento" id="departamento-<?= e($codigo) ?>" value="<?= e((string)$datosEstructurados['departamento']) ?>" readonly>
                                        </div>
                                        <div>
                                            <label class="form-label" for="municipio-<?= e($codigo) ?>">Municipio / distrito</label>
                                            <input class="form-control" type="text" name="municipio_distrito" id="municipio-<?= e($codigo) ?>" value="<?= e((string)$datosEstructurados['municipio_distrito']) ?>" readonly>
                                        </div>
                                        <div>
                                            <label class="form-label" for="barrio-<?= e($codigo) ?>">Barrio</label>
                                            <input class="form-control" type="text" name="barrio" id="barrio-<?= e($codigo) ?>" value="<?= e((string)$datosEstructurados['barrio']) ?>" readonly>
                                        </div>
                                        <div>
                                            <label class="form-label" for="localidad-<?= e($codigo) ?>">Localidad</label>
                                            <input class="form-control" type="text" name="localidad" id="localidad-<?= e($codigo) ?>" value="<?= e((string)$datosEstructurados['localidad']) ?>" readonly>
                                        </div>
                                        <div>
                                            <label class="form-label" for="comuna-<?= e($codigo) ?>">Comuna / UCG</label>
                                            <input class="form-control" type="text" name="comuna" id="comuna-<?= e($codigo) ?>" value="<?= e((string)$datosEstructurados['comuna']) ?>" readonly>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="microsector-<?= e($codigo) ?>">Microsector</label>
                                            <input class="form-control" type="text" name="microsector" id="microsector-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['microsector'] ?? '')) ?>" placeholder="Urbanizacion, corredor o subzona relevante">
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label">Mapa base del barrio</label>
                                            <input class="form-control" type="text" value="<?= e((string)($datosEstructurados['mapa_barrio_url'] ?? '')) ?>" readonly>
                                            <input type="hidden" name="mapa_barrio_url" value="<?= e((string)($datosEstructurados['mapa_barrio_url'] ?? '')) ?>">
                                            <div class="cse-inline-help">Usa este enlace solo como apoyo para abrir el mapa. La delimitacion, las figuras y las medidas se diligencian manualmente.</div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="mapa-delim-auto-<?= e($codigo) ?>">Fuente base de delimitacion</label>
                                            <input class="form-control" type="text" name="mapa_delimitacion_url" id="mapa-delim-auto-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['mapa_delimitacion_url'] ?? '')) ?>" placeholder="Enlace de delimitacion oficial o geoportal base">
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="mapa-sat-merge-<?= e($codigo) ?>">Fuente base satelital</label>
                                            <input class="form-control" type="text" name="imagen_satelital_url" id="mapa-sat-merge-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['imagen_satelital_url'] ?? '')) ?>" placeholder="Enlace de soporte satelital o fuente base">
                                        </div>
                                        <div>
                                            <label class="form-label" for="lat-<?= e($codigo) ?>">Latitud centro</label>
                                            <input class="form-control" type="text" name="latitud_centro" id="lat-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['latitud_centro'] ?? '')) ?>" placeholder="Digitar manualmente">
                                        </div>
                                        <div>
                                            <label class="form-label" for="lng-<?= e($codigo) ?>">Longitud centro</label>
                                            <input class="form-control" type="text" name="longitud_centro" id="lng-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['longitud_centro'] ?? '')) ?>" placeholder="Digitar manualmente">
                                        </div>
                                        <div>
                                            <label class="form-label" for="area-ha-merge-<?= e($codigo) ?>">Area (ha)</label>
                                            <input class="form-control" type="text" name="area_hectareas" id="area-ha-merge-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['area_hectareas'] ?? '')) ?>" placeholder="Digitar manualmente" autocomplete="off">
                                        </div>
                                        <div>
                                            <label class="form-label" for="perimetro-m-merge-<?= e($codigo) ?>">Perimetro (m)</label>
                                            <input class="form-control" type="text" name="perimetro_metros" id="perimetro-m-merge-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['perimetro_metros'] ?? '')) ?>" placeholder="Digitar manualmente" autocomplete="off">
                                        </div>
                                        <div>
                                            <label class="form-label" for="norte-<?= e($codigo) ?>">Norte</label>
                                            <input class="form-control" type="text" name="norte" id="norte-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['norte'] ?? '')) ?>" placeholder="Lindero o referencia al norte">
                                        </div>
                                        <div>
                                            <label class="form-label" for="este-<?= e($codigo) ?>">Este</label>
                                            <input class="form-control" type="text" name="este" id="este-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['este'] ?? '')) ?>" placeholder="Lindero o referencia al este">
                                        </div>
                                        <div>
                                            <label class="form-label" for="sur-<?= e($codigo) ?>">Sur</label>
                                            <input class="form-control" type="text" name="sur" id="sur-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['sur'] ?? '')) ?>" placeholder="Lindero o referencia al sur">
                                        </div>
                                        <div>
                                            <label class="form-label" for="oeste-<?= e($codigo) ?>">Oeste</label>
                                            <input class="form-control" type="text" name="oeste" id="oeste-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['oeste'] ?? '')) ?>" placeholder="Lindero o referencia al oeste">
                                        </div>
                                        <?php
                                        $figuraDelimitacionUrl = (string)($datosEstructurados['figura_delimitacion_url'] ?? '');
                                        $figuraSatelitalUrl = (string)($datosEstructurados['figura_satelital_url'] ?? '');
                                        $figuraDelimitacionSrc = $cseResolverMediaUrl($figuraDelimitacionUrl);
                                        $figuraSatelitalSrc = $cseResolverMediaUrl($figuraSatelitalUrl);
                                        $pieFigura1 = trim((string)($datosEstructurados['pie_figura_delimitacion'] ?? ''));
                                        if ($pieFigura1 === '') {
                                            $pieFigura1 = 'Figura 1. Delimitacion del barrio ' . (string)($datosEstructurados['barrio'] ?? '') . '.';
                                        }
                                        $pieFigura2 = trim((string)($datosEstructurados['pie_figura_satelital'] ?? ''));
                                        if ($pieFigura2 === '') {
                                            $pieFigura2 = 'Figura 2. Imagen satelital del barrio ' . (string)($datosEstructurados['barrio'] ?? '') . '.';
                                        }
                                        ?>
                                        <div class="cse-form-span">
                                            <div class="cse-section-flags">
                                                <?php if (!empty($datosEstructurados['mapa_barrio_url'])): ?>
                                                    <a class="cse-flag" href="<?= e((string)$datosEstructurados['mapa_barrio_url']) ?>" target="_blank" rel="noopener noreferrer">Abrir mapa base</a>
                                                <?php endif; ?>
                                                <span class="cse-flag">Las figuras se cargan mejor pegando la captura o subiendo el archivo.</span>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <div class="cse-form-grid cse-figure-grid">
                                                <div class="cse-form-span">
                                                    <label class="form-label" for="figura-delim-archivo-02">Figura 1 - mapa delimitado</label>
                                                    <input class="form-control" type="file" name="figura_delimitacion_archivo" id="figura-delim-archivo-02" accept=".png,.jpg,.jpeg,.webp">
                                                </div>
                                                <div class="cse-form-span">
                                                    <label class="form-label" for="figura-sat-archivo-02">Figura 2 - mapa satelital</label>
                                                    <input class="form-control" type="file" name="figura_satelital_archivo" id="figura-sat-archivo-02" accept=".png,.jpg,.jpeg,.webp">
                                                </div>
                                                <div class="cse-form-span">
                                                    <label class="form-label" for="figura-delim-url-02">Figura 1 - URL directa de imagen</label>
                                                    <input class="form-control" type="text" name="figura_delimitacion_url" id="figura-delim-url-02" value="<?= e((string)($datosEstructurados['figura_delimitacion_url'] ?? '')) ?>" placeholder="https://.../delimitacion.png">
                                                    <div class="cse-inline-help" id="figura-delim-help-02">Pega una URL directa de imagen, o usa `Ctrl+V`/arrastrar y soltar sobre el recuadro.</div>
                                                </div>
                                                <div class="cse-form-span">
                                                    <label class="form-label" for="figura-sat-url-02">Figura 2 - URL directa de imagen</label>
                                                    <input class="form-control" type="text" name="figura_satelital_url" id="figura-sat-url-02" value="<?= e((string)($datosEstructurados['figura_satelital_url'] ?? '')) ?>" placeholder="https://.../satelital.png">
                                                    <div class="cse-inline-help" id="figura-sat-help-02">Pega una URL directa de imagen, o usa `Ctrl+V`/arrastrar y soltar sobre el recuadro.</div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <div class="cse-figure-grid">
                                                <figure class="cse-figure-card">
                                                    <div class="cse-map-frame cse-figure-media" id="figura-delim-preview-02">
                                                        <?php if ($figuraDelimitacionSrc !== ''): ?>
                                                            <img src="<?= e($figuraDelimitacionSrc) ?>" alt="Figura 1. Delimitacion del barrio <?= e((string)($datosEstructurados['barrio'] ?? '')) ?>">
                                                        <?php else: ?>
                                                            <div class="cse-map-placeholder">Pega o sube aqui la figura delimitada.</div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="cse-figure-actions">
                                                        <button type="button" class="btn btn-outline-secondary btn-sm" id="figura-delim-clear-02">Quitar imagen</button>
                                                        <a class="btn btn-outline-primary btn-sm<?= $figuraDelimitacionSrc === '' ? ' d-none' : '' ?>" id="figura-delim-open-02" href="<?= e($figuraDelimitacionSrc !== '' ? $figuraDelimitacionSrc : '#') ?>" target="_blank" rel="noopener">Abrir imagen</a>
                                                    </div>
                                                    <figcaption class="cse-figure-caption"><?= e($pieFigura1) ?></figcaption>
                                                </figure>
                                                <figure class="cse-figure-card">
                                                    <div class="cse-map-frame cse-figure-media" id="figura-sat-preview-02">
                                                        <?php if ($figuraSatelitalSrc !== ''): ?>
                                                            <img src="<?= e($figuraSatelitalSrc) ?>" alt="Figura 2. Imagen satelital del barrio <?= e((string)($datosEstructurados['barrio'] ?? '')) ?>">
                                                        <?php else: ?>
                                                            <div class="cse-map-placeholder">Pega o sube aqui la figura satelital.</div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="cse-figure-actions">
                                                        <button type="button" class="btn btn-outline-secondary btn-sm" id="figura-sat-clear-02">Quitar imagen</button>
                                                        <a class="btn btn-outline-primary btn-sm<?= $figuraSatelitalSrc === '' ? ' d-none' : '' ?>" id="figura-sat-open-02" href="<?= e($figuraSatelitalSrc !== '' ? $figuraSatelitalSrc : '#') ?>" target="_blank" rel="noopener">Abrir imagen</a>
                                                    </div>
                                                    <figcaption class="cse-figure-caption"><?= e($pieFigura2) ?></figcaption>
                                                </figure>
                                            </div>
                                        </div>
                                    <?php elseif ($codigo === '02'): ?>
                                        <?php continue; ?>
                                        <?php
                                        $figuraDelimitacionUrl = (string)($datosEstructurados['figura_delimitacion_url'] ?? '');
                                        if ($figuraDelimitacionUrl === '' && $cseEsImagen($datosEstructurados['mapa_delimitacion_url'] ?? '')) {
                                            $figuraDelimitacionUrl = (string)($datosEstructurados['mapa_delimitacion_url'] ?? '');
                                        }
                                        $figuraSatelitalUrl = (string)($datosEstructurados['figura_satelital_url'] ?? '');
                                        if ($figuraSatelitalUrl === '' && $cseEsImagen($datosEstructurados['imagen_satelital_url'] ?? '')) {
                                            $figuraSatelitalUrl = (string)($datosEstructurados['imagen_satelital_url'] ?? '');
                                        }
                                        $figuraDelimitacionSrc = $cseResolverMediaUrl($figuraDelimitacionUrl);
                                        $figuraSatelitalSrc = $cseResolverMediaUrl($figuraSatelitalUrl);
                                        $areaHa = $cseFormatearMedida($datosEstructurados['area_hectareas'] ?? '', 2);
                                        $perimetroM = $cseFormatearMedida($datosEstructurados['perimetro_metros'] ?? '', 2);
                                        $pieFigura1 = trim((string)($datosEstructurados['pie_figura_delimitacion'] ?? ''));
                                        if ($pieFigura1 === '') {
                                            $pieFigura1 = 'Figura 1. Delimitacion del barrio ' . (string)($datosEstructurados['barrio'] ?? '') . '.';
                                            if ($areaHa !== '' || $perimetroM !== '') {
                                                $partesPie = [];
                                                if ($areaHa !== '') {
                                                    $partesPie[] = 'Area: ' . $areaHa . ' ha';
                                                }
                                                if ($perimetroM !== '') {
                                                    $partesPie[] = 'Perimetro: ' . $perimetroM . ' m';
                                                }
                                                $pieFigura1 .= ' ' . implode(' | ', $partesPie) . '.';
                                            }
                                        }
                                        $pieFigura2 = trim((string)($datosEstructurados['pie_figura_satelital'] ?? ''));
                                        if ($pieFigura2 === '') {
                                            $pieFigura2 = 'Figura 2. Imagen satelital del barrio ' . (string)($datosEstructurados['barrio'] ?? '') . '.';
                                        }
                                        ?>
                                        <div class="cse-form-span">
                                            <div class="cse-section-flags">
                                                <span class="cse-flag">Barrio base: <?= e((string)($datosEstructurados['barrio'] ?? ($fichaPiloto['nombre_oficial_barrio'] ?? ''))) ?></span>
                                                <?php if (!empty($datosEstructurados['mapa_localizacion_url'])): ?>
                                                    <a class="cse-flag" href="<?= e((string)$datosEstructurados['mapa_localizacion_url']) ?>" target="_blank" rel="noopener noreferrer">Abrir mapa de localizacion</a>
                                                <?php endif; ?>
                                                <?php if (!empty($datosEstructurados['mapa_osm_url'])): ?>
                                                    <a class="cse-flag" href="<?= e((string)$datosEstructurados['mapa_osm_url']) ?>" target="_blank" rel="noopener noreferrer">Abrir vista OSM</a>
                                                <?php endif; ?>
                                                <?php if (!empty($datosEstructurados['mapa_relieve_url'])): ?>
                                                    <a class="cse-flag" href="<?= e((string)$datosEstructurados['mapa_relieve_url']) ?>" target="_blank" rel="noopener noreferrer">Abrir vista relieve</a>
                                                <?php endif; ?>
                                                <?php if (!empty($datosEstructurados['delimitacion_source'])): ?>
                                                    <span class="cse-flag">Fuente delimitacion: <?= e((string)$datosEstructurados['delimitacion_source']) ?></span>
                                                <?php endif; ?>
                                                <?php if (!empty($datosEstructurados['delimitacion_updated_at'])): ?>
                                                    <span class="cse-flag">Fecha delimitacion: <?= e((string)$datosEstructurados['delimitacion_updated_at']) ?></span>
                                                <?php endif; ?>
                                                <span class="cse-flag">Nota: las Figuras 1 y 2 solo se pintan con archivo subido o URL real de imagen (`.png`, `.jpg`, `.webp`).</span>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="form-label">Latitud centro</label>
                                            <input class="form-control" type="text" value="<?= e((string)($datosEstructurados['latitud_centro'] ?? '')) ?>" readonly>
                                        </div>
                                        <div>
                                            <label class="form-label">Longitud centro</label>
                                            <input class="form-control" type="text" value="<?= e((string)($datosEstructurados['longitud_centro'] ?? '')) ?>" readonly>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="mapa-delim-<?= e($codigo) ?>">Mapa de delimitacion / fuente base</label>
                                            <input class="form-control" type="text" name="mapa_delimitacion_url" id="mapa-delim-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['mapa_delimitacion_url'] ?? '')) ?>" placeholder="Enlace del perimetro barrial o delimitacion oficial">
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="mapa-sat-<?= e($codigo) ?>">Imagen satelital / fuente base</label>
                                            <input class="form-control" type="text" name="imagen_satelital_url" id="mapa-sat-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['imagen_satelital_url'] ?? '')) ?>" placeholder="Enlace de imagen satelital o soporte cartografico principal">
                                        </div>
                                        <div class="cse-form-span">
                                            <div class="cse-form-grid cse-figure-grid">
                                                <div>
                                                    <label class="form-label" for="area-ha-<?= e($codigo) ?>">Area (ha)</label>
                                                    <input class="form-control" type="text" name="area_hectareas" id="area-ha-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['area_hectareas'] ?? '')) ?>" placeholder="141.70" autocomplete="off">
                                                </div>
                                                <div>
                                                    <label class="form-label" for="perimetro-m-<?= e($codigo) ?>">Perimetro (m)</label>
                                                    <input class="form-control" type="text" name="perimetro_metros" id="perimetro-m-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['perimetro_metros'] ?? '')) ?>" placeholder="9535.82" autocomplete="off">
                                                </div>
                                                <div class="cse-form-span">
                                                    <label class="form-label" for="figura-delim-archivo-<?= e($codigo) ?>">Figura 1 - subir mapa delimitado</label>
                                                    <input class="form-control" type="file" name="figura_delimitacion_archivo" id="figura-delim-archivo-<?= e($codigo) ?>" accept=".png,.jpg,.jpeg,.webp">
                                                </div>
                                                <div class="cse-form-span">
                                                    <label class="form-label" for="figura-sat-archivo-<?= e($codigo) ?>">Figura 2 - subir mapa satelital</label>
                                                    <input class="form-control" type="file" name="figura_satelital_archivo" id="figura-sat-archivo-<?= e($codigo) ?>" accept=".png,.jpg,.jpeg,.webp">
                                                </div>
                                                <div class="cse-form-span">
                                                    <label class="form-label" for="figura-delim-url-<?= e($codigo) ?>">Figura 1 - URL directa de imagen</label>
                                                    <input class="form-control" type="text" name="figura_delimitacion_url" id="figura-delim-url-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['figura_delimitacion_url'] ?? '')) ?>" placeholder="https://.../delimitacion.png">
                                                    <div class="cse-inline-help" id="figura-delim-help-<?= e($codigo) ?>">Pega aqui una URL directa de imagen, o usa `Ctrl+V`/arrastrar y soltar sobre el recuadro de la figura.</div>
                                                </div>
                                                <div class="cse-form-span">
                                                    <label class="form-label" for="figura-sat-url-<?= e($codigo) ?>">Figura 2 - URL directa de imagen</label>
                                                    <input class="form-control" type="text" name="figura_satelital_url" id="figura-sat-url-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['figura_satelital_url'] ?? '')) ?>" placeholder="https://.../satelital.png">
                                                    <div class="cse-inline-help" id="figura-sat-help-<?= e($codigo) ?>">Pega aqui una URL directa de imagen, o usa `Ctrl+V`/arrastrar y soltar sobre el recuadro de la figura.</div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <div class="cse-figure-grid">
                                                <figure class="cse-figure-card">
                                                    <div class="cse-map-frame cse-figure-media" id="figura-delim-preview-<?= e($codigo) ?>">
                                                        <?php if ($figuraDelimitacionSrc !== ''): ?>
                                                            <img id="figura-delim-img-<?= e($codigo) ?>" src="<?= e($figuraDelimitacionSrc) ?>" alt="Figura 1. Delimitacion del barrio <?= e((string)($datosEstructurados['barrio'] ?? '')) ?>">
                                                        <?php else: ?>
                                                            <div class="cse-map-placeholder">Sube aqui la figura delimitada con area y perimetro para enriquecer el informe.</div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <figcaption class="cse-figure-caption"><?= e($pieFigura1) ?></figcaption>
                                                </figure>
                                                <figure class="cse-figure-card">
                                                    <div class="cse-map-frame cse-figure-media" id="figura-sat-preview-<?= e($codigo) ?>">
                                                        <?php if ($figuraSatelitalSrc !== ''): ?>
                                                            <img id="figura-sat-img-<?= e($codigo) ?>" src="<?= e($figuraSatelitalSrc) ?>" alt="Figura 2. Imagen satelital del barrio <?= e((string)($datosEstructurados['barrio'] ?? '')) ?>">
                                                        <?php else: ?>
                                                            <div class="cse-map-placeholder">Sube aqui la figura satelital para mostrar la ubicacion del inmueble con mejor presentacion.</div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <figcaption class="cse-figure-caption"><?= e($pieFigura2) ?></figcaption>
                                                </figure>
                                            </div>
                                        </div>
                                    <?php elseif ($codigo === '04'): ?>
                                        <?php
                                        $opcionesUsoSector = $cseAnexarValorSiFalta($cseOpcionesUsoSector, $datosEstructurados['uso_predominante'] ?? '');
                                        $opcionesActividad = $cseAnexarValorSiFalta($cseOpcionesActividadEconomica, $datosEstructurados['actividad_economica_predominante'] ?? '');
                                        $opcionesFuenteUso = $cseAnexarValorSiFalta($cseOpcionesFuenteUso, $datosEstructurados['fuente_uso_predominante'] ?? '');
                                        $usosComplementariosLista = $cseNormalizarListaUsos($datosEstructurados['usos_complementarios'] ?? '');
                                        $usosComplementariosLista = array_map(static function ($valor) {
                                            return trim((string)preg_replace('/^\d+\)\s*/', '', (string)$valor));
                                        }, $usosComplementariosLista);
                                        $usoComp1 = $usosComplementariosLista[0] ?? '';
                                        $usoComp2 = $usosComplementariosLista[1] ?? '';
                                        $usoComp3 = $usosComplementariosLista[2] ?? '';
                                        if ($uso04PilotoAuto = strtoupper(trim((string)($datosEstructurados['fuente_uso_predominante'] ?? ''))) === 'BASE AUTOMATICA DEL SISTEMA') {
                                            $usoComp1 = trim((string)($datosEstructurados['uso_complementario_1'] ?? $usoComp1));
                                            $usoComp2 = trim((string)($datosEstructurados['uso_complementario_2'] ?? $usoComp2));
                                            $usoComp3 = trim((string)($datosEstructurados['uso_complementario_3'] ?? $usoComp3));
                                            $datosEstructurados['usos_complementarios'] = '1) ' . $usoComp1 . '; 2) ' . $usoComp2 . '; 3) ' . $usoComp3;
                                        }
                                        $opcionesComplementarias = $cseOpcionesUsoSector;
                                        foreach ([$usoComp1, $usoComp2, $usoComp3] as $usoTmp) {
                                            $opcionesComplementarias = $cseAnexarValorSiFalta($opcionesComplementarias, $usoTmp);
                                        }
                                        ?>
                                        <div class="cse-form-span">
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-3">Uso predominante</h4>
                                                <p class="text-secondary mb-0"><?= $uso04PilotoAuto ? 'Lectura automatica desde la base MIDAS/normativa consolidada del barrio. Esta seccion queda lista para traslado al entregable.' : 'Captura asistida: selecciona usos y actividad. El sistema deja una base mucho mas consistente para el informe.' ?></p>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="desc-general-sector-<?= e($codigo) ?>">Descripcion general del sector</label>
                                            <textarea class="form-control" name="descripcion_general_sector" id="desc-general-sector-<?= e($codigo) ?>" rows="5"<?= $uso04PilotoAuto ? ' readonly' : '' ?>><?= e((string)($datosEstructurados['descripcion_general_sector'] ?? '')) ?></textarea>
                                            <div class="cse-inline-help"><?= $uso04PilotoAuto ? 'Dato automatico del barrio piloto. Se alimenta desde la lectura consolidada de la seccion 05.' : 'Si la dejas vacia, el sistema genera una descripcion base automaticamente a partir de tus selecciones.' ?></div>
                                        </div>
                                        <div>
                                            <label class="form-label" for="uso-pred-<?= e($codigo) ?>">Uso predominante</label>
                                            <?php if ($uso04PilotoAuto): ?>
                                                <input class="form-control" type="text" name="uso_predominante" id="uso-pred-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['uso_predominante'] ?? '')) ?>" readonly>
                                            <?php else: ?>
                                                <select class="form-select" name="uso_predominante" id="uso-pred-<?= e($codigo) ?>">
                                                    <?php foreach ($opcionesUsoSector as $opcionUso): ?>
                                                        <option value="<?= e($opcionUso) ?>"<?= (string)($datosEstructurados['uso_predominante'] ?? '') === $opcionUso ? ' selected' : '' ?>><?= e($opcionUso) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <label class="form-label" for="uso-comp-1-<?= e($codigo) ?>">Uso complementario 1</label>
                                            <?php if ($uso04PilotoAuto): ?>
                                                <input class="form-control" type="text" name="uso_complementario_1" id="uso-comp-1-<?= e($codigo) ?>" value="<?= e($usoComp1) ?>" readonly>
                                            <?php else: ?>
                                                <select class="form-select" name="uso_complementario_1" id="uso-comp-1-<?= e($codigo) ?>">
                                                    <option value="">Sin seleccionar</option>
                                                    <?php foreach ($opcionesComplementarias as $opcionUso): ?>
                                                        <option value="<?= e($opcionUso) ?>"<?= $usoComp1 === $opcionUso ? ' selected' : '' ?>><?= e($opcionUso) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <label class="form-label" for="uso-comp-2-<?= e($codigo) ?>">Uso complementario 2</label>
                                            <?php if ($uso04PilotoAuto): ?>
                                                <input class="form-control" type="text" name="uso_complementario_2" id="uso-comp-2-<?= e($codigo) ?>" value="<?= e($usoComp2) ?>" readonly>
                                            <?php else: ?>
                                                <select class="form-select" name="uso_complementario_2" id="uso-comp-2-<?= e($codigo) ?>">
                                                    <option value="">Sin seleccionar</option>
                                                    <?php foreach ($opcionesComplementarias as $opcionUso): ?>
                                                        <option value="<?= e($opcionUso) ?>"<?= $usoComp2 === $opcionUso ? ' selected' : '' ?>><?= e($opcionUso) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <label class="form-label" for="uso-comp-3-<?= e($codigo) ?>">Uso complementario 3</label>
                                            <?php if ($uso04PilotoAuto): ?>
                                                <input class="form-control" type="text" name="uso_complementario_3" id="uso-comp-3-<?= e($codigo) ?>" value="<?= e($usoComp3) ?>" readonly>
                                            <?php else: ?>
                                                <select class="form-select" name="uso_complementario_3" id="uso-comp-3-<?= e($codigo) ?>">
                                                    <option value="">Sin seleccionar</option>
                                                    <?php foreach ($opcionesComplementarias as $opcionUso): ?>
                                                        <option value="<?= e($opcionUso) ?>"<?= $usoComp3 === $opcionUso ? ' selected' : '' ?>><?= e($opcionUso) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            <?php endif; ?>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="usos-comp-<?= e($codigo) ?>">Resumen de usos complementarios</label>
                                            <input class="form-control" type="text" name="usos_complementarios" id="usos-comp-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['usos_complementarios'] ?? '')) ?>" placeholder="Se completa automaticamente si dejas este campo vacio."<?= $uso04PilotoAuto ? ' readonly' : '' ?>>
                                            <div class="cse-inline-help"><?= $uso04PilotoAuto ? 'Dato automatico del barrio piloto.' : 'Puedes dejarlo vacio y el sistema arma el resumen con los tres usos seleccionados.' ?></div>
                                        </div>
                                        <div>
                                            <label class="form-label" for="act-eco-<?= e($codigo) ?>">Actividad economica predominante</label>
                                            <?php if ($uso04PilotoAuto): ?>
                                                <input class="form-control" type="text" name="actividad_economica_predominante" id="act-eco-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['actividad_economica_predominante'] ?? '')) ?>" readonly>
                                            <?php else: ?>
                                                <select class="form-select" name="actividad_economica_predominante" id="act-eco-<?= e($codigo) ?>">
                                                    <?php foreach ($opcionesActividad as $opcionActividad): ?>
                                                        <option value="<?= e($opcionActividad) ?>"<?= (string)($datosEstructurados['actividad_economica_predominante'] ?? '') === $opcionActividad ? ' selected' : '' ?>><?= e($opcionActividad) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            <?php endif; ?>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="fuente-uso-pred-<?= e($codigo) ?>">Fuente / criterio</label>
                                            <?php if ($uso04PilotoAuto): ?>
                                                <input class="form-control" type="text" name="fuente_uso_predominante" id="fuente-uso-pred-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['fuente_uso_predominante'] ?? '')) ?>" readonly>
                                            <?php else: ?>
                                                <select class="form-select" name="fuente_uso_predominante" id="fuente-uso-pred-<?= e($codigo) ?>">
                                                    <?php foreach ($opcionesFuenteUso as $opcionFuente): ?>
                                                        <option value="<?= e($opcionFuente) ?>"<?= (string)($datosEstructurados['fuente_uso_predominante'] ?? '') === $opcionFuente ? ' selected' : '' ?>><?= e($opcionFuente) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            <?php endif; ?>
                                        </div>
                                    <?php elseif ($codigo === '05'): ?>
                                        <?php
                                        $opcionesClasificacion = $cseAnexarValorSiFalta($cseOpcionesClasificacionSuelo, $datosEstructurados['clasificacion_suelo'] ?? '');
                                        $opcionesTratamiento = $cseAnexarValorSiFalta($cseOpcionesTratamientoUrbanistico, $datosEstructurados['tratamiento_urbanistico'] ?? '');
                                        $opcionesAreaActividad = $cseAnexarValorSiFalta($cseOpcionesAreaActividad, $datosEstructurados['area_actividad'] ?? '');
                                        $opcionesUsoNormativo = $cseAnexarValorSiFalta($cseOpcionesUsoNormativo, $datosEstructurados['uso_principal_sector'] ?? '');
                                        $opcionesFuenteNorma = $cseAnexarValorSiFalta($cseOpcionesFuenteNormativa, $datosEstructurados['fuente_normativa'] ?? '');
                                        $rutaMidasBase = 'https://midas.cartagena.gov.co/Content/Switcher';
                                        $rutaGeodata = 'https://seguimientopot.cartagena.gov.co/geodata-midas';
                                        $rutaClasificacion = 'https://seguimientopot.cartagena.gov.co/normativa/pfg55clasificacion-del-suelo-909';
                                        $rutaTratamiento = 'https://seguimientopot.cartagena.gov.co/normativa/pfu25tratamientos-urbanisticos-914';
                                        $rutaUsos = 'https://seguimientopot.cartagena.gov.co/normativa/pfu55usos-del-suelo-917';
                                        $clasificacionSueloValor = trim((string)($datosEstructurados['clasificacion_suelo'] ?? ''));
                                        $clasificacionSueloCapa = trim((string)($datosEstructurados['clasificacion_suelo_capa'] ?? 'PFG 5/5 Clasificacion del suelo'));
                                        $clasificacionSueloFuenteUrl = trim((string)($datosEstructurados['clasificacion_suelo_fuente_url'] ?? $rutaClasificacion));
                                        $clasificacionSueloEvidenciaUrl = trim((string)($datosEstructurados['clasificacion_suelo_evidencia_url'] ?? ''));
                                        $clasificacionSueloEvidenciaSrc = $cseResolverMediaUrl($clasificacionSueloEvidenciaUrl);
                                        $clasificacionSueloEvidenciaPie = trim((string)($datosEstructurados['clasificacion_suelo_evidencia_pie'] ?? ''));
                                        $clasificacionSueloColor = trim((string)($datosEstructurados['clasificacion_suelo_color'] ?? '#4f86c6'));
                                        $clasificacionSueloLeyenda = trim((string)($datosEstructurados['clasificacion_suelo_leyenda'] ?? $clasificacionSueloValor));
                                        $midasInfografiaFuenteUrl = trim((string)($datosEstructurados['midas_infografia_fuente_url'] ?? $rutaMidasBase));
                                        $midasInfografiaResumen = trim((string)($datosEstructurados['midas_infografia_resumen'] ?? ''));
                                        $midasInfografiaItems = array_values(array_filter((array)($datosEstructurados['midas_infografia_items'] ?? []), static function ($row) {
                                            return is_array($row) && trim((string)($row['categoria'] ?? '')) !== '';
                                        }));
                                        $bloquePilotoCompleto = $midasInfografiaItems !== [];
                                        ?>
                                        <div class="cse-form-span">
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-3">Normatividad urbanistica del sector</h4>
                                                <p class="text-secondary mb-0">Aqui analizamos el barrio como sector. Indices, edificabilidad y altura puntual se evaluan luego en el lote especifico.</p>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-3">Dato automatico validado: clasificacion del suelo</h4>
                                                <div class="cse-auto-hero">
                                                    <div class="cse-auto-panel">
                                                        <span class="cse-auto-kicker">Dato rector del barrio</span>
                                                        <div class="cse-auto-value"><?= e($clasificacionSueloValor !== '' ? $clasificacionSueloValor : 'Pendiente') ?></div>
                                                        <input type="hidden" name="clasificacion_suelo" value="<?= e($clasificacionSueloValor) ?>">
                                                        <div class="cse-inline-help">Este dato queda rector en la ficha y se transporta al entregable por llave de barrio.</div>
                                                        <div class="cse-auto-grid">
                                                            <div class="cse-auto-stat">
                                                                <div class="cse-auto-stat-label">Codigo / color</div>
                                                                <div class="cse-auto-stat-value">
                                                                    <span class="cse-color-chip">
                                                                        <span class="cse-color-chip-swatch" style="background:<?= e($clasificacionSueloColor !== '' ? $clasificacionSueloColor : '#4f86c6') ?>;"></span>
                                                                        <span class="cse-color-chip-text"><?= e($clasificacionSueloLeyenda !== '' ? $clasificacionSueloLeyenda : 'Pendiente de leyenda') ?></span>
                                                                    </span>
                                                                </div>
                                                            </div>
                                                            <div class="cse-auto-stat">
                                                                <div class="cse-auto-stat-label">Capa oficial</div>
                                                                <div class="cse-auto-stat-value"><?= e($clasificacionSueloCapa) ?></div>
                                                            </div>
                                                            <div class="cse-auto-stat">
                                                                <div class="cse-auto-stat-label">Fuente oficial</div>
                                                                <div class="cse-auto-stat-value">
                                                                    <a class="cse-link-pill" href="<?= e($clasificacionSueloFuenteUrl) ?>" target="_blank" rel="noopener">Abrir PFG 5/5</a>
                                                                </div>
                                                            </div>
                                                            <div class="cse-auto-stat">
                                                                <div class="cse-auto-stat-label">Lectura</div>
                                                                <div class="cse-auto-stat-value">Clasificacion normativa validada para reutilizacion en entregables sectoriales.</div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="cse-auto-panel">
                                                        <div class="cse-auto-stat-label mb-2">Evidencia grafica del mapa</div>
                                                        <div class="cse-map-frame cse-figure-media">
                                                            <?php if ($clasificacionSueloEvidenciaSrc !== ''): ?>
                                                                <img src="<?= e($clasificacionSueloEvidenciaSrc) ?>" alt="Evidencia cartografica de clasificacion del suelo">
                                                            <?php else: ?>
                                                                <div class="cse-map-placeholder">La evidencia automatica reutiliza la figura cartografica del barrio cargada en la seccion 01/02. Cuando exista esa figura, aqui se mostrara como soporte visual del dato rector.</div>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="cse-legend-stack">
                                                            <div class="cse-legend-card">
                                                                <div class="cse-legend-row">
                                                                    <span class="cse-legend-swatch" style="background:<?= e($clasificacionSueloColor !== '' ? $clasificacionSueloColor : '#4f86c6') ?>;"></span>
                                                                    <div>
                                                                        <div class="cse-legend-title"><?= e($clasificacionSueloLeyenda !== '' ? $clasificacionSueloLeyenda : 'Clasificacion normativa') ?></div>
                                                                        <div class="cse-legend-subtitle"><?= e($clasificacionSueloCapa) ?></div>
                                                                    </div>
                                                                </div>
                                                                <div class="cse-legend-note">La lectura rectora para este barrio corresponde a la capa tematica de clasificacion del suelo. La leyenda se conserva visible para que el analista pueda contrastar la evidencia grafica con el codigo normativo aplicable.</div>
                                                            </div>
                                                        </div>
                                                        <div class="cse-inline-help mt-2"><?= e($clasificacionSueloEvidenciaPie !== '' ? $clasificacionSueloEvidenciaPie : 'Evidencia cartografica de clasificacion del suelo del barrio.') ?></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php if ($midasInfografiaItems !== []): ?>
                                            <div class="cse-form-span">
                                                <div class="cse-box cse-box-soft">
                                                    <h4 class="h6 mb-3">Lectura automatica MIDAS: uso del suelo del barrio</h4>
                                                    <p class="text-secondary mb-3">Este bloque resume la infografia MIDAS del barrio y deja trazable la mezcla de categorias con la que se soporta la lectura normativa sectorial.</p>
                                                    <div class="row g-3 align-items-start">
                                                        <div class="col-lg-5">
                                                            <div class="cse-auto-panel">
                                                            <div class="cse-auto-stat-label">Fuente MIDAS</div>
                                                            <div class="cse-auto-stat-value mt-2">
                                                                <a class="cse-link-pill" href="<?= e($midasInfografiaFuenteUrl) ?>" target="_blank" rel="noopener">Abrir MIDAS</a>
                                                            </div>
                                                            <div class="cse-auto-stat-label mt-3">Resumen sectorial</div>
                                                            <textarea class="form-control" rows="4" readonly><?= e($midasInfografiaResumen !== '' ? $midasInfografiaResumen : 'Pendiente de resumen.') ?></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-7">
                                                            <div class="cse-infografia-cards">
                                                                    <?php foreach ($midasInfografiaItems as $itemUso): ?>
                                                                        <?php
                                                                        $usoColor = trim((string)($itemUso['color'] ?? '#dbeafe'));
                                                                        $usoCategoria = trim((string)($itemUso['categoria'] ?? ''));
                                                                        $usoPorcentaje = trim((string)($itemUso['porcentaje'] ?? ''));
                                                                        $usoLectura = trim((string)($itemUso['lectura'] ?? ''));
                                                                        $usoColorSoft = $cseColorConAlpha($usoColor, '1c');
                                                                        ?>
                                                                        <article class="cse-infografia-card" style="border-left-color:<?= e($usoColor) ?>; background:linear-gradient(180deg, <?= e($usoColorSoft) ?> 0%, #ffffff 75%);">
                                                                            <div class="cse-infografia-card-head">
                                                                                <div class="cse-infografia-card-title">
                                                                                    <span class="cse-infografia-card-dot" style="background:<?= e($usoColor) ?>;"></span>
                                                                                    <div class="cse-infografia-card-name"><?= e($usoCategoria) ?></div>
                                                                                </div>
                                                                                <div class="cse-infografia-card-pct"><?= e($usoPorcentaje) ?></div>
                                                                            </div>
                                                                            <div class="cse-infografia-card-text"><?= e($usoLectura) ?></div>
                                                                        </article>
                                                                    <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <div class="cse-form-span">
                                                <div class="cse-box cse-box-soft">
                                                    <h4 class="h6 mb-2">Base MIDAS de la infografia</h4>
                                                    <p class="text-secondary mb-0">Registra aqui la categoria dominante y la secundaria observadas en la infografia. Con esa base, el sistema puede complementar usos principales, compatibles, restringidos y prohibidos usando la matriz POT 2001.</p>
                                                </div>
                                            </div>
                                            <div>
                                                <label class="form-label" for="midas-cat-princ-<?= e($codigo) ?>">Categoria MIDAS principal</label>
                                                <input class="form-control" list="cse-midas-categorias" type="text" name="midas_categoria_principal" id="midas-cat-princ-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['midas_categoria_principal'] ?? '')) ?>" placeholder="Ej: Residencial Tipo B, Mixto 2, Institucional 2">
                                            </div>
                                            <div>
                                                <label class="form-label" for="midas-cat-princ-pct-<?= e($codigo) ?>">% principal</label>
                                                <input class="form-control" type="text" name="midas_categoria_principal_pct" id="midas-cat-princ-pct-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['midas_categoria_principal_pct'] ?? '')) ?>" placeholder="Ej: 88.2%">
                                            </div>
                                            <div>
                                                <label class="form-label" for="midas-cat-sec-<?= e($codigo) ?>">Categoria MIDAS secundaria</label>
                                                <input class="form-control" list="cse-midas-categorias" type="text" name="midas_categoria_secundaria" id="midas-cat-sec-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['midas_categoria_secundaria'] ?? '')) ?>" placeholder="Ej: Mixto 2">
                                            </div>
                                            <div>
                                                <label class="form-label" for="midas-cat-sec-pct-<?= e($codigo) ?>">% secundaria</label>
                                                <input class="form-control" type="text" name="midas_categoria_secundaria_pct" id="midas-cat-sec-pct-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['midas_categoria_secundaria_pct'] ?? '')) ?>" placeholder="Ej: 11.8%">
                                            </div>
                                            <div class="cse-form-span">
                                                <label class="form-label" for="midas-lectura-manual-<?= e($codigo) ?>">Lectura manual de la infografia</label>
                                                <textarea class="form-control" name="midas_lectura_manual" id="midas-lectura-manual-<?= e($codigo) ?>" rows="3" placeholder="Ej: Predomina Residencial Tipo C 83.7%, seguido de Mixto 2 12.0% e Institucional 2 2.3%."><?= e((string)($datosEstructurados['midas_lectura_manual'] ?? '')) ?></textarea>
                                            </div>
                                            <datalist id="cse-midas-categorias">
                                                <?php foreach (array_keys((array)($csePotUsosMatrix['categorias'] ?? [])) as $categoriaPot): ?>
                                                    <option value="<?= e(ucwords(strtolower((string)$categoriaPot))) ?>"></option>
                                                <?php endforeach; ?>
                                                <?php foreach ((array)($csePotUsosMatrix['aliases'] ?? []) as $aliasPot => $destinoPot): ?>
                                                    <option value="<?= e(ucwords(strtolower((string)$aliasPot))) ?>"></option>
                                                <?php endforeach; ?>
                                            </datalist>
                                        <?php endif; ?>
                                        <?php if ($bloquePilotoCompleto): ?>
                                            <div class="cse-form-span">
                                                <div class="cse-box cse-box-soft">
                                                    <h4 class="h6 mb-3">Base normativa aplicada</h4>
                                                    <div class="cse-base-grid">
                                                        <div class="cse-auto-stat">
                                                            <div class="cse-auto-stat-label">Norma base</div>
                                                            <div class="cse-auto-stat-value"><?= e((string)($datosEstructurados['norma_base'] ?? '')) ?></div>
                                                        </div>
                                                        <div class="cse-auto-stat">
                                                            <div class="cse-auto-stat-label">Acto complementario</div>
                                                            <div class="cse-auto-stat-value"><?= e((string)($datosEstructurados['acto_complementario'] ?? '')) ?></div>
                                                        </div>
                                                        <div class="cse-auto-stat">
                                                            <div class="cse-auto-stat-label">Fuente principal</div>
                                                            <div class="cse-auto-stat-value"><?= e((string)($datosEstructurados['fuente_normativa'] ?? '')) ?></div>
                                                        </div>
                                                        <div class="cse-auto-stat">
                                                            <div class="cse-auto-stat-label">Capas de referencia</div>
                                                            <div class="cse-auto-stat-value"><?= e((string)($datosEstructurados['cartografia_oficial'] ?? '')) ?></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <div>
                                                <label class="form-label" for="norma-base-<?= e($codigo) ?>">Norma base</label>
                                                <input class="form-control" type="text" name="norma_base" id="norma-base-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['norma_base'] ?? '')) ?>" readonly>
                                            </div>
                                            <div>
                                                <label class="form-label" for="acto-comp-<?= e($codigo) ?>">Acto complementario</label>
                                                <input class="form-control" type="text" name="acto_complementario" id="acto-comp-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['acto_complementario'] ?? '')) ?>" readonly>
                                            </div>
                                            <div>
                                                <label class="form-label" for="fuente-norma-<?= e($codigo) ?>">Fuente principal</label>
                                                <select class="form-select" name="fuente_normativa" id="fuente-norma-<?= e($codigo) ?>">
                                                    <?php foreach ($opcionesFuenteNorma as $opcionFuente): ?>
                                                        <option value="<?= e($opcionFuente) ?>"<?= (string)($datosEstructurados['fuente_normativa'] ?? '') === $opcionFuente ? ' selected' : '' ?>><?= e($opcionFuente) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <div class="cse-inline-help">Consulta oficial: <a href="<?= e($rutaMidasBase) ?>" target="_blank" rel="noopener">Abrir MIDAS</a> y <a href="<?= e($rutaGeodata) ?>" target="_blank" rel="noopener">Abrir geoportal POT/MIDAS</a>.</div>
                                            </div>
                                            <div class="cse-form-span">
                                                <label class="form-label" for="cartografia-pot-<?= e($codigo) ?>">Capas POT / MIDAS de referencia</label>
                                                <input class="form-control" type="text" name="cartografia_oficial" id="cartografia-pot-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['cartografia_oficial'] ?? '')) ?>" placeholder="PFG 5/5 | PFU 2/5 | PFU 5/5">
                                                <div class="cse-inline-help">Registrar aqui las capas realmente revisadas por el analista. Base sugerida: <a href="<?= e($rutaClasificacion) ?>" target="_blank" rel="noopener">PFG 5/5</a>, <a href="<?= e($rutaTratamiento) ?>" target="_blank" rel="noopener">PFU 2/5</a> y <a href="<?= e($rutaUsos) ?>" target="_blank" rel="noopener">PFU 5/5</a>.</div>
                                            </div>
                                        <?php endif; ?>
                                        <div class="cse-form-span"<?= $bloquePilotoCompleto ? ' data-cse-piloto-auto="1"' : '' ?>>
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-3">Parametros normativos para entregable</h4>
                                                <div class="cse-norm-grid">
                                                    <div class="cse-norm-card">
                                                        <div class="cse-norm-card-title">Tratamiento urbanistico</div>
                                                        <select class="form-select" name="tratamiento_urbanistico" id="tratamiento-urb-<?= e($codigo) ?>">
                                                            <?php foreach ($opcionesTratamiento as $opcionTratamiento): ?>
                                                                <option value="<?= e($opcionTratamiento) ?>"<?= (string)($datosEstructurados['tratamiento_urbanistico'] ?? '') === $opcionTratamiento ? ' selected' : '' ?>><?= e($opcionTratamiento) ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                        <div class="cse-inline-help">Consulta oficial: <a href="<?= e($rutaTratamiento) ?>" target="_blank" rel="noopener">Abrir PFU 2/5 Tratamientos urbanisticos</a>.</div>
                                                        <div class="cse-inline-help">Dato manual: el analista debe validar este valor directamente contra la capa oficial y seleccionarlo en esta lista desplegable.</div>
                                                    </div>
                                                    <div class="cse-norm-card">
                                                        <div class="cse-norm-card-title">Area de actividad</div>
                                                        <?php if ($bloquePilotoCompleto): ?>
                                                            <input class="form-control" type="text" name="area_actividad" id="area-actividad-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['area_actividad'] ?? '')) ?>" readonly>
                                                        <?php else: ?>
                                                            <select class="form-select" name="area_actividad" id="area-actividad-<?= e($codigo) ?>">
                                                                <?php foreach ($opcionesAreaActividad as $opcionArea): ?>
                                                                    <option value="<?= e($opcionArea) ?>"<?= (string)($datosEstructurados['area_actividad'] ?? '') === $opcionArea ? ' selected' : '' ?>><?= e($opcionArea) ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        <?php endif; ?>
                                                        <div class="cse-inline-help">Consulta oficial: <a href="<?= e($rutaUsos) ?>" target="_blank" rel="noopener">Abrir PFU 5/5 Usos del suelo</a>. Este dato se contrasta con la infografia barrial.</div>
                                                        <div class="cse-inline-help">Si sigue en pendiente, significa que aun no se ha cerrado la validacion manual para este barrio.</div>
                                                    </div>
                                                    <div class="cse-norm-card">
                                                        <div class="cse-norm-card-title">Uso principal del sector</div>
                                                        <?php if ($bloquePilotoCompleto): ?>
                                                            <input class="form-control" type="text" name="uso_principal_sector" id="uso-princ-sector-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['uso_principal_sector'] ?? '')) ?>" readonly>
                                                        <?php else: ?>
                                                            <select class="form-select" name="uso_principal_sector" id="uso-princ-sector-<?= e($codigo) ?>">
                                                                <?php foreach ($opcionesUsoNormativo as $opcionUso): ?>
                                                                    <option value="<?= e($opcionUso) ?>"<?= (string)($datosEstructurados['uso_principal_sector'] ?? '') === $opcionUso ? ' selected' : '' ?>><?= e($opcionUso) ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        <?php endif; ?>
                                                        <div class="cse-inline-help">Consulta oficial: <a href="<?= e($rutaMidasBase) ?>" target="_blank" rel="noopener">Abrir MIDAS</a> y <a href="<?= e($rutaUsos) ?>" target="_blank" rel="noopener">Abrir PFU 5/5</a>.</div>
                                                    </div>
                                                    <div class="cse-norm-card is-wide">
                                                        <div class="cse-norm-card-title">Usos complementarios o compatibles</div>
                                                        <input class="form-control" type="text" name="usos_compatibles_sector" id="usos-comp-sector-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['usos_compatibles_sector'] ?? '')) ?>" placeholder="Ej: Institucional, comercial de apoyo, servicios"<?= $bloquePilotoCompleto ? ' readonly' : '' ?>>
                                                        <div class="cse-inline-help">Consulta oficial: <a href="<?= e($rutaUsos) ?>" target="_blank" rel="noopener">Abrir PFU 5/5 Usos del suelo</a> y registrar solo los compatibles realmente soportados.</div>
                                                    </div>
                                                    <div class="cse-norm-card">
                                                        <div class="cse-norm-card-title">Usos restringidos o condicionados</div>
                                                        <input class="form-control" type="text" name="usos_restringidos_sector" id="usos-restr-sector-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['usos_restringidos_sector'] ?? '')) ?>" placeholder="Solo si la capa o la norma sectorial lo soportan"<?= $bloquePilotoCompleto ? ' readonly' : '' ?>>
                                                        <div class="cse-inline-help">Consulta oficial: <a href="<?= e($rutaUsos) ?>" target="_blank" rel="noopener">Abrir PFU 5/5</a> y revisar la lectura normativa del barrio.</div>
                                                    </div>
                                                    <div class="cse-norm-card">
                                                        <div class="cse-norm-card-title">Usos prohibidos</div>
                                                        <input class="form-control" type="text" name="usos_prohibidos_sector" id="usos-proh-sector-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['usos_prohibidos_sector'] ?? '')) ?>" placeholder="Registrar solo cuando la norma sectorial sea clara"<?= $bloquePilotoCompleto ? ' readonly' : '' ?>>
                                                        <div class="cse-inline-help">Consulta oficial: <a href="<?= e($rutaUsos) ?>" target="_blank" rel="noopener">Abrir PFU 5/5</a> y documentar solo la prohibicion que sea clara.</div>
                                                    </div>
                                                    <div class="cse-norm-card">
                                                        <div class="cse-norm-card-title">Restricciones o afectaciones sectoriales</div>
                                                        <textarea class="form-control" name="restricciones_sectoriales" id="restricciones-sector-<?= e($codigo) ?>" rows="4"<?= $bloquePilotoCompleto ? ' readonly' : '' ?>><?= e((string)($datosEstructurados['restricciones_sectoriales'] ?? '')) ?></textarea>
                                                        <div class="cse-inline-help">Cruzar MIDAS, cartografia POT y observacion del sector; aqui caben afectaciones, corredores, servidumbres o condicionantes territoriales.</div>
                                                    </div>
                                                    <div class="cse-norm-card is-wide">
                                                        <div class="cse-norm-card-title">Soporte normativo sectorial</div>
                                                        <textarea class="form-control" name="soporte_normativo_sector" id="sop-normativo-<?= e($codigo) ?>" rows="4"<?= $bloquePilotoCompleto ? ' readonly' : '' ?>><?= e((string)($datosEstructurados['soporte_normativo_sector'] ?? '')) ?></textarea>
                                                        <div class="cse-inline-help">Si lo dejas vacio, el sistema arma una sintesis base con norma, cartografia y clasificacion sectorial.</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php elseif ($codigo === '06'): ?>
                                        <?php
                                        $viasSeleccionadas = is_array($datosEstructurados['vias_seleccionadas'] ?? null) ? $datosEstructurados['vias_seleccionadas'] : [];
                                        $senalizacionEstado = is_array($datosEstructurados['senalizacion_estado'] ?? null) ? $datosEstructurados['senalizacion_estado'] : [];
                                        $senalizacionSeleccionada = is_array($datosEstructurados['senalizacion_seleccionada'] ?? null) ? $datosEstructurados['senalizacion_seleccionada'] : [];
                                        $mapaViasMarcadas = trim((string)($datosEstructurados['mapa_vias_marcadas'] ?? ''));
                                        $viasDetalle06 = is_array($datosEstructurados['vias_detalle'] ?? null) ? $cseNormalizarFilasTexto($datosEstructurados['vias_detalle']) : [];
                                        $viasDetalle06 += [
                                            'principal' => [
                                                'nombre' => trim((string)($datosEstructurados['via_acceso_principal'] ?? '')),
                                                'descripcion' => trim((string)($datosEstructurados['via_acceso_principal_descripcion'] ?? '')),
                                                'numero_calzadas' => trim((string)($datosEstructurados['numero_calzadas'] ?? 'Una calzada')),
                                                'numero_carriles' => trim((string)($datosEstructurados['numero_carriles'] ?? 'Dos carriles')),
                                                'separador_central' => trim((string)($datosEstructurados['separador_central'] ?? 'No')),
                                                'sardineles' => trim((string)($datosEstructurados['sardineles'] ?? 'Si')),
                                                'andenes' => trim((string)($datosEstructurados['andenes'] ?? 'Si')),
                                                'sentido_vial' => trim((string)($datosEstructurados['sentido_vial'] ?? 'Doble sentido')),
                                                'bulevar' => trim((string)($datosEstructurados['bulevar'] ?? 'No')),
                                                'estado_conservacion' => trim((string)($datosEstructurados['estado_conservacion'] ?? 'Bueno')),
                                                'senalizacion_estado' => $senalizacionEstado,
                                                'observacion_senalizacion' => trim((string)($datosEstructurados['observacion_senalizacion'] ?? '')),
                                            ],
                                            'secundaria' => [
                                                'nombre' => trim((string)($datosEstructurados['via_acceso_secundaria'] ?? '')),
                                                'descripcion' => trim((string)($datosEstructurados['via_acceso_secundaria_descripcion'] ?? '')),
                                                'numero_calzadas' => trim((string)($datosEstructurados['numero_calzadas'] ?? 'Una calzada')),
                                                'numero_carriles' => trim((string)($datosEstructurados['numero_carriles'] ?? 'Dos carriles')),
                                                'separador_central' => trim((string)($datosEstructurados['separador_central'] ?? 'No')),
                                                'sardineles' => trim((string)($datosEstructurados['sardineles'] ?? 'Si')),
                                                'andenes' => trim((string)($datosEstructurados['andenes'] ?? 'Si')),
                                                'sentido_vial' => trim((string)($datosEstructurados['sentido_vial'] ?? 'Doble sentido')),
                                                'bulevar' => trim((string)($datosEstructurados['bulevar'] ?? 'No')),
                                                'estado_conservacion' => trim((string)($datosEstructurados['estado_conservacion'] ?? 'Bueno')),
                                                'senalizacion_estado' => $senalizacionEstado,
                                                'observacion_senalizacion' => trim((string)($datosEstructurados['observacion_senalizacion'] ?? '')),
                                            ],
                                            'interna_1' => [
                                                'nombre' => trim((string)($datosEstructurados['via_interna_1'] ?? '')),
                                                'descripcion' => trim((string)($datosEstructurados['via_interna_1_descripcion'] ?? '')),
                                                'numero_calzadas' => trim((string)($datosEstructurados['numero_calzadas'] ?? 'Una calzada')),
                                                'numero_carriles' => trim((string)($datosEstructurados['numero_carriles'] ?? 'Dos carriles')),
                                                'separador_central' => trim((string)($datosEstructurados['separador_central'] ?? 'No')),
                                                'sardineles' => trim((string)($datosEstructurados['sardineles'] ?? 'Si')),
                                                'andenes' => trim((string)($datosEstructurados['andenes'] ?? 'Si')),
                                                'sentido_vial' => trim((string)($datosEstructurados['sentido_vial'] ?? 'Doble sentido')),
                                                'bulevar' => trim((string)($datosEstructurados['bulevar'] ?? 'No')),
                                                'estado_conservacion' => trim((string)($datosEstructurados['estado_conservacion'] ?? 'Bueno')),
                                                'senalizacion_estado' => $senalizacionEstado,
                                                'observacion_senalizacion' => trim((string)($datosEstructurados['observacion_senalizacion'] ?? '')),
                                            ],
                                            'interna_2' => [
                                                'nombre' => trim((string)($datosEstructurados['via_interna_2'] ?? '')),
                                                'descripcion' => trim((string)($datosEstructurados['via_interna_2_descripcion'] ?? '')),
                                                'numero_calzadas' => trim((string)($datosEstructurados['numero_calzadas'] ?? 'Una calzada')),
                                                'numero_carriles' => trim((string)($datosEstructurados['numero_carriles'] ?? 'Dos carriles')),
                                                'separador_central' => trim((string)($datosEstructurados['separador_central'] ?? 'No')),
                                                'sardineles' => trim((string)($datosEstructurados['sardineles'] ?? 'Si')),
                                                'andenes' => trim((string)($datosEstructurados['andenes'] ?? 'Si')),
                                                'sentido_vial' => trim((string)($datosEstructurados['sentido_vial'] ?? 'Doble sentido')),
                                                'bulevar' => trim((string)($datosEstructurados['bulevar'] ?? 'No')),
                                                'estado_conservacion' => trim((string)($datosEstructurados['estado_conservacion'] ?? 'Bueno')),
                                                'senalizacion_estado' => $senalizacionEstado,
                                                'observacion_senalizacion' => trim((string)($datosEstructurados['observacion_senalizacion'] ?? '')),
                                            ],
                                            'interna_3' => [
                                                'nombre' => trim((string)($datosEstructurados['via_interna_3'] ?? '')),
                                                'descripcion' => trim((string)($datosEstructurados['via_interna_3_descripcion'] ?? '')),
                                                'numero_calzadas' => trim((string)($datosEstructurados['numero_calzadas'] ?? 'Una calzada')),
                                                'numero_carriles' => trim((string)($datosEstructurados['numero_carriles'] ?? 'Dos carriles')),
                                                'separador_central' => trim((string)($datosEstructurados['separador_central'] ?? 'No')),
                                                'sardineles' => trim((string)($datosEstructurados['sardineles'] ?? 'Si')),
                                                'andenes' => trim((string)($datosEstructurados['andenes'] ?? 'Si')),
                                                'sentido_vial' => trim((string)($datosEstructurados['sentido_vial'] ?? 'Doble sentido')),
                                                'bulevar' => trim((string)($datosEstructurados['bulevar'] ?? 'No')),
                                                'estado_conservacion' => trim((string)($datosEstructurados['estado_conservacion'] ?? 'Bueno')),
                                                'senalizacion_estado' => $senalizacionEstado,
                                                'observacion_senalizacion' => trim((string)($datosEstructurados['observacion_senalizacion'] ?? '')),
                                            ],
                                        ];
                                        $viasDetalleEtiquetas06 = [
                                            'principal' => 'Ficha de la via de acceso principal',
                                            'secundaria' => 'Ficha de la via de acceso secundaria',
                                            'interna_1' => 'Ficha de la via interna 1',
                                            'interna_2' => 'Ficha de la via interna 2',
                                            'interna_3' => 'Ficha de la via interna 3',
                                        ];
                                        $opcionesViasAcceso = $cseCatalogoViasAcceso;
                                        foreach ($viasSeleccionadas as $viaSeleccionadaTmp) {
                                            $opcionesViasAcceso = $cseAnexarValorSiFalta($opcionesViasAcceso, $viaSeleccionadaTmp);
                                        }
                                        if ($senalizacionEstado === [] && $senalizacionSeleccionada !== []) {
                                            foreach ($senalizacionSeleccionada as $senalTmp) {
                                                $claveLegacy = '';
                                                $txtLegacy = mb_strtolower(trim((string)$senalTmp));
                                                if (str_contains($txtLegacy, 'vertical')) {
                                                    $claveLegacy = 'senal_reglamentarias';
                                                } elseif (str_contains($txtLegacy, 'horizontal') || str_contains($txtLegacy, 'pasos peatonales')) {
                                                    $claveLegacy = 'demarcacion_horizontal';
                                                } elseif (str_contains($txtLegacy, 'semaforo')) {
                                                    $claveLegacy = 'semaforos_control';
                                                } elseif (str_contains($txtLegacy, 'reductor')) {
                                                    $claveLegacy = 'reductores_velocidad';
                                                } elseif (str_contains($txtLegacy, 'nomenclatura')) {
                                                    $claveLegacy = 'nomenclatura_vial';
                                                } elseif (str_contains($txtLegacy, 'paradero')) {
                                                    $claveLegacy = 'paraderos_senalizados';
                                                }
                                                if ($claveLegacy !== '') {
                                                    $senalizacionEstado[$claveLegacy] = 'Si';
                                                }
                                            }
                                        }
                                        $datos02Trafico = [];
                                        $datos02JsonTrafico = trim((string)($catalogoSecciones['02']['datos_estructurados_json'] ?? ''));
                                        if ($datos02JsonTrafico !== '') {
                                            $tmp02Trafico = json_decode($datos02JsonTrafico, true);
                                            if (is_array($tmp02Trafico)) {
                                                $datos02Trafico = $tmp02Trafico;
                                            }
                                        }
                                        $latTrafico = trim((string)($datos02Trafico['latitud_centro'] ?? ''));
                                        $lngTrafico = trim((string)($datos02Trafico['longitud_centro'] ?? ''));
                                        $traficoUrl06 = '';
                                        if ($latTrafico !== '' && $lngTrafico !== '') {
                                            $traficoUrl06 = 'https://www.google.com/maps/@?api=1&map_action=map&center=' . rawurlencode($latTrafico . ',' . $lngTrafico) . '&zoom=15&basemap=roadmap&layer=traffic';
                                        }
                                        ?>
                                        <div class="cse-form-span">
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-3">Vias y senalizacion vial</h4>
                                                <p class="text-secondary mb-0">Primero identifica como se accede al barrio; despues registra las vias internas mas relevantes, con enfasis en la senalizacion observada. La via puntual del inmueble se analizara mas adelante, en la ficha del predio.</p>
                                                <?php if ($traficoUrl06 !== ''): ?>
                                                    <div class="mt-3">
                                                        <a class="btn btn-outline-primary btn-sm" href="<?= e($traficoUrl06) ?>" target="_blank" rel="noopener">Abrir trafico actual</a>
                                                        <div class="cse-inline-help">Apoyo visual en Google Maps. Sirve para lectura de conectividad y congestion actual, no como dato tecnico permanente del estudio.</div>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="cse-inline-help mt-3">El boton de trafico se habilita cuando la ficha tenga coordenadas validadas para centrar correctamente el mapa.</div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-2">Mapa del barrio con vias marcadas</h4>
                                                <p class="text-secondary mb-0">Pega (`Ctrl+V`) o arrastra aqui la captura del mapa con las vias resaltadas. Asi el analista deja el soporte grafico de la lectura vial sin depender de URLs externas.</p>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <input type="hidden" name="mapa_vias_marcadas" id="mapa-vias-data-<?= e($codigo) ?>" value="<?= e($mapaViasMarcadas) ?>">
                                            <div class="cse-map-frame cse-figure-media" id="mapa-vias-preview-<?= e($codigo) ?>" tabindex="0">
                                                <?php if ($mapaViasMarcadas !== ''): ?>
                                                    <img src="<?= e($mapaViasMarcadas) ?>" alt="Mapa del barrio con vias marcadas">
                                                <?php else: ?>
                                                    <div class="cse-map-placeholder">Pega aqui la imagen del mapa con las vias marcadas.</div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="cse-inline-help" id="mapa-vias-help-<?= e($codigo) ?>">Pega aqui con `Ctrl+V`, arrastra una imagen o usa el cargador de archivo.</div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="mapa-vias-archivo-<?= e($codigo) ?>">Archivo del mapa con vias</label>
                                            <input class="form-control" type="file" id="mapa-vias-archivo-<?= e($codigo) ?>" accept=".png,.jpg,.jpeg,.webp">
                                        </div>
                                        <?php
                                        $viasComparables06 = [];
                                        foreach ($viasDetalleEtiquetas06 as $claveViaDetalle06 => $tituloViaDetalle06) {
                                            $filaViaDetalle06 = is_array($viasDetalle06[$claveViaDetalle06] ?? null) ? $viasDetalle06[$claveViaDetalle06] : [];
                                            $nombreViaDetalle06 = trim((string)($filaViaDetalle06['nombre'] ?? ''));
                                            if ($nombreViaDetalle06 === '') {
                                                $nombreViaDetalle06 = trim((string)match ($claveViaDetalle06) {
                                                    'principal' => $datosEstructurados['via_acceso_principal'] ?? '',
                                                    'secundaria' => $datosEstructurados['via_acceso_secundaria'] ?? '',
                                                    'interna_1' => $datosEstructurados['via_interna_1'] ?? '',
                                                    'interna_2' => $datosEstructurados['via_interna_2'] ?? '',
                                                    'interna_3' => $datosEstructurados['via_interna_3'] ?? '',
                                                    default => '',
                                                });
                                            }
                                            if ($nombreViaDetalle06 === '') {
                                                $nombreViaDetalle06 = $tituloViaDetalle06;
                                            }
                                            if (trim((string)($filaViaDetalle06['descripcion'] ?? '')) === '') {
                                                $filaViaDetalle06['descripcion'] = (string)match ($claveViaDetalle06) {
                                                    'principal' => $datosEstructurados['via_acceso_principal_descripcion'] ?? '',
                                                    'secundaria' => $datosEstructurados['via_acceso_secundaria_descripcion'] ?? '',
                                                    'interna_1' => $datosEstructurados['via_interna_1_descripcion'] ?? '',
                                                    'interna_2' => $datosEstructurados['via_interna_2_descripcion'] ?? '',
                                                    'interna_3' => $datosEstructurados['via_interna_3_descripcion'] ?? '',
                                                    default => '',
                                                };
                                            }
                                            $viasComparables06[$claveViaDetalle06] = $filaViaDetalle06 + ['nombre' => $nombreViaDetalle06];
                                        }
                                        $redactarViaTecnica06 = static function (array $via, array $catalogoSenales): string {
                                            $nombre = trim((string)($via['nombre'] ?? ''));
                                            if ($nombre === '') {
                                                return '';
                                            }
                                            $descripcion = trim((string)($via['descripcion'] ?? ''));
                                            $partes = [];
                                            $partes[] = 'La via ' . $nombre . ($descripcion !== '' ? ' ' . mb_strtolower($descripcion) : '') . '.';
                                            $partes[] = 'Presenta ' . mb_strtolower(trim((string)($via['numero_calzadas'] ?? ''))) . ' y ' . mb_strtolower(trim((string)($via['numero_carriles'] ?? ''))) . '.';
                                            $rasgos = [];
                                            $rasgos[] = 'separador central ' . mb_strtolower(trim((string)($via['separador_central'] ?? 'No')));
                                            $rasgos[] = 'sardineles ' . mb_strtolower(trim((string)($via['sardineles'] ?? 'No')));
                                            $rasgos[] = 'andenes ' . mb_strtolower(trim((string)($via['andenes'] ?? 'No')));
                                            $rasgos[] = 'sentido vial ' . mb_strtolower(trim((string)($via['sentido_vial'] ?? '')));
                                            $rasgos[] = 'bulevar ' . mb_strtolower(trim((string)($via['bulevar'] ?? 'No')));
                                            $partes[] = 'En su configuracion fisica se observa ' . implode(', ', $rasgos) . '.';
                                            $estado = trim((string)($via['estado_conservacion'] ?? ''));
                                            if ($estado !== '') {
                                                $partes[] = 'Su estado de conservacion se califica como ' . mb_strtolower($estado) . '.';
                                            }
                                            $senal = is_array($via['senalizacion_estado'] ?? null) ? $via['senalizacion_estado'] : [];
                                            $presentes = [];
                                            foreach ($catalogoSenales as $clave => $cfg) {
                                                if (trim((string)($senal[$clave] ?? '')) === 'Si') {
                                                    $presentes[] = mb_strtolower(trim((string)($cfg['titulo'] ?? $clave)));
                                                }
                                            }
                                            if ($presentes !== []) {
                                                $partes[] = 'En materia de senalizacion vial se identifica presencia de ' . implode(', ', array_slice($presentes, 0, 6)) . '.';
                                            }
                                            $obs = trim((string)($via['observacion_senalizacion'] ?? ''));
                                            if ($obs !== '') {
                                                $partes[] = $obs;
                                            }
                                            return implode(' ', $partes);
                                        };
                                        $redaccionConsolidadaVias06 = [];
                                        foreach ($viasComparables06 as $filaViaTmp06) {
                                            $txtVia06 = $redactarViaTecnica06($filaViaTmp06, $cseCatalogoSenalizacionVial);
                                            if ($txtVia06 !== '') {
                                                $redaccionConsolidadaVias06[] = $txtVia06;
                                            }
                                        }
                                        $filaViaPrincipal06 = is_array($viasComparables06['principal'] ?? null) ? $viasComparables06['principal'] : [];
                                        ?>
                                        <div class="cse-form-span">
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-2">Corredor de actividad sobre la via principal</h4>
                                                <p class="text-secondary mb-0">Registra aqui si la via principal o su frente inmediato funcionan como corredor comercial, institucional, mixto, turistico o de servicios. Esta lectura debe reflejarse en la sintesis final del componente vial y sirve de apoyo para la lectura de estratificacion.</p>
                                                <?php if (trim((string)($filaViaPrincipal06['nombre'] ?? '')) !== ''): ?>
                                                    <div class="cse-inline-help mt-2">Via principal referida: <?= e((string)($filaViaPrincipal06['nombre'] ?? '')) ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="form-label" for="corredor-actividad-<?= e($codigo) ?>">Existencia de calles o avenidas con corredor comercial o de servicios</label>
                                            <select class="form-select" name="corredor_actividad" id="corredor-actividad-<?= e($codigo) ?>">
                                                <?php foreach ($cseCatalogoValoresVia['corredor_actividad'] as $op): ?>
                                                    <option value="<?= e($op) ?>"<?= (string)($datosEstructurados['corredor_actividad'] ?? '') === $op ? ' selected' : '' ?>><?= e($op) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label" for="tipo-corredor-<?= e($codigo) ?>">Tipo de corredor identificado</label>
                                            <select class="form-select" name="tipo_corredor_actividad" id="tipo-corredor-<?= e($codigo) ?>">
                                                <?php foreach ($cseCatalogoValoresVia['tipo_corredor_actividad'] as $op): ?>
                                                    <option value="<?= e($op) ?>"<?= (string)($datosEstructurados['tipo_corredor_actividad'] ?? '') === $op ? ' selected' : '' ?>><?= e($op) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="obs-corredor-<?= e($codigo) ?>">Calles, avenidas o tramos identificados</label>
                                            <textarea class="form-control" name="observacion_corredor_actividad" id="obs-corredor-<?= e($codigo) ?>" rows="3"><?= e((string)($datosEstructurados['observacion_corredor_actividad'] ?? '')) ?></textarea>
                                            <div class="cse-inline-help">Relaciona aqui las vias que funcionan como corredor comercial, institucional, mixto o de servicios y la condicion observada en el sector.</div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="nota-analista-vial-<?= e($codigo) ?>">Observacion complementaria del corredor</label>
                                            <textarea class="form-control" name="nota_interna_analista_vial" id="nota-analista-vial-<?= e($codigo) ?>" rows="4"><?= e((string)($datosEstructurados['nota_interna_analista_vial'] ?? '')) ?></textarea>
                                            <div class="cse-inline-help">Usa este espacio si necesitas dejar una precision adicional sobre la relacion entre la via principal identificada y la lectura urbana del sector.</div>
                                        </div>
                                        <?php if ($viasComparables06 !== []): ?>
                                            <div class="cse-form-span">
                                                <div class="cse-box cse-box-soft">
                                                    <h4 class="h6 mb-3">Caracterizacion via por via</h4>
                                                    <p class="text-secondary mb-0">Diligencia cada via en su propio acordeon. Aqui mismo quedan nombre, descripcion, foto, caracteristicas fisicas y senalizacion observada.</p>
                                                </div>
                                            </div>
                                            <?php foreach ($viasComparables06 as $claveViaTmp06 => $filaViaTmp06): ?>
                                                <?php
                                                $senalFila06 = is_array($filaViaTmp06['senalizacion_estado'] ?? null) ? $filaViaTmp06['senalizacion_estado'] : [];
                                                ?>
                                                <div class="cse-form-span">
                                                    <details class="cse-box cse-box-soft"<?= $claveViaTmp06 === array_key_first($viasComparables06) ? ' open' : '' ?>>
                                                        <summary><strong><?= e((string)($viasDetalleEtiquetas06[$claveViaTmp06] ?? 'Via')) ?>:</strong> <?= e((string)($filaViaTmp06['nombre'] ?? '')) ?></summary>
                                                        <div class="mt-3 row g-3">
                                                            <div class="col-lg-5">
                                                                <label class="form-label">Nombre de la via</label>
                                                                <input class="form-control" type="text" name="vias_detalle[<?= e((string)$claveViaTmp06) ?>][nombre]" value="<?= e((string)($filaViaTmp06['nombre'] ?? '')) ?>" placeholder="Ej: Avenida Pedro de Heredia, Variante Mamonal Gambote">
                                                                <label class="form-label mt-3">Descripcion de la via</label>
                                                                <textarea class="form-control" name="vias_detalle[<?= e((string)$claveViaTmp06) ?>][descripcion]" rows="4" placeholder="Indica su papel dentro del acceso al barrio, que conecta y que lectura urbana aporta."><?= e((string)($filaViaTmp06['descripcion'] ?? '')) ?></textarea>
                                                                <label class="form-label mt-3">Foto de inspeccion</label>
                                                                <input type="hidden" name="vias_detalle[<?= e((string)$claveViaTmp06) ?>][foto_url]" id="via-foto-data-<?= e((string)$claveViaTmp06) ?>" value="<?= e((string)($filaViaTmp06['foto_url'] ?? '')) ?>">
                                                                <div class="cse-map-frame cse-figure-media" id="via-foto-preview-<?= e((string)$claveViaTmp06) ?>" tabindex="0">
                                                                    <?php if (trim((string)($filaViaTmp06['foto_url'] ?? '')) !== ''): ?>
                                                                        <img src="<?= e((string)($filaViaTmp06['foto_url'] ?? '')) ?>" alt="Foto de la via <?= e((string)($filaViaTmp06['nombre'] ?? '')) ?>">
                                                                    <?php else: ?>
                                                                        <div class="cse-map-placeholder">Pega aqui la foto o sube el archivo.</div>
                                                                    <?php endif; ?>
                                                                </div>
                                                                <div class="cse-inline-help" id="via-foto-help-<?= e((string)$claveViaTmp06) ?>">Puedes pegar con `Ctrl+V`, arrastrar o seleccionar archivo.</div>
                                                                <input class="form-control mt-2" type="file" id="via-foto-archivo-<?= e((string)$claveViaTmp06) ?>" accept=".png,.jpg,.jpeg,.webp">
                                                            </div>
                                                            <div class="col-lg-7">
                                                                <div class="row g-3">
                                                                    <div class="col-md-6">
                                                                        <label class="form-label">Numero de calzadas</label>
                                                                        <select class="form-select" name="vias_detalle[<?= e((string)$claveViaTmp06) ?>][numero_calzadas]">
                                                                            <?php foreach ($cseCatalogoValoresVia['numero_calzadas'] as $opComp06): ?>
                                                                                <option value="<?= e($opComp06) ?>"<?= (string)($filaViaTmp06['numero_calzadas'] ?? '') === $opComp06 ? ' selected' : '' ?>><?= e($opComp06) ?></option>
                                                                            <?php endforeach; ?>
                                                                        </select>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="form-label">Numero de carriles</label>
                                                                        <select class="form-select" name="vias_detalle[<?= e((string)$claveViaTmp06) ?>][numero_carriles]">
                                                                            <?php foreach ($cseCatalogoValoresVia['numero_carriles'] as $opComp06): ?>
                                                                                <option value="<?= e($opComp06) ?>"<?= (string)($filaViaTmp06['numero_carriles'] ?? '') === $opComp06 ? ' selected' : '' ?>><?= e($opComp06) ?></option>
                                                                            <?php endforeach; ?>
                                                                        </select>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="form-label">Separador central</label>
                                                                        <select class="form-select" name="vias_detalle[<?= e((string)$claveViaTmp06) ?>][separador_central]">
                                                                            <?php foreach ($cseCatalogoValoresVia['separador_central'] as $opComp06): ?>
                                                                                <option value="<?= e($opComp06) ?>"<?= (string)($filaViaTmp06['separador_central'] ?? '') === $opComp06 ? ' selected' : '' ?>><?= e($opComp06) ?></option>
                                                                            <?php endforeach; ?>
                                                                        </select>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="form-label">Sardineles</label>
                                                                        <select class="form-select" name="vias_detalle[<?= e((string)$claveViaTmp06) ?>][sardineles]">
                                                                            <?php foreach ($cseCatalogoValoresVia['sardineles'] as $opComp06): ?>
                                                                                <option value="<?= e($opComp06) ?>"<?= (string)($filaViaTmp06['sardineles'] ?? '') === $opComp06 ? ' selected' : '' ?>><?= e($opComp06) ?></option>
                                                                            <?php endforeach; ?>
                                                                        </select>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="form-label">Andenes</label>
                                                                        <select class="form-select" name="vias_detalle[<?= e((string)$claveViaTmp06) ?>][andenes]">
                                                                            <?php foreach ($cseCatalogoValoresVia['andenes'] as $opComp06): ?>
                                                                                <option value="<?= e($opComp06) ?>"<?= (string)($filaViaTmp06['andenes'] ?? '') === $opComp06 ? ' selected' : '' ?>><?= e($opComp06) ?></option>
                                                                            <?php endforeach; ?>
                                                                        </select>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="form-label">Sentido vial</label>
                                                                        <select class="form-select" name="vias_detalle[<?= e((string)$claveViaTmp06) ?>][sentido_vial]">
                                                                            <?php foreach ($cseCatalogoValoresVia['sentido_vial'] as $opComp06): ?>
                                                                                <option value="<?= e($opComp06) ?>"<?= (string)($filaViaTmp06['sentido_vial'] ?? '') === $opComp06 ? ' selected' : '' ?>><?= e($opComp06) ?></option>
                                                                            <?php endforeach; ?>
                                                                        </select>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="form-label">Bulevar</label>
                                                                        <select class="form-select" name="vias_detalle[<?= e((string)$claveViaTmp06) ?>][bulevar]">
                                                                            <?php foreach ($cseCatalogoValoresVia['bulevar'] as $opComp06): ?>
                                                                                <option value="<?= e($opComp06) ?>"<?= (string)($filaViaTmp06['bulevar'] ?? '') === $opComp06 ? ' selected' : '' ?>><?= e($opComp06) ?></option>
                                                                            <?php endforeach; ?>
                                                                        </select>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="form-label">Estado de conservacion</label>
                                                                        <select class="form-select" name="vias_detalle[<?= e((string)$claveViaTmp06) ?>][estado_conservacion]">
                                                                            <?php foreach ($cseCatalogoValoresVia['estado_conservacion'] as $opComp06): ?>
                                                                                <option value="<?= e($opComp06) ?>"<?= (string)($filaViaTmp06['estado_conservacion'] ?? '') === $opComp06 ? ' selected' : '' ?>><?= e($opComp06) ?></option>
                                                                            <?php endforeach; ?>
                                                                        </select>
                                                                    </div>
                                                                </div>
                                                                <div class="mt-3">
                                                                    <label class="form-label">Checklist de senalizacion</label>
                                                                    <div class="row g-2">
                                                                        <?php foreach ($cseCatalogoSenalizacionVial as $senalClave => $senalCfg): ?>
                                                                            <?php $valorSenal = trim((string)($senalFila06[$senalClave] ?? 'Pendiente de validar')); ?>
                                                                            <div class="col-md-6">
                                                                                <label class="form-label small mb-1"><?= e($senalCfg['titulo']) ?></label>
                                                                                <select class="form-select form-select-sm" name="vias_detalle[<?= e((string)$claveViaTmp06) ?>][senalizacion_estado][<?= e($senalClave) ?>]">
                                                                                    <?php foreach (['Si', 'No', 'No aplica', 'Pendiente de validar'] as $estadoSenal): ?>
                                                                                        <option value="<?= e($estadoSenal) ?>"<?= $valorSenal === $estadoSenal ? ' selected' : '' ?>><?= e($estadoSenal) ?></option>
                                                                                    <?php endforeach; ?>
                                                                                </select>
                                                                            </div>
                                                                        <?php endforeach; ?>
                                                                    </div>
                                                                </div>
                                                                <div class="mt-3">
                                                                    <label class="form-label">Observacion de esta via</label>
                                                                    <textarea class="form-control" name="vias_detalle[<?= e((string)$claveViaTmp06) ?>][observacion_senalizacion]" rows="2"><?= e((string)($filaViaTmp06['observacion_senalizacion'] ?? '')) ?></textarea>
                                                                </div>
                                                                <div class="mt-3">
                                                                    <label class="form-label">Redaccion tecnica sugerida</label>
                                                                    <textarea class="form-control" rows="5" readonly><?= e($redactarViaTecnica06($filaViaTmp06, $cseCatalogoSenalizacionVial)) ?></textarea>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </details>
                                                </div>
                                            <?php endforeach; ?>
                                            <div class="cse-form-span">
                                                <label class="form-label">Redaccion consolidada sugerida del componente vial</label>
                                                <textarea class="form-control" rows="8" readonly><?= e(implode("\n\n", $redaccionConsolidadaVias06)) ?></textarea>
                                                <div class="cse-inline-help">Este texto integra la lectura tecnica de cada via registrada y sirve como base para el entregable.</div>
                                            </div>
                                        <?php endif; ?>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="coment-vias-<?= e($codigo) ?>">Comentario integrado del componente</label>
                                            <textarea class="form-control" name="comentario_vias_senalizacion" id="coment-vias-<?= e($codigo) ?>" rows="4"><?= e((string)($datosEstructurados['comentario_vias_senalizacion'] ?? ($datosEstructurados['comentario_vias_amoblamiento'] ?? '')) ) ?></textarea>
                                            <div class="cse-inline-help">Si lo dejas vacio, el sistema resume automaticamente vias, condicion vial y senalizacion observada.</div>
                                        </div>
                                    <?php elseif ($codigo === '07'): ?>
                                        <?php
                                        $datosAmoblamientoCompat = $datosEstructurados;
                                        $datos06CompatJson = trim((string)($catalogoSecciones['06']['datos_estructurados_json'] ?? ''));
                                        if ($datos06CompatJson !== '') {
                                            $tmp06Compat = json_decode($datos06CompatJson, true);
                                            if (is_array($tmp06Compat)) {
                                                if (!isset($datosAmoblamientoCompat['amoblamiento_seleccionado']) && isset($tmp06Compat['amoblamiento_seleccionado'])) {
                                                    $datosAmoblamientoCompat['amoblamiento_seleccionado'] = $tmp06Compat['amoblamiento_seleccionado'];
                                                }
                                                if (!isset($datosAmoblamientoCompat['dotacion_resultado']) && isset($tmp06Compat['dotacion_resultado'])) {
                                                    $datosAmoblamientoCompat['dotacion_resultado'] = $tmp06Compat['dotacion_resultado'];
                                                }
                                                if (!isset($datosAmoblamientoCompat['dotacion_detalle']) && isset($tmp06Compat['dotacion_detalle'])) {
                                                    $datosAmoblamientoCompat['dotacion_detalle'] = $tmp06Compat['dotacion_detalle'];
                                                }
                                                if (!isset($datosAmoblamientoCompat['comentario_amoblamiento']) && isset($tmp06Compat['comentario_vias_amoblamiento'])) {
                                                    $datosAmoblamientoCompat['comentario_amoblamiento'] = $tmp06Compat['comentario_vias_amoblamiento'];
                                                }
                                            }
                                        }
                                        $amoblamientoSeleccionado = is_array($datosAmoblamientoCompat['amoblamiento_seleccionado'] ?? null) ? $datosAmoblamientoCompat['amoblamiento_seleccionado'] : [];
                                        $equipamientosSeleccionados = is_array($datosAmoblamientoCompat['equipamientos_seleccionados'] ?? null) ? $datosAmoblamientoCompat['equipamientos_seleccionados'] : [];
                                        if ($equipamientosSeleccionados === []) {
                                            $legacyDotacion07 = is_array($datosAmoblamientoCompat['dotacion_resultado'] ?? null) ? $datosAmoblamientoCompat['dotacion_resultado'] : [];
                                            foreach ($cseFilasDotacionUrbana as $claveFila => $filaDotacionTmp) {
                                                if (trim((string)($legacyDotacion07[$claveFila] ?? '')) !== '') {
                                                    $equipamientosSeleccionados[] = (string)($filaDotacionTmp['titulo'] ?? $claveFila);
                                                }
                                            }
                                        }
                                        ?>
                                        <div class="cse-form-span">
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-3">Amoblamiento urbano del sector</h4>
                                                <p class="text-secondary mb-0">Aqui registramos el mobiliario y la dotacion urbana que apoyan la habitabilidad, permanencia y funcionamiento del barrio.</p>
                                                <div class="cse-inline-help mt-2">Primero marca el inventario observado dentro de su categoria. Despues completa la lectura por tipo de dotacion para dejar claro el alcance de cada grupo.</div>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label">Inventario clasificado de amoblamiento observado</label>
                                            <div class="row g-3">
                                                <?php foreach ($cseCategoriasInventarioAmoblamiento as $categoriaInventario): ?>
                                                    <div class="col-lg-6">
                                                        <div class="cse-box cse-box-soft h-100" data-amoblamiento-categoria="<?= e($categoriaInventario['titulo']) ?>">
                                                            <h5 class="h6 mb-2"><?= e($categoriaInventario['titulo']) ?></h5>
                                                            <p class="text-secondary small mb-3"><?= e($categoriaInventario['alcance']) ?></p>
                                                            <div class="cse-inline-help mb-3"><?= e((string)($categoriaInventario['ejemplos'] ?? '')) ?></div>
                                                            <div class="cse-checkgrid">
                                                                <?php foreach ((array)($categoriaInventario['items'] ?? []) as $amoblamiento): ?>
                                                                    <label class="cse-checkitem">
                                                                        <input type="checkbox" name="amoblamiento_seleccionado[]" value="<?= e($amoblamiento) ?>"<?= in_array($amoblamiento, $amoblamientoSeleccionado, true) ? ' checked' : '' ?>>
                                                                        <span><?= e($amoblamiento) ?></span>
                                                                    </label>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-2">Equipamientos y dotacion complementaria del sector</h4>
                                                <p class="text-secondary mb-0">Este bloque no corresponde al amoblamiento urbano puntual. Aqui registramos solo un checklist de equipamientos y servicios del entorno que complementan la funcionalidad del sector y ayudan a la lectura valuatoria.</p>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <div class="row g-3">
                                                <?php foreach ($cseFilasDotacionUrbana as $claveFila => $fila): ?>
                                                    <div class="col-lg-6">
                                                        <div class="cse-box cse-box-soft h-100" data-dotacion-titulo="<?= e($fila['titulo']) ?>">
                                                            <label class="form-label"><?= e($fila['titulo']) ?></label>
                                                            <div class="cse-inline-help mb-2"><?= e((string)($fila['alcance'] ?? '')) ?></div>
                                                            <div class="cse-inline-help mb-2"><?= e((string)($fila['ejemplos'] ?? '')) ?></div>
                                                            <label class="cse-checkitem mt-2">
                                                                <input type="checkbox" name="equipamientos_seleccionados[]" value="<?= e($fila['titulo']) ?>"<?= in_array((string)$fila['titulo'], $equipamientosSeleccionados, true) ? ' checked' : '' ?>>
                                                                <span>Presente en el sector</span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="coment-amoblamiento-<?= e($codigo) ?>">Comentario integrado del componente</label>
                                            <textarea class="form-control" name="comentario_amoblamiento" id="coment-amoblamiento-<?= e($codigo) ?>" rows="4"><?= e((string)($datosAmoblamientoCompat['comentario_amoblamiento'] ?? '')) ?></textarea>
                                            <div class="cse-inline-help">Si lo dejas vacio, el sistema resume automaticamente el amoblamiento urbano y los equipamientos complementarios observados.</div>
                                        </div>
                                    <?php elseif ($codigo === '08'): ?>
                                        <?php
                                        $opcionesEstratoPredominante = $cseAnexarValorSiFalta($cseOpcionesEstratoPredominante, $datosEstructurados['estrato_predominante'] ?? '');
                                        $opcionesFuenteEstratificacion = $cseAnexarValorSiFalta($cseOpcionesFuenteEstratificacion, $datosEstructurados['fuente_estratificacion'] ?? '');
                                        $opcionesHomogeneidadEstrato = $cseAnexarValorSiFalta($cseOpcionesHomogeneidadEstrato, $datosEstructurados['homogeneidad_estrato'] ?? '');
                                        $datos06EstratoJson = trim((string)($catalogoSecciones['06']['datos_estructurados_json'] ?? ''));
                                        $datos06Estrato = [];
                                        if ($datos06EstratoJson !== '') {
                                            $tmp06Estrato = json_decode($datos06EstratoJson, true);
                                            if (is_array($tmp06Estrato)) {
                                                $datos06Estrato = $tmp06Estrato;
                                            }
                                        }
                                        $comentarioEstratoVisible = trim((string)($datosEstructurados['comentario_estratificacion'] ?? ''));
                                        if ($comentarioEstratoVisible === '') {
                                            $estratoVisible = trim((string)($datosEstructurados['estrato_predominante'] ?? ''));
                                            $comentarioEstratoVisible = 'La estratificacion socioeconomica corresponde a una clasificacion definida por la autoridad distrital o municipal competente, por lo que otras fuentes de consulta, incluido el DANE, deben entenderse como referentes de apoyo y no como determinantes finales, especialmente cuando su nivel de actualizacion no coincide con las condiciones actuales del sector. Para efectos del analisis, se toma como referencia la estratificacion predominante del entorno que rodea el inmueble, la cual se estima en estrato ' . ($estratoVisible !== '' ? $estratoVisible : '[X]') . ', considerando la continuidad urbana, la configuracion del sector y la lectura general de sus caracteristicas residenciales y funcionales. En consecuencia, la caracterizacion no se limita al predio puntual, sino que busca establecer la condicion predominante del sector en el que este se inserta.';
                                            $corredorVisible = trim((string)($datos06Estrato['corredor_actividad'] ?? ''));
                                            $tipoCorredorVisible = trim((string)($datos06Estrato['tipo_corredor_actividad'] ?? ''));
                                            if ($corredorVisible === 'Si' || $corredorVisible === 'Parcial') {
                                                $comentarioEstratoVisible .= "\n\nAdicionalmente, se identifican ejes viales o tramos con dinamica ";
                                                $comentarioEstratoVisible .= ($tipoCorredorVisible !== '' && $tipoCorredorVisible !== 'Pendiente de validar')
                                                    ? mb_strtolower($tipoCorredorVisible)
                                                    : 'comercial o de servicios';
                                                $comentarioEstratoVisible .= ' que complementan la lectura urbana del sector. Esta condicion se incorpora como elemento descriptivo del entorno, sin que ello implique por si sola una modificacion de la estratificacion predominante del sector. La informacion complementaria asociada a la malla vial, senalizacion y condiciones particulares del entorno podra consultarse en el modulo correspondiente.';
                                            }
                                        }
                                        ?>
                                        <div class="cse-form-span">
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-3">Estratificacion socioeconomica del sector</h4>
                                                <p class="text-secondary mb-0">Registra el estrato predominante del sector y deja una sintesis generica que pueda pasar al entregable final. Si en Vias y senalizacion se identificaron corredores comerciales o de servicios, esa lectura complementa la caracterizacion, pero no cambia por si sola el estrato predominante.</p>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="form-label" for="fuente-estrato-<?= e($codigo) ?>">Fuente principal</label>
                                            <select class="form-select" name="fuente_estratificacion" id="fuente-estrato-<?= e($codigo) ?>">
                                                <?php foreach ($opcionesFuenteEstratificacion as $opcionFuente): ?>
                                                    <option value="<?= e($opcionFuente) ?>"<?= (string)($datosEstructurados['fuente_estratificacion'] ?? '') === $opcionFuente ? ' selected' : '' ?>><?= e($opcionFuente) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="cse-inline-help">Toma este dato del certificado de estratificacion, Planeacion Distrital, MIDAS, factura verificada o soporte oficial disponible.</div>
                                        </div>
                                        <div>
                                            <label class="form-label" for="estrato-pred-<?= e($codigo) ?>">Estrato predominante</label>
                                            <select class="form-select" name="estrato_predominante" id="estrato-pred-<?= e($codigo) ?>">
                                                <option value="">Sin definir</option>
                                                <?php foreach ($opcionesEstratoPredominante as $opcionEstrato): ?>
                                                    <option value="<?= e($opcionEstrato) ?>"<?= (string)($datosEstructurados['estrato_predominante'] ?? '') === $opcionEstrato ? ' selected' : '' ?>><?= e($opcionEstrato) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="cse-inline-help">Corresponde al estrato que domina en el sector como conjunto, no necesariamente al frente puntual del inmueble.</div>
                                        </div>
                                        <div>
                                            <label class="form-label" for="homog-estrato-<?= e($codigo) ?>">Comportamiento del sector</label>
                                            <select class="form-select" name="homogeneidad_estrato" id="homog-estrato-<?= e($codigo) ?>">
                                                <?php foreach ($opcionesHomogeneidadEstrato as $opcionHomogeneidad): ?>
                                                    <option value="<?= e($opcionHomogeneidad) ?>"<?= (string)($datosEstructurados['homogeneidad_estrato'] ?? '') === $opcionHomogeneidad ? ' selected' : '' ?>><?= e($opcionHomogeneidad) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="cse-inline-help">Define si el barrio es uniforme o si presenta transiciones por corredores comerciales, institucionales, mixtos o cambios de tejido.</div>
                                        </div>
                                        <?php foreach (['1', '2', '3', '4', '5', '6'] as $estratoNum): ?>
                                            <div>
                                                <label class="form-label" for="porc-estrato-<?= e($codigo . '-' . $estratoNum) ?>">% estrato <?= e($estratoNum) ?></label>
                                                <input class="form-control" type="number" min="0" max="100" step="0.01" name="porcentaje_estrato_<?= e($estratoNum) ?>" id="porc-estrato-<?= e($codigo . '-' . $estratoNum) ?>" value="<?= e((string)($datosEstructurados['porcentaje_estrato_' . $estratoNum] ?? '')) ?>" placeholder="0.00">
                                                <div class="cse-inline-help">Estimacion tecnica del peso aproximado de este estrato dentro del sector analizado.</div>
                                            </div>
                                        <?php endforeach; ?>
                                        <div>
                                            <label class="form-label" for="porc-no-res-<?= e($codigo) ?>">% corredores no residenciales / transicion</label>
                                            <input class="form-control" type="number" min="0" max="100" step="0.01" name="porcentaje_no_residencial" id="porc-no-res-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['porcentaje_no_residencial'] ?? '')) ?>" placeholder="0.00">
                                            <div class="cse-inline-help">Sale de la lectura del modulo de vias y del trabajo de campo. Usalo cuando existan frentes comerciales, institucionales, mixtos o de servicios que rompan la homogeneidad residencial.</div>
                                        </div>
                                        <div>
                                            <label class="form-label" for="total-estrato-<?= e($codigo) ?>">Total porcentual registrado</label>
                                            <input class="form-control" type="text" id="total-estrato-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['total_distribucion'] ?? '')) ?>" readonly>
                                            <div class="cse-inline-help">Idealmente debe acercarse a 100%. Si no da exacto, revisa si falta ajustar transiciones o predominio estratificado.</div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="obs-transicion-<?= e($codigo) ?>">Transiciones, mezcla o aclaraciones</label>
                                            <textarea class="form-control" name="observacion_transicion" id="obs-transicion-<?= e($codigo) ?>" rows="3"><?= e((string)($datosEstructurados['observacion_transicion'] ?? '')) ?></textarea>
                                            <div class="cse-inline-help">Ejemplo: predominio estrato 3 con transicion a estrato 4 sobre corredor comercial principal.</div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="coment-estrato-<?= e($codigo) ?>">Sintesis de estratificacion</label>
                                            <textarea class="form-control" name="comentario_estratificacion" id="coment-estrato-<?= e($codigo) ?>" rows="10"><?= e($comentarioEstratoVisible) ?></textarea>
                                            <div class="cse-inline-help">Si la dejas vacia, el sistema recupera un texto base generico para el entregable final con el estrato predominante del sector y la referencia metodologica correspondiente.</div>
                                        </div>
                                    <?php elseif ($codigo === '09'): ?>
                                        <?php
                                        $opcionesFuenteLegalidad = $cseAnexarValorSiFalta($cseOpcionesFuenteLegalidad, $datosEstructurados['fuente_legalidad'] ?? '');
                                        $opcionesEstadoLegalidad = $cseAnexarValorSiFalta($cseOpcionesEstadoLegalidad, $datosEstructurados['estado_legalidad_sector'] ?? '');
                                        $comentarioLegalidadVisible = trim((string)($datosEstructurados['comentario_legalidad'] ?? ''));
                                        if ($comentarioLegalidadVisible === '') {
                                            $comentarioLegalidadVisible = 'En terminos generales, se trata de construccion desarrollada por iniciativa de particulares dentro de un sector urbano consolidado. No obstante, desde una lectura sectorial y de entorno, no resulta tecnica ni metodologicamente procedente afirmar de manera general el estado de legalidad urbanistica de todas las construcciones que integran el sector, ni establecer si cada una de ellas cuenta o no con licencia, reconocimiento o acto administrativo particular. En consecuencia, este componente se aborda desde una perspectiva descriptiva general, limitada a la observacion del tejido urbano consolidado, su patron edificatorio y las condiciones visibles del entorno, sin sustituir la verificacion juridica o urbanistica individual que deba realizarse sobre inmuebles especificos.';
                                        }
                                        ?>
                                        <div class="cse-form-span">
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-3">Legalidad de la construccion en lectura sectorial</h4>
                                                <p class="text-secondary mb-0">Este modulo no busca certificar la legalidad individual de cada inmueble del sector. Su alcance es dejar una redaccion general, prudente y robusta para el entregable final.</p>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="form-label" for="fuente-legalidad-<?= e($codigo) ?>">Fuente principal</label>
                                            <select class="form-select" name="fuente_legalidad" id="fuente-legalidad-<?= e($codigo) ?>">
                                                <?php foreach ($opcionesFuenteLegalidad as $opcionFuente): ?>
                                                    <option value="<?= e($opcionFuente) ?>"<?= (string)($datosEstructurados['fuente_legalidad'] ?? '') === $opcionFuente ? ' selected' : '' ?>><?= e($opcionFuente) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label" for="estado-legalidad-<?= e($codigo) ?>">Enfoque del analisis</label>
                                            <select class="form-select" name="estado_legalidad_sector" id="estado-legalidad-<?= e($codigo) ?>">
                                                <?php foreach ($opcionesEstadoLegalidad as $opcionEstado): ?>
                                                    <option value="<?= e($opcionEstado) ?>"<?= (string)($datosEstructurados['estado_legalidad_sector'] ?? '') === $opcionEstado ? ' selected' : '' ?>><?= e($opcionEstado) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="obs-legalidad-<?= e($codigo) ?>">Observaciones generales del sector</label>
                                            <textarea class="form-control" name="observacion_legalidad" id="obs-legalidad-<?= e($codigo) ?>" rows="4"><?= e((string)($datosEstructurados['observacion_legalidad'] ?? '')) ?></textarea>
                                            <div class="cse-inline-help">Aqui puedes dejar una nota general sobre consolidacion del sector, patron edificatorio visible o necesidad de verificacion puntual en el inmueble objeto de avaluo.</div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="coment-legalidad-<?= e($codigo) ?>">Sintesis de legalidad de la construccion</label>
                                            <textarea class="form-control" name="comentario_legalidad" id="coment-legalidad-<?= e($codigo) ?>" rows="10"><?= e($comentarioLegalidadVisible) ?></textarea>
                                            <div class="cse-inline-help">Si la dejas vacia, el sistema recupera un texto base generico y prudente para el entregable final.</div>
                                        </div>
                                    <?php elseif ($codigo === '10'): ?>
                                        <?php
                                        $comentarioTopografiaVisible = trim((string)($datosEstructurados['comentario_topografia'] ?? ''));
                                        if ($comentarioTopografiaVisible === '') {
                                            $comentarioTopografiaVisible = 'El sector presenta una topografia predominantemente plana, con pendientes suaves que facilitan el drenaje superficial y la evacuacion de aguas lluvias. Esta condicion favorece el desarrollo de las actividades urbanas y, en una lectura general del entorno, no evidencia afectaciones topograficas significativas ni indicios que permitan asociar el sector, por esta sola condicion, con una situacion relevante de riesgo por inundacion.';
                                        }
                                        ?>
                                        <div class="cse-form-span">
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-3">Topografia del sector</h4>
                                                <p class="text-secondary mb-0">Aqui dejamos una lectura general y reusable de la topografia del sector. Si el analista advierte una condicion particular, puede complementarla en la observacion.</p>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="obs-topografia-<?= e($codigo) ?>">Observacion adicional del analista</label>
                                            <textarea class="form-control" name="observacion_topografia" id="obs-topografia-<?= e($codigo) ?>" rows="4"><?= e((string)($datosEstructurados['observacion_topografia'] ?? '')) ?></textarea>
                                            <div class="cse-inline-help">Usa este espacio solo si existen variaciones locales, sectores con menor cota, condiciones especiales de drenaje o cualquier precision relevante.</div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="coment-topografia-<?= e($codigo) ?>">Sintesis de topografia</label>
                                            <textarea class="form-control" name="comentario_topografia" id="coment-topografia-<?= e($codigo) ?>" rows="8"><?= e($comentarioTopografiaVisible) ?></textarea>
                                            <div class="cse-inline-help">Si la dejas vacia, el sistema recupera este texto base generico para el entregable final.</div>
                                        </div>
                                    <?php elseif ($codigo === '03'): ?>
                                        <?php
                                        $opcionesFuenteServicios = $cseAnexarValorSiFalta($cseOpcionesFuenteServicios, $datosEstructurados['fuente_servicios'] ?? '');
                                        $opcionesAcueducto = $cseAnexarValorSiFalta($cseOpcionesPrestadorAcueducto, $datosEstructurados['acueducto_detalle'] ?? '');
                                        $opcionesAlcantarillado = $cseAnexarValorSiFalta($cseOpcionesPrestadorAcueducto, $datosEstructurados['alcantarillado_detalle'] ?? '');
                                        $opcionesEnergia = $cseAnexarValorSiFalta($cseOpcionesPrestadorEnergia, $datosEstructurados['energia_detalle'] ?? '');
                                        $opcionesGas = $cseAnexarValorSiFalta($cseOpcionesPrestadorGas, $datosEstructurados['gas_detalle'] ?? '');
                                        $internetSeleccionado = $cseNormalizarListaTextoLibre($datosEstructurados['internet_detalle'] ?? '');
                                        $aseoSeleccionado = $cseNormalizarListaTextoLibre($datosEstructurados['aseo_detalle'] ?? '');
                                        $opcionesInternet = $cseOpcionesPrestadorInternet;
                                        foreach ($internetSeleccionado as $internetTmp) {
                                            $opcionesInternet = $cseAnexarValorSiFalta($opcionesInternet, $internetTmp);
                                        }
                                        $opcionesAseo = $cseOpcionesPrestadorAseo;
                                        foreach ($aseoSeleccionado as $aseoTmp) {
                                            $opcionesAseo = $cseAnexarValorSiFalta($opcionesAseo, $aseoTmp);
                                        }
                                        $opcionesDiagnosticoPluvial = $cseAnexarValorSiFalta($cseOpcionesDiagnosticoPluvial, $datosEstructurados['aguas_lluvias'] ?? '');
                                        $opcionesAguasLluvias = $cseAnexarValorSiFalta($cseOpcionesAguasLluvias, $datosEstructurados['aguas_lluvias_detalle'] ?? '');
                                        ?>
                                        <div class="cse-form-span">
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-3">Servicios publicos del sector</h4>
                                                <p class="text-secondary mb-0">Elige el estado del servicio y, si aplica, selecciona el prestador sugerido. Solo valida o ajusta.</p>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="fuente-servicios-<?= e($codigo) ?>">Fuente de validacion</label>
                                            <select class="form-select" name="fuente_servicios" id="fuente-servicios-<?= e($codigo) ?>">
                                                <?php foreach ($opcionesFuenteServicios as $opcionFuente): ?>
                                                    <option value="<?= e($opcionFuente) ?>"<?= (string)($datosEstructurados['fuente_servicios'] ?? '') === $opcionFuente ? ' selected' : '' ?>><?= e($opcionFuente) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label" for="acueducto-<?= e($codigo) ?>">Acueducto</label>
                                            <select class="form-select" name="acueducto" id="acueducto-<?= e($codigo) ?>">
                                                <?php foreach ($cseOpcionesCoberturaServicio as $opcionCobertura): ?>
                                                    <option value="<?= e($opcionCobertura) ?>"<?= strtoupper((string)($datosEstructurados['acueducto'] ?? '')) === $opcionCobertura ? ' selected' : '' ?>><?= e($opcionCobertura) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="acueducto-det-<?= e($codigo) ?>">Prestador de acueducto</label>
                                            <select class="form-select" name="acueducto_detalle" id="acueducto-det-<?= e($codigo) ?>">
                                                <?php foreach ($opcionesAcueducto as $opcionPrestador): ?>
                                                    <option value="<?= e($opcionPrestador) ?>"<?= (string)($datosEstructurados['acueducto_detalle'] ?? '') === $opcionPrestador ? ' selected' : '' ?>><?= e($opcionPrestador) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label" for="alcantarillado-<?= e($codigo) ?>">Alcantarillado</label>
                                            <select class="form-select" name="alcantarillado" id="alcantarillado-<?= e($codigo) ?>">
                                                <?php foreach ($cseOpcionesCoberturaServicio as $opcionCobertura): ?>
                                                    <option value="<?= e($opcionCobertura) ?>"<?= strtoupper((string)($datosEstructurados['alcantarillado'] ?? '')) === $opcionCobertura ? ' selected' : '' ?>><?= e($opcionCobertura) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="alcantarillado-det-<?= e($codigo) ?>">Prestador de alcantarillado</label>
                                            <select class="form-select" name="alcantarillado_detalle" id="alcantarillado-det-<?= e($codigo) ?>">
                                                <?php foreach ($opcionesAlcantarillado as $opcionPrestador): ?>
                                                    <option value="<?= e($opcionPrestador) ?>"<?= (string)($datosEstructurados['alcantarillado_detalle'] ?? '') === $opcionPrestador ? ' selected' : '' ?>><?= e($opcionPrestador) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label" for="energia-<?= e($codigo) ?>">Energia</label>
                                            <select class="form-select" name="energia" id="energia-<?= e($codigo) ?>">
                                                <?php foreach ($cseOpcionesCoberturaServicio as $opcionCobertura): ?>
                                                    <option value="<?= e($opcionCobertura) ?>"<?= strtoupper((string)($datosEstructurados['energia'] ?? '')) === $opcionCobertura ? ' selected' : '' ?>><?= e($opcionCobertura) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="energia-det-<?= e($codigo) ?>">Prestador de energia</label>
                                            <select class="form-select" name="energia_detalle" id="energia-det-<?= e($codigo) ?>">
                                                <?php foreach ($opcionesEnergia as $opcionPrestador): ?>
                                                    <option value="<?= e($opcionPrestador) ?>"<?= (string)($datosEstructurados['energia_detalle'] ?? '') === $opcionPrestador ? ' selected' : '' ?>><?= e($opcionPrestador) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label" for="gas-<?= e($codigo) ?>">Gas</label>
                                            <select class="form-select" name="gas" id="gas-<?= e($codigo) ?>">
                                                <?php foreach ($cseOpcionesCoberturaServicio as $opcionCobertura): ?>
                                                    <option value="<?= e($opcionCobertura) ?>"<?= strtoupper((string)($datosEstructurados['gas'] ?? '')) === $opcionCobertura ? ' selected' : '' ?>><?= e($opcionCobertura) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="gas-det-<?= e($codigo) ?>">Prestador de gas</label>
                                            <select class="form-select" name="gas_detalle" id="gas-det-<?= e($codigo) ?>">
                                                <?php foreach ($opcionesGas as $opcionPrestador): ?>
                                                    <option value="<?= e($opcionPrestador) ?>"<?= (string)($datosEstructurados['gas_detalle'] ?? '') === $opcionPrestador ? ' selected' : '' ?>><?= e($opcionPrestador) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label" for="internet-<?= e($codigo) ?>">Internet</label>
                                            <select class="form-select" name="internet" id="internet-<?= e($codigo) ?>">
                                                <?php foreach ($cseOpcionesCoberturaServicio as $opcionCobertura): ?>
                                                    <option value="<?= e($opcionCobertura) ?>"<?= strtoupper((string)($datosEstructurados['internet'] ?? '')) === $opcionCobertura ? ' selected' : '' ?>><?= e($opcionCobertura) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label">Operadores de internet</label>
                                            <div class="cse-checkgrid">
                                                <?php foreach ($opcionesInternet as $opcionPrestador): ?>
                                                    <label class="cse-checkitem">
                                                        <input type="checkbox" name="internet_detalle_lista[]" value="<?= e($opcionPrestador) ?>"<?= in_array($opcionPrestador, $internetSeleccionado, true) ? ' checked' : '' ?>>
                                                        <span><?= e($opcionPrestador) ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                            <input class="form-control mt-2" type="text" name="internet_detalle" id="internet-det-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['internet_detalle'] ?? '')) ?>" placeholder="El sistema resume aqui los operadores seleccionados.">
                                            <div class="cse-inline-help">Puedes marcar varios: Claro, Movistar, Tigo, DirecTV, ETB y otros segun cobertura.</div>
                                        </div>
                                        <div>
                                            <label class="form-label" for="aseo-<?= e($codigo) ?>">Aseo</label>
                                            <select class="form-select" name="aseo" id="aseo-<?= e($codigo) ?>">
                                                <?php foreach ($cseOpcionesCoberturaServicio as $opcionCobertura): ?>
                                                    <option value="<?= e($opcionCobertura) ?>"<?= strtoupper((string)($datosEstructurados['aseo'] ?? '')) === $opcionCobertura ? ' selected' : '' ?>><?= e($opcionCobertura) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label">Prestador de aseo</label>
                                            <div class="cse-checkgrid">
                                                <?php foreach ($opcionesAseo as $opcionPrestador): ?>
                                                    <label class="cse-checkitem">
                                                        <input type="checkbox" name="aseo_detalle_lista[]" value="<?= e($opcionPrestador) ?>"<?= in_array($opcionPrestador, $aseoSeleccionado, true) ? ' checked' : '' ?>>
                                                        <span><?= e($opcionPrestador) ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                            <input class="form-control mt-2" type="text" name="aseo_detalle" id="aseo-det-<?= e($codigo) ?>" value="<?= e((string)($datosEstructurados['aseo_detalle'] ?? '')) ?>" placeholder="El sistema resume aqui los prestadores seleccionados.">
                                            <div class="cse-inline-help">Si en el barrio operan Pacaribe y Veolia, puedes marcar ambos.</div>
                                        </div>
                                        <div>
                                            <label class="form-label" for="aguas-lluvias-<?= e($codigo) ?>">Aguas lluvias / drenaje pluvial</label>
                                            <select class="form-select" name="aguas_lluvias" id="aguas-lluvias-<?= e($codigo) ?>">
                                                <?php foreach ($opcionesDiagnosticoPluvial as $opcionPluvial): ?>
                                                    <option value="<?= e($opcionPluvial) ?>"<?= (string)($datosEstructurados['aguas_lluvias'] ?? '') === $opcionPluvial ? ' selected' : '' ?>><?= e($opcionPluvial) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="aguas-lluvias-det-<?= e($codigo) ?>">Lectura tecnica simplificada</label>
                                            <select class="form-select" name="aguas_lluvias_detalle" id="aguas-lluvias-det-<?= e($codigo) ?>">
                                                <?php foreach ($opcionesAguasLluvias as $opcionPrestador): ?>
                                                    <option value="<?= e($opcionPrestador) ?>"<?= (string)($datosEstructurados['aguas_lluvias_detalle'] ?? '') === $opcionPrestador ? ' selected' : '' ?>><?= e($opcionPrestador) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="cse-inline-help">Para sectores como Mamonal, no lo tratamos como servicio domiciliario individual sino como drenaje pluvial sectorial sujeto a validacion en campo.</div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($codigo === '11'): ?>
                                        <?php
                                        $opcionesServicioTransporte = $cseAnexarValorSiFalta($cseOpcionesServicioTransporte, $datosEstructurados['servicio_transporte_predominante'] ?? '');
                                        $opcionesCoberturaTransporte = $cseAnexarValorSiFalta($cseOpcionesCoberturaTransporte, $datosEstructurados['cobertura_transporte_sector'] ?? '');
                                        $tiposTransporteSeleccionados = is_array($datosEstructurados['tipos_transporte_identificados'] ?? null) ? $datosEstructurados['tipos_transporte_identificados'] : $cseNormalizarListaUsos($datosEstructurados['tipos_transporte_identificados'] ?? '');
                                        $infraestructuraTransporteSeleccionada = is_array($datosEstructurados['infraestructura_transporte_identificada'] ?? null) ? $datosEstructurados['infraestructura_transporte_identificada'] : $cseNormalizarListaUsos($datosEstructurados['infraestructura_transporte_identificada'] ?? '');
                                        $comentarioTransporteVisible = trim((string)($datosEstructurados['comentario_transporte'] ?? ''));
                                        if ($comentarioTransporteVisible === '') {
                                            $comentarioTransporteVisible = 'El sector cuenta con servicio de transporte que favorece su conectividad urbana, apoyado en la presencia de rutas de transporte publico y puntos de parada identificables en el entorno. De acuerdo con la cartografia tematica consultada y la lectura general del sector, la prestacion del servicio presenta cobertura funcional para la movilidad de residentes y usuarios, con articulacion a corredores viales relevantes del distrito. Esta condicion se complementa con la infraestructura vial existente y, cuando aplica, con proyectos de mejoramiento o intervencion que contribuyen a la accesibilidad del sector.';
                                        }
                                        ?>
                                        <div class="cse-form-span">
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-3">Servicio de transporte del sector</h4>
                                                <p class="text-secondary mb-0">Aqui integramos la lectura de transporte publico, rutas, paraderos e infraestructura vial de soporte, con base en MIDAS y en la validacion general del analista.</p>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="form-label" for="servicio-transporte-<?= e($codigo) ?>">Servicio de transporte predominante</label>
                                            <select class="form-select" name="servicio_transporte_predominante" id="servicio-transporte-<?= e($codigo) ?>">
                                                <?php foreach ($opcionesServicioTransporte as $opcion): ?>
                                                    <option value="<?= e($opcion) ?>"<?= (string)($datosEstructurados['servicio_transporte_predominante'] ?? '') === $opcion ? ' selected' : '' ?>><?= e($opcion) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label" for="cobertura-transporte-<?= e($codigo) ?>">Cobertura del servicio en el sector</label>
                                            <select class="form-select" name="cobertura_transporte_sector" id="cobertura-transporte-<?= e($codigo) ?>">
                                                <?php foreach ($opcionesCoberturaTransporte as $opcion): ?>
                                                    <option value="<?= e($opcion) ?>"<?= (string)($datosEstructurados['cobertura_transporte_sector'] ?? '') === $opcion ? ' selected' : '' ?>><?= e($opcion) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label">Tipos de transporte identificados en el sector</label>
                                            <div class="cse-checkgrid">
                                                <?php foreach ($cseCatalogoTiposTransporte as $tipoTransporte): ?>
                                                    <label class="cse-checkitem">
                                                        <input type="checkbox" name="tipos_transporte_identificados[]" value="<?= e($tipoTransporte) ?>"<?= in_array($tipoTransporte, $tiposTransporteSeleccionados, true) ? ' checked' : '' ?>>
                                                        <span><?= e($tipoTransporte) ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="cse-inline-help">Marca todos los modos que realmente apliquen. No lo limitamos a uno solo.</div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="detalle-tipos-transporte-<?= e($codigo) ?>">Detalle de tipos, rutas, frecuencias o notas operativas</label>
                                            <textarea class="form-control" name="detalle_tipos_transporte" id="detalle-tipos-transporte-<?= e($codigo) ?>" rows="3"><?= e((string)($datosEstructurados['detalle_tipos_transporte'] ?? '')) ?></textarea>
                                            <div class="cse-inline-help">Aqui puedes incluir rutas especificas, cobertura 24 horas, frecuencia, lineas como T103, X105, taxis, mototaxis o cualquier combinacion observada.</div>
                                        </div>
                                        <div>
                                            <label class="form-label" for="rutas-transporte-<?= e($codigo) ?>">Rutas de transporte masivo identificadas</label>
                                            <select class="form-select" name="rutas_transporte_masivo" id="rutas-transporte-<?= e($codigo) ?>">
                                                <?php foreach ($cseOpcionesPresenciaTransporte as $opcion): ?>
                                                    <option value="<?= e($opcion) ?>"<?= (string)($datosEstructurados['rutas_transporte_masivo'] ?? '') === $opcion ? ' selected' : '' ?>><?= e($opcion) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="detalle-rutas-transporte-<?= e($codigo) ?>">Detalle de rutas o sistema identificado</label>
                                            <textarea class="form-control" name="detalle_rutas_transporte" id="detalle-rutas-transporte-<?= e($codigo) ?>" rows="3"><?= e((string)($datosEstructurados['detalle_rutas_transporte'] ?? '')) ?></textarea>
                                        </div>
                                        <div>
                                            <label class="form-label" for="paraderos-transporte-<?= e($codigo) ?>">Paraderos identificados</label>
                                            <select class="form-select" name="paraderos_transporte_masivo" id="paraderos-transporte-<?= e($codigo) ?>">
                                                <?php foreach ($cseOpcionesPresenciaTransporte as $opcion): ?>
                                                    <option value="<?= e($opcion) ?>"<?= (string)($datosEstructurados['paraderos_transporte_masivo'] ?? '') === $opcion ? ' selected' : '' ?>><?= e($opcion) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="detalle-paraderos-transporte-<?= e($codigo) ?>">Detalle de paraderos identificados</label>
                                            <textarea class="form-control" name="detalle_paraderos_transporte" id="detalle-paraderos-transporte-<?= e($codigo) ?>" rows="3"><?= e((string)($datosEstructurados['detalle_paraderos_transporte'] ?? '')) ?></textarea>
                                        </div>
                                        <div>
                                            <label class="form-label" for="infraestructura-vial-<?= e($codigo) ?>">Infraestructura vial de soporte</label>
                                            <select class="form-select" name="infraestructura_vial_soporte" id="infraestructura-vial-<?= e($codigo) ?>">
                                                <?php foreach ($cseOpcionesPresenciaTransporte as $opcion): ?>
                                                    <option value="<?= e($opcion) ?>"<?= (string)($datosEstructurados['infraestructura_vial_soporte'] ?? '') === $opcion ? ' selected' : '' ?>><?= e($opcion) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label">Infraestructura de transporte y soporte identificada</label>
                                            <div class="cse-checkgrid">
                                                <?php foreach ($cseCatalogoInfraestructuraTransporte as $infraestructuraTransporte): ?>
                                                    <label class="cse-checkitem">
                                                        <input type="checkbox" name="infraestructura_transporte_identificada[]" value="<?= e($infraestructuraTransporte) ?>"<?= in_array($infraestructuraTransporte, $infraestructuraTransporteSeleccionada, true) ? ' checked' : '' ?>>
                                                        <span><?= e($infraestructuraTransporte) ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="cse-inline-help">Incluye la infraestructura asociada al transporte y a la movilidad del sector, no solo las vias.</div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="detalle-infraestructura-vial-<?= e($codigo) ?>">Detalle de vias del distrito o corredores de soporte</label>
                                            <textarea class="form-control" name="detalle_infraestructura_vial" id="detalle-infraestructura-vial-<?= e($codigo) ?>" rows="3"><?= e((string)($datosEstructurados['detalle_infraestructura_vial'] ?? '')) ?></textarea>
                                        </div>
                                        <div>
                                            <label class="form-label" for="proyectos-viales-<?= e($codigo) ?>">Proyectos de infraestructura vial cercanos</label>
                                            <select class="form-select" name="proyectos_infraestructura_vial" id="proyectos-viales-<?= e($codigo) ?>">
                                                <?php foreach ($cseOpcionesPresenciaTransporte as $opcion): ?>
                                                    <option value="<?= e($opcion) ?>"<?= (string)($datosEstructurados['proyectos_infraestructura_vial'] ?? '') === $opcion ? ' selected' : '' ?>><?= e($opcion) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="detalle-proyectos-viales-<?= e($codigo) ?>">Detalle de proyectos viales</label>
                                            <textarea class="form-control" name="detalle_proyectos_viales" id="detalle-proyectos-viales-<?= e($codigo) ?>" rows="3"><?= e((string)($datosEstructurados['detalle_proyectos_viales'] ?? '')) ?></textarea>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="obs-transporte-<?= e($codigo) ?>">Observacion del analista</label>
                                            <textarea class="form-control" name="observacion_transporte" id="obs-transporte-<?= e($codigo) ?>" rows="4"><?= e((string)($datosEstructurados['observacion_transporte'] ?? '')) ?></textarea>
                                            <div class="cse-inline-help">Usa este espacio para precisar cobertura observada, articulacion con corredores viales o cualquier condicion especial que complemente la lectura general.</div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="coment-transporte-<?= e($codigo) ?>">Sintesis de transporte</label>
                                            <textarea class="form-control" name="comentario_transporte" id="coment-transporte-<?= e($codigo) ?>" rows="10"><?= e($comentarioTransporteVisible) ?></textarea>
                                            <div class="cse-inline-help">Si la dejas vacia, el sistema recupera un texto base generico para el entregable final.</div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($codigo === '12'): ?>
                                        <?php
                                        $categoriasEdificacionesSeleccionadas = is_array($datosEstructurados['categorias_edificaciones'] ?? null) ? $datosEstructurados['categorias_edificaciones'] : $cseNormalizarListaUsos($datosEstructurados['categorias_edificaciones'] ?? '');
                                        $edificacionesRegistro = is_array($datosEstructurados['edificaciones_registro'] ?? null) ? $cseNormalizarFilasTexto($datosEstructurados['edificaciones_registro']) : [];
                                        $comentarioEdificacionesVisible = trim((string)($datosEstructurados['comentario_edificaciones'] ?? ''));
                                        if ($comentarioEdificacionesVisible === '') {
                                            $comentarioEdificacionesVisible = 'En el sector se identifican edificaciones y equipamientos relevantes que aportan a la lectura urbana del entorno, entre ellos inmuebles de uso institucional, comercial, educativo, de salud, recreativo o de servicios, cuya presencia fortalece la funcionalidad barrial y la referencia espacial del sector. Estas edificaciones deben leerse como hitos, apoyos o equipamientos del entorno, sin que ello implique por si solo una condicion homogenea para todos los inmuebles del barrio.';
                                        }
                                        ?>
                                        <div class="cse-form-span">
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-3">Edificaciones importantes del sector</h4>
                                                <p class="text-secondary mb-0">Aqui registramos hitos, equipamientos y edificaciones relevantes que estructuran la lectura del barrio y sirven como referencia en el entorno inmediato o ampliado.</p>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label">Categorias presentes en el sector</label>
                                            <div class="cse-checkgrid">
                                                <?php foreach ($cseCategoriasEdificacionesImportantes as $categoriaEdificacion): ?>
                                                    <label class="cse-checkitem">
                                                        <input type="checkbox" name="categorias_edificaciones[]" value="<?= e($categoriaEdificacion) ?>"<?= in_array($categoriaEdificacion, $categoriasEdificacionesSeleccionadas, true) ? ' checked' : '' ?>>
                                                        <span><?= e($categoriaEdificacion) ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="cse-inline-help">Marca todas las categorias que realmente tengan presencia relevante en el sector.</div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label">Registro de edificaciones relevantes del sector</label>
                                            <div class="table-responsive">
                                                <table class="table table-sm align-middle cse-table cse-table--tight">
                                                    <thead>
                                                        <tr>
                                                            <th>#</th>
                                                            <th>Nombre de la edificacion</th>
                                                            <th>Categoria</th>
                                                            <th>Referencia / direccion</th>
                                                            <th>Influencia</th>
                                                            <th>Cercania</th>
                                                            <th>Impacto o lectura</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($cseFilasEdificacionesImportantes as $filaEdificacion): ?>
                                                            <?php
                                                            $rowEdificacion = is_array($edificacionesRegistro[$filaEdificacion] ?? null) ? $edificacionesRegistro[$filaEdificacion] : [];
                                                            ?>
                                                            <tr>
                                                                <td><strong><?= e($filaEdificacion) ?></strong></td>
                                                                <td><input class="form-control" type="text" name="edificaciones_registro[<?= e($filaEdificacion) ?>][nombre]" value="<?= e((string)($rowEdificacion['nombre'] ?? '')) ?>" placeholder="Ej. Clinica, centro comercial, colegio"></td>
                                                                <td>
                                                                    <select class="form-select" name="edificaciones_registro[<?= e($filaEdificacion) ?>][categoria]">
                                                                        <option value=""></option>
                                                                        <?php foreach ($cseCategoriasEdificacionesImportantes as $categoriaEdificacion): ?>
                                                                            <option value="<?= e($categoriaEdificacion) ?>"<?= (string)($rowEdificacion['categoria'] ?? '') === $categoriaEdificacion ? ' selected' : '' ?>><?= e($categoriaEdificacion) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <select class="form-select" name="edificaciones_registro[<?= e($filaEdificacion) ?>][referencia]">
                                                                        <option value=""></option>
                                                                        <?php foreach ($cseOpcionesReferenciaEdificacion as $opcionReferencia): ?>
                                                                            <option value="<?= e($opcionReferencia) ?>"<?= (string)($rowEdificacion['referencia'] ?? '') === $opcionReferencia ? ' selected' : '' ?>><?= e($opcionReferencia) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <select class="form-select" name="edificaciones_registro[<?= e($filaEdificacion) ?>][influencia]">
                                                                        <option value=""></option>
                                                                        <?php foreach ($cseOpcionesInfluenciaEdificacion as $opcionInfluencia): ?>
                                                                            <option value="<?= e($opcionInfluencia) ?>"<?= (string)($rowEdificacion['influencia'] ?? '') === $opcionInfluencia ? ' selected' : '' ?>><?= e($opcionInfluencia) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <select class="form-select" name="edificaciones_registro[<?= e($filaEdificacion) ?>][cercania]">
                                                                        <option value=""></option>
                                                                        <?php foreach ($cseOpcionesCercaniaEdificacion as $opcionCercania): ?>
                                                                            <option value="<?= e($opcionCercania) ?>"<?= (string)($rowEdificacion['cercania'] ?? '') === $opcionCercania ? ' selected' : '' ?>><?= e($opcionCercania) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <select class="form-select" name="edificaciones_registro[<?= e($filaEdificacion) ?>][impacto]">
                                                                        <option value=""></option>
                                                                        <?php foreach ($cseOpcionesImpactoEdificacion as $opcionImpacto): ?>
                                                                            <option value="<?= e($opcionImpacto) ?>"<?= (string)($rowEdificacion['impacto'] ?? '') === $opcionImpacto ? ' selected' : '' ?>><?= e($opcionImpacto) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="cse-inline-help">Registra las edificaciones o equipamientos que realmente estructuren la lectura del sector.</div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="edificaciones-ancla-<?= e($codigo) ?>">Edificaciones ancla o hitos principales</label>
                                            <textarea class="form-control" name="edificaciones_ancla" id="edificaciones-ancla-<?= e($codigo) ?>" rows="3"><?= e((string)($datosEstructurados['edificaciones_ancla'] ?? '')) ?></textarea>
                                            <div class="cse-inline-help">Aqui puedes resumir los hitos principales del sector si quieres resaltarlos en una sola linea.</div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="obs-edificaciones-<?= e($codigo) ?>">Observacion del analista</label>
                                            <textarea class="form-control" name="observacion_edificaciones" id="obs-edificaciones-<?= e($codigo) ?>" rows="4"><?= e((string)($datosEstructurados['observacion_edificaciones'] ?? '')) ?></textarea>
                                            <div class="cse-inline-help">Usa este espacio para aclarar jerarquia, distribucion espacial, especializacion del sector o cualquier matiz relevante.</div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="coment-edificaciones-<?= e($codigo) ?>">Sintesis de edificaciones importantes</label>
                                            <textarea class="form-control" name="comentario_edificaciones" id="coment-edificaciones-<?= e($codigo) ?>" rows="10"><?= e($comentarioEdificacionesVisible) ?></textarea>
                                            <div class="cse-inline-help">Si la dejas vacia, el sistema arma una sintesis base con categorias, edificaciones registradas e hitos del sector.</div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($codigo === '13'): ?>
                                        <?php
                                        $externalidadesPositivasSeleccionadas = is_array($datosEstructurados['externalidades_positivas'] ?? null) ? $datosEstructurados['externalidades_positivas'] : $cseNormalizarListaUsos($datosEstructurados['externalidades_positivas'] ?? '');
                                        $externalidadesNegativasSeleccionadas = is_array($datosEstructurados['externalidades_negativas'] ?? null) ? $datosEstructurados['externalidades_negativas'] : $cseNormalizarListaUsos($datosEstructurados['externalidades_negativas'] ?? '');
                                        $externalidadesRegistro = is_array($datosEstructurados['externalidades_registro'] ?? null) ? $cseNormalizarFilasTexto($datosEstructurados['externalidades_registro']) : [];
                                        $comentarioExternalidadesVisible = trim((string)($datosEstructurados['comentario_externalidades'] ?? ''));
                                        if ($comentarioExternalidadesVisible === '') {
                                            $comentarioExternalidadesVisible = 'La lectura sectorial permite identificar condiciones del entorno que pueden influir positiva o negativamente en la percepcion urbana, funcionalidad, habitabilidad y comportamiento del sector. Estas externalidades deben entenderse como factores del entorno y no como atributos intrinsecos de todos los inmuebles, por lo que su incidencia final debe validarse en cada caso particular.';
                                        }
                                        ?>
                                        <div class="cse-form-span">
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-3">Externalidades del sector</h4>
                                                <p class="text-secondary mb-0">Aqui registramos factores del entorno que generan efectos positivos o negativos sobre la lectura urbana, la habitabilidad y la funcionalidad del sector.</p>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label">Externalidades positivas identificadas</label>
                                            <div class="cse-checkgrid">
                                                <?php foreach ($cseCatalogoExternalidadesPositivas as $externalidadPositiva): ?>
                                                    <label class="cse-checkitem">
                                                        <input type="checkbox" name="externalidades_positivas[]" value="<?= e($externalidadPositiva) ?>"<?= in_array($externalidadPositiva, $externalidadesPositivasSeleccionadas, true) ? ' checked' : '' ?>>
                                                        <span><?= e($externalidadPositiva) ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label">Externalidades negativas identificadas</label>
                                            <div class="cse-checkgrid">
                                                <?php foreach ($cseCatalogoExternalidadesNegativas as $externalidadNegativa): ?>
                                                    <label class="cse-checkitem">
                                                        <input type="checkbox" name="externalidades_negativas[]" value="<?= e($externalidadNegativa) ?>"<?= in_array($externalidadNegativa, $externalidadesNegativasSeleccionadas, true) ? ' checked' : '' ?>>
                                                        <span><?= e($externalidadNegativa) ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label">Registro puntual de externalidades del sector</label>
                                            <div class="table-responsive">
                                                <table class="table table-sm align-middle cse-table cse-table--tight">
                                                    <thead>
                                                        <tr>
                                                            <th>#</th>
                                                            <th>Tipo</th>
                                                            <th>Factor / externalidad</th>
                                                            <th>Referencia o ubicacion</th>
                                                            <th>Intensidad</th>
                                                            <th>Alcance</th>
                                                            <th>Efecto en el sector</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($cseFilasExternalidades as $filaExternalidad): ?>
                                                            <?php $rowExternalidad = is_array($externalidadesRegistro[$filaExternalidad] ?? null) ? $externalidadesRegistro[$filaExternalidad] : []; ?>
                                                            <?php $opcionesFactorExternalidadFila = $cseAnexarValorSiFalta($cseOpcionesFactorExternalidad, $rowExternalidad['factor'] ?? ''); ?>
                                                            <?php $opcionesReferenciaExternalidadFila = $cseAnexarValorSiFalta($cseOpcionesReferenciaExternalidad, $rowExternalidad['referencia'] ?? ''); ?>
                                                            <?php $opcionesEfectoExternalidadFila = $cseAnexarValorSiFalta($cseOpcionesEfectoExternalidad, $rowExternalidad['efecto'] ?? ''); ?>
                                                            <tr>
                                                                <td><strong><?= e($filaExternalidad) ?></strong></td>
                                                                <td>
                                                                    <select class="form-select" name="externalidades_registro[<?= e($filaExternalidad) ?>][tipo]">
                                                                        <option value=""></option>
                                                                        <option value="Positiva"<?= (string)($rowExternalidad['tipo'] ?? '') === 'Positiva' ? ' selected' : '' ?>>Positiva</option>
                                                                        <option value="Negativa"<?= (string)($rowExternalidad['tipo'] ?? '') === 'Negativa' ? ' selected' : '' ?>>Negativa</option>
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <select class="form-select" name="externalidades_registro[<?= e($filaExternalidad) ?>][factor]">
                                                                        <option value=""></option>
                                                                        <?php foreach ($opcionesFactorExternalidadFila as $opcionFactor): ?>
                                                                            <option value="<?= e($opcionFactor) ?>"<?= (string)($rowExternalidad['factor'] ?? '') === $opcionFactor ? ' selected' : '' ?>><?= e($opcionFactor) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <select class="form-select" name="externalidades_registro[<?= e($filaExternalidad) ?>][referencia]">
                                                                        <option value=""></option>
                                                                        <?php foreach ($opcionesReferenciaExternalidadFila as $opcionReferencia): ?>
                                                                            <option value="<?= e($opcionReferencia) ?>"<?= (string)($rowExternalidad['referencia'] ?? '') === $opcionReferencia ? ' selected' : '' ?>><?= e($opcionReferencia) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <select class="form-select" name="externalidades_registro[<?= e($filaExternalidad) ?>][intensidad]">
                                                                        <option value=""></option>
                                                                        <?php foreach ($cseOpcionesIntensidadExternalidad as $opcionIntensidad): ?>
                                                                            <option value="<?= e($opcionIntensidad) ?>"<?= (string)($rowExternalidad['intensidad'] ?? '') === $opcionIntensidad ? ' selected' : '' ?>><?= e($opcionIntensidad) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <select class="form-select" name="externalidades_registro[<?= e($filaExternalidad) ?>][alcance]">
                                                                        <option value=""></option>
                                                                        <?php foreach ($cseOpcionesAlcanceExternalidad as $opcionAlcance): ?>
                                                                            <option value="<?= e($opcionAlcance) ?>"<?= (string)($rowExternalidad['alcance'] ?? '') === $opcionAlcance ? ' selected' : '' ?>><?= e($opcionAlcance) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <select class="form-select" name="externalidades_registro[<?= e($filaExternalidad) ?>][efecto]">
                                                                        <option value=""></option>
                                                                        <?php foreach ($opcionesEfectoExternalidadFila as $opcionEfecto): ?>
                                                                            <option value="<?= e($opcionEfecto) ?>"<?= (string)($rowExternalidad['efecto'] ?? '') === $opcionEfecto ? ' selected' : '' ?>><?= e($opcionEfecto) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="cse-inline-help">Aqui aterrizamos cada externalidad con su ubicacion, intensidad y efecto real sobre el sector.</div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="obs-externalidades-<?= e($codigo) ?>">Observacion del analista</label>
                                            <textarea class="form-control" name="observacion_externalidades" id="obs-externalidades-<?= e($codigo) ?>" rows="4"><?= e((string)($datosEstructurados['observacion_externalidades'] ?? '')) ?></textarea>
                                            <div class="cse-inline-help">Usa este espacio para explicar relaciones entre externalidades, horarios, localizacion o matices que no quepan en la tabla.</div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="coment-externalidades-<?= e($codigo) ?>">Sintesis de externalidades</label>
                                            <textarea class="form-control" name="comentario_externalidades" id="coment-externalidades-<?= e($codigo) ?>" rows="10"><?= e($comentarioExternalidadesVisible) ?></textarea>
                                            <div class="cse-inline-help">Si la dejas vacia, el sistema construye una sintesis con externalidades positivas, negativas y su efecto sectorial.</div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($codigo === '14'): ?>
                                        <?php
                                        $soportesFotograficos = is_array($datosEstructurados['soportes_fotograficos'] ?? null) ? $cseNormalizarFilasTexto($datosEstructurados['soportes_fotograficos']) : [];
                                        $barrioAnexoRef = trim((string)($fichaBarrio['nombre_oficial_barrio'] ?? ($fichaBarrio['id_barrio'] ?? '')));
                                        if ($barrioAnexoRef === '') {
                                            $barrioAnexoRef = 'el barrio analizado';
                                        }
                                        $anexosNormativosBase = [
                                            [
                                                'tema' => 'Clasificacion del suelo',
                                                'tipo' => 'Ficha oficial POT',
                                                'referencia' => 'PFG 5/5 Clasificacion del suelo',
                                                'ficha_url' => 'https://seguimientopot.cartagena.gov.co/normativa/pfg55clasificacion-del-suelo-909',
                                                'adjuntos' => 'Adjuntos oficiales reportados en la ficha: pfg_5_5_Clasificacion del Suelo_A.pdf y pfg_5_5_Clasificacion del Suelo_B.pdf',
                                                'lectura' => 'Soporte rector para documentar la clasificacion del suelo aplicable a ' . $barrioAnexoRef . '.',
                                                'pdf_local_url' => '',
                                                'pdf_local_nombre' => '',
                                            ],
                                            [
                                                'tema' => 'Tratamiento urbanistico',
                                                'tipo' => 'Ficha oficial POT',
                                                'referencia' => 'PFU 2/5 Tratamientos urbanisticos',
                                                'ficha_url' => 'https://seguimientopot.cartagena.gov.co/normativa/pfu25tratamientos-urbanisticos-914',
                                                'adjuntos' => 'Adjuntos oficiales reportados en la ficha: pfu_2_5_Tratamientos Urbanisticos_A.pdf, _B.pdf y _D.pdf',
                                                'lectura' => 'Base para soportar el tratamiento urbanistico que se lleve al entregable sectorial.',
                                                'pdf_local_url' => '',
                                                'pdf_local_nombre' => '',
                                            ],
                                            [
                                                'tema' => 'Usos del suelo / area de actividad',
                                                'tipo' => 'Ficha oficial POT',
                                                'referencia' => 'PFU 5/5 Usos del suelo',
                                                'ficha_url' => 'https://seguimientopot.cartagena.gov.co/normativa/pfu55usos-del-suelo-917',
                                                'adjuntos' => 'Adjuntos oficiales reportados en la ficha: pfu_5_5_Usos del Suelo_A.pdf, _B.pdf, _C.pdf y _E.pdf',
                                                'lectura' => 'Soporte para uso principal, compatibles, restringidos, prohibidos y contraste de area de actividad.',
                                                'pdf_local_url' => '',
                                                'pdf_local_nombre' => '',
                                            ],
                                        ];
                                        $anexosNormativos = array_values(array_filter((array)($datosEstructurados['anexos_normativos'] ?? $anexosNormativosBase), static function ($row) {
                                            return is_array($row) && trim((string)($row['tema'] ?? '')) !== '';
                                        }));
                                        if ($anexosNormativos === []) {
                                            $anexosNormativos = $anexosNormativosBase;
                                        }
                                        $comentarioSoporteVisible = trim((string)($datosEstructurados['comentario_soporte_grafico'] ?? ''));
                                        if ($comentarioSoporteVisible === '') {
                                            $comentarioSoporteVisible = 'El soporte grafico del sector debe organizarse como evidencia clasificada de la inspeccion, de manera que cada registro fotografico pueda asociarse con un tema concreto de la lectura barrial: acceso, vias, entorno, edificaciones importantes, transporte, externalidades, espacio publico, condicion ambiental o riesgo. Esta clasificacion facilita la trazabilidad del expediente y la reutilizacion de la ficha en futuros avaluos.';
                                        }
                                        ?>
                                        <div class="cse-form-span">
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-3">Plan de soporte grafico para inspeccion</h4>
                                                <p class="text-secondary mb-0">Aqui dejamos definida la clasificacion de fotos que debe levantar el analista en visita, para que el registro fotografico no quede suelto sino vinculado a cada tema del sector. En cada fila puedes clasificar la toma y cargar el archivo correspondiente.</p>
                                            </div>
                                        </div>
                                        <?php if ($anexosNormativos !== []): ?>
                                            <div class="cse-form-span">
                                                <div class="cse-box cse-box-soft">
                                                    <h4 class="h6 mb-3">Anexos normativos para soporte del entregable</h4>
                                                    <p class="text-secondary mb-3">Estos documentos oficiales del POT/MIDAS deben acompañar el soporte grafico del barrio para que la trazabilidad normativa tambien viaje con el entregable final.</p>
                                                    <div class="cse-doc-grid">
                                                        <?php foreach ($anexosNormativos as $idxAnexoNorma => $anexoNorma): ?>
                                                            <?php
                                                            $temaAnexo = trim((string)($anexoNorma['tema'] ?? ''));
                                                            $tipoAnexo = trim((string)($anexoNorma['tipo'] ?? ''));
                                                            $referenciaAnexo = trim((string)($anexoNorma['referencia'] ?? ''));
                                                            $fichaAnexo = trim((string)($anexoNorma['ficha_url'] ?? ''));
                                                            $adjuntosAnexo = trim((string)($anexoNorma['adjuntos'] ?? ''));
                                                            $lecturaAnexo = trim((string)($anexoNorma['lectura'] ?? ''));
                                                            $pdfLocalAnexo = trim((string)($anexoNorma['pdf_local_url'] ?? ''));
                                                            $pdfLocalNombreAnexo = trim((string)($anexoNorma['pdf_local_nombre'] ?? ''));
                                                            ?>
                                                            <article class="cse-doc-card">
                                                                <input type="hidden" name="anexos_normativos[<?= e((string)$idxAnexoNorma) ?>][tema]" value="<?= e($temaAnexo) ?>">
                                                                <input type="hidden" name="anexos_normativos[<?= e((string)$idxAnexoNorma) ?>][tipo]" value="<?= e($tipoAnexo) ?>">
                                                                <input type="hidden" name="anexos_normativos[<?= e((string)$idxAnexoNorma) ?>][referencia]" value="<?= e($referenciaAnexo) ?>">
                                                                <input type="hidden" name="anexos_normativos[<?= e((string)$idxAnexoNorma) ?>][ficha_url]" value="<?= e($fichaAnexo) ?>">
                                                                <input type="hidden" name="anexos_normativos[<?= e((string)$idxAnexoNorma) ?>][adjuntos]" value="<?= e($adjuntosAnexo) ?>">
                                                                <input type="hidden" name="anexos_normativos[<?= e((string)$idxAnexoNorma) ?>][lectura]" value="<?= e($lecturaAnexo) ?>">
                                                                <input type="hidden" name="anexos_normativos[<?= e((string)$idxAnexoNorma) ?>][pdf_local_url]" value="<?= e($pdfLocalAnexo) ?>">
                                                                <input type="hidden" name="anexos_normativos[<?= e((string)$idxAnexoNorma) ?>][pdf_local_nombre]" value="<?= e($pdfLocalNombreAnexo) ?>">
                                                                <div class="cse-doc-card-title"><?= e($temaAnexo) ?></div>
                                                                <div class="cse-doc-card-sub"><?= e($referenciaAnexo !== '' ? $referenciaAnexo : $tipoAnexo) ?></div>
                                                                <?php if ($fichaAnexo !== ''): ?>
                                                                    <div class="mt-3">
                                                                        <a class="cse-link-pill" href="<?= e($fichaAnexo) ?>" target="_blank" rel="noopener">Abrir ficha oficial</a>
                                                                    </div>
                                                                <?php endif; ?>
                                                                <div class="mt-3">
                                                                    <label class="form-label">Anexar PDF oficial descargado</label>
                                                                    <input class="form-control" type="file" name="anexos_normativos_archivo[<?= e((string)$idxAnexoNorma) ?>]" accept=".pdf,application/pdf">
                                                                </div>
                                                                <?php if ($pdfLocalAnexo !== ''): ?>
                                                                    <div class="mt-2">
                                                                        <a class="cse-link-pill" href="<?= e($pdfLocalAnexo) ?>" target="_blank" rel="noopener">Abrir PDF anexado</a>
                                                                    </div>
                                                                    <?php if ($pdfLocalNombreAnexo !== ''): ?>
                                                                        <div class="cse-inline-help"><?= e($pdfLocalNombreAnexo) ?></div>
                                                                    <?php endif; ?>
                                                                <?php endif; ?>
                                                                <?php if ($adjuntosAnexo !== ''): ?>
                                                                    <div class="cse-doc-card-note"><?= e($adjuntosAnexo) ?></div>
                                                                <?php endif; ?>
                                                                <?php if ($lecturaAnexo !== ''): ?>
                                                                    <div class="cse-inline-help"><?= e($lecturaAnexo) ?></div>
                                                                <?php endif; ?>
                                                            </article>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        <div class="cse-form-span">
                                            <label class="form-label">Registro fotografico esperado por visita</label>
                                            <div class="table-responsive">
                                                <table class="table table-sm align-middle cse-table cse-table--tight">
                                                    <thead>
                                                        <tr>
                                                            <th>#</th>
                                                            <th>Tipo de foto</th>
                                                            <th>Tema asociado</th>
                                                            <th>Elemento a registrar</th>
                                                            <th>Sentido de la toma</th>
                                                            <th>Prioridad</th>
                                                            <th>Observacion breve</th>
                                                            <th>Foto de soporte</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($cseFilasSoporteGrafico as $filaSoporte): ?>
                                                            <?php $rowSoporte = is_array($soportesFotograficos[$filaSoporte] ?? null) ? $soportesFotograficos[$filaSoporte] : []; ?>
                                                            <?php $opcionesElementoSoporteFila = $cseAnexarValorSiFalta($cseOpcionesElementoSoporteGrafico, $rowSoporte['elemento'] ?? ''); ?>
                                                            <?php $opcionesObservacionSoporteFila = $cseAnexarValorSiFalta($cseOpcionesObservacionSoporteGrafico, $rowSoporte['observacion'] ?? ''); ?>
                                                            <?php $archivoSoporteActual = trim((string)($rowSoporte['archivo_url'] ?? '')); ?>
                                                            <tr>
                                                                <td><strong><?= e($filaSoporte) ?></strong></td>
                                                                <td>
                                                                    <select class="form-select" name="soportes_fotograficos[<?= e($filaSoporte) ?>][tipo]">
                                                                        <option value=""></option>
                                                                        <?php foreach ($cseCatalogoTiposSoporteGrafico as $opcionTipoFoto): ?>
                                                                            <option value="<?= e($opcionTipoFoto) ?>"<?= (string)($rowSoporte['tipo'] ?? '') === $opcionTipoFoto ? ' selected' : '' ?>><?= e($opcionTipoFoto) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <select class="form-select" name="soportes_fotograficos[<?= e($filaSoporte) ?>][tema]">
                                                                        <option value=""></option>
                                                                        <?php foreach ($cseOpcionesTemaSoporteGrafico as $opcionTemaFoto): ?>
                                                                            <option value="<?= e($opcionTemaFoto) ?>"<?= (string)($rowSoporte['tema'] ?? '') === $opcionTemaFoto ? ' selected' : '' ?>><?= e($opcionTemaFoto) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <select class="form-select" name="soportes_fotograficos[<?= e($filaSoporte) ?>][elemento]">
                                                                        <option value=""></option>
                                                                        <?php foreach ($opcionesElementoSoporteFila as $opcionElemento): ?>
                                                                            <option value="<?= e($opcionElemento) ?>"<?= (string)($rowSoporte['elemento'] ?? '') === $opcionElemento ? ' selected' : '' ?>><?= e($opcionElemento) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <select class="form-select" name="soportes_fotograficos[<?= e($filaSoporte) ?>][sentido]">
                                                                        <option value=""></option>
                                                                        <?php foreach ($cseOpcionesSentidoToma as $opcionSentido): ?>
                                                                            <option value="<?= e($opcionSentido) ?>"<?= (string)($rowSoporte['sentido'] ?? '') === $opcionSentido ? ' selected' : '' ?>><?= e($opcionSentido) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <select class="form-select" name="soportes_fotograficos[<?= e($filaSoporte) ?>][prioridad]">
                                                                        <option value=""></option>
                                                                        <option value="Obligatoria"<?= (string)($rowSoporte['prioridad'] ?? '') === 'Obligatoria' ? ' selected' : '' ?>>Obligatoria</option>
                                                                        <option value="Recomendada"<?= (string)($rowSoporte['prioridad'] ?? '') === 'Recomendada' ? ' selected' : '' ?>>Recomendada</option>
                                                                        <option value="Complementaria"<?= (string)($rowSoporte['prioridad'] ?? '') === 'Complementaria' ? ' selected' : '' ?>>Complementaria</option>
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <select class="form-select" name="soportes_fotograficos[<?= e($filaSoporte) ?>][observacion]">
                                                                        <option value=""></option>
                                                                        <?php foreach ($opcionesObservacionSoporteFila as $opcionObservacion): ?>
                                                                            <option value="<?= e($opcionObservacion) ?>"<?= (string)($rowSoporte['observacion'] ?? '') === $opcionObservacion ? ' selected' : '' ?>><?= e($opcionObservacion) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </td>
                                                                <td class="cse-upload-cell">
                                                                    <input type="hidden" name="soportes_fotograficos[<?= e($filaSoporte) ?>][archivo_url]" value="<?= e($archivoSoporteActual) ?>">
                                                                    <input class="form-control" type="file" name="soportes_fotograficos_archivo[<?= e($filaSoporte) ?>]" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                                                                    <?php if ($archivoSoporteActual !== ''): ?>
                                                                        <div class="cse-inline-help mt-2">
                                                                            <a href="<?= e($cseResolverMediaUrl($archivoSoporteActual)) ?>" target="_blank" rel="noopener">Ver foto cargada</a>
                                                                        </div>
                                                                    <?php endif; ?>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="cse-inline-help">Esto sirve como guia para la visita: el analista sabe que debe fotografiar, como clasificarlo y en que fila cargar cada foto del sector.</div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="obs-soporte-<?= e($codigo) ?>">Observacion sobre el plan de soporte grafico</label>
                                            <textarea class="form-control" name="observacion_soporte_grafico" id="obs-soporte-<?= e($codigo) ?>" rows="4"><?= e((string)($datosEstructurados['observacion_soporte_grafico'] ?? '')) ?></textarea>
                                            <div class="cse-inline-help">Aqui puedes indicar si la visita debe priorizar ciertos frentes, horarios, externalidades o puntos criticos.</div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="coment-soporte-<?= e($codigo) ?>">Sintesis del soporte grafico requerido</label>
                                            <textarea class="form-control" name="comentario_soporte_grafico" id="coment-soporte-<?= e($codigo) ?>" rows="10"><?= e($comentarioSoporteVisible) ?></textarea>
                                            <div class="cse-inline-help">Si la dejas vacia, el sistema resume el plan fotografico esperado para la inspeccion.</div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($codigo === '15'): ?>
                                        <?php
                                        $comentarioConclusionVisible = trim((string)($datosEstructurados['comentario_conclusion_sectorial'] ?? ''));
                                        if ($comentarioConclusionVisible === '') {
                                            $comentarioConclusionVisible = 'Con base en la lectura integrada del sector, se concluye que la ficha barrial ofrece un soporte estructurado para la caracterizacion del entorno, aunque su aplicacion en avaluos siempre exige validacion puntual sobre el inmueble objeto, sus frentes inmediatos y cualquier condicion particular que pueda diferir de la lectura general del barrio.';
                                        }
                                        ?>
                                        <div class="cse-form-span">
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-3">Conclusion sectorial</h4>
                                                <p class="text-secondary mb-0">Este cierre debe condensar la lectura urbana del barrio y dejar claro que la ficha sirve como base reutilizable, pero no sustituye la validacion puntual del caso concreto.</p>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="form-label" for="aptitud-sector-<?= e($codigo) ?>">Aptitud del sector como soporte para avaluos</label>
                                            <select class="form-select" name="aptitud_sector_avaluo" id="aptitud-sector-<?= e($codigo) ?>">
                                                <?php foreach ($cseOpcionesConclusionAptitud as $opcionAptitud): ?>
                                                    <option value="<?= e($opcionAptitud) ?>"<?= (string)($datosEstructurados['aptitud_sector_avaluo'] ?? '') === $opcionAptitud ? ' selected' : '' ?>><?= e($opcionAptitud) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label" for="dinamica-sector-<?= e($codigo) ?>">Dinamica sectorial predominante</label>
                                            <select class="form-select" name="dinamica_sectorial" id="dinamica-sector-<?= e($codigo) ?>">
                                                <option value=""></option>
                                                <?php foreach ($cseOpcionesConclusionDinamica as $opcionDinamica): ?>
                                                    <option value="<?= e($opcionDinamica) ?>"<?= (string)($datosEstructurados['dinamica_sectorial'] ?? '') === $opcionDinamica ? ' selected' : '' ?>><?= e($opcionDinamica) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label" for="tendencia-sector-<?= e($codigo) ?>">Tendencia o comportamiento del sector</label>
                                            <select class="form-select" name="tendencia_sector" id="tendencia-sector-<?= e($codigo) ?>">
                                                <option value=""></option>
                                                <?php foreach ($cseOpcionesConclusionTendencia as $opcionTendencia): ?>
                                                    <option value="<?= e($opcionTendencia) ?>"<?= (string)($datosEstructurados['tendencia_sector'] ?? '') === $opcionTendencia ? ' selected' : '' ?>><?= e($opcionTendencia) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="fortalezas-sector-<?= e($codigo) ?>">Fortalezas sectoriales relevantes</label>
                                            <textarea class="form-control" name="fortalezas_sector" id="fortalezas-sector-<?= e($codigo) ?>" rows="3"><?= e((string)($datosEstructurados['fortalezas_sector'] ?? '')) ?></textarea>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="condicionantes-sector-<?= e($codigo) ?>">Condicionantes, restricciones o alertas</label>
                                            <textarea class="form-control" name="condicionantes_sector" id="condicionantes-sector-<?= e($codigo) ?>" rows="3"><?= e((string)($datosEstructurados['condicionantes_sector'] ?? '')) ?></textarea>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="recomendacion-sector-<?= e($codigo) ?>">Recomendacion del analista para la visita o el avaluo</label>
                                            <textarea class="form-control" name="recomendacion_analista" id="recomendacion-sector-<?= e($codigo) ?>" rows="3"><?= e((string)($datosEstructurados['recomendacion_analista'] ?? '')) ?></textarea>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="coment-conclusion-<?= e($codigo) ?>">Conclusion sectorial integrada</label>
                                            <textarea class="form-control" name="comentario_conclusion_sectorial" id="coment-conclusion-<?= e($codigo) ?>" rows="10"><?= e($comentarioConclusionVisible) ?></textarea>
                                            <div class="cse-inline-help">Si la dejas vacia, el sistema arma una conclusion ejecutiva con base en la aptitud, la dinamica, la tendencia y los hallazgos sectoriales.</div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($codigo === '16'): ?>
                                        <?php
                                        $comentarioConsideracionesVisible = trim((string)($datosEstructurados['comentario_consideraciones_generales'] ?? ''));
                                        if ($comentarioConsideracionesVisible === '') {
                                            $comentarioConsideracionesVisible = 'Estas consideraciones generales del sector se estructuran desde la ficha barrial y sirven como base de traslado al entregable final por llave de barrio. El analista puede ajustar la redaccion para el caso concreto, pero la logica rectora sigue siendo la caracterizacion general del sector.';
                                        }
                                        ?>
                                        <div class="cse-form-span">
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-3">Consideraciones generales del sector</h4>
                                                <p class="text-secondary mb-0">Esta seccion traduce la ficha barrial al lenguaje del entregable. Usamos literales `A-H` para evitar mezclar la estructura del barrio con la numeracion propia del avalúo.</p>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="lit-a-<?= e($codigo) ?>">A. Con relación a su localización</label>
                                            <textarea class="form-control" name="literal_a_localizacion" id="lit-a-<?= e($codigo) ?>" rows="3"><?= e((string)($datosEstructurados['literal_a_localizacion'] ?? '')) ?></textarea>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="lit-b-<?= e($codigo) ?>">B. Con relación al vecindario</label>
                                            <textarea class="form-control" name="literal_b_vecindario" id="lit-b-<?= e($codigo) ?>" rows="3"><?= e((string)($datosEstructurados['literal_b_vecindario'] ?? '')) ?></textarea>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="lit-c-<?= e($codigo) ?>">C. Con relación a accesibilidad</label>
                                            <textarea class="form-control" name="literal_c_accesibilidad" id="lit-c-<?= e($codigo) ?>" rows="3"><?= e((string)($datosEstructurados['literal_c_accesibilidad'] ?? '')) ?></textarea>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="lit-d-<?= e($codigo) ?>">D. Con relación a la actividad constructora</label>
                                            <textarea class="form-control" name="literal_d_actividad_constructora" id="lit-d-<?= e($codigo) ?>" rows="3"><?= e((string)($datosEstructurados['literal_d_actividad_constructora'] ?? '')) ?></textarea>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="lit-e-<?= e($codigo) ?>">E. Con relación a inundaciones, deslizamientos, etc.</label>
                                            <textarea class="form-control" name="literal_e_amenazas" id="lit-e-<?= e($codigo) ?>" rows="3"><?= e((string)($datosEstructurados['literal_e_amenazas'] ?? '')) ?></textarea>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="lit-f-<?= e($codigo) ?>">F. Con relación al desarrollo</label>
                                            <textarea class="form-control" name="literal_f_desarrollo" id="lit-f-<?= e($codigo) ?>" rows="3"><?= e((string)($datosEstructurados['literal_f_desarrollo'] ?? '')) ?></textarea>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="lit-g-<?= e($codigo) ?>">G. Disponibilidad de servicios</label>
                                            <textarea class="form-control" name="literal_g_servicios" id="lit-g-<?= e($codigo) ?>" rows="3"><?= e((string)($datosEstructurados['literal_g_servicios'] ?? '')) ?></textarea>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="lit-h-<?= e($codigo) ?>">H. Uso del suelo</label>
                                            <textarea class="form-control" name="literal_h_uso_suelo" id="lit-h-<?= e($codigo) ?>" rows="3"><?= e((string)($datosEstructurados['literal_h_uso_suelo'] ?? '')) ?></textarea>
                                        </div>
                                        <div class="cse-form-span">
                                            <label class="form-label" for="coment-consideraciones-<?= e($codigo) ?>">Nota de integracion para el entregable</label>
                                            <textarea class="form-control" name="comentario_consideraciones_generales" id="coment-consideraciones-<?= e($codigo) ?>" rows="6"><?= e($comentarioConsideracionesVisible) ?></textarea>
                                            <div class="cse-inline-help">Este bloque recuerda que la ficha barrial alimenta el documento final por barrio, pero siempre admite ajuste del analista para el inmueble concreto.</div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($codigo === '17'): ?>
                                        <?php
                                        $datosImpresion = $cseNormalizarDatosTexto(array_merge($cseImpresionDocumentoDefault, is_array($datosEstructurados ?? null) ? $datosEstructurados : []));
                                        $matrizImpresion = $cseMatrizImpresionBase;
                                        $datosConsideraciones17 = [];
                                        $jsonConsideraciones17 = trim((string)(($catalogoSecciones['16']['datos_estructurados_json'] ?? '')));
                                        if ($jsonConsideraciones17 !== '') {
                                            $tmpConsideraciones17 = json_decode($jsonConsideraciones17, true);
                                            if (is_array($tmpConsideraciones17)) {
                                                $datosConsideraciones17 = $tmpConsideraciones17;
                                            }
                                        }
                                        $matrizCap9 = $cseMatrizCap9Base;
                                        $totalListosImpresion = 0;
                                        $totalPendientesImpresion = 0;
                                        $totalProcesoImpresion = 0;
                                        foreach ($matrizImpresion as &$filaImpresion) {
                                            $secFila = $catalogoSecciones[$filaImpresion['codigo']] ?? [];
                                            $jsonFila = trim((string)($secFila['datos_estructurados_json'] ?? ''));
                                            $datosFila = [];
                                            if ($jsonFila !== '') {
                                                $tmpFila = json_decode($jsonFila, true);
                                                if (is_array($tmpFila)) {
                                                    $datosFila = $tmpFila;
                                                }
                                            }
                                            $estadoFila = trim((string)($secFila['estado_seccion'] ?? 'Pendiente'));
                                            $tituloFila = trim((string)($secFila['titulo_seccion'] ?? ''));
                                            $contenidoFila = trim((string)($secFila['contenido_base'] ?? ''));
                                            $tieneDataFila = $contenidoFila !== '' || $datosFila !== [];
                                            $estadoNormalizadoFila = strtolower($estadoFila);
                                            if ($tieneDataFila && $estadoNormalizadoFila !== 'pendiente') {
                                                $filaImpresion['estado_texto'] = 'Listo para trasladar';
                                                $filaImpresion['estado_clase'] = 'is-verde';
                                                $totalListosImpresion++;
                                            } elseif ($tieneDataFila) {
                                                $filaImpresion['estado_texto'] = 'En construccion';
                                                $filaImpresion['estado_clase'] = 'is-amarillo';
                                                $totalProcesoImpresion++;
                                            } else {
                                                $filaImpresion['estado_texto'] = 'Pendiente de estructurar';
                                                $filaImpresion['estado_clase'] = 'is-rojo';
                                                $totalPendientesImpresion++;
                                            }
                                            $filaImpresion['seccion_fuente'] = $filaImpresion['codigo'] . ($tituloFila !== '' ? ' - ' . $tituloFila : '');
                                            $filaImpresion['texto_base'] = $contenidoFila !== '' ? mb_strimwidth($contenidoFila, 0, 180, '...') : 'Aun no hay sintesis base generada en esta seccion.';
                                        }
                                        unset($filaImpresion);
                                        foreach ($matrizCap9 as &$filaCap9) {
                                            $textoCap9 = trim((string)($datosConsideraciones17[$filaCap9['campo']] ?? ''));
                                            if ($textoCap9 !== '') {
                                                $filaCap9['estado_texto'] = 'Listo para Capítulo 9';
                                                $filaCap9['estado_clase'] = 'is-verde';
                                                $filaCap9['texto_base'] = mb_strimwidth($textoCap9, 0, 220, '...');
                                            } else {
                                                $filaCap9['estado_texto'] = 'Pendiente de redacción';
                                                $filaCap9['estado_clase'] = 'is-rojo';
                                                $filaCap9['texto_base'] = 'Este subnumeral todavía no tiene redacción consolidada en la sección 16.';
                                            }
                                        }
                                        unset($filaCap9);
                                        $numeralAdicionalActivo = trim((string)($datosImpresion['numeral_adicional_codigo'] ?? '')) !== '' || trim((string)($datosImpresion['numeral_adicional_titulo'] ?? '')) !== '' || trim((string)($datosImpresion['numeral_adicional_alcance'] ?? '')) !== '';
                                        ?>
                                        <div class="cse-form-span">
                                            <div class="cse-box cse-box-soft">
                                                <h4 class="h6 mb-3">Impresion profesional del capitulo sectorial</h4>
                                                <p class="text-secondary mb-0">Este numeral ordena la salida del modulo hacia el entregable. Aqui no repetimos la ficha completa: concentramos la matriz editorial, el control de cobertura y las instrucciones para que el analista traslade el contenido con una presentacion consistente y profesional.</p>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <div class="cse-kpi-row">
                                                <article class="cse-kpi">
                                                    <span class="cse-kpi-label">Numerales listos</span>
                                                    <strong><?= e((string)$totalListosImpresion) ?></strong>
                                                    <small>Items con contenido base disponible para el entregable.</small>
                                                </article>
                                                <article class="cse-kpi">
                                                    <span class="cse-kpi-label">En construccion</span>
                                                    <strong><?= e((string)$totalProcesoImpresion) ?></strong>
                                                    <small>Items con avance parcial que todavia requieren cierre editorial.</small>
                                                </article>
                                                <article class="cse-kpi">
                                                    <span class="cse-kpi-label">Pendientes</span>
                                                    <strong><?= e((string)$totalPendientesImpresion) ?></strong>
                                                    <small>Items que aun no deberian viajar al entregable final.</small>
                                                </article>
                                            </div>
                                        </div>
                                        <div class="cse-form-span">
                                            <div class="cse-subtabs" role="tablist" aria-label="Submodulos de impresion del documento">
                                                <button type="button" class="cse-subtab is-active" data-cse-print-tab="matriz">Matriz editorial</button>
                                                <button type="button" class="cse-subtab" data-cse-print-tab="cap9">Capítulo 9</button>
                                                <button type="button" class="cse-subtab" data-cse-print-tab="criterios">Criterios de presentacion</button>
                                                <button type="button" class="cse-subtab" data-cse-print-tab="guia">Guia para entregable</button>
                                            </div>
                                        </div>
                                        <div class="cse-form-span cse-print-panel is-active" data-cse-print-panel="matriz">
                                            <div class="table-responsive cse-table-wrap">
                                                <table class="table table-sm align-middle cse-table">
                                                    <thead>
                                                        <tr>
                                                            <th>Numeral</th>
                                                            <th>Componente</th>
                                                            <th>Seccion fuente</th>
                                                            <th>Salida esperada</th>
                                                            <th>Estado</th>
                                                            <th>Base disponible</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($matrizImpresion as $filaImpresion): ?>
                                                            <tr>
                                                                <td><strong><?= e($filaImpresion['numeral']) ?></strong></td>
                                                                <td><?= e($filaImpresion['titulo']) ?></td>
                                                                <td><?= e($filaImpresion['seccion_fuente']) ?></td>
                                                                <td><?= e($filaImpresion['salida']) ?></td>
                                                                <td><span class="cse-trust-pill <?= e($filaImpresion['estado_clase']) ?>"><?= e($filaImpresion['estado_texto']) ?></span></td>
                                                                <td><?= e($filaImpresion['texto_base']) ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                        <?php if ($numeralAdicionalActivo): ?>
                                                            <tr>
                                                                <td><strong><?= e((string)($datosImpresion['numeral_adicional_codigo'] ?? 'Adic.')) ?></strong></td>
                                                                <td><?= e((string)($datosImpresion['numeral_adicional_titulo'] ?? 'Numeral adicional')) ?></td>
                                                                <td>Definicion editorial</td>
                                                                <td><?= e((string)($datosImpresion['numeral_adicional_alcance'] ?? 'Ajuste complementario para clientes o formatos especiales.')) ?></td>
                                                                <td><span class="cse-trust-pill is-amarillo">Requiere criterio del analista</span></td>
                                                                <td>Numeral agregado manualmente como complemento del modelo base.</td>
                                                            </tr>
                                                        <?php endif; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="cse-inline-help mt-2">Esta matriz no reemplaza el informe. Su funcion es confirmar que cada factor robustecido del modulo ya tiene salida clara y lugar definido dentro del entregable.</div>
                                        </div>
                                        <div class="cse-form-span cse-print-panel" data-cse-print-panel="cap9" hidden>
                                            <div class="cse-box cse-box-soft mb-3">
                                                <h4 class="h6 mb-3">Complemento editorial para Capítulo 9</h4>
                                                <p class="text-secondary mb-0">Esta salida toma la base de `Consideraciones generales del sector` y la ordena para el bloque `9.1 Con Relación al Sector` del informe de avalúo, evitando que el analista tenga que reescribir los mismos criterios en dos lugares distintos.</p>
                                            </div>
                                            <div class="table-responsive cse-table-wrap">
                                                <table class="table table-sm align-middle cse-table">
                                                    <thead>
                                                        <tr>
                                                            <th>Subnumeral</th>
                                                            <th>Enunciado</th>
                                                            <th>Fuente base</th>
                                                            <th>Estado</th>
                                                            <th>Redacción disponible</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($matrizCap9 as $filaCap9): ?>
                                                            <tr>
                                                                <td><strong><?= e($filaCap9['numeral']) ?></strong></td>
                                                                <td><?= e($filaCap9['titulo']) ?></td>
                                                                <td><?= e($filaCap9['fuente']) ?></td>
                                                                <td><span class="cse-trust-pill <?= e($filaCap9['estado_clase']) ?>"><?= e($filaCap9['estado_texto']) ?></span></td>
                                                                <td><?= e($filaCap9['texto_base']) ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="cse-form-grid mt-3">
                                                <div class="cse-form-span">
                                                    <label class="form-label" for="cap9-apertura-<?= e($codigo) ?>">Apertura sugerida para Capítulo 9</label>
                                                    <textarea class="form-control" name="cap9_apertura" id="cap9-apertura-<?= e($codigo) ?>" rows="5"><?= e((string)($datosImpresion['cap9_apertura'] ?? '')) ?></textarea>
                                                </div>
                                                <div class="cse-form-span">
                                                    <label class="form-label" for="cap9-cierre-<?= e($codigo) ?>">Cierre sugerido para Capítulo 9</label>
                                                    <textarea class="form-control" name="cap9_cierre" id="cap9-cierre-<?= e($codigo) ?>" rows="5"><?= e((string)($datosImpresion['cap9_cierre'] ?? '')) ?></textarea>
                                                </div>
                                                <div class="cse-form-span">
                                                    <label class="form-label" for="cap9-politica-avaluo-<?= e($codigo) ?>">9.3 Política de avalúo</label>
                                                    <textarea class="form-control" name="cap9_politica_avaluo" id="cap9-politica-avaluo-<?= e($codigo) ?>" rows="14"><?= e((string)($datosImpresion['cap9_politica_avaluo'] ?? '')) ?></textarea>
                                                    <div class="cse-inline-help">Este texto queda listo para copiar al Capítulo 9 del informe final. `9.2` seguirá reservado al módulo del inmueble a valorar.</div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="cse-form-span cse-print-panel" data-cse-print-panel="criterios" hidden>
                                            <div class="cse-form-grid">
                                                <div class="cse-form-span">
                                                    <label class="form-label" for="criterio-editorial-<?= e($codigo) ?>">Criterio editorial del capitulo</label>
                                                    <textarea class="form-control" name="criterio_editorial" id="criterio-editorial-<?= e($codigo) ?>" rows="5"><?= e((string)($datosImpresion['criterio_editorial'] ?? '')) ?></textarea>
                                                </div>
                                                <div class="cse-form-span">
                                                    <label class="form-label" for="instruccion-analista-<?= e($codigo) ?>">Instruccion para el analista</label>
                                                    <textarea class="form-control" name="instruccion_analista" id="instruccion-analista-<?= e($codigo) ?>" rows="5"><?= e((string)($datosImpresion['instruccion_analista'] ?? '')) ?></textarea>
                                                </div>
                                                <div class="cse-form-span">
                                                    <label class="form-label" for="nota-calidad-impresion-<?= e($codigo) ?>">Nota de control de calidad</label>
                                                    <textarea class="form-control" name="nota_calidad_impresion" id="nota-calidad-impresion-<?= e($codigo) ?>" rows="4"><?= e((string)($datosImpresion['nota_calidad_impresion'] ?? '')) ?></textarea>
                                                </div>
                                                <div>
                                                    <label class="form-label" for="numeral-adic-codigo-<?= e($codigo) ?>">Numeral adicional</label>
                                                    <input class="form-control" type="text" name="numeral_adicional_codigo" id="numeral-adic-codigo-<?= e($codigo) ?>" value="<?= e((string)($datosImpresion['numeral_adicional_codigo'] ?? '')) ?>" placeholder="Ej. 2.16">
                                                </div>
                                                <div>
                                                    <label class="form-label" for="numeral-adic-titulo-<?= e($codigo) ?>">Titulo del numeral adicional</label>
                                                    <input class="form-control" type="text" name="numeral_adicional_titulo" id="numeral-adic-titulo-<?= e($codigo) ?>" value="<?= e((string)($datosImpresion['numeral_adicional_titulo'] ?? '')) ?>" placeholder="Ej. Sintesis de soporte complementario">
                                                </div>
                                                <div class="cse-form-span">
                                                    <label class="form-label" for="numeral-adic-alcance-<?= e($codigo) ?>">Alcance del numeral adicional</label>
                                                    <textarea class="form-control" name="numeral_adicional_alcance" id="numeral-adic-alcance-<?= e($codigo) ?>" rows="3"><?= e((string)($datosImpresion['numeral_adicional_alcance'] ?? '')) ?></textarea>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="cse-form-span cse-print-panel" data-cse-print-panel="guia" hidden>
                                            <div class="cse-form-grid">
                                                <div class="cse-form-span">
                                                    <label class="form-label" for="redaccion-apertura-<?= e($codigo) ?>">Texto de apertura sugerido</label>
                                                    <textarea class="form-control" name="redaccion_apertura" id="redaccion-apertura-<?= e($codigo) ?>" rows="6"><?= e((string)($datosImpresion['redaccion_apertura'] ?? '')) ?></textarea>
                                                    <div class="cse-inline-help">Este texto sirve como antesala profesional del capitulo sectorial dentro del informe.</div>
                                                </div>
                                                <div class="cse-form-span">
                                                    <label class="form-label" for="redaccion-cierre-<?= e($codigo) ?>">Texto de cierre sugerido</label>
                                                    <textarea class="form-control" name="redaccion_cierre" id="redaccion-cierre-<?= e($codigo) ?>" rows="6"><?= e((string)($datosImpresion['redaccion_cierre'] ?? '')) ?></textarea>
                                                    <div class="cse-inline-help">Usalo como salida elegante del capitulo, sin copiar controles operativos ni tablas internas del sistema.</div>
                                                </div>
                                                <div class="cse-form-span">
                                                    <div class="cse-box cse-box-soft">
                                                        <h4 class="h6 mb-3">Secuencia recomendada para el entregable</h4>
                                                        <ol class="cse-seq mb-0">
                                                            <li>Presentar el capitulo con una apertura ejecutiva breve.</li>
                                                            <li>Desarrollar los numerales 2.1 a 2.15 en el orden sugerido por la matriz editorial.</li>
                                                            <li>Trasladar solo la sintesis de cada modulo, no sus checklists operativos ni ayudas internas de diligenciamiento.</li>
                                                            <li>Usar soporte grafico y conclusion sectorial para reforzar la trazabilidad del capitulo.</li>
                                                            <li>Cerrar con consideraciones generales del sector ajustadas al caso puntual del inmueble.</li>
                                                            <li>Si el informe requiere Capítulo 9, usar la pestaña `Capítulo 9` de este numeral como complemento directo para los subnumerales 9.1.1 a 9.1.8.</li>
                                                        </ol>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    <div class="cse-form-actions cse-autosave-bar">
                                        <span class="cse-autosave-pill is-idle" data-cse-save-state>Autoguardado activo</span>
                                        <span class="cse-autosave-meta">Ultimo guardado: <strong data-cse-save-time><?= e($cseValor($secDb, 'fecha_actualizacion')) ?></strong></span>
                                        <noscript>
                                            <button type="submit" class="btn btn-primary">Guardar y continuar</button>
                                        </noscript>
                                    </div>
                                </form>
                            </div>
                </section>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="cse-panel<?= $tabActivo === 'cse3' ? ' is-active' : '' ?>" data-cse-panel="cse3"<?= $tabActivo !== 'cse3' ? ' hidden' : '' ?>>
        <div class="cse-panel-head">
            <div>
                <h2 class="h4 mb-1">Fuentes y soporte grafico</h2>
                <p class="text-secondary mb-0">Catalogos que deben quedar parametrizados desde ahora, aunque todavia no se descarguen ni diligencien contenidos reales del barrio.</p>
            </div>
        </div>

        <div class="cse-two-col">
            <article class="cse-box">
                <h3 class="h6 mb-3">Fuentes a contemplar</h3>
                <div class="table-responsive">
                    <table class="table table-sm cse-table cse-table--tight">
                        <thead>
                            <tr>
                                <th>Grupo</th>
                                <th>Fuente prevista</th>
                                <th>Automatizable</th>
                                <th>Ultima revision</th>
                                <th>Estado catalogo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fuentesCatalogo as $row): ?>
                                <tr>
                                    <td><strong><?= e($row['grupo']) ?></strong></td>
                                    <td><?= e((string)($row['nombre_fuente'] ?? '')) ?></td>
                                    <td><?= strtoupper((string)($row['automatizable'] ?? 'NO')) === 'SI' ? 'Si' : 'No' ?></td>
                                    <td><?= e($cseValor($row, 'fecha_ultima_revision')) ?></td>
                                    <td><?= e((string)($row['estado_catalogo'] ?? 'Pendiente')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="cse-box">
                <h3 class="h6 mb-3">Relacion fuente - seccion - control</h3>
                <div class="cse-note mb-3">
                    <strong>Logica:</strong> cada seccion de la ficha puede quedar conectada desde ya con sus fuentes previstas,
                    marcando si la consulta es automatizable, cuando se reviso y si requiere actualizacion posterior.
                </div>
                <div class="table-responsive">
                    <table class="table table-sm cse-table cse-table--tight">
                        <thead>
                            <tr>
                                <th>Seccion</th>
                                <th>Fuente</th>
                                <th>Automatizable</th>
                                <th>Fecha de consulta</th>
                                <th>Fecha del dato</th>
                                <th>Evidencia</th>
                                <th>Estado</th>
                                <th>Requiere actualizacion</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($seccionesFicha as $codigo => $tituloSeccion): ?>
                                <?php foreach (($fuentesFichaPiloto[$codigo] ?? []) as $row): ?>
                                    <tr>
                                        <td><strong><?= e($codigo) ?></strong> - <?= e($tituloSeccion) ?></td>
                                        <td><?= e((string)($row['nombre_fuente'] ?? '')) ?></td>
                                        <td><?= strtoupper((string)($row['automatizable'] ?? 'NO')) === 'SI' ? 'Si' : 'No' ?></td>
                                        <td><?= e($cseValor($row, 'fecha_consulta')) ?></td>
                                        <td><?= e($cseValor($row, 'fecha_dato')) ?></td>
                                        <td><?= e($cseValor($row, 'evidencia_obtenida')) ?></td>
                                        <td><?= e((string)($row['estado_relacion'] ?? 'Pendiente')) ?></td>
                                        <td><?= strtoupper((string)($row['requiere_actualizacion'] ?? 'SI')) === 'SI' ? 'Si' : 'No' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="cse-box">
                <h3 class="h6 mb-3">Soporte grafico obligatorio</h3>
                <div class="table-responsive">
                    <table class="table table-sm cse-table cse-table--tight">
                        <thead>
                            <tr>
                                <th>Tipo de soporte</th>
                                <th>Uso previsto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tiposSoporte as $row): ?>
                                <tr>
                                    <td><strong><?= e($row['tipo']) ?></strong></td>
                                    <td><?= e($row['uso']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </article>
        </div>
    </div>

    <div class="cse-panel<?= $tabActivo === 'cse4' ? ' is-active' : '' ?>" data-cse-panel="cse4"<?= $tabActivo !== 'cse4' ? ' hidden' : '' ?>>
        <div class="cse-panel-head">
            <div>
                <h2 class="h4 mb-1">Validacion de campo</h2>
                <p class="text-secondary mb-0">La ficha barrial es reutilizable, pero no reemplaza la verificacion del analista sobre el entorno inmediato del inmueble objeto de avaluo.</p>
            </div>
        </div>

        <div class="cse-note mb-3">
            <strong>Regla tecnica de reutilizacion:</strong>
            la ficha de barrio sirve como base barrial; el sistema debe seguir exigiendo confirmacion o ajuste del analista para el caso concreto del inmueble.
        </div>

        <div class="table-responsive cse-table-wrap">
            <table class="table table-sm align-middle cse-table cse-table--tight">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Validacion</th>
                        <th>Tema asociado</th>
                        <th>Dato a verificar</th>
                        <th>Metodo</th>
                        <th>Evidencia requerida</th>
                        <th>Fotografia</th>
                        <th>Fecha</th>
                        <th>Responsable</th>
                        <th>Estado</th>
                        <th>Observaciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($validacionesPiloto as $row): ?>
                        <tr>
                            <td><?= e((string)($row['orden_validacion'] ?? '')) ?></td>
                            <td><strong><?= e((string)($row['titulo_validacion'] ?? '')) ?></strong></td>
                            <td><?= e((string)($row['tema_asociado'] ?? '')) ?></td>
                            <td><?= e((string)($row['dato_a_verificar'] ?? '')) ?></td>
                            <td><?= e((string)($row['metodo_validacion'] ?? '')) ?></td>
                            <td><?= e((string)($row['evidencia_requerida'] ?? '')) ?></td>
                            <td><?= strtoupper((string)($row['fotografia_requerida'] ?? 'SI')) === 'SI' ? 'Si' : 'No' ?></td>
                            <td><?= e($cseValor($row, 'fecha_validacion')) ?></td>
                            <td><?= e($cseValor($row, 'responsable_validacion')) ?></td>
                            <td><?= e((string)($row['estado_validacion'] ?? 'Pendiente')) ?></td>
                            <td><?= e((string)($row['observaciones'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="cse-panel<?= $tabActivo === 'cse5' ? ' is-active' : '' ?>" data-cse-panel="cse5"<?= $tabActivo !== 'cse5' ? ' hidden' : '' ?>>
        <div class="cse-panel-head">
            <div>
                <h2 class="h4 mb-1">Integracion con avaluos</h2>
                <p class="text-secondary mb-0">Esta capa no altera el entregable actual. Su funcion es preparar informacion lista para nutrir el capitulo sectorial del expediente cuando el barrio sea llamado desde el avaluo.</p>
            </div>
        </div>

        <div class="cse-flow">
            <div class="cse-flow-step">
                <strong>1. Seleccion del barrio</strong>
                <span>El avaluo identifica el barrio del inmueble.</span>
            </div>
            <div class="cse-flow-step">
                <strong>2. Llamado de ficha</strong>
                <span>El sistema consulta si existe ficha validada y disponible.</span>
            </div>
            <div class="cse-flow-step">
                <strong>3. Copia de version</strong>
                <span>El expediente conserva instantanea de la ficha usada.</span>
            </div>
            <div class="cse-flow-step">
                <strong>4. Validacion puntual</strong>
                <span>El analista confirma campo, entorno inmediato y excepciones del caso.</span>
            </div>
        </div>

        <div class="cse-two-col mt-4">
            <article class="cse-box">
                <h3 class="h6 mb-3">Expedientes listos para relacionar</h3>
                <div class="table-responsive">
                    <table class="table table-sm cse-table cse-table--tight">
                        <thead>
                            <tr>
                                <th>Clave</th>
                                <th>Consecutivo</th>
                                <th>Solicitante</th>
                                <th>Tipo avaluo</th>
                                <th>Barrio detectado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($expedientesRelacionables as $row): ?>
                                <tr>
                                    <td><?= e((string)($row['clave'] ?? '')) ?></td>
                                    <td><?= e((string)($row['consecutivo'] ?? '')) ?></td>
                                    <td><?= e((string)($row['solicitante'] ?? '')) ?></td>
                                    <td><?= e((string)($row['tipo_avaluo'] ?? '')) ?></td>
                                    <td><?= e((string)($row['barrio'] ?? '')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="cse-box">
                <h3 class="h6 mb-3">Instantaneas de ficha usadas por expedientes</h3>
                <div class="table-responsive">
                    <table class="table table-sm cse-table cse-table--tight">
                        <thead>
                            <tr>
                                <th>Expediente</th>
                                <th>Consecutivo</th>
                                <th>Barrio detectado</th>
                                <th>Version ficha</th>
                                <th>Fecha copia</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($integracionesPiloto === []): ?>
                                <tr>
                                    <td colspan="6">Aun no existen integraciones registradas. La estructura ya esta lista para guardar la version de ficha que use cada avaluo.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($integracionesPiloto as $row): ?>
                                    <tr>
                                        <td><?= e((string)($row['expediente_clave'] ?? '')) ?></td>
                                        <td><?= e((string)($row['expediente_consecutivo'] ?? '')) ?></td>
                                        <td><?= e((string)($row['barrio_detectado_expediente'] ?? '')) ?></td>
                                        <td><?= e((string)($row['version_ficha_utilizada'] ?? '')) ?></td>
                                        <td><?= e($cseValor($row, 'fecha_copia_ficha')) ?></td>
                                        <td><?= e((string)($row['estado_integracion'] ?? 'Pendiente')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </article>
        </div>

        <div class="cse-warning mt-4">
            <strong>Importante:</strong> este modulo puede hacer lo que necesitemos internamente para ordenar, validar y soportar la informacion,
            siempre que quede listo para <strong>nutrir el otro modulo</strong> sin cambiar la metodologia ni la presentacion del informe de avaluos.
        </div>
    </div>

    <div class="cse-panel<?= $tabActivo === 'cse6' ? ' is-active' : '' ?>" data-cse-panel="cse6"<?= $tabActivo !== 'cse6' ? ' hidden' : '' ?>>
        <div class="cse-panel-head">
            <div>
                <h2 class="h4 mb-1">Control, version y trazabilidad</h2>
                <p class="text-secondary mb-0">El submodulo debe nacer con reglas claras de gobierno del dato para que el banco sectorial crezca sin perder coherencia tecnica.</p>
            </div>
        </div>

        <div class="cse-two-col">
            <article class="cse-box">
                <h3 class="h6 mb-3">Reglas obligatorias de desarrollo</h3>
                <ul class="cse-rules">
                    <?php foreach ($reglas as $row): ?>
                        <li>
                            <span class="cse-rule-code"><?= e($row['codigo']) ?></span>
                            <span><?= e($row['texto']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </article>
            <article class="cse-box">
                <h3 class="h6 mb-3">Orden recomendado de implementacion</h3>
                <ol class="cse-seq">
                    <?php foreach ($fasesImplementacion as $fase): ?>
                        <li><?= e($fase) ?></li>
                    <?php endforeach; ?>
                </ol>
            </article>
        </div>

        <div class="cse-box mt-4">
            <h3 class="h6 mb-3">Control de consulta y actualizacion del barrio piloto</h3>
            <div class="table-responsive">
                <table class="table table-sm cse-table cse-table--tight">
                    <thead>
                        <tr>
                            <th>Tema</th>
                            <th>Fuente consultada</th>
                            <th>Fecha de consulta</th>
                            <th>Fecha del dato</th>
                            <th>Evidencia obtenida</th>
                            <th>Estado</th>
                            <th>Requiere actualizacion</th>
                            <th>Responsable</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($controlRevisionPiloto as $row): ?>
                            <tr>
                                <td><strong><?= e((string)($row['tema'] ?? '')) ?></strong></td>
                                <td><?= e((string)($row['fuente_consultada'] ?? '')) ?></td>
                                <td><?= e($cseValor($row, 'fecha_consulta')) ?></td>
                                <td><?= e($cseValor($row, 'fecha_dato')) ?></td>
                                <td><?= e((string)($row['evidencia_obtenida'] ?? '')) ?></td>
                                <td><?= e((string)($row['estado_revision'] ?? 'Pendiente')) ?></td>
                                <td><?= strtoupper((string)($row['requiere_actualizacion'] ?? 'SI')) === 'SI' ? 'Si' : 'No' ?></td>
                                <td><?= e($cseValor($row, 'responsable_revision')) ?></td>
                                <td><?= e((string)($row['observaciones'] ?? '')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<style>
.cse-shell{
    --cse-blue:#173f82;
    --cse-blue-2:#224f9a;
    --cse-soft:#eef5ff;
    --cse-line:#c9d7f0;
    --cse-ink:#26415f;
    max-width:1560px;
    margin:0 auto;
    padding-left:12px;
    padding-right:12px;
}
.cse-shell--empty{
    padding-top:4px;
}
.cse-shell--empty .cse-header{
    border:1px solid #d7e4fb;
    border-radius:28px;
    background:linear-gradient(135deg,#f7fbff 0%,#eef5ff 55%,#ffffff 100%);
    padding:24px;
    box-shadow:0 18px 54px rgba(23,63,130,.08);
}
.cse-header{
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:20px;
    margin-bottom:24px;
}
.cse-eyebrow{
    margin:0 0 8px;
    font-size:.8rem;
    text-transform:uppercase;
    letter-spacing:.08em;
    font-weight:700;
    color:var(--cse-blue);
}
.cse-lead{
    max-width:980px;
    color:#506886;
}
.cse-status-panel{
    display:flex;
    flex-wrap:wrap;
    justify-content:flex-end;
    gap:10px;
}
.cse-status-pill,
.cse-mini-pill{
    display:inline-flex;
    align-items:center;
    border:1px solid var(--cse-line);
    background:#fff;
    color:var(--cse-blue);
    border-radius:999px;
    padding:8px 14px;
    font-weight:600;
    font-size:.92rem;
}
.cse-warning,
.cse-note{
    border:1px solid var(--cse-line);
    background:var(--cse-soft);
    color:var(--cse-ink);
    border-radius:20px;
    padding:16px 18px;
}
.cse-grid-top{
    display:grid;
    grid-template-columns:repeat(3, minmax(0, 1fr));
    gap:16px;
}
.cse-hero-card,
.cse-box,
.cse-kpi,
.cse-validate-card{
    border:1px solid var(--cse-line);
    border-radius:22px;
    background:#fff;
    padding:18px;
    box-shadow:0 16px 44px rgba(23,63,130,.06);
}
.cse-tabs{
    display:flex;
    flex-wrap:wrap;
    gap:10px;
}
.cse-tab{
    border:1px solid var(--cse-line);
    background:#fff;
    color:var(--cse-blue);
    border-radius:999px;
    padding:10px 16px;
    font-weight:700;
}
.cse-tab.is-active{
    background:var(--cse-blue);
    color:#fff;
    border-color:var(--cse-blue);
}
.cse-panel{
    border:1px solid var(--cse-line);
    border-radius:26px;
    background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%);
    padding:22px;
    box-shadow:0 18px 54px rgba(23,63,130,.07);
}
.cse-panel + .cse-panel{
    margin-top:18px;
}
.cse-panel-head{
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:18px;
    margin-bottom:18px;
}
.cse-mini-badges{
    display:flex;
    flex-wrap:wrap;
    justify-content:flex-end;
    gap:8px;
}
.cse-kpi-row{
    display:grid;
    grid-template-columns:repeat(3, minmax(0,1fr));
    gap:14px;
    margin-bottom:18px;
}
.cse-form-grid{
    display:grid;
    grid-template-columns:repeat(2, minmax(0,1fr));
    gap:14px;
}
.cse-form-span{
    grid-column:1 / -1;
}
.cse-form-actions{
    grid-column:1 / -1;
    display:flex;
    justify-content:flex-start;
    align-items:center;
    gap:12px;
    flex-wrap:wrap;
}
.cse-barrio-picker{
    position:relative;
}
.cse-barrio-searchbox{
    display:grid;
    grid-template-columns:minmax(0,1fr) auto;
    gap:10px;
}
.cse-barrio-input{
    min-height:44px;
    border-radius:14px;
    border-color:#b9cbee;
    box-shadow:0 8px 20px rgba(23,63,130,.06);
}
.cse-barrio-results{
    position:absolute;
    z-index:30;
    top:calc(100% + 8px);
    left:0;
    right:0;
    max-height:280px;
    overflow:auto;
    border:1px solid #bfd0ef;
    border-radius:18px;
    background:#fff;
    box-shadow:0 24px 60px rgba(15,42,82,.18);
    padding:8px;
}
.cse-barrio-option{
    width:100%;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    border:0;
    border-radius:12px;
    background:#fff;
    color:#163763;
    padding:10px 12px;
    font-weight:700;
    text-align:left;
}
.cse-barrio-option:hover,
.cse-barrio-option:focus{
    background:#eef5ff;
    outline:0;
}
.cse-barrio-empty{
    padding:12px;
    color:#64748b;
    font-weight:600;
}
.cse-autosave-bar{
    border:1px dashed var(--cse-line);
    border-radius:16px;
    padding:10px 12px;
    background:#fafcff;
}
.cse-autosave-pill{
    display:inline-flex;
    align-items:center;
    border-radius:999px;
    padding:6px 12px;
    font-size:.88rem;
    font-weight:700;
    border:1px solid var(--cse-line);
    background:#fff;
    color:#35506f;
}
.cse-autosave-pill.is-pending{
    color:#9a6700;
    border-color:#f3d08b;
    background:#fff8e6;
}
.cse-autosave-pill.is-saving{
    color:#1d4ed8;
    border-color:#b9d0ff;
    background:#edf4ff;
}
.cse-autosave-pill.is-saved{
    color:#166534;
    border-color:#9dd8b2;
    background:#effcf3;
}
.cse-autosave-pill.is-error{
    color:#b42318;
    border-color:#f1b0a7;
    background:#fff1ef;
}
.cse-autosave-meta{
    color:#5e7391;
    font-size:.9rem;
}
.cse-kpi{
    min-height:126px;
}
.cse-kpi-label{
    display:block;
    font-size:.78rem;
    text-transform:uppercase;
    letter-spacing:.06em;
    color:#5a7396;
    margin-bottom:8px;
}
.cse-kpi strong{
    display:block;
    font-size:1.1rem;
    color:#1e3761;
    margin-bottom:8px;
}
.cse-kpi small{
    color:#5b6d87;
}
.cse-table-wrap{
    border:1px solid var(--cse-line);
    border-radius:20px;
    overflow:hidden;
    background:#fff;
}
.cse-table{
    margin-bottom:0;
}
.cse-table thead th{
    background:#8ea5d6;
    color:#fff;
    border-color:#6f8cc7;
    vertical-align:middle;
    white-space:nowrap;
}
.cse-table tbody td{
    color:#284363;
    vertical-align:top;
}
.cse-table--tight thead th,
.cse-table--tight tbody td{
    font-size:.94rem;
}
.cse-badge-state{
    display:inline-flex;
    align-items:center;
    padding:6px 10px;
    border-radius:999px;
    font-weight:700;
    font-size:.88rem;
}
.cse-badge-state.is-build{
    background:#fff3d2;
    color:#a26500;
}
.cse-trust-pill{
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:6px 12px;
    border-radius:999px;
    font-weight:800;
    font-size:.84rem;
    border:1px solid transparent;
}
.cse-trust-pill::before{
    content:"";
    width:10px;
    height:10px;
    border-radius:50%;
    background:currentColor;
}
.cse-trust-pill.is-verde{
    background:#e8f7ec;
    color:#1f8a3b;
    border-color:#bfe7ca;
}
.cse-trust-pill.is-amarillo{
    background:#fff7df;
    color:#a56d00;
    border-color:#efd99a;
}
.cse-trust-pill.is-rojo{
    background:#fdeaea;
    color:#b33636;
    border-color:#f2b2b2;
}
.cse-two-col{
    display:grid;
    grid-template-columns:repeat(2, minmax(0,1fr));
    gap:16px;
}
.cse-meta{
    display:grid;
    grid-template-columns:repeat(2, minmax(0,1fr));
    gap:12px;
    margin:0;
}
.cse-meta div{
    border:1px solid var(--cse-line);
    border-radius:16px;
    padding:12px;
    background:#f8fbff;
}
.cse-meta dt{
    margin:0 0 4px;
    font-size:.78rem;
    text-transform:uppercase;
    color:#587198;
}
.cse-meta dd{
    margin:0;
    color:#223a61;
    font-weight:600;
}
.cse-seq{
    margin:0;
    padding-left:18px;
    color:#284363;
}
.cse-seq li + li{
    margin-top:10px;
}
.cse-subtabs{
    display:flex;
    gap:10px;
    overflow:auto;
    padding-bottom:8px;
    margin-bottom:16px;
}
.cse-subtab{
    border:1px solid var(--cse-line);
    background:#fff;
    color:#183d7d;
    border-radius:999px;
    padding:10px 16px;
    font-weight:700;
    display:inline-flex;
    align-items:center;
    gap:10px;
    white-space:nowrap;
}
.cse-subtab.is-active{
    background:#eef5ff;
    border-color:#7aa9ef;
}
.cse-section-pane{
    border:1px solid var(--cse-line);
    border-radius:18px;
    padding:18px;
    background:#fff;
    margin-bottom:14px;
}
.cse-pane-head{
    margin-bottom:14px;
}
.cse-pane-title{
    display:flex;
    align-items:center;
    gap:12px;
}
.cse-pane-title h3{
    margin:0;
    color:#183d7d;
    font-size:1.15rem;
}
.cse-acc-code{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-width:42px;
    height:42px;
    border-radius:50%;
    background:var(--cse-blue);
    color:#fff;
    font-size:.9rem;
}
.cse-placeholder-grid{
    display:grid;
    grid-template-columns:repeat(3, minmax(0,1fr));
    gap:12px;
}
.cse-placeholder-card{
    border:1px dashed var(--cse-line);
    border-radius:16px;
    padding:14px;
    color:#49627f;
    background:#fafcff;
    display:flex;
    flex-direction:column;
    gap:8px;
}
.cse-checklist{
    display:grid;
    grid-template-columns:repeat(2, minmax(0,1fr));
    gap:12px;
    border:1px dashed var(--cse-line);
    border-radius:16px;
    padding:14px;
    background:#fafcff;
}
.cse-checkitem{
    display:flex;
    align-items:center;
    gap:10px;
    color:#284363;
    font-weight:600;
}
.cse-checkitem input{
    width:18px;
    height:18px;
}
.cse-checkitem.is-readonly{
    opacity:.86;
}
.cse-advanced-control{
    border:1px dashed var(--cse-line);
    border-radius:16px;
    padding:12px 14px;
    background:#fafcff;
}
.cse-advanced-control summary{
    cursor:pointer;
    color:#284363;
    font-weight:700;
}
.cse-box-soft{
    border:1px dashed var(--cse-line);
    background:#fafcff;
}
.cse-map-frame{
    border:1px solid var(--cse-line);
    border-radius:18px;
    overflow:hidden;
    min-height:320px;
    background:
        linear-gradient(135deg, rgba(234,243,255,.95), rgba(247,251,255,.9)),
        repeating-conic-gradient(from 45deg, rgba(207,221,241,.22) 0% 25%, rgba(255,255,255,.25) 0% 50%) 50% / 20px 20px;
}
.cse-map-frame iframe{
    width:100%;
    height:320px;
    border:0;
}
.cse-map-frame img{
    width:100%;
    height:320px;
    border:0;
    object-fit:contain;
    object-position:center;
    display:block;
    background:#f7fbff;
}
.cse-map-placeholder{
    min-height:320px;
    display:flex;
    align-items:center;
    justify-content:center;
    color:#4d6483;
    padding:18px;
    text-align:center;
}
.cse-section-flags{
    display:flex;
    flex-wrap:wrap;
    gap:10px;
    margin-top:14px;
}
.cse-flag{
    display:inline-flex;
    align-items:center;
    border:1px solid var(--cse-line);
    border-radius:999px;
    padding:8px 12px;
    color:#35506f;
    background:#fff;
    font-size:.92rem;
}
.cse-validate-card{
    display:flex;
    flex-direction:column;
    gap:8px;
    min-height:148px;
}
.cse-validate-index{
    width:38px;
    height:38px;
    border-radius:50%;
    background:var(--cse-blue);
    color:#fff;
    font-weight:700;
    display:inline-flex;
    align-items:center;
    justify-content:center;
}
.cse-validate-card small{
    color:#5e7391;
}
.cse-flow{
    display:grid;
    grid-template-columns:repeat(4, minmax(0,1fr));
    gap:14px;
}
.cse-flow-step{
    border:1px solid var(--cse-line);
    border-radius:18px;
    background:#fff;
    padding:16px;
    color:#375172;
    display:flex;
    flex-direction:column;
    gap:8px;
}
.cse-figure-grid{
    display:grid;
    grid-template-columns:repeat(2, minmax(0,1fr));
    gap:16px;
}
.cse-figure-card{
    margin:0;
    border:1px solid var(--cse-line);
    border-radius:20px;
    background:#fff;
    padding:12px;
    box-shadow:0 18px 32px rgba(22,44,76,.06);
}
.cse-figure-card.is-drop-ready{
    border-color:#2563eb;
    box-shadow:0 0 0 3px rgba(37,99,235,.14);
}
.cse-figure-caption{
    margin-top:10px;
    color:#35506f;
    font-size:.95rem;
    line-height:1.45;
    font-weight:600;
}
.cse-inline-help{
    margin-top:6px;
    color:#5e7391;
    font-size:.88rem;
    line-height:1.35;
}
.cse-auto-hero{
    display:grid;
    grid-template-columns:minmax(0,1.05fr) minmax(320px,.95fr);
    gap:18px;
    align-items:stretch;
}
.cse-auto-panel{
    border:1px solid rgba(124,152,192,.25);
    border-radius:22px;
    background:linear-gradient(180deg, #ffffff 0%, #f7fbff 100%);
    box-shadow:0 20px 40px rgba(26,47,84,.06);
    padding:18px;
}
.cse-auto-kicker{
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:7px 11px;
    border-radius:999px;
    background:#edf4ff;
    border:1px solid #d8e6fb;
    color:#2f4f75;
    font-size:.82rem;
    font-weight:700;
    letter-spacing:.01em;
}
.cse-auto-value{
    margin-top:14px;
    font-size:1.75rem;
    font-weight:800;
    color:#17365f;
    line-height:1.1;
}
.cse-auto-grid{
    display:grid;
    grid-template-columns:repeat(2, minmax(0,1fr));
    gap:12px;
    margin-top:16px;
}
.cse-auto-stat{
    border:1px solid rgba(124,152,192,.22);
    border-radius:18px;
    background:#fff;
    padding:14px;
}
.cse-auto-stat-label{
    color:#69809f;
    font-size:.78rem;
    text-transform:uppercase;
    letter-spacing:.04em;
}
.cse-auto-stat-value{
    margin-top:6px;
    color:#1d3d68;
    font-weight:700;
    line-height:1.35;
}
.cse-color-chip{
    display:inline-flex;
    align-items:center;
    gap:10px;
    min-height:48px;
    padding:10px 14px;
    border-radius:16px;
    border:1px solid rgba(124,152,192,.22);
    background:#fff;
}
.cse-color-chip-swatch{
    width:28px;
    height:28px;
    border-radius:10px;
    border:1px solid rgba(15,23,42,.14);
    box-shadow:inset 0 0 0 1px rgba(255,255,255,.35);
}
.cse-color-chip-text{
    color:#17365f;
    font-weight:700;
}
.cse-infografia-cards{
    display:grid;
    grid-template-columns:repeat(2, minmax(0,1fr));
    gap:14px;
}
.cse-infografia-card{
    border:1px solid rgba(124,152,192,.22);
    border-radius:20px;
    background:#fff;
    padding:16px;
    box-shadow:0 18px 34px rgba(26,47,84,.05);
    border-left-width:6px;
}
.cse-infografia-card-head{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:10px;
}
.cse-infografia-card-title{
    display:flex;
    align-items:center;
    gap:10px;
    min-width:0;
}
.cse-infografia-card-dot{
    width:16px;
    height:16px;
    border-radius:999px;
    flex:0 0 auto;
    border:1px solid rgba(15,23,42,.12);
}
.cse-infografia-card-name{
    font-weight:800;
    color:#17365f;
    line-height:1.2;
}
.cse-infografia-card-pct{
    font-size:1.15rem;
    font-weight:800;
    color:#0f8a45;
    white-space:nowrap;
}
.cse-infografia-card-text{
    margin-top:10px;
    color:#48617f;
    line-height:1.45;
}
.cse-link-pill{
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:9px 12px;
    border-radius:999px;
    border:1px solid #d8e6fb;
    background:#fff;
    color:#21466f;
    text-decoration:none;
    font-weight:700;
}
.cse-link-pill:hover{
    background:#f4f8ff;
    color:#17365f;
}
.cse-legend-stack{
    display:grid;
    gap:12px;
    margin-top:14px;
}
.cse-legend-card{
    border:1px solid rgba(124,152,192,.22);
    border-radius:18px;
    background:#fff;
    padding:14px;
}
.cse-legend-row{
    display:flex;
    align-items:center;
    gap:10px;
}
.cse-legend-swatch{
    width:36px;
    height:36px;
    border-radius:12px;
    border:1px solid rgba(15,23,42,.14);
    flex:0 0 auto;
}
.cse-legend-title{
    font-weight:800;
    color:#17365f;
    line-height:1.2;
}
.cse-legend-subtitle{
    margin-top:3px;
    color:#5d7594;
    font-size:.9rem;
}
.cse-legend-note{
    margin-top:10px;
    color:#48617f;
    line-height:1.45;
}
.cse-base-grid{
    display:grid;
    grid-template-columns:repeat(4, minmax(0,1fr));
    gap:12px;
}
.cse-norm-grid{
    display:grid;
    grid-template-columns:repeat(3, minmax(0,1fr));
    gap:14px;
}
.cse-norm-card{
    border:1px solid rgba(124,152,192,.22);
    border-radius:20px;
    background:#fff;
    padding:16px;
    box-shadow:0 18px 34px rgba(26,47,84,.04);
}
.cse-norm-card.is-wide{
    grid-column:span 3;
}
.cse-norm-card-title{
    color:#17365f;
    font-weight:800;
    margin-bottom:10px;
}
.cse-doc-grid{
    display:grid;
    grid-template-columns:repeat(3, minmax(0,1fr));
    gap:14px;
}
.cse-doc-card{
    border:1px solid rgba(124,152,192,.22);
    border-radius:20px;
    background:#fff;
    padding:16px;
    box-shadow:0 18px 34px rgba(26,47,84,.04);
}
.cse-doc-card-title{
    color:#17365f;
    font-weight:800;
}
.cse-doc-card-sub{
    margin-top:4px;
    color:#5d7594;
    font-size:.92rem;
}
.cse-doc-card-note{
    margin-top:10px;
    color:#48617f;
    line-height:1.45;
}
.cse-inline-help.is-error{
    color:#b42318;
    font-weight:600;
}
.cse-inline-help.is-ok{
    color:#166534;
    font-weight:600;
}
.cse-figure-actions{
    display:flex;
    flex-wrap:wrap;
    gap:8px;
    margin-top:10px;
}
.cse-rules{
    list-style:none;
    margin:0;
    padding:0;
    display:flex;
    flex-direction:column;
    gap:10px;
}
.cse-rules li{
    border:1px solid var(--cse-line);
    border-radius:16px;
    background:#f9fbff;
    padding:12px;
    display:flex;
    gap:10px;
    align-items:flex-start;
    color:#2b4668;
}
.cse-rule-code{
    flex:0 0 auto;
    min-width:42px;
    border-radius:999px;
    background:#173f82;
    color:#fff;
    padding:4px 10px;
    text-align:center;
    font-weight:700;
}
.cse-print-panel{
    display:none;
}
.cse-print-panel.is-active{
    display:block;
}
@media (max-width: 1200px){
    .cse-grid-top,
    .cse-kpi-row,
    .cse-two-col,
    .cse-form-grid,
    .cse-placeholder-grid,
    .cse-flow,
    .cse-figure-grid{
        grid-template-columns:1fr 1fr;
    }
}
@media (max-width: 900px){
    .cse-header,
    .cse-panel-head{
        flex-direction:column;
    }
    .cse-grid-top,
    .cse-kpi-row,
    .cse-two-col,
    .cse-form-grid,
    .cse-placeholder-grid,
    .cse-flow,
    .cse-figure-grid,
    .cse-checklist,
    .cse-meta{
        grid-template-columns:1fr;
    }
    .cse-auto-hero,
    .cse-auto-grid,
    .cse-infografia-cards,
    .cse-base-grid,
    .cse-norm-grid,
    .cse-doc-grid{
        grid-template-columns:1fr;
    }
    .cse-norm-card.is-wide{
        grid-column:auto;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const csePotUsosMatrix = <?= json_encode($csePotUsosMatrix, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR) ?: '{}' ?>;
    const tabs = Array.from(document.querySelectorAll('[data-cse-tab]'));
    const panels = Array.from(document.querySelectorAll('[data-cse-panel]'));
    if (!tabs.length || !panels.length) {
        return;
    }
    const activate = function (id) {
        tabs.forEach(function (tab) {
            const active = tab.getAttribute('data-cse-tab') === id;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach(function (panel) {
            const active = panel.getAttribute('data-cse-panel') === id;
            panel.classList.toggle('is-active', active);
            panel.hidden = !active;
        });
    };
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            activate(tab.getAttribute('data-cse-tab'));
        });
    });

    const subTabs = Array.from(document.querySelectorAll('[data-cse-subtab]'));
    const subPanels = Array.from(document.querySelectorAll('[data-cse-subpanel]'));
    if (subTabs.length && subPanels.length) {
        const activateSub = function (id) {
            subTabs.forEach(function (tab) {
                const active = tab.getAttribute('data-cse-subtab') === id;
                tab.classList.toggle('is-active', active);
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            subPanels.forEach(function (panel) {
                const active = panel.getAttribute('data-cse-subpanel') === id;
                panel.classList.toggle('is-active', active);
                panel.hidden = !active;
            });
        };
        subTabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                activateSub(tab.getAttribute('data-cse-subtab'));
            });
        });
    }

    const printTabs = Array.from(document.querySelectorAll('[data-cse-print-tab]'));
    const printPanels = Array.from(document.querySelectorAll('[data-cse-print-panel]'));
    if (printTabs.length && printPanels.length) {
        const activatePrint = function (id) {
            printTabs.forEach(function (tab) {
                const active = tab.getAttribute('data-cse-print-tab') === id;
                tab.classList.toggle('is-active', active);
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            printPanels.forEach(function (panel) {
                const active = panel.getAttribute('data-cse-print-panel') === id;
                panel.classList.toggle('is-active', active);
                panel.hidden = !active;
            });
        };
        printTabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                activatePrint(tab.getAttribute('data-cse-print-tab'));
            });
        });
    }

    const barrio01 = document.getElementById('barrio-01');
    const lat01 = document.getElementById('lat-01');
    const lng01 = document.getElementById('lng-01');
    const preview01 = document.getElementById('map-preview-01');
    const osmLive01 = document.getElementById('osm-live-01');
    const geoStatus01 = document.getElementById('geo-status-01');
    const lat02 = document.querySelector('[data-cse-subpanel="02"] input[readonly]');
    const lng02Candidates = Array.from(document.querySelectorAll('[data-cse-subpanel="02"] input[readonly]'));
    const mapaDelim02 = document.getElementById('mapa-delim-02');
    const mapaSat02 = document.getElementById('mapa-sat-02');
    const figuraDelim02 = document.getElementById('figura-delim-url-02');
    const figuraSat02 = document.getElementById('figura-sat-url-02');
    const figuraDelimArchivo02 = document.getElementById('figura-delim-archivo-02');
    const figuraSatArchivo02 = document.getElementById('figura-sat-archivo-02');
    const figuraDelimPreview02 = document.getElementById('figura-delim-preview-02');
    const figuraSatPreview02 = document.getElementById('figura-sat-preview-02');
    const figuraDelimHelp02 = document.getElementById('figura-delim-help-02');
    const figuraSatHelp02 = document.getElementById('figura-sat-help-02');
    const figuraDelimClear02 = document.getElementById('figura-delim-clear-02');
    const figuraSatClear02 = document.getElementById('figura-sat-clear-02');
    const figuraDelimOpen02 = document.getElementById('figura-delim-open-02');
    const figuraSatOpen02 = document.getElementById('figura-sat-open-02');
    const barrioBaseChip02 = document.querySelector('[data-cse-subpanel="02"] .cse-flag');
    const figuraCardDelim02 = figuraDelimPreview02 ? figuraDelimPreview02.closest('.cse-figure-card') : null;
    const figuraCardSat02 = figuraSatPreview02 ? figuraSatPreview02.closest('.cse-figure-card') : null;

    const valorBarrioActivo = function () {
        if (barrio01 && String(barrio01.value || '').trim() !== '') {
            return String(barrio01.value || '').trim();
        }
        if (barrioBaseChip02) {
            const txt = String(barrioBaseChip02.textContent || '').trim();
            if (txt.toLowerCase().indexOf('barrio base:') === 0) {
                return txt.replace(/barrio base:/i, '').trim();
            }
        }
        return '';
    };

    const valorLng02 = function () {
        if (lng02Candidates.length < 2) return null;
        return lng02Candidates[1];
    };

    const hidratarSeccion02 = function (lat, lng) {
        const barrio = valorBarrioActivo();
        const latTxt = String(lat || '').trim();
        const lngTxt = String(lng || '').trim();
        if (lat02 && !String(lat02.value || '').trim() && latTxt !== '') {
            lat02.value = latTxt;
        }
        const lng02 = valorLng02();
        if (lng02 && !String(lng02.value || '').trim() && lngTxt !== '') {
            lng02.value = lngTxt;
        }
        if (mapaDelim02 && !String(mapaDelim02.value || '').trim()) {
            mapaDelim02.value = 'https://midas.cartagena.gov.co/#/home';
        }
        if (mapaSat02 && !String(mapaSat02.value || '').trim()) {
            mapaSat02.value = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(barrio + ', Cartagena de Indias, Bolivar, Colombia');
        }
        if (figuraDelim02) {
            const fig1 = String(figuraDelim02.value || '').trim();
            if (fig1 && !/\.(png|jpe?g|webp|gif|svg)(\?|#|$)/i.test(fig1) && !/^data:image\//i.test(fig1)) {
                figuraDelim02.title = 'Esta URL no parece ser una imagen directa.';
            } else {
                figuraDelim02.removeAttribute('title');
            }
        }
        if (figuraSat02) {
            const fig2 = String(figuraSat02.value || '').trim();
            if (fig2 && !/\.(png|jpe?g|webp|gif|svg)(\?|#|$)/i.test(fig2) && !/^data:image\//i.test(fig2)) {
                figuraSat02.title = 'Esta URL no parece ser una imagen directa.';
            } else {
                figuraSat02.removeAttribute('title');
            }
        }
    };

    const esUrlImagenDirecta = function (valor) {
        const url = String(valor || '').trim();
        if (!url) return false;
        if (/^data:image\//i.test(url)) return true;
        return /\.(png|jpe?g|webp|gif|svg)(\?|#|$)/i.test(url);
    };

    const esArchivoImagen = function (archivo) {
        if (!archivo) return false;
        const tipo = String(archivo.type || '').toLowerCase();
        if (tipo.indexOf('image/') === 0) return true;
        return /\.(png|jpe?g|webp|gif|svg)$/i.test(String(archivo.name || ''));
    };

    const leerArchivoComoDataUrl = function (archivo, cb) {
        if (!archivo || !esArchivoImagen(archivo)) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
            cb(String(ev.target && ev.target.result ? ev.target.result : ''));
        };
        reader.readAsDataURL(archivo);
    };

    const pintarPreviewFigura = function (contenedor, url, altTexto, textoVacio) {
        if (!contenedor) return;
        const src = String(url || '').trim();
        if (!src || !esUrlImagenDirecta(src)) {
            contenedor.innerHTML = '<div class="cse-map-placeholder">' + textoVacio + '</div>';
            return;
        }
        contenedor.innerHTML = '<img src="' + src.replace(/"/g, '&quot;') + '" alt="' + altTexto.replace(/"/g, '&quot;') + '">';
    };

    const refreshPreviewFiguras02 = function () {
        const barrio = valorBarrioActivo();
        if (figuraDelimHelp02 && figuraDelim02) {
            const valor = String(figuraDelim02.value || '').trim();
            figuraDelimHelp02.classList.remove('is-error', 'is-ok');
            if (!valor) {
                figuraDelimHelp02.textContent = 'Pega aqui una URL directa de imagen, o usa Ctrl+V/arrastrar y soltar sobre el recuadro de la figura.';
            } else if (esUrlImagenDirecta(valor)) {
                figuraDelimHelp02.textContent = /^data:image\//i.test(valor)
                    ? 'Imagen pegada desde el portapapeles. Si no te gusta, usa "Quitar imagen" y vuelve a pegar otra captura.'
                    : 'URL valida de imagen detectada. La vista previa debe mostrarse.';
                figuraDelimHelp02.classList.add('is-ok');
            } else {
                figuraDelimHelp02.textContent = 'Esa URL no es una imagen directa. MIDAS y otras paginas web no se muestran aqui; debes subir la captura o usar una URL real del archivo de imagen.';
                figuraDelimHelp02.classList.add('is-error');
            }
        }
        if (figuraSatHelp02 && figuraSat02) {
            const valor = String(figuraSat02.value || '').trim();
            figuraSatHelp02.classList.remove('is-error', 'is-ok');
            if (!valor) {
                figuraSatHelp02.textContent = 'Pega aqui una URL directa de imagen, o usa Ctrl+V/arrastrar y soltar sobre el recuadro de la figura.';
            } else if (esUrlImagenDirecta(valor)) {
                figuraSatHelp02.textContent = /^data:image\//i.test(valor)
                    ? 'Imagen pegada desde el portapapeles. Si no te gusta, usa "Quitar imagen" y vuelve a pegar otra captura.'
                    : 'URL valida de imagen detectada. La vista previa debe mostrarse.';
                figuraSatHelp02.classList.add('is-ok');
            } else {
                figuraSatHelp02.textContent = 'Esa URL no es una imagen directa. MIDAS y otras paginas web no se muestran aqui; debes subir la captura o usar una URL real del archivo de imagen.';
                figuraSatHelp02.classList.add('is-error');
            }
        }
        if (figuraDelimOpen02) {
            const valor = figuraDelim02 ? String(figuraDelim02.value || '').trim() : '';
            figuraDelimOpen02.href = valor || '#';
            figuraDelimOpen02.classList.toggle('d-none', !esUrlImagenDirecta(valor));
        }
        if (figuraSatOpen02) {
            const valor = figuraSat02 ? String(figuraSat02.value || '').trim() : '';
            figuraSatOpen02.href = valor || '#';
            figuraSatOpen02.classList.toggle('d-none', !esUrlImagenDirecta(valor));
        }
        if (figuraDelimPreview02) {
            pintarPreviewFigura(
                figuraDelimPreview02,
                figuraDelim02 ? figuraDelim02.value : '',
                'Figura 1. Delimitacion del barrio ' + barrio,
                'Sube aqui la figura delimitada con area y perimetro para enriquecer el informe.'
            );
        }
        if (figuraSatPreview02) {
            pintarPreviewFigura(
                figuraSatPreview02,
                figuraSat02 ? figuraSat02.value : '',
                'Figura 2. Imagen satelital del barrio ' + barrio,
                'Sube aqui la figura satelital para mostrar la ubicacion del inmueble con mejor presentacion.'
            );
        }
    };

    const bindPreviewArchivo = function (input, contenedor, altTexto, textoVacio) {
        if (!input || !contenedor) return;
        input.addEventListener('change', function () {
            const archivo = input.files && input.files[0] ? input.files[0] : null;
            if (!archivo) {
                refreshPreviewFiguras02();
                return;
            }
            const blobUrl = URL.createObjectURL(archivo);
            pintarPreviewFigura(contenedor, blobUrl, altTexto, textoVacio);
        });
    };

    const bindClipboardAndDrop = function (urlInput, helpNode, previewNode, cardNode, figuraTexto, textoVacio) {
        if (!urlInput || !previewNode) return;
        const aplicarImagen = function (dataUrl) {
            if (!dataUrl) return;
            urlInput.value = dataUrl;
            urlInput.dispatchEvent(new Event('input', { bubbles: true }));
            urlInput.dispatchEvent(new Event('change', { bubbles: true }));
            refreshPreviewFiguras02();
            if (helpNode) {
                helpNode.textContent = 'Imagen cargada correctamente. Quedara guardada al enviar la seccion.';
                helpNode.classList.remove('is-error');
                helpNode.classList.add('is-ok');
            }
        };
        const extraerImagenClipboard = function (event) {
            const items = event.clipboardData && event.clipboardData.items ? Array.from(event.clipboardData.items) : [];
            const item = items.find(function (it) { return String(it.type || '').indexOf('image/') === 0; });
            if (!item) return false;
            const archivo = item.getAsFile();
            if (!archivo) return false;
            event.preventDefault();
            leerArchivoComoDataUrl(archivo, aplicarImagen);
            return true;
        };
        urlInput.addEventListener('paste', extraerImagenClipboard);
        previewNode.addEventListener('paste', extraerImagenClipboard);
        previewNode.tabIndex = 0;
        previewNode.setAttribute('title', 'Pega aqui con Ctrl+V o arrastra una imagen');
        ['dragenter', 'dragover'].forEach(function (evt) {
            previewNode.addEventListener(evt, function (event) {
                event.preventDefault();
                if (cardNode) cardNode.classList.add('is-drop-ready');
            });
        });
        ['dragleave', 'dragend'].forEach(function (evt) {
            previewNode.addEventListener(evt, function () {
                if (cardNode) cardNode.classList.remove('is-drop-ready');
            });
        });
        previewNode.addEventListener('drop', function (event) {
            event.preventDefault();
            if (cardNode) cardNode.classList.remove('is-drop-ready');
            const files = event.dataTransfer && event.dataTransfer.files ? Array.from(event.dataTransfer.files) : [];
            const archivo = files.find(esArchivoImagen);
            if (!archivo) {
                if (helpNode) {
                    helpNode.textContent = 'Suelta un archivo de imagen valido para ' + figuraTexto + '.';
                    helpNode.classList.remove('is-ok');
                    helpNode.classList.add('is-error');
                }
                return;
            }
            leerArchivoComoDataUrl(archivo, aplicarImagen);
        });
    };

    const limpiarFigura02 = function (urlInput, fileInput, helpNode) {
        if (urlInput) {
            urlInput.value = '';
            urlInput.dispatchEvent(new Event('input', { bubbles: true }));
            urlInput.dispatchEvent(new Event('change', { bubbles: true }));
        }
        if (fileInput) {
            fileInput.value = '';
        }
        if (helpNode) {
            helpNode.textContent = 'Imagen eliminada. Puedes pegar una nueva captura o subir otro archivo.';
            helpNode.classList.remove('is-error');
            helpNode.classList.add('is-ok');
        }
        refreshPreviewFiguras02();
    };

    const renderOsmPreview = function (lat, lng) {
        if (!preview01 || !lat || !lng) return;
        const latNum = parseFloat(lat);
        const lngNum = parseFloat(lng);
        if (!isFinite(latNum) || !isFinite(lngNum)) return;
        const delta = 0.01;
        const left = (lngNum - delta).toFixed(6);
        const right = (lngNum + delta).toFixed(6);
        const top = (latNum + delta).toFixed(6);
        const bottom = (latNum - delta).toFixed(6);
        const src = 'https://www.openstreetmap.org/export/embed.html?bbox='
            + encodeURIComponent(left + ',' + bottom + ',' + right + ',' + top)
            + '&layer=mapnik&marker=' + encodeURIComponent(latNum.toFixed(6) + ',' + lngNum.toFixed(6));
        preview01.innerHTML = '<iframe loading=\"lazy\" referrerpolicy=\"no-referrer-when-downgrade\" src=\"' + src + '\"></iframe>';
        if (osmLive01) {
            osmLive01.hidden = false;
            osmLive01.href = 'https://www.openstreetmap.org/?mlat=' + encodeURIComponent(latNum.toFixed(6)) + '&mlon=' + encodeURIComponent(lngNum.toFixed(6)) + '#map=15/' + encodeURIComponent(latNum.toFixed(6)) + '/' + encodeURIComponent(lngNum.toFixed(6));
        }
        if (geoStatus01) {
            geoStatus01.textContent = 'Coordenadas: verificadas';
        }
        hidratarSeccion02(latNum.toFixed(6), lngNum.toFixed(6));
    };

    if (lat01 && lng01 && lat01.value && lng01.value) {
        renderOsmPreview(lat01.value, lng01.value);
    } else if (preview01) {
        preview01.innerHTML = '<div class="cse-map-placeholder">Coordenadas en pausa. Seguimos trabajando solo con datos cartograficos verificados por barrio.</div>';
    }
    hidratarSeccion02(lat01 && lat01.value ? lat01.value : '', lng01 && lng01.value ? lng01.value : '');
    if (figuraDelim02) {
        ['input', 'change', 'blur'].forEach(function (evt) {
            figuraDelim02.addEventListener(evt, refreshPreviewFiguras02);
        });
    }
    if (figuraSat02) {
        ['input', 'change', 'blur'].forEach(function (evt) {
            figuraSat02.addEventListener(evt, refreshPreviewFiguras02);
        });
    }
    bindPreviewArchivo(
        figuraDelimArchivo02,
        figuraDelimPreview02,
        'Figura 1. Delimitacion del barrio ' + valorBarrioActivo(),
        'Sube aqui la figura delimitada con area y perimetro para enriquecer el informe.'
    );
    bindPreviewArchivo(
        figuraSatArchivo02,
        figuraSatPreview02,
        'Figura 2. Imagen satelital del barrio ' + valorBarrioActivo(),
        'Sube aqui la figura satelital para mostrar la ubicacion del inmueble con mejor presentacion.'
    );
    bindClipboardAndDrop(
        figuraDelim02,
        figuraDelimHelp02,
        figuraDelimPreview02,
        figuraCardDelim02,
        'Figura 1',
        'Sube aqui la figura delimitada con area y perimetro para enriquecer el informe.'
    );
    bindClipboardAndDrop(
        figuraSat02,
        figuraSatHelp02,
        figuraSatPreview02,
        figuraCardSat02,
        'Figura 2',
        'Sube aqui la figura satelital para mostrar la ubicacion del inmueble con mejor presentacion.'
    );
    if (figuraDelimClear02) {
        figuraDelimClear02.addEventListener('click', function () {
            limpiarFigura02(figuraDelim02, figuraDelimArchivo02, figuraDelimHelp02);
        });
    }
    if (figuraSatClear02) {
        figuraSatClear02.addEventListener('click', function () {
            limpiarFigura02(figuraSat02, figuraSatArchivo02, figuraSatHelp02);
        });
    }
    refreshPreviewFiguras02();

    const panel03 = document.querySelector('[data-cse-subpanel="03"]');
    if (panel03) {
        const internetChecks03 = Array.from(panel03.querySelectorAll('input[name="internet_detalle_lista[]"]'));
        const aseoChecks03 = Array.from(panel03.querySelectorAll('input[name="aseo_detalle_lista[]"]'));
        const internetInput03 = panel03.querySelector('input[name="internet_detalle"]');
        const aseoInput03 = panel03.querySelector('input[name="aseo_detalle"]');

        const sincronizarResumenChecks03 = function (checks, input) {
            if (!input) return;
            const seleccionados = checks
                .filter(function (chk) { return chk.checked; })
                .map(function (chk) { return String(chk.value || '').trim(); })
                .filter(Boolean);
            if (seleccionados.length) {
                input.value = seleccionados.join(', ');
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
        };

        internetChecks03.forEach(function (chk) {
            chk.addEventListener('change', function () {
                sincronizarResumenChecks03(internetChecks03, internetInput03);
            });
        });
        aseoChecks03.forEach(function (chk) {
            chk.addEventListener('change', function () {
                sincronizarResumenChecks03(aseoChecks03, aseoInput03);
            });
        });
    }

    const panel04 = document.querySelector('[data-cse-subpanel="04"]');
    const desc04 = panel04 ? panel04.querySelector('textarea[name="descripcion_general_sector"]') : null;
    const usoPred04 = panel04 ? panel04.querySelector('select[name="uso_predominante"]') : null;
    const usoComp104 = panel04 ? panel04.querySelector('select[name="uso_complementario_1"]') : null;
    const usoComp204 = panel04 ? panel04.querySelector('select[name="uso_complementario_2"]') : null;
    const usoComp304 = panel04 ? panel04.querySelector('select[name="uso_complementario_3"]') : null;
    const resumenComp04 = panel04 ? panel04.querySelector('input[name="usos_complementarios"]') : null;
    const actividad04 = panel04 ? panel04.querySelector('select[name="actividad_economica_predominante"]') : null;
    const fuente04 = panel04 ? panel04.querySelector('select[name="fuente_uso_predominante"]') : null;
    const pilotoAuto04 = panel04 ? String((panel04.querySelector('input[name="fuente_uso_predominante"]') || {}).value || '').trim().toUpperCase() === 'BASE AUTOMATICA DEL SISTEMA' : false;

    const resumenComplementarios04 = function () {
        const items = [usoComp104, usoComp204, usoComp304]
            .map(function (input) { return input ? String(input.value || '').trim() : ''; })
            .filter(function (valor) { return valor && valor !== 'Sin seleccionar'; });
        return items.map(function (valor, indice) {
            return (indice + 1) + ') ' + valor;
        }).join('; ');
    };

    const descripcionAutomatica04 = function () {
        const usoPred = usoPred04 ? String(usoPred04.value || '').trim() : '';
        const actividad = actividad04 ? String(actividad04.value || '').trim() : '';
        const comp = [usoComp104, usoComp204, usoComp304]
            .map(function (input) { return input ? String(input.value || '').trim() : ''; })
            .filter(function (valor) { return valor && valor !== 'Sin seleccionar'; });
        const partes = [];
        if (usoPred) {
            partes.push('predomina el uso ' + usoPred.toLowerCase());
        }
        if (comp.length) {
            partes.push('se complementa con ' + comp.join(', ').toLowerCase());
        }
        if (actividad) {
            partes.push('y presenta una actividad economica dominante de ' + actividad.toLowerCase());
        }
        if (!partes.length) return '';
        return 'En el sector ' + partes.join(' ') + '.';
    };

    const autoFillUso04 = function () {
        if (!panel04) return;
        if (pilotoAuto04) return;
        if (resumenComp04 && !resumenComp04.dataset.touched) {
            resumenComp04.value = resumenComplementarios04();
        }
        if (desc04 && !desc04.dataset.touched) {
            desc04.value = descripcionAutomatica04();
        }
        if (fuente04 && !String(fuente04.value || '').trim()) {
            fuente04.value = 'Lectura sectorial del analista';
        }
    };

    [desc04, resumenComp04].forEach(function (input) {
        if (!input) return;
        input.addEventListener('input', function () {
            if (String(input.value || '').trim()) {
                input.dataset.touched = '1';
            } else {
                delete input.dataset.touched;
            }
        });
    });

    [usoPred04, usoComp104, usoComp204, usoComp304, actividad04].forEach(function (input) {
        if (!input) return;
        input.addEventListener('change', autoFillUso04);
    });
    autoFillUso04();

    const panel05 = document.querySelector('[data-cse-subpanel="05"]');
    const normalizarClave05 = function (valor) {
        return String(valor || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toUpperCase()
            .replace(/[^A-Z0-9]+/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    };
    const categoriasPot05 = (csePotUsosMatrix && csePotUsosMatrix.categorias) ? csePotUsosMatrix.categorias : {};
    const aliasesPot05 = (csePotUsosMatrix && csePotUsosMatrix.aliases) ? csePotUsosMatrix.aliases : {};
    const resolverCategoriaPot05 = function (categoria) {
        let clave = normalizarClave05(categoria);
        if (!clave) return null;
        if (aliasesPot05[clave]) {
            clave = normalizarClave05(aliasesPot05[clave]);
        }
        return categoriasPot05[clave] || null;
    };
    const barrioActual05 = function () {
        return valorBarrioActivo() || 'el barrio analizado';
    };
    const setAutoField05 = function (input, value) {
        if (!input) return;
        const current = String(input.value || '').trim();
        const autoPrev = String(input.dataset.autoValue || '').trim();
        if (input.dataset.touched === '1' && current !== autoPrev) {
            return;
        }
        input.value = value;
        input.dataset.autoValue = value;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    };
    if (panel05) {
        const pilotoAuto05 = panel05.querySelector('[data-cse-piloto-auto="1"]') !== null;
        const midasPrincipal05 = panel05.querySelector('[name="midas_categoria_principal"]');
        const midasPrincipalPct05 = panel05.querySelector('[name="midas_categoria_principal_pct"]');
        const midasSec05 = panel05.querySelector('[name="midas_categoria_secundaria"]');
        const midasSecPct05 = panel05.querySelector('[name="midas_categoria_secundaria_pct"]');
        const midasLectura05 = panel05.querySelector('[name="midas_lectura_manual"]');
        const usoPrincipal05 = panel05.querySelector('[name="uso_principal_sector"]');
        const usosCompat05 = panel05.querySelector('[name="usos_compatibles_sector"]');
        const usosRestr05 = panel05.querySelector('[name="usos_restringidos_sector"]');
        const usosProhib05 = panel05.querySelector('[name="usos_prohibidos_sector"]');
        const soporte05 = panel05.querySelector('[name="soporte_normativo_sector"]');

        [midasLectura05, usoPrincipal05, usosCompat05, usosRestr05, usosProhib05, soporte05].forEach(function (input) {
            if (!input) return;
            input.addEventListener('input', function () {
                const current = String(input.value || '').trim();
                const autoPrev = String(input.dataset.autoValue || '').trim();
                if (current && current !== autoPrev) {
                    input.dataset.touched = '1';
                } else if (!current) {
                    delete input.dataset.touched;
                }
            });
        });

        const autoFillNormatividad05 = function () {
            if (pilotoAuto05) {
                return;
            }
            const categoriaPrincipal = midasPrincipal05 ? String(midasPrincipal05.value || '').trim() : '';
            const categoriaSec = midasSec05 ? String(midasSec05.value || '').trim() : '';
            const pctPrincipal = midasPrincipalPct05 ? String(midasPrincipalPct05.value || '').trim() : '';
            const pctSec = midasSecPct05 ? String(midasSecPct05.value || '').trim() : '';
            const matriz = resolverCategoriaPot05(categoriaPrincipal);
            const lectura = [];
            if (categoriaPrincipal) {
                lectura.push('Predomina ' + categoriaPrincipal + (pctPrincipal ? ' ' + pctPrincipal : ''));
            }
            if (categoriaSec) {
                lectura.push('seguido de ' + categoriaSec + (pctSec ? ' ' + pctSec : ''));
            }
            if (lectura.length) {
                setAutoField05(midasLectura05, lectura.join(', ') + '.');
            }
            if (!matriz) return;
            setAutoField05(usoPrincipal05, String(matriz.principal || ''));
            const compatibles = [];
            if (String(matriz.compatible || '').trim()) {
                compatibles.push('Compatibles: ' + String(matriz.compatible).trim());
            }
            if (String(matriz.complementario || '').trim()) {
                compatibles.push('Complementarios: ' + String(matriz.complementario).trim());
            }
            setAutoField05(usosCompat05, compatibles.join(' | '));
            setAutoField05(usosRestr05, String(matriz.restringido || '').trim());
            setAutoField05(usosProhib05, String(matriz.prohibido || '').trim());
            const soporte = [
                'Con base en la infografia MIDAS del barrio ' + barrioActual05() + ', la categoria predominante es ' + categoriaPrincipal + (pctPrincipal ? ' (' + pctPrincipal + ')' : '') + '.',
                categoriaSec ? 'Como lectura complementaria aparece ' + categoriaSec + (pctSec ? ' (' + pctSec + ')' : '') + '.' : '',
                'Se aplica la matriz de usos del POT 2001 para dicha categoria.',
                String(matriz.principal || '').trim() ? 'Uso principal: ' + String(matriz.principal).trim() + '.' : '',
                String(matriz.compatible || '').trim() ? 'Usos compatibles: ' + String(matriz.compatible).trim() + '.' : '',
                String(matriz.complementario || '').trim() ? 'Usos complementarios: ' + String(matriz.complementario).trim() + '.' : '',
                String(matriz.restringido || '').trim() ? 'Usos restringidos: ' + String(matriz.restringido).trim() + '.' : '',
                String(matriz.prohibido || '').trim() ? 'Usos prohibidos: ' + String(matriz.prohibido).trim() + '.' : ''
            ].filter(Boolean).join(' ');
            setAutoField05(soporte05, soporte);
        };

        [midasPrincipal05, midasPrincipalPct05, midasSec05, midasSecPct05].forEach(function (input) {
            if (!input) return;
            input.addEventListener('input', autoFillNormatividad05);
            input.addEventListener('change', autoFillNormatividad05);
        });
        autoFillNormatividad05();
    }

    const panel06 = document.querySelector('[data-cse-subpanel="06"]');
    if (panel06) {
        const mapaViasData06 = panel06.querySelector('#mapa-vias-data-06');
        const mapaViasPreview06 = panel06.querySelector('#mapa-vias-preview-06');
        const mapaViasHelp06 = panel06.querySelector('#mapa-vias-help-06');
        const mapaViasArchivo06 = panel06.querySelector('#mapa-vias-archivo-06');
        const comentario06 = panel06.querySelector('[name="comentario_vias_senalizacion"]');
        const corredorActividad06 = panel06.querySelector('[name="corredor_actividad"]');
        const tipoCorredor06 = panel06.querySelector('[name="tipo_corredor_actividad"]');
        const observacionCorredor06 = panel06.querySelector('[name="observacion_corredor_actividad"]');
        const notaCorredor06 = panel06.querySelector('[name="nota_interna_analista_vial"]');
        const viaCards06 = Array.from(panel06.querySelectorAll('details.cse-box-soft'));

        const refreshMapaVias06 = function () {
            if (!mapaViasPreview06 || !mapaViasData06) return;
            pintarPreviewFigura(
                mapaViasPreview06,
                mapaViasData06.value,
                'Mapa del barrio con vias marcadas',
                'Pega aqui la imagen del mapa con las vias marcadas.'
            );
        };

        const setMapaVias06 = function (dataUrl) {
            if (!mapaViasData06 || !dataUrl) return;
            mapaViasData06.value = dataUrl;
            mapaViasData06.dispatchEvent(new Event('input', { bubbles: true }));
            mapaViasData06.dispatchEvent(new Event('change', { bubbles: true }));
            refreshMapaVias06();
            if (mapaViasHelp06) {
                mapaViasHelp06.textContent = 'Imagen cargada correctamente. Quedara guardada al enviar la seccion.';
                mapaViasHelp06.classList.remove('is-error');
                mapaViasHelp06.classList.add('is-ok');
            }
        };

        if (mapaViasArchivo06) {
            mapaViasArchivo06.addEventListener('change', function () {
                const archivo = mapaViasArchivo06.files && mapaViasArchivo06.files[0] ? mapaViasArchivo06.files[0] : null;
                if (!archivo) return;
                leerArchivoComoDataUrl(archivo, setMapaVias06);
            });
        }

        const bindImageOnlyDrop06 = function () {
            if (!mapaViasPreview06) return;
            const aplicarImagen = function (dataUrl) {
                setMapaVias06(dataUrl);
            };
            const extraerImagenClipboard = function (event) {
                const items = event.clipboardData && event.clipboardData.items ? Array.from(event.clipboardData.items) : [];
                const item = items.find(function (it) { return String(it.type || '').indexOf('image/') === 0; });
                if (!item) return false;
                const archivo = item.getAsFile();
                if (!archivo) return false;
                event.preventDefault();
                leerArchivoComoDataUrl(archivo, aplicarImagen);
                return true;
            };
            mapaViasPreview06.addEventListener('paste', extraerImagenClipboard);
            mapaViasPreview06.addEventListener('dragover', function (event) { event.preventDefault(); });
            mapaViasPreview06.addEventListener('drop', function (event) {
                event.preventDefault();
                const files = event.dataTransfer && event.dataTransfer.files ? Array.from(event.dataTransfer.files) : [];
                const archivo = files.find(esArchivoImagen);
                if (!archivo) {
                    if (mapaViasHelp06) {
                        mapaViasHelp06.textContent = 'Suelta un archivo de imagen valido para el mapa.';
                        mapaViasHelp06.classList.remove('is-ok');
                        mapaViasHelp06.classList.add('is-error');
                    }
                    return;
                }
                leerArchivoComoDataUrl(archivo, aplicarImagen);
            });
        };

        const viaFotoPreviews06 = Array.from(panel06.querySelectorAll('[id^="via-foto-preview-"]'));
        viaFotoPreviews06.forEach(function (previewNode) {
            const sufijo = String(previewNode.id || '').replace('via-foto-preview-', '');
            const dataInput = panel06.querySelector('#via-foto-data-' + sufijo);
            const helpNode = panel06.querySelector('#via-foto-help-' + sufijo);
            const fileInput = panel06.querySelector('#via-foto-archivo-' + sufijo);
            if (!dataInput) return;

            const refresh = function () {
                pintarPreviewFigura(previewNode, dataInput.value, 'Foto de via', 'Pega aqui la foto o sube el archivo.');
            };
            const setFoto = function (dataUrl) {
                if (!dataUrl) return;
                dataInput.value = dataUrl;
                dataInput.dispatchEvent(new Event('input', { bubbles: true }));
                dataInput.dispatchEvent(new Event('change', { bubbles: true }));
                refresh();
                if (helpNode) {
                    helpNode.textContent = 'Imagen cargada correctamente. Quedara guardada al enviar la seccion.';
                    helpNode.classList.remove('is-error');
                    helpNode.classList.add('is-ok');
                }
            };

            if (fileInput) {
                fileInput.addEventListener('change', function () {
                    const archivo = fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
                    if (!archivo) return;
                    leerArchivoComoDataUrl(archivo, setFoto);
                });
            }

            previewNode.addEventListener('paste', function (event) {
                const items = event.clipboardData && event.clipboardData.items ? Array.from(event.clipboardData.items) : [];
                const item = items.find(function (it) { return String(it.type || '').indexOf('image/') === 0; });
                if (!item) return;
                const archivo = item.getAsFile();
                if (!archivo) return;
                event.preventDefault();
                leerArchivoComoDataUrl(archivo, setFoto);
            });
            previewNode.addEventListener('dragover', function (event) { event.preventDefault(); });
            previewNode.addEventListener('drop', function (event) {
                event.preventDefault();
                const files = event.dataTransfer && event.dataTransfer.files ? Array.from(event.dataTransfer.files) : [];
                const archivo = files.find(esArchivoImagen);
                if (!archivo) return;
                leerArchivoComoDataUrl(archivo, setFoto);
            });
            refresh();
        });

        const autoComentario06 = function () {
            if (!comentario06) return;
            const current = String(comentario06.value || '').trim();
            const autoPrev = String(comentario06.dataset.autoValue || '').trim();
            if (comentario06.dataset.touched === '1' && current !== autoPrev) {
                return;
            }
            const viasDiligenciadas = viaCards06.map(function (card) {
                const nombre = card.querySelector('input[name*="[nombre]"]');
                const descripcion = card.querySelector('textarea[name*="[descripcion]"]');
                const estado = card.querySelector('select[name*="[estado_conservacion]"]');
                const titulo = card.querySelector('summary') ? card.querySelector('summary').textContent.trim() : 'Via';
                return {
                    titulo: titulo,
                    nombre: nombre ? String(nombre.value || '').trim() : '',
                    descripcion: descripcion ? String(descripcion.value || '').trim() : '',
                    estado: estado ? String(estado.value || '').trim() : ''
                };
            }).filter(function (via) {
                return via.nombre || via.descripcion;
            });
            const partes = [];
            if (viasDiligenciadas.length) {
                partes.push(viasDiligenciadas.map(function (via) {
                    const nombre = via.nombre || via.titulo;
                    const descripcion = via.descripcion || 'sin descripcion registrada';
                    const estado = via.estado ? ' Estado de conservacion: ' + via.estado.toLowerCase() + '.' : '';
                    return nombre + ': ' + descripcion + '.' + estado;
                }).join(' '));
            }
            if (mapaViasData06 && String(mapaViasData06.value || '').trim()) {
                partes.push('Se cuenta con mapa del barrio y vias marcadas como soporte grafico.');
            }
            const corredorActividad = corredorActividad06 ? String(corredorActividad06.value || '').trim() : '';
            const tipoCorredor = tipoCorredor06 ? String(tipoCorredor06.value || '').trim() : '';
            const observacionCorredor = observacionCorredor06 ? String(observacionCorredor06.value || '').trim() : '';
            const notaCorredor = notaCorredor06 ? String(notaCorredor06.value || '').trim() : '';
            if (corredorActividad === 'Si' || corredorActividad === 'Parcial') {
                let fraseCorredor = corredorActividad === 'Parcial'
                    ? 'Se identifica presencia parcial de corredor de actividad'
                    : 'Se identifica presencia de corredor de actividad';
                if (tipoCorredor && tipoCorredor !== 'Pendiente de validar') {
                    fraseCorredor += ' de vocacion ' + tipoCorredor.toLowerCase();
                }
                fraseCorredor += '.';
                partes.push(fraseCorredor);
            }
            if (observacionCorredor) {
                partes.push('Tramos o vias asociadas al corredor: ' + observacionCorredor + '.');
            }
            if (notaCorredor) {
                partes.push('Observacion complementaria del corredor: ' + notaCorredor + '.');
            }
            const next = partes.join(' ').trim();
            comentario06.value = next;
            comentario06.dataset.autoValue = next;
        };
        if (comentario06) {
            comentario06.addEventListener('input', function () {
                const current = String(comentario06.value || '').trim();
                const autoPrev = String(comentario06.dataset.autoValue || '').trim();
                if (current && current !== autoPrev) {
                    comentario06.dataset.touched = '1';
                } else if (!current) {
                    delete comentario06.dataset.touched;
                }
            });
        }

        viaCards06.forEach(function (card) {
            Array.from(card.querySelectorAll('input, textarea, select')).forEach(function (input) {
                input.addEventListener('input', autoComentario06);
                input.addEventListener('change', autoComentario06);
            });
        });
        [corredorActividad06, tipoCorredor06, observacionCorredor06, notaCorredor06].forEach(function (input) {
            if (!input) return;
            input.addEventListener('input', autoComentario06);
            input.addEventListener('change', autoComentario06);
        });
        bindImageOnlyDrop06();
        refreshMapaVias06();
        autoComentario06();
    }

    const panel07 = document.querySelector('[data-cse-subpanel="07"]');
    if (panel07) {
        const comentario07 = panel07.querySelector('[name="comentario_amoblamiento"]');
        const amoblamientoChecks07 = Array.from(panel07.querySelectorAll('input[name="amoblamiento_seleccionado[]"]'));
        const equipamientosChecks07 = Array.from(panel07.querySelectorAll('input[name="equipamientos_seleccionados[]"]'));
        const categoriasInventario07 = Array.from(panel07.querySelectorAll('[data-amoblamiento-categoria]'));

        const autoComentario07 = function () {
            if (!comentario07) return;
            const current = String(comentario07.value || '').trim();
            const autoPrev = String(comentario07.dataset.autoValue || '').trim();
            if (comentario07.dataset.touched === '1' && current !== autoPrev) {
                return;
            }
            const amoblamientoPorCategoria = categoriasInventario07
                .map(function (box) {
                    const titulo = String(box.getAttribute('data-amoblamiento-categoria') || '').trim();
                    const items = Array.from(box.querySelectorAll('input[name="amoblamiento_seleccionado[]"]:checked'))
                        .map(function (chk) { return String(chk.value || '').trim(); })
                        .filter(Boolean)
                        .slice(0, 5);
                    if (!titulo || !items.length) return '';
                    return titulo.toLowerCase() + ': ' + items.join(', ');
                })
                .filter(Boolean)
                .slice(0, 4);
            const equipamientos = equipamientosChecks07
                .filter(function (chk) { return chk.checked; })
                .map(function (chk) { return String(chk.value || '').trim().toLowerCase(); })
                .filter(Boolean)
                .slice(0, 6);
            const partes = [];
            if (amoblamientoPorCategoria.length) {
                partes.push('El sector presenta amoblamiento urbano organizado en ' + amoblamientoPorCategoria.join('; '));
            }
            if (equipamientos.length) {
                partes.push('Adicionalmente, se identifican equipamientos y dotacion complementaria de tipo ' + equipamientos.join(', '));
            }
            const next = partes.length ? (partes.join(' ') + '.') : '';
            comentario07.value = next;
            comentario07.dataset.autoValue = next;
        };

        if (comentario07) {
            comentario07.addEventListener('input', function () {
                const current = String(comentario07.value || '').trim();
                const autoPrev = String(comentario07.dataset.autoValue || '').trim();
                if (current && current !== autoPrev) {
                    comentario07.dataset.touched = '1';
                } else if (!current) {
                    delete comentario07.dataset.touched;
                }
            });
        }
        amoblamientoChecks07.forEach(function (chk) {
            chk.addEventListener('change', autoComentario07);
        });
        equipamientosChecks07.forEach(function (chk) {
            chk.addEventListener('change', autoComentario07);
        });
        autoComentario07();
    }

    const panel08 = document.querySelector('[data-cse-subpanel="08"]');
    if (panel08) {
        const fuente08 = panel08.querySelector('[name="fuente_estratificacion"]');
        const estrato08 = panel08.querySelector('[name="estrato_predominante"]');
        const homogeneidad08 = panel08.querySelector('[name="homogeneidad_estrato"]');
        const transicion08 = panel08.querySelector('[name="observacion_transicion"]');
        const comentario08 = panel08.querySelector('[name="comentario_estratificacion"]');
        const total08 = panel08.querySelector('#total-estrato-08');
        const porcentajeInputs08 = Array.from(panel08.querySelectorAll('input[name^="porcentaje_estrato_"], input[name="porcentaje_no_residencial"]'));

        const panel06For08 = document.querySelector('[data-cse-subpanel="06"]');
        const corredor08 = panel06For08 ? panel06For08.querySelector('[name="corredor_actividad"]') : null;
        const tipoCorredor08 = panel06For08 ? panel06For08.querySelector('[name="tipo_corredor_actividad"]') : null;

        const parsePct08 = function (value) {
            const txt = String(value || '').trim().replace(',', '.');
            if (!txt) return 0;
            const num = Number(txt);
            return Number.isFinite(num) ? num : 0;
        };

        const fmtPct08 = function (num) {
            return (Math.round(num * 100) / 100).toFixed(2).replace(/\.00$/, '').replace(/(\.\d)0$/, '$1');
        };

        const autoComentario08 = function () {
            if (!comentario08) return;
            const current = String(comentario08.value || '').trim();
            const autoPrev = String(comentario08.dataset.autoValue || '').trim();
            if (comentario08.dataset.touched === '1' && current !== autoPrev) {
                return;
            }

            const total = porcentajeInputs08.reduce(function (acc, input) {
                return acc + parsePct08(input.value);
            }, 0);
            if (total08) {
                total08.value = total ? fmtPct08(total) : '';
            }

            const estrato = estrato08 ? String(estrato08.value || '').trim() : '';
            const transicion = transicion08 ? String(transicion08.value || '').trim() : '';
            const corredor = corredor08 ? String(corredor08.value || '').trim() : '';
            const tipoCorredor = tipoCorredor08 ? String(tipoCorredor08.value || '').trim() : '';

            let next = 'La estratificacion socioeconomica corresponde a una clasificacion definida por la autoridad distrital o municipal competente, por lo que otras fuentes de consulta, incluido el DANE, deben entenderse como referentes de apoyo y no como determinantes finales, especialmente cuando su nivel de actualizacion no coincide con las condiciones actuales del sector. Para efectos del analisis, se toma como referencia la estratificacion predominante del entorno que rodea el inmueble, la cual se estima en estrato ' + (estrato || '[X]') + ', considerando la continuidad urbana, la configuracion del sector y la lectura general de sus caracteristicas residenciales y funcionales. En consecuencia, la caracterizacion no se limita al predio puntual, sino que busca establecer la condicion predominante del sector en el que este se inserta.';

            if (transicion && total < 100) {
                next += '\n\n' + 'La lectura del sector presenta condiciones de mezcla, transicion o heterogeneidad que complementan la identificacion del estrato predominante. ' + transicion;
            }

            if (corredor === 'Si' || corredor === 'Parcial') {
                next += '\n\n' + 'Adicionalmente, se identifican ejes viales o tramos con dinamica ' + ((tipoCorredor && tipoCorredor !== 'Pendiente de validar') ? String(tipoCorredor).toLowerCase() : 'comercial o de servicios') + ' que complementan la lectura urbana del sector. Esta condicion se incorpora como elemento descriptivo del entorno, sin que ello implique por si sola una modificacion de la estratificacion predominante del sector. La informacion complementaria asociada a la malla vial, senalizacion y condiciones particulares del entorno podra consultarse en el modulo correspondiente.';
            }

            comentario08.value = next;
            comentario08.dataset.autoValue = next;
        };

        if (comentario08) {
            comentario08.addEventListener('input', function () {
                const current = String(comentario08.value || '').trim();
                const autoPrev = String(comentario08.dataset.autoValue || '').trim();
                if (current && current !== autoPrev) {
                    comentario08.dataset.touched = '1';
                } else if (!current) {
                    delete comentario08.dataset.touched;
                    autoComentario08();
                }
            });
        }

        [fuente08, estrato08, homogeneidad08, transicion08, corredor08, tipoCorredor08].forEach(function (input) {
            if (!input) return;
            input.addEventListener('input', autoComentario08);
            input.addEventListener('change', autoComentario08);
        });
        porcentajeInputs08.forEach(function (input) {
            input.addEventListener('input', autoComentario08);
            input.addEventListener('change', autoComentario08);
        });
        autoComentario08();
    }

    const panel09 = document.querySelector('[data-cse-subpanel="09"]');
    if (panel09) {
        const fuente09 = panel09.querySelector('[name="fuente_legalidad"]');
        const estado09 = panel09.querySelector('[name="estado_legalidad_sector"]');
        const obs09 = panel09.querySelector('[name="observacion_legalidad"]');
        const comentario09 = panel09.querySelector('[name="comentario_legalidad"]');

        const autoComentario09 = function () {
            if (!comentario09) return;
            const current = String(comentario09.value || '').trim();
            const autoPrev = String(comentario09.dataset.autoValue || '').trim();
            if (comentario09.dataset.touched === '1' && current !== autoPrev) {
                return;
            }

            const estado = estado09 ? String(estado09.value || '').trim() : '';
            const obs = obs09 ? String(obs09.value || '').trim() : '';

            let next = 'En terminos generales, se trata de construccion desarrollada por iniciativa de particulares dentro de un sector urbano consolidado. No obstante, desde una lectura sectorial y de entorno, no resulta tecnica ni metodologicamente procedente afirmar de manera general el estado de legalidad urbanistica de todas las construcciones que integran el sector, ni establecer si cada una de ellas cuenta o no con licencia, reconocimiento o acto administrativo particular. En consecuencia, este componente se aborda desde una perspectiva descriptiva general, limitada a la observacion del tejido urbano consolidado, su patron edificatorio y las condiciones visibles del entorno, sin sustituir la verificacion juridica o urbanistica individual que deba realizarse sobre inmuebles especificos.';

            if (estado && estado !== 'Pendiente de validar') {
                next += '\n\n' + 'Para efectos del presente analisis, la lectura del sector se enmarca como ' + estado.toLowerCase() + ', razon por la cual cualquier conclusion sobre cumplimiento urbanistico o soporte licenciado debe entenderse de manera general y no individualizada.';
            }

            if (obs) {
                next += '\n\n' + obs;
            }

            comentario09.value = next;
            comentario09.dataset.autoValue = next;
        };

        if (comentario09) {
            comentario09.addEventListener('input', function () {
                const current = String(comentario09.value || '').trim();
                const autoPrev = String(comentario09.dataset.autoValue || '').trim();
                if (current && current !== autoPrev) {
                    comentario09.dataset.touched = '1';
                } else if (!current) {
                    delete comentario09.dataset.touched;
                    autoComentario09();
                }
            });
        }

        [fuente09, estado09, obs09].forEach(function (input) {
            if (!input) return;
            input.addEventListener('input', autoComentario09);
            input.addEventListener('change', autoComentario09);
        });
        autoComentario09();
    }

    const panel10 = document.querySelector('[data-cse-subpanel="10"]');
    if (panel10) {
        const obs10 = panel10.querySelector('[name="observacion_topografia"]');
        const comentario10 = panel10.querySelector('[name="comentario_topografia"]');

        const autoComentario10 = function () {
            if (!comentario10) return;
            const current = String(comentario10.value || '').trim();
            const autoPrev = String(comentario10.dataset.autoValue || '').trim();
            if (comentario10.dataset.touched === '1' && current !== autoPrev) {
                return;
            }

            let next = 'El sector presenta una topografia predominantemente plana, con pendientes suaves que facilitan el drenaje superficial y la evacuacion de aguas lluvias. Esta condicion favorece el desarrollo de las actividades urbanas y, en una lectura general del entorno, no evidencia afectaciones topograficas significativas ni indicios que permitan asociar el sector, por esta sola condicion, con una situacion relevante de riesgo por inundacion.';
            const obs = obs10 ? String(obs10.value || '').trim() : '';
            if (obs) {
                next += '\n\n' + obs;
            }
            comentario10.value = next;
            comentario10.dataset.autoValue = next;
        };

        if (comentario10) {
            comentario10.addEventListener('input', function () {
                const current = String(comentario10.value || '').trim();
                const autoPrev = String(comentario10.dataset.autoValue || '').trim();
                if (current && current !== autoPrev) {
                    comentario10.dataset.touched = '1';
                } else if (!current) {
                    delete comentario10.dataset.touched;
                    autoComentario10();
                }
            });
        }

        if (obs10) {
            obs10.addEventListener('input', autoComentario10);
            obs10.addEventListener('change', autoComentario10);
        }
        autoComentario10();
    }

    const panel11 = document.querySelector('[data-cse-subpanel="11"]');
    if (panel11) {
        const servicio11 = panel11.querySelector('[name="servicio_transporte_predominante"]');
        const cobertura11 = panel11.querySelector('[name="cobertura_transporte_sector"]');
        const tiposChecks11 = Array.from(panel11.querySelectorAll('input[name="tipos_transporte_identificados[]"]'));
        const infraChecks11 = Array.from(panel11.querySelectorAll('input[name="infraestructura_transporte_identificada[]"]'));
        const detalleTipos11 = panel11.querySelector('[name="detalle_tipos_transporte"]');
        const rutas11 = panel11.querySelector('[name="rutas_transporte_masivo"]');
        const detalleRutas11 = panel11.querySelector('[name="detalle_rutas_transporte"]');
        const paraderos11 = panel11.querySelector('[name="paraderos_transporte_masivo"]');
        const detalleParaderos11 = panel11.querySelector('[name="detalle_paraderos_transporte"]');
        const infra11 = panel11.querySelector('[name="infraestructura_vial_soporte"]');
        const detalleInfra11 = panel11.querySelector('[name="detalle_infraestructura_vial"]');
        const proyectos11 = panel11.querySelector('[name="proyectos_infraestructura_vial"]');
        const detalleProyectos11 = panel11.querySelector('[name="detalle_proyectos_viales"]');
        const obs11 = panel11.querySelector('[name="observacion_transporte"]');
        const comentario11 = panel11.querySelector('[name="comentario_transporte"]');

        const autoComentario11 = function () {
            if (!comentario11) return;
            const current = String(comentario11.value || '').trim();
            const autoPrev = String(comentario11.dataset.autoValue || '').trim();
            if (comentario11.dataset.touched === '1' && current !== autoPrev) {
                return;
            }

            const servicio = servicio11 ? String(servicio11.value || '').trim() : 'transporte publico';
            const cobertura = cobertura11 ? String(cobertura11.value || '').trim() : 'cobertura funcional del sector';
            const tipos = tiposChecks11.filter(function (chk) { return chk.checked; }).map(function (chk) { return String(chk.value || '').trim(); }).filter(Boolean);
            const infraestructuras = infraChecks11.filter(function (chk) { return chk.checked; }).map(function (chk) { return String(chk.value || '').trim(); }).filter(Boolean);
            const detalleTipos = detalleTipos11 ? String(detalleTipos11.value || '').trim() : '';
            const rutas = rutas11 ? String(rutas11.value || '').trim() : '';
            const detalleRutas = detalleRutas11 ? String(detalleRutas11.value || '').trim() : '';
            const paraderos = paraderos11 ? String(paraderos11.value || '').trim() : '';
            const detalleParaderos = detalleParaderos11 ? String(detalleParaderos11.value || '').trim() : '';
            const infra = infra11 ? String(infra11.value || '').trim() : '';
            const detalleInfra = detalleInfra11 ? String(detalleInfra11.value || '').trim() : '';
            const proyectos = proyectos11 ? String(proyectos11.value || '').trim() : '';
            const detalleProyectos = detalleProyectos11 ? String(detalleProyectos11.value || '').trim() : '';
            const obs = obs11 ? String(obs11.value || '').trim() : '';

            let next = 'El sector cuenta con servicio de transporte que favorece su conectividad urbana, apoyado en la presencia de ' + (servicio ? servicio.toLowerCase() : 'transporte publico') + ' y puntos de parada identificables en el entorno. De acuerdo con la cartografia tematica consultada y la lectura general del sector, la prestacion del servicio presenta ' + (cobertura ? cobertura.toLowerCase() : 'cobertura funcional para la movilidad de residentes y usuarios') + ', con articulacion a corredores viales relevantes del distrito.';
            if (tipos.length) {
                next += '\n\n' + 'Dentro del sector se identifican los siguientes tipos de transporte y movilidad: ' + tipos.join(', ') + '.';
            }
            if (detalleTipos) {
                next += '\n\n' + detalleTipos;
            }

            if (rutas === 'Si' || rutas === 'Parcial') {
                next += '\n\n' + 'Adicionalmente, se identifica cobertura del sistema de transporte masivo mediante rutas' + (detalleRutas ? ' como ' + detalleRutas : '') + ', lo cual fortalece la accesibilidad del sector y su conexion con otros puntos de la ciudad.';
            }
            if (paraderos === 'Si' || paraderos === 'Parcial') {
                next += '\n\n' + 'Se reconocen paraderos o puntos de ascenso y descenso' + (detalleParaderos ? ' asociados a ' + detalleParaderos : '') + ', como soporte de la movilidad cotidiana del sector.';
            }
            if (infra === 'Si' || infra === 'Parcial') {
                next += '\n\n' + 'Esta condicion se complementa con la infraestructura vial existente' + (detalleInfra ? ', particularmente ' + detalleInfra : '') + ', que respalda la accesibilidad y articulacion del sector con la red urbana.';
            }
            if (infraestructuras.length) {
                next += '\n\n' + 'Entre la infraestructura y los apoyos identificados para la movilidad del sector se encuentran: ' + infraestructuras.join(', ') + '.';
            }
            if (proyectos === 'Si' || proyectos === 'Parcial') {
                next += '\n\n' + 'Asimismo, se identifican proyectos de infraestructura vial' + (detalleProyectos ? ' relacionados con ' + detalleProyectos : '') + ', los cuales pueden incidir en la movilidad y conectividad futura del sector.';
            }
            if (obs) {
                next += '\n\n' + obs;
            }

            comentario11.value = next;
            comentario11.dataset.autoValue = next;
        };

        if (comentario11) {
            comentario11.addEventListener('input', function () {
                const current = String(comentario11.value || '').trim();
                const autoPrev = String(comentario11.dataset.autoValue || '').trim();
                if (current && current !== autoPrev) {
                    comentario11.dataset.touched = '1';
                } else if (!current) {
                    delete comentario11.dataset.touched;
                    autoComentario11();
                }
            });
        }

        [servicio11, cobertura11, detalleTipos11, rutas11, detalleRutas11, paraderos11, detalleParaderos11, infra11, detalleInfra11, proyectos11, detalleProyectos11, obs11].forEach(function (input) {
            if (!input) return;
            input.addEventListener('input', autoComentario11);
            input.addEventListener('change', autoComentario11);
        });
        tiposChecks11.forEach(function (chk) { chk.addEventListener('change', autoComentario11); });
        infraChecks11.forEach(function (chk) { chk.addEventListener('change', autoComentario11); });
        autoComentario11();
    }

    const panel12 = document.querySelector('[data-cse-subpanel="12"]');
    if (panel12) {
        const categorias12 = Array.from(panel12.querySelectorAll('input[name="categorias_edificaciones[]"]'));
        const nombres12 = Array.from(panel12.querySelectorAll('input[name^="edificaciones_registro["][name$="[nombre]"]'));
        const categoriasFila12 = Array.from(panel12.querySelectorAll('select[name^="edificaciones_registro["][name$="[categoria]"]'));
        const referencias12 = Array.from(panel12.querySelectorAll('input[name^="edificaciones_registro["][name$="[referencia]"]'));
        const influencias12 = Array.from(panel12.querySelectorAll('select[name^="edificaciones_registro["][name$="[influencia]"]'));
        const cercanias12 = Array.from(panel12.querySelectorAll('input[name^="edificaciones_registro["][name$="[cercania]"]'));
        const impactos12 = Array.from(panel12.querySelectorAll('input[name^="edificaciones_registro["][name$="[impacto]"]'));
        const ancla12 = panel12.querySelector('[name="edificaciones_ancla"]');
        const obs12 = panel12.querySelector('[name="observacion_edificaciones"]');
        const comentario12 = panel12.querySelector('[name="comentario_edificaciones"]');

        const autoComentario12 = function () {
            if (!comentario12) return;
            const current = String(comentario12.value || '').trim();
            const autoPrev = String(comentario12.dataset.autoValue || '').trim();
            if (comentario12.dataset.touched === '1' && current !== autoPrev) {
                return;
            }

            const categorias = categorias12.filter(function (chk) { return chk.checked; }).map(function (chk) { return String(chk.value || '').trim(); }).filter(Boolean);
            const filas = [];
            for (var i = 0; i < nombres12.length; i += 1) {
                var nombre = String(nombres12[i] ? nombres12[i].value || '' : '').trim();
                var categoria = String(categoriasFila12[i] ? categoriasFila12[i].value || '' : '').trim();
                var referencia = String(referencias12[i] ? referencias12[i].value || '' : '').trim();
                var influencia = String(influencias12[i] ? influencias12[i].value || '' : '').trim();
                var cercania = String(cercanias12[i] ? cercanias12[i].value || '' : '').trim();
                var impacto = String(impactos12[i] ? impactos12[i].value || '' : '').trim();
                if (!nombre && !categoria && !referencia && !influencia && !cercania && !impacto) continue;
                filas.push({
                    nombre: nombre,
                    categoria: categoria,
                    referencia: referencia,
                    influencia: influencia,
                    cercania: cercania,
                    impacto: impacto
                });
            }

            let next = 'En el sector se identifican edificaciones y equipamientos relevantes que aportan a la lectura urbana del entorno, entre ellos inmuebles de uso institucional, comercial, educativo, de salud, recreativo o de servicios, cuya presencia fortalece la funcionalidad barrial y la referencia espacial del sector.';
            if (categorias.length) {
                next += '\n\n' + 'Las categorias con presencia destacada en el sector corresponden a: ' + categorias.join(', ') + '.';
            }
            if (filas.length) {
                var partes = filas.slice(0, 6).map(function (fila) {
                    var detalle = fila.nombre || 'Edificacion sin nombre definido';
                    if (fila.categoria) detalle += ' (' + fila.categoria + ')';
                    if (fila.referencia) detalle += ', ubicada en ' + fila.referencia;
                    if (fila.influencia) detalle += ', con influencia ' + fila.influencia.toLowerCase();
                    if (fila.cercania) detalle += ', cercania ' + fila.cercania;
                    if (fila.impacto) detalle += ', y lectura de ' + fila.impacto;
                    return detalle;
                });
                next += '\n\n' + 'Entre las edificaciones o hitos del sector se destacan: ' + partes.join('; ') + '.';
            }
            const ancla = ancla12 ? String(ancla12.value || '').trim() : '';
            if (ancla) {
                next += '\n\n' + 'Como hitos principales o edificaciones ancla del sector se reconocen: ' + ancla + '.';
            }
            const obs = obs12 ? String(obs12.value || '').trim() : '';
            if (obs) {
                next += '\n\n' + obs;
            }
            comentario12.value = next;
            comentario12.dataset.autoValue = next;
        };

        if (comentario12) {
            comentario12.addEventListener('input', function () {
                const current = String(comentario12.value || '').trim();
                const autoPrev = String(comentario12.dataset.autoValue || '').trim();
                if (current && current !== autoPrev) {
                    comentario12.dataset.touched = '1';
                } else if (!current) {
                    delete comentario12.dataset.touched;
                    autoComentario12();
                }
            });
        }
        categorias12.forEach(function (chk) { chk.addEventListener('change', autoComentario12); });
        [ancla12, obs12].forEach(function (input) {
            if (!input) return;
            input.addEventListener('input', autoComentario12);
            input.addEventListener('change', autoComentario12);
        });
        [nombres12, categoriasFila12, referencias12, influencias12, cercanias12, impactos12].forEach(function (lista) {
            lista.forEach(function (input) {
                input.addEventListener('input', autoComentario12);
                input.addEventListener('change', autoComentario12);
            });
        });
        autoComentario12();
    }

    const panel13 = document.querySelector('[data-cse-subpanel="13"]');
    if (panel13) {
        const positivas13 = Array.from(panel13.querySelectorAll('input[name="externalidades_positivas[]"]'));
        const negativas13 = Array.from(panel13.querySelectorAll('input[name="externalidades_negativas[]"]'));
        const tipos13 = Array.from(panel13.querySelectorAll('select[name^="externalidades_registro["][name$="[tipo]"]'));
        const factores13 = Array.from(panel13.querySelectorAll('select[name^="externalidades_registro["][name$="[factor]"]'));
        const referencias13 = Array.from(panel13.querySelectorAll('select[name^="externalidades_registro["][name$="[referencia]"]'));
        const intensidades13 = Array.from(panel13.querySelectorAll('select[name^="externalidades_registro["][name$="[intensidad]"]'));
        const alcances13 = Array.from(panel13.querySelectorAll('select[name^="externalidades_registro["][name$="[alcance]"]'));
        const efectos13 = Array.from(panel13.querySelectorAll('select[name^="externalidades_registro["][name$="[efecto]"]'));
        const obs13 = panel13.querySelector('[name="observacion_externalidades"]');
        const comentario13 = panel13.querySelector('[name="comentario_externalidades"]');

        const autoComentario13 = function () {
            if (!comentario13) return;
            const current = String(comentario13.value || '').trim();
            const autoPrev = String(comentario13.dataset.autoValue || '').trim();
            if (comentario13.dataset.touched === '1' && current !== autoPrev) {
                return;
            }

            const positivas = positivas13.filter(function (chk) { return chk.checked; }).map(function (chk) { return String(chk.value || '').trim(); }).filter(Boolean);
            const negativas = negativas13.filter(function (chk) { return chk.checked; }).map(function (chk) { return String(chk.value || '').trim(); }).filter(Boolean);
            const filas = [];
            for (var i = 0; i < factores13.length; i += 1) {
                var tipo = String(tipos13[i] ? tipos13[i].value || '' : '').trim();
                var factor = String(factores13[i] ? factores13[i].value || '' : '').trim();
                var referencia = String(referencias13[i] ? referencias13[i].value || '' : '').trim();
                var intensidad = String(intensidades13[i] ? intensidades13[i].value || '' : '').trim();
                var alcance = String(alcances13[i] ? alcances13[i].value || '' : '').trim();
                var efecto = String(efectos13[i] ? efectos13[i].value || '' : '').trim();
                if (!tipo && !factor && !referencia && !intensidad && !alcance && !efecto) continue;
                filas.push({
                    tipo: tipo,
                    factor: factor,
                    referencia: referencia,
                    intensidad: intensidad,
                    alcance: alcance,
                    efecto: efecto
                });
            }

            let next = 'La lectura sectorial permite identificar condiciones del entorno que pueden influir positiva o negativamente en la percepcion urbana, funcionalidad, habitabilidad y comportamiento del sector. Estas externalidades deben entenderse como factores del entorno y no como atributos intrinsecos de todos los inmuebles, por lo que su incidencia final debe validarse en cada caso particular.';
            if (positivas.length) {
                next += '\n\n' + 'Entre las externalidades positivas observadas se destacan: ' + positivas.join(', ') + '.';
            }
            if (negativas.length) {
                next += '\n\n' + 'Entre las externalidades negativas observadas se reconocen: ' + negativas.join(', ') + '.';
            }
            if (filas.length) {
                var partes = filas.slice(0, 6).map(function (fila) {
                    var detalle = fila.factor || 'Factor sin definir';
                    if (fila.tipo) detalle = fila.tipo + ': ' + detalle;
                    if (fila.referencia) detalle += ', ubicado en ' + fila.referencia;
                    if (fila.intensidad) detalle += ', intensidad ' + fila.intensidad.toLowerCase();
                    if (fila.alcance) detalle += ', alcance ' + fila.alcance.toLowerCase();
                    if (fila.efecto) detalle += ', con efecto de ' + fila.efecto;
                    return detalle;
                });
                next += '\n\n' + 'De manera puntual, se registran las siguientes externalidades en el sector: ' + partes.join('; ') + '.';
            }
            const obs = obs13 ? String(obs13.value || '').trim() : '';
            if (obs) {
                next += '\n\n' + obs;
            }
            comentario13.value = next;
            comentario13.dataset.autoValue = next;
        };

        if (comentario13) {
            comentario13.addEventListener('input', function () {
                const current = String(comentario13.value || '').trim();
                const autoPrev = String(comentario13.dataset.autoValue || '').trim();
                if (current && current !== autoPrev) {
                    comentario13.dataset.touched = '1';
                } else if (!current) {
                    delete comentario13.dataset.touched;
                    autoComentario13();
                }
            });
        }
        positivas13.forEach(function (chk) { chk.addEventListener('change', autoComentario13); });
        negativas13.forEach(function (chk) { chk.addEventListener('change', autoComentario13); });
        if (obs13) {
            obs13.addEventListener('input', autoComentario13);
            obs13.addEventListener('change', autoComentario13);
        }
        [tipos13, factores13, referencias13, intensidades13, alcances13, efectos13].forEach(function (lista) {
            lista.forEach(function (input) {
                input.addEventListener('input', autoComentario13);
                input.addEventListener('change', autoComentario13);
            });
        });
        autoComentario13();
    }

    const panel14 = document.querySelector('[data-cse-subpanel="14"]');
    if (panel14) {
        const tipos14 = Array.from(panel14.querySelectorAll('select[name^="soportes_fotograficos["][name$="[tipo]"]'));
        const temas14 = Array.from(panel14.querySelectorAll('select[name^="soportes_fotograficos["][name$="[tema]"]'));
        const elementos14 = Array.from(panel14.querySelectorAll('select[name^="soportes_fotograficos["][name$="[elemento]"]'));
        const sentidos14 = Array.from(panel14.querySelectorAll('select[name^="soportes_fotograficos["][name$="[sentido]"]'));
        const prioridades14 = Array.from(panel14.querySelectorAll('select[name^="soportes_fotograficos["][name$="[prioridad]"]'));
        const observacionesFila14 = Array.from(panel14.querySelectorAll('select[name^="soportes_fotograficos["][name$="[observacion]"]'));
        const obs14 = panel14.querySelector('[name="observacion_soporte_grafico"]');
        const comentario14 = panel14.querySelector('[name="comentario_soporte_grafico"]');

        const autoComentario14 = function () {
            if (!comentario14) return;
            const current = String(comentario14.value || '').trim();
            const autoPrev = String(comentario14.dataset.autoValue || '').trim();
            if (comentario14.dataset.touched === '1' && current !== autoPrev) {
                return;
            }
            const filas = [];
            for (var i = 0; i < tipos14.length; i += 1) {
                var tipo = String(tipos14[i] ? tipos14[i].value || '' : '').trim();
                var tema = String(temas14[i] ? temas14[i].value || '' : '').trim();
                var elemento = String(elementos14[i] ? elementos14[i].value || '' : '').trim();
                var sentido = String(sentidos14[i] ? sentidos14[i].value || '' : '').trim();
                var prioridad = String(prioridades14[i] ? prioridades14[i].value || '' : '').trim();
                var observacion = String(observacionesFila14[i] ? observacionesFila14[i].value || '' : '').trim();
                if (!tipo && !tema && !elemento && !sentido && !prioridad && !observacion) continue;
                filas.push({ tipo: tipo, tema: tema, elemento: elemento, sentido: sentido, prioridad: prioridad, observacion: observacion });
            }
            let next = 'El soporte grafico del sector debe organizarse como evidencia clasificada de la inspeccion, de manera que cada registro fotografico pueda asociarse con un tema concreto de la lectura barrial: acceso, vias, entorno, edificaciones importantes, transporte, externalidades, espacio publico, condicion ambiental o riesgo.';
            if (filas.length) {
                var partes = filas.slice(0, 8).map(function (fila) {
                    var detalle = fila.tipo || 'Registro fotografico';
                    if (fila.tema) detalle += ' asociado a ' + fila.tema;
                    if (fila.elemento) detalle += ' sobre ' + fila.elemento;
                    if (fila.sentido) detalle += ', toma ' + fila.sentido.toLowerCase();
                    if (fila.prioridad) detalle += ', prioridad ' + fila.prioridad.toLowerCase();
                    return detalle;
                });
                next += '\n\n' + 'Para la visita se recomienda levantar, como minimo, los siguientes registros: ' + partes.join('; ') + '.';
            }
            const obs = obs14 ? String(obs14.value || '').trim() : '';
            if (obs) next += '\n\n' + obs;
            comentario14.value = next;
            comentario14.dataset.autoValue = next;
        };
        if (comentario14) {
            comentario14.addEventListener('input', function () {
                const current = String(comentario14.value || '').trim();
                const autoPrev = String(comentario14.dataset.autoValue || '').trim();
                if (current && current !== autoPrev) comentario14.dataset.touched = '1';
                else if (!current) { delete comentario14.dataset.touched; autoComentario14(); }
            });
        }
        [tipos14, temas14, elementos14, sentidos14, prioridades14, observacionesFila14].forEach(function (lista) {
            lista.forEach(function (input) {
                input.addEventListener('input', autoComentario14);
                input.addEventListener('change', autoComentario14);
            });
        });
        if (obs14) {
            obs14.addEventListener('input', autoComentario14);
            obs14.addEventListener('change', autoComentario14);
        }
        autoComentario14();
    }

    const panel15 = document.querySelector('[data-cse-subpanel="15"]');
    if (panel15) {
        const aptitud15 = panel15.querySelector('[name="aptitud_sector_avaluo"]');
        const dinamica15 = panel15.querySelector('[name="dinamica_sectorial"]');
        const tendencia15 = panel15.querySelector('[name="tendencia_sector"]');
        const fortalezas15 = panel15.querySelector('[name="fortalezas_sector"]');
        const condicionantes15 = panel15.querySelector('[name="condicionantes_sector"]');
        const recomendacion15 = panel15.querySelector('[name="recomendacion_analista"]');
        const comentario15 = panel15.querySelector('[name="comentario_conclusion_sectorial"]');

        const autoComentario15 = function () {
            if (!comentario15) return;
            const current = String(comentario15.value || '').trim();
            const autoPrev = String(comentario15.dataset.autoValue || '').trim();
            if (comentario15.dataset.touched === '1' && current !== autoPrev) {
                return;
            }
            const aptitud = aptitud15 ? String(aptitud15.value || '').trim() : '';
            const dinamica = dinamica15 ? String(dinamica15.value || '').trim() : '';
            const tendencia = tendencia15 ? String(tendencia15.value || '').trim() : '';
            const fortalezas = fortalezas15 ? String(fortalezas15.value || '').trim() : '';
            const condicionantes = condicionantes15 ? String(condicionantes15.value || '').trim() : '';
            const recomendacion = recomendacion15 ? String(recomendacion15.value || '').trim() : '';
            let next = 'Con base en la lectura integrada del sector, se concluye que la ficha barrial ofrece un soporte estructurado para la caracterizacion del entorno, aunque su aplicacion en avaluos siempre exige validacion puntual sobre el inmueble objeto, sus frentes inmediatos y cualquier condicion particular que pueda diferir de la lectura general del barrio.';
            if (aptitud) next += '\n\n' + 'En terminos de uso para avaluos, el sector se considera ' + aptitud.toLowerCase() + '.';
            if (dinamica || tendencia) next += '\n\n' + 'La dinamica predominante del sector corresponde a ' + (dinamica ? dinamica.toLowerCase() : 'una condicion en evaluacion') + (tendencia ? ', con una tendencia ' + tendencia.toLowerCase() : '') + '.';
            if (fortalezas) next += '\n\n' + 'Entre las fortalezas sectoriales mas relevantes se destacan: ' + fortalezas + '.';
            if (condicionantes) next += '\n\n' + 'Como condicionantes o alertas para la lectura del entorno se identifican: ' + condicionantes + '.';
            if (recomendacion) next += '\n\n' + 'Para la inspeccion y el expediente se recomienda: ' + recomendacion + '.';
            comentario15.value = next;
            comentario15.dataset.autoValue = next;
        };
        if (comentario15) {
            comentario15.addEventListener('input', function () {
                const current = String(comentario15.value || '').trim();
                const autoPrev = String(comentario15.dataset.autoValue || '').trim();
                if (current && current !== autoPrev) comentario15.dataset.touched = '1';
                else if (!current) { delete comentario15.dataset.touched; autoComentario15(); }
            });
        }
        [aptitud15, dinamica15, tendencia15, fortalezas15, condicionantes15, recomendacion15].forEach(function (input) {
            if (!input) return;
            input.addEventListener('input', autoComentario15);
            input.addEventListener('change', autoComentario15);
        });
        autoComentario15();
    }

    const formatearFechaGuardado = function (valor) {
        const raw = String(valor || '').trim();
        if (!raw) return 'Pendiente';
        const iso = raw.replace(' ', 'T');
        const dt = new Date(iso);
        if (Number.isNaN(dt.getTime())) {
            return raw;
        }
        return dt.toLocaleString('es-CO');
    };

    const formulariosAutosave = Array.from(document.querySelectorAll('.cse-section-pane form[action*="valuatoria-caracterizacion-sector-entorno-guardar-seccion"]'));
    formulariosAutosave.forEach(function (form) {
        const estadoNode = form.querySelector('[data-cse-save-state]');
        const tiempoNode = form.querySelector('[data-cse-save-time]');
        const updatedAtNode = form.closest('.cse-section-pane') ? form.closest('.cse-section-pane').querySelector('[data-cse-updated-at]') : null;
        let timer = null;
        let saving = false;
        let queued = false;
        let dirty = false;

        const setEstado = function (modo, texto) {
            if (!estadoNode) return;
            estadoNode.textContent = texto;
            estadoNode.classList.remove('is-idle', 'is-pending', 'is-saving', 'is-saved', 'is-error');
            estadoNode.classList.add('is-' + modo);
        };

        const refrescarFechas = function (valor) {
            const texto = formatearFechaGuardado(valor);
            if (tiempoNode) {
                tiempoNode.textContent = texto;
            }
            if (updatedAtNode) {
                updatedAtNode.textContent = texto;
            }
        };

        const ejecutarGuardado = function () {
            if (saving) {
                queued = true;
                return;
            }
            clearTimeout(timer);
            timer = null;
            saving = true;
            dirty = false;
            queued = false;
            setEstado('saving', 'Guardando...');

            const formData = new FormData(form);
            fetch(form.action, {
                method: 'POST',
                body: formData,
                silent: true,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-Silent-Fetch': '1'
                },
                credentials: 'same-origin'
            })
                .then(function (response) {
                    return response.json().catch(function () {
                        throw new Error('La respuesta del servidor no fue valida.');
                    });
                })
                .then(function (data) {
                    if (!data || data.ok !== true) {
                        throw new Error(data && data.mensaje ? data.mensaje : 'No fue posible guardar la seccion.');
                    }
                    refrescarFechas(data.savedAt || '');
                    setEstado('saved', 'Quedo guardado');
                })
                .catch(function (error) {
                    dirty = true;
                    setEstado('error', error && error.message ? error.message : 'No se pudo guardar');
                })
                .finally(function () {
                    saving = false;
                    if (queued || dirty) {
                        queued = false;
                        ejecutarGuardado();
                    }
                });
        };

        const programarGuardado = function (delay) {
            dirty = true;
            clearTimeout(timer);
            setEstado('pending', 'Cambios sin guardar...');
            timer = setTimeout(ejecutarGuardado, delay);
        };

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            programarGuardado(50);
        });

        Array.from(form.elements || []).forEach(function (element) {
            if (!element || element.disabled) return;
            const tag = String(element.tagName || '').toLowerCase();
            const type = String(element.type || '').toLowerCase();
            if (tag === 'button' || type === 'submit' || type === 'reset') {
                return;
            }
            if (type === 'file') {
                element.addEventListener('change', function () { programarGuardado(150); });
                return;
            }
            if (tag === 'select' || type === 'checkbox' || type === 'radio') {
                element.addEventListener('change', function () { programarGuardado(350); });
                return;
            }
            element.addEventListener('input', function () { programarGuardado(1200); });
            element.addEventListener('change', function () { programarGuardado(700); });
        });

        refrescarFechas(tiempoNode ? tiempoNode.textContent : '');
        setEstado('idle', 'Autoguardado activo');
    });
});
</script>

