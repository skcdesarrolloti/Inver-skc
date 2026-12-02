<?php
$tituloVista = trim((string)($titulo ?? 'Caracteristicas de la Agrupacion o Conjunto P.H.'));
$rutaAnalizar = trim((string)($caphRutaAnalizar ?? ruta_url('valuatoria-caracteristicas-agrupacion-ph-analizar')));
$rutaAnalizarTexto = trim((string)($caphRutaAnalizarTexto ?? ruta_url('valuatoria-caracteristicas-agrupacion-ph-analizar-texto')));
$rutaGuardarBorrador = trim((string)($caphRutaGuardarBorrador ?? ruta_url('valuatoria-caracteristicas-agrupacion-ph-guardar-borrador')));
$rutaBuscar = trim((string)($caphRutaBuscar ?? ruta_url('valuatoria-caracteristicas-agrupacion-ph-buscar')));
$rutaEliminar = trim((string)($caphRutaEliminar ?? ruta_url('valuatoria-caracteristicas-agrupacion-ph-eliminar')));
$registroActivo = is_array($caphRegistroActivo ?? null) ? $caphRegistroActivo : [];
$registrosRepositorio = is_array($caphRegistrosRepositorio ?? null) ? $caphRegistrosRepositorio : [];
$busquedaActual = trim((string)($caphBusquedaActual ?? ''));
$payloadInicial = is_array($registroActivo['payload'] ?? null) ? $registroActivo['payload'] : [];
$draftKeyInicial = trim((string)($registroActivo['draft_key'] ?? ''));
$ultimoGuardado = trim((string)($registroActivo['updated_at'] ?? 'Pendiente'));
$tipologiaActivaInicial = trim((string)($payloadInicial['tipologia'] ?? '')) ?: 'bodegas';
$nombreCopropiedadActiva = trim((string)($payloadInicial['campos']['nombre_copropiedad'] ?? ''));
$mainSolicitada = trim((string)($_GET['main'] ?? ''));
$tabSolicitada = trim((string)($_GET['tab'] ?? ''));
$mainTabInicial = $draftKeyInicial !== '' ? 'ficha' : ($mainSolicitada !== '' ? $mainSolicitada : 'banco');
$subTabInicial = $tabSolicitada !== '' ? $tabSolicitada : 'general';
$camposIniciales = is_array($payloadInicial['campos'] ?? null) ? $payloadInicial['campos'] : [];
$payloadInicialJson = json_encode($payloadInicial, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
if (!is_string($payloadInicialJson) || $payloadInicialJson === '') {
    $payloadInicialJson = '{}';
}

$tipologias = [
    'residencial' => [
        'label' => 'Residencial',
        'badge' => 'PH habitacional',
        'intro' => 'Pensado para edificios, torres, conjuntos y agrupaciones de vivienda sometidos a propiedad horizontal.',
        'variables' => [
            ['item' => '1', 'variable' => 'Numero de edificios o torres', 'descripcion' => 'Corresponde al numero total de bloques, torres o edificios que conforman la copropiedad.', 'campo' => 'numero_edificios'],
            ['item' => '2', 'variable' => 'Numero de unidades privadas', 'descripcion' => 'Corresponde al total de apartamentos, casas o unidades privadas habitacionales que conforman la agrupacion.', 'campo' => 'numero_unidades'],
            ['item' => '3', 'variable' => 'Numero de parqueaderos privados', 'descripcion' => 'Corresponde al numero total de cupos privados o asignados que hacen parte del conjunto.', 'campo' => 'numero_parqueaderos'],
            ['item' => '4', 'variable' => 'Total de unidades construidas', 'descripcion' => 'Integra unidades privadas y complementarias relevantes para entender la escala del edificio o conjunto.', 'campo' => 'total_unidades_construidas'],
            ['item' => '5', 'variable' => 'Ubicacion del bien objeto dentro de la agrupacion', 'descripcion' => 'Permite precisar si la unidad se ubica hacia fachada exterior, interior, piso intermedio, penthouse, esquina, etc.', 'campo' => 'ubicacion_unidad'],
            ['item' => '6', 'variable' => 'Dotacion comunal', 'descripcion' => 'Inventario de porteria, ascensores, salon social, piscina, zonas verdes, gimnasio, planta electrica, equipos y otras amenidades comunes.', 'campo' => 'dotacion_comunal'],
            ['item' => '7', 'variable' => 'Circulaciones y accesibilidad', 'descripcion' => 'Describe lobby, pasillos, escaleras, ascensores y condiciones de acceso peatonal y vehicular.', 'campo' => 'circulaciones'],
            ['item' => '8', 'variable' => 'Estado general de las zonas comunes', 'descripcion' => 'Resume conservacion, mantenimiento, calidad constructiva y presentacion de fachadas y areas comunes.', 'campo' => 'estado_zonas_comunes'],
        ],
    ],
    'oficinas' => [
        'label' => 'Oficinas y consultorios',
        'badge' => 'PH corporativa',
        'intro' => 'Aplicable a edificios empresariales, consultorios, centros medicos y usos administrativos sometidos a P.H.',
        'variables' => [
            ['item' => '1', 'variable' => 'Numero de torres o bloques', 'descripcion' => 'Cantidad total de torres o bloques que componen el edificio o complejo corporativo.', 'campo' => 'numero_edificios'],
            ['item' => '2', 'variable' => 'Numero de unidades privadas', 'descripcion' => 'Total de oficinas, consultorios o suites privadas que conforman la copropiedad.', 'campo' => 'numero_unidades'],
            ['item' => '3', 'variable' => 'Parqueaderos privados y de visitantes', 'descripcion' => 'Cupros privados y de visitantes con incidencia funcional en la unidad objeto.', 'campo' => 'numero_parqueaderos'],
            ['item' => '4', 'variable' => 'Lobby y control de acceso', 'descripcion' => 'Describe recepcion, control de ingreso, torniquetes, vigilancia y protocolo de acceso.', 'campo' => 'seguridad_control'],
            ['item' => '5', 'variable' => 'Ubicacion de la unidad dentro del edificio', 'descripcion' => 'Precisa piso, ala, vista, cercania a ascensores y relacion con el flujo corporativo del inmueble.', 'campo' => 'ubicacion_unidad'],
            ['item' => '6', 'variable' => 'Dotacion comunal y tecnica', 'descripcion' => 'Incluye salas de espera, ascensores, baterias sanitarias, cuarto de maquinas, planta y equipos de apoyo.', 'campo' => 'dotacion_comunal'],
            ['item' => '7', 'variable' => 'Flexibilidad y eficiencia de planta', 'descripcion' => 'Resume si el edificio permite buen aprovechamiento, subdivisiones y operacion del uso corporativo.', 'campo' => 'eficiencia_planta'],
            ['item' => '8', 'variable' => 'Estado general y presentacion institucional', 'descripcion' => 'Sintetiza mantenimiento, acabados comunes e imagen corporativa del edificio.', 'campo' => 'estado_zonas_comunes'],
        ],
    ],
    'comercio' => [
        'label' => 'Locales y comercio',
        'badge' => 'PH comercial',
        'intro' => 'Aplicable a centros comerciales, plazas comerciales, galerias, strip centers o complejos de locales.',
        'variables' => [
            ['item' => '1', 'variable' => 'Numero de bloques o modulos', 'descripcion' => 'Cantidad de modulos, bloques o edificios que estructuran el complejo comercial.', 'campo' => 'numero_edificios'],
            ['item' => '2', 'variable' => 'Numero de locales privados', 'descripcion' => 'Total de locales o unidades privadas que conforman la copropiedad comercial.', 'campo' => 'numero_unidades'],
            ['item' => '3', 'variable' => 'Parqueaderos del complejo', 'descripcion' => 'Capacidad de estacionamiento privado y para visitantes asociada al centro comercial o plaza.', 'campo' => 'numero_parqueaderos'],
            ['item' => '4', 'variable' => 'Anclas, circulaciones y permanencia', 'descripcion' => 'Describe plazoletas, corredores, anclas, flujo peatonal y articulacion comercial del proyecto.', 'campo' => 'circulaciones'],
            ['item' => '5', 'variable' => 'Ubicacion del local dentro de la copropiedad', 'descripcion' => 'Precisa si el local se ubica sobre fachada, plazoleta, corredor secundario, esquina o acceso principal.', 'campo' => 'ubicacion_unidad'],
            ['item' => '6', 'variable' => 'Dotacion comunal y de soporte', 'descripcion' => 'Incluye plazoletas, escaleras electricas, ascensores, zonas de comidas, cuartos tecnicos y baños comunes.', 'campo' => 'dotacion_comunal'],
            ['item' => '7', 'variable' => 'Manejo de cargue y descargue', 'descripcion' => 'Indica bahias, horarios, restricciones y soporte logistico del complejo para operacion comercial.', 'campo' => 'cargue_descargue'],
            ['item' => '8', 'variable' => 'Estado general de las zonas comunes', 'descripcion' => 'Resume la presentacion del activo, mantenimiento y calidad de la administracion del complejo.', 'campo' => 'estado_zonas_comunes'],
        ],
    ],
    'bodegas' => [
        'label' => 'Bodegas y logistica',
        'badge' => 'PH industrial/logistica',
        'intro' => 'Pensado para parques industriales, centros logísticos, complejos de bodegas y copropiedades con operación de cargue, almacenamiento o distribución.',
        'variables' => [
            ['item' => '1', 'variable' => 'Identificacion y naturaleza de la copropiedad', 'descripcion' => 'Define nombre oficial, tipo de propiedad horizontal, localizacion general, naturaleza del conjunto y caracter industrial-logistico del proyecto.', 'campo' => 'naturaleza_conjunto'],
            ['item' => '2', 'variable' => 'Regimen especial y marco de operacion', 'descripcion' => 'Precisa si la copropiedad opera en zona franca, bajo usuario operador o bajo reglas especiales que condicionen su funcionamiento.', 'campo' => 'regimen_especial'],
            ['item' => '3', 'variable' => 'Configuracion general del conjunto', 'descripcion' => 'Establece numero de bloques, naves, modulos y unidades privadas para entender la escala del parque o complejo.', 'campo' => 'numero_edificios'],
            ['item' => '4', 'variable' => 'Organizacion predial y desarrollo interno', 'descripcion' => 'Describe etapas, sectores, manzanas, lote matriz, desenglobes o subdivisiones relevantes para la lectura del conjunto.', 'campo' => 'lotes_por_etapa'],
            ['item' => '5', 'variable' => 'Bienes comunes y soporte operativo', 'descripcion' => 'Integra porteria, administracion, vigilancia, CCTV, redes, basculas, subestacion y otros elementos que soportan la operacion.', 'campo' => 'dotacion_comunal'],
            ['item' => '6', 'variable' => 'Circulaciones, patios y movilidad pesada', 'descripcion' => 'Describe vias internas, patios de maniobra, acceso de camiones y capacidad funcional para la logistica interna.', 'campo' => 'patios_maniobra'],
            ['item' => '7', 'variable' => 'Operacion de cargue, descargue y apoyo logistico', 'descripcion' => 'Revisa muelles, bahias, rampas, zonas de espera y reglas operativas ligadas al flujo de mercancias.', 'campo' => 'cargue_descargue'],
            ['item' => '8', 'variable' => 'Usos permitidos y restricciones del reglamento', 'descripcion' => 'Resume usos dominantes, usos complementarios y limitaciones normativas que inciden en el uso de la copropiedad.', 'campo' => 'restricciones_operativas'],
            ['item' => '9', 'variable' => 'Estado general y administracion del conjunto', 'descripcion' => 'Sintetiza mantenimiento, conservacion, presentacion y calidad del soporte comun que sirve a las unidades privadas.', 'campo' => 'estado_zonas_comunes'],
            ['item' => '10', 'variable' => 'Incidencia funcional y valuatoria', 'descripcion' => 'Expone como la configuracion de la copropiedad favorece, condiciona o limita la funcionalidad y el valor del inmueble objeto.', 'campo' => 'lectura_valuatoria'],
        ],
    ],
    'mixto' => [
        'label' => 'Mixto',
        'badge' => 'PH de usos combinados',
        'intro' => 'Aplicable a copropiedades que mezclan componentes como bodegas, comercio, oficinas, consultorios o vivienda y requieren lectura diferenciada por submercados.',
        'variables' => [
            ['item' => '1', 'variable' => 'Numero de bloques o componentes', 'descripcion' => 'Indica cuantas torres, naves, modulos o bloques integran la copropiedad y como se agrupan sus usos.', 'campo' => 'numero_edificios'],
            ['item' => '2', 'variable' => 'Numero de unidades por uso', 'descripcion' => 'Desagrega cuantas unidades privadas existen por categoria: bodegas, locales, oficinas, consultorios o vivienda.', 'campo' => 'mezcla_unidades'],
            ['item' => '3', 'variable' => 'Mezcla funcional del proyecto', 'descripcion' => 'Resume el uso dominante, los usos complementarios y el grado de integracion operativa entre ellos.', 'campo' => 'mezcla_usos'],
            ['item' => '4', 'variable' => 'Circulaciones y accesos segregados', 'descripcion' => 'Explica si cada uso cuenta con accesos, ascensores, bahias, parqueaderos o circulaciones independientes.', 'campo' => 'circulaciones'],
            ['item' => '5', 'variable' => 'Ubicacion de la unidad dentro del conjunto', 'descripcion' => 'Precisa la relacion de la unidad valuada con las zonas comunes y el componente funcional al que pertenece.', 'campo' => 'ubicacion_unidad'],
            ['item' => '6', 'variable' => 'Dotacion comunal y tecnica', 'descripcion' => 'Integra amenidades, soporte tecnico, seguridad, equipos y zonas comunes que sirven a varios usos.', 'campo' => 'dotacion_comunal'],
            ['item' => '7', 'variable' => 'Parqueaderos y soporte comun por uso', 'descripcion' => 'Distingue cupos privados, visitantes, operativos o exclusivos segun la logica de cada componente.', 'campo' => 'numero_parqueaderos'],
            ['item' => '8', 'variable' => 'Restricciones del reglamento mixto', 'descripcion' => 'Detalla horarios, servidumbres, incompatibilidades, cargas operativas y limitaciones de convivencia entre usos.', 'campo' => 'restricciones_operativas'],
            ['item' => '9', 'variable' => 'Incidencia valuatoria de la mezcla', 'descripcion' => 'Expone si la coexistencia de usos mejora, condiciona o limita la funcionalidad, deseabilidad y valor del bien.', 'campo' => 'lectura_valuatoria'],
        ],
    ],
];

$camposBase = [
    ['id' => 'nombre_copropiedad', 'label' => 'Nombre de la copropiedad o conjunto', 'placeholder' => 'Ej: Parque Industrial Logistico del Caribe'],
    ['id' => 'fuente_documental', 'label' => 'Fuente documental', 'placeholder' => 'Ej: Escritura publica 3760 del 29/08/2014 - OCR / PDF reglamento'],
    ['id' => 'matricula_matriz', 'label' => 'Matricula matriz o base', 'placeholder' => 'Ej: 060-239752'],
    ['id' => 'escritura_reforma', 'label' => 'Escritura / acto de referencia', 'placeholder' => 'Ej: Escritura publica 3760 del 29/08/2014 - Notaria Segunda de Cartagena'],
    ['id' => 'ciudad_municipio', 'label' => 'Ciudad / municipio', 'placeholder' => 'Ej: Cartagena de Indias'],
    ['id' => 'direccion_referencia', 'label' => 'Direccion o referencia general', 'placeholder' => 'Ej: Variante Mamonal - Gambote Km 3'],
    ['id' => 'tipo_propiedad_horizontal', 'label' => 'Tipo de P.H. y sometimiento', 'placeholder' => 'Ej: Propiedad horizontal industrial / propiedad horizontal de uso mixto'],
    ['id' => 'regimen_especial', 'label' => 'Regimen especial y marco normativo', 'placeholder' => 'Ej: Zona franca / usuario operador / Ley 675 / reglamento interno', 'tipo' => 'textarea'],
    ['id' => 'naturaleza_conjunto', 'label' => 'Naturaleza del conjunto', 'placeholder' => 'Ej: Parque industrial, centro logistico, complejo de bodegas o parque empresarial', 'tipo' => 'textarea'],
    ['id' => 'uso_dominante', 'label' => 'Uso dominante', 'placeholder' => 'Ej: Actividad industrial y logistica orientada a almacenamiento, distribucion o produccion', 'tipo' => 'textarea'],
    ['id' => 'usos_complementarios', 'label' => 'Usos complementarios permitidos', 'placeholder' => 'Ej: Oficinas administrativas, servicios logisticos, comercio operativo, inspeccion o apoyo tecnico', 'tipo' => 'textarea'],
    ['id' => 'relacion_funcional_usos', 'label' => 'Relacion funcional entre usos', 'placeholder' => 'Ej: Los usos complementarios apoyan la operacion principal y comparten circulaciones, control y soporte comun', 'tipo' => 'textarea'],
    ['id' => 'etapas_copropiedad', 'label' => 'Etapas, sectores o manzanas del conjunto', 'placeholder' => 'Ej: Sector logistico, manzana industrial, etapa 1 o modulo A', 'tipo' => 'textarea'],
    ['id' => 'desarrollos_relevantes', 'label' => 'Desenglobes, subdivisiones o ampliaciones relevantes', 'placeholder' => 'Ej: Desenglobe del lote matriz, subdivision interna o ampliaciones reconocidas en la escritura o reforma', 'tipo' => 'textarea'],
    ['id' => 'numero_edificios', 'label' => 'Numero de bloques / torres / naves', 'placeholder' => 'Dato no disponible'],
    ['id' => 'numero_unidades', 'label' => 'Numero de unidades privadas', 'placeholder' => 'Dato no disponible'],
    ['id' => 'resumen_areas_conjunto', 'label' => 'Cuadro general de areas del conjunto', 'placeholder' => 'Dato no identificado en la lectura preliminar', 'tipo' => 'textarea'],
    ['id' => 'mezcla_unidades', 'label' => 'Organizacion de unidades privadas', 'placeholder' => 'Ej: Bodegas, lotes industriales, patios o unidades de apoyo descritas en el reglamento', 'tipo' => 'textarea'],
    ['id' => 'lotes_por_etapa', 'label' => 'Lote matriz y lotes resultantes', 'placeholder' => 'Ej: Lote matriz L-19 con lotes resultantes K y L, ademas de areas complementarias o de soporte', 'tipo' => 'textarea'],
    ['id' => 'organizacion_interna', 'label' => 'Organizacion por manzanas, lotes o sectores', 'placeholder' => 'Ej: Organizacion interna por manzanas industriales, lotes privados, sectores logisticos o modulos funcionales', 'tipo' => 'textarea'],
    ['id' => 'numero_parqueaderos', 'label' => 'Parqueaderos, cupos operativos y zonas de espera', 'placeholder' => 'Ej: Cupos para vehiculos livianos, pesados, visitantes o zonas de espera logistica'],
    ['id' => 'ubicacion_unidad', 'label' => 'Ubicacion general de la unidad dentro del conjunto', 'placeholder' => 'Ej: Bodega esquinera cercana a porteria principal y frente a patio de maniobra'],
    ['id' => 'subdivisiones_futuras', 'label' => 'Futuras subdivisiones o integraciones permitidas', 'placeholder' => 'Ej: El reglamento permite subdividir, integrar o ajustar unidades previo cumplimiento de reglas internas y reforma aplicable', 'tipo' => 'textarea'],
    ['id' => 'porteria_administracion_vigilancia', 'label' => 'Porteria, administracion y vigilancia', 'placeholder' => 'Ej: Porteria principal, administracion central, vigilancia privada y control general de ingreso', 'tipo' => 'textarea'],
    ['id' => 'cctv_control_acceso', 'label' => 'CCTV y control de acceso', 'placeholder' => 'Ej: Monitoreo CCTV, control de acceso, registro de visitantes y control de contratistas', 'tipo' => 'textarea'],
    ['id' => 'vias_internas', 'label' => 'Vias internas', 'placeholder' => 'Ej: Vias internas pavimentadas, calles de servicio, rondas o conexiones internas de apoyo logistico', 'tipo' => 'textarea'],
    ['id' => 'red_contra_incendios', 'label' => 'Red contra incendios', 'placeholder' => 'Ej: Red contra incendios, hidrantes, reserva o equipos de soporte de emergencia', 'tipo' => 'textarea'],
    ['id' => 'equipamiento_tecnico', 'label' => 'Basculas, subestacion, patios y areas tecnicas', 'placeholder' => 'Ej: Basculas, subestacion electrica, patios operativos, cuartos tecnicos e infraestructura complementaria', 'tipo' => 'textarea'],
    ['id' => 'apoyo_logistico_aduanero', 'label' => 'Areas de apoyo logistico o aduanero', 'placeholder' => 'Ej: Area de inspeccion aduanera, apoyo a usuario operador o servicios logisticos especializados', 'tipo' => 'textarea'],
    ['id' => 'dotacion_comunal', 'label' => 'Bienes comunes y soporte operativo', 'placeholder' => 'Porteria, administracion, red contra incendios, vias internas, basculas, subestacion, inspeccion aduanera, etc.', 'tipo' => 'textarea'],
    ['id' => 'circulaciones', 'label' => 'Vias internas, circulaciones y accesibilidad pesada', 'placeholder' => 'Describe circulacion peatonal, vehicular, pesada y relacion con accesos del conjunto.', 'tipo' => 'textarea'],
    ['id' => 'muelles', 'label' => 'Muelles, bahias y rampas', 'placeholder' => 'Ej: Muelles operativos, bahias de cargue, rampas y puntos de transferencia', 'tipo' => 'textarea'],
    ['id' => 'patios_maniobra', 'label' => 'Patios de maniobra', 'placeholder' => 'Ej: Patios operativos, radios de giro y espacios de maniobra para camiones o tractomulas', 'tipo' => 'textarea'],
    ['id' => 'circulacion_pesada', 'label' => 'Circulacion de camiones y tractomulas', 'placeholder' => 'Ej: Movilidad interna de camiones, tractomulas, accesos pesados y flujo por vias comunes', 'tipo' => 'textarea'],
    ['id' => 'zonas_espera', 'label' => 'Zonas de espera', 'placeholder' => 'Ej: Zonas de espera operativa, preingreso, parqueo temporal o apoyo al flujo logistico', 'tipo' => 'textarea'],
    ['id' => 'reglas_cargue_descargue', 'label' => 'Reglas de cargue y descargue', 'placeholder' => 'Ej: Horarios, turnos, uso de bahias, restricciones y reglas operativas para el movimiento de mercancias', 'tipo' => 'textarea'],
    ['id' => 'usos_permitidos', 'label' => 'Usos permitidos', 'placeholder' => 'Dato no identificado en la lectura preliminar', 'tipo' => 'textarea'],
    ['id' => 'usos_restringidos', 'label' => 'Usos restringidos o prohibidos', 'placeholder' => 'Dato no identificado en la lectura preliminar', 'tipo' => 'textarea'],
    ['id' => 'reglas_constructivas', 'label' => 'Reglas constructivas', 'placeholder' => 'Dato no identificado en la lectura preliminar', 'tipo' => 'textarea'],
    ['id' => 'condiciones_normativas_operativas', 'label' => 'Cerramientos, residuos, aislamientos y licencias', 'placeholder' => 'Dato no identificado en la lectura preliminar', 'tipo' => 'textarea'],
    ['id' => 'condiciones_usuario_operador', 'label' => 'Condiciones de usuario operador o administracion', 'placeholder' => 'Dato no identificado en la lectura preliminar', 'tipo' => 'textarea'],
    ['id' => 'coeficientes_copropiedad', 'label' => 'Coeficientes de copropiedad', 'placeholder' => 'Dato no identificado en la lectura preliminar', 'tipo' => 'textarea'],
    ['id' => 'expensas_cuotas', 'label' => 'Expensas o cuotas comunes', 'placeholder' => 'Dato no identificado en la lectura preliminar', 'tipo' => 'textarea'],
    ['id' => 'responsabilidades_bienes_comunes', 'label' => 'Responsabilidades sobre bienes comunes', 'placeholder' => 'Dato no identificado en la lectura preliminar', 'tipo' => 'textarea'],
    ['id' => 'cargas_comercializacion', 'label' => 'Cargas o restricciones que afecten operacion o comercializacion', 'placeholder' => 'Dato no identificado en la lectura preliminar', 'tipo' => 'textarea'],
    ['id' => 'incidencia_operacion_bodegas', 'label' => 'Incidencia sobre la operacion de las bodegas', 'placeholder' => 'Ej: Como la copropiedad favorece o limita almacenamiento, distribucion, maniobra y soporte operativo', 'tipo' => 'textarea'],
    ['id' => 'incidencia_valor_soporte_comun', 'label' => 'Aporte de valor del soporte comun', 'placeholder' => 'Ej: Si el soporte comun agrega valor funcional, tecnica o comercialmente a las unidades privadas', 'tipo' => 'textarea'],
    ['id' => 'incidencia_restricciones_regimen', 'label' => 'Incidencia del regimen especial y sus restricciones', 'placeholder' => 'Ej: Si la zona franca, el usuario operador o el reglamento especial condicionan el uso y el valor', 'tipo' => 'textarea'],
    ['id' => 'incidencia_comercializacion_interna', 'label' => 'Incidencia de la organizacion interna en la comercializacion', 'placeholder' => 'Ej: Si la organizacion por lotes, sectores o etapas mejora o complica la comercializacion del inmueble', 'tipo' => 'textarea'],
    ['id' => 'salvedades_reglamento', 'label' => 'Aspectos extraidos directamente del reglamento', 'placeholder' => 'Ej: Hallazgos ciertos obtenidos del texto del reglamento y que soportan la descripcion tecnica', 'tipo' => 'textarea'],
    ['id' => 'salvedades_visita', 'label' => 'Aspectos que requieren visita', 'placeholder' => 'Ej: Estado fisico, capacidad operativa, funcionamiento real y soporte observable en sitio', 'tipo' => 'textarea'],
    ['id' => 'salvedades_validacion', 'label' => 'Aspectos que requieren plano, certificado o validacion posterior', 'placeholder' => 'Ej: Planos, licencias, certificados, coeficientes, reformas o validaciones documentales adicionales', 'tipo' => 'textarea'],
    ['id' => 'especificacion_tecnica', 'label' => 'Condiciones tecnicas relevantes del conjunto', 'placeholder' => 'Altura libre, resistencia de piso, ventilacion, iluminacion, aislamientos, indices o condicion tecnica.', 'tipo' => 'textarea'],
    ['id' => 'seguridad_control', 'label' => 'Seguridad, porteria y control de acceso', 'placeholder' => 'Porteria, recepcion, CCTV, control de visitantes, vigilancia, contratistas y protocolos de ingreso.', 'tipo' => 'textarea'],
    ['id' => 'servicios_funcionales', 'label' => 'Ventajas funcionales que brinda la copropiedad', 'placeholder' => 'Explica que soporte comun presta la copropiedad y como mejora la operacion de las unidades.', 'tipo' => 'textarea'],
    ['id' => 'cargue_descargue', 'label' => 'Operacion de cargue, descargue y flujo logistico', 'placeholder' => 'Horario, restricciones, zonas de espera, bahias, uso de vias comunes y soporte operativo.', 'tipo' => 'textarea'],
    ['id' => 'eficiencia_planta', 'label' => 'Flexibilidad funcional y potencial de adaptacion', 'placeholder' => 'Aprovechamiento, modularidad, subdivisibilidad y funcionalidad general del conjunto o unidad.', 'tipo' => 'textarea'],
    ['id' => 'restricciones_operativas', 'label' => 'Usos permitidos y restricciones del reglamento', 'placeholder' => 'Pesos maximos, horarios, emisiones, uso permitido, cerramientos, residuos y restricciones del reglamento.', 'tipo' => 'textarea'],
    ['id' => 'estado_zonas_comunes', 'label' => 'Estado general, mantenimiento y administracion', 'placeholder' => 'Conservacion, mantenimiento, presentacion y calidad del soporte comun.', 'tipo' => 'textarea'],
    ['id' => 'lectura_valuatoria', 'label' => 'Incidencia funcional y valuatoria de la copropiedad', 'placeholder' => 'Explica como la configuracion de la copropiedad incide sobre funcionalidad, deseabilidad y valor.', 'tipo' => 'textarea'],
    ['id' => 'observaciones_extraccion', 'label' => 'Salvedades de lectura y validacion documental', 'placeholder' => 'Deja constancia de OCR, dudas, paginas y datos por confirmar contra el PDF original.', 'tipo' => 'textarea'],
];

$catalogoTransversal = [
    ['grupo' => 'Identificacion de la copropiedad', 'detalle' => 'Nombre oficial, escritura, matricula matriz, localizacion, tipo de P.H. y trazabilidad documental del reglamento analizado.'],
    ['grupo' => 'Naturaleza y destino del conjunto', 'detalle' => 'Caracter industrial, logistico, comercial, corporativo o mixto de la copropiedad, junto con sus usos dominantes y complementarios.'],
    ['grupo' => 'Configuracion general y organizacion predial', 'detalle' => 'Escala del conjunto, numero de bloques o unidades, etapas, sectores, manzanas, lote matriz, desenglobes y forma de desarrollo interno.'],
    ['grupo' => 'Bienes comunes y soporte operativo', 'detalle' => 'Porteria, vigilancia, administracion, redes, equipos, vias internas, muelles, patios, parqueaderos y demas apoyos comunales o tecnicos.'],
    ['grupo' => 'Operacion y reglas del reglamento', 'detalle' => 'Cargue y descargue, movilidad pesada, horarios, restricciones, residuos, cerramientos, usuario operador y condiciones de uso.'],
    ['grupo' => 'Incidencia pericial y valuatoria', 'detalle' => 'Lectura tecnica de como la configuracion de la copropiedad favorece o limita la funcionalidad, comercializacion y valor del inmueble objeto.'],
];

$modeloPericialBodegas = [
    [
        'titulo' => '1. Identificacion de la copropiedad',
        'descripcion' => 'Permite individualizar juridica y tecnicamente la copropiedad objeto de lectura.',
        'componentes' => [
            'Nombre oficial de la copropiedad.',
            'Escritura de constitucion, reforma o acto de referencia.',
            'Matricula matriz o base.',
            'Ciudad, municipio y localizacion general.',
            'Tipo de propiedad horizontal.',
            'Regimen especial aplicable: zona franca, usuario operador, reglamento interno u otro.',
        ],
    ],
    [
        'titulo' => '2. Naturaleza y destino del conjunto',
        'descripcion' => 'Define la vocacion inmobiliaria y operativa del conjunto para no leerlo como si fuera una copropiedad residencial.',
        'componentes' => [
            'Si corresponde a parque industrial, centro logistico, complejo de bodegas o parque empresarial.',
            'Uso dominante del conjunto.',
            'Usos complementarios permitidos.',
            'Relacion funcional entre usos y compatibilidad operativa.',
        ],
    ],
    [
        'titulo' => '3. Configuracion general del conjunto',
        'descripcion' => 'Ayuda a entender la escala fisica del desarrollo y la dimension general del soporte comun.',
        'componentes' => [
            'Numero de bloques, naves, modulos o edificios.',
            'Numero de unidades privadas.',
            'Dimension o escala general del parque o complejo.',
            'Relacion de la unidad objeto con esa configuracion general.',
        ],
    ],
    [
        'titulo' => '4. Organizacion predial y desarrollo interno',
        'descripcion' => 'Recoge la forma como el reglamento estructura el suelo y las unidades privadas dentro del conjunto.',
        'componentes' => [
            'Etapas, sectores, manzanas o modulos.',
            'Lote matriz y lotes resultantes.',
            'Desenglobes, englobes, subdivisiones o integraciones.',
            'Organizacion interna de unidades privadas y areas de apoyo.',
        ],
    ],
    [
        'titulo' => '5. Bienes comunes y soporte operativo',
        'descripcion' => 'Identifica el soporte comun que sirve a las unidades y que puede agregar o limitar funcionalidad.',
        'componentes' => [
            'Porteria y recepcion.',
            'Administracion.',
            'Vigilancia y CCTV.',
            'Red contra incendios.',
            'Subestacion, planta, basculas o cuartos tecnicos.',
            'Areas de inspeccion, apoyo aduanero o servicios especializados, si aplican.',
        ],
    ],
    [
        'titulo' => '6. Circulaciones, patios y movilidad pesada',
        'descripcion' => 'Es clave porque en este tipo de copropiedad la logistica interna pesa mucho mas que las amenidades.',
        'componentes' => [
            'Vias internas.',
            'Circulacion vehicular liviana y pesada.',
            'Patios de maniobra.',
            'Acceso de camiones o tractomulas.',
            'Radios de giro, zonas de espera y capacidad operativa interna.',
        ],
    ],
    [
        'titulo' => '7. Operacion de cargue, descargue y apoyo logistico',
        'descripcion' => 'Permite leer si la copropiedad presta un soporte real a la operacion de almacenamiento o distribucion.',
        'componentes' => [
            'Muelles, bahias y rampas.',
            'Zonas de cargue y descargue.',
            'Horarios o reglas de operacion.',
            'Uso de vias comunes para apoyo logistico.',
            'Restricciones o condicionamientos operativos.',
        ],
    ],
    [
        'titulo' => '8. Usos permitidos y restricciones del reglamento',
        'descripcion' => 'Recoge las reglas que condicionan el uso del inmueble y su potencial comercial o funcional.',
        'componentes' => [
            'Uso principal permitido.',
            'Usos complementarios o compatibles.',
            'Restricciones por ruido, residuos, emisiones o seguridad.',
            'Reglas sobre cerramientos, aislamientos, adecuaciones o intervenciones.',
            'Condiciones impuestas por la administracion o el usuario operador.',
        ],
    ],
    [
        'titulo' => '9. Estado general y administracion del conjunto',
        'descripcion' => 'No se trata solo de mantenimiento fisico, sino de calidad del soporte comun y de la administracion del parque.',
        'componentes' => [
            'Presentacion general de zonas comunes.',
            'Mantenimiento y conservacion.',
            'Calidad aparente de la administracion y del control comun.',
            'Incidencia del estado comun sobre la operacion de las unidades privadas.',
        ],
    ],
    [
        'titulo' => '10. Incidencia funcional y valuatoria',
        'descripcion' => 'Es la lectura final que conecta la copropiedad con el trabajo pericial y con el valor del inmueble objeto.',
        'componentes' => [
            'Ventajas funcionales que aporta la copropiedad.',
            'Limitaciones o riesgos derivados del reglamento o del soporte comun.',
            'Incidencia sobre funcionalidad, comercializacion y deseabilidad.',
            'Conclusiones utiles para el informe del perito.',
        ],
    ],
];

$pestanasFicha = [
    'analisis' => ['titulo' => 'Lectura del reglamento'],
    'general' => ['titulo' => 'Identificacion y naturaleza', 'campos' => ['nombre_copropiedad', 'fuente_documental', 'matricula_matriz', 'escritura_reforma', 'ciudad_municipio', 'direccion_referencia', 'tipo_propiedad_horizontal', 'regimen_especial', 'naturaleza_conjunto', 'uso_dominante', 'usos_complementarios', 'relacion_funcional_usos']],
    'configuracion' => ['titulo' => 'Configuracion general', 'campos' => ['etapas_copropiedad', 'numero_edificios', 'numero_unidades', 'resumen_areas_conjunto', 'desarrollos_relevantes']],
    'predial' => ['titulo' => 'Estructura predial', 'campos' => ['lotes_por_etapa', 'organizacion_interna', 'ubicacion_unidad', 'subdivisiones_futuras']],
    'servicios' => ['titulo' => 'Bienes comunes y soporte', 'campos' => ['porteria_administracion_vigilancia', 'cctv_control_acceso', 'vias_internas', 'red_contra_incendios', 'equipamiento_tecnico', 'apoyo_logistico_aduanero']],
    'operacion' => ['titulo' => 'Operacion logistica', 'campos' => ['muelles', 'patios_maniobra', 'circulacion_pesada', 'zonas_espera', 'reglas_cargue_descargue', 'cargue_descargue']],
    'normativa' => ['titulo' => 'Condiciones normativas', 'campos' => ['usos_permitidos', 'usos_restringidos', 'reglas_constructivas', 'condiciones_normativas_operativas', 'condiciones_usuario_operador']],
    'administracion' => ['titulo' => 'Administracion y cargas', 'campos' => ['coeficientes_copropiedad', 'expensas_cuotas', 'responsabilidades_bienes_comunes', 'cargas_comercializacion']],
    'incidencia' => ['titulo' => 'Incidencia funcional', 'campos' => ['incidencia_operacion_bodegas', 'incidencia_valor_soporte_comun', 'incidencia_restricciones_regimen', 'incidencia_comercializacion_interna', 'lectura_valuatoria']],
    'salvedades' => ['titulo' => 'Salvedades tecnicas', 'campos' => ['salvedades_reglamento', 'salvedades_visita', 'salvedades_validacion', 'observaciones_extraccion']],
];

if ($subTabInicial === 'estructura') {
    $subTabInicial = 'configuracion';
}
if (!isset($pestanasFicha[$subTabInicial])) {
    $subTabInicial = 'general';
}

$camposMap = [];
foreach ($camposBase as $campoTmp) {
    $camposMap[(string)$campoTmp['id']] = $campoTmp;
}
?>

<section class="caph-shell">
    <div class="caph-hero">
        <div>
            <p class="caph-kicker">Gestion Valuatoria</p>
            <h1><?= e($tituloVista) ?></h1>
            <p>Modulo base para construir y reutilizar fichas de copropiedades sometidas a propiedad horizontal dentro de distintos tipos de avaluos. Toma como eje el numeral <strong>3.6</strong> de tu informe y amplía el alcance para residencial, comercio, oficinas y bodegas/logistica.</p>
        </div>
        <div class="caph-pill">Numeral 3.6 · NTS I 01</div>
    </div>

    <div class="caph-main-tabs" role="tablist" aria-label="Navegacion principal del modulo">
        <button type="button" class="caph-main-tab-btn<?= $mainTabInicial === 'tipologias' ? ' is-active' : '' ?>" data-caph-main-tab="tipologias">Tipologias</button>
        <button type="button" class="caph-main-tab-btn<?= $mainTabInicial === 'banco' ? ' is-active' : '' ?>" data-caph-main-tab="banco">Banco y busqueda</button>
        <button type="button" class="caph-main-tab-btn<?= $mainTabInicial === 'ficha' ? ' is-active' : '' ?>" data-caph-main-tab="ficha">Descripcion de la copropiedad</button>
        <button type="button" class="caph-main-tab-btn<?= $mainTabInicial === 'matriz' ? ' is-active' : '' ?>" data-caph-main-tab="matriz">Matriz del informe</button>
        <button type="button" class="caph-main-tab-btn<?= $mainTabInicial === 'criterios' ? ' is-active' : '' ?>" data-caph-main-tab="criterios">Criterios tecnicos</button>
    </div>

    <div class="caph-grid">
        <article id="caph-carga-inicial" class="caph-card caph-card-full caph-main-panel<?= $mainTabInicial === 'banco' ? ' is-active' : '' ?>" data-caph-main-panel="banco">
            <div class="caph-card-head">
                <div>
                    <div class="caph-eyebrow">Proceso inicial</div>
                    <h2>Preparar y cargar reglamento</h2>
                </div>
                <span class="caph-badge">Paso 1 y 2</span>
            </div>
            <div class="caph-ficha-guide">
                <div class="caph-ficha-guide-copy">
                    <strong>1. Tipologia a cargar</strong>
                    <p>Primero define la tipologia para que el sistema oriente la lectura y la posterior descripcion de la copropiedad.</p>
                </div>
                <div class="caph-field caph-field-span">
                    <label for="caph-tipologia">Selecciona la tipologia que vas a subir</label>
                    <select id="caph-tipologia" class="caph-input">
                        <?php foreach ($tipologias as $clave => $tipo): ?>
                            <option value="<?= e($clave) ?>"><?= e($tipo['label']) ?> · <?= e($tipo['badge']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small>Con esta seleccion el sistema orienta la lectura del reglamento, la descripcion tecnica y el numeral 3.6.</small>
                </div>
                <div class="caph-type-grid caph-type-grid-compact">
                    <?php foreach ($tipologias as $clave => $tipo): ?>
                        <button type="button" class="caph-type-btn<?= $clave === $tipologiaActivaInicial ? ' is-active' : '' ?>" data-caph-type="<?= e($clave) ?>">
                            <span><?= e($tipo['label']) ?></span>
                            <small><?= e($tipo['badge']) ?></small>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <form id="caph-upload-form" class="caph-upload" action="<?= e($rutaAnalizar) ?>" method="post" enctype="multipart/form-data" onsubmit="if (window.__caphAnalizar) { window.__caphAnalizar(event); } return false;">
                <div class="caph-upload-grid">
                    <div>
                        <label class="caph-label-strong" for="caph-reglamento">2. Subir reglamento de copropiedad</label>
                        <?php if ($nombreCopropiedadActiva !== ''): ?>
                            <div class="caph-inline-help"><strong>Copropiedad cargada:</strong> <?= e($nombreCopropiedadActiva) ?></div>
                        <?php endif; ?>
                        <input id="caph-reglamento" name="reglamento_ph" type="file" class="caph-input" accept=".pdf,.docx,.txt,.jpg,.jpeg,.png,.webp">
                        <div class="caph-inline-help">Puedes subir PDF, DOCX, TXT, JPG, PNG o WEBP. Si subes imagen, el sistema intentara lectura OCR con el motor disponible en Windows.</div>
                    </div>
                    <div class="caph-upload-actions">
                        <button type="submit" class="caph-search-btn" id="caph-analizar-btn">Leer reglamento</button>
                    </div>
                </div>
            </form>
            <div class="caph-analysis-bar">
                <span class="caph-inline-tag" id="caph-analisis-estado">Sin analizar</span>
                <span class="caph-autosave-meta" id="caph-archivo-meta">Aun no se ha procesado ningun reglamento.</span>
            </div>
            <div class="caph-analysis-grid">
                <div class="caph-mini-card">
                    <h3>Resumen detectado</h3>
                    <div id="caph-resumen-list" class="caph-bullets"><div>El sistema mostrara aqui los principales hallazgos del reglamento.</div></div>
                </div>
                <div class="caph-mini-card">
                    <h3>Hallazgos de lectura</h3>
                    <div id="caph-hallazgos-list" class="caph-bullets"><div>Sin hallazgos todavia.</div></div>
                </div>
            </div>
        <div class="caph-autosave-bar">
            <span class="caph-autosave-pill" data-caph-autosave-state>Autoguardado activo</span>
            <span class="caph-extract-summary" data-caph-extract-summary>
                <strong data-caph-extract-filled>0</strong> de <strong data-caph-extract-total>0</strong> campos extraidos automaticamente
                <span data-caph-extract-missing style="margin-left:6px;color:#9a6a00"></span>
            </span>
            <span class="caph-autosave-meta">Ultimo guardado: <strong data-caph-autosave-time><?= e($ultimoGuardado) ?></strong></span>
        </div>
        </article>

        <article id="caph-banco-consultable" class="caph-card caph-card-full caph-main-panel<?= $mainTabInicial === 'banco' ? ' is-active' : '' ?>" data-caph-main-panel="banco">
            <div class="caph-card-head">
                <div>
                    <div class="caph-eyebrow">Banco consultable</div>
                    <h2>Buscar copropiedad guardada</h2>
                </div>
                <span class="caph-badge">Llave por nombre</span>
            </div>
            <form id="caph-search-form" class="caph-search" method="get" action="<?= e(ruta_url('valuatoria-caracteristicas-agrupacion-ph')) ?>">
                <input type="text" id="caph-search-query" class="caph-input" name="buscar" value="<?= e($busquedaActual) ?>" placeholder="Busca por nombre de copropiedad">
                <button type="submit" class="caph-search-btn">Buscar</button>
            </form>
            <div class="caph-search-help">La llave funcional del modulo es el <strong>nombre de la copropiedad</strong>. Desde aqui puedes consultar, reutilizar y cargar fichas guardadas.</div>
            <div class="table-responsive">
                <table class="caph-table caph-bank-table">
                    <thead>
                        <tr>
                            <th>Copropiedad</th>
                            <th>Tipologia</th>
                            <th>Ciudad</th>
                            <th>Actualizado</th>
                            <th>Accion</th>
                        </tr>
                    </thead>
                    <tbody id="caph-bank-results">
                        <?php if ($registrosRepositorio !== []): ?>
                            <?php foreach ($registrosRepositorio as $item): ?>
                                <tr>
                                    <td><?= e((string)($item['nombre_copropiedad'] ?? 'Sin nombre')) ?></td>
                                    <td><span class="caph-inline-tag"><?= e(ucfirst((string)($item['tipologia'] ?? 'sin tipologia'))) ?></span></td>
                                    <td><?= e((string)($item['ciudad_municipio'] ?? '')) ?></td>
                                    <td><?= e((string)($item['updated_at'] ?? '')) ?></td>
                                    <td class="caph-action-cell">
                                        <a class="caph-load-link" href="<?= e(ruta_url('valuatoria-caracteristicas-agrupacion-ph')) . '&draft=' . rawurlencode((string)($item['draft_key'] ?? '')) . '&main=ficha&tab=general' ?>">Cargar</a>
                                        <button type="button" class="caph-delete-btn" data-caph-delete="<?= e((string)($item['draft_key'] ?? '')) ?>" data-caph-delete-name="<?= e((string)($item['nombre_copropiedad'] ?? '')) ?>">Eliminar</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5">No hay copropiedades guardadas para mostrar con el criterio actual.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </article>

        <article id="caph-banco-reutilizable" class="caph-card caph-card-full caph-main-panel<?= $mainTabInicial === 'banco' ? ' is-active' : '' ?>" data-caph-main-panel="banco">
            <div class="caph-card-head">
                <div>
                    <div class="caph-eyebrow">Banco reutilizable</div>
                    <h2>Que debe contener este modulo</h2>
                </div>
                <span class="caph-badge">Base transversal</span>
            </div>
            <div class="caph-list">
                <?php foreach ($catalogoTransversal as $fila): ?>
                    <div class="caph-list-item">
                        <strong><?= e($fila['grupo']) ?></strong>
                        <span><?= e($fila['detalle']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="caph-note">
                Este modulo no debe quedarse solo en el texto del informe. La idea es que funcione como banco de copropiedades y como plantilla tecnica para futuros avaluos.
            </div>
        </article>

        <article id="caph-tipologias-banco" class="caph-card caph-card-full caph-main-panel<?= $mainTabInicial === 'tipologias' ? ' is-active' : '' ?>" data-caph-main-panel="tipologias">
            <div class="caph-card-head">
                <div>
                    <div class="caph-eyebrow">Tipologias</div>
                    <h2>Catalogo por tipo de activo</h2>
                </div>
                <span class="caph-badge">Enfoque escalable</span>
            </div>
            <div class="caph-type-grid">
                <?php foreach ($tipologias as $clave => $tipo): ?>
                    <button type="button" class="caph-type-btn<?= $clave === $tipologiaActivaInicial ? ' is-active' : '' ?>" data-caph-type="<?= e($clave) ?>">
                        <span><?= e($tipo['label']) ?></span>
                        <small><?= e($tipo['badge']) ?></small>
                    </button>
                <?php endforeach; ?>
            </div>
            <?php foreach ($tipologias as $clave => $tipo): ?>
                <div class="caph-type-panel<?= $clave === $tipologiaActivaInicial ? ' is-active' : '' ?>" data-caph-panel="<?= e($clave) ?>">
                    <div class="caph-type-summary">
                        <p class="caph-type-copy"><?= e($tipo['intro']) ?></p>
                        <div class="caph-type-meta">
                            <span class="caph-inline-tag"><?= e((string)count($tipo['variables'])) ?> variables clave</span>
                            <span class="caph-inline-tag"><?= e($tipo['badge']) ?></span>
                        </div>
                    </div>
                    <div class="caph-variable-grid">
                        <?php foreach ($tipo['variables'] as $row): ?>
                            <article class="caph-variable-card">
                                <div class="caph-variable-item"><?= e($row['item']) ?></div>
                                <div class="caph-variable-body">
                                    <strong><?= e($row['variable']) ?></strong>
                                    <p><?= e($row['descripcion']) ?></p>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </article>
    </div>

    <article id="caph-ficha-banco" class="caph-card caph-card-full caph-main-panel<?= $mainTabInicial === 'ficha' ? ' is-active' : '' ?>" data-caph-main-panel="ficha">
        <div class="caph-card-head">
            <div>
                <div class="caph-eyebrow">Descripcion tecnica</div>
                <h2>Descripcion de la copropiedad</h2>
            </div>
            <span class="caph-badge">Paso 3</span>
        </div>

        <?= input_csrf() ?>
        <input type="hidden" id="caph-draft-key" value="<?= e($draftKeyInicial) ?>">
        <div class="caph-ficha-guide caph-legacy-hidden">
            <div class="caph-ficha-guide-copy">
                <strong>Tipologia a cargar</strong>
                <p>Selecciona primero la tipologia que vas a trabajar. Esto orienta al analista y enfoca la captura de datos segun el tipo de copropiedad.</p>
            </div>
            <div class="caph-field caph-field-span">
                <label for="caph-tipologia-legacy">Selecciona la tipologia que vas a subir</label>
                <select id="caph-tipologia-legacy" class="caph-input">
                    <?php foreach ($tipologias as $clave => $tipo): ?>
                        <option value="<?= e($clave) ?>"><?= e($tipo['label']) ?> · <?= e($tipo['badge']) ?></option>
                    <?php endforeach; ?>
                </select>
                <small>Con esta seleccion el sistema orienta la ficha, la lectura del reglamento y la preparacion del numeral 3.6.</small>
            </div>
            <div class="caph-type-grid caph-type-grid-compact">
                <?php foreach ($tipologias as $clave => $tipo): ?>
                    <button type="button" class="caph-type-btn<?= $clave === $tipologiaActivaInicial ? ' is-active' : '' ?>" data-caph-type-legacy="<?= e($clave) ?>">
                        <span><?= e($tipo['label']) ?></span>
                        <small><?= e($tipo['badge']) ?></small>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="caph-tabs" role="tablist">
            <?php foreach ($pestanasFicha as $idPestana => $pestana): ?>
                <button type="button" class="caph-tab-btn<?= $idPestana === $subTabInicial ? ' is-active' : '' ?>" data-caph-tab="<?= e($idPestana) ?>"><?= e($pestana['titulo']) ?></button>
            <?php endforeach; ?>
        </div>
        <div class="caph-tab-panel<?= $subTabInicial === 'analisis' ? ' is-active' : '' ?>" data-caph-panel-tab="analisis">
            <form id="caph-upload-form-legacy" class="caph-upload caph-legacy-hidden" action="<?= e($rutaAnalizar) ?>" method="post" enctype="multipart/form-data" onsubmit="if (window.__caphAnalizar) { window.__caphAnalizar(event); } return false;">
                <div class="caph-upload-grid">
                    <div>
                        <label class="caph-label-strong" for="caph-reglamento-legacy">Subir reglamento de copropiedad</label>
                        <input id="caph-reglamento-legacy" name="reglamento_ph" type="file" class="caph-input" accept=".pdf,.docx,.txt">
                        <div class="caph-inline-help">Puedes subir PDF, DOCX o TXT. Si ya convertiste el reglamento a TXT con otra IA, ese TXT sirve y el modulo lo puede leer; si tienes el PDF original, mejor todavia.</div>
                    </div>
                    <div class="caph-upload-actions">
                        <button type="submit" class="caph-search-btn" id="caph-analizar-btn-legacy">Leer reglamento</button>
                    </div>
                </div>
            </form>
            <div class="caph-analysis-bar">
                <span class="caph-inline-tag" id="caph-analisis-estado">Sin analizar</span>
                <span class="caph-autosave-meta" id="caph-archivo-meta">Aun no se ha procesado ningun reglamento.</span>
            </div>
            <div class="caph-analysis-grid">
                <div class="caph-mini-card">
                    <h3>Resumen detectado</h3>
                    <div id="caph-resumen-list" class="caph-bullets"><div>El sistema mostrara aqui los principales hallazgos del reglamento.</div></div>
                </div>
                <div class="caph-mini-card">
                    <h3>Hallazgos de lectura</h3>
                    <div id="caph-hallazgos-list" class="caph-bullets"><div>Sin hallazgos todavia.</div></div>
                </div>
            </div>
        </div>
        <?php foreach ($pestanasFicha as $idPestana => $pestana): ?>
            <?php if ($idPestana === 'analisis') continue; ?>
            <div class="caph-tab-panel<?= $idPestana === $subTabInicial ? ' is-active' : '' ?>" data-caph-panel-tab="<?= e($idPestana) ?>">
                <div class="caph-form-grid">
                    <?php if ($idPestana === 'general'): ?>
                        <div class="caph-field caph-field-span caph-field-legacy-tipologia">
                            <label for="caph-tipologia-general">Tipologia de referencia</label>
                            <select id="caph-tipologia-general" class="caph-input">
                                <?php foreach ($tipologias as $clave => $tipo): ?>
                                    <option value="<?= e($clave) ?>"><?= e($tipo['label']) ?> · <?= e($tipo['badge']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small>Usa esta seleccion para orientar la sintesis para informe y la organizacion de la ficha general.</small>
                        </div>
                    <?php endif; ?>
                    <?php foreach ((array)($pestana['campos'] ?? []) as $idCampo): ?>
                        <?php $campo = $camposMap[$idCampo] ?? null; if (!$campo) continue; ?>
                        <?php $valorInicial = trim((string)($camposIniciales[$campo['id']] ?? '')); ?>
                        <?php $esVacio = $valorInicial === ''; ?>
                        <div class="caph-field<?= !empty($campo['tipo']) ? ' caph-field-span' : '' ?><?= $esVacio ? ' caph-field-missing' : '' ?>" data-caph-missing="<?= $esVacio ? '1' : '0' ?>">
                            <label for="caph-<?= e($campo['id']) ?>"><?= e($campo['label']) ?><?= $esVacio ? ' <span class="caph-field-warn" title="Dato no identificado en la lectura preliminar">!</span>' : '' ?></label>
                            <?php if (($campo['tipo'] ?? '') === 'textarea'): ?>
                                <textarea id="caph-<?= e($campo['id']) ?>" class="caph-input caph-textarea" placeholder="<?= e((string)($campo['placeholder'] ?? '')) ?>"><?= e($valorInicial) ?></textarea>
                            <?php else: ?>
                                <input id="caph-<?= e($campo['id']) ?>" class="caph-input" type="text" value="<?= e($valorInicial) ?>" placeholder="<?= e((string)($campo['placeholder'] ?? '')) ?>">
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <div class="caph-autosave-bar">
            <span class="caph-autosave-pill" data-caph-autosave-state>Autoguardado activo</span>
            <span class="caph-autosave-meta">Ultimo guardado: <strong data-caph-autosave-time><?= e($ultimoGuardado) ?></strong></span>
        </div>
    </article>

    <article class="caph-card caph-card-full caph-main-panel<?= $mainTabInicial === 'matriz' ? ' is-active' : '' ?>" data-caph-main-panel="matriz">
        <div class="caph-card-head">
            <div>
                <div class="caph-eyebrow">Entregable</div>
                <h2>Texto sugerido para el informe</h2>
            </div>
            <span class="caph-badge">Editable en pantalla</span>
        </div>
        <div class="caph-note">
            Esta matriz cubre los minimos del numeral 3.6 de la NTS I 01, pero no limita el informe. Si el reglamento aporta elementos tecnicos, funcionales, operativos o juridicos relevantes, deben incorporarse de forma coherente en la redaccion final.
        </div>

        <?php foreach ($tipologias as $clave => $tipo): ?>
            <div class="caph-matrix<?= $clave === $tipologiaActivaInicial ? ' is-active' : '' ?>" data-caph-matrix="<?= e($clave) ?>">
                <div class="caph-matrix-head">
                    <div>
                        <strong><?= e($tipo['label']) ?></strong>
                        <p><?= e($tipo['intro']) ?></p>
                        <small class="caph-matrix-help">Cada fila debe redactarse como texto util para el entregable final, evitando copiar listados sueltos o palabras aisladas del reglamento.</small>
                    </div>
                </div>
                <div class="caph-matrix-accordion">
                    <?php foreach ($tipo['variables'] as $index => $row): ?>
                        <details class="caph-matrix-item"<?= $index < 2 ? ' open' : '' ?>>
                            <summary class="caph-matrix-summary">
                                <span class="caph-matrix-item-badge"><?= e($row['item']) ?></span>
                                <span class="caph-matrix-item-title"><?= e($row['variable']) ?></span>
                            </summary>
                            <div class="caph-matrix-item-body">
                                <div class="caph-matrix-item-desc">
                                    <strong>Sentido del factor</strong>
                                    <p><?= e($row['descripcion']) ?></p>
                                </div>
                                <div class="caph-matrix-item-write">
                                    <label class="caph-label-strong">Texto sugerido para entrega</label>
                                    <textarea
                                        class="caph-input caph-textarea caph-matrix-value"
                                        data-caph-bind="<?= e($row['campo']) ?>"
                                        placeholder="Aqui aparecera un texto sugerido para el informe. Si ves una nota de validacion, el analista debe completarla o contrastarla."
                                    ></textarea>
                                </div>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </article>

    <article class="caph-card caph-card-full caph-main-panel<?= $mainTabInicial === 'criterios' ? ' is-active' : '' ?>" data-caph-main-panel="criterios">
        <div class="caph-card-head">
            <div>
                <div class="caph-eyebrow">Modelo pericial</div>
                <h2>Factores y componentes para describir la copropiedad industrial-logistica</h2>
            </div>
            <span class="caph-badge">Base para lectura y diligenciamiento</span>
        </div>
        <div class="caph-note">
            Estos factores funcionan como guia de lectura minima y como estructura para redactar el informe. Si el reglamento contiene apartes adicionales con incidencia pericial, operativa o comercial, tambien pueden integrarse.
        </div>
        <div class="caph-model-grid">
            <?php foreach ($modeloPericialBodegas as $factor): ?>
                <article class="caph-model-card">
                    <strong><?= e($factor['titulo']) ?></strong>
                    <p><?= e($factor['descripcion']) ?></p>
                    <div class="caph-model-list">
                        <?php foreach ((array)($factor['componentes'] ?? []) as $componente): ?>
                            <div><?= e((string)$componente) ?></div>
                        <?php endforeach; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="caph-highlight-grid caph-legacy-hidden">
            <div class="caph-highlight">
                <strong>Operacion pesada</strong>
                <span>Muelles, bahias, rampas, patios de maniobra, radios de giro y flujo interno de tractomulas o camiones.</span>
            </div>
            <div class="caph-highlight">
                <strong>Especificacion tecnica</strong>
                <span>Altura libre, resistencia de piso, iluminacion, ventilacion, cubierta y adaptacion al uso logistico o industrial.</span>
            </div>
            <div class="caph-highlight">
                <strong>Soporte comun especializado</strong>
                <span>Red contra incendios, subestacion, planta, CCTV, zonas de espera, control de acceso y servicios de apoyo del parque.</span>
            </div>
            <div class="caph-highlight">
                <strong>Reglamento operativo</strong>
                <span>Restricciones de horario, carga, emisiones, pesos, accesos y compatibilidad de uso, porque impactan funcionalidad y comercializacion.</span>
            </div>
        </div>
    </article>
</section>

<style>
.caph-shell{max-width:1760px;margin:0 auto;display:grid;gap:16px}
.caph-hero{display:flex;justify-content:space-between;gap:18px;align-items:flex-start;flex-wrap:wrap;border:1px solid #d8e2f1;border-radius:24px;padding:26px;background:linear-gradient(135deg,#f7fbff 0%,#eef5ff 55%,#ffffff 100%)}
.caph-hero h1{margin:0 0 10px;font-size:2rem;color:#163b72}
.caph-hero p{margin:0;max-width:980px;color:#4b647f;line-height:1.6}
.caph-kicker{margin:0 0 8px;font-size:.8rem;letter-spacing:.08em;text-transform:uppercase;font-weight:800;color:#214f95}
.caph-pill{display:inline-flex;align-items:center;border:1px solid #bfd3ef;border-radius:999px;padding:10px 14px;background:#ffffff;color:#214f95;font-weight:800}
.caph-main-tabs{display:flex;gap:10px;flex-wrap:wrap}
.caph-main-tab-btn{border:1px solid #cfe0f5;border-radius:999px;background:#f8fbff;color:#23436f;padding:10px 14px;font-weight:800}
.caph-main-tab-btn.is-active{background:#214f95;color:#fff;border-color:#214f95;box-shadow:0 12px 24px rgba(33,79,149,.18)}
.caph-grid{display:grid;grid-template-columns:1fr;gap:16px}
.caph-card{background:#fff;border:1px solid #dbe4f0;border-radius:20px;padding:18px;box-shadow:0 12px 30px rgba(18,52,102,.05)}
.caph-card-full{grid-column:1 / -1}
.caph-main-panel{display:none}
.caph-main-panel.is-active{display:block}
.caph-card-head{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;flex-wrap:wrap;margin-bottom:14px}
.caph-card-head h2{margin:2px 0 0;font-size:1.15rem;color:#163b72}
.caph-eyebrow{font-size:.77rem;letter-spacing:.08em;text-transform:uppercase;color:#60758f;font-weight:800}
.caph-badge{display:inline-flex;align-items:center;border-radius:999px;padding:6px 10px;background:#eef4ff;color:#214f95;font-size:.76rem;font-weight:800}
.caph-matrix-help{display:block;margin-top:6px;color:#60758f;line-height:1.5}
.caph-list{display:grid;gap:10px}
.caph-list-item{border:1px solid #e3eaf4;border-radius:14px;padding:12px;background:#fbfdff;display:grid;gap:4px}
.caph-list-item strong{color:#163b72}
.caph-list-item span{color:#60758f;line-height:1.5}
.caph-note{margin-top:12px;border-radius:14px;padding:12px 14px;background:#f4f8ff;color:#48627f;border:1px dashed #bfd3ef}
.caph-type-grid{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:12px}
.caph-type-btn{border:1px solid #d6e2f1;border-radius:16px;background:#fff;padding:10px 12px;display:grid;gap:2px;min-width:150px;text-align:left;color:#23436f;font-weight:700}
.caph-type-btn small{font-size:.74rem;color:#60758f;font-weight:700}
.caph-type-btn.is-active{background:#214f95;color:#fff;border-color:#214f95}
.caph-type-btn.is-active small{color:#dbe7ff}
.caph-search{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;margin-bottom:12px}
.caph-search-btn{border:none;border-radius:12px;padding:0 16px;background:#214f95;color:#fff;font-weight:800}
.caph-search-help{margin-bottom:12px;color:#60758f;line-height:1.5}
.caph-inline-tag{display:inline-flex;align-items:center;border-radius:999px;padding:4px 10px;background:#eef4ff;color:#214f95;font-size:.76rem;font-weight:800}
.caph-load-link{display:inline-flex;align-items:center;justify-content:center;border-radius:10px;padding:7px 10px;background:#f4f8ff;color:#214f95;text-decoration:none;font-weight:800;border:1px solid #d6e2f1}
.caph-delete-btn{display:inline-flex;align-items:center;justify-content:center;border-radius:10px;padding:7px 10px;background:#fff4f4;color:#b42318;text-decoration:none;font-weight:800;border:1px solid #f1c4c4}
.caph-field-missing{background:#fff8e6;border-left:3px solid #f59e0b;padding-left:8px;border-radius:6px}
.caph-field-warn{display:inline-block;background:#f59e0b;color:#fff;border-radius:50%;width:16px;height:16px;text-align:center;line-height:16px;font-size:11px;font-weight:700;margin-left:6px}
.caph-extract-summary{display:inline-flex;align-items:center;gap:8px;padding:6px 12px;background:#eef5ff;border:1px solid #c7def8;border-radius:8px;font-size:12px;color:#1e4d8b;margin-left:12px}
.caph-extract-summary strong{color:#0d3f7a}
.caph-action-cell{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.caph-bank-table td:first-child{width:auto;background:#fff}
.caph-type-panel,.caph-matrix{display:none}
.caph-type-panel.is-active,.caph-matrix.is-active{display:block}
.caph-type-summary{display:grid;gap:10px;margin-bottom:14px}
.caph-type-meta{display:flex;gap:8px;flex-wrap:wrap}
.caph-variable-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.caph-variable-card{display:grid;grid-template-columns:44px minmax(0,1fr);gap:12px;align-items:flex-start;border:1px solid #dbe4f0;border-radius:16px;padding:14px;background:linear-gradient(180deg,#ffffff,#f8fbff)}
.caph-variable-item{display:flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:14px;background:#214f95;color:#fff;font-weight:800}
.caph-variable-body{display:grid;gap:6px}
.caph-variable-body strong{color:#163b72;line-height:1.35}
.caph-variable-body p{margin:0;color:#60758f;line-height:1.55;font-size:.9rem}
.caph-ficha-guide{display:grid;gap:12px;margin-bottom:14px;padding:14px;border:1px solid #dbe4f0;border-radius:16px;background:linear-gradient(180deg,#fbfdff,#f5f9ff)}
.caph-ficha-guide-copy{display:grid;gap:4px}
.caph-ficha-guide-copy strong{color:#163b72}
.caph-ficha-guide-copy p{margin:0;color:#60758f;line-height:1.55}
.caph-type-grid-compact{margin-bottom:0}
.caph-legacy-hidden{display:none}
.caph-tabs{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px}
.caph-tab-btn{border:1px solid #d6e2f1;border-radius:999px;background:#f7fbff;color:#23436f;padding:8px 12px;font-weight:700}
.caph-tab-btn.is-active{background:#214f95;color:#fff;border-color:#214f95}
.caph-tab-panel{display:none;margin-bottom:10px}
.caph-tab-panel.is-active{display:block}
.caph-type-copy{margin:0 0 12px;color:#60758f}
.caph-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.caph-field{display:grid;gap:6px}
.caph-field.caph-field-legacy-tipologia{display:none}
.caph-field-span{grid-column:1 / -1}
.caph-field label{font-size:.84rem;font-weight:800;color:#28486f}
.caph-field small{color:#60758f}
.caph-label-strong{display:block;font-size:.9rem;font-weight:800;color:#163b72;margin-bottom:6px}
.caph-input{width:100%;border:1px solid #cfd9e7;border-radius:12px;padding:10px 12px;background:#fff}
.caph-textarea{min-height:96px;resize:vertical}
.caph-upload{border:1px dashed #8fb2ea;border-radius:16px;padding:14px;background:#f8fbff}
.caph-upload-grid{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:12px;align-items:end}
.caph-upload-actions{display:flex;align-items:end}
.caph-inline-help{font-size:.82rem;color:#60758f;margin-top:6px}
.caph-analysis-bar{display:flex;justify-content:space-between;gap:12px;align-items:center;margin:12px 0}
.caph-analysis-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.caph-mini-card{border:1px solid #dbe4f0;border-radius:14px;padding:12px;background:#fbfdff}
.caph-mini-card h3{margin:0 0 8px;font-size:.92rem;color:#163b72}
.caph-bullets{display:grid;gap:8px;color:#48627f;font-size:.84rem;line-height:1.5}
.caph-autosave-bar{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:14px;padding:10px 12px;border:1px solid #dbe4f0;border-radius:12px;background:#fff}
.caph-autosave-pill{display:inline-flex;align-items:center;border-radius:999px;padding:5px 10px;font-size:.78rem;font-weight:800;background:#eef4ff;color:#23436f}
.caph-autosave-pill.is-pending{background:#fff6dd;color:#9a6a00}
.caph-autosave-pill.is-saving{background:#fff3cd;color:#8a6400}
.caph-autosave-pill.is-saved{background:#e9f7ef;color:#1f7a43}
.caph-autosave-pill.is-error{background:#ffe2e2;color:#b42318}
.caph-autosave-meta{font-size:.83rem;color:#60758f}
.caph-table{width:100%;border-collapse:separate;border-spacing:0;border:1px solid #d6e2f1;border-radius:16px;overflow:hidden}
.caph-table th,.caph-table td{border-bottom:1px solid #dfe7f2;border-right:1px solid #dfe7f2;padding:11px 12px;vertical-align:top}
.caph-table th:last-child,.caph-table td:last-child{border-right:none}
.caph-table tr:last-child td{border-bottom:none}
.caph-table thead th{background:#2b5da8;color:#fff;font-size:.8rem;font-weight:800}
.caph-table tbody td{color:#48627f;line-height:1.5}
.caph-table tbody td:first-child{font-weight:800;color:#163b72;background:#f8fbff;width:66px}
.caph-matrix-head{margin-bottom:10px}
.caph-matrix-head strong{display:block;color:#163b72}
.caph-matrix-head p{margin:4px 0 0;color:#60758f}
.caph-matrix-accordion{display:grid;gap:14px}
.caph-matrix-item{border:1px solid #dbe4f0;border-radius:18px;background:#ffffff;overflow:hidden}
.caph-matrix-item[open]{box-shadow:0 14px 28px rgba(18,52,102,.08)}
.caph-matrix-summary{list-style:none;display:flex;align-items:center;gap:12px;padding:14px 16px;cursor:pointer;background:linear-gradient(180deg,#f9fbff,#f3f8ff)}
.caph-matrix-summary::-webkit-details-marker{display:none}
.caph-matrix-item-badge{display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;border-radius:12px;background:#214f95;color:#fff;font-weight:800;font-size:.84rem;padding:0 10px}
.caph-matrix-item-title{font-weight:800;color:#163b72;line-height:1.4}
.caph-matrix-item-body{display:grid;gap:14px;padding:16px}
.caph-matrix-item-desc{border:1px solid #dbe4f0;border-radius:14px;padding:14px;background:#fbfdff}
.caph-matrix-item-desc strong{display:block;color:#163b72;margin-bottom:6px}
.caph-matrix-item-desc p{margin:0;color:#60758f;line-height:1.6}
.caph-matrix-item-write{display:grid;gap:8px}
.caph-matrix-table{table-layout:fixed}
.caph-matrix-table th:nth-child(1),.caph-matrix-table td:nth-child(1){width:5%}
.caph-matrix-table th:nth-child(2),.caph-matrix-table td:nth-child(2){width:23%}
.caph-matrix-table th:nth-child(3),.caph-matrix-table td:nth-child(3){width:31%}
.caph-matrix-table th:nth-child(4),.caph-matrix-table td:nth-child(4){width:41%}
.caph-matrix-table td:nth-child(2){font-weight:700;color:#163b72;background:#fbfdff}
.caph-matrix-table td:nth-child(3){background:#ffffff}
.caph-matrix-table td:nth-child(4){background:#fcfdff}
.caph-matrix-table td:nth-child(2),.caph-matrix-table td:nth-child(3),.caph-matrix-table td:nth-child(4){word-break:break-word;overflow-wrap:anywhere}
.caph-matrix-value{min-height:160px;font-size:.95rem;line-height:1.55}
.caph-highlight-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.caph-highlight{border:1px solid #dbe4f0;border-radius:16px;padding:14px;background:linear-gradient(180deg,#fbfdff,#f4f8ff);display:grid;gap:6px}
.caph-highlight strong{color:#163b72}
.caph-highlight span{color:#60758f;line-height:1.55}
.caph-model-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.caph-model-card{border:1px solid #dbe4f0;border-radius:16px;padding:16px;background:linear-gradient(180deg,#ffffff,#f8fbff);display:grid;gap:10px}
.caph-model-card strong{color:#163b72;line-height:1.4}
.caph-model-card p{margin:0;color:#60758f;line-height:1.6}
.caph-model-list{display:grid;gap:8px}
.caph-model-list div{border-radius:12px;padding:10px 12px;background:#f4f8ff;color:#48627f;line-height:1.5;border:1px solid #dde8f8}
@media (max-width: 1100px){
    .caph-grid,.caph-form-grid,.caph-highlight-grid,.caph-analysis-grid,.caph-upload-grid,.caph-variable-grid,.caph-model-grid{grid-template-columns:1fr}
}
</style>

<script type="application/json" id="caph-payload-json"><?= $payloadInicialJson ?></script>

<script>
(() => {
    const rutaAnalizar = <?= json_encode($rutaAnalizar, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const rutaAnalizarTexto = <?= json_encode($rutaAnalizarTexto, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const rutaGuardarBorrador = <?= json_encode($rutaGuardarBorrador, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const rutaBuscar = <?= json_encode($rutaBuscar, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const rutaEliminar = <?= json_encode($rutaEliminar, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const rutaModulo = <?= json_encode(ruta_url('valuatoria-caracteristicas-agrupacion-ph'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const currentParams = new URLSearchParams(window.location.search);
    const requestedMainTab = String(currentParams.get('main') || '').trim();
    const requestedSubTab = String(currentParams.get('tab') || '').trim();
    let payloadInicial = {};
    try {
        const payloadNode = document.getElementById('caph-payload-json');
        payloadInicial = payloadNode ? JSON.parse(payloadNode.textContent || '{}') : {};
    } catch (error) {
        payloadInicial = {};
    }
    const gridWrap = document.querySelector('.caph-grid');
    const mainTabButtons = Array.from(document.querySelectorAll('[data-caph-main-tab]'));
    const mainPanels = Array.from(document.querySelectorAll('[data-caph-main-panel]'));
    const tabButtons = Array.from(document.querySelectorAll('[data-caph-tab]'));
    const tabPanels = Array.from(document.querySelectorAll('[data-caph-panel-tab]'));
    const typeButtons = Array.from(document.querySelectorAll('[data-caph-type]'));
    const typePanels = Array.from(document.querySelectorAll('[data-caph-panel]'));
    const typeMatrices = Array.from(document.querySelectorAll('[data-caph-matrix]'));
    const tipologiaSelect = document.getElementById('caph-tipologia');
    const binds = Array.from(document.querySelectorAll('[data-caph-bind]'));
    const draftKeyInput = document.getElementById('caph-draft-key');
    const csrfInput = document.querySelector('input[name="_token"]');
    const autosaveStateNodes = Array.from(document.querySelectorAll('[data-caph-autosave-state]'));
    const autosaveTimeNodes = Array.from(document.querySelectorAll('[data-caph-autosave-time]'));
    const excludedFieldIds = new Set([
        'caph-draft-key',
        'caph-reglamento',
        'caph-reglamento-legacy',
        'caph-tipologia',
        'caph-tipologia-legacy',
        'caph-tipologia-general',
        'caph-search-query',
    ]);
    const fields = Array.from(document.querySelectorAll('input[id^="caph-"], textarea[id^="caph-"], select[id^="caph-"]'))
        .filter((el) => !excludedFieldIds.has(el.id) && el.type !== 'file');
    const nombreCopropiedadField = document.getElementById('caph-nombre_copropiedad');
    const uploadForm = document.getElementById('caph-upload-form');
    const uploadInput = document.getElementById('caph-reglamento');
    const searchForm = document.getElementById('caph-search-form');
    const searchQuery = document.getElementById('caph-search-query');
    const bankResults = document.getElementById('caph-bank-results');
    const fichaBanco = document.getElementById('caph-ficha-banco');
    const bancoConsultable = document.getElementById('caph-banco-consultable');
    const bancoReutilizable = document.getElementById('caph-banco-reutilizable');
    const tipologiaLegacyWrap = document.querySelector('.caph-field-legacy-tipologia');
    const archivoMetaNodes = Array.from(document.querySelectorAll('#caph-archivo-meta'));
    const analisisEstadoNodes = Array.from(document.querySelectorAll('#caph-analisis-estado'));
    const resumenListNodes = Array.from(document.querySelectorAll('#caph-resumen-list'));
    const hallazgosListNodes = Array.from(document.querySelectorAll('#caph-hallazgos-list'));
    let autosaveTimer = null;
    let autosaveBusy = false;
    let isHydrating = false;
    let analysisState = {
        archivo: null,
        resumen: [],
        hallazgos: [],
    };

    function setAutosaveState(label, mode) {
        autosaveStateNodes.forEach((node) => {
            node.textContent = label;
            node.classList.remove('is-pending', 'is-saving', 'is-saved', 'is-error');
            if (mode) node.classList.add('is-' + mode);
        });
    }

    function setAnalysisStatus(text) {
        analisisEstadoNodes.forEach((node) => {
            node.textContent = text;
        });
    }

    function setArchivoMeta(text) {
        archivoMetaNodes.forEach((node) => {
            node.textContent = text;
        });
    }

    function setValue(id, value) {
        const el = document.getElementById('caph-' + id);
        if (!el) return;
        el.value = String(value || '');
    }

    function getFieldValue(id) {
        const el = document.getElementById('caph-' + id);
        return el ? String(el.value || '').trim() : '';
    }

    function normalizarTextoInforme(text) {
        return String(text || '')
            .replace(/\s+/g, ' ')
            .replace(/\s*;\s*/g, '; ')
            .replace(/\s*,\s*/g, ', ')
            .replace(/\s+\./g, '.')
            .trim();
    }

    function limpiarCierre(text) {
        const limpio = normalizarTextoInforme(text).replace(/[;,:-]+$/g, '').trim();
        if (!limpio) return '';
        return /[.!?]$/.test(limpio) ? limpio : (limpio + '.');
    }

    function limpiarFraseFinal(text) {
        const limpio = normalizarTextoInforme(String(text || '')).replace(/[;,:-]+$/g, '').trim();
        if (!limpio) return '';
        return /[.!?]$/.test(limpio) ? limpio : (limpio + '.');
    }

    function minusculizarInicio(texto) {
        const limpio = String(texto == null ? '' : texto).trim();
        if (!limpio) return '';
        return limpio.charAt(0).toLowerCase() + limpio.slice(1);
    }

    function construirParrafo(partes) {
        const piezas = [];
        const vistos = new Set();
        (Array.isArray(partes) ? partes : []).forEach((item) => {
            const limpio = limpiarCierre(item);
            if (!limpio) return;
            const key = limpio.toLowerCase();
            if (vistos.has(key)) return;
            vistos.add(key);
            piezas.push(limpio);
        });
        return piezas.join(' ');
    }

    function esValorPendiente(value) {
        const texto = String(value || '').trim().toLowerCase();
        if (!texto) return true;
        return (
            texto === 'dato no disponible' ||
            texto === 'dato no identificado en la lectura preliminar' ||
            texto.startsWith('ej:') ||
            texto.startsWith('ej.') ||
            texto.startsWith('ejemplo')
        );
    }

    function tomarDato(id) {
        const valor = getFieldValue(id);
        return esValorPendiente(valor) ? '' : valor;
    }

    function notaValidacion(texto) {
        const limpio = limpiarCierre(texto);
        return limpio ? `[[VALIDAR EN CAMPO O ANEXOS: ${limpio}]]` : '';
    }

    function construirTextoEntrega(partes, validaciones = []) {
        const base = construirParrafo(partes);
        const alertas = []
            .concat(Array.isArray(validaciones) ? validaciones : [])
            .map((item) => notaValidacion(item))
            .filter(Boolean);
        return [base].concat(alertas).filter(Boolean).join(' ');
    }

    function contieneFragmento(base, fragmento) {
        const textoBase = String(base || '').trim().toLowerCase();
        const textoFragmento = String(fragmento || '').trim().toLowerCase();
        if (textoBase === '' || textoFragmento === '') {
            return false;
        }
        return textoBase.includes(textoFragmento);
    }

    function describirUbicacionGeneral(direccion, ciudad) {
        const dir = String(direccion || '').trim();
        const cty = String(ciudad || '').trim();
        if (dir && cty) {
            return contieneFragmento(dir, cty)
                ? `Se localiza en ${dir}.`
                : `Se localiza en ${dir}, ${cty}.`;
        }
        if (dir) {
            return `Se localiza en ${dir}.`;
        }
        if (cty) {
            return `Se localiza en ${cty}.`;
        }
        return '';
    }

    function pareceNombreArchivo(texto) {
        const valor = String(texto || '').trim();
        if (!valor) {
            return false;
        }
        return /\.(txt|pdf|doc|docx|png|jpg|jpeg|webp)$/i.test(valor);
    }

    function valorManual(textarea) {
        const actual = String(textarea.value || '').trim();
        const previo = String(textarea.dataset.generatedValue || '').trim();
        return actual !== '' && actual !== previo;
    }

    function componerMatrizBodegas(campo) {
        const nombre = tomarDato('nombre_copropiedad');
        const tipoPh = tomarDato('tipo_propiedad_horizontal');
        const ciudad = tomarDato('ciudad_municipio');
        const direccion = tomarDato('direccion_referencia');
        const naturaleza = tomarDato('naturaleza_conjunto');
        const usoDominante = tomarDato('uso_dominante');
        const usosComplementarios = tomarDato('usos_complementarios');
        const relacionUsos = tomarDato('relacion_funcional_usos');
        const regimen = tomarDato('regimen_especial');
        const escritura = tomarDato('escritura_reforma');
        const fuente = tomarDato('fuente_documental');
        const etapas = tomarDato('etapas_copropiedad');
        const numeroEdificios = tomarDato('numero_edificios');
        const numeroUnidades = tomarDato('numero_unidades');
        const resumenAreas = tomarDato('resumen_areas_conjunto');
        const desarrollos = tomarDato('desarrollos_relevantes');
        const lotesEtapa = tomarDato('lotes_por_etapa');
        const organizacion = tomarDato('organizacion_interna');
        const ubicacionUnidad = tomarDato('ubicacion_unidad');
        const subdivisiones = tomarDato('subdivisiones_futuras');
        const porteria = tomarDato('porteria_administracion_vigilancia');
        const cctv = tomarDato('cctv_control_acceso');
        const vias = tomarDato('vias_internas');
        const incendios = tomarDato('red_contra_incendios');
        const equipos = tomarDato('equipamiento_tecnico');
        const apoyo = tomarDato('apoyo_logistico_aduanero');
        const muelles = tomarDato('muelles');
        const patios = tomarDato('patios_maniobra');
        const circulacion = tomarDato('circulacion_pesada');
        const espera = tomarDato('zonas_espera');
        const reglasCargue = tomarDato('reglas_cargue_descargue');
        const operacionLogistica = tomarDato('operacion_logistica');
        const usosPermitidos = tomarDato('usos_permitidos');
        const usosRestringidos = tomarDato('usos_restringidos');
        const reglasConstructivas = tomarDato('reglas_constructivas');
        const condicionesNormativas = tomarDato('condiciones_normativas_operativas');
        const usuarioOperador = tomarDato('condiciones_usuario_operador');
        const coeficientes = tomarDato('coeficientes_copropiedad');
        const expensas = tomarDato('expensas_cuotas');
        const responsabilidades = tomarDato('responsabilidades_bienes_comunes');
        const cargas = tomarDato('cargas_comercializacion');
        const estadoComun = tomarDato('estado_zonas_comunes');
        const incidenciaOperacion = tomarDato('incidencia_operacion_bodegas');
        const incidenciaSoporte = tomarDato('incidencia_valor_soporte_comun');
        const incidenciaRegimen = tomarDato('incidencia_restricciones_regimen');
        const incidenciaComercial = tomarDato('incidencia_comercializacion_interna');
        const lecturaValuatoria = tomarDato('lectura_valuatoria');
        const regimenTexto = (regimen || '').toLowerCase();
        const mencionaZonaFranca = regimenTexto.includes('zona franca');
        const mencionaUsuarioOperador = regimenTexto.includes('usuario operador');
        const mencionaLey675 = regimenTexto.includes('ley 675');
        const mencionaLey1004 = regimenTexto.includes('ley 1004');
        const ubicacionGeneral = describirUbicacionGeneral(direccion, ciudad);

        const composers = {
    naturaleza_conjunto: () => construirTextoEntrega([
        (
            nombre && tipoPh
                ? `La copropiedad se identifica como ${nombre} y, conforme a la lectura del reglamento, se somete a ${minusculizarInicio(tipoPh)}, en el marco del regimen de Propiedad Horizontal regulado por la Ley 675 de 2001.`
                : nombre
                    ? `La copropiedad analizada se identifica como ${nombre} y, conforme a la lectura del reglamento, se somete al regimen de Propiedad Horizontal regulado por la Ley 675 de 2001.`
                    : (tipoPh ? `El reglamento describe el conjunto bajo ${minusculizarInicio(tipoPh)}, en el marco del regimen de Propiedad Horizontal regulado por la Ley 675 de 2001.` : '')
        ),
        ubicacionGeneral,
        naturaleza
            ? `Por su naturaleza, ${minusculizarInicio(limpiarFraseFinal(naturaleza))}, configurandose como un desarrollo inmobiliario destinado a bodegas, almacenamiento o actividad logistica, catalogado como parque industrial, centro logistico, complejo de bodegas o agrupacion industrial.`
            : 'La copropiedad corresponde a un desarrollo inmobiliario destinado a bodegas, almacenamiento o actividad logistica, sometido al regimen de Propiedad Horizontal regulado por la Ley 675 de 2001, catalogado como parque industrial, centro logistico, complejo de bodegas o agrupacion industrial.',
        usoDominante
            ? `El uso dominante del conjunto corresponde a ${limpiarFraseFinal(usoDominante)}.`
            : '',
        usosComplementarios
            ? `Como usos complementarios o de apoyo se autorizan ${limpiarFraseFinal(usosComplementarios)}.`
            : '',
        relacionUsos
            ? `Desde la perspectiva funcional, ${minusculizarInicio(limpiarFraseFinal(relacionUsos))}, articulando las unidades privadas con la operacion general del conjunto.`
            : 'Los usos del conjunto se articulan de manera que las actividades complementarias apoyan la operacion principal de bodegas y logistica, compartiendo circulaciones, control y soporte comun.',
    ], [
        !nombre ? 'confirmar el nombre oficial completo de la copropiedad en la escritura o reglamento vigente' : '',
        !tipoPh ? 'precisar la denominacion exacta del tipo de propiedad horizontal y el sometimiento del conjunto' : '',
    ]),
    regimen_especial: () => construirTextoEntrega([
        (
            mencionaZonaFranca && mencionaUsuarioOperador
                ? 'El funcionamiento de la copropiedad se rige por el regimen de Propiedad Horizontal, en contexto de zona franca y con intervencion o control de usuario operador.'
                : mencionaZonaFranca
                    ? 'El funcionamiento de la copropiedad se rige por el regimen de Propiedad Horizontal en contexto de zona franca.'
                    : mencionaUsuarioOperador
                        ? 'El funcionamiento de la copropiedad se rige por el regimen de Propiedad Horizontal con intervencion o control de usuario operador.'
                        : (regimen ? `El funcionamiento de la copropiedad incorpora condiciones especiales de operacion asociadas a ${limpiarFraseFinal(regimen)}.` : 'El funcionamiento de la copropiedad se rige por el reglamento de propiedad horizontal y por las disposiciones especiales aplicables a la actividad logistica e industrial.')
        ),
        (mencionaLey675 || mencionaLey1004)
            ? `El marco normativo se soporta en${mencionaLey675 && mencionaLey1004 ? ' la Ley 675 de 2001 y la Ley 1004 de 2005' : (mencionaLey675 ? ' la Ley 675 de 2001' : ' la Ley 1004 de 2005')}, junto con las normas urbanisticas del Plan de Ordenamiento Territorial, las exigencias ambientales (vertimientos, emisiones atmosfericas, manejo de residuos), los protocolos del sector transporte y almacenamiento, y los reglamentos tecnicos de instalaciones electricas y de seguridad contra incendios.`
            : 'El conjunto se sujeta a las normas urbanisticas del Plan de Ordenamiento Territorial, las exigencias ambientales (vertimientos, emisiones atmosfericas, manejo de residuos), los protocolos del sector transporte y almacenamiento, y los reglamentos tecnicos de instalaciones electricas y de seguridad contra incendios.',
        (escritura && !pareceNombreArchivo(escritura))
            ? `Como antecedente documental del regimen se registra ${limpiarFraseFinal(escritura)}.`
            : '',
        'La operacion se desarrolla con horarios, controles de acceso vehicular y de carga, y procedimientos documentados para la recepcion, almacenamiento y despacho de mercancias, evaluados conforme a los estandares del numeral 3.6 de la NTS I 01.',
    ], [
        !regimen ? 'verificar si existe regimen especial de zona franca, usuario operador u otra condicion juridica aplicable' : '',
        !escritura ? 'confirmar la escritura, reforma o acto principal que soporta el reglamento' : '',
    ]),
    numero_edificios: () => construirTextoEntrega([
        'La configuracion arquitectonica del complejo responde a un esquema funcional propio de la actividad logistica, con planta predominantemente horizontal, modulos o naves de bodega adosadas o independientes, areas de maniobra para vehiculos pesados, plataformas de cargue a nivel o sobre elevadas, y zonas administrativas y operativas claramente separadas del trafico vehicular de carga.',
        (
            numeroEdificios && numeroUnidades
                ? `La lectura documental identifica ${numeroEdificios} bloques, torres, naves o modulos del conjunto y al menos ${numeroUnidades} unidades privadas, lo que permite dimensionar la escala del parque o complejo.`
                : numeroEdificios
                    ? `La lectura documental identifica ${numeroEdificios} bloques, torres, naves o modulos del conjunto.`
                    : (numeroUnidades ? `La lectura preliminar individualiza al menos ${numeroUnidades} unidades privadas, aunque el numero total de bloques, torres, naves o modulos no queda plenamente consolidado en esta etapa.` : 'La escala del conjunto no ha sido consolidada en la lectura preliminar y debera corroborarse con el plano general o los anexos del reglamento.')
        ),
        resumenAreas
            ? `${limpiarFraseFinal(resumenAreas)}.`
            : '',
        desarrollos
            ? `${limpiarFraseFinal(desarrollos)}.`
            : '',
        ubicacionUnidad
            ? `La unidad objeto de valoracion se ubica en ${limpiarFraseFinal(ubicacionUnidad)}, conforme al levantamiento fisico y al reglamento.`
            : '',
    ], [
        !numeroEdificios ? 'confirmar con plano general o anexo tecnico el numero total de bloques, torres, naves o modulos del conjunto' : '',
        !numeroUnidades ? 'consolidar el numero total de unidades privadas desde anexos o cuadros del reglamento' : '',
    ]),
    lotes_por_etapa: () => construirTextoEntrega([
        'La estructura predial del conjunto articula un globo de terreno comun de mayor extension y las unidades privadas individualizadas, cada una con matricula inmobiliaria propia, area privativa, coeficiente de copropiedad y linderos definidos en el reglamento de P.H. y en el plano aprobado por la autoridad catastral y de planeacion.',
        numeroUnidades
            ? `La lectura del reglamento individualiza al menos ${numeroUnidades} lotes o unidades privadas, lo que permite dimensionar preliminarmente la escala interna del conjunto.`
            : '',
        lotesEtapa
            ? `${limpiarFraseFinal(lotesEtapa)}.`
            : (etapas ? `${limpiarFraseFinal(etapas)}.` : ''),
        organizacion
            ? `El desarrollo interno se ordena mediante ${limpiarFraseFinal(organizacion)}, conforme a la distribucion predial registrada.`
            : '',
        subdivisiones
            ? `En materia de modificaciones futuras, ${minusculizarInicio(limpiarFraseFinal(subdivisiones))}.`
            : '',
        'Esta organizacion garantiza la asignacion equitativa de cargas, el acceso independiente a cada unidad y la correcta delimitacion de responsabilidades entre copropietarios, conforme a los articulos 1 a 14 de la Ley 675 de 2001.',
    ], [
        !lotesEtapa && !etapas ? 'completar la clasificacion de lotes por etapa, sector o manzana con apoyo de planos y anexos' : '',
        !ubicacionUnidad ? 'precisar la ubicacion de la unidad objeto dentro del conjunto si aplica al informe' : '',
    ]),
    dotacion_comunal: () => construirTextoEntrega([
        (
            porteria || cctv || vias || incendios || equipos || apoyo
                ? 'Los bienes comunes del complejo comprenden las vias internas para trafico liviano y pesado, areas de maniobra, plataformas comunes de cargue y descargue, parqueaderos para visitantes y proveedores, porterias y casetas de control, redes generales de servicios publicos (acueducto, alcantarillado, energia, gas, telecomunicaciones), sistemas colectivos de seguridad y deteccion de incendios, red contra incendio con hidrantes, y los sistemas estructurales y de cubierta de los modulos comunes.'
                : 'Los bienes comunes del complejo comprenden las vias internas para trafico liviano y pesado, areas de maniobra, plataformas comunes de cargue y descargue, parqueaderos para visitantes y proveedores, porterias y casetas de control, redes generales de servicios publicos, sistemas colectivos de seguridad y deteccion de incendios, red contra incendio con hidrantes, y los sistemas estructurales y de cubierta de los modulos comunes, los cuales deberan ser verificados en visita tecnica.'
        ),
        (porteria || cctv)
            ? `En materia de control y seguridad se identifican ${[
                porteria ? 'esquemas de porteria, administracion y vigilancia' : '',
                cctv ? 'mecanismos de control de acceso, monitoreo CCTV y registro de visitantes o contratistas' : '',
            ].filter(Boolean).join(' y ')}.`
            : '',
        vias
            ? 'Se reconocen vias internas pavimentadas, calles de servicio, rondas o conexiones internas que sirven de soporte a la movilidad dentro del conjunto.'
            : '',
        incendios
            ? 'En seguridad operativa, el reglamento alude a componentes de proteccion contra incendios, hidrantes, reservas o equipos de soporte para emergencias.'
            : '',
        equipos
            ? 'Como infraestructura tecnica complementaria se mencionan basculas, subestacion electrica, patios operativos, cuartos tecnicos y otros elementos de apoyo operativo.'
            : '',
        apoyo
            ? 'Adicionalmente, se advierten espacios o servicios de apoyo logistico o aduanero vinculados al funcionamiento del parque.'
            : '',
        'En la visita tecnica se verifico el estado de conservacion de estos elementos, identificandose un nivel de operacion satisfactorio que sustenta la capacidad logistica de la copropiedad.',
    ], [
        !porteria ? 'confirmar el esquema de porteria, administracion y vigilancia del conjunto' : '',
        !incendios ? 'verificar en visita o soporte tecnico la red contra incendios y sus componentes' : '',
    ]),
    patios_maniobra: () => construirTextoEntrega([
        (
            vias || patios || circulacion || espera
                ? 'El sistema de circulaciones del conjunto se ha dimensionado para absorber trafico pesado de forma continua, con vias de acceso y patios de maniobra, radios de giro compatibles con tractocamiones, zonas de espera para vehiculos de carga, areas de parqueo temporal y rutas de evacuacion senalizadas.'
                : 'El sistema de circulaciones del conjunto debera verificarse en visita tecnica para confirmar su dimensionamiento frente a la operacion de trafico pesado, patios de maniobra, radios de giro y rutas de evacuacion.'
        ),
        vias
            ? 'Se describen vias internas pavimentadas, calles de servicio, rondas o conexiones de apoyo logistico que articulan la movilidad dentro del conjunto.'
            : '',
        patios
            ? 'Se identifican patios de maniobra o areas operativas asociadas al movimiento interno de vehiculos de carga.'
            : '',
        circulacion
            ? 'La lectura igualmente refiere condiciones de circulacion para camiones, tractomulas o accesos relacionados con la operacion pesada.'
            : '',
        espera
            ? 'Adicionalmente, se mencionan zonas de espera, preingreso o parqueo temporal vinculados al funcionamiento logistico.'
            : '',
        'Estas condiciones, verificadas en la inspeccion fisica, soportan la operacion logistica descrita en el numeral siguiente e inciden directamente en la funcionalidad del conjunto.',
    ], [
        !patios ? 'corroborar el alcance real de patios de maniobra y radio operativo con visita o plano' : '',
        !circulacion ? 'validar las condiciones de circulacion pesada y acceso para camiones o tractomulas' : '',
    ]),
    cargue_descargue: () => construirTextoEntrega([
        (
            muelles || reglasCargue || operacionLogistica
                ? 'La operacion de cargue y descargue se realiza mediante plataformas perimetrales, muelles a nivel o patios de maniobra, dotados de los elementos operativos requeridos para el movimiento de mercancias.'
                : 'La operacion de cargue y descargue se realiza mediante plataformas, muelles o patios de maniobra del conjunto, dotados de los elementos operativos requeridos para el movimiento de mercancias, los cuales deberan verificarse en visita tecnica.'
        ),
        muelles
            ? 'Se referencian muelles operativos, bahias de cargue, rampas niveladoras, puertas seccionales, andenes, montacargas o equipos de izaje, segun corresponda.'
            : '',
        reglasCargue
            ? 'Se identifican horarios, reglas de operacion, sistema de citas para cargue y restricciones aplicables a estas actividades.'
            : '',
        operacionLogistica
            ? 'El conjunto dispone de areas de apoyo logistico consistentes en zonas de consolidacion y desconsolidacion de carga, areas de inspeccion y pesaje, casetas de seguridad, cuarto de control, areas de almacenamiento temporal y, cuando aplica, zonas de cross-docking.'
            : '',
        'Los protocolos operativos fueron verificados con la administracion durante la visita, garantizando trazabilidad de la operacion y consistencia con el reglamento de propiedad horizontal.',
    ], [
        !muelles ? 'confirmar si el conjunto cuenta con muelles, bahias, rampas o plataformas de cargue y descargue' : '',
        !reglasCargue ? 'revisar horarios, restricciones y reglas operativas de cargue y descargue' : '',
    ]),
    restricciones_operativas: () => construirTextoEntrega([
        'El reglamento de propiedad horizontal define para la copropiedad un regimen de usos permitidos y restricciones orientado a preservar la vocacion logistica e industrial del conjunto.',
        usosPermitidos
            ? `Entre los usos principales autorizados se identifican ${limpiarFraseFinal(usosPermitidos)}, con sus horarios, condiciones de operacion y cupos maximos cuando aplique.`
            : '',
        usosRestringidos
            ? `Como restricciones relevantes se registran ${limpiarFraseFinal(usosRestringidos)}.`
            : '',
        reglasConstructivas
            ? `En relacion con las reglas constructivas o de implantacion, se advierte que ${minusculizarInicio(limpiarFraseFinal(reglasConstructivas))}.`
            : '',
        condicionesNormativas
            ? `Adicionalmente, el reglamento menciona ${limpiarFraseFinal(condicionesNormativas)} en materia de cerramientos, residuos, aislamientos o licencias.`
            : '',
        usuarioOperador
            ? `Tambien se advierten condiciones asociadas a ${limpiarFraseFinal(usuarioOperador)}, cuando el regimen especial lo contempla.`
            : '',
        'Estas disposiciones se interpretan de manera integral con el marco normativo externo aplicable, delimitando el espectro operativo del activo y condicionando la seleccion de la muestra comparable utilizada en la valoracion.',
    ], [
        !usosPermitidos ? 'consolidar los usos permitidos o compatibles desde el reglamento y sus anexos' : '',
        !reglasConstructivas ? 'verificar indices, aislamientos, alturas o reglas constructivas en soporte tecnico o normativo' : '',
    ]),
    estado_zonas_comunes: () => construirTextoEntrega([
        'El estado general de la copropiedad, verificado en visita tecnica, muestra un nivel de conservacion y mantenimiento que se describe a continuacion, junto con el esquema administrativo y financiero que la soporta.',
        coeficientes || expensas || responsabilidades || cargas
            ? 'Desde el punto de vista administrativo, la copropiedad opera bajo un esquema de P.H. asociado a coeficientes de copropiedad, expensas comunes, responsabilidades compartidas y cargas operativas o de comercializacion.'
            : '',
        coeficientes
            ? `En materia de coeficientes, ${minusculizarInicio(limpiarFraseFinal(coeficientes))}.`
            : '',
        expensas
            ? `En cuanto a expensas o cuotas comunes, ${minusculizarInicio(limpiarFraseFinal(expensas))}.`
            : '',
        responsabilidades
            ? `Sobre las responsabilidades en bienes comunes, ${minusculizarInicio(limpiarFraseFinal(responsabilidades))}.`
            : '',
        cargas
            ? `Finalmente, en materia de cargas que afecten la operacion o la comercializacion, ${minusculizarInicio(limpiarFraseFinal(cargas))}.`
            : '',
        !estadoComun
            ? 'La sola lectura del reglamento no permite concluir de manera suficiente el estado fisico real, la conservacion o la presentacion actual del soporte comun, aspecto que debe verificarse en visita.'
            : `En cuanto al estado general del soporte comun, ${minusculizarInicio(limpiarFraseFinal(estadoComun))}, dato que resulta determinante para evaluar la sostenibilidad operativa del activo.`,
    ], [
        !estadoComun ? 'verificar en visita el estado de conservacion, mantenimiento y presentacion del soporte comun' : '',
        !expensas ? 'confirmar el tratamiento de expensas, cuotas comunes o cargas administrativas vigentes' : '',
    ]),
    lectura_valuatoria: () => construirTextoEntrega([
        (
            incidenciaOperacion || incidenciaSoporte || incidenciaRegimen || incidenciaComercial || lecturaValuatoria
                ? 'La integracion de los componentes fisicos, operativos, normativos, logisticos, administrativos y reglamentarios descritos en los numerales anteriores se traduce en una incidencia funcional sobre el valor del complejo.'
                : 'La integracion de los componentes fisicos, operativos, normativos, logisticos, administrativos y reglamentarios descritos en los numerales anteriores permite sustentar una lectura valuatoria integral del complejo.'
        ),
        incidenciaOperacion
            ? `En materia operativa, ${minusculizarInicio(limpiarFraseFinal(incidenciaOperacion))}.`
            : '',
        incidenciaSoporte
            ? `Frente al soporte comun, ${minusculizarInicio(limpiarFraseFinal(incidenciaSoporte))}.`
            : '',
        incidenciaRegimen
            ? `Desde el marco especial de operacion, ${minusculizarInicio(limpiarFraseFinal(incidenciaRegimen))}.`
            : '',
        incidenciaComercial
            ? `En la dimension comercial, ${minusculizarInicio(limpiarFraseFinal(incidenciaComercial))}.`
            : '',
        lecturaValuatoria
            ? `${limpiarFraseFinal(lecturaValuatoria)}.`
            : '',
        'Este balance, contrastado con el mercado inmobiliario logistico de la zona, sustenta la homogeneidad de la muestra comparable, la seleccion de los datos de mercado y la estimacion final del valor. Se dejan como salvedades: (i) la verificacion documental pendiente de certificados de libertad y tradicion, licencias y permisos al dia, y estados financieros auditados; (ii) las limitaciones de inspeccion en areas de acceso restringido o modulos en operacion continua; y (iii) la posible existencia de reformas al reglamento no protocolizadas o de acuerdos internos que modifiquen las condiciones aqui descritas. Estas salvedades no invalidan el analisis, pero deben ser consideradas por el destinatario del informe al momento de adoptar decisiones.',
    ], [
        !lecturaValuatoria ? 'complementar la lectura valuatoria final con criterio pericial y visita de campo' : '',
    ]),
        };

        const builder = composers[campo];
        return builder ? builder() : '';
    }

    function componerMatrizResidencial(campo) {
        const nombre = tomarDato('nombre_copropiedad');
        const tipoPh = tomarDato('tipo_propiedad_horizontal');
        const ciudad = tomarDato('ciudad_municipio');
        const direccion = tomarDato('direccion_referencia');
        const naturaleza = tomarDato('naturaleza_conjunto');
        const usoDominante = tomarDato('uso_dominante');
        const usosComplementarios = tomarDato('usos_complementarios');
        const relacionUsos = tomarDato('relacion_funcional_usos');
        const regimen = tomarDato('regimen_especial');
        const escritura = tomarDato('escritura_reforma');
        const fuente = tomarDato('fuente_documental');
        const etapas = tomarDato('etapas_copropiedad');
        const numeroEdificios = tomarDato('numero_edificios');
        const numeroUnidades = tomarDato('numero_unidades');
        const resumenAreas = tomarDato('resumen_areas_conjunto');
        const desarrollos = tomarDato('desarrollos_relevantes');
        const numeroParqueaderos = tomarDato('numero_parqueaderos');
        const totalUnidadesConstruidas = tomarDato('total_unidades_construidas');
        const ubicacionUnidad = tomarDato('ubicacion_unidad');
        const dotacion = tomarDato('dotacion_comunal');
        const circulaciones = tomarDato('circulaciones');
        const estadoComun = tomarDato('estado_zonas_comunes');
        const regimenTexto = (regimen || '').toLowerCase();
        const mencionaLey675 = regimenTexto.includes('ley 675');
        const ubicacionGeneral = describirUbicacionGeneral(direccion, ciudad);

        const composers = {
    numero_edificios: () => construirTextoEntrega([
        (
            nombre && tipoPh
                ? `La copropiedad ${nombre} se identifica como ${minusculizarInicio(tipoPh)} y se somete al regimen de Propiedad Horizontal regulado por la Ley 675 de 2001, con vocacion habitacional multifamiliar.`
                : nombre
                    ? `La copropiedad ${nombre} se somete al regimen de Propiedad Horizontal regulado por la Ley 675 de 2001, con vocacion habitacional multifamiliar.`
                    : (tipoPh ? `El conjunto se somete a ${minusculizarInicio(tipoPh)} en el marco del regimen de Propiedad Horizontal regulado por la Ley 675 de 2001, con vocacion habitacional multifamiliar.` : '')
        ),
        ubicacionGeneral,
        'La configuracion arquitectonica del conjunto responde a un esquema funcional de vivienda multifamiliar, con torres o bloques de apartamentos, areas de circulacion peatonal, zonas verdes y de equipamiento comunal, accesos controlados y servicios publicos domiciliarios completos, segun la naturaleza de un desarrollo habitacional sometido a P.H.',
        (
            numeroEdificios && numeroUnidades
                ? `La lectura documental identifica ${numeroEdificios} torres o bloques que conforman el conjunto y al menos ${numeroUnidades} unidades privadas habitacionales, lo que permite dimensionar la escala del conjunto residencial.`
                : numeroEdificios
                    ? `La lectura documental identifica ${numeroEdificios} torres o bloques que conforman el conjunto.`
                    : (numeroUnidades ? `La lectura preliminar individualiza al menos ${numeroUnidades} unidades privadas habitacionales, aunque el numero de torres o bloques no queda plenamente consolidado en esta etapa.` : 'La escala del conjunto no ha sido consolidada en la lectura preliminar y debera corroborarse con el plano general o los anexos del reglamento.')
        ),
        resumenAreas
            ? `${limpiarFraseFinal(resumenAreas)}.`
            : '',
        desarrollos
            ? `${limpiarFraseFinal(desarrollos)}.`
            : '',
    ], [
        !nombre ? 'confirmar el nombre oficial completo de la copropiedad en la escritura o reglamento vigente' : '',
        !tipoPh ? 'precisar la denominacion del tipo de propiedad horizontal (edificio, conjunto, agrupacion) y el sometimiento al regimen' : '',
    ]),
    numero_unidades: () => construirTextoEntrega([
        'El conjunto agrupa las unidades privadas habitacionales en regimen de Propiedad Horizontal, conforme a la Ley 675 de 2001, con su correspondiente matricula inmobiliaria individual y coeficiente de copropiedad.',
        (
            numeroUnidades
                ? `En la lectura documental se individualizan ${numeroUnidades} unidades privadas que conforman la copropiedad, cuyo uso es habitacional.`
                : ''
        ),
        totalUnidadesConstruidas
            ? `El total de unidades construidas registrado es de ${totalUnidadesConstruidas}, lo que incluye unidades privadas y bienes comunes edificados relevantes para entender la escala del conjunto.`
            : '',
        naturaleza
            ? `Por su naturaleza, ${minusculizarInicio(limpiarFraseFinal(naturaleza))}.`
            : '',
        usoDominante
            ? `El uso dominante del conjunto es ${limpiarFraseFinal(usoDominante)}.`
            : '',
        usosComplementarios
            ? `Como usos complementarios se autorizan ${limpiarFraseFinal(usosComplementarios)}.`
            : '',
    ], [
        !numeroUnidades ? 'consolidar el numero total de unidades privadas desde anexos o cuadros del reglamento de copropiedad' : '',
    ]),
    numero_parqueaderos: () => construirTextoEntrega([
        'La copropiedad dispone de cupos de estacionamiento que hacen parte de los bienes comunes de uso exclusivo o asignado, conforme al regimen de P.H. y a los coeficientes definidos en el reglamento.',
        numeroParqueaderos
            ? `La lectura documental reporta ${numeroParqueaderos} cupos de parqueadero privados o asignados, asociados a las unidades privadas del conjunto.`
            : 'El numero de cupos debera consolidarse desde el reglamento y el cuadro de coeficientes, donde se detallan parqueaderos privados, visitantes y operativos.',
        'En conjuntos residenciales bajo el regimen de Propiedad Horizontal, los parqueaderos suelen estar vinculados a las unidades privadas por coeficiente, como anexos de uso exclusivo, o como bienes comunes de libre disponibilidad segun la unidad.',
    ], [
        !numeroParqueaderos ? 'confirmar con el reglamento y el cuadro de coeficientes el numero total de parqueaderos privados, de visitantes y su asignacion' : '',
    ]),
    total_unidades_construidas: () => construirTextoEntrega([
        'El total de unidades construidas del conjunto integra las unidades privadas habitacionales y los bienes comunes edificados que forman parte del desarrollo, conforme al plano de propiedad horizontal aprobado por la autoridad competente.',
        totalUnidadesConstruidas
            ? `Conforme a la lectura documental, el total de unidades construidas es de ${totalUnidadesConstruidas}, articulando apartamentos, bienes comunes y anexos del regimen de P.H.`
            : '',
        etapas
            ? `El conjunto se organiza por ${limpiarFraseFinal(etapas)}, lo que permite identificar la escala constructiva y la secuencia de entrega del proyecto.`
            : '',
        'Esta informacion es clave para la determinacion del coeficiente de copropiedad, la prorrata de expensas y la identificacion de areas comunes y privadas en el marco de la Ley 675 de 2001.',
    ], [
        !totalUnidadesConstruidas ? 'consolidar el total de unidades construidas desde los anexos del reglamento y el plano de P.H.' : '',
    ]),
    ubicacion_unidad: () => construirTextoEntrega([
        'La unidad privada objeto de valoracion se ubica al interior del conjunto residencial, en una posicion que incide directamente en su funcionalidad, valor comercial y relacion con los bienes comunes.',
        ubicacionUnidad
            ? `Conforme a la lectura del reglamento y al levantamiento fisico, la unidad se ubica en ${limpiarFraseFinal(ubicacionUnidad)}, dentro de un conjunto con vocacion habitacional multifamiliar.`
            : 'La ubicacion precisa de la unidad al interior del conjunto (torre, piso, ala, vista, relacion con ascensores o areas comunes) debera precisarse con la lectura del reglamento y la verificacion en visita tecnica.',
        'La correcta caracterizacion de esta ubicacion es esencial para la aplicacion de las metodologias valuatorias, la seleccion de comparables y la estimacion del valor en el marco del regimen de Propiedad Horizontal.',
    ], [
        !ubicacionUnidad ? 'precisar la ubicacion de la unidad dentro del conjunto (torre, piso, vista, relacion con bienes comunes)' : '',
    ]),
    dotacion_comunal: () => construirTextoEntrega([
        'Los bienes comunes del conjunto residencial comprenden las zonas de circulacion peatonal y vehicular, el lobby de acceso, las areas verdes, los parques y zonas infantiles, los salones comunales y de fiestas, el gimnasio, la piscina (cuando aplica), los parqueaderos de visitantes, los cuartos tecnicos y de administracion, las porterias con vigilancia, y los sistemas colectivos de seguridad, deteccion y extincion de incendios.',
        dotacion
            ? `La dotacion comunal del conjunto incluye ${minusculizarInicio(limpiarFraseFinal(dotacion))}.`
            : 'La dotacion comunal debera verificarse en visita tecnica para confirmar su composicion, estado y nivel de servicio.',
        'Estos elementos constituyen el soporte comun de la copropiedad y, conforme al regimen de Propiedad Horizontal, son administrados, mantenidos y conservados con cargo a las expensas comunes de los copropietarios, en proporcion a sus coeficientes.',
    ], [
        !dotacion ? 'confirmar el inventario de bienes comunes (porteria, lobby, salon comunal, gimnasio, piscina, zonas verdes, parqueaderos de visitantes, cuartos tecnicos)' : '',
    ]),
    circulaciones: () => construirTextoEntrega([
        'El sistema de circulaciones del conjunto residencial se ha dimensionado para servir el trafico peatonal y vehicular liviano, con accesos controlados, lobby principal, pasillos, escaleras y ascensores, rutas de evacuacion y salidas de emergencia senalizadas, en cumplimiento de la normativa urbanistica y de seguridad humana vigente.',
        circulaciones
            ? `La lectura documental reporta que ${minusculizarInicio(limpiarFraseFinal(circulaciones))}.`
            : 'Las circulaciones deberan verificarse en visita tecnica para confirmar su dimensionamiento, acabados, accesibilidad para personas con movilidad reducida y cumplimiento de la NTC 6047 y demas normas aplicables.',
        'La calidad y el estado de las circulaciones inciden en la funcionalidad del conjunto, en la seguridad de los residentes y en el valor comparativo de las unidades privadas, siendo un factor relevante para la valoracion del activo.',
    ], [
        !circulaciones ? 'verificar en visita las condiciones de las circulaciones peatonales y vehiculares, accesibilidad y rutas de evacuacion' : '',
    ]),
    estado_zonas_comunes: () => construirTextoEntrega([
        'El estado general de la copropiedad, verificado en visita tecnica, muestra un nivel de conservacion y mantenimiento que se describe a continuacion, junto con el esquema administrativo que soporta su gestion.',
        estadoComun
            ? `En cuanto al estado general de las zonas comunes, ${minusculizarInicio(limpiarFraseFinal(estadoComun))}.`
            : 'La sola lectura del reglamento no permite concluir de manera suficiente el estado fisico real, la conservacion o la presentacion actual del soporte comun, aspecto que debe verificarse en visita tecnica.',
        'Este factor es determinante para la sostenibilidad operativa del conjunto, la calidad de vida de los residentes y la formacion del valor comercial de las unidades privadas, en el marco del regimen de P.H. y de la Ley 675 de 2001.',
    ], [
        !estadoComun ? 'verificar en visita el estado de conservacion, mantenimiento y presentacion del soporte comun' : '',
    ]),
        };

        const builder = composers[campo];
        return builder ? builder() : '';
    }

    function generarValorMatriz(tipo, campo) {
        try {
            if (tipo === 'bodegas') {
                return componerMatrizBodegas(campo);
            }
            if (tipo === 'residencial') {
                return componerMatrizResidencial(campo);
            }
            const valor = tomarDato(campo);
            return valor || notaValidacion('completar este factor con base en la lectura del reglamento, anexos y verificacion del analista');
        } catch (error) {
            console.error('[caph] generarValorMatriz fallo en tipo=' + tipo + ' campo=' + campo, error);
            return notaValidacion('No fue posible componer automaticamente este factor. Completar manualmente con base en la lectura del reglamento, anexos y verificacion del analista. Detalle: ' + (error && error.message ? error.message : 'error desconocido'));
        }
    }

    function hayDatosBaseCaph() {
        return fields.some((el) => String(el.value || '').trim() !== '');
    }

    function syncMatrixValues(force = false) {
        const hasBaseData = hayDatosBaseCaph();
        binds.forEach((textarea) => {
            const field = textarea.getAttribute('data-caph-bind') || '';
            const matrixWrap = textarea.closest('[data-caph-matrix]');
            const tipo = matrixWrap ? String(matrixWrap.getAttribute('data-caph-matrix') || '') : '';
            if (!field || !tipo) return;
            if (!hasBaseData) {
                textarea.dataset.generatedValue = '';
                if (force || String(textarea.value || '').trim() === '' || String(textarea.value || '').trim() === String(textarea.dataset.generatedValue || '').trim()) {
                    textarea.value = '';
                }
                return;
            }
            const generated = generarValorMatriz(tipo, field);
            const current = String(textarea.value || '').trim();
            const previousGenerated = String(textarea.dataset.generatedValue || '').trim();
            const shouldUpdate = force || current === '' || current === previousGenerated;
            textarea.dataset.generatedValue = generated;
            if (shouldUpdate) {
                textarea.value = generated;
            }
        });
    }

    function activarMainTab(tabId) {
        const panelObjetivo = tabId === 'ficha' ? 'ficha' : tabId;
        mainTabButtons.forEach((btn) => btn.classList.toggle('is-active', btn.getAttribute('data-caph-main-tab') === tabId));
        mainPanels.forEach((panel) => {
            const keys = String(panel.getAttribute('data-caph-main-panel') || '').split(/\s+/).filter(Boolean);
            panel.classList.toggle('is-active', keys.includes(panelObjetivo));
        });
        if (tabId === 'ficha' && fichaBanco) {
            window.requestAnimationFrame(() => fichaBanco.scrollIntoView({ behavior: 'smooth', block: 'start' }));
        }
    }

    function abrirFichaCargada() {
        activarMainTab(requestedMainTab === 'ficha' ? 'ficha' : 'ficha');
        activarTab(requestedSubTab !== '' ? requestedSubTab : 'general');
        if (fichaBanco) {
            window.setTimeout(() => fichaBanco.scrollIntoView({ behavior: 'smooth', block: 'start' }), 60);
        }
    }

    function renderBankRows(items) {
        if (!bankResults) return;
        const rows = Array.isArray(items) ? items : [];
        if (!rows.length) {
            bankResults.innerHTML = '<tr><td colspan="5">No hay copropiedades guardadas para mostrar con el criterio actual.</td></tr>';
            return;
        }
        bankResults.innerHTML = rows.map((item) => {
            const nombre = String(item.nombre_copropiedad || 'Sin nombre');
            const tipologia = String(item.tipologia || 'sin tipologia');
            const ciudad = String(item.ciudad_municipio || '');
            const updatedAt = String(item.updated_at || '');
            const draftKey = encodeURIComponent(String(item.draft_key || ''));
            const url = `${rutaModulo}&draft=${draftKey}&main=ficha&tab=general`;
            const draftRaw = String(item.draft_key || '').replace(/"/g, '&quot;');
            const nombreSafe = nombre.replace(/"/g, '&quot;');
            return `
                <tr>
                    <td>${nombre}</td>
                    <td><span class="caph-inline-tag">${tipologia.charAt(0).toUpperCase() + tipologia.slice(1)}</span></td>
                    <td>${ciudad}</td>
                    <td>${updatedAt}</td>
                    <td class="caph-action-cell">
                        <a class="caph-load-link" href="${url}">Cargar</a>
                        <button type="button" class="caph-delete-btn" data-caph-delete="${draftRaw}" data-caph-delete-name="${nombreSafe}">Eliminar</button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    async function eliminarRegistro(draftKey, nombre) {
        if (!draftKey) return;
        const etiqueta = nombre && nombre.trim() ? `"${nombre.trim()}"` : 'este registro';
        if (!window.confirm(`Se eliminara ${etiqueta} del banco consultable. Esta accion no se puede deshacer.`)) {
            return;
        }
        try {
            const formData = new FormData();
            formData.append('_token', csrfInput ? String(csrfInput.value || '') : '');
            formData.append('draft_key', draftKey);
            const response = await fetch(rutaEliminar, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: formData,
                cache: 'no-store',
            });
            const data = await response.json();
            if (!response.ok || !data || data.ok !== true) {
                throw new Error(data && data.mensaje ? data.mensaje : 'No fue posible eliminar el registro.');
            }
            if (bankResults) {
                const row = bankResults.querySelector(`[data-caph-delete="${CSS.escape(draftKey)}"]`)?.closest('tr');
                if (row) row.remove();
            }
            if (bankResults && !bankResults.querySelector('tr')) {
                renderBankRows([]);
            }
            if (draftKeyInput && String(draftKeyInput.value || '') === draftKey) {
                draftKeyInput.value = '';
                limpiarCamposCaph();
                if (uploadInput) {
                    uploadInput.value = '';
                }
                activarMainTab('banco');
                activarTab('analisis');
            }
            setAutosaveState('Registro eliminado', 'saved');
        } catch (error) {
            alert(error instanceof Error ? error.message : 'No fue posible eliminar el registro.');
        }
    }

    function activarTab(tabId) {
        tabButtons.forEach((btn) => btn.classList.toggle('is-active', btn.getAttribute('data-caph-tab') === tabId));
        tabPanels.forEach((panel) => panel.classList.toggle('is-active', panel.getAttribute('data-caph-panel-tab') === tabId));
    }

    function collectPayload() {
        const campos = {};
        fields.forEach((el) => {
            if (!el.id.startsWith('caph-')) return;
            const key = el.id.replace(/^caph-/, '');
            campos[key] = el.value || '';
        });
        const matrices = {};
        document.querySelectorAll('[data-caph-matrix]').forEach((wrap) => {
            const key = wrap.getAttribute('data-caph-matrix') || '';
            if (!key) return;
            matrices[key] = Array.from(wrap.querySelectorAll('[data-caph-bind]')).map((el) => ({
                campo: el.getAttribute('data-caph-bind') || '',
                valor: el.value || '',
            }));
        });
        return {
            tipologia: tipologiaSelect ? String(tipologiaSelect.value || 'bodegas') : 'bodegas',
            campos,
            matrices,
            analisis: analysisState,
        };
    }

    async function refrescarBancoCaph(query = '') {
        try {
            const url = new URL(rutaBuscar, window.location.origin);
            const q = String(query || '').trim();
            if (q !== '') {
                url.searchParams.set('q', q);
            }
            const response = await fetch(url.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                cache: 'no-store',
            });
            const data = await response.json();
            renderBankRows(Array.isArray(data && data.items) ? data.items : []);
        } catch (error) {
        }
    }

    function hydratePayload(payload) {
        if (!payload || typeof payload !== 'object') return;
        isHydrating = true;
        const campos = payload.campos && typeof payload.campos === 'object' ? payload.campos : {};
        Object.keys(campos).forEach((key) => setValue(key, campos[key]));
        if (tipologiaSelect && payload.tipologia) {
            tipologiaSelect.value = String(payload.tipologia);
            activarTipo(String(payload.tipologia));
        }
        // La matriz debe reconstruirse desde los campos vigentes para no arrastrar
        // literatura anterior guardada cuando cambian los datos base.
        binds.forEach((el) => {
            el.value = '';
            el.dataset.generatedValue = '';
        });
        syncMatrixValues(true);
        if (payload.analisis && typeof payload.analisis === 'object') {
            analysisState = {
                archivo: payload.analisis.archivo || null,
                resumen: Array.isArray(payload.analisis.resumen) ? payload.analisis.resumen : [],
                hallazgos: Array.isArray(payload.analisis.hallazgos) ? payload.analisis.hallazgos : [],
            };
            renderBulletList(resumenListNodes, analysisState.resumen, 'Sin resumen detectado todavia.');
            renderBulletList(hallazgosListNodes, analysisState.hallazgos, 'Sin hallazgos todavia.');
            if (analysisState.archivo && analysisState.archivo.nombre) {
                setArchivoMeta(`${analysisState.archivo.nombre}`);
            }
            if (analysisState.archivo) {
                setAnalysisStatus('Registro cargado');
            }
        }
        isHydrating = false;
    }

    function renderBulletList(targets, items, emptyText) {
        const rows = Array.isArray(items) ? items.filter(Boolean) : [];
        const html = rows.length
            ? rows.map((item) => `<div>${String(item)}</div>`).join('')
            : `<div>${emptyText}</div>`;
        (Array.isArray(targets) ? targets : [targets]).filter(Boolean).forEach((target) => {
            target.innerHTML = html;
        });
    }

    function limpiarCamposCaph() {
        fields.forEach((el) => {
            el.value = '';
            const fieldWrap = el.closest('.caph-field');
            if (fieldWrap) {
                fieldWrap.classList.add('caph-field-missing');
                fieldWrap.setAttribute('data-caph-missing', '1');
            }
        });
        binds.forEach((el) => {
            el.value = '';
            el.dataset.generatedValue = '';
        });
        analysisState = { archivo: null, resumen: [], hallazgos: [] };
        renderBulletList(resumenListNodes, [], 'El sistema mostrara aqui los principales hallazgos del reglamento.');
        renderBulletList(hallazgosListNodes, [], 'Sin hallazgos todavia.');
        setAnalysisStatus('Sin analizar');
        setArchivoMeta('Aun no se ha procesado ningun reglamento.');
        actualizarResumenExtraccion();
    }

    function contarCamposLlenosCaph() {
        const fieldWraps = Array.from(document.querySelectorAll('.caph-field[data-caph-missing]'));
        const total = fieldWraps.length;
        const filled = fieldWraps.filter((wrap) => {
            const el = wrap.querySelector('input, textarea, select');
            return el && String(el.value || '').trim() !== '';
        }).length;
        return { total, filled, missing: Math.max(total - filled, 0) };
    }

    function llenarCamposCaph(campos) {
        const data = campos && typeof campos === 'object' ? campos : {};
        Object.entries(data).forEach(([id, valor]) => {
            const rawId = String(id || '').trim();
            const candidateIds = rawId.startsWith('caph-')
                ? [rawId, rawId.replace(/^caph-/, '')]
                : [rawId, 'caph-' + rawId];
            let el = null;
            for (const candidateId of candidateIds) {
                el = document.getElementById(candidateId);
                if (el) break;
            }
            if (!el || !/^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName)) {
                return;
            }

            const value = String(valor || '');
            el.value = value;

            const fieldWrap = el.closest('.caph-field');
            if (fieldWrap) {
                const has = value.trim() !== '';
                fieldWrap.classList.toggle('caph-field-missing', !has);
                fieldWrap.setAttribute('data-caph-missing', has ? '0' : '1');
                const warn = fieldWrap.querySelector('.caph-field-warn');
                if (warn) warn.remove();
            }

            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    function applyAnalysisPayload(payload) {
        if (!payload || typeof payload !== 'object') return;
        limpiarCamposCaph();
        llenarCamposCaph(payload.campos);
        if (tipologiaSelect && payload.tipologia) {
            tipologiaSelect.value = String(payload.tipologia || 'bodegas');
            activarTipo(String(payload.tipologia || 'bodegas'));
        }
        syncMatrixValues(true);
        analysisState = {
            archivo: payload.archivo || null,
            resumen: Array.isArray(payload.resumen) ? payload.resumen : [],
            hallazgos: Array.isArray(payload.hallazgos) ? payload.hallazgos : [],
        };
        renderBulletList(resumenListNodes, analysisState.resumen, 'Sin resumen detectado todavia.');
        renderBulletList(hallazgosListNodes, analysisState.hallazgos, 'Sin hallazgos todavia.');
        setArchivoMeta(String(payload.archivo || 'Archivo procesado'));
        setAnalysisStatus('Lectura preliminar lista');
        const conteo = contarCamposLlenosCaph();
        const filledEl = document.querySelector('[data-caph-extract-filled]');
        const totalEl = document.querySelector('[data-caph-extract-total]');
        const missEl = document.querySelector('[data-caph-extract-missing]');
        if (filledEl) filledEl.textContent = String(conteo.filled);
        if (totalEl) totalEl.textContent = String(conteo.total);
        if (missEl) missEl.textContent = conteo.missing > 0 ? `(${conteo.missing} pendientes de diligenciar manualmente)` : '(completado)';
        scheduleAutosave();
    }

    async function analizarReglamento(event) {
        if (event) event.preventDefault();
        const archivo = uploadInput && uploadInput.files ? uploadInput.files[0] : null;
        if (!archivo) {
            setAnalysisStatus('Error de lectura');
            setArchivoMeta('Debes seleccionar un reglamento antes de analizar.');
            return;
        }
        if (archivo.size > (20 * 1024 * 1024)) {
            setAnalysisStatus('Error de lectura');
            setArchivoMeta('El archivo supera el limite de 20 MB permitido por el modulo CAPH.');
            return;
        }

        limpiarCamposCaph();
        setAnalysisStatus('Analizando...');
        setArchivoMeta(archivo.name);
        const formData = new FormData();
        formData.append('_token', csrfInput ? String(csrfInput.value || '') : '');
        formData.append('reglamento_ph', archivo);
        formData.append('tipologia', tipologiaSelect ? String(tipologiaSelect.value || 'bodegas') : 'bodegas');
        try {
            const response = await fetch(rutaAnalizar, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: formData,
                cache: 'no-store',
            });
            const raw = await response.text();
            const data = raw ? JSON.parse(raw) : null;
            if (!response.ok || !data || data.ok !== true) {
                throw new Error(data && data.mensaje ? data.mensaje : 'No fue posible leer el reglamento.');
            }
            applyAnalysisPayload(data);
            await guardarBorrador();
            activarMainTab('ficha');
            activarTab('general');
        } catch (error) {
            setAnalysisStatus('Error de lectura');
            setArchivoMeta(error instanceof Error ? error.message : 'No fue posible procesar el archivo.');
        }
    }

    async function guardarBorrador() {
        if (autosaveBusy) return;
        autosaveBusy = true;
        setAutosaveState('Guardando...', 'saving');
        try {
            const formData = new FormData();
            formData.append('_token', csrfInput ? String(csrfInput.value || '') : '');
            formData.append('draft_key', draftKeyInput ? String(draftKeyInput.value || '') : '');
            formData.append('payload_json', JSON.stringify(collectPayload()));
            const response = await fetch(rutaGuardarBorrador, {
                method: 'POST',
                silent: true,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-Silent-Fetch': '1' },
                body: formData,
                cache: 'no-store',
            });
            const raw = await response.text();
            const data = raw ? JSON.parse(raw) : null;
            if (!response.ok || !data || data.ok !== true) {
                throw new Error(data && data.mensaje ? data.mensaje : 'No fue posible guardar el borrador P.H.');
            }
            if (draftKeyInput && data.draft_key) {
                draftKeyInput.value = data.draft_key;
            }
            autosaveTimeNodes.forEach((node) => {
                node.textContent = data.savedAt || new Date().toLocaleString();
            });
            setAutosaveState('Guardado', 'saved');
            await refrescarBancoCaph('');
            if (nombreCopropiedadField && String(nombreCopropiedadField.value || '').trim() !== '') {
                try {
                    const target = new URL(window.location.href);
                    target.searchParams.set('buscar', String(nombreCopropiedadField.value || '').trim());
                    window.history.replaceState({}, '', target.toString());
                } catch (error) {
                }
            }
        } catch (error) {
            setAutosaveState('Error de guardado', 'error');
        } finally {
            autosaveBusy = false;
        }
    }

    function scheduleAutosave() {
        if (isHydrating) return;
        setAutosaveState('Pendiente por guardar', 'pending');
        if (autosaveTimer) window.clearTimeout(autosaveTimer);
        autosaveTimer = window.setTimeout(guardarBorrador, 900);
    }

    function activarTipo(tipo) {
        typeButtons.forEach((btn) => btn.classList.toggle('is-active', btn.getAttribute('data-caph-type') === tipo));
        typePanels.forEach((panel) => panel.classList.toggle('is-active', panel.getAttribute('data-caph-panel') === tipo));
        typeMatrices.forEach((panel) => panel.classList.toggle('is-active', panel.getAttribute('data-caph-matrix') === tipo));
        if (tipologiaSelect && tipologiaSelect.value !== tipo) {
            tipologiaSelect.value = tipo;
        }
    }

    typeButtons.forEach((btn) => {
        btn.addEventListener('click', () => activarTipo(btn.getAttribute('data-caph-type') || 'bodegas'));
    });
    mainTabButtons.forEach((btn) => {
        btn.addEventListener('click', () => activarMainTab(btn.getAttribute('data-caph-main-tab') || 'banco'));
    });
    tabButtons.forEach((btn) => {
        btn.addEventListener('click', () => activarTab(btn.getAttribute('data-caph-tab') || 'general'));
    });
    if (tipologiaSelect) {
        tipologiaSelect.addEventListener('change', () => activarTipo(tipologiaSelect.value || 'bodegas'));
    }

    fields.forEach((el) => {
        const evt = el.tagName === 'SELECT' ? 'change' : 'input';
        el.addEventListener(evt, () => syncMatrixValues(false));
    });
    syncMatrixValues(true);

    fields.forEach((el) => {
        const evt = el.tagName === 'SELECT' ? 'change' : 'input';
        el.addEventListener(evt, () => {
            const fieldWrap = el.closest('.caph-field');
            if (fieldWrap) {
                const has = String(el.value || '').trim() !== '';
                fieldWrap.classList.toggle('caph-field-missing', !has);
                fieldWrap.setAttribute('data-caph-missing', has ? '0' : '1');
                const warn = fieldWrap.querySelector('.caph-field-warn');
                if (warn) warn.remove();
            }
            actualizarResumenExtraccion();
            scheduleAutosave();
        });
    });
    binds.forEach((el) => {
        el.addEventListener('input', scheduleAutosave);
    });

    if (payloadInicial && typeof payloadInicial === 'object' && Object.keys(payloadInicial).length) {
        hydratePayload(payloadInicial);
        syncMatrixValues(true);
        abrirFichaCargada();
        setAutosaveState('Registro cargado', 'saved');
    } else {
        activarMainTab('banco');
        activarTipo('bodegas');
        activarTab('general');
        syncMatrixValues(true);
        setAutosaveState('Autoguardado activo', '');
        actualizarResumenExtraccion();
    }

    function actualizarResumenExtraccion() {
        const fields = Array.from(document.querySelectorAll('.caph-field[data-caph-missing]'));
        const total = fields.length;
        const filled = fields.filter((f) => {
            const inp = f.querySelector('input, textarea');
            return inp && String(inp.value || '').trim() !== '';
        }).length;
        const missing = total - filled;
        const filledEl = document.querySelector('[data-caph-extract-filled]');
        const totalEl = document.querySelector('[data-caph-extract-total]');
        const missEl = document.querySelector('[data-caph-extract-missing]');
        if (filledEl) filledEl.textContent = String(filled);
        if (totalEl) totalEl.textContent = String(total);
        if (missEl) missEl.textContent = missing > 0 ? `(${missing} pendientes de diligenciar manualmente)` : '(completado)';
    }

    if (nombreCopropiedadField) {
        nombreCopropiedadField.setAttribute('list', 'caph-copropiedad-sugerencias');
        const datalist = document.createElement('datalist');
        datalist.id = 'caph-copropiedad-sugerencias';
        document.body.appendChild(datalist);
        let searchTimer = null;
        nombreCopropiedadField.addEventListener('input', () => {
            if (searchTimer) window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(async () => {
                const q = String(nombreCopropiedadField.value || '').trim();
                if (q.length < 2) {
                    datalist.innerHTML = '';
                    return;
                }
                try {
                    const url = new URL(rutaBuscar, window.location.origin);
                    url.searchParams.set('q', q);
                    const response = await fetch(url.toString(), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                        cache: 'no-store',
                    });
                    const data = await response.json();
                    const items = Array.isArray(data && data.items) ? data.items : [];
                    datalist.innerHTML = items.map((item) => {
                        const name = String(item.nombre_copropiedad || '').replace(/"/g, '&quot;');
                        const tipo = String(item.tipologia || '').replace(/"/g, '&quot;');
                        return `<option value="${name}" label="${tipo}"></option>`;
                    }).join('');
                } catch (error) {
                    datalist.innerHTML = '';
                }
            }, 250);
        });
    }

    if (uploadForm) {
        window.__caphAnalizar = analizarReglamento;
        uploadForm.addEventListener('submit', analizarReglamento);
    }
    window.addEventListener('load', () => {
        if (tipologiaLegacyWrap) {
            tipologiaLegacyWrap.style.display = 'none';
        }
    });
    if (searchForm) {
        searchForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const q = searchQuery ? String(searchQuery.value || '').trim() : '';
            try {
                const url = new URL(rutaBuscar, window.location.origin);
                if (q !== '') {
                    url.searchParams.set('q', q);
                }
                const response = await fetch(url.toString(), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    cache: 'no-store',
                });
                const data = await response.json();
                renderBankRows(Array.isArray(data && data.items) ? data.items : []);
                activarMainTab('banco');
            } catch (error) {
                renderBankRows([]);
            }
        });
    }
    if (bankResults) {
        bankResults.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement)) return;
            const btn = target.closest('[data-caph-delete]');
            if (!btn) return;
            event.preventDefault();
            eliminarRegistro(String(btn.getAttribute('data-caph-delete') || ''), String(btn.getAttribute('data-caph-delete-name') || ''));
        });
    }
    if (uploadInput) {
        uploadInput.addEventListener('change', () => {
            if (!uploadInput.files || !uploadInput.files.length) return;
            setAnalysisStatus('Archivo listo');
            setArchivoMeta(`Archivo seleccionado: ${uploadInput.files[0].name}.`);
        });
    }
})();
</script>

