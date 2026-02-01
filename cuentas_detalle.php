<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="shortcut icon" type="image/x-icon" href="img/favicon.ico">
    <title>TALLER - Detalle de Cuenta a Cobrar</title>
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <?php 
    session_start();
    require 'menu/css_lte.ctp'; 
    ?>
    <style>
        .info-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }
        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.15);
        }
        .info-card .card-header {
            background: linear-gradient(135deg, #3c8dbc, #367fa9);
            color: white;
            border-radius: 10px 10px 0 0 !important;
            border: none;
            font-weight: bold;
        }
        .info-card .card-body {
            padding: 20px;
        }
        .badge-estado {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .estado-pendiente { 
            background: linear-gradient(135deg, #f39c12, #e67e22); 
            color: white; 
        }
        .estado-completado { 
            background: linear-gradient(135deg, #27ae60, #2ecc71); 
            color: white; 
        }
        .estado-anulado { 
            background: linear-gradient(135deg, #e74c3c, #c0392b); 
            color: white; 
        }
        .estado-vencido { 
            background: linear-gradient(135deg, #e74c3c, #c0392b); 
            color: white; 
        }
        .total-box {
            background: linear-gradient(135deg, #00a65a, #00c0ef);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin: 20px 0;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .observaciones-box {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-left: 4px solid #3c8dbc;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .table-custom {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .table-custom thead {
            background: linear-gradient(135deg, #3c8dbc, #367fa9);
            color: white;
        }
        .table-custom th {
            border: none;
            padding: 15px;
            font-weight: 600;
        }
        .table-custom td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }
        .table-custom tbody tr:hover {
            background-color: #f8f9fa;
            transform: scale(1.01);
            transition: all 0.2s ease;
        }
        .badge-cantidad {
            background: linear-gradient(135deg, #00c0ef, #00a65a);
            color: white;
            padding: 6px 12px;
            border-radius: 15px;
            font-weight: bold;
        }
        .text-price {
            font-weight: bold;
            color: #2c3e50;
        }
        .text-total {
            font-weight: bold;
            color: #e74c3c;
            font-size: 18px;
        }
        .text-saldo {
            font-weight: bold;
            color: #e74c3c;
        }
        .text-pagado {
            font-weight: bold;
            color: #27ae60;
        }
        .header-gradient {
            background: linear-gradient(135deg, #3c8dbc, #367fa9);
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .btn-print {
            background: linear-gradient(135deg, #00a65a, #00c0ef);
            border: none;
            border-radius: 6px;
            color: white;
            padding: 8px 15px;
        }
        .btn-print:hover {
            background: linear-gradient(135deg, #008d4c, #00a7d0);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        .financial-summary {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
            border-left: 4px solid #00a65a;
        }
        .financial-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #dee2e6;
        }
        .financial-total {
            font-size: 18px;
            font-weight: bold;
            color: #e74c3c;
            border-top: 2px solid #dee2e6;
            margin-top: 10px;
            padding-top: 10px;
        }
        .vencido {
            background-color: #ffe6e6;
            border-left: 4px solid #e74c3c;
        }
        .proximo-vencer {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
        }
    </style>
</head>
<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <?php require 'menu/header_lte.ctp'; ?>
        <?php require 'menu/toolbar_lte.ctp'; 
        
            // Obtener ID de la venta
            $ven_cod = $_GET['ven_cod'] ?? 0;
            
            if (!$ven_cod) {
                $_SESSION['mensaje'] = "Error: No se especificó la venta";
                header("Location: cuentas_cobrar_index.php");
                exit();
            }

            // Consultar cabecera de la cuenta
            $cabecera = consultas::get_datos("
                SELECT * 
                FROM v_cuentas_a_cobrar_cabecera 
                WHERE ven_cod = $ven_cod
                LIMIT 1
            ");
            $cabecera = (!empty($cabecera)) ? $cabecera[0] : null;

            // Consultar detalles de las cuentas a cobrar
            $detalles = consultas::get_datos("
                SELECT * 
                FROM v_cuentas_cobrar_detalle 
                WHERE ven_cod = $ven_cod 
                ORDER BY cta_cod
            ");

            // Calcular totales
            $total_monto = 0;
            $total_saldo = 0;
            if (!empty($detalles)) {
                foreach ($detalles as $detalle) {
                    $total_monto += $detalle['monto'];
                    $total_saldo += $detalle['saldo'];
                }
            }
        ?>
        
        <div class="content-wrapper">
            <div class="content">
                <div class="row">
                    <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                        <?php if (!empty($_SESSION['mensaje'])) { ?>
                            <div class="alert alert-info alert-dismissible" role="alert" id="mensaje">
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                                <i class="fa fa-info-circle"></i>
                                <?php echo $_SESSION['mensaje']; 
                                $_SESSION['mensaje'] = ''; ?>
                            </div>
                        <?php } ?>
                        
                        <div class="box box-primary" style="border-radius: 10px; overflow: hidden;">
                            <div class="box-header with-border header-gradient">
                                <h3 class="box-title">
                                    <i class="fa fa-file-invoice-dollar"></i> 
                                    DETALLE DE CUENTAS A COBRAR - VENTA N° <?php echo $ven_cod; ?>
                                </h3>
                                <div class="box-tools">
                                    <a href="cuentas_cobrar_index.php" class="btn btn-default btn-sm">
                                        <i class="fa fa-arrow-left"></i> Volver
                                    </a>
                                    <a href="cuentas_cobrar_print.php?ven_cod=<?= $ven_cod; ?>" 
                                       class="btn btn-print btn-sm" target="_blank">
                                        <i class="fa fa-print"></i> Imprimir
                                    </a>
                                </div>
                            </div>
                            
                            <div class="box-body" style="padding: 20px;">
                            <?php if ($cabecera) { ?> 
                                <!-- Información de la Cabecera -->
                                <div class="row">
                                    <div class="col-lg-4 col-md-6 col-sm-12">
                                        <div class="card info-card">
                                            <div class="card-header">
                                                <h4 class="card-title">
                                                    <i class="fa fa-info-circle"></i> Información de la Venta
                                                </h4>
                                            </div>
                                            <div class="card-body">
                                                <p><strong><i class="fa fa-hashtag"></i> N° Venta:</strong> #<?php echo $cabecera['ven_cod']; ?></p>
                                                <p><strong><i class="fa fa-calendar"></i> Fecha Venta:</strong> <?php echo date('d/m/Y', strtotime($cabecera['ven_fecha'])); ?></p>
                                                <p><strong><i class="fa fa-calendar-check"></i> Fecha Vencimiento:</strong> 
                                                    <?php 
                                                    $fecha_vencimiento = date('d/m/Y', strtotime($cabecera['ven_fecha_vencimiento']));
                                                    $hoy = date('Y-m-d');
                                                    $vencimiento = $cabecera['ven_fecha_vencimiento'];
                                                    
                                                    if ($vencimiento < $hoy) {
                                                        echo '<span class="text-danger"><i class="fa fa-exclamation-triangle"></i> ' . $fecha_vencimiento . ' (VENCIDO)</span>';
                                                    } elseif ($vencimiento == $hoy) {
                                                        echo '<span class="text-warning"><i class="fa fa-exclamation-circle"></i> ' . $fecha_vencimiento . ' (VENCE HOY)</span>';
                                                    } else {
                                                        echo $fecha_vencimiento;
                                                    }
                                                    ?>
                                                </p>
                                                <p><strong><i class="fa fa-flag"></i> Estado:</strong> 
                                                    <span class="badge-estado estado-<?= strtolower($cabecera['nombre']); ?>">
                                                        <?php echo $cabecera['nombre']; ?>
                                                    </span>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-lg-4 col-md-6 col-sm-12">
                                        <div class="card info-card">
                                            <div class="card-header">
                                                <h4 class="card-title">
                                                    <i class="fa fa-user"></i> Información del Cliente
                                                </h4>
                                            </div>
                                            <div class="card-body">
                                                <p><strong><i class="fa fa-user-circle"></i> Cliente:</strong> <?php echo $cabecera['cliente']; ?></p>
                                                <p><strong><i class="fa fa-credit-card"></i> Condición Pago:</strong> <?php echo $cabecera['condicion_pago']; ?></p>
                                                <p><strong><i class="fa fa-clock"></i> Estado Cuenta:</strong> 
                                                    <?php
                                                    if ($total_saldo == 0) {
                                                        echo '<span class="text-success"><i class="fa fa-check-circle"></i> PAGADO</span>';
                                                    } elseif ($vencimiento < $hoy) {
                                                        echo '<span class="text-danger"><i class="fa fa-exclamation-triangle"></i> VENCIDO</span>';
                                                    } else {
                                                        echo '<span class="text-warning"><i class="fa fa-clock"></i> PENDIENTE</span>';
                                                    }
                                                    ?>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-lg-4 col-md-6 col-sm-12">
                                        <div class="card info-card">
                                            <div class="card-header">
                                                <h4 class="card-title">
                                                    <i class="fa fa-chart-bar"></i> Resumen Financiero
                                                </h4>
                                            </div>
                                            <div class="card-body">
                                                <p><strong><i class="fa fa-money-bill-wave"></i> Total a Cobrar:</strong> 
                                                    <span class="text-total"><?php echo number_format($total_monto, 0); ?> Gs.</span>
                                                </p>
                                                <p><strong><i class="fa fa-wallet"></i> Saldo Pendiente:</strong> 
                                                    <?php if ($total_saldo > 0): ?>
                                                    <span class="text-saldo"><?php echo number_format($total_saldo, 0); ?> Gs.</span>
                                                    <?php else: ?>
                                                    <span class="text-pagado"><?php echo number_format($total_saldo, 0); ?> Gs.</span>
                                                    <?php endif; ?>
                                                </p>
                                                <p><strong><i class="fa fa-check-circle"></i> Total Pagado:</strong> 
                                                    <span class="text-success"><?php echo number_format($total_monto - $total_saldo, 0); ?> Gs.</span>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Observaciones -->
                                <?php if (!empty($cabecera['observaciones'])): ?>
                                <div class="row">
                                    <div class="col-12">
                                        <div class="observaciones-box">
                                            <h4><i class="fa fa-comments"></i> Observaciones</h4>
                                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($cabecera['observaciones'])); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <!-- Detalles de las Cuentas a Cobrar -->
                                <div class="row">
                                    <div class="col-12">
                                        <div class="box box-success" style="border-radius: 10px; overflow: hidden;">
                                            <div class="box-header with-border" style="background: linear-gradient(135deg, #00a65a, #00c0ef); color: white;">
                                                <h3 class="box-title">
                                                    <i class="fa fa-list-ol"></i> Detalles de Cuentas a Cobrar
                                                </h3>
                                            </div>
                                            <div class="box-body">
                                                <?php if (!empty($detalles)) { ?>
                                                <div class="table-responsive">
                                                    <table class="table table-custom">
                                                        <thead>
                                                            <tr>
                                                                <th width="8%">Cuenta</th>
                                                                <th width="12%">Emisión</th>
                                                                <th width="12%">Vencimiento</th>
                                                                <th width="15%">Estado</th>
                                                                <th width="15%">Sucursal</th>
                                                                <th width="15%">Monto</th>
                                                                <th width="15%">Saldo</th>
                                                                <th width="8%">% Pagado</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php 
                                                            $i = 1;
                                                            foreach ($detalles as $detalle) { 
                                                                $porcentaje_pagado = ($detalle['monto'] > 0) ? (($detalle['monto'] - $detalle['saldo']) / $detalle['monto']) * 100 : 0;
                                                                $hoy = date('Y-m-d');
                                                                $clase_fila = '';
                                                                
                                                                if ($detalle['saldo'] == 0) {
                                                                    $clase_fila = 'success';
                                                                } elseif ($detalle['fecha_vencimiento'] < $hoy && $detalle['saldo'] > 0) {
                                                                    $clase_fila = 'vencido';
                                                                } elseif ($detalle['fecha_vencimiento'] == $hoy && $detalle['saldo'] > 0) {
                                                                    $clase_fila = 'proximo-vencer';
                                                                }
                                                            ?>
                                                            <tr class="<?php echo $clase_fila; ?>">
                                                                  <td><strong>#<?php echo $i++; ?></strong></td>
                                                                <td><?php echo date('d/m/Y', strtotime($detalle['fecha_emision'])); ?></td>
                                                                <td>
                                                                    <?php 
                                                                    $fecha_venc = date('d/m/Y', strtotime($detalle['fecha_vencimiento']));
                                                                    if ($detalle['fecha_vencimiento'] < $hoy && $detalle['saldo'] > 0) {
                                                                        echo '<span class="text-danger"><i class="fa fa-exclamation-triangle"></i> ' . $fecha_venc . '</span>';
                                                                    } else {
                                                                        echo $fecha_venc;
                                                                    }
                                                                    ?>
                                                                </td>
                                                                <td>
                                                                    <span class="badge-estado estado-<?= strtolower($detalle['estado']); ?>">
                                                                        <?php echo $detalle['estado']; ?>
                                                                    </span>
                                                                </td>
                                                                <td><?php echo $detalle['suc_descri']; ?></td>
                                                                <td style="text-align: right;" class="text-price">
                                                                    <?php echo number_format($detalle['monto'], 0); ?> Gs.
                                                                </td>
                                                                <td style="text-align: right;" class="<?php echo ($detalle['saldo'] > 0) ? 'text-saldo' : 'text-pagado'; ?>">
                                                                    <?php echo number_format($detalle['saldo'], 0); ?> Gs.
                                                                </td>
                                                                <td style="text-align: center;">
                                                                    <div class="progress" style="margin: 0; height: 20px;">
                                                                        <div class="progress-bar 
                                                                            <?php echo ($porcentaje_pagado == 100) ? 'bg-success' : 
                                                                                      ($porcentaje_pagado >= 50) ? 'bg-warning' : 'bg-danger'; ?>" 
                                                                            role="progressbar" 
                                                                            style="width: <?php echo $porcentaje_pagado; ?>%" 
                                                                            aria-valuenow="<?php echo $porcentaje_pagado; ?>" 
                                                                            aria-valuemin="0" 
                                                                            aria-valuemax="100">
                                                                            <?php echo number_format($porcentaje_pagado, 0); ?>%
                                                                        </div>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                            <?php } ?>
                                                        </tbody>
                                                        <tfoot>
                                                            <tr style="background: linear-gradient(135deg, #f8f9fa, #e9ecef);">
                                                                <td colspan="5" style="text-align: right; font-weight: bold; font-size: 16px; padding: 15px;">
                                                                    <i class="fa fa-calculator"></i> TOTALES:
                                                                </td>
                                                                <td style="text-align: right; font-weight: bold; font-size: 16px; padding: 15px;">
                                                                    <?php echo number_format($total_monto, 0); ?> Gs.
                                                                </td>
                                                                <td style="text-align: right; font-weight: bold; font-size: 16px; padding: 15px; color: #e74c3c;">
                                                                    <?php echo number_format($total_saldo, 0); ?> Gs.
                                                                </td>
                                                                <td style="text-align: center; font-weight: bold;">
                                                                    <?php 
                                                                    $porcentaje_total = ($total_monto > 0) ? (($total_monto - $total_saldo) / $total_monto) * 100 : 0;
                                                                    echo number_format($porcentaje_total, 0) . '%';
                                                                    ?>
                                                                </td>
                                                            </tr>
                                                        </tfoot>
                                                    </table>
                                                </div>
                                                <?php } else { ?>
                                                <div class="alert alert-warning text-center">
                                                    <i class="fa fa-exclamation-triangle fa-2x"></i><br>
                                                    <h4>No se han registrado cuentas a cobrar para esta venta</h4>
                                                    <p>No existen registros de cuentas por cobrar para esta venta.</p>
                                                </div>
                                                <?php } ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                            <?php } else { 
                                $_SESSION['mensaje'] = 'La venta no existe o no fue encontrada.';
                                header("Location: cuentas_cobrar_index.php");
                                exit();
                            } ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php require 'menu/footer_lte.ctp'; ?>
    </div>

    <?php require 'menu/js_lte.ctp'; ?>
    
    <script>
        $(document).ready(function() {
            // Auto-ocultar mensaje después de 5 segundos
            $("#mensaje").delay(5000).slideUp(300, function() {
                $(this).alert('close');
            });
            
            // Efecto hover en las tarjetas
            $('.info-card').hover(
                function() {
                    $(this).css('transform', 'translateY(-5px)');
                },
                function() {
                    $(this).css('transform', 'translateY(0)');
                }
            );
        });
    </script>
</body>
</html>