<?php
session_start();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Detalle de Nota de Remisión</title>
    <?php require 'menu/css_lte.ctp'; ?>
</head>
<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <?php require 'menu/header_lte.ctp'; ?>
        <?php require 'menu/toolbar_lte.ctp'; ?>

        <div class="content-wrapper">
            <div class="content">
                <div class="row">
                      <div class="col-lg-12">
                        <div class="box box-primary">
                            <div class="box-header with-border">
                                <h3 class="box-title">
                                    <i class="fa fa-truck"></i> Detalle de Nota de Remisión
                                </h3>
                                <div class="box-tools">
                                    <a href="nota_remision_venta.php" class="btn btn-primary btn-sm">
                                        <i class="fa fa-arrow-left"></i> Volver
                                    </a>
                                </div>
                            </div>
                            <div class="box-body">
                                <?php
                                if (!empty($_GET['rem_cod'])) {
                                    $rem_cod = $_GET['rem_cod'];
                                    $cabeceras = consultas::get_datos("SELECT DISTINCT * FROM v_nota_remision_venta_completa WHERE rem_cod = $rem_cod");
                                    $detalles = consultas::get_datos("SELECT * FROM v_nota_remision_venta_completa WHERE rem_cod = $rem_cod");

                                    if (!empty($cabeceras)) {
                                        $cabecera = $cabeceras[0];
                                        ?>

                                        <!-- Información Básica en Tarjetas -->
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="info-box bg-aqua">
                                                    <span class="info-box-icon"><i class="fa fa-file-text"></i></span>
                                                    <div class="info-box-content">
                                                        <span class="info-box-text">N° Remisión</span>
                                                        <span class="info-box-number"><?= $cabecera['nro_remision'] ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="info-box bg-green">
                                                    <span class="info-box-icon"><i class="fa fa-user"></i></span>
                                                    <div class="info-box-content">
                                                        <span class="info-box-text">Cliente</span>
                                                        <span class="info-box-number" style="font-size:14px"><?= $cabecera['cliente'] ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <?php
                                                $estado_color = [
                                                    'ENTREGADO' => 'bg-green',
                                                    'PENDIENTE' => 'bg-yellow', 
                                                    'ANULADO' => 'bg-red'
                                                ][strtoupper($cabecera['estado'])] ?? 'bg-blue';
                                                ?>
                                                <div class="info-box <?= $estado_color ?>">
                                                    <span class="info-box-icon"><i class="fa fa-flag"></i></span>
                                                    <div class="info-box-content">
                                                        <span class="info-box-text">Estado</span>
                                                        <span class="info-box-number"><?= $cabecera['estado'] ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Información Rápida -->
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="small-box bg-light-blue">
                                                    <div class="inner">
                                                        <h4>Venta #<?= $cabecera['ven_cod'] ?></h4>
                                                        <p>Fecha: <?= $cabecera['fecha'] ?></p>
                                                        <?php if (!empty($cabecera['fecha_entrega'])): ?>
                                                        <p>Entrega: <?= $cabecera['fecha_entrega'] ?></p>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="icon">
                                                        <i class="fa fa-shopping-cart"></i>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="small-box bg-olive">
                                                    <div class="inner">
                                                        <h4>Entrega</h4>
                                                        <p>Lugar: <?= $cabecera['direccion_entrega'] ?? 'Sucursal' ?></p>
                                                        <p>Recibe: <?= $cabecera['persona_recibe'] ?? 'Por confirmar' ?></p>
                                                    </div>
                                                    <div class="icon">
                                                        <i class="fa fa-map-marker"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- ARTÍCULOS - INFORMACIÓN CLAVE -->
                                        <div class="box box-warning direct-chat direct-chat-warning">
                                            <div class="box-header with-border">
                                                <h3 class="box-title">
                                                    <i class="fa fa-cubes"></i> Artículos a Entregar
                                                </h3>
                                                <div class="box-tools">
                                                    <span class="badge bg-yellow"><?= count($detalles) ?> items</span>
                                                </div>
                                            </div>
                                            <div class="box-body">
                                                <div class="table-responsive">
                                                    <table class="table table-hover table-bordered">
                                                        <thead class="bg-yellow">
                                                            <tr>
                                                                <th width="5%">#</th>
                                                                <th width="65%">ARTÍCULO</th>
                                                                <th width="15%" class="text-center">CANTIDAD</th>
                                                                <th width="15%" class="text-center">UNIDAD</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php 
                                                            $total_items = 0;
                                                            foreach ($detalles as $index => $detalle): 
                                                                $total_items += $detalle['cantidad'];
                                                            ?>
                                                            <tr>
                                                                <td class="text-center"><strong><?= $index + 1 ?></strong></td>
                                                                <td>
                                                                    <strong><?= $detalle['art_descri'] ?></strong>
                                                                    <?php if ($detalle['precio_unitario'] > 0): ?>
                                                                    <br>
                                                                    <small class="text-muted">
                                                                        Precio: <?= number_format($detalle['precio_unitario'], 0, ',', '.') ?> Gs.
                                                                    </small>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td class="text-center">
                                                                    <span class="badge bg-blue" style="font-size:14px">
                                                                        <?= number_format($detalle['cantidad'], 0) ?>
                                                                    </span>
                                                                </td>
                                                                <td class="text-center">
                                                                    <small class="label label-default">UNIDAD</small>
                                                                </td>
                                                            </tr>
                                                            <?php endforeach; ?>
                                                        </tbody>
                                                        <tfoot class="bg-gray">
                                                            <tr>
                                                                <th colspan="2" class="text-right">TOTAL ITEMS:</th>
                                                                <th class="text-center">
                                                                    <span class="badge bg-green" style="font-size:14px">
                                                                        <?= number_format($total_items, 0) ?>
                                                                    </span>
                                                                </th>
                                                                <th class="text-center">UNIDADES</th>
                                                            </tr>
                                                        </tfoot>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Información Adicional Compacta -->
                                        <div class="row">
                                            <?php if (!empty($cabecera['observaciones'])): ?>
                                            <div class="col-md-6">
                                                <div class="box box-default">
                                                    <div class="box-header with-border">
                                                        <h3 class="box-title"><i class="fa fa-comment"></i> Observaciones</h3>
                                                    </div>
                                                    <div class="box-body">
                                                        <p><?= nl2br(htmlspecialchars($cabecera['observaciones'])) ?></p>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                            
                                            <div class="col-md-<?= !empty($cabecera['observaciones']) ? '6' : '12' ?>">
                                                <div class="box box-default">
                                                    <div class="box-header with-border">
                                                        <h3 class="box-title"><i class="fa fa-info-circle"></i> Información del Sistema</h3>
                                                    </div>
                                                    <div class="box-body">
                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <strong>Sucursal:</strong><br>
                                                                <?= $cabecera['sucursal'] ?>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <strong>Usuario:</strong><br>
                                                                <?= $cabecera['usuario'] ?>
                                                            </div>
                                                        </div>
                                                        <hr>
                                                        <small class="text-muted">
                                                            <i class="fa fa-clock-o"></i> Generado: <?= date('d/m/Y H:i:s') ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Botones de Acción -->
                                        <div class="row">
                                            <div class="col-md-12 text-center">
                                                <div class="btn-group">
                                                    <a href="nota_remision_venta_print.php?rem_cod=<?= $rem_cod ?>" 
                                                       class="btn btn-lg btn-success" target="_blank">
                                                        <i class="fa fa-print"></i> Imprimir Remisión
                                                    </a>
                                                    <a href="nota_remision_venta_edit.php?rem_cod=<?= $rem_cod ?>" 
                                                       class="btn btn-lg btn-warning">
                                                        <i class="fa fa-edit"></i> Editar
                                                    </a>
                                                    <?php if (strtoupper($cabecera['estado']) == 'PENDIENTE'): ?>
                                                    <a href="nota_remision_venta_entregar.php?rem_cod=<?= $rem_cod ?>" 
                                                       class="btn btn-lg btn-primary">
                                                        <i class="fa fa-check"></i> Marcar como Entregado
                                                    </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>

                                        <?php
                                    } else {
                                        echo "<div class='alert alert-info text-center'>
                                                <h4><i class='fa fa-exclamation-circle'></i> No se encontró la nota de remisión</h4>
                                                <p>La remisión REM-$rem_cod no existe en el sistema.</p>
                                              </div>";
                                    }
                                } else {
                                    echo "<div class='alert alert-danger text-center'>
                                            <h4><i class='fa fa-times-circle'></i> Error</h4>
                                            <p>No se especificó una nota de remisión válida.</p>
                                          </div>";
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php require 'menu/footer_lte.ctp'; ?>
    <?php require 'menu/js_lte.ctp'; ?>
</body>
</html>