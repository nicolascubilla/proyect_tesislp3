<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Detalle de Nota de Crédito</title>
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
        .estado {
            font-weight: bold;
            color: #fff;
            border-radius: 5px;
            padding: 5px 10px;
            text-transform: uppercase;
        }
        .estado-aprobado { background-color: #28a745; }
        .estado-pendiente { background-color: #ffc107; }
        .estado-anulado { background-color: #dc3545; }
        .total {
            font-weight: bold;
            background-color: #343a40;
            color: #fff;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .alert-info { background-color: #d1ecf1; color: #0c5460; }
        .alert-danger { background-color: #f8d7da; color: #721c24; }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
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
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="bi bi-file-earmark-text" viewBox="0 0 16 16" style="vertical-align: middle; margin-right: 8px;">
                                        <path d="M5.5 7a.5.5 0 0 0 0 1h5a.5.5 0 0 0 0-1h-5zM5 9.5a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5zm0 2a.5.5 0 0 1 .5-.5h2a.5.5 0 0 1 0 1h-2a.5.5 0 0 1-.5-.5z"/>
                                        <path d="M9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V4.5L9.5 0zm0 1v2A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h5.5z"/>
                                    </svg>
                                    Detalle de Nota de Crédito
                                </h1>

                                <div class="box-tools">
                                    <a href="nota_credito_compras_index.php" class="btn btn-primary btn-sm pull-right" title="Volver">
                                        <i class="fa fa-arrow-left"></i> Volver
                                    </a>
                                </div>
                            </div>
                            <div class="box-body">
                                <?php
                                if (!empty($_GET['id_factura'])) {
                                    $id_factura = $_GET['id_factura'];
                                    
                                    // Consulta para obtener la cabecera de la nota de crédito
                                    $query_cabecera = "
                                        SELECT 
                                            n.id_nota_credito,
                                            n.id_factura,
                                            to_char(n.fecha_nota, 'DD/MM/YYYY HH24:MI') AS fecha_nota,
                                            n.monto_nota,
                                            e.nombre AS estado,
                                            n.motivo,
                                            s.suc_descri AS sucursal,
                                            u.usu_nick AS usuario,
                                            f.prv_cod,
                                            p.prv_razonsocial,
                                            p.prv_ruc,
                                            f.timbrado,
                                            f.id_factu_proveedor,
                                            f.fecha_emision as fecha_factura,
                                            f.monto_total as monto_factura
                                        FROM nota_credito n
                                        JOIN estado e ON n.id_estado = e.id_estado
                                        JOIN sucursal s ON n.id_sucursal = s.id_sucursal
                                        JOIN usuarios u ON n.usu_cod = u.usu_cod
                                        JOIN factura_compras f ON n.id_factura = f.id_factura
                                        JOIN proveedor p ON f.prv_cod = p.prv_cod
                                        WHERE n.id_factura = $id_factura
                                    ";

                                    $cabeceras = consultas::get_datos($query_cabecera);

                                    if (!empty($cabeceras)) {
                                        $cabecera = $cabeceras[0];
                                        ?>

                                        <!-- Cabecera de la nota de crédito -->
                                        <table class="detalle-cabecera">
                                            <tr>
                                                <th width="20%">N° Nota de Crédito:</th>
                                                <td width="30%"><?php echo $cabecera['id_nota_credito']; ?></td>
                                                <th width="20%">Fecha Nota:</th>
                                                <td width="30%"><?php echo $cabecera['fecha_nota']; ?></td>
                                            </tr>
                                            <tr>
                                                <th>Estado:</th>
                                                <td>
                                                    <span class="estado 
                                                        <?php 
                                                            echo $cabecera['estado'] == 'APROBADO' ? 'estado-aprobado' : 
                                                            ($cabecera['estado'] == 'ANULADO' ? 'estado-anulado' : 'estado-pendiente');
                                                        ?>">
                                                        <?php echo $cabecera['estado']; ?>
                                                    </span>
                                                </td>
                                                <th>Usuario:</th>
                                                <td><?php echo $cabecera['usuario']; ?></td>
                                            </tr>
                                            <tr>
                                                <th>Proveedor:</th>
                                                <td><?php echo htmlspecialchars($cabecera['prv_razonsocial']); ?></td>
                                                <th>RUC:</th>
                                                <td><?php echo $cabecera['prv_ruc']; ?></td>
                                            </tr>
                                            <tr>
                                                <th>Factura Relacionada:</th>
                                                <td><?php echo $cabecera['id_factu_proveedor']; ?></td>
                                                <th>Timbrado:</th>
                                                <td><?php echo $cabecera['timbrado']; ?></td>
                                            </tr>
                                            <tr>
                                                <th>Fecha Factura:</th>
                                                <td><?php echo date('d/m/Y', strtotime($cabecera['fecha_factura'])); ?></td>
                                                <th>Sucursal:</th>
                                                <td><?php echo $cabecera['sucursal']; ?></td>
                                            </tr>
                                            <tr>
                                                <th>Motivo:</th>
                                                <td colspan="3"><?php echo htmlspecialchars($cabecera['motivo']); ?></td>
                                            </tr>
                                        </table>

                                        <!-- Detalles de la factura original -->
                                        <h4>Detalles de la Factura Original</h4>
                                        <?php
                                        // Consulta para obtener los detalles de la factura
                                        $query_detalles = "
                                            SELECT 
                                                dfc.material_id,
                                                m.nombre_material,
                                                dfc.cantidad,
                                                dfc.costo_unitario,
                                                dfc.subtotal,
                                                dfc.iva_5,
                                                dfc.iva_10,
                                                d.dep_descri
                                            FROM detalle_factura_compra dfc
                                            JOIN material m ON dfc.material_id = m.material_id
                                            JOIN deposito d ON dfc.dep_cod = d.dep_cod
                                            WHERE dfc.id_factura = $id_factura
                                        ";

                                        $detalles = consultas::get_datos($query_detalles);

                                        if (!empty($detalles)) {
                                            $total_iva5 = 0;
                                            $total_iva10 = 0;
                                            $total_subtotal = 0;
                                            ?>
                                            <table class="table-detalle">
                                                <thead>
                                                    <tr>
                                                        <th>#</th>
                                                        <th>Material</th>
                                                        <th>Deposito</th>
                                                        <th>Cantidad</th>
                                                        <th>Costo Unitario</th>
                                                        <th>IVA 5%</th>
                                                        <th>IVA 10%</th>
                                                        <th>Subtotal</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    foreach ($detalles as $index => $detalle) {
                                                        $total_iva5 += $detalle['iva_5'];
                                                        $total_iva10 += $detalle['iva_10'];
                                                        $total_subtotal += $detalle['subtotal'];
                                                        ?>
                                                        <tr>
                                                            <td><?php echo ($index + 1); ?></td>
                                                            <td style="text-align: left;"><?php echo htmlspecialchars($detalle['nombre_material']); ?></td>
                                                            <td><?php echo htmlspecialchars($detalle['dep_descri']); ?></td>
                                                            <td><?php echo number_format($detalle['cantidad'], 0, ",", "."); ?></td>
                                                            <td class="text-right"><?php echo number_format($detalle['costo_unitario'], 0, ",", "."); ?></td>
                                                            <td class="text-right"><?php echo number_format($detalle['iva_5'], 0, ",", "."); ?></td>
                                                            <td class="text-right"><?php echo number_format($detalle['iva_10'], 0, ",", "."); ?></td>
                                                            <td class="text-right"><?php echo number_format($detalle['subtotal'], 0, ",", "."); ?></td>
                                                        </tr>
                                                        <?php
                                                    }
                                                    ?>
                                                    <!-- Totales -->
                                                    <tr class="total">
                                                        <td colspan="5" style="text-align: right; font-weight: bold;">SUBTOTAL:</td>
                                                        <td class="text-right"><?php echo number_format($total_iva5, 0, ",", "."); ?></td>
                                                        <td class="text-right"><?php echo number_format($total_iva10, 0, ",", "."); ?></td>
                                                        <td class="text-right"><?php echo number_format($total_subtotal, 0, ",", "."); ?></td>
                                                    </tr>
                                                    <tr class="total">
                                                        <td colspan="5" style="text-align: right; font-weight: bold;">TOTAL FACTURA:</td>
                                                        <td colspan="2" class="text-right"><?php echo number_format($total_subtotal + $total_iva5 + $total_iva10, 0, ",", "."); ?></td>
                                                        <td></td>
                                                    </tr>
                                                    <tr class="total" style="background-color: #28a745;">
                                                        <td colspan="5" style="text-align: right; font-weight: bold;">MONTO NOTA DE CRÉDITO:</td>
                                                        <td colspan="2" class="text-right" style="font-weight: bold; font-size: 16px;">
                                                            <?php echo number_format($cabecera['monto_nota'], 0, ",", "."); ?>
                                                        </td>
                                                        <td></td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                            <?php
                                        } else {
                                            echo "<div class='alert alert-info'>No se encontraron detalles para la factura.</div>";
                                        }
                                        ?>

                                        <?php
                                    } else {
                                        echo "<div class='alert alert-info'>No se encontró la nota de crédito para la factura N° " . htmlspecialchars($id_factura) . ".</div>";
                                    }
                                } else {
                                    echo "<div class='alert alert-danger'>No se ha especificado una factura válida.</div>";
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