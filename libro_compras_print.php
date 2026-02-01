<?php
session_start();
require 'clases/conexion.php';

$desde     = $_GET['fecha_desde'] ?? '';
$hasta     = $_GET['fecha_hasta'] ?? '';
$estado    = $_GET['estado'] ?? '';
$sucursal  = $_GET['sucursal'] ?? '';
$proveedor = $_GET['proveedor'] ?? '';
$condicion = $_GET['condicion'] ?? '';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Construir la consulta para libro de compras
$sql = "SELECT * FROM v_libro_compras_rpt WHERE fecha_registro::date BETWEEN '$desde' AND '$hasta'";

if (!empty($estado)) {
    $sql .= " AND id_estado = " . (int)$estado;
}

if (!empty($sucursal)) {
    $sql .= " AND id_sucursal = " . (int)$sucursal;
}

if (!empty($proveedor)) {
    $sql .= " AND prv_cod = " . (int)$proveedor;
}

if (!empty($condicion)) {
    $sql .= " AND condicion = '" . pg_escape_string($condicion) . "'";
}

$sql .= " ORDER BY fecha_registro DESC, id_factura";

// Ejecutar consulta
$compras = consultas::get_datos($sql);

// Obtener nombres para mostrar en el reporte
$sucursal_nombre = 'Todas las sucursales';
if (!empty($sucursal)) {
    $result = consultas::get_datos("SELECT suc_descri FROM sucursal WHERE id_sucursal = " . (int)$sucursal);
    if ($result) {
        $sucursal_nombre = $result[0]['suc_descri'];
    }
}

$proveedor_nombre = 'Todos los proveedores';
if (!empty($proveedor)) {
    $result = consultas::get_datos("SELECT prv_razonsocial FROM proveedor WHERE prv_cod = " . (int)$proveedor);
    if ($result) {
        $proveedor_nombre = $result[0]['prv_razonsocial'];
    }
}

// Calcular totales
$total_general = 0;
$total_iva5 = 0;
$total_iva10 = 0;
$total_exenta = 0;
$total_facturas = 0;

if (!empty($compras)) {
    $total_general = array_sum(array_column($compras, 'monto_total'));
    $total_iva5 = array_sum(array_column($compras, 'suma_iva_5'));
    $total_iva10 = array_sum(array_column($compras, 'suma_iva_10'));
    $total_exenta = array_sum(array_column($compras, 'suma_exenta'));
    $total_facturas = count($compras);
}

// Calcular distribución por estado
$estados_count = [];
$condiciones_count = [];
if (!empty($compras)) {
    foreach ($compras as $compra) {
        $estado_nombre = $compra['estado_nombre'];
        $condicion_nombre = $compra['condicion'];
        
        if (!isset($estados_count[$estado_nombre])) {
            $estados_count[$estado_nombre] = 0;
        }
        $estados_count[$estado_nombre]++;
        
        if (!isset($condiciones_count[$condicion_nombre])) {
            $condiciones_count[$condicion_nombre] = 0;
        }
        $condiciones_count[$condicion_nombre]++;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Libro de Compras - <?= date('m/Y', strtotime($desde)) ?></title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 15px; 
            font-size: 14px;
            color: #333;
            line-height: 1.4;
        }
        .container {
            max-width: 1300px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 3px solid #2c3e50;
        }
        .header h2 {
            color: #2c3e50;
            margin: 0;
            font-size: 26px;
            font-weight: 700;
        }
        .header h3 {
            color: #7f8c8d;
            margin: 5px 0;
            font-size: 16px;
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
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
            font-size: 11px;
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
            border-left: 5px solid #e74c3c;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .resumen-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        .resumen-item {
            text-align: center;
            padding: 18px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .resumen-valor {
            font-size: 24px;
            font-weight: 800;
            color: #2c3e50;
            margin: 8px 0;
        }
        .resumen-label {
            font-size: 12px;
            color: #7f8c8d;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            font-weight: 600;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 20px 0;
            font-size: 11px;
            box-shadow: 0 1px 10px rgba(0,0,0,0.1);
            border-radius: 8px;
            overflow: hidden;
        }
        th, td { 
            border: 1px solid #dee2e6; 
            padding: 10px 8px; 
            text-align: left; 
        }
        th { 
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.5px;
        }
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        tr:hover {
            background-color: #e8f4f8;
            transition: background-color 0.2s ease;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-bold { font-weight: bold; }
        .total-row {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            color: white;
            font-weight: 700;
        }
        .total-row td {
            border-color: #27ae60;
            font-size: 12px;
        }
        .estado-activo { 
            background-color: #d4edda; 
            color: #155724; 
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 10px;
            font-weight: 600;
        }
        .estado-anulado { 
            background-color: #f8d7da; 
            color: #721c24; 
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 10px;
            font-weight: 600;
        }
        .estado-pendiente { 
            background-color: #fff3cd; 
            color: #856404; 
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 10px;
            font-weight: 600;
        }
        .iva-5 { color: #e74c3c; font-weight: 600; }
        .iva-10 { color: #3498db; font-weight: 600; }
        .total-col { color: #2c3e50; font-weight: 700; }
        .no-data {
            text-align: center;
            padding: 50px 20px;
            color: #7f8c8d;
            background: #f8f9fa;
            border-radius: 10px;
            margin: 20px 0;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            color: #7f8c8d;
            font-size: 11px;
            border-top: 2px solid #ecf0f1;
            padding-top: 15px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        .stat-card {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .stat-card h4 {
            margin: 0 0 10px 0;
            color: #2c3e50;
            font-size: 13px;
            border-bottom: 1px solid #ecf0f1;
            padding-bottom: 8px;
        }
        .progress-bar {
            background: #ecf0f1;
            height: 8px;
            border-radius: 4px;
            margin: 5px 0;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            border-radius: 4px;
        }
        .progress-iva5 { background: #e74c3c; }
        .progress-iva10 { background: #3498db; }
        .progress-exenta { background: #9b59b6; }
        @media print {
            body { margin: 10px; font-size: 12px; }
            .no-print { display: none; }
            .resumen-grid { grid-template-columns: repeat(4, 1fr); }
            table { font-size: 9px; }
            th, td { padding: 6px 4px; }
            .filters-info { background: #667eea !important; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Encabezado -->
        <div class="header">
            <h2>LIBRO DE COMPRAS</h2>
            <h3>Registro Contable de Compras y Gastos</h3>
        </div>

        <!-- Información de Filtros -->
        <div class="filters-info">
            <div class="filters-grid">
                <div class="filter-item">
                    <strong>Período</strong>
                    <?= date('d/m/Y', strtotime($desde)) ?> - <?= date('d/m/Y', strtotime($hasta)) ?>
                </div>
                <div class="filter-item">
                    <strong>Sucursal</strong>
                    <?= htmlspecialchars($sucursal_nombre) ?>
                </div>
                <div class="filter-item">
                    <strong>Proveedor</strong>
                    <?= htmlspecialchars($proveedor_nombre) ?>
                </div>
                <?php if (!empty($condicion)): ?>
                <div class="filter-item">
                    <strong>Condición</strong>
                    <?= htmlspecialchars($condicion) ?>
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
            <h4 style="margin: 0 0 15px 0; color: #2c3e50; font-size: 16px;">📈 Resumen Ejecutivo</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_facturas ?></div>
                    <div class="resumen-label">Total Facturas</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">$<?= number_format($total_iva5, 0, ',', '.') ?></div>
                    <div class="resumen-label">IVA 5%</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">$<?= number_format($total_iva10, 0, ',', '.') ?></div>
                    <div class="resumen-label">IVA 10%</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">$<?= number_format($total_general, 0, ',', '.') ?></div>
                    <div class="resumen-label">Valor Total</div>
                </div>
            </div>
        </div>

        <!-- Detalle de Compras -->
        <?php if (!empty($compras)): ?>
            <table>
                <thead>
                    <tr>
                        <th width="3%">#</th>
                        <th width="7%">Fecha</th>
                        <th width="9%">N° Factura</th>
                        <th width="18%">Proveedor / RUC</th>
                        <th width="7%">Timbrado</th>
                        <th width="8%">Condición</th>
                        <th width="10%">Método Pago</th>
                        <th width="8%">Exenta</th>
                        <th width="8%">IVA 5%</th>
                        <th width="8%">IVA 10%</th>
                        <th width="9%">Total</th>
                        <th width="5%">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($compras as $index => $compra): ?>
                    <?php
                    $clase_estado = 'estado-pendiente';
                    $estado_lower = strtolower($compra['estado_nombre']);
                    if (strpos($estado_lower, 'activo') !== false) $clase_estado = 'estado-activo';
                    elseif (strpos($estado_lower, 'anulado') !== false) $clase_estado = 'estado-anulado';
                    ?>
                    <tr>
                        <td class="text-center">
                            <span style="background: #3498db; color: white; padding: 2px 6px; border-radius: 8px; font-size: 9px; font-weight: 600;">
                                <?= $index + 1 ?>
                            </span>
                        </td>
                        <td class="text-center"><?= date('d/m/Y', strtotime($compra['fecha_registro'])) ?></td>
                        <td class="text-center text-bold"><?= htmlspecialchars($compra['id_factu_proveedor'] ?? $compra['id_factura']) ?></td>
                        <td>
                            <div style="font-weight: 600;"><?= htmlspecialchars($compra['prv_razonsocial']) ?></div>
                            <?php if (!empty($compra['ruc_proveedor'])): ?>
                                <small style="color: #7f8c8d;">RUC: <?= htmlspecialchars($compra['ruc_proveedor']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="text-center"><?= htmlspecialchars($compra['timbrado']) ?></td>
                        <td class="text-center">
                            <span style="background: #f39c12; color: white; padding: 2px 8px; border-radius: 10px; font-size: 9px;">
                                <?= htmlspecialchars($compra['condicion']) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($compra['metodo_pago_nombre']) ?></td>
                        <td class="text-right"><?= number_format($compra['suma_exenta'] ?? 0, 0, ',', '.') ?></td>
                        <td class="text-right iva-5"><?= number_format($compra['suma_iva_5'], 0, ',', '.') ?></td>
                        <td class="text-right iva-10"><?= number_format($compra['suma_iva_10'], 0, ',', '.') ?></td>
                        <td class="text-right total-col">$<?= number_format($compra['monto_total'], 0, ',', '.') ?></td>
                        <td class="text-center">
                            <span class="<?= $clase_estado ?>"><?= $compra['estado_nombre'] ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <!-- Totales Generales -->
                    <tr class="total-row">
                        <td colspan="7" class="text-right text-bold">TOTALES GENERALES:</td>
                        <td class="text-right text-bold">$<?= number_format($total_exenta, 0, ',', '.') ?></td>
                        <td class="text-right text-bold">$<?= number_format($total_iva5, 0, ',', '.') ?></td>
                        <td class="text-right text-bold">$<?= number_format($total_iva10, 0, ',', '.') ?></td>
                        <td class="text-right text-bold">$<?= number_format($total_general, 0, ',', '.') ?></td>
                        <td></td>
                    </tr>
                </tbody>
            </table>

            <!-- Estadísticas Adicionales -->
            <div class="stats-grid">
                <!-- Distribución por Estado -->
                <div class="stat-card">
                    <h4>📊 Distribución por Estado</h4>
                    <?php foreach ($estados_count as $estado_nombre => $count): ?>
                        <?php $porcentaje = round(($count / $total_facturas) * 100, 1); ?>
                        <div style="margin-bottom: 8px; font-size: 11px;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 3px;">
                                <span><?= htmlspecialchars($estado_nombre) ?></span>
                                <span><?= $count ?> (<?= $porcentaje ?>%)</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= $porcentaje ?>%; 
                                    background: <?= $estado_nombre == 'ACTIVO' ? '#27ae60' : 
                                               ($estado_nombre == 'ANULADO' ? '#e74c3c' : '#f39c12') ?>;">
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Distribución por Condición -->
                <div class="stat-card">
                    <h4>🏷️ Distribución por Condición</h4>
                    <?php foreach ($condiciones_count as $condicion_nombre => $count): ?>
                        <?php $porcentaje = round(($count / $total_facturas) * 100, 1); ?>
                        <div style="margin-bottom: 8px; font-size: 11px;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 3px;">
                                <span><?= htmlspecialchars($condicion_nombre) ?></span>
                                <span><?= $count ?> (<?= $porcentaje ?>%)</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= $porcentaje ?>%; background: #9b59b6;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Resumen de IVA -->
                <div class="stat-card">
                    <h4>💰 Resumen de Impuestos</h4>
                    <div style="margin-bottom: 10px; font-size: 11px;">
                        <div style="display: flex; justify-content: space-between;">
                            <span>IVA 5%:</span>
                            <span class="iva-5">$<?= number_format($total_iva5, 0, ',', '.') ?></span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill progress-iva5" style="width: <?= $total_iva5 > 0 ? round(($total_iva5 / $total_general) * 100, 1) : 0 ?>%;"></div>
                        </div>
                    </div>
                    <div style="margin-bottom: 10px; font-size: 11px;">
                        <div style="display: flex; justify-content: space-between;">
                            <span>IVA 10%:</span>
                            <span class="iva-10">$<?= number_format($total_iva10, 0, ',', '.') ?></span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill progress-iva10" style="width: <?= $total_iva10 > 0 ? round(($total_iva10 / $total_general) * 100, 1) : 0 ?>%;"></div>
                        </div>
                    </div>
                    <div style="font-size: 11px;">
                        <div style="display: flex; justify-content: space-between; font-weight: 600;">
                            <span>Total General:</span>
                            <span class="total-col">$<?= number_format($total_general, 0, ',', '.') ?></span>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="no-data">
                <h4>📭 No se encontraron registros</h4>
                <p>No hay compras registradas que coincidan con los criterios de búsqueda seleccionados</p>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Sistema de Gestión Contable | Libro de Compras generado el <?= date('d/m/Y \a \l\a\s H:i:s') ?></p>
            <p style="font-size: 10px; opacity: 0.7;">Documento de carácter contable - Conservar según normativa vigente</p>
        </div>
    </div>

    <!-- Botones de acción (solo en pantalla) -->
    <div class="no-print" style="text-align: center; margin-top: 30px; padding: 20px;">
        <button onclick="window.print()" style="padding: 12px 30px; background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white; border: none; border-radius: 25px; cursor: pointer; margin: 5px; font-weight: 600; box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);">
            🖨️ Imprimir Libro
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