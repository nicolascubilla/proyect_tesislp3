<?php
session_start();
require 'clases/conexion.php';

$desde    = $_GET['fecha_desde'] ?? '';
$hasta    = $_GET['fecha_hasta'] ?? '';
$estado   = $_GET['estado'] ?? '';
$sucursal = $_GET['sucursal'] ?? '';

if (empty($desde) || empty($hasta)) {
    die("Debe indicar las fechas");
}

$sql = "SELECT * FROM v_informe_cuentas_a_pagar
        WHERE fecha_vencimiento::date BETWEEN '$desde' AND '$hasta'";

if (!empty($estado)) {
    $sql .= " AND estado_pago = '".pg_escape_string($estado)."'";
}

if (!empty($sucursal)) {
    $sql .= " AND id_sucursal = ".(int)$sucursal;
}

$sql .= " ORDER BY fecha_vencimiento, proveedor, nro_cuota";

$datos = consultas::get_datos($sql);

// Nombre de sucursal para mostrar
$sucursal_nombre = 'Todas las sucursales';
if (!empty($sucursal)) {
    $res = consultas::get_datos("SELECT suc_descri FROM sucursal WHERE id_sucursal = ".(int)$sucursal);
    if ($res) $sucursal_nombre = $res[0]['suc_descri'];
}

// Calcular totales
$total_saldo = 0;
$total_cuotas = 0;
$total_vencido = 0;
$total_por_vencer = 0;
$proveedores_count = 0;
$facturas_count = 0;

if (!empty($datos)) {
    $total_saldo = array_sum(array_column($datos, 'saldo_cuota'));
    $total_cuotas = array_sum(array_column($datos, 'monto_cuota'));
    $proveedores_count = count(array_unique(array_column($datos, 'proveedor')));
    $facturas_count = count(array_unique(array_column($datos, 'id_factura')));
    
    // Calcular vencidos y por vencer
    $hoy = date('Y-m-d');
    foreach ($datos as $d) {
        // Verificar si la fecha de vencimiento es válida (no 1970-01-01)
        $fecha_vencimiento = $d['fecha_vencimiento'];
        $fecha_valida = ($fecha_vencimiento != '1970-01-01' && $fecha_vencimiento > '2000-01-01');
        
        if ($fecha_valida && $fecha_vencimiento < $hoy && $d['estado_pago'] == 'PENDIENTE') {
            $total_vencido += $d['saldo_cuota'];
        } elseif ($d['estado_pago'] == 'PENDIENTE') {
            $total_por_vencer += $d['saldo_cuota'];
        }
    }
}

// Calcular distribución por estado
$estados_count = [];
$proveedores_totales = [];
if (!empty($datos)) {
    foreach ($datos as $d) {
        $estado = $d['estado_pago'];
        $proveedor = $d['proveedor'];
        
        if (!isset($estados_count[$estado])) {
            $estados_count[$estado] = 0;
        }
        $estados_count[$estado]++;
        
        if (!isset($proveedores_totales[$proveedor])) {
            $proveedores_totales[$proveedor] = 0;
        }
        $proveedores_totales[$proveedor] += $d['saldo_cuota'];
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Informe Cuentas a Pagar - <?= date('m/Y', strtotime($desde)) ?></title>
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
.estado-pagado {
    background-color: #d4edda;
    color: #155724;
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
.estado-vencido {
    background-color: #f8d7da;
    color: #721c24;
    padding: 4px 10px;
    border-radius: 15px;
    font-size: 10px;
    font-weight: 600;
}
.vencido {
    background-color: #f8d7da !important;
}
.por-vencer {
    background-color: #fff3cd !important;
}
.saldo-col {
    color: #e74c3c;
    font-weight: 700;
}
.monto-col {
    color: #3498db;
    font-weight: 600;
}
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
.badge {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 10px;
    font-size: 9px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.badge-primary { background: #3498db; color: white; }
.badge-warning { background: #f39c12; color: white; }
.badge-danger { background: #e74c3c; color: white; }
.badge-secondary { background: #95a5a6; color: white; }
.fecha-invalida {
    color: #95a5a6;
    font-style: italic;
}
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
        <h2>INFORME DE CUENTAS A PAGAR</h2>
        <h3>Gestión de Obligaciones con Proveedores</h3>
    </div>

    <!-- Información de Filtros -->
    <div class="filters-info">
        <div class="filters-grid">
            <div class="filter-item">
                <strong>Período de Vencimiento</strong>
                <?= date('d/m/Y', strtotime($desde)) ?> - <?= date('d/m/Y', strtotime($hasta)) ?>
            </div>
            <div class="filter-item">
                <strong>Sucursal</strong>
                <?= htmlspecialchars($sucursal_nombre) ?>
            </div>
            <?php if (!empty($estado)): ?>
            <div class="filter-item">
                <strong>Estado</strong>
                <?= htmlspecialchars($estado) ?>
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
        <h4 style="margin: 0 0 15px 0; color: #2c3e50; font-size: 16px;">💰 Resumen Financiero</h4>
        <div class="resumen-grid">
            <div class="resumen-item">
                <div class="resumen-valor">$<?= number_format($total_saldo, 0, ',', '.') ?></div>
                <div class="resumen-label">Saldo Total</div>
            </div>
            <div class="resumen-item">
                <div class="resumen-valor" style="color: #e74c3c;">$<?= number_format($total_vencido, 0, ',', '.') ?></div>
                <div class="resumen-label">Vencido</div>
            </div>
            <div class="resumen-item">
                <div class="resumen-valor" style="color: #f39c12;">$<?= number_format($total_por_vencer, 0, ',', '.') ?></div>
                <div class="resumen-label">Por Vencer</div>
            </div>
            <div class="resumen-item">
                <div class="resumen-valor"><?= count($datos) ?></div>
                <div class="resumen-label">Total Cuotas</div>
            </div>
            <div class="resumen-item">
                <div class="resumen-valor"><?= $facturas_count ?></div>
                <div class="resumen-label">Facturas</div>
            </div>
            <div class="resumen-item">
                <div class="resumen-valor"><?= $proveedores_count ?></div>
                <div class="resumen-label">Proveedores</div>
            </div>
        </div>
    </div>

    <!-- Detalle de Cuentas a Pagar -->
    <?php if (!empty($datos)): ?>
        <table>
            <thead>
                <tr>
                    <th width="4%">#</th>
                    <th width="8%">Factura</th>
                    <th width="15%">Proveedor</th>
                    <th width="7%">Emisión</th>
                    <th width="5%">Cuota</th>
                    <th width="10%">Monto Cuota</th>
                    <th width="10%">Saldo Pendiente</th>
                    <th width="8%">Vencimiento</th>
                    <th width="8%">Días</th>
                    <th width="8%">Estado</th>
                    <th width="10%">Método Pago</th>
                    <th width="7%">Sucursal</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($datos as $index => $d): ?>
                <?php
                // Determinar si la fecha de vencimiento es válida
                $fecha_vencimiento = $d['fecha_vencimiento'];
                $fecha_valida = ($fecha_vencimiento != '1970-01-01' && $fecha_vencimiento > '2000-01-01');
                
                // Determinar clase de estado y vencimiento
                $clase_estado = 'estado-pendiente';
                $clase_fila = '';
                $dias_restantes = '';
                $badge_tipo = 'badge-secondary';
                $texto_dias = 'N/D';
                
                $hoy = date('Y-m-d');
                
                if ($d['estado_pago'] == 'PAGADO') {
                    $clase_estado = 'estado-pagado';
                    $texto_dias = '-';
                } elseif ($fecha_valida) {
                    if ($fecha_vencimiento < $hoy && $d['estado_pago'] == 'PENDIENTE') {
                        $clase_estado = 'estado-vencido';
                        $clase_fila = 'vencido';
                        $dias_restantes = abs(floor((strtotime($fecha_vencimiento) - strtotime($hoy)) / (60 * 60 * 24)));
                        $texto_dias = "+" . $dias_restantes;
                        $badge_tipo = 'badge-danger';
                    } elseif ($d['estado_pago'] == 'PENDIENTE') {
                        $dias_restantes = floor((strtotime($fecha_vencimiento) - strtotime($hoy)) / (60 * 60 * 24));
                        $texto_dias = $dias_restantes;
                        if ($dias_restantes <= 7) {
                            $clase_fila = 'por-vencer';
                            $badge_tipo = 'badge-warning';
                        } else {
                            $badge_tipo = 'badge-primary';
                        }
                    }
                }
                ?>
                <tr class="<?= $clase_fila ?>">
                    <td class="text-center">
                        <span class="badge badge-primary"><?= $index + 1 ?></span>
                    </td>
                    <td class="text-center text-bold"><?= $d['id_factura'] ?></td>
                    <td><?= htmlspecialchars($d['proveedor']) ?></td>
                    <td class="text-center"><?= date('d/m/Y', strtotime($d['fecha_emision'])) ?></td>
                    <td class="text-center">
                        <span class="badge badge-warning"><?= $d['nro_cuota'] ?></span>
                    </td>
                    <td class="text-right monto-col">$<?= number_format($d['monto_cuota'], 0, ',', '.') ?></td>
                    <td class="text-right saldo-col">$<?= number_format($d['saldo_cuota'], 0, ',', '.') ?></td>
                    <td class="text-center <?= !$fecha_valida ? 'fecha-invalida' : '' ?>">
                        <?php if ($fecha_valida): ?>
                            <?= date('d/m/Y', strtotime($fecha_vencimiento)) ?>
                        <?php else: ?>
                            No definida
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <?php if ($d['estado_pago'] != 'PAGADO'): ?>
                            <span class="badge <?= $badge_tipo ?>"><?= $texto_dias ?></span>
                        <?php else: ?>
                            <span style="font-size: 9px; color: #7f8c8d;">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <span class="<?= $clase_estado ?>"><?= $d['estado_pago'] ?></span>
                    </td>
                    <td><?= htmlspecialchars($d['metodo_pago']) ?></td>
                    <td class="text-center"><?= htmlspecialchars($d['sucursal_descripcion']) ?></td>
                </tr>
            <?php endforeach; ?>
            
            <!-- Totales Generales -->
            <tr class="total-row">
                <td colspan="5" class="text-right text-bold">TOTALES GENERALES:</td>
                <td class="text-right text-bold">$<?= number_format($total_cuotas, 0, ',', '.') ?></td>
                <td class="text-right text-bold">$<?= number_format($total_saldo, 0, ',', '.') ?></td>
                <td colspan="5"></td>
            </tr>
            </tbody>
        </table>

        <!-- Estadísticas Adicionales -->
        <div class="stats-grid">
            <!-- Distribución por Estado -->
            <div class="stat-card">
                <h4>📊 Distribución por Estado</h4>
                <?php foreach ($estados_count as $estado_nombre => $count): ?>
                    <?php $porcentaje = round(($count / count($datos)) * 100, 1); ?>
                    <div style="margin-bottom: 8px; font-size: 11px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 3px;">
                            <span><?= htmlspecialchars($estado_nombre) ?></span>
                            <span><?= $count ?> (<?= $porcentaje ?>%)</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?= $porcentaje ?>%; 
                                background: <?= $estado_nombre == 'PAGADO' ? '#27ae60' : 
                                           ($estado_nombre == 'PENDIENTE' ? '#f39c12' : '#e74c3c') ?>;">
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Top Proveedores -->
            <div class="stat-card">
                <h4>🏢 Top Proveedores</h4>
                <?php 
                arsort($proveedores_totales);
                $top_proveedores = array_slice($proveedores_totales, 0, 5, true);
                ?>
                <?php foreach ($top_proveedores as $proveedor => $saldo): ?>
                    <div style="margin-bottom: 8px; font-size: 11px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 3px;">
                            <span title="<?= htmlspecialchars($proveedor) ?>">
                                <?= mb_strimwidth(htmlspecialchars($proveedor), 0, 20, '...') ?>
                            </span>
                            <span class="saldo-col">$<?= number_format($saldo, 0, ',', '.') ?></span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?= $total_saldo > 0 ? round(($saldo / $total_saldo) * 100, 1) : 0 ?>%; background: #3498db;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Resumen de Vencimientos -->
            <div class="stat-card">
                <h4>📅 Resumen de Vencimientos</h4>
                <div style="margin-bottom: 10px; font-size: 11px;">
                    <div style="display: flex; justify-content: space-between;">
                        <span>Vencido:</span>
                        <span style="color: #e74c3c; font-weight: 600;">$<?= number_format($total_vencido, 0, ',', '.') ?></span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?= $total_saldo > 0 ? round(($total_vencido / $total_saldo) * 100, 1) : 0 ?>%; background: #e74c3c;"></div>
                    </div>
                </div>
                <div style="margin-bottom: 10px; font-size: 11px;">
                    <div style="display: flex; justify-content: space-between;">
                        <span>Por Vencer:</span>
                        <span style="color: #f39c12; font-weight: 600;">$<?= number_format($total_por_vencer, 0, ',', '.') ?></span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?= $total_saldo > 0 ? round(($total_por_vencer / $total_saldo) * 100, 1) : 0 ?>%; background: #f39c12;"></div>
                    </div>
                </div>
                <div style="font-size: 11px;">
                    <div style="display: flex; justify-content: space-between; font-weight: 600;">
                        <span>Saldo Total:</span>
                        <span style="color: #2c3e50;">$<?= number_format($total_saldo, 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <div class="no-data">
            <h4>✅ No hay cuentas pendientes</h4>
            <p>No se encontraron cuentas a pagar que coincidan con los criterios de búsqueda</p>
        </div>
    <?php endif; ?>

    <!-- Footer -->
    <div class="footer">
        <p>Sistema de Gestión Financiera | Informe de Cuentas a Pagar generado el <?= date('d/m/Y \a \l\a\s H:i:s') ?></p>
        <p style="font-size: 10px; opacity: 0.7;">Documento para análisis de flujo de caja y gestión de proveedores</p>
    </div>
</div>

<!-- Botones de acción (solo en pantalla) -->
<div class="no-print" style="text-align: center; margin-top: 30px; padding: 20px;">
    <button onclick="window.print()" style="padding: 12px 30px; background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white; border: none; border-radius: 25px; cursor: pointer; margin: 5px; font-weight: 600; box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);">
        🖨️ Imprimir Informe
    </button>
    <button onclick="window.close()" style="padding: 12px 30px; background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%); color: white; border: none; border-radius: 25px; cursor: pointer; margin: 5px; font-weight: 600; box-shadow: 0 4px 15px rgba(149, 165, 166, 0.3);">
        ❌ Cerrar Ventana
    </button>
</div>

<script>
window.onload = function(){
    window.print();
};
</script>
</body>
</html>