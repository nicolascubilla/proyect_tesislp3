<?php
session_start();
require 'clases/conexion.php';

$desde = $_GET['fecha_desde'] ?? '';
$hasta = $_GET['fecha_hasta'] ?? '';
$usuario = $_GET['usuario'] ?? '';
$caja = $_GET['caja'] ?? '';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Construir la consulta base
$sql = "SELECT * FROM v_arqueo_caja 
        WHERE fecha BETWEEN '$desde' AND '$hasta'";

// Aplicar filtros
if (!empty($usuario)) {
    $sql .= " AND usu_cod = " . (int)$usuario;
}

if (!empty($caja)) {
    $sql .= " AND id_caja = " . (int)$caja;
}

$sql .= " ORDER BY fecha DESC, hora DESC";

// Ejecutar consulta
$arqueos = consultas::get_datos($sql);

// Obtener nombres para mostrar en filtros
$usuario_nombre = '';
if (!empty($usuario)) {
    $result = consultas::get_datos("SELECT usu_nick FROM usuarios WHERE usu_cod = " . (int)$usuario);
    if ($result) {
        $usuario_nombre = $result[0]['usu_nick'];
    }
}

// Calcular totales
$total_arqueos = count($arqueos);
$total_efectivo = 0;
$total_tarjetas = 0;
$total_cheques = 0;
$total_otros = 0;
$total_general = 0;
$total_saldo = 0;
$usuarios_count = [];
$cajas_count = [];

if (!empty($arqueos)) {
    foreach ($arqueos as $arqueo) {
        $total_efectivo += $arqueo['total_efectivo'];
        $total_tarjetas += $arqueo['total_tarjetas'];
        $total_cheques += $arqueo['total_cheques'];
        $total_otros += $arqueo['total_otros'];
        $total_general += $arqueo['total_general'];
        $total_saldo += $arqueo['saldo_total'];
        
        // Contar por usuario y caja
        $usuario_nom = $arqueo['usuario'];
        $caja_num = $arqueo['id_caja'];
        
        if (!isset($usuarios_count[$usuario_nom])) {
            $usuarios_count[$usuario_nom] = 0;
        }
        if (!isset($cajas_count[$caja_num])) {
            $cajas_count[$caja_num] = 0;
        }
        
        $usuarios_count[$usuario_nom]++;
        $cajas_count[$caja_num]++;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe de Arqueo de Caja</title>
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
            border-bottom: 2px solid #6f42c1;
        }
        .header h2 {
            color: #6f42c1;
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
            border-left: 4px solid #6f42c1;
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
            background-color: #6f42c1; 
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
        .total-row {
            background-color: #6f42c1 !important;
            color: white;
            font-weight: bold;
            font-size: 14px;
        }
        .resumen {
            background: #e2e3f3;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border: 1px solid #d1d2e6;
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
            color: #6f42c1;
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
        .efectivo-col {
            background-color: #d4edda;
        }
        .tarjetas-col {
            background-color: #d1ecf1;
        }
        .cheques-col {
            background-color: #fff3cd;
        }
        .otros-col {
            background-color: #e2e3e5;
        }
        .total-col {
            background-color: #6f42c1;
            color: white;
            font-weight: bold;
        }
        .saldo-col {
            background-color: #28a745;
            color: white;
            font-weight: bold;
        }
        .grafico-barra {
            background: #e9ecef;
            height: 8px;
            border-radius: 4px;
            margin-top: 5px;
        }
        .barra-progreso {
            background: #6f42c1;
            height: 100%;
            border-radius: 4px;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            color: #7f8c8d;
            font-size: 11px;
            border-top: 1px solid #dee2e6;
            padding-top: 10px;
        }
        .porcentaje-positivo {
            color: #28a745;
            font-weight: bold;
        }
        .porcentaje-negativo {
            color: #dc3545;
            font-weight: bold;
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
            table { font-size: 10px; }
            th, td { padding: 6px 4px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Encabezado -->
        <div class="header">
            <h2>INFORME DE ARQUEO DE CAJA</h2>
            <h3>Control de Movimientos y Saldos</h3>
        </div>

        <!-- Información de Filtros -->
        <div class="filters-info">
            <p><strong>Período:</strong> <?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?></p>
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
            <h4 style="margin: 0 0 15px 0; color: #4a3f69;">Resumen General de Arqueos</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_arqueos ?></div>
                    <div class="resumen-label">Total Arqueos</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_efectivo, 0, ',', '.') ?></div>
                    <div class="resumen-label">Total Efectivo</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_tarjetas, 0, ',', '.') ?></div>
                    <div class="resumen-label">Total Tarjetas</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_cheques, 0, ',', '.') ?></div>
                    <div class="resumen-label">Total Cheques</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_otros, 0, ',', '.') ?></div>
                    <div class="resumen-label">Total Otros</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_general, 0, ',', '.') ?></div>
                    <div class="resumen-label">Total General</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_saldo, 0, ',', '.') ?></div>
                    <div class="resumen-label">Saldo Total</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor <?= ($total_general > 0) ? 'porcentaje-positivo' : 'porcentaje-negativo' ?>">
                        <?= $total_general > 0 ? number_format(($total_saldo / $total_general) * 100, 1, ',', '.') : '0' ?>%
                    </div>
                    <div class="resumen-label">Eficiencia</div>
                </div>
            </div>
        </div>

        <!-- Tabla de Arqueos -->
        <?php if (!empty($arqueos)): ?>
            <table>
                <thead>
                    <tr>
                        <th width="8%">Arqueo</th>
                        <th width="10%">Fecha</th>
                        <th width="8%">Hora</th>
                        <th width="8%">Caja</th>
                        <th width="15%">Usuario</th>
                        <th width="12%" class="text-right">Efectivo</th>
                        <th width="12%" class="text-right">Tarjetas</th>
                        <th width="12%" class="text-right">Cheques</th>
                        <th width="12%" class="text-right">Otros</th>
                        <th width="12%" class="text-right">Saldo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($arqueos as $arqueo): ?>
                        <tr>
                            <td class="text-center"><strong><?= $arqueo['arq_cod'] ?></strong></td>
                            <td class="text-center"><?= date('d/m/Y', strtotime($arqueo['fecha'])) ?></td>
                            <td class="text-center"><?= $arqueo['hora'] ?></td>
                            <td class="text-center">Caja <?= $arqueo['id_caja'] ?></td>
                            <td class="text-center"><?= $arqueo['usuario'] ?></td>
                            <td class="text-right efectivo-col">Gs. <?= number_format($arqueo['total_efectivo'], 0, ',', '.') ?></td>
                            <td class="text-right tarjetas-col">Gs. <?= number_format($arqueo['total_tarjetas'], 0, ',', '.') ?></td>
                            <td class="text-right cheques-col">Gs. <?= number_format($arqueo['total_cheques'], 0, ',', '.') ?></td>
                            <td class="text-right otros-col">Gs. <?= number_format($arqueo['total_otros'], 0, ',', '.') ?></td>
                            <td class="text-right saldo-col">Gs. <?= number_format($arqueo['saldo_total'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    
                    <!-- Total General -->
                    <tr class="total-row">
                        <td colspan="5" class="text-right text-bold">TOTALES GENERALES:</td>
                        <td class="text-right">Gs. <?= number_format($total_efectivo, 0, ',', '.') ?></td>
                        <td class="text-right">Gs. <?= number_format($total_tarjetas, 0, ',', '.') ?></td>
                        <td class="text-right">Gs. <?= number_format($total_cheques, 0, ',', '.') ?></td>
                        <td class="text-right">Gs. <?= number_format($total_otros, 0, ',', '.') ?></td>
                        <td class="text-right">Gs. <?= number_format($total_saldo, 0, ',', '.') ?></td>
                    </tr>
                </tbody>
            </table>

            <!-- Distribución por Forma de Pago -->
            <div class="distribucion-grid">
                <div class="distribucion-card">
                    <h4 style="margin: 0 0 15px 0; color: #2c3e50;">Distribución por Forma de Pago</h4>
                    <?php
                    $total_formas_pago = $total_efectivo + $total_tarjetas + $total_cheques + $total_otros;
                    $formas_pago = [
                        'Efectivo' => $total_efectivo,
                        'Tarjetas' => $total_tarjetas,
                        'Cheques' => $total_cheques,
                        'Otros' => $total_otros
                    ];
                    ?>
                    <?php foreach ($formas_pago as $forma => $monto): ?>
                        <?php if ($monto > 0): ?>
                            <?php
                            $porcentaje = round(($monto / $total_formas_pago) * 100, 1);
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

                <!-- Distribución por Usuario -->
                <?php if (!empty($usuarios_count)): ?>
                    <div class="distribucion-card">
                        <h4 style="margin: 0 0 15px 0; color: #2c3e50;">Distribución por Usuario</h4>
                        <?php foreach ($usuarios_count as $usuario_nom => $count): ?>
                            <?php
                            $porcentaje = round(($count / $total_arqueos) * 100, 1);
                            ?>
                            <div style="margin-bottom: 10px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                    <span style="font-weight: bold;"><?= htmlspecialchars($usuario_nom) ?></span>
                                    <span style="font-weight: bold;">
                                        <?= $count ?> arqueos (<?= $porcentaje ?>%)
                                    </span>
                                </div>
                                <div class="grafico-barra">
                                    <div class="barra-progreso" style="width: <?= $porcentaje ?>%; background: #28a745;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Distribución por Caja -->
                <?php if (!empty($cajas_count)): ?>
                    <div class="distribucion-card">
                        <h4 style="margin: 0 0 15px 0; color: #2c3e50;">Distribución por Caja</h4>
                        <?php foreach ($cajas_count as $caja_num => $count): ?>
                            <?php
                            $porcentaje = round(($count / $total_arqueos) * 100, 1);
                            ?>
                            <div style="margin-bottom: 10px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                    <span style="font-weight: bold;">Caja <?= $caja_num ?></span>
                                    <span style="font-weight: bold;">
                                        <?= $count ?> arqueos (<?= $porcentaje ?>%)
                                    </span>
                                </div>
                                <div class="grafico-barra">
                                    <div class="barra-progreso" style="width: <?= $porcentaje ?>%; background: #17a2b8;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Resumen de Eficiencia -->
            <div style="margin-top: 30px; padding: 20px; background: linear-gradient(135deg, #6f42c1, #8e63d2); color: white; border-radius: 10px;">
                <h4 style="margin: 0 0 15px 0; text-align: center;">Resumen de Eficiencia</h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; text-align: center;">
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            <?= number_format(($total_efectivo / $total_formas_pago) * 100, 1, ',', '.') ?>%
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">Efectivo</div>
                    </div>
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            <?= number_format(($total_tarjetas / $total_formas_pago) * 100, 1, ',', '.') ?>%
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">Tarjetas</div>
                    </div>
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            <?= number_format(($total_cheques / $total_formas_pago) * 100, 1, ',', '.') ?>%
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">Cheques</div>
                    </div>
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            <?= number_format(($total_saldo / $total_general) * 100, 1, ',', '.') ?>%
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">Eficiencia Total</div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="no-data">
                <h4>No se encontraron arqueos de caja</h4>
                <p>No hay arqueos que coincidan con los filtros seleccionados</p>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Sistema de Gestión de Caja - Generado el <?= date('d/m/Y \a \l\a\s H:i:s') ?></p>
        </div>
    </div>

    <!-- Botones de acción (solo en pantalla) -->
    <div class="no-print" style="text-align: center; margin-top: 30px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #6f42c1; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            🖨️ Imprimir
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #95a5a6; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            ❌ Cerrar
        </button>
    </div>
</body>
</html>