<?php
$brecha = (float)($financiacion['brecha_financiacion'] ?? 0);
$costoPendiente = (float)($financiacion['costo_pendiente_ejecutar'] ?? 0);
$fuenteInformacionFinanciacion = trim((string)($financiacion['fuente_informacion'] ?? ''));
$origenBrecha = $fuenteInformacionFinanciacion !== '' ? $fuenteInformacionFinanciacion : 'Registro de financiacion';
$presupuestoProyectoIncompleto = !empty($financiacionProyecto['presupuesto_incompleto']);
$origenCostoProyecto = (string)($financiacionProyecto['costo_total_origen'] ?? 'Ficha base relacionada');
$costoTotalProyectoRegistrado = (float)($financiacionProyecto['costo_total_registrado'] ?? 0);
$sumaComponentesProyecto = (float)($financiacionProyecto['costos_componentes_total'] ?? 0);
$semaforoClase = 'secondary';
$semaforoTexto = 'Informacion incompleta';
if ($costoPendiente > 0) {
    if ($brecha > 0) {
        $semaforoClase = 'danger';
        $semaforoTexto = 'Faltan recursos';
    } elseif (abs($brecha) < 0.01) {
        $semaforoClase = 'success';
        $semaforoTexto = 'Financiacion cubierta';
    } else {
        $semaforoClase = 'primary';
        $semaforoTexto = 'Existe excedente';
    }
}
$valorFinanciacion = static function (array $data, string $campo): string {
    $compatibles = [
        'costos_ejecutados' => 'costos_ya_ejecutados',
        'otras_fuentes_monetarias' => 'otras_fuentes',
    ];
    if (!array_key_exists($campo, $data) && isset($compatibles[$campo])) {
        $campo = $compatibles[$campo];
    }
    return e((string)number_format((float)($data[$campo] ?? 0), 2, '.', ''));
};
$tooltip = static function (string $texto): string {
    return ' <i class="bi bi-info-circle text-primary" role="button" tabindex="0" data-bs-toggle="tooltip" data-bs-placement="top" title="' . e($texto) . '"></i>';
};
?>

<section class="row g-3 mb-4">
    <div class="col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-secondary small">Costo pendiente</div>
                <div class="h5 mb-0"><?= e($fmtMoneda($costoPendiente)) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-secondary small">Fuentes confirmadas</div>
                <div class="h5 mb-0"><?= e($fmtMoneda($totalFuentesConfirmadas)) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="card border-<?= e($semaforoClase) ?> shadow-sm h-100">
            <div class="card-body">
                <div class="text-secondary small">Brecha</div>
                <div class="h5 mb-1 text-<?= e($semaforoClase) ?>"><?= e($fmtMoneda($brecha)) ?></div>
                <span class="badge text-bg-<?= e($semaforoClase) ?>"><?= e($semaforoTexto) ?></span>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="text-secondary small">Capital disponible operador</div><div class="h5 mb-0"><?= e($fmtMoneda($financiacion['capital_disponible_operador'] ?? 0)) ?></div></div></div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="text-secondary small">Aporte operador ofrecido</div><div class="h5 mb-0"><?= e($fmtMoneda($financiacion['aporte_operador_ofrecido'] ?? 0)) ?></div></div></div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="text-secondary small">Aporte operador aprobado</div><div class="h5 mb-0"><?= e($fmtMoneda($financiacion['aporte_operador_aprobado'] ?? 0)) ?></div></div></div>
    </div>
</section>

<div class="alert alert-light border mb-4">
    <strong>Origen de la brecha:</strong>
    <?= e($fmtMoneda($costoPendiente)) ?> de costo pendiente
    - <?= e($fmtMoneda($totalFuentesConfirmadas)) ?> de fuentes monetarias confirmadas
    = <?= e($fmtMoneda($brecha)) ?>.
    <span class="text-secondary">Fuente: <?= e($origenBrecha) ?>. El valor del lote no se suma como caja.</span>
</div>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <h3 class="h6 mb-1">A. Informacion del activo base</h3>
                <p class="text-secondary mb-0">Consulta de solo lectura. No se duplican costos detallados de la ficha base.</p>
            </div>
            <form method="post" action="<?= e(ruta_url('operaciones-estructuradas-financiacion-actualizar-proyecto')) ?>">
                <?= input_csrf() ?>
                <input type="hidden" name="operacion_id" value="<?= e((string)$id) ?>">
                <button class="btn btn-outline-primary" type="submit"><i class="bi bi-arrow-clockwise"></i> Actualizar desde ficha base</button>
            </form>
        </div>
        <?php if (empty($financiacionProyecto['tiene_presupuesto'])): ?>
            <div class="alert alert-warning">La ficha base aun no tiene presupuesto completo. Puede utilizar valores preliminares y actualizarlos posteriormente.</div>
        <?php endif; ?>
        <?php if ($presupuestoProyectoIncompleto): ?>
            <div class="alert alert-warning">
                <strong>Diagnostico del costo:</strong>
                el valor <?= e($fmtMoneda($costoTotalProyectoRegistrado)) ?> viene del campo tecnico <code>proyectos.costo_total_proyecto</code>.
                La suma de componentes del presupuesto es <?= e($fmtMoneda($sumaComponentesProyecto)) ?>.
                Si no corresponde, corrige los costos del proyecto o usa la suma de componentes en la necesidad financiera.
            </div>
        <?php endif; ?>
        <div class="row g-3">
            <div class="col-md-4"><strong>Nombre de la ficha base</strong><div><?= e((string)($financiacionProyecto['nombre'] ?? '')) ?></div></div>
            <div class="col-md-2"><strong>Tipo de ficha</strong><div><?= e((string)($financiacionProyecto['tipo_proyecto'] ?? '')) ?></div></div>
            <div class="col-md-2"><strong>Estado</strong><div><?= e((string)($financiacionProyecto['estado'] ?? '')) ?></div></div>
            <div class="col-md-4"><strong>Ultima actualizacion</strong><div><?= e(fecha_legible($financiacionProyecto['updated_at'] ?? null)) ?></div></div>
            <div class="col-md-3"><strong>Costo total registrado<?= $tooltip('Valor consolidado que viene de la ficha base. No se capturan aqui los rubros detallados; para detalle use las secciones de la ficha.') ?></strong><div><?= e($fmtMoneda($financiacionProyecto['costo_total_registrado'] ?? 0)) ?></div><div class="small text-secondary">Origen: <?= e($origenCostoProyecto) ?> (<code>proyectos.costo_total_proyecto</code>)</div></div>
            <div class="col-md-2"><strong>Costos directos<?= $tooltip('Costos fisicos, mejoras, adecuaciones u obra si aplica. Solo lectura en esta pestaña.') ?></strong><div><?= e($fmtMoneda($financiacionProyecto['costos_directos'] ?? 0)) ?></div></div>
            <div class="col-md-2"><strong>Costos indirectos<?= $tooltip('Honorarios, licencias, estudios, administracion y otros indirectos de la ficha base. Solo lectura.') ?></strong><div><?= e($fmtMoneda($financiacionProyecto['costos_indirectos'] ?? 0)) ?></div></div>
            <div class="col-md-2"><strong>Costos financieros<?= $tooltip('Intereses, comisiones u otros costos financieros de la ficha base. No corresponde aun a amortizacion avanzada.') ?></strong><div><?= e($fmtMoneda($financiacionProyecto['costos_financieros'] ?? 0)) ?></div></div>
            <div class="col-md-3"><strong>Otros costos<?= $tooltip('Otros costos registrados fuera de directos, indirectos y financieros. Solo lectura.') ?></strong><div><?= e($fmtMoneda($financiacionProyecto['otros_costos'] ?? 0)) ?></div></div>
        </div>
    </div>
</section>

<form method="post" action="<?= e(ruta_url('operaciones-estructuradas-financiacion-guardar')) ?>" class="card shadow-sm border-0 mb-4" id="financiacion-form">
    <div class="card-body">
        <?= input_csrf() ?>
        <input type="hidden" name="operacion_id" value="<?= e((string)$id) ?>">

        <h3 class="h6 mb-3">B. Necesidad financiera</h3>
        <?php if ($presupuestoProyectoIncompleto): ?>
            <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span>El costo total guardado no coincide con la suma de componentes. Puedes reemplazar el costo de referencia por <?= e($fmtMoneda($sumaComponentesProyecto)) ?> y luego guardar.</span>
                <button class="btn btn-outline-primary btn-sm" type="button" id="btn_usar_suma_componentes" data-componentes-total="<?= e(number_format($sumaComponentesProyecto, 2, '.', '')) ?>">Usar suma de componentes</button>
            </div>
        <?php endif; ?>
        <div class="row g-3 mb-4">
            <div class="col-md-4"><label class="form-label">Costo total de referencia<?= $tooltip('Costo de referencia para terminar, adecuar, mejorar o ejecutar lo que aplique al activo. Puede venir de la ficha base o ingresarse preliminarmente si aun no hay presupuesto completo.') ?></label><input class="form-control js-financiacion" type="number" step="0.01" min="0" name="costo_proyecto_referencia" id="costo_proyecto_referencia" value="<?= $valorFinanciacion($financiacion, 'costo_proyecto_referencia') ?>"></div>
            <div class="col-md-4"><label class="form-label">Costos ya ejecutados<?= $tooltip('Dinero ya desembolsado o ejecutado antes de esta fecha de corte. Reduce la necesidad pendiente de financiacion.') ?></label><input class="form-control js-financiacion" type="number" step="0.01" min="0" name="costos_ejecutados" id="costos_ejecutados" value="<?= $valorFinanciacion($financiacion, 'costos_ejecutados') ?>"></div>
            <div class="col-md-4"><label class="form-label">Costo pendiente de ejecutar<?= $tooltip('Dinero que todavia falta desembolsar para terminar la construccion o ejecucion. Formula base: costo total - costos ejecutados. Si lo ajustas manualmente, debes justificarlo.') ?></label><input class="form-control js-financiacion" type="number" step="0.01" min="0" name="costo_pendiente_ejecutar" id="costo_pendiente_ejecutar" value="<?= $valorFinanciacion($financiacion, 'costo_pendiente_ejecutar') ?>"><div class="form-text">Formula base: costo total - costos ya ejecutados. Puedes ajustarlo si justificas la diferencia.</div></div>
            <div class="col-md-4"><label class="form-label">Fecha de corte<?= $tooltip('Fecha a la cual corresponden costos ejecutados, pendiente, fuentes y soportes. Sirve para saber si la informacion debe actualizarse.') ?></label><input class="form-control" type="date" name="fecha_corte" value="<?= e((string)($financiacion['fecha_corte'] ?? date('Y-m-d'))) ?>"></div>
            <div class="col-md-4"><label class="form-label">Fuente de la informacion<?= $tooltip('Indica de donde sale el dato: ficha base, presupuesto preliminar, cotizacion, informe de obra, declaracion de parte o soporte documental.') ?></label><input class="form-control" name="fuente_informacion" value="<?= e((string)($financiacion['fuente_informacion'] ?? '')) ?>"></div>
            <div class="col-md-4">
                <label class="form-label">Estado de validacion<?= $tooltip('Nivel de confianza del dato: estimado, declarado por la parte, con soporte, validado internamente o aprobado. No cambia los calculos, pero ayuda a medir confiabilidad.') ?></label>
                <?php $estadoValidacionSel = (string)($financiacion['estado_validacion'] ?? 'estimado'); ?>
                <select class="form-select" name="estado_validacion">
                    <?php foreach ($estadosValidacionFinanciacion as $codigoEstado => $etiquetaEstado): ?>
                        <option value="<?= e((string)$codigoEstado) ?>" <?= (string)$codigoEstado === $estadoValidacionSel ? 'selected' : '' ?>><?= e((string)$etiquetaEstado) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <h3 class="h6 mb-3">C. Informacion patrimonial</h3>
        <div class="alert alert-info">El valor del lote permite medir la inversion patrimonial total del propietario, pero no representa dinero disponible para pagar la obra.</div>
        <div class="row g-3 mb-4">
            <div class="col-md-4"><label class="form-label">Valor de referencia del lote<?= $tooltip('Valor patrimonial del terreno o inmueble aportado. Sirve para medir inversion patrimonial del propietario, pero no es dinero disponible para pagar obra.') ?></label><input class="form-control" type="number" step="0.01" min="0" name="valor_lote_referencia" value="<?= $valorFinanciacion($financiacion, 'valor_lote_referencia') ?>"></div>
            <div class="col-md-4"><label class="form-label">Otros aportes no monetarios<?= $tooltip('Aportes en especie, estudios, diseños, licencias, derechos, inmuebles, mejoras u otros valores patrimoniales. No se suman como caja.') ?></label><input class="form-control" type="number" step="0.01" min="0" name="otros_aportes_no_monetarios" value="<?= $valorFinanciacion($financiacion, 'otros_aportes_no_monetarios') ?>"><div class="form-text">No se suma a fuentes monetarias.</div></div>
        </div>

        <h3 class="h6 mb-3">D. Fuentes monetarias</h3>
        <div class="row g-3 mb-4">
            <div class="col-md-4"><label class="form-label">Aporte efectivo del propietario<?= $tooltip('Dinero que el propietario aporta en caja para pagar obra o costos pendientes. A diferencia del lote, este si suma a fuentes monetarias.') ?></label><input class="form-control js-financiacion" type="number" step="0.01" min="0" name="aporte_propietario_efectivo" id="aporte_propietario_efectivo" value="<?= $valorFinanciacion($financiacion, 'aporte_propietario_efectivo') ?>"><div class="form-text">Fuente monetaria de caja.</div></div>
            <div class="col-md-4"><label class="form-label">Otros aportes monetarios del propietario<?= $tooltip('Otras sumas en dinero aportadas por el propietario, diferentes al aporte efectivo principal. Si no es caja, regístralo en aportes no monetarios.') ?></label><input class="form-control js-financiacion" type="number" step="0.01" min="0" name="otros_aportes_monetarios_propietario" id="otros_aportes_monetarios_propietario" value="<?= $valorFinanciacion($financiacion, 'otros_aportes_monetarios_propietario') ?>"></div>
            <div class="col-md-4"><label class="form-label">Credito externo estimado<?= $tooltip('Monto preliminar que podria financiar banco, tercero, inversionista o acreedor externo. No desarrolla amortizacion ni condiciones del credito en esta etapa.') ?></label><input class="form-control js-financiacion" type="number" step="0.01" min="0" name="credito_externo_estimado" id="credito_externo_estimado" value="<?= $valorFinanciacion($financiacion, 'credito_externo_estimado') ?>"></div>
            <div class="col-md-4"><label class="form-label">Otras fuentes monetarias<?= $tooltip('Recursos de caja adicionales: preventas, inversionistas, anticipos, aportes de aliados u otras fuentes confirmadas o estimadas. No incluir lote ni aportes en especie.') ?></label><input class="form-control js-financiacion" type="number" step="0.01" min="0" name="otras_fuentes_monetarias" id="otras_fuentes_monetarias" value="<?= $valorFinanciacion($financiacion, 'otras_fuentes_monetarias') ?>"></div>
            <div class="col-md-4"><label class="form-label">Capital disponible declarado por el operador<?= $tooltip('Dato declarado por el operador o contraparte sobre su capacidad disponible. Es informativo; el sistema no asume que todo pueda usarse.') ?></label><input class="form-control" type="number" step="0.01" min="0" name="capital_disponible_operador" id="capital_disponible_operador" value="<?= $valorFinanciacion($financiacion, 'capital_disponible_operador') ?>"><div class="form-text">Dato declarado. No implica que todo pueda utilizarse.</div></div>
            <div class="col-md-4"><label class="form-label">Aporte ofrecido por el operador<?= $tooltip('Monto que el operador propone aportar. Puede ser menor que su capital disponible. Si supera el capital declarado, se exige justificacion.') ?></label><input class="form-control" type="number" step="0.01" min="0" name="aporte_operador_ofrecido" id="aporte_operador_ofrecido" value="<?= $valorFinanciacion($financiacion, 'aporte_operador_ofrecido') ?>"></div>
            <div class="col-md-4"><label class="form-label">Aporte aprobado del operador<?= $tooltip('Pendiente de calculo hasta la Parte 5. En esta etapa no se calcula capacidad ni sostenibilidad; normalmente queda en cero.') ?></label><input class="form-control bg-light js-financiacion" type="number" step="0.01" min="0" name="aporte_operador_aprobado" id="aporte_operador_aprobado" value="<?= $valorFinanciacion($financiacion, 'aporte_operador_aprobado') ?>" readonly><div class="form-text">Pendiente de calculo en Parte 5. Por ahora conservar en cero salvo dato aprobado externamente.</div></div>
            <div class="col-md-4"><label class="form-label">Motivo del cambio<?= $tooltip('Explica por que cambiaste costo, pendiente o brecha. Se guarda en historial para trazabilidad.') ?></label><input class="form-control" name="motivo_historial" placeholder="Ej: presupuesto actualizado, soporte recibido"></div>
        </div>

        <h3 class="h6 mb-3">E. Resultado preliminar</h3>
        <div class="row g-3 mb-4">
            <div class="col-md-6"><label class="form-label">Total fuentes monetarias confirmadas<?= $tooltip('Suma automatica de fuentes de caja confirmadas: aporte efectivo propietario, otros aportes monetarios, credito externo, otras fuentes monetarias y aporte operador aprobado. No incluye lote.') ?></label><input type="hidden" name="total_fuentes_confirmadas" id="total_fuentes_confirmadas_valor" value="<?= e(number_format($totalFuentesConfirmadas, 2, '.', '')) ?>"><input class="form-control bg-light" id="total_fuentes_confirmadas" value="<?= e($fmtMoneda($totalFuentesConfirmadas)) ?>" readonly></div>
            <div class="col-md-6"><label class="form-label">Brecha de financiacion<?= $tooltip('Calculado automaticamente: costo pendiente de ejecutar menos total de fuentes monetarias confirmadas. Positivo indica recursos faltantes; cero indica cobertura; negativo indica excedente.') ?></label><input class="form-control bg-light" id="brecha_financiacion_visible" value="<?= e($fmtMoneda($brecha)) ?>" readonly><div class="form-text" id="brecha_origen_texto">Formula: costo pendiente - fuentes confirmadas. Origen: <?= e($origenBrecha) ?>.</div></div>
            <div class="col-md-6"><label class="form-label">Justificacion de excepciones<?= $tooltip('Obligatoria cuando el costo pendiente se ajusta manualmente o cuando el aporte ofrecido/aprobado supera las reglas de validacion. Debe explicar soporte o criterio usado.') ?></label><textarea class="form-control" name="justificacion_excepciones" rows="3" placeholder="Obligatoria si el aporte ofrecido supera el capital disponible o el aprobado supera el ofrecido."><?= e((string)($financiacion['justificacion_excepciones'] ?? '')) ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Observaciones<?= $tooltip('Notas del analista sobre supuestos, soportes pendientes, acuerdos preliminares o advertencias de calidad de informacion.') ?></label><textarea class="form-control" name="observaciones" rows="3"><?= e((string)($financiacion['observaciones'] ?? '')) ?></textarea></div>
        </div>

        <div class="d-flex justify-content-end">
            <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle"></i> Guardar financiacion</button>
        </div>
    </div>
</form>

<section class="card shadow-sm border-0">
    <div class="card-body">
        <h3 class="h6 mb-3">Historial basico</h3>
        <?php if ($financiacionHistorial === []): ?>
            <div class="alert alert-secondary mb-0">Aun no hay cambios registrados en financiacion.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead><tr><th>Fecha</th><th>Campo</th><th>Valor anterior</th><th>Valor nuevo</th><th>Motivo</th></tr></thead>
                    <tbody>
                    <?php foreach ($financiacionHistorial as $historial): ?>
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

<script>
document.addEventListener('DOMContentLoaded', function () {
    const value = function (id) {
        const element = document.getElementById(id);
        return element ? Number(element.value || 0) : 0;
    };
    const setValue = function (id, number) {
        const element = document.getElementById(id);
        if (element) {
            element.value = Number(number || 0).toFixed(2);
        }
    };
    const formatCOP = function (number) {
        return new Intl.NumberFormat('es-CO', {
            style: 'currency',
            currency: 'COP',
            maximumFractionDigits: 0,
        }).format(Number(number || 0));
    };
    const setMoneyDisplay = function (id, number) {
        const element = document.getElementById(id);
        if (element) {
            element.value = formatCOP(number);
        }
    };
    const recalc = function () {
        const pendiente = value('costo_pendiente_ejecutar');
        const fuentes = value('aporte_propietario_efectivo')
            + value('otros_aportes_monetarios_propietario')
            + value('credito_externo_estimado')
            + value('otras_fuentes_monetarias')
            + value('aporte_operador_aprobado');
        setValue('total_fuentes_confirmadas_valor', fuentes);
        setMoneyDisplay('total_fuentes_confirmadas', fuentes);
        setMoneyDisplay('brecha_financiacion_visible', pendiente - fuentes);
        const origen = document.getElementById('brecha_origen_texto');
        if (origen) {
            origen.textContent = 'Formula: costo pendiente (' + formatCOP(pendiente) + ') - fuentes confirmadas (' + formatCOP(fuentes) + '). El lote no se suma como caja.';
        }
    };
    const recalcPendiente = function () {
        setValue('costo_pendiente_ejecutar', Math.max(0, value('costo_proyecto_referencia') - value('costos_ejecutados')));
        recalc();
    };
    document.querySelectorAll('.js-financiacion').forEach(function (input) {
        input.addEventListener('input', recalc);
    });
    document.getElementById('costo_proyecto_referencia')?.addEventListener('input', recalcPendiente);
    document.getElementById('costos_ejecutados')?.addEventListener('input', recalcPendiente);
    document.getElementById('btn_usar_suma_componentes')?.addEventListener('click', function () {
        const total = Number(this.getAttribute('data-componentes-total') || 0);
        setValue('costo_proyecto_referencia', total);
        recalcPendiente();
    });
    recalc();
});
</script>
