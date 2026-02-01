<?php
session_start();
require 'clases/conexion.php';

$desde     = $_GET['fecha_desde'] ?? '';
$hasta     = $_GET['fecha_hasta'] ?? '';
$estado    = $_GET['estado'] ?? '';
$sucursal  = $_GET['sucursal'] ?? '';
$proveedor = $_GET['proveedor'] ?? '';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// **CONSULTA CORREGIDA - usando los nombres exactos de campos de tu vista**
$sql = "SELECT * FROM v_orden_compra_cabecera_detalle WHERE fecha_orden::date BETWEEN '$desde' AND '$hasta'";

if (!empty($estado)) {
    $sql .= " AND estado = '" . pg_escape_string($estado) . "'";
}

if (!empty($sucursal)) {
    $sql .= " AND id_sucursal = " . (int)$sucursal;
}

if (!empty($proveedor)) {
    $sql .= " AND prv_cod = " . (int)$proveedor;
}

$sql .= " ORDER BY orden_id DESC, nombre_material";

// Ejecutar consulta
$ordenes = consultas::get_datos($sql);

// Obtener nombres para mostrar en el reporte
$sucursal_nombre = '';
if (!empty($sucursal)) {
    $result = consultas::get_datos("SELECT suc_descri FROM sucursal WHERE id_sucursal = " . (int)$sucursal);
    if ($result) {
        $sucursal_nombre = $result[0]['suc_descri'];
    }
}

$proveedor_nombre = '';
if (!empty($proveedor)) {
    $result = consultas::get_datos("SELECT prv_razonsocial FROM proveedor WHERE prv_cod = " . (int)$proveedor);
    if ($result) {
        $proveedor_nombre = $result[0]['prv_razonsocial'];
    }
}

// Calcular totales
$total_ordenes = 0;
$total_items = 0;
$total_general = 0;
$ordenes_unicas = [];

if (!empty($ordenes)) {
    $ordenes_unicas = array_unique(array_column($ordenes, 'orden_id'));
    $total_ordenes = count($ordenes_unicas);
    $total_items = count($ordenes);
    
    // Calcular el total general sumando los totales de cada orden (sin duplicar)
    $totales_ordenes = [];
    foreach ($ordenes as $orden) {
        $orden_id = $orden['orden_id'];
        if (!isset($totales_ordenes[$orden_id])) {
            $totales_ordenes[$orden_id] = $orden['total'];
        }
    }
    $total_general = array_sum($totales_ordenes);
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe Órdenes de Compra</title>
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
        .orden-header {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%) !important;
            color: white;
            font-weight: 700;
            font-size: 13px;
        }
        .orden-header td {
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
        .total-orden {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            color: white;
            font-weight: 700;
        }
        .total-orden td {
            border-color: #27ae60;
            font-size: 13px;
        }
        .material-col {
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
        .badge-warning { background: #f39c12; color: white; }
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
            <h2>INFORME DE ÓRDENES DE COMPRA</h2>
            <h3>Reporte Detallado de Compras</h3>
        </div>

        <!-- Información de Filtros -->
        <div class="filters-info">
            <div class="filters-grid">
                <div class="filter-item">
                    <strong>Período</strong>
                    <?= date('d/m/Y', strtotime($desde)) ?> - <?= date('d/m/Y', strtotime($hasta)) ?>
                </div>
                <?php if (!empty($estado)): ?>
                <div class="filter-item">
                    <strong>Estado</strong>
                    <?= htmlspecialchars($estado) ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($sucursal_nombre)): ?>
                <div class="filter-item">
                    <strong>Sucursal</strong>
                    <?= htmlspecialchars($sucursal_nombre) ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($proveedor_nombre)): ?>
                <div class="filter-item">
                    <strong>Proveedor</strong>
                    <?= htmlspecialchars($proveedor_nombre) ?>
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
                    <div class="resumen-valor"><?= $total_ordenes ?></div>
                    <div class="resumen-label">Total Órdenes</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_items ?></div>
                    <div class="resumen-label">Items Solicitados</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">
                        <?= !empty($ordenes) ? count(array_unique(array_column($ordenes, 'proveedor'))) : 0 ?>
                    </div>
                    <div class="resumen-label">Proveedores</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">$<?= number_format($total_general, 0, ',', '.') ?></div>
                    <div class="resumen-label">Inversión Total</div>
                </div>
            </div>
        </div>

        <!-- Detalle de Órdenes -->
        <?php if (!empty($ordenes)): ?>
            <?php
            $orden_actual = null;
            $items_por_orden = 0;
            ?>
            
            <?php foreach ($ordenes as $index => $o): ?>
                <?php if ($orden_actual != $o['orden_id']): ?>
                    <?php if ($orden_actual !== null): ?>
                        <!-- Cerrar tabla anterior -->
                        </tbody>
                        </table>
                        <div style="height: 30px;"></div>
                    <?php endif; ?>

                    <!-- Nueva orden -->
                    <?php 
                    $orden_actual = $o['orden_id'];
                    $items_por_orden = 0;
                    ?>
                    
                    <table>
                        <thead>
                            <tr class="orden-header">
                                <td colspan="8">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <div>
                                            <strong>ORDEN #<?= $o['orden_id'] ?></strong> | 
                                            Proveedor: <?= $o['proveedor'] ?> | 
                                            Fecha: <?= date('d/m/Y', strtotime($o['fecha_orden'])) ?>
                                        </div>
                                        <div>
                                            <?php
                                            $clase_estado = 'estado-pendiente';
                                            $estado_lower = strtolower($o['estado']);
                                            if (strpos($estado_lower, 'confirmado') !== false) $clase_estado = 'estado-confirmado';
                                            elseif (strpos($estado_lower, 'cancelado') !== false || strpos($estado_lower, 'cerrado') !== false) $clase_estado = 'estado-cerrado';
                                            ?>
                                            <span class="<?= $clase_estado ?>"><?= $o['estado'] ?></span>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <th width="4%">#</th>
                                <th width="32%">Material</th>
                                <th width="10%">Cantidad</th>
                                <th width="12%">Precio Unitario</th>
                                <th width="12%">Subtotal</th>
                                <th width="10%">Plazo Entrega</th>
                                <th width="15%">Usuario</th>
                                <th width="5%">Sucursal</th>
                            </tr>
                        </thead>
                        <tbody>
                <?php endif; ?>

                <?php 
                $items_por_orden++;
                $subtotal = $o['cantidad'] * $o['costo_unitario'];
                ?>
                
                <tr>
                    <td class="text-center">
                        <span class="badge badge-primary"><?= $items_por_orden ?></span>
                    </td>
                    <td class="material-col">
                        <strong><?= htmlspecialchars($o['nombre_material']) ?></strong>
                    </td>
                    <td class="text-right text-bold"><?= number_format($o['cantidad'], 2) ?></td>
                    <td class="text-right">$<?= number_format($o['costo_unitario'], 0, ',', '.') ?></td>
                    <td class="text-right subtotal">$<?= number_format($subtotal, 0, ',', '.') ?></td>
                    <td class="text-center">
                        <span class="badge badge-warning"><?= $o['plazo_entrega'] ?> días</span>
                    </td>
                    <td><?= htmlspecialchars($o['usuario']) ?></td>
                    <td class="text-center"><?= htmlspecialchars($o['sucursal'] ?? 'N/A') ?></td>
                </tr>

                <?php if ($index == count($ordenes) - 1 || $ordenes[$index + 1]['orden_id'] != $o['orden_id']): ?>
                    <!-- Total para la orden actual -->
                    <tr class="total-orden">
                        <td colspan="4" class="text-right text-bold">
                            TOTAL ORDEN #<?= $orden_actual ?>:
                        </td>
                        <td class="text-right text-bold">$<?= number_format($o['total'], 0, ',', '.') ?></td>
                        <td colspan="3" class="text-center">
                            <small><strong><?= $o['totalletra'] ?? 'Cero pesos' ?></strong></small>
                        </td>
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
                        <div style="font-size: 24px; font-weight: 800;"><?= $total_ordenes ?></div>
                        <div style="font-size: 12px; opacity: 0.9;">Órdenes de Compra</div>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: 800;"><?= $total_items ?></div>
                        <div style="font-size: 12px; opacity: 0.9;">Items Totales</div>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: 800;">$<?= number_format($total_general, 0, ',', '.') ?></div>
                        <div style="font-size: 12px; opacity: 0.9;">Inversión Total</div>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: 800;"><?= !empty($ordenes) ? count(array_unique(array_column($ordenes, 'proveedor'))) : 0 ?></div>
                        <div style="font-size: 12px; opacity: 0.9;">Proveedores</div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="no-data">
                <h4>📭 No se encontraron órdenes de compra</h4>
                <p>No hay registros que coincidan con los criterios de búsqueda seleccionados</p>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Sistema de Gestión de Compras | Generado el <?= date('d/m/Y \a \l\a\s H:i:s') ?></p>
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