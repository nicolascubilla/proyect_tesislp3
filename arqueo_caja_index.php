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
    <title>Taller - Arqueo de Caja</title>
    <link rel="shortcut icon" type="image/x-icon" href="/taller/favicon.ico">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">

    <style>
        .btn-agregar {
            float: right;
            margin-top: -5px;
        }
        table tbody tr { height: 30px; }
        table td { padding: 5px; vertical-align: middle; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .moneda { font-family: 'Courier New', monospace; font-weight: bold; }
        #mensaje { margin-bottom: 15px; }
    </style>
</head>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
    <?php require 'menu/header_lte.ctp'; ?>
    <?php require 'menu/toolbar_lte.ctp'; ?>

    <div class="content-wrapper">
        <div class="content">
            <div class="row">
                <div class="col-lg-12">
                    <div class="box box-primary">
                        <div class="box-header">
                            <h3 class="box-title">
                                <i class="fa fa-calculator"></i> Arqueo de Caja
                            </h3>
                            <a href="generar_arqueo_caja.php" class="btn btn-primary btn-agregar">
                                <i class="fa fa-plus"></i> Nuevo Arqueo
                            </a>
                        </div>

                        <div class="box-body">
                            <?php if (isset($_GET['msg']) && $_GET['msg'] == 'ok'): ?>
                                <div class="alert alert-success" id="mensaje">
                                    <i class="glyphicon glyphicon-ok"></i> Arqueo guardado correctamente.
                                </div>
                            <?php endif; ?>

                            <?php
                            $sql = "SELECT 
                                        a.arq_cod,
                                        a.fecha,
                                        TO_CHAR(a.hora, 'HH24:MI') as hora,
                                        a.id_caja,
                                        a.total_efectivo,
                                        a.total_tarjetas,
                                        a.total_cheques,
                                        a.total_otros,
                                        a.total_general,
                                        u.usu_nick as usuario,
                                        a.usu_cod
                                    FROM arqueos_caja a
                                    LEFT JOIN usuarios u ON a.usu_cod = u.usu_cod
                                    ORDER BY a.fecha DESC, a.hora DESC";
                            $arqueos = consultas::get_datos($sql);
                            ?>

                            <?php if (!empty($arqueos)) { ?>
                                <div class="table-responsive">
                                    <table id="arqueoTable" class="table table-bordered table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th class="text-center">Código</th>
                                                <th class="text-center">Fecha</th>
                                                <th class="text-center">Hora</th>
                                                <th class="text-center">ID Caja</th>
                                                <th class="text-center">Efectivo</th>
                                                <th class="text-center">Tarjetas</th>
                                                <th class="text-center">Cheques</th>
                                                <th class="text-center">Otros</th>
                                                <th class="text-center">Total General</th>
                                                <th class="text-center">Usuario</th>
                                                <th class="text-center">Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($arqueos as $a): ?>
                                                <tr>
                                                    <td class="text-center"><?= htmlspecialchars($a['arq_cod']); ?></td>
                                                    <td class="text-center"><?= date('d/m/Y', strtotime($a['fecha'])); ?></td>
                                                    <td class="text-center"><?= htmlspecialchars($a['hora']); ?></td>
                                                    <td class="text-center"><?= htmlspecialchars($a['id_caja']); ?></td>
                                                    <td class="text-right moneda">₲ <?= number_format($a['total_efectivo'], 0, ',', '.'); ?></td>
                                                    <td class="text-right moneda">₲ <?= number_format($a['total_tarjetas'], 0, ',', '.'); ?></td>
                                                    <td class="text-right moneda">₲ <?= number_format($a['total_cheques'], 0, ',', '.'); ?></td>
                                                    <td class="text-right moneda">₲ <?= number_format($a['total_otros'], 0, ',', '.'); ?></td>
                                                    <td class="text-right moneda"><strong>₲ <?= number_format($a['total_general'], 0, ',', '.'); ?></strong></td>
                                                    <td class="text-center"><?= htmlspecialchars($a['usuario']); ?></td>
                                                    <td class="text-center">
                                                        <a href="arqueo_imprimir.php?id=<?= $a['arq_cod']; ?>" 
                                                           class="btn btn-default btn-sm" title="Imprimir" target="_blank">
                                                            <i class="fa fa-print"></i>
                                                        </a>
                                                        <a href="arqueo_ver.php?id=<?= $a['arq_cod']; ?>" 
                                                           class="btn btn-success btn-sm" title="Ver Detalle">
                                                            <i class="glyphicon glyphicon-list"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <?php
                                            $sql_totales = "SELECT 
                                                            COALESCE(SUM(total_efectivo), 0) as total_efectivo,
                                                            COALESCE(SUM(total_tarjetas), 0) as total_tarjetas,
                                                            COALESCE(SUM(total_cheques), 0) as total_cheques,
                                                            COALESCE(SUM(total_otros), 0) as total_otros,
                                                            COALESCE(SUM(total_general), 0) as total_general
                                                          FROM arqueos_caja";
                                            $totales = consultas::get_datos($sql_totales)[0];
                                            ?>
                                            <tr style="background-color:#dff0d8; font-weight:bold;">
                                                <td colspan="4" class="text-right">Totales:</td>
                                                <td class="text-right moneda">₲ <?= number_format($totales['total_efectivo'],0,',','.') ?></td>
                                                <td class="text-right moneda">₲ <?= number_format($totales['total_tarjetas'],0,',','.') ?></td>
                                                <td class="text-right moneda">₲ <?= number_format($totales['total_cheques'],0,',','.') ?></td>
                                                <td class="text-right moneda">₲ <?= number_format($totales['total_otros'],0,',','.') ?></td>
                                                <td class="text-right moneda">₲ <?= number_format($totales['total_general'],0,',','.') ?></td>
                                                <td colspan="2"></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            <?php } else { ?>
                                <div class="alert alert-info">
                                    <i class="glyphicon glyphicon-info-sign"></i> No existen arqueos de caja registrados.
                                </div>
                            <?php } ?>
                        </div>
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
    $('#arqueoTable').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/Spanish.json' },
        order: [[1, 'desc']]
    });
    $("#mensaje").delay(4000).slideUp(200, function () {
        $(this).alert('close');
    });
});
</script>
</body>
</html>
