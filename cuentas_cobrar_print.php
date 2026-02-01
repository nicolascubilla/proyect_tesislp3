<?php
require 'clases/conexion.php';
session_start();

// Obtener el ID de la venta
$ven_cod = $_GET['ven_cod'] ?? 0;

if (!$ven_cod) {
    die("Error: No se especificó la venta a imprimir");
}

// Consultar cabecera de la cuenta
$cabecera = consultas::get_datos("
    SELECT * 
    FROM v_cuentas_a_cobrar_cabecera 
    WHERE ven_cod = $ven_cod
    LIMIT 1
");
$cabecera = (!empty($cabecera)) ? $cabecera[0] : null;

// Consultar detalles de las cuentas a cobrar
$detalles = consultas::get_datos("
    SELECT * 
    FROM v_cuentas_cobrar_detalle 
    WHERE ven_cod = $ven_cod 
    ORDER BY cta_cod
");

if (empty($cabecera)) {
    die("Error: No se encontró la venta solicitada");
}

// Calcular totales
$total_monto = 0;
$total_saldo = 0;
if (!empty($detalles)) {
    foreach ($detalles as $detalle) {
        $total_monto += $detalle['monto'];
        $total_saldo += $detalle['saldo'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cuentas a Cobrar - Venta #<?= $ven_cod; ?></title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 20px;
            color: #333;
            background-color: #fff;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
        }
        .header h1 {
            margin: 0;
            color: #2c3e50;
            font-size: 24px;
        }
        .header .subtitle {
            color: #7f8c8d;
            font-size: 14px;
        }
        .info-section {
            margin-bottom: 20px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        .info-box {
            border: 1px solid #ddd;
            padding: 15px;
            border-radius: 5px;
            background-color: #f9f9f9;
        }
        .info-box h3 {
            margin-top: 0;
            color: #2c3e50;
            border-bottom: 1px solid #eee;
            padding-bottom: 5px;
            font-size: 14px;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 11px;
        }
        .table th {
            background-color: #34495e;
            color: white;
            padding: 10px;
            text-align: left;
            border: 1px solid #ddd;
            font-weight: bold;
        }
        .table td {
            padding: 8px 10px;
            border: 1px solid #ddd;
        }
        .table tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .totals {
            text-align: right;
            margin-top: 20px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 5px;
        }
        .total-grande {
            font-size: 16px;
            font-weight: bold;
            color: #2c3e50;
        }
        .text-danger {
            color: #e74c3c;
            font-weight: bold;
        }
        .text-success {
            color: #27ae60;
            font-weight: bold;
        }
        .text-warning {
            color: #f39c12;
            font-weight: bold;
        }
        .observaciones {
            margin-top: 20px;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background-color: #f8f9fa;
        }
        .footer {
            margin-top: 40px;
            text-align: center;
            color: #7f8c8d;
            font-size: 10px;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        .no-break {
            page-break-inside: avoid;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
            color: white;
        }
        .badge-success { background-color: #27ae60; }
        .badge-warning { background-color: #f39c12; }
        .badge-danger { background-color: #e74c3c; }
        .financial-summary {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            margin: 15px 0;
        }
        .financial-item {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            border-bottom: 1px solid #dee2e6;
        }
        .financial-total {
            font-size: 14px;
            font-weight: bold;
            color: #e74c3c;
            border-top: 2px solid #dee2e6;
            margin-top: 8px;
            padding-top: 8px;
        }
        @media print {
            body { margin: 0; padding: 10px; }
            .container { max-width: 100%; }
            .no-print { display: none; }
            .table th { background-color: #34495e !important; -webkit-print-color-adjust: exact; }
            .badge { -webkit-print-color-adjust: exact; }
        }
        .vencido {
            background-color: #ffe6e6 !important;
        }
        .proximo-vencer {
            background-color: #fff3cd !important;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Cabecera -->
        <div class="header">
            <h1>CUENTAS A COBRAR</h1>
            <div class="subtitle">Sistema de Gestión - <?= date('d/m/Y H:i:s'); ?></div>
        </div>

        <!-- Información de la venta -->
        <div class="info-grid">
            <div class="info-box">
                <h3>Información de la Venta</h3>
                <p><strong>N° Venta:</strong> #<?= $cabecera['ven_cod']; ?></p>
                <p><strong>Fecha Venta:</strong> <?= date('d/m/Y', strtotime($cabecera['ven_fecha'])); ?></p>
                <p><strong>Fecha Vencimiento:</strong> 
                    <?php 
                    $fecha_vencimiento = date('d/m/Y', strtotime($cabecera['ven_fecha_vencimiento']));
                    $hoy = date('Y-m-d');
                    $vencimiento = $cabecera['ven_fecha_vencimiento'];
                    
                    if ($vencimiento < $hoy) {
                        echo '<span class="text-danger">' . $fecha_vencimiento . ' (VENCIDO)</span>';
                    } elseif ($vencimiento == $hoy) {
                        echo '<span class="text-warning">' . $fecha_vencimiento . ' (VENCE HOY)</span>';
                    } else {
                        echo $fecha_vencimiento;
                    }
                    ?>
                </p>
                <p><strong>Estado:</strong> 
                    <span class="badge 
                        <?= ($cabecera['nombre'] == 'PENDIENTE') ? 'badge-warning' : 
                           (($cabecera['nombre'] == 'PAGADO') ? 'badge-success' : 'badge-danger'); ?>">
                        <?= $cabecera['nombre']; ?>
                    </span>
                </p>
            </div>

            <div class="info-box">
                <h3>Información del Cliente</h3>
                <p><strong>Cliente:</strong> <?= $cabecera['cliente']; ?></p>
                <p><strong>Condición Pago:</strong> <?= $cabecera['condicion_pago']; ?></p>
                <p><strong>Estado Cuenta:</strong> 
                    <?php
                    if ($total_saldo == 0) {
                        echo '<span class="text-success">PAGADO</span>';
                    } elseif ($vencimiento < $hoy) {
                        echo '<span class="text-danger">VENCIDO</span>';
                    } else {
                        echo '<span class="text-warning">PENDIENTE</span>';
                    }
                    ?>
                </p>
            </div>
        </div>

        <!-- Resumen Financiero -->
        <div class="financial-summary">
            <h3 style="margin-top: 0; text-align: center;">Resumen Financiero</h3>
            <div class="financial-item">
                <span>Total a Cobrar:</span>
                <span class="total-grande"><?= number_format($total_monto, 0); ?> Gs.</span>
            </div>
            <div class="financial-item">
                <span>Saldo Pendiente:</span>
                <span class="<?= ($total_saldo > 0) ? 'text-danger' : 'text-success'; ?>">
                    <?= number_format($total_saldo, 0); ?> Gs.
                </span>
            </div>
            <div class="financial-item financial-total">
                <span>Total Pagado:</span>
                <span class="text-success"><?= number_format($total_monto - $total_saldo, 0); ?> Gs.</span>
            </div>
        </div>

        <!-- Detalles de las cuentas a cobrar -->
        <div class="info-section no-break">
            <h3>Detalles de Cuentas a Cobrar</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th width="8%">Cuenta</th>
                        <th width="12%">Emisión</th>
                        <th width="12%">Vencimiento</th>
                        <th width="15%">Estado</th>
                        <th width="15%">Sucursal</th>
                        <th width="15%">Monto</th>
                        <th width="15%">Saldo</th>
                        <th width="8%">% Pagado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $i = 1;
                    if (!empty($detalles)) {
                        foreach ($detalles as $detalle) { 
                            $porcentaje_pagado = ($detalle['monto'] > 0) ? (($detalle['monto'] - $detalle['saldo']) / $detalle['monto']) * 100 : 0;
                            $hoy = date('Y-m-d');
                            $clase_fila = '';
                            
                            if ($detalle['saldo'] == 0) {
                                $clase_fila = '';
                            } elseif ($detalle['fecha_vencimiento'] < $hoy && $detalle['saldo'] > 0) {
                                $clase_fila = 'vencido';
                            } elseif ($detalle['fecha_vencimiento'] == $hoy && $detalle['saldo'] > 0) {
                                $clase_fila = 'proximo-vencer';
                            }
                    ?>
                    <tr class="<?= $clase_fila; ?>">
                         <td><strong>#<?php echo $i++; ?></strong></td>
                        <td><?= date('d/m/Y', strtotime($detalle['fecha_emision'])); ?></td>
                        <td>
                            <?php 
                            $fecha_venc = date('d/m/Y', strtotime($detalle['fecha_vencimiento']));
                            if ($detalle['fecha_vencimiento'] < $hoy && $detalle['saldo'] > 0) {
                                echo '<span class="text-danger">' . $fecha_venc . '</span>';
                            } else {
                                echo $fecha_venc;
                            }
                            ?>
                        </td>
                        <td>
                            <span class="badge 
                                <?= ($detalle['estado'] == 'PAGADO') ? 'badge-success' : 
                                   (($detalle['estado'] == 'PENDIENTE') ? 'badge-warning' : 'badge-danger'); ?>">
                                <?= $detalle['estado']; ?>
                            </span>
                        </td>
                        <td><?= $detalle['suc_descri']; ?></td>
                        <td style="text-align: right;"><?= number_format($detalle['monto'], 0); ?> Gs.</td>
                        <td style="text-align: right;" class="<?= ($detalle['saldo'] > 0) ? 'text-danger' : 'text-success'; ?>">
                            <?= number_format($detalle['saldo'], 0); ?> Gs.
                        </td>
                        <td style="text-align: center;">
                            <?= number_format($porcentaje_pagado, 0); ?>%
                        </td>
                    </tr>
                    <?php 
                        }
                    } else { 
                    ?>
                    <tr>
                        <td colspan="8" style="text-align: center;">No hay cuentas a cobrar registradas</td>
                    </tr>
                    <?php } ?>
                </tbody>
                <tfoot>
                    <tr style="background-color: #f8f9fa;">
                        <td colspan="5" style="text-align: right; font-weight: bold; padding: 10px;">
                            TOTALES:
                        </td>
                        <td style="text-align: right; font-weight: bold; padding: 10px;">
                            <?= number_format($total_monto, 0); ?> Gs.
                        </td>
                        <td style="text-align: right; font-weight: bold; padding: 10px; color: #e74c3c;">
                            <?= number_format($total_saldo, 0); ?> Gs.
                        </td>
                        <td style="text-align: center; font-weight: bold;">
                            <?php 
                            $porcentaje_total = ($total_monto > 0) ? (($total_monto - $total_saldo) / $total_monto) * 100 : 0;
                            echo number_format($porcentaje_total, 0) . '%';
                            ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Observaciones -->
        <?php if (!empty($cabecera['observaciones'])): ?>
        <div class="observaciones">
            <h4>Observaciones:</h4>
            <p><?= nl2br(htmlspecialchars($cabecera['observaciones'])); ?></p>
        </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Documento generado el <?= date('d/m/Y H:i:s'); ?> | 
               Usuario: <?= $_SESSION['usu_nick'] ?? 'Sistema'; ?></p>
            <p>Sistema de Gestión Comercial</p>
        </div>

        <!-- Botón de impresión (solo visible en pantalla) -->
        <div class="no-print" style="text-align: center; margin-top: 20px;">
            <button onclick="window.print()" class="btn btn-primary">Imprimir</button>
            <button onclick="window.close()" class="btn btn-default">Cerrar</button>
        </div>
    </div>

    <script>
        // Auto-print al cargar la página
        window.onload = function() {
            // Descomenta la siguiente línea si quieres que se imprima automáticamente
            // window.print();
        }
    </script>
</body>
</html>