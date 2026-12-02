<?php
$modoFormulario = strtolower(trim((string)($modoFormulario ?? 'create')));
$operacion = is_array($operacion ?? null) ? $operacion : [];
$participante = is_array($participante ?? null) ? $participante : [];
$tiposPersona = is_array($tiposPersona ?? null) ? $tiposPersona : [];
$estadosParticipante = is_array($estadosParticipante ?? null) ? $estadosParticipante : [];
$rolesParticipante = is_array($rolesParticipante ?? null) ? $rolesParticipante : [];
$operacionId = (int)($operacion['id'] ?? ($participante['operacion_id'] ?? 0));
$participanteId = (int)($participante['id'] ?? 0);
$esEdicion = $modoFormulario === 'edit' && $participanteId > 0;
$accion = $esEdicion ? ruta_url('operaciones-estructuradas-participante-update') : ruta_url('operaciones-estructuradas-participante-store');
$titulo = $esEdicion ? 'Editar participante' : 'Agregar participante';
?>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="h5 mb-1"><?= e($titulo) ?></h2>
            <p class="text-secondary mb-0">Operacion: <?= e((string)($operacion['nombre'] ?? '')) ?></p>
        </div>
        <a class="btn btn-outline-secondary" href="<?= e(ruta_url('operaciones-estructuradas-show', ['id' => $operacionId, 'tab' => 'participantes'])) ?>"><i class="bi bi-arrow-left"></i> Volver a participantes</a>
    </div>
</section>

<form method="post" action="<?= e($accion) ?>" class="card shadow-sm border-0" id="participante-form">
    <div class="card-body">
        <?= input_csrf() ?>
        <input type="hidden" name="operacion_id" value="<?= e((string)$operacionId) ?>">
        <?php if ($esEdicion): ?>
            <input type="hidden" name="id" value="<?= e((string)$participanteId) ?>">
        <?php endif; ?>

        <h3 class="h6 mb-3">A. Identificacion</h3>
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label">Tipo de persona <span class="text-danger">*</span></label>
                <?php $tipoPersonaSel = (string)($participante['tipo_persona'] ?? 'natural'); ?>
                <select class="form-select" name="tipo_persona" id="tipo_persona" required>
                    <?php foreach ($tiposPersona as $codigo => $etiqueta): ?>
                        <option value="<?= e((string)$codigo) ?>" <?= (string)$codigo === $tipoPersonaSel ? 'selected' : '' ?>><?= e((string)$etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Tipo de documento</label>
                <input class="form-control" name="tipo_documento" value="<?= e((string)($participante['tipo_documento'] ?? '')) ?>" placeholder="CC, NIT, CE">
            </div>
            <div class="col-md-3">
                <label class="form-label">Numero de documento</label>
                <input class="form-control" name="numero_documento" value="<?= e((string)($participante['numero_documento'] ?? '')) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Nombre o razon social <span class="text-danger">*</span></label>
                <input class="form-control" name="nombre_razon_social" required value="<?= e((string)($participante['nombre_razon_social'] ?? '')) ?>">
            </div>
            <div class="col-md-6 js-juridica">
                <label class="form-label">Representante legal</label>
                <input class="form-control" name="representante_legal" value="<?= e((string)($participante['representante_legal'] ?? '')) ?>">
            </div>
            <div class="col-md-6 js-juridica">
                <label class="form-label">Documento del representante</label>
                <input class="form-control" name="documento_representante" value="<?= e((string)($participante['documento_representante'] ?? '')) ?>">
            </div>
        </div>

        <h3 class="h6 mb-3">B. Contacto</h3>
        <div class="row g-3 mb-4">
            <div class="col-md-3"><label class="form-label">Correo</label><input class="form-control" type="email" name="correo" value="<?= e((string)($participante['correo'] ?? '')) ?>"></div>
            <div class="col-md-3"><label class="form-label">Telefono</label><input class="form-control" name="telefono" value="<?= e((string)($participante['telefono'] ?? '')) ?>"></div>
            <div class="col-md-3"><label class="form-label">Direccion</label><input class="form-control" name="direccion" value="<?= e((string)($participante['direccion'] ?? '')) ?>"></div>
            <div class="col-md-3"><label class="form-label">Ciudad</label><input class="form-control" name="ciudad" value="<?= e((string)($participante['ciudad'] ?? '')) ?>"></div>
        </div>

        <h3 class="h6 mb-3">C. Participacion en la operacion</h3>
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label">Rol <span class="text-danger">*</span></label>
                <?php $rolSel = (string)($participante['rol'] ?? 'propietario'); ?>
                <select class="form-select" name="rol" required>
                    <?php foreach ($rolesParticipante as $rol): ?>
                        <?php $codigo = (string)($rol['codigo'] ?? ''); ?>
                        <option value="<?= e($codigo) ?>" <?= $codigo === $rolSel ? 'selected' : '' ?>><?= e((string)($rol['etiqueta'] ?? $codigo)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Estado</label>
                <?php $estadoSel = (string)($participante['estado'] ?? 'activo'); ?>
                <select class="form-select" name="estado">
                    <?php foreach ($estadosParticipante as $codigo => $etiqueta): ?>
                        <option value="<?= e((string)$codigo) ?>" <?= (string)$codigo === $estadoSel ? 'selected' : '' ?>><?= e((string)$etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Porcentaje</label>
                <input class="form-control" type="number" step="0.01" min="0" max="100" name="porcentaje_participacion" value="<?= e((string)($participante['porcentaje_participacion'] ?? 0)) ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="es_principal" name="es_principal" value="1" <?= (int)($participante['es_principal'] ?? 0) === 1 ? 'checked' : '' ?>>
                    <label class="form-check-label" for="es_principal">Es participante principal</label>
                </div>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="participacion_conjunta" name="participacion_conjunta" value="1" <?= (int)($participante['participacion_conjunta'] ?? 0) === 1 ? 'checked' : '' ?>>
                    <label class="form-check-label" for="participacion_conjunta">Participacion conjunta</label>
                </div>
            </div>
            <div class="col-12">
                <label class="form-label">Observaciones</label>
                <textarea class="form-control" name="observaciones" rows="4"><?= e((string)($participante['observaciones'] ?? '')) ?></textarea>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a class="btn btn-outline-secondary" href="<?= e(ruta_url('operaciones-estructuradas-show', ['id' => $operacionId, 'tab' => 'participantes'])) ?>">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle"></i> Guardar participante</button>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tipoPersona = document.getElementById('tipo_persona');
    const juridicaCampos = Array.from(document.querySelectorAll('.js-juridica'));
    const actualizarJuridica = function () {
        const mostrar = tipoPersona && tipoPersona.value === 'juridica';
        juridicaCampos.forEach(function (campo) {
            campo.classList.toggle('d-none', !mostrar);
        });
    };
    if (tipoPersona) {
        tipoPersona.addEventListener('change', actualizarJuridica);
        actualizarJuridica();
    }
});
</script>
