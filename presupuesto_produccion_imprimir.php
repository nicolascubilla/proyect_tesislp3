<?php
session_start();
require 'clases/conexion.php';

$desde     = $_GET['fecha_desde'] ?? '';
$hasta     = $_GET['fecha_hasta'] ?? '';
$estado    = $_GET['estado'] ?? '';
$deposito  = $_GET['deposito'] ?? '';
$marca     = $_GET['marca'] ?? '';
$articulo  = $_GET['articulo'] ?? '';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Consulta principal para presupuestos - MODIFICADA para usar pre_fechaemision
$sql = "SELECT vd.*, p.pre_fechaemision 
        FROM v_detalle_presupuesto vd
        JOIN presupuesto_produccion p ON vd.pre_cod = p.pre_cod
        WHERE p.pre_fechaemision BETWEEN '$desde' AND '$hasta'";

// Aplicar filtros
if (!empty($estado)) {
    $sql .= " AND vd.id_estado = " . (int)$estado;
}

if (!empty($deposito)) {
    $sql .= " AND vd.dep_cod = " . (int)$deposito;
}

if (!empty($marca)) {
    $sql .= " AND vd.art_cod IN (SELECT art_cod FROM articulo WHERE mar_cod = " . (int)$marca . ")";
}

if (!empty($articulo)) {
    $sql .= " AND vd.art_cod = " . (int)$articulo;
}

$sql .= " ORDER BY p.pre_fechaemision DESC, vd.pre_cod, vd.art_descri";

// Ejecutar consulta
$presupuestos = consultas::get_datos($sql);

// Obtener nombres para mostrar en el reporte
$deposito_nombre = '';
if (!empty($deposito)) {
    $result = consultas::get_datos("SELECT dep_descri FROM deposito WHERE dep_cod = " . (int)$deposito);
    if ($result) {
        $deposito_nombre = $result[0]['dep_descri'];
    }
}

$marca_nombre = '';
if (!empty($marca)) {
    $result = consultas::get_datos("SELECT mar_descri FROM marca WHERE mar_cod = " . (int)$marca);
    if ($result) {
        $marca_nombre = $result[0]['mar_descri'];
    }
}

$articulo_nombre = '';
if (!empty($articulo)) {
    $result = consultas::get_datos("SELECT art_descri FROM articulo WHERE art_cod = " . (int)$articulo);
    if ($result) {
        $articulo_nombre = $result[0]['art_descri'];
    }
}

$estado_nombre = '';
if (!empty($estado)) {
    $result = consultas::get_datos("SELECT nombre FROM estado WHERE id_estado = " . (int)$estado);
    if ($result) {
        $estado_nombre = $result[0]['nombre'];
    }
}

// Calcular totales
$total_presupuestos = 0;
$total_items = 0;
$total_general = 0;
$presupuestos_unicos = [];

if (!empty($presupuestos)) {
    $presupuestos_unicos = array_unique(array_column($presupuestos, 'pre_cod'));
    $total_presupuestos = count($presupuestos_unicos);
    $total_items = count($presupuestos);
    
    // Calcular el total general sumando los subtotales
    foreach ($presupuestos as $item) {
        $total_general += $item['subtotal'];
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe Presupuestos de Producción</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 20px; 
            font-size: 14px;
            color: #333;
            line-height: 1.4;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid #2c3e50;
        }
        .header h2 {
            color: #2c3e50;
            margin: 0;
            font-size: 28px;
            font-weight: 700;
        }
        .header h3 {
            color: #7f8c8d;
            margin: 8px 0;
            font-size: 18px;
            font-weight: 400;
        }
        .filters-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }
        .filter-item {
            background: rgba(255,255,255,0.1);
            padding: 12px;
            border-radius: 8px;
            backdrop-filter: blur(10px);
        }
        .filter-item strong {
            display: block;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
            opacity: 0.9;
        }
        .resumen {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            margin: 25px 0;
            border-left: 5px solid #3498db;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .resumen-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 15px;
        }
        .resumen-item {
            text-align: center;
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
        }
        .resumen-valor {
            font-size: 32px;
            font-weight: 800;
            color: #2c3e50;
            margin: 10px 0;
        }
        .resumen-label {
            font-size: 13px;
            color: #7f8c8d;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 25px 0;
            font-size: 12px;
            box-shadow: 0 1px 10px rgba(0,0,0,0.1);
            border-radius: 8px;
            overflow: hidden;
        }
        th, td { 
            border: 1px solid #dee2e6; 
            padding: 12px 10px; 
            text-align: left; 
        }
        th { 
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.8px;
        }
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        tr:hover {
            background-color: #e8f4f8;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-bold { font-weight: bold; }
        .presupuesto-header {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%) !important;
            color: white;
            font-weight: 700;
            font-size: 13px;
        }
        .presupuesto-header td {
            border-color: #2980b9;
            padding: 15px 10px;
        }
        .estado-pendiente { 
            background-color: #fff3cd; 
            color: #856404; 
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .estado-confirmado { 
            background-color: #d4edda; 
            color: #155724; 
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .estado-cancelado,
        .estado-cerrado { 
            background-color: #f8d7da; 
            color: #721c24; 
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .total-presupuesto {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            color: white;
            font-weight: 700;
        }
        .total-presupuesto td {
            border-color: #27ae60;
            font-size: 13px;
        }
        .articulo-col {
            max-width: 250px;
        }
        .subtotal {
            font-weight: 600;
            color: #2c3e50;
        }
        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
            background: #f8f9fa;
            border-radius: 10px;
            margin: 20px 0;
        }
        .footer {
            margin-top: 40px;
            text-align: center;
            color: #7f8c8d;
            font-size: 12px;
            border-top: 2px solid #ecf0f1;
            padding-top: 20px;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .badge-primary { background: #3498db; color: white; }
        .badge-success { background: #27ae60; color: white; }
        .badge-warning { background: #f39c12; color: white; }
        .fecha-emision {
            background: linear-gradient(135deg, #8e44ad 0%, #9b59b6 100%);
            color: white;
            padding: 10px 15px;
            border-radius: 8px;
            margin: 10px 0;
            font-weight: 600;
        }
        @media print {
            body { margin: 10px; font-size: 12px; }
            .no-print { display: none; }
            .resumen-grid { grid-template-columns: repeat(4, 1fr); }
            table { font-size: 10px; }
            th, td { padding: 8px 6px; }
            .filters-info { background: #667eea !important; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Encabezado -->
        <div class="header">
            <h2>INFORME DE PRESUPUESTOS DE PRODUCCIÓN</h2>
            <h3>Reporte Detallado de Presupuestos</h3>
        </div>

        <!-- Información de Filtros -->
        <div class="filters-info">
            <div class="filters-grid">
                <div class="filter-item">
                    <strong>Período</strong>
                    <?= date('d/m/Y', strtotime($desde)) ?> - <?= date('d/m/Y', strtotime($hasta)) ?>
                </div>
                <?php if (!empty($estado_nombre)): ?>
                <div class="filter-item">
                    <strong>Estado</strong>
                    <?= htmlspecialchars($estado_nombre) ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($deposito_nombre)): ?>
                <div class="filter-item">
                    <strong>Depósito</strong>
                    <?= htmlspecialchars($deposito_nombre) ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($marca_nombre)): ?>
                <div class="filter-item">
                    <strong>Marca</strong>
                    <?= htmlspecialchars($marca_nombre) ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($articulo_nombre)): ?>
                <div class="filter-item">
                    <strong>Artículo</strong>
                    <?= htmlspecialchars($articulo_nombre) ?>
                </div>
                <?php endif; ?>
                <div class="filter-item">
                    <strong>Generado</strong>
                    <?= date('d/m/Y H:i:s') ?>
                </div>
            </div>
        </div>

        <!-- Resumen Ejecutivo -->
        <div class="resumen">
            <h4 style="margin: 0 0 20px 0; color: #2c3e50; font-size: 18px;">📊 Resumen Ejecutivo</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_presupuestos ?></div>
                    <div class="resumen-label">Total Presupuestos</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_items ?></div>
                    <div class="resumen-label">Items Presupuestados</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">
                        <?= !empty($presupuestos) ? count(array_unique(array_column($presupuestos, 'dep_cod'))) : 0 ?>
                    </div>
                    <div class="resumen-label">Depósitos</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">$<?= number_format($total_general, 0, ',', '.') ?></div>
                    <div class="resumen-label">Valor Total</div>
                </div>
            </div>
        </div>

        <!-- Detalle de Presupuestos -->
        <?php if (!empty($presupuestos)): ?>
            <?php
            $presupuesto_actual = null;
            $items_por_presupuesto = 0;
            $subtotal_presupuesto = 0;
            $fecha_emision_actual = null;
            ?>
            
            <?php foreach ($presupuestos as $index => $p): ?>
                <?php if ($presupuesto_actual != $p['pre_cod']): ?>
                    <?php if ($presupuesto_actual !== null): ?>
                        <!-- Cerrar tabla anterior -->
                        <tr class="total-presupuesto">
                            <td colspan="7" class="text-right text-bold">
                                TOTAL PRESUPUESTO #<?= $presupuesto_actual ?>:
                            </td>
                            <td class="text-right text-bold">$<?= number_format($subtotal_presupuesto, 0, ',', '.') ?></td>
                        </tr>
                        </tbody>
                        </table>
                        <div style="height: 30px;"></div>
                    <?php endif; ?>

                    <!-- Nuevo presupuesto -->
                    <?php 
                    $presupuesto_actual = $p['pre_cod'];
                    $items_por_presupuesto = 0;
                    $subtotal_presupuesto = 0;
                    $fecha_emision_actual = $p['pre_fechaemision'];
                    ?>
                    
                    <!-- Mostrar fecha de emisión -->
                    <div class="fecha-emision">
                        📅 Fecha de Emisión: <?= date('d/m/Y', strtotime($fecha_emision_actual)) ?>
                    </div>
                    
                    <table>
                        <thead>
                            <tr class="presupuesto-header">
                                <td colspan="8">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <div>
                                            <strong>PRESUPUESTO #<?= $p['pre_cod'] ?></strong> | 
                                            Depósito: <?= $p['dep_descri'] ?>
                                        </div>
                                        <div>
                                            <?php
                                            $clase_estado = 'estado-pendiente';
                                            $id_estado = $p['id_estado'];
                                            if ($id_estado == 2) $clase_estado = 'estado-confirmado';
                                            elseif ($id_estado == 14) $clase_estado = 'estado-cerrado';
                                            
                                            $estado_nombre_p = consultas::get_datos("SELECT nombre FROM estado WHERE id_estado = " . $id_estado);
                                            $nombre_estado = $estado_nombre_p[0]['nombre'] ?? 'Desconocido';
                                            ?>
                                            <span class="<?= $clase_estado ?>"><?= $nombre_estado ?></span>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <th width="4%">#</th>
                                <th width="22%">Artículo</th>
                                <th width="15%">Marca</th>
                                <th width="12%">Depósito</th>
                                <th width="10%">Cantidad</th>
                                <th width="12%">Precio Unitario</th>
                                <th width="10%">Subtotal</th>
                                <th width="15%">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                <?php endif; ?>

                <?php 
                $items_por_presupuesto++;
                $subtotal_presupuesto += $p['subtotal'];
                ?>
                
                <tr>
                    <td class="text-center">
                        <span class="badge badge-primary"><?= $items_por_presupuesto ?></span>
                    </td>
                    <td class="articulo-col">
                        <strong><?= htmlspecialchars($p['art_descri']) ?></strong>
                    </td>
                    <td><?= htmlspecialchars($p['mar_descri']) ?></td>
                    <td><?= htmlspecialchars($p['dep_descri']) ?></td>
                    <td class="text-right text-bold"><?= number_format($p['pre_cant'], 2) ?></td>
                    <td class="text-right">$<?= number_format($p['pre_precio'], 0, ',', '.') ?></td>
                    <td class="text-right subtotal">$<?= number_format($p['subtotal'], 0, ',', '.') ?></td>
                    <td class="text-center">
                        <?php
                        $clase_estado_item = 'estado-pendiente';
                        if ($p['id_estado'] == 2) $clase_estado_item = 'estado-confirmado';
                        elseif ($p['id_estado'] == 14) $clase_estado_item = 'estado-cerrado';
                        ?>
                        <span class="<?= $clase_estado_item ?>"><?= $nombre_estado ?></span>
                    </td>
                </tr>

                <?php if ($index == count($presupuestos) - 1 || $presupuestos[$index + 1]['pre_cod'] != $p['pre_cod']): ?>
                    <!-- Total para el presupuesto actual -->
                    <tr class="total-presupuesto">
                        <td colspan="7" class="text-right text-bold">
                            TOTAL PRESUPUESTO #<?= $presupuesto_actual ?>:
                        </td>
                        <td class="text-right text-bold">$<?= number_format($subtotal_presupuesto, 0, ',', '.') ?></td>
                    </tr>
                <?php endif; ?>

            <?php endforeach; ?>
            </tbody>
            </table>

            <!-- Resumen Final -->
            <div style="background: linear-gradient(135deg, #34495e 0%, #2c3e50 100%); color: white; padding: 25px; border-radius: 10px; margin-top: 30px;">
                <h4 style="margin: 0 0 15px 0; text-align: center;">Resumen General Consolidado</h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; text-align: center;">
                    <div>
                        <div style="font-size: 24px; font-weight: 800;"><?= $total_presupuestos ?></div>
                        <div style="font-size: 12px; opacity: 0.9;">Presupuestos</div>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: 800;"><?= $total_items ?></div>
                        <div style="font-size: 12px; opacity: 0.9;">Items Totales</div>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: 800;">$<?= number_format($total_general, 0, ',', '.') ?></div>
                        <div style="font-size: 12px; opacity: 0.9;">Valor Total</div>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: 800;"><?= !empty($presupuestos) ? count(array_unique(array_column($presupuestos, 'dep_cod'))) : 0 ?></div>
                        <div style="font-size: 12px; opacity: 0.9;">Depósitos</div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="no-data">
                <h4>📭 No se encontraron presupuestos</h4>
                <p>No hay registros que coincidan con los criterios de búsqueda seleccionados</p>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Sistema de Gestión de Producción | Generado el <?= date('d/m/Y \a \l\a\s H:i:s') ?></p>
            <p style="font-size: 11px; opacity: 0.7;">Documento de uso interno</p>
        </div>
    </div>

    <!-- Botones de acción (solo en pantalla) -->
    <div class="no-print" style="text-align: center; margin-top: 40px; padding: 20px;">
        <button onclick="window.print()" style="padding: 12px 30px; background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); color: white; border: none; border-radius: 25px; cursor: pointer; margin: 5px; font-weight: 600; box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);">
            🖨️ Imprimir Reporte
        </button>
        <button onclick="window.close()" style="padding: 12px 30px; background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%); color: white; border: none; border-radius: 25px; cursor: pointer; margin: 5px; font-weight: 600; box-shadow: 0 4px 15px rgba(149, 165, 166, 0.3);">
            ❌ Cerrar Ventana
        </button>
    </div>

    <script>
        window.onload = function() {
            window.print();
        };
    </script>
</body>
</html>