<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <link rel="shortcut icon" type="image/x-icon" href="/lp3/favicon.ico">
        <title>LP3 - Stock de Artículos</title>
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
                        <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                            <div class="box box-primary">
                                <div class="box-header">
                                    <i class="fa fa-cubes"></i>
                                    <h3 class="box-title">Stock de Artículos - Sucursal: <?php echo $_SESSION['sucursal']; ?></h3>
                                    <div class="box-tools">
                                        <a href="stock_articulos_print.php" class="btn btn-default btn-sm" data-title ="Imprimir" rel="tooltip" data-placement="top" target="print">
                                            <i class="fa fa-print"></i>
                                        </a>                                        
                                        <!-- <a href="articulos_add.php" class="btn btn-primary btn-sm pull-right" data-title="Agregar" rel="tooltip" 
                                           data-placement="top">
                                            <i class="fa fa-plus"></i>
                                        </a> -->
                                    </div>
                                </div>
                                    <div class="box-body">
                                        <div class="row">
                                            <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                                <?php if (!empty($_SESSION['mensaje'])) { ?>
                                                <div class="alert alert-danger" role="alert" id="mensaje">
                                                    <span class="glyphicon glyphicon-info-sign"></span>
                                                    <?php echo $_SESSION['mensaje'];
                                                    $_SESSION['mensaje'] ='';
                                                    ?>
                                                </div>
                                                <?php } ?>
                                                <form action="" method="POST" accept-charset="utf-8" class="form-horizontal">
                                                    <div class="box-body">
                                                        <div class="form-group">                                                        
                                                            <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                                                <div class="input-group custom-search-form">
                                                                <input type="search" class="form-control" name="buscar" 
                                                                       placeholder="Ingrese parámetro de búsqueda" autofocus="">
                                                                <span class="input-group-btn">
                                                                    <button type="submit" class="btn btn-primary btn-flat" data-title="Buscar..." rel="tooltip" 
                                                                            data-placement="top">
                                                                        <i class="fa fa-search"></i>
                                                                    </button>
                                                                </span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </form> 
                                                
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
                                                    
                                                    // Consulta para obtener el stock de artículos filtrado por sucursal
                                                    $stock = consultas::get_datos("
                                                        SELECT * FROM v_stock 
                                                        WHERE dep_cod IN (
                                                            SELECT dep_cod FROM deposito 
                                                            WHERE id_sucursal = $id_sucursal
                                                        )
                                                        ORDER BY dep_descri, art_descri
                                                    ");
                                                 
                                                 if (!empty($stock)) { ?>
                                                <div class="table-responsive">
                                                    <table class="table table-striped table-condensed table-hover">
                                                        <thead>
                                                            <tr>
                                                                <th>Depósito</th> 
                                                                <th>Artículo</th>
                                                                <th class="text-center">Stock Actual</th>
                                                                <th class="text-center">Stock Mínimo</th>
                                                                <th class="text-center">Estado</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php 
                                                            $deposito_actual = '';
                                                            foreach ($stock as $s) { 
                                                                // Si cambia el depósito, mostrar una fila separadora
                                                                if($deposito_actual != $s['dep_descri']) {
                                                                    $deposito_actual = $s['dep_descri'];
                                                            ?>
                                                                    <tr class="info">
                                                                        <td colspan="5" class="text-center"><strong>Depósito: <?php echo $s['dep_descri']; ?></strong></td>
                                                                    </tr>
                                                            <?php 
                                                                }
                                                                
                                                                // Determinar estado del stock
                                                                $estado_clase = '';
                                                                $estado_texto = '';
                                                                $porcentaje = 0;
                                                                
                                                                if($s['cant_minima'] > 0) {
                                                                    $porcentaje = ($s['stoc_cant'] / $s['cant_minima']) * 100;
                                                                }
                                                                
                                                                if($s['stoc_cant'] == 0) {
                                                                    $estado_clase = 'danger';
                                                                    $estado_texto = 'AGOTADO';
                                                                } elseif($s['stoc_cant'] < $s['cant_minima']) {
                                                                    $estado_clase = 'warning';
                                                                    $estado_texto = 'BAJO';
                                                                } else {
                                                                    $estado_clase = 'success';
                                                                    $estado_texto = 'NORMAL';
                                                                }
                                                            ?>
                                                            <tr>
                                                                <td data-title="Deposito"><?php echo $s['dep_descri'];?></td>
                                                                <td data-title="Articulo"><?php echo $s['art_descri'];?></td>
                                                                <td data-title="Cantidad" class="text-center">
                                                                    <?php echo number_format($s['stoc_cant'], 0, ",", ".");?>
                                                                </td>
                                                                <td data-title="Mínimo" class="text-center">
                                                                    <?php echo number_format($s['cant_minima'], 0, ",", ".");?>
                                                                </td>
                                                                <td class="text-center">
                                                                    <span class="label label-<?php echo $estado_clase; ?>">
                                                                        <?php echo $estado_texto; ?>
                                                                    </span>
                                                                </td>
                                                            </tr>
                                                            <?php } ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                                <?php }else{ ?>
                                                <div class="alert alert-info">
                                                    <span class="glyphicon glyphicon-info-sign"></span>
                                                    No hay stock de artículos para esta sucursal...
                                                </div>
                                                <?php } 
                                                } else { ?>
                                                    <div class="alert alert-danger">
                                                        <i class="fa fa-exclamation-triangle"></i>
                                                        Error: No se pudo identificar la sucursal en la base de datos.
                                                    </div>
                                                <?php } ?>
                                                
                                            </div>
                                        </div>
                                    </div>                                
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php require 'menu/footer_lte.ctp'; ?><!--ARCHIVOS JS-->
                     
            <!-- FIN MODAL POR PAGINA-->  
            <div class="modal fade" id="mymodal" role="dialog">
                <div class="modal-dialog">
                    <div class="modal-content" id="add">
                        
                    </div>
                </div>                      
            </div>                  
            <!-- FIN MODAL POR PAGINA--> 
                    
        </div>                  
        <?php require 'menu/js_lte.ctp'; ?><!--ARCHIVOS JS-->
        <script>
        $("#mensaje").delay(4000).slideUp(200,function(){
            $(this).alert('close');
        })
        </script>
        <script>
        function add(cod){
            $.ajax({
                type    : "GET",
                url     : "/taller/stock_trans.php?vdep_cod="+cod ,
                cache   : false,
                beforeSend:function(){
                    $("#add").html('<strong>Cargando...</strong>')
                },
                success:function(data){
                    $("#add").html(data)
                }
            })
        };       
        </script> 
    </body>
</html>