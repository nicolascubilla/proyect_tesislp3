<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <link rel="shortcut icon" type="image/x-icon" href="img/favicon.ico">
        <title>LP3 - Informe de Pedidos de Clientes</title>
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
                        <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                            <div class="box box-primary">
                                <div class="box-header">
                                    <i class="fa fa-shopping-cart"></i>
                                    <h3 class="box-title">Informe de Pedidos de Clientes</h3>
                                </div>

                                <div class="box-body">
                                    <form action="pedido_cliente_rpt_informe.php" method="GET" 
                                          class="form-horizontal" target="_blank">
                                        <div class="box-body">
                                            <div class="row">
                                                <!-- FILTRO: RANGO DE FECHAS -->
                                                <div class="col-lg-4 col-md-4 col-sm-6">
                                                    <div class="panel panel-primary">
                                                        <div class="panel-heading"><strong>Rango de Fechas</strong></div>
                                                        <div class="panel-body">
                                                            <div class="form-group">
                                                                <label class="control-label col-lg-4">Desde:</label>
                                                                <div class="col-lg-8">
                                                                    <input type="date" name="fecha_desde" class="form-control" required 
                                                                           value="<?= date('Y-m-01') ?>">
                                                                </div>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="control-label col-lg-4">Hasta:</label>
                                                                <div class="col-lg-8">
                                                                    <input type="date" name="fecha_hasta" class="form-control" required
                                                                           value="<?= date('Y-m-d') ?>">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- FILTRO: CLIENTE -->
                                                <div class="col-lg-4 col-md-4 col-sm-6">
                                                    <div class="panel panel-primary">
                                                        <div class="panel-heading"><strong>Cliente</strong></div>
                                                        <div class="panel-body">
                                                            <?php
                                                            $clientes = consultas::get_datos("SELECT * FROM clientes ORDER BY cli_nombre, cli_apellido");
                                                            ?>
                                                            <select class="form-control select2" name="cliente">
                                                                <option value="">Todos los clientes</option>
                                                                <?php foreach ($clientes as $cli) { ?>
                                                                    <option value="<?= $cli['cli_cod']; ?>">
                                                                        <?= $cli['cli_nombre'] . ' ' . $cli['cli_apellido'] ?>
                                                                    </option>
                                                                <?php } ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- FILTRO: ESTADO -->
                                                <div class="col-lg-4 col-md-4 col-sm-6">
                                                    <div class="panel panel-primary">
                                                        <div class="panel-heading"><strong>Estado del Pedido</strong></div>
                                                        <div class="panel-body">
                                                            <?php
                                                            $estados = consultas::get_datos("SELECT * FROM estado ORDER BY nombre");
                                                            ?>
                                                            <select class="form-control select2" name="estado">
                                                                <option value="">Todos los estados</option>
                                                                <?php foreach ($estados as $est) { ?>
                                                                    <option value="<?= $est['id_estado']; ?>"><?= $est['nombre']; ?></option>
                                                                <?php } ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <!-- FILTRO: SUCURSAL -->
                                                <div class="col-lg-4 col-md-4 col-sm-6">
                                                    <div class="panel panel-primary">
                                                        <div class="panel-heading"><strong>Sucursal</strong></div>
                                                        <div class="panel-body">
                                                            <?php
                                                            $sucursales = consultas::get_datos("SELECT * FROM sucursal ORDER BY suc_descri");
                                                            ?>
                                                            <select class="form-control select2" name="sucursal">
                                                                <option value="">Todas las sucursales</option>
                                                                <?php foreach ($sucursales as $suc) { ?>
                                                                    <option value="<?= $suc['id_sucursal']; ?>"><?= $suc['suc_descri']; ?></option>
                                                                <?php } ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- FILTRO: ARTÍCULO -->
                                                <div class="col-lg-4 col-md-4 col-sm-6">
                                                    <div class="panel panel-primary">
                                                        <div class="panel-heading"><strong>Artículo</strong></div>
                                                        <div class="panel-body">
                                                            <?php
                                                            $articulos = consultas::get_datos("SELECT * FROM articulo ORDER BY art_descri");
                                                            ?>
                                                            <select class="form-control select2" name="articulo">
                                                                <option value="">Todos los artículos</option>
                                                                <?php foreach ($articulos as $art) { ?>
                                                                    <option value="<?= $art['art_cod']; ?>"><?= $art['art_descri']; ?></option>
                                                                <?php } ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- FILTRO: ORDENAR POR -->
                                                <div class="col-lg-4 col-md-4 col-sm-6">
                                                    <div class="panel panel-primary">
                                                        <div class="panel-heading"><strong>Ordenar Por</strong></div>
                                                        <div class="panel-body">
                                                            <select class="form-control select2" name="ordenar">
                                                                <option value="ped_fecha">Fecha del Pedido</option>
                                                                <option value="ped_cod">Número de Pedido</option>
                                                                <option value="cliente">Cliente</option>
                                                                <option value="estado">Estado</option>
                                                                <option value="sucursal">Sucursal</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- FILTRO ADICIONAL: TIPO DE REPORTE -->
                                            <div class="row">
                                                <div class="col-lg-4 col-md-4 col-sm-6">
                                                    <div class="panel panel-primary">
                                                        <div class="panel-heading"><strong>Tipo de Reporte</strong></div>
                                                        <div class="panel-body">
                                                            <select class="form-control select2" name="tipo_reporte">
                                                                <option value="completo">Reporte Completo (Cabecera + Detalle)</option>
                                                                <option value="resumen">Solo Resumen de Cabeceras</option>
                                                                <option value="detallado">Detallado por Artículos</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- BOTÓN IMPRIMIR -->
                                        <div class="box-footer">
                                            <button type="submit" class="btn btn-primary pull-right"
                                                    data-title="Presione para generar el informe" rel="tooltip">
                                                <i class="fa fa-print"></i> Generar Informe
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php require 'menu/footer_lte.ctp'; ?>
        </div>
        <?php require 'menu/js_lte.ctp'; ?>
    </body>
</html>