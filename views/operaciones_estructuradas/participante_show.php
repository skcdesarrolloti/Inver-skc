<?php
$operacion = is_array($operacion ?? null) ? $operacion : [];
$participante = is_array($participante ?? null) ? $participante : [];
$tiposPersona = is_array($tiposPersona ?? null) ? $tiposPersona : [];
$estadosParticipante = is_array($estadosParticipante ?? null) ? $estadosParticipante : [];
$etiquetasRolesParticipante = is_array($etiquetasRolesParticipante ?? null) ? $etiquetasRolesParticipante : [];
$operacionId = (int)($operacion['id'] ?? ($participante['operacion_id'] ?? 0));
$participanteId = (int)($participante['id'] ?? 0);
$fmtSiNo = static fn(mixed $valor): string => (int)$valor === 1 ? 'Si' : 'No';
?>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="h5 mb-1"><?= e((string)($participante['nombre_razon_social'] ?? 'Participante')) ?></h2>
            <p class="text-secondary mb-0">Operacion: <?= e((string)($operacion['nombre'] ?? '')) ?></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="<?= e(ruta_url('operaciones-estructuradas-show', ['id' => $operacionId, 'tab' => 'participantes'])) ?>"><i class="bi bi-arrow-left"></i> Volver</a>
            <a class="btn btn-primary" href="<?= e(ruta_url('operaciones-estructuradas-participante-edit', ['id' => $participanteId])) ?>"><i class="bi bi-pencil"></i> Editar</a>
        </div>
    </div>
</section>

<section class="row g-4">
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <h3 class="h6 mb-3">Identificacion</h3>
                <dl class="row mb-0">
                    <dt class="col-sm-5">Tipo de persona</dt><dd class="col-sm-7"><?= e((string)($tiposPersona[$participante['tipo_persona'] ?? ''] ?? ($participante['tipo_persona'] ?? ''))) ?></dd>
                    <dt class="col-sm-5">Documento</dt><dd class="col-sm-7"><?= e(trim((string)($participante['tipo_documento'] ?? '') . ' ' . (string)($participante['numero_documento'] ?? ''))) ?></dd>
                    <dt class="col-sm-5">Nombre o razon social</dt><dd class="col-sm-7"><?= e((string)($participante['nombre_razon_social'] ?? '')) ?></dd>
                    <dt class="col-sm-5">Representante legal</dt><dd class="col-sm-7"><?= e((string)($participante['representante_legal'] ?? '-')) ?></dd>
                    <dt class="col-sm-5">Documento representante</dt><dd class="col-sm-7"><?= e((string)($participante['documento_representante'] ?? '-')) ?></dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <h3 class="h6 mb-3">Participacion</h3>
                <dl class="row mb-0">
                    <dt class="col-sm-5">Rol</dt><dd class="col-sm-7"><?= e((string)($etiquetasRolesParticipante[$participante['rol'] ?? ''] ?? ($participante['rol'] ?? ''))) ?></dd>
                    <dt class="col-sm-5">Principal</dt><dd class="col-sm-7"><?= e($fmtSiNo($participante['es_principal'] ?? 0)) ?></dd>
                    <dt class="col-sm-5">Participacion conjunta</dt><dd class="col-sm-7"><?= e($fmtSiNo($participante['participacion_conjunta'] ?? 0)) ?></dd>
                    <dt class="col-sm-5">Porcentaje</dt><dd class="col-sm-7"><?= e(number_format((float)($participante['porcentaje_participacion'] ?? 0), 2, ',', '.')) ?>%</dd>
                    <dt class="col-sm-5">Estado</dt><dd class="col-sm-7"><?= e((string)($estadosParticipante[$participante['estado'] ?? ''] ?? ($participante['estado'] ?? ''))) ?></dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h3 class="h6 mb-3">Contacto y observaciones</h3>
                <dl class="row">
                    <dt class="col-sm-2">Correo</dt><dd class="col-sm-10"><?= e((string)($participante['correo'] ?? '-')) ?></dd>
                    <dt class="col-sm-2">Telefono</dt><dd class="col-sm-10"><?= e((string)($participante['telefono'] ?? '-')) ?></dd>
                    <dt class="col-sm-2">Direccion</dt><dd class="col-sm-10"><?= e((string)($participante['direccion'] ?? '-')) ?></dd>
                    <dt class="col-sm-2">Ciudad</dt><dd class="col-sm-10"><?= e((string)($participante['ciudad'] ?? '-')) ?></dd>
                </dl>
                <p class="text-secondary mb-0"><?= nl2br(e((string)($participante['observaciones'] ?? ''))) ?: 'Sin observaciones.' ?></p>
            </div>
        </div>
    </div>
</section>
