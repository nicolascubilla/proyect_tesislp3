<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Detalle de Libro de Ventas</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <link rel="shortcut icon" href="/lp3/favicon.ico" type="image/x-icon">

    <!-- Estilos -->
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f9;
            color: #333;
        }
        .titulo {
            font-weight: bold;
            font-size: 24px;
            margin-bottom: 20px;
            color: #2c3e50;
            text-align: center;
        }
        .detalle-cabecera, .table-detalle {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .detalle-cabecera th, .detalle-cabecera td, .table-detalle th, .table-detalle td {
            padding: 10px;
            text-align: left;
            border: 1px solid #ddd;
        }
        .detalle-cabecera th, .table-detalle th {
            background-color: #5a5c69;
            color: #fff;
            text-align: center;
        }
        .detalle-cabecera td {
            background-color: #f8f9fc;
        }
        .table-detalle td {
            text-align: center;
            background-color: #f8f9fc;
        }
        .total {
            font-weight: bold;
            background-color: #343a40;
            color: #4e9e20ff;
            text-align: center;
        }
        .monto {
            text-align: right;
            font-family: 'Courier New', monospace;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .alert-info { background-color: #d1ecf1; color: #0c5460; }
        .alert-danger { background-color: #f8d7da; color: #721c24; }
        .iva-section {
            background-color: #e8f4f8;
            border-left: 4px solid #17a2b8;
        }
        .exento-section {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
        }
    </style>
    <?php
    session_start();
    require 'menu/css_lte.ctp'; 
    ?>
</head>
<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <!-- Cabecera y barra de herramientas -->
        <?php require 'menu/header_lte.ctp'; ?>
        <?php require 'menu/toolbar_lte.ctp'; ?>

        <div class="content-wrapper">
            <div class="content">
                <div class="row">
                    <div class="col-lg-13 col-md-13 col-sm-13">
                        <div class="box box-primary">
                            <div class="box-header">
                                <h1 class="text-center titulo">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="bi bi-receipt" viewBox="0 0 16 16" style="vertical-align: middle; margin-right: 8px;">
                                        <path d="M1.92.506a.5.5 0 0 1 .434.14L3 1.293l.646-.647a.5.5 0 0 1 .708 0L5 1.293l.646-.647a.5.5 0 0 1 .708 0L7 1.293l.646-.647a.5.5 0 0 1 .708 0L9 1.293l.646-.647a.5.5 0 0 1 .708 0l.646.647.646-.647a.5.5 0 0 1 .708 0l.646.647.646-.647a.5.5 0 0 1 .801.13l.5 1A.5.5 0 0 1 15 2v12a.5.5 0 0 1-.053.224l-.5 1a.5.5 0 0 1-.8.13L13 14.707l-.646.647a.5.5 0 0 1-.708 0L11 14.707l-.646.647a.5.5 0 0 1-.708 0L9 14.707l-.646.647a.5.5 0 0 1-.708 0L7 14.707l-.646.647a.5.5 0 0 1-.708 0L5 14.707l-.646.647a.5.5 0 0 1-.708 0L3 14.707l-.646.647a.5.5 0 0 1-.801-.13l-.5-1A.5.5 0 0 1 1 14V2a.5.5 0 0 1 .053-.224l.5-1a.5.5 0 0 1 .367-.27zm.912 1.429l-.5 1a.5.5 0 0 1-.033.136L1 2v12l.399-.8a.5.5 0 0 1 .033-.136l.5-1a.5.5 0 0 1 .234-.21L2 12.291V3.709l.646-.647a.5.5 0 0 1 .708 0L4 3.709l.646-.647a.5.5 0 0 1 .708 0L6 3.709l.646-.647a.5.5 0 0 1 .708 0L8 3.709l.646-.647a.5.5 0 0 1 .708 0L10 3.709l.646-.647a.5.5 0 0 1 .708 0L12 3.709l.646-.647a.5.5 0 0 1 .708 0l.646.647v8.582l-.646.647a.5.5 0 0 1-.708 0L11 12.291l-.646.647a.5.5 0 0 1-.708 0L9 12.291l-.646.647a.5.5 0 0 1-.708 0L7 12.291l-.646.647a.5.5 0 0 1-.708 0L5 12.291l-.646.647a.5.5 0 0 1-.708 0L3 12.291l-.646.647a.5.5 0 0 1-.708 0l-.646-.647V3.709l.646-.647a.5.5 0 0 1 .708 0L3 3.709l.646-.647a.5.5 0 0 1 .708 0L5 3.709l.646-.647a.5.5 0 0 1 .708 0L7 3.709l.646-.647a.5.5 0 0 1 .708 0L9 3.709l.646-.647a.5.5 0 0 1 .708 0L11 3.709l.646-.647a.5.5 0 0 1 .708 0l.646.647v8.582l-.399.8a.5.5 0 0 1-.033.136l-.5 1a.5.5 0 0 1-.234.21L14 13.709V2.291l-.646.647a.5.5 0 0 1-.708 0L12 2.291l-.646.647a.5.5 0 0 1-.708 0L10 2.291l-.646.647a.5.5 0 0 1-.708 0L8 2.291l-.646.647a.5.5 0 0 1-.708 0L6 2.291l-.646.647a.5.5 0 0 1-.708 0L4 2.291l-.646.647a.5.5 0 0 1-.708 0L2 2.291l-.646-.647a.5.5 0 0 1 .078-.336z"/>
                                    </svg>
                                    Detalle de Libro de Ventas
                                </h1>

                                <div class="box-tools">
                                    <a href="libro_ventas_index.php" class="btn btn-primary btn-sm pull-right" title="Volver">
                                        <i class="fa fa-arrow-left"></i> Volver
                                    </a>
                                </div>
                            </div>
                            <div class="box-body">
                                <?php
                                if (!empty($_GET['lv_cod'])) {
                                    $lv_cod = $_GET['lv_cod'];
                                    $ventas = consultas::get_datos("SELECT * FROM v_libro_ventas WHERE lv_cod = $lv_cod");

                                    if (!empty($ventas)) {
                                        $cabecera = $ventas[0];
                                        ?>

                                        <!-- Cabecera del comprobante -->
                                        <table class="detalle-cabecera">
                                            <tr>
                                                <th>Código:</th>
                                                <td>LV-<?php echo $cabecera['lv_cod']; ?></td>
                                                <th>Fecha:</th>
                                                <td><?php echo $cabecera['fecha']; ?></td>
                                            </tr>
                                            <tr>
                                                <th>Cliente:</th>
                                                <td colspan="3"><?php echo $cabecera['cliente']; ?></td>
                                            </tr>
                                            <tr>
                                                <th>Comprobante:</th>
                                                <td><?php echo $cabecera['nro_comprobante']; ?></td>
                                                <th>Tipo:</th>
                                                <td><?php echo $cabecera['tipo_comprobante']; ?></td>
                                            </tr>
                                            <tr>
                                                <th>Sucursal:</th>
                                                <td><?php echo $cabecera['sucursal']; ?></td>
                                                <th>Usuario:</th>
                                                <td><?php echo $cabecera['usu_nick']; ?></td>
                                            </tr>
                                        </table>

                                        <!-- Detalles de los montos -->
                                        <h4>Detalles de Montos</h4>
                                        <table class="table-detalle">
                                            <thead>
                                                <tr>
                                                    <th>Concepto</th>
                                                    <th>Monto (Gs.)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <!-- Subtotal -->
                                                <tr>
                                                    <td><strong>SUBTOTAL</strong></td>
                                                    <td class="monto"><?php echo number_format($cabecera['subtotal'], 0, ",", "."); ?></td>
                                                </tr>

                                                <!-- IVA 5% -->
                                                <?php if ($cabecera['iva_5'] > 0): ?>
                                                <tr class="iva-section">
                                                    <td>IVA 5%</td>
                                                    <td class="monto"><?php echo number_format($cabecera['iva_5'], 0, ",", "."); ?></td>
                                                </tr>
                                                <?php endif; ?>

                                                <!-- IVA 10% -->
                                                <?php if ($cabecera['iva_10'] > 0): ?>
                                                <tr class="iva-section">
                                                    <td>IVA 10%</td>
                                                    <td class="monto"><?php echo number_format($cabecera['iva_10'], 0, ",", "."); ?></td>
                                                </tr>
                                                <?php endif; ?>

                                                <!-- Exento -->
                                                <?php if ($cabecera['exento'] > 0): ?>
                                                <tr class="exento-section">
                                                    <td>EXENTO</td>
                                                    <td class="monto"><?php echo number_format($cabecera['exento'], 0, ",", "."); ?></td>
                                                </tr>
                                                <?php endif; ?>

                                                <!-- Total -->
                                                <tr class="total">
                                                    <td><strong>TOTAL GENERAL</strong></td>
                                                    <td class="monto"><?php echo number_format($cabecera['total'], 0, ",", "."); ?></td>
                                                </tr>
                                            </tbody>
                                        </table>

                                        <!-- Información adicional -->
                                        <div class="alert alert-info">
                                            <strong>Información del Sistema:</strong><br>
                                            • Documento generado el: <?php echo date('d/m/Y H:i:s'); ?><br>
                                            • Registro del Libro de Ventas - Sistema de Gestión Comercial
                                        </div>

                                        <?php
                                    } else {
                                        echo "<div class='alert alert-info'>No se encontraron detalles para el registro LV-" . htmlspecialchars($lv_cod) . " en el libro de ventas.</div>";
                                    }
                                } else {
                                    echo "<div class='alert alert-danger'>No se ha especificado un registro válido del libro de ventas.</div>";
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php require 'menu/footer_lte.ctp'; ?>
    <?php require 'menu/js_lte.ctp'; ?>
</body>
</html>