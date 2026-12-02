<?php
$informe = $informe ?? [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(($informe['titulo'] ?? 'Informe GRI') . ' - Version imprimible') ?></title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 0;
            background: #f3f6fb;
            color: #1f2937;
        }

        .contenedor {
            max-width: 900px;
            margin: 24px auto;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
            padding: 36px;
        }

        h1 {
            margin: 0 0 8px;
            font-size: 28px;
            color: #0f3b7a;
        }

        .meta {
            margin: 0 0 24px;
            color: #64748b;
        }

        h2 {
            color: #0f3b7a;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 8px;
            margin-top: 28px;
            font-size: 21px;
        }

        p {
            line-height: 1.6;
            white-space: pre-wrap;
        }

        .acciones {
            display: flex;
            gap: 10px;
            margin-bottom: 18px;
        }

        .btn {
            border: 1px solid #0f3b7a;
            color: #0f3b7a;
            background: #ffffff;
            border-radius: 8px;
            padding: 10px 14px;
            text-decoration: none;
            font-size: 14px;
        }

        .btn-primario {
            background: #0f3b7a;
            color: #ffffff;
        }

        @media print {
            body {
                background: #ffffff;
            }

            .contenedor {
                margin: 0;
                box-shadow: none;
                border-radius: 0;
                max-width: 100%;
                padding: 0;
            }

            .acciones {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="contenedor">
        <div class="acciones">
            <button class="btn btn-primario" onclick="window.print()">Imprimir / Guardar PDF</button>
            <a class="btn" href="<?= e(ruta_url('informe-gri', ['id' => $informe['id'] ?? 0])) ?>">Volver al editor</a>
        </div>

        <h1><?= e($informe['titulo'] ?? 'Informe de Gestion') ?></h1>
        <p class="meta">Ano del informe: <?= e((string)($informe['anio_informe'] ?? date('Y'))) ?></p>

        <?php foreach (($informe['secciones'] ?? []) as $seccion): ?>
            <section>
                <h2><?= e($seccion['titulo']) ?></h2>
                <p><?= e($seccion['contenido'] ?? '') ?></p>
            </section>
        <?php endforeach; ?>

        <hr>
        <p><strong>Nota:</strong> Documento institucional para asamblea, con enfoque GRI y fines de planeacion empresarial.</p>
    </div>
</body>
</html>