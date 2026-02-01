<?php
session_start();
require 'menu/css_lte.ctp';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <title>Recaudaciones a Depositar</title>
    <link rel="shortcut icon" type="image/x-icon" href="/taller/favicon.ico">

    <style>
    .estado-pendiente {
        background-color: #f39c12;
        color: white;
        font-weight: bold;
        border-radius: 12px;
        padding: 5px 15px;
        text-transform: uppercase;
        display: inline-block;
    }
    
    .alert-custom {
        border-radius: 8px;
        border-left: 5px solid;
        margin-bottom: 20px;
    }
    
    .alert-success-custom {
        background-color: #d4edda;
        border-color: #28a745;
        color: #155724;
    }
    
    .alert-danger-custom {
        background-color: #f8d7da;
        border-color: #dc3545;
        color: #721c24;
    }
    
    .alert-info-custom {
        background-color: #d1ecf1;
        border-color: #17a2b8;
        color: #0c5460;
    }
    
    table td { padding: 5px; }
    
    .btn-action {
        margin: 2px;
        padding: 4px 8px;
    }
    </style>

    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
</head>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
    <?php require 'menu/header_lte.ctp'; ?>
    <?php require 'menu/toolbar_lte.ctp'; ?>

    <div class="content-wrapper">
        <div class="content">
            <div class="row">
                <div class="col-lg-12 col-md-12 col-xs-12">
                    <div class="box box-primary">
                        <div class="box-header">
                            <h3 class="box-title">
                                <i class="fa fa-university"></i> Recaudaciones a Depositar
                            </h3>
                            <div class="box-tools">
                                <a href="recaudaciones_add.php"
                                   class="btn btn-primary btn-sm pull-right" title="Agregar">
                                    <i class="fa fa-plus"></i> Nueva Recaudación
                                </a>
                            </div>
                        </div>

                        <div class="box-body">
                            <!-- Mensajes de éxito -->
                            <?php if (isset($_SESSION['success'])): ?>
                                <div class="alert alert-success-custom alert-custom alert-dismissible">
                                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                                    <h4><i class="icon fa fa-check"></i> Éxito!</h4>
                                    <?= $_SESSION['success']; ?>
                                </div>
                                <?php unset($_SESSION['success']); ?>
                            <?php endif; ?>

                            <!-- Mensajes de error -->
                            <?php if (isset($_SESSION['error'])): ?>
                                <div class="alert alert-danger-custom alert-custom alert-dismissible">
                                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                                    <h4><i class="icon fa fa-ban"></i> Error!</h4>
                                    <?= $_SESSION['error']; ?>
                                </div>
                                <?php unset($_SESSION['error']); ?>
                            <?php endif; ?>

                            <!-- Mensaje de éxito por URL (para compatibilidad) -->
                            <?php if (isset($_GET['msg']) && $_GET['msg'] == 'ok'): ?>
                                <div class="alert alert-success-custom alert-custom alert-dismissible">
                                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                                    <h4><i class="icon fa fa-check"></i> Éxito!</h4>
                                    ✅ Recaudación registrada exitosamente
                                </div>
                            <?php endif; ?>

                            <!-- Mensaje de error por URL (para compatibilidad) -->
                            <?php if (isset($_GET['error'])): ?>
                                <div class="alert alert-danger-custom alert-custom alert-dismissible">
                                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                                    <h4><i class="icon fa fa-ban"></i> Error!</h4>
                                    ❌ Ocurrió un error al procesar la recaudación
                                </div>
                            <?php endif; ?>

                            <!-- Mensaje del sistema antiguo -->
                            <?php if (!empty($_SESSION['mensaje'])): ?>
                                <div class="alert alert-info-custom alert-custom alert-dismissible">
                                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                                    <h4><i class="icon fa fa-info"></i> Información</h4>
                                    <?= $_SESSION['mensaje']; ?>
                                </div>
                                <?php $_SESSION['mensaje'] = ''; ?>
                            <?php endif; ?>

                            <?php
                            // Traer datos de la vista
                            $Recaudaciones = consultas::get_datos("
                                SELECT rec_cod, fecha, suc_descri, nombre AS banco,
                                       monto_efectivo, monto_cheques, monto_tarjetas,
                                       total_depositar, nro_comprobante,
                                       usu_nick, observaciones
                                FROM v_recaudaciones_depositar
                                ORDER BY fecha DESC, rec_cod DESC
                            ");
                            
                            if (!empty($Recaudaciones)): 
                            ?>
                                <div class="table-responsive">
                                    <table id="recaudacionesTable" class="table table-bordered table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th class="text-center">N°</th>
                                                <th class="text-center">Fecha</th>
                                                <th class="text-center">Sucursal</th>
                                                <th class="text-center">Banco</th>
                                                <th class="text-center">Efectivo</th>
                                                <th class="text-center">Cheques</th>
                                                <th class="text-center">Tarjetas</th>
                                                <th class="text-center">Total</th>
                                                <th class="text-center">Comprobante</th>
                                                <th class="text-center">Usuario</th>
                                                <th class="text-center">Observaciones</th>
                                                <th class="text-center">Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($Recaudaciones as $r): ?>
                                            <tr>
                                                <td class="text-center"><?= $r['rec_cod']; ?></td>
                                                <td class="text-center"><?= date('d/m/Y', strtotime($r['fecha'])); ?></td>
                                                <td><?= htmlspecialchars($r['suc_descri']); ?></td>
                                                <td><?= htmlspecialchars($r['banco']); ?></td>
                                                <td class="text-right"><?= number_format($r['monto_efectivo'], 0, ',', '.'); ?> Gs.</td>
                                                <td class="text-right"><?= number_format($r['monto_cheques'], 0, ',', '.'); ?> Gs.</td>
                                                <td class="text-right"><?= number_format($r['monto_tarjetas'], 0, ',', '.'); ?> Gs.</td>
                                                <td class="text-right"><strong><?= number_format($r['total_depositar'], 0, ',', '.'); ?> Gs.</strong></td>
                                                <td class="text-center"><?= htmlspecialchars($r['nro_comprobante']); ?></td>
                                                <td><?= htmlspecialchars($r['usu_nick']); ?></td>
                                                <td><?= !empty($r['observaciones']) ? htmlspecialchars($r['observaciones']) : '<span class="text-muted">Sin observaciones</span>'; ?></td>
                                                <td class="text-center">
                                                    <div class="btn-group">
                                                        <a href="recaudaciones_depositar_print.php?id=<?= $r['rec_cod']; ?>"
                                                           class="btn btn-default btn-sm btn-action" title="Imprimir" target="_blank">
                                                           <i class="fa fa-print"></i>
                                                        </a>
                                                        <a href="recaudaciones_depositar_detalle.php?id=<?= $r['rec_cod']; ?>"
                                                           class="btn btn-primary btn-sm btn-action" title="Ver Detalles">
                                                           <i class="fa fa-eye"></i>
                                                        </a>
                                                        <a href="recaudaciones_depositar_editar.php?id=<?= $r['rec_cod']; ?>"
                                                           class="btn btn-warning btn-sm btn-action" title="Editar">
                                                           <i class="glyphicon glyphicon-edit"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr style="background-color: #f8f9fa;">
                                                <td colspan="4" class="text-right"><strong>TOTALES:</strong></td>
                                                <td class="text-right"><strong><?= number_format(array_sum(array_column($Recaudaciones, 'monto_efectivo')), 0, ',', '.'); ?> Gs.</strong></td>
                                                <td class="text-right"><strong><?= number_format(array_sum(array_column($Recaudaciones, 'monto_cheques')), 0, ',', '.'); ?> Gs.</strong></td>
                                                <td class="text-right"><strong><?= number_format(array_sum(array_column($Recaudaciones, 'monto_tarjetas')), 0, ',', '.'); ?> Gs.</strong></td>
                                                <td class="text-right"><strong><?= number_format(array_sum(array_column($Recaudaciones, 'total_depositar')), 0, ',', '.'); ?> Gs.</strong></td>
                                                <td colspan="3"></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info text-center">
                                    <i class="fa fa-info-circle fa-2x"></i><br><br>
                                    <h4>No se registran recaudaciones a depositar</h4>
                                    <p>No hay recaudaciones registradas en el sistema.</p>
                                    <a href="recaudaciones_depositar.php" class="btn btn-primary">
                                        <i class="fa fa-plus"></i> Registrar Primera Recaudación
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Estadísticas rápidas -->
                        <?php if (!empty($Recaudaciones)): ?>
                        <div class="box-footer">
                            <div class="row">
                                <div class="col-md-3 col-sm-6">
                                    <div class="small-box bg-aqua">
                                        <div class="inner">
                                            <h3><?= count($Recaudaciones); ?></h3>
                                            <p>Total Recaudaciones</p>
                                        </div>
                                        <div class="icon">
                                            <i class="fa fa-list"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <div class="small-box bg-green">
                                        <div class="inner">
                                            <h3><?= number_format(array_sum(array_column($Recaudaciones, 'total_depositar')), 0, ',', '.'); ?></h3>
                                            <p>Total Depositado (Gs.)</p>
                                        </div>
                                        <div class="icon">
                                            <i class="fa fa-money-bill-wave"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <div class="small-box bg-yellow">
                                        <div class="inner">
                                            <h3><?= number_format(array_sum(array_column($Recaudaciones, 'monto_efectivo')), 0, ',', '.'); ?></h3>
                                            <p>Total Efectivo (Gs.)</p>
                                        </div>
                                        <div class="icon">
                                            <i class="fa fa-wallet"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <div class="small-box bg-red">
                                        <div class="inner">
                                            <h3><?= count(array_unique(array_column($Recaudaciones, 'banco'))); ?></h3>
                                            <p>Bancos Diferentes</p>
                                        </div>
                                        <div class="icon">
                                            <i class="fa fa-university"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php require 'menu/footer_lte.ctp'; ?>
</div>

<?php require 'menu/js_lte.ctp'; ?>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>

<script>
$(function () {
    // Inicializar DataTable
    $('#recaudacionesTable').DataTable({
        language: { 
            url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' 
        },
        order: [[0, 'desc']],
        pageLength: 25,
        responsive: true,
        dom: '<"top"lf>rt<"bottom"ip><"clear">',
        buttons: [
            'copy', 'excel', 'pdf'
        ]
    });
    
    // Auto-ocultar mensajes después de 5 segundos
    $('.alert').delay(5000).slideUp(300, function() {
        $(this).alert('close');
    });
    
    // Confirmación antes de eliminar (si tienes esa funcionalidad)
    $('.btn-danger').on('click', function(e) {
        if (!confirm('¿Está seguro de que desea eliminar esta recaudación?')) {
            e.preventDefault();
        }
    });
});
</script>
</body>
</html>