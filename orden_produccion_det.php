<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Detalle de Pedido de Compra</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <link rel="shortcut icon" href="/lp3/favicon.ico" type="image/x-icon">

    <!-- Estilos -->
    <style>
        /* Tus estilos actuales... */
        .formulas-table {
            font-size: 12px;
            margin: 5px 0;
            background-color: #f8f9fa;
        }
        .formulas-table td {
            padding: 3px 8px;
            border: 1px solid #dee2e6;
        }
        .material-item {
            background-color: #e9ecef;
            margin: 2px;
            padding: 2px 5px;
            border-radius: 3px;
            display: inline-block;
        }
    </style>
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
                    <div class="col-lg-13 col-md-13 col-sm-13">
                        <div class="box box-primary">
                            <div class="box-header">
                                <h2 class="text-center">Detalles de la orden producción</h2>
                                <div class="box-tools">
                                    <a href="orden_produccion_index.php" class="btn btn-primary btn-sm pull-right" title="Volver">
                                        <i class="fa fa-arrow-left"></i> Volver
                                    </a>
                                </div>
                            </div>
                            <div class="box-body">
                                <?php
                                if (!empty($_GET['vord_cod'])) {
                                    $vord_cod = $_GET['vord_cod'];
                                    $orden = consultas::get_datos("SELECT * FROM v_orden_produccion_detalles WHERE ord_cod = $vord_cod");

                                    if (!empty($orden)) {
                                        $cabecera = $orden[0];
                                        ?>
                                        <table class="table detalle-cabecera">
                                            <tr>
                                                <th>ID orden:</th>
                                                <td><?php echo $cabecera['ord_cod']; ?></td>
                                                <th>Fecha:</th>
                                                <td><?php echo $cabecera['fecha']; ?></td>
                                            </tr>
                                            <tr>
                                                <th>Estado:</th>
                                                <td class="text-center">
                                                    <span class="<?php 
                                                        echo $cabecera['nombre'] == 'FINALIZADO' ? 'estado-FINALIZADO' : 
                                                             ($cabecera['nombre'] == 'PENDIENTE' ? 'estado-pendiente' : 
                                                             ($cabecera['nombre'] == 'ANULADO' ? 'estado-anulado' : '')); 
                                                    ?>">
                                                        <?php echo $cabecera['nombre']; ?>
                                                    </span>
                                                </td>
                                                <th>Usuario:</th>
                                                <td><?php echo $cabecera['usu_nick']; ?></td>
                                            </tr>
                                            <tr>
                                                <th>Sucursal:</th>
                                                <td><?php echo $cabecera['suc_descri']; ?></td>
                                                <th>Equipo De Trabajo:</th>
                                                <td><?php echo $cabecera['nombre_equipo']; ?></td>
                                            </tr>
                                        </table>

                                        <h4>Detalles de la orden</h4>
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-hover table-detalle">
                                                <thead>
                                                    <tr>
                                                        <th>N°</th>
                                                        <th>Artículo</th>
                                                        <th>Cantidad</th>
                                                        <th>Fórmula</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    foreach ($orden as $index => $detalle) {
                                                        // CONSULTA DIRECTA PARA OBTENER LAS FÓRMULAS
                                                        $formulas = consultas::get_datos("
                                                            SELECT m.nombre_material, f.cantidad, m.unidad_medida 
                                                            FROM formula f 
                                                            JOIN material m ON f.material_id = m.material_id 
                                                            WHERE f.art_cod = ".$detalle['art_cod']."
                                                        ");
                                                        
                                                        echo "<tr>";
                                                        echo "<td>" . ($index + 1) . "</td>";
                                                        echo "<td>" . $detalle['art_descri'] . ' - ' . $detalle['medida'] . ' - ' . $detalle['tamano'] . "</td>";
                                                        echo "<td>" . $detalle['ord_cant'] . "</td>";
                                                        echo "<td>";
                                                        
                                                        if ($formulas) {
                                                            foreach ($formulas as $formula) {
                                                                echo "<div class='material-item'>";
                                                                echo $formula['nombre_material'] . ": " . $formula['cantidad'] . " " . $formula['unidad_medida'];
                                                                echo "</div><br>";
                                                            }
                                                        } else {
                                                            echo "<small class='text-muted'>Sin fórmula</small>";
                                                        }
                                                        
                                                        echo "</td>";
                                                        echo "</tr>";
                                                    }
                                                    ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        <?php
                                    } else {
                                        echo "<div class='alert alert-info'>No se encontraron detalles para la orden N° $vord_cod.</div>";
                                    }
                                } else {
                                    echo "<div class='alert alert-danger'>No se ha especificado una orden válido.</div>";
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