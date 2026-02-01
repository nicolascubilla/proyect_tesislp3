<?php
session_start();
require 'menu/css_lte.ctp';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Notas de Crédito de Venta</title>

    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">

    <style>
        .estado {
            font-weight: bold;
            color: white;
            border-radius: 10px;
            padding: 5px 10px;
            text-transform: uppercase;
            display: inline-block;
        }
        .estado-pendiente { background-color: #f39c12; }
        .estado-aprobado  { background-color: #28a745; }
        .estado-anulado   { background-color: #fbff00ff; }
    </style>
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
                            <h3 class="box-title">Notas de Crédito de Venta</h3>
                            <div class="box-tools">
                                <a href="nota_credito_venta_add.php" class="btn btn-primary btn-sm pull-right">
                                    <i class="fa fa-plus"></i> Nueva Nota de Crédito
                                </a>
                            </div>
                        </div>

                        <div class="box-body">
                            <?php if (!empty($_SESSION['mensaje'])) { ?>
                                <div class="alert alert-success" role="alert" id="mensaje">
                                    <?php echo $_SESSION['mensaje']; $_SESSION['mensaje'] = ''; ?>
                                </div>
                            <?php } ?>

                            <?php
                           
                            $notas = consultas::get_datos("SELECT * FROM v_notas_credito_venta ORDER BY nc_cod DESC");
                            if (!empty($notas)) { ?>
                                <div class="table-responsive">
                                    <table id="notasTable" class="table table-bordered table-hover">
                                        <thead>
                                        <tr>
                                            <th class="text-center">N° Nota</th>
                                            <th class="text-center">Venta</th>
                                            <th class="text-center">Cliente</th>
                                            <th class="text-center">Fecha</th>
                                            <th class="text-center">Comprobante</th>
                                            <th class="text-center">N° Comprobante</th>
                                            <th class="text-center">Motivo</th>
                                           
                                            <th class="text-center">Estado</th>
                                            <th class="text-center">Usuario</th>
                                            <th class="text-center">Acciones</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($notas as $nota) { ?>
                                            <tr>
                                                <td class="text-center"><?php echo $nota['nc_cod']; ?></td>
                                                <td class="text-center"><?php echo $nota['ven_cod']; ?></td>
                                                <td><?php echo $nota['cliente']; ?></td>
                                                <td class="text-center"><?php echo $nota['fecha']; ?></td>
                                                <td><?php echo $nota['tipo_comprobante']; ?></td>
                                                <td><?php echo $nota['nro_comprobante']; ?></td>
                                                <td><?php echo $nota['motivo']; ?></td>
                                                
                                                <td class="text-center">
                                                    <span class="estado 
                                                        <?php echo ($nota['estado']=='PENDIENTE')?'estado-pendiente':(($nota['estado']=='APROBADO')?'estado-aprobado':'estado-anulado'); ?>">
                                                        <?php echo $nota['estado']; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo $nota['usuario']; ?></td>
                                                <td class="text-center">
                                                    <a href="notacredito_print.php?nc_cod=<?php echo $nota['nc_cod']; ?>" class="btn btn-default btn-sm" target="_blank">
                                                        <i class="glyphicon glyphicon-print"></i> Imprimir
                                                    </a>
                                                    <a href="notacredito_detalles.php?nc_cod=<?php echo $nota['nc_cod']; ?>" class="btn btn-info btn-sm">
                                                        <i class="fa fa-info-circle"></i> Detalles
                                                    </a>
                                                   
                                                </td>
                                            </tr>
                                        <?php } ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php } else { ?>
                                <div class="alert alert-info flat">
                                    <span class="glyphicon glyphicon-info-sign"></span>
                                    No se han registrado notas de crédito.
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php require 'menu/footer_lte.ctp'; ?>

    <!-- Modal Anular -->
    <div class="modal fade" id="anular" tabindex="-1" role="dialog">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button class="close" data-dismiss="modal"><i class="fa fa-remove"></i></button>
                    <h4 class="modal-title">Atención!</h4>
                </div>
                <div class="modal-body">
                    <div id="confirmacion" class="alert alert-danger"></div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-default" data-dismiss="modal"><i class="fa fa-remove"></i> NO</button>
                    <a id="si" class="btn btn-primary"><i class="glyphicon glyphicon-ok-sign"></i> SI</a>
                </div>
            </div>
        </div>
    </div>

    <?php require 'menu/js_lte.ctp'; ?>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
    <script>
        $(function () {
            $('#notasTable').DataTable({
                language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/Spanish.json' }
            });
            $("#mensaje").delay(6000).slideUp(200);
        });

        function anular(ncCod) {
            $('#si').attr('href', 'notacredito_control.php?nc_cod=' + ncCod + '&accion=2');
            $('#confirmacion').html('<span class="glyphicon glyphicon-question-sign"></span> ¿Desea anular la Nota de Crédito N° <strong>' + ncCod + '</strong>?');
        }
    </script>
</div>
</body>
</html>
