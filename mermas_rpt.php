<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <link rel="shortcut icon" type="image/x-icon" href="img/favicon.ico">
        <title>LP3 - Informe de Mermas y Pérdidas</title>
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
                                    <i class="fa fa-chart-line"></i>
                                    <h3 class="box-title">Informe de Mermas y Pérdidas de Producción</h3>
                                </div>

                                <div class="box-body">
                                    <form action="mermas_rpt_print.php" method="GET" 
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

                                                <!-- FILTRO: EMPLEADO -->
                                                <div class="col-lg-4 col-md-4 col-sm-6">
                                                    <div class="panel panel-primary">
                                                        <div class="panel-heading"><strong>Responsable</strong></div>
                                                        <div class="panel-body">
                                                            <?php
                                                            $empleados = consultas::get_datos("SELECT * FROM empleado ORDER BY emp_apellido, emp_nombre");
                                                            ?>
                                                            <select class="form-control select2" name="empleado">
                                                                <option value="">Todos los responsables</option>
                                                                <?php foreach ($empleados as $emp) { ?>
                                                                    <option value="<?= $emp['emp_cod']; ?>">
                                                                        <?= $emp['emp_apellido'] . ', ' . $emp['emp_nombre'] ?>
                                                                    </option>
                                                                <?php } ?>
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