<?php
session_start();
require 'clases/conexion.php';

$desde = $_GET['fecha_desde'] ?? '';
$hasta = $_GET['fecha_hasta'] ?? '';
$banco = $_GET['banco'] ?? '';
$sucursal = $_GET['sucursal'] ?? '';
$usuario = $_GET['usuario'] ?? '';
$caja = $_GET['caja'] ?? '';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Construir la consulta base
$sql = "SELECT 
            rd.rec_cod,
            rd.fecha,
            rd.monto_efectivo,
            rd.monto_cheques,
            rd.monto_tarjetas,
            rd.total_depositar,
            rd.nro_comprobante,
            rd.observaciones,
            b.nombre as banco_nombre,
            s.suc_descri,
            u.usu_nick,
            c.id_caja,
            TO_CHAR(c.fecha, 'DD/MM/YYYY') as fecha_apertura,
            TO_CHAR(c.hora_apertura, 'HH24:MI') as hora_apertura,
            c.monto_apertura
        FROM recaudaciones_depositar rd
        LEFT JOIN bancos b ON rd.id_banco = b.id_banco
        LEFT JOIN sucursal s ON rd.id_sucursal = s.id_sucursal
        LEFT JOIN usuarios u ON rd.usu_cod = u.usu_cod
        LEFT JOIN caja_apertura_cierre c ON rd.id_caja = c.id_caja
        WHERE rd.fecha BETWEEN '$desde' AND '$hasta'";

// Aplicar filtros
if (!empty($banco)) {
    $sql .= " AND rd.id_banco = " . (int)$banco;
}

if (!empty($sucursal)) {
    $sql .= " AND rd.id_sucursal = " . (int)$sucursal;
}

if (!empty($usuario)) {
    $sql .= " AND rd.usu_cod = " . (int)$usuario;
}

if (!empty($caja)) {
    $sql .= " AND rd.id_caja = " . (int)$caja;
}

$sql .= " ORDER BY rd.fecha DESC, rd.rec_cod DESC";

// Ejecutar consulta
$recaudaciones = consultas::get_datos($sql);

// Obtener nombres para mostrar en filtros
$banco_nombre = '';
if (!empty($banco)) {
    $result = consultas::get_datos("SELECT nombre FROM bancos WHERE id_banco = " . (int)$banco);
    if ($result) {
        $banco_nombre = $result[0]['nombre'];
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
$total_recaudaciones = count($recaudaciones);
$total_efectivo = 0;
$total_cheques = 0;
$total_tarjetas = 0;
$total_depositar = 0;
$bancos_count = [];
$sucursales_count = [];
$usuarios_count = [];
$cajas_count = [];

if (!empty($recaudaciones)) {
    foreach ($recaudaciones as $rec) {
        $total_efectivo += $rec['monto_efectivo'];
        $total_cheques += $rec['monto_cheques'];
        $total_tarjetas += $rec['monto_tarjetas'];
        $total_depositar += $rec['total_depositar'];
        
        // Contar por banco, sucursal, usuario y caja
        $banco_nom = $rec['banco_nombre'] ?: 'Sin banco';
        $sucursal_nom = $rec['suc_descri'];
        $usuario_nom = $rec['usu_nick'];
        $caja_num = $rec['id_caja'];
        
        if (!isset($bancos_count[$banco_nom])) {
            $bancos_count[$banco_nom] = 0;
        }
        if (!isset($sucursales_count[$sucursal_nom])) {
            $sucursales_count[$sucursal_nom] = 0;
        }
        if (!isset($usuarios_count[$usuario_nom])) {
            $usuarios_count[$usuario_nom] = 0;
        }
        if (!isset($cajas_count[$caja_num])) {
            $cajas_count[$caja_num] = 0;
        }
        
        $bancos_count[$banco_nom]++;
        $sucursales_count[$sucursal_nom]++;
        $usuarios_count[$usuario_nom]++;
        $cajas_count[$caja_num]++;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe de Recaudaciones a Depositar</title>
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
            border-bottom: 2px solid #20c997;
        }
        .header h2 {
            color: #20c997;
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
            border-left: 4px solid #20c997;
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
            background-color: #20c997; 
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
            background-color: #20c997 !important;
            color: white;
            font-weight: bold;
            font-size: 12px;
        }
        .resumen {
            background: #d1f2eb;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border: 1px solid #a3e4d7;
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
            color: #20c997;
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
        .efectivo-col {
            background-color: #d4edda;
        }
        .cheques-col {
            background-color: #fff3cd;
        }
        .tarjetas-col {
            background-color: #d1ecf1;
        }
        .total-col {
            background-color: #20c997;
            color: white;
            font-weight: bold;
        }
        .comprobante-col {
            background-color: #e2e3e5;
        }
        .banco-col {
            max-width: 120px;
        }
        .observaciones-col {
            max-width: 150px;
        }
        .grafico-barra {
            background: #e9ecef;
            height: 6px;
            border-radius: 3px;
            margin-top: 3px;
        }
        .barra-progreso {
            background: #20c997;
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
            <h2>INFORME DE RECAUDACIONES A DEPOSITAR</h2>
            <h3>Control de Fondos y Depósitos Bancarios</h3>
        </div>

        <!-- Información de Filtros -->
        <div class="filters-info">
            <p><strong>Período:</strong> <?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?></p>
            <?php if (!empty($banco_nombre)): ?>
                <p><strong>Banco:</strong> <?= htmlspecialchars($banco_nombre) ?></p>
            <?php else: ?>
                <p><strong>Banco:</strong> Todos los bancos</p>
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
            <?php if (!empty($caja)): ?>
                <p><strong>Caja:</strong> Caja <?= $caja ?></p>
            <?php else: ?>
                <p><strong>Caja:</strong> Todas las cajas</p>
            <?php endif; ?>
            <p><strong>Fecha de generación:</strong> <?= date('d/m/Y H:i:s') ?></p>
        </div>

        <!-- Resumen -->
        <div class="resumen">
            <h4 style="margin: 0 0 15px 0; color: #0d6e5a;">Resumen General de Recaudaciones</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_recaudaciones ?></div>
                    <div class="resumen-label">Total Recaudaciones</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_efectivo, 0, ',', '.') ?></div>
                    <div class="resumen-label">Total Efectivo</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_cheques, 0, ',', '.') ?></div>
                    <div class="resumen-label">Total Cheques</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_tarjetas, 0, ',', '.') ?></div>
                    <div class="resumen-label">Total Tarjetas</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_depositar, 0, ',', '.') ?></div>
                    <div class="resumen-label">Total a Depositar</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">
                        <?= $total_depositar > 0 ? number_format(($total_efectivo / $total_depositar) * 100, 1, ',', '.') : '0' ?>%
                    </div>
                    <div class="resumen-label">% Efectivo</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">
                        <?= $total_depositar > 0 ? number_format((($total_cheques + $total_tarjetas) / $total_depositar) * 100, 1, ',', '.') : '0' ?>%
                    </div>
                    <div class="resumen-label">% Instrumentos</div>
                </div>
            </div>
        </div>

        <!-- Tabla de Recaudaciones -->
        <?php if (!empty($recaudaciones)): ?>
            <table>
                <thead>
                    <tr>
                        <th width="6%">Rec.</th>
                        <th width="8%">Fecha</th>
                        <th width="10%">Banco</th>
                        <th width="10%">Sucursal</th>
                        <th width="10%">Usuario</th>
                        <th width="8%">Caja</th>
                        <th width="12%">Comprobante</th>
                        <th width="12%" class="text-right">Efectivo</th>
                        <th width="12%" class="text-right">Cheques</th>
                        <th width="12%" class="text-right">Tarjetas</th>
                        <th width="12%" class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recaudaciones as $rec): ?>
                        <tr>
                            <td class="text-center"><strong><?= $rec['rec_cod'] ?></strong></td>
                            <td class="text-center"><?= date('d/m/Y', strtotime($rec['fecha'])) ?></td>
                            <td class="banco-col"><?= $rec['banco_nombre'] ?: '<em>Sin banco</em>' ?></td>
                            <td class="text-center"><?= $rec['suc_descri'] ?></td>
                            <td class="text-center"><?= $rec['usu_nick'] ?></td>
                            <td class="text-center"><?= $rec['id_caja'] ? 'Caja ' . $rec['id_caja'] : '<em>N/A</em>' ?></td>
                            <td class="text-center comprobante-col">
                                <?= $rec['nro_comprobante'] ?: '<em>Sin comp.</em>' ?>
                            </td>
                            <td class="text-right efectivo-col">Gs. <?= number_format($rec['monto_efectivo'], 0, ',', '.') ?></td>
                            <td class="text-right cheques-col">Gs. <?= number_format($rec['monto_cheques'], 0, ',', '.') ?></td>
                            <td class="text-right tarjetas-col">Gs. <?= number_format($rec['monto_tarjetas'], 0, ',', '.') ?></td>
                            <td class="text-right total-col">Gs. <?= number_format($rec['total_depositar'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    
                    <!-- Total General -->
                    <tr class="total-row">
                        <td colspan="7" class="text-right text-bold">TOTALES GENERALES:</td>
                        <td class="text-right">Gs. <?= number_format($total_efectivo, 0, ',', '.') ?></td>
                        <td class="text-right">Gs. <?= number_format($total_cheques, 0, ',', '.') ?></td>
                        <td class="text-right">Gs. <?= number_format($total_tarjetas, 0, ',', '.') ?></td>
                        <td class="text-right">Gs. <?= number_format($total_depositar, 0, ',', '.') ?></td>
                    </tr>
                </tbody>
            </table>

            <!-- Distribuciones -->
            <div class="distribucion-grid">
                <!-- Distribución por Forma de Pago -->
                <div class="distribucion-card">
                    <h4 style="margin: 0 0 15px 0; color: #2c3e50;">Distribución por Forma de Pago</h4>
                    <?php
                    $formas_pago = [
                        'Efectivo' => $total_efectivo,
                        'Cheques' => $total_cheques,
                        'Tarjetas' => $total_tarjetas
                    ];
                    ?>
                    <?php foreach ($formas_pago as $forma => $monto): ?>
                        <?php if ($monto > 0): ?>
                            <?php
                            $porcentaje = round(($monto / $total_depositar) * 100, 1);
                            ?>
                            <div style="margin-bottom: 10px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                    <span style="font-weight: bold;"><?= $forma ?></span>
                                    <span style="font-weight: bold;">
                                        Gs. <?= number_format($monto, 0, ',', '.') ?> (<?= $porcentaje ?>%)
                                    </span>
                                </div>
                                <div class="grafico-barra">
                                    <div class="barra-progreso" style="width: <?= $porcentaje ?>%;"></div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <!-- Distribución por Banco -->
                <?php if (!empty($bancos_count)): ?>
                    <div class="distribucion-card">
                        <h4 style="margin: 0 0 15px 0; color: #2c3e50;">Distribución por Banco</h4>
                        <?php foreach ($bancos_count as $banco_nom => $count): ?>
                            <?php
                            $porcentaje = round(($count / $total_recaudaciones) * 100, 1);
                            ?>
                            <div style="margin-bottom: 10px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                    <span style="font-weight: bold;"><?= htmlspecialchars($banco_nom) ?></span>
                                    <span style="font-weight: bold;">
                                        <?= $count ?> rec. (<?= $porcentaje ?>%)
                                    </span>
                                </div>
                                <div class="grafico-barra">
                                    <div class="barra-progreso" style="width: <?= $porcentaje ?>%; background: #17a2b8;"></div>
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
                            $porcentaje = round(($count / $total_recaudaciones) * 100, 1);
                            ?>
                            <div style="margin-bottom: 10px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                    <span style="font-weight: bold;"><?= htmlspecialchars($sucursal_nom) ?></span>
                                    <span style="font-weight: bold;">
                                        <?= $count ?> rec. (<?= $porcentaje ?>%)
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

            <!-- Resumen de Eficiencia -->
            <div style="margin-top: 30px; padding: 20px; background: linear-gradient(135deg, #20c997, #3dd4ab); color: white; border-radius: 10px;">
                <h4 style="margin: 0 0 15px 0; text-align: center;">Resumen de Eficiencia de Depósitos</h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; text-align: center;">
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            <?= number_format(($total_efectivo / $total_depositar) * 100, 1, ',', '.') ?>%
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">Efectivo</div>
                    </div>
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            <?= number_format(($total_cheques / $total_depositar) * 100, 1, ',', '.') ?>%
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">Cheques</div>
                    </div>
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            <?= number_format(($total_tarjetas / $total_depositar) * 100, 1, ',', '.') ?>%
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">Tarjetas</div>
                    </div>
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            <?= $total_recaudaciones ?>
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">Total Depósitos</div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="no-data">
                <h4>No se encontraron recaudaciones para depositar</h4>
                <p>No hay recaudaciones que coincidan con los filtros seleccionados</p>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Sistema de Gestión de Tesorería - Generado el <?= date('d/m/Y \a \l\a\s H:i:s') ?></p>
        </div>
    </div>

    <!-- Botones de acción (solo en pantalla) -->
    <div class="no-print" style="text-align: center; margin-top: 30px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #20c997; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            🖨️ Imprimir
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #95a5a6; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            ❌ Cerrar
        </button>
    </div>
</body>
</html>