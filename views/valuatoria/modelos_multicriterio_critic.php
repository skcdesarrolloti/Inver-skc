<?php
$tituloVista = trim((string)($titulo ?? 'Modelos Multicriterio. CRITIC'));
$criticTiposNegocio = ['Venta', 'Arriendo'];
$criticDestinaciones = ['Residencial', 'Comercial', 'Institucional', 'Industrial', 'Dotacional', 'Lote / suelo', 'Mixto'];
$criticTipologias = ['Casa', 'Apartamento', 'Lote', 'Local', 'Oficina', 'Bodega', 'Consultorio', 'Edificio', 'Finca', 'Hotel / hospedaje', 'Parqueadero'];
$criticSubtipos = [
    'Casa' => ['Casa unifamiliar', 'Casa bifamiliar', 'Casa campestre', 'Casa comercial'],
    'Apartamento' => ['Apartamento VIS', 'Apartamento no VIS', 'Apartamento turistico', 'Penthouse'],
    'Lote' => ['Lote urbano', 'Lote rural', 'Lote comercial', 'Lote industrial'],
    'Local' => ['Local a pie de calle', 'Local en centro comercial', 'Local de esquina'],
    'Oficina' => ['Oficina tradicional', 'Consultorio administrativo', 'Oficina en edificio corporativo'],
    'Bodega' => ['Bodega logistica', 'Bodega industrial', 'Bodega liviana', 'Bodega con local'],
    'Consultorio' => ['Consultorio medico', 'Consultorio odontologico'],
    'Edificio' => ['Edificio residencial', 'Edificio mixto', 'Edificio comercial'],
    'Finca' => ['Finca recreativa', 'Finca productiva', 'Finca mixta'],
    'Hotel / hospedaje' => ['Hotel', 'Hostal', 'Apartahotel'],
    'Parqueadero' => ['Parqueadero simple', 'Parqueadero doble'],
];
$criticVariablesBase = [
    'Casa' => ['Area construida', 'Area privada', 'Area de terreno', 'Habitaciones', 'Banos', 'Parqueaderos', 'Antiguedad', 'Estrato', 'Ubicacion', 'Estado fisico'],
    'Apartamento' => ['Area construida', 'Area privada', 'Habitaciones', 'Banos', 'Parqueaderos', 'Antiguedad', 'Estrato', 'Piso', 'Ubicacion', 'Estado fisico'],
    'Lote' => ['Area de terreno', 'Frente', 'Fondo', 'Uso del suelo', 'Tratamiento urbanistico', 'Ubicacion', 'Topografia', 'Estado del lote'],
    'Local' => ['Area construida', 'Area privada', 'Banos', 'Parqueaderos', 'Antiguedad', 'Ubicacion', 'Exposicion comercial', 'Estado fisico'],
    'Oficina' => ['Area construida', 'Area privada', 'Banos', 'Parqueaderos', 'Antiguedad', 'Ubicacion', 'Estado fisico', 'Imagen corporativa'],
    'Bodega' => ['Area construida', 'Area de terreno', 'Altura', 'Capacidad de carga', 'Muelles / accesos', 'Ubicacion logistica', 'Antiguedad', 'Estado fisico'],
    'Consultorio' => ['Area construida', 'Area privada', 'Banos', 'Parqueaderos', 'Antiguedad', 'Ubicacion', 'Estado fisico', 'Dotacion del edificio'],
    'Edificio' => ['Area construida', 'Area de terreno', 'Numero de unidades', 'Antiguedad', 'Ubicacion', 'Estado fisico', 'Vocacion de renta'],
    'Finca' => ['Area de terreno', 'Area construida', 'Uso productivo', 'Accesibilidad', 'Recursos hidricos', 'Ubicacion', 'Estado fisico'],
    'Hotel / hospedaje' => ['Area construida', 'Numero de habitaciones', 'Antiguedad', 'Ubicacion', 'Estado fisico', 'Dotacion', 'Ocupacion esperada'],
    'Parqueadero' => ['Numero de cupos', 'Area', 'Ubicacion', 'Cobertura', 'Accesibilidad', 'Estado fisico'],
];
$criticComparablesSeed = range(1, 6);
$criticModeloMaestro = [
    [
        'n' => '1',
        'titulo' => 'Tabla madre del expediente valuatorio',
        'tabla' => 'avaluo_expediente',
        'proposito' => 'Es la tabla raiz del sistema. Contiene el consecutivo unico del avaluo urbano y define el contexto general del ejercicio valuatorio.',
        'campos' => 'id, consecutivo_avaluo, tipo_modulo, tipo_negocio, destinacion, tipo_inmueble, subtipo_funcional, finalidad, metodo_principal, estado_expediente, fecha_creacion, usuario_creador'
    ],
    [
        'n' => '2',
        'titulo' => 'Tabla madre del bien sujeto',
        'tabla' => 'avaluo_bien_sujeto',
        'proposito' => 'Describe integralmente el bien objeto del avaluo. Su ficha debe servir para todos los metodos, no solo para CRITIC.',
        'campos' => 'id, avaluo_id, codigo_interno, titulo_referencia, pais, departamento, ciudad, zona, barrio, microsector, direccion, tipo_negocio, destinacion, tipo_inmueble, subtipo_funcional, estrato, estado_fisico, uso_actual, uso_potencial, observaciones'
    ],
    [
        'n' => '3',
        'titulo' => 'Tabla madre de comparables',
        'tabla' => 'avaluo_comparables',
        'proposito' => 'Contiene una sola base de comparables para todos los metodos valuatorios. Se captura una vez y luego se reutiliza en comparacion de mercado, CRITIC y otros modelos.',
        'campos' => 'id, avaluo_id, codigo_comparable, fuente, url_fuente, tipo_negocio, destinacion, tipo_inmueble, subtipo_funcional, ciudad, zona, barrio, microsector, fecha_oferta, fecha_consulta, precio_oferta, precio_cierre, canon, moneda, estado_registro, homologado, activo, observaciones'
    ],
    [
        'n' => '4',
        'titulo' => 'Tabla de variables fisicas y funcionales',
        'tabla' => 'avaluo_variables_inmueble',
        'proposito' => 'Guarda las variables cuantitativas y funcionales del bien sujeto y de cada comparable, usando una sola estructura homologada.',
        'campos' => 'id, avaluo_id, comparable_id, tipo_registro, area_terreno, frente, fondo, area_construida, area_privada, habitaciones, banos, parqueaderos, pisos, altura_libre, edad, ano_construccion, estado_conservacion, calidad_acabados, uso_suelo, tratamiento_urbanistico'
    ],
    [
        'n' => '5',
        'titulo' => 'Tabla de atributos especiales',
        'tabla' => 'avaluo_atributos_especiales',
        'proposito' => 'Permite registrar atributos que no son universales y que dependen de la tipologia, del subtipo funcional o del mercado especifico.',
        'campos' => 'id, avaluo_id, comparable_id, tipo_registro, grupo_atributo, nombre_atributo, valor_texto, valor_numero, valor_booleano, unidad, observacion'
    ],
    [
        'n' => '6',
        'titulo' => 'Tabla de soportes y fuentes',
        'tabla' => 'avaluo_soportes',
        'proposito' => 'Centraliza la trazabilidad documental del bien sujeto y de los comparables: pantallazos, links, certificados, archivos y referencias de consulta.',
        'campos' => 'id, avaluo_id, comparable_id, tipo_registro, tipo_soporte, nombre_soporte, url_soporte, archivo_local, fecha_soporte, origen, confiabilidad, observaciones'
    ],
    [
        'n' => '7',
        'titulo' => 'Tabla de seleccion metodologica de comparables',
        'tabla' => 'avaluo_comparable_metodo',
        'proposito' => 'Define como usa cada metodo un comparable ya existente: si entra o no, en que orden, con que ajuste o con que observacion metodologica.',
        'campos' => 'id, avaluo_id, comparable_id, metodo, seleccionado, orden_uso, peso_manual, factor_ajuste, valor_homologado, observacion_metodo'
    ],
    [
        'n' => '8',
        'titulo' => 'Tabla de variables activadas por metodo',
        'tabla' => 'avaluo_variables_metodo',
        'proposito' => 'Permite que cada metodo active solo las variables que necesita, sin duplicar la ficha madre del bien sujeto ni la tabla madre de comparables.',
        'campos' => 'id, avaluo_id, metodo, nombre_variable, origen_campo, activa, tipo_variable, unidad, observacion'
    ],
    [
        'n' => '9',
        'titulo' => 'Tabla de resultados por metodo',
        'tabla' => 'avaluo_resultados_metodo',
        'proposito' => 'Consolida los resultados producidos por cada metodo, de forma que puedan compararse, validarse y documentarse dentro del mismo expediente.',
        'campos' => 'id, avaluo_id, metodo, valor_resultado, valor_unitario, area_base_adoptada, indicador_calidad, n_comparables, texto_conclusion, json_resultado, fecha_calculo'
    ],
    [
        'n' => '10',
        'titulo' => 'Tabla de bitacora y trazabilidad',
        'tabla' => 'avaluo_bitacora',
        'proposito' => 'Registra quien hizo cada cambio, en que modulo y en que fecha, para mantener control tecnico y auditoria del proceso valuatorio.',
        'campos' => 'id, avaluo_id, usuario, accion, modulo, detalle, fecha_evento'
    ],
];
?>

<style>
.critic-card{background:#fff;border:1px solid #dbe4f0;border-radius:24px;padding:20px;box-shadow:0 10px 30px rgba(15,23,42,.06);margin-bottom:18px}
.critic-title{margin:0 0 6px;font-size:2.2rem;line-height:1.05;font-weight:900;color:#111827}
.critic-sub{margin:0;color:#475569;font-size:1.05rem}
.critic-module-title{margin:14px 0 0;font-size:1.55rem;font-weight:900;color:#0f172a}
.critic-tabs,.critic-subtabs{display:flex;flex-wrap:wrap;gap:10px}
.critic-tabs{margin-bottom:16px}
.critic-tab,.critic-subtab{appearance:none;border:1px solid #bfd2f2;background:#fff;color:#1e3a8a;border-radius:999px;padding:10px 16px;font-weight:800;cursor:pointer}
.critic-tab.active,.critic-subtab.active{background:#1d4ed8;border-color:#1d4ed8;color:#fff}
.critic-sheet,.critic-subsheet{display:none}
.critic-sheet.active,.critic-subsheet.active{display:block}
.critic-note{background:#eff6ff;border:1px solid #bfdbfe;border-radius:14px;padding:12px 14px;color:#1e3a8a;margin:12px 0}
.critic-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.critic-grid-3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.critic-panel{border:1px solid #dbe4f0;border-radius:16px;padding:16px;background:#fff}
.critic-panel h4{margin:0 0 8px;font-size:1.08rem;font-weight:900;color:#0f172a}
.critic-panel p,.critic-panel li{color:#334155;line-height:1.6}
.critic-panel ul{margin:0;padding-left:18px}
.critic-flow{margin:0;padding-left:18px}
.critic-flow li{margin-bottom:8px}
.critic-field label{display:block;margin-bottom:6px;font-size:.92rem;font-weight:800;color:#1f2937}
.critic-help{display:block;margin-top:6px;font-size:.84rem;line-height:1.45;color:#64748b}
.critic-field input,.critic-field select,.critic-field textarea{width:100%;border:1px solid #cbd5e1;border-radius:12px;padding:10px 12px;color:#111827;background:#fff}
.critic-field textarea{min-height:110px;resize:vertical}
.critic-table-wrap{overflow:auto;border:1px solid #dbe4f0;border-radius:16px}
.critic-table{width:100%;min-width:1200px;border-collapse:collapse}
.critic-table th,.critic-table td{border:1px solid #e2e8f0;padding:8px;vertical-align:top}
.critic-table th{background:#f8fafc;color:#0f172a;font-weight:900}
.critic-chip{display:inline-flex;align-items:center;padding:4px 10px;border-radius:999px;font-size:.82rem;font-weight:800}
.critic-chip.ok{background:#dcfce7;color:#166534}
.critic-chip.warn{background:#fef3c7;color:#92400e}
.critic-chip.info{background:#dbeafe;color:#1d4ed8}
.critic-list-clean{margin:0;padding-left:18px}
.critic-list-clean li{margin-bottom:6px}
.critic-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.critic-kpi{border:1px solid #dbe4f0;border-radius:14px;background:#f8fbff;padding:12px}
.critic-kpi .k{display:block;font-size:.8rem;color:#64748b;font-weight:800;text-transform:uppercase}
.critic-kpi .v{display:block;margin-top:4px;font-size:1.1rem;color:#0f172a;font-weight:900}
@media (max-width:1100px){.critic-grid,.critic-grid-3,.critic-kpis{grid-template-columns:1fr}.critic-title{font-size:1.8rem}}
</style>

<script>
function criticForceOpenSheet(key){
  try {
    var target = String(key || '').trim();
    if (!target) return false;
    document.querySelectorAll('.critic-tab').forEach(function(el){
      el.classList.toggle('active', String(el.getAttribute('data-sheet') || '').trim() === target);
    });
    document.querySelectorAll('.critic-sheet').forEach(function(el){
      el.classList.toggle('active', el.id === target);
    });
    var title = document.getElementById('critic_module_title');
    if (title) {
      if (target === 'c1') title.textContent = '1- Fundamentos del metodo CRITIC';
      if (target === 'c2') title.textContent = '2- Modelo maestro transversal de datos';
      if (target === 'c3') title.textContent = '3- Datos del inmueble y comparables';
    }
    return false;
  } catch (e) {
    return false;
  }
}
function criticForceOpenSubsheet(btn, target){
  try {
    var paneId = String(target || '').trim();
    if (!btn || !paneId) return false;
    var sheet = btn.closest('.critic-sheet');
    if (!sheet) return false;
    sheet.querySelectorAll('.critic-subtab').forEach(function(el){
      el.classList.remove('active');
    });
    sheet.querySelectorAll('.critic-subsheet').forEach(function(el){
      el.classList.remove('active');
    });
    btn.classList.add('active');
    var pane = document.getElementById(paneId);
    if (pane && sheet.contains(pane)) pane.classList.add('active');
    return false;
  } catch (e) {
    return false;
  }
}
</script>

<div class="critic-card">
    <h1 class="critic-title"><?= e($tituloVista) ?></h1>
    <p class="critic-sub">Base teorica para contextualizar al analista antes de desarrollar el motor del metodo.</p>
    <h2 class="critic-module-title" id="critic_module_title">1- Fundamentos del metodo CRITIC</h2>
</div>

<div class="critic-card">
    <div class="critic-tabs">
        <button type="button" class="critic-tab active" data-sheet="c1" onclick="return criticForceOpenSheet('c1');">1- Fundamentos del metodo CRITIC</button>
        <button type="button" class="critic-tab" data-sheet="c2" onclick="return criticForceOpenSheet('c2');">2- Modelo maestro transversal</button>
        <button type="button" class="critic-tab" data-sheet="c3" onclick="return criticForceOpenSheet('c3');">3- Datos del inmueble y comparables</button>
    </div>

    <section id="c1" class="critic-sheet active">
        <div class="critic-subtabs">
            <button type="button" class="critic-subtab active" data-subsheet="c1_1" onclick="return criticForceOpenSubsheet(this,'c1_1');">1.1 Definicion del metodo</button>
            <button type="button" class="critic-subtab" data-subsheet="c1_2" onclick="return criticForceOpenSubsheet(this,'c1_2');">1.2 Finalidad en valoracion</button>
            <button type="button" class="critic-subtab" data-subsheet="c1_3" onclick="return criticForceOpenSubsheet(this,'c1_3');">1.3 Fundamento de los pesos objetivos</button>
            <button type="button" class="critic-subtab" data-subsheet="c1_4" onclick="return criticForceOpenSubsheet(this,'c1_4');">1.4 Requisitos de aplicacion</button>
            <button type="button" class="critic-subtab" data-subsheet="c1_5" onclick="return criticForceOpenSubsheet(this,'c1_5');">1.5 Flujo general del metodo</button>
            <button type="button" class="critic-subtab" data-subsheet="c1_6" onclick="return criticForceOpenSubsheet(this,'c1_6');">1.6 Ventajas y limitaciones</button>
            <button type="button" class="critic-subtab" data-subsheet="c1_7" onclick="return criticForceOpenSubsheet(this,'c1_7');">1.7 Aplicacion CRITICRatio en avaluos</button>
        </div>

        <div class="critic-note">Este primer bloque no calcula todavia. Su finalidad es que el analista comprenda que es CRITIC, por que se usa en valoracion y como debe interpretarse antes de diligenciar comparables y variables.</div>

        <div id="c1_1" class="critic-subsheet active">
            <div class="critic-grid">
                <div class="critic-panel">
                    <h4>Que es CRITIC</h4>
                    <p>CRITIC es un metodo multicriterio de ponderacion objetiva cuyo nombre proviene de <em>Criteria Importance Through Intercriteria Correlation</em>. Fue propuesto por Diakoulaki et al. (1995) para asignar pesos a criterios a partir de la informacion contenida en los datos observados.</p>
                    <p>En lugar de depender solo del juicio del analista, CRITIC calcula la importancia de cada variable con base en dos elementos: su variabilidad interna y el grado en que aporta informacion distinta frente a las demas variables.</p>
                </div>
                <div class="critic-panel">
                    <h4>Idea central del metodo</h4>
                    <p>Una variable pesa mas cuando muestra mayor dispersion entre comparables y cuando no repite de forma excesiva la informacion de otros criterios. Por eso el metodo combina desviacion estandar y correlacion entre variables para construir pesos objetivos.</p>
                    <p>En valoracion, esto permite jerarquizar variables explicativas desde la evidencia numerica disponible en la muestra de mercado.</p>
                </div>
            </div>
        </div>

        <div id="c1_2" class="critic-subsheet">
            <div class="critic-grid">
                <div class="critic-panel">
                    <h4>Para que sirve en valoracion</h4>
                    <ul>
                        <li>Determinar que variables explicativas tienen mayor capacidad real de diferenciar comparables.</li>
                        <li>Asignar pesos tecnicos sin depender exclusivamente de preferencias subjetivas.</li>
                        <li>Complementar el metodo comparativo con una capa de ponderacion basada en datos.</li>
                        <li>Justificar por que unas variables deben influir mas que otras en el resultado final.</li>
                    </ul>
                </div>
                <div class="critic-panel">
                    <h4>Utilidad para el analista</h4>
                    <p>CRITIC organiza el proceso de seleccion y ponderacion de variables, mejora la trazabilidad del avalúo y ofrece una defensa tecnica mas clara del resultado obtenido frente a terceros.</p>
                </div>
            </div>
        </div>

        <div id="c1_3" class="critic-subsheet">
            <div class="critic-grid">
                <div class="critic-panel">
                    <h4>Variabilidad</h4>
                    <p>La desviacion estandar mide cuanto cambia una variable entre los comparables. Si una variable casi no cambia, aporta poca capacidad de diferenciacion. Si varia mas, contiene mas informacion util para discriminar precios y comportamientos de mercado.</p>
                </div>
                <div class="critic-panel">
                    <h4>Diferenciacion frente a otros criterios</h4>
                    <p>La correlacion entre variables mide si varias columnas estan contando practicamente lo mismo. Cuando una variable esta muy correlacionada con otra, su aporte informativo marginal disminuye. Cuando se correlaciona menos, aporta informacion propia y gana peso dentro del metodo.</p>
                </div>
            </div>
            <div class="critic-note">En CRITIC, un criterio resulta mas importante cuanto mayor sea su dispersion y cuanto menor sea su redundancia frente a las demas variables activas del modelo.</div>
        </div>

        <div id="c1_4" class="critic-subsheet">
            <div class="critic-grid">
                <div class="critic-panel">
                    <h4>Que necesita el metodo</h4>
                    <ul>
                        <li>Un inmueble a valorar y una muestra de comparables.</li>
                        <li>Precio conocido en los comparables.</li>
                        <li>Variables explicativas cuantificables y consistentes.</li>
                        <li>Homogeneidad razonable entre inmuebles comparados.</li>
                        <li>Base de datos limpia, sin unidades mezcladas ni vacios criticos.</li>
                    </ul>
                </div>
                <div class="critic-panel">
                    <h4>Condiciones de uso responsable</h4>
                    <ul>
                        <li>No usar con muestras demasiado pequenas o claramente sesgadas.</li>
                        <li>No usar variables cualitativas sin una transformacion numerica defendible.</li>
                        <li>No asumir que el peso estadistico reemplaza el juicio experto del valuador.</li>
                        <li>Verificar que las variables activas tengan relacion interpretable con el precio.</li>
                    </ul>
                </div>
            </div>
        </div>

        <div id="c1_5" class="critic-subsheet">
            <div class="critic-panel">
                <h4>Flujo general del metodo</h4>
                <ol class="critic-flow">
                    <li>Se cargan el inmueble a valorar y los comparables con sus variables y precios.</li>
                    <li>Se revisa la correlacion de cada variable con el precio para identificar las que tienen relevancia explicativa.</li>
                    <li>Se seleccionan las variables que entraran al modelo.</li>
                    <li>Se normalizan las variables activas para volverlas comparables entre si.</li>
                    <li>Se calcula la desviacion estandar de cada variable y la correlacion entre variables.</li>
                    <li>Se aplica la formula CRITIC para obtener los pesos objetivos.</li>
                    <li>Se normalizan los pesos y se ponderan comparables e inmueble a valorar.</li>
                    <li>Se calculan los ratios de valoracion y el ratio medio.</li>
                    <li>Se estima el valor del inmueble y, si se desea, se contrasta con indicadores de adecuacion.</li>
                </ol>
            </div>
        </div>

        <div id="c1_6" class="critic-subsheet">
            <div class="critic-grid">
                <div class="critic-panel">
                    <h4>Ventajas</h4>
                    <ul>
                        <li>Reduce arbitrariedad en la asignacion de pesos.</li>
                        <li>Premia variables con informacion mas util y menos redundante.</li>
                        <li>Se apoya en la evidencia contenida en la base de comparables.</li>
                        <li>Es trazable y defendible en entornos tecnicos.</li>
                    </ul>
                </div>
                <div class="critic-panel">
                    <h4>Limitaciones</h4>
                    <ul>
                        <li>Depende fuertemente de la calidad de los datos.</li>
                        <li>No reemplaza la seleccion correcta de comparables.</li>
                        <li>Puede perder sentido si la muestra es pequena o poco homogenea.</li>
                        <li>El peso estadistico no equivale automaticamente a causalidad economica.</li>
                    </ul>
                </div>
            </div>
        </div>

        <div id="c1_7" class="critic-subsheet">
            <div class="critic-grid">
                <div class="critic-panel">
                    <h4>Aplicacion prevista en este sistema</h4>
                    <p>La primera implementacion se desarrollara como <strong>CRITICRatio</strong>. En esta variante, CRITIC se usa para obtener los pesos objetivos de las variables y luego esos pesos se integran con el metodo del ratio para estimar el valor del inmueble.</p>
                    <p>El resultado esperado es un flujo en el que la ponderacion nace de los datos y la valoracion final se expresa en terminos comparativos, apoyandose en los precios observados de mercado.</p>
                </div>
                <div class="critic-panel">
                    <h4>Salida tecnica esperada</h4>
                    <ul>
                        <li>Variables efectivamente seleccionadas.</li>
                        <li>Pesos CRITIC normalizados.</li>
                        <li>Ponderacion de comparables y del inmueble sujeto.</li>
                        <li>Ratios de valoracion y ratio medio.</li>
                        <li>Valor estimado del inmueble.</li>
                        <li>Indicadores de contraste como Distancia Manhattan e indice de adecuacion.</li>
                    </ul>
                </div>
            </div>
            <div class="critic-note">CRITIC no sustituye al valuador. Su papel es complementar el analisis con una ponderacion objetiva, mientras el analista sigue siendo responsable de la seleccion de comparables, la depuracion de la muestra y la interpretacion del resultado final.</div>
        </div>
    </section>

    <section id="c2" class="critic-sheet">
        <div class="critic-subtabs">
            <button type="button" class="critic-subtab active" data-subsheet="c2_1" onclick="return criticForceOpenSubsheet(this,'c2_1');">2.1 Proposito del modelo maestro</button>
            <button type="button" class="critic-subtab" data-subsheet="c2_2" onclick="return criticForceOpenSubsheet(this,'c2_2');">2.2 Estructura logica completa</button>
            <button type="button" class="critic-subtab" data-subsheet="c2_3" onclick="return criticForceOpenSubsheet(this,'c2_3');">2.3 Lectura funcional de las tablas</button>
            <button type="button" class="critic-subtab" data-subsheet="c2_4" onclick="return criticForceOpenSubsheet(this,'c2_4');">2.4 Fase 1 sugerida</button>
        </div>

        <div class="critic-note">Este numeral ya no es exclusivo de CRITIC. Aqui se define la base transversal que debe usar todo Avaluo Urbano para capturar una sola vez el bien sujeto, los comparables y los resultados de los distintos metodos.</div>

        <div id="c2_1" class="critic-subsheet active">
            <div class="critic-grid">
                <div class="critic-panel">
                    <h4>Objetivo del modelo madre</h4>
                    <p>La idea es que el <strong>consecutivo del avaluo urbano</strong> funcione como llave principal del expediente, de modo que el sistema capture una sola vez la ficha del bien sujeto y la base de comparables, y luego cada metodo consulte esa misma estructura.</p>
                    <p>Asi, si primero se diligencia <strong>Comparacion de Mercado</strong>, CRITIC podra usar automaticamente esos comparables. Y si se empieza con otro metodo, la comparacion de mercado podra reutilizar la misma muestra.</p>
                </div>
                <div class="critic-panel">
                    <h4>Beneficios esperados</h4>
                    <ul class="critic-list-clean">
                        <li>Evitar doble digitacion de comparables.</li>
                        <li>Garantizar consistencia entre metodos valuatorios.</li>
                        <li>Centralizar soportes y trazabilidad.</li>
                        <li>Permitir validacion cruzada del valor final.</li>
                        <li>Convertir la base de comparables en un activo transversal del sistema.</li>
                    </ul>
                </div>
            </div>
        </div>

        <div id="c2_2" class="critic-subsheet">
            <div class="critic-table-wrap">
                <table class="critic-table" style="min-width:1180px">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Estructura logica</th>
                            <th>Tabla</th>
                            <th>Proposito</th>
                            <th>Campos clave</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($criticModeloMaestro as $fila): ?>
                            <tr>
                                <td><strong><?= e($fila['n']) ?></strong></td>
                                <td><strong><?= e($fila['titulo']) ?></strong></td>
                                <td><strong><?= e($fila['tabla']) ?></strong></td>
                                <td><?= e($fila['proposito']) ?></td>
                                <td><?= e($fila['campos']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="critic-note">Esta es la estructura logica maestra completa. Si esta capa queda bien hecha, todos los metodos podran consultar la misma base sin volver a capturar el expediente, el bien sujeto ni los comparables.</div>
        </div>

        <div id="c2_3" class="critic-subsheet">
            <div class="critic-grid">
                <div class="critic-panel">
                    <h4>Tablas de captura base</h4>
                    <ul class="critic-list-clean">
                        <li><strong>avaluo_expediente</strong>: abre el caso y amarra todo al consecutivo.</li>
                        <li><strong>avaluo_bien_sujeto</strong>: describe integralmente el bien objeto del avaluo.</li>
                        <li><strong>avaluo_comparables</strong>: concentra la base unica de comparables para todos los metodos.</li>
                        <li><strong>avaluo_variables_inmueble</strong>: guarda las variables cuantitativas y funcionales de sujeto y comparables.</li>
                    </ul>
                </div>
                <div class="critic-panel">
                    <h4>Tablas de robustecimiento</h4>
                    <ul class="critic-list-clean">
                        <li><strong>avaluo_atributos_especiales</strong>: captura particularidades no universales.</li>
                        <li><strong>avaluo_soportes</strong>: centraliza soportes, fuentes y trazabilidad documental.</li>
                        <li><strong>avaluo_comparable_metodo</strong>: define que comparable usa cada metodo y como lo usa.</li>
                        <li><strong>avaluo_variables_metodo</strong>: activa variables segun el metodo aplicable.</li>
                        <li><strong>avaluo_resultados_metodo</strong>: consolida el valor arrojado por cada metodo.</li>
                        <li><strong>avaluo_bitacora</strong>: deja rastro de los cambios y decisiones del expediente.</li>
                    </ul>
                </div>
            </div>
            <div class="critic-note">La logica es simple: primero se crea el expediente, luego se describe el bien sujeto, despues se cargan los comparables y finalmente cada metodo usa esa base comun sin duplicar captura.</div>
        </div>

        <div id="c2_4" class="critic-subsheet">
            <div class="critic-grid">
                <div class="critic-panel">
                    <h4>Fase 1 recomendada</h4>
                    <ol class="critic-flow">
                        <li><strong>avaluo_expediente</strong></li>
                        <li><strong>avaluo_bien_sujeto</strong></li>
                        <li><strong>avaluo_comparables</strong></li>
                        <li><strong>avaluo_variables_inmueble</strong></li>
                    </ol>
                    <p>Con esta fase ya seria posible capturar el bien sujeto y los comparables una sola vez, y luego hacer que varios metodos consuman esa base.</p>
                </div>
                <div class="critic-panel">
                    <h4>Reglas de implementacion</h4>
                    <ul class="critic-list-clean">
                        <li>El comparable se crea una sola vez y los metodos lo reutilizan.</li>
                        <li>Todo debe colgar del consecutivo del avaluo urbano.</li>
                        <li>Los metodos no deben guardar de nuevo la ficha madre.</li>
                        <li>Las variables explicativas deben activarse por metodo, no duplicarse por formulario.</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section id="c3" class="critic-sheet">
        <div class="critic-subtabs">
            <button type="button" class="critic-subtab active" data-subsheet="c3_1" onclick="return criticForceOpenSubsheet(this,'c3_1');">3.1 Macro filtros del ejercicio</button>
            <button type="button" class="critic-subtab" data-subsheet="c3_2" onclick="return criticForceOpenSubsheet(this,'c3_2');">3.2 Ficha del inmueble a valorar</button>
            <button type="button" class="critic-subtab" data-subsheet="c3_3" onclick="return criticForceOpenSubsheet(this,'c3_3');">3.3 Tabla de comparables</button>
            <button type="button" class="critic-subtab" data-subsheet="c3_4" onclick="return criticForceOpenSubsheet(this,'c3_4');">3.4 Variables explicativas base sugeridas</button>
            <button type="button" class="critic-subtab" data-subsheet="c3_5" onclick="return criticForceOpenSubsheet(this,'c3_5');">3.5 Regla de homogeneidad</button>
            <button type="button" class="critic-subtab" data-subsheet="c3_6" onclick="return criticForceOpenSubsheet(this,'c3_6');">3.6 Control minimo de calidad</button>
        </div>

        <div class="critic-note">Este numeral queda como bloque operativo provisional para preparar la muestra. Aqui se define el universo comparable, se describe el inmueble sujeto y se controla que la informacion minima permita pasar despues al analisis de correlaciones y pesos CRITIC. Más adelante puede integrarse dentro del modelo maestro transversal.</div>

        <div id="c3_1" class="critic-subsheet active">
            <div class="critic-grid-3">
                <div class="critic-field">
                    <label>Tipo de negocio</label>
                    <select id="critic_tipo_negocio">
                        <option value="">Selecciona</option>
                        <?php foreach ($criticTiposNegocio as $item): ?>
                            <option value="<?= e($item) ?>"><?= e($item) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="critic-field">
                    <label>Destinacion</label>
                    <select id="critic_destinacion">
                        <option value="">Selecciona</option>
                        <?php foreach ($criticDestinaciones as $item): ?>
                            <option value="<?= e($item) ?>"><?= e($item) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="critic-field">
                    <label>Tipo de inmueble</label>
                    <select id="critic_tipologia" onchange="return criticSyncTipologia(this.value);">
                        <option value="">Selecciona</option>
                        <?php foreach ($criticTipologias as $item): ?>
                            <option value="<?= e($item) ?>"><?= e($item) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="critic-help">Aqui defines la tipologia general del inmueble: por ejemplo, casa, apartamento, lote, local, oficina o bodega.</small>
                </div>
                <div class="critic-field">
                    <label>Subtipo funcional</label>
                    <select id="critic_subtipo">
                        <option value="">Selecciona primero el tipo de inmueble</option>
                    </select>
                    <small class="critic-help">Este campo se habilita segun el tipo de inmueble elegido. Ejemplo: si eliges <strong>Lote</strong>, aqui podras precisar si es urbano, rural, comercial o industrial.</small>
                </div>
                <div class="critic-field">
                    <label>Ciudad</label>
                    <input type="text" id="critic_ciudad" placeholder="Ej. Cartagena">
                </div>
                <div class="critic-field">
                    <label>Zona / sector</label>
                    <input type="text" id="critic_zona" placeholder="Ej. Zona norte">
                </div>
                <div class="critic-field">
                    <label>Barrio / microsector</label>
                    <input type="text" id="critic_barrio" placeholder="Ej. Manga">
                </div>
                <div class="critic-field">
                    <label>Moneda</label>
                    <select id="critic_moneda">
                        <option value="COP">COP</option>
                        <option value="USD">USD</option>
                    </select>
                </div>
                <div class="critic-field">
                    <label>Unidad principal de area</label>
                    <select id="critic_unidad_area">
                        <option value="m2">m2</option>
                        <option value="ha">ha</option>
                    </select>
                </div>
            </div>
            <div class="critic-note">Regla de segmentacion: no se deben mezclar comparables con distinto tipo de negocio, destinacion o tipo de inmueble. Estos filtros definen el mercado de referencia y condicionan las variables explicativas sugeridas en el numeral 2.4.</div>
        </div>

        <div id="c3_2" class="critic-subsheet">
            <div class="critic-note">Esta ficha operativa alimenta principalmente la tabla <strong>avaluo_bien_sujeto</strong>. El campo <strong>Codigo interno</strong> se genera automaticamente cuando la informacion minima del inmueble ya esta diligenciada.</div>
            <div class="critic-grid-3">
                <div class="critic-field"><label>Codigo interno</label><input type="text" id="subject_codigo" readonly></div>
                <div class="critic-field"><label>Titulo o identificacion</label><input type="text" id="subject_titulo"></div>
                <div class="critic-field"><label>Direccion</label><input type="text" id="subject_direccion"></div>
                <div class="critic-field"><label>Area construida</label><input type="number" step="0.01" id="subject_area_construida"></div>
                <div class="critic-field"><label>Area privada</label><input type="number" step="0.01" id="subject_area_privada"></div>
                <div class="critic-field"><label>Area de terreno</label><input type="number" step="0.01" id="subject_area_terreno"></div>
                <div class="critic-field"><label>Habitaciones</label><input type="number" step="1" id="subject_habitaciones"></div>
                <div class="critic-field"><label>Banos</label><input type="number" step="1" id="subject_banos"></div>
                <div class="critic-field"><label>Parqueaderos</label><input type="number" step="1" id="subject_parqueaderos"></div>
                <div class="critic-field"><label>Antiguedad</label><input type="number" step="1" id="subject_antiguedad"></div>
                <div class="critic-field"><label>Estrato</label><input type="number" step="1" id="subject_estrato"></div>
                <div class="critic-field"><label>Estado fisico</label><select id="subject_estado"><option value="">Selecciona</option><option>Nuevo</option><option>Bueno</option><option>Regular</option><option>Para adecuar</option></select></div>
                <div class="critic-field"><label>Uso del suelo / vocacion</label><input type="text" id="subject_uso"></div>
                <div class="critic-field" style="grid-column:1 / -1"><label>Observaciones tecnicas</label><textarea id="subject_observaciones" placeholder="Resume las caracteristicas diferenciales del inmueble a valorar."></textarea></div>
            </div>
        </div>

        <div id="c3_3" class="critic-subsheet">
            <div class="critic-note">Esta tabla operativa alimenta directamente la estructura <strong>avaluo_comparables</strong>. La idea es que cada comparable se capture una sola vez y luego todos los metodos lo reutilicen.</div>
            <div class="critic-table-wrap">
                <table class="critic-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Codigo</th>
                            <th>Fuente</th>
                            <th>Ubicacion</th>
                            <th>Area principal</th>
                            <th>Antiguedad</th>
                            <th>Estado</th>
                            <th>Precio</th>
                            <th>Fecha</th>
                            <th>Observacion</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($criticComparablesSeed as $idx): ?>
                            <tr>
                                <td><strong><?= e((string)$idx) ?></strong></td>
                                <td><input type="text" class="critic-comp critic-comp-required" data-field="codigo"></td>
                                <td><input type="text" class="critic-comp" data-field="fuente"></td>
                                <td><input type="text" class="critic-comp critic-comp-required" data-field="ubicacion"></td>
                                <td><input type="number" step="0.01" class="critic-comp critic-comp-required" data-field="area"></td>
                                <td><input type="number" step="1" class="critic-comp" data-field="antiguedad"></td>
                                <td>
                                    <select class="critic-comp" data-field="estado">
                                        <option value="">Selecciona</option>
                                        <option>Nuevo</option>
                                        <option>Bueno</option>
                                        <option>Regular</option>
                                        <option>Para adecuar</option>
                                    </select>
                                </td>
                                <td><input type="number" step="0.01" class="critic-comp critic-comp-required critic-comp-price" data-field="precio"></td>
                                <td><input type="date" class="critic-comp" data-field="fecha"></td>
                                <td><input type="text" class="critic-comp" data-field="obs"></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="critic-note">Esta tabla se deja corta a proposito para la version inicial. El analista debe poder capturar una muestra depurada y homogénea antes de incorporar mas variables o volumen de registros.</div>
        </div>

        <div id="c3_4" class="critic-subsheet">
            <div class="critic-grid">
                <div class="critic-panel">
                    <h4>Variables sugeridas segun tipologia</h4>
                    <div id="critic_vars_sugeridas" class="critic-note">Selecciona en <strong>3.1 Macro filtros del ejercicio</strong> el campo <strong>Tipo de inmueble</strong> para que el sistema te muestre la plantilla recomendada de variables explicativas base.</div>
                </div>
                <div class="critic-panel">
                    <h4>Criterio de uso</h4>
                    <ul class="critic-list-clean">
                        <li><strong>Precio</strong> no entra como variable explicativa; funciona como variable objetivo para correlacion y ratio.</li>
                        <li>Las variables aqui listadas son candidatas base, no un mandato automatico.</li>
                        <li>La palabra <strong>tipologia</strong> en este modulo equivale a <strong>tipo de inmueble</strong>.</li>
                        <li>El analista podra activar o depurar variables despues, segun la calidad de la muestra y la logica del mercado estudiado.</li>
                    </ul>
                </div>
            </div>
        </div>

        <div id="c3_5" class="critic-subsheet">
            <div class="critic-grid">
                <div class="critic-panel">
                    <h4>Reglas de homogeneidad</h4>
                    <ul class="critic-list-clean">
                        <li>No mezclar comparables de venta con arriendo.</li>
                        <li>No mezclar tipologias incompatibles dentro de la misma corrida.</li>
                        <li>No mezclar mercados espaciales distintos sin justificacion expresa.</li>
                        <li>No mezclar estados fisicos radicalmente diferentes sin control tecnico.</li>
                        <li>No mezclar productos de uso residencial con productos de vocacion comercial o institucional.</li>
                    </ul>
                </div>
                <div class="critic-panel">
                    <h4>Preguntas de control para el analista</h4>
                    <ul class="critic-list-clean">
                        <li>Los comparables pertenecen realmente al mismo segmento de negocio?</li>
                        <li>La ubicacion corresponde al mismo mercado o micromercado?</li>
                        <li>Las areas y condiciones fisicas guardan una cercania razonable?</li>
                        <li>La informacion es suficiente para sostener correlaciones utiles?</li>
                    </ul>
                </div>
            </div>
        </div>

        <div id="c3_6" class="critic-subsheet">
            <div class="critic-kpis">
                <div class="critic-kpi"><span class="k">Comparables cargados</span><span class="v" id="critic_kpi_total">0</span></div>
                <div class="critic-kpi"><span class="k">Comparables completos</span><span class="v" id="critic_kpi_completos">0</span></div>
                <div class="critic-kpi"><span class="k">Campos criticos del sujeto</span><span class="v" id="critic_kpi_sujeto">0%</span></div>
                <div class="critic-kpi"><span class="k">Estado de la muestra</span><span class="v" id="critic_kpi_estado">Pendiente</span></div>
            </div>
            <div class="critic-grid" style="margin-top:14px">
                <div class="critic-panel">
                    <h4>Validacion minima del inmueble a valorar</h4>
                    <div id="critic_subject_checklist" class="critic-note">Completa el sujeto con informacion minima para habilitar la fase de correlacion.</div>
                </div>
                <div class="critic-panel">
                    <h4>Lectura de calidad de la muestra</h4>
                    <div id="critic_sample_checklist" class="critic-note">Carga al menos cuatro comparables completos con precio, ubicacion y area principal para considerar apta la muestra inicial.</div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
(function(){
  const tabs=[...document.querySelectorAll('.critic-tab')];
  const sheets=[...document.querySelectorAll('.critic-sheet')];
  const moduleTitle=document.getElementById('critic_module_title');
  const titleMap={
    c1:'1- Fundamentos del metodo CRITIC',
    c2:'2- Modelo maestro transversal de datos',
    c3:'3- Datos del inmueble y comparables'
  };
  const tipologiaSel=document.getElementById('critic_tipologia');
  const subtipoSel=document.getElementById('critic_subtipo');
  const varsBox=document.getElementById('critic_vars_sugeridas');
  const subtiposMap=<?= json_encode($criticSubtipos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const varsMap=<?= json_encode($criticVariablesBase, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const subjectRequiredIds=['subject_titulo','subject_direccion','subject_area_construida','subject_estado'];
  const subjectCodigo=document.getElementById('subject_codigo');
  const subjectTitulo=document.getElementById('subject_titulo');
  const subjectDireccion=document.getElementById('subject_direccion');
  const subjectChecklist=document.getElementById('critic_subject_checklist');
  const sampleChecklist=document.getElementById('critic_sample_checklist');
  const kpiTotal=document.getElementById('critic_kpi_total');
  const kpiCompletos=document.getElementById('critic_kpi_completos');
  const kpiSujeto=document.getElementById('critic_kpi_sujeto');
  const kpiEstado=document.getElementById('critic_kpi_estado');
  const compRows=[...document.querySelectorAll('.critic-table tbody tr')];
  function renderSubtipos(){
    if(!subtipoSel) return;
    const tip=String(tipologiaSel?.value||'').trim();
    const items=Array.isArray(subtiposMap[tip]) ? subtiposMap[tip] : [];
    subtipoSel.innerHTML=items.length
      ? ['<option value="">Selecciona</option>'].concat(items.map(v=>`<option value="${String(v).replace(/"/g,'&quot;')}">${v}</option>`)).join('')
      : '<option value="">Selecciona una tipologia primero</option>';
  }
  function slugToken(v){
    return String(v||'')
      .normalize('NFD').replace(/[\u0300-\u036f]/g,'')
      .replace(/[^a-zA-Z0-9]+/g,' ')
      .trim()
      .split(/\s+/)
      .filter(Boolean)
      .slice(0,3)
      .join('-')
      .toUpperCase();
  }
  function maybeGenerateSubjectCode(){
    if(!subjectCodigo) return;
    if(String(subjectCodigo.value||'').trim()!=='') return;
    const tip=slugToken(tipologiaSel?.value||'INM');
    const city=slugToken(document.getElementById('critic_ciudad')?.value||'CIUDAD');
    const titulo=slugToken(subjectTitulo?.value||'SUJETO');
    const direccion=slugToken(subjectDireccion?.value||'DIR');
    const base=(titulo || direccion) ? (titulo || direccion) : 'SUJETO';
    if(!String(base).trim()) return;
    const now=new Date();
    const fecha=[now.getFullYear(),String(now.getMonth()+1).padStart(2,'0'),String(now.getDate()).padStart(2,'0')].join('');
    subjectCodigo.value=[tip||'INM', city||'CIUDAD', base, fecha].filter(Boolean).join('-');
  }
  function renderVarsSugeridas(){
    if(!varsBox) return;
    const tip=String(tipologiaSel?.value||'').trim();
    const vars=Array.isArray(varsMap[tip]) ? varsMap[tip] : [];
    if(!vars.length){
      varsBox.className='critic-note';
      varsBox.innerHTML='Selecciona en <strong>3.1 Macro filtros del ejercicio</strong> el campo <strong>Tipo de inmueble</strong> para ver la plantilla recomendada de variables explicativas base.';
      return;
    }
    varsBox.className='critic-panel';
    varsBox.innerHTML=`<div class="critic-chip info mb-2">${tip}</div><ul class="critic-list-clean">${vars.map(v=>`<li>${v}</li>`).join('')}</ul>`;
  }
  function updateQuality(){
    if(!kpiTotal) return;
    let completos=0;
    compRows.forEach(row=>{
      const required=[...row.querySelectorAll('.critic-comp-required')];
      const filled=required.every(el=>String(el.value||'').trim()!=='');
      if(filled) completos++;
    });
    const totalConDato=compRows.filter(row=>[...row.querySelectorAll('.critic-comp')].some(el=>String(el.value||'').trim()!=='')).length;
    const subjectFilled=subjectRequiredIds.filter(id=>String(document.getElementById(id)?.value||'').trim()!=='').length;
    const subjectPct=Math.round((subjectFilled/subjectRequiredIds.length)*100);
    kpiTotal.textContent=String(totalConDato);
    kpiCompletos.textContent=String(completos);
    kpiSujeto.textContent=`${subjectPct}%`;
    const sampleOk=completos>=4;
    const subjectOk=subjectFilled===subjectRequiredIds.length;
    kpiEstado.textContent=sampleOk && subjectOk ? 'Apta' : (totalConDato>0 || subjectFilled>0 ? 'En depuracion' : 'Pendiente');
    subjectChecklist.innerHTML=subjectOk
      ? '<span class="critic-chip ok">Sujeto completo</span><p class="mt-2 mb-0">El inmueble a valorar ya tiene la informacion minima para pasar luego a la fase de analisis.</p>'
      : `<span class="critic-chip warn">Sujeto incompleto</span><p class="mt-2 mb-0">Faltan ${subjectRequiredIds.length-subjectFilled} campos criticos del inmueble a valorar. Minimo exigido: identificacion, direccion, area principal y estado fisico.</p>`;
    sampleChecklist.innerHTML=sampleOk
      ? '<span class="critic-chip ok">Muestra inicial apta</span><p class="mt-2 mb-0">Ya cuentas con al menos cuatro comparables completos para avanzar a la siguiente etapa metodologica.</p>'
      : `<span class="critic-chip warn">Muestra insuficiente</span><p class="mt-2 mb-0">Se requieren al menos 4 comparables completos con codigo, ubicacion, area principal y precio para considerar util la muestra inicial.</p>`;
    maybeGenerateSubjectCode();
  }
  function openSheet(target){
    const key=String(target||'').trim();
    if(!key) return;
    tabs.forEach(x=>x.classList.remove('active'));
    sheets.forEach(x=>x.classList.remove('active'));
    const btn=tabs.find(x=>String(x.getAttribute('data-sheet')||'').trim()===key);
    const sheet=document.getElementById(key);
    if(btn) btn.classList.add('active');
    if(sheet) sheet.classList.add('active');
    if(moduleTitle && titleMap[key]) moduleTitle.textContent=titleMap[key];
  }
  function openSubsheet(btn){
    if(!btn) return;
    const target=String(btn.getAttribute('data-subsheet')||'').trim();
    const sheet=btn.closest('.critic-sheet');
    if(!target || !sheet) return;
    const localSubtabs=[...sheet.querySelectorAll('.critic-subtab')];
    const localSubsheets=[...sheet.querySelectorAll('.critic-subsheet')];
    localSubtabs.forEach(x=>x.classList.remove('active'));
    localSubsheets.forEach(x=>x.classList.remove('active'));
    btn.classList.add('active');
    const pane=document.getElementById(target);
    if(pane && sheet.contains(pane)){ pane.classList.add('active'); }
  }
  window.criticOpenSheet=openSheet;
  window.criticOpenSubsheet=openSubsheet;
  window.criticSyncTipologia=function(){
    renderSubtipos();
    renderVarsSugeridas();
    maybeGenerateSubjectCode();
    return false;
  };
  tabs.forEach(btn=>btn.addEventListener('click',(ev)=>{
    ev.preventDefault();
    ev.stopPropagation();
    openSheet(btn.getAttribute('data-sheet')||'');
  }));
  document.querySelectorAll('.critic-sheet').forEach(sheet=>{
    const subtabs=[...sheet.querySelectorAll('.critic-subtab')];
    subtabs.forEach(btn=>btn.addEventListener('click',(ev)=>{
      ev.preventDefault();
      ev.stopPropagation();
      openSubsheet(btn);
    }));
  }));
  tipologiaSel?.addEventListener('change',()=>{ renderSubtipos(); renderVarsSugeridas(); maybeGenerateSubjectCode(); });
  ['critic_ciudad','subject_titulo','subject_direccion'].forEach(id=>{
    const el=document.getElementById(id);
    el?.addEventListener('input',maybeGenerateSubjectCode);
    el?.addEventListener('change',maybeGenerateSubjectCode);
  });
  document.querySelectorAll('#c3 input, #c3 select, #c3 textarea').forEach(el=>el.addEventListener('input',updateQuality));
  document.querySelectorAll('#c3 input, #c3 select, #c3 textarea').forEach(el=>el.addEventListener('change',updateQuality));
  renderSubtipos();
  renderVarsSugeridas();
  updateQuality();
  openSheet('c1');
})();
</script>
