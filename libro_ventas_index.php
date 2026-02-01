<?php session_start(); ?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Libro de Ventas</title>
    <?php require 'menu/css_lte.ctp'; ?>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    .table-actions {
        white-space: nowrap;
    }
    .bg-blue {
        background-color: #06517cff !important;
        color: white;
    }
    .text-right {
        text-align: right;
    }
    .badge-estado {
        font-size: 0.8rem;
        padding: 4px 8px;
        border-radius: 3px;
    }
    .badge-activo {
        background-color: #28a745;
        color: white;
    }
    .badge-inactivo {
        background-color: #dc3545;
        color: white;
    }
    </style>
</head>

<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <?php require 'menu/header_lte.ctp'; ?>
        <?php require 'menu/toolbar_lte.ctp'; ?>

        <div class="content-wrapper">
            <section class="content-header">
                <h1>Libro de Ventas</h1>
                <ol class="breadcrumb">
                    <li><a href="index.php"><i class="fa fa-home"></i> Inicio</a></li>
                    <li class="active">Libro de Ventas</li>
                </ol>
            </section>

            <section class="content">
                <div class="row">
                    <div class="col-md-12">
                        <div class="box box-primary">
                            <div class="box-header with-border">
                                <h3 class="box-title">Lista de Ventas Registradas</h3>
                                <div class="box-tools">
                                    <a href="libro_ventas_add.php" class="btn btn-primary btn-sm pull-right" 
                                       data-title="Agregar" rel="tooltip" data-placement="top">
                                        <i class="fa fa-plus"></i> Nueva Venta
                                    </a>
                                </div>
                            </div>
                            
                            <div class="box-body">
                                <!-- Mensaje de Error -->
                                <?php if (!empty($_SESSION['mensaje'])) : ?>
                                    <div class="alert alert-danger" role="alert" id="mensaje">
                                        <span class="glyphicon glyphicon-exclamation-sign"></span>
                                        <?php
                                        echo $_SESSION['mensaje'];
                                        $_SESSION['mensaje'] = '';
                                        ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Filtros Simples -->
                                <div class="row" style="margin-bottom: 15px;">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Fecha Desde</label>
                                            <input type="date" name="fecha_desde" class="form-control" 
                                                   value="<?= date('Y-m-01') ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Fecha Hasta</label>
                                            <input type="date" name="fecha_hasta" class="form-control" 
                                                   value="<?= date('Y-m-d') ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>&nbsp;</label>
                                            <button type="button" id="btnFiltrar" class="btn btn-success btn-block">
                                                <i class="fa fa-filter"></i> Filtrar
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <table id="tablaVentas" class="table table-bordered table-striped table-hover">
                                    <thead>
                                        <tr class="bg-blue">
                                            <th>Fecha</th>
                                            <th>Tipo</th>
                                            <th>N° Comprobante</th>
                                            <th>Cliente</th>
                                            <th class="text-right">Subtotal (₲)</th>
                                            <th class="text-right">IVA 5% (₲)</th>
                                            <th class="text-right">IVA 10% (₲)</th>
                                            <th class="text-right">Total (₲)</th>
                                            <th>Sucursal</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        // Consulta directa a la vista
                                        $ventas = consultas::get_datos("
                                            SELECT * FROM v_libro_ventas 
                                            WHERE fecha BETWEEN '" . date('Y-m-01') . "' AND '" . date('Y-m-d') . "'
                                            ORDER BY fecha DESC, lv_cod DESC
                                        ");
                                        
                                        if (is_array($ventas) && count($ventas) > 0) {
                                            $total_subtotal = 0;
                                            $total_iva5 = 0;
                                            $total_iva10 = 0;
                                            $total_general = 0;
                                            
                                            foreach ($ventas as $venta) { 
                                                $total_subtotal += $venta['subtotal'];
                                                $total_iva5 += $venta['iva_5'];
                                                $total_iva10 += $venta['iva_10'];
                                                $total_general += $venta['total'];
                                                ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($venta['fecha']); ?></td>
                                                    <td><?php echo htmlspecialchars($venta['tipo_comprobante']); ?></td>
                                                    <td><?php echo htmlspecialchars($venta['nro_comprobante']); ?></td>
                                                    <td><?php echo htmlspecialchars($venta['cliente']); ?></td>
                                                    <td class="text-right"><?php echo number_format($venta['subtotal'], 0, ',', '.'); ?></td>
                                                    <td class="text-right"><?php echo number_format($venta['iva_5'], 0, ',', '.'); ?></td>
                                                    <td class="text-right"><?php echo number_format($venta['iva_10'], 0, ',', '.'); ?></td>
                                                    <td class="text-right"><?php echo number_format($venta['total'], 0, ',', '.'); ?></td>
                                                    <td><?php echo htmlspecialchars($venta['sucursal']); ?></td>
                                                    <td class="table-actions">
                                                        <a href="libro_ventas_print.php?lv_cod=<?php echo $venta['lv_cod']; ?>" 
                                                           class="btn btn-default btn-sm" data-title="Imprimir" rel="tooltip" target="_blank">
                                                            <span class="fa fa-print"></span>
                                                        </a>
                                                      <a href="libro_ventas_detalle.php?lv_cod=<?php echo $venta['lv_cod']; ?>" 
   class="btn btn-primary btn-sm" data-title="Detalles" rel="tooltip">
    <i class="fa fa-list"></i>
</a>
                                                        <?php if ($venta['total'] > 0) { ?>
                                                        <a href="libro_ventas_editar.php?lv_cod=<?php echo $venta['lv_cod']; ?>" 
                                                           class="btn btn-warning btn-sm" data-title="Editar" rel="tooltip">
                                                            <i class="fa fa-edit"></i>
                                                        </a>
                                                        <?php } ?>
                                                    </td>
                                                </tr>
                                            <?php } ?>
                                    </tbody>
                                    <tfoot>
                                        <tr style="background-color: #f8faf8ff; font-weight: bold;">
                                            <td colspan="4" class="text-right">TOTALES:</td>
                                            <td class="text-right"><?php echo number_format($total_subtotal, 0, ',', '.'); ?></td>
                                            <td class="text-right"><?php echo number_format($total_iva5, 0, ',', '.'); ?></td>
                                            <td class="text-right"><?php echo number_format($total_iva10, 0, ',', '.'); ?></td>
                                            <td class="text-right"><?php echo number_format($total_general, 0, ',', '.'); ?></td>
                                            <td colspan="2"></td>
                                        </tr>
                                        <?php } else { ?>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="10">
                                                <div class="alert alert-info flat">
                                                    <span class="glyphicon glyphicon-info-sign"></span>
                                                    No se han registrado ventas en el período seleccionado...
                                                </div>
                                            </td>
                                        </tr>
                                        <?php } ?>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <?php require 'menu/footer_lte.ctp'; ?>
    </div>

    <?php require 'menu/js_lte.ctp'; ?>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>

    <script>
    $(document).ready(function() {
        // Inicializar DataTable
        $('#tablaVentas').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.25/i18n/Spanish.json"
            },
            "order": [[0, "desc"]],
            "pageLength": 25,
            "dom": '<"top"fl>rt<"bottom"ip><"clear">',
            "columnDefs": [
                { "className": "text-center", "targets": [0, 1, 8] },
                { "className": "text-right", "targets": [4, 5, 6, 7] }
            ]
        });

        // Filtrar por fechas
        $('#btnFiltrar').click(function() {
            var fecha_desde = $('input[name="fecha_desde"]').val();
            var fecha_hasta = $('input[name="fecha_hasta"]').val();
            
            if (fecha_desde && fecha_hasta) {
                window.location.href = 'libro_ventas_filtrar.php?fecha_desde=' + fecha_desde + '&fecha_hasta=' + fecha_hasta;
            } else {
                alert('Por favor seleccione ambas fechas');
            }
        });

        // Tooltips
        $('[rel="tooltip"]').tooltip();

        // Auto-ocultar mensaje después de 5 segundos
        setTimeout(function() {
            $('#mensaje').fadeOut('slow');
        }, 5000);
    });
    </script>
</body>
</html>