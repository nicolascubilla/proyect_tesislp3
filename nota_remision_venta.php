<?php
session_start();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Notas de Remisión de Ventas</title>
    <?php require 'menu/css_lte.ctp'; ?>
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap.min.css">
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
                        <div class="box-header with-border">
                            <h3 class="box-title">Notas de Remisión de Ventas</h3>
                            <div class="box-tools">
                                <a href="nota_remision_venta_add.php" class="btn btn-success btn-sm" data-title="Agregar">
                                    <i class="fa fa-plus"></i> Agregar
                                </a>
                            </div>
                        </div>

                        <div class="box-body">
                            <?php
                            $notas = consultas::get_datos("SELECT * FROM v_nota_remision_venta ORDER BY rem_cod DESC");
                            if (!empty($notas)) {
                            ?>
                                <div class="table-responsive">
                                    <table id="tablaNotasRemision" class="table table-bordered table-striped table-hover">
                                        <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Venta</th>
                                            <th>Cliente</th>
                                            <th>Fecha</th>
                                            <th>Nro. Remisión</th>
                                            <th>Estado</th>
                                            <th>Usuario</th>
                                            <th>Sucursal</th>
                                            <th>Entrega</th>
                                            <th class="text-center">Acciones</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($notas as $n) { 
                                            // Clase para el estado
                                            $estado_class = '';
                                            switch(strtoupper($n['estado'])) {
                                                case 'ENTREGADO':
                                                    $estado_class = 'label-success';
                                                    break;
                                                case 'PENDIENTE':
                                                    $estado_class = 'label-warning';
                                                    break;
                                                case 'ANULADO':
                                                    $estado_class = 'label-danger';
                                                    break;
                                                default:
                                                    $estado_class = 'label-default';
                                            }
                                        ?>
                                            <tr>
                                                <td><?= $n['rem_cod']; ?></td>
                                                <td><?= $n['ven_cod']; ?></td>
                                                <td><?= $n['cliente']; ?></td>
                                                <td><?= date("d/m/Y H:i", strtotime($n['fecha'])); ?></td>
                                                <td>
                                                    <span class="badge bg-blue"><?= $n['nro_remision']; ?></span>
                                                </td>
                                                <td>
                                                    <span class="label <?= $estado_class; ?>"><?= $n['estado']; ?></span>
                                                </td>
                                                <td><?= $n['usuario']; ?></td>
                                                <td><?= $n['sucursal']; ?></td>
                                                <td>
                                                    <?= !empty($n['fecha_entrega']) ? date("d/m/Y", strtotime($n['fecha_entrega'])) : '<span class="text-muted">-</span>'; ?>
                                                </td>
                                           <td class="text-center">
    <div class="btn-group" role="group" aria-label="Acciones">
        <!-- Ver Detalles -->
        <a href="nota_remision_venta_detalle.php?rem_cod=<?= $n['rem_cod']; ?>"
           class="btn btn-sm btn-info" title="Ver Detalles" data-toggle="tooltip">
            <i class="fa fa-info-circle"></i>
        </a>

        <!-- Editar -->
        <a href="nota_remision_venta_detalle.php?rem_cod=<?= $n['rem_cod']; ?>"
           class="btn btn-sm btn-warning" title="Editar Nota" data-toggle="tooltip">
            <i class="glyphicon glyphicon-edit"></i>
        </a>

        <!-- Imprimir -->
        <a href="nota_remision_venta_print.php?rem_cod=<?= $n['rem_cod']; ?>"
           class="btn btn-sm btn-secondary" title="Imprimir Nota" target="_blank" data-toggle="tooltip">
            <i class="fa fa-print"></i>
        </a>

        <!-- Eliminar -->
        <a href="nota_remision_venta_delete.php?rem_cod=<?= $n['rem_cod']; ?>"
           class="btn btn-sm btn-danger" title="Eliminar Nota" data-toggle="tooltip"
           onclick="return confirm('¿Seguro que desea eliminar esta nota de remisión?');">
            <i class="fa fa-trash"></i>
        </a>
    </div>


                                                </td>
                                            </tr>
                                        <?php } ?>
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <th>#</th>
                                                <th>Venta</th>
                                                <th>Cliente</th>
                                                <th>Fecha</th>
                                                <th>Nro. Remisión</th>
                                                <th>Estado</th>
                                                <th>Usuario</th>
                                                <th>Sucursal</th>
                                                <th>Entrega</th>
                                                <th class="text-center">Acciones</th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            <?php
                            } else {
                                echo "<div class='alert alert-info'>No se han registrado Notas de Remisión de Ventas...</div>";
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php require 'menu/footer_lte.ctp'; ?>
</div>

<?php require 'menu/js_lte.ctp'; ?>

<!-- DataTables JavaScript -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap.min.js"></script>

<script>
    $(document).ready(function() {
        // Inicializar DataTable
        var table = $('#tablaNotasRemision').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json"
            },
            "order": [[0, "desc"]],
            "responsive": true,
            "autoWidth": false,
            "pageLength": 25,
            "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todos"]],
            "dom": '<"row"<"col-sm-6"l><"col-sm-6"f>>rt<"row"<"col-sm-6"i><"col-sm-6"p>>',
            "columnDefs": [
                {
                    "targets": [9], // Columna de acciones
                    "orderable": false,
                    "searchable": false
                },
                {
                    "targets": [0, 1], // Columnas # y Venta
                    "width": "5%"
                },
                {
                    "targets": [3, 4, 5, 8], // Columnas Fecha, Nro. Remisión, Estado, Entrega
                    "width": "10%"
                }
            ],
            "initComplete": function() {
                // Inicializar tooltips
                $('[data-toggle="tooltip"]').tooltip();
            }
        });

        // Busqueda personalizada en columnas específicas
        $('#tablaNotasRemision thead th').each(function() {
            var title = $(this).text();
            if (title !== 'Acciones') {
                $(this).html(
                    '<input type="text" class="form-control input-sm" placeholder="Buscar ' + title + '" />'
                );
            }
        });

        // Aplicar la búsqueda
        table.columns().every(function() {
            var that = this;
            $('input', this.header()).on('keyup change', function() {
                if (that.search() !== this.value) {
                    that.search(this.value).draw();
                }
            });
        });
    });
</script>
</body>
</html>