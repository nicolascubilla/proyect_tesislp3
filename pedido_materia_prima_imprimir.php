<?php
session_start();
require 'clases/conexion.php';

$desde     = $_GET['fecha_desde'] ?? '';
$hasta     = $_GET['fecha_hasta'] ?? '';
$estado    = $_GET['estado'] ?? '';
$sucursal  = $_GET['sucursal'] ?? '';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Consulta principal para pedidos de materia prima
$sql = "SELECT * FROM v_pedido_materia_prima_detalle 
        WHERE fecha::date BETWEEN '$desde' AND '$hasta'";

// Aplicar filtros simples
if (!empty($estado)) {
    // Para filtrar por estado necesitamos consultar la tabla base
    $sql = "SELECT vd.* FROM v_pedido_materia_prima_detalle vd
            JOIN pedido_materia_prima p ON vd.pedido_id = p.pedido_id
            WHERE vd.fecha::date BETWEEN '$desde' AND '$hasta'
            AND p.estado = " . (int)$estado;
}

if (!empty($sucursal)) {
    if (strpos($sql, 'JOIN') !== false) {
        $sql .= " AND p.sucursal = " . (int)$sucursal;
    } else {
        $sql .= " AND EXISTS (SELECT 1 FROM pedido_materia_prima p2 WHERE p2.pedido_id = pedido_id AND p2.sucursal = " . (int)$sucursal . ")";
    }
}

$sql .= " ORDER BY fecha DESC, pedido_id, nombre_material";

// Ejecutar consulta
$pedidos = consultas::get_datos($sql);

// Obtener nombres para mostrar en el reporte
$sucursal_nombre = '';
if (!empty($sucursal)) {
    $result = consultas::get_datos("SELECT suc_descri FROM sucursal WHERE id_sucursal = " . (int)$sucursal);
    if ($result) {
        $sucursal_nombre = $result[0]['suc_descri'];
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
$total_pedidos = 0;
$total_items = 0;
$total_cantidad = 0;
$pedidos_unicos = [];

if (!empty($pedidos)) {
    $pedidos_unicos = array_unique(array_column($pedidos, 'pedido_id'));
    $total_pedidos = count($pedidos_unicos);
    $total_items = count($pedidos);
    
    // Calcular cantidad total
    foreach ($pedidos as $item) {
        $total_cantidad += $item['cantidad'];
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe Pedidos de Materia Prima</title>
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
        .pedido-header {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%) !important;
            color: white;
            font-weight: 700;
            font-size: 13px;
        }
        .pedido-header td {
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
        .estado-proceso { 
            background-color: #d1ecf1; 
            color: #0c5460; 
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .estado-completado { 
            background-color: #d4edda; 
            color: #155724; 
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .estado-cancelado { 
            background-color: #f8d7da; 
            color: #721c24; 
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .total-pedido {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            color: white;
            font-weight: 700;
        }
        .total-pedido td {
            border-color: #27ae60;
            font-size: 13px;
        }
        .material-col {
            max-width: 250px;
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
        .badge-info { background: #17a2b8; color: white; }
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
            <h2>INFORME DE PEDIDOS DE MATERIA PRIMA</h2>
            <h3>Reporte de Solicitudes de Materiales</h3>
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
                <?php if (!empty($sucursal_nombre)): ?>
                <div class="filter-item">
                    <strong>Sucursal</strong>
                    <?= htmlspecialchars($sucursal_nombre) ?>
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
            <h4 style="margin: 0 0 20px 0; color: #2c3e50; font-size: 18px;">📦 Resumen Ejecutivo</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_pedidos ?></div>
                    <div class="resumen-label">Total Pedidos</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_items ?></div>
                    <div class="resumen-label">Items Solicitados</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= number_format($total_cantidad, 0) ?></div>
                    <div class="resumen-label">Cantidad Total</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">
                        <?= !empty($pedidos) ? count(array_unique(array_column($pedidos, 'nombre_equipo'))) : 0 ?>
                    </div>
                    <div class="resumen-label">Equipos</div>
                </div>
            </div>
        </div>

        <!-- Detalle de Pedidos -->
        <?php if (!empty($pedidos)): ?>
            <?php
            $pedido_actual = null;
            $items_por_pedido = 0;
            $cantidad_por_pedido = 0;
            ?>
            
            <?php foreach ($pedidos as $index => $p): ?>
                <?php if ($pedido_actual != $p['pedido_id']): ?>
                    <?php if ($pedido_actual !== null): ?>
                        <!-- Cerrar tabla anterior -->
                        <tr class="total-pedido">
                            <td colspan="6" class="text-right text-bold">
                                TOTAL PEDIDO #<?= $pedido_actual ?>:
                            </td>
                            <td class="text-center text-bold"><?= number_format($cantidad_por_pedido, 0) ?></td>
                            <td class="text-center text-bold"><?= $items_por_pedido ?> items</td>
                        </tr>
                        </tbody>
                        </table>
                        <div style="height: 30px;"></div>
                    <?php endif; ?>

                    <!-- Nuevo pedido -->
                    <?php 
                    $pedido_actual = $p['pedido_id'];
                    $items_por_pedido = 0;
                    $cantidad_por_pedido = 0;
                    ?>
                    
                    <table>
                        <thead>
                            <tr class="pedido-header">
                                <td colspan="8">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <div>
                                            <strong>PEDIDO #<?= $p['pedido_id'] ?></strong> | 
                                            Orden Producción: <?= $p['ord_cod'] ?> |
                                            Sucursal: <?= $p['sucursal'] ?> |
                                            Equipo: <?= $p['nombre_equipo'] ?>
                                        </div>
                                        <div>
                                            <?php
                                            $clase_estado = 'estado-pendiente';
                                            $estado_lower = strtolower($p['estado']);
                                            if (strpos($estado_lower, 'proceso') !== false || strpos($estado_lower, 'proces') !== false) {
                                                $clase_estado = 'estado-proceso';
                                            } elseif (strpos($estado_lower, 'completado') !== false || strpos($estado_lower, 'terminado') !== false || strpos($estado_lower, 'finalizado') !== false) {
                                                $clase_estado = 'estado-completado';
                                            } elseif (strpos($estado_lower, 'cancelado') !== false) {
                                                $clase_estado = 'estado-cancelado';
                                            }
                                            ?>
                                            <span class="<?= $clase_estado ?>"><?= $p['estado'] ?></span>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <tr class="pedido-header">
                                <td colspan="8">
                                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 12px;">
                                        <div>
                                            <strong>Fecha:</strong> <?= date('d/m/Y H:i', strtotime($p['fecha'])) ?> |
                                            <strong>Usuario:</strong> <?= $p['usuario'] ?>
                                        </div>
                                        <div>
                                            <strong>Orden Producción:</strong> <?= $p['ord_cod'] ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <th width="4%">#</th>
                                <th width="30%">Material</th>
                                <th width="15%">Equipo</th>
                                <th width="15%">Sucursal</th>
                                <th width="12%">Usuario</th>
                                <th width="10%">Orden Prod.</th>
                                <th width="9%">Cantidad</th>
                                <th width="5%">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                <?php endif; ?>

                <?php 
                $items_por_pedido++;
                $cantidad_por_pedido += $p['cantidad'];
                ?>
                
                <tr>
                    <td class="text-center">
                        <span class="badge badge-primary"><?= $items_por_pedido ?></span>
                    </td>
                    <td class="material-col">
                        <strong><?= htmlspecialchars($p['nombre_material']) ?></strong>
                    </td>
                    <td><?= htmlspecialchars($p['nombre_equipo']) ?></td>
                    <td><?= htmlspecialchars($p['sucursal']) ?></td>
                    <td><?= htmlspecialchars($p['usuario']) ?></td>
                    <td class="text-center">
                        <span class="badge badge-info"><?= $p['ord_cod'] ?></span>
                    </td>
                    <td class="text-center text-bold">
                        <span class="badge badge-success"><?= number_format($p['cantidad'], 0) ?></span>
                    </td>
                    <td class="text-center">
                        <?php
                        $clase_estado_item = 'estado-pendiente';
                        $estado_lower_item = strtolower($p['estado']);
                        if (strpos($estado_lower_item, 'proceso') !== false || strpos($estado_lower_item, 'proces') !== false) {
                            $clase_estado_item = 'estado-proceso';
                        } elseif (strpos($estado_lower_item, 'completado') !== false || strpos($estado_lower_item, 'terminado') !== false || strpos($estado_lower_item, 'finalizado') !== false) {
                            $clase_estado_item = 'estado-completado';
                        } elseif (strpos($estado_lower_item, 'cancelado') !== false) {
                            $clase_estado_item = 'estado-cancelado';
                        }
                        ?>
                        <span class="<?= $clase_estado_item ?>"><?= $p['estado'] ?></span>
                    </td>
                </tr>

                <?php if ($index == count($pedidos) - 1 || $pedidos[$index + 1]['pedido_id'] != $p['pedido_id']): ?>
                    <!-- Total para el pedido actual -->
                    <tr class="total-pedido">
                        <td colspan="6" class="text-right text-bold">
                            TOTAL PEDIDO #<?= $pedido_actual ?>:
                        </td>
                        <td class="text-center text-bold"><?= number_format($cantidad_por_pedido, 0) ?></td>
                        <td class="text-center text-bold"><?= $items_por_pedido ?> items</td>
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
                        <div style="font-size: 24px; font-weight: 800;"><?= $total_pedidos ?></div>
                        <div style="font-size: 12px; opacity: 0.9;">Pedidos de Materiales</div>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: 800;"><?= $total_items ?></div>
                        <div style="font-size: 12px; opacity: 0.9;">Items Solicitados</div>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: 800;"><?= number_format($total_cantidad, 0) ?></div>
                        <div style="font-size: 12px; opacity: 0.9;">Cantidad Total</div>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: 800;">
                            <?= !empty($pedidos) ? count(array_unique(array_column($pedidos, 'nombre_equipo'))) : 0 ?>
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">Equipos</div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="no-data">
                <h4>📭 No se encontraron pedidos de materia prima</h4>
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