<?php
session_start();
require 'clases/conexion.php';

$desde = $_GET['fecha_desde'] ?? '';
$hasta = $_GET['fecha_hasta'] ?? '';
$cliente = $_GET['cliente'] ?? '';
$tipo_comprobante = $_GET['tipo_comprobante'] ?? '';
$sucursal = $_GET['sucursal'] ?? '';
$usuario = $_GET['usuario'] ?? '';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Construir la consulta base
$sql = "SELECT * FROM v_libro_ventas 
        WHERE fecha BETWEEN '$desde' AND '$hasta'";

// Aplicar filtros
if (!empty($cliente)) {
    $sql .= " AND cliente LIKE '%" . consultas::get_datos("SELECT CONCAT(cli_nombre, ' ', cli_apellido) as nombre_completo FROM clientes WHERE cli_cod = " . (int)$cliente)[0]['nombre_completo'] . "%'";
}

if (!empty($tipo_comprobante)) {
    $sql .= " AND tipo_comprobante = (SELECT descripcion FROM tipos_comprobante WHERE id_tipo = " . (int)$tipo_comprobante . ")";
}

if (!empty($sucursal)) {
    $sql .= " AND sucursal = (SELECT suc_descri FROM sucursal WHERE id_sucursal = " . (int)$sucursal . ")";
}

if (!empty($usuario)) {
    $sql .= " AND usu_nick = (SELECT usu_nick FROM usuarios WHERE usu_cod = " . (int)$usuario . ")";
}

$sql .= " ORDER BY fecha DESC, lv_cod DESC";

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

$tipo_comprobante_nombre = '';
if (!empty($tipo_comprobante)) {
    $result = consultas::get_datos("SELECT descripcion FROM tipos_comprobante WHERE id_tipo = " . (int)$tipo_comprobante);
    if ($result) {
        $tipo_comprobante_nombre = $result[0]['descripcion'];
    }
}

$sucursal_nombre = '';
if (!empty($sucursal)) {
    $result = consultas::get_datos("SELECT suc_descri FROM sucursal WHERE id_sucursal = " . (int)$sucursal);
    if ($result) {
        $sucursal_nombre = $result[0]['suc_descri'];
    }
}

$usuario_nombre = '';
if (!empty($usuario)) {
    $result = consultas::get_datos("SELECT usu_nick FROM usuarios WHERE usu_cod = " . (int)$usuario);
    if ($result) {
        $usuario_nombre = $result[0]['usu_nick'];
    }
}

// Calcular totales
$total_registros = count($ventas);
$total_subtotal = 0;
$total_iva_5 = 0;
$total_iva_10 = 0;
$total_exento = 0;
$total_general = 0;
$clientes_count = [];
$comprobantes_count = [];
$sucursales_count = [];
$usuarios_count = [];

if (!empty($ventas)) {
    foreach ($ventas as $v) {
        $total_subtotal += $v['subtotal'];
        $total_iva_5 += $v['iva_5'];
        $total_iva_10 += $v['iva_10'];
        $total_exento += $v['exento'];
        $total_general += $v['total'];
        
        // Contar por cliente, comprobante, sucursal y usuario
        $cliente_nom = $v['cliente'];
        $comprobante_nom = $v['tipo_comprobante'];
        $sucursal_nom = $v['sucursal'];
        $usuario_nom = $v['usu_nick'];
        
        if (!isset($clientes_count[$cliente_nom])) {
            $clientes_count[$cliente_nom] = 0;
        }
        if (!isset($comprobantes_count[$comprobante_nom])) {
            $comprobantes_count[$comprobante_nom] = 0;
        }
        if (!isset($sucursales_count[$sucursal_nom])) {
            $sucursales_count[$sucursal_nom] = 0;
        }
        if (!isset($usuarios_count[$usuario_nom])) {
            $usuarios_count[$usuario_nom] = 0;
        }
        
        $clientes_count[$cliente_nom]++;
        $comprobantes_count[$comprobante_nom]++;
        $sucursales_count[$sucursal_nom]++;
        $usuarios_count[$usuario_nom]++;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Libro de Ventas</title>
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
            border-bottom: 2px solid #e74c3c;
        }
        .header h2 {
            color: #e74c3c;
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
            border-left: 4px solid #e74c3c;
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
            background-color: #e74c3c; 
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
        .total-row {
            background-color: #e74c3c !important;
            color: white;
            font-weight: bold;
            font-size: 12px;
        }
        .resumen {
            background: #fadbd8;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border: 1px solid #f5b7b1;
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
            color: #e74c3c;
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
        .subtotal-col {
            background-color: #fff3cd;
        }
        .iva5-col {
            background-color: #d4edda;
        }
        .iva10-col {
            background-color: #d1ecf1;
        }
        .exento-col {
            background-color: #e2e3e5;
        }
        .total-col {
            background-color: #e74c3c;
            color: white;
            font-weight: bold;
        }
        .cliente-col {
            max-width: 120px;
        }
        .comprobante-col {
            max-width: 100px;
        }
        .grafico-barra {
            background: #e9ecef;
            height: 6px;
            border-radius: 3px;
            margin-top: 3px;
        }
        .barra-progreso {
            background: #e74c3c;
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
        .distribucion-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .distribucion-card {
            background: white;
            padding: 15px;
            border-radius: 5px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .iva-summary {
            background: linear-gradient(135deg, #e74c3c, #ec7063);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }
        @media print {
            body { margin: 10px; font-size: 12px; }
            .no-print { display: none; }
            .resumen-grid { grid-template-columns: repeat(5, 1fr); }
            table { font-size: 9px; }
            th, td { padding: 5px 3px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Encabezado -->
        <div class="header">
            <h2>LIBRO DE VENTAS</h2>
            <h3>Registro Contable y Fiscal</h3>
        </div>

        <!-- Información de Filtros -->
        <div class="filters-info">
            <p><strong>Período:</strong> <?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?></p>
            <?php if (!empty($cliente_nombre)): ?>
                <p><strong>Cliente:</strong> <?= htmlspecialchars($cliente_nombre) ?></p>
            <?php else: ?>
                <p><strong>Cliente:</strong> Todos los clientes</p>
            <?php endif; ?>
            <?php if (!empty($tipo_comprobante_nombre)): ?>
                <p><strong>Tipo Comprobante:</strong> <?= htmlspecialchars($tipo_comprobante_nombre) ?></p>
            <?php else: ?>
                <p><strong>Tipo Comprobante:</strong> Todos los tipos</p>
            <?php endif; ?>
            <?php if (!empty($sucursal_nombre)): ?>
                <p><strong>Sucursal:</strong> <?= htmlspecialchars($sucursal_nombre) ?></p>
            <?php else: ?>
                <p><strong>Sucursal:</strong> Todas las sucursales</p>
            <?php endif; ?>
            <?php if (!empty($usuario_nombre)): ?>
                <p><strong>Usuario:</strong> <?= htmlspecialchars($usuario_nombre) ?></p>
            <?php else: ?>
                <p><strong>Usuario:</strong> Todos los usuarios</p>
            <?php endif; ?>
            <p><strong>Fecha de generación:</strong> <?= date('d/m/Y H:i:s') ?></p>
        </div>

        <!-- Resumen -->
        <div class="resumen">
            <h4 style="margin: 0 0 15px 0; color: #78281f;">Resumen General del Libro de Ventas</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_registros ?></div>
                    <div class="resumen-label">Total Registros</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_subtotal, 0, ',', '.') ?></div>
                    <div class="resumen-label">Subtotal</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_iva_5, 0, ',', '.') ?></div>
                    <div class="resumen-label">IVA 5%</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_iva_10, 0, ',', '.') ?></div>
                    <div class="resumen-label">IVA 10%</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_exento, 0, ',', '.') ?></div>
                    <div class="resumen-label">Exento</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_general, 0, ',', '.') ?></div>
                    <div class="resumen-label">Total General</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_iva_5 + $total_iva_10, 0, ',', '.') ?></div>
                    <div class="resumen-label">IVA Total</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">
                        <?= $total_general > 0 ? number_format((($total_iva_5 + $total_iva_10) / $total_general) * 100, 1, ',', '.') : '0' ?>%
                    </div>
                    <div class="resumen-label">% IVA</div>
                </div>
            </div>
        </div>

        <!-- Tabla de Libro de Ventas -->
        <?php if (!empty($ventas)): ?>
            <table>
                <thead>
                    <tr>
                        <th width="5%">Libro</th>
                        <th width="5%">Venta</th>
                        <th width="8%">Fecha</th>
                        <th width="15%">Cliente</th>
                        <th width="10%">Comprobante</th>
                        <th width="8%">Número</th>
                        <th width="8%">Sucursal</th>
                        <th width="8%">Usuario</th>
                        <th width="10%" class="text-right">Subtotal</th>
                        <th width="8%" class="text-right">IVA 5%</th>
                        <th width="8%" class="text-right">IVA 10%</th>
                        <th width="8%" class="text-right">Exento</th>
                        <th width="9%" class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ventas as $v): ?>
                        <tr>
                            <td class="text-center"><strong><?= $v['lv_cod'] ?></strong></td>
                            <td class="text-center"><?= $v['ven_cod'] ?></td>
                            <td class="text-center"><?= date('d/m/Y', strtotime($v['fecha'])) ?></td>
                            <td class="cliente-col"><?= htmlspecialchars($v['cliente']) ?></td>
                            <td class="comprobante-col"><?= $v['tipo_comprobante'] ?></td>
                            <td class="text-center"><?= $v['nro_comprobante'] ?></td>
                            <td class="text-center"><?= $v['sucursal'] ?></td>
                            <td class="text-center"><?= $v['usu_nick'] ?></td>
                            <td class="text-right subtotal-col">Gs. <?= number_format($v['subtotal'], 0, ',', '.') ?></td>
                            <td class="text-right iva5-col">Gs. <?= number_format($v['iva_5'], 0, ',', '.') ?></td>
                            <td class="text-right iva10-col">Gs. <?= number_format($v['iva_10'], 0, ',', '.') ?></td>
                            <td class="text-right exento-col">Gs. <?= number_format($v['exento'], 0, ',', '.') ?></td>
                            <td class="text-right total-col">Gs. <?= number_format($v['total'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    
                    <!-- Total General -->
                    <tr class="total-row">
                        <td colspan="8" class="text-right text-bold">TOTALES GENERALES:</td>
                        <td class="text-right">Gs. <?= number_format($total_subtotal, 0, ',', '.') ?></td>
                        <td class="text-right">Gs. <?= number_format($total_iva_5, 0, ',', '.') ?></td>
                        <td class="text-right">Gs. <?= number_format($total_iva_10, 0, ',', '.') ?></td>
                        <td class="text-right">Gs. <?= number_format($total_exento, 0, ',', '.') ?></td>
                        <td class="text-right">Gs. <?= number_format($total_general, 0, ',', '.') ?></td>
                    </tr>
                </tbody>
            </table>

            <!-- Distribuciones -->
            <div class="distribucion-grid">
                <!-- Distribución por Tipo de Comprobante -->
                <?php if (!empty($comprobantes_count)): ?>
                    <div class="distribucion-card">
                        <h4 style="margin: 0 0 15px 0; color: #2c3e50;">Distribución por Tipo de Comprobante</h4>
                        <?php foreach ($comprobantes_count as $comprobante_nom => $count): ?>
                            <?php
                            $porcentaje = round(($count / $total_registros) * 100, 1);
                            ?>
                            <div style="margin-bottom: 10px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                    <span style="font-weight: bold;"><?= htmlspecialchars($comprobante_nom) ?></span>
                                    <span style="font-weight: bold;">
                                        <?= $count ?> reg. (<?= $porcentaje ?>%)
                                    </span>
                                </div>
                                <div class="grafico-barra">
                                    <div class="barra-progreso" style="width: <?= $porcentaje ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Distribución por Cliente -->
                <?php if (!empty($clientes_count)): ?>
                    <div class="distribucion-card">
                        <h4 style="margin: 0 0 15px 0; color: #2c3e50;">Top 10 Clientes</h4>
                        <?php
                        arsort($clientes_count);
                        $top_clientes = array_slice($clientes_count, 0, 10, true);
                        ?>
                        <?php foreach ($top_clientes as $cliente_nom => $count): ?>
                            <?php
                            $porcentaje = round(($count / $total_registros) * 100, 1);
                            ?>
                            <div style="margin-bottom: 10px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                    <span style="font-weight: bold;"><?= htmlspecialchars($cliente_nom) ?></span>
                                    <span style="font-weight: bold;">
                                        <?= $count ?> compras (<?= $porcentaje ?>%)
                                    </span>
                                </div>
                                <div class="grafico-barra">
                                    <div class="barra-progreso" style="width: <?= $porcentaje ?>%; background: #3498db;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Distribución por Sucursal -->
                <?php if (!empty($sucursales_count)): ?>
                    <div class="distribucion-card">
                        <h4 style="margin: 0 0 15px 0; color: #2c3e50;">Distribución por Sucursal</h4>
                        <?php foreach ($sucursales_count as $sucursal_nom => $count): ?>
                            <?php
                            $porcentaje = round(($count / $total_registros) * 100, 1);
                            ?>
                            <div style="margin-bottom: 10px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                    <span style="font-weight: bold;"><?= htmlspecialchars($sucursal_nom) ?></span>
                                    <span style="font-weight: bold;">
                                        <?= $count ?> reg. (<?= $porcentaje ?>%)
                                    </span>
                                </div>
                                <div class="grafico-barra">
                                    <div class="barra-progreso" style="width: <?= $porcentaje ?>%; background: #28a745;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Resumen de IVA -->
            <div class="iva-summary">
                <h4 style="margin: 0 0 15px 0; text-align: center;">Resumen de Impuestos</h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; text-align: center;">
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            Gs. <?= number_format($total_iva_5, 0, ',', '.') ?>
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">IVA 5%</div>
                    </div>
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            Gs. <?= number_format($total_iva_10, 0, ',', '.') ?>
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">IVA 10%</div>
                    </div>
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            Gs. <?= number_format($total_iva_5 + $total_iva_10, 0, ',', '.') ?>
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">IVA Total</div>
                    </div>
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            <?= number_format((($total_iva_5 + $total_iva_10) / $total_general) * 100, 1, ',', '.') ?>%
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">% IVA sobre Total</div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="no-data">
                <h4>No se encontraron registros en el libro de ventas</h4>
                <p>No hay registros que coincidan con los filtros seleccionados</p>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Libro de Ventas - Sistema de Gestión Contable - Generado el <?= date('d/m/Y \a \l\a\s H:i:s') ?></p>
        </div>
    </div>

    <!-- Botones de acción (solo en pantalla) -->
    <div class="no-print" style="text-align: center; margin-top: 30px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #e74c3c; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            🖨️ Imprimir
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #95a5a6; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            ❌ Cerrar
        </button>
    </div>
</body>
</html>