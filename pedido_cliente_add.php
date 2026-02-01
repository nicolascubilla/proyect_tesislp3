<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="shortcut icon" type="image/x-icon" href="img/favicon.ico">
    <title>Nuevo Pedido</title>
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">

    <?php
    session_start();
    require 'menu/css_lte.ctp';
    ?>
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
                                <i class="fa fa-shopping-cart"></i>
                                <h3 class="box-title">Nuevo Pedido de Cliente</h3>
                                <div class="box-tools">
                                    <a href="pedido_cliente_index.php" class="btn btn-primary btn-md" data-title="Volver" rel="tooltip">
                                        <i class="fa fa-arrow-left"></i>
                                    </a>
                                </div>
                            </div>
                            
                            <form action="pedido_cliente_control.php" method="post" class="form-horizontal">
                                <input type="hidden" name="accion" value="1">
                                <input type="hidden" name="vped_cod" value="0">
                                
                                <div class="box-body">
                                    <?php $fecha = consultas::get_datos("select current_date as ped_fecha");?>
                                    <div class="row">
                                        <div class="col-lg-4 col-md-4 col-sm-4 col-xs-12">
                                            <label>Fecha:</label>
                                            <input type="date" name="ped_fecha" class="form-control" 
                                                   value="<?php echo $fecha[0]['ped_fecha'];?>" readonly>
                                        </div>
                                        <div class="col-lg-8 col-md-8 col-sm-8 col-xs-12">
                                            <label>Cliente:</label>
                                            <div class="input-group">
                                                <?php $clientes = consultas::get_datos("select * from clientes order by cli_nombre");?>
                                                <select class="form-control select2" name="vcli_cod" required>
                                                    <option value="">Seleccione un cliente</option>
                                                    <?php foreach ($clientes as $cliente) { ?>
                                                    <option value="<?php echo $cliente['cli_cod'];?>">
                                                        <?php echo $cliente['cli_nombre']." ".$cliente['cli_apellido'];?>
                                                    </option>
                                                    <?php } ?>
                                                </select>  
                                                <span class="input-group-btn btn-flat">
                                                    <button class="btn btn-primary" type="button" data-toggle="modal" data-target="#nuevoCliente">
                                                        <i class="fa fa-plus"></i>
                                                    </button>
                                                </span>
                                            </div>                                                
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                            <label>Descripción del Pedido:</label>
                                            <textarea name="ped_descripcion" class="form-control" rows="3" 
                                                      placeholder="Describa en detalle lo que el cliente solicita..." required></textarea>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                            <label>Artículos Solicitados:</label>
                                            <div class="table-responsive">
                                                <table class="table table-bordered" id="tablaArticulos">
                                                    <thead>
                                                        <tr>
                                                            <th>Artículo</th>
                                                            <th width="100">Cantidad</th>
                                                            <th>Descripción Específica</th>
                                                            <th width="50">Acción</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr>
                                                            <td>
                                                              <select class="form-control" name="vart_cod[]" required>
                                                            <option value="">Seleccione</option>
                                                            <?php 
                                                            $articulos = consultas::get_datos("SELECT * FROM articulo ORDER BY art_descri");
                                                            foreach ($articulos as $articulo) { 
                                                            ?>
                                                                <option value="<?php echo $articulo['art_cod']; ?>">
                                                                    <?php echo $articulo['art_descri'] . ' - ' . $articulo['medida'] . ' - ' . $articulo['tamano']; ?>
                                                                </option>
                                                            <?php } ?>
                                                        </select>

                                                            </td>
                                                            <td>
                                                                <input type="number" name="vped_cantidad[]" class="form-control" min="1" value="1" required>
                                                            </td>
                                                            <td>
                                                                <input type="text" name="vped_descripcion_detalle[]" class="form-control" 
                                                                       placeholder="Detalles específicos...">
                                                            </td>
                                                            <td>
                                                                <button type="button" class="btn btn-success btn-sm" onclick="agregarFila()">
                                                                    <i class="fa fa-plus"></i>
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                            <label>Observaciones:</label>
                                            <textarea name="ped_observaciones" class="form-control" rows="2" 
                                                      placeholder="Observaciones adicionales..."></textarea>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="box-footer">
                                    <button type="submit" class="btn btn-primary pull-right" data-title="Guardar pedido" rel="tooltip">
                                        <i class="fa fa-floppy-o"></i> Registrar Pedido
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php require 'menu/footer_lte.ctp'; ?>
    </div>
    
    <?php require 'menu/js_lte.ctp'; ?>
    <script>
        function agregarFila() {
            var tabla = document.getElementById('tablaArticulos').getElementsByTagName('tbody')[0];
            var nuevaFila = tabla.insertRow();
            
            nuevaFila.innerHTML = `
                <td>
                    <select class="form-control" name="vart_cod[]" required>
                        <option value="">Seleccione</option>
                        <?php foreach ($articulos as $articulo) { ?>
                       <option value="<?php echo $articulo['art_cod']; ?>">
                <?php echo $articulo['art_descri'] . ' - ' . $articulo['medida'] . ' - ' . $articulo['tamano']; ?>
            </option>

                        <?php } ?>
                    </select>
                </td>
                <td>
                    <input type="number" name="vped_cantidad[]" class="form-control" min="1" value="1" required>
                </td>
                <td>
                    <input type="text" name="vped_descripcion_detalle[]" class="form-control" placeholder="Detalles específicos...">
                </td>
                <td>
                    <button type="button" class="btn btn-danger btn-sm" onclick="eliminarFila(this)">
                        <i class="fa fa-minus"></i>
                    </button>
                </td>
            `;
        }
        
        function eliminarFila(boton) {
            var fila = boton.parentNode.parentNode;
            fila.parentNode.removeChild(fila);
        }
    </script>
</body>
</html>