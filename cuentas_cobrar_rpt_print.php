<?php
session_start();
require 'clases/conexion.php';

$desde = $_GET['fecha_desde'] ?? '';
$hasta = $_GET['fecha_hasta'] ?? '';
$cliente = $_GET['cliente'] ?? '';
$estado = $_GET['estado'] ?? '';
$tipo_reporte = $_GET['tipo_reporte'] ?? 'todas';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Construir la consulta base
$sql = "SELECT * FROM v_cuentas_cobrar_detalle 
        WHERE fecha_vencimiento BETWEEN '$desde' AND '$hasta'";

// Aplicar filtros
if (!empty($cliente)) {
    $sql .= " AND cli_cod = " . (int)$cliente;
}

if (!empty($estado)) {
    $sql .= " AND estado = (SELECT nombre FROM estado WHERE id_estado = " . (int)$estado . ")";
}

// Filtro por tipo de reporte
$hoy = date('Y-m-d');
switch ($tipo_reporte) {
    case 'vencidas':
        $sql .= " AND fecha_vencimiento < '$hoy' AND saldo > 0";
        break;
    case 'vigentes':
        $sql .= " AND fecha_vencimiento >= '$hoy' AND saldo > 0";
        break;
    case 'todas':
    default:
        $sql .= " AND saldo > 0";
        break;
}

$sql .= " ORDER BY fecha_vencimiento ASC, cta_cod ASC";

// Ejecutar consulta
$cuentas = consultas::get_datos($sql);

// Obtener nombres para mostrar en filtros
$cliente_nombre = '';
if (!empty($cliente)) {
    $result = consultas::get_datos("SELECT CONCAT(cli_nombre, ' ', cli_apellido) as nombre_completo FROM clientes WHERE cli_cod = " . (int)$cliente);
    if ($result) {
        $cliente_nombre = $result[0]['nombre_completo'];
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
$total_cuentas = count($cuentas);
$total_monto = 0;
$total_saldo = 0;
$cuentas_vencidas = 0;
$cuentas_vigentes = 0;
$clientes_count = [];
$estados_count = [];

if (!empty($cuentas)) {
    foreach ($cuentas as $cuenta) {
        $total_monto += $cuenta['monto'];
        $total_saldo += $cuenta['saldo'];
        
        // Contar cuentas vencidas y vigentes
        if (strtotime($cuenta['fecha_vencimiento']) < strtotime($hoy)) {
            $cuentas_vencidas++;
        } else {
            $cuentas_vigentes++;
        }
        
        // Contar por cliente y estado
        $cliente_nom = $cuenta['cliente'];
        $estado_nom = $cuenta['estado'];
        
        if (!isset($clientes_count[$cliente_nom])) {
            $clientes_count[$cliente_nom] = 0;
        }
        if (!isset($estados_count[$estado_nom])) {
            $estados_count[$estado_nom] = 0;
        }
        
        $clientes_count[$cliente_nom]++;
        $estados_count[$estado_nom]++;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe de Cuentas a Cobrar</title>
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
            border-bottom: 2px solid #dc3545;
        }
        .header h2 {
            color: #dc3545;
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
            border-left: 4px solid #dc3545;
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
            background-color: #dc3545; 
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
        .cuenta-vencida {
            background-color: #f8d7da !important;
        }
        .cuenta-vigente {
            background-color: #d4edda !important;
        }
        .total-row {
            background-color: #dc3545 !important;
            color: white;
            font-weight: bold;
            font-size: 14px;
        }
        .resumen {
            background: #f8d7da;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border: 1px solid #f5c6cb;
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
            color: #dc3545;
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
        .monto-col {
            background-color: #fff3cd;
        }
        .saldo-col {
            background-color: #f8d7da;
        }
        .cliente-col {
            max-width: 150px;
        }
        .observaciones-col {
            max-width: 200px;
        }
        .grafico-barra {
            background: #e9ecef;
            height: 8px;
            border-radius: 4px;
            margin-top: 5px;
        }
        .barra-progreso {
            background: #dc3545;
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
        .dias-vencido {
            color: #dc3545;
            font-weight: bold;
        }
        .dias-vigente {
            color: #28a745;
            font-weight: bold;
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
            <h2>INFORME DE CUENTAS A COBRAR</h2>
            <h3>Gestión de Créditos y Cobranzas</h3>
        </div>

        <!-- Información de Filtros -->
        <div class="filters-info">
            <p><strong>Período de Vencimiento:</strong> <?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?></p>
            <?php if (!empty($cliente_nombre)): ?>
                <p><strong>Cliente:</strong> <?= htmlspecialchars($cliente_nombre) ?></p>
            <?php else: ?>
                <p><strong>Cliente:</strong> Todos los clientes</p>
            <?php endif; ?>
            <?php if (!empty($estado_nombre)): ?>
                <p><strong>Estado:</strong> <?= htmlspecialchars($estado_nombre) ?></p>
            <?php else: ?>
                <p><strong>Estado:</strong> Todos los estados</p>
            <?php endif; ?>
            <p><strong>Tipo de Reporte:</strong> 
                <?= $tipo_reporte == 'vencidas' ? 'Solo Cuentas Vencidas' : 
                   ($tipo_reporte == 'vigentes' ? 'Solo Cuentas Vigentes' : 'Todas las Cuentas') ?>
            </p>
            <p><strong>Fecha de generación:</strong> <?= date('d/m/Y H:i:s') ?></p>
        </div>

        <!-- Resumen -->
        <div class="resumen">
            <h4 style="margin: 0 0 15px 0; color: #721c24;">Resumen de Cuentas por Cobrar</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_cuentas ?></div>
                    <div class="resumen-label">Total Cuentas</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $cuentas_vencidas ?></div>
                    <div class="resumen-label">Cuentas Vencidas</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $cuentas_vigentes ?></div>
                    <div class="resumen-label">Cuentas Vigentes</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_monto, 0, ',', '.') ?></div>
                    <div class="resumen-label">Monto Total</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_saldo, 0, ',', '.') ?></div>
                    <div class="resumen-label">Saldo Pendiente</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_monto - $total_saldo, 0, ',', '.') ?></div>
                    <div class="resumen-label">Monto Cobrado</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">
                        <?= $total_monto > 0 ? number_format(($total_saldo / $total_monto) * 100, 1, ',', '.') : '0' ?>%
                    </div>
                    <div class="resumen-label">Porcentaje Pendiente</div>
                </div>
            </div>
        </div>

        <!-- Tabla de Cuentas -->
        <?php if (!empty($cuentas)): ?>
            <table>
                <thead>
                    <tr>
                        <th width="8%">Cuenta</th>
                        <th width="8%">Venta</th>
                        <th width="15%">Cliente</th>
                        <th width="10%">Emisión</th>
                        <th width="10%">Vencimiento</th>
                        <th width="8%">Días</th>
                        <th width="12%">Estado</th>
                        <th width="10%">Sucursal</th>
                        <th width="12%" class="text-right">Monto</th>
                        <th width="12%" class="text-right">Saldo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cuentas as $cuenta): ?>
                        <?php
                        $fecha_vencimiento = strtotime($cuenta['fecha_vencimiento']);
                        $hoy_timestamp = strtotime($hoy);
                        $dias_diferencia = floor(($fecha_vencimiento - $hoy_timestamp) / (60 * 60 * 24));
                        $esta_vencida = $dias_diferencia < 0;
                        ?>
                        <tr class="<?= $esta_vencida ? 'cuenta-vencida' : 'cuenta-vigente' ?>">
                            <td class="text-center"><strong><?= $cuenta['cta_cod'] ?></strong></td>
                            <td class="text-center"><?= $cuenta['ven_cod'] ?></td>
                            <td class="cliente-col"><?= htmlspecialchars($cuenta['cliente']) ?></td>
                            <td class="text-center"><?= date('d/m/Y', strtotime($cuenta['fecha_emision'])) ?></td>
                            <td class="text-center">
                                <?= date('d/m/Y', $fecha_vencimiento) ?>
                            </td>
                            <td class="text-center <?= $esta_vencida ? 'dias-vencido' : 'dias-vigente' ?>">
                                <strong>
                                    <?= $esta_vencida ? abs($dias_diferencia) : $dias_diferencia ?>
                                </strong>
                            </td>
                            <td class="text-center">
                                <span style="padding: 4px 8px; border-radius: 3px; 
                                    background-color: <?= $esta_vencida ? '#dc3545' : '#28a745' ?>; 
                                    color: white; font-size: 11px; font-weight: bold;">
                                    <?= $cuenta['estado'] ?>
                                </span>
                            </td>
                            <td class="text-center"><?= $cuenta['suc_descri'] ?></td>
                            <td class="text-right monto-col">Gs. <?= number_format($cuenta['monto'], 0, ',', '.') ?></td>
                            <td class="text-right saldo-col"><strong>Gs. <?= number_format($cuenta['saldo'], 0, ',', '.') ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    
                    <!-- Total General -->
                    <tr class="total-row">
                        <td colspan="8" class="text-right text-bold">TOTALES GENERALES:</td>
                        <td class="text-right">Gs. <?= number_format($total_monto, 0, ',', '.') ?></td>
                        <td class="text-right">Gs. <?= number_format($total_saldo, 0, ',', '.') ?></td>
                    </tr>
                </tbody>
            </table>

            <!-- Distribución por Cliente -->
            <?php if (!empty($clientes_count)): ?>
                <div style="margin-top: 30px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                    <h4 style="margin: 0 0 10px 0; color: #2c3e50;">Distribución por Cliente</h4>
                    <?php
                    // Ordenar por saldo pendiente (simulado por cantidad de cuentas)
                    arsort($clientes_count);
                    $top_clientes = array_slice($clientes_count, 0, 10, true);
                    ?>
                    <?php foreach ($top_clientes as $cliente_nom => $count): ?>
                        <?php
                        $porcentaje = round(($count / $total_cuentas) * 100, 1);
                        ?>
                        <div style="margin-bottom: 8px; font-size: 13px;">
                            <span style="padding: 2px 8px; border-radius: 3px; margin-right: 10px; background: #dc3545; color: white;">
                                <?= htmlspecialchars($cliente_nom) ?>
                            </span>
                            <span style="float: right; font-weight: bold;">
                                <?= $count ?> cuentas (<?= $porcentaje ?>%)
                            </span>
                            <div class="grafico-barra">
                                <div class="barra-progreso" style="width: <?= $porcentaje ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Análisis de Vencimientos -->
            <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <h4 style="margin: 0 0 10px 0; color: #2c3e50;">Análisis de Vencimientos</h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <div style="text-align: center; padding: 15px; background: white; border-radius: 5px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                        <div style="font-size: 18px; font-weight: bold; color: #dc3545; margin-bottom: 5px;">
                            <?= $cuentas_vencidas ?>
                        </div>
                        <div style="font-size: 12px; color: #7f8c8d;">Cuentas Vencidas</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: white; border-radius: 5px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                        <div style="font-size: 18px; font-weight: bold; color: #ffc107; margin-bottom: 5px;">
                            <?= $cuentas_vigentes ?>
                        </div>
                        <div style="font-size: 12px; color: #7f8c8d;">Cuentas Vigentes</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: white; border-radius: 5px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                        <div style="font-size: 18px; font-weight: bold; color: #28a745; margin-bottom: 5px;">
                            <?= number_format(($cuentas_vigentes / $total_cuentas) * 100, 1, ',', '.') ?>%
                        </div>
                        <div style="font-size: 12px; color: #7f8c8d;">Porcentaje Vigente</div>
                    </div>
                    <div style="text-align: center; padding: 15px; background: white; border-radius: 5px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                        <div style="font-size: 18px; font-weight: bold; color: #17a2b8; margin-bottom: 5px;">
                            Gs. <?= number_format($total_saldo, 0, ',', '.') ?>
                        </div>
                        <div style="font-size: 12px; color: #7f8c8d;">Saldo por Cobrar</div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="no-data">
                <h4>No se encontraron cuentas por cobrar</h4>
                <p>No hay cuentas que coincidan con los filtros seleccionados</p>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Sistema de Gestión de Cobranzas - Generado el <?= date('d/m/Y \a \l\a\s H:i:s') ?></p>
        </div>
    </div>

    <!-- Botones de acción (solo en pantalla) -->
    <div class="no-print" style="text-align: center; margin-top: 30px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #dc3545; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            🖨️ Imprimir
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #95a5a6; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            ❌ Cerrar
        </button>
    </div>
</body>
</html>