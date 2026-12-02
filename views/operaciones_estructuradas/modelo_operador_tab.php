<?php
$modeloOperador = is_array($modeloOperador ?? null) ? $modeloOperador : [];
$modeloOperadorEscenarios = is_array($modeloOperadorEscenarios ?? null) ? $modeloOperadorEscenarios : [];
$modeloOperadorHistorial = is_array($modeloOperadorHistorial ?? null) ? $modeloOperadorHistorial : [];
$unidadesCapacidadOperador = is_array($unidadesCapacidadOperador ?? null) ? $unidadesCapacidadOperador : [];
$alcancesTarifaOperador = is_array($alcancesTarifaOperador ?? null) ? $alcancesTarifaOperador : [];
$nivelesConfianzaOperador = is_array($nivelesConfianzaOperador ?? null) ? $nivelesConfianzaOperador : [];
$estadosValidacionOperador = is_array($estadosValidacionOperador ?? null) ? $estadosValidacionOperador : [];

$valorModelo = static function (array $data, string $campo): string {
    return e((string)number_format((float)($data[$campo] ?? 0), 2, '.', ''));
};
$valorEntero = static function (array $data, string $campo): string {
    return e((string)((int)($data[$campo] ?? 0)));
};
$tooltipModelo = static function (string $texto): string {
    return ' <i class="bi bi-info-circle text-primary" role="button" tabindex="0" data-bs-toggle="tooltip" data-bs-placement="top" title="' . e($texto) . '"></i>';
};
$fmtPorcentaje = static fn(mixed $valor): string => number_format((float)$valor * 100, 1, ',', '.') . '%';
$moneyInput = static function (string $name, array $data, string $campo, string $class = '') use ($valorModelo): string {
    return '<div class="input-group input-group-sm"><span class="input-group-text">$</span><input class="form-control text-end ' . e($class) . '" type="number" step="0.01" min="0" name="' . e($name) . '" value="' . $valorModelo($data, $campo) . '"></div>';
};
$percentInput = static function (string $name, array $data, string $campo, string $class = '') use ($valorModelo): string {
    return '<div class="input-group"><input class="form-control text-end ' . e($class) . '" type="number" step="0.01" min="0" max="100" name="' . e($name) . '" value="' . $valorModelo($data, $campo) . '"><span class="input-group-text">%</span></div>';
};
?>

<section class="alert alert-info border-0 shadow-sm">
    <strong>Confidencialidad:</strong>
    Este modulo admite cifras agregadas, rangos y estimaciones. Su finalidad es evaluar sensibilidad y capacidad economica sin solicitar informacion contable detallada ni revelar secretos empresariales del operador.
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const setField = function (name, value) {
        const element = document.querySelector(`[name="${name}"]`);
        if (element) element.value = String(value);
    };
    document.getElementById('btn_modelo_operador_ejemplo')?.addEventListener('click', function () {
        setField('unidad_capacidad', 'residentes');
        setField('capacidad_instalada', 12);
        setField('capacidad_habilitada', 10);
        setField('ocupacion_inicial', 40);
        setField('meses_estabilizacion', 8);
        setField('tarifa_minima', 3000000);
        setField('tarifa_probable', 3500000);
        setField('tarifa_maxima', 4000000);
        setField('ocupacion_minima', 65);
        setField('ocupacion_probable', 80);
        setField('ocupacion_maxima', 95);
        setField('otros_ingresos_mensuales_minimos', 500000);
        setField('otros_ingresos_mensuales_probables', 1200000);
        setField('otros_ingresos_mensuales_maximos', 2500000);
        setField('costo_variable_unitario_minimo', 1100000);
        setField('costo_variable_unitario_probable', 1300000);
        setField('costo_variable_unitario_maximo', 1500000);
        setField('costos_fijos_mensuales_minimos', 7000000);
        setField('costos_fijos_mensuales_probables', 8500000);
        setField('costos_fijos_mensuales_maximos', 10000000);
        setField('margen_minimo_operador', 12);
        setField('utilidad_minima_mensual', 3000000);
        setField('canon_maximo_declarado', 6000000);
        setField('alcance_tarifa', 'servicios_basicos');
        setField('fuente_informacion', 'Ejemplo de prueba geriatrico');
        setField('nivel_confianza', 'medio');
        setField('estado_validacion', 'estimado');
    });
});
</script>

<section class="row g-3 mb-4">
    <?php foreach ($modeloOperadorEscenarios as $escenario): ?>
        <?php $completo = !empty($escenario['completo']); ?>
        <div class="col-lg-4">
            <div class="card border-<?= e((string)($escenario['semaforo'] ?? 'secondary')) ?> shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <h3 class="h6 mb-0"><?= e((string)($escenario['nombre'] ?? 'Escenario')) ?></h3>
                        <span class="badge text-bg-<?= e((string)($escenario['semaforo'] ?? 'secondary')) ?>"><?= $completo ? e((string)($escenario['estado'] ?? 'Calculado')) : 'Incompleto' ?></span>
                    </div>
                    <?php if (!$completo): ?>
                        <p class="text-secondary mb-0"><?= e((string)($escenario['interpretacion'] ?? 'Informacion incompleta.')) ?></p>
                    <?php else: ?>
                        <div class="small text-secondary mb-2"><?= e((string)($escenario['mensaje'] ?? '')) ?></div>
                        <div class="row g-2 small">
                            <div class="col-6"><span class="text-secondary d-block">Unidades ocupadas</span><strong><?= e(number_format((float)$escenario['unidades_ocupadas'], 2, ',', '.')) ?></strong></div>
                            <div class="col-6"><span class="text-secondary d-block">Ingresos mensuales</span><strong><?= e($fmtMoneda($escenario['ingresos_totales'])) ?></strong></div>
                            <div class="col-6"><span class="text-secondary d-block">Costos variables</span><strong><?= e($fmtMoneda($escenario['costos_variables'])) ?></strong></div>
                            <div class="col-6"><span class="text-secondary d-block">Costos fijos</span><strong><?= e($fmtMoneda($escenario['costos_fijos'])) ?></strong></div>
                            <div class="col-6"><span class="text-secondary d-block">EBITDA antes canon</span><strong><?= e($fmtMoneda($escenario['ebitda_antes_canon'])) ?></strong></div>
                            <div class="col-6"><span class="text-secondary d-block">Margen EBITDA</span><strong><?= e($fmtPorcentaje($escenario['margen_ebitda'])) ?></strong></div>
                            <div class="col-6"><span class="text-secondary d-block">Reserva minima</span><strong><?= e($fmtMoneda($escenario['reserva_minima_operador'])) ?></strong></div>
                            <div class="col-6"><span class="text-secondary d-block">Canon sostenible</span><strong><?= e($fmtMoneda($escenario['canon_sostenible'])) ?></strong></div>
                            <div class="col-6"><span class="text-secondary d-block">Canon declarado</span><strong><?= e($fmtMoneda($escenario['canon_maximo_declarado'])) ?></strong></div>
                            <div class="col-6"><span class="text-secondary d-block">Diferencia</span><strong><?= e($fmtMoneda($escenario['diferencia_canon_declarado'])) ?></strong></div>
                            <div class="col-12"><span class="text-secondary d-block">Estado</span><strong><?= e((string)($escenario['estado'] ?? '')) ?></strong></div>
                        </div>
                        <div class="alert alert-light border mt-3 mb-0 small"><?= e((string)($escenario['interpretacion'] ?? '')) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</section>

<form method="post" action="<?= e(ruta_url('operaciones-estructuradas-modelo-operador-guardar')) ?>" class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <?= input_csrf() ?>
        <input type="hidden" name="operacion_id" value="<?= e((string)$id) ?>">

        <h3 class="h6 mb-3">Modalidad de informacion</h3>
        <div class="d-flex justify-content-end mb-3">
            <button class="btn btn-outline-secondary btn-sm" type="button" id="btn_modelo_operador_ejemplo">Cargar ejemplo geriatrico</button>
        </div>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="border rounded p-3 h-100 bg-light">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" checked disabled>
                        <label class="form-check-label fw-semibold">Modo resumido</label>
                    </div>
                    <div class="small text-secondary">Desarrollado en esta parte. Usa rangos agregados sin pedir detalle confidencial.</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="border rounded p-3 h-100">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" disabled>
                        <label class="form-check-label fw-semibold">Modo detallado opcional</label>
                    </div>
                    <div class="small text-secondary">Proximamente. No se desarrolla todavia.</div>
                </div>
            </div>
        </div>

        <h3 class="h6 mb-3">A. Capacidad y estabilizacion</h3>
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="form-label">Unidad de capacidad<?= $tooltipModelo('Unidad fisica para medir el negocio: residentes, camas, habitaciones, consultas, pacientes, cupos u otra. En geriatrico suele usarse residentes o camas.') ?></label>
                <?php $unidadSel = (string)($modeloOperador['unidad_capacidad'] ?? 'residentes'); ?>
                <select class="form-select" name="unidad_capacidad">
                    <?php foreach ($unidadesCapacidadOperador as $codigo => $etiqueta): ?>
                        <option value="<?= e((string)$codigo) ?>" <?= (string)$codigo === $unidadSel ? 'selected' : '' ?>><?= e((string)$etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4"><label class="form-label">Capacidad instalada<?= $tooltipModelo('Capacidad fisica total del inmueble o negocio cuando este completamente disponible.') ?></label><input class="form-control" type="number" step="0.01" min="0" name="capacidad_instalada" value="<?= $valorModelo($modeloOperador, 'capacidad_instalada') ?>"></div>
            <div class="col-md-4"><label class="form-label">Capacidad habilitada para operacion<?= $tooltipModelo('Capacidad que realmente puede operar con permisos, personal y condiciones listas. No puede superar la capacidad instalada fisica.') ?></label><input class="form-control" type="number" step="0.01" min="0" name="capacidad_habilitada" value="<?= $valorModelo($modeloOperador, 'capacidad_habilitada') ?>"></div>
            <div class="col-md-4"><label class="form-label">Ocupacion inicial (%)<?= $tooltipModelo('Ocupacion esperada al inicio de la operacion. Normalmente es menor a la ocupacion estabilizada probable.') ?></label><?= $percentInput('ocupacion_inicial', $modeloOperador, 'ocupacion_inicial') ?></div>
            <div class="col-md-4"><label class="form-label">Meses para estabilizacion<?= $tooltipModelo('Tiempo estimado para que el negocio alcance su ocupacion estabilizada. Debe ser mayor o igual a cero.') ?></label><input class="form-control" type="number" step="1" min="0" name="meses_estabilizacion" value="<?= $valorEntero($modeloOperador, 'meses_estabilizacion') ?>"></div>
        </div>
        <div class="alert alert-light border small">La Parte 4 evalua el negocio estabilizado. La ocupacion inicial sirve para flujos de primeros meses; la ocupacion estabilizada mide la operacion madura. El crecimiento mensual se desarrollara mas adelante.</div>

        <h3 class="h6 mb-3">B. Rangos de mercado</h3>
        <div class="alert alert-light border">Puede ingresar rangos agregados. No es necesario revelar proveedores, salarios individuales ni informacion reservada del negocio.</div>
        <div class="table-responsive mb-4">
            <table class="table table-sm table-bordered align-middle">
                <thead class="table-light"><tr><th>Variable</th><th class="text-end">Minimo</th><th class="text-end">Probable</th><th class="text-end">Maximo</th></tr></thead>
                <tbody>
                <tr>
                    <th>Tarifa mensual por unidad<?= $tooltipModelo('Ingreso mensual esperado por cada unidad ocupada. Ejemplo: $3.000.000 / $3.500.000 / $4.000.000.') ?></th>
                    <td><?= $moneyInput('tarifa_minima', $modeloOperador, 'tarifa_minima') ?></td>
                    <td><?= $moneyInput('tarifa_probable', $modeloOperador, 'tarifa_probable') ?></td>
                    <td><?= $moneyInput('tarifa_maxima', $modeloOperador, 'tarifa_maxima') ?></td>
                </tr>
                <tr>
                    <th>Ocupacion estabilizada (%)<?= $tooltipModelo('Porcentaje de capacidad habilitada que se espera ocupar en cada escenario. Debe estar entre 0% y 100%.') ?></th>
                    <td><?= $percentInput('ocupacion_minima', $modeloOperador, 'ocupacion_minima') ?></td>
                    <td><?= $percentInput('ocupacion_probable', $modeloOperador, 'ocupacion_probable') ?></td>
                    <td><?= $percentInput('ocupacion_maxima', $modeloOperador, 'ocupacion_maxima') ?></td>
                </tr>
                <tr>
                    <th>Otros ingresos mensuales<?= $tooltipModelo('Ingresos complementarios mensuales por escenario. Si la tarifa ya incluye todos los servicios, evita duplicarlos aqui.') ?></th>
                    <td><?= $moneyInput('otros_ingresos_mensuales_minimos', $modeloOperador, 'otros_ingresos_mensuales_minimos') ?></td>
                    <td><?= $moneyInput('otros_ingresos_mensuales_probables', $modeloOperador, 'otros_ingresos_mensuales_probables') ?></td>
                    <td><?= $moneyInput('otros_ingresos_mensuales_maximos', $modeloOperador, 'otros_ingresos_mensuales_maximos') ?></td>
                </tr>
                <tr>
                    <th>Costo variable por unidad<?= $tooltipModelo('Costo operativo variable agregado por unidad ocupada. No requiere revelar proveedores ni detalle de nomina.') ?></th>
                    <td><?= $moneyInput('costo_variable_unitario_minimo', $modeloOperador, 'costo_variable_unitario_minimo') ?></td>
                    <td><?= $moneyInput('costo_variable_unitario_probable', $modeloOperador, 'costo_variable_unitario_probable') ?></td>
                    <td><?= $moneyInput('costo_variable_unitario_maximo', $modeloOperador, 'costo_variable_unitario_maximo') ?></td>
                </tr>
                <tr>
                    <th>Costos fijos mensuales<?= $tooltipModelo('Costos operativos fijos agregados mensuales antes de pagar canon. No incluye arriendo/canon en esta etapa.') ?></th>
                    <td><?= $moneyInput('costos_fijos_mensuales_minimos', $modeloOperador, 'costos_fijos_mensuales_minimos') ?></td>
                    <td><?= $moneyInput('costos_fijos_mensuales_probables', $modeloOperador, 'costos_fijos_mensuales_probables') ?></td>
                    <td><?= $moneyInput('costos_fijos_mensuales_maximos', $modeloOperador, 'costos_fijos_mensuales_maximos') ?></td>
                </tr>
                </tbody>
            </table>
        </div>

        <h3 class="h6 mb-3">C. Informacion complementaria</h3>
        <div class="row g-3 mb-4">
            <div class="col-md-4"><label class="form-label">Margen minimo operador (%)<?= $tooltipModelo('Margen minimo de seguridad que el operador quiere conservar sobre ingresos totales antes de aceptar un canon.') ?></label><?= $percentInput('margen_minimo_operador', $modeloOperador, 'margen_minimo_operador') ?></div>
            <div class="col-md-4"><label class="form-label">Utilidad minima mensual<?= $tooltipModelo('Valor minimo mensual que el operador requiere conservar. La reserva minima usa el mayor entre este valor y el margen minimo sobre ingresos.') ?></label><div class="input-group"><span class="input-group-text">$</span><input class="form-control text-end" type="number" step="0.01" min="0" name="utilidad_minima_mensual" value="<?= $valorModelo($modeloOperador, 'utilidad_minima_mensual') ?>"></div></div>
            <div class="col-md-4"><label class="form-label">Canon maximo declarado<?= $tooltipModelo('Canon maximo declarado por el operador. Es informativo y se compara contra el canon sostenible; no se usa para calcular aporte recuperable aun.') ?></label><div class="input-group"><span class="input-group-text">$</span><input class="form-control text-end" type="number" step="0.01" min="0" name="canon_maximo_declarado" value="<?= $valorModelo($modeloOperador, 'canon_maximo_declarado') ?>"></div></div>
            <div class="col-md-4">
                <label class="form-label">Alcance de la tarifa<?= $tooltipModelo('Define si la tarifa principal ya incluye servicios adicionales. Evita duplicar ingresos en otros ingresos mensuales.') ?></label>
                <?php $alcanceSel = (string)($modeloOperador['alcance_tarifa'] ?? 'servicios_basicos'); ?>
                <select class="form-select" name="alcance_tarifa">
                    <?php foreach ($alcancesTarifaOperador as $codigo => $etiqueta): ?>
                        <option value="<?= e((string)$codigo) ?>" <?= (string)$codigo === $alcanceSel ? 'selected' : '' ?>><?= e((string)$etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4"><label class="form-label">Fuente de informacion<?= $tooltipModelo('Origen de los datos: entrevista, benchmark, cotizacion, mercado, declaracion del operador o soporte agregado.') ?></label><input class="form-control" name="fuente_informacion" value="<?= e((string)($modeloOperador['fuente_informacion'] ?? '')) ?>"></div>
            <div class="col-md-4">
                <label class="form-label">Nivel de confianza<?= $tooltipModelo('Calidad general de la informacion suministrada: bajo, medio o alto. No cambia formulas, pero orienta criterio del analista.') ?></label>
                <?php $confianzaSel = (string)($modeloOperador['nivel_confianza'] ?? 'medio'); ?>
                <select class="form-select" name="nivel_confianza">
                    <?php foreach ($nivelesConfianzaOperador as $codigo => $etiqueta): ?>
                        <option value="<?= e((string)$codigo) ?>" <?= (string)$codigo === $confianzaSel ? 'selected' : '' ?>><?= e((string)$etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4"><label class="form-label">Fecha de corte<?= $tooltipModelo('Fecha a la que corresponden tarifas, ocupaciones, costos y supuestos del modelo.') ?></label><input class="form-control" type="date" name="fecha_corte" value="<?= e((string)($modeloOperador['fecha_corte'] ?? date('Y-m-d'))) ?>"></div>
            <div class="col-md-4">
                <label class="form-label">Estado de validacion<?= $tooltipModelo('Nivel de validacion: estimado, declarado, soportado o validado.') ?></label>
                <?php $estadoSel = (string)($modeloOperador['estado_validacion'] ?? 'estimado'); ?>
                <select class="form-select" name="estado_validacion">
                    <?php foreach ($estadosValidacionOperador as $codigo => $etiqueta): ?>
                        <option value="<?= e((string)$codigo) ?>" <?= (string)$codigo === $estadoSel ? 'selected' : '' ?>><?= e((string)$etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4"><label class="form-label">Motivo del cambio<?= $tooltipModelo('Explica cambios relevantes para guardar trazabilidad en historial.') ?></label><input class="form-control" name="motivo_historial" placeholder="Ej: entrevista operador, benchmark actualizado"></div>
            <div class="col-12"><label class="form-label">Observaciones<?= $tooltipModelo('Notas sobre supuestos, sensibilidad, fuentes pendientes o advertencias del analista.') ?></label><textarea class="form-control" name="observaciones" rows="3"><?= e((string)($modeloOperador['observaciones'] ?? '')) ?></textarea></div>
        </div>

        <div class="alert alert-light border small">
            <strong>Formulas:</strong> unidades ocupadas = capacidad habilitada x ocupacion; ingresos totales = ingresos principales + otros ingresos; EBITDA antes de canon = ingresos totales - costos operativos; reserva minima = MAX(utilidad minima, ingresos x margen minimo); canon sostenible = MAX(0, EBITDA - reserva minima).
        </div>
        <div class="alert alert-warning small">
            El canon declarado es una manifestacion de la contraparte. El canon sostenible se calcula con base en capacidad, ingresos, costos y margen minimo; no se fuerza por el canon declarado.
        </div>

        <div class="d-flex justify-content-end">
            <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle"></i> Guardar modelo del operador</button>
        </div>
    </div>
</form>

<section class="card shadow-sm border-0">
    <div class="card-body">
        <h3 class="h6 mb-3">Historial basico</h3>
        <?php if ($modeloOperadorHistorial === []): ?>
            <div class="alert alert-secondary mb-0">Aun no hay cambios registrados en el modelo del operador.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead><tr><th>Fecha</th><th>Campo</th><th>Valor anterior</th><th>Valor nuevo</th><th>Motivo</th></tr></thead>
                    <tbody>
                    <?php foreach ($modeloOperadorHistorial as $historial): ?>
                        <tr>
                            <td><?= e(fecha_legible($historial['created_at'] ?? null)) ?></td>
                            <td><code><?= e((string)($historial['campo_modificado'] ?? '')) ?></code></td>
                            <td><?= e((string)($historial['valor_anterior'] ?? '')) ?></td>
                            <td><?= e((string)($historial['valor_nuevo'] ?? '')) ?></td>
                            <td><?= e((string)($historial['motivo'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
