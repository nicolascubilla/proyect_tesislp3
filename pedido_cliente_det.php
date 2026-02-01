<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="shortcut icon" type="image/x-icon" href="img/favicon.ico">
    <title>Detalles del Pedido</title>
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">

    <?php
    session_start();
    require 'menu/css_lte.ctp';
    ?>
    <style>
        .estado-aprobado { background-color: #28a745; color: white; padding: 3px 8px; border-radius: 4px; }
        .estado-pendiente { background-color: #ffc107; color: black; padding: 3px 8px; border-radius: 4px; }
        .estado-anulado { background-color: #dc3545; color: white; padding: 3px 8px; border-radius: 4px; }
        .estado-presupuestado { background-color: #17a2b8; color: white; padding: 3px 8px; border-radius: 4px; }
        .info-box { background-color: #f8f9fa; border-left: 4px solid #007bff; padding: 15px; margin-bottom: 20px; }
    </style>
</head>
<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <?php require 'menu/header_lte.ctp'; ?>
        <?php require 'menu/toolbar_lte.ctp'; ?>
        
        <div class="content-wrapper">
            <div class="content">
                <div class="row">
                    <div class="col-lg-12 col-sm-12 col-md-12 col-xs-12">
                        <div class="box box-primary">
                            <div class="box-header">
                                <i class="fa fa-eye"></i>
                                <h3 class="box-title">Detalles del Pedido</h3>
                                <div class="box-tools">
                                    <a href="pedido_cliente_index.php" class="btn btn-primary btn-md" data-title="Volver" rel="tooltip">
                                        <i class="fa fa-arrow-left"></i>
                                    </a>
                                </div>
                            </div>
                            
                            <?php
                            $vped_cod = isset($_GET['vped_cod']) ? $_GET['vped_cod'] : 0;
                            
                            if ($vped_cod > 0) {
                                // Obtener datos del pedido
                                $pedido = consultas::get_datos("SELECT * FROM v_pedido_cliente_cabecera WHERE ped_cod = $vped_cod");
                                
                                if (!empty($pedido)) {
                                    $pedido = $pedido[0];
                                    // Obtener detalles del pedido
                                    $detalles_pedido = consultas::get_datos("SELECT * FROM v_detalle_pedido WHERE ped_cod = $vped_cod");
                            ?>
                            
                            <div class="box-body">
                                <!-- Información de la Cabecera -->
                                <div class="info-box">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <strong>N° Pedido:</strong> <?php echo $pedido['ped_cod']; ?>
                                        </div>
                                        <div class="col-md-4">
                                            <strong>Fecha:</strong> <?php echo $pedido['ped_fecha']; ?>
                                        </div>
                                        <div class="col-md-4">
                                            <strong>Estado:</strong> 
                                            <span class="
                                                <?php 
                                                    echo $pedido['estado'] == 'APROBADO' ? 'estado-aprobado' : 
                                                        ($pedido['estado'] == 'PENDIENTE' ? 'estado-pendiente' : 
                                                        ($pedido['estado'] == 'ANULADO' ? 'estado-anulado' : 'estado-presupuestado'));
                                                ?>">
                                                <?php echo $pedido['estado']; ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="row" style="margin-top: 10px;">
                                        <div class="col-md-6">
                                            <strong>Cliente:</strong> <?php echo $pedido['cliente']; ?>
                                        </div>
                                        <div class="col-md-6">
                                            <strong>Sucursal:</strong> <?php echo $pedido['sucursal']; ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Descripción del Pedido -->
                                <div class="row">
                                    <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                        <div class="form-group">
                                            <label>Descripción del Pedido:</label>
                                            <div class="well" style="background-color: #f8f9fa; border: 1px solid #e3e3e3;">
                                                <?php echo nl2br(htmlspecialchars($pedido['ped_descripcion'])); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Artículos del Pedido -->
                                <div class="row">
                                    <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                        <label>Artículos Solicitados:</label>
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-striped">
                                                <thead>
                                                    <tr>
                                                        <th width="5%">#</th>
                                                        <th width="45%">Artículo</th>
                                                        <th width="15%">Cantidad</th>
                                                        <th width="35%">Descripción Específica</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    if (!empty($detalles_pedido)) {
                                                        $total_articulos = 0;
                                                        foreach ($detalles_pedido as $index => $detalle) {
                                                            $total_articulos += $detalle['ped_cantidad'];
                                                    ?>
                                                    <tr>
                                                        <td class="text-center"><?php echo $index + 1; ?></td>
                                                        <td><?php echo $detalle['articulo']; ?></td>
                                                        <td class="text-center"><?php echo $detalle['ped_cantidad']; ?></td>
                                                        <td>
                                                            <?php if (!empty($detalle['ped_descripcion_detalle'])) { ?>
                                                                <?php echo htmlspecialchars($detalle['ped_descripcion_detalle']); ?>
                                                            <?php } else { ?>
                                                                <span class="text-muted">Sin descripción específica</span>
                                                            <?php } ?>
                                                        </td>
                                                    </tr>
                                                    <?php
                                                        }
                                                    } else {
                                                    ?>
                                                    <tr>
                                                        <td colspan="4" class="text-center text-muted">
                                                            <i class="fa fa-info-circle"></i> No hay artículos en este pedido
                                                        </td>
                                                    </tr>
                                                    <?php } ?>
                                                </tbody>
                                                <?php if (!empty($detalles_pedido)) { ?>
                                                <tfoot>
                                                    <tr style="background-color: #f8f9fa;">
                                                        <td colspan="2" class="text-right"><strong>Total de Artículos:</strong></td>
                                                        <td class="text-center"><strong><?php echo $total_articulos; ?></strong></td>
                                                        <td></td>
                                                    </tr>
                                                </tfoot>
                                                <?php } ?>
                                            </table>
                                        </div>
                                    </div>
                                </div>

                                <!-- Observaciones -->
                                <?php if (!empty($pedido['ped_observaciones'])) { ?>
                                <div class="row">
                                    <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                        <div class="form-group">
                                            <label>Observaciones:</label>
                                            <div class="well" style="background-color: #f8f9fa; border: 1px solid #e3e3e3;">
                                                <?php echo nl2br(htmlspecialchars($pedido['ped_observaciones'])); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php } ?>

                                <!-- Información Adicional -->
                                <div class="row">
                                    <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                        <div class="alert alert-info">
                                            <h4><i class="fa fa-info-circle"></i> Información Adicional</h4>
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <strong>Fecha de Creación:</strong><br>
                                                    <?php echo $pedido['ped_fecha']; ?>
                                                </div>
                                                <div class="col-md-4">
                                                    <strong>Estado Actual:</strong><br>
                                                    <span class="
                                                        <?php 
                                                            echo $pedido['estado'] == 'APROBADO' ? 'estado-aprobado' : 
                                                                ($pedido['estado'] == 'PENDIENTE' ? 'estado-pendiente' : 
                                                                ($pedido['estado'] == 'ANULADO' ? 'estado-anulado' : 'estado-presupuestado'));
                                                        ?>">
                                                        <?php echo $pedido['estado']; ?>
                                                    </span>
                                                </div>
                                                <div class="col-md-4">
                                                    <strong>Total de Artículos:</strong><br>
                                                    <?php echo isset($total_articulos) ? $total_articulos : 0; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="box-footer">
                                <div class="row">
                                    <div class="col-lg-12 text-center">
                                        <a href="pedido_cliente_index.php" class="btn btn-primary">
                                            <i class="fa fa-arrow-left"></i> Volver a la Lista
                                        </a>
                                        
                                        <?php if ($pedido['estado'] == 'PENDIENTE') { ?>
                                        <a href="pedido_cliente_edit.php?vped_cod=<?php echo $pedido['ped_cod']; ?>" 
                                           class="btn btn-warning">
                                            <i class="fa fa-edit"></i> Editar Pedido
                                        </a>
                                        
                                        <a href="presupuestcliente_add.php?vped_cod=<?php echo $pedido['ped_cod']; ?>" 
                                           class="btn btn-success">
                                            <i class="fa fa-calculator"></i> Crear Presupuesto
                                        </a>
                                        <?php } ?>
                                        
                                        <!-- Botón para imprimir -->
                                        <button type="button" class="btn btn-default" onclick="window.print()">
                                            <i class="fa fa-print"></i> Imprimir
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <?php } else { ?>
                            <div class="box-body">
                                <div class="alert alert-danger">
                                    <i class="fa fa-exclamation-triangle"></i> No se encontró el pedido especificado.
                                </div>
                            </div>
                            <?php } ?>
                            
                            <?php } else { ?>
                            <div class="box-body">
                                <div class="alert alert-warning">
                                    <i class="fa fa-info-circle"></i> No se ha especificado un pedido para visualizar.
                                </div>
                            </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php require 'menu/footer_lte.ctp'; ?>
    </div>
    
    <?php require 'menu/js_lte.ctp'; ?>
    <script>
        // Auto-ocultar mensajes después de 5 segundos
        $(document).ready(function() {
            setTimeout(function() {
                $('.alert').fadeOut('slow');
            }, 5000);
        });
        
        // Función para imprimir solo el contenido importante
        function imprimirDetalles() {
            var ventana = window.open('', '_blank');
            ventana.document.write(`
                <html>
                <head>
                    <title>Pedido N° <?php echo $pedido['ped_cod'] ?? ''; ?></title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        .header { border-bottom: 2px solid #333; padding-bottom: 20px; margin-bottom: 20px; }
                        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                        th { background-color: #f5f5f5; }
                        .total { background-color: #f8f9fa; font-weight: bold; }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <h2>Detalles del Pedido N° <?php echo $pedido['ped_cod'] ?? ''; ?></h2>
                        <p><strong>Cliente:</strong> <?php echo $pedido['cliente'] ?? ''; ?></p>
                        <p><strong>Fecha:</strong> <?php echo $pedido['ped_fecha'] ?? ''; ?></p>
                        <p><strong>Estado:</strong> <?php echo $pedido['estado'] ?? ''; ?></p>
                    </div>
                    ${document.querySelector('.box-body').innerHTML}
                </body>
                </html>
            `);
            ventana.document.close();
            ventana.print();
        }
    </script>
</body>
</html>