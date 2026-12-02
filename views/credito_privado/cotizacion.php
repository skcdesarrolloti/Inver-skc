<?php
$empresa = $empresa ?? [];
$configCotizacion = $configCotizacion ?? [];
$cliente = $cliente ?? [];
$resumen = $resumenOferta ?? [];
$cuotas = $cuotasCotizacion ?? [];
$requisitos = $requisitos ?? [];
$terminos = $terminos ?? [];
$integridad = $integridadDocumental ?? null;
$checklist = $checklistDocumental ?? [];
$expediente = is_array($expedienteDocumental ?? null) ? $expedienteDocumental : [];
$mostrarChecklist = (bool)($configCotizacion['incluir_checklist_doc'] ?? true);
$comparativoSistemasData = is_array($comparativoSistemas ?? null) ? $comparativoSistemas : [];
$comparativoItems = is_array($comparativoSistemasData['items'] ?? null) ? $comparativoSistemasData['items'] : [];
$nombreSistemaComparativo = static function (string $codigo): string {
    return match (strtolower(trim($codigo))) {
        'aleman' => 'Aleman',
        'americano' => 'Americano',
        default => 'Frances',
    };
};

$codigoSistemaCotizacion = strtolower(trim((string)($resumen['sistema_amortizacion'] ?? 'frances')));
if (!in_array($codigoSistemaCotizacion, ['frances', 'aleman', 'americano'], true)) {
    $codigoSistemaCotizacion = 'frances';
}

$sistemaPropuesto = null;
foreach ($comparativoItems as $itemSistema) {
    if (strtolower((string)($itemSistema['codigo'] ?? '')) === $codigoSistemaCotizacion) {
        $sistemaPropuesto = $itemSistema;
        break;
    }
}
if (!$sistemaPropuesto && !empty($comparativoItems)) {
    foreach ($comparativoItems as $itemSistema) {
        if (strtolower((string)($itemSistema['codigo'] ?? '')) === 'frances') {
            $sistemaPropuesto = $itemSistema;
            $codigoSistemaCotizacion = 'frances';
            break;
        }
    }

    if (!$sistemaPropuesto) {
        $sistemaPropuesto = $comparativoItems[0];
        $codigoSistemaCotizacion = strtolower((string)($sistemaPropuesto['codigo'] ?? 'frances'));
    }
}

$sistemaPropuestoNombre = $nombreSistemaComparativo($codigoSistemaCotizacion);
if (is_array($sistemaPropuesto) && ((string)($sistemaPropuesto['nombre'] ?? '')) !== '') {
    $sistemaPropuestoNombre = (string)$sistemaPropuesto['nombre'];
}
$esCuotaFija = $codigoSistemaCotizacion === 'frances';

$serieCuotas = [];
foreach ((array)$cuotas as $filaCuota) {
    $serieCuotas[] = [
        'numero' => (int)($filaCuota['numero_cuota'] ?? 0),
        'fecha_vencimiento' => (string)($filaCuota['fecha_vencimiento'] ?? ''),
        'capital' => (float)($filaCuota['capital_programado'] ?? $filaCuota['capital'] ?? 0),
        'interes' => (float)($filaCuota['interes_programado'] ?? $filaCuota['interes'] ?? 0),
        'cuota_total' => (float)($filaCuota['cuota_total_programada'] ?? $filaCuota['cuota_total'] ?? 0),
        'saldo_credito' => (float)($filaCuota['saldo_credito'] ?? 0),
    ];
}

$estadoOferta = ucfirst(str_replace('_', ' ', (string)($resumen['estado'] ?? 'simulado')));
$tipoCreditoCodigo = strtolower(trim((string)($resumen['tipo_credito'] ?? 'nuevo')));
$tipoCreditoLabel = match ($tipoCreditoCodigo) {
    'refinanciacion' => 'Refinanciacion',
    'compra_cartera' => 'Compra de cartera',
    default => 'Nuevo',
};
$esCompraCartera = $tipoCreditoCodigo === 'compra_cartera';
$empresaNombre = (string)($empresa['nombre'] ?? 'Inversiones Inmobiliarias SAS');
$semColor = 'sem-amarillo';
if (($integridad['semaforo'] ?? '') === 'verde') {
    $semColor = 'sem-verde';
} elseif (($integridad['semaforo'] ?? '') === 'rojo') {
    $semColor = 'sem-rojo';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e((string)($configCotizacion['titulo'] ?? 'Cotizacion de credito')) ?> - <?= e($empresaNombre) ?></title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; margin: 0; background: #f1f5fb; color: #1f2937; }
        .wrap { max-width: 980px; margin: 20px auto; background: #fff; border-radius: 12px; box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08); padding: 28px; }
        .head { display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; border-bottom: 2px solid #dbe7f9; padding-bottom: 12px; }
        .head h1 { margin: 0 0 6px; color: #0f3b7a; font-size: 24px; }
        .head p { margin: 2px 0; color: #5b6675; font-size: 13px; }
        .box-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-top: 14px; }
        .box { border: 1px solid #dbe3f1; border-radius: 10px; padding: 10px; }
        .box .k { font-size: 12px; color: #64748b; margin-bottom: 4px; }
        .box .v { font-weight: 700; font-size: 17px; }
        .sec { margin-top: 20px; }
        .sec h2 { margin: 0 0 8px; color: #0f3b7a; font-size: 18px; border-bottom: 1px solid #e5ecf7; padding-bottom: 6px; }
        .tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
        .tbl th, .tbl td { border: 1px solid #dbe3f1; padding: 7px; text-align: left; }
        .tbl th { background: #f4f7fc; }
        .acciones { display: flex; gap: 10px; margin-bottom: 14px; }
        .btn { border: 1px solid #0f3b7a; color: #0f3b7a; background: #fff; border-radius: 8px; padding: 8px 12px; text-decoration: none; cursor: pointer; }
        .btn.pri { background: #0f3b7a; color: #fff; }
        .pill { display: inline-block; border-radius: 999px; font-size: 12px; padding: 4px 10px; border: 1px solid #dbe3f1; }
        .sem-verde { background: #e8f8ee; color: #0b7a3f; border-color: #bfe8cf; }
        .sem-amarillo { background: #fff8e5; color: #a76b00; border-color: #f1d79a; }
        .sem-rojo { background: #ffe9e9; color: #b42318; border-color: #f4b4b4; }
        ul { margin: 6px 0 0 18px; padding: 0; }
        li { margin: 4px 0; }
        @media (max-width: 900px) { .box-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media print {
            body { background: #fff; }
            .wrap { margin: 0; border-radius: 0; box-shadow: none; max-width: 100%; }
            .acciones { display: none; }
            .sec, .box-grid { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="acciones">
            <button class="btn pri" onclick="window.print()">Imprimir / Guardar PDF</button>
            <a class="btn" href="<?= e((string)($rutaVolverCotizacion ?? ruta_url('credito-privado', ['menu_credito' => 'credito', 'hoja_credito' => 'simulacion']))) ?>">Volver</a>
        </div>

        <div class="head">
            <div>
                <h1><?= e((string)($configCotizacion['titulo'] ?? 'Cotizacion de credito privado')) ?></h1>
                <p><?= e((string)($configCotizacion['subtitulo'] ?? '')) ?></p>
                <p><strong><?= e($empresaNombre) ?></strong><?= ($empresa['nit'] ?? '') !== '' ? ' | NIT ' . e((string)$empresa['nit']) : '' ?></p>
                <p><?= e((string)($empresa['direccion'] ?? '')) ?><?= ($empresa['ciudad'] ?? '') !== '' ? ' - ' . e((string)$empresa['ciudad']) : '' ?></p>
                <p><?= e((string)($empresa['telefono'] ?? '')) ?><?= ($empresa['correo'] ?? '') !== '' ? ' | ' . e((string)$empresa['correo']) : '' ?></p>
            </div>
            <div>
                <p><strong>Codigo:</strong> <?= e((string)($codigoCotizacion ?? '-')) ?></p>
                <p><strong>Emision:</strong> <?= e(fecha_legible((string)($fechaEmision ?? date('Y-m-d')))) ?></p>
                <p><strong>Valida hasta:</strong> <?= e(fecha_legible((string)($fechaVencimiento ?? date('Y-m-d')))) ?></p>
                <p><span class="pill"><?= e((string)($resumen['referencia'] ?? '')) ?></span></p>
            </div>
        </div>

        <div class="sec">
            <h2>Sistema propuesto al cliente</h2>
            <p>
                <span class="pill"><strong>Propuesta comercial:</strong> <?= e($sistemaPropuestoNombre) ?><?= $esCuotaFija ? ' (cuota fija)' : '' ?></span>
            </p>
            <?php if (is_array($sistemaPropuesto) && !empty($sistemaPropuesto)): ?>
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Sistema</th>
                            <th>Cuota inicial</th>
                            <th>Cuota final</th>
                            <th>Total intereses</th>
                            <th>Total a pagar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong><?= e((string)($sistemaPropuesto['nombre'] ?? $sistemaPropuestoNombre)) ?></strong></td>
                            <td><?= e(formato_moneda($sistemaPropuesto['cuota_inicial'] ?? 0)) ?></td>
                            <td><?= e(formato_moneda($sistemaPropuesto['cuota_final'] ?? 0)) ?></td>
                            <td><?= e(formato_moneda($sistemaPropuesto['total_intereses'] ?? 0)) ?></td>
                            <td><?= e(formato_moneda($sistemaPropuesto['total_pagar'] ?? 0)) ?></td>
                        </tr>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No hay datos suficientes para construir la propuesta de sistema.</p>
            <?php endif; ?>
            <p style="margin-top:8px;">
                Para soporte tecnico interno se evaluan los tres sistemas (Frances, Aleman y Americano), pero al cliente se presenta una propuesta unica para facilitar la decision.
            </p>
        </div>

        <div class="sec">
            <h2>Cliente y oferta</h2>
            <p><strong>Cliente:</strong> <?= e((string)($cliente['nombre_completo'] ?? '')) ?> | <strong>ID:</strong> <?= e((string)($cliente['identificacion'] ?? '-')) ?> | <strong>Tipo:</strong> <?= e(ucfirst((string)($cliente['tipo_cliente'] ?? 'externo'))) ?></p>
            <p><strong>Contacto:</strong> <?= e((string)($cliente['telefono'] ?? '-')) ?><?= ($cliente['correo'] ?? '') !== '' ? ' | ' . e((string)$cliente['correo']) : '' ?></p>
            <p><strong>Tipo operacion:</strong> <?= e($tipoCreditoLabel) ?> | <strong>Destino:</strong> <?= e((string)($resumen['destino_credito'] ?? '')) ?> | <strong>Estado:</strong> <?= e($estadoOferta) ?></p>

            <div class="box-grid">
                <div class="box"><div class="k">Monto</div><div class="v"><?= e(formato_moneda($resumen['monto'] ?? 0)) ?></div></div>
                <div class="box"><div class="k">Plazo (meses)</div><div class="v"><?= e((string)($resumen['plazo_meses'] ?? 0)) ?></div></div>
                <div class="box"><div class="k">Tasa corriente EA</div><div class="v"><?= e(number_format((float)($resumen['tasa_corriente'] ?? 0), 2, ',', '.')) ?>%</div></div>
                <div class="box"><div class="k">Tasa mora EA</div><div class="v"><?= e(number_format((float)($resumen['tasa_mora'] ?? 0), 2, ',', '.')) ?>%</div></div>
                <div class="box"><div class="k">Cuota estimada</div><div class="v"><?= e(formato_moneda($resumen['cuota_estimada'] ?? 0)) ?></div></div>
                <div class="box"><div class="k">Intereses estimados</div><div class="v"><?= e(formato_moneda($resumen['total_intereses'] ?? 0)) ?></div></div>
                <div class="box"><div class="k">Total a pagar</div><div class="v"><?= e(formato_moneda($resumen['total_pagar'] ?? 0)) ?></div></div>
                <div class="box"><div class="k">Periodicidad</div><div class="v"><?= e(ucfirst((string)($resumen['periodicidad'] ?? 'mensual'))) ?></div></div>
            </div>

            <?php if ($esCompraCartera): ?>
                <div class="sec" style="margin-top:14px;">
                    <h2>Detalle de compra de cartera</h2>
                    <div class="box-grid">
                        <div class="box"><div class="k">Entidad origen</div><div class="v" style="font-size:14px;"><?= e((string)($resumen['compra_entidad_origen'] ?? '-')) ?></div></div>
                        <div class="box"><div class="k">Obligacion/factura</div><div class="v" style="font-size:14px;"><?= e((string)($resumen['compra_obligacion_origen'] ?? '-')) ?></div></div>
                        <div class="box"><div class="k">Saldo certificado</div><div class="v"><?= e(formato_moneda($resumen['compra_saldo_certificado'] ?? 0)) ?></div></div>
                        <div class="box"><div class="k">Descuento</div><div class="v"><?= e(number_format((float)($resumen['compra_descuento_pct'] ?? 0), 2, ',', '.')) ?>%</div></div>
                        <div class="box"><div class="k">Valor negociado</div><div class="v"><?= e(formato_moneda($resumen['compra_valor_negociado'] ?? 0)) ?></div></div>
                        <div class="box"><div class="k">Giro diferencial</div><div class="v"><?= e(formato_moneda($resumen['compra_giro_cliente'] ?? 0)) ?></div></div>
                        <div class="box"><div class="k">Margen bruto estimado</div><div class="v"><?= e(formato_moneda($resumen['compra_margen_bruto'] ?? 0)) ?></div></div>
                        <div class="box"><div class="k">Modalidad</div><div class="v" style="font-size:14px;"><?= e(ucfirst(str_replace('_', ' ', (string)($resumen['modalidad_compra_cartera'] ?? '-')))) ?></div></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="sec">
            <h2>Serie estimada de pagos</h2>
            <p>Esta serie permite que el cliente se programe con anticipacion en cada pago.</p>
            <?php if (!empty($serieCuotas)): ?>
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Vencimiento</th>
                            <th>Capital</th>
                            <th>Interes</th>
                            <th>Cuota total</th>
                            <th>Saldo credito</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($serieCuotas as $cuotaFila): ?>
                            <tr>
                                <td><?= e((string)($cuotaFila['numero'] ?? 0)) ?></td>
                                <td><?= e(fecha_legible((string)($cuotaFila['fecha_vencimiento'] ?? ''))) ?></td>
                                <td><?= e(formato_moneda($cuotaFila['capital'] ?? 0)) ?></td>
                                <td><?= e(formato_moneda($cuotaFila['interes'] ?? 0)) ?></td>
                                <td><?= e(formato_moneda($cuotaFila['cuota_total'] ?? 0)) ?></td>
                                <td><?= e(formato_moneda($cuotaFila['saldo_credito'] ?? 0)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No hay serie de cuotas disponible para esta cotizacion.</p>
            <?php endif; ?>
        </div>

        <div class="sec">
            <h2>Flujo de formalizacion</h2>
            <ul>
                <li>Cotizacion enviada y aceptacion comercial del cliente.</li>
                <li>Recepcion de requisitos y validacion de riesgo.</li>
                <li>Estructuracion documental y firma de pagare/carta.</li>
                <li>Aprobacion final, desembolso y custodia documental.</li>
            </ul>
            <?php if (($configCotizacion['notas'] ?? '') !== ''): ?>
                <p><strong>Nota operativa:</strong> <?= e((string)$configCotizacion['notas']) ?></p>
            <?php endif; ?>
        </div>

        <div class="sec">
            <h2>Requisitos para continuidad</h2>
            <ul>
                <?php foreach ($requisitos as $req): ?>
                    <li><?= e((string)$req) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <?php if ($mostrarChecklist): ?>
            <div class="sec">
                <h2>Control documental anexado</h2>
                <?php if ($integridad): ?>
                    <p>
                        <strong>Expediente:</strong> #<?= e((string)($expediente['id'] ?? 0)) ?>
                        <span class="pill <?= e($semColor) ?>">Semaforo <?= e(strtoupper((string)($integridad['semaforo'] ?? 'amarillo'))) ?></span>
                    </p>

                    <table class="tbl" style="margin-bottom:10px;">
                        <thead>
                            <tr><th colspan="4">Ficha documental del expediente</th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Tipo operacion</strong></td>
                                <td><?= e((string)($expediente['tipo_operacion'] ?? '-')) ?></td>
                                <td><strong>Estado expediente</strong></td>
                                <td><?= e(ucfirst(str_replace('_', ' ', (string)($expediente['estado_expediente'] ?? '-')))) ?></td>
                            </tr>
                            <tr>
                                <td><strong>Estado juridico</strong></td>
                                <td><?= e(ucfirst(str_replace('_', ' ', (string)($expediente['estado_juridico'] ?? '-')))) ?></td>
                                <td><strong>Tipo obligado</strong></td>
                                <td><?= e(ucfirst((string)($expediente['tipo_obligado'] ?? '-'))) ?></td>
                            </tr>
                            <tr>
                                <td><strong>Nombre obligado</strong></td>
                                <td><?= e((string)($expediente['nombre_obligado'] ?? '-')) ?></td>
                                <td><strong>ID obligado</strong></td>
                                <td><?= e((string)($expediente['identificacion_obligado'] ?? '-')) ?></td>
                            </tr>
                            <tr>
                                <td><strong>Firmante</strong></td>
                                <td><?= e((string)($expediente['firmante_nombre'] ?? '-')) ?></td>
                                <td><strong>ID firmante</strong></td>
                                <td><?= e((string)($expediente['firmante_identificacion'] ?? '-')) ?></td>
                            </tr>
                            <tr>
                                <td><strong>Codeudor</strong></td>
                                <td><?= e((string)($expediente['codeudor_nombre'] ?? 'No registrado')) ?></td>
                                <td><strong>ID codeudor</strong></td>
                                <td><?= e((string)($expediente['codeudor_identificacion'] ?? 'No registrado')) ?></td>
                            </tr>
                            <tr>
                                <td><strong>Beneficiario</strong></td>
                                <td><?= e((string)($expediente['nombre_beneficiario'] ?? '-')) ?></td>
                                <td><strong>Negocio / Contrato</strong></td>
                                <td><?= e((string)($expediente['negocio_id'] ?? '-')) ?> / <?= e((string)($expediente['contrato_id'] ?? '-')) ?></td>
                            </tr>
                            <tr>
                                <td><strong>Fecha suscripcion</strong></td>
                                <td><?= e(fecha_legible((string)($expediente['fecha_suscripcion'] ?? ''))) ?></td>
                                <td><strong>Fecha vencimiento</strong></td>
                                <td><?= e(fecha_legible((string)($expediente['fecha_vencimiento'] ?? ''))) ?></td>
                            </tr>
                            <tr>
                                <td><strong>Monto base</strong></td>
                                <td><?= e(formato_moneda((float)($expediente['monto_base'] ?? 0))) ?></td>
                                <td><strong>Monto maximo autorizado</strong></td>
                                <td><?= e(formato_moneda((float)($expediente['monto_maximo_autorizado'] ?? 0))) ?></td>
                            </tr>
                            <tr>
                                <td><strong>Responsable custodia</strong></td>
                                <td><?= e((string)($expediente['responsable_custodia'] ?? '-')) ?></td>
                                <td><strong>Ubicacion original</strong></td>
                                <td><?= e((string)($expediente['ubicacion_original'] ?? 'Sin registrar')) ?></td>
                            </tr>
                            <tr>
                                <td><strong>Original fisico</strong></td>
                                <td><?= ((int)($expediente['archivo_original_registrado'] ?? 0) === 1) ? 'Registrado' : 'Pendiente' ?></td>
                                <td><strong>Observaciones</strong></td>
                                <td><?= e((string)($expediente['observaciones'] ?? '-')) ?></td>
                            </tr>
                        </tbody>
                    </table>

                    <p>
                        <strong>Faltantes:</strong> <?= e((string)count((array)($integridad['faltantes'] ?? []))) ?> |
                        <strong>Pendientes revision:</strong> <?= e((string)count((array)($integridad['pendientes_revision'] ?? []))) ?> |
                        <strong>Checklist total:</strong> <?= e((string)count((array)$checklist)) ?>
                    </p>

                    <table class="tbl">
                        <thead>
                            <tr>
                                <th>Documento</th>
                                <th>Obligatorio</th>
                                <th>Estado</th>
                                <th>Cumple</th>
                                <th>Fecha cargue</th>
                                <th>Cargado por</th>
                                <th>Revisor</th>
                                <th>Aprobador</th>
                                <th>Vigencia hasta</th>
                                <th>Observacion</th>
                                <th>Version</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($checklist as $item): ?>
                                <tr>
                                    <td><?= e((string)($item['etiqueta'] ?? '')) ?></td>
                                    <td><?= !empty($item['es_obligatorio']) ? 'Si' : 'No' ?></td>
                                    <td><?= e(ucfirst((string)($item['estado_documento'] ?? 'pendiente'))) ?></td>
                                    <td><?= !empty($item['cumple']) ? 'Si' : 'No' ?></td>
                                    <td><?= e(fecha_legible((string)($item['fecha_cargue'] ?? ''))) ?></td>
                                    <td><?= e((string)($item['nombre_usuario_cargue'] ?? '-')) ?></td>
                                    <td><?= e((string)($item['nombre_usuario_revision'] ?? '-')) ?></td>
                                    <td><?= e((string)($item['nombre_usuario_aprobacion'] ?? '-')) ?></td>
                                    <td><?= e(fecha_legible((string)($item['vigencia_hasta'] ?? ''))) ?></td>
                                    <td><?= e((string)($item['observacion_revision'] ?? '-')) ?></td>
                                    <td><?= e((string)($item['version'] ?? '-')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <table class="tbl" style="margin-top:10px;">
                        <thead>
                            <tr>
                                <th>Documento</th>
                                <th>Hash</th>
                                <th>Ruta digital</th>
                                <th>Extension</th>
                                <th>Peso (bytes)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($checklist as $item): ?>
                                <tr>
                                    <td><?= e((string)($item['etiqueta'] ?? '')) ?></td>
                                    <td><?= e((string)($item['hash_archivo'] ?? '-')) ?></td>
                                    <td><?= e((string)($item['ruta_archivo'] ?? '-')) ?></td>
                                    <td><?= e((string)($item['extension'] ?? '-')) ?></td>
                                    <td><?= e((string)($item['peso'] ?? '-')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if (!empty($integridad['alertas'])): ?>
                        <p><strong>Alertas:</strong> <?= e(implode(' | ', (array)$integridad['alertas'])) ?></p>
                    <?php endif; ?>
                <?php else: ?>
                    <p>No se encontro expediente documental asociado al credito en contexto.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="sec">
            <h2>Terminos y condiciones</h2>
            <ul>
                <?php foreach ($terminos as $term): ?>
                    <li><?= e((string)$term) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="sec" style="margin-top: 26px;">
            <p><strong>Representante:</strong> <?= e((string)($empresa['representante_legal'] ?? '')) ?></p>
            <p style="color:#6b7280; font-size:12px;">Documento generado automaticamente por InversKC para envio comercial al cliente.</p>
        </div>
    </div>
</body>
</html>
