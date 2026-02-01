<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <link rel="shortcut icon" type="image/x-icon" href="img/favicon.ico">
        <title>LP3 - Informe Control de Calidad</title>
        <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">

        <?php
        session_start(); /* Reanudar sesión */
        require 'menu/css_lte.ctp';  /* ARCHIVOS CSS */
        ?>
    </head>
    <body class="hold-transition skin-blue sidebar-mini">
        <div class="wrapper">
            <?php require 'menu/header_lte.ctp'; ?><!-- CABECERA -->
            <?php require 'menu/toolbar_lte.ctp'; ?><!-- MENÚ PRINCIPAL -->

            <div class="content-wrapper">
                <div class="content">
                    <div class="row">
                        <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                            <div class="box box-primary">
                                <div class="box-header">
                                    <i class="fa fa-clipboard-check"></i>
                                    <h3 class="box-title">Informe de Control de Calidad</h3>
                                </div>

                                <div class="box-body">
                                    <form action="control_calidad_imprimir.php" method="GET" 
                                          class="form-horizontal" target="_blank">
                                        <div class="box-body">
                                            <!-- ================= OPCIONES / FILTROS ================= -->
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

                                                <!-- FILTRO: RESULTADO -->
                                                <div class="col-lg-4 col-md-4 col-sm-6">
                                                    <div class="panel panel-primary">
                                                        <div class="panel-heading"><strong>Resultado</strong></div>
                                                        <div class="panel-body">
                                                            <?php
                                                            $resultados = consultas::get_datos("SELECT * FROM resultado_calidad ORDER BY descripcion");
                                                            ?>
                                                            <select class="form-control select2" name="resultado">
                                                                <option value="">Todos los resultados</option>
                                                                <?php foreach ($resultados as $res) { ?>
                                                                    <option value="<?= $res['id_resultado']; ?>"><?= $res['descripcion']; ?></option>
                                                                <?php } ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- FILTRO: APROBACIÓN -->
                                                <div class="col-lg-4 col-md-4 col-sm-6">
                                                    <div class="panel panel-primary">
                                                        <div class="panel-heading"><strong>Aprobación</strong></div>
                                                        <div class="panel-body">
                                                            <select class="form-control select2" name="aprobado">
                                                                <option value="">Todos</option>
                                                                <option value="1">Aprobado</option>
                                                                <option value="0">Rechazado</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- FILTROS ADICIONALES -->
                                            <div class="row">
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

                                                <!-- FILTRO: ETAPA -->
                                                <div class="col-lg-4 col-md-4 col-sm-6">
                                                    <div class="panel panel-primary">
                                                        <div class="panel-heading"><strong>Etapa</strong></div>
                                                        <div class="panel-body">
                                                            <?php
                                                            $etapas = consultas::get_datos("SELECT DISTINCT id_etapa, nombre_etapa FROM articulo_etapas ORDER BY nombre_etapa");
                                                            ?>
                                                            <select class="form-control select2" name="etapa">
                                                                <option value="">Todas las etapas</option>
                                                                <?php foreach ($etapas as $et) { ?>
                                                                    <option value="<?= $et['id_etapa']; ?>"><?= $et['nombre_etapa']; ?></option>
                                                                <?php } ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- FILTRO: EMPLEADO -->
                                                <div class="col-lg-4 col-md-4 col-sm-6">
                                                    <div class="panel panel-primary">
                                                        <div class="panel-heading"><strong>Inspector</strong></div>
                                                        <div class="panel-body">
                                                            <?php
                                                            $empleados = consultas::get_datos("SELECT * FROM empleado ORDER BY emp_nombre, emp_apellido");
                                                            ?>
                                                            <select class="form-control select2" name="empleado">
                                                                <option value="">Todos los inspectores</option>
                                                                <?php foreach ($empleados as $emp) { ?>
                                                                    <option value="<?= $emp['emp_cod']; ?>"><?= $emp['emp_nombre'] . ' ' . $emp['emp_apellido']; ?></option>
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
                                                <i class="fa fa-print"></i> Imprimir
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php require 'menu/footer_lte.ctp'; ?><!-- FOOTER -->
        </div>
        <?php require 'menu/js_lte.ctp'; ?><!-- JS -->
    </body>
</html>