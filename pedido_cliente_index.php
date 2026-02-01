<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="shortcut icon" type="image/x-icon" href="/lp3/favicon.ico">
    <title>Pedidos de Clientes</title>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">

    <?php 
    session_start();
    require 'menu/css_lte.ctp';
    ?>
    <style>
        .estado-aprobado { background-color: #28a745; color: white; }
        .estado-pendiente { background-color: #ffc107; color: black; }
        .estado-anulado { background-color: #dc3545; color: white; }
        .estado-presupuestado { background-color: #17a2b8; color: white; }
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
                        <?php if (!empty($_SESSION['mensaje'])){ ?>
                        <div class="alert alert-success" role="alert" id="mensaje">
                            <span class="glyphicon glyphicon-exclamation-sign"></span>
                            <?php echo $_SESSION['mensaje']; $_SESSION['mensaje']= ''; ?>
                        </div>  
                        <?php } ?>
                        
                        <div class="box box-primary">
                            <div class="box-header">
                                <i class="fa fa-shopping-cart"></i>
                                <h3 class="box-title">Pedidos de Clientes</h3>
                                <div class="box-tools">
                                    <a href="pedido_cliente_add.php" class="btn btn-primary btn-md" data-title="Agregar" rel="tooltip">
                                        <i class="fa fa-plus"></i> Nuevo Pedido
                                    </a>
                                </div>
                            </div>
                            
                            <div class="box-body">
                                <div class="row">
                                    <div class="col-lg-12 col-md-12 col-xs-12 col-sm-12">
                                        <?php
                                        $pedidos = consultas::get_datos("SELECT * FROM v_pedido_cliente_cabecera ORDER BY ped_cod DESC");
                                        if (!empty($pedidos)){ ?>
                                        <table id="tablaPedidos" class="table table-bordered table-hover">
                                            <thead>
                                                <tr>
                                                    <th>N° Pedido</th>
                                                    <th>Fecha</th>
                                                    <th>Cliente</th>
                                                    <th>Descripción</th>
                                                    <th>Estado</th>
                                                    <th>Sucursal</th>
                                                    <th class="text-center">Acciones</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($pedidos as $pedido) { ?>
                                                <tr>
                                                    <td><?php echo $pedido['ped_cod']; ?></td>
                                                    <td><?php echo $pedido['ped_fecha']; ?></td>
                                                    <td><?php echo $pedido['cliente']; ?></td>
                                                    <td><?php echo substr($pedido['ped_descripcion'], 0, 50) . '...'; ?></td>
                                                    <td class="text-center">
                                                        <span class="estado 
                                                            <?php 
                                                                echo $pedido['estado'] == 'APROBADO' ? 'estado-aprobado' : 
                                                                    ($pedido['estado'] == 'PENDIENTE' ? 'estado-pendiente' : 
                                                                    ($pedido['estado'] == 'ANULADO' ? 'estado-anulado' : 'estado-presupuestado'));
                                                            ?>">
                                                            <?php echo $pedido['estado']; ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo $pedido['sucursal']; ?></td>
                                                    <td class="text-center">
                                                        <?php if ($pedido['estado'] == 'PENDIENTE') { ?>
                                                              <!-- Botón Editar - SOLO para pedidos PENDIENTES -->
    <a href="pedido_cliente_edit.php?vped_cod=<?php echo $pedido['ped_cod']; ?>" 
       class="btn btn-warning btn-sm" data-title="Editar Pedido" rel="tooltip">
        <i class="fa fa-edit"></i>
    </a>
                                                        <a href="presupuestcliente_add.php?vped_cod=<?php echo $pedido['ped_cod']; ?>" 
                                                           class="btn btn-success btn-sm" data-title="Crear Presupuesto" rel="tooltip">
                                                            <i class="fa fa-calculator"></i> Presupuestar
                                                        </a>
                                                        <?php } ?>
                                                        <a href="pedido_cliente_det.php?vped_cod=<?php echo $pedido['ped_cod']; ?>" 
                                                           class="btn btn-info btn-sm" data-title="Ver Detalles" rel="tooltip">
                                                            <i class="fa fa-eye"></i>
                                                        </a>
                                                        <?php if ($pedido['estado'] == 'PENDIENTE') { ?>
                                                        <a onclick="anular(<?php echo "'".$pedido['ped_cod']."_".$pedido['cliente']."'"?>)" 
                                                           class="btn btn-danger btn-sm" data-title="Anular" rel="tooltip" data-toggle="modal" data-target="#anular">
                                                            <i class="fa fa-remove"></i>
                                                        </a>
                                                        <?php } ?>
                                                    </td>
                                                </tr>
                                                <?php } ?>
                                            </tbody>
                                        </table>
                                        <?php } else { ?>
                                        <div class="alert alert-info flat">
                                            <span class="glyphicon glyphicon-info-sign"></span>
                                            No se han registrado pedidos...
                                        </div>
                                        <?php } ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Modal Anular -->
                <div class="modal fade" id="anular" role="dialog">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">x</button>
                                <h4 class="modal-title custom-align"> <strong>Atención!!!</strong></h4>
                            </div>
                            <div class="modal-body">
                                <div class="alert alert-danger" id="confirmacion"></div>
                            </div>
                            <div class="modal-footer">
                                <a id="si" role="buttom" class="btn btn-primary">
                                    <i class="fa fa-check"></i> Si
                                </a>
                                <button type="reset" data-dismiss="modal" class="btn btn-default">
                                    <i class="fa fa-close"></i> No
                                </button>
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
        $(document).ready(function () {
            $('#tablaPedidos').DataTable({
                language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/Spanish.json' }
            });
            
            $("#mensaje").delay(4000).slideUp(200, function(){
                $(this).alert('close');    
            });
        });
        
        function anular(datos){
            var dat = datos.split("_");
            $("#si").attr('href', 'pedido_cliente_control.php?vped_cod=' + dat[0] + '&accion=3');
            $("#confirmacion").html("<span class='glyphicon glyphicon-warning-sign'></span> Desea anular el pedido N° <strong>" + dat[0] + "</strong> del cliente <strong>" + dat[1] + "</strong>?");
        }
    </script>
</body>
</html>