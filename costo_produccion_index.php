<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Costos de Producción</title>
    <link rel="shortcut icon" type="image/x-icon" href="/taller/favicon.ico">

    <?php 
    session_start();
    require 'menu/css_lte.ctp'; 
    ?>
    <style>
        .text-success { color: #28a745 !important; font-weight: bold; }
        .text-danger { color: #dc3545 !important; font-weight: bold; }
        .text-warning { color: #ffc107 !important; font-weight: bold; }
        .badge-margin { 
            padding: 4px 8px; 
            border-radius: 4px; 
            font-size: 12px;
            font-weight: bold;
        }
        .bg-success { background-color: #28a745; color: white; }
        .bg-warning { background-color: #ffc107; color: black; }
        .bg-info { background-color: #17a2b8; color: white; }
        .table th { background-color: #f8f9fa; }
        .table-responsive { border: 1px solid #dee2e6; border-radius: 4px; }
        .box-header { border-bottom: 1px solid #f4f4f4; padding: 15px; }
    </style>
</head>
<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <?php require 'menu/header_lte.ctp'; ?>
        <?php require 'menu/toolbar_lte.ctp'; ?>
        
        <div class="content-wrapper"> 
            <div class="content">
                <div class="box box-primary">
                    <!-- Mensajes -->
                    <?php if (!empty($_SESSION['mensaje'])) : ?>
                        <div class="alert alert-info" role="alert" id="mensaje">
                            <span class="glyphicon glyphicon-info-sign"></span>
                            <?php
                            echo htmlspecialchars($_SESSION['mensaje'], ENT_QUOTES, 'UTF-8');
                            $_SESSION['mensaje'] = '';
                            ?>
                        </div>  
                    <?php endif; ?>
                    
                    <div class="box-header with-border">
                        <h3 class="box-title">
                            <img width="32" height="32" src="https://img.icons8.com/fluency/48/cost.png" alt="cost"/>
                            Costos de Producción
                        </h3>
                        <div class="box-tools pull-right">
                            <button class="btn btn-success btn-sm" onclick="recalcularCostos()">
                                <i class="fa fa-calculator"></i> Recalcular Todos
                            </button>
                        </div>
                    </div>

                    <div class="box-body">
                        <?php 
                        // Usar la nueva vista completa de costos
                        $costos = consultas::get_datos("SELECT * FROM v_costo_produccion_completo ORDER BY fecha_calculo DESC");
                        
                        if (!empty($costos)) { 
                        ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Control ID</th>
                                        <th>Orden</th>
                                        <th>Cliente</th>
                                        <th>Cantidad</th>
                                        <th>Costo Materiales</th>
                                        <th>Costo Mano Obra</th>
                                        <th>Costo Total</th>
                                        <th>Presupuesto</th>
                                        <th>Margen</th>
                                        <th>Estado</th>
                                        <th class="text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    foreach ($costos as $costo) { 
                                        $clase_margen = $costo['margen_porcentaje'] >= 20 ? 'text-success' : 
                                                       ($costo['margen_porcentaje'] >= 10 ? 'text-warning' : 'text-danger');
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($costo['control_id'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td>ORD-<?= htmlspecialchars($costo['ord_cod'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?= htmlspecialchars($costo['cliente'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        
                                        <td class="text-center"><?= number_format($costo['cantidad_total'], 0, ',', '.'); ?></td>
                                        <td class="text-right">Gs. <?= number_format($costo['costo_materiales'], 0, ',', '.'); ?></td>
                                        <td class="text-right">Gs. <?= number_format($costo['costo_mano_obra'], 0, ',', '.'); ?></td>
                                        <td class="text-right">
                                            <strong>Gs. <?= number_format($costo['costo_total'], 0, ',', '.'); ?></strong>
                                        </td>
                                        <td class="text-right">Gs. <?= number_format($costo['presupuesto_total'], 0, ',', '.'); ?></td>
                                        <td class="text-right <?= $clase_margen; ?>">
                                            <?= number_format($costo['margen_porcentaje'], 2, ',', '.'); ?>%
                                        </td>
                                        <td class="text-center">
                                            <span class="badge-margin 
                                                <?= $costo['estado_produccion'] == 'COMPLETADO' ? 'bg-success' : 
                                                   ($costo['estado_produccion'] == 'EN PROCESO' ? 'bg-warning' : 'bg-info'); ?>">
                                                <?= htmlspecialchars($costo['estado_produccion'], ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group">
                                                <a href="costo_produccion_detalle.php?control_id=<?= $costo['control_id']; ?>" 
                                                   class="btn btn-info btn-sm" title="Ver Detalles">
                                                    <i class="fa fa-eye"></i>
                                                </a>
                                                <a href="costo_produccion_print.php?control_id=<?= $costo['control_id']; ?>" 
                                                   class="btn btn-default btn-sm" title="Imprimir" target="_blank">
                                                    <i class="fa fa-print"></i>
                                                </a>
                                                <button onclick="recalcularCosto(<?= $costo['control_id']; ?>)" 
                                                        class="btn btn-warning btn-sm" title="Recalcular">
                                                    <i class="fa fa-refresh"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                                <tfoot>
                                    <tr class="bg-light">
                                        <th colspan="5" class="text-right"><strong>TOTALES:</strong></th>
                                        <th class="text-right">
                                            <strong>Gs. <?= number_format(array_sum(array_column($costos, 'costo_materiales')), 0, ',', '.'); ?></strong>
                                        </th>
                                        <th class="text-right">
                                            <strong>Gs. <?= number_format(array_sum(array_column($costos, 'costo_mano_obra')), 0, ',', '.'); ?></strong>
                                        </th>
                                        <th class="text-right">
                                            <strong>Gs. <?= number_format(array_sum(array_column($costos, 'costo_total')), 0, ',', '.'); ?></strong>
                                        </th>
                                        <th class="text-right">
                                            <strong>Gs. <?= number_format(array_sum(array_column($costos, 'presupuesto_total')), 0, ',', '.'); ?></strong>
                                        </th>
                                        <th class="text-right">
                                            <?php
                                            $margen_promedio = array_sum(array_column($costos, 'margen_porcentaje')) / count($costos);
                                            $clase_promedio = $margen_promedio >= 20 ? 'text-success' : 
                                                            ($margen_promedio >= 10 ? 'text-warning' : 'text-danger');
                                            ?>
                                            <strong class="<?= $clase_promedio; ?>">
                                                <?= number_format($margen_promedio, 2, ',', '.'); ?>%
                                            </strong>
                                        </th>
                                        <th colspan="2"></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <?php } else { ?>
                        <div class="alert alert-info text-center">
                            <i class="fa fa-info-circle"></i>
                            No se encontraron registros de costos de producción.
                            <br>
                            <small>Los costos se calculan automáticamente cuando las órdenes se completan.</small>
                        </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
        
        <?php require 'menu/footer_lte.ctp'; ?>
    </div>

    <?php require 'menu/js_lte.ctp'; ?>

    <script>
        // Auto-ocultar mensajes después de 5 segundos
        setTimeout(function() {
            var mensaje = document.getElementById('mensaje');
            if (mensaje) {
                mensaje.style.display = 'none';
            }
        }, 5000);

        // Función para recalcular un costo específico
        function recalcularCosto(controlId) {
            if (confirm('¿Está seguro de que desea recalcular el costo para el Control ID ' + controlId + '?')) {
                var button = event.target;
                var originalHTML = button.innerHTML;
                
                button.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';
                button.disabled = true;
                
                $.ajax({
                    url: 'costo_recalcular.php',
                    type: 'POST',
                    data: {
                        control_id: controlId,
                        accion: 'recalcular'
                    },
                    success: function(response) {
                        alert(response);
                        location.reload();
                    },
                    error: function() {
                        alert('Error al recalcular el costo');
                        location.reload();
                    }
                });
            }
        }

        // Función para recalcular todos los costos
        function recalcularCostos() {
            if (confirm('¿Está seguro de que desea recalcular TODOS los costos de producción? Esto puede tomar unos minutos.')) {
                var button = event.target;
                var originalHTML = button.innerHTML;
                
                button.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Calculando...';
                button.disabled = true;
                
                $.ajax({
                    url: 'costo_recalcular.php',
                    type: 'POST',
                    data: {
                        accion: 'recalcular_todos'
                    },
                    success: function(response) {
                        alert(response);
                        location.reload();
                    },
                    error: function(xhr, status, error) {
                        alert('Error al recalcular los costos: ' + error);
                        location.reload();
                    }
                });
            }
        }
    </script>
</body>
</html>