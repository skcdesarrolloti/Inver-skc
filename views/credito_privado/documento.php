<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documento de credito</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; color: #1f2d3d; }
        .acciones { margin-bottom: 16px; }
        .acciones button, .acciones a {
            display: inline-block;
            border: 1px solid #1d4f91;
            color: #1d4f91;
            background: #fff;
            border-radius: 6px;
            padding: 8px 12px;
            text-decoration: none;
            margin-right: 6px;
            cursor: pointer;
        }
        @media print {
            .acciones { display: none; }
            body { margin: 0; }
        }
    </style>
</head>
<body>
    <div class="acciones">
        <button type="button" onclick="window.print()">Imprimir</button>
        <a href="javascript:history.back()">Volver</a>
    </div>

    <?= $documentoHtml ?>
</body>
</html>
