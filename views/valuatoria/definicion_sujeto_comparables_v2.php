<?php
$tituloVista = trim((string)($titulo ?? html_entity_decode('Valoraci&oacute;n por M&eacute;todo de Mercado', ENT_QUOTES, 'UTF-8')));
$dscComparablesMediaServer = is_array($dscComparablesMedia ?? null) ? $dscComparablesMedia : [];
$dscAvaluoActivoConsecutivo = trim((string)($dscAvaluoActivoConsecutivo ?? ''));
$tiposNegocio = ['Venta', 'Arriendo'];
$destinaciones = ['Residencial', 'Comercial', 'Institucional', 'Industrial', 'Dotacional', 'Lote / suelo', 'Mixto'];
$tiposAvaluo = [
    'Avaluo de posesion',
    'Avaluo comercial',
    'Avaluo de mejoras',
    'Avaluo para remate',
    'Avaluo para negociacion',
    'Avaluo para conciliacion',
    'Avaluo en zona franca',
    'Avaluo catastral',
    'Avaluo de seguro',
    'Avaluo hipotecario',
    'Avaluo interno de analisis'
];
$tiposDerecho = ['Dominio pleno', 'Nuda propiedad', 'Usufructo', 'Posesion', 'Mejoras', 'Derecho fiduciario', 'Arrendatario', 'Otro'];
$finalidadesExpediente = ['Judicial', 'Extrajudicial', 'Interna', 'Patrimonial', 'Negociacion', 'Decision de junta', 'Garantia', 'Remate'];
$basesTipoValor = ['Valor de mercado', 'Valor razonable', 'Valor depreciable', 'Valor de renta', 'Valor catastral', 'Valor residual'];
$opcionesNiif = ['No', 'Si'];
$regimenesPH = ['No aplica', 'Si', 'No'];
$estructurasMetodo = ['Solo area privada', 'Lote + construccion', 'Solo terreno', 'Por definir'];
$departamentos = ['Bolivar', 'Atlantico', 'Magdalena', 'Sucre', 'Cordoba', 'Cesar', 'Santander', 'Antioquia', 'Valle del Cauca', 'Cundinamarca', 'Bogota D.C.', 'Otro'];
$municipiosDistritos = ['Cartagena', 'Barranquilla', 'Santa Marta', 'Sincelejo', 'Monteria', 'Valledupar', 'Bucaramanga', 'Medellin', 'Cali', 'Bogota D.C.', 'Otro'];
$estratos = ['No aplica', 'Comercial', '1', '2', '3', '4', '5', '6'];
$tiposPH = ['No aplica', 'Residencial', 'Comercial', 'Mixta', 'Industrial', 'Centro empresarial', 'Conjunto cerrado', 'Edificio de oficinas'];
$ubicacionesUnidad = ['No aplica', 'Frontal', 'Posterior', 'Interior', 'Exterior', 'Esquinera', 'Medianera'];
$clasificacionesVia = ['No aplica', 'Sobre via principal', 'Sobre via secundaria', 'Via colectora', 'Via local', 'Peatonal', 'Acceso interno'];
$usosGenerales = ['Residencial', 'Comercial', 'Oficina', 'Consultorio', 'Industrial', 'Logistico', 'Hotelero', 'Institucional', 'Dotacional', 'Lote', 'Parqueadero', 'Mixto'];
$actividadesComplementarias = ['Ninguna', 'Administrativa', 'Comercial', 'Servicios', 'Logistica', 'Turistica', 'Industrial ligera', 'Institucional', 'Recreativa'];
$ocupacionesActuales = ['Propio uso', 'Arrendado', 'Desocupado', 'En adecuacion', 'En construccion', 'En venta', 'Mixta'];
$puntosReferencia = ['Esquina', 'Frente a parque', 'Frente al mar', 'Sobre via principal', 'Cerca a centro comercial', 'Cerca a estacion de transporte', 'Zona residencial consolidada', 'Zona mixta', 'Zona industrial'];
$localidadesComunas = ['Centro historico', 'Zona norte', 'Zona suroriental', 'Zona suroccidental', 'Zona industrial', 'Bocagrande / Castillogrande / El Laguito', 'Comuna 1', 'Comuna 2', 'Comuna 3', 'Comuna 4', 'Comuna 5', 'Comuna 6'];
$zonasSectores = ['Residencial consolidado', 'Residencial en desarrollo', 'Comercial primario', 'Comercial secundario', 'Mixto', 'Industrial', 'Turistico', 'Institucional', 'Expansion urbana', 'Periferico'];
$barriosMicrosectores = ['Centro', 'Bocagrande', 'Castillogrande', 'El Laguito', 'Manga', 'Crespo', 'Marbella', 'Pie de la Popa', 'Los Alpes', 'Providencia', 'Serena del Mar', 'Mamonal'];
$cartagenaBarriosCatalog = [];
$sispacCapitulos = [];
$sispacCapitulosPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'sispac_capitulos.json';
if (is_file($sispacCapitulosPath)) {
    $rawSispac = @file_get_contents($sispacCapitulosPath);
    if (is_string($rawSispac) && $rawSispac !== '') {
        $tmpSispac = json_decode($rawSispac, true);
        if (is_array($tmpSispac) && is_array($tmpSispac['edificaciones'] ?? null)) {
            $sispacCapitulos = $tmpSispac;
        }
    }
}
$sispacPersonalizados = [];
$sispacPersonalizadosPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'sispac_personalizados.json';
if (is_file($sispacPersonalizadosPath)) {
    $rawSispacP = @file_get_contents($sispacPersonalizadosPath);
    if (is_string($rawSispacP) && $rawSispacP !== '') {
        $tmpSispacP = json_decode($rawSispacP, true);
        if (is_array($tmpSispacP) && is_array($tmpSispacP['edificaciones'] ?? null)) {
            $sispacPersonalizados = $tmpSispacP['edificaciones'];
            if (isset($sispacCapitulos['edificaciones']) && is_array($sispacCapitulos['edificaciones'])) {
                $sispacCapitulos['edificaciones'] = array_merge($sispacCapitulos['edificaciones'], $sispacPersonalizados);
            }
        }
    }
}
$cartagenaBarriosCatalogPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'cartagena_barrios_ucg.json';
if (is_file($cartagenaBarriosCatalogPath)) {
    $rawCartagenaBarrios = @file_get_contents($cartagenaBarriosCatalogPath);
    if (is_string($rawCartagenaBarrios) && $rawCartagenaBarrios !== '') {
        $tmpCartagenaBarrios = json_decode($rawCartagenaBarrios, true);
        if (is_array($tmpCartagenaBarrios) && is_array($tmpCartagenaBarrios['barrios'] ?? null)) {
            $cartagenaBarriosCatalog = array_values(array_filter($tmpCartagenaBarrios['barrios'], static function ($item) {
                return is_array($item) && trim((string)($item['barrio'] ?? '')) !== '';
            }));
        }
    }
}
if ($cartagenaBarriosCatalog) {
    $barriosTmp = [];
    foreach ($cartagenaBarriosCatalog as $it) {
        $b = trim((string)($it['barrio'] ?? ''));
        if ($b !== '') $barriosTmp[$b] = true;
    }
    if ($barriosTmp) {
        $barriosMicrosectores = array_keys($barriosTmp);
        natcasesort($barriosMicrosectores);
        $barriosMicrosectores = array_values($barriosMicrosectores);
    }
}
$tiposIdentificacionSujeto = ['Apartamento 101', 'Local 1', 'Bodega A', 'Lote 3', 'Casa principal', 'Oficina 502', 'Consultorio 304', 'Edificio completo'];
$oficinasRegistro = ['Cartagena', 'Barranquilla', 'Santa Marta', 'Sincelejo', 'Monteria', 'Valledupar', 'Bucaramanga', 'Medellin', 'Cali', 'Bogota D.C.', 'Otra'];
$licenciasUrbanisticas = ['No reporta', 'Construccion', 'Urbanizacion', 'Parcelacion', 'Subdivision', 'Reconocimiento', 'Modificacion', 'Ampliacion', 'Adecuacion', 'Demolicion parcial'];
$tratamientosUrbanisticosBase = ['Renovacion urbana - redesarrollo', 'Renovacion urbana - reactivacion', 'Consolidacion', 'Consolidacion urbanistica', 'Desarrollo', 'Desarrollo prioritario', 'Conservacion', 'Mejoramiento integral', 'Expansion urbana', 'Reurbanizacion', 'Tratamiento especial / dotacional', 'Suburbano / rural', 'No verificado'];
$dscTooltip = static function (string $text = ''): string {
    $text = trim($text);
    if ($text === '') {
        return '';
    }
    return ' <span class="dsc-tip-trigger" title="' . e($text) . '">?</span>';
};
$dscLabel = static function (string $label, string $tip = '') use ($dscTooltip): string {
    return '<label class="dsc-label-inline">' . e($label) . $dscTooltip($tip) . '</label>';
};
$renderDscAutosaveBar = static function (string $scope = ''): void {
    ?>
    <div class="dsc-autosave-bar"<?= $scope !== '' ? ' data-dsc-autosave-scope="' . e($scope) . '"' : '' ?>>
        <small class="text-secondary">Autoguardado activo. Puedes forzar el guardado manual de esta pestaña cuando lo necesites.</small>
        <div class="dsc-autosave-bar__actions">
            <span class="dsc-save-status dsc-save-status--idle" data-dsc-save-status-clone="<?= e($scope !== '' ? $scope : 'scope') ?>" title="Estado del autoguardado.">
                <span class="dsc-save-status__dot"></span>
                <span class="dsc-save-status__label">Sin cambios</span>
            </span>
            <button type="button" class="dsc-btn-secondary" data-dsc-save-now>Guardar ahora</button>
        </div>
    </div>
    <?php
};
$fuentesComparables = ['Portal inmobiliario', 'Broker / corredor', 'Inmobiliaria', 'Promotora / constructora', 'Propietario directo', 'Lonja / agremiacion', 'Catastro / entidad publica', 'Visita de campo', 'Oferta publicada en vitrina'];
$tipologias = ['Casa', 'Apartamento', 'Lote', 'Local', 'Oficina', 'Bodega', 'Consultorio', 'Edificio', 'Finca', 'Hotel / hospedaje', 'Parqueadero'];
$clasificarFormulaComparables = static function (string $codigo, string $familia, string $formula): array {
    $codigo = strtoupper(trim($codigo));
    $familiaLower = strtolower(trim($familia));
    $formulaLower = strtolower(trim($formula));
    $mode = 'Ajuste guiado';
    $detail = 'Se activa como ajuste guiado en el analisis de comparables.';
    $tag = 'Guiado';

    switch (true) {
        case in_array($codigo, ['M01', 'AZ04', 'AZ05', 'E01', 'E02', 'E03', 'C01', 'C03', 'C04', 'R01', 'R02', 'R03', 'R04', 'D01', 'D02'], true):
            $mode = 'Calculo inmediato';
            $detail = 'Entra como calculo inmediato: el sistema la evalua con los datos del comparable y del sujeto sin intervencion adicional en la formula base.';
            $tag = 'Inmediato';
            break;
        case in_array($codigo, ['E04', 'E05'], true):
            $mode = 'Control estadistico';
            $detail = 'Entra como control estadistico: no ajusta directamente el comparable, sino que define aceptacion, dispersion o exclusion de la muestra.';
            $tag = 'Control';
            break;
        case in_array($codigo, ['M02', 'AZ01', 'AZ02', 'AZ03', 'AZT01', 'AZT02', 'AZT03', 'AZZ01', 'AZZ02', 'AZE01', 'AZE02', 'AZE03', 'AZC01', 'AZC02', 'AZC03', 'AZO01', 'AZS01', 'AZS02', 'AZQ01', 'AZQ02', 'AZQ03', 'AZU03', 'AZU04', 'AZL01', 'AZL02', 'AZL03', 'AZL04', 'AZL05'], true):
            $mode = 'Ajuste porcentual';
            $detail = 'Entra como ajuste porcentual u homologacion: el factor puede subir, bajar o igualar el comparable segun la diferencia frente al sujeto.';
            $tag = 'Ajustable';
            break;
        case in_array($codigo, ['M03', 'M04', 'M05'], true):
            $mode = 'Homologacion clasica';
            $detail = 'Entra como factor de homologacion clasica y se usa para contrastar el comparable con el sujeto en una sola operacion metodologica.';
            $tag = 'Clasica';
            break;
        case in_array($codigo, ['D03', 'D04'], true):
            $mode = 'Ponderacion multicriterio';
            $detail = 'Entra como ponderacion de criterios; no altera directamente el precio, sino el peso relativo dentro del modelo.';
            $tag = 'Ponderacion';
            break;
        default:
            if (str_contains($familiaLower, 'estadistica')) {
                $mode = 'Lectura estadistica';
                $detail = 'Entra como lectura estadistica de soporte: ayuda a decidir la adopcion, no a ajustar el comparable individualmente.';
                $tag = 'Estadistica';
            } elseif (str_contains($familiaLower, 'costo')) {
                $mode = 'Cierre por costo';
                $detail = 'Entra como soporte del cierre por costo y ayuda a expresar el valor tecnico neto del comparable o del sujeto.';
                $tag = 'Costo';
            } elseif (str_contains($familiaLower, 'ingresos') || str_contains($familiaLower, 'renta')) {
                $mode = 'Cierre por ingresos';
                $detail = 'Entra como soporte del enfoque de ingresos y usa los datos del comparable para proyectar flujos o rentas.';
                $tag = 'Ingresos';
            }
            break;
    }

    if (str_contains($formulaLower, 'x 1') || str_contains($formulaLower, 'x1') || str_contains($formulaLower, 'sum(')) {
        $detail .= ' En el analisis de comparables suele operar como calculo automatico o compuesto.';
    }

    return [
        'modo' => $mode,
        'detalle' => $detail,
        'tag' => $tag,
    ];
};
$clasificarFormulaAplicacion = static function (string $codigo, string $familia, string $formula, string $insumos = ''): array {
    $codigo = strtoupper(trim($codigo));
    $familiaLower = strtolower(trim($familia));
    $formulaText = trim($formula);
    $variables = [];
    if (preg_match_all('/\b(?:[A-Z]{2,}[a-z]?|[A-Z][A-Z0-9_]{1,})\b/u', $formulaText, $matchVariables)) {
        $variables = array_values(array_unique(array_filter($matchVariables[0], static function ($item) {
            $item = trim((string)$item);
            return $item !== '' && !in_array($item, ['SUM', 'MAX', 'MIN', 'LOG', 'EXP', 'SQRT'], true);
        })));
    }
    $destino = 'Comparables';
    $momento = 'Durante el analisis de comparables';
    $tipo = 'Factor';
    $nota = 'Se traduce en factor o ajuste dentro del analisis comparativo.';
    $fuente = 'Campos del sujeto y del comparable';
    $campos = trim($insumos) !== '' ? trim($insumos) : 'Dato del sujeto o del comparable segun corresponda';

    if (preg_match('/^(C|R|D)\d{2}$/', $codigo)) {
        $destino = 'Valores Finales';
        $momento = 'En el cierre cuantitativo del avalúo';
        $tipo = 'Ajuste / cierre';
        $nota = 'Si no se expresa como factor en comparables, se lleva al modulo de Valores Finales.';
        $fuente = 'Fuentes de costo, ingresos o cierre residual';
    } elseif (preg_match('/^E\d{2}$/', $codigo)) {
        $destino = 'Soporte estadistico';
        $momento = 'Despues de depurar y validar la muestra';
        $tipo = 'Control estadistico';
        $nota = 'No genera factor individual; soporta la decision tecnica de aceptar o depurar.';
        $fuente = 'Unitarios homologados y estadistica de muestra';
    } elseif (preg_match('/^AZT\d{2}$/', $codigo)) {
        $destino = 'Comparables';
        $momento = 'Al actualizar la fecha o la tasa de la muestra';
        $tipo = 'Factor temporal';
        $nota = 'Actualiza la muestra antes de homogeneizarla.';
    } elseif (preg_match('/^AZZ\d{2}$/', $codigo)) {
        $destino = 'Comparables';
        $momento = 'Cuando la calificacion del entorno modifica el ajuste';
        $tipo = 'Factor de calificacion';
        $nota = 'Convierte la calificacion en un multiplicador de homologacion.';
    } elseif (preg_match('/^AZE\d{2}$/', $codigo)) {
        $destino = 'Comparables';
        $momento = 'Al depurar la curva de edad y conservacion';
        $tipo = 'Factor de depreciacion';
        $nota = 'Sirve para llevar la construccion a un valor neto tecnico.';
    } elseif (preg_match('/^AZC\d{2}$/', $codigo)) {
        $destino = 'Comparables';
        $momento = 'Al leer el estado de conservacion';
        $tipo = 'Factor de conservacion';
        $nota = 'Se usa para traducir la conservacion en ajuste tecnico.';
    } elseif (preg_match('/^AZO\d{2}$/', $codigo)) {
        $destino = 'Comparables';
        $momento = 'Al medir obsolescencia';
        $tipo = 'Factor de obsolescencia';
        $nota = 'Ajusta el comparable por obsolescencia funcional o fisica.';
    } elseif (preg_match('/^AZS\d{2}$/', $codigo)) {
        $destino = 'Comparables';
        $momento = 'Al tratar superficies o escala';
        $tipo = 'Factor de superficie';
        $nota = 'Convierte diferencias de area en un ajuste comparable.';
    } elseif (preg_match('/^AZQ\d{2}$/', $codigo)) {
        $destino = 'Comparables';
        $momento = 'Al ponderar calidad o componente comun';
        $tipo = 'Factor de calidad';
        $nota = 'Sirve cuando la calidad del componente cambia el valor unitario.';
    } elseif (preg_match('/^AZU\d{2}$/', $codigo)) {
        $destino = 'Comparables';
        $momento = 'Al evaluar uso o aprovechamiento';
        $tipo = 'Factor de uso';
        $nota = 'Traduce el uso o aprovechamiento en un ajuste del comparable.';
    } elseif (preg_match('/^AZL\d{2}$/', $codigo)) {
        $destino = 'Comparables';
        $momento = 'Al comparar lotes o suelo';
        $tipo = 'Factor de lote';
        $nota = 'Convierte diferencias de lote en un factor usable en el comparativo.';
    } elseif (in_array($codigo, ['M01', 'M02', 'M03', 'M04', 'M05'], true)) {
        $destino = 'Comparables';
        $momento = 'Al depurar, homogeneizar o cerrar la muestra';
        $tipo = 'Factor de mercado';
        $nota = 'Se usa como factor directo de mercado antes del cierre tecnico.';
    } elseif (str_contains($familiaLower, 'estadistica')) {
        $destino = 'Soporte estadistico';
        $momento = 'En la depuracion de la muestra';
        $tipo = 'Control estadistico';
        $nota = 'No se aplica como factor; soporta la lectura de homogeneidad.';
    } elseif (str_contains($familiaLower, 'costo')) {
        $destino = 'Valores Finales';
        $momento = 'En el cierre por costo';
        $tipo = 'Ajuste de costo';
        $nota = 'Se usa para llevar el valor tecnico al cierre de construccion o terreno.';
    } elseif (str_contains($familiaLower, 'ingresos') || str_contains($familiaLower, 'renta')) {
        $destino = 'Valores Finales';
        $momento = 'En el cierre por ingresos';
        $tipo = 'Ajuste de ingresos';
        $nota = 'Se usa en el cierre por renta o capitalizacion, no como factor de comparables.';
    } elseif (str_contains($familiaLower, 'residual')) {
        $destino = 'Valores Finales';
        $momento = 'En el cierre residual';
        $tipo = 'Ajuste residual';
        $nota = 'Se usa para concluir el valor residual del terreno o del proyecto.';
    }

    return [
        'destino' => $destino,
        'momento' => $momento,
        'tipo' => $tipo,
        'nota' => $nota,
        'fuente' => $fuente,
        'variables' => $variables,
        'campos' => $campos,
    ];
};
$catalogoFormulasValuatorias = [
    [
        'grupo' => 'Enfoque de mercado y homologacion',
        'items' => [
            [
                'codigo' => 'M01',
                'nombre' => 'Valor unitario base de oferta',
                'familia' => 'Mercado',
                'formula' => 'VUO = Precio oferta / Area base',
                'que' => 'Convierte cada muestra en un valor unitario comparable por m2 de construccion o de lote.',
                'para_que' => 'Sirve para llevar todas las muestras a una misma unidad de lectura.',
                'cuando' => 'Se usa al inicio del analisis comparativo, antes de homologar.',
                'por_que' => 'Sin un unitario comun no se puede comparar evidencia de mercado de forma consistente.',
                'insumos' => 'Precio de oferta o transaccion y area homologable.',
                'salida' => 'Valor unitario bruto por m2.',
            ],
            [
                'codigo' => 'M02',
                'nombre' => 'Factor por descuento de oferta',
                'familia' => 'Mercado',
                'formula' => 'FDO = 1 - d',
                'que' => 'Reduce el precio pedido para aproximarlo a una expectativa de cierre.',
                'para_que' => 'Permite depurar el sesgo de precios publicados frente al negocio probable.',
                'cuando' => 'Aplica cuando la fuente es oferta y no cierre efectivo.',
                'por_que' => 'El precio publicado suele incluir margen de negociacion.',
                'insumos' => 'Porcentaje de descuento estimado sobre oferta.',
                'salida' => 'Factor multiplicador de ajuste comercial.',
            ],
            [
                'codigo' => 'AZ01',
                'nombre' => 'Factor simple de homologacion directa',
                'familia' => 'Aznar / homologacion',
                'formula' => 'FSD = Valor sujeto / Valor comparable',
                'que' => 'Mide el ajuste de una variable cuando mayor valor implica mayor aporte al precio.',
                'para_que' => 'Sirve para homologar area, frente, localizacion u otra variable directa.',
                'cuando' => 'Se usa en variables con sentido metodologico positivo.',
                'por_que' => 'Hace explicita la relacion relativa entre sujeto y comparable.',
                'insumos' => 'Dato del sujeto y dato del comparable.',
                'salida' => 'Factor simple de ajuste por variable.',
            ],
            [
                'codigo' => 'AZ02',
                'nombre' => 'Factor simple de homologacion inversa',
                'familia' => 'Aznar / homologacion',
                'formula' => 'FSI = Valor comparable / Valor sujeto',
                'que' => 'Mide el ajuste cuando mayor valor del campo tiende a restar aporte economico.',
                'para_que' => 'Sirve para antiguedad, obsolescencia o variables con efecto inverso.',
                'cuando' => 'Se usa en variables donde un mayor valor no significa mejor condicion.',
                'por_que' => 'Evita castigar o premiar una variable en sentido contrario al mercado.',
                'insumos' => 'Dato del sujeto y dato del comparable.',
                'salida' => 'Factor simple inverso de ajuste.',
            ],
            [
                'codigo' => 'AZ03',
                'nombre' => 'Factor total de homologacion',
                'familia' => 'Aznar / homologacion',
                'formula' => 'FTH = F1 x F2 x F3 x ... x Fn',
                'que' => 'Integra en un solo factor la cadena de homologaciones aplicadas a un comparable.',
                'para_que' => 'Permite llevar el comparable a condiciones equivalentes al sujeto.',
                'cuando' => 'Se usa despues de definir quÃ© variables sÃ­ se van a homologar.',
                'por_que' => 'Consolida el efecto conjunto de la matriz de ajustes.',
                'insumos' => 'Factores simples seleccionados por variable.',
                'salida' => 'Factor global de homologacion por comparable.',
            ],
            [
                'codigo' => 'AZ04',
                'nombre' => 'Valor unitario homologado',
                'familia' => 'Aznar / homologacion',
                'formula' => 'VUH = VUO x FDO x FAT x FTH',
                'que' => 'Obtiene el unitario final del comparable luego de ajustar oferta, tiempo y homologacion.',
                'para_que' => 'Sirve para construir la muestra depurada que sustentara el valor de mercado.',
                'cuando' => 'Se usa cuando el enfoque principal es comparacion de mercado.',
                'por_que' => 'Es la salida tecnica mas importante del bloque de homologacion.',
                'insumos' => 'Valor unitario de oferta, descuento, factor temporal y factor total de homologacion.',
                'salida' => 'Valor unitario homologado por comparable.',
            ],
            [
                'codigo' => 'AZ05',
                'nombre' => 'Factor de actualizacion temporal',
                'familia' => 'Aznar / homologacion',
                'formula' => 'FAT = (1 + i)^n',
                'que' => 'Actualiza el comparable a la fecha de corte del avalÃºo.',
                'para_que' => 'Sirve para incorporar variaciones de mercado entre la fecha de muestra y la fecha de referencia.',
                'cuando' => 'Se usa cuando hay desfase temporal relevante entre la muestra y el corte valuatorio.',
                'por_que' => 'El mercado cambia en el tiempo y la evidencia debe quedar en la misma fecha tecnica.',
                'insumos' => 'Tasa periodica y numero de periodos entre fecha de muestra y fecha de corte.',
                'salida' => 'Factor temporal de actualizacion.',
            ],
        ],
    ],
    [
        'grupo' => 'Depuracion estadistica y soporte de muestra',
        'items' => [
            [
                'codigo' => 'E01',
                'nombre' => 'Promedio aritmetico',
                'familia' => 'Estadistica',
                'formula' => 'xÌ„ = SUM(xi) / n',
                'que' => 'Resume el valor central de la muestra homologada.',
                'para_que' => 'Sirve como referencia rapida cuando la dispersion es baja y la muestra es homogenea.',
                'cuando' => 'Se usa despues de depurar outliers y validar consistencia.',
                'por_que' => 'Es una medida simple y conocida, pero sensible a extremos.',
                'insumos' => 'Valores unitarios homologados.',
                'salida' => 'Media de la muestra.',
            ],
            [
                'codigo' => 'E02',
                'nombre' => 'Mediana',
                'familia' => 'Estadistica',
                'formula' => 'Mediana = valor central ordenado',
                'que' => 'Ubica el punto medio de la muestra sin dejarse dominar por extremos.',
                'para_que' => 'Sirve como valor robusto cuando hay dispersion o asimetria.',
                'cuando' => 'Se usa cuando la muestra tiene pocos datos o algun sesgo visible.',
                'por_que' => 'Suele representar mejor el mercado cuando hay outliers.',
                'insumos' => 'Valores homologados ordenados.',
                'salida' => 'Mediana de la muestra.',
            ],
            [
                'codigo' => 'E03',
                'nombre' => 'Desviacion estandar',
                'familia' => 'Estadistica',
                'formula' => 's = sqrt(SUM((xi - xÌ„)^2)/(n-1))',
                'que' => 'Mide la dispersion de la muestra respecto a su promedio.',
                'para_que' => 'Sirve para leer homogeneidad y para alimentar otros indicadores de control.',
                'cuando' => 'Se usa en la fase de depuracion y validacion estadistica.',
                'por_que' => 'Sin medir dispersion no sabemos quÃ© tan confiable es el centro de la muestra.',
                'insumos' => 'Valores homologados y promedio.',
                'salida' => 'Desviacion estandar muestral.',
            ],
            [
                'codigo' => 'E04',
                'nombre' => 'Coeficiente de variacion',
                'familia' => 'Estadistica',
                'formula' => 'CV = s / xÌ„',
                'que' => 'Relaciona dispersion con nivel medio de la muestra.',
                'para_que' => 'Sirve para comparar calidad relativa entre muestras distintas.',
                'cuando' => 'Se usa para decidir si la muestra es aceptable o necesita mas depuracion.',
                'por_que' => 'Una dispersion alta puede invalidar una conclusion de mercado simple.',
                'insumos' => 'Promedio y desviacion estandar.',
                'salida' => 'Indicador relativo de dispersion.',
            ],
            [
                'codigo' => 'E05',
                'nombre' => 'Criterio de Chauvenet',
                'familia' => 'Depuracion',
                'formula' => '|xi - xÌ„| / s -> contraste probabilistico de exclusion',
                'que' => 'Evalua si un dato extremo puede excluirse racionalmente como atipico.',
                'para_que' => 'Sirve para limpiar la muestra sin arbitrariedad.',
                'cuando' => 'Se usa cuando hay comparables muy alejados del resto.',
                'por_que' => 'Ayuda a justificar tecnicamente por quÃ© una muestra no entra a la conclusion.',
                'insumos' => 'Media, desviacion y tamaÃ±o de muestra.',
                'salida' => 'Decision tecnica de conservar o excluir outlier.',
            ],
        ],
    ],
    [
        'grupo' => 'Enfoque de costo y depreciacion',
        'items' => [
            [
                'codigo' => 'C01',
                'nombre' => 'Costo de reposicion nuevo',
                'familia' => 'Costo',
                'formula' => 'CRN = Area construida x Costo unitario de reposicion',
                'que' => 'Estima cuÃ¡nto costaria reproducir o reponer la construccion a nuevo.',
                'para_que' => 'Sirve como base del enfoque de costo.',
                'cuando' => 'Se usa cuando el componente fisico tiene alta relevancia o falta mercado comparable suficiente.',
                'por_que' => 'Da una base tecnica del valor del mejoramiento construido.',
                'insumos' => 'Area y fuente de costo unitario confiable.',
                'salida' => 'Costo de reposicion bruto.',
            ],
            [
                'codigo' => 'C02',
                'nombre' => 'Depreciacion Fitto y Corvini',
                'familia' => 'Costo / depreciacion',
                'formula' => 'y = a(x^2) + bx + c',
                'que' => 'Calcula la depreciacion tecnica a partir de edad, vida util y estado de conservacion.',
                'para_que' => 'Sirve para llevar el costo nuevo a un factor neto razonable.',
                'cuando' => 'Se usa en construcciones existentes cuando aplica enfoque de costo.',
                'por_que' => 'Permite reconocer desgaste tecnico sin reducirlo solo a edad cronologica.',
                'insumos' => 'Edad, vida util, estado y coeficientes de tabla.',
                'salida' => 'Porcentaje de depreciacion y factor neto de construccion.',
            ],
            [
                'codigo' => 'C03',
                'nombre' => 'Valor depreciado de construccion',
                'familia' => 'Costo',
                'formula' => 'VDC = CRN x (1 - Depreciacion)',
                'que' => 'Convierte el costo nuevo en valor tecnico neto de la construccion.',
                'para_que' => 'Sirve para integrar el componente construido dentro del enfoque de costo.',
                'cuando' => 'Se usa luego de estimar depreciacion fisica, funcional o economica.',
                'por_que' => 'El bien no vale como nuevo si ya ha consumido parte de su vida util.',
                'insumos' => 'Costo de reposicion y factor de depreciacion.',
                'salida' => 'Valor depreciado del mejoramiento.',
            ],
            [
                'codigo' => 'C04',
                'nombre' => 'Valor por costo del inmueble',
                'familia' => 'Costo',
                'formula' => 'VC = Valor terreno + Valor construccion depreciada',
                'que' => 'Integra suelo y construccion bajo un enfoque de costo.',
                'para_que' => 'Sirve para concluir valor cuando este enfoque es principal o de contraste.',
                'cuando' => 'Se usa en inmuebles especiales, con mercado limitado o como prueba cruzada.',
                'por_que' => 'Entrega una lectura tecnica adicional frente al enfoque de mercado.',
                'insumos' => 'Valor del terreno y valor depreciado de la construccion.',
                'salida' => 'Valor total por enfoque de costo.',
            ],
        ],
    ],
    [
        'grupo' => 'Enfoque de ingresos y renta',
        'items' => [
            [
                'codigo' => 'R01',
                'nombre' => 'Renta bruta potencial',
                'familia' => 'Ingresos',
                'formula' => 'RBP = Canon unitario x Area rentable',
                'que' => 'Estima el ingreso bruto mensual o anual del inmueble.',
                'para_que' => 'Sirve como punto de partida del enfoque de renta.',
                'cuando' => 'Se usa cuando el bien se comporta como activo generador de flujos.',
                'por_que' => 'Sin ingreso base no existe enfoque de ingresos sostenible.',
                'insumos' => 'Canon de mercado y area rentable.',
                'salida' => 'Ingreso bruto potencial.',
            ],
            [
                'codigo' => 'R02',
                'nombre' => 'Ingreso neto operativo',
                'familia' => 'Ingresos',
                'formula' => 'INO = Ingresos efectivos - Gastos operativos - Vacancia',
                'que' => 'Determina el flujo neto atribuible al activo antes de deuda e impuestos.',
                'para_que' => 'Sirve para capitalizar o descontar ingresos.',
                'cuando' => 'Se usa en rentas estabilizadas o escenarios de flujo.',
                'por_que' => 'La renta valuatoria se soporta en ingreso neto, no solo en ingreso bruto.',
                'insumos' => 'Ingresos, gastos, vacancia y otros ajustes operativos.',
                'salida' => 'Ingreso neto operativo.',
            ],
            [
                'codigo' => 'R03',
                'nombre' => 'Capitalizacion directa',
                'familia' => 'Ingresos',
                'formula' => 'V = INO / R',
                'que' => 'Transforma un ingreso neto estabilizado en valor de mercado.',
                'para_que' => 'Sirve para activos maduros con flujos relativamente constantes.',
                'cuando' => 'Se usa cuando existe tasa de capitalizacion confiable y renta estabilizada.',
                'por_que' => 'Es una forma directa y eficiente de valorar inmuebles rentables.',
                'insumos' => 'Ingreso neto operativo y tasa de capitalizacion.',
                'salida' => 'Valor por capitalizacion directa.',
            ],
            [
                'codigo' => 'R04',
                'nombre' => 'Flujo de caja descontado',
                'familia' => 'Ingresos',
                'formula' => 'V = SUM(FCt / (1 + k)^t) + VR / (1 + k)^n',
                'que' => 'Valora el activo a partir de flujos periodicos y un valor de salida.',
                'para_que' => 'Sirve para rentas variables, estabilizacion futura o activos complejos.',
                'cuando' => 'Se usa cuando el comportamiento esperado cambia por periodos.',
                'por_que' => 'Captura mejor la realidad temporal de ingresos, gastos y salida.',
                'insumos' => 'Flujos proyectados, tasa de descuento y valor residual o terminal.',
                'salida' => 'Valor presente del activo por DCF.',
            ],
        ],
    ],
    [
        'grupo' => 'Residual, decision y modelos de soporte',
        'items' => [
            [
                'codigo' => 'D01',
                'nombre' => 'Metodo residual estatico',
                'familia' => 'Residual',
                'formula' => 'VR = Ingresos esperados - Costos totales - Utilidad promotor',
                'que' => 'Estima el valor remanente del suelo o del proyecto antes de compra.',
                'para_que' => 'Sirve para analizar viabilidad, compra o negociacion de lotes y proyectos.',
                'cuando' => 'Se usa en escenarios de desarrollo o reconversion con datos sinteticos.',
                'por_que' => 'Ayuda a saber cuÃ¡nto soporta pagar el proyecto por el terreno.',
                'insumos' => 'Ingresos, costos y utilidad esperada.',
                'salida' => 'Valor residual total y por m2.',
            ],
            [
                'codigo' => 'D02',
                'nombre' => 'Metodo residual dinamico',
                'familia' => 'Residual',
                'formula' => 'VR = VPN del proyecto - Utilidad requerida',
                'que' => 'Lleva el residual a valor presente considerando cronograma y tasa.',
                'para_que' => 'Sirve para proyectos con tiempos de desarrollo relevantes.',
                'cuando' => 'Se usa cuando la dimension temporal afecta significativamente la viabilidad.',
                'por_que' => 'Un proyecto no vale lo mismo hoy que al cierre del desarrollo.',
                'insumos' => 'Flujos del proyecto, tasa y utilidad objetivo.',
                'salida' => 'Valor residual descontado.',
            ],
            [
                'codigo' => 'D03',
                'nombre' => 'CRITIC',
                'familia' => 'Multicriterio',
                'formula' => 'wj âˆ Ïƒj x SUM(1 - rjk)',
                'que' => 'Asigna pesos objetivos a variables segun contraste e independencia informativa.',
                'para_que' => 'Sirve para ponderar variables sin depender solo del juicio experto.',
                'cuando' => 'Se usa cuando ya existe base comparable estructurada y variables numericas consistentes.',
                'por_que' => 'Premia variables con capacidad real de discriminar la muestra.',
                'insumos' => 'Matriz de datos normalizados, desviaciones y correlaciones.',
                'salida' => 'Pesos objetivos por variable.',
            ],
            [
                'codigo' => 'D04',
                'nombre' => 'AHP',
                'familia' => 'Multicriterio',
                'formula' => 'Aw = Î»max w',
                'que' => 'Pondera factores y subfactores por comparacion pareada y consistencia.',
                'para_que' => 'Sirve para modelos donde la experiencia del perito debe estructurarse formalmente.',
                'cuando' => 'Se usa en valoraciÃ³n cualitativa, posesiÃ³n y jerarquÃ­as de criterio.',
                'por_que' => 'Convierte juicio experto en una estructura trazable y consistente.',
                'insumos' => 'Matrices pareadas, escala Saaty y razon de consistencia.',
                'salida' => 'Pesos subjetivos consistentes.',
            ],
        ],
    ],
];
$catalogoFormulasPorCodigo = [];
foreach ($catalogoFormulasValuatorias as $grupoFormulaBase) {
    foreach ((array)($grupoFormulaBase['items'] ?? []) as $formulaBase) {
        $codigoBase = trim((string)($formulaBase['codigo'] ?? ''));
        if ($codigoBase !== '') {
            $modoFormula = $clasificarFormulaComparables($codigoBase, (string)($formulaBase['familia'] ?? ''), (string)($formulaBase['formula'] ?? ''));
            $usoFormula = $clasificarFormulaAplicacion($codigoBase, (string)($formulaBase['familia'] ?? ''), (string)($formulaBase['formula'] ?? ''), (string)($formulaBase['insumos'] ?? ''));
            $formulaBase['entrada_comparables'] = $modoFormula['modo'];
            $formulaBase['entrada_comparables_detalle'] = $modoFormula['detalle'];
            $formulaBase['entrada_comparables_tag'] = $modoFormula['tag'];
            $formulaBase['aplicacion_tecnica'] = $usoFormula['tipo'];
            $formulaBase['destino_tecnico'] = $usoFormula['destino'];
            $formulaBase['momento_tecnico'] = $usoFormula['momento'];
            $formulaBase['fuente_tecnica'] = $usoFormula['fuente'];
            $formulaBase['variables_tecnicas'] = $usoFormula['variables'];
            $formulaBase['campos_tecnicos'] = $usoFormula['campos'];
            $formulaBase['nota_tecnica'] = $usoFormula['nota'];
            $catalogoFormulasPorCodigo[$codigoBase] = $formulaBase;
        }
    }
}
$formulasAznar = [
    [
        'codigo' => 'AZT01',
        'nombre' => 'Actualizacion por indices de precios',
        'familia' => 'Aznar / tiempo',
        'formula' => 'Fac = IPCa / IPCp',
        'que' => 'Homologa referencias con fechas distintas a un mismo punto de tiempo usando un indice de precios.',
        'para_que' => 'Sirve para actualizar comparables cuando la muestra tiene desfase temporal frente a la fecha del avaluo.',
        'cuando' => 'Aplica cuando existe un indice tecnico confiable para el tipo de activo o insumo.',
        'por_que' => 'Permite llevar el precio historico a valor equivalente de fecha de corte sin mezclar cambios fisicos.',
        'insumos' => 'Indice de precios actual e indice de precios pasado.',
        'salida' => 'Factor de actualizacion temporal por indices.',
    ],
    [
        'codigo' => 'AZT02',
        'nombre' => 'Tasa de variacion intermensual inmobiliaria',
        'familia' => 'Aznar / tiempo',
        'formula' => 'i = (Va / Vo)^(1/n) - 1',
        'que' => 'Obtiene la tasa intermensual promedio del mercado entre dos momentos observados.',
        'para_que' => 'Sirve para estimar una tasa periodica cuando no se trabaja con indices externos.',
        'cuando' => 'Aplica cuando se conoce el valor medio del mercado en dos fechas y los meses transcurridos.',
        'por_que' => 'Convierte un cambio acumulado de mercado en una tasa periodica util para actualizar muestras.',
        'insumos' => 'Valor actual, valor pasado y numero de meses.',
        'salida' => 'Tasa intermensual inmobiliaria.',
    ],
    [
        'codigo' => 'AZT03',
        'nombre' => 'Actualizacion por tasa intermensual',
        'familia' => 'Aznar / tiempo',
        'formula' => 'Fac = (1 + i)^n',
        'que' => 'Convierte una tasa intermensual inmobiliaria en un factor de actualizacion acumulado.',
        'para_que' => 'Sirve para llevar una muestra de una fecha pasada a la fecha tecnica del estudio.',
        'cuando' => 'Aplica cuando la variacion del mercado se modela con tasa intermensual.',
        'por_que' => 'Mantiene coherencia temporal entre sujeto y comparables dentro del enfoque de mercado.',
        'insumos' => 'Tasa intermensual y numero de meses.',
        'salida' => 'Factor acumulado de actualizacion.',
    ],
    [
        'codigo' => 'AZZ01',
        'nombre' => 'Factor de zona',
        'familia' => 'Aznar / zona',
        'formula' => 'Fzo = Calificacion sujeto / Calificacion comparable',
        'que' => 'Ajusta la diferencia de localizacion macro entre sujeto y comparable con una escala de zonas predefinidas.',
        'para_que' => 'Sirve para reconocer diferencias entre zonas comerciales, residenciales o turisticas.',
        'cuando' => 'Aplica cuando existe diferencia notable de zona y una tabla de calificacion consistente.',
        'por_que' => 'El mercado no paga igual por inmuebles equivalentes ubicados en zonas distintas.',
        'insumos' => 'Tabla de zonas y calificaciones de sujeto y comparable.',
        'salida' => 'Factor de homologacion por zona.',
    ],
    [
        'codigo' => 'AZZ02',
        'nombre' => 'Factor por ubicacion en bloque o manzana',
        'familia' => 'Aznar / ubicacion',
        'formula' => 'Fpb = Ipbs / Ipbc',
        'que' => 'Homologa la posicion relativa del inmueble dentro de la manzana o bloque.',
        'para_que' => 'Sirve para distinguir manzanero, cabecero, dos frentes, esquina, medianero o interior.',
        'cuando' => 'Aplica cuando la posicion dentro de la manzana incide en visibilidad o aprovechamiento.',
        'por_que' => 'La ubicacion puntual dentro del bloque puede cambiar la exposicion y el valor unitario.',
        'insumos' => 'Indice de posicion del sujeto e indice de posicion del comparable.',
        'salida' => 'Factor por posicion en el bloque.',
    ],
    [
        'codigo' => 'AZE01',
        'nombre' => 'Factor por edad - Criterio Mexico I',
        'familia' => 'Aznar / edad',
        'formula' => 'Fed = 0.20 + ((VUTs^1.4 - Es^1.4) / (VUTc^1.4 - Ec^1.4)) * 0.80',
        'que' => 'Homologa la edad entre sujeto y comparable reconociendo que una parte del valor pertenece al terreno y otra a la construccion.',
        'para_que' => 'Sirve para ajustar comparables cuando la edad cronologica tiene incidencia economica clara.',
        'cuando' => 'Aplica en inmuebles urbanos con vidas utiles comparables y cuando se usa el criterio Mexico I.',
        'por_que' => 'La edad influye en el valor, pero no todo el valor del inmueble se deprecia igual que la construccion.',
        'insumos' => 'Vida util total y edad cronologica de sujeto y comparable.',
        'salida' => 'Factor de homologacion por edad con lectura directa sobre el comparable.',
    ],
    [
        'codigo' => 'AZE02',
        'nombre' => 'Factor por edad - Criterio Mexico II',
        'familia' => 'Aznar / edad',
        'formula' => 'Fed_edad = 1 - [-1 * ((((EE / VUT)^1.4) - 1) * FEC / 10)]',
        'que' => 'Calcula un factor de edad que incorpora tambien el estado de conservacion del inmueble.',
        'para_que' => 'Sirve para ajustar la depreciacion fisica con una lectura mas realista que la sola edad cronologica.',
        'cuando' => 'Aplica cuando se quiere considerar edad efectiva, vida util total y factor de conservacion.',
        'por_que' => 'Dos inmuebles con la misma edad pueden tener comportamientos economicos distintos por su conservacion.',
        'insumos' => 'Edad efectiva, vida util total y factor FEC.',
        'salida' => 'Factor individual de edad para luego relacionar sujeto y comparable.',
    ],
    [
        'codigo' => 'AZE03',
        'nombre' => 'Factor final por edad',
        'familia' => 'Aznar / edad',
        'formula' => 'Fed_final = Fed_sujeto / Fed_comparable',
        'que' => 'Convierte los factores individuales de edad en un factor final de homologacion aplicable al comparable.',
        'para_que' => 'Sirve para concluir el ajuste final por edad una vez calculado el factor del sujeto y del comparable.',
        'cuando' => 'Aplica despues de usar Heidecke, Mexico I o Mexico II.',
        'por_que' => 'El ajuste operativo final siempre debe expresarse frente al comparable que se va a homogeneizar.',
        'insumos' => 'Factor de edad del sujeto y factor de edad del comparable.',
        'salida' => 'Factor final de homologacion por edad.',
    ],
    [
        'codigo' => 'AZC01',
        'nombre' => 'Factor FEC de Ross Heidecke',
        'familia' => 'Aznar / conservacion',
        'formula' => 'FEC = valor de tabla segun estado y calificacion',
        'que' => 'Asigna un factor de conservacion a partir de una tabla graduada de estados fisicos.',
        'para_que' => 'Sirve como insumo del criterio Mexico II y de otros ajustes de conservacion.',
        'cuando' => 'Aplica cuando se califica el inmueble en estados como nuevo, regular, reparacion sencilla o en desecho.',
        'por_que' => 'Estandariza la conservacion en una escala trazable y comparable.',
        'insumos' => 'Estado de conservacion y calificacion Ross Heidecke.',
        'salida' => 'Factor FEC para el inmueble evaluado.',
    ],
    [
        'codigo' => 'AZC02',
        'nombre' => 'Factor de estado de conservacion - Heidecke',
        'familia' => 'Aznar / conservacion',
        'formula' => 'Fec = Es / Ec',
        'que' => 'Relaciona el estado de conservacion del sujeto frente al del comparable.',
        'para_que' => 'Sirve para homogeneizar comparables cuando la conservacion es un diferencial de mercado claro.',
        'cuando' => 'Aplica cuando ambos inmuebles fueron calificados con la misma escala de conservacion.',
        'por_que' => 'Permite ajustar directamente la condicion fisica relativa entre dos inmuebles.',
        'insumos' => 'Estado o factor del sujeto y estado o factor del comparable.',
        'salida' => 'Factor de homologacion por conservacion.',
    ],
    [
        'codigo' => 'AZC03',
        'nombre' => 'Factor de estado de conservacion - Direccion General de Catastro',
        'familia' => 'Aznar / conservacion',
        'formula' => 'Fec = Factor normalizado sujeto / Factor normalizado comparable',
        'que' => 'Homologa el estado de conservacion con una tabla normalizada usada por catastro de Espana.',
        'para_que' => 'Sirve para comparar inmuebles con estados como normal, regular, deficiente o ruinoso.',
        'cuando' => 'Aplica cuando el analista adopta la tabla de calificacion DGC Espana.',
        'por_que' => 'Brinda una segunda ruta metodologica distinta a Ross Heidecke para el mismo fenomeno.',
        'insumos' => 'Factor normalizado del sujeto y del comparable segun la tabla adoptada.',
        'salida' => 'Factor de homologacion por conservacion con enfoque DGC.',
    ],
    [
        'codigo' => 'AZO01',
        'nombre' => 'Factor por obsolescencia funcional',
        'familia' => 'Aznar / obsolescencia',
        'formula' => 'Fof = 1 - (Ct / CRN)',
        'que' => 'Descuenta del valor de reposicion el costo necesario para adecuar el inmueble a exigencias modernas.',
        'para_que' => 'Sirve para reconocer deficiencias funcionales no explicadas solo por la edad.',
        'cuando' => 'Aplica cuando el inmueble requiere inversiones de adecuacion para alcanzar uso competitivo actual.',
        'por_que' => 'La obsolescencia funcional puede castigar valor aunque la estructura siga en pie.',
        'insumos' => 'Costo necesario de adecuacion y costo de reposicion nuevo.',
        'salida' => 'Factor de ajuste por obsolescencia funcional.',
    ],
    [
        'codigo' => 'AZS01',
        'nombre' => 'Factor por superficie construida - Propuesta 1',
        'familia' => 'Aznar / superficie construida',
        'formula' => 'Fsc = (Scc / Scs)^(1/10)',
        'que' => 'Homologa diferencias de superficie construida suponiendo que el valor cambia en una decima parte del cambio de area.',
        'para_que' => 'Sirve para ajustar comparables con mayor o menor area construida que el sujeto.',
        'cuando' => 'Aplica cuando la diferencia de construccion es relevante y el mercado castiga o premia tamano.',
        'por_que' => 'La superficie construida modifica el valor unitario, pero no en proporcion lineal.',
        'insumos' => 'Superficie construida del comparable y del sujeto.',
        'salida' => 'Factor de homologacion por area construida.',
    ],
    [
        'codigo' => 'AZS02',
        'nombre' => 'Factor por superficie construida - Propuesta 2',
        'familia' => 'Aznar / superficie construida',
        'formula' => 'Fsc = [((SC / SS) - 1) / 10] + 1',
        'que' => 'Ajusta diferencias de area construida con una expresion lineal simplificada sobre la relacion comparable-sujeto.',
        'para_que' => 'Sirve como alternativa operativa a la propuesta exponencial cuando se quiere una lectura mas directa.',
        'cuando' => 'Aplica cuando existe diferencia de superficies entre sujeto y comparable y se adopta la propuesta 2.',
        'por_que' => 'Brinda una forma sencilla de reflejar el efecto del tamano sobre el valor unitario.',
        'insumos' => 'Superficie construida del comparable y del sujeto.',
        'salida' => 'Factor lineal de ajuste por superficie construida.',
    ],
    [
        'codigo' => 'AZQ01',
        'nombre' => 'Factor por calidad de la vivienda',
        'familia' => 'Aznar / calidad',
        'formula' => 'Fcv = Cs / Cc',
        'que' => 'Homologa diferencias de calidad integral de la vivienda entre sujeto y comparable.',
        'para_que' => 'Sirve para ajustar acabados, diseno, confort y nivel constructivo con una sola lectura.',
        'cuando' => 'Aplica cuando el manual clasifica ambos inmuebles por tipo o indice de calidad.',
        'por_que' => 'La calidad del producto residencial se traduce en disposicion a pagar y debe quedar visible en la homologacion.',
        'insumos' => 'Indice de calidad del sujeto e indice de calidad del comparable.',
        'salida' => 'Factor de homologacion por calidad de vivienda.',
    ],
    [
        'codigo' => 'AZQ02',
        'nombre' => 'Factor por calidad general del proyecto',
        'familia' => 'Aznar / calidad',
        'formula' => 'Fcp = Cps / Cpc',
        'que' => 'Compara la calidad general del proyecto o conjunto del sujeto frente al comparable.',
        'para_que' => 'Sirve para reconocer diferencias de concepto urbanistico, iluminacion, ventilacion y confort general.',
        'cuando' => 'Aplica en propiedades sometidas a proyecto, conjunto o condominio con identidad comun.',
        'por_que' => 'El valor no depende solo de la unidad; tambien del proyecto que la contiene.',
        'insumos' => 'Indice de calidad del proyecto sujeto y del comparable.',
        'salida' => 'Factor de homologacion por calidad del proyecto.',
    ],
    [
        'codigo' => 'AZQ03',
        'nombre' => 'Factor por obras comunes en condominio',
        'familia' => 'Aznar / calidad',
        'formula' => 'Foc = Indice obras comunes sujeto / Indice obras comunes comparable',
        'que' => 'Reconoce el aporte de las obras comunes y amenidades del condominio en el valor del inmueble.',
        'para_que' => 'Sirve para homogeneizar copropiedades con distinta calidad de areas comunes.',
        'cuando' => 'Aplica cuando el bien pertenece a condominio o conjunto con servicios compartidos.',
        'por_que' => 'Las obras comunes modifican la experiencia de uso y el precio de mercado del producto final.',
        'insumos' => 'Indice de obras comunes del sujeto y del comparable.',
        'salida' => 'Factor de homologacion por obras comunes.',
    ],
    [
        'codigo' => 'AZU03',
        'nombre' => 'Factor por uso del suelo - Propuesta 1',
        'familia' => 'Aznar / uso del suelo',
        'formula' => 'Fus = 0.20 * (Cluss / Clusc) + 0.80',
        'que' => 'Compara el aprovechamiento del suelo a partir de la relacion construccion-terreno entre sujeto y comparable.',
        'para_que' => 'Sirve para homogeneizar inmuebles donde cambia la intensidad del uso del lote.',
        'cuando' => 'Aplica cuando existe diferencia relevante en la relacion construccion-terreno.',
        'por_que' => 'El suelo mejor aprovechado suele reflejar mayor utilidad economica y mejor posicion competitiva.',
        'insumos' => 'Relacion construccion/terreno del sujeto y del comparable.',
        'salida' => 'Factor por intensidad de uso del suelo.',
    ],
    [
        'codigo' => 'AZU04',
        'nombre' => 'Factor por uso del suelo - Propuesta 2 Mexico',
        'familia' => 'Aznar / uso del suelo',
        'formula' => 'Fus = 1 / [((((STS / STC) / (SCS / SCC)) - 1) / 10) + 1]',
        'que' => 'Ajusta el aprovechamiento del suelo con una formulacion basada en superficies de terreno y construccion de sujeto y comparable.',
        'para_que' => 'Sirve como segunda propuesta para homogenizar intensidad de uso del lote.',
        'cuando' => 'Aplica cuando el analista adopta la formulacion mexicana del capitulo de inmuebles urbanos.',
        'por_que' => 'Ofrece una lectura alternativa del mismo fenomeno de relacion construccion-terreno.',
        'insumos' => 'Superficies de terreno y construccion de sujeto y comparable.',
        'salida' => 'Factor alternativo de homologacion por uso del suelo.',
    ],
    [
        'codigo' => 'AZL01',
        'nombre' => 'Factor por area - Estado de Mexico',
        'familia' => 'Aznar / suelos urbanos',
        'formula' => 'Fa = 0.25 * (Alt / Alv) + 0.75',
        'que' => 'Homologa tamano de lotes urbanos tomando como referencia un lote tipo frente al lote a valorar.',
        'para_que' => 'Sirve para corregir el efecto del tamano del lote sobre el valor unitario del suelo.',
        'cuando' => 'Aplica en avaluos de suelos urbanos bajo el criterio del Estado de Mexico.',
        'por_que' => 'A mayor area, el valor unitario del suelo tiende a disminuir y esta formula busca capturarlo.',
        'insumos' => 'Area del lote tipo y area del lote a valorar.',
        'salida' => 'Factor por area para suelos urbanos.',
    ],
    [
        'codigo' => 'AZL02',
        'nombre' => 'Factor por area - Dante Guerrero',
        'familia' => 'Aznar / suelos urbanos',
        'formula' => 'Fa = Flt / Flv',
        'que' => 'Calcula el coeficiente de area usando factores tomados de una tabla por superficies.',
        'para_que' => 'Sirve para homogenizar lotes grandes y pequenos mediante una escala discreta.',
        'cuando' => 'Aplica cuando el analista adopta la tabla de factores del propio autor.',
        'por_que' => 'Sustituye una sola ecuacion por una escala empirica de area ya calibrada.',
        'insumos' => 'Factor del lote tipo y factor del lote a valorar segun la tabla.',
        'salida' => 'Factor de area por tabla Dante Guerrero.',
    ],
    [
        'codigo' => 'AZL03',
        'nombre' => 'Factor por area - ONT Costa Rica',
        'familia' => 'Aznar / suelos urbanos',
        'formula' => 'Fa = At^beta / Av^alpha',
        'que' => 'Homologa el area del lote con exponentes que cambian por rango de superficie.',
        'para_que' => 'Sirve para introducir sensibilidad distinta segun el tamano del terreno urbano.',
        'cuando' => 'Aplica cuando se adopta la propuesta del Organo de Normalizacion Tecnica de Costa Rica.',
        'por_que' => 'No todos los rangos de area se comportan igual, por eso la formula usa exponentes variables.',
        'insumos' => 'Area del lote tipo, area del lote a valorar y parametros alpha y beta de la tabla.',
        'salida' => 'Factor por area con parametros por rango.',
    ],
    [
        'codigo' => 'AZL04',
        'nombre' => 'Factor por area - Tributacion Costa Rica',
        'familia' => 'Aznar / suelos urbanos',
        'formula' => 'Fa = (Alt / Alv)^0.33',
        'que' => 'Ajusta el tamano del lote con un exponente fijo de un tercio aproximado.',
        'para_que' => 'Sirve para correcciones rapidas de area en suelos urbanos.',
        'cuando' => 'Aplica cuando se usa la propuesta de la Direccion General de Tributacion de Costa Rica.',
        'por_que' => 'Es una regla compacta y facil de operar en estudios de suelo urbano.',
        'insumos' => 'Area del lote tipo y area del lote a valorar.',
        'salida' => 'Factor por area con exponente 0.33.',
    ],
    [
        'codigo' => 'AZL05',
        'nombre' => 'Factor por area - Direccion General de Catastro Espana',
        'familia' => 'Aznar / suelos urbanos',
        'formula' => 'Fa = pieza por tramos segun S / Sm',
        'que' => 'Aplica coeficientes distintos a la superficie minima y a la superficie excedente segun la relacion entre el lote y una superficie minima.',
        'para_que' => 'Sirve para lotes urbanos cuando el analista adopta la metodologia catastral espanola.',
        'cuando' => 'Aplica si el estudio trabaja con superficie minima normativa de referencia.',
        'por_que' => 'Diferencia el tratamiento del area base y del exceso, que no siempre valen igual.',
        'insumos' => 'Superficie del lote y superficie minima Sm.',
        'salida' => 'Factor por area construido por tramos.',
    ],
];
$formulasComplementarias = [
    [
        'codigo' => 'M03',
        'nombre' => 'Factor de fuente o de oferta',
        'familia' => 'Homologacion clasica',
        'formula' => 'Fr = 0.90 en oferta; Fr = 1.00 en negociacion cerrada',
        'que' => 'Introduce una reduccion estandar al precio de inmuebles en oferta para reconocer optimismo comercial.',
        'para_que' => 'Sirve para depurar muestras publicadas cuando aun no representan precio efectivo de cierre.',
        'cuando' => 'Aplica cuando la fuente es oferta abierta y no negocio perfeccionado.',
        'por_que' => 'Los precios de oferta suelen incorporar deseo de vender y margen de negociacion.',
        'insumos' => 'Tipo de fuente: oferta o negociacion efectiva.',
        'salida' => 'Factor de ajuste comercial por fuente.',
    ],
    [
        'codigo' => 'M04',
        'nombre' => 'Factor de transposicion o de ubicacion',
        'familia' => 'Homologacion clasica',
        'formula' => 'Ft = Vo_sujeto / Vo_comparable',
        'que' => 'Homologa comparables situados en calles o sectores con distinta fuerza comercial mediante un valor unitario oficial de referencia.',
        'para_que' => 'Sirve para corregir ubicacion cuando se dispone de valores oficiales o subceros por calle, tramo o sector.',
        'cuando' => 'Aplica cuando la muestra y el sujeto comparten mercado amplio, pero no la misma posicion relativa dentro de la red vial o comercial.',
        'por_que' => 'La calle o frente comercial puede tener distinta deseabilidad y eso afecta el precio base del inmueble.',
        'insumos' => 'Valor oficial o subcero del sujeto y del comparable.',
        'salida' => 'Factor de transposicion por ubicacion relativa.',
    ],
    [
        'codigo' => 'M05',
        'nombre' => 'Factor de area empirico',
        'familia' => 'Homologacion clasica',
        'formula' => 'Fa = (Area elemento investigado / Area inmueble tasable)^n',
        'que' => 'Ajusta diferencias de tamano con una expresion empirica de potencia sobre la relacion de areas.',
        'para_que' => 'Sirve para homologar inmuebles comparables cuando el tamano de la unidad influye en el valor unitario.',
        'cuando' => 'Aplica con n = 0,125 cuando la relacion de areas comparable / sujeto es mayor a 0,7; en caso contrario n = 0,25.',
        'por_que' => 'El impacto del area sobre el precio unitario no siempre es lineal y depende de la magnitud de la diferencia.',
        'insumos' => 'Area del elemento investigado, area del inmueble tasable y regla de eleccion del exponente n.',
        'salida' => 'Factor de ajuste por area con criterio empirico.',
    ],
];
foreach ($formulasAznar as $formulaAznar) {
    $modoFormula = $clasificarFormulaComparables((string)($formulaAznar['codigo'] ?? ''), (string)($formulaAznar['familia'] ?? ''), (string)($formulaAznar['formula'] ?? ''));
    $usoFormula = $clasificarFormulaAplicacion((string)($formulaAznar['codigo'] ?? ''), (string)($formulaAznar['familia'] ?? ''), (string)($formulaAznar['formula'] ?? ''), (string)($formulaAznar['insumos'] ?? ''));
    $formulaAznar['entrada_comparables'] = $modoFormula['modo'];
    $formulaAznar['entrada_comparables_detalle'] = $modoFormula['detalle'];
    $formulaAznar['entrada_comparables_tag'] = $modoFormula['tag'];
    $formulaAznar['aplicacion_tecnica'] = $usoFormula['tipo'];
    $formulaAznar['destino_tecnico'] = $usoFormula['destino'];
    $formulaAznar['momento_tecnico'] = $usoFormula['momento'];
    $formulaAznar['fuente_tecnica'] = $usoFormula['fuente'];
    $formulaAznar['variables_tecnicas'] = $usoFormula['variables'];
    $formulaAznar['campos_tecnicos'] = $usoFormula['campos'];
    $formulaAznar['nota_tecnica'] = $usoFormula['nota'];
    $catalogoFormulasPorCodigo[$formulaAznar['codigo']] = $formulaAznar;
}
foreach ($formulasComplementarias as $formulaComplementaria) {
    $modoFormula = $clasificarFormulaComparables((string)($formulaComplementaria['codigo'] ?? ''), (string)($formulaComplementaria['familia'] ?? ''), (string)($formulaComplementaria['formula'] ?? ''));
    $usoFormula = $clasificarFormulaAplicacion((string)($formulaComplementaria['codigo'] ?? ''), (string)($formulaComplementaria['familia'] ?? ''), (string)($formulaComplementaria['formula'] ?? ''), (string)($formulaComplementaria['insumos'] ?? ''));
    $formulaComplementaria['entrada_comparables'] = $modoFormula['modo'];
    $formulaComplementaria['entrada_comparables_detalle'] = $modoFormula['detalle'];
    $formulaComplementaria['entrada_comparables_tag'] = $modoFormula['tag'];
    $formulaComplementaria['aplicacion_tecnica'] = $usoFormula['tipo'];
    $formulaComplementaria['destino_tecnico'] = $usoFormula['destino'];
    $formulaComplementaria['momento_tecnico'] = $usoFormula['momento'];
    $formulaComplementaria['fuente_tecnica'] = $usoFormula['fuente'];
    $formulaComplementaria['variables_tecnicas'] = $usoFormula['variables'];
    $formulaComplementaria['campos_tecnicos'] = $usoFormula['campos'];
    $formulaComplementaria['nota_tecnica'] = $usoFormula['nota'];
    $catalogoFormulasPorCodigo[$formulaComplementaria['codigo']] = $formulaComplementaria;
}
$catalogoFormulasSecciones = [
    [
        'clave' => 'base_metodologica',
        'titulo' => 'Base metodologica general',
        'subgrupos' => [
            ['clave' => 'base_mercado', 'titulo' => 'Mercado y homologacion base', 'codigos' => ['M01', 'M02', 'AZ01', 'AZ02', 'AZ03', 'AZ04', 'AZ05']],
            ['clave' => 'base_clasica', 'titulo' => 'Homologacion clasica complementaria', 'codigos' => ['M03', 'M04', 'M05']],
            ['clave' => 'base_estadistica', 'titulo' => 'Depuracion estadistica', 'codigos' => ['E01', 'E02', 'E03', 'E04', 'E05']],
            ['clave' => 'base_costos', 'titulo' => 'Costo e ingresos', 'codigos' => ['C01', 'C02', 'C03', 'C04', 'R01', 'R02', 'R03', 'R04', 'D01', 'D02', 'D03', 'D04']],
        ],
    ],
    [
        'clave' => 'aznar_inmuebles_urbanos',
        'titulo' => 'Aznar - inmuebles urbanos',
        'subgrupos' => [
            ['clave' => 'az_tiempo', 'titulo' => 'Actualizacion en el tiempo', 'codigos' => ['AZT01', 'AZT02', 'AZT03']],
            ['clave' => 'az_edad_conservacion', 'titulo' => 'Edad y conservacion', 'codigos' => ['AZE01', 'AZE02', 'AZE03', 'AZC01', 'AZC02', 'AZC03']],
            ['clave' => 'az_zona_ubicacion', 'titulo' => 'Zona y ubicacion', 'codigos' => ['AZZ01', 'AZZ02']],
            ['clave' => 'az_superficie', 'titulo' => 'Superficie construida', 'codigos' => ['AZS01', 'AZS02']],
            ['clave' => 'az_calidad', 'titulo' => 'Calidad y proyecto', 'codigos' => ['AZQ01', 'AZQ02', 'AZQ03']],
            ['clave' => 'az_uso_obsolescencia', 'titulo' => 'Uso del suelo y obsolescencia', 'codigos' => ['AZU03', 'AZU04', 'AZO01']],
        ],
    ],
    [
        'clave' => 'aznar_suelos_urbanos',
        'titulo' => 'Aznar - suelos urbanos',
        'subgrupos' => [
            ['clave' => 'suelo_area', 'titulo' => 'Factor por area o superficie', 'codigos' => ['AZL01', 'AZL02', 'AZL03', 'AZL04', 'AZL05']],
        ],
    ],
];
foreach ($catalogoFormulasSecciones as &$seccionFormula) {
    foreach ($seccionFormula['subgrupos'] as &$subgrupoFormula) {
        $subgrupoFormula['items'] = [];
        foreach ((array)($subgrupoFormula['codigos'] ?? []) as $codigoFormulaSeccion) {
            if (isset($catalogoFormulasPorCodigo[$codigoFormulaSeccion])) {
                $subgrupoFormula['items'][] = $catalogoFormulasPorCodigo[$codigoFormulaSeccion];
            }
        }
    }
    unset($subgrupoFormula);
}
unset($seccionFormula);
$catalogoFormulasListado = array_values($catalogoFormulasPorCodigo);
usort($catalogoFormulasListado, static function (array $a, array $b): int {
    return strcmp((string)($a['codigo'] ?? ''), (string)($b['codigo'] ?? ''));
});
$catalogoFormulasCategorias = [];
foreach ($catalogoFormulasListado as $formulaListadoCategoria) {
    $familiaCategoria = trim((string)($formulaListadoCategoria['familia'] ?? ''));
    if ($familiaCategoria === '') continue;
    $categoriaBase = trim((string)preg_replace('/\s*\/.*$/', '', $familiaCategoria));
    if ($categoriaBase === '') $categoriaBase = $familiaCategoria;
    $catalogoFormulasCategorias[$categoriaBase] = true;
}
$catalogoFormulasCategorias = array_keys($catalogoFormulasCategorias);
sort($catalogoFormulasCategorias, SORT_NATURAL | SORT_FLAG_CASE);
$catalogoFormulasDestinos = [];
foreach ($catalogoFormulasListado as $formulaListadoDestino) {
    $destinoCategoria = trim((string)($formulaListadoDestino['destino_tecnico'] ?? ''));
    if ($destinoCategoria === '') continue;
    $catalogoFormulasDestinos[$destinoCategoria] = true;
}
$catalogoFormulasDestinos = array_keys($catalogoFormulasDestinos);
sort($catalogoFormulasDestinos, SORT_NATURAL | SORT_FLAG_CASE);
$subtipos = [
    'Casa' => ['Casa unifamiliar', 'Casa bifamiliar', 'Casa campestre', 'Casa comercial'],
    'Apartamento' => ['Apartamento VIS', 'Apartamento no VIS', 'Apartamento turistico', 'Penthouse', 'Apartaestudio'],
    'Lote' => ['Lote urbano', 'Lote rural', 'Lote comercial', 'Lote industrial', 'Lote institucional'],
    'Local' => ['Local a pie de calle', 'Local en centro comercial', 'Local de esquina', 'Local ancla'],
    'Oficina' => ['Oficina tradicional', 'Oficina corporativa', 'Consultorio administrativo', 'Coworking'],
    'Bodega' => ['Bodega logistica', 'Bodega industrial', 'Bodega liviana', 'Bodega con local'],
    'Consultorio' => ['Consultorio medico', 'Consultorio odontologico', 'Consultorio especializado'],
    'Edificio' => ['Edificio residencial', 'Edificio mixto', 'Edificio comercial'],
    'Finca' => ['Finca recreativa', 'Finca productiva', 'Finca mixta'],
    'Hotel / hospedaje' => ['Hotel', 'Hostal', 'Apartahotel'],
    'Parqueadero' => ['Parqueadero simple', 'Parqueadero doble', 'Lote parqueadero'],
];
$variablesPorTipologia = [
    'Casa' => ['Area terreno', 'Area construida', 'Area privada', 'Habitaciones', 'Banos', 'Parqueaderos', 'Pisos', 'Antiguedad', 'Edad aparente', 'Estado fisico', 'Estado conservacion', 'Calidad acabados', 'Ubicacion', 'Tipo de casa', 'Distribucion funcional', 'Patio / terraza util', 'Tipo de parqueadero', 'Estado de remodelacion', 'Entorno urbano', 'Potencial de ampliacion / uso', 'Cobertura de servicios'],
    'Apartamento' => ['Area privada', 'Area balcones / terrazas', 'Area comun de uso exclusivo', 'Habitaciones', 'Banos', 'Parqueaderos', 'Piso', 'Antiguedad', 'Edad aparente', 'Estado fisico', 'Estado conservacion', 'Calidad acabados', 'Ubicacion', 'Calidad PH y zonas comunes', 'Vista y altura', 'Distribucion funcional', 'Tipo de parqueadero', 'Deposito', 'Administracion mensual relativa', 'Amenidades PH', 'Ventilacion e impacto de ruido'],
    'Lote' => ['Area terreno', 'Frente', 'Fondo', 'Forma geometrica', 'Fondo equivalente', 'Semaforo relacion frente-fondo', 'Topografia', 'Uso del suelo', 'Tratamiento urbanistico', 'Ubicacion', 'Disponibilidad de servicios', 'Via de acceso', 'Urbanismo del sector', 'Afectaciones del predio', 'Indice de ocupacion', 'Indice de construccion', 'Altura normativa', 'Retiros normativos'],
    'Local' => ['Area privada', 'Area mezzanine / bodega interna', 'Banos', 'Parqueaderos', 'Antiguedad', 'Estado fisico', 'Estado conservacion', 'Exposicion comercial', 'Ubicacion', 'Posicion en corredor', 'Frente comercial', 'Flujo peatonal', 'Flujo vehicular', 'Nivel de acceso', 'Altura libre', 'Soporte de parqueo comercial', 'Uso permitido'],
    'Oficina' => ['Area privada', 'Banos', 'Parqueaderos', 'Piso', 'Antiguedad', 'Estado fisico', 'Estado conservacion', 'Ubicacion', 'Tipo de oficina', 'Categoria del edificio', 'Divisiones interiores', 'Iluminacion natural', 'Parqueaderos visitantes', 'Dotacion tecnica', 'Servicios del edificio'],
    'Bodega' => ['Area terreno', 'Area construida', 'Area de oficinas', 'Area de patio / maniobras', 'Area mezzanine', 'Altura libre', 'Capacidad de carga', 'Banos', 'Parqueaderos', 'Antiguedad', 'Estado fisico', 'Ubicacion', 'Acceso de carga', 'Estructura y piso industrial', 'Energia y red contra incendio', 'Uso normativo'],
    'Consultorio' => ['Area privada', 'Banos', 'Parqueaderos', 'Piso', 'Antiguedad', 'Estado fisico', 'Estado conservacion', 'Ubicacion', 'Uso salud habilitable', 'Tipo de consultorio', 'Edificio medico comparable', 'Recepcion / espera', 'Deposito / apoyo', 'Cumplimiento de habilitacion', 'Ascensor camillero y accesibilidad'],
    'Edificio' => ['Area terreno', 'Area construida', 'Area privada vendible', 'Area arrendable', 'Pisos', 'Sotanos', 'Antiguedad', 'Estado fisico', 'Estado conservacion', 'Ubicacion', 'Unidades funcionales', 'Ocupacion del activo', 'Vacancia del activo', 'Ingreso operativo mensual', 'Equipamiento tecnico'],
    'Finca' => ['Tipo de finca', 'Area terreno', 'Area construida', 'Habitaciones', 'Banos', 'Uso del suelo', 'Topografia', 'Ubicacion', 'Estado fisico', 'Distancia al casco urbano', 'Vocacion productiva', 'Fuente de agua', 'Acceso vial rural', 'Productividad del predio', 'Construcciones complementarias'],
    'Hotel / hospedaje' => ['Area terreno', 'Area construida', 'Area de zonas comunes', 'Numero de habitaciones', 'Capacidad instalada', 'Banos', 'Parqueaderos', 'Pisos', 'Antiguedad', 'Estado fisico', 'Ubicacion', 'Tipo de hospedaje', 'Tarifa promedio', 'Ocupacion hotelera', 'Ventas mensuales', 'Servicios complementarios', 'Licencias operativas', 'Equipamiento hotelero'],
    'Parqueadero' => ['Area privada', 'Dimensiones reales del cupo', 'Numero de cupos', 'Ubicacion', 'Estado fisico', 'Estado conservacion', 'Tipo de parqueadero', 'Nivel / sotano / rampa', 'Facilidad de acceso y maniobra', 'Cobertura del cupo', 'Seguridad operativa', 'Demanda del entorno', 'Matricula independiente'],
];
$variablesMeta = [
    'Area terreno' => ['control' => 'number', 'step' => '0.01', 'help' => 'Valor numerico en m2.', 'sense' => 'up'],
    'Area construida' => ['control' => 'number', 'step' => '0.01', 'help' => 'Valor numerico en m2.', 'sense' => 'up'],
    'Area privada' => ['control' => 'number', 'step' => '0.01', 'help' => 'Valor numerico en m2.', 'sense' => 'up'],
    'Area privada vendible' => ['control' => 'number', 'step' => '0.01', 'help' => 'Valor numerico en m2 vendibles.', 'sense' => 'up'],
    'Habitaciones' => ['control' => 'number', 'step' => '1', 'help' => 'Cantidad entera de habitaciones.', 'sense' => 'up'],
    'Numero de habitaciones' => ['control' => 'number', 'step' => '1', 'help' => 'Cantidad entera de habitaciones.', 'sense' => 'up'],
    'Banos' => ['control' => 'number', 'step' => '1', 'help' => 'Cantidad entera de banos.', 'sense' => 'up'],
    'Parqueaderos' => ['control' => 'number', 'step' => '1', 'help' => 'Cantidad entera de parqueaderos.', 'sense' => 'up'],
    'Numero de cupos' => ['control' => 'number', 'step' => '1', 'help' => 'Cantidad entera de cupos.', 'sense' => 'up'],
    'Pisos' => ['control' => 'number', 'step' => '1', 'help' => 'Cantidad entera de pisos.', 'sense' => 'up'],
    'Piso' => ['control' => 'number', 'step' => '1', 'help' => 'Numero del piso.', 'sense' => 'up'],
    'Antiguedad' => ['control' => 'number', 'step' => '1', 'help' => 'Anios de antiguedad.', 'sense' => 'down'],
    'Edad aparente' => ['control' => 'number', 'step' => '1', 'help' => 'Lectura estimada de edad aparente en anios.', 'sense' => 'down'],
    'Area balcones / terrazas' => ['control' => 'number', 'step' => '0.01', 'help' => 'Area complementaria de balcones o terrazas en m2.', 'sense' => 'up'],
    'Area comun de uso exclusivo' => ['control' => 'number', 'step' => '0.01', 'help' => 'Area comun de uso exclusivo asociada a la unidad.', 'sense' => 'up'],
    'Frente' => ['control' => 'number', 'step' => '0.01', 'help' => 'Metros lineales.', 'sense' => 'up'],
    'Fondo' => ['control' => 'number', 'step' => '0.01', 'help' => 'Metros lineales.', 'sense' => 'up'],
    'Forma geometrica' => ['control' => 'select', 'options' => ['5 - Rectangular', '4 - Cuadrado', '3 - Regular', '2 - Irregular', '1 - Muy irregular'], 'help' => 'Permite identificar si el lote trabaja con fondo real o si requiere fondo equivalente.', 'sense' => 'up'],
    'Fondo equivalente' => ['control' => 'number', 'step' => '0.01', 'help' => 'Solo usar cuando la forma del terreno sea irregular. Si el lote es rectangular o regular, se trabaja con el fondo real y no se calcula fondo equivalente.', 'sense' => 'up'],
    'Semaforo relacion frente-fondo' => ['control' => 'readonly', 'help' => 'Se calcula como fondo/frente. Si el lote es rectangular usa el fondo real; si es irregular usa el fondo equivalente. Relacion optima: 1:3. Relaciones cercanas a 1:4,5 aun pueden considerarse adecuadas.', 'sense' => 'neutral'],
    'Altura libre' => ['control' => 'number', 'step' => '0.01', 'help' => 'Metros de altura libre.', 'sense' => 'up'],
    'Capacidad de carga' => ['control' => 'number', 'step' => '0.01', 'help' => 'Ton/m2 o capacidad equivalente.', 'sense' => 'up'],
    'Topografia' => ['control' => 'select', 'options' => ['5 - Plana', '4 - Levemente inclinada', '3 - Ondulada moderada', '2 - Inclinada', '1 - Escarpada'], 'help' => 'Escala numerica de facilidad constructiva y funcional.', 'sense' => 'up'],
    'Uso del suelo' => ['control' => 'select', 'options' => ['5 - Altamente compatible', '4 - Compatible', '3 - Condicionado', '2 - Restringido', '1 - No compatible'], 'help' => 'Escala numerica segun compatibilidad urbanistica con el uso del inmueble.', 'sense' => 'up'],
    'Tratamiento urbanistico' => ['control' => 'select', 'options' => ['5 - Altamente favorable', '4 - Favorable', '3 - Neutro', '2 - Limitante', '1 - Muy limitante'], 'help' => 'Escala numerica segun potencial normativo.', 'sense' => 'up'],
    'Estado fisico' => ['control' => 'select', 'options' => [
        ['value' => '5', 'label' => '5 - Excelente'],
        ['value' => '4', 'label' => '4 - Bueno'],
        ['value' => '3', 'label' => '3 - Aceptable'],
        ['value' => '2', 'label' => '2 - Deficiente'],
        ['value' => '1', 'label' => '1 - Critico'],
    ], 'help' => 'Evalua la calidad, la funcionalidad y la integridad de la estructura y las instalaciones. Aspectos que evalua: materiales originales, reformas realizadas, distribucion, eficiencia de las instalaciones (agua, luz, gas) y modernidad de los acabados. Calificacion numerica CRITIC: 5 excelente, 4 bueno, 3 aceptable, 2 deficiente, 1 critico.', 'sense' => 'up'],
    'Estado conservacion' => ['control' => 'select', 'options' => [
        ['value' => '1.0', 'label' => '1.0'],
        ['value' => '1.5', 'label' => '1.5'],
        ['value' => '2.0', 'label' => '2.0'],
        ['value' => '2.5', 'label' => '2.5'],
        ['value' => '3.0', 'label' => '3.0'],
        ['value' => '3.5', 'label' => '3.5'],
        ['value' => '4.0', 'label' => '4.0'],
        ['value' => '4.5', 'label' => '4.5'],
        ['value' => '5.0', 'label' => '5.0'],
    ], 'help' => 'Escala numerica completa para depreciacion por conservacion: 1.0, 1.5, 2.0, 2.5, 3.0, 3.5, 4.0, 4.5 y 5.0. Los estados intermedios los define el analista cuando el inmueble cae entre dos clases enteras.', 'context_html' => '<div class="dsc-help"><strong>Clase 1:</strong> bien conservado, sin reparaciones estructurales ni de acabados.</div><div class="dsc-help"><strong>Clase 2:</strong> requiere reparaciones menores, sobre todo de mantenimiento y acabados.</div><div class="dsc-help"><strong>Clase 3:</strong> necesita reparaciones sencillas, por ejemplo en pisos o panetes.</div><div class="dsc-help"><strong>Clase 4:</strong> requiere reparaciones importantes, especialmente en su estructura.</div><div class="dsc-help"><strong>Clase 5:</strong> amenaza ruina; su depreciacion puede llevarse al 100% segun Fitto y Corvini.</div><div class="dsc-help"><strong>Criterio del analista:</strong> los intermedios 1.5, 2.5, 3.5 y 4.5 se usan cuando el caso se ubica entre dos clases enteras.</div>', 'sense' => 'down'],
    'Calidad acabados' => ['control' => 'select', 'options' => ['5 - Alta', '4 - Media alta', '3 - Media', '2 - Media baja', '1 - Basica'], 'help' => 'Escala numerica de calidad de acabados.', 'sense' => 'up'],
    'Ubicacion' => ['control' => 'select', 'options' => [
        ['value' => '5', 'label' => '5 - Excelente', 'criteria' => 'Sector consolidado de alta plusvalia. vias pavimentadas en optimo estado, transporte publico cercano, equipamiento urbano completo (salud, educacion, comercio), entorno seguro, paisaje valorado.'],
        ['value' => '4', 'label' => '4 - Muy buena', 'criteria' => 'Sector con buena dotacion de servicios y vias. plusvalia sostenida. entorno consolidado, bajos niveles de ruido y contaminacion.'],
        ['value' => '3', 'label' => '3 - Buena', 'criteria' => 'Sector estandar con servicios basicos suficientes. vias en buen estado, transporte publico regular, entorno mixto pero estable.'],
        ['value' => '2', 'label' => '2 - Media', 'criteria' => 'Sector con dotacion incompleta o en desarrollo. vias con mantenimiento regular, alguna dificultad de acceso o entorno con presiones (ruido, inseguridad).'],
        ['value' => '1', 'label' => '1 - Inferior', 'criteria' => 'Sector con dotacion deficitaria, vias en mal estado, riesgo de inundacion o deslizamiento, entorno conflictivo o en deterioro.'],
    ], 'help' => 'Evalua la ubicacion del terreno respecto al mercado y su entorno. Considera: 1) vias de acceso y estado, 2) transporte publico, 3) equipamiento urbano (salud, educacion, comercio), 4) nivel socioeconomico del sector, 5) plusvalia y tendencia del mercado, 6) entorno (seguridad, ruido, contaminacion), 7) servicios publicos disponibles.', 'sense' => 'up'],
    'Exposicion comercial' => ['control' => 'select', 'options' => ['5 - Excelente', '4 - Muy buena', '3 - Buena', '2 - Media', '1 - Baja'], 'help' => 'Escala numerica de visibilidad y flujo comercial.', 'sense' => 'up'],
    'Tipo de casa' => ['control' => 'select', 'options' => ['5 - Unifamiliar', '4 - Bifamiliar', '3 - En conjunto cerrado', '2 - Casa lote', '1 - Otra'], 'help' => 'Clasificacion funcional del tipo de casa.', 'sense' => 'up'],
    'Distribucion funcional' => ['control' => 'select', 'options' => ['5 - Muy eficiente', '4 - Eficiente', '3 - Aceptable', '2 - Poco eficiente', '1 - Deficiente'], 'help' => 'Evalua distribucion interior, circulaciones y relacion funcional de los espacios.', 'sense' => 'up'],
    'Patio / terraza util' => ['control' => 'select', 'options' => ['0 - No tiene', '1 - Pequeno', '2 - Medio', '3 - Amplio'], 'help' => 'Tamano y utilidad de patio, terraza o antejardin.', 'sense' => 'up'],
    'Tipo de parqueadero' => ['control' => 'select', 'options' => ['5 - Cubierto interno', '4 - Cubierto externo', '3 - Descubierto interno', '2 - Descubierto externo', '1 - No aplica'], 'help' => 'Tipo funcional del parqueadero asociado al inmueble.', 'sense' => 'up'],
    'Estado de remodelacion' => ['control' => 'select', 'options' => ['5 - Remodelada integral', '4 - Remodelada parcial', '3 - Original bien mantenida', '2 - Original con desgaste', '1 - Deteriorada'], 'help' => 'Condicion de actualizacion constructiva y funcional.', 'sense' => 'up'],
    'Entorno urbano' => ['control' => 'select', 'options' => ['5 - Residencial consolidado', '4 - Mixto favorable', '3 - Comercial medio', '2 - Con presiones de ruido', '1 - Entorno conflictivo'], 'help' => 'Calidad funcional del entorno inmediato.', 'sense' => 'up'],
    'Potencial de ampliacion / uso' => ['control' => 'select', 'options' => ['5 - Alto', '4 - Medio alto', '3 - Medio', '2 - Bajo', '1 - Muy limitado'], 'help' => 'Posibilidad de ampliacion o reconversion de uso.', 'sense' => 'up'],
    'Cobertura de servicios' => ['control' => 'select', 'options' => ['5 - Completa continua', '4 - Completa con variaciones', '3 - Basica suficiente', '2 - Parcial', '1 - Deficitaria'], 'help' => 'Disponibilidad funcional de servicios publicos.', 'sense' => 'up'],
    'Calidad PH y zonas comunes' => ['control' => 'select', 'options' => ['5 - Excelente', '4 - Buena', '3 - Aceptable', '2 - Deficiente', '1 - Critica'], 'help' => 'Calidad del edificio, reglamento y zonas comunes.', 'sense' => 'up'],
    'Deposito' => ['control' => 'select', 'options' => ['1 - SI', '0 - NO'], 'help' => 'Disponibilidad de deposito asociado a la unidad.', 'sense' => 'up'],
    'Administracion mensual relativa' => ['control' => 'select', 'options' => ['5 - Muy competitiva', '4 - Competitiva', '3 - Promedio', '2 - Alta', '1 - Muy alta'], 'help' => 'Lectura de la cuota de administracion frente al mercado.', 'sense' => 'up'],
    'Amenidades PH' => ['control' => 'select', 'options' => ['5 - Muy completas', '4 - Completas', '3 - Basicas suficientes', '2 - Limitadas', '1 - Sin amenidades'], 'help' => 'Nivel de amenidades del conjunto o edificio.', 'sense' => 'up'],
    'Ventilacion e impacto de ruido' => ['control' => 'select', 'options' => ['5 - Excelente confort', '4 - Bueno', '3 - Aceptable', '2 - Limitado', '1 - Deficiente'], 'help' => 'Confort ambiental por ventilacion, iluminacion y ruido.', 'sense' => 'up'],
    'Vista y altura' => ['control' => 'select', 'options' => ['5 - Vista destacada y piso alto', '4 - Buena vista o buena altura', '3 - Media', '2 - Limitada', '1 - Desfavorable'], 'help' => 'Relacion entre posicion en altura y calidad de vista de la unidad.', 'sense' => 'up'],
    'Disponibilidad de servicios' => ['control' => 'select', 'options' => ['5 - Inmediata completa', '4 - Completa', '3 - Parcial util', '2 - Limitada', '1 - Deficitaria'], 'help' => 'Disponibilidad de servicios en el lote.', 'sense' => 'up'],
    'Via de acceso' => ['control' => 'select', 'options' => ['5 - Principal pavimentada', '4 - Secundaria pavimentada', '3 - Mixta', '2 - Destapada', '1 - Acceso precario'], 'help' => 'Condicion funcional de acceso al inmueble.', 'sense' => 'up'],
    'Urbanismo del sector' => ['control' => 'select', 'options' => ['5 - Urbanizado consolidado', '4 - Urbanizado', '3 - En desarrollo', '2 - Urbanizable', '1 - Rural/suburbano'], 'help' => 'Nivel de consolidacion urbanistica del entorno.', 'sense' => 'up'],
    'Afectaciones del predio' => ['control' => 'select', 'options' => ['5 - Sin afectaciones relevantes', '4 - Afectacion menor', '3 - Afectacion moderada', '2 - Afectacion alta', '1 - Afectacion critica'], 'help' => 'Incidencia de servidumbres, rondas o limitaciones especiales.', 'sense' => 'up'],
    'Indice de ocupacion' => ['control' => 'number', 'step' => '0.01', 'help' => 'Indice de ocupacion normativo (porcentaje o decimal).', 'sense' => 'up'],
    'Indice de construccion' => ['control' => 'number', 'step' => '0.01', 'help' => 'Indice de construccion normativo (m2 techo / m2 suelo).', 'sense' => 'up'],
    'Altura normativa' => ['control' => 'number', 'step' => '1', 'help' => 'Numero de pisos o metros autorizados por norma.', 'sense' => 'up'],
    'Retiros normativos' => ['control' => 'select', 'options' => ['5 - Muy favorables', '4 - Favorables', '3 - Neutros', '2 - Exigentes', '1 - Muy restrictivos'], 'help' => 'Impacto funcional de los retiros y aislamientos exigidos.', 'sense' => 'up'],
    'Frente comercial' => ['control' => 'number', 'step' => '0.01', 'help' => 'Metros lineales efectivos de vitrina o frente comercial.', 'sense' => 'up'],
    'Flujo peatonal' => ['control' => 'select', 'options' => ['5 - Muy alto', '4 - Alto', '3 - Medio', '2 - Bajo', '1 - Muy bajo'], 'help' => 'Intensidad de flujo peatonal del corredor.', 'sense' => 'up'],
    'Flujo vehicular' => ['control' => 'select', 'options' => ['5 - Muy alto', '4 - Alto', '3 - Medio', '2 - Bajo', '1 - Muy bajo'], 'help' => 'Intensidad de flujo vehicular del corredor.', 'sense' => 'up'],
    'Nivel de acceso' => ['control' => 'select', 'options' => ['5 - A nivel de calle', '4 - Primer piso con alta visibilidad', '3 - Segundo piso', '2 - Interior', '1 - Acceso restringido'], 'help' => 'Facilidad funcional de acceso comercial.', 'sense' => 'up'],
    'Uso permitido' => ['control' => 'select', 'options' => ['5 - Amplio y flexible', '4 - Compatible', '3 - Condicionado', '2 - Restringido', '1 - Muy restringido'], 'help' => 'Compatibilidad normativa del uso comercial.', 'sense' => 'up'],
    'Area mezzanine / bodega interna' => ['control' => 'number', 'step' => '0.01', 'help' => 'Area complementaria de mezzanine o bodega interna en m2.', 'sense' => 'up'],
    'Posicion en corredor' => ['control' => 'select', 'options' => ['5 - Via principal / esquina', '4 - Corredor fuerte', '3 - Corredor medio', '2 - Interior', '1 - Posicion debil'], 'help' => 'Fuerza comercial de la posicion especifica del local.', 'sense' => 'up'],
    'Soporte de parqueo comercial' => ['control' => 'select', 'options' => ['5 - Propio y visitantes', '4 - Muy bueno', '3 - Aceptable', '2 - Limitado', '1 - Sin soporte'], 'help' => 'Facilidad de estacionamiento para clientes y operacion.', 'sense' => 'up'],
    'Tipo de oficina' => ['control' => 'select', 'options' => ['5 - Corporativa', '4 - Tradicional', '3 - Consultorio/oficina', '2 - Coworking', '1 - Basica'], 'help' => 'Tipologia funcional de oficina.', 'sense' => 'up'],
    'Categoria del edificio' => ['control' => 'select', 'options' => ['5 - AAA', '4 - Empresarial alto', '3 - Empresarial medio', '2 - Mixto basico', '1 - Informal'], 'help' => 'Categoria del edificio donde se ubica la oficina.', 'sense' => 'up'],
    'Divisiones interiores' => ['control' => 'select', 'options' => ['5 - Muy flexibles', '4 - Buenas', '3 - Medias', '2 - Rigidas', '1 - Inadecuadas'], 'help' => 'Calidad funcional de divisiones interiores y modulacion de la oficina.', 'sense' => 'up'],
    'Iluminacion natural' => ['control' => 'select', 'options' => ['5 - Excelente', '4 - Buena', '3 - Aceptable', '2 - Limitada', '1 - Deficiente'], 'help' => 'Ingreso real de iluminacion natural para el area de trabajo.', 'sense' => 'up'],
    'Parqueaderos visitantes' => ['control' => 'select', 'options' => ['5 - Muy suficientes', '4 - Suficientes', '3 - Limitados funcionales', '2 - Escasos', '1 - No tiene'], 'help' => 'Soporte de parqueaderos para visitantes del edificio.', 'sense' => 'up'],
    'Dotacion tecnica' => ['control' => 'select', 'options' => ['5 - Completa', '4 - Buena', '3 - Basica funcional', '2 - Limitada', '1 - Deficiente'], 'help' => 'Dotacion tecnica interior (aire, cableado, banos, cocineta).', 'sense' => 'up'],
    'Servicios del edificio' => ['control' => 'select', 'options' => ['5 - Muy completos', '4 - Completos', '3 - Suficientes', '2 - Limitados', '1 - Minimos'], 'help' => 'Servicios comunes del edificio (ascensor, vigilancia, recepcion, planta).', 'sense' => 'up'],
    'Area de oficinas' => ['control' => 'number', 'step' => '0.01', 'help' => 'Area de oficinas internas de la bodega en m2.', 'sense' => 'up'],
    'Area de patio / maniobras' => ['control' => 'number', 'step' => '0.01', 'help' => 'Area disponible para patio y maniobras en m2.', 'sense' => 'up'],
    'Area mezzanine' => ['control' => 'number', 'step' => '0.01', 'help' => 'Area de mezzanine de la bodega en m2.', 'sense' => 'up'],
    'Estructura y piso industrial' => ['control' => 'select', 'options' => ['5 - Industrial pesada', '4 - Industrial alta', '3 - Industrial media', '2 - Comercial reforzada', '1 - Basica'], 'help' => 'Nivel estructural y de resistencia del piso para la operacion.', 'sense' => 'up'],
    'Acceso de carga' => ['control' => 'select', 'options' => ['5 - Tractomula + muelle', '4 - Camion + bahia', '3 - Camion sencillo', '2 - Vehiculo liviano', '1 - Restrictivo'], 'help' => 'Capacidad real de acceso de carga de la bodega.', 'sense' => 'up'],
    'Energia y red contra incendio' => ['control' => 'select', 'options' => ['5 - Trifasica + red completa', '4 - Trifasica + red parcial', '3 - Trifasica basica', '2 - Monofasica mejorada', '1 - Deficitaria'], 'help' => 'Condicion tecnica de energia industrial y seguridad contra incendio.', 'sense' => 'up'],
    'Uso normativo' => ['control' => 'select', 'options' => ['5 - Industrial/logistico pleno', '4 - Industrial compatible', '3 - Mixto condicionado', '2 - Comercial restringido', '1 - No compatible'], 'help' => 'Compatibilidad normativa para uso industrial o logistico.', 'sense' => 'up'],
    'Uso salud habilitable' => ['control' => 'select', 'options' => ['5 - Habilitado vigente', '4 - Habilitable alto', '3 - Habilitable con ajustes', '2 - Habilitacion compleja', '1 - No habilitable'], 'help' => 'Estado funcional frente a requisitos de habilitacion en salud.', 'sense' => 'up'],
    'Tipo de consultorio' => ['control' => 'select', 'options' => ['5 - Especializado alto valor', '4 - Odontologico', '3 - Medico general', '2 - Apoyo terapeutico', '1 - Basico'], 'help' => 'Tipologia funcional del consultorio.', 'sense' => 'up'],
    'Edificio medico comparable' => ['control' => 'select', 'options' => ['5 - Edificio medico dedicado', '4 - Torre salud mixta', '3 - Empresarial compatible', '2 - Mixto limitado', '1 - No comparable'], 'help' => 'Compatibilidad del edificio para uso salud.', 'sense' => 'up'],
    'Recepcion / espera' => ['control' => 'select', 'options' => ['5 - Privada completa', '4 - Suficiente', '3 - Basica funcional', '2 - Limitada', '1 - No tiene'], 'help' => 'Soporte de recepcion y espera para pacientes o usuarios.', 'sense' => 'up'],
    'Deposito / apoyo' => ['control' => 'select', 'options' => ['5 - Completo', '4 - Bueno', '3 - Basico', '2 - Limitado', '1 - No tiene'], 'help' => 'Apoyos como deposito, archivo o area auxiliar del consultorio.', 'sense' => 'up'],
    'Cumplimiento de habilitacion' => ['control' => 'select', 'options' => ['5 - Completo', '4 - Alto', '3 - Basico funcional', '2 - Parcial', '1 - Deficiente'], 'help' => 'Cumplimiento de accesibilidad, lavamanos, ventilacion y residuos.', 'sense' => 'up'],
    'Ascensor camillero y accesibilidad' => ['control' => 'select', 'options' => ['5 - Camillero + PMR completo', '4 - Ascensor y rampa', '3 - Ascensor basico', '2 - Acceso limitado', '1 - Sin condiciones'], 'help' => 'Condiciones de acceso clinico y movilidad asistida.', 'sense' => 'up'],
    'Area arrendable' => ['control' => 'number', 'step' => '0.01', 'help' => 'Area efectivamente arrendable o rentable del edificio.', 'sense' => 'up'],
    'Sotanos' => ['control' => 'number', 'step' => '1', 'help' => 'Numero de sotanos del edificio.', 'sense' => 'up'],
    'Unidades funcionales' => ['control' => 'number', 'step' => '1', 'help' => 'Numero de unidades privadas o funcionales del edificio.', 'sense' => 'up'],
    'Ocupacion del activo' => ['control' => 'select', 'options' => ['5 - Alta ocupacion estable', '4 - Buena ocupacion', '3 - Ocupacion media', '2 - Vacancia relevante', '1 - Baja ocupacion'], 'help' => 'Estado de ocupacion comercial del edificio.', 'sense' => 'up'],
    'Vacancia del activo' => ['control' => 'select', 'options' => ['5 - Muy baja', '4 - Baja', '3 - Media', '2 - Alta', '1 - Muy alta'], 'help' => 'Nivel de vacancia del activo edificatorio.', 'sense' => 'down'],
    'Ingreso operativo mensual' => ['control' => 'number', 'step' => '0.01', 'help' => 'Ingreso mensual de referencia por arrendamientos u operacion.', 'sense' => 'up'],
    'Equipamiento tecnico' => ['control' => 'select', 'options' => ['5 - Completo (ascensor/planta/bombas/subestacion)', '4 - Alto', '3 - Medio', '2 - Basico', '1 - Deficiente'], 'help' => 'Nivel de equipamiento tecnico del edificio.', 'sense' => 'up'],
    'Tipo de finca' => ['control' => 'select', 'options' => ['5 - Recreativa', '4 - Productiva', '3 - Ganadera', '2 - Agricola', '1 - Suburbana / otra'], 'help' => 'Clasificacion funcional dominante de la finca.', 'sense' => 'up'],
    'Distancia al casco urbano' => ['control' => 'number', 'step' => '0.1', 'help' => 'Distancia aproximada en kilometros al casco urbano o centro poblado.', 'sense' => 'down'],
    'Vocacion productiva' => ['control' => 'select', 'options' => ['5 - Muy definida y rentable', '4 - Definida', '3 - Mixta', '2 - Limitada', '1 - Baja'], 'help' => 'Vocacion economica principal de la finca.', 'sense' => 'up'],
    'Fuente de agua' => ['control' => 'select', 'options' => ['5 - Multiple y permanente', '4 - Permanente suficiente', '3 - Estacional suficiente', '2 - Limitada', '1 - Deficitaria'], 'help' => 'Disponibilidad y estabilidad de fuente de agua.', 'sense' => 'up'],
    'Acceso vial rural' => ['control' => 'select', 'options' => ['5 - Pavimentada continua', '4 - Afirmado bueno', '3 - Mixta', '2 - Trocha transitable', '1 - Trocha critica'], 'help' => 'Condicion de accesibilidad vial de la finca.', 'sense' => 'up'],
    'Productividad del predio' => ['control' => 'select', 'options' => ['5 - Alta', '4 - Media alta', '3 - Media', '2 - Baja', '1 - Muy baja'], 'help' => 'Capacidad productiva observada del predio.', 'sense' => 'up'],
    'Construcciones complementarias' => ['control' => 'select', 'options' => ['5 - Completas y funcionales', '4 - Buenas', '3 - Basicas', '2 - Limitadas', '1 - Minimas'], 'help' => 'Infraestructura complementaria (casa, corrales, bodegas, recreacion).', 'sense' => 'up'],
    'Tipo de hospedaje' => ['control' => 'select', 'options' => ['5 - Hotel boutique / alto estandar', '4 - Hotel', '3 - Apartahotel', '2 - Hostal', '1 - Hospedaje basico'], 'help' => 'Tipologia operativa del activo hotelero.', 'sense' => 'up'],
    'Area de zonas comunes' => ['control' => 'number', 'step' => '0.01', 'help' => 'Area de zonas comunes y servicios del activo hotelero.', 'sense' => 'up'],
    'Capacidad instalada' => ['control' => 'number', 'step' => '1', 'help' => 'Capacidad instalada total de huespedes o camas.', 'sense' => 'up'],
    'Tarifa promedio' => ['control' => 'number', 'step' => '0.01', 'help' => 'Tarifa promedio por habitacion o unidad.', 'sense' => 'up'],
    'Ocupacion hotelera' => ['control' => 'select', 'options' => ['5 - Mayor a 75%', '4 - 60% a 75%', '3 - 45% a 59%', '2 - 30% a 44%', '1 - Menor a 30%'], 'help' => 'Ocupacion promedio observada del activo hotelero.', 'sense' => 'up'],
    'Ventas mensuales' => ['control' => 'number', 'step' => '0.01', 'help' => 'Ventas mensuales o ingreso operativo referencial del hotel.', 'sense' => 'up'],
    'Servicios complementarios' => ['control' => 'select', 'options' => ['5 - Muy completos', '4 - Completos', '3 - Basicos suficientes', '2 - Limitados', '1 - Minimos'], 'help' => 'Servicios de apoyo como restaurante, piscina y lavanderia.', 'sense' => 'up'],
    'Licencias operativas' => ['control' => 'select', 'options' => ['5 - RNT y licencias completas', '4 - Licencias vigentes principales', '3 - Parcialmente vigentes', '2 - En tramite', '1 - Sin soporte'], 'help' => 'Estado de cumplimiento documental para operacion.', 'sense' => 'up'],
    'Equipamiento hotelero' => ['control' => 'select', 'options' => ['5 - Completo actualizado', '4 - Bueno', '3 - Basico funcional', '2 - Desactualizado', '1 - Deficiente'], 'help' => 'Nivel de mobiliario y equipamiento operativo.', 'sense' => 'up'],
    'Dimensiones reales del cupo' => ['control' => 'number', 'step' => '0.01', 'help' => 'Dimension util o area real del cupo de parqueadero.', 'sense' => 'up'],
    'Nivel / sotano / rampa' => ['control' => 'select', 'options' => ['5 - Facil a nivel o primer sotano', '4 - Sotano funcional', '3 - Medio', '2 - Complejo', '1 - Muy restrictivo'], 'help' => 'Relacion entre nivel de acceso, sotano y dificultad de rampa.', 'sense' => 'up'],
    'Tipo de parqueadero' => ['control' => 'select', 'options' => ['5 - Independiente matriculado', '4 - Privado en PH', '3 - Publico estructurado', '2 - Mixto', '1 - Basico'], 'help' => 'Tipo funcional y juridico del parqueadero.', 'sense' => 'up'],
    'Facilidad de acceso y maniobra' => ['control' => 'select', 'options' => ['5 - Excelente', '4 - Buena', '3 - Aceptable', '2 - Limitada', '1 - Deficiente'], 'help' => 'Facilidad de ingreso, giro y salida de vehiculos.', 'sense' => 'up'],
    'Cobertura del cupo' => ['control' => 'select', 'options' => ['5 - Cubierto', '4 - Semicubierto', '3 - Mixto', '2 - Descubierto protegido', '1 - Descubierto'], 'help' => 'Nivel de cobertura fisica del cupo.', 'sense' => 'up'],
    'Seguridad operativa' => ['control' => 'select', 'options' => ['5 - Alta 24/7', '4 - Buena', '3 - Media', '2 - Basica', '1 - Deficiente'], 'help' => 'Condicion de vigilancia, control y CCTV.', 'sense' => 'up'],
    'Demanda del entorno' => ['control' => 'select', 'options' => ['5 - Muy alta', '4 - Alta', '3 - Media', '2 - Baja', '1 - Muy baja'], 'help' => 'Presion de demanda de parqueo en la zona.', 'sense' => 'up'],
    'Matricula independiente' => ['control' => 'select', 'options' => ['1 - SI', '0 - NO'], 'help' => 'Define si el parqueadero cuenta con matricula propia separada.', 'sense' => 'up'],
];
$atributosSeleccionablesPorTipologia = [
    'Casa' => [
        'Conjunto o copropiedad' => [
            ['campo' => 'copropiedad', 'label' => 'Pertenece a copropiedad', 'control' => 'select', 'options' => ['1 - SI', '0 - NO']],
            ['campo' => 'amenidades_copropiedad', 'label' => 'Amenidades de copropiedad', 'control' => 'checks', 'options' => ['Piscina', 'Gimnasio', 'Club house', 'Terraza', 'BBQ', 'Coworking', 'Salon social', 'Parque infantil', 'Cancha', 'Senderos']],
            ['campo' => 'planta_emergencia', 'label' => 'Planta de emergencia', 'control' => 'select', 'options' => ['0 - No tiene', '1 - Parcial', '2 - Total']],
            ['campo' => 'cobertura_planta', 'label' => 'Cobertura de suplencia electrica', 'control' => 'select', 'options' => ['0 - No tiene', '1 - Parcial (solo areas comunes)', '2 - Total']],
        ],
        'Mercado y funcionalidad' => [
            ['campo' => 'cuarto_servicio', 'label' => 'Cuarto y bano de servicio', 'control' => 'select', 'options' => ['1 - SI', '0 - NO']],
            ['campo' => 'patio_util', 'label' => 'Patio o zona libre util', 'control' => 'select', 'options' => ['0 - No tiene', '1 - Pequeno', '2 - Medio', '3 - Amplio']],
            ['campo' => 'uso_mixto', 'label' => 'Posibilidad de uso mixto', 'control' => 'select', 'options' => ['0 - No aplica', '1 - Residencial', '2 - Comercial', '3 - Mixto']],
            ['campo' => 'seguridad_conjunto', 'label' => 'Seguridad del conjunto / entorno inmediato', 'control' => 'select', 'options' => ['5 - Alta', '4 - Buena', '3 - Media', '2 - Baja', '1 - Critica']],
        ],
        'Entorno y disfrute' => [
            ['campo' => 'vista', 'label' => 'Vista dominante', 'control' => 'select', 'options' => ['6 - Mar', '5 - Paisajista / montana', '4 - A parque o zona verde', '4 - A cuerpo de agua', '3 - A la calle', '2 - Interior', '1 - Sin vista relevante']],
            ['campo' => 'terraza_balcon', 'label' => 'Terraza / balcon / porche util', 'control' => 'select', 'options' => ['0 - No tiene', '1 - Basico', '2 - Funcional', '3 - Amplio']],
            ['campo' => 'zonas_humedas_privadas', 'label' => 'Zonas humedas o recreativas privadas', 'control' => 'checks', 'options' => ['Piscina', 'Jacuzzi', 'BBQ', 'Deck', 'Zona verde privada']],
            ['campo' => 'ruido_entorno', 'label' => 'Nivel de ruido del entorno', 'control' => 'select', 'options' => ['5 - Muy bajo', '4 - Bajo', '3 - Medio', '2 - Alto', '1 - Muy alto']],
        ],
    ],
    'Apartamento' => [
        'Copropiedad y respaldo' => [
            ['campo' => 'planta_emergencia', 'label' => 'Planta de emergencia', 'control' => 'select', 'options' => ['0 - No tiene', '1 - Parcial', '2 - Total']],
            ['campo' => 'cobertura_planta', 'label' => 'Cobertura de planta', 'control' => 'select', 'options' => ['0 - No tiene', '1 - Parcial (solo areas comunes)', '2 - Total']],
            ['campo' => 'ascensores', 'label' => 'Numero de ascensores', 'control' => 'select', 'options' => ['0', '1', '2', '3', '4 o mas']],
        ],
        'Amenidades y categoria' => [
            ['campo' => 'amenidades', 'label' => 'Amenidades relevantes', 'control' => 'checks', 'options' => ['Piscina', 'Gimnasio', 'Turco', 'Sauna', 'Salon social', 'Coworking', 'BBQ', 'Juegos infantiles']],
            ['campo' => 'vista', 'label' => 'Vista dominante', 'control' => 'select', 'options' => ['6 - Mar', '5 - Bahia', '5 - Paisajista / montana', '4 - A parque o zona verde', '4 - A cuerpo de agua', '3 - Exterior urbana', '3 - A la calle', '2 - Interior', '1 - Sin vista relevante']],
            ['campo' => 'privacidad_acustica', 'label' => 'Nivel de privacidad / acustica', 'control' => 'select', 'options' => ['5 - Alta', '3 - Media', '1 - Baja']],
            ['campo' => 'balcon_terraza', 'label' => 'Balcon / terraza util', 'control' => 'select', 'options' => ['0 - No tiene', '1 - Basico', '2 - Funcional', '3 - Amplio']],
            ['campo' => 'ventilacion_iluminacion', 'label' => 'Ventilacion e iluminacion natural', 'control' => 'select', 'options' => ['5 - Excelente', '4 - Buena', '3 - Aceptable', '2 - Limitada', '1 - Deficiente']],
            ['campo' => 'cuota_administracion_relativa', 'label' => 'Cuota de administracion relativa', 'control' => 'select', 'options' => ['5 - Muy competitiva', '4 - Competitiva', '3 - Promedio', '2 - Alta', '1 - Muy alta']],
        ],
        'Altura y exclusividad' => [
            ['campo' => 'altura_posicion', 'label' => 'Altura / posicion del apartamento', 'control' => 'select', 'options' => ['5 - Penthouse / ultimo piso premium', '4 - Piso alto', '3 - Piso medio', '2 - Primer piso', '1 - Posicion desfavorable']],
            ['campo' => 'exclusividad_apartamento', 'label' => 'Exclusividad del apartamento', 'control' => 'select', 'options' => ['5 - Muy alta', '4 - Alta', '3 - Media', '2 - Baja', '1 - Nula']],
        ],
    ],
    'Lote' => [
        'Condicion urbanistica' => [
            ['campo' => 'emplazamiento', 'label' => 'Esquinero o medianero', 'control' => 'select', 'options' => ['5 - Doble frente', '4 - Esquinero', '2 - Medianero'], 'sense' => 'up'],
            ['campo' => 'servicios', 'label' => 'Disponibilidad de servicios', 'control' => 'checks', 'options' => ['Acueducto', 'Energia', 'Alcantarillado', 'Gas', 'Telecomunicaciones']],
            ['campo' => 'licencia_factibilidad', 'label' => 'Licencia o factibilidad', 'control' => 'select', 'options' => ['1 - No tiene', '2 - Factibilidad', '3 - Licencia en tramite', '5 - Licencia aprobada'], 'sense' => 'up'],
            ['campo' => 'frente_vial', 'label' => 'Frente sobre via principal/secundaria', 'control' => 'select', 'options' => ['5 - Via arterial', '4 - Via colectora', '3 - Via local', '2 - Via de acceso restringido', '1 - Acceso precario'], 'sense' => 'up'],
        ],
        'Condicion fisica del suelo' => [
            ['campo' => 'cerramiento', 'label' => 'Cerramiento', 'control' => 'select', 'options' => ['1 - SI', '0 - NO']],
            ['campo' => 'riesgo_inundacion', 'label' => 'Riesgo de inundacion', 'control' => 'select', 'options' => ['5 - Bajo', '3 - Medio', '1 - Alto']],
            ['campo' => 'mejoras_lote', 'label' => 'Mejoras o adecuaciones', 'control' => 'checks', 'options' => ['Rellenos', 'Nivelacion', 'Placa', 'Muros', 'Porteria']],
            ['campo' => 'amenaza_remocion', 'label' => 'Amenaza por remocion en masa', 'control' => 'select', 'options' => ['5 - Nula', '4 - Baja', '3 - Media', '2 - Alta', '1 - Muy alta']],
        ],
    ],
    'Local' => [
        'Exposicion comercial' => [
            ['campo' => 'tipo_vitrina', 'label' => 'Tipo de vitrina', 'control' => 'select', 'options' => ['2 - Pasillo', '3 - Sencilla', '4 - Plazoleta', '4 - Doble altura', '5 - Esquina'], 'sense' => 'up'],
            ['campo' => 'flujo', 'label' => 'Flujo peatonal / vehicular', 'control' => 'select', 'options' => ['5 - Alto', '3 - Medio', '1 - Bajo'], 'sense' => 'up'],
            ['campo' => 'ancla', 'label' => 'Ancla o proximidad comercial', 'control' => 'checks', 'options' => ['Supermercado', 'Banco', 'Plazoleta', 'Marca ancla', 'Via principal']],
            ['campo' => 'frente_fachada', 'label' => 'Longitud de frente util de fachada', 'control' => 'select', 'options' => ['5 - Amplio', '4 - Bueno', '3 - Medio', '2 - Reducido', '1 - Muy reducido'], 'sense' => 'up'],
            ['campo' => 'posicion_local', 'label' => 'Posicion del local', 'control' => 'select', 'options' => ['5 - Primer piso exterior', '4 - Primer piso interior alto flujo', '3 - Segundo piso', '2 - Interior medio flujo', '1 - Interior bajo flujo']],
            ['campo' => 'uso_atractivo', 'label' => 'Uso comercial atractivo', 'control' => 'select', 'options' => ['5 - Alto', '4 - Medio alto', '3 - Medio', '2 - Bajo', '1 - Restringido']],
        ],
        'Adecuacion tecnica' => [
            ['campo' => 'extraccion', 'label' => 'Extraccion o ducteria', 'control' => 'select', 'options' => ['1 - SI', '0 - NO']],
            ['campo' => 'planta_respaldo', 'label' => 'Planta electrica de respaldo', 'control' => 'select', 'options' => ['0 - No tiene', '1 - Parcial', '2 - Total']],
            ['campo' => 'terraza_apoyo', 'label' => 'Terraza o area de apoyo', 'control' => 'select', 'options' => ['0 - No tiene', '1 - Privada', '2 - Comun', '3 - Explotable']],
            ['campo' => 'horario_sector', 'label' => 'Intensidad comercial por horario', 'control' => 'select', 'options' => ['5 - Diurno y nocturno alto', '4 - Diurno alto', '3 - Mixto medio', '2 - Puntual', '1 - Bajo']],
            ['campo' => 'parqueo_local', 'label' => 'Soporte de parqueo comercial', 'control' => 'select', 'options' => ['5 - Propio y visitantes', '4 - Visitantes suficientes', '3 - Facilidad en via', '2 - Limitado', '1 - Sin soporte']],
            ['campo' => 'diferenciador_local', 'label' => 'Diferenciador tecnico del local', 'control' => 'select', 'options' => ['5 - Altura especial y salida de gases', '4 - Un diferenciador claro', '3 - Diferenciador medio', '2 - Menor', '1 - Sin diferenciador']],
        ],
    ],
    'Oficina' => [
        'Infraestructura y soporte' => [
            ['campo' => 'planta_respaldo', 'label' => 'Planta electrica de respaldo', 'control' => 'select', 'options' => ['0 - No tiene', '1 - Parcial', '2 - Total']],
            ['campo' => 'ups', 'label' => 'UPS o respaldo de datos', 'control' => 'select', 'options' => ['1 - SI', '0 - NO']],
            ['campo' => 'cableado', 'label' => 'Cableado y red', 'control' => 'checks', 'options' => ['Estructurado', 'Fibra', 'Cuarto tecnico', 'CCTV', 'Control acceso']],
        ],
        'Funcionalidad corporativa' => [
            ['campo' => 'recepcion_control', 'label' => 'Recepcion y control de acceso', 'control' => 'select', 'options' => ['5 - Alta', '3 - Media', '1 - Basica']],
            ['campo' => 'salas_juntas', 'label' => 'Salas de juntas / apoyo', 'control' => 'select', 'options' => ['0 - No tiene', '1 - Una', '2 - Dos', '3 - Tres o mas']],
            ['campo' => 'parqueadero_visitantes', 'label' => 'Parqueaderos visitantes', 'control' => 'select', 'options' => ['0 - No tiene', '1 - Limitados', '2 - Suficientes']],
            ['campo' => 'eficiencia_planta', 'label' => 'Eficiencia de planta arquitectonica', 'control' => 'select', 'options' => ['5 - Muy eficiente', '4 - Eficiente', '3 - Aceptable', '2 - Poco eficiente', '1 - Deficiente'], 'sense' => 'up'],
            ['campo' => 'certificacion_edificio', 'label' => 'Certificacion o estandar del edificio', 'control' => 'select', 'options' => ['5 - Certificado alto estandar', '4 - Estandar corporativo alto', '3 - Estandar medio', '2 - Estandar basico', '1 - Sin estandar']],
        ],
        'Imagen y prestigio' => [
            ['campo' => 'imagen_corporativa', 'label' => 'Imagen corporativa', 'control' => 'select', 'options' => ['5 - AAA institucional', '4 - Alta', '3 - Media', '2 - Basica', '1 - Debil']],
            ['campo' => 'ubicacion_estrategica_oficina', 'label' => 'Ubicacion estrategica', 'control' => 'select', 'options' => ['5 - Muy estrategica', '4 - Estrategica', '3 - Media', '2 - Limitada', '1 - Debil']],
            ['campo' => 'prestigio_oficina', 'label' => 'Prestigio de la direccion', 'control' => 'select', 'options' => ['5 - Muy alto', '4 - Alto', '3 - Medio', '2 - Bajo', '1 - Nulo']],
        ],
    ],
    'Bodega' => [
        'Logistica y operacion' => [
            ['campo' => 'muelles', 'label' => 'Muelles de carga', 'control' => 'select', 'options' => ['0', '1', '2', '3', '4 o mas']],
            ['campo' => 'patio_maniobras', 'label' => 'Patio de maniobras', 'control' => 'select', 'options' => ['0 - No tiene', '2 - Camion sencillo', '4 - Camiones y tractomulas', '5 - Amplio especializado'], 'sense' => 'up'],
            ['campo' => 'tractomulas', 'label' => 'Acceso de tractomulas', 'control' => 'select', 'options' => ['1 - SI', '0 - NO']],
        ],
        'Equipamiento industrial' => [
            ['campo' => 'puente_grua', 'label' => 'Puente grua', 'control' => 'select', 'options' => ['0 - No tiene', '1 - Una', '2 - Dos', '3 - Varias']],
            ['campo' => 'capacidad_puente_grua', 'label' => 'Capacidad puente grua', 'control' => 'select', 'options' => ['0 - No aplica', '1 - Hasta 5 ton', '2 - 5 a 10 ton', '3 - 10 a 20 ton', '4 - Mas de 20 ton']],
            ['campo' => 'energia_instalada', 'label' => 'Energia instalada', 'control' => 'checks', 'options' => ['Monofasica', 'Trifasica', 'Subestacion', 'Alta carga KVA']],
        ],
        'Seguridad y continuidad' => [
            ['campo' => 'red_incendio', 'label' => 'Red contra incendio', 'control' => 'checks', 'options' => ['Gabinetes', 'Sprinklers', 'Tanque', 'Bomba', 'Detectores']],
            ['campo' => 'planta_electrica', 'label' => 'Planta electrica', 'control' => 'select', 'options' => ['0 - No tiene', '1 - Parcial', '2 - Total']],
            ['campo' => 'resistencia_piso', 'label' => 'Resistencia de piso', 'control' => 'select', 'options' => ['0 - No reportada', '1 - Baja', '2 - Media', '3 - Alta', '4 - Industrial pesada']],
            ['campo' => 'altura_porton', 'label' => 'Altura util de porton', 'control' => 'select', 'options' => ['5 - Mayor a 5m', '4 - Entre 4m y 5m', '3 - Entre 3m y 4m', '2 - Entre 2.5m y 3m', '1 - Menor a 2.5m'], 'sense' => 'up'],
            ['campo' => 'seguridad_perimetral', 'label' => 'Seguridad perimetral y control', 'control' => 'checks', 'options' => ['CCTV', 'Cerco electrico', 'Control de acceso', 'Vigilancia 24h', 'Sensores']],
            ['campo' => 'ubicacion_logistica_bodega', 'label' => 'Ubicacion logistica', 'control' => 'select', 'options' => ['5 - Corredor logistico premium', '4 - Zona industrial consolidada', '3 - Buena', '2 - Media', '1 - Debil']],
            ['campo' => 'operacion_bodega', 'label' => 'Operacion predominante', 'control' => 'select', 'options' => ['5 - Logistica/ultima milla optima', '4 - Produccion', '3 - Almacenamiento', '2 - Mixta limitada', '1 - Basica']],
        ],
    ],
    'Consultorio' => [
        'Infraestructura asistencial' => [
            ['campo' => 'recepcion_espera', 'label' => 'Recepcion y sala de espera', 'control' => 'select', 'options' => ['5 - Privada', '4 - Suficiente', '3 - Comun', '1 - Insuficiente'], 'sense' => 'up'],
            ['campo' => 'red_medica', 'label' => 'Lavamanos clinico o red medica', 'control' => 'checks', 'options' => ['Lavamanos clinico', 'Red medica', 'Aire medicinal', 'Succion']],
            ['campo' => 'planta_respaldo', 'label' => 'Planta de respaldo', 'control' => 'select', 'options' => ['0 - No tiene', '1 - Parcial', '2 - Total']],
        ],
        'Contexto sanitario' => [
            ['campo' => 'centro_medico', 'label' => 'Ubicacion en centro medico', 'control' => 'select', 'options' => ['1 - SI', '0 - NO']],
            ['campo' => 'habilitaciones', 'label' => 'Habilitaciones especiales', 'control' => 'checks', 'options' => ['Rayos X', 'Procedimientos', 'Odontologia', 'Imagenologia', 'Esterilizacion']],
            ['campo' => 'parqueo_pacientes', 'label' => 'Parqueaderos pacientes', 'control' => 'select', 'options' => ['0 - No tiene', '1 - Limitado', '2 - Suficiente', '3 - Por convenio']],
            ['campo' => 'aislamiento_bioseguridad', 'label' => 'Aislamiento y bioseguridad', 'control' => 'select', 'options' => ['5 - Completo', '4 - Alto', '3 - Basico funcional', '2 - Limitado', '1 - Deficiente']],
            ['campo' => 'especialidad_consultorio', 'label' => 'Especialidad del consultorio', 'control' => 'select', 'options' => ['5 - Alta especializacion', '4 - Odontologico', '3 - Medico general', '2 - Terapias/apoyo', '1 - Basico']],
            ['campo' => 'imagen_consultorio', 'label' => 'Imagen del consultorio', 'control' => 'select', 'options' => ['5 - Clinica especializada', '4 - Alta', '3 - Media', '2 - Basica', '1 - Debil']],
        ],
    ],
    'Edificio' => [
        'Composicion del activo' => [
            ['campo' => 'numero_unidades', 'label' => 'Numero de unidades', 'control' => 'select', 'options' => ['1 - 1 a 5', '2 - 6 a 10', '3 - 11 a 20', '4 - Mas de 20'], 'sense' => 'up'],
            ['campo' => 'planta_electrica', 'label' => 'Planta electrica', 'control' => 'select', 'options' => ['0 - No tiene', '1 - Parcial', '2 - Total']],
            ['campo' => 'ascensores', 'label' => 'Ascensores', 'control' => 'select', 'options' => ['0', '1', '2', '3', '4 o mas']],
        ],
        'Operacion del inmueble' => [
            ['campo' => 'ocupacion', 'label' => 'Ocupacion o vacancia', 'control' => 'select', 'options' => ['5 - Alta ocupacion', '3 - Media ocupacion', '1 - Vacancia relevante']],
            ['campo' => 'porteria', 'label' => 'Porteria y control', 'control' => 'select', 'options' => ['3 - 24 horas', '2 - Diurna', '1 - Basica', '0 - No tiene']],
            ['campo' => 'servicios_comunes', 'label' => 'Cobertura de servicios comunes', 'control' => 'checks', 'options' => ['Bombas', 'Tanques', 'Red incendio', 'CCTV', 'Control acceso']],
            ['campo' => 'mezcla_usos', 'label' => 'Mezcla y compatibilidad de usos', 'control' => 'select', 'options' => ['5 - Muy compatible', '4 - Compatible', '3 - Mixta controlada', '2 - Tension de uso', '1 - Incompatible']],
            ['campo' => 'estado_zonas_comunes', 'label' => 'Estado de zonas comunes', 'control' => 'select', 'options' => ['5 - Excelente', '4 - Bueno', '3 - Aceptable', '2 - Deficiente', '1 - Critico']],
            ['campo' => 'potencial_reconversion', 'label' => 'Potencial de reconversion', 'control' => 'select', 'options' => ['5 - Muy alto', '4 - Alto', '3 - Medio', '2 - Bajo', '1 - Muy limitado']],
            ['campo' => 'uso_dominante_edificio', 'label' => 'Uso dominante del edificio', 'control' => 'select', 'options' => ['5 - Muy definido y competitivo', '4 - Definido', '3 - Mixto controlado', '2 - Difuso', '1 - Debil']],
            ['campo' => 'imagen_edificio', 'label' => 'Imagen del edificio', 'control' => 'select', 'options' => ['5 - Fachada representativa', '4 - Alta', '3 - Media', '2 - Basica', '1 - Debil']],
        ],
    ],
    'Finca' => [
        'Productividad y soporte' => [
            ['campo' => 'fuente_agua', 'label' => 'Fuente de agua', 'control' => 'checks', 'options' => ['Pozo', 'Jaguey', 'Distrito', 'Quebrada', 'Acueducto']],
            ['campo' => 'riego', 'label' => 'Sistemas de riego', 'control' => 'select', 'options' => ['0 - No tiene', '3 - Gravedad', '4 - Aspersion', '5 - Goteo'], 'sense' => 'up'],
            ['campo' => 'accesibilidad', 'label' => 'Accesibilidad', 'control' => 'select', 'options' => ['5 - Pavimentada', '4 - Afirmado', '3 - Mixta', '1 - Trocha'], 'sense' => 'up'],
        ],
        'Mejoras rurales' => [
            ['campo' => 'infraestructura_productiva', 'label' => 'Infraestructura productiva', 'control' => 'checks', 'options' => ['Corral', 'Establo', 'Bodega', 'Beneficiadero']],
            ['campo' => 'potencial_turistico', 'label' => 'Potencial turistico o recreativo', 'control' => 'select', 'options' => ['5 - Alto', '3 - Medio', '1 - Bajo']],
            ['campo' => 'energia_conectividad', 'label' => 'Energia y conectividad', 'control' => 'checks', 'options' => ['Red electrica', 'Paneles', 'Planta', 'Senal movil', 'Internet']],
            ['campo' => 'calidad_suelo', 'label' => 'Calidad y aptitud del suelo', 'control' => 'select', 'options' => ['5 - Muy alta', '4 - Alta', '3 - Media', '2 - Baja', '1 - Muy baja'], 'sense' => 'up'],
            ['campo' => 'riesgo_climatico', 'label' => 'Riesgo climatico del predio', 'control' => 'select', 'options' => ['5 - Bajo', '4 - Moderado bajo', '3 - Moderado', '2 - Alto', '1 - Muy alto'], 'sense' => 'down'],
            ['campo' => 'paisaje_valor', 'label' => 'Calidad paisajistica', 'control' => 'select', 'options' => ['5 - Panoramica destacada', '4 - Atractiva', '3 - Media', '2 - Limitada', '1 - Sin valor diferencial']],
            ['campo' => 'recreacion_privada', 'label' => 'Equipamiento recreativo', 'control' => 'checks', 'options' => ['Piscina', 'Kiosco', 'BBQ', 'Senderos', 'Lago']],
        ],
    ],
    'Hotel / hospedaje' => [
        'Operacion hotelera' => [
            ['campo' => 'habitaciones_operativas', 'label' => 'Numero de habitaciones operativas', 'control' => 'select', 'options' => ['1 - 1 a 10', '2 - 11 a 30', '3 - 31 a 60', '4 - Mas de 60'], 'sense' => 'up'],
            ['campo' => 'planta_electrica', 'label' => 'Planta electrica', 'control' => 'select', 'options' => ['0 - No tiene', '1 - Parcial', '2 - Total']],
            ['campo' => 'areas_complementarias', 'label' => 'Areas complementarias', 'control' => 'checks', 'options' => ['Restaurante', 'Piscina', 'Spa', 'Salones', 'Bar', 'Terraza']],
        ],
        'Categoria y demanda' => [
            ['campo' => 'categoria', 'label' => 'Categoria percibida', 'control' => 'select', 'options' => ['2 - Economico', '3 - Medio', '4 - Superior', '5 - Boutique']],
            ['campo' => 'frente_demanda', 'label' => 'Frente turistico o corporativo', 'control' => 'select', 'options' => ['5 - Playa', '4 - Centro historico', '3 - Empresarial', '2 - Mixto']],
            ['campo' => 'ascensores_accesibilidad', 'label' => 'Ascensores y accesibilidad', 'control' => 'checks', 'options' => ['Ascensor huespedes', 'Ascensor servicio', 'PMR', 'Rampa']],
            ['campo' => 'ocupacion_promedio', 'label' => 'Ocupacion promedio anual', 'control' => 'select', 'options' => ['5 - Mayor a 75%', '4 - 60% a 75%', '3 - 45% a 59%', '2 - 30% a 44%', '1 - Menor a 30%'], 'sense' => 'up'],
            ['campo' => 'mantenimiento_habitaciones', 'label' => 'Estado de mantenimiento de habitaciones', 'control' => 'select', 'options' => ['5 - Excelente', '4 - Bueno', '3 - Aceptable', '2 - Deficiente', '1 - Critico']],
            ['campo' => 'operacion_habilitada_rnt', 'label' => 'Operacion y RNT', 'control' => 'select', 'options' => ['5 - En operacion con RNT vigente', '4 - Operacion formal estable', '3 - Operacion parcial', '2 - En ajuste documental', '1 - Sin soporte formal']],
            ['campo' => 'atributos_turisticos', 'label' => 'Atributos turisticos', 'control' => 'checks', 'options' => ['Piscina', 'Restaurante', 'Bar', 'Terraza', 'Rooftop', 'Vista al mar']],
            ['campo' => 'habitacion_diferencial', 'label' => 'Calidad diferencial de habitaciones', 'control' => 'select', 'options' => ['5 - Suite/vista/balcon premium', '4 - Alta', '3 - Media', '2 - Basica', '1 - Debil']],
        ],
    ],
    'Parqueadero' => [
        'Operacion del parqueadero' => [
            ['campo' => 'cobertura', 'label' => 'Cobertura o descubierto', 'control' => 'select', 'options' => ['3 - Cubierto', '1 - Descubierto', '2 - Mixto']],
            ['campo' => 'control_acceso', 'label' => 'Sistema de control de acceso', 'control' => 'select', 'options' => ['1 - Manual', '3 - Automatizado', '2 - Mixto']],
            ['campo' => 'restricciones', 'label' => 'Altura o restricciones', 'control' => 'select', 'options' => ['3 - Sin restriccion relevante', '2 - Altura limitada', '1 - Vehiculo liviano', '2 - Mixto']],
        ],
        'Mercado y soporte' => [
            ['campo' => 'demanda_entorno', 'label' => 'Demanda por entorno', 'control' => 'select', 'options' => ['2 - Residencial', '4 - Comercial', '3 - Mixta', '1 - Institucional']],
            ['campo' => 'seguridad_cctv', 'label' => 'Seguridad / CCTV', 'control' => 'select', 'options' => ['1 - Basica', '3 - Media', '5 - Alta']],
            ['campo' => 'carga_electrica', 'label' => 'Puntos de carga electrica', 'control' => 'select', 'options' => ['1 - SI', '0 - NO']],
            ['campo' => 'rotacion_cupos', 'label' => 'Rotacion de cupos', 'control' => 'select', 'options' => ['5 - Muy alta', '4 - Alta', '3 - Media', '2 - Baja', '1 - Muy baja']],
            ['campo' => 'servicios_adicionales', 'label' => 'Servicios adicionales', 'control' => 'checks', 'options' => ['Lavado', 'Valet', 'Suscripcion mensual', 'Carga electrica', 'App de reserva']],
            ['campo' => 'matricula_independiente', 'label' => 'Matricula independiente', 'control' => 'select', 'options' => ['1 - SI', '0 - NO']],
            ['campo' => 'rentabilidad_arrendable', 'label' => 'Potencial de rentabilidad', 'control' => 'select', 'options' => ['5 - Muy alta', '4 - Alta', '3 - Media', '2 - Baja', '1 - Muy baja']],
        ],
    ],
];
$atributosTransversalesCalificables = [
    'Lectura transversal del sujeto' => [
        ['campo' => 'ubicacion_especial_transversal', 'label' => 'Ubicacion especial', 'control' => 'checks', 'options' => ['Esquinero', 'Frente a parque', 'Frente al mar', 'Sobre via principal', 'Zona turistica', 'Zona comercial', 'Zona medica', 'Zona industrial']],
        ['campo' => 'amenidades_privadas_transversal', 'label' => 'Amenidades privadas diferenciadoras', 'control' => 'checks', 'options' => ['Piscina', 'Jacuzzi', 'Turco', 'Sauna', 'Gimnasio', 'BBQ', 'Terraza', 'Balcon amplio', 'Jardin', 'Patio', 'Zona social']],
        ['campo' => 'dotacion_tecnica_transversal', 'label' => 'Dotacion tecnica especial', 'control' => 'checks', 'options' => ['Planta electrica', 'Paneles solares', 'Tanque de agua', 'Sistema de presion', 'Domotica', 'Camaras', 'Alarma', 'Aire central']],
        ['campo' => 'seguridad_transversal', 'label' => 'Seguridad especial', 'control' => 'checks', 'options' => ['Conjunto cerrado', 'Vigilancia 24/7', 'Porteria', 'Control de acceso', 'Circuito cerrado']],
        ['campo' => 'exclusividad_transversal', 'label' => 'Exclusividad / prestigio', 'control' => 'select', 'options' => ['5 - Muy alta', '4 - Alta', '3 - Media', '2 - Baja', '1 - Nula']],
        ['campo' => 'entorno_transversal', 'label' => 'Entorno estrategico', 'control' => 'checks', 'options' => ['Alta valorizacion', 'Sector consolidado', 'Sector en renovacion', 'Cercania a playa', 'Centros comerciales', 'Clinicas', 'Colegios']],
        ['campo' => 'riesgo_cualitativo_transversal', 'label' => 'Riesgo cualitativo del entorno', 'control' => 'select', 'options' => ['5 - Muy bajo', '4 - Bajo', '3 - Medio', '2 - Alto', '1 - Muy alto'], 'sense' => 'down'],
    ],
];
foreach ($atributosSeleccionablesPorTipologia as $tipologiaAtributo => &$gruposTipologiaAtributo) {
    $camposExistentes = [];
    foreach ((array)$gruposTipologiaAtributo as $grupoExistente) {
        foreach ((array)$grupoExistente as $fieldExistente) {
            $campoExistente = trim((string)($fieldExistente['campo'] ?? ''));
            if ($campoExistente !== '') {
                $camposExistentes[$campoExistente] = true;
            }
        }
    }
    foreach ($atributosTransversalesCalificables as $grupoTransversal => $rowsTransversales) {
        foreach ($rowsTransversales as $rowTransversal) {
            $campoTransversal = trim((string)($rowTransversal['campo'] ?? ''));
            if ($campoTransversal === '' || isset($camposExistentes[$campoTransversal])) {
                continue;
            }
            $gruposTipologiaAtributo[$grupoTransversal] = $gruposTipologiaAtributo[$grupoTransversal] ?? [];
            $gruposTipologiaAtributo[$grupoTransversal][] = $rowTransversal;
            $camposExistentes[$campoTransversal] = true;
        }
    }
}
unset($gruposTipologiaAtributo);
$comparablesSeed = range(1, 8);
?>

<style>
.dsc-card{background:#fff;border:1px solid #dbe4f0;border-radius:24px;padding:20px;box-shadow:0 10px 30px rgba(15,23,42,.06);margin-bottom:18px}
.dsc-title{margin:0 0 6px;font-size:2.2rem;line-height:1.05;font-weight:900;color:#111827}
.dsc-sub{margin:0;color:#475569;font-size:1.05rem}
.dsc-module-title{margin:14px 0 0;font-size:1.55rem;font-weight:900;color:#0f172a}
.dsc-tabs{display:flex;flex-wrap:wrap;gap:10px}
.dsc-tab{appearance:none;border:1px solid #bfd2f2;background:#fff;color:#1e3a8a;border-radius:999px;padding:10px 16px;font-weight:800;cursor:pointer}
.dsc-tab.active{background:#1d4ed8;border-color:#1d4ed8;color:#fff}
.dsc-sheet{display:none}
.dsc-sheet.active{display:block}
.dsc-sheet,
.dsc-subsheet,
.dsc-formula-section,
.dsc-formula-subsection{scroll-margin-top:170px}
.dsc-subtabs{display:flex;flex-wrap:wrap;gap:10px;margin:14px 0}
.dsc-subtab{appearance:none;border:1px solid #bfd2f2;background:#fff;color:#1e3a8a;border-radius:999px;padding:8px 14px;font-weight:800;cursor:pointer}
.dsc-subtab.active{background:#1d4ed8;border-color:#1d4ed8;color:#fff}
.dsc-subsheet{display:none}
.dsc-subsheet.active{display:block}
.dsc-note{background:#eff6ff;border:1px solid #bfdbfe;border-radius:14px;padding:12px 14px;color:#1e3a8a;margin:12px 0}
.dsc-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.dsc-grid-2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.dsc-panel{border:1px solid #dbe4f0;border-radius:16px;padding:16px;background:#fff}
.dsc-panel h4{margin:0 0 8px;font-size:1.08rem;font-weight:900;color:#0f172a}
.dsc-panel p,.dsc-panel li{color:#334155;line-height:1.6}
.dsc-link-btn{display:inline-flex;align-items:center;justify-content:center;margin-top:10px;padding:10px 16px;border-radius:12px;background:#1d4ed8;color:#fff;text-decoration:none;font-weight:800}
.dsc-link-btn:hover{background:#1e40af;color:#fff}
.dsc-panel ul{margin:0;padding-left:18px}
.dsc-formula-layout{display:grid;grid-template-columns:minmax(0,2.2fr) minmax(320px,1fr);gap:18px}
.dsc-formula-main-tabs{display:flex;flex-wrap:wrap;gap:10px;margin:14px 0}
.dsc-formula-main-tab{appearance:none;border:1px solid #bfd2f2;background:#fff;color:#1e3a8a;border-radius:999px;padding:10px 16px;font-weight:800;cursor:pointer}
.dsc-formula-main-tab.active{background:#1d4ed8;border-color:#1d4ed8;color:#fff}
.dsc-formula-section{display:none}
.dsc-formula-section.active{display:block}
.dsc-formula-subtabs{margin-top:0}
.dsc-formula-subsection{display:none}
.dsc-formula-subsection.active{display:block}
.dsc-formula-group{border:1px solid #dbe4f0;border-radius:18px;background:#fff;overflow:hidden}
.dsc-formula-group + .dsc-formula-group{margin-top:16px}
.dsc-formula-head{padding:14px 16px;background:#eff6ff;border-bottom:1px solid #dbe4f0}
.dsc-formula-head h4{margin:0;font-size:1.06rem;font-weight:900;color:#1e3a8a}
.dsc-formula-head p{margin:6px 0 0;color:#475569;font-size:.92rem;line-height:1.5}
.dsc-formula-table{width:100%;border-collapse:collapse}
.dsc-formula-table th,.dsc-formula-table td{padding:12px 10px;border-bottom:1px solid #e2e8f0;vertical-align:top;font-size:.9rem}
.dsc-formula-table th{font-size:.78rem;text-transform:uppercase;letter-spacing:.03em;color:#475569;background:#f8fbff}
.dsc-formula-table tr:last-child td{border-bottom:0}
.dsc-formula-table code{font-size:.82rem;white-space:normal}
.dsc-formula-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.dsc-formula-pick{appearance:none;border:1px solid #1d4ed8;background:#fff;color:#1d4ed8;border-radius:10px;padding:8px 12px;font-weight:800;cursor:pointer}
.dsc-formula-pick.is-selected{background:#1d4ed8;color:#fff}
.dsc-formula-check{display:flex;align-items:center;gap:8px;font-weight:700;color:#1e3a8a}
.dsc-formula-chip{display:inline-flex;align-items:center;border-radius:999px;border:1px solid #bfd2f2;background:#f8fbff;color:#1e3a8a;padding:4px 10px;font-size:.78rem;font-weight:800}
.dsc-formula-side{position:sticky;top:10px;align-self:start;max-height:calc(100vh - 20px);overflow:auto;padding-right:2px}
.dsc-formula-side .dsc-panel{background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%)}
.dsc-formula-compact{border:1px solid #dbe4f0;border-radius:18px;background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%);padding:16px;margin:14px 0 16px}
.dsc-formula-compact-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap}
.dsc-formula-compact-head h4{margin:0;font-size:1.04rem;font-weight:900;color:#0f172a}
.dsc-formula-compact-head p{margin:4px 0 0;color:#475569;line-height:1.45;font-size:.88rem}
.dsc-formula-compact-count{display:inline-flex;align-items:center;border-radius:999px;border:1px solid #bfd2f2;background:#eff6ff;color:#1e3a8a;padding:6px 12px;font-size:.78rem;font-weight:900;white-space:nowrap}
.dsc-formula-compact-list{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}
.dsc-formula-mini-chip{display:inline-flex;align-items:center;gap:6px;border-radius:999px;border:1px solid #bfd2f2;background:#fff;color:#1e3a8a;padding:6px 10px;font-size:.78rem;font-weight:900}
.dsc-formula-mini-chip small{font-size:.7rem;font-weight:800;color:#64748b}
.dsc-formula-mini-chip.is-default{background:linear-gradient(180deg,#eff6ff 0%,#dbeafe 100%);border-color:#1d4ed8;color:#1e3a8a;box-shadow:0 0 0 2px rgba(29,78,216,.08) inset}
.dsc-master-filters{display:flex;flex-wrap:wrap;gap:8px;margin:12px 0 14px}
.dsc-master-filter{appearance:none;border:1px solid #bfd2f2;background:#fff;color:#1e3a8a;border-radius:999px;padding:7px 12px;font-size:.8rem;font-weight:900;cursor:pointer}
.dsc-master-filter.active{background:#1d4ed8;color:#fff;border-color:#1d4ed8;box-shadow:0 8px 18px rgba(29,78,216,.14)}
.dsc-master-filter-count{display:inline-flex;align-items:center;border-radius:999px;border:1px solid #bfd2f2;background:#eff6ff;color:#1e3a8a;padding:7px 12px;font-size:.78rem;font-weight:900}
.dsc-master-filter.is-muted{opacity:.75}
.dsc-master-row.is-hidden{display:none}
.dsc-accordion-set{display:grid;gap:14px;margin-top:14px}
.dsc-accordion{border:1px solid #dbe4f0;border-radius:18px;background:#fff;overflow:hidden}
.dsc-accordion summary{list-style:none;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:14px;padding:16px 18px;font-weight:900;color:#0f172a;background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%)}
.dsc-accordion summary::-webkit-details-marker{display:none}
.dsc-accordion summary span{color:#1e3a8a;font-size:.82rem}
.dsc-accordion[open] summary{border-bottom:1px solid #dbe4f0}
.dsc-accordion-body{padding:16px 18px;background:#fff}
.dsc-formula-result-grid{display:grid;gap:8px}
.dsc-formula-result-chip{display:inline-flex;align-items:center;gap:6px;flex-wrap:wrap;border-radius:12px;border:1px solid #dbe4f0;background:#f8fbff;padding:6px 10px;color:#0f172a;font-size:.8rem}
.dsc-formula-result-chip strong{color:#1e3a8a}
.dsc-formula-status-ok{color:#166534}
.dsc-formula-status-warn{color:#92400e}
.dsc-formula-status-bad{color:#991b1b}
.dsc-formula-trace-table td{vertical-align:top}
.dsc-formula-trace-toolbar{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(280px,.95fr);gap:14px;align-items:start;margin:12px 0}
.dsc-formula-trace-filters{display:flex;flex-wrap:wrap;gap:8px}
.dsc-formula-trace-filter{appearance:none;border:1px solid #bfd2f2;background:#fff;color:#1e3a8a;border-radius:999px;padding:8px 12px;font-size:.8rem;font-weight:900;cursor:pointer}
.dsc-formula-trace-filter.active{background:#1d4ed8;color:#fff;border-color:#1d4ed8;box-shadow:0 8px 18px rgba(29,78,216,.14)}
.dsc-formula-trace-scroll-top{overflow-x:auto;overflow-y:hidden;height:16px;border:1px solid #dbe4f0;border-radius:999px;background:linear-gradient(180deg,#f8fbff 0%,#eff6ff 100%);margin:0 0 8px}
.dsc-formula-trace-scroll-inner{height:1px}
.dsc-formula-trace-legend{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}
.dsc-formula-trace-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:12px 0}
.dsc-formula-trace-kpi{border:1px solid #dbe4f0;border-radius:16px;background:#fff;padding:12px 14px}
.dsc-formula-trace-kpi strong{display:block;font-size:.78rem;font-weight:900;color:#475569;text-transform:uppercase}
.dsc-formula-trace-kpi span{display:block;margin-top:6px;font-size:1.15rem;font-weight:900;color:#0f172a}
.dsc-formula-trace-kpi small{display:block;margin-top:6px;color:#64748b;line-height:1.4}
.dsc-formula-trace-kpi.is-exact{background:linear-gradient(180deg,#f0fdf4 0%,#dcfce7 100%);border-color:#86efac}
.dsc-formula-trace-kpi.is-estimated{background:linear-gradient(180deg,#fffbeb 0%,#fef3c7 100%);border-color:#fcd34d}
.dsc-formula-trace-kpi.is-pending{background:linear-gradient(180deg,#fef2f2 0%,#fee2e2 100%);border-color:#fca5a5}
.dsc-formula-trace-actions{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:12px 0}
.dsc-formula-trace-action{border:1px solid #dbe4f0;border-radius:16px;background:#fff;padding:12px 14px}
.dsc-formula-trace-action strong{display:block;color:#0f172a;font-size:.86rem}
.dsc-formula-trace-action span{display:block;margin-top:6px;color:#1e3a8a;font-weight:900}
.dsc-formula-trace-action small{display:block;margin-top:6px;color:#64748b;line-height:1.4}
.dsc-formula-trace-status{display:inline-flex;align-items:center;gap:8px;border-radius:999px;padding:8px 12px;font-weight:900}
.dsc-formula-trace-status::before{content:'';width:10px;height:10px;border-radius:999px;box-shadow:0 0 0 4px rgba(15,23,42,.05)}
.dsc-formula-trace-status.is-exact{background:#ecfdf3;color:#166534}
.dsc-formula-trace-status.is-exact::before{background:#16a34a}
.dsc-formula-trace-status.is-estimated{background:#fffbeb;color:#92400e}
.dsc-formula-trace-status.is-estimated::before{background:#f59e0b}
.dsc-formula-trace-status.is-pending{background:#fef2f2;color:#991b1b}
.dsc-formula-trace-status.is-pending::before{background:#dc2626}
.dsc-formula-trace-decision{display:grid;gap:8px}
.dsc-formula-trace-decision strong{color:#0f172a}
.dsc-formula-trace-decision small{color:#64748b;line-height:1.45}
.dsc-formula-trace-missing{display:flex;flex-wrap:wrap;gap:6px}
.dsc-formula-trace-missing .dsc-attr-chip{background:#fff7ed;border-color:#fdba74;color:#9a3412}
.dsc-formula-trace-row.is-hidden{display:none}
.dsc-formula-trace-row td{background:#fff}
.dsc-formula-trace-row.is-exact td{background:#f8fff9}
.dsc-formula-trace-row.is-estimated td{background:#fffdf3}
.dsc-formula-trace-row.is-pending td{background:#fff8f8}
.dsc-formula-trace-decision-box{border:1px solid #dbe4f0;border-radius:16px;background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%);padding:14px}
.dsc-formula-trace-decision-box h5{margin:0 0 8px;font-size:.92rem;font-weight:900;color:#0f172a}
.dsc-formula-trace-decision-box p{margin:0;color:#475569;line-height:1.5;font-size:.86rem}
.dsc-formula-trace-decision-box .dsc-chip-row{margin-top:10px}
.dsc-formula-view-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:4px 0 14px}
.dsc-formula-view{display:block}
.dsc-formula-view.is-hidden{display:none}
.dsc-formula-list{display:flex;flex-direction:column;gap:10px;margin-top:10px}
.dsc-formula-item{border:1px solid #dbe4f0;border-radius:14px;background:#fff;padding:12px}
.dsc-formula-item strong{display:block;color:#0f172a}
.dsc-formula-item span{display:block;color:#475569;font-size:.88rem;line-height:1.45}
.dsc-formula-empty{border:1px dashed #bfd2f2;border-radius:14px;padding:14px;color:#475569;background:#f8fbff}
.dsc-field label{display:block;margin-bottom:6px;font-size:.92rem;font-weight:800;color:#1f2937}
.dsc-field input,.dsc-field select,.dsc-field textarea{width:100%;border:1px solid #cbd5e1;border-radius:12px;padding:10px 12px;color:#111827;background:#fff}
.dsc-field textarea{min-height:100px;resize:vertical}
.dsc-checkgrid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin-top:6px}
.dsc-checkitem{display:flex;align-items:center;gap:8px;padding:8px 10px;border:1px solid #dbe4f0;border-radius:12px;background:#f8fbff;color:#1f2937;font-size:.92rem}
.dsc-help{display:block;margin-top:6px;color:#64748b;font-size:.8rem;line-height:1.5}
.dsc-scale{display:block;margin-top:6px;color:#1e3a8a;font-size:.8rem;line-height:1.5;font-weight:700}
.dsc-table-wrap{overflow:auto;border:1px solid #dbe4f0;border-radius:16px}
.dsc-table{width:100%;min-width:1180px;border-collapse:collapse}
.dsc-table th,.dsc-table td{border:1px solid #e2e8f0;padding:8px;vertical-align:top}
.dsc-table th{background:#f8fafc;color:#0f172a;font-weight:900}
.dsc-matrix-toolbar{display:grid;grid-template-columns:1.3fr .9fr;gap:14px;margin:14px 0}
.dsc-matrix-panel{border:1px solid #dbe4f0;border-radius:16px;padding:14px;background:#fff}
.dsc-matrix-panel h4{margin:0 0 10px;font-size:1rem;font-weight:900;color:#0f172a}
.dsc-matrix-vars{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.dsc-matrix-vars label{display:flex;align-items:center;gap:8px;padding:8px 10px;border:1px solid #dbe4f0;border-radius:12px;background:#f8fbff;font-size:.9rem}
.dsc-attr-toolbar{display:grid;grid-template-columns:1fr;gap:14px;margin:0 0 14px}
.dsc-attr-picker-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
.dsc-attr-picker-head p{margin:0;color:#475569;font-size:.9rem;line-height:1.5}
.dsc-attr-full-detail summary::-webkit-details-marker{display:none}
.dsc-attr-full-detail summary::before{content:"\25B6";color:#64748b;font-size:.72rem;margin-right:6px;transition:transform .2s ease}
.dsc-attr-full-detail[open] summary::before{transform:rotate(90deg);color:#1e3a8a}
.dsc-tipo-img{display:flex;align-items:center;justify-content:center;width:80px;height:60px;border-radius:8px;background:linear-gradient(135deg,#1e3a8a 0%,#1e40af 100%);color:#fff;font-size:1.8rem;flex-shrink:0;margin:0 auto;box-shadow:0 2px 6px rgba(30,58,138,.25)}
.dsc-tipo-img.casa{background:linear-gradient(135deg,#b45309 0%,#f59e0b 100%)}
.dsc-tipo-img.apartamento{background:linear-gradient(135deg,#1e3a8a 0%,#3b82f6 100%)}
.dsc-tipo-img.lote{background:linear-gradient(135deg,#15803d 0%,#84cc16 100%)}
.dsc-tipo-img.local{background:linear-gradient(135deg,#be185d 0%,#ec4899 100%)}
.dsc-tipo-img.oficina{background:linear-gradient(135deg,#4338ca 0%,#6366f1 100%)}
.dsc-tipo-img.bodega{background:linear-gradient(135deg,#0f766e 0%,#14b8a6 100%)}
.dsc-tipo-img.consultorio{background:linear-gradient(135deg,#b91c1c 0%,#ef4444 100%)}
.dsc-attr-toggle{appearance:none;border:1px solid #1d4ed8;background:#fff;color:#1d4ed8;border-radius:12px;padding:10px 14px;font-weight:800;cursor:pointer}
.dsc-attr-toggle.is-open{background:#1d4ed8;color:#fff}
.dsc-attr-summary{display:flex;flex-wrap:wrap;gap:8px}
.dsc-attr-chip{display:inline-flex;align-items:center;border-radius:999px;border:1px solid #bfd2f2;background:#eff6ff;color:#1e3a8a;padding:4px 10px;font-size:.78rem;font-weight:800}
.dsc-attr-chip.is-empty{background:#fff;border-style:dashed;color:#94a3b8}
.dsc-attr-picker{display:none;gap:14px}
.dsc-attr-picker.is-open{display:grid}
.dsc-attr-picker-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.dsc-attr-picker-group{border:1px solid #dbe4f0;border-radius:14px;background:#fff;padding:12px}
.dsc-attr-picker-group h5{margin:0 0 10px;font-size:.95rem;font-weight:900;color:#0f172a}
.dsc-attr-option{display:flex;gap:8px;align-items:flex-start;padding:8px 0;border-top:1px solid #eef2f7}
.dsc-attr-option:first-child{border-top:0;padding-top:0}
.dsc-attr-option input{margin-top:3px}
.dsc-attr-option strong{display:block;color:#0f172a;font-size:.88rem}
.dsc-attr-option span{display:block;color:#64748b;font-size:.78rem;line-height:1.4}
.dsc-attr-option.is-disabled{opacity:.55}
.dsc-attr-counter{margin-top:8px;font-size:.85rem;color:#1e3a8a;font-weight:800}
.dsc-catalog-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:8px 0 12px}
.dsc-catalog-tab{appearance:none;border:1px solid #bfd2f2;background:#eff6ff;color:#1e3a8a;border-radius:999px;padding:6px 10px;font-size:.8rem;font-weight:800;cursor:pointer}
.dsc-catalog-tab.active{background:#1d4ed8;color:#fff;border-color:#1d4ed8}
.dsc-catalog-sheet{border:1px solid #dbe4f0;border-radius:14px;background:#fff;padding:12px}
.dsc-catalog-group{border-top:1px solid #eef2f7;padding-top:10px;margin-top:10px}
.dsc-catalog-group:first-child{border-top:0;padding-top:0;margin-top:0}
.dsc-catalog-item{display:grid;grid-template-columns:minmax(220px,1fr) 1.3fr;gap:10px;padding:6px 0}
.dsc-catalog-item strong{color:#0f172a}
.dsc-catalog-item span{color:#475569;font-size:.85rem;line-height:1.4}
.dsc-catalog-micro{display:inline-block;margin-top:4px;padding:2px 8px;border-radius:999px;background:#eff6ff;border:1px solid #bfdbfe;color:#1e3a8a;font-size:.72rem;font-weight:700}
.dsc-matrix-status{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.dsc-kpi-mini{border:1px solid #dbe4f0;border-radius:14px;padding:10px 12px;background:#f8fbff}
.dsc-kpi-mini .k{display:block;font-size:.76rem;color:#64748b;font-weight:800;text-transform:uppercase}
.dsc-kpi-mini .v{display:block;margin-top:4px;font-size:1rem;color:#0f172a;font-weight:900}
.dsc-matrix-table{width:100%;min-width:1800px;border-collapse:collapse}
.dsc-matrix-table th,.dsc-matrix-table td{border:1px solid #dbe4f0;padding:8px;vertical-align:top}
.dsc-matrix-table th{background:#eff6ff;color:#0f172a;font-weight:900}
.dsc-matrix-table .dsc-sticky-col{position:sticky;left:0;background:#fff;z-index:1;min-width:220px}
.dsc-matrix-table th.dsc-sticky-col{background:#dbeafe;z-index:2}
.dsc-matrix-table .dsc-subject-col{background:#fffbeb}
.dsc-matrix-table input,.dsc-matrix-table select,.dsc-matrix-table textarea{width:100%;border:1px solid #cbd5e1;border-radius:10px;padding:8px 10px;background:#fff}
.dsc-matrix-table textarea{min-height:64px;resize:vertical}
.dsc-matrix-calc{font-weight:800;color:#1e3a8a}
.dsc-row-hint{display:block;margin-top:4px;color:#64748b;font-size:.78rem;line-height:1.35}
.dsc-analysis-wrap{display:grid;gap:16px}
.dsc-analysis-top{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px}
.dsc-analysis-kpi{background:#fff8cf;border:1px solid #eadb8c;border-radius:14px;padding:12px 14px}
.dsc-analysis-kpi strong{display:block;font-size:.8rem;color:#7c5a00;margin-bottom:4px}
.dsc-analysis-kpi span{display:block;font-size:1rem;font-weight:800;color:#0f172a}
.dsc-analysis-tools{display:grid;grid-template-columns:1.3fr .7fr;gap:14px}
.dsc-factor-picker{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.dsc-factor-card{border:1px solid #d6e0ef;border-radius:14px;padding:12px;background:#fff;transition:transform .18s ease,box-shadow .18s ease,border-color .18s ease,background .18s ease}
.dsc-factor-card.is-active{border-color:#1d4ed8;background:linear-gradient(180deg,#eff6ff 0%,#dbeafe 100%);box-shadow:0 0 0 2px rgba(29,78,216,.10),0 12px 24px rgba(29,78,216,.08);transform:translateY(-1px)}
.dsc-factor-card.is-active label span{color:#0f3b82}
.dsc-factor-card.is-active small{color:#355b9e}
.dsc-factor-badge{display:inline-flex;align-items:center;gap:6px;margin:0 0 8px;padding:4px 9px;border-radius:999px;border:1px solid #bfd2f2;background:#fff;color:#1e3a8a;font-size:.72rem;font-weight:900}
.dsc-factor-card.is-active .dsc-factor-badge{background:#1d4ed8;color:#fff;border-color:#1d4ed8}
.dsc-factor-card h5{margin:0 0 6px;font-size:.95rem;color:#0f172a}
.dsc-factor-card p{margin:0;font-size:.82rem;color:#475569}
.dsc-factor-card label{display:flex;gap:8px;align-items:flex-start;margin-bottom:8px;font-weight:800;color:#1e3a8a}
.dsc-factor-card small{display:block;color:#64748b;margin-top:6px}
.dsc-analysis-status{background:#f8fbff;border:1px solid #d6e0ef;border-radius:14px;padding:14px}
.dsc-analysis-status .dsc-chip{margin-bottom:10px}
.dsc-analysis-status p{margin:0;color:#334155;line-height:1.45}
.dsc-analysis-table{width:100%;min-width:1650px;border-collapse:collapse}
.dsc-analysis-table th,.dsc-analysis-table td{border:1px solid #d8e2f0;padding:8px;vertical-align:top}
.dsc-analysis-table th{background:#e8edf5;color:#0f172a;font-size:.83rem}
.dsc-analysis-table td{background:#fff;font-size:.83rem}
.dsc-analysis-table .is-yellow{background:#fff4b8}
.dsc-analysis-table .is-green{background:#e7f3de}
.dsc-analysis-table .is-gray{background:#eef2f7}
.dsc-analysis-table .is-summary{background:#fff7cc;font-weight:800}
.dsc-analysis-table select,.dsc-analysis-table input{width:100%;border:1px solid #c7d2e2;border-radius:8px;padding:7px 8px;font-weight:600;background:#fff}
.dsc-analysis-cell{display:grid;gap:6px}
.dsc-analysis-cell span{font-size:.75rem;color:#475569;line-height:1.3}
.dsc-analysis-factor{font-weight:800;color:#0f172a;text-align:left}
.dsc-analysis-factor strong{display:block;text-align:center}
  .dsc-analysis-editor{display:grid;gap:8px;margin-top:8px}
  .dsc-analysis-editor-row{display:grid;grid-template-columns:84px minmax(120px,1fr);gap:8px;align-items:center}
  .dsc-analysis-editor-row .input-group-text{font-size:.72rem;font-weight:800;color:#475569;background:#f8fafc;border-color:#cbd5e1}
.dsc-analysis-editor-label{display:block;font-size:.72rem;color:#475569;font-weight:800;text-transform:uppercase;letter-spacing:.02em}
.dsc-analysis-compact{display:block;margin-top:6px;font-size:.74rem;color:#475569;line-height:1.35}
.dsc-analysis-guide{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:12px 0}
.dsc-analysis-guide-card{border:1px solid #dbe4f0;border-radius:14px;background:#f8fbff;padding:12px}
.dsc-analysis-guide-card h5{margin:0 0 6px;color:#0f172a;font-size:.9rem}
.dsc-analysis-guide-card p{margin:0;color:#475569;font-size:.8rem;line-height:1.45}
.dsc-analysis-guide-rule{display:block;margin-top:8px;font-size:.78rem;color:#1e3a8a;font-weight:800}
.dsc-analysis-stats{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.dsc-analysis-stats .dsc-panel{border:1px solid #eadb8c;background:linear-gradient(180deg,#fffdf0 0%,#fff7cc 100%)}
.dsc-analysis-stats table{width:100%;border-collapse:collapse}
.dsc-analysis-stats th,.dsc-analysis-stats td{border:1px solid #eadb8c;padding:8px 10px}
.dsc-analysis-stats th{background:#f4de85;color:#6b4f00;text-align:left}
.dsc-analysis-stats td{background:#fff7cc;color:#0f172a}
.dsc-analysis-ranges td:first-child{font-weight:800}
.dsc-analysis-summary{display:grid;gap:16px}
.dsc-summary-top{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(320px,.75fr);gap:16px;align-items:start}
.dsc-summary-panel{border:1px solid #dbe4f0;border-radius:18px;background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%);padding:16px}
.dsc-summary-panel h4{margin:0 0 12px;font-size:1.08rem;font-weight:900;color:#0f172a;display:flex;align-items:center;gap:10px}
.dsc-summary-panel h4::before{content:'';width:10px;height:10px;border-radius:999px;background:#1d4ed8;box-shadow:0 0 0 4px rgba(29,78,216,.12)}
.dsc-summary-panel p{margin:0;color:#334155;line-height:1.55}
.dsc-summary-table-wrap{overflow:auto;border:1px solid #dbe4f0;border-radius:14px;background:#fff}
.dsc-summary-table{width:100%;min-width:980px;border-collapse:collapse}
.dsc-summary-table th,.dsc-summary-table td{border:1px solid #dbe4f0;padding:9px 10px;vertical-align:top}
.dsc-summary-table th{background:linear-gradient(180deg,#7d99cf 0%,#6f8fc7 100%);color:#fff;font-weight:900;text-align:center;letter-spacing:.01em}
.dsc-summary-table tbody tr:nth-child(even) td{background:#f8fbff}
.dsc-summary-table tbody tr:hover td{background:#edf4ff}
.dsc-summary-table td{background:#fff;color:#0f172a}
.dsc-summary-table td.is-num,.dsc-summary-table th.is-num{text-align:right;white-space:nowrap}
.dsc-summary-table td.is-center{text-align:center}
.dsc-summary-stats table{width:100%;border-collapse:collapse}
.dsc-summary-stats th,.dsc-summary-stats td{border:1px solid #cfe0f7;padding:8px 10px}
.dsc-summary-stats th{background:#f2f7ff;color:#17325f;text-align:left}
.dsc-summary-stats td{background:#fff;color:#0f172a;text-align:right}
.dsc-summary-badges{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px}
.dsc-summary-gallery{display:grid;grid-template-columns:1fr;gap:14px}
.dsc-comparable-card{border:1px solid #dbe4f0;border-radius:18px;overflow:hidden;background:#fff;box-shadow:0 10px 28px rgba(15,23,42,.08)}
.dsc-comparable-card summary{list-style:none;cursor:pointer;padding:14px 16px;background:linear-gradient(180deg,#8ea8da 0%,#7f9bd0 100%);color:#fff;display:flex;align-items:flex-start;justify-content:space-between;gap:12px}
.dsc-comparable-card summary::-webkit-details-marker{display:none}
.dsc-comparable-card summary::after{content:'+';font-size:1.2rem;font-weight:900;line-height:1;color:#fff}
.dsc-comparable-card[open] summary::after{content:'-'}
.dsc-comparable-summary{display:grid;gap:6px;flex:1}
.dsc-comparable-summary h5{margin:0;font-size:1.02rem;font-weight:900}
.dsc-comparable-summary-meta{display:flex;flex-wrap:wrap;gap:8px 14px;font-size:.82rem;font-weight:700}
.dsc-comparable-body{display:grid;grid-template-columns:minmax(220px,260px) minmax(0,1fr);gap:14px;padding:14px;align-items:start}
.dsc-comparable-media{background:#f8fbff;min-height:180px;height:210px;width:min(100%,260px);display:flex;align-items:center;justify-content:center;position:relative;border:1px solid #dbe4f0;border-radius:16px;overflow:hidden;padding:8px;margin:0 auto}
.dsc-comparable-media.is-vertical{height:260px;width:min(100%,190px)}
.dsc-comparable-media.is-horizontal{height:190px;width:min(100%,300px)}
.dsc-comparable-media img{width:100%;height:100%;object-fit:contain;object-position:center;display:block;background:#fff}
.dsc-comparable-fallback{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;padding:14px;text-align:center;background:linear-gradient(135deg,#0f172a 0%,#1e3a8a 100%);color:#fff;font-weight:800;letter-spacing:.01em;font-size:.9rem}
.dsc-comparable-data{padding:0}
.dsc-comparable-data table{width:100%;border-collapse:collapse}
.dsc-comparable-data th,.dsc-comparable-data td{border-bottom:1px solid #e2e8f0;padding:8px 0;vertical-align:top}
.dsc-comparable-data th{width:44%;text-align:left;color:#1f2937;font-weight:900}
.dsc-comparable-data td{text-align:right;color:#0f172a;font-weight:700}
.dsc-comparable-foot{padding:14px 20px 16px;grid-column:2;background:linear-gradient(180deg,#1e3a8a 0%,#1e293b 100%);color:#fff}
.dsc-comparable-foot strong{display:block;color:#fff;margin-bottom:4px;font-size:.95rem}
.dsc-comparable-foot span{display:block;color:#cbd5e1;line-height:1.45}
.dsc-comparable-foot-table{width:100%;border-collapse:collapse;font-size:.88rem;margin-top:6px}
.dsc-comparable-foot-table th{text-align:left;color:#cbd5e1;font-weight:700;padding:7px 10px 7px 0;width:55%;vertical-align:top;border-bottom:1px solid rgba(255,255,255,.12);background:transparent}
.dsc-comparable-foot-table td{text-align:right;color:#fff;font-weight:800;padding:7px 0;vertical-align:top;border-bottom:1px solid rgba(255,255,255,.12)}
.dsc-comparable-foot-table tr:last-child th,.dsc-comparable-foot-table tr:last-child td{border-bottom:none;font-size:.95rem;padding-top:10px}
.dsc-comparable-foot-table tr:last-child td{color:#fbbf24}
.dsc-summary-conclusion{border:1px solid #dbe4f0;border-radius:18px;background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%);padding:16px}
.dsc-summary-conclusion h4{margin:0 0 8px;font-size:1.08rem;font-weight:900;color:#0f172a}
.dsc-summary-conclusion p{margin:0;color:#334155;line-height:1.55}
.dsc-photo-field{display:grid;gap:10px}
.dsc-photo-input-row{display:grid;grid-template-columns:minmax(0,1fr) auto auto auto;gap:8px;align-items:center}
.dsc-photo-url{width:100%;border:1px solid #cbd5e1;border-radius:10px;padding:8px 10px;background:#fff}
.dsc-photo-layout{border:1px solid #cbd5e1;border-radius:10px;padding:8px 10px;background:#fff;min-width:110px}
.dsc-photo-upload{display:inline-flex;align-items:center;justify-content:center;border:1px dashed #1d4ed8;background:#eff6ff;color:#1d4ed8;border-radius:10px;padding:8px 12px;font-weight:800;cursor:pointer;white-space:nowrap}
.dsc-photo-upload input{display:none}
.dsc-photo-import{appearance:none;border:1px solid #1d4ed8;background:#1d4ed8;color:#fff;border-radius:10px;padding:8px 12px;font-weight:800;cursor:pointer;white-space:nowrap}
.dsc-photo-import:hover{filter:brightness(1.02)}
.dsc-photo-status{display:inline-flex;align-items:center;gap:6px;border-radius:999px;background:#dcfce7;color:#166534;padding:4px 10px;font-size:.76rem;font-weight:900;width:max-content}
.dsc-photo-preview{min-height:86px;height:180px;border-radius:14px;overflow:hidden;border:1px solid #dbe4f0;background:#f8fbff;display:flex;align-items:center;justify-content:center;padding:8px}
.dsc-photo-preview.is-vertical{height:260px;max-width:190px;margin:0 auto}
.dsc-photo-preview.is-horizontal{height:190px;max-width:300px;margin:0 auto}
.dsc-photo-preview img{width:100%;height:100%;object-fit:contain;object-position:center;display:block;background:#fff}
.dsc-photo-fallback{width:100%;min-height:86px;display:flex;align-items:center;justify-content:center;text-align:center;padding:12px;background:#f8fbff;color:#475569;font-size:.85rem;font-weight:700}
.dsc-photo-preview.is-empty{color:#64748b;font-size:.85rem;font-weight:700;padding:12px}
.dsc-construcciones-toolbar{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:8px 0 12px}
.dsc-construcciones-lista{display:flex;flex-direction:column;gap:14px}
.dsc-academia-box{margin:10px 0 14px;border:1px solid #c7d2fe;border-radius:14px;background:linear-gradient(180deg,#eef2ff 0%,#f5f3ff 100%);padding:0;box-shadow:0 1px 0 rgba(67,56,202,.05)}
.dsc-academia-box>summary{cursor:pointer;padding:12px 16px;font-weight:800;color:#312e81;font-size:.95rem;list-style:none;display:flex;align-items:center;justify-content:space-between;gap:10px}
.dsc-academia-box>summary::-webkit-details-marker{display:none}
.dsc-academia-box>summary::after{content:'+';font-size:1.3rem;font-weight:900;color:#4338ca;line-height:1}
.dsc-academia-box[open]>summary::after{content:'-'}
.dsc-academia-content{padding:0 16px 16px;font-size:.82rem;color:#1e293b;line-height:1.5}
.dsc-academia-content p{margin:0 0 12px}
.dsc-academia-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:12px}
.dsc-academia-card{background:#fff;border:1px solid #e0e7ff;border-radius:10px;padding:12px}
.dsc-academia-card h4{margin:0 0 8px;font-size:.85rem;color:#312e81;font-weight:800;text-transform:uppercase;letter-spacing:.04em}
.dsc-academia-card ul{margin:0;padding-left:18px}
.dsc-academia-card li{margin-bottom:6px;line-height:1.45}
.dsc-required-mark{color:#dc2626;font-weight:900;margin-left:3px}
.dsc-construccion-card{border:1px solid #dbe4f0;border-radius:14px;background:#fff;padding:14px;box-shadow:0 1px 0 rgba(15,23,42,.04)}
.dsc-construccion-card.is-construction-1{border-color:#1d4ed8;background:linear-gradient(180deg,#f8faff 0%,#fff 60%)}
.dsc-construccion-card-head{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:10px;padding-bottom:8px;border-bottom:1px solid #e2e8f0}
.dsc-construccion-card-title{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.dsc-construccion-card-title h5{margin:0;font-size:1rem;color:#0f172a}
.dsc-construccion-card-actions{display:flex;gap:6px;flex-wrap:wrap}
.dsc-construccion-card-actions button{padding:6px 10px;font-size:.78rem;border-radius:8px;font-weight:700;cursor:pointer;border:1px solid #cbd5e1;background:#fff;color:#475569}
.dsc-construccion-card-actions button:hover{background:#f1f5f9}
.dsc-construccion-card-actions .dsc-btn-danger{background:#fef2f2;border-color:#fca5a5;color:#b91c1c}
.dsc-construccion-card-actions .dsc-btn-danger:hover{background:#fee2e2}
.dsc-construccion-estado-badge{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;font-size:.74rem;font-weight:800;letter-spacing:.02em}
.dsc-construccion-estado-badge::before{content:'';width:8px;height:8px;border-radius:999px;display:inline-block}
.dsc-construccion-estado-badge.completa{background:#dcfce7;color:#166534}
.dsc-construccion-estado-badge.completa::before{background:#16a34a}
.dsc-construccion-estado-badge.en_construccion{background:#dbeafe;color:#1e3a8a}
.dsc-construccion-estado-badge.en_construccion::before{background:#2563eb}
.dsc-construccion-estado-badge.en_desmantelamiento{background:#fed7aa;color:#9a3412}
.dsc-construccion-estado-badge.en_desmantelamiento::before{background:#ea580c}
.dsc-construccion-estado-badge.sin_avance{background:#f1f5f9;color:#475569}
.dsc-construccion-estado-badge.sin_avance::before{background:#94a3b8}
.dsc-construccion-fields{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px}
.dsc-construccion-fields .dsc-field{margin:0}
.dsc-construccion-fields .dsc-field label{font-size:.78rem;font-weight:700;color:#1e293b;margin-bottom:3px;display:block}
.dsc-construccion-fields .dsc-field input,.dsc-construccion-fields .dsc-field select,.dsc-construccion-fields .dsc-field textarea{width:100%;padding:6px 8px;border:1px solid #cbd5e1;border-radius:8px;font-size:.85rem;background:#fff}
.dsc-construccion-fields .dsc-field .dsc-help{font-size:.7rem;color:#64748b;margin-top:2px;line-height:1.3}
.dsc-construccion-card.is-construccion-critica{border-color:#ea580c;background:linear-gradient(180deg,#fff7ed 0%,#fff 60%)}
.dsc-sispac-lista{display:flex;flex-direction:column;gap:16px;margin-top:10px}
.dsc-sispac-card{border:1px solid #bfdbfe;border-radius:14px;background:linear-gradient(180deg,#eff6ff 0%,#fff 60%);padding:14px;box-shadow:0 1px 0 rgba(29,78,216,.05)}
.dsc-sispac-card-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:10px;padding-bottom:10px;border-bottom:1px solid #dbeafe}
.dsc-sispac-card-head h5{margin:0;font-size:1rem;color:#0f172a}
.dsc-sispac-card-head small{display:block;color:#475569;margin-top:2px}
.dsc-sispac-head-actions{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.dsc-sispac-head-actions label{display:flex;align-items:center;gap:6px;font-size:.82rem;font-weight:700;color:#1e3a8a}
.dsc-sispac-head-actions select{padding:5px 8px;border:1px solid #93c5fd;border-radius:8px;background:#fff;font-size:.85rem}
.dsc-sispac-table-wrap{overflow-x:auto;margin:8px 0 10px}
.dsc-sispac-table{width:100%;border-collapse:collapse;font-size:.82rem}
.dsc-sispac-table th,.dsc-sispac-table td{padding:6px 8px;border-bottom:1px solid #e0e7ff;text-align:left;vertical-align:middle}
.dsc-sispac-table th{background:#dbeafe;color:#1e3a8a;font-weight:800;position:sticky;top:0}
.dsc-sispac-table td.is-num,.dsc-sispac-table th.is-num{text-align:right;font-variant-numeric:tabular-nums}
.dsc-sispac-table input[type=number]{width:80px;padding:4px 6px;border:1px solid #cbd5e1;border-radius:6px;text-align:right;font-size:.82rem;background:#fff}
.dsc-sispac-table input[type=checkbox]{width:16px;height:16px;cursor:pointer}
.dsc-sispac-resultado{display:flex;align-items:stretch;gap:10px;flex-wrap:wrap;background:#f8fafc;border:1px solid #e0e7ff;border-radius:10px;padding:10px 12px;margin-top:8px}
.dsc-sispac-kpi{display:flex;flex-direction:column;gap:2px;flex:1 1 220px;min-width:200px}
.dsc-sispac-kpi span{font-size:.72rem;font-weight:700;color:#1e3a8a;text-transform:uppercase;letter-spacing:.04em}
.dsc-sispac-kpi strong{font-size:1.6rem;font-weight:900;color:#0f172a;line-height:1.1}
.dsc-sispac-kpi small{font-size:.7rem;color:#475569;line-height:1.3}
.dsc-sispac-aplicar{align-self:center;background:#1d4ed8;color:#fff;border:none;border-radius:8px;padding:8px 14px;font-weight:800;cursor:pointer;font-size:.82rem;white-space:nowrap}
.dsc-sispac-aplicar:hover{filter:brightness(1.05)}
.dsc-sispac-custom-toolbar{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:14px 0 10px;padding:10px 12px;background:#f1f5f9;border:1px dashed #cbd5e1;border-radius:10px}
.dsc-sispac-custom-toolbar small{flex:1 1 320px;line-height:1.4}
.dsc-sispac-custom-form{margin-top:8px;padding:14px;background:#faf5ff;border:1px solid #d8b4fe;border-radius:14px}
.dsc-sispac-custom-form-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:10px}
.dsc-sispac-custom-form-head h5{margin:0;color:#5b21b6}
.dsc-sispac-form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:10px;margin-bottom:10px}
.dsc-sispac-form-field label{display:block;font-size:.78rem;font-weight:700;color:#5b21b6;margin-bottom:3px}
.dsc-sispac-form-field input{width:100%;padding:6px 8px;border:1px solid #c4b5fd;border-radius:8px;background:#fff}
.dsc-sispac-form-section{margin-top:10px;padding:10px;background:#fff;border:1px solid #e9d5ff;border-radius:10px}
.dsc-sispac-form-section h6{margin:0 0 6px;font-size:.82rem;color:#5b21b6;text-transform:uppercase;letter-spacing:.04em}
.dsc-sispac-form-nivel-row{display:flex;align-items:center;gap:6px;margin-bottom:6px;flex-wrap:wrap}
.dsc-sispac-form-nivel-orden{background:#5b21b6;color:#fff;border-radius:50%;width:24px;height:24px;display:inline-flex;align-items:center;justify-content:center;font-size:.78rem;font-weight:800;flex-shrink:0}
.dsc-sispac-form-nivel-row input{flex:1 1 180px;min-width:0;padding:5px 8px;border:1px solid #c4b5fd;border-radius:8px}
.dsc-sispac-form-remove-nivel{padding:5px 8px;font-size:.78rem;border-radius:8px;background:#fef2f2;border:1px solid #fca5a5;color:#b91c1c;cursor:pointer}
.dsc-sispac-form-table-wrap{overflow-x:auto;margin-top:6px}
.dsc-sispac-form-table{width:100%;border-collapse:collapse;font-size:.8rem}
.dsc-sispac-form-table th,.dsc-sispac-form-table td{padding:5px 6px;border-bottom:1px solid #e9d5ff;text-align:left}
.dsc-sispac-form-table th{background:#ede9fe;color:#5b21b6;font-weight:800;position:sticky;top:0}
.dsc-sispac-form-table td.dsc-sispac-form-cell input{width:72px;padding:3px 5px;border:1px solid #c4b5fd;border-radius:6px;text-align:right}
.dsc-sispac-form-actions{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:12px;flex-wrap:wrap}
.dsc-sispac-custom-badge{display:inline-block;background:#7c3aed;color:#fff;font-size:.66rem;font-weight:800;letter-spacing:.04em;padding:2px 8px;border-radius:999px;margin-left:6px;vertical-align:middle}
.dsc-sispac-ispal-code{display:inline-block;background:#1e3a8a;color:#fff;font-size:.62rem;font-weight:800;letter-spacing:.04em;padding:2px 7px;border-radius:6px;margin-left:6px;vertical-align:middle;text-transform:uppercase}
.dsc-sispac-descripcion{margin:0 0 10px;padding:9px 11px;background:#f8fafc;border:1px solid #e0e7ff;border-left:3px solid #1d4ed8;border-radius:8px;font-size:.78rem;color:#1e293b;line-height:1.5}
.dsc-sispac-descripcion-tipo{margin:0 0 5px}
.dsc-sispac-descripcion-nivel{margin:0;color:#475569}
.dsc-sispac-descripcion strong{color:#1e3a8a;font-weight:800;text-transform:uppercase;font-size:.7rem;letter-spacing:.04em;margin-right:4px}
.dsc-sispac-tipo-eliminar{padding:5px 9px;font-size:.74rem;border-radius:8px;background:#fef2f2;border:1px solid #fca5a5;color:#b91c1c;cursor:pointer;font-weight:700}
.dsc-photo-status{display:inline-block;padding:3px 8px;border-radius:999px;background:#e0f2fe;color:#075985;font-size:.72rem;font-weight:700;letter-spacing:.02em;min-height:18px}
.dsc-photo-help{display:block;color:#475569;font-size:.74rem;font-weight:500;line-height:1.35;margin-top:2px}
.dsc-photo-clear{appearance:none;border:1px solid #94a3b8;background:#fff;color:#475569;border-radius:10px;padding:8px 12px;font-weight:700;cursor:pointer;white-space:nowrap}
.dsc-photo-clear:hover{background:#f1f5f9}
.dsc-comparable-drop{outline:2px dashed transparent;outline-offset:-6px;transition:outline-color .15s ease,background .15s ease}
.dsc-comparable-drop.is-drop-ready{outline-color:#1d4ed8;background:#eff6ff}
.dsc-comparable-card .dsc-comparable-body{display:grid;grid-template-columns:minmax(280px,42%) 1fr;gap:0;background:#fff;align-items:stretch}
.dsc-comparable-card .dsc-comparable-media-wrap{margin:0;background:#0f172a;position:relative;display:flex;align-items:center;justify-content:center;padding:14px;min-height:340px}
.dsc-comparable-card .dsc-comparable-media{outline:2px dashed transparent;outline-offset:-6px;transition:outline-color .15s ease,background .15s ease;display:flex;align-items:center;justify-content:center;width:100%;height:100%;padding:0;background:linear-gradient(135deg,#1e293b 0%,#0f172a 100%);position:relative;cursor:zoom-in;overflow:hidden;border-radius:8px}
.dsc-comparable-card .dsc-comparable-media.is-drop-ready{outline-color:#1d4ed8;background:linear-gradient(135deg,#1e40af 0%,#1e3a8a 100%)}
.dsc-comparable-card .dsc-comparable-media.is-paste-ready{outline:2px dashed #7c3aed;outline-offset:-6px}
.dsc-comparable-card .dsc-comparable-media img{max-width:100%;max-height:480px;width:auto;height:auto;display:block;background:#0f172a;border-radius:6px;object-fit:contain}
.dsc-comparable-card .dsc-comparable-media-overlay{position:absolute;left:0;right:0;bottom:0;padding:18px 20px;background:linear-gradient(180deg,rgba(15,23,42,0) 0%,rgba(15,23,42,.85) 60%,rgba(15,23,42,.95) 100%);color:#fff;display:flex;align-items:flex-end;justify-content:space-between;gap:10px;pointer-events:none}
.dsc-comparable-card .dsc-comparable-media-overlay .dsc-comp-tag{background:#1d4ed8;color:#fff;font-weight:800;font-size:.72rem;letter-spacing:.06em;text-transform:uppercase;padding:5px 12px;border-radius:999px;box-shadow:0 2px 6px rgba(0,0,0,.4)}
.dsc-comparable-card .dsc-comparable-media-overlay .dsc-comp-meta{font-size:.82rem;font-weight:600;color:#e2e8f0;text-align:right;text-shadow:0 1px 3px rgba(0,0,0,.6)}
.dsc-comparable-card .dsc-comparable-media-hint{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;text-align:center;color:#cbd5e1;font-size:.95rem;font-weight:700;pointer-events:none;padding:14px;background:radial-gradient(ellipse at center,rgba(30,41,59,.5) 0%,rgba(15,23,42,.85) 100%)}
.dsc-comparable-card .dsc-comparable-media-hint i{font-size:2.4rem;color:#7c3aed}
.dsc-comparable-card .dsc-comparable-media-hint kbd{background:#1e293b;color:#e2e8f1;border:1px solid #334155;border-radius:6px;padding:2px 8px;font-family:inherit;font-size:.85rem;font-weight:700}
.dsc-comparable-card .dsc-comparable-media.is-empty .dsc-comparable-fallback{display:none}
.dsc-comparable-card .dsc-comparable-media.has-image .dsc-comparable-media-hint{display:none}
.dsc-comparable-photo-zoom{position:fixed;inset:0;background:rgba(15,23,42,.92);z-index:99999;display:none;align-items:center;justify-content:center;padding:20px;cursor:zoom-out}
.dsc-comparable-photo-zoom.is-open{display:flex}
.dsc-comparable-photo-zoom img{max-width:96vw;max-height:94vh;object-fit:contain;border-radius:12px;background:#fff;box-shadow:0 10px 40px rgba(0,0,0,.4)}
.dsc-comparable-photo-zoom-close{position:absolute;top:18px;right:22px;background:rgba(255,255,255,.12);color:#fff;border:none;border-radius:50%;width:42px;height:42px;font-size:1.4rem;cursor:pointer;display:flex;align-items:center;justify-content:center}
.dsc-comparable-card .dsc-comparable-summary{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;width:100%}
.dsc-comparable-card .dsc-comparable-summary h5{margin:0;color:#fff;font-size:1rem}
.dsc-comparable-card .dsc-comparable-summary-meta{display:flex;flex-wrap:wrap;gap:8px;font-size:.78rem;color:#e0e7ff}
.dsc-comparable-card .dsc-comparable-data{padding:16px 20px;background:#fff;display:flex;flex-direction:column;gap:12px;min-width:0}
.dsc-comparable-card .dsc-comparable-data table{width:100%;border-collapse:collapse;font-size:.88rem}
.dsc-comparable-card .dsc-comparable-data th{text-align:left;color:#475569;font-weight:700;padding:7px 10px 7px 0;width:46%;vertical-align:top;border-bottom:1px dashed #e2e8f0}
.dsc-comparable-card .dsc-comparable-data td{text-align:right;color:#0f172a;font-weight:700;padding:7px 0;vertical-align:top;border-bottom:1px dashed #e2e8f0;word-break:break-word}
.dsc-comparable-card .dsc-comparable-data tr:last-child th,.dsc-comparable-card .dsc-comparable-data tr:last-child td{border-bottom:none}
@media (max-width:760px){.dsc-comparable-card .dsc-comparable-body{grid-template-columns:1fr}}
.dsc-comparable-photo-controls{display:flex;flex-direction:column;gap:8px;grid-column:2;margin:0;padding:12px 20px 16px;background:#f8fbff;border-top:1px solid #e2e8f0}
.dsc-comparable-photo-row{display:flex;gap:6px;align-items:stretch;flex-wrap:wrap}
.dsc-comparable-photo-row .dsc-photo-url{flex:1 1 200px;min-width:0}
.dsc-comparable-photo-row .dsc-photo-upload{flex:1 1 180px}
.dsc-comparable-photo-row .dsc-photo-status{flex:0 0 auto;align-self:center}
.dsc-photos-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px;margin-top:8px}
.dsc-photo-slot{border:1px solid #dbe4f0;border-radius:14px;background:#fff;padding:12px;display:flex;flex-direction:column;gap:10px;box-shadow:0 1px 0 rgba(15,23,42,.04)}
.dsc-photo-slot header h5{margin:0;font-size:.95rem;color:#0f172a}
.dsc-photo-slot header p{margin:2px 0 0;color:#64748b;font-size:.78rem;line-height:1.35}
.dsc-photo-slot .dsc-photo-source{display:flex;gap:6px;align-items:stretch;flex-wrap:wrap}
.dsc-photo-slot .dsc-photo-upload{display:flex;gap:6px;align-items:center;justify-content:space-between;background:#f1f5f9;border:1px dashed #94a3b8;color:#0f172a;border-radius:10px;padding:8px 10px;font-weight:700}
.dsc-photo-slot .dsc-photo-upload input[type=file]{font-size:.78rem;max-width:160px}
.dsc-photo-slot .dsc-photo-meta{display:block;color:#475569;font-size:.74rem;font-weight:600;word-break:break-all}
.dsc-semaforo{display:inline-flex;align-items:center;gap:8px;border-radius:999px;padding:6px 10px;font-weight:800;font-size:.8rem}
.dsc-semaforo::before{content:'';width:10px;height:10px;border-radius:999px;display:inline-block}
.dsc-semaforo.ok{background:#dcfce7;color:#166534}
.dsc-semaforo.ok::before{background:#16a34a}
.dsc-semaforo.warn{background:#fef3c7;color:#92400e}
.dsc-semaforo.warn::before{background:#f59e0b}
.dsc-semaforo.bad{background:#fee2e2;color:#991b1b}
.dsc-semaforo.bad::before{background:#dc2626}
.dsc-analysis-academic{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-bottom:12px}
.dsc-analysis-academic .dsc-kpi-mini{background:#fff;border:1px solid #eadb8c}
.dsc-analysis-ranges .is-mark{background:#fff9dd;font-weight:800}
.dsc-analysis-conclusion{border:1px solid #dbe4f0;border-radius:16px;padding:14px;background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%)}
.dsc-analysis-conclusion h4{margin:0 0 8px;color:#0f172a}
.dsc-analysis-conclusion p{margin:0 0 8px;color:#334155;line-height:1.55}
.dsc-analysis-interpretation{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.dsc-analysis-interpretation .dsc-panel{border:1px solid #dbe4f0;background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%)}
.dsc-analysis-interpretation .dsc-panel h4{margin-bottom:8px}
.dsc-analysis-interpretation .dsc-analysis-conclusion{margin-top:0}
.dsc-summary-gallery .dsc-comparable-card:nth-child(odd) .dsc-comparable-head{background:linear-gradient(180deg,#8ea8da 0%,#7b95ca 100%)}
.dsc-analysis-final{display:grid;gap:16px}
.dsc-final-hero{border:1px solid #d7e2f3;border-radius:20px;background:linear-gradient(135deg,#f8fbff 0%,#eef4ff 100%);padding:18px;box-shadow:0 12px 30px rgba(15,23,42,.08)}
.dsc-final-hero-head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;flex-wrap:wrap}
.dsc-final-hero h4{margin:0;font-size:1.1rem;font-weight:900;color:#0f172a}
.dsc-final-hero p{margin:6px 0 0;color:#334155;line-height:1.55}
.dsc-final-badges{display:flex;flex-wrap:wrap;gap:8px}
.dsc-final-badge{display:inline-flex;align-items:center;gap:6px;padding:7px 11px;border-radius:999px;background:#fff;border:1px solid #cfe0f7;color:#17325f;font-size:.8rem;font-weight:800}
.dsc-final-badge strong{color:#0f172a}
.dsc-final-grid{display:grid;grid-template-columns:minmax(0,1.28fr) minmax(360px,.92fr);gap:14px;align-items:start}
.dsc-final-card{border:1px solid #dbe4f0;border-radius:18px;background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%);padding:14px}
.dsc-final-card h5{margin:0 0 10px;font-size:1rem;font-weight:900;color:#0f172a}
.dsc-final-card p{margin:0;color:#475569;line-height:1.55}
.dsc-final-kpi-grid{display:grid;grid-template-columns:repeat(2,minmax(180px,1fr));gap:10px;margin-top:12px}
.dsc-final-kpi{border:1px solid #dbe4f0;border-radius:14px;background:#fff;padding:10px 12px}
.dsc-final-kpi span{display:block;font-size:.75rem;font-weight:900;color:#64748b;text-transform:uppercase;letter-spacing:.02em;margin-bottom:4px}
.dsc-final-kpi strong{display:block;font-size:1rem;color:#0f172a}
.dsc-final-kpi small{display:block;margin-top:6px;color:#64748b;line-height:1.4;font-size:.75rem}
.dsc-final-inputs{display:grid;grid-template-columns:repeat(2,minmax(240px,1fr));gap:10px}
.dsc-final-inputs .dsc-field{margin:0}
.dsc-final-inputs .dsc-field label{font-size:.82rem;font-weight:900}
.dsc-final-inputs .dsc-help{display:block;margin-top:6px;font-size:.75rem;color:#64748b;line-height:1.35}
.dsc-final-table-wrap{overflow:auto;border:1px solid #111827;border-radius:12px;background:#fff}
.dsc-final-table{width:100%;min-width:760px;border-collapse:collapse;font-family:inherit}
.dsc-final-table th,.dsc-final-table td{border:1px solid #111827;padding:6px 7px;vertical-align:middle;line-height:1.12}
.dsc-final-table th{background:#8fa7d9;color:#fff;font-weight:900;text-align:center;font-size:.8rem;letter-spacing:.01em}
.dsc-final-table td{background:#fff;color:#0f172a;font-size:.78rem}
.dsc-final-table tbody tr:nth-child(even) td{background:#fbfdff}
.dsc-final-table tr.is-selected td{background:#ffe58f !important;font-weight:900;border-top:2px solid #1d4ed8;border-bottom:2px solid #1d4ed8;box-shadow:inset 0 0 0 1px rgba(29,78,216,.14)}
.dsc-final-table tr.is-selected td:first-child{border-left:3px solid #1d4ed8}
.dsc-final-table tr.is-selected td:last-child{border-right:3px solid #1d4ed8}
.dsc-final-active-row{display:inline-flex;align-items:center;gap:8px;margin:0 0 10px;padding:7px 12px;border-radius:999px;background:#fff7cc;border:1px solid #eadb8c;color:#7c5a00;font-weight:900}
.dsc-final-table td.is-num,.dsc-final-table th.is-num{text-align:right;white-space:nowrap}
.dsc-final-table .is-total{background:#fff2bf;font-weight:900}
.dsc-final-table .is-muted{color:#475569}
.dsc-final-cell-note{display:block;margin-top:4px;color:#64748b;font-size:.75rem;line-height:1.35;font-weight:600;white-space:normal;word-break:break-word}
.dsc-final-cell-note strong{color:#0f172a}
.dsc-final-adopted-cell{background:#fff3bf !important;box-shadow:inset 0 0 0 2px rgba(217,119,6,.22)}
.dsc-final-adopted-cell strong{color:#92400e}
.dsc-final-adopted-legend{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:0 0 12px}
.dsc-final-adopted-card{border:1px solid #eadb8c;border-radius:14px;background:linear-gradient(180deg,#fffdf2 0%,#fff7cc 100%);padding:12px}
.dsc-final-adopted-card strong{display:block;color:#7c5a00;font-size:.86rem;margin-bottom:6px}
.dsc-final-adopted-card span{display:block;color:#6b7280;font-size:.8rem;line-height:1.45}
.dsc-final-adopted-card code{display:inline-block;margin-top:8px;background:#fff;color:#92400e;border:1px solid #f5d982;border-radius:8px;padding:2px 6px;font-size:.75rem}
.dsc-final-table thead th{height:56px}
.dsc-final-table tbody td:first-child{font-weight:700;text-align:center}
.dsc-final-table tbody td:nth-child(2){font-weight:700}
.dsc-final-table tbody tr:last-child td{font-size:.88rem}
.dsc-final-table tbody tr:last-child td.is-total{font-size:.88rem}
.dsc-final-source-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.dsc-final-source-grid .dsc-panel{background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%)}
.dsc-final-summary{border:1px solid #dbe4f0;border-radius:18px;background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%);padding:16px}
.dsc-final-summary h5{margin:0 0 8px;font-size:1rem;font-weight:900;color:#0f172a}
.dsc-final-summary p{margin:0;color:#334155;line-height:1.6}
.dsc-final-summary ul{margin:10px 0 0;padding-left:18px;color:#334155}
.dsc-final-summary li{margin:4px 0}
.dsc-final-table caption{caption-side:top;text-align:left;padding:0 0 10px;font-weight:900;color:#0f172a}
.dsc-final-breakdown-table{table-layout:fixed;min-width:680px}
.dsc-final-breakdown-table th,.dsc-final-breakdown-table td{padding:5px 6px;font-size:.74rem}
.dsc-final-breakdown-table thead th{height:auto}
.dsc-final-breakdown-table .dsc-final-cell-note{font-size:.66rem;line-height:1.18;margin-top:3px;text-align:left;overflow-wrap:anywhere}
.dsc-final-breakdown-table td.is-num .dsc-final-cell-note{text-align:left}
.dsc-final-breakdown-table tbody td:first-child{font-weight:800}
.dsc-final-breakdown-table tbody tr:last-child td{font-size:.82rem}
.dsc-final-subtabs{display:flex;gap:10px;flex-wrap:wrap;margin:12px 0 16px}
.dsc-final-subpanel{display:none}
.dsc-final-subpanel.active{display:block}
.dsc-final-accordion{border:1px solid #dbe4f0;border-radius:18px;background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%);margin:12px 0;overflow:hidden}
.dsc-final-accordion summary{list-style:none;cursor:pointer;padding:16px 18px;font-size:1rem;font-weight:900;color:#0f172a;display:flex;align-items:center;justify-content:space-between}
.dsc-final-accordion summary::-webkit-details-marker{display:none}
.dsc-final-accordion summary::after{content:'+';font-size:1.2rem;color:#1d4ed8}
.dsc-final-accordion[open] summary::after{content:'-'}
.dsc-final-accordion-body{padding:0 14px 14px}
.dsc-final-sim-grid{display:grid;grid-template-columns:minmax(300px,.9fr) minmax(0,1.1fr);gap:14px}
.dsc-final-sim-note{border:1px solid #dbe4f0;border-radius:16px;background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%);padding:14px}
.dsc-final-sim-note h5{margin:0 0 8px;font-size:.98rem;font-weight:900;color:#0f172a}
.dsc-final-sim-note p{margin:0;color:#475569;line-height:1.5}
.dsc-final-sim-badges{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}
.dsc-final-sim-badge{display:inline-flex;align-items:center;border-radius:999px;border:1px solid #bfd2f2;background:#eff6ff;color:#1e3a8a;padding:5px 10px;font-size:.78rem;font-weight:900}
.dsc-final-sim-table td.is-warn{background:#fff7cc}
.dsc-final-sim-table td.is-bad{background:#fee2e2}
.dsc-final-sim-table td.is-ok{background:#ecfdf3}
.dsc-final-sim-table tr.is-selected td{background:#eef6ff}
.dsc-final-sim-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
.dsc-final-sim-kpi{border:1px solid #dbe4f0;border-radius:14px;background:#fff;padding:12px}
.dsc-final-sim-kpi span{display:block;font-size:.75rem;font-weight:900;color:#64748b;text-transform:uppercase}
.dsc-final-sim-kpi strong{display:block;margin-top:6px;font-size:1rem;color:#0f172a}
.dsc-final-sim-kpi small{display:block;margin-top:4px;color:#64748b;line-height:1.4}
.dsc-final-phase{margin:14px 0 10px;padding:12px 14px;border:1px solid #dbe4f0;border-radius:16px;background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%)}
.dsc-final-phase strong{display:block;color:#0f172a;font-size:.95rem;margin-bottom:4px}
.dsc-final-phase span{display:block;color:#475569;line-height:1.5}
.dsc-final-legend{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:0 0 10px}
.dsc-final-legend-card{border:1px solid #dbe4f0;border-radius:14px;background:#fff;padding:8px 10px}
.dsc-final-legend-card strong{display:flex;align-items:center;gap:8px;color:#0f172a;font-size:.8rem;margin-bottom:3px}
.dsc-final-legend-card span{display:block;color:#475569;font-size:.75rem;line-height:1.35}
.dsc-col-code{display:inline-flex;align-items:center;justify-content:center;min-width:22px;height:22px;border-radius:999px;background:#1d4ed8;color:#fff;font-size:.74rem;font-weight:900;padding:0 6px}
.dsc-col-formula{display:block;margin-top:4px;color:#dbeafe;font-size:.66rem;font-weight:700;line-height:1.3}
.dsc-final-calc{display:grid;grid-template-columns:minmax(220px,.85fr) minmax(0,1.15fr);gap:14px;align-items:start}
.dsc-final-calc-steps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.dsc-final-calc-step{border:1px solid #dbe4f0;border-radius:14px;background:#fff;padding:12px}
.dsc-final-calc-step strong{display:block;color:#0f172a;margin-bottom:6px}
.dsc-final-calc-step span{display:block;color:#475569;line-height:1.45;font-size:.84rem}
.dsc-final-calc-step code{display:inline-block;margin-top:8px;background:#e2e8f0;color:#1e293b;border-radius:8px;padding:2px 6px;font-size:.75rem}
.dsc-final-sim-table th.is-focus-col{background:linear-gradient(180deg,#335fbe 0%,#274b96 100%)}
.dsc-final-sim-table td.is-focus-col{background:#eef6ff}
.dsc-final-sim-table tr.is-selected td.is-focus-col{background:#dbeafe}
.dsc-final-sim-table th,.dsc-final-sim-table td{padding:5px 6px;font-size:.74rem;line-height:1.08}
.dsc-final-sim-table .dsc-final-cell-note,.dsc-final-sim-table .dsc-row-hint{font-size:.68rem;line-height:1.2}
.dsc-final-sim-table input.form-control-sm,.dsc-final-sim-table select.form-control-sm{min-width:110px;padding:4px 6px;font-size:.74rem}
.dsc-final-sim-table td:last-child{min-width:210px}
.dsc-final-support-note{margin:0 0 10px;padding:10px 12px;border:1px solid #dbe4f0;border-radius:14px;background:#f8fbff;color:#334155;line-height:1.45}
.dsc-final-support-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:12px}
.dsc-final-support-card{border:1px solid #dbe4f0;border-radius:16px;background:#fff;padding:12px}
.dsc-final-support-card h6{margin:0 0 8px;font-size:.92rem;font-weight:900;color:#0f172a}
.dsc-final-support-card table{width:100%;border-collapse:collapse}
.dsc-final-support-card th,.dsc-final-support-card td{padding:6px 0;border-bottom:1px solid #e2e8f0;font-size:.76rem;vertical-align:top}
.dsc-final-support-card th{text-align:left;color:#334155;font-weight:800;width:48%}
.dsc-final-support-card td{text-align:right;color:#0f172a;font-weight:700}
.dsc-final-support-card p{margin:8px 0 0;color:#475569;font-size:.76rem;line-height:1.4}
.dsc-final-consolidation{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin:12px 0}
.dsc-final-consolidation .dsc-final-sim-kpi{background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%)}
.dsc-final-consolidation .dsc-final-sim-kpi.is-adopted{background:linear-gradient(180deg,#fffdf2 0%,#fff7cc 100%);border-color:#eadb8c;box-shadow:0 0 0 2px rgba(234,219,140,.25)}
.dsc-final-consolidation .dsc-final-sim-kpi.is-adopted strong{color:#92400e}
.dsc-final-conclusion{margin-top:12px;border:1px solid #c7d9f7;border-radius:16px;background:#eff6ff;padding:14px;color:#1e3a8a;line-height:1.6}
.dsc-final-conclusion strong{display:block;margin-bottom:6px;color:#1e3a8a}
.dsc-final-adoption-line{margin-top:12px;border:1px solid #eadb8c;border-radius:16px;background:linear-gradient(180deg,#fffdf2 0%,#fff7cc 100%);padding:14px;color:#7c5a00;line-height:1.55}
.dsc-final-adoption-line strong{display:block;margin-bottom:6px;color:#92400e}
.dsc-label-inline{display:flex;align-items:center;gap:8px}
.dsc-tip-trigger{display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;border-radius:999px;border:1px solid #bfd2f2;background:#eff6ff;color:#1d4ed8;font-size:.78rem;font-weight:900;cursor:help}
.dsc-context-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:14px}
.dsc-context-card{border:1px solid #dbe4f0;border-radius:14px;padding:12px;background:#f8fbff}
.dsc-context-card strong{display:block;color:#0f172a;font-size:.9rem;margin-bottom:6px}
.dsc-context-card span{display:block;color:#475569;font-size:.82rem;line-height:1.45}
.dsc-context-card code{display:inline-block;margin-top:8px;background:#e2e8f0;color:#1e293b;border-radius:8px;padding:2px 6px;font-size:.75rem}
.dsc-evidence-panel{border:1px solid #dbe4f0;border-radius:16px;background:#f8fbff;padding:14px}
.dsc-evidence-panel h4{margin:0 0 8px;color:#0f172a;font-size:.98rem}
.dsc-evidence-panel p{margin:0 0 12px;color:#475569;line-height:1.45;font-size:.84rem}
.dsc-evidence-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.dsc-evidence-grid .dsc-field{margin:0}
.dsc-evidence-grid .dsc-field input,.dsc-evidence-grid .dsc-field select,.dsc-evidence-grid .dsc-field textarea{background:#fff}

.dsc-componentes-accordion{display:flex;flex-direction:column;gap:10px;margin:14px 0}
.dsc-componente-item{border:1px solid #dbe4f0;border-radius:14px;background:#fff;box-shadow:0 1px 0 rgba(15,23,42,.04);overflow:hidden;transition:box-shadow .2s ease, border-color .2s ease}
.dsc-componente-item[open]{border-color:#1e3a8a;box-shadow:0 4px 14px rgba(30,58,138,.12)}
.dsc-componente-item.is-lote{border-color:#16a34a;background:linear-gradient(180deg,#f0fdf4 0%,#ffffff 60%)}
.dsc-componente-item.is-lote[open]{border-color:#15803d;box-shadow:0 4px 14px rgba(22,163,74,.18)}
.dsc-componente-item>summary{list-style:none;cursor:pointer;padding:12px 14px;display:flex;align-items:center;gap:10px;flex-wrap:wrap;user-select:none;font-weight:600;color:#0f172a}
.dsc-componente-item>summary::-webkit-details-marker{display:none}
.dsc-componente-item>summary::before{content:"\25B6";display:inline-block;color:#64748b;font-size:.72rem;transition:transform .2s ease;flex-shrink:0}
.dsc-componente-item[open]>summary::before{transform:rotate(90deg);color:#1e3a8a}
.dsc-componente-item.is-lote>summary::before{color:#16a34a}
.dsc-comp-num{display:inline-flex;align-items:center;justify-content:center;min-width:28px;height:28px;border-radius:50%;background:#1e3a8a;color:#fff;font-weight:800;font-size:.82rem;flex-shrink:0}
.dsc-componente-item.is-lote .dsc-comp-num{background:#16a34a}
.dsc-comp-name{flex:1 1 auto;font-size:.95rem;font-weight:700;color:#0f172a;min-width:120px}
.dsc-comp-type{display:inline-block;padding:3px 10px;border-radius:999px;background:#e0e7ff;color:#3730a3;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em}
.dsc-componente-item.is-lote .dsc-comp-type{background:#dcfce7;color:#15803d}
.dsc-componente-badge{display:inline-block;padding:3px 10px;border-radius:999px;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;flex-shrink:0}
.dsc-componente-badge.badge-ok{background:#dcfce7;color:#15803d}
.dsc-componente-badge.badge-progress{background:#fef3c7;color:#a16207}
.dsc-componente-badge.badge-partial{background:#fed7aa;color:#c2410c}
.dsc-componente-badge.badge-ghost{background:#f1f5f9;color:#64748b}
.dsc-componente-badge.badge-critical{background:#fee2e2;color:#b91c1c}
.dsc-comp-area{font-size:.82rem;color:#475569;font-weight:600;flex-shrink:0}
.dsc-comp-edit{margin-left:auto;padding:5px 12px;border-radius:8px;background:#1e3a8a;color:#fff;border:none;font-weight:600;font-size:.78rem;cursor:pointer;transition:background .15s ease}
.dsc-comp-edit:hover{background:#1e40af}
.dsc-componente-item.is-lote .dsc-comp-edit{background:#16a34a}
.dsc-componente-item.is-lote .dsc-comp-edit:hover{background:#15803d}
.dsc-comp-body{padding:14px 18px 18px;display:flex;flex-direction:column;gap:14px;border-top:1px solid #e2e8f0;background:#fafbfd}
.dsc-componente-item.is-lote .dsc-comp-body{background:#f7fdf9}
.dsc-comp-section{background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px}
.dsc-comp-section h5{margin:0 0 8px;font-size:.82rem;color:#1e3a8a;text-transform:uppercase;letter-spacing:.06em;font-weight:800}
.dsc-comp-table{width:100%;border-collapse:collapse;font-size:.84rem}
.dsc-comp-table th{text-align:left;padding:5px 10px;color:#475569;font-weight:600;width:30%;background:#f8fafc;border-right:1px solid #e2e8f0;vertical-align:top}
.dsc-comp-table td{padding:5px 10px;color:#0f172a;font-weight:500}
.dsc-comp-desc{margin:0;font-size:.86rem;line-height:1.55;color:#334155;white-space:pre-wrap}
.dsc-tag-fijo{display:inline-block;padding:3px 10px;border-radius:999px;background:#16a34a;color:#fff;font-weight:800;font-size:.7rem;letter-spacing:.06em}
.dsc-comp-empty{padding:24px;text-align:center;color:#64748b;font-style:italic;background:#f8fafc;border-radius:12px;border:1px dashed #cbd5e1}
.dsc-btn-primary,.dsc-btn-secondary{display:inline-flex;align-items:center;gap:6px;padding:10px 18px;border-radius:10px;font-weight:700;font-size:.88rem;cursor:pointer;border:none;transition:all .15s ease}
.dsc-btn-primary{background:#1e3a8a;color:#fff}
.dsc-btn-primary:hover{background:#1e40af;transform:translateY(-1px);box-shadow:0 4px 10px rgba(30,58,138,.25)}
.dsc-btn-secondary{background:#fff;color:#1e3a8a;border:1px solid #1e3a8a}
.dsc-btn-secondary:hover{background:#eff6ff}

.dsc2b-accordion{display:flex;flex-direction:column;gap:14px;margin:14px 0}
.dsc2b-section{border:1px solid #dbe4f0;border-radius:14px;background:#fff;box-shadow:0 1px 0 rgba(15,23,42,.04);overflow:hidden;transition:box-shadow .2s ease}
.dsc2b-section[open]{box-shadow:0 4px 16px rgba(30,58,138,.10);border-color:#bfdbfe}
.dsc2b-section>summary{list-style:none;cursor:pointer;padding:16px 20px;display:flex;align-items:center;gap:14px;user-select:none;background:linear-gradient(90deg,#f8fbff 0%,#ffffff 100%);transition:background .15s ease}
.dsc2b-section>summary:hover{background:linear-gradient(90deg,#eff6ff 0%,#f8fbff 100%)}
.dsc2b-section>summary::-webkit-details-marker{display:none}
.dsc2b-section>summary::before{content:"\25B6";color:#64748b;font-size:.82rem;transition:transform .2s ease;flex-shrink:0}
.dsc2b-section[open]>summary::before{transform:rotate(90deg);color:#1e3a8a}
.dsc2b-step{display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;border-radius:50%;background:#1e3a8a;color:#fff;font-weight:800;font-size:.9rem;flex-shrink:0}
.dsc2b-title{font-size:1.02rem;font-weight:700;color:#0f172a;flex:1 1 auto}
.dsc2b-hint{font-size:.82rem;color:#64748b;font-weight:500;flex-shrink:0}
.dsc2b-section-body{padding:20px 24px 24px;border-top:1px solid #e2e8f0;background:#fcfdfe;display:flex;flex-direction:column;gap:14px}
.dsc2b-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
@media(max-width:900px){.dsc2b-grid{grid-template-columns:1fr}}
.dsc2b-field{display:flex;flex-direction:column;gap:5px}
.dsc2b-field label{font-weight:600;color:#0f172a;font-size:.86rem}
.dsc-help-inline{font-weight:400;color:#64748b;font-size:.74rem;display:block;margin-top:2px}
.dsc-help-block{margin:8px 0 0;padding:10px 12px;background:#eff6ff;border-left:3px solid #3b82f6;border-radius:6px;color:#1e3a8a;font-size:.82rem;line-height:1.5}
.dsc-formula{margin:0;font-family:'Courier New',monospace;background:#f1f5f9;padding:10px 14px;border-radius:8px;color:#0f172a;font-size:.92rem;text-align:center;border:1px solid #cbd5e1}
.dsc-formula strong{color:#1e3a8a}
.dsc-rel-resultado-box{margin:0;padding:14px 16px;background:#fff7ed;border:1px solid #fdba74;border-radius:10px;color:#7c2d12;font-size:.9rem;line-height:1.55;font-weight:500}
.dsc-rel-resultado-box strong{color:#7c2d12}
.dsc-rel-rangos-table{width:100%;border-collapse:collapse;background:#fff;border-radius:10px;overflow:hidden;font-size:.84rem;border:1px solid #e2e8f0}
.dsc-rel-rangos-table thead th{background:#1e3a8a;color:#fff;font-weight:700;padding:9px 12px;text-align:left;font-size:.76rem;text-transform:uppercase;letter-spacing:.04em}
.dsc-rel-rangos-table td{padding:9px 12px;border-top:1px solid #e2e8f0;color:#0f172a;vertical-align:top}
.dsc-rel-rangos-table tbody tr:nth-child(odd){background:#fafbfd}
.dsc-rel-tag{display:inline-block;padding:3px 10px;border-radius:999px;font-size:.74rem;font-weight:700;letter-spacing:.04em}
.dsc-rel-tag--ok{background:#dcfce7;color:#15803d}
.dsc-rel-tag--warn{background:#fef3c7;color:#a16207}
.dsc-rel-tag--bad{background:#fee2e2;color:#b91c1c}

.dsc-forma-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;align-items:start}
@media(max-width:900px){.dsc-forma-grid{grid-template-columns:1fr}}
.dsc-forma-text{display:flex;flex-direction:column;gap:8px}
.dsc-forma-foto{display:flex;flex-direction:column;gap:6px;padding:12px;background:#f8fbff;border:1px solid #dbe4f0;border-radius:10px}
.dsc-forma-preview{width:100%;min-height:140px;max-height:220px;background:#fff;border:1px dashed #cbd5e1;border-radius:8px;display:flex;align-items:center;justify-content:center;overflow:hidden;position:relative}
.dsc-forma-preview img{width:100%;height:100%;object-fit:contain}
.dsc-forma-placeholder{color:#94a3b8;font-style:italic;font-size:.86rem}
.dsc-photo-url{width:100%;padding:6px 10px;border:1px solid #cbd5e1;border-radius:6px;font-size:.82rem}
.dsc-btn-outline{padding:6px 12px;background:#fff;border:1px solid #1e3a8a;color:#1e3a8a;border-radius:6px;font-size:.78rem;font-weight:600;cursor:pointer;transition:all .15s ease}
.dsc-btn-outline:hover{background:#eff6ff}

.dsc-scale-detail{margin-top:6px;padding:8px 12px;background:#f0f9ff;border:1px solid #bae6fd;border-radius:8px;font-size:.82rem}
.dsc-scale-detail>summary{cursor:pointer;font-weight:600;color:#0369a1;user-select:none;padding:4px 0}
.dsc-scale-detail>summary:hover{color:#0c4a6e}
.dsc-criteria-table{width:100%;border-collapse:collapse;font-size:.8rem;background:#fff;border-radius:6px;overflow:hidden;border:1px solid #e0f2fe}
.dsc-criteria-table thead th{background:#0c4a6e;color:#fff;font-weight:700;padding:7px 10px;text-align:left;font-size:.74rem}
.dsc-criteria-table td{padding:7px 10px;border-top:1px solid #e0f2fe;color:#0f172a;vertical-align:top}
.dsc-criteria-table tbody tr:nth-child(odd){background:#f8fafc}

.dsc-fuente-input{width:100%;padding:8px 10px;border:2px solid #cbd5e1;border-radius:8px;font-size:1rem;font-weight:600;color:#1e3a8a;background:#fff;transition:all .15s ease}
.dsc-fuente-input:hover{border-color:#94a3b8;background:#fafbfd}
.dsc-fuente-input:focus{outline:none;border-color:#1e3a8a;background:#fff;box-shadow:0 0 0 3px rgba(30,58,138,.15)}
.dsc-fuente-input::placeholder{color:#94a3b8;font-weight:500;font-style:italic}
.dsc-superficie-table tbody tr{cursor:default}
.dsc-superficie-table tbody tr:hover{background:#f8fbff}
.dsc-superficie-table tbody td{padding:6px 8px}

.dsc-btn-danger{padding:8px 12px;background:#dc2626;color:#fff;border:none;border-radius:6px;font-size:.78rem;font-weight:700;cursor:pointer;transition:all .15s ease}
.dsc-btn-danger:hover{background:#b91c1c}
.dsc-photo-guardada{display:inline-block;margin-top:6px;padding:3px 9px;background:#dcfce7;color:#15803d;font-size:.72rem;font-weight:700;border-radius:999px;letter-spacing:.04em}
.dsc-photo-guardada::before{content:"✓ ";font-weight:800}
.dsc-photo-slot header{display:flex;flex-direction:column;gap:2px}
.dsc-photo-slot-count{display:inline-block;margin-top:4px;padding:3px 10px;background:#e0e7ff;color:#1e3a8a;font-size:.72rem;font-weight:800;border-radius:999px;width:max-content;letter-spacing:.02em}
.dsc-photo-items{display:flex;flex-direction:column;gap:10px}
.dsc-photo-slot-empty{padding:18px 12px;text-align:center;color:#64748b;font-size:.82rem;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:12px}
.dsc-photo-slot-empty strong{color:#1e293b}
.dsc-photo-item{display:flex;gap:12px;padding:10px;border:1px solid #e2e8f0;border-radius:12px;background:#fbfdff;align-items:stretch}
.dsc-photo-item-preview{width:120px;min-width:120px;height:120px;border-radius:10px;border:1px solid #dbe4f0;background:#f1f5f9;display:flex;align-items:center;justify-content:center;overflow:hidden;color:#64748b;font-size:.78rem;font-weight:700;text-align:center;padding:6px}
.dsc-photo-item-preview img{width:100%;height:100%;object-fit:cover;display:block}
.dsc-photo-item-preview.is-empty{padding:10px}
.dsc-photo-item-body{flex:1;display:flex;flex-direction:column;gap:8px;min-width:0}
.dsc-photo-item-label{display:flex;flex-direction:column;gap:4px;font-size:.78rem;color:#1e293b;font-weight:700}
.dsc-photo-item-label input[type=text]{width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:10px;background:#fff;font-size:.85rem;font-weight:500;color:#0f172a}
.dsc-photo-item-label input[type=text]:focus{outline:none;border-color:#1d4ed8;box-shadow:0 0 0 3px rgba(29,78,216,.15)}
.dsc-photo-item-meta{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
.dsc-photo-item-file{color:#475569;font-size:.74rem;font-weight:600;word-break:break-all;max-width:60%}
.dsc-photo-item-remove{display:inline-flex;align-items:center;gap:6px}
.dsc-photo-add{display:flex;flex-direction:column;gap:8px;padding:10px;border:1px dashed #94a3b8;border-radius:12px;background:#f8fafc}
.dsc-photo-add-source{display:flex;gap:8px;flex-wrap:wrap}
.dsc-photo-add-url{flex:1;min-width:180px;padding:8px 10px;border:1px solid #cbd5e1;border-radius:10px;background:#fff;font-size:.82rem}
.dsc-photo-add-upload{display:flex;gap:8px;flex-wrap:wrap;align-items:center;justify-content:space-between}
.dsc-photo-add-upload .dsc-photo-upload{flex:0 1 auto;background:#1d4ed8;color:#fff;border:1px solid #1d4ed8;justify-content:center}
.dsc-photo-add-upload .dsc-photo-upload:hover{filter:brightness(1.08)}
.dsc-photo-add-clear{padding:8px 12px;font-size:.78rem}
.dsc-photo-add-hint{display:flex;align-items:center;gap:6px;color:#475569;font-size:.74rem;font-weight:600;padding-top:4px}
.dsc-photo-add-hint i{color:#7c3aed}
.dsc-photo-add.is-paste-ready{outline:2px dashed #7c3aed;outline-offset:-6px;background:#f5f3ff;border-color:#7c3aed}
@media (max-width: 640px){
  .dsc-photo-item{flex-direction:column}
  .dsc-photo-item-preview{width:100%;min-width:0;height:180px}
}

.dsc-superficie-preview{margin-top:12px;padding:12px 14px;background:#f0f9ff;border:1px dashed #7dd3fc;border-radius:10px}
.dsc-superficie-preview h4{margin:0 0 4px;font-size:.86rem;color:#0c4a6e}
.dsc-superficie-preview p{margin:0 0 8px;font-size:.78rem;color:#0369a1}

.dsc-informe-toolbar{display:flex;align-items:center;gap:12px;flex-wrap:wrap;padding:10px 12px;background:#0f172a;color:#fff;border-radius:8px;margin-bottom:14px}
.dsc-informe-toolbar .dsc-btn-primary{background:#fbbf24;color:#0f172a}
.dsc-informe-toolbar .dsc-btn-primary:hover{background:#f59e0b}
.dsc-informe-toolbar .dsc-help-inline{color:#cbd5e1}
.dsc-informe-h4{margin:18px 0 6px;padding:6px 12px;background:#1e3a8a;color:#fff;border-radius:6px;font-size:.92rem;letter-spacing:.04em;text-transform:uppercase;font-weight:700}
.dsc-informe-table{width:100%;border-collapse:collapse;background:#fff;border-radius:8px;overflow:hidden;font-size:.84rem;border:1px solid #cbd5e1;margin-bottom:8px}
.dsc-informe-table thead th{background:#0f172a;color:#fff;font-weight:700;padding:9px 12px;text-align:left;font-size:.78rem}
.dsc-informe-table tbody th{background:#f1f5f9;color:#1e3a8a;text-align:left;padding:7px 12px;width:38%;font-weight:600;border-top:1px solid #e2e8f0;vertical-align:top}
.dsc-informe-table tbody td{padding:7px 12px;border-top:1px solid #e2e8f0;color:#0f172a;vertical-align:top}
.dsc-informe-table tr.even th,.dsc-informe-table tr.even td{background:#fafbfd}
.dsc-informe-section{background:#1e3a8a !important;color:#fff !important;text-align:center !important;font-weight:700 !important;letter-spacing:.04em;text-transform:uppercase;font-size:.8rem;padding:8px 12px !important}
.dsc-informe-foto{width:100%;min-height:200px;max-height:340px;background:#fff;border:1px dashed #cbd5e1;border-radius:8px;display:flex;align-items:center;justify-content:center;overflow:hidden;padding:6px}
.dsc-informe-foto img{width:100%;height:100%;object-fit:contain}
.dsc-informe-foto.is-empty{background:#f8fafc;border-style:solid}

.dsc-na-badge{display:inline-block;padding:1px 6px;background:#e2e8f0;color:#64748b;font-size:.66rem;font-weight:700;border-radius:4px;letter-spacing:.04em;margin-left:6px;vertical-align:middle}
.dsc-row-action{appearance:none;background:transparent;border:1px solid #cbd5e1;color:#64748b;width:24px;height:24px;border-radius:4px;cursor:pointer;font-weight:700;font-size:.78rem;line-height:1;padding:0;transition:all .12s ease}
.dsc-row-action:hover{background:#fee2e2;border-color:#fca5a5;color:#b91c1c}
.dsc-row-remove:hover{background:#fee2e2 !important;border-color:#fca5a5 !important;color:#b91c1c !important}
.dsc-conservacion-table input[type="radio"],.dsc-aspectos-table input[type="radio"]{width:16px;height:16px;cursor:pointer}
.dsc-conservacion-table input[type="radio"]:disabled,.dsc-aspectos-table input[type="radio"]:disabled{opacity:.4;cursor:not-allowed}
.dsc-conservacion-table input[type="text"],.dsc-aspectos-table input[type="text"]{width:100%;padding:4px 6px;border:1px solid #e2e8f0;border-radius:4px;font-size:.78rem;background:#fff}
.dsc-conservacion-table input[type="text"]:focus,.dsc-aspectos-table input[type="text"]:focus{outline:none;border-color:#1e3a8a;box-shadow:0 0 0 2px rgba(30,58,138,.15)}
.dsc2b-section>summary:focus-visible{outline:2px solid #3b82f6;outline-offset:2px}
.info-circle{cursor:help;color:#64748b;font-size:.92rem;margin-left:4px;vertical-align:middle}
@media(max-width:768px){.dsc-comp-table th{width:40%}}
.dsc-conservacion-table{width:100%;border-collapse:collapse;font-size:.78rem;background:#fff;border-radius:8px;overflow:hidden;border:1px solid #cbd5e1}
.dsc-conservacion-table thead th{background:#1e3a8a;color:#fff;font-weight:800;padding:9px 10px;text-align:left;font-size:.76rem;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid #1e40af}
.dsc-conservacion-table tbody td{padding:8px 10px;border-bottom:1px solid #e2e8f0;vertical-align:middle}
.dsc-conservacion-table tbody tr:nth-child(even){background:#f8fbff}
.dsc-conservacion-table tbody tr.is-b td:nth-child(5){background:#dcfce7;color:#166534}
.dsc-conservacion-table tbody tr.is-r td:nth-child(6){background:#fef3c7;color:#92400e}
.dsc-conservacion-table tbody tr.is-m td:nth-child(7){background:#fee2e2;color:#991b1b}
.dsc-conservacion-table .dsc-calif-btn{display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:50%;border:1px solid #cbd5e1;background:#fff;font-weight:800;font-size:.78rem;cursor:pointer;transition:all .15s ease}
.dsc-conservacion-table .dsc-calif-btn.is-active{box-shadow:0 0 0 2px rgba(29,78,216,.35);transform:scale(1.06)}
.dsc-conservacion-table .dsc-calif-btn[data-calif="B"].is-active{background:#16a34a;color:#fff;border-color:#16a34a}
.dsc-conservacion-table .dsc-calif-btn[data-calif="R"].is-active{background:#f59e0b;color:#fff;border-color:#f59e0b}
.dsc-conservacion-table .dsc-calif-btn[data-calif="M"].is-active{background:#dc2626;color:#fff;border-color:#dc2626}
.dsc-conservacion-table input[type=text]{width:100%;border:1px solid #cbd5e1;border-radius:6px;padding:6px 8px;font-size:.78rem;background:#fff}
.dsc-conservacion-table td.is-num{text-align:center;width:42px;padding:4px}
.dsc-conservacion-table td.is-elem{font-weight:700;color:#0f172a;min-width:130px}
.dsc-conservacion-table td.is-defin{color:#475569;font-size:.76rem}
.dsc-aspectos-table{width:100%;border-collapse:collapse;font-size:.85rem;background:#fff;border-radius:8px;overflow:hidden;border:1px solid #cbd5e1}
.dsc-aspectos-table thead th{background:#1e3a8a;color:#fff;font-weight:800;padding:10px 12px;text-align:left;font-size:.78rem;text-transform:uppercase;letter-spacing:.04em}
.dsc-aspectos-table tbody td{padding:10px 12px;border-bottom:1px solid #e2e8f0;vertical-align:middle}
.dsc-aspectos-table tbody tr:nth-child(even){background:#f8fbff}
.dsc-aspectos-table tbody tr:last-child td{border-bottom:none}
.dsc-aspectos-table input[type=text]{width:100%;border:1px solid #cbd5e1;border-radius:6px;padding:6px 10px;font-size:.85rem;background:#fff}
.dsc-aspectos-table td.is-num{text-align:center;width:48px;font-weight:800;color:#1e3a8a}
.dsc-aspectos-table td.is-desc{font-weight:700;color:#0f172a;min-width:240px}
.dsc-actions{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-top:14px;padding-top:14px;border-top:1px solid #dbe4f0}
.dsc-actions small{color:#64748b}
.dsc-actions-group{display:flex;gap:10px;flex-wrap:wrap}
.dsc-btn-secondary,.dsc-btn-primary{appearance:none;border-radius:12px;padding:10px 14px;font-weight:800;cursor:pointer;text-decoration:none}
.dsc-btn-secondary{border:1px solid #bfd2f2;background:#f8fbff;color:#1e3a8a}
.dsc-btn-primary{border:1px solid #1d4ed8;background:#1d4ed8;color:#fff}
.dsc-btn-danger{appearance:none;border-radius:12px;padding:8px 12px;font-weight:800;cursor:pointer;border:1px solid #fca5a5;background:#fff;color:#b91c1c;font-size:.85rem}
.dsc-btn-danger:hover{background:#fee2e2}
.dsc-autosave-bar{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin:6px 0 12px;padding:10px 12px;border:1px solid #dbe4f0;border-radius:12px;background:#fff}
.dsc-autosave-bar__actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.dsc-save-status{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;font-size:.78rem;font-weight:700;cursor:default;border:1px solid transparent;transition:background .15s ease,color .15s ease,border-color .15s ease}
.dsc-save-status__dot{width:8px;height:8px;border-radius:50%;background:#94a3b8;display:inline-block;transition:background .15s ease,box-shadow .15s ease}
.dsc-save-status--idle{background:#f1f5f9;color:#475569;border-color:#e2e8f0}
.dsc-save-status--idle .dsc-save-status__dot{background:#94a3b8}
.dsc-save-status--pending{background:#fff7e6;color:#92400e;border-color:#f0a000;cursor:pointer}
.dsc-save-status--pending .dsc-save-status__dot{background:#f59e0b;box-shadow:0 0 0 3px rgba(245,158,11,.25);animation:dscPulse 1.2s ease-in-out infinite}
.dsc-save-status--saving{background:#eff6ff;color:#1e40af;border-color:#93c5fd;cursor:default}
.dsc-save-status--saving .dsc-save-status__dot{background:#3b82f6;box-shadow:0 0 0 3px rgba(59,130,246,.25);animation:dscPulse 1.2s ease-in-out infinite}
.dsc-save-status--saved{background:#ecfdf5;color:#047857;border-color:#6ee7b7}
.dsc-save-status--saved .dsc-save-status__dot{background:#10b981}
.dsc-save-status--error{background:#fef2f2;color:#b91c1c;border-color:#fca5a5;cursor:pointer}
.dsc-save-status--error .dsc-save-status__dot{background:#ef4444;box-shadow:0 0 0 3px rgba(239,68,68,.25)}
@keyframes dscPulse{0%,100%{opacity:1}50%{opacity:.4}}
.dsc-field-suggest{position:relative}
.dsc-suggest-list{position:absolute;left:0;right:0;top:100%;margin-top:4px;z-index:30;background:#fff;border:1px solid #bfd2f2;border-radius:14px;box-shadow:0 18px 35px rgba(15,23,42,.12);max-height:240px;overflow:auto;padding:6px}
.dsc-suggest-item{display:block;width:100%;text-align:left;border:none;background:#fff;border-radius:10px;padding:9px 10px;color:#0f172a;font-weight:700;cursor:pointer}
.dsc-suggest-item:hover,.dsc-suggest-item.is-active{background:#eff6ff;color:#1d4ed8}
.dsc-compare-panel{display:none}
.dsc-compare-panel.active{display:block}
body .dsc-save-toast{position:fixed;right:18px;bottom:18px;background:#0f172a;color:#fff;padding:10px 14px;border-radius:12px;font-weight:800;z-index:9999;box-shadow:0 10px 24px rgba(15,23,42,.18);opacity:0;transform:translateY(10px);pointer-events:none;transition:all .18s ease;max-width:60vw;max-height:70vh;overflow:auto;white-space:pre-wrap;line-height:1.35}
body .dsc-save-toast.is-visible{opacity:1;transform:translateY(0)}
body .dsc-save-toast.is-error{background:#7f1d1d}
body .dsc-save-toast.is-warning{background:#92400e}
.dsc-attr-missing{outline:3px solid #ef4444 !important;outline-offset:2px !important;animation:dscAttrPulse 1.2s ease-in-out 0s 3}
@keyframes dscAttrPulse{0%,100%{box-shadow:none}50%{box-shadow:0 0 0 6px rgba(239,68,68,.25)}}
.is-invalid{border-color:#dc2626 !important;box-shadow:0 0 0 .15rem rgba(220,38,38,.18) !important}
@media (max-width:1400px){.dsc-final-grid,.dsc-final-sim-grid{grid-template-columns:1fr}}
@media (max-width:1200px){.dsc-analysis-top,.dsc-analysis-tools,.dsc-factor-picker,.dsc-analysis-stats,.dsc-analysis-academic,.dsc-analysis-interpretation,.dsc-final-grid,.dsc-final-source-grid,.dsc-final-kpi-grid,.dsc-final-inputs,.dsc-final-sim-grid,.dsc-final-sim-kpis,.dsc-final-legend,.dsc-final-calc,.dsc-final-calc-steps{grid-template-columns:1fr 1fr}}
@media (max-width:980px){.dsc-attr-picker-grid{grid-template-columns:1fr}.dsc-catalog-item{grid-template-columns:1fr}}
@media (max-width:900px){.dsc-context-grid{grid-template-columns:1fr}}
@media (max-width:768px){.dsc-analysis-top,.dsc-analysis-tools,.dsc-factor-picker,.dsc-analysis-stats,.dsc-analysis-academic,.dsc-analysis-interpretation,.dsc-final-grid,.dsc-final-source-grid,.dsc-final-kpi-grid,.dsc-final-inputs,.dsc-final-sim-grid,.dsc-final-sim-kpis,.dsc-final-legend,.dsc-final-consolidation,.dsc-final-calc,.dsc-final-calc-steps{grid-template-columns:1fr}}
@media (max-width:1100px){.dsc-grid,.dsc-grid-2,.dsc-formula-layout,.dsc-formula-trace-toolbar,.dsc-formula-trace-kpis,.dsc-formula-trace-actions{grid-template-columns:1fr}.dsc-title{font-size:1.8rem}.dsc-formula-side{position:static}}

.dsc-build-tabs{display:flex;flex-direction:column;gap:0;margin-top:14px}
.dsc-build-tabs-nav{display:flex;flex-wrap:wrap;gap:6px;border-bottom:2px solid #dbe4f0;padding-bottom:0;align-items:flex-end}
.dsc-build-tab{display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border:1px solid #dbe4f0;border-bottom:none;border-radius:10px 10px 0 0;background:#f8fbff;color:#475569;font-weight:600;font-size:.84rem;cursor:pointer;position:relative;bottom:-2px;transition:all .15s ease;max-width:280px}
.dsc-build-tab:hover{background:#eff6ff;color:#1e3a8a}
.dsc-build-tab.active{background:#1e3a8a;color:#fff;border-color:#1e3a8a}
.dsc-build-tab .dsc-build-tab-name{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:170px}
.dsc-build-tab .dsc-build-tab-num{display:inline-flex;align-items:center;justify-content:center;min-width:22px;height:22px;border-radius:50%;background:rgba(255,255,255,.25);font-size:.72rem;font-weight:800;flex-shrink:0}
.dsc-build-tab:not(.active) .dsc-build-tab-num{background:#cbd5e1;color:#475569}
.dsc-build-tab-add{appearance:none;border:1px dashed #1e3a8a;background:#fff;color:#1e3a8a;padding:10px 16px;border-radius:10px 10px 0 0;font-weight:700;font-size:.84rem;cursor:pointer;transition:all .15s ease}
.dsc-build-tab-add:hover{background:#eff6ff}
.dsc-build-tab-pane{display:none;background:#fff;border:1px solid #dbe4f0;border-radius:0 12px 12px 12px;padding:18px 22px 22px}
.dsc-build-tab-pane.active{display:block}
.dsc-build-pane-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:14px;flex-wrap:wrap}
.dsc-build-pane-title{margin:0;font-size:1.05rem;color:#0f172a;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.dsc-build-pane-meta{font-size:.78rem;color:#64748b;display:flex;gap:10px;margin-top:4px;flex-wrap:wrap}
.dsc-build-pane-actions{display:flex;gap:6px;flex-wrap:wrap}
.dsc-build-nts{display:flex;flex-direction:column;gap:8px}
.dsc-build-nts details{background:#fff;border:1px solid #dbe4f0;border-radius:10px;overflow:hidden;transition:box-shadow .2s ease}
.dsc-build-nts details[open]{box-shadow:0 4px 14px rgba(30,58,138,.08);border-color:#bfdbfe}
.dsc-build-nts details>summary{list-style:none;cursor:pointer;padding:12px 16px;display:flex;align-items:center;gap:12px;user-select:none;background:linear-gradient(90deg,#f8fbff 0%,#ffffff 100%);transition:background .15s ease;font-weight:600;color:#0f172a;font-size:.9rem}
.dsc-build-nts details>summary:hover{background:linear-gradient(90deg,#eff6ff 0%,#f8fbff 100%)}
.dsc-build-nts details>summary::-webkit-details-marker{display:none}
.dsc-build-nts details>summary::before{content:"\25B6";color:#64748b;font-size:.78rem;transition:transform .2s ease;flex-shrink:0}
.dsc-build-nts details[open]>summary::before{transform:rotate(90deg);color:#1e3a8a}
.dsc-build-nts .dsc-build-step{display:inline-flex;align-items:center;justify-content:center;min-width:30px;height:30px;border-radius:50%;background:#1e3a8a;color:#fff;font-weight:800;font-size:.82rem;flex-shrink:0}
.dsc-build-nts .dsc-build-section-body{padding:14px 18px 18px;border-top:1px solid #e2e8f0;background:#fcfdfe}
@media (max-width:768px){.dsc-build-tab{max-width:180px}.dsc-build-tab .dsc-build-tab-name{max-width:120px}}
</style>

<div class="dsc-card">
    <h1 class="dsc-title"><?= e($tituloVista) ?></h1>
    <p class="dsc-sub">Modulo madre transversal para capturar una sola vez el expediente, el bien sujeto y los comparables con sus variables y atributos. Aqui no se calculan valores: aqui solo se deja bien definida cada muestra para que luego cualquier metodo valuatorio la llame por codigo y use las variables que necesite.</p>
    <h2 class="dsc-module-title" id="dsc_module_title">1- Base documental del expediente valuatorio</h2>
</div>

<div class="dsc-card">
    <div class="dsc-tabs">
        <button type="button" class="dsc-tab active" data-sheet="dsc1">1- Expediente valuatorio</button>
        <button type="button" class="dsc-tab" data-sheet="dsc2">2- Bien sujeto</button>
        <button type="button" class="dsc-tab" data-sheet="dsc3">3- Comparables</button>
        <button type="button" class="dsc-tab" data-sheet="dsc4">4- Analisis de las muestras</button>
        <button type="button" class="dsc-tab" data-sheet="dsc5">5- Resumen de las Muestras</button>
        <button type="button" class="dsc-tab" data-sheet="dsc6">6- Valores Finales</button>
    </div>

    <section id="dsc1" class="dsc-sheet active">
        <?php $renderDscAutosaveBar('dsc1'); ?>
        <div class="dsc-note"><strong>Tabla madre:</strong> <code>avaluo_expediente</code>. Aqui nace el <strong>consecutivo unico del avaluo</strong> y el contexto general del caso. Ese consecutivo sera la llave para llamar el sujeto y los comparables desde cualquier metodo valuatorio. Este bloque no calcula nada; solo identifica y contextualiza el proceso.</div>
        <div id="dsc_expediente_validation" style="margin-bottom:12px;padding:10px 12px;border-radius:8px;background:#fef2f2;border:1px solid #fca5a5;font-size:.88rem"><strong style="color:#b91c1c">Cargando validacion...</strong> <small style="color:#7f1d1d">(si esto no se actualiza en 3 segundos, abre la consola F12 y reporta que el JS fallo al cargar)</small></div>
        <div class="dsc-grid">
            <div class="dsc-field" style="grid-column:1 / -1">
                <label>Buscar inmueble por consecutivo</label>
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <input type="text" id="dsc_lookup_consecutivo" list="dsc_lookup_consecutivo_list" placeholder="Ej: Aval_Comercial_TorreAtlantico_venta_202606001" style="flex:1 1 320px">
                    <button type="button" class="dsc-btn-secondary" id="dsc_lookup_cargar">Cargar inmueble</button>
                    <button type="button" class="dsc-btn-outline" id="dsc_lookup_refrescar" title="Consultar de nuevo el servidor para listar avaluos guardados">Refrescar lista</button>
                </div>
                <datalist id="dsc_lookup_consecutivo_list"></datalist>
                <div id="dsc_lookup_server_list" style="margin-top:8px"></div>
                <span class="dsc-help">Lista de consecutivos guardados en este navegador y en el servidor. Selecciona uno y pulsa <strong>Cargar inmueble</strong>.</span>
            </div>
            <div class="dsc-field" style="grid-column:1 / -1">
                <label class="dsc-label-inline">Nombre del inmueble <span class="dsc-tip-trigger" title="Nombre corto y descriptivo del bien a valorar. Se incluye en el consecutivo.">?</span></label>
                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                    <input type="text" id="dsc_nombre_inmueble" maxlength="60" placeholder="Ej: Torre Atlantico, Lote Manga, Edificio Bolivar" style="text-transform:uppercase;flex:1 1 320px">
                    <button type="button" class="dsc-btn-primary" id="dsc_lookup_nuevo" title="Empezar un avalúo desde cero. Limpia el formulario y genera un nuevo consecutivo.">+ Nuevo inmueble</button>
                    <span id="dsc_save_status" class="dsc-save-status dsc-save-status--idle" title="Indicador del estado del autoguardado. No es un boton: refleja si los cambios estan pendientes, guardandose o ya sincronizados con el servidor. Si esta en rojo, hay un error de red o servidor; haz clic para reintentar.">
                        <span class="dsc-save-status__dot"></span>
                        <span class="dsc-save-status__label">Sin cambios</span>
                    </span>
                </div>
                <span class="dsc-help" id="dsc_server_diagnostic">Servidor: sin diagnostico aun.</span>
                <span class="dsc-help">Nombre corto del bien. Se sanitiza (sin acentos, sin caracteres especiales) y se anexa al consecutivo: <code>Aval_Comercial_<strong>NombreInmueble</strong>_venta_202606001</code>. Si lo dejas vacio, el consecutivo se genera sin el segmento del nombre.</span>
            </div>
            <div class="dsc-field" style="grid-column:1 / -1">
                <div id="dsc_expediente_validation_legacy" style="display:none"></div>
            </div>
            <div class="dsc-field"><label>Consecutivo del avaluo</label><input type="text" id="dsc_consecutivo" readonly placeholder="Se genera al elegir Tipo de avaluo"><span class="dsc-help">Identificador unico del expediente (llave madre). Se genera automaticamente al elegir el <strong>Tipo de avaluo</strong> y se actualiza en tiempo real si cambias el nombre del inmueble, el tipo de negocio o el mismo tipo de avaluo. Formato: Tipo de avaluo + nombre del inmueble (si existe) + tipo de negocio + anio/mes + consecutivo mensual de 3 digitos. Ejemplo: <code>Aval_Comercial_TorreAtlantico_venta_202606001</code> (con nombre) o <code>Aval_Comercial_venta_202605001</code> (sin nombre).</span></div>
            <div class="dsc-field"><label class="dsc-label-inline">Tipo de avaluo <span class="dsc-tip-trigger" title="Al cambiar la opcion, abajo aparece su definicion, alcance y criterio de uso.">?</span></label><select id="dsc_tipo_avaluo" required><option value="" disabled selected hidden>-- Selecciona tipo de avaluo --</option><?php foreach($tiposAvaluo as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select><span class="dsc-help">Define que se esta valorando metodologicamente: comercial, posesion, mejoras, negociacion, conciliacion o remate.</span></div>
            <div class="dsc-field"><label class="dsc-label-inline">Tipo de derecho <span class="dsc-tip-trigger" title="Al cambiar la opcion, abajo aparece su definicion, alcance y criterio de uso.">?</span></label><select id="dsc_tipo_derecho" required><option value="" disabled selected hidden>-- Selecciona tipo de derecho --</option><?php foreach($tiposDerecho as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select><span class="dsc-help">Precisa que derecho juridico se valora. Evita confundir valor del inmueble con valor del derecho.</span></div>
            <div class="dsc-field"><label>Tipo de negocio</label><select id="dsc_tipo_negocio" required><option value="" disabled selected hidden>-- Selecciona tipo de negocio --</option><?php foreach($tiposNegocio as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select><span class="dsc-help">Determina si la referencia economica se construira para venta o arriendo. No se deben mezclar ambos mercados.</span></div>
            <div class="dsc-field"><label>Destinacion</label><select id="dsc_destinacion" required><option value="" disabled selected hidden>-- Selecciona destinacion --</option><?php foreach($destinaciones as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select><span class="dsc-help">Fija el uso economico principal del bien dentro del mercado: residencial, comercial, institucional, industrial, lote o mixto.</span></div>
            <div class="dsc-field"><label>Tipo de inmueble</label><select id="dsc_tipologia" required><option value="" disabled selected hidden>-- Selecciona tipo de inmueble --</option><?php foreach($tipologias as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select><span class="dsc-help">Activa la ficha tecnica de variables y atributos aplicables a esa tipologia. Es el filtro madre de la captura.</span></div>
            <div class="dsc-field"><label>Subtipo funcional</label><select id="dsc_subtipo" required><option value="" disabled selected hidden>-- Selecciona primero el tipo de inmueble --</option></select><span class="dsc-help">Afina la clasificacion interna del activo dentro de su tipologia, por ejemplo casa unifamiliar, local en centro comercial u oficina corporativa.</span></div>
            <div class="dsc-field"><label class="dsc-label-inline">Finalidad <span class="dsc-tip-trigger" title="Al cambiar la opcion, abajo aparece su definicion, alcance y criterio de uso.">?</span></label><select id="dsc_finalidad" required><option value="" disabled selected hidden>-- Selecciona finalidad --</option><?php foreach($finalidadesExpediente as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select><span class="dsc-help">Establece para que se usara el informe: judicial, garantia, negociacion, conciliacion, analisis interno o patrimonial.</span></div>
            <div class="dsc-field"><label class="dsc-label-inline">Base/tipo de valor <span class="dsc-tip-trigger" title="Al cambiar la opcion, abajo aparece su definicion, alcance y criterio de uso.">?</span></label><select id="dsc_base_valor" required><option value="" disabled selected hidden>-- Selecciona base de valor --</option><?php foreach($basesTipoValor as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select><span class="dsc-help">Fija el criterio de medicion: valor de mercado, razonable, depreciable, renta, catastral o residual. Debe ser coherente con tipo de avaluo, derecho y finalidad.</span></div>
            <div class="dsc-field"><label>¿Aplica NIIF?</label><select id="dsc_aplica_niif" required><option value="" disabled selected hidden>-- Selecciona aplica NIIF --</option><?php foreach($opcionesNiif as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select><span class="dsc-help">Indica si el encargo se formula bajo medicion contable o bajo enfoque valuatorio no NIIF. Cambia el lenguaje tecnico y la base de valor.</span></div>
            <div class="dsc-field"><label class="dsc-label-inline">Régimen de propiedad horizontal (PH) <span class="dsc-tip-trigger" title="Determina si el inmueble pertenece a un regimen de propiedad horizontal. Esto define la estructura del metodo valuatorio: area privada vs lote+construccion.">?</span></label><select id="dsc_regimen_ph" required><option value="" disabled selected hidden>-- Selecciona regimen PH --</option><?php foreach($regimenesPH as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select><span class="dsc-help">Si el inmueble esta sometido a regimen de propiedad horizontal (Ley 675 de 2001), se valora unicamente el area privada. Si NO esta en PH, se valora por separado lote + construccion (excepto lotes puros, que se valoran solo como terreno).</span></div>
            <div class="dsc-field"><label class="dsc-label-inline">Estructura del metodo <span class="dsc-tip-trigger" title="Se calcula automaticamente a partir del regimen PH y la tipologia del inmueble.">?</span></label><div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><select id="dsc_estructura_metodo" style="flex:1 1 240px"><option value="">Por definir (elige regimen PH y tipologia)</option><?php foreach($estructurasMetodo as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select><span id="dsc_estructura_metodo_alerta" class="dsc-help-inline" style="display:none"></span></div><span class="dsc-help" id="dsc_estructura_metodo_ayuda">Estructura del avaluo derivada del regimen PH y la tipologia. Puedes ajustar manualmente si el caso lo amerita.</span></div>
        </div>
        <div class="dsc-note"><strong>Guia contextual del encargo:</strong> estos cinco campos se leen en conjunto. Cambia cualquiera y abajo veras su definicion operativa y el alcance metodologico para orientar al analista sin salir de la pantalla.</div>
        <div id="dsc_context_grid" class="dsc-context-grid"></div>
    </section>

    <section id="dsc2" class="dsc-sheet">
        <?php $renderDscAutosaveBar('dsc2'); ?>
        <div id="dsc_subject_validation" style="display:none;margin-top:6px;margin-bottom:10px;padding:8px 10px;border-radius:8px;background:#fef2f2;border:1px solid #fca5a5;font-size:.85rem"></div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:6px 0 12px">
            <button type="button" class="dsc-btn-outline" id="dsc_subject_apply_no_aplica" title="Marca todos los campos de texto opcionales como 'No aplica' (no toca los selectores).">Aplicar 'No aplica' a campos opcionales</button>
            <button type="button" class="dsc-btn-outline" id="dsc_subject_clear_optional" title="Limpia todos los campos de texto opcionales para que los diligencies manualmente.">Limpiar opcionales</button>
            <small class="text-secondary">Los selectores con lista desplegable NO se modifican.</small>
        </div>
        <datalist id="dsc_subject_titulo_list"><?php foreach($tiposIdentificacionSujeto as $v): ?><option value="<?= e($v) ?>"></option><?php endforeach; ?></datalist>
        <datalist id="dsc_subject_referencia_list"><?php foreach($puntosReferencia as $v): ?><option value="<?= e($v) ?>"></option><?php endforeach; ?></datalist>
        <datalist id="dsc_subject_localidad_list"><?php foreach($localidadesComunas as $v): ?><option value="<?= e($v) ?>"></option><?php endforeach; ?></datalist>
        <datalist id="dsc_subject_zona_list"><?php foreach($zonasSectores as $v): ?><option value="<?= e($v) ?>"></option><?php endforeach; ?></datalist>
        <datalist id="dsc_subject_barrio_list"><?php foreach($barriosMicrosectores as $v): ?><option value="<?= e($v) ?>"></option><?php endforeach; ?></datalist>
        <datalist id="dsc_subject_conjunto_list"><?php foreach(['Conjunto cerrado', 'Edificio residencial', 'Edificio corporativo', 'Centro comercial', 'Parque industrial', 'Proyecto VIS', 'Proyecto no VIS'] as $v): ?><option value="<?= e($v) ?>"></option><?php endforeach; ?></datalist>
        <datalist id="dsc_subject_uso_potencial_list"><?php foreach($usosGenerales as $v): ?><option value="<?= e($v) ?>"></option><?php endforeach; ?></datalist>
        <datalist id="dsc_subject_actividad_list"><?php foreach($actividadesComplementarias as $v): ?><option value="<?= e($v) ?>"></option><?php endforeach; ?></datalist>
        <div class="dsc-note"><strong>Tabla madre:</strong> <code>avaluo_bien_sujeto</code>. Aqui solo trabajamos el <strong>sujeto</strong> del avaluo. Primero se completa su ficha basica y luego, en pestaÃ±as internas, se diligencian sus <strong>variables fisicas y funcionales</strong> y sus <strong>atributos especiales</strong>.</div>
<div class="dsc-subtabs">
            <button type="button" class="dsc-subtab active" data-parent="dsc2" data-subsheet="dsc2a">2.1 Ficha basica del sujeto</button>
            <button type="button" class="dsc-subtab" data-parent="dsc2" data-subsheet="dsc2b">2.2 Datos de la Superficie</button>
            <button type="button" class="dsc-subtab" data-parent="dsc2" data-subsheet="dsc2d">2.3 Datos de la construccion</button>
            <button type="button" class="dsc-subtab" data-parent="dsc2" data-subsheet="dsc2c">2.4 Tributos especiales del sujeto</button>
            <button type="button" class="dsc-subtab" data-parent="dsc2" data-subsheet="dsc2e">2.5 Registro fotografico del sujeto</button>
            <button type="button" class="dsc-subtab" data-parent="dsc2" data-subsheet="dsc2g">2.7 Composicion por capitulos (SISPAC)</button>
            <button type="button" class="dsc-subtab" data-parent="dsc2" data-subsheet="dsc2h">2.8 Tipologias constructivas (IGAC)</button>
        </div>

        <div id="dsc2a" class="dsc-subsheet active">
            <?php $renderDscAutosaveBar('dsc2a'); ?>
            <div class="dsc-grid">
                <div class="dsc-field"><?= $dscLabel('Codigo interno', 'Llave interna del sujeto. Se genera automaticamente a partir del consecutivo y no debe editarse manualmente.') ?><input type="text" id="dsc_subject_codigo" readonly placeholder="Se genera automatico a partir del consecutivo"><span class="dsc-help">Llave interna del sujeto. Se genera automaticamente y no es editable.</span></div>
                <div class="dsc-field"><?= $dscLabel('Titulo o identificacion', 'Nombre corto con el que el analista reconoce el sujeto: apartamento, local, bodega, lote, casa o identificacion interna util para el expediente.') ?><input type="text" id="dsc_subject_titulo" list="dsc_subject_titulo_list"></div>
                <div class="dsc-field"><?= $dscLabel('Direccion fisica', 'Direccion real del sujeto. Si el predio no tiene nomenclatura formal, describe la ubicacion util para visita, cotejo catastral y comparacion de mercado.') ?><input type="text" id="dsc_subject_direccion"></div>
                <div class="dsc-field" style="grid-column:1 / -1">
                    <div class="dsc-evidence-panel">
                        <h4>Control de ubicacion del inmueble</h4>
                        <p>El sujeto puede tener varias direcciones segun la fuente. Aqui registras cada procedencia y defines la <strong>ubicacion adoptada</strong> que alimenta la ficha del sujeto.</p>
                        <div class="dsc-evidence-grid">
                            <div class="dsc-field"><label>Direccion desde Certificado de Tradicion</label><input type="text" id="dsc_subject_direccion_certificado"></div>
                            <div class="dsc-field"><label>Direccion desde MIDAS</label><input type="text" id="dsc_subject_direccion_midas"></div>
                            <div class="dsc-field"><label>Direccion desde Impuesto predial</label><input type="text" id="dsc_subject_direccion_predial"></div>
                            <div class="dsc-field"><label>Direccion desde Escritura</label><input type="text" id="dsc_subject_direccion_escritura"></div>
                            <div class="dsc-field"><label>Direccion desde Otra fuente</label><input type="text" id="dsc_subject_direccion_otro" placeholder="Portal, visita, certificado adicional, etc."></div>
                            <div class="dsc-field"><label>Fuente de ubicacion adoptada</label><select id="dsc_subject_direccion_adoptada_fuente"><option value="manual">Manual</option><option value="certificado">Certificado de Tradicion</option><option value="midas">MIDAS</option><option value="predial">Impuesto predial</option><option value="escritura">Escritura</option><option value="otro">Otra fuente</option></select></div>
                            <div class="dsc-field"><label>Ubicacion adoptada</label><input type="text" id="dsc_subject_direccion_adoptada" placeholder="Direccion que se adopta tecnicamente"></div>
                        </div>
                    </div>
                </div>
                <div class="dsc-field"><?= $dscLabel('Punto de referencia', 'Ayuda a ubicar el inmueble en campo: esquina, frente a parque, sobre via principal, cerca a equipamientos o hitos urbanos.') ?><input type="text" id="dsc_subject_referencia" list="dsc_subject_referencia_list"></div>
                <div class="dsc-field"><?= $dscLabel('Departamento', 'Entidad territorial donde se ubica el sujeto. Mantener coherencia con municipio, matricula y soporte registral.') ?><select id="dsc_subject_departamento"><?php foreach($departamentos as $v): ?><option<?= $v === 'Bolivar' ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
                <div class="dsc-field"><?= $dscLabel('Municipio / distrito', 'Municipio o distrito del sujeto. En inmuebles urbanos es base para cruces de mercado, catastro, POT y comparables.') ?><select id="dsc_subject_ciudad"><?php foreach($municipiosDistritos as $v): ?><option<?= $v === 'Cartagena' ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
                <div class="dsc-field"><?= $dscLabel('Propiedad horizontal', 'Define si el sujeto pertenece a un regimen PH. Esto condiciona lectura de coeficientes, administracion, unidades, torres y forma de valoracion.') ?><select id="dsc_subject_ph"><option>NO</option><option>SI</option></select></div>
                <div class="dsc-field dsc-ph-only"><?= $dscLabel('Tipo PH', 'Clasifica la naturaleza del regimen PH: residencial, comercial, mixta, industrial, oficinas o conjunto cerrado.') ?><select id="dsc_subject_tipo_ph"><?php foreach($tiposPH as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select></div>
                <div class="dsc-field dsc-ph-only"><?= $dscLabel('Ubicacion de la unidad', 'Precisa la posicion de la unidad dentro del conjunto: frontal, interior, esquinera, exterior o medianera. Incide en funcionalidad y comparacion.') ?><select id="dsc_subject_ubicacion_unidad"><?php foreach($ubicacionesUnidad as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select></div>
                <div class="dsc-field"><?= $dscLabel('Nomenclatura alterna', 'Registra nomenclatura secundaria, antigua o de uso comercial si ayuda a rastrear el inmueble en campo o en soportes documentales.') ?><input type="text" id="dsc_subject_nomenclatura"></div>
                <div class="dsc-field dsc-field-suggest"><?= $dscLabel('Barrio / microsector', 'Unidad territorial inmediata del sujeto. Es clave para leer centralidad, entorno, norma, comparables y percepcion de mercado.') ?><input type="text" id="dsc_subject_barrio" list="dsc_subject_barrio_list" autocomplete="off"><div id="dsc_subject_barrio_suggest" class="dsc-suggest-list" hidden></div></div>
                <div class="dsc-field"><?= $dscLabel('Localidad', 'Se autocompleta desde el barrio cuando aplica. Sirve para estructurar lectura territorial y cruces internos del estudio.') ?><input type="text" id="dsc_subject_localidad" readonly placeholder="Autocompletado por barrio"><span class="dsc-help">Se completa automaticamente al seleccionar barrio (catalogo Cartagena).</span></div>
                <div class="dsc-field"><?= $dscLabel('Comuna / UCG', 'Subdivision administrativa o urbanistica asociada al barrio. Facilita cruces con planeacion, caracterizacion y lectura sectorial.') ?><input type="text" id="dsc_subject_comuna_ucg" readonly placeholder="Autocompletado por barrio"><span class="dsc-help">Se completa automaticamente al seleccionar barrio (catalogo Cartagena).</span></div>
                <div class="dsc-field"><?= $dscLabel('Zona / sector', 'Categoria amplia del emplazamiento: residencial, comercial, mixto, industrial, turistico o periferico. Sirve para leer vocacion y soporte del mercado.') ?><input type="text" id="dsc_subject_zona" list="dsc_subject_zona_list"></div>
                <div class="dsc-field"><?= $dscLabel('Centralidad', 'Mide el nivel de insercion urbana, cercania a equipamientos, servicios y nodos de actividad. Debe responder al comportamiento real del sector.') ?><select id="dsc_subject_centralidad"><option>Muy alta</option><option>Alta</option><option selected>Media</option><option>Baja</option><option>Muy baja</option></select></div>
                <div class="dsc-field"><?= $dscLabel('Entorno inmediato', 'Describe el contexto dominante que rodea el sujeto: residencial, mixto, comercial, institucional, industrial o con deterioro.') ?><select id="dsc_subject_entorno_inmediato"><option>Residencial consolidado</option><option>Mixto favorable</option><option>Comercial</option><option>Institucional</option><option>Industrial</option><option>Rural / suburbano</option><option>Con presiones o deterioro</option></select></div>
                <div class="dsc-field dsc-ph-only"><?= $dscLabel('Conjunto / edificio / proyecto', 'Nombre del conjunto, edificio o proyecto al que pertenece la unidad. Facilita trazabilidad comercial y agrupacion de comparables en PH.') ?><input type="text" id="dsc_subject_conjunto" list="dsc_subject_conjunto_list"></div>
                <div class="dsc-field"><?= $dscLabel('Estrato', 'Dato de contexto urbano-comercial. No reemplaza el analisis de mercado, pero ayuda a segmentar el sujeto y sus comparables.') ?><select id="dsc_subject_estrato"><?php foreach($estratos as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select></div>
                <div class="dsc-field"><?= $dscLabel('Matricula inmobiliaria', 'Identificador registral del sujeto. Debe diligenciarse limpio y util para cotejo con certificado de tradicion y soporte juridico.') ?><input type="text" id="dsc_subject_matricula"></div>
                <div class="dsc-field"><?= $dscLabel('Referencia catastral', 'Identificador catastral del predio o unidad. Sirve para contrastar ubicacion, area y trazabilidad fisica del bien.') ?><input type="text" id="dsc_subject_catastro"></div>
                <div class="dsc-field"><?= $dscLabel('Oficina de registro / circulo registral', 'Oficina competente donde se lleva el folio. Es clave para validar procedencia registral del sujeto.') ?><select id="dsc_subject_registro"><?php foreach($oficinasRegistro as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select></div>
                <div class="dsc-field"><?= $dscLabel('Licencia urbanistica', 'Registrar la licencia o su ausencia segun el soporte disponible. Ayuda a leer legalidad urbanistica y estado de desarrollo del inmueble.') ?><select id="dsc_subject_licencia"><?php foreach($licenciasUrbanisticas as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select></div>
                <div class="dsc-field"><?= $dscLabel('Uso permitido / compatibilidad normativa', 'Lectura sintética de compatibilidad entre el uso observado o potencial del sujeto y la norma urbana aplicable.') ?><select id="dsc_subject_uso_permitido"><option>Altamente compatible</option><option>Compatible</option><option selected>Condicionado</option><option>Restringido</option><option>No compatible</option></select></div>
                <div class="dsc-field"><?= $dscLabel('Tratamiento urbanistico base', 'Tratamiento POT o categoria urbanistica de referencia. Debe ayudar al analista a entender desarrollo, consolidacion, renovacion o conservacion.') ?><select id="dsc_subject_tratamiento_base"><?php foreach($tratamientosUrbanisticosBase as $v): ?><option<?= $v === 'No verificado' ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
                <div class="dsc-field"><?= $dscLabel('Restricciones / limitaciones', 'Anota servidumbres, aislamientos, restricciones de uso, limitaciones fisicas o normativas que afecten valor, uso o comercializacion.') ?><input type="text" id="dsc_subject_restricciones" placeholder="Ej: servidumbre, aislamiento, uso restringido"></div>
                <div class="dsc-field"><?= $dscLabel('Afectaciones juridicas o urbanas', 'Resume afectaciones viales, rondas, zonas de reserva, protecciones u otras cargas externas relevantes para el sujeto.') ?><input type="text" id="dsc_subject_afectaciones" placeholder="Ej: ronda, via proyectada, afectacion vial"></div>
                <div class="dsc-field dsc-ph-only"><?= $dscLabel('Numero de edificios / torres', 'Cantidad de torres o bloques del conjunto cuando el sujeto pertenece a propiedad horizontal. Ayuda a dimensionar la escala del proyecto.') ?><input type="number" step="1" id="dsc_subject_num_torres"></div>
                <div class="dsc-field dsc-ph-only"><?= $dscLabel('Numero de unidades PH', 'Numero total de unidades privadas del conjunto o agrupacion. Es relevante para escala, administracion y lectura del mercado en PH.') ?><input type="number" step="1" id="dsc_subject_num_unidades"></div>
                <div class="dsc-field dsc-ph-only"><?= $dscLabel('Ascensores del conjunto', 'Registrar cantidad o condicion general de ascensores cuando el conjunto los tenga. Influye en funcionalidad y deseabilidad.') ?><input type="text" id="dsc_subject_ascensores"></div>
                <div class="dsc-field dsc-ph-only"><?= $dscLabel('Coeficiente de copropiedad', 'Porcentaje o coeficiente asignado a la unidad dentro del reglamento PH. Impacta administracion, participacion y soporte comun.') ?><input type="text" id="dsc_subject_coef_copropiedad" placeholder="Ej: 18.48%"></div>
                <div class="dsc-field dsc-ph-only"><?= $dscLabel('Administracion mensual', 'Cuota de administracion mensual vigente o mas reciente conocida. Sirve para leer cargas operativas del sujeto en PH.') ?><input type="number" step="0.01" id="dsc_subject_administracion_mensual"></div>
                <div class="dsc-field"><?= $dscLabel('Condicion de la via', 'Clasifica el soporte vial inmediato del inmueble: principal, secundaria, local, peatonal o acceso interno.') ?><select id="dsc_subject_condicion_via"><?php foreach($clasificacionesVia as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select></div>
                <div class="dsc-field"><?= $dscLabel('Facilidad de ingreso', 'Valora facilidad real de acceso al predio o unidad, incluyendo maniobra, visibilidad, seguridad y calidad del ingreso.') ?><select id="dsc_subject_facilidad_ingreso"><option>Excelente</option><option>Buena</option><option selected>Aceptable</option><option>Limitada</option><option>Deficiente</option></select></div>
                <div class="dsc-field"><?= $dscLabel('Transporte / conectividad', 'Mide cobertura de movilidad y conexion del sujeto con corredores viales, transporte publico y nodos de actividad.') ?><select id="dsc_subject_transporte"><option>Muy alta</option><option>Alta</option><option selected>Media</option><option>Baja</option><option>Muy baja</option></select></div>
                <div class="dsc-field"><?= $dscLabel('Cargue / descargue', 'Indica si el sujeto cuenta con condiciones funcionales para cargue y descargue, especialmente en usos comerciales, industriales o logisticos.') ?><select id="dsc_subject_cargue_descargue"><option>No aplica</option><option>Disponible</option><option>Limitado</option><option>No disponible</option></select></div>
                <div class="dsc-field"><?= $dscLabel('Uso actual', 'Uso efectivamente observado al momento del analisis. Debe diferenciarse del uso permitido y del uso potencial.') ?><select id="dsc_subject_uso_actual"><?php foreach($usosGenerales as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select></div>
                <div class="dsc-field"><?= $dscLabel('Uso potencial principal', 'Uso que mejor capitaliza la localizacion, norma y condiciones del sujeto dentro del mercado relevante.') ?><select id="dsc_subject_uso_potencial_principal"><?php foreach($usosGenerales as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select></div>
                <div class="dsc-field"><?= $dscLabel('Usos potenciales complementarios', 'Usos adicionales viables y coherentes con el principal. Se pueden registrar varios separados por coma.') ?><input type="text" id="dsc_subject_uso_potencial_complementario" list="dsc_subject_uso_potencial_list" placeholder="Puede registrar varios, separados por coma"></div>
                <div class="dsc-field"><?= $dscLabel('Actividad complementaria principal observada', 'Actividad secundaria dominante efectivamente observada: administrativa, comercial, servicios, logistica u otra.') ?><select id="dsc_subject_actividad_principal"><?php foreach($actividadesComplementarias as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select></div>
                <div class="dsc-field"><?= $dscLabel('Actividades complementarias secundarias', 'Otras actividades observadas que complementan el uso principal. Registrarlas separadas por coma si aplica.') ?><input type="text" id="dsc_subject_actividad_complementaria" list="dsc_subject_actividad_list" placeholder="Puede registrar varias, separadas por coma"></div>
                <div class="dsc-field"><?= $dscLabel('Ocupacion actual', 'Situacion de uso del sujeto: propio uso, arrendado, desocupado, en adecuacion, en venta o mixta.') ?><select id="dsc_subject_ocupacion"><?php foreach($ocupacionesActuales as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select></div>
                <div class="dsc-field"><?= $dscLabel('Agua', 'Condicion del servicio de agua del sujeto o del proyecto. Registrar percepcion tecnica general, no solo presencia formal.') ?><select id="dsc_subject_servicio_agua"><option>Permanente</option><option>Suficiente</option><option>Parcial</option><option>Deficitaria</option><option>No verificado</option></select></div>
                <div class="dsc-field"><?= $dscLabel('Energia', 'Condicion del servicio electrico del sujeto: continuidad, suficiencia o limitaciones observadas.') ?><select id="dsc_subject_servicio_energia"><option>Continua</option><option>Suficiente</option><option>Parcial</option><option>Deficitaria</option><option>No verificado</option></select></div>
                <div class="dsc-field"><?= $dscLabel('Gas', 'Disponibilidad real del servicio de gas cuando aplique al uso del sujeto. Si no aplica, dejarlo expresamente indicado.') ?><select id="dsc_subject_servicio_gas"><option>Disponible</option><option>Parcial</option><option>No disponible</option><option>No aplica</option><option>No verificado</option></select></div>
                <div class="dsc-field"><?= $dscLabel('Alcantarillado', 'Condicion del servicio de alcantarillado o disposicion sanitaria del sujeto, relevante para funcionalidad y legalidad.') ?><select id="dsc_subject_servicio_alcantarillado"><option>Disponible</option><option>Parcial</option><option>No disponible</option><option>No aplica</option><option>No verificado</option></select></div>
                <div class="dsc-field"><?= $dscLabel('Internet / datos', 'Nivel de disponibilidad de conectividad de datos, relevante para oficinas, comercio, logistica y usos intensivos en informacion.') ?><select id="dsc_subject_servicio_internet"><option>Alta disponibilidad</option><option>Disponible</option><option>Limitado</option><option>No disponible</option><option>No verificado</option></select></div>
                <div class="dsc-field"><?= $dscLabel('Continuidad real de servicios', 'Juicio integrado del analista sobre estabilidad operativa de los servicios del sujeto, mas alla de su mera existencia formal.') ?><select id="dsc_subject_continuidad_servicios"><option>Muy estable</option><option>Estable</option><option selected>Media</option><option>Inestable</option><option>Deficitaria</option></select></div>
                <div class="dsc-field"><?= $dscLabel('Fecha de referencia del sujeto', 'Fecha de la informacion del sujeto usada para la lectura tecnica y de mercado. Debe ser coherente con la vigencia del analisis.') ?><input type="date" id="dsc_subject_fecha"></div>
                <div class="dsc-field"><?= $dscLabel('Latitud', 'Coordenada geografica del sujeto. Facilita georreferenciacion, mapas y trazabilidad espacial del estudio.') ?><input type="text" id="dsc_subject_latitud"></div>
                <div class="dsc-field"><?= $dscLabel('Longitud', 'Coordenada geografica complementaria del sujeto. Debe diligenciarse consistente con la latitud para ubicar el bien en mapa.') ?><input type="text" id="dsc_subject_longitud"></div>
                <div class="dsc-field" style="grid-column:1 / -1"><?= $dscLabel('Observaciones generales', 'Espacio libre para dejar criterio tecnico, precisiones de campo, salvedades del analista o notas utiles para las siguientes pestañas.') ?><textarea id="dsc_subject_obs"></textarea></div>
            </div>
            <div class="dsc-note" id="dsc_subject_hint">La ficha basica del sujeto debe quedar completa antes de pasar a sus variables y atributos. La tipologia activa definira que se mostrara en las siguientes pestaÃ±as internas.</div>
            <div class="dsc-grid-2">
                <div class="dsc-panel">
                    <h4>Checklist de variables del sujeto</h4>
                    <div id="dsc_subject_vars_check"></div>
                </div>
                <div class="dsc-panel">
                    <h4>Checklist de atributos del sujeto</h4>
                    <div id="dsc_subject_attrs_check"></div>
                </div>
            </div>
        </div>

        <div id="dsc2b" class="dsc-subsheet">
            <?php $renderDscAutosaveBar('dsc2b'); ?>
            <div class="dsc-note"><strong>Datos de la Superficie:</strong> aqui se define y caracteriza el terreno del sujeto conforme al marco NTS I 01. La informacion se organiza en 5 acordeones: caracteristicas fisicas del lote, superficie del terreno, calculo del fondo equivalente, calculo de la relacion frente-fondo, y variables dinamicas del terreno.</div>

            <div class="dsc2b-accordion">

                <details class="dsc2b-section" open>
                    <summary><span class="dsc2b-step">1</span><span class="dsc2b-title">Caracteristicas fisicas del lote</span><span class="dsc2b-hint">Linderos, topografia, cerramiento, forma</span></summary>
                    <div class="dsc2b-section-body">
                        <div class="dsc2b-grid">
                            <div class="dsc2b-field dsc-field--full">
                                <label>Linderos <small class="dsc-help-inline">Tabla por orientacion (Frente / Derecha / Izquierda / Fondo / Cenit / Nadir)</small></label>
                                <table class="dsc-linderos-table" id="dsc_subject_linderos_table">
                                    <thead>
                                        <tr>
                                            <th style="width:32px">#</th>
                                            <th>Orientacion</th>
                                            <th>Descripcion / Lindero</th>
                                            <th style="width:140px">Longitud (m)</th>
                                        </tr>
                                    </thead>
                                    <tbody id="dsc_subject_linderos_body"></tbody>
                                </table>
                                <input type="hidden" id="dsc_subject_linderos_items_json" data-nts-table="linderos">
                                <textarea id="dsc_subject_linderos" rows="2" placeholder="Opcional: descripcion libre consolidada del perimetro del lote" style="display:none"></textarea>
                            </div>
                            <div class="dsc2b-field dsc-field--full">
                                <label>Topografia</label>
                                <textarea id="dsc_subject_topografia" rows="3" placeholder="Ej: Plano con pendiente del 3%, por encima del nivel de la calle"></textarea>
                            </div>
                            <div class="dsc2b-field">
                                <label>Cerramiento</label>
                                <input type="text" id="dsc_subject_cerramiento_nts" placeholder="Descripcion del cerramiento perimetral">
                            </div>
<div class="dsc2b-field dsc-field--full">
                                <label>Forma del lote</label>
                                <div class="dsc-forma-grid">
                                    <div class="dsc-forma-text">
                                        <input type="text" id="dsc_subject_forma_nts" placeholder="Ej: Rectangular, irregular, poligonal">
                                        <textarea id="dsc_subject_forma_observaciones" rows="2" placeholder="Observaciones del poligono: angulos, lados irregulares, alineacion con la cuadra, etc."></textarea>
                                    </div>
                                    <div class="dsc-forma-foto">
                                        <div class="dsc-photo-preview dsc-forma-preview" data-photo-preview="forma_lote">
                                            <span class="dsc-forma-placeholder">Sin imagen del lote</span>
                                        </div>
                                        <div class="dsc-photo-source" style="margin-top:8px">
                                            <input type="text" class="dsc-photo-url" data-slot-url="forma_lote" placeholder="Pega aqui la URL del MIDAS o Google Maps">
                                            <button type="button" class="dsc-btn-outline dsc-photo-import" data-slot-import="forma_lote">Importar URL</button>
                                        </div>
                                        <div class="dsc-photo-upload" style="margin-top:6px">
                                            <input type="file" accept="image/*" data-slot-file="forma_lote">
                                            <button type="button" class="dsc-btn-primary dsc-photo-upload-btn" data-slot-upload="forma_lote">Subir foto</button>
                                        </div>
                                        <small class="dsc-help-inline">Tip: en MIDAS abre la vista de mapa y copia la URL del poligono; en Google Maps pulsa Compartir / Copiar vinculo del mapa.</small>
                                    </div>
                                </div>
                            </div>
                            <div class="dsc2b-field dsc-field--full">
                                <label>Terminos y definiciones</label>
                                <textarea id="dsc_subject_terminos_definiciones" rows="2" placeholder="Glosario de terminos relevantes para el lote"></textarea>
                            </div>
                        </div>
                    </div>
                </details>

                <details class="dsc2b-section">
                    <summary><span class="dsc2b-step">2</span><span class="dsc2b-title">Superficie del terreno</span><span class="dsc2b-hint">5 fuentes + fuente adoptada</span></summary>
                    <div class="dsc2b-section-body">
                        <div class="dsc2b-grid">
                            <div class="dsc2b-field">
                                <label>Fuente principal adoptada <small class="dsc-help-inline">Al elegir una fuente se copia automaticamente al area adoptada</small></label>
                                <select id="dsc_subject_superficie_adoptada_fuente">
                                    <option value="manual">Manual</option>
                                    <option value="midas">MIDAS</option>
                                    <option value="predial">Impuesto predial</option>
                                    <option value="escritura">Escritura</option>
                                    <option value="certificado">Certificado de Tradicion</option>
                                    <option value="otro">Otra fuente</option>
                                </select>
                            </div>
                            <div class="dsc2b-field">
                                <label>Superficie adoptada (m2)</label>
                                <input type="number" step="0.01" id="dsc_subject_superficie_adoptada" placeholder="Area adoptada del terreno">
                            </div>
                            <div class="dsc2b-field">
                                <label title="Metros lineales de frente sobre la via publica o acceso principal del lote">Frente principal (m) <i class="bi bi-info-circle info-circle" title="Distancia lineal medida sobre la via publica o acceso principal del lote. Se usa como divisor en el calculo del Fondo Equivalente."></i></label>
                                <input type="number" step="0.01" id="dsc_subject_frente_principal" placeholder="Frente del lote sobre via">
                            </div>
                            <div class="dsc2b-field">
                                <label title="Distancia medida desde el lindero frontal hasta el lindero posterior, siguiendo la mayor dimension del lote">Fondo real (m) <i class="bi bi-info-circle info-circle" title="Distancia medida entre el lindero frontal y el lindero posterior. Se utiliza cuando la forma del lote es regular; para lotes irregulares se calcula el Fondo Equivalente."></i></label>
                                <input type="number" step="0.01" id="dsc_subject_fondo_real" placeholder="Distancia al lindero posterior">
                            </div>
                        </div>
<table class="dsc-superficie-table" style="margin-top:14px">
                            <thead>
                                <tr>
                                    <th style="width:32px">#</th>
                                    <th>Fuente <small style="font-weight:400;opacity:.7">(haga clic en el campo para digitar)</small></th>
                                    <th style="width:200px">Mts2</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td>1</td><td>MIDAS</td><td><input type="number" step="0.01" id="dsc_subject_superficie_midas" placeholder="0.00" class="dsc-fuente-input"></td></tr>
                                <tr><td>2</td><td>Impuesto predial</td><td><input type="number" step="0.01" id="dsc_subject_superficie_predial" placeholder="0.00" class="dsc-fuente-input"></td></tr>
                                <tr><td>3</td><td>Escritura publica</td><td><input type="number" step="0.01" id="dsc_subject_superficie_escritura" placeholder="0.00" class="dsc-fuente-input"></td></tr>
                                <tr><td>4</td><td>Certificado de Tradicion y Libertad</td><td><input type="number" step="0.01" id="dsc_subject_superficie_certificado" placeholder="0.00" class="dsc-fuente-input"></td></tr>
                                <tr><td>5</td><td>Otra fuente</td><td><input type="number" step="0.01" id="dsc_subject_superficie_otro" placeholder="0.00" class="dsc-fuente-input"></td></tr>
                                <tr class="dsc-superficie-adoptada-row"><td colspan="2"><strong>AREA ADOPTADA</strong></td><td><strong id="dsc_superficie_adoptada_display">0.00</strong> m2</td></tr>
                            </tbody>
                        </table>
                        <p class="dsc-help-block">De todas las formas, se recomienda una medicion efectuada por una persona calificada y validar dicha informacion, por lo que esta variable SI INCIDE en el resultado final de avaluo.</p>

                        <div class="dsc-superficie-preview" id="dsc_superficie_preview">
                            <h4 style="margin:14px 0 6px;font-size:.86rem;color:#1e3a8a">Vista previa del entregable (3.4.5 Superficie)</h4>
                            <p style="margin:0 0 6px;font-size:.78rem;color:#64748b">Esta tabla muestra como se imprimira la seccion de superficies en el informe. La fila de la fuente adoptada se resalta en verde y la decision del analista aparece abajo.</p>
                            <table class="dsc-criteria-table" id="dsc_superficie_preview_tabla" style="margin-top:6px">
                                <thead><tr><th style="width:55%">Fuente</th><th style="width:25%;text-align:right">M²</th><th style="width:20%;text-align:center">Consultada</th></tr></thead>
                                <tbody id="dsc_superficie_preview_body"></tbody>
                            </table>
                            <div id="dsc_superficie_preview_decision" style="margin-top:8px"></div>
                        </div>
                    </div>
                </details>

                <details class="dsc2b-section">
                    <summary><span class="dsc2b-step">3</span><span class="dsc2b-title">Fondo Equivalente</span><span class="dsc2b-hint" id="dsc_fondo_eq_hint_short">Area / Frente</span></summary>
                    <div class="dsc2b-section-body">
                        <p class="dsc-formula">Fondo Equivalente = <strong>Area del Predio</strong> &divide; <strong>Frente Principal</strong></p>
                        <table class="dsc-calculo-table">
                            <thead>
                                <tr><th>Variable</th><th>Descripcion</th><th style="width:140px">Valor</th><th style="width:60px">Unidad</th></tr>
                            </thead>
                            <tbody>
                                <tr><td>Variable 1</td><td>Area Adoptada</td><td id="dsc_fondo_eq_var1">0.00</td><td>M2</td></tr>
                                <tr><td>Variable 2</td><td>Frente Principal</td><td id="dsc_fondo_eq_var2">0.00</td><td>ML</td></tr>
                                <tr class="dsc-calculo-resultado"><td colspan="2"><strong>Fondo Equivalente</strong></td><td><strong id="dsc_fondo_eq_resultado">0.00</strong></td><td>ML</td></tr>
                            </tbody>
                        </table>
                        <p class="dsc-help-block">El Fondo Equivalente representa la profundidad promedio del lote cuando se desconocen las dimensiones reales o cuando la forma del terreno es irregular. Su uso aplica especialmente en la valoracion de lotes sin medir, donde se necesita estimar la profundidad a partir del area y el frente.</p>
                    </div>
                </details>

                <details class="dsc2b-section">
                    <summary><span class="dsc2b-step">4</span><span class="dsc2b-title">Relacion Frente-Fondo</span><span class="dsc2b-hint" id="dsc_rel_hint_short">Fondo Eq / Frente</span></summary>
                    <div class="dsc2b-section-body">
                        <p class="dsc-formula">Relacion = <strong>Fondo Equivalente</strong> &divide; <strong>Frente Principal</strong></p>
                        <table class="dsc-calculo-table">
                            <thead>
                                <tr><th>Variable</th><th>Descripcion</th><th style="width:140px">Valor</th><th style="width:60px">Unidad</th></tr>
                            </thead>
                            <tbody>
                                <tr><td>Variable 1</td><td>Fondo (Equivalente)</td><td id="dsc_rel_var1">0.00</td><td>ML</td></tr>
                                <tr><td>Variable 2</td><td>Frente Principal</td><td id="dsc_rel_var2">0.00</td><td>ML</td></tr>
                                <tr class="dsc-calculo-resultado"><td colspan="2"><strong>Relacion Frente-Fondo</strong></td><td id="dsc_rel_resultado">N/A</td><td>1:X</td></tr>
                            </tbody>
                        </table>
                        <div class="dsc-rel-resultado-box" id="dsc_rel_comentario">Ingrese el area adoptada y el frente principal para calcular la relacion.</div>
                        <table class="dsc-rel-rangos-table">
                            <thead>
                                <tr><th>Rango</th><th>Clasificacion</th><th>Observacion</th></tr>
                            </thead>
                            <tbody>
                                <tr><td>1:1 a 1:3</td><td><span class="dsc-rel-tag dsc-rel-tag--ok">Optima</span></td><td>Lote con proporciones equilibradas, facil de construir y subdividir.</td></tr>
                                <tr><td>1:3 a 1:3.5</td><td><span class="dsc-rel-tag dsc-rel-tag--ok">Buena</span></td><td>Aun adecuada para la mayoria de los usos.</td></tr>
                                <tr><td>1:3.5 a 1:4</td><td><span class="dsc-rel-tag dsc-rel-tag--warn">Adecuada</span></td><td>Funcional, aunque empieza a limitar opciones de subdivision.</td></tr>
                                <tr><td>1:4 a 1:4.5</td><td><span class="dsc-rel-tag dsc-rel-tag--warn">Limite</span></td><td>Aceptable solo en mercados con oferta escasa; conviene revisar.</td></tr>
                                <tr><td>Mayor a 1:4.5</td><td><span class="dsc-rel-tag dsc-rel-tag--bad">Desfavorable</span></td><td>Profundidad excesiva: subdivir, aprovechar como patio, glosa.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </details>

<details class="dsc2b-section">
                    <summary><span class="dsc2b-step">5</span><span class="dsc2b-title">Variables dinamicas del terreno</span><span class="dsc2b-hint">Segun tipologia</span></summary>
                    <div class="dsc2b-section-body">
                        <p class="dsc-help-block">Variables especificas del terreno segun la tipologia seleccionada en la ficha basica (2.1). Las variables de construccion se gestionan en el subtab 2.3 Datos de la construccion.</p>
                        <div class="dsc-grid" id="dsc_vars_grid"></div>
                    </div>
                </details>

                <details class="dsc2b-section" id="dsc2b_seccion6_informe">
                    <summary><span class="dsc2b-step">6</span><span class="dsc2b-title">Informe para el entregable</span><span class="dsc2b-hint">Resumen del terreno (3.4 NTS I 01)</span></summary>
                    <div class="dsc2b-section-body">
                        <p class="dsc-help-block">Esta seccion consolida toda la informacion del terreno en formato listo para imprimirse en el informe. Se actualiza en vivo a medida que digitas los datos en los acordeones anteriores. Equivale al <strong>numeral 3.4 Terreno</strong> del entregable (NTS I 01).</p>

                        <div class="dsc-informe-toolbar">
                            <button type="button" class="dsc-btn-primary" id="dsc_btn_imprimir_terreno"><i class="bi bi-printer"></i> Imprimir / Guardar como PDF</button>
                            <small class="dsc-help-inline">Tip: al imprimir, oculta primero el menu lateral y los subtabs con Ctrl + P y la opcion de fondo del navegador.</small>
                        </div>

                        <h4 class="dsc-informe-h4">3.4 Terreno (NTS I 01)</h4>

                        <table class="dsc-informe-table">
                            <tbody>
                                <tr><th colspan="2" class="dsc-informe-section">3.4.0 Identificacion del terreno</th></tr>
                                <tr><th>Direccion</th><td id="dsc_inf_direccion">-</td></tr>
                                <tr><th>Matricula inmobiliaria</th><td id="dsc_inf_matricula">-</td></tr>
                                <tr><th>Referencia catastral</th><td id="dsc_inf_catastro">-</td></tr>
                                <tr><th>Forma del lote</th><td id="dsc_inf_forma">-</td></tr>
                                <tr><th>Topografia</th><td id="dsc_inf_topografia">-</td></tr>
                                <tr><th>Cerramiento</th><td id="dsc_inf_cerramiento">-</td></tr>
                                <tr><th>Terminos y definiciones</th><td id="dsc_inf_terminos">-</td></tr>
                            </tbody>
                        </table>

                        <h4 class="dsc-informe-h4">3.4.1 Linderos</h4>
                        <table class="dsc-informe-table" id="dsc_inf_linderos_tabla">
                            <thead><tr><th style="width:32px">#</th><th>Orientacion</th><th>Descripcion / Lindero</th><th style="width:140px">Longitud (m)</th></tr></thead>
                            <tbody id="dsc_inf_linderos_body"></tbody>
                        </table>

                        <h4 class="dsc-informe-h4">3.4.5 Superficie del terreno</h4>
                        <table class="dsc-informe-table" id="dsc_inf_superficie_tabla">
                            <thead><tr><th style="width:32px">#</th><th>Fuente</th><th style="width:120px;text-align:right">Mts2</th><th style="width:110px;text-align:center">Consultada</th></tr></thead>
                            <tbody id="dsc_inf_superficie_body"></tbody>
                        </table>
                        <div id="dsc_inf_decision"></div>

                        <h4 class="dsc-informe-h4">3.4.6 Fondo Equivalente</h4>
                        <table class="dsc-informe-table">
                            <thead><tr><th>Variable</th><th>Descripcion</th><th style="width:140px">Valor</th><th style="width:60px">Unidad</th></tr></thead>
                            <tbody>
                                <tr><td>Variable 1</td><td>Area Adoptada</td><td id="dsc_inf_fondo_eq_var1">-</td><td>ML</td></tr>
                                <tr><td>Variable 2</td><td>Frente Principal</td><td id="dsc_inf_fondo_eq_var2">-</td><td>ML</td></tr>
                                <tr><td colspan="2"><strong>Fondo Equivalente</strong></td><td><strong id="dsc_inf_fondo_eq_resultado">-</strong></td><td>ML</td></tr>
                            </tbody>
                        </table>

                        <h4 class="dsc-informe-h4">3.4.7 Relacion Frente-Fondo</h4>
                        <table class="dsc-informe-table">
                            <thead><tr><th>Variable</th><th>Descripcion</th><th style="width:140px">Valor</th><th style="width:60px">Unidad</th></tr></thead>
                            <tbody>
                                <tr><td>Variable 1</td><td>Fondo (Equivalente)</td><td id="dsc_inf_rel_var1">-</td><td>ML</td></tr>
                                <tr><td>Variable 2</td><td>Frente Principal</td><td id="dsc_inf_rel_var2">-</td><td>ML</td></tr>
                                <tr><td colspan="2"><strong>Relacion Frente-Fondo</strong></td><td id="dsc_inf_rel_resultado">-</td><td>1:X</td></tr>
                            </tbody>
                        </table>
                        <div id="dsc_inf_rel_comentario" class="dsc-rel-resultado-box" style="margin-top:8px">Ingrese el area adoptada y el frente principal para calcular la relacion.</div>

                        <h4 class="dsc-informe-h4">3.4.4 Forma del lote (poligono)</h4>
                        <div class="dsc-informe-foto" id="dsc_inf_forma_foto">
                            <span class="dsc-forma-placeholder">Sin imagen del poligono del lote</span>
                        </div>
                    </div>
                </details>

            </div>
        </div>
<div id="dsc2c" class="dsc-subsheet">
            <?php $renderDscAutosaveBar('dsc2c'); ?>
            <div class="dsc-note"><strong>Tabla:</strong> <code>avaluo_atributos_especiales</code>. Aqui se diligencian los <strong>atributos especiales del sujeto</strong>: amenidades, respaldo electrico, infraestructura especial, continuidad operativa y demas rasgos diferenciales segun la tipologia.</div>
            <div class="dsc-note" id="dsc_attr_hint">Selecciona o ajusta el <strong>tipo de inmueble</strong> en el numeral 1 para que este bloque muestre solo los atributos especiales pertinentes para el sujeto.</div>
            <div class="dsc-panel" style="margin-bottom:16px">
                <div class="dsc-attr-picker-head">
                    <div>
                        <h4>Seleccion de atributos del sujeto (tipologia activa)</h4>
                        <p>Marca solo los atributos del <strong>tipo de inmueble seleccionado</strong>. Regla: <strong>maximo 6 atributos evaluables</strong> para homologar comparables contra el sujeto.</p>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                        <button type="button" id="dsc_subject_attr_toggle" class="dsc-btn-secondary" style="font-size:.82rem;padding:8px 14px;font-weight:700">Mostrar / Ocultar picker</button>
                        <label style="font-size:.78rem;color:#475569;font-weight:700">Ver catalogo de:</label>
                        <select id="dsc_attr_catalog_tip" style="font-size:.82rem;padding:6px 10px;border:1px solid #bfd2f2;border-radius:8px;background:#fff;font-weight:600;color:#1e3a8a"></select>
                    </div>
                </div>
                <div id="dsc_subject_attr_summary" class="dsc-attr-summary" style="margin-top:10px"></div>
                <div id="dsc_subject_attr_counter" class="dsc-attr-counter"></div>
                <div id="dsc_subject_attr_picker" class="dsc-attr-picker" aria-hidden="true" style="display:none"></div>
            </div>

            <div class="dsc-panel" style="margin-bottom:16px;background:#f8fbff">
                <div class="dsc-attr-picker-head">
                    <div>
                        <h4>Catalogo completo de atributos especiales por tipologia</h4>
                        <p>Vista academica: aqui se listan <strong>todos los atributos especiales disponibles</strong> para la tipologia seleccionada, con sus opciones completas y tipo de control. Selecciona los que necesites en el panel superior y diligencialos abajo.</p>
                    </div>
                    <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap">
                        <button type="button" id="dsc_attr_full_toggle" class="dsc-btn-secondary" style="font-size:.82rem;padding:8px 14px;font-weight:700">Mostrar / Ocultar catalogo</button>
                        <span id="dsc_attr_full_total" class="dsc-attr-counter" style="font-weight:700;color:#1e3a8a"></span>
                        <button type="button" id="dsc_attr_full_expand_all" class="dsc-btn-secondary" style="font-size:.78rem;padding:6px 12px">Expandir todos</button>
                        <button type="button" id="dsc_attr_full_collapse_all" class="dsc-btn-secondary" style="font-size:.78rem;padding:6px 12px">Plegar todos</button>
                    </div>
                </div>
                <div id="dsc_attr_full_catalog" class="dsc-attr-picker" aria-hidden="true" style="display:none"></div>
            </div>

            <div class="dsc-grid-2" id="dsc_attr_groups"></div>
            <div class="dsc-note">Flujo operativo: <strong>1)</strong> revisa el catalogo completo de atributos disponibles para tu tipologia, <strong>2)</strong> selecciona hasta 6 atributos en el panel superior, <strong>3)</strong> diligencia abajo solo los seleccionados con su ficha tecnica, <strong>4)</strong> esa base se hereda a comparables.</div>
        </div>

        <div id="dsc2d" class="dsc-subsheet">
<?php $renderDscAutosaveBar('dsc2d'); ?>
            <div class="dsc-note"><strong>Datos de la construccion:</strong> aqui se definen y caracterizan todas las construcciones existentes en el predio (casa, bodega, cerramiento, placa, etc.). Cada construccion es un acordeon con sus propios datos basicos, numero de pisos y sotanos, area construida por fuente, vetustez, estado, conservacion (17 elementos B/R/M), aspectos generales, servicios publicos y caracteristicas especificas del tipo. La superficie del terreno y los datos basicos del sujeto se gestionan en las fichas respectivas; aqui solo se trabaja la parte constructiva.</div>

            <div id="dsc_componentes_predio_accordion" class="dsc-componentes-accordion"></div>

            <div style="display:flex;gap:10px;justify-content:center;margin-top:16px;flex-wrap:wrap">
                <button type="button" id="dsc_btn_agregar_componente_predio" class="dsc-btn-primary">
                    <i class="bi bi-plus-circle"></i> Agregar construccion
                </button>
            </div>

        </div>
        id="dsc2e" class="dsc-subsheet">
            <?php $renderDscAutosaveBar('dsc2e'); ?>
            <div class="dsc-note"><strong>Registro fotografico del sujeto:</strong> sube aqui las imagenes del bien sujeto (fachada, interior, lote, construccion, entorno y documentos). Cada foto se almacena en <code>assets/uploads/valuatoria/avus/{consecutivo}/sujeto/</code> y queda asociada al consecutivo activo. Tambien puedes pegar una URL directa de una imagen.</div>
            <div id="dsc_subject_photos_grid" class="dsc-photos-grid"></div>
        </div>

        <div id="dsc2g" class="dsc-subsheet">
            <?php $renderDscAutosaveBar('dsc2g'); ?>
            <div class="dsc-note"><strong>Composicion por capitulos (SISPAC):</strong> ayuda academica basada en la revista SISPAC del DANE. Para cada construccion del acordeon principal puedes seleccionar el tipo de edificacion (Unifamiliar / Multifamiliar) y el nivel de calidad, y luego indicar el estado de cada capitulo. El sistema calcula el <strong>% efectivo de ejecucion o de detrimento</strong> ponderado por la participacion del capitulo en el costo directo total. Esto sirve como soporte matematico para diligenciar el campo <em>% de avance</em> o <em>% de integridad</em> de cada construccion.</div>
            <details class="dsc-academia-box" open>
                <summary>📚 Acerca de la revista SISPAC</summary>
                <div class="dsc-academia-content">
                    <p>La <strong>revista SISPAC</strong> (Sistema de Informacion Sismografica y de Precios de Analisis de Construccion) del DANE publica los porcentajes de incidencia por capitulo constructivo dentro del costo directo total, discriminados por tipo de edificacion y nivel de calidad. Es la referencia academica estandar en Colombia para descomponer el costo de una construccion por capitulos y para soportar el calculo del % de ejecucion en obras inconclusas o el % de detrimento en obras en desmantelamiento.</p>
                    <p><strong>Como se usa aqui:</strong> el porcentaje de la tabla SISPAC es un <em>peso</em>. Para cada capitulo el analista indica el % ejecutado (en construccion) o el % de detriment / demolido (en desmantelamiento). El sistema calcula un <strong>% efectivo ponderado</strong> usando la formula:</p>
                    <p style="text-align:center;font-family:monospace;background:#f8fafc;padding:8px;border-radius:6px"><code>%_efectivo = SUM(sispac_pct_i × estado_i) / SUM(sispac_pct_i_incluidos)</code></p>
                    <p>Si todos los capitulos estan al 100% el resultado es 100%. Si el unico capitulo marcado es <em>Estructuras</em> con 50% de ejecucion en una Unifamiliar Medio Alto, el resultado es 19.35% × 50% = <strong>9.68% efectivo ejecutado</strong>. Esto le da al avaluador un sustento matematico para el campo <em>% de avance</em> de la construccion, en lugar de estimarlo "a ojo".</p>
                    <p><strong>Limitacion documentada:</strong> SISPAC publica tablas para una serie especifica de edificaciones (Unifamiliar y Multifamiliar con sus niveles de calidad). Para otros tipos de inmuebles (bodegas, oficinas, locales, lotes) la metodologia no aplica directamente; el sistema usa el nivel mas cercano disponible y permite que el analista ajuste capitulos especificos (incluir/excluir y modificar el %).</p>
                </div>
            </details>
            <div id="dsc_sispac_lista" class="dsc-sispac-lista"></div>
            <div class="dsc-sispac-custom-toolbar">
                <button type="button" class="dsc-btn-primary" id="dsc_sispac_custom_nuevo">+ Agregar tipo personalizado SISPAC</button>
                <small class="text-secondary">Crea un nuevo tipo (ej: Bodega, Oficina, Local) con sus niveles de calidad y el desglose por capitulo. Se guarda en <code>config/sispac_personalizados.json</code> y queda disponible para todos los usuarios.</small>
            </div>
            <div id="dsc_sispac_custom_form_wrap" style="display:none"></div>
        </div>

        <div id="dsc2h" class="dsc-subsheet">
            <?php $renderDscAutosaveBar('dsc2h'); ?>
            <script>setTimeout(function(){ if(typeof window.dscBindTipologias==='function'){ window.dscBindTipologias(); } }, 800);</script>
            <div class="dsc-note"><strong>Tabla:</strong> <code>avaluo_tipologias_constructivas</code>. Catalogo academico IGAC de las tipologias constructivas mas comunes en Colombia. Aqui puedes consultar la <strong>denominacion</strong>, <strong>descripcion de la tipologia</strong>, <strong>especificaciones tecnicas</strong>, <strong>imagen representativa</strong>, <strong>vida util</strong> (en anos) y <strong>unidad de medida</strong> (m², ml, m³, und, etc.) de cada tipologia. El campo <strong>Valor</strong> queda vacio al inicio; cuando lo diligencies solo se mostrara la fecha de ultima actualizacion. Usa el buscador para filtrar por denominacion, descripcion o especificacion.</div>

            <div class="dsc-panel" style="margin-bottom:14px">
                <div class="dsc-attr-picker-head">
                    <div>
                        <h4>Buscador de tipologias constructivas</h4>
                        <p>Filtra en vivo por denominacion, descripcion de la tipologia o especificaciones tecnicas.</p>
                    </div>
                    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                        <input type="search" id="dsc_tipologias_search" placeholder="Buscar por denominacion, descripcion o especificacion..." style="padding:10px 14px;border:1px solid #bfd2f2;border-radius:10px;font-size:.85rem;min-width:320px;background:#fff">
                        <button type="button" id="dsc_tipologias_search_clear" class="dsc-btn-secondary" style="font-size:.82rem;padding:8px 14px;font-weight:700">Limpiar</button>
                        <span id="dsc_tipologias_count" style="font-weight:700;color:#1e3a8a;font-size:.85rem"></span>
                    </div>
                </div>
            </div>

            <div class="dsc-panel">
                <div class="dsc-informe-toolbar">
                    <strong style="color:#fff">Catalogo IGAC de tipologias constructivas</strong>
                    <span class="dsc-help-inline" style="color:#cbd5e1">Referencia academica. El valor y la fecha se actualizan al digitar.</span>
                </div>
                <div style="overflow-x:auto">
                    <table class="dsc-informe-table" id="dsc_tipologias_table">
                        <thead>
                            <tr>
                                <th style="width:40px">#</th>
                                <th style="width:180px">Denominacion</th>
                                <th>Descripcion Tipologia</th>
                                <th>Especificaciones tecnicas</th>
                                <th style="width:110px">Imagen representativa</th>
                                <th style="width:90px">Vida util (anos)</th>
                                <th style="width:90px">Unidad</th>
                                <th style="width:150px">Valor</th>
                                <th style="width:170px">Fecha actualizacion</th>
                            </tr>
                        </thead>
                        <tbody id="dsc_tipologias_body"></tbody>
                    </table>
                </div>
                <div id="dsc_tipologias_empty" class="dsc-note" style="display:none;margin-top:12px">No se encontraron tipologias que coincidan con la busqueda.</div>
            </div>
        </div>

        <div id="dsc_construcciones_lista" class="dsc-construcciones-lista" style="display:none"></div>
    </section>

    <section id="dsc3" class="dsc-sheet">
        <datalist id="dsc_comp_ubicacion_list">
            <?php foreach(array_merge($barriosMicrosectores, $zonasSectores) as $v): ?><option value="<?= e($v) ?>"></option><?php endforeach; ?>
        </datalist>
        <div class="dsc-note"><strong>Tabla madre:</strong> <code>avaluo_comparables</code>. Este bloque ya no se limita a la identificacion. Aqui se deja una <strong>matriz operativa</strong> con el sujeto en la primera columna y los comparables en paralelo, para capturar las variables nucleo del mercado y calcular de inmediato los unitarios por m2.</div>
        <div class="dsc-note">Logica de trabajo: el sistema propone una base corta por tipologia, permite activar o desactivar variables segun el analista y calcula automaticamente <strong>vr/m2 construccion</strong>, <strong>vr/m2 lote</strong> e <strong>indicador bruto de rentabilidad</strong> cuando haya datos suficientes.</div>
        <div class="dsc-subtabs dsc-compare-subtabs">
            <button type="button" class="dsc-subtab active" data-compare-panel="dsc3a">3.1 Variables activas</button>
            <button type="button" class="dsc-subtab" data-compare-panel="dsc3b">3.2 Atributos activos</button>
            <button type="button" class="dsc-subtab" data-compare-panel="dsc3c">3.3 Matriz operativa</button>
        </div>
        <div id="dsc3a" class="dsc-compare-panel active">
            <?php $renderDscAutosaveBar('dsc3a'); ?>
            <div class="dsc-note">Aqui se activan las <strong>variables comparativas</strong>. El sistema incorpora automaticamente las variables del sujeto que ya tengan valor diligenciado, y el analista puede complementar o depurar la base del cruce.</div>
            <div class="dsc-matrix-panel">
                <h4>Variables activas de la matriz</h4>
                <div id="dsc_matrix_vars" class="dsc-matrix-vars"></div>
                <div id="dsc_matrix_active_attrs" class="dsc-attr-summary" style="margin-top:12px"></div>
            </div>
        </div>
        <div id="dsc3b" class="dsc-compare-panel">
            <?php $renderDscAutosaveBar('dsc3b'); ?>
            <div class="dsc-note">Aqui se concentran los <strong>atributos heredados del sujeto</strong>. No se pierden; se organizan aparte para no sobrecargar la pantalla de comparables.</div>
            <div class="dsc-attr-toolbar">
                <div class="dsc-panel">
                    <div class="dsc-attr-picker-head">
                        <div>
                            <h4>Atributos a comparar</h4>
                            <p>Catalogo academico por <strong>tipo de inmueble</strong>. El analista puede activar los atributos que considere incidentes en el caso, junto con sus opciones dependientes.</p>
                        </div>
                        <button type="button" id="dsc_attr_toggle" class="dsc-attr-toggle">Seleccionar atributos</button>
                    </div>
                    <div id="dsc_attr_summary" class="dsc-attr-summary" style="margin-top:10px"></div>
                    <div id="dsc_attr_picker" class="dsc-attr-picker" aria-hidden="true"></div>
                </div>
            </div>
        </div>
        <div id="dsc3c" class="dsc-compare-panel">
            <?php $renderDscAutosaveBar('dsc3c'); ?>
            <div class="dsc-note">La matriz operativa cruza el <strong>sujeto</strong> contra los comparables usando las <strong>variables</strong> y <strong>atributos</strong> ya activados en las pestaÃ±as anteriores.</div>
            <div class="dsc-matrix-toolbar">
                <div class="dsc-matrix-panel">
                <h4>Panoramica rapida</h4>
                <div class="dsc-matrix-status">
                    <div class="dsc-kpi-mini"><span class="k">Area base sujeto</span><span class="v" id="dsc_kpi_area_sujeto">-</span></div>
                    <div class="dsc-kpi-mini"><span class="k">Comparables con venta</span><span class="v" id="dsc_kpi_comps_venta">0</span></div>
                    <div class="dsc-kpi-mini"><span class="k">Promedio vr/m2 venta</span><span class="v" id="dsc_kpi_prom_venta">-</span></div>
                    <div class="dsc-kpi-mini"><span class="k">Promedio vr/m2 arriendo</span><span class="v" id="dsc_kpi_prom_arriendo">-</span></div>
                    <div class="dsc-kpi-mini"><span class="k">Indicador PH (amenidades)</span><span class="v" id="dsc_kpi_ph_match">-</span></div>
                </div>
            </div>
            </div>
            <div class="dsc-table-wrap">
                <div id="dsc_comparables_matrix"></div>
            </div>
        </div>
    </section>

    <section id="dsc4" class="dsc-sheet">
        <div class="dsc-note"><strong>Continuidad del proceso:</strong> este numeral concentra la lectura tecnica de formulas, trazabilidad, analisis de comparables e interpretacion estadistica, sin sacar al analista del flujo principal del informe tecnico.</div>
        <div class="dsc-subtabs">
            <button type="button" class="dsc-subtab active" data-parent="dsc4" data-subsheet="dsc4a">1. Definicion de las Formulas</button>
            <button type="button" class="dsc-subtab" data-parent="dsc4" data-subsheet="dsc4b">2. Trazabilidad Tecnica de las Formulas</button>
            <button type="button" class="dsc-subtab" data-parent="dsc4" data-subsheet="dsc4c">3. Analisis de los Comparables</button>
            <button type="button" class="dsc-subtab" data-parent="dsc4" data-subsheet="dsc4d">4. Interpretacion Estadistica</button>
        </div>

        <div id="dsc4a" class="dsc-subsheet active">
            <?php $renderDscAutosaveBar('dsc4a'); ?>
            <div class="dsc-note"><strong>Modulo asociado:</strong> aqui se define la base metodologica, la lectura tecnica del expediente y las formulas que gobernaran el analisis.</div>
            <div class="dsc-note"><strong>Criterio de uso:</strong> aqui no se pretende aplicar todo. La idea es que el analista vea el universo de formulas disponibles, entienda <strong>que hace cada una, para que sirve, que variables usa, cuando aplica y en que etapa entra</strong>, y desde ahi seleccione solo las que soportan el caso concreto. Si la formula no se traduce bien a factor, el sistema la deja como ajuste tecnico para el modulo de <strong>Valores Finales</strong>.</div>
            <div class="dsc-formula-compact">
                <div class="dsc-formula-compact-head">
                    <div>
                        <h4>Seleccion activa del analista</h4>
                        <p>Las formulas marcadas aqui se muestran arriba de la seleccion lateral. F1 a F4 quedan activadas por defecto en el analisis de comparables y se resaltan para que se lean de inmediato.</p>
                    </div>
                    <div class="dsc-formula-compact-count" id="dsc_formula_selected_count">0 formulas activas</div>
                </div>
                <div id="dsc_formula_selected_compact_list" class="dsc-formula-compact-list">
                    <div class="dsc-formula-empty">Aun no hay formulas seleccionadas.</div>
                </div>
            </div>
            <div id="dsc_formula_catalog_view" class="dsc-formula-view">
            <div class="dsc-formula-main-tabs">
                <?php foreach ($catalogoFormulasSecciones as $indiceSeccion => $seccionFormula): ?>
                    <button type="button" class="dsc-formula-main-tab<?= $indiceSeccion === 0 ? ' active' : '' ?>" data-formula-section="<?= e((string)($seccionFormula['clave'] ?? '')) ?>"><?= e((string)($seccionFormula['titulo'] ?? 'Seccion metodologica')) ?></button>
                <?php endforeach; ?>
            </div>
            <div class="dsc-formula-layout">
                <div>
                    <?php foreach ($catalogoFormulasSecciones as $indiceSeccion => $seccionFormula): ?>
                        <div class="dsc-formula-section<?= $indiceSeccion === 0 ? ' active' : '' ?>" data-formula-section-panel="<?= e((string)($seccionFormula['clave'] ?? '')) ?>">
                            <div class="dsc-subtabs dsc-formula-subtabs">
                                <?php foreach ((array)($seccionFormula['subgrupos'] ?? []) as $indiceSubgrupo => $subgrupoFormula): ?>
                                    <button type="button" class="dsc-subtab<?= $indiceSubgrupo === 0 ? ' active' : '' ?>" data-formula-subgroup="<?= e((string)($subgrupoFormula['clave'] ?? '')) ?>" data-formula-parent="<?= e((string)($seccionFormula['clave'] ?? '')) ?>"><?= e((string)($subgrupoFormula['titulo'] ?? 'Subgrupo')) ?></button>
                                <?php endforeach; ?>
                            </div>
                            <?php foreach ((array)($seccionFormula['subgrupos'] ?? []) as $indiceSubgrupo => $subgrupoFormula): ?>
                                <section class="dsc-formula-group dsc-formula-subsection<?= $indiceSubgrupo === 0 ? ' active' : '' ?>" data-formula-subgroup-panel="<?= e((string)($subgrupoFormula['clave'] ?? '')) ?>" data-formula-parent-panel="<?= e((string)($seccionFormula['clave'] ?? '')) ?>">
                                    <div class="dsc-formula-head">
                                        <h4><?= e((string)($subgrupoFormula['titulo'] ?? 'Subgrupo metodologico')) ?></h4>
                                        <p>El analista puede revisar este apartado y escoger solo las formulas que realmente sustentan el caso.</p>
                                    </div>
                                    <div class="dsc-table-wrap" style="border:none;border-radius:0;">
                                        <table class="dsc-formula-table">
                                            <thead>
                                                <tr>
                                                    <th style="min-width:110px;">Codigo</th>
                                                    <th style="min-width:180px;">Formula</th>
                                                    <th style="min-width:280px;">Uso analitico</th>
                                                    <th style="min-width:220px;">Aplicacion</th>
                                                    <th style="min-width:220px;">Aplicacion tecnica / destino</th>
                                                    <th style="min-width:160px;">Seleccion</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ((array)($subgrupoFormula['items'] ?? []) as $formula): ?>
                                                    <?php
                                                    $codigoFormula = trim((string)($formula['codigo'] ?? ''));
                                                    $slugFormula = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $codigoFormula));
                                                    $nombreFormula = trim((string)($formula['nombre'] ?? ''));
                                                    $familiaFormula = trim((string)($formula['familia'] ?? ''));
                                                    $entradaComparables = trim((string)($formula['entrada_comparables'] ?? 'Guiado'));
                                                    $entradaComparablesDetalle = trim((string)($formula['entrada_comparables_detalle'] ?? ''));
                                                    $entradaComparablesTag = trim((string)($formula['entrada_comparables_tag'] ?? ''));
                                                    $aplicacionTecnica = trim((string)($formula['aplicacion_tecnica'] ?? 'Factor'));
                                                    $destinoTecnico = trim((string)($formula['destino_tecnico'] ?? 'Comparables'));
                                                    $momentoTecnico = trim((string)($formula['momento_tecnico'] ?? ''));
                                                    $fuenteTecnica = trim((string)($formula['fuente_tecnica'] ?? ''));
                                                    $camposTecnicos = trim((string)($formula['campos_tecnicos'] ?? ''));
                                                    $variablesTecnicas = (array)($formula['variables_tecnicas'] ?? []);
                                                    $notaTecnica = trim((string)($formula['nota_tecnica'] ?? ''));
                                                    $resumenUso = 'Que: ' . trim((string)($formula['que'] ?? '')) . ' Para que: ' . trim((string)($formula['para_que'] ?? '')) . ' Salida: ' . trim((string)($formula['salida'] ?? ''));
                                                    $resumenAplicacion = 'Cuando: ' . trim((string)($formula['cuando'] ?? '')) . ' Por que: ' . trim((string)($formula['por_que'] ?? '')) . ' Insumos: ' . trim((string)($formula['insumos'] ?? ''));
                                                    $variablesSimbolicas = [];
                                                    if (preg_match_all('/\b(?:[A-Z]{2,}[a-z]?|[A-Z][A-Z0-9_]{1,})\b/u', (string)($formula['formula'] ?? ''), $matchSimbolos)) {
                                                        $variablesSimbolicas = array_values(array_unique(array_filter($matchSimbolos[0], static function ($item) {
                                                            $item = trim((string)$item);
                                                            return $item !== '' && !in_array($item, ['SUM', 'MAX', 'MIN', 'LOG', 'EXP', 'SQRT'], true);
                                                        })));
                                                    }
                                                    ?>
                                                    <tr data-formula-row="<?= e($slugFormula) ?>">
                                                        <td>
                                                            <div><strong><?= e($codigoFormula) ?></strong></div>
                                                            <div class="dsc-formula-chip"><?= e($familiaFormula) ?></div>
                                                            <div class="dsc-help"><?= e($nombreFormula) ?></div>
                                                            <div class="dsc-help" style="margin-top:8px"><strong>Destino:</strong> <?= e($destinoTecnico) ?></div>
                                                            <div class="dsc-help"><strong>Tipo:</strong> <?= e($aplicacionTecnica) ?></div>
                                                        </td>
                                                        <td><code><?= e((string)($formula['formula'] ?? '')) ?></code></td>
                                                        <td>
                                                            <strong>Que hace</strong>
                                                            <div><?= e((string)($formula['que'] ?? '')) ?></div>
                                                            <div class="dsc-help"><strong>Para que sirve:</strong> <?= e((string)($formula['para_que'] ?? '')) ?></div>
                                                            <div class="dsc-help"><strong>Salida esperada:</strong> <?= e((string)($formula['salida'] ?? '')) ?></div>
                                                            <div class="dsc-help" style="margin-top:8px"><strong>Variables simbolicas:</strong> <?= e($variablesSimbolicas ? implode(', ', $variablesSimbolicas) : '-') ?></div>
                                                            <div class="dsc-help"><strong>Campos / insumos:</strong> <?= e($camposTecnicos !== '' ? $camposTecnicos : (string)($formula['insumos'] ?? '-')) ?></div>
                                                        </td>
                                                        <td>
                                                            <div><strong>Cuando aplica:</strong> <?= e((string)($formula['cuando'] ?? '')) ?></div>
                                                            <div class="dsc-help"><strong>Por que usarla:</strong> <?= e((string)($formula['por_que'] ?? '')) ?></div>
                                                            <div class="dsc-help"><strong>Insumos minimos:</strong> <?= e((string)($formula['insumos'] ?? '')) ?></div>
                                                            <div class="dsc-help" style="margin-top:8px"><strong>Momento:</strong> <?= e($momentoTecnico !== '' ? $momentoTecnico : '-') ?></div>
                                                            <div class="dsc-help"><strong>Fuente:</strong> <?= e($fuenteTecnica !== '' ? $fuenteTecnica : '-') ?></div>
                                                        </td>
                                                        <td>
                                                            <div class="dsc-formula-chip"><?= e($destinoTecnico !== '' ? $destinoTecnico : 'Comparables') ?></div>
                                                            <div class="dsc-help" style="margin-top:8px"><strong>Aplicacion:</strong> <?= e($aplicacionTecnica !== '' ? $aplicacionTecnica : 'Factor') ?></div>
                                                            <div class="dsc-help"><strong>Entrada:</strong> <?= e($entradaComparablesTag !== '' ? $entradaComparablesTag : $entradaComparables) ?></div>
                                                            <div class="dsc-help"><?= e($notaTecnica !== '' ? $notaTecnica : $entradaComparablesDetalle) ?></div>
                                                        </td>
                                                        <td>
                                                            <div class="dsc-formula-actions">
                                                                <label class="dsc-formula-check">
                                                                    <input type="checkbox" class="dsc-formula-toggle" data-code="<?= e($codigoFormula) ?>" data-name="<?= e($nombreFormula) ?>" data-family="<?= e($familiaFormula) ?>" data-mode="<?= e($entradaComparables) ?>" data-destination="<?= e($destinoTecnico) ?>" data-moment="<?= e($momentoTecnico) ?>" data-type="<?= e($aplicacionTecnica) ?>" data-variables="<?= e($variablesSimbolicas ? implode(', ', $variablesSimbolicas) : '-') ?>" data-fields="<?= e($camposTecnicos !== '' ? $camposTecnicos : (string)($formula['insumos'] ?? '-')) ?>" data-summary="<?= e($resumenUso . ' ' . $resumenAplicacion . ' Aplicacion tecnica: ' . $aplicacionTecnica . '. Destino: ' . $destinoTecnico . '. ' . $notaTecnica) ?>">
                                                                    <span>Incluir</span>
                                                                </label>
                                                                <button type="button" class="dsc-formula-pick" data-code="<?= e($codigoFormula) ?>">Seleccionar</button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </section>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <aside class="dsc-formula-side">
                    <div class="dsc-panel">
                        <h4>Seleccion del analista</h4>
                        <p>Marca solo las formulas que realmente vas a llevar a la valoracion. La seleccion se puede combinar por enfoque principal y metodos de apoyo.</p>
                        <div class="dsc-formula-list" id="dsc_formula_selected_list">
                            <div class="dsc-formula-empty">Aun no hay formulas seleccionadas.</div>
                        </div>
                        <div class="dsc-note">Las formulas se gestionan en este mismo bloque. Ya no se abre un modulo externo desde aqui.</div>
                    </div>
                </aside>
            </div>
        </div>
        </div>

        <div id="dsc4b" class="dsc-subsheet">
            <?php $renderDscAutosaveBar('dsc4b'); ?>
            <div class="dsc-note"><strong>Modulo asociado:</strong> aqui se visualiza la trazabilidad tecnica de las formulas para saber con que campos cuenta el expediente y que tan calculable es cada expresion.</div>
            <div id="dsc_formula_trace_view" class="dsc-formula-view is-active">
                <div class="dsc-accordion-set">
                    <details class="dsc-accordion" open>
                        <summary>1- Listado maestro de formulas <span><?= count($catalogoFormulasListado) ?> formulas</span></summary>
                        <div class="dsc-accordion-body">
                            <div class="dsc-note" style="margin:0 0 10px">Aqui quedan todas las formulas del modulo en un solo lugar. La columna de destino te dice si hoy la formula entra como factor en comparables, si se reserva para valores finales o si queda como soporte estadistico.</div>
                            <div class="dsc-master-filters" id="dsc_master_formula_filters">
                                <button type="button" class="dsc-master-filter active" data-master-filter="all">Todas</button>
                                <?php foreach ($catalogoFormulasCategorias as $categoriaFormula): ?>
                                    <button type="button" class="dsc-master-filter" data-master-filter="<?= e((string)$categoriaFormula) ?>"><?= e((string)$categoriaFormula) ?></button>
                                <?php endforeach; ?>
                                <span class="dsc-master-filter-count" id="dsc_master_formula_filter_count"><?= count($catalogoFormulasListado) ?> formulas</span>
                            </div>
                            <div class="dsc-master-filters" id="dsc_master_formula_destination_filters" style="margin-top:10px">
                                <button type="button" class="dsc-master-filter active" data-master-destination-filter="all">Todos los destinos</button>
                                <?php foreach ($catalogoFormulasDestinos as $destinoFormula): ?>
                                    <button type="button" class="dsc-master-filter" data-master-destination-filter="<?= e((string)$destinoFormula) ?>"><?= e((string)$destinoFormula) ?></button>
                                <?php endforeach; ?>
                            </div>
                            <div class="dsc-table-wrap">
                                <table class="dsc-summary-table" style="min-width:1500px">
                                    <thead>
                                        <tr>
                                            <th style="min-width:90px">Codigo</th>
                                            <th style="min-width:180px">Formula</th>
                                            <th style="min-width:180px">Familia</th>
                                            <th style="min-width:180px">Destino operativo</th>
                                            <th style="min-width:180px">Rol tecnico</th>
                                            <th style="min-width:140px">Semaforo</th>
                                            <th style="min-width:260px">Campos / insumos</th>
                                            <th style="min-width:220px">Momento de uso</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($catalogoFormulasListado as $formulaListado): ?>
                                            <?php
                                            $destinoListado = trim((string)($formulaListado['destino_tecnico'] ?? 'Comparables'));
                                            $rolListado = trim((string)($formulaListado['aplicacion_tecnica'] ?? 'Factor'));
                                            $familiaListado = trim((string)($formulaListado['familia'] ?? ''));
                                            $familiaBaseListado = trim((string)preg_replace('/\s*\/.*$/', '', $familiaListado));
                                            if ($familiaBaseListado === '') $familiaBaseListado = $familiaListado;
                                            $estadoListado = (stripos($destinoListado, 'valor') !== false || stripos($destinoListado, 'soporte') !== false)
                                                ? ['class' => 'bad', 'label' => 'Va a Valores Finales']
                                                : (stripos($destinoListado, 'comparables') !== false && stripos($rolListado, 'factor') !== false
                                                    ? ['class' => 'ok', 'label' => 'Factor activo']
                                                    : ['class' => 'warn', 'label' => 'Requiere revision']);
                                            $destinoChipClass = $estadoListado['class'] === 'bad' ? 'bad' : ($estadoListado['class'] === 'warn' ? 'warn' : 'ok');
                                            $rolChipClass = stripos($rolListado, 'factor') !== false ? 'ok' : 'warn';
                                            $camposListado = trim((string)($formulaListado['campos_tecnicos'] ?? ''));
                                            $camposListado = $camposListado !== '' ? $camposListado : trim((string)($formulaListado['insumos'] ?? '-'));
                                            ?>
                                            <tr class="dsc-master-row" data-master-family="<?= e($familiaBaseListado !== '' ? $familiaBaseListado : 'Sin categoria') ?>" data-master-destination="<?= e($destinoListado !== '' ? $destinoListado : 'Comparables') ?>">
                                                <td><strong><?= e((string)($formulaListado['codigo'] ?? '-')) ?></strong></td>
                                                <td>
                                                    <strong><?= e((string)($formulaListado['nombre'] ?? '-')) ?></strong>
                                                    <div class="dsc-help"><?= e((string)($formulaListado['formula'] ?? '-')) ?></div>
                                                    <div class="dsc-help" style="margin-top:6px"><?= e((string)($formulaListado['familia'] ?? '-')) ?></div>
                                                </td>
                                                <td><?= e((string)($formulaListado['familia'] ?? '-')) ?></td>
                                                <td><span class="dsc-chip <?= e($destinoChipClass) ?>"><?= e($destinoListado !== '' ? $destinoListado : 'Comparables') ?></span></td>
                                                <td><span class="dsc-chip <?= e($rolChipClass) ?>"><?= e($rolListado !== '' ? $rolListado : 'Factor') ?></span></td>
                                                <td><span class="dsc-semaforo <?= e($estadoListado['class']) ?>"><?= e($estadoListado['label']) ?></span></td>
                                                <td>
                                                    <div class="dsc-help"><strong>Variables:</strong> <?= e(implode(', ', (array)($formulaListado['variables_tecnicas'] ?? [])) ?: '-') ?></div>
                                                    <div class="dsc-help"><strong>Campos:</strong> <?= e($camposListado !== '' ? $camposListado : '-') ?></div>
                                                    <div class="dsc-help"><strong>Nota:</strong> <?= e(trim((string)($formulaListado['nota_tecnica'] ?? ''))) ?></div>
                                                </td>
                                                <td><?= e(trim((string)($formulaListado['momento_tecnico'] ?? '-')) ?: '-') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </details>
                    <details class="dsc-accordion">
                        <summary>2- Campos disponibles en el sujeto <span>base del expediente</span></summary>
                        <div class="dsc-accordion-body">
                            <div id="dsc_formula_trace_subject">-</div>
                        </div>
                    </details>
                    <details class="dsc-accordion">
                        <summary>3- Campos disponibles en comparables <span>muestras activas</span></summary>
                        <div class="dsc-accordion-body">
                            <div id="dsc_formula_trace_comparable">-</div>
                        </div>
                    </details>
                    <details class="dsc-accordion" open>
                        <summary>4- Trazabilidad de formulas del maestro <span>calculo y soporte</span></summary>
                        <div class="dsc-accordion-body">
                            <div class="dsc-note" style="margin:0 0 10px">Cobertura orientativa: el sistema revisa el maestro completo de formulas y trata de resolver cada formula con la informacion disponible del sujeto, de los comparables y de la muestra ajustada. Si una formula no tiene insumos suficientes, queda marcada como no calculable con el faltante correspondiente.</div>
                            <div id="dsc_formula_trace_stats" class="dsc-summary-badges"></div>
                            <div id="dsc_formula_trace_kpis" class="dsc-formula-trace-kpis"></div>
                            <div class="dsc-formula-trace-toolbar">
                                <div>
                                    <div id="dsc_formula_trace_filters" class="dsc-formula-trace-filters"></div>
                                    <div class="dsc-formula-trace-legend">
                                        <span class="dsc-formula-trace-status is-exact">Resultado exacto</span>
                                        <span class="dsc-formula-trace-status is-estimated">Resultado estimado</span>
                                        <span class="dsc-formula-trace-status is-pending">Resultado pendiente</span>
                                    </div>
                                </div>
                                <div id="dsc_formula_trace_decision_box" class="dsc-formula-trace-decision-box">
                                    <h5>Decision sobre faltantes</h5>
                                    <p>El sistema resumira aqui si conviene completar campos, aceptar una estimacion controlada o trasladar la formula a cierre metodologico.</p>
                                </div>
                            </div>
                            <div id="dsc_formula_trace_actions" class="dsc-formula-trace-actions"></div>
                            <div id="dsc_formula_trace_scroll_top" class="dsc-formula-trace-scroll-top" aria-hidden="true">
                                <div id="dsc_formula_trace_scroll_inner" class="dsc-formula-trace-scroll-inner"></div>
                            </div>
                            <div id="dsc_formula_trace_wrap" class="dsc-table-wrap" style="margin-top:12px">
                                <div id="dsc_formula_trace_table"></div>
                            </div>
                            <div class="dsc-note" style="margin:16px 0 10px"><strong>Base de muestras:</strong> aqui se resume cada muestra con los campos que si estan diligenciados. Es un control visual para saber con que base entra el calculo del maestro.</div>
                            <div class="dsc-table-wrap">
                                <div id="dsc_formula_trace_samples"></div>
                            </div>
                        </div>
                    </details>
                </div>
            </div>
        </div>

        <div id="dsc4c" class="dsc-subsheet">
            <?php $renderDscAutosaveBar('dsc4c'); ?>
            <div class="dsc-note"><strong>Modulo asociado:</strong> aqui se estudia el comportamiento de los comparables, los unitarios y la consistencia de la muestra frente al sujeto.</div>
            <div class="dsc-analysis-wrap">
                <div class="dsc-panel">
                    <h4>3. Analisis de los Comparables</h4>
                    <p>Este bloque sigue la metodologia clasica por factores. El analista compara cada comparable contra el sujeto, activa solo los factores realmente utiles y el sistema recalcula en tiempo real el cuadro superior, el factor total y la estadistica obligatoria de la muestra.</p>
                </div>
                <div id="dsc_analysis_top" class="dsc-analysis-top"></div>
                <div class="dsc-analysis-tools">
                    <div class="dsc-panel">
                        <h4>Factores activos</h4>
                        <p>Se permiten entre 1 y 6 factores. Los cuatro primeros salen como estandar para mantener continuidad metodologica, pero el analista decide si deja solo esos o incorpora factores complementarios.</p>
                        <div id="dsc_analysis_factor_picker" class="dsc-factor-picker"></div>
                    </div>
                    <div id="dsc_analysis_status" class="dsc-analysis-status"></div>
                </div>
                <div class="dsc-panel">
                    <div class="dsc-note"><strong>Regla de lectura:</strong> cada factor se diligencia <strong>comparando el comparable contra el sujeto</strong>. Si el comparable es mejor, el factor tiende a quedar por debajo de 1; si es equivalente, en 1; y si es inferior, por encima de 1. Para hacerlo mas grafico, el analista puede editar el ajuste en porcentaje y el sistema lo traduce a la formula <strong>1 - %</strong> o <strong>1 + %</strong>.</div>
                    <div id="dsc_analysis_guide" class="dsc-analysis-guide"></div>
                    <div class="dsc-table-wrap">
                        <div id="dsc_analysis_matrix"></div>
                    </div>
                </div>
                <div id="dsc_analysis_stats" class="dsc-analysis-stats"></div>
            </div>
        </div>

        <div id="dsc4d" class="dsc-subsheet">
            <?php $renderDscAutosaveBar('dsc4d'); ?>
            <div class="dsc-note"><strong>Modulo asociado:</strong> aqui queda la capa de interpretacion estadistica para que el analista entienda la confianza real de la muestra antes de adoptar el valor unitario mas probable.</div>
            <div id="dsc_analysis_interpretation" class="dsc-analysis-interpretation"></div>
        </div>

    </section>

    <section id="dsc5" class="dsc-sheet">
        <?php $renderDscAutosaveBar('dsc5'); ?>
        <div class="dsc-note"><strong>Numeral 5:</strong> aqui se consolida el resumen tecnico de la muestra y la lectura final de soporte para la conclusion valuatoria. Este nivel ya no depende del flujo interno de analisis; queda visible como bloque principal del informe.</div>
        <div class="dsc-summary-conclusion">
            <h4>5. Resumen de las Muestras</h4>
            <p>Aqui se resume la base activa de comparables, el estado tecnico de la muestra y la lectura visual de cada referencia para que el analista tenga contexto sobre la confianza de los datos.</p>
        </div>
        <div id="dsc_analysis_summary_main" class="dsc-analysis-summary"></div>
    </section>

    <section id="dsc6" class="dsc-sheet">
        <?php $renderDscAutosaveBar('dsc6'); ?>
        <div class="dsc-note"><strong>Numeral 6:</strong> aqui se cierra el avalúo cuantitativo. Si el bien es un apartamento o local dentro de copropiedad, la lectura se concentra en <strong>área privada</strong>; si no pertenece a copropiedad, el valor se separa entre <strong>construcción</strong> y <strong>terreno</strong>. En todos los casos la construcción se corrige con <strong>Fitto-Corvini</strong>.</div>
        <div class="dsc-subtabs dsc-final-subtabs">
            <button type="button" class="dsc-subtab active" data-final-panel="dsc6a">1. Cierre actual</button>
            <button type="button" class="dsc-subtab" data-final-panel="dsc6b">2. Simulacion por comparables</button>
        </div>
        <div id="dsc6a" class="dsc-final-subpanel active">
            <?php $renderDscAutosaveBar('dsc6a'); ?>
            <div id="dsc_analysis_final_main" class="dsc-analysis-final"></div>
        </div>
        <div id="dsc6b" class="dsc-final-subpanel">
            <?php $renderDscAutosaveBar('dsc6b'); ?>
            <details class="dsc-final-accordion" open>
                <summary>Resumen ejecutivo y texto sugerido</summary>
                <div class="dsc-final-accordion-body">
                    <div class="dsc-final-sim-grid">
                        <div class="dsc-final-sim-note">
                            <h5>Simulacion lote-construccion por comparable</h5>
                            <p>Esta pestaña no reemplaza el cierre actual. En esta etapa solo vamos hasta lo fundamental: primero se calcula Fitto-Corvini por comparable para obtener su construccion depreciada; luego se abren dos rutas de residual del terreno, una contra el valor rector de mercado y otra contra el valor ajustado propio del comparable.</p>
                            <div id="dsc_final_sim_subject" class="dsc-final-sim-badges"></div>
                        </div>
                        <div id="dsc_final_sim_kpis" class="dsc-final-sim-kpis"></div>
                    </div>
                    <div id="dsc_final_report_text"></div>
                </div>
            </details>
            <details class="dsc-final-accordion">
                <summary>Paso 1. Fitto-Corvini y construccion por comparable</summary>
                <div class="dsc-final-accordion-body">
                    <div class="dsc-final-phase"><strong>Paso 1. Fitto-Corvini y construccion por comparable</strong><span>Aqui se calcula la depreciacion de cada comparable segun su edad y su estado de conservacion. Con ello se obtiene su CU de construccion y el valor total de edificacion depreciada.</span></div>
                    <div class="dsc-final-table-wrap">
                        <div id="dsc_final_simulation_table"></div>
                    </div>
                </div>
            </details>
            <details class="dsc-final-accordion" open>
                <summary>Paso 2A. Residual del terreno contra valor rector de mercado</summary>
                <div class="dsc-final-accordion-body">
                    <div class="dsc-final-phase"><strong>Paso 2A. Residual del terreno contra valor rector de mercado</strong><span>En esta ruta al valor rector de la muestra se le resta la construccion depreciada del comparable. El saldo unitario queda como primera lectura del terreno.</span></div>
                    <div id="dsc_final_sim_consolidation"></div>
                </div>
            </details>
            <details class="dsc-final-accordion">
                <summary>Paso 2B. Residual del terreno contra valor ajustado propio</summary>
                <div class="dsc-final-accordion-body">
                    <div class="dsc-final-phase"><strong>Paso 2B. Residual del terreno contra valor ajustado propio</strong><span>En esta ruta se toma el valor ajustado del propio comparable y se le resta la construccion depreciada. El saldo unitario queda como segunda lectura del terreno.</span></div>
                    <div id="dsc_final_terrain_subject" class="dsc-context-grid" style="margin-bottom:12px"></div>
                    <div id="dsc_final_terrain_calculator" class="dsc-final-summary" style="margin-bottom:12px"></div>
                    <div id="dsc_final_terrain_kpis" class="dsc-final-sim-kpis" style="margin-bottom:12px"></div>
                    <div class="dsc-final-table-wrap">
                        <div id="dsc_final_terrain_adjustment_table"></div>
                    </div>
                </div>
            </details>
        </div>
    </section>
</div>

<?php $dscHistorialRows = is_array($dscHistorialResumen ?? null) ? $dscHistorialResumen : []; ?>
<?php if ($dscHistorialRows !== []): ?>
<section class="dsc-card" style="margin-top:18px">
    <details class="dsc-final-accordion">
        <summary>Trazabilidad pericial e historial del expediente</summary>
        <div class="dsc-final-accordion-body">
            <div class="dsc-note"><strong>Trazabilidad pericial:</strong> cada guardado con cambios reales genera una version historica en servidor. Este listado muestra las versiones recientes del expediente activo.</div>
            <div class="dsc-table-wrap">
                <table class="dsc-summary-table" style="min-width:760px">
                    <thead>
                        <tr>
                            <th>Version</th>
                            <th>Modulo origen</th>
                            <th>Fecha</th>
                            <th>Usuario</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dscHistorialRows as $hist): ?>
                            <tr>
                                <td><strong><?= e((string)($hist['version_num'] ?? '-')) ?></strong></td>
                                <td><?= e((string)($hist['origen_modulo'] ?? '-')) ?></td>
                                <td><?= e((string)($hist['creado_at'] ?? '-')) ?></td>
                                <td><?= e((string)($hist['usuario_id'] ?? '-')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </details>
</section>
<?php endif; ?>


<script>
// Inicializacion de datos para el modulo DSC (Valuacion por Metodo de Mercado)
window.DSC_DATA = {
  csrfToken: <?= json_encode(token_csrf(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  saveUrl: <?= json_encode(ruta_url('valuatoria-definicion-sujeto-comparables-guardar-borrador'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  comparableUploadUrl: <?= json_encode(ruta_url('valuatoria-avaluos-urbanos-subir-foto-comparable'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  comparableImportUrl: <?= json_encode(ruta_url('valuatoria-avaluos-urbanos-importar-foto-url'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  subjectUploadUrl: <?= json_encode(ruta_url('valuatoria-avaluos-urbanos-subir-foto-sujeto'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  subjectImportUrl: <?= json_encode(ruta_url('valuatoria-avaluos-urbanos-importar-foto-sujeto-url'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  sispacCapitulos: <?= json_encode($sispacCapitulos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  sispacPersonalizados: <?= json_encode($sispacPersonalizados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  sispacGuardarUrl: <?= json_encode(ruta_url('valuatoria-avaluos-urbanos-guardar-sispac-personalizado'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  sispacEliminarUrl: <?= json_encode(ruta_url('valuatoria-avaluos-urbanos-eliminar-sispac-personalizado'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  comparablesMedia: <?= json_encode($dscComparablesMediaServer, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  formulaCatalog: <?= json_encode($catalogoFormulasListado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  avalConsecutivo: <?= json_encode($dscAvaluoActivoConsecutivo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  subtipos: <?= json_encode($subtipos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  vars: <?= json_encode($variablesPorTipologia, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  varsMeta: <?= json_encode($variablesMeta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  attrs: <?= json_encode($atributosSeleccionablesPorTipologia, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  cartagenaBarrios: <?= json_encode($cartagenaBarriosCatalog, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  barriosCatalog: <?= json_encode(array_values($barriosMicrosectores), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  tiposNegocio: <?= json_encode($tiposNegocio, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  destinaciones: <?= json_encode($destinaciones, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  fuentesComparables: <?= json_encode($fuentesComparables, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  ciudadesComparables: <?= json_encode($municipiosDistritos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  comparablesSeed: <?= json_encode(array_values($comparablesSeed), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  listConsecutivosUrl: <?= json_encode(ruta_url('valuatoria-definicion-sujeto-comparables-listar-consecutivos'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  cargarConsecutivoUrl: <?= json_encode(ruta_url('valuatoria-definicion-sujeto-comparables-cargar-consecutivo'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
  eliminarConsecutivoUrl: <?= json_encode(ruta_url('valuatoria-definicion-sujeto-comparables-eliminar-consecutivo'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
};
</script>
<script src="assets/js/valuatoria-dsc.js?v=<?= time() ?>"></script>

<script>
(function(){
  const DSC_TIPOLOGIAS_IGAC = [
    {n:1, denominacion:'Casa', descripcion:'Construccion unifamiliar o bifamiliar destinada a vivienda, generalmente adosada, independiente o en conjunto cerrado.', especificaciones:'Mamposteria estructural o confinada, cubierta en teja de barro/losa, acabados acorde al estrato socioeconomico, areas verdes y patio. Instalaciones hidrosanitarias y electricas basicas o medias.', icono:'bi-house-door', imgClass:'casa', vidaUtil:70, unidad:'m2'},
    {n:2, denominacion:'Apartamento', descripcion:'Unidad de vivienda privada dentro de una edificacion multifamiliar, con acceso a areas comunes y servicios compartidos.', especificaciones:'Muros divisorios en mamposteria o concreto, ascensores segun numero de pisos, porteria, salon comunal, parqueaderos comunes, shut de basuras, red contraincendios.', icono:'bi-building', imgClass:'apartamento', vidaUtil:70, unidad:'m2'},
    {n:3, denominacion:'Local comercial', descripcion:'Unidad comercial ubicada generalmente en planta baja de edificacion mixta, en centro comercial o en corredor urbano.', especificaciones:'Fachada con vitrina, pisos de alto trafico (baldosa/granito), instalaciones electricas reforzadas, mezzanine opcional, bano interno, ducteria para aire acondicionado o extraccion.', icono:'bi-shop', imgClass:'local', vidaUtil:50, unidad:'m2'},
    {n:4, denominacion:'Oficina', descripcion:'Unidad administrativa o de servicios profesionales ubicada en edificio corporativo, centro empresarial o piso mixto.', especificaciones:'Divisiones modulares, piso tecnico elevado, cableado estructurado, ducteria para aire acondicionado central, iluminacion LED, red de datos y CCTV, accesibilidad universal.', icono:'bi-briefcase', imgClass:'oficina', vidaUtil:60, unidad:'m2'},
    {n:5, denominacion:'Bodega', descripcion:'Construccion industrial destinada a almacenamiento, logistica o produccion liviana, generalmente en zona industrial o corredor logistico.', especificaciones:'Muros en concreto o estructura metalica, piso reforzado de alta resistencia (4.000+ psi), cubierta industrial a gran altura, portones de carga, muelles opcionales, red electrica trifasica, sistema contra incendio.', icono:'bi-box-seam', imgClass:'bodega', vidaUtil:50, unidad:'m2'},
    {n:6, denominacion:'Consultorio', descripcion:'Unidad de atencion medica o de salud ambulatoria, puede estar anexa a una clinica u operar de forma independiente.', especificaciones:'Pisos y paredes en acabados sanitarios faciles de limpiar, lavamanos clinico, instalaciones electricas con UPS, red de gases medicinales opcional, ventilacion con filtros HEPA, accesibilidad para personas con movilidad reducida.', icono:'bi-heart-pulse', imgClass:'consultorio', vidaUtil:60, unidad:'m2'},
    {n:7, denominacion:'Lote (sin construccion)', descripcion:'Predio urbano o rural sin construccion destinada, susceptible de futura edificacion o uso productivo.', especificaciones:'Terreno con o sin mejoras (cerramiento, placa base, accesos), disponibilidad de servicios publicos, topografia variable, uso definido por POT/EOT municipal.', icono:'bi-map', imgClass:'lote', vidaUtil:'Ilimitada', unidad:'m2'}
  ];

  function escapeHtmlTip(value){
    return String(value == null ? '' : value)
      .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
  }

  function fmtFechaCortaTip(iso){
    if(!iso) return '';
    try{
      const d = new Date(iso);
      if(isNaN(d.getTime())) return iso;
      const dd = String(d.getDate()).padStart(2,'0');
      const mm = String(d.getMonth()+1).padStart(2,'0');
      const yy = d.getFullYear();
      const hh = String(d.getHours()).padStart(2,'0');
      const mi = String(d.getMinutes()).padStart(2,'0');
      return dd + '/' + mm + '/' + yy + ' ' + hh + ':' + mi;
    }catch(_){ return iso; }
  }

  function getTipologiaValorV2(n){
    if(typeof dscServerSavedPayload === 'undefined' || !dscServerSavedPayload) return {valor:'', fecha:''};
    const key='tipologia_valor_' + n;
    const v = dscServerSavedPayload[key];
    if(v && typeof v === 'object') return {valor: String(v.valor||''), fecha: String(v.fecha||'')};
    return {valor:'', fecha:''};
  }

  function setTipologiaValorV2(n, valor, fecha){
    if(typeof dscServerSavedPayload === 'undefined') return;
    const key='tipologia_valor_' + n;
    dscServerSavedPayload[key] = {valor: String(valor), fecha: String(fecha)};
  }

  function dscRenderTipologiasV2(filterText){
    try{
      const body=document.getElementById('dsc_tipologias_body');
      if(!body){ console.warn('[DSC-V2] body no encontrado'); return; }
      const q = String(filterText || '').toLowerCase().trim();
      const matches = DSC_TIPOLOGIAS_IGAC.filter(function(t){
        if(!q) return true;
        return String(t.denominacion).toLowerCase().indexOf(q) >= 0
          || String(t.descripcion).toLowerCase().indexOf(q) >= 0
          || String(t.especificaciones).toLowerCase().indexOf(q) >= 0;
      });
      let html = '';
      matches.forEach(function(t){
        const stored = getTipologiaValorV2(t.n);
        const hasValor = stored.valor !== '';
        const valueCell = hasValor
          ? '<div style="display:flex;flex-direction:column;gap:4px;align-items:flex-start">'
            + '<strong style="color:#15803d;font-size:1rem">' + escapeHtmlTip(stored.valor) + '</strong>'
            + '<button type="button" data-tipologia-edit="' + t.n + '" class="dsc-btn-secondary" style="font-size:.72rem;padding:4px 10px;font-weight:700">Editar valor</button>'
            + '</div>'
          : '<input type="number" step="0.01" min="0" data-tipologia-input="' + t.n + '" value="" placeholder="Digite el valor..." style="width:100%;border:1px solid #cbd5e1;border-radius:6px;padding:6px 10px;font-size:.85rem;background:#fff">';
        const fechaCell = hasValor
          ? '<div style="display:flex;flex-direction:column;gap:2px"><span>' + escapeHtmlTip(fmtFechaCortaTip(stored.fecha)) + '</span><small style="color:#64748b">Actualizado</small></div>'
          : '<span style="color:#94a3b8">— sin actualizar —</span>';
        html += '<tr data-tipologia-row="' + t.n + '">'
          + '<td style="text-align:center;font-weight:800;color:#1e3a8a">' + t.n + '</td>'
          + '<td><strong>' + escapeHtmlTip(t.denominacion) + '</strong></td>'
          + '<td style="font-size:.82rem;color:#334155">' + escapeHtmlTip(t.descripcion) + '</td>'
          + '<td style="font-size:.82rem;color:#334155">' + escapeHtmlTip(t.especificaciones) + '</td>'
          + '<td style="text-align:center"><div class="dsc-tipo-img ' + t.imgClass + '"><i class="bi ' + t.icono + '"></i></div><small style="display:block;margin-top:4px;color:#64748b;font-size:.7rem">' + escapeHtmlTip(t.denominacion) + '</small></td>'
          + '<td style="text-align:center;font-weight:700;color:#1e3a8a">' + escapeHtmlTip(String(t.vidaUtil)) + '</td>'
          + '<td style="text-align:center;font-weight:700;color:#1e40af">' + escapeHtmlTip(t.unidad) + '</td>'
          + '<td>' + valueCell + '</td>'
          + '<td>' + fechaCell + '</td>'
          + '</tr>';
      });
      body.innerHTML = html;
      const cnt=document.getElementById('dsc_tipologias_count');
      if(cnt) cnt.textContent = 'Mostrando ' + matches.length + ' de ' + DSC_TIPOLOGIAS_IGAC.length + ' tipologias';
      const empty=document.getElementById('dsc_tipologias_empty');
      if(empty) empty.style.display = matches.length === 0 ? 'block' : 'none';
    }catch(err){
      console.error('[DSC-V2] error en dscRenderTipologiasV2', err);
    }
  }

  function dscBindTipologiasV2(){
    try{
      const search=document.getElementById('dsc_tipologias_search');
      const body=document.getElementById('dsc_tipologias_body');
      const clear=document.getElementById('dsc_tipologias_search_clear');
      if(!search || !body) return;
      if(search.dataset.boundV2 !== '1'){
        search.dataset.boundV2 = '1';
        search.addEventListener('input', function(){ dscRenderTipologiasV2(search.value); });
      }
      if(clear && clear.dataset.boundV2 !== '1'){
        clear.dataset.boundV2 = '1';
        clear.addEventListener('click', function(){
          search.value = '';
          dscRenderTipologiasV2('');
          search.focus();
        });
      }
      if(body.dataset.boundV2 !== '1'){
        body.dataset.boundV2 = '1';
        body.addEventListener('input', function(e){
          const inp = e.target.closest('[data-tipologia-input]');
          if(!inp) return;
          const n = parseInt(inp.getAttribute('data-tipologia-input'), 10);
          const val = inp.value.trim();
          if(val !== '' && parseFloat(val) >= 0){
            const now = new Date().toISOString();
            setTipologiaValorV2(n, val, now);
            if(typeof scheduleDscSave === 'function') scheduleDscSave();
            dscRenderTipologiasV2(search.value);
          }
        });
        body.addEventListener('click', function(e){
          const btn = e.target.closest('[data-tipologia-edit]');
          if(!btn) return;
          const n = parseInt(btn.getAttribute('data-tipologia-edit'), 10);
          const stored = getTipologiaValorV2(n);
          const newVal = prompt('Editar valor para tipologia #' + n + ' (' + DSC_TIPOLOGIAS_IGAC[n-1].denominacion + '). Actual: "' + (stored.valor||'(vacio)') + '"', stored.valor);
          if(newVal === null) return;
          const trimmed = newVal.trim();
          if(trimmed === ''){ setTipologiaValorV2(n, '', ''); }
          else { setTipologiaValorV2(n, trimmed, new Date().toISOString()); }
          if(typeof scheduleDscSave === 'function') scheduleDscSave();
          dscRenderTipologiasV2(search.value);
        });
      }
      dscRenderTipologiasV2(search.value);
    }catch(err){
      console.error('[DSC-V2] error en dscBindTipologiasV2', err);
    }
  }

  function dscInitTipologiasV2(){
    dscBindTipologiasV2();
  }

  if(document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', dscInitTipologiasV2);
  }else{
    dscInitTipologiasV2();
  }
  setTimeout(dscInitTipologiasV2, 500);
  setTimeout(dscInitTipologiasV2, 1500);

  window.dscInitTipologiasV2 = dscInitTipologiasV2;
  window.dscRenderTipologiasV2 = dscRenderTipologiasV2;
  console.log('[DSC-V2] script de tipologias cargado');
})();
</script>




