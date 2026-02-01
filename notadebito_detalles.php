<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Detalle de Nota de Débito</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <link rel="shortcut icon" href="/lp3/favicon.ico" type="image/x-icon">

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
        .detalle-cabecera, .info-section, .tabla-articulos {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .detalle-cabecera th, .detalle-cabecera td, .info-section th, .info-section td {
            padding: 10px;
            text-align: left;
            border: 1px solid #ddd;
        }
        .detalle-cabecera th, .info-section th {
            background-color: #5a5c69;
            color: #fff;
            text-align: center;
            width: 30%;
        }
        .detalle-cabecera td, .info-section td {
            background-color: #f8f9fc;
            width: 70%;
        }
        .tabla-articulos th {
            background-color: #dc3545;
            color: #fff;
            padding: 12px;
            text-align: center;
        }
        .tabla-articulos td {
            padding: 10px;
            border: 1px solid #ddd;
            background-color: #f8f9fc;
        }
        .section-title {
            background-color: #dc3545;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin: 20px 0 10px 0;
            font-weight: bold;
        }
        .articulos-title {
            background-color: #fd7e14;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin: 20px 0 10px 0;
            font-weight: bold;
        }
        .estado {
            font-weight: bold;
            color: #fff;
            border-radius: 5px;
            padding: 5px 10px;
            text-transform: uppercase;
        }
        .estado-activa { background-color: #28a745; }
        .estado-pendiente { background-color: #ffc107; color: #000; }
        .estado-anulada { background-color: #dc3545; }
        .motivo-section {
            background-color: #f8f9fc;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 15px;
            margin: 10px 0;
        }
        .total-section {
            background-color: #2c3e50;
            color: white;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
            text-align: right;
            font-weight: bold;
            font-size: 16px;
        }
        .nota-importante {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            padding: 15px;
            margin: 15px 0;
            border-left: 4px solid #f39c12;
        }
        .cantidad-badge {
            background-color: #3498db;
            color: white;
            padding: 5px 12px;
            border-radius: 15px;
            font-weight: bold;
            font-size: 14px;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .alert-info { background-color: #d1ecf1; color: #0c5460; }
        .alert-danger { background-color: #f8d7da; color: #721c24; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .monto { font-family: 'Courier New', monospace; }
    </style>
    <?php
    session_start();
    require 'menu/css_lte.ctp'; 
    ?>
</head>
<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <?php require 'menu/header_lte.ctp'; ?>
        <?php require 'menu/toolbar_lte.ctp'; ?>

        <div class="content-wrapper">
            <div class="content">
                <div class="row">
                    <div class="col-lg-12 col-md-12">
                        <div class="box box-primary">
                            <div class="box-header">
                                <h1 class="text-center titulo">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="bi bi-file-earmark-plus" viewBox="0 0 16 16" style="vertical-align: middle; margin-right: 8px;">
                                        <path d="M8 6.5a.5.5 0 0 1 .5.5v1.5H10a.5.5 0 0 1 0 1H8.5V11a.5.5 0 0 1-1 0V9.5H6a.5.5 0 0 1 0-1h1.5V7a.5.5 0 0 1 .5-.5z"/>
                                        <path d="M14 4.5V14a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V2a2 2 0 0 1 2-2h5.5L14 4.5zm-3 0A1.5 1.5 0 0 1 9.5 3V1H4a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V4.5h-2z"/>
                                    </svg>
                                    Detalle de Nota de Débito
                                </h1>

                                <div class="box-tools">
                                    <a href="nota_debito_ventas.php" class="btn btn-primary btn-sm pull-right" title="Volver">
                                        <i class="fa fa-arrow-left"></i> Volver
                                    </a>
                                </div>
                            </div>
                            <div class="box-body">
                                <?php
                                if (!empty($_GET['nd_cod'])) {
                                    $nd_cod = $_GET['nd_cod'];
                                    $cabeceras = consultas::get_datos("SELECT DISTINCT * FROM v_nota_debito_ventas_completo WHERE nd_cod = $nd_cod");
                                    $detalles = consultas::get_datos("SELECT * FROM v_nota_debito_ventas_completo WHERE nd_cod = $nd_cod");

                                    if (!empty($cabeceras)) {
                                        $cabecera = $cabeceras[0];
                                        $total_items = 0;
                                        $total_general = 0;
                                        $total_iva = 0;
                                        $total_con_iva = 0;
                                        
                                        // Obtener nombre completo del cliente
                                        $cliente = consultas::get_datos("SELECT cli_nombre || ' ' || cli_apellido as cliente 
                                                                       FROM clientes WHERE cli_cod = " . $cabecera['cli_cod']);
                                        $nombre_cliente = $cliente[0]['cliente'] ?? 'Cliente no encontrado';
                                        
                                        // Determinar clase del estado
                                        $estado_class = '';
                                        switch(strtoupper($cabecera['nombre'])) {
                                            case 'ACTIVA':
                                                $estado_class = 'estado-activa';
                                                break;
                                            case 'PENDIENTE':
                                                $estado_class = 'estado-pendiente';
                                                break;
                                            case 'ANULADA':
                                                $estado_class = 'estado-anulada';
                                                break;
                                            default:
                                                $estado_class = 'estado-activa';
                                        }
                                        ?>

                                        <!-- Nota Importante -->
                                        <div class="nota-importante">
                                            <h4><i class="fa fa-exclamation-triangle"></i> Nota Importante</h4>
                                            <p>Esta nota de débito representa un <strong>cargo adicional</strong> a la factura original. 
                                            Los artículos listados a continuación han sido agregados como complemento a la venta inicial.</p>
                                        </div>

                                        <!-- Información Principal -->
                                        <div class="section-title">INFORMACIÓN PRINCIPAL</div>
                                        <table class="detalle-cabecera">
                                            <tr>
                                                <th>Código Nota:</th>
                                                <td>ND-<?php echo $cabecera['nd_cod']; ?></td>
                                            </tr>
                                            <tr>
                                                <th>N° Comprobante:</th>
                                                <td><?php echo $cabecera['nro_comprobante']; ?></td>
                                            </tr>
                                            <tr>
                                                <th>Código Venta:</th>
                                                <td><?php echo $cabecera['ven_cod']; ?></td>
                                            </tr>
                                            <tr>
                                                <th>Fecha Emisión:</th>
                                                <td><?php echo date('d/m/Y H:i', strtotime($cabecera['fecha'])); ?></td>
                                            </tr>
                                            <tr>
                                                <th>Estado:</th>
                                                <td>
                                                    <span class="estado <?php echo $estado_class; ?>">
                                                        <?php echo $cabecera['nombre']; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        </table>

                                        <!-- Información del Cliente -->
                                        <div class="section-title">INFORMACIÓN DEL CLIENTE</div>
                                        <table class="info-section">
                                            <tr>
                                                <th>Cliente:</th>
                                                <td><?php echo $nombre_cliente; ?></td>
                                            </tr>
                                            <tr>
                                                <th>Código Cliente:</th>
                                                <td><?php echo $cabecera['cli_cod']; ?></td>
                                            </tr>
                                        </table>

                                        <!-- Motivo -->
                                        <div class="section-title">MOTIVO DE LA NOTA DE DÉBITO</div>
                                        <div class="motivo-section">
                                            <?php echo nl2br(htmlspecialchars($cabecera['motivo'])); ?>
                                        </div>

                                        <!-- ARTÍCULOS ADICIONALES -->
                                        <div class="articulos-title">
                                            <i class="fa fa-plus-circle"></i> ARTÍCULOS ADICIONALES FACTURADOS
                                        </div>
                                        <table class="tabla-articulos">
                                            <thead>
                                                <tr>
                                                    <th width="5%">#</th>
                                                    <th width="45%">ARTÍCULO</th>
                                                    <th width="10%" class="text-center">CANTIDAD</th>
                                                    <th width="15%" class="text-center">PRECIO UNIT.</th>
                                                    <th width="15%" class="text-center">SUBTOTAL</th>
                                                    <th width="10%" class="text-center">IVA</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php 
                                                $contador = 1;
                                                foreach ($detalles as $detalle): 
                                                    $total_items += $detalle['cantidad'];
                                                    $total_general += $detalle['subtotal'];
                                                    $total_iva += $detalle['iva'];
                                                    $total_con_iva += $detalle['total'];
                                                ?>
                                                <tr>
                                                    <td class="text-center"><?php echo $contador++; ?></td>
                                                    <td>
                                                        <strong><?php echo $detalle['articulo']; ?></strong>
                                                        <br><small class="text-muted">Código: <?php echo $detalle['art_cod']; ?></small>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="cantidad-badge">
                                                            <?php echo number_format($detalle['cantidad'], 0); ?>
                                                        </span>
                                                    </td>
                                                    <td class="text-right monto"><?php echo number_format($detalle['precio_unitario'], 0, ',', '.'); ?> Gs.</td>
                                                    <td class="text-right monto"><?php echo number_format($detalle['subtotal'], 0, ',', '.'); ?> Gs.</td>
                                                    <td class="text-right monto"><?php echo number_format($detalle['iva'], 0, ',', '.'); ?> Gs.</td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>

                                        <!-- Totales -->
                                        <div class="total-section">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    TOTAL ARTÍCULOS: <span class="cantidad-badge"><?php echo number_format($total_items, 0); ?></span>
                                                </div>
                                                <div class="col-md-8 text-right">
                                                    SUBTOTAL: <?php echo number_format($total_general, 0, ',', '.'); ?> Gs. | 
                                                    IVA: <?php echo number_format($total_iva, 0, ',', '.'); ?> Gs. | 
                                                    <strong>TOTAL ADICIONAL: <?php echo number_format($total_con_iva, 0, ',', '.'); ?> Gs.</strong>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Información del Sistema -->
                                        <div class="section-title">INFORMACIÓN DEL SISTEMA</div>
                                        <table class="info-section">
                                            <tr>
                                                <th>Sucursal:</th>
                                                <td><?php echo $cabecera['suc_descri']; ?></td>
                                            </tr>
                                            <tr>
                                                <th>Tipo Comprobante:</th>
                                                <td><?php echo $cabecera['descripcion']; ?></td>
                                            </tr>
                                            <tr>
                                                <th>Usuario:</th>
                                                <td><?php echo $cabecera['usu_nick']; ?></td>
                                            </tr>
                                            <tr>
                                                <th>Documento Generado:</th>
                                                <td><?php echo date('d/m/Y H:i:s'); ?></td>
                                            </tr>
                                        </table>

                                        <!-- Botones de Acción -->
                                        <div class="text-center" style="margin-top: 20px;">
                                            <a href="notadebito_print.php?nd_cod=<?php echo $nd_cod; ?>" 
                                               class="btn btn-lg btn-success" target="_blank">
                                                <i class="fa fa-print"></i> Imprimir Nota de Débito
                                            </a>
                                        </div>

                                        <?php
                                    } else {
                                        echo "<div class='alert alert-info'>No se encontraron detalles para la nota de débito ND-" . htmlspecialchars($nd_cod) . ".</div>";
                                    }
                                } else {
                                    echo "<div class='alert alert-danger'>No se ha especificado una nota de débito válida.</div>";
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