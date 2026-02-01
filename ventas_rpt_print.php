<?php
session_start();
require 'clases/conexion.php';

$desde = $_GET['fecha_desde'] ?? '';
$hasta = $_GET['fecha_hasta'] ?? '';
$cliente = $_GET['cliente'] ?? '';
$empleado = $_GET['empleado'] ?? '';
$sucursal = $_GET['sucursal'] ?? '';
$tipo_comprobante = $_GET['tipo_comprobante'] ?? '';
$tipo_reporte = $_GET['tipo_reporte'] ?? 'detallado';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Construir la consulta base
$sql = "SELECT * FROM v_venta_completa 
        WHERE ven_fecha BETWEEN '$desde' AND '$hasta'";

// Aplicar filtros
if (!empty($cliente)) {
    $sql .= " AND cliente LIKE '%" . consultas::get_datos("SELECT CONCAT(cli_nombre, ' ', cli_apellido) as nombre_completo FROM clientes WHERE cli_cod = " . (int)$cliente)[0]['nombre_completo'] . "%'";
}

if (!empty($empleado)) {
    $sql .= " AND empleado LIKE '%" . consultas::get_datos("SELECT CONCAT(emp_nombre, ' ', emp_apellido) as nombre_completo FROM empleado WHERE emp_cod = " . (int)$empleado)[0]['nombre_completo'] . "%'";
}

if (!empty($sucursal)) {
    $sql .= " AND suc_descri = (SELECT suc_descri FROM sucursal WHERE id_sucursal = " . (int)$sucursal . ")";
}

if (!empty($tipo_comprobante)) {
    $sql .= " AND tipo_comprobante = (SELECT descripcion FROM tipos_comprobante WHERE id_tipo = " . (int)$tipo_comprobante . ")";
}

$sql .= " ORDER BY ven_fecha DESC, ven_cod DESC, ven_det_cod";

// Ejecutar consulta
$ventas = consultas::get_datos($sql);

// Obtener nombres para mostrar en filtros
$cliente_nombre = '';
if (!empty($cliente)) {
    $result = consultas::get_datos("SELECT CONCAT(cli_nombre, ' ', cli_apellido) as nombre_completo FROM clientes WHERE cli_cod = " . (int)$cliente);
    if ($result) {
        $cliente_nombre = $result[0]['nombre_completo'];
    }
}

$empleado_nombre = '';
if (!empty($empleado)) {
    $result = consultas::get_datos("SELECT CONCAT(emp_nombre, ' ', emp_apellido) as nombre_completo FROM empleado WHERE emp_cod = " . (int)$empleado);
    if ($result) {
        $empleado_nombre = $result[0]['nombre_completo'];
    }
}

$sucursal_nombre = '';
if (!empty($sucursal)) {
    $result = consultas::get_datos("SELECT suc_descri FROM sucursal WHERE id_sucursal = " . (int)$sucursal);
    if ($result) {
        $sucursal_nombre = $result[0]['suc_descri'];
    }
}

$tipo_comprobante_nombre = '';
if (!empty($tipo_comprobante)) {
    $result = consultas::get_datos("SELECT descripcion FROM tipos_comprobante WHERE id_tipo = " . (int)$tipo_comprobante);
    if ($result) {
        $tipo_comprobante_nombre = $result[0]['descripcion'];
    }
}

// Calcular totales
$total_ventas = 0;
$total_articulos = 0;
$total_subtotal = 0;
$total_iva = 0;
$total_general = 0;
$ventas_unicas = [];
$productos_count = [];
$clientes_count = [];
$vendedores_count = [];
$sucursales_count = [];

if (!empty($ventas)) {
    // Obtener ventas únicas
    $ventas_unicas = array_unique(array_column($ventas, 'ven_cod'));
    $total_ventas = count($ventas_unicas);
    $total_articulos = count($ventas);
    
    // Calcular totales y contar distribuciones
    foreach ($ventas as $v) {
        $total_subtotal += $v['subtotal_general'];
        $total_iva += $v['iva_general'];
        $total_general += $v['total_general'];
        
        // Contar por producto
        $producto = $v['art_descri'];
        if (!isset($productos_count[$producto])) {
            $productos_count[$producto] = 0;
        }
        $productos_count[$producto] += $v['cantidad'];
        
        // Contar por cliente
        $cliente_nom = $v['cliente'];
        if (!isset($clientes_count[$cliente_nom])) {
            $clientes_count[$cliente_nom] = 0;
        }
        $clientes_count[$cliente_nom]++;
        
        // Contar por vendedor
        $vendedor_nom = $v['empleado'];
        if (!isset($vendedores_count[$vendedor_nom])) {
            $vendedores_count[$vendedor_nom] = 0;
        }
        $vendedores_count[$vendedor_nom]++;
        
        // Contar por sucursal
        $sucursal_nom = $v['suc_descri'];
        if (!isset($sucursales_count[$sucursal_nom])) {
            $sucursales_count[$sucursal_nom] = 0;
        }
        $sucursales_count[$sucursal_nom]++;
    }
    
    // Dividir por número de ventas únicas para promedios
    if ($total_ventas > 0) {
        $promedio_venta = $total_general / $total_ventas;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe de Ventas</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 20px; 
            font-size: 14px;
            color: #333;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #28a745;
        }
        .header h2 {
            color: #28a745;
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
            border-left: 4px solid #28a745;
        }
        .filters-info p {
            margin: 5px 0;
            font-size: 13px;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 15px;
            font-size: 11px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        th, td { 
            border: 1px solid #dee2e6; 
            padding: 8px 6px; 
            text-align: left; 
        }
        th { 
            background-color: #28a745; 
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.5px;
        }
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-bold { font-weight: bold; }
        .venta-header {
            background-color: #28a745 !important;
            color: white;
            font-weight: bold;
        }
        .total-venta {
            background-color: #d4edda !important;
            font-weight: bold;
        }
        .total-general {
            background-color: #28a745 !important;
            color: white;
            font-weight: bold;
            font-size: 12px;
        }
        .resumen {
            background: #d1ecf1;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border: 1px solid #bee5eb;
        }
        .resumen-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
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
            font-size: 20px;
            font-weight: bold;
            color: #28a745;
            margin: 5px 0;
        }
        .resumen-label {
            font-size: 11px;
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
        .monto-col {
            background-color: #fff3cd;
        }
        .iva-col {
            background-color: #e2e3e5;
        }
        .total-col {
            background-color: #d4edda;
        }
        .cliente-col {
            max-width: 120px;
        }
        .articulo-col {
            max-width: 150px;
        }
        .observaciones-col {
            max-width: 120px;
        }
        .grafico-barra {
            background: #e9ecef;
            height: 6px;
            border-radius: 3px;
            margin-top: 3px;
        }
        .barra-progreso {
            background: #28a745;
            height: 100%;
            border-radius: 3px;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            color: #7f8c8d;
            font-size: 11px;
            border-top: 1px solid #dee2e6;
            padding-top: 10px;
        }
        .comprobante-info {
            background: #e9ecef;
            padding: 8px;
            border-radius: 3px;
            margin: 5px 0;
            font-size: 10px;
        }
        @media print {
            body { margin: 10px; font-size: 12px; }
            .no-print { display: none; }
            .resumen-grid { grid-template-columns: repeat(4, 1fr); }
            table { font-size: 9px; }
            th, td { padding: 5px 3px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Encabezado -->
        <div class="header">
            <h2>INFORME DE VENTAS</h2>
            <h3>Análisis Comercial y Rentabilidad</h3>
        </div>

        <!-- Información de Filtros -->
        <div class="filters-info">
            <p><strong>Período:</strong> <?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?></p>
            <?php if (!empty($cliente_nombre)): ?>
                <p><strong>Cliente:</strong> <?= htmlspecialchars($cliente_nombre) ?></p>
            <?php else: ?>
                <p><strong>Cliente:</strong> Todos los clientes</p>
            <?php endif; ?>
            <?php if (!empty($empleado_nombre)): ?>
                <p><strong>Vendedor:</strong> <?= htmlspecialchars($empleado_nombre) ?></p>
            <?php else: ?>
                <p><strong>Vendedor:</strong> Todos los vendedores</p>
            <?php endif; ?>
            <?php if (!empty($sucursal_nombre)): ?>
                <p><strong>Sucursal:</strong> <?= htmlspecialchars($sucursal_nombre) ?></p>
            <?php else: ?>
                <p><strong>Sucursal:</strong> Todas las sucursales</p>
            <?php endif; ?>
            <?php if (!empty($tipo_comprobante_nombre)): ?>
                <p><strong>Tipo Comprobante:</strong> <?= htmlspecialchars($tipo_comprobante_nombre) ?></p>
            <?php endif; ?>
            <p><strong>Tipo de Reporte:</strong> <?= ucfirst($tipo_reporte) ?></p>
            <p><strong>Fecha de generación:</strong> <?= date('d/m/Y H:i:s') ?></p>
        </div>

        <!-- Resumen -->
        <div class="resumen">
            <h4 style="margin: 0 0 15px 0; color: #0c5460;">Resumen General de Ventas</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_ventas ?></div>
                    <div class="resumen-label">Total Ventas</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_articulos ?></div>
                    <div class="resumen-label">Artículos Vendidos</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_subtotal, 0, ',', '.') ?></div>
                    <div class="resumen-label">Subtotal</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_iva, 0, ',', '.') ?></div>
                    <div class="resumen-label">IVA Total</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_general, 0, ',', '.') ?></div>
                    <div class="resumen-label">Total General</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= count($clientes_count) ?></div>
                    <div class="resumen-label">Clientes Atendidos</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= count($vendedores_count) ?></div>
                    <div class="resumen-label">Vendedores</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= isset($promedio_venta) ? number_format($promedio_venta, 0, ',', '.') : '0' ?></div>
                    <div class="resumen-label">Ticket Promedio</div>
                </div>
            </div>
        </div>

        <!-- Tabla de Ventas -->
        <?php if (!empty($ventas)): ?>
            
            <?php if ($tipo_reporte == 'detallado'): ?>
                <!-- REPORTE DETALLADO -->
                <?php
                $venta_actual = null;
                ?>
                
                <?php foreach ($ventas as $index => $v): ?>
                    <?php if ($venta_actual != $v['ven_cod']): ?>
                        <?php 
                        $venta_actual = $v['ven_cod'];
                        ?>
                        <!-- Cabecera de la Venta -->
                        <div style="background: #28a745; color: white; padding: 15px; border-radius: 5px; margin: 20px 0 10px 0;">
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                                <div>
                                    <strong>VENTA #<?= $v['ven_cod'] ?></strong><br>
                                    <small>Fecha: <?= date('d/m/Y', strtotime($v['ven_fecha'])) ?></small>
                                </div>
                                <div>
                                    <strong>Cliente:</strong><br>
                                    <small><?= htmlspecialchars($v['cliente']) ?></small>
                                </div>
                                <div>
                                    <strong>Vendedor:</strong><br>
                                    <small><?= htmlspecialchars($v['empleado']) ?></small>
                                </div>
                                <div>
                                    <strong>Sucursal:</strong><br>
                                    <small><?= $v['suc_descri'] ?></small>
                                </div>
                            </div>
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 10px;">
                                <div class="comprobante-info">
                                    <strong>Comprobante:</strong> <?= $v['tipo_comprobante'] ?><br>
                                    <strong>Número:</strong> <?= $v['nro_comprobante'] ?>
                                </div>
                                <div class="comprobante-info">
                                    <strong>Factura:</strong> <?= $v['nro_factura'] ?><br>
                                    <strong>Timbrado:</strong> <?= $v['nro_timbrado'] ?>
                                </div>
                                <div class="comprobante-info">
                                    <strong>Condición Pago:</strong> <?= $v['condicion_pago'] ?><br>
                                    <strong>Vencimiento:</strong> <?= $v['ven_fecha_vencimiento'] ? date('d/m/Y', strtotime($v['ven_fecha_vencimiento'])) : 'N/A' ?>
                                </div>
                            </div>
                            <?php if (!empty($v['observaciones'])): ?>
                                <div style="margin-top: 10px;">
                                    <strong>Observaciones:</strong> <?= htmlspecialchars($v['observaciones']) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Detalles de la Venta -->
                        <table>
                            <thead>
                                <tr>
                                    <th width="5%">#</th>
                                    <th width="10%">Código</th>
                                    <th width="25%">Artículo</th>
                                    <th width="8%" class="text-center">Cantidad</th>
                                    <th width="12%" class="text-right">Precio Unit.</th>
                                    <th width="10%" class="text-right">Descuento</th>
                                    <th width="10%" class="text-right">Subtotal</th>
                                    <th width="10%" class="text-right">IVA</th>
                                    <th width="10%" class="text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                    <?php endif; ?>
                    
                    <tr>
                        <td class="text-center"><?= $v['ven_det_cod'] ?></td>
                        <td class="text-center"><?= $v['ven_det_cod'] ?></td>
                        <td class="articulo-col"><?= htmlspecialchars($v['art_descri']) ?></td>
                        <td class="text-center"><?= number_format($v['cantidad'], 2, ',', '.') ?></td>
                        <td class="text-right monto-col">Gs. <?= number_format($v['precio_unitario'], 0, ',', '.') ?></td>
                        <td class="text-right"><?= number_format($v['descuento'], 0, ',', '.') ?>%</td>
                        <td class="text-right monto-col">Gs. <?= number_format($v['subtotal'], 0, ',', '.') ?></td>
                        <td class="text-right iva-col">Gs. <?= number_format($v['iva'], 0, ',', '.') ?></td>
                        <td class="text-right total-col">Gs. <?= number_format($v['total_detalle'], 0, ',', '.') ?></td>
                    </tr>
                    
                    <!-- Mostrar total de la venta cuando cambia al siguiente o es el último -->
                    <?php 
                    $siguiente_venta = isset($ventas[$index + 1]) ? $ventas[$index + 1]['ven_cod'] : null;
                    if ($siguiente_venta != $v['ven_cod']):
                    ?>
                                <tr class="total-venta">
                                    <td colspan="6" class="text-right text-bold">TOTAL DE LA VENTA:</td>
                                    <td class="text-right text-bold">Gs. <?= number_format($v['subtotal_general'], 0, ',', '.') ?></td>
                                    <td class="text-right text-bold">Gs. <?= number_format($v['iva_general'], 0, ',', '.') ?></td>
                                    <td class="text-right text-bold">Gs. <?= number_format($v['total_general'], 0, ',', '.') ?></td>
                                </tr>
                            </tbody>
                        </table>
                        <div style="height: 20px;"></div> <!-- Espacio entre ventas -->
                    <?php endif; ?>
                    
                <?php endforeach; ?>

            <?php elseif ($tipo_reporte == 'resumen'): ?>
                <!-- REPORTE RESUMIDO -->
                <table>
                    <thead>
                        <tr>
                            <th width="8%">Venta</th>
                            <th width="10%">Fecha</th>
                            <th width="15%">Cliente</th>
                            <th width="15%">Vendedor</th>
                            <th width="12%">Sucursal</th>
                            <th width="12%">Comprobante</th>
                            <th width="10%" class="text-right">Subtotal</th>
                            <th width="10%" class="text-right">IVA</th>
                            <th width="8%" class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $ventas_resumen = [];
                        foreach ($ventas as $v) {
                            if (!isset($ventas_resumen[$v['ven_cod']])) {
                                $ventas_resumen[$v['ven_cod']] = $v;
                            }
                        }
                        ?>
                        <?php foreach ($ventas_resumen as $v): ?>
                            <tr>
                                <td class="text-center"><strong><?= $v['ven_cod'] ?></strong></td>
                                <td class="text-center"><?= date('d/m/Y', strtotime($v['ven_fecha'])) ?></td>
                                <td class="cliente-col"><?= htmlspecialchars($v['cliente']) ?></td>
                                <td><?= htmlspecialchars($v['empleado']) ?></td>
                                <td class="text-center"><?= $v['suc_descri'] ?></td>
                                <td class="text-center">
                                    <?= $v['tipo_comprobante'] ?><br>
                                    <small>N°: <?= $v['nro_comprobante'] ?></small>
                                </td>
                                <td class="text-right monto-col">Gs. <?= number_format($v['subtotal_general'], 0, ',', '.') ?></td>
                                <td class="text-right iva-col">Gs. <?= number_format($v['iva_general'], 0, ',', '.') ?></td>
                                <td class="text-right total-col"><strong>Gs. <?= number_format($v['total_general'], 0, ',', '.') ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="total-general">
                            <td colspan="6" class="text-right text-bold">TOTALES GENERALES:</td>
                            <td class="text-right">Gs. <?= number_format($total_subtotal, 0, ',', '.') ?></td>
                            <td class="text-right">Gs. <?= number_format($total_iva, 0, ',', '.') ?></td>
                            <td class="text-right">Gs. <?= number_format($total_general, 0, ',', '.') ?></td>
                        </tr>
                    </tbody>
                </table>

            <?php else: ?>
                <!-- REPORTE POR PRODUCTO -->
                <table>
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th width="35%">Producto</th>
                            <th width="12%" class="text-center">Cantidad Total</th>
                            <th width="12%" class="text-right">Precio Promedio</th>
                            <th width="12%" class="text-right">Subtotal</th>
                            <th width="12%" class="text-right">IVA</th>
                            <th width="12%" class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $productos_totales = [];
                        foreach ($ventas as $v) {
                            $producto = $v['art_descri'];
                            if (!isset($productos_totales[$producto])) {
                                $productos_totales[$producto] = [
                                    'cantidad' => 0,
                                    'subtotal' => 0,
                                    'iva' => 0,
                                    'total' => 0,
                                    'precio_promedio' => 0
                                ];
                            }
                            $productos_totales[$producto]['cantidad'] += $v['cantidad'];
                            $productos_totales[$producto]['subtotal'] += $v['subtotal'];
                            $productos_totales[$producto]['iva'] += $v['iva'];
                            $productos_totales[$producto]['total'] += $v['total_detalle'];
                        }
                        
                        // Calcular precios promedios
                        foreach ($productos_totales as $producto => $datos) {
                            if ($datos['cantidad'] > 0) {
                                $productos_totales[$producto]['precio_promedio'] = $datos['subtotal'] / $datos['cantidad'];
                            }
                        }
                        ?>
                        <?php $index = 1; ?>
                        <?php foreach ($productos_totales as $producto => $datos): ?>
                            <tr>
                                <td class="text-center"><?= $index++ ?></td>
                                <td class="articulo-col"><?= htmlspecialchars($producto) ?></td>
                                <td class="text-center"><strong><?= number_format($datos['cantidad'], 2, ',', '.') ?></strong></td>
                                <td class="text-right monto-col">Gs. <?= number_format($datos['precio_promedio'], 0, ',', '.') ?></td>
                                <td class="text-right monto-col">Gs. <?= number_format($datos['subtotal'], 0, ',', '.') ?></td>
                                <td class="text-right iva-col">Gs. <?= number_format($datos['iva'], 0, ',', '.') ?></td>
                                <td class="text-right total-col"><strong>Gs. <?= number_format($datos['total'], 0, ',', '.') ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="total-general">
                            <td colspan="2" class="text-right text-bold">TOTALES:</td>
                            <td class="text-center text-bold"><?= number_format(array_sum(array_column($productos_totales, 'cantidad')), 2, ',', '.') ?></td>
                            <td class="text-right">-</td>
                            <td class="text-right">Gs. <?= number_format($total_subtotal, 0, ',', '.') ?></td>
                            <td class="text-right">Gs. <?= number_format($total_iva, 0, ',', '.') ?></td>
                            <td class="text-right">Gs. <?= number_format($total_general, 0, ',', '.') ?></td>
                        </tr>
                    </tbody>
                </table>
            <?php endif; ?>

            <!-- Distribución por Producto -->
            <?php if (!empty($productos_count) && $tipo_reporte != 'productos'): ?>
                <div style="margin-top: 30px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                    <h4 style="margin: 0 0 10px 0; color: #2c3e50;">Top 10 Productos Más Vendidos</h4>
                    <?php
                    arsort($productos_count);
                    $top_productos = array_slice($productos_count, 0, 10, true);
                    $total_unidades = array_sum($productos_count);
                    ?>
                    <?php foreach ($top_productos as $producto => $cantidad): ?>
                        <?php
                        $porcentaje = round(($cantidad / $total_unidades) * 100, 1);
                        ?>
                        <div style="margin-bottom: 6px; font-size: 12px;">
                            <span style="padding: 2px 8px; border-radius: 3px; margin-right: 10px; background: #28a745; color: white;">
                                <?= htmlspecialchars($producto) ?>
                            </span>
                            <span style="float: right; font-weight: bold;">
                                <?= number_format($cantidad, 2, ',', '.') ?> unid. (<?= $porcentaje ?>%)
                            </span>
                            <div class="grafico-barra">
                                <div class="barra-progreso" style="width: <?= $porcentaje ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Distribución por Cliente -->
            <?php if (!empty($clientes_count) && $tipo_reporte != 'productos'): ?>
                <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                    <h4 style="margin: 0 0 10px 0; color: #2c3e50;">Distribución por Cliente</h4>
                    <?php
                    arsort($clientes_count);
                    $top_clientes = array_slice($clientes_count, 0, 8, true);
                    ?>
                    <?php foreach ($top_clientes as $cliente => $count): ?>
                        <?php
                        $porcentaje = round(($count / $total_ventas) * 100, 1);
                        ?>
                        <div style="margin-bottom: 6px; font-size: 12px;">
                            <span style="padding: 2px 8px; border-radius: 3px; margin-right: 10px; background: #17a2b8; color: white;">
                                <?= htmlspecialchars($cliente) ?>
                            </span>
                            <span style="float: right; font-weight: bold;">
                                <?= $count ?> compras (<?= $porcentaje ?>%)
                            </span>
                            <div class="grafico-barra">
                                <div class="barra-progreso" style="width: <?= $porcentaje ?>%; background: #17a2b8;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="no-data">
                <h4>No se encontraron ventas</h4>
                <p>No hay ventas que coincidan con los filtros seleccionados</p>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Sistema de Gestión Comercial - Generado el <?= date('d/m/Y \a \l\a\s H:i:s') ?></p>
        </div>
    </div>

    <!-- Botones de acción (solo en pantalla) -->
    <div class="no-print" style="text-align: center; margin-top: 30px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            🖨️ Imprimir
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #95a5a6; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            ❌ Cerrar
        </button>
    </div>
</body>
</html>