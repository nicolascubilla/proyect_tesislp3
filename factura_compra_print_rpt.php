<?php
session_start();
require 'clases/conexion.php';

$desde     = $_GET['fecha_desde'] ?? '';
$hasta     = $_GET['fecha_hasta'] ?? '';
$proveedor = $_GET['proveedor'] ?? '';
$estado    = $_GET['estado'] ?? '';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Construir la consulta
$sql = "SELECT * FROM v_factura_compra_cabecera_detalle 
        WHERE fecha_emision::date BETWEEN '$desde' AND '$hasta'";

if (!empty($proveedor)) {
    $sql .= " AND prv_cod = " . (int)$proveedor;
}

if (!empty($estado)) {
    $sql .= " AND estado = " . (int)$estado;
}

$sql .= " ORDER BY id_factura DESC, nombre_material";

// Ejecutar consulta
$facturas = consultas::get_datos($sql);

// Obtener nombres para mostrar en filtros
$proveedor_nombre = '';
if (!empty($proveedor)) {
    $result = consultas::get_datos("SELECT prv_razonsocial FROM proveedor WHERE prv_cod = " . (int)$proveedor);
    if ($result) {
        $proveedor_nombre = $result[0]['prv_razonsocial'];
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
$total_facturas = 0;
$total_items = 0;
$total_general = 0;
$total_iva = 0;
$facturas_unicas = [];

if (!empty($facturas)) {
    $facturas_unicas = array_unique(array_column($facturas, 'id_factura'));
    $total_facturas = count($facturas_unicas);
    $total_items = count($facturas);
    
    // Calcular totales
    foreach ($facturas as $f) {
        $total_general += $f['subtotal'];
        $total_iva += ($f['iva_5'] + $f['iva_10']);
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe Facturas de Compras</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 20px; 
            font-size: 14px;
            color: #333;
        }
        .container {
            max-width: 1300px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #2c3e50;
        }
        .header h2 {
            color: #2c3e50;
            margin: 0;
            font-size: 24px;
        }
        .header h3 {
            color: #7f8c8d;
            margin: 5px 0;
            font-size: 18px;
            font-weight: normal;
        }
        .filters-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #3498db;
        }
        .filters-info p {
            margin: 5px 0;
            font-size: 13px;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 15px;
            font-size: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        th, td { 
            border: 1px solid #dee2e6; 
            padding: 10px 8px; 
            text-align: left; 
        }
        th { 
            background-color: #2c3e50; 
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
        }
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-bold { font-weight: bold; }
        .factura-header {
            background-color: #3498db !important;
            color: white;
            font-weight: bold;
        }
        .factura-header td {
            border-color: #2980b9;
        }
        .total-factura {
            background-color: #e8f4f8 !important;
            font-weight: bold;
        }
        .total-general {
            background-color: #2c3e50 !important;
            color: white;
            font-weight: bold;
            font-size: 14px;
        }
        .resumen {
            background: #e8f4f8;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border: 1px solid #b8daff;
        }
        .resumen-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 10px;
        }
        .resumen-item {
            text-align: center;
            padding: 10px;
            background: white;
            border-radius: 5px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .resumen-valor {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
            margin: 5px 0;
        }
        .resumen-label {
            font-size: 12px;
            color: #7f8c8d;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .no-data {
            text-align: center;
            padding: 40px;
            color: #7f8c8d;
            font-style: italic;
        }
        .monetario {
            font-family: 'Courier New', monospace;
        }
        .condicion-pagado { background-color: #d4edda; color: #155724; }
        .condicion-pendiente { background-color: #fff3cd; color: #856404; }
        @media print {
            body { margin: 10px; font-size: 12px; }
            .no-print { display: none; }
            .resumen-grid { grid-template-columns: repeat(4, 1fr); }
            table { font-size: 10px; }
            th, td { padding: 6px 4px; }
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            color: #7f8c8d;
            font-size: 11px;
            border-top: 1px solid #dee2e6;
            padding-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Encabezado -->
        <div class="header">
            <h2>INFORME DE FACTURAS DE COMPRAS</h2>
            <h3>Reporte Detallado</h3>
        </div>

        <!-- Información de Filtros -->
        <div class="filters-info">
            <p><strong>Período:</strong> <?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?></p>
            <?php if (!empty($proveedor_nombre)): ?>
                <p><strong>Proveedor:</strong> <?= htmlspecialchars($proveedor_nombre) ?></p>
            <?php endif; ?>
            <?php if (!empty($estado_nombre)): ?>
                <p><strong>Estado:</strong> <?= htmlspecialchars($estado_nombre) ?></p>
            <?php endif; ?>
            <p><strong>Fecha de generación:</strong> <?= date('d/m/Y H:i:s') ?></p>
        </div>

        <!-- Resumen -->
        <div class="resumen">
            <h4 style="margin: 0 0 15px 0; color: #2c3e50;">Resumen General</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_facturas ?></div>
                    <div class="resumen-label">Total Facturas</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_items ?></div>
                    <div class="resumen-label">Items Facturados</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor monetario"><?= number_format($total_general, 2) ?></div>
                    <div class="resumen-label">Subtotal</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor monetario"><?= number_format($total_iva, 2) ?></div>
                    <div class="resumen-label">Total IVA</div>
                </div>
            </div>
        </div>

        <!-- Tabla de Detalles -->
        <?php if (!empty($facturas)): ?>
            <?php
            $factura_actual = null;
            $contador_factura = 0;
            ?>
            
            <table>
                <thead>
                    <tr>
                        <th width="6%">Factura</th>
                        <th width="8%">Fecha</th>
                        <th width="12%">Proveedor</th>
                        <th width="8%">Estado</th>
                        <th width="8%">Condición</th>
                        <th width="8%">Timbrado</th>
                        <th width="15%">Material</th>
                        <th width="6%">Cantidad</th>
                        <th width="8%">Costo Unit.</th>
                        <th width="8%">Subtotal</th>
                        <th width="6%">IVA 5%</th>
                        <th width="6%">IVA 10%</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($facturas as $index => $f): ?>
                        <?php if ($factura_actual != $f['id_factura']): ?>
                            <?php 
                            $factura_actual = $f['id_factura'];
                            $contador_factura++;
                            ?>
                            <tr class="factura-header">
                                <td colspan="12" class="text-bold">
                                    FACTURA #<?= $f['id_factura'] ?> | 
                                    FACTURA PROVEEDOR: <?= $f['id_factu_proveedor'] ?> |
                                    FECHA: <?= date('d/m/Y H:i', strtotime($f['fecha_emision'])) ?> | 
                                    PROVEEDOR: <?= $f['proveedor'] ?> | 
                                    USUARIO: <?= $f['usuario_nick'] ?> |
                                    SUCURSAL: <?= $f['sucursal_descripcion'] ?> |
                                    MÉTODO: <?= $f['metodo_pago_nombre'] ?> |
                                    CUOTAS: <?= $f['fact_cuota'] ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                        
                        <?php
                        // Determinar clase de la condición
                        $clase_condicion = '';
                        $condicion_lower = strtolower($f['condicion']);
                        if (strpos($condicion_lower, 'pagado') !== false || strpos($condicion_lower, 'cancelado') !== false) {
                            $clase_condicion = 'condicion-pagado';
                        } elseif (strpos($condicion_lower, 'pendiente') !== false) {
                            $clase_condicion = 'condicion-pendiente';
                        }
                        ?>
                        
                        <tr>
                            <td class="text-center"><?= $f['id_factura'] ?></td>
                            <td class="text-center"><?= date('d/m/Y', strtotime($f['fecha_emision'])) ?></td>
                            <td><?= htmlspecialchars($f['proveedor']) ?></td>
                            <td class="text-center"><?= htmlspecialchars($f['estado_nombre']) ?></td>
                            <td class="text-center <?= $clase_condicion ?>"><?= htmlspecialchars($f['condicion']) ?></td>
                            <td class="text-center"><?= $f['timbrado'] ?></td>
                            <td><?= htmlspecialchars($f['nombre_material']) ?></td>
                            <td class="text-right"><?= number_format($f['cantidad'], 2) ?></td>
                            <td class="text-right monetario"><?= number_format($f['costo_unitario'], 2) ?></td>
                            <td class="text-right monetario text-bold"><?= number_format($f['subtotal'], 2) ?></td>
                            <td class="text-right monetario"><?= number_format($f['iva_5'], 2) ?></td>
                            <td class="text-right monetario"><?= number_format($f['iva_10'], 2) ?></td>
                        </tr>
                        
                        <!-- Mostrar total de la factura cuando cambia al siguiente o es el último -->
                        <?php 
                        $siguiente_factura = isset($facturas[$index + 1]) ? $facturas[$index + 1]['id_factura'] : null;
                        if ($siguiente_factura != $f['id_factura']):
                        ?>
                            <tr class="total-factura">
                                <td colspan="9" class="text-right text-bold">TOTAL FACTURA:</td>
                                <td class="text-right monetario text-bold"><?= number_format($f['monto_total'], 2) ?></td>
                                <td colspan="2" class="text-center">
                                    <em><?= htmlspecialchars($f['totalletra']) ?></em>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    
                    <!-- Total General -->
                    <tr class="total-general">
                        <td colspan="9" class="text-right text-bold">TOTAL GENERAL:</td>
                        <td class="text-right monetario text-bold"><?= number_format($total_general, 2) ?></td>
                        <td colspan="2" class="text-right monetario text-bold"><?= number_format($total_iva, 2) ?></td>
                    </tr>
                </tbody>
            </table>

            <!-- Resumen por Estado -->
            <?php
            $estados_count = [];
            foreach ($facturas as $f) {
                $estado = $f['estado_nombre'];
                if (!isset($estados_count[$estado])) {
                    $estados_count[$estado] = 0;
                }
                $estados_count[$estado]++;
            }
            ?>
            
            <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <h4 style="margin: 0 0 10px 0; color: #2c3e50;">Distribución por Estado</h4>
                <?php foreach ($estados_count as $estado => $count): ?>
                    <?php
                    $porcentaje = round(($count / $total_items) * 100, 1);
                    ?>
                    <div style="margin-bottom: 8px; font-size: 13px;">
                        <span style="padding: 2px 8px; border-radius: 3px; margin-right: 10px; background: #3498db; color: white;">
                            <?= htmlspecialchars($estado) ?>
                        </span>
                        <span style="float: right;">
                            <?= $count ?> items (<?= $porcentaje ?>%)
                        </span>
                        <div style="background: #e9ecef; height: 8px; border-radius: 4px; margin-top: 5px;">
                            <div style="background: #3498db; height: 100%; width: <?= $porcentaje ?>%; border-radius: 4px;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <div class="no-data">
                <h4>No se encontraron facturas de compras</h4>
                <p>No hay registros que coincidan con los filtros seleccionados</p>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Sistema de Gestión - Generado el <?= date('d/m/Y \a \l\a\s H:i:s') ?></p>
        </div>
    </div>

    <!-- Botones de acción (solo en pantalla) -->
    <div class="no-print" style="text-align: center; margin-top: 30px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #3498db; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            🖨️ Imprimir
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #95a5a6; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            ❌ Cerrar
        </button>
    </div>
</body>
</html>