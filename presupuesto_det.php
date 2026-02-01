<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <link rel="shortcut icon" type="image/x-icon" href="img/favicon.ico">
        <title>Detalles del Presupuesto</title>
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
                <!-- AQUI VA EL CONTENIDO DE MARCA -->
                <div class="content">
                    <div class="row">
                        <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                            <?php if(!empty($_SESSION['mensaje'])){ ?>
                            <div class="alert alert-success" role="alert" id="mensaje">
                                <span class="glyphicon glyphicon-exclamation-sign"></span>
                                <?php echo $_SESSION['mensaje'];
                                $_SESSION['mensaje'] = '';
                                ?>
                            </div>
                            <?php } ?>
                            <div class="box box-primary">
                                <div class="box-header">
                                    <i class="fa fa-eye"></i>
                                    <h3 class="box-title">Detalles del Presupuesto</h3>
                                    <div class="box-tools">
                                        <a href="presupuestocliente_index.php" class="btn btn-primary btn-md" 
                                           data-title="Volver" rel="tooltip"> 
                                            <i class="fa fa-arrow-left"></i> </a>                                          
                                    </div>
                                </div>
                                <div class="box-body">
                                    <div class="row">
                                        <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">                                           
                                            <?php 
                                            $presupuesto = consultas::get_datos("select * from v_presupuesto_producc_cabecera where pre_cod=".$_REQUEST['vpre_cod']);
                                            if(!empty($presupuesto)){ 
                                                $presupuesto = $presupuesto[0];
                                            ?>
                                            
                                            <!-- Información de la Cabecera -->
                                            <div class="alert alert-info">
                                                <h4><i class="fa fa-file-text"></i> Presupuesto N° <?php echo $presupuesto['pre_cod']; ?></h4>
                                                <div class="row">
                                                    <div class="col-md-4">
                                                        <strong>Cliente:</strong> <?php echo $presupuesto['cliente']; ?>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <strong>Fecha:</strong> <?php echo $presupuesto['fecha']; ?>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <strong>Estado:</strong> 
                                                        <?php if($presupuesto['estado'] === "ANULADO"){ ?>
                                                            <span class="label label-danger"><?php echo $presupuesto['estado']; ?></span>
                                                        <?php } else { ?>
                                                            <span class="label label-success"><?php echo $presupuesto['estado']; ?></span>
                                                        <?php } ?>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-4">
                                                        <strong>Sucursal:</strong> <?php echo $presupuesto['sucursal']; ?>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <strong>Empleado:</strong> <?php echo $presupuesto['empleado']; ?>
                                                    </div>
                                                
                                                </div>
                                                <?php if(!empty($presupuesto['ped_cod'])){ ?>
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        <strong>Pedido Origen:</strong> N° <?php echo $presupuesto['ped_cod']; ?>
                                                    </div>
                                                </div>
                                                <?php } ?>
                                            </div>
                                            
                                            <?php } else { ?>
                                            <div class="alert alert-info">
                                                <span class="glyphicon glyphicon-info-sign"></span>
                                                No se encontró el presupuesto...
                                            </div>
                                            <?php } ?>
                                        </div>
                                    </div><!--Fin Cabecera-->
                                    
                                    <div class="row">
                                        <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                            <?php 
                                            $detallespre = consultas::get_datos("select * from v_detalle_presupuesto where pre_cod=".$_REQUEST['vpre_cod']);
                                            if(!empty($detallespre)){ 
                                            ?>
                                            <div class="box-header">
                                                <i class="fa fa-list"></i>
                                                <h3 class="box-title">Artículos del Presupuesto</h3>
                                            </div>
                                            <div class="table-responsive">
                                                <table class="table table-striped table-condensed table-hover dt-responsive">
                                                    <thead>
                                                        <tr>
                                                            <th>#</th>
                                                            <th>Depósito</th>
                                                            <th>Descripción</th>
                                                            <th>Cantidad</th>
                                                            <th>Precio Unitario</th>
                                                            <th>Subtotal</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php 
                                                        $total_general = 0;
                                                        foreach ($detallespre as $index => $detalle) { 
                                                            $total_general += $detalle['subtotal'];
                                                        ?>
                                                        <tr>
                                                            <td data-title="#"><?php echo $index + 1; ?></td>
                                                            <td data-title="Depósito"><?php echo $detalle['dep_descri']; ?></td>
                                                            <td data-title="Descripción"><?php echo $detalle['art_descri']." ".$detalle['medida']." ".$detalle['tamano']; ?></td>
                                                            <td data-title="Cantidad"><?php echo $detalle['pre_cant']; ?></td>
                                                            <td data-title="Precio Unitario">Gs. <?php echo number_format($detalle['pre_precio'],0,",","."); ?></td>
                                                            <td data-title="Subtotal">Gs. <?php echo number_format($detalle['subtotal'],0,",","."); ?></td>
                                                        </tr>
                                                        <?php } ?>
                                                        <!-- Fila del Total -->
                                                        <tr style="background-color: #f5f5f5; font-weight: bold;">
                                                            <td colspan="5" class="text-right">TOTAL GENERAL:</td>
                                                            <td>Gs. <?php echo number_format($total_general,0,",","."); ?></td>
                                                        </tr>
                                                    </tbody>
                                                </table>                                                
                                            </div>
                                            <?php } else { ?>
                                                <div class="alert alert-info">
                                                    <span class="glyphicon glyphicon-info-sign"></span>
                                                    El presupuesto no posee artículos...
                                                </div>                                                
                                            <?php } ?>
                                        </div>
                                    </div><!-- Fin detalles-->
                                    
                                    <!-- Botones de Acción -->
                                    <div class="row">
                                        <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12 text-center">
                                            <div class="box-footer">
                                                <!-- Botón Imprimir -->
                                                <a href="presupuestodetall_print.php?vpre_cod=<?php echo $_REQUEST['vpre_cod']; ?>" 
                                                   class="btn btn-default btn-md" data-title="Imprimir" rel="tooltip" target="_blank">
                                                    <i class="fa fa-print"></i> Imprimir Presupuesto
                                                </a>
                                                
                                                <!-- Botón Volver -->
                                                <a href="presupuestocliente_index.php" class="btn btn-primary btn-md">
                                                    <i class="fa fa-arrow-left"></i> Volver a Lista
                                                </a>
                                                
                                                <?php 
                                                // Solo mostrar botón anular si el presupuesto no está anulado
                                                if(isset($presupuesto) && $presupuesto['estado'] !== 'ANULADO'){ 
                                                ?>
                                                <!-- Botón Anular (si es necesario) -->
                                                <button type="button" class="btn btn-danger btn-md" data-toggle="modal" data-target="#anularModal">
                                                    <i class="fa fa-ban"></i> Anular Presupuesto
                                                </button>
                                                <?php } ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php require 'menu/footer_lte.ctp'; ?><!--ARCHIVOS JS-->
            
            <!-- Modal para Anular Presupuesto -->
            <?php if(isset($presupuesto) && $presupuesto['estado'] !== 'ANULADO'){ ?>
            <div class="modal fade" id="anularModal" role="dialog">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">×</button>
                            <h4 class="modal-title custom-align"> <strong>Confirmar Anulación</strong></h4>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-warning">
                                <span class="glyphicon glyphicon-warning-sign"></span>
                                ¿Está seguro que desea anular el presupuesto N° <strong><?php echo $presupuesto['pre_cod']; ?></strong>?
                                <br><br>
                                <small>Esta acción no se puede deshacer.</small>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <a href="presupuestocli_control.php?accion=3&vpre_cod=<?php echo $presupuesto['pre_cod']; ?>" 
                               class="btn btn-danger" id="confirmarAnular">
                                <i class="fa fa-check"></i> Sí, Anular
                            </a>
                            <button type="button" class="btn btn-default" data-dismiss="modal">
                                <i class="fa fa-close"></i> Cancelar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php } ?>
                  
        </div>                  
        <?php require 'menu/js_lte.ctp'; ?><!--ARCHIVOS JS-->
        <script>
        $("#mensaje").delay(4000).slideUp(200,function(){
           $(this).alert('close'); 
        });
        
        // Confirmación adicional para anular
        document.getElementById('confirmarAnular')?.addEventListener('click', function(e) {
            if(!confirm('¿Está completamente seguro de anular este presupuesto?')) {
                e.preventDefault();
            }
        });
        </script>
    </body>
</html>