<?php
session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Detalle de Recaudación a Depositar</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <link rel="shortcut icon" href="/lp3/favicon.ico" type="image/x-icon">

    <!-- Estilos -->
    <style>
        
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 0;
        }

        .content-wrapper {
            margin-left: 0;
            padding: 20px;
            background-color: #ffffff;
            min-height: calc(100vh - 100px);
        }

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

        .estado-activo {
            background-color: #006400;
            color: white;
            font-weight: bold;
            border-radius: 10px;
            padding: 5px 10px;
            text-transform: uppercase;
            display: inline-block;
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

        .monto-total {
            background-color: #2c3e50;
            color: white;
            font-weight: bold;
            border-radius: 10px;
            padding: 10px 15px;
            text-align: center;
            font-size: 18px;
            margin: 15px 0;
        }

        .resumen-montos {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin: 20px 0;
        }

        .monto-card {
            background: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-left: 4px solid;
        }

        .monto-efectivo {
            border-left-color: #27ae60;
        }

        .monto-cheques {
            border-left-color: #f39c12;
        }

        .monto-tarjetas {
            border-left-color: #3498db;
        }

        .monto-card h4 {
            margin: 0 0 10px 0;
            font-size: 14px;
            color: #7f8c8d;
        }

        .monto-card .valor {
            font-size: 18px;
            font-weight: bold;
            color: #2c3e50;
        }

        .text-right {
            text-align: right;
        }

        .text-success {
            color: #27ae60;
        }

        .text-warning {
            color: #f39c12;
        }

        .text-primary {
            color: #3498db;
        }

        .progress {
            height: 10px;
            background-color: #ecf0f1;
            border-radius: 5px;
            margin: 5px 0;
            overflow: hidden;
        }

        .progress-bar {
            height: 100%;
            border-radius: 5px;
        }

        .bg-success { background-color: #27ae60; }
        .bg-warning { background-color: #f39c12; }
        .bg-primary { background-color: #3498db; }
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
                    <div class="col-lg-12 col-md-12 col-sm-12">
                        <div class="box box-primary">
                            <div class="box-header">
                                <h2 class="text-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-cash-stack" viewBox="0 0 16 16">
                                        <path d="M1 3a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1H1zm7 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/>
                                        <path d="M0 5a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H1a1 1 0 0 1-1-1V5zm3 0a2 2 0 0 1-2 2v4a2 2 0 0 1 2 2h10a2 2 0 0 1 2-2V7a2 2 0 0 1-2-2H3z"/>
                                    </svg>
                                    Detalle de Recaudación a Depositar
                                </h2>
                                <div class="box-tools">
                                    <a href="recaudaciones_depositar_index.php" class="btn btn-primary btn-sm pull-right" title="Volver">
                                        <i class="fa fa-arrow-left"></i> Volver
                                    </a>
                                    <a href="recaudaciones_depositar_print.php?id=<?= $_GET['id'] ?? ''; ?>" 
                                       class="btn btn-default btn-sm pull-right" title="Imprimir" target="_blank" style="margin-right: 5px;">
                                        <i class="fa fa-print"></i> Imprimir
                                    </a>
                                </div>
                            </div>
                            <div class="box-body">
                                <?php
                                if (!empty($_GET['id'])) {
                                    $rec_cod = $_GET['id'];
                                    
                                    // Obtener datos de la recaudación
                                    $recaudacion = consultas::get_datos("
                                        SELECT 
                                            rd.rec_cod,
                                            rd.fecha,
                                            rd.monto_efectivo,
                                            rd.monto_cheques,
                                            rd.monto_tarjetas,
                                            rd.total_depositar,
                                            rd.nro_comprobante,
                                            rd.observaciones,
                                            b.nombre as banco_nombre,
                                            s.suc_descri,
                                            u.usu_nick,
                                            c.id_caja,
                                            TO_CHAR(c.fecha, 'DD/MM/YYYY') as fecha_apertura,
                                            TO_CHAR(c.hora_apertura, 'HH24:MI') as hora_apertura,
                                            c.monto_apertura
                                        FROM recaudaciones_depositar rd
                                        LEFT JOIN bancos b ON rd.id_banco = b.id_banco
                                        LEFT JOIN sucursal s ON rd.id_sucursal = s.id_sucursal
                                        LEFT JOIN usuarios u ON rd.usu_cod = u.usu_cod
                                        LEFT JOIN caja_apertura_cierre c ON rd.id_caja = c.id_caja
                                        WHERE rd.rec_cod = $rec_cod
                                    ");

                                    if (!empty($recaudacion)) {
                                        $rec = $recaudacion[0];
                                        
                                        // Calcular porcentajes
                                        $total = $rec['total_depositar'];
                                        $porcentajes = [
                                            'efectivo' => $total > 0 ? ($rec['monto_efectivo'] / $total) * 100 : 0,
                                            'cheques' => $total > 0 ? ($rec['monto_cheques'] / $total) * 100 : 0,
                                            'tarjetas' => $total > 0 ? ($rec['monto_tarjetas'] / $total) * 100 : 0
                                        ];
                                        ?>
                                        
                                        <!-- Información de la recaudación -->
                                        <table class="table detalle-cabecera">
                                            <tr>
                                                <th>N° Recaudación:</th>
                                                <td><?php echo $rec['rec_cod']; ?></td>
                                                <th>Fecha Depósito:</th>
                                                <td><?php echo date('d/m/Y', strtotime($rec['fecha'])); ?></td>
                                            </tr>
                                            <tr>
                                                <th>Banco Destino:</th>
                                                <td><?php echo htmlspecialchars($rec['banco_nombre']); ?></td>
                                                <th>N° Comprobante:</th>
                                                <td><?php echo htmlspecialchars($rec['nro_comprobante']); ?></td>
                                            </tr>
                                            <tr>
                                                <th>Sucursal:</th>
                                                <td><?php echo htmlspecialchars($rec['suc_descri']); ?></td>
                                                <th>Usuario:</th>
                                                <td><?php echo htmlspecialchars($rec['usu_nick']); ?></td>
                                            </tr>
                                            <tr>
                                                <th>Caja N°:</th>
                                                <td><?php echo $rec['id_caja']; ?></td>
                                                <th>Estado:</th>
                                                <td><span class="estado-activo">ACTIVO</span></td>
                                            </tr>
                                            <tr>
                                                <th>Fecha Apertura Caja:</th>
                                                <td><?php echo $rec['fecha_apertura']; ?></td>
                                                <th>Hora Apertura:</th>
                                                <td><?php echo $rec['hora_apertura']; ?></td>
                                            </tr>
                                        </table>

                                        <!-- Resumen de montos -->
                                        <div class="resumen-montos">
                                            <div class="monto-card monto-efectivo">
                                                <h4><i class="fa fa-money-bill-wave text-success"></i> EFECTIVO</h4>
                                                <div class="valor"><?php echo number_format($rec['monto_efectivo'], 0, ',', '.'); ?> Gs.</div>
                                                <div class="progress">
                                                    <div class="progress-bar bg-success" style="width: <?php echo $porcentajes['efectivo']; ?>%"></div>
                                                </div>
                                                <small><?php echo number_format($porcentajes['efectivo'], 2); ?>%</small>
                                            </div>
                                            
                                            <div class="monto-card monto-cheques">
                                                <h4><i class="fa fa-money-check text-warning"></i> CHEQUES</h4>
                                                <div class="valor"><?php echo number_format($rec['monto_cheques'], 0, ',', '.'); ?> Gs.</div>
                                                <div class="progress">
                                                    <div class="progress-bar bg-warning" style="width: <?php echo $porcentajes['cheques']; ?>%"></div>
                                                </div>
                                                <small><?php echo number_format($porcentajes['cheques'], 2); ?>%</small>
                                            </div>
                                            
                                            <div class="monto-card monto-tarjetas">
                                                <h4><i class="fa fa-credit-card text-primary"></i> TARJETAS</h4>
                                                <div class="valor"><?php echo number_format($rec['monto_tarjetas'], 0, ',', '.'); ?> Gs.</div>
                                                <div class="progress">
                                                    <div class="progress-bar bg-primary" style="width: <?php echo $porcentajes['tarjetas']; ?>%"></div>
                                                </div>
                                                <small><?php echo number_format($porcentajes['tarjetas'], 2); ?>%</small>
                                            </div>
                                        </div>

                                        <!-- Total general -->
                                        <div class="monto-total">
                                            <i class="fa fa-calculator"></i> 
                                            TOTAL A DEPOSITAR: 
                                            <?php echo number_format($rec['total_depositar'], 0, ',', '.'); ?> GUARANÍES
                                        </div>

                                        <!-- Detalles en tabla -->
                                        <h4>Detalle de la Recaudación</h4>
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-hover table-detalle">
                                                <thead>
                                                    <tr>
                                                        <th>Tipo de Pago</th>
                                                        <th>Monto (Gs.)</th>
                                                        <th>Porcentaje</th>
                                                        <th>Proporción</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                        <td class="text-left"><strong><i class="fa fa-money-bill-wave text-success"></i> Efectivo</strong></td>
                                                        <td class="text-right"><?php echo number_format($rec['monto_efectivo'], 0, ',', '.'); ?></td>
                                                        <td><?php echo number_format($porcentajes['efectivo'], 2); ?>%</td>
                                                        <td>
                                                            <div class="progress">
                                                                <div class="progress-bar bg-success" style="width: <?php echo $porcentajes['efectivo']; ?>%"></div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-left"><strong><i class="fa fa-money-check text-warning"></i> Cheques</strong></td>
                                                        <td class="text-right"><?php echo number_format($rec['monto_cheques'], 0, ',', '.'); ?></td>
                                                        <td><?php echo number_format($porcentajes['cheques'], 2); ?>%</td>
                                                        <td>
                                                            <div class="progress">
                                                                <div class="progress-bar bg-warning" style="width: <?php echo $porcentajes['cheques']; ?>%"></div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-left"><strong><i class="fa fa-credit-card text-primary"></i> Tarjetas</strong></td>
                                                        <td class="text-right"><?php echo number_format($rec['monto_tarjetas'], 0, ',', '.'); ?></td>
                                                        <td><?php echo number_format($porcentajes['tarjetas'], 2); ?>%</td>
                                                        <td>
                                                            <div class="progress">
                                                                <div class="progress-bar bg-primary" style="width: <?php echo $porcentajes['tarjetas']; ?>%"></div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                </tbody>
                                                <tfoot>
                                                    <tr style="background-color: #f8f9fa;">
                                                        <td class="text-right"><strong>TOTAL GENERAL:</strong></td>
                                                        <td class="text-right"><strong><?php echo number_format($rec['total_depositar'], 0, ',', '.'); ?></strong></td>
                                                        <td class="text-center"><strong>100.00%</strong></td>
                                                        <td>
                                                            <div class="progress">
                                                                <div class="progress-bar" style="width: 100%; background-color: #2c3e50;"></div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>

                                        <!-- Observaciones -->
                                        <?php if (!empty($rec['observaciones'])): ?>
                                        <h4>Observaciones</h4>
                                        <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; border-left: 4px solid #007bff;">
                                            <p style="margin: 0;"><?php echo nl2br(htmlspecialchars($rec['observaciones'])); ?></p>
                                        </div>
                                        <?php endif; ?>

                                        <?php
                                    } else {
                                        echo "<div class='alert alert-info'>No se encontraron detalles para la recaudación N° $rec_cod.</div>";
                                    }
                                } else {
                                    echo "<div class='alert alert-danger'>No se ha especificado una recaudación válida.</div>";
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
            $(".alert").delay(4000).slideUp(200, function () {
                $(this).alert('close');
            });
        });
    </script>
</body>
</html>