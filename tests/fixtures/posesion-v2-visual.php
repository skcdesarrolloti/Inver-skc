<?php
declare(strict_types=1);

$closed = (string)($_GET['closed'] ?? '') === '1';
$weights = [
    [
        'factor_code' => 'F1', 'factor_name' => 'Seguridad juridica', 'factor_weight' => 0.6,
        'subfactor_code' => 'SF1', 'subfactor_name' => 'Continuidad de la posesion',
        'subfactor_weight' => 1.0, 'global_weight' => 0.6, 'nature' => 'Directa',
        'definition' => 'Continuidad material y temporal acreditada de los actos posesorios.',
        'required_evidence' => 'Declaraciones, recibos, documentos fechados y verificacion de campo.',
        'observation_method' => 'Contraste documental, entrevista e inspeccion.',
        'limitations' => 'La antiguedad debe sustentarse con fuentes verificables.',
    ],
    [
        'factor_code' => 'F2', 'factor_name' => 'Riesgo de controversia', 'factor_weight' => 0.4,
        'subfactor_code' => 'SF2', 'subfactor_name' => 'Controversias identificadas',
        'subfactor_weight' => 1.0, 'global_weight' => 0.4, 'nature' => 'Inversa',
        'definition' => 'Ausencia o control suficiente de controversias que debiliten la posesion.',
        'required_evidence' => 'Certificados, consultas de procesos y declaraciones contrastadas.',
        'observation_method' => 'Busqueda documental y contraste con las partes.',
        'limitations' => 'Las consultas dependen de la cobertura y fecha de las bases revisadas.',
    ],
];
$ratings = [
    'SF1' => ['consultant_incidence' => ['Consultor QA|1001' => 0.30], 'observed_degree' => 0.80, 'evidence' => 'Recibos y visita concordantes.', 'source' => 'Expediente 25-001', 'justification' => 'La evidencia acredita continuidad suficiente.'],
    'SF2' => ['consultant_incidence' => ['Consultor QA|1001' => 0.20], 'observed_degree' => 0.50, 'evidence' => 'Consulta sin proceso activo, con informacion parcial.', 'source' => 'Consulta judicial 2026-08-11', 'justification' => 'La prueba disponible es mixta y exige cautela.'],
];
$resultRows = [
    array_merge($weights[0], $ratings['SF1'], ['consulted_incidence' => 0.30, 'contribution' => 0.144]),
    array_merge($weights[1], $ratings['SF2'], ['consulted_incidence' => 0.20, 'contribution' => 0.040]),
];
$config = [
    'avaluoKey' => 'AVP-QA-001',
    'scale' => [
        'levels' => [],
        'entries' => [],
        'consolidated_matrix' => [[1,.5,.25,.142857,.111111],[2,1,.5,.285714,.222222],[4,2,1,.571429,.444444],[7,3.5,1.75,1,.777778],[9,4.5,2.25,1.285714,1]],
        'metrics' => ['weights' => [1/23,2/23,4/23,7/23,9/23], 'cr' => 0],
        'idealized' => ['muy_desfavorable' => 1/9, 'desfavorable' => 2/9, 'intermedio' => 4/9, 'favorable' => 7/9, 'muy_favorable' => 1],
        'version' => 'qa1234567890',
    ],
    'neutralWeights' => $weights,
    'consultants' => [['nombre_perito' => 'Consultor QA', 'numero_documento' => '1001']],
    'responsibleExperts' => [['nombre' => 'Perito responsable QA', 'raa' => 'RAA-QA-001']],
    'caseInfo' => ['clave' => 'AVP-QA-001', 'codigo' => 'EXP-QA-001', 'consecutivo' => 'AVP-2026-001', 'solicitante' => 'Solicitante QA', 'destinatario' => 'Juzgado QA', 'direccion' => 'Calle de prueba 1', 'matricula' => '060-QA'],
    'caseDetails' => ['radicado' => 'QA-2026-0001', 'tipo_proceso' => 'Proceso declarativo', 'juzgado' => 'Juzgado QA', 'resumen_juridico' => 'Antecedente jurídico de prueba.'],
    'context' => ['content_html' => '<p>Antecedentes particulares guardados en el numeral 6.4 para el caso QA.</p>', 'updated_at' => '2026-08-11 13:00:00'],
    'checklist' => [['documento' => 'Certificado de tradición', 'estado' => 'Aportado', 'referencia' => 'CT-QA-001.pdf']],
    'savedResult' => $closed ? [
        'avaluo_clave' => 'AVP-QA-001', 'status' => 'closed', 'result_version' => 1,
        'closed_at' => '2026-08-11 14:00:00', 'saved_at' => '2026-08-11 14:00:00',
        'payload' => [
            'base' => ['value' => 100000000, 'date' => '2026-08-11', 'source' => 'Informe urbano QA', 'report_reference' => 'URB-001', 'linked_key' => 'URB-QA'],
            'ratings' => $ratings, 'responsible_experts' => [['nombre' => 'Perito responsable QA', 'raa' => 'RAA-QA-001']], 'weights' => $weights,
            'scale' => [],
            'result' => ['coefficient' => 0.184, 'affectation' => 0.184, 'complement' => 0.816, 'base_value' => 100000000, 'possession_value' => 18400000, 'remaining_value' => 81600000, 'global_weight_sum' => 1, 'rows' => $resultRows],
            'report_snapshot' => [
                'case_metadata' => ['clave' => 'AVP-QA-001', 'codigo' => 'EXP-QA-001', 'consecutivo' => 'AVP-2026-001', 'solicitante' => 'Solicitante QA', 'destinatario' => 'Juzgado QA', 'direccion' => 'Calle de prueba 1', 'matricula' => '060-QA'],
                'case_details' => ['radicado' => 'QA-2026-0001', 'tipo_proceso' => 'Proceso declarativo', 'juzgado' => 'Juzgado QA'],
                'context' => ['content_html' => '<p>Antecedentes particulares guardados en el numeral 6.4 para el caso QA.</p>', 'updated_at' => '2026-08-11 13:00:00'],
                'consultants' => [['nombre_perito' => 'Consultor QA', 'numero_documento' => '1001']],
                'individual_evaluations' => [[
                    'consultant' => ['nombre_perito' => 'Consultor QA', 'profesion' => 'Avaluador', 'tipo_documento' => 'CC', 'numero_documento' => '1001', 'registro' => 'RAA-CONS-001'],
                    'panel_id' => 'Consultor QA|1001', 'scenario' => 'N', 'complete' => true, 'missing' => [],
                    'factors' => [
                        ['factor_code' => 'F1', 'factor_name' => 'Seguridad juridica', 'priority' => 0.60],
                        ['factor_code' => 'F2', 'factor_name' => 'Riesgo de controversia', 'priority' => 0.40],
                    ],
                    'factor_metrics' => ['n' => 2, 'lambda_max' => 2, 'ci' => 0, 'ri' => 0, 'cr' => 0, 'weights' => [0.60, 0.40]],
                    'subfactors' => [
                        ['factor_code' => 'F1', 'factor_name' => 'Seguridad juridica', 'subfactor_code' => 'SF1', 'subfactor_name' => 'Continuidad de la posesion', 'local_priority' => 1, 'individual_global_priority' => 0.60],
                        ['factor_code' => 'F2', 'factor_name' => 'Riesgo de controversia', 'subfactor_code' => 'SF2', 'subfactor_name' => 'Controversias identificadas', 'local_priority' => 1, 'individual_global_priority' => 0.40],
                    ],
                    'subfactor_metrics' => [
                        'F1' => ['n' => 1, 'lambda_max' => 1, 'ci' => 0, 'ri' => 0, 'cr' => 0, 'weights' => [1]],
                        'F2' => ['n' => 1, 'lambda_max' => 1, 'ci' => 0, 'ri' => 0, 'cr' => 0, 'weights' => [1]],
                    ],
                ]],
                'checklist' => [['documento' => 'Certificado de tradición', 'estado' => 'Aportado', 'referencia' => 'CT-QA-001.pdf']],
                'captured_at' => '2026-08-11 14:00:00',
            ],
        ],
        'narrative' => [],
    ] : [],
    'saveScaleUrl' => '#', 'saveResultUrl' => '#', 'saveReportUrl' => '#',
];
?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>QA AHP posesion</title><link rel="stylesheet" href="../../assets/css/styles.css">
<style>body{background:#eef3f9;padding:24px;font-family:Arial,sans-serif}.qa-wrap{max-width:1320px;margin:auto}.form-control,.form-select{width:100%;box-sizing:border-box;border:1px solid #c7d2e0;border-radius:6px;padding:8px}.form-label{display:block;font-weight:600}.btn{border:1px solid #2f67bf;border-radius:6px;padding:8px 12px;background:white;color:#244d83}.btn-primary{background:#2f67bf;color:white}.d-none{display:none!important}.mt-2{margin-top:.5rem}.mt-3{margin-top:1rem}.mt-4{margin-top:1.5rem}.w-100{width:100%}</style>
</head><body><main class="qa-wrap"><input type="hidden" name="csrf_token" value="qa">
<h1>Avaluo de posesion - prueba visual</h1>
<div id="posesion_v2_escala_root"></div><div id="posesion_v2_calificacion_root"></div><div id="posesion_v2_resultado_root"></div><div id="posesion_v2_informe_root"></div>
</main>
<?php if ((string)($_GET['fallback'] ?? '') === '1'): ?>
<script type="application/json" id="posesion_v2_config_json"><?= json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script>window.PosesionAHPV2Config=JSON.parse(document.getElementById('posesion_v2_config_json').textContent||'{}');</script>
<script src="../../assets/js/no-existe-posesion-v2.js"></script>
<script><?= file_get_contents(__DIR__ . '/../../assets/js/avaluo-posesion-v2.js') ?></script>
<?php else: ?>
<script>window.PosesionAHPV2Config=<?= json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script><script src="../../assets/js/avaluo-posesion-v2.js"></script>
<?php endif; ?>
</body></html>
