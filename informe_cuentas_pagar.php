<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe Cuentas a Pagar</title>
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
    <section class="content">
        <div class="box box-primary">
            <div class="box-header">
                <i class="fa fa-credit-card"></i>
                <h3 class="box-title">Informe de Cuentas a Pagar</h3>
            </div>
            <div class="box-body">
                <form action="informe_cuentas_pagar_print.php" method="GET" target="_blank" class="form-horizontal">
                    <div class="row">
                        <!-- Rango de fechas -->
                        <div class="col-lg-4">
                            <div class="panel panel-primary">
                                <div class="panel-heading"><strong>Rango de Fechas Vencimiento</strong></div>
                                <div class="panel-body">
                                    <div class="form-group">
                                        <label class="col-lg-4 control-label">Desde:</label>
                                        <div class="col-lg-8">
                                            <input type="date" name="fecha_desde" class="form-control"
                                                   value="<?= date('Y-m-01') ?>" required>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="col-lg-4 control-label">Hasta:</label>
                                        <div class="col-lg-8">
                                            <input type="date" name="fecha_hasta" class="form-control"
                                                   value="<?= date('Y-m-d') ?>" required>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Estado -->
                        <div class="col-lg-4">
                            <div class="panel panel-primary">
                                <div class="panel-heading"><strong>Estado</strong></div>
                                <div class="panel-body">
                                    <?php
                                    $estados = consultas::get_datos("SELECT * FROM estado ORDER BY nombre");
                                    ?>
                                    <select class="form-control select2" name="estado">
                                        <option value="">Todos</option>
                                        <?php foreach ($estados as $e) { ?>
                                            <option value="<?= $e['nombre'] ?>"><?= $e['nombre'] ?></option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Sucursal -->
                        <div class="col-lg-4">
                            <div class="panel panel-primary">
                                <div class="panel-heading"><strong>Sucursal</strong></div>
                                <div class="panel-body">
                                    <?php
                                    $sucursales = consultas::get_datos("SELECT * FROM sucursal ORDER BY suc_descri");
                                    ?>
                                    <select class="form-control select2" name="sucursal">
                                        <option value="">Todas</option>
                                        <?php foreach ($sucursales as $s) { ?>
                                            <option value="<?= $s['id_sucursal'] ?>"><?= $s['suc_descri'] ?></option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="box-footer">
                        <button type="submit" class="btn btn-primary pull-right">
                            <i class="fa fa-print"></i> Imprimir
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>

<?php require 'menu/footer_lte.ctp'; ?>
</div>
<?php require 'menu/js_lte.ctp'; ?>
</body>
</html>
