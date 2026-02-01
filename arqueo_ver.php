<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Detalle de Arqueo de Caja</title>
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

        .btn:hover {
            background-color: #0056b3;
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
        }

        .monto-total {
            font-weight: bold;
            color: #003366;
            font-size: 18px;
        }

        .resumen-caja {
            background: linear-gradient(135deg, #3c8dbc, #367fa9);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .resumen-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }

        .resumen-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .resumen-valor {
            font-weight: bold;
            font-size: 16px;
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
                    <div class="col-lg-12 col-md-12 col-sm-12">
                        <div class="box box-primary">
                            <div class="box-header">
                                <h2 class="text-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="22" fill="currentColor" class="bi bi-cash-stack" viewBox="0 0 16 16">
                                        <path d="M1 3a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1H1zm7 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/>
                                        <path d="M0 5a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H1a1 1 0 0 1-1-1V5zm3 0a2 2 0 0 1-2 2v4a2 2 0 0 1 2 2h10a2 2 0 0 1 2-2V7a2 2 0 0 1-2-2H3z"/>
                                    </svg> Detalle de Arqueo de Caja
                                </h2>
                                <div class="box-tools">
                                    <a href="arqueo_caja_index.php" class="btn btn-primary btn-sm pull-right" title="Volver">
                                        <i class="fa fa-arrow-left"></i> Volver
                                    </a>
                                </div>
                            </div>
                            <div class="box-body">
                                <?php
                                if (!empty($_GET['id'])) {
                                    $arq_cod = $_GET['id'];
                                    $arqueos = consultas::get_datos("SELECT * FROM v_arqueo_caja WHERE arq_cod = $arq_cod");

                                    if (!empty($arqueos)) {
                                        $arqueo = $arqueos[0];
                                        ?>
                                        
                                        <!-- Información del Arqueo -->
                                        <table class="table detalle-cabecera">
                                            <tr>
                                                <th>N° Arqueo:</th>
                                                <td><?php echo $arqueo['arq_cod']; ?></td>
                                                <th>Fecha:</th>
                                                <td><?php echo date('d/m/Y', strtotime($arqueo['fecha'])); ?></td>
                                            </tr>
                                            <tr>
                                                <th>Hora:</th>
                                                <td><?php echo $arqueo['hora']; ?></td>
                                                <th>ID Caja:</th>
                                                <td><?php echo $arqueo['id_caja']; ?></td>
                                            </tr>
                                            <tr>
                                                <th>Usuario:</th>
                                                <td><?php echo $arqueo['usuario']; ?></td>
                                                <th>Código Usuario:</th>
                                                <td><?php echo $arqueo['usu_cod']; ?></td>
                                            </tr>
                                        </table>

                                        <!-- Resumen de Medios de Pago -->
                                        <div class="resumen-caja">
                                            <h4 style="text-align: center; margin-bottom: 20px; color: white;">
                                                <i class="fa fa-chart-pie"></i> Resumen de Medios de Pago
                                            </h4>
                                            
                                            <div class="resumen-item">
                                                <span><i class="fa fa-money-bill-wave"></i> Efectivo:</span>
                                                <span class="resumen-valor"><?php echo number_format($arqueo['total_efectivo'], 0, ",", "."); ?> Gs.</span>
                                            </div>
                                            
                                            <div class="resumen-item">
                                                <span><i class="fa fa-credit-card"></i> Tarjetas:</span>
                                                <span class="resumen-valor"><?php echo number_format($arqueo['total_tarjetas'], 0, ",", "."); ?> Gs.</span>
                                            </div>
                                            
                                            <div class="resumen-item">
                                                <span><i class="fa fa-money-check"></i> Cheques:</span>
                                                <span class="resumen-valor"><?php echo number_format($arqueo['total_cheques'], 0, ",", "."); ?> Gs.</span>
                                            </div>
                                            
                                            <div class="resumen-item">
                                                <span><i class="fa fa-receipt"></i> Otros Medios:</span>
                                                <span class="resumen-valor"><?php echo number_format($arqueo['total_otros'], 0, ",", "."); ?> Gs.</span>
                                            </div>
                                            
                                            <div class="resumen-item" style="border-top: 2px solid rgba(255,255,255,0.5); padding-top: 15px;">
                                                <span style="font-size: 18px;"><i class="fa fa-calculator"></i> TOTAL GENERAL:</span>
                                                <span class="resumen-valor" style="font-size: 20px;"><?php echo number_format($arqueo['total_general'], 0, ",", "."); ?> Gs.</span>
                                            </div>
                                        </div>

                                        <!-- Detalles del Arqueo -->
                                        <h4>Detalles del Arqueo</h4>
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-hover table-detalle">
                                                <thead>
                                                    <tr>
                                                        <th>Medio de Pago</th>
                                                        <th>Monto</th>
                                                        <th>Porcentaje</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    $total_general = $arqueo['total_general'];
                                                    
                                                    // Calcular porcentajes
                                                    $porcentajes = array();
                                                    if ($total_general > 0) {
                                                        $porcentajes['efectivo'] = ($arqueo['total_efectivo'] / $total_general) * 100;
                                                        $porcentajes['tarjetas'] = ($arqueo['total_tarjetas'] / $total_general) * 100;
                                                        $porcentajes['cheques'] = ($arqueo['total_cheques'] / $total_general) * 100;
                                                        $porcentajes['otros'] = ($arqueo['total_otros'] / $total_general) * 100;
                                                    } else {
                                                        $porcentajes = array('efectivo' => 0, 'tarjetas' => 0, 'cheques' => 0, 'otros' => 0);
                                                    }
                                                    ?>
                                                    
                                                    <tr>
                                                        <td><strong><i class="fa fa-money-bill-wave text-success"></i> Efectivo</strong></td>
                                                        <td class="monto-total"><?php echo number_format($arqueo['total_efectivo'], 0, ",", "."); ?> Gs.</td>
                                                        <td><?php echo number_format($porcentajes['efectivo'], 2); ?>%</td>
                                                    </tr>
                                                    
                                                    <tr>
                                                        <td><strong><i class="fa fa-credit-card text-primary"></i> Tarjetas</strong></td>
                                                        <td class="monto-total"><?php echo number_format($arqueo['total_tarjetas'], 0, ",", "."); ?> Gs.</td>
                                                        <td><?php echo number_format($porcentajes['tarjetas'], 2); ?>%</td>
                                                    </tr>
                                                    
                                                    <tr>
                                                        <td><strong><i class="fa fa-money-check text-warning"></i> Cheques</strong></td>
                                                        <td class="monto-total"><?php echo number_format($arqueo['total_cheques'], 0, ",", "."); ?> Gs.</td>
                                                        <td><?php echo number_format($porcentajes['cheques'], 2); ?>%</td>
                                                    </tr>
                                                    
                                                    <tr>
                                                        <td><strong><i class="fa fa-receipt text-info"></i> Otros Medios</strong></td>
                                                        <td class="monto-total"><?php echo number_format($arqueo['total_otros'], 0, ",", "."); ?> Gs.</td>
                                                        <td><?php echo number_format($porcentajes['otros'], 2); ?>%</td>
                                                    </tr>
                                                    
                                                    <!-- Fila para el total general -->
                                                    <tr style="background-color: #f8f9fa;">
                                                        <td style="text-align: right; border-top: 2px solid #000; font-weight: bold;">
                                                            <i class="fa fa-calculator"></i> TOTAL GENERAL
                                                        </td>
                                                        <td style="font-weight: bold; color: #e74c3c; border-top: 2px solid #000; text-align: center;">
                                                            <?php echo number_format($arqueo['total_general'], 0, ",", "."); ?> Gs.
                                                        </td>
                                                        <td style="font-weight: bold; border-top: 2px solid #000; text-align: center;">
                                                            100.00%
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        
                                        <!-- Verificación del Saldo -->
                                        <div style="margin-top: 20px; padding: 15px; background-color: #f8f9fa; border-radius: 5px; border-left: 4px solid #28a745;">
                                            <h5><i class="fa fa-check-circle text-success"></i> Verificación del Saldo</h5>
                                            <p style="margin: 0;">
                                                <strong>Saldo Calculado:</strong> 
                                                <?php echo number_format($arqueo['saldo_total'], 0, ",", "."); ?> Gs. | 
                                                <strong>Total General:</strong> 
                                                <?php echo number_format($arqueo['total_general'], 0, ",", "."); ?> Gs.
                                                <?php 
                                                if ($arqueo['saldo_total'] == $arqueo['total_general']) {
                                                    echo "<span class='estado estado-finalizado' style='margin-left: 10px;'>CONCILIADO</span>";
                                                } else {
                                                    echo "<span class='estado estado-anulado' style='margin-left: 10px;'>DIFERENCIA</span>";
                                                }
                                                ?>
                                            </p>
                                        </div>
                                        
                                        <?php
                                    } else {
                                        echo "<div class='alert alert-info'>No se encontraron detalles para el arqueo N° " . htmlspecialchars($arq_cod) . ".</div>";
                                    }
                                } else {
                                    echo "<div class='alert alert-danger'>No se ha especificado un arqueo válido.</div>";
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