<?php
session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Detalle de Venta</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <link rel="shortcut icon" href="/lp3/favicon.ico" type="image/x-icon">

    <!-- Estilos -->
    <style>
        .titulo {
            font-weight: bold;
            font-size: 24px;
            margin-bottom: 20px;
            color: #2c3e50;
            text-align: center;
        }

        .detalle-cabecera {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .detalle-cabecera th, .detalle-cabecera td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .detalle-cabecera th {
            background-color: #808080;
            color: #fff;
        }

        .detalle-cabecera td {
            background-color: #F8F8FF;
        }

        .table-detalle {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .table-detalle th, .table-detalle td {
            padding: 10px;
            text-align: center;
            border: 1px solid #ddd;
        }

        .table-detalle th {
            background-color: #696969;
            color: #ffffff;
        }

        .table-detalle td {
            background-color: #F8F8FF;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .alert {
            padding: 15px;
            background-color: #f2dede;
            color: #a94442;
            border: 1px solid #ebccd1;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .alert-info {
            background-color: #d9edf7;
            color: #31708f;
            border-color: #bce8f1;
        }

        .alert-danger {
            background-color: #f2dede;
            color: #a94442;
            border-color: #ebccd1;
        }

        .estado {
            font-weight: bold;
            color: white;
            border-radius: 10px;
            padding: 5px 10px;
            text-transform: uppercase;
            display: inline-block;
        }

        .estado-finalizado {
            background-color: #006400;
        }

        .estado-pendiente {
            background-color: #f39c12;
        }

        .estado-anulado {
            background-color: #ff0000;
            color: white;
        }

        .total-row {
            font-weight: bold;
            background-color: #e8f4f8 !important;
        }

        .text-right {
            text-align: right;
        }

        .text-left {
            text-align: left;
        }
    </style>
    <?php require 'menu/css_lte.ctp'; ?>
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
                                <h2 class="text-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="22" fill="currentColor" class="bi bi-receipt" viewBox="0 0 16 16">
                                        <path d="M1.92.506a.5.5 0 0 1 .434.14L3 1.293l.646-.647a.5.5 0 0 1 .708 0L5 1.293l.646-.647a.5.5 0 0 1 .708 0L7 1.293l.646-.647a.5.5 0 0 1 .708 0L9 1.293l.646-.647a.5.5 0 0 1 .708 0l.646.647.646-.647a.5.5 0 0 1 .708 0l.646.647.646-.647a.5.5 0 0 1 .801.13l.5 1A.5.5 0 0 1 15 2v12a.5.5 0 0 1-.053.224l-.5 1a.5.5 0 0 1-.8.13L13 14.707l-.646.647a.5.5 0 0 1-.708 0L11 14.707l-.646.647a.5.5 0 0 1-.708 0L9 14.707l-.646.647a.5.5 0 0 1-.708 0L7 14.707l-.646.647a.5.5 0 0 1-.708 0L5 14.707l-.646.647a.5.5 0 0 1-.708 0L3 14.707l-.646.647a.5.5 0 0 1-.801-.13l-.5-1A.5.5 0 0 1 1 14V2a.5.5 0 0 1 .053-.224l.5-1a.5.5 0 0 1 .367-.27zm.912 1.429l-.5 1a.5.5 0 0 1-.032.14V14h12V2.075a.5.5 0 0 1-.032-.14l-.5-1a.5.5 0 0 1-.343-.253L12 2.118l-.646-.647a.5.5 0 0 0-.708 0L10 2.118l-.646-.647a.5.5 0 0 0-.708 0L8 2.118l-.646-.647a.5.5 0 0 0-.708 0L6 2.118l-.646-.647a.5.5 0 0 0-.708 0L4 2.118l-.646-.647a.5.5 0 0 0-.708 0L2 2.118l-.146-.147a.5.5 0 0 1-.242-.402z"/>
                                        <path d="M3 4.5a.5.5 0 0 1 .5-.5h6a.5.5 0 1 1 0 1h-6a.5.5 0 0 1-.5-.5m0 2a.5.5 0 0 1 .5-.5h6a.5.5 0 1 1 0 1h-6a.5.5 0 0 1-.5-.5m0 2a.5.5 0 0 1 .5-.5h6a.5.5 0 1 1 0 1h-6a.5.5 0 0 1-.5-.5m0 2a.5.5 0 0 1 .5-.5h6a.5.5 0 0 1 0 1h-6a.5.5 0 0 1-.5-.5m8-6a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 0 1h-1a.5.5 0 0 1-.5-.5m0 2a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 0 1h-1a.5.5 0 0 1-.5-.5m0 2a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 0 1h-1a.5.5 0 0 1-.5-.5m0 2a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 0 1h-1a.5.5 0 0 1-.5-.5"/>
                                    </svg>
                                    Detalle de Venta
                                </h2>
                                <div class="box-tools">
                                    <a href="ventas_index.php" class="btn btn-primary btn-sm pull-right" title="Volver">
                                        <i class="fa fa-arrow-left"></i> Volver
                                    </a>
                                    <a href="venta_imprimir.php?id=<?php echo $_GET['id']; ?>" 
                                       class="btn btn-success btn-sm pull-right" 
                                       style="margin-right: 5px;" 
                                       target="_blank"
                                       title="Imprimir Factura">
                                        <i class="fa fa-print"></i> Imprimir
                                    </a>
                                </div>
                            </div>
                            <div class="box-body">
                                <?php
                                if (!empty($_GET['id'])) {
                                    $ven_cod = $_GET['id'];
                                    $venta = consultas::get_datos("SELECT * FROM v_venta_completa WHERE ven_cod = $ven_cod ORDER BY ven_det_cod");

                                    if (!empty($venta)) {
                                        $cabecera = $venta[0];
                                        
                                        // Calcular totales
                                        $subtotal = 0;
                                        $iva_total = 0;
                                        $total_general = 0;

                                        foreach ($venta as $detalle) {
                                            $subtotal += $detalle['subtotal'];
                                            $iva_total += $detalle['iva'];
                                            $total_general += $detalle['total_detalle'];
                                        }

                                        // Determinar clase de estado
                                        $clase_estado = '';
                                        $texto_estado = '';
                                        switch ($cabecera['id_estado']) {
                                            case 1:
                                                $clase_estado = 'estado-pendiente';
                                                $texto_estado = 'PENDIENTE';
                                                break;
                                            case 5:
                                                $clase_estado = 'estado-finalizado';
                                                $texto_estado = 'PAGADO';
                                                break;
                                            case 3:
                                                $clase_estado = 'estado-anulado';
                                                $texto_estado = 'ANULADA';
                                                break;
                                            default:
                                                $clase_estado = 'estado-pendiente';
                                                $texto_estado = 'DESCONOCIDO';
                                        }
                                        ?>
                                        <table class="table detalle-cabecera">
                                            <tr>
                                                <th width="15%">Factura N°:</th>
                                                <td width="35%"><?php echo $cabecera['nro_factura']; ?></td>
                                                <th width="15%">Fecha:</th>
                                                <td width="35%"><?php echo date('d/m/Y', strtotime($cabecera['ven_fecha'])); ?></td>
                                            </tr>
                                            <tr>
                                                <th>Estado:</th>
                                                <td class="text-center">
                                                    <span class="estado <?php echo $clase_estado; ?>">
                                                        <?php echo $texto_estado; ?>
                                                    </span>
                                                </td>
                                                <th>Condición:</th>
                                                <td><?php echo $cabecera['condicion_pago']; ?></td>
                                            </tr>
                                            <tr>
                                                <th>Cliente:</th>
                                                <td><?php echo $cabecera['cliente']; ?></td>
                                                <th>Sucursal:</th>
                                                <td><?php echo $cabecera['suc_descri']; ?></td>
                                            </tr>
                                            <tr>
                                                <th>Vendedor:</th>
                                                <td><?php echo $cabecera['empleado']; ?></td>
                                                <th>Usuario Sistema:</th>
                                                <td><?php echo $cabecera['usu_nick']; ?></td>
                                            </tr>
                                            <?php if (!empty($cabecera['observaciones'])): ?>
                                            <tr>
                                                <th>Observaciones:</th>
                                                <td colspan="3"><?php echo $cabecera['observaciones']; ?></td>
                                            </tr>
                                            <?php endif; ?>
                                            <tr>
                                                <th>Timbrado:</th>
                                                <td><?php echo $cabecera['nro_timbrado']; ?></td>
                                                <th>Tipo Comprobante:</th>
                                                <td><?php echo $cabecera['tipo_comprobante']; ?></td>
                                            </tr>
                                        </table>

                                        <h4>Detalles de la Venta</h4>
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-hover table-detalle">
                                                <thead>
                                                    <tr>
                                                        <th width="5%">N°</th>
                                                        <th width="30%">Producto</th>
                                                        <th width="10%">Cantidad</th>
                                                        <th width="15%">Precio Unitario</th>
                                                        <th width="10%">Desc.</th>
                                                        <th width="15%">Subtotal</th>
                                                        <th width="15%">Total</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($venta as $index => $detalle): ?>
                                                    <tr>
                                                        <td><?php echo $index + 1; ?></td>
                                                        <td class="text-left">
                                                            <?php echo $detalle['art_descri']; ?>
                                                            <br>
                                                            <small class="text-muted">IVA: <?php echo $detalle['tipo_impuesto']; ?></small>
                                                        </td>
                                                        <td><?php echo $detalle['cantidad']; ?></td>
                                                        <td><?php echo number_format($detalle['precio_unitario'], 0, ",", "."); ?> Gs.</td>
                                                        <td>
                                                            <?php if ($detalle['descuento'] > 0): ?>
                                                                <?php echo number_format($detalle['descuento'], 0); ?>%
                                                            <?php else: ?>
                                                                <span class="text-muted">-</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><?php echo number_format($detalle['subtotal'], 0, ",", "."); ?> Gs.</td>
                                                        <td><?php echo number_format($detalle['total_detalle'], 0, ",", "."); ?> Gs.</td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                    
                                                    <!-- Filas de totales -->
                                                    <tr class="total-row">
                                                        <td colspan="5" class="text-right" style="border-top: 2px solid #000;">
                                                            <strong>Subtotal:</strong>
                                                        </td>
                                                        <td colspan="2" style="border-top: 2px solid #000;">
                                                            <strong><?php echo number_format($subtotal, 0, ",", "."); ?> Gs.</strong>
                                                        </td>
                                                    </tr>
                                                    <tr class="total-row">
                                                        <td colspan="5" class="text-right">
                                                            <strong>IVA 10%:</strong>
                                                        </td>
                                                        <td colspan="2">
                                                            <strong><?php echo number_format($iva_total, 0, ",", "."); ?> Gs.</strong>
                                                        </td>
                                                    </tr>
                                                    <tr class="total-row">
                                                        <td colspan="5" class="text-right">
                                                            <strong>TOTAL GENERAL:</strong>
                                                        </td>
                                                        <td colspan="2" style="font-weight: bold; color: #003366; font-size: 1.1em;">
                                                            <strong><?php echo number_format($total_general, 0, ",", "."); ?> Gs.</strong>
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        <?php
                                    } else {
                                        echo "<div class='alert alert-info'>No se encontraron detalles para la venta N° " . htmlspecialchars($ven_cod) . ".</div>";
                                    }
                                } else {
                                    echo "<div class='alert alert-danger'>No se ha especificado una venta válida.</div>";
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

    <script>
        $(document).ready(function () {
            // Ocultar mensajes después de 4 segundos
            $("#mensaje").delay(4000).slideUp(200, function () {
                $(this).alert('close');
            });
        });
    </script>
</body>
</html>