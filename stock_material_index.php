<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <link rel="shortcut icon" type="image/x-icon" href="/lp3/favicon.ico">
        <title>LP3 - Stock de Materiales</title>
        <!-- Tell the browser to be responsive to screen width -->
        <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">

        <?php 
        session_start();/*Reanudar sesion*/
        require 'menu/css_lte.ctp'; ?><!--ARCHIVOS CSS-->
    </head>
    <body class="hold-transition skin-blue sidebar-mini">
        <div class="wrapper">
            <?php require 'menu/header_lte.ctp'; ?><!--CABECERA PRINCIPAL-->
            <?php require 'menu/toolbar_lte.ctp';?><!--MENU PRINCIPAL-->
            <div class="content-wrapper">
                <div class="content">
                    <div class="row">
                        <div class="col-lg-12 col-md-12 col-sm-12">
                            <?php if(!empty($_SESSION['mensaje'])){ ?>
                                <div class="alert alert-danger" role="alert" id="mensaje">
                                    <span class="glyphicon glyphicon-exclamation-sign"></span>
                                    <?php echo $_SESSION['mensaje']; 
                                    $_SESSION['mensaje'] = "";
                                    ?>
                                </div>
                            <?php } ?>
                            <div class="box box-primary">
                                <div class="box-header">
                                    <i class="fa fa-cubes"></i>
                                    <h3 class="box-title">Stock de Materiales - Sucursal: <?php echo $_SESSION['sucursal']; ?></h3>
                                    <div class="box-tools">
                                        <a href="stock_print.php" class="btn btn-default btn-sm" data-title="Imprimir" rel="tooltip" target="print">
                                            <i class="fa fa-print"></i>
                                        </a>
                                    </div>
                                </div>
                                <div class="box-body">
                                    <div class="row">
                                        <div class="col-lg-12 col-md-12 col-sm-12">
                                            <?php 
                                            // Obtener el NOMBRE de sucursal de la sesión
                                            $nombre_sucursal = $_SESSION['sucursal'];
                                            
                                            // Primero obtener el ID de la sucursal basado en el nombre
                                            $sucursal_info = consultas::get_datos("
                                                SELECT id_sucursal FROM sucursal 
                                                WHERE suc_descri = '$nombre_sucursal'
                                            ");
                                            
                                            if(!empty($sucursal_info)) {
                                                $id_sucursal = $sucursal_info[0]['id_sucursal'];
                                                
                                                // Consulta para obtener el stock de materiales filtrado por sucursal
                                                $stock_materiales = consultas::get_datos("
                                                    SELECT * FROM v_stock_material 
                                                    WHERE id_sucursal = $id_sucursal 
                                                    ORDER BY dep_descri, nombre_material
                                                "); 
                                                
                                                if(!empty($stock_materiales)){ ?>
                                                    <table class="table table-bordered table-striped">
                                                        <thead>
                                                            <tr>
                                                                <th>Material</th>
                                                                <th>Depósito</th>
                                                                <th class="text-center">Cantidad Disponible</th>
                                                                <th class="text-center">Cantidad Máxima</th>
                                                                <th class="text-center">Estado</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php 
                                                            $deposito_actual = '';
                                                            foreach ($stock_materiales as $stock) { 
                                                                // Si cambia el depósito, mostrar una fila separadora
                                                                if($deposito_actual != $stock['dep_descri']) {
                                                                    $deposito_actual = $stock['dep_descri'];
                                                            ?>
                                                                    <tr class="info">
                                                                        <td colspan="5" class="text-center"><strong>Depósito: <?php echo $stock['dep_descri']; ?></strong></td>
                                                                    </tr>
                                                            <?php 
                                                                }
                                                                
                                                                // Calcular porcentaje de stock
                                                                $porcentaje = 0;
                                                                if($stock['cantidad_maxima'] > 0) {
                                                                    $porcentaje = ($stock['cantidad_disponible'] / $stock['cantidad_maxima']) * 100;
                                                                }
                                                                
                                                                // Determinar clase de estado según el porcentaje
                                                                $clase_estado = '';
                                                                $texto_estado = '';
                                                                if($porcentaje >= 80) {
                                                                    $clase_estado = 'success';
                                                                    $texto_estado = 'Óptimo';
                                                                } elseif($porcentaje >= 30) {
                                                                    $clase_estado = 'warning';
                                                                    $texto_estado = 'Normal';
                                                                } else {
                                                                    $clase_estado = 'danger';
                                                                    $texto_estado = 'Bajo';
                                                                }
                                                            ?>
                                                                <tr>
                                                                    <td data-title="Material"><?php echo $stock['nombre_material']; ?></td>
                                                                    <td data-title="Depósito"><?php echo $stock['dep_descri']; ?></td>
                                                                    <td data-title="Cantidad Disponible" class="text-center"><?php echo $stock['cantidad_disponible']; ?></td>
                                                                    <td data-title="Cantidad Máxima" class="text-center"><?php echo $stock['cantidad_maxima']; ?></td>
                                                                    <td data-title="Estado" class="text-center">
                                                                        <span class="label label-<?php echo $clase_estado; ?>">
                                                                            <?php echo $texto_estado; ?>
                                                                        </span>
                                                                    </td>
                                                                </tr>
                                                            <?php } ?>
                                                        </tbody>
                                                    </table>
                                                <?php }else{ ?>
                                                    <div class="alert alert-info">
                                                        <i class="fa fa-info"></i>
                                                        No se han encontrado materiales en stock para esta sucursal...
                                                    </div>
                                                <?php } 
                                            } else { ?>
                                                <div class="alert alert-danger">
                                                    <i class="fa fa-exclamation-triangle"></i>
                                                    Error: No se pudo identificar la sucursal en la base de datos.
                                                </div>
                                            <?php } 
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php require 'menu/footer_lte.ctp'; ?><!--ARCHIVOS JS-->  
        </div>                  
        <?php require 'menu/js_lte.ctp'; ?><!--ARCHIVOS JS-->
        <script>
            $("#mensaje").delay(2000).slideUp(200,function(){
               $(this).alert('close');
            });
        </script>
    </body>
</html>