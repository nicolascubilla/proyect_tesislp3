<?php
session_start();
require 'clases/conexion.php';

$desde = $_GET['fecha_desde'] ?? '';
$hasta = $_GET['fecha_hasta'] ?? '';
$estado = $_GET['estado'] ?? '';
$sucursal = $_GET['sucursal'] ?? '';
$cliente = $_GET['cliente'] ?? '';
$tipo_analisis = $_GET['tipo_analisis'] ?? 'todos';
$ordenar = $_GET['ordenar'] ?? 'fecha_calculo';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Construir la consulta base
$sql = "SELECT * FROM v_costo_produccion_completo 
        WHERE fecha_calculo BETWEEN '$desde' AND '$hasta'";

// Aplicar filtros
if (!empty($estado)) {
    $sql .= " AND estado_produccion = (SELECT nombre FROM estado WHERE id_estado = " . (int)$estado . ")";
}

if (!empty($sucursal)) {
    $sql .= " AND suc_descri = (SELECT suc_descri FROM sucursal WHERE id_sucursal = " . (int)$sucursal . ")";
}

if (!empty($cliente)) {
    $sql .= " AND cliente LIKE '%" . consultas::get_datos("SELECT CONCAT(cli_nombre, ' ', cli_apellido) as nombre_completo FROM clientes WHERE cli_cod = " . (int)$cliente)[0]['nombre_completo'] . "%'";
}

// Filtro por tipo de análisis
switch ($tipo_analisis) {
    case 'rentables':
        $sql .= " AND margen_porcentaje > 0";
        break;
    case 'no_rentables':
        $sql .= " AND margen_porcentaje <= 0";
        break;
    case 'alto_margen':
        $sql .= " AND margen_porcentaje > 20";
        break;
}

// Ordenar
$ordenamientos = [
    'fecha_calculo' => 'fecha_calculo DESC',
    'costo_total' => 'costo_total DESC',
    'margen_porcentaje' => 'margen_porcentaje DESC',
    'margen_bruto' => 'margen_bruto DESC',
    'control_id' => 'control_id DESC'
];

$sql .= " ORDER BY " . ($ordenamientos[$ordenar] ?? 'fecha_calculo DESC');

// Ejecutar consulta
$costos = consultas::get_datos($sql);

// Obtener nombres para mostrar en filtros
$estado_nombre = '';
if (!empty($estado)) {
    $result = consultas::get_datos("SELECT nombre FROM estado WHERE id_estado = " . (int)$estado);
    if ($result) {
        $estado_nombre = $result[0]['nombre'];
    }
}

$sucursal_nombre = '';
if (!empty($sucursal)) {
    $result = consultas::get_datos("SELECT suc_descri FROM sucursal WHERE id_sucursal = " . (int)$sucursal);
    if ($result) {
        $sucursal_nombre = $result[0]['suc_descri'];
    }
}

$cliente_nombre = '';
if (!empty($cliente)) {
    $result = consultas::get_datos("SELECT CONCAT(cli_nombre, ' ', cli_apellido) as nombre_completo FROM clientes WHERE cli_cod = " . (int)$cliente);
    if ($result) {
        $cliente_nombre = $result[0]['nombre_completo'];
    }
}

// Calcular totales
$total_registros = count($costos);
$total_costo = 0;
$total_presupuesto = 0;
$total_margen_bruto = 0;
$total_margen_porcentaje = 0;
$rentables = 0;
$no_rentables = 0;

if (!empty($costos)) {
    foreach ($costos as $c) {
        $total_costo += $c['costo_total'];
        $total_presupuesto += $c['presupuesto_total'];
        $total_margen_bruto += $c['margen_bruto'];
        $total_margen_porcentaje += $c['margen_porcentaje'];
        
        if ($c['margen_porcentaje'] > 0) {
            $rentables++;
        } else {
            $no_rentables++;
        }
    }
    
    if ($total_registros > 0) {
        $promedio_margen = $total_margen_porcentaje / $total_registros;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe de Costos de Producción</title>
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
            border-bottom: 2px solid #007bff;
        }
        .header h2 {
            color: #007bff;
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
            border-left: 4px solid #007bff;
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
            background-color: #007bff; 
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
        .positive {
            color: #28a745;
            font-weight: bold;
        }
        .negative {
            color: #dc3545;
            font-weight: bold;
        }
        .total-row {
            background-color: #007bff !important;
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
            color: #007bff;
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
        .costo-col {
            background-color: #fff3cd;
        }
        .margen-col {
            background-color: #d4edda;
        }
        .control-col {
            background-color: #e2e3e5;
        }
        .grafico-barra {
            background: #e9ecef;
            height: 6px;
            border-radius: 3px;
            margin-top: 3px;
        }
        .barra-progreso {
            background: #007bff;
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
        .estado-completado {
            background-color: #d4edda;
            color: #155724;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 10px;
        }
        .estado-proceso {
            background-color: #fff3cd;
            color: #856404;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 10px;
        }
        .estado-pendiente {
            background-color: #f8d7da;
            color: #721c24;
            padding: 2px 6px;
            border-radius: 3px;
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
            <h2>INFORME DE COSTOS DE PRODUCCIÓN</h2>
            <h3>Análisis de Rentabilidad y Eficiencia</h3>
        </div>

        <!-- Información de Filtros -->
        <div class="filters-info">
            <p><strong>Período:</strong> <?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?></p>
            <?php if (!empty($estado_nombre)): ?>
                <p><strong>Estado:</strong> <?= htmlspecialchars($estado_nombre) ?></p>
            <?php endif; ?>
            <?php if (!empty($sucursal_nombre)): ?>
                <p><strong>Sucursal:</strong> <?= htmlspecialchars($sucursal_nombre) ?></p>
            <?php endif; ?>
            <?php if (!empty($cliente_nombre)): ?>
                <p><strong>Cliente:</strong> <?= htmlspecialchars($cliente_nombre) ?></p>
            <?php endif; ?>
            <p><strong>Tipo de Análisis:</strong> 
                <?= ucfirst(str_replace('_', ' ', $tipo_analisis)) ?> | 
                <strong>Ordenado por:</strong> 
                <?= ucfirst(str_replace('_', ' ', $ordenar)) ?>
            </p>
            <p><strong>Fecha de generación:</strong> <?= date('d/m/Y H:i:s') ?></p>
        </div>

        <!-- Resumen -->
        <div class="resumen">
            <h4 style="margin: 0 0 15px 0; color: #0c5460;">Resumen General de Costos</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_registros ?></div>
                    <div class="resumen-label">Controles de Producción</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_presupuesto, 0, ',', '.') ?></div>
                    <div class="resumen-label">Presupuesto Total</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_costo, 0, ',', '.') ?></div>
                    <div class="resumen-label">Costo Real Total</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor <?= ($total_margen_bruto >= 0) ? 'positive' : 'negative' ?>">
                        Gs. <?= number_format($total_margen_bruto, 0, ',', '.') ?>
                    </div>
                    <div class="resumen-label">Margen Bruto Total</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor <?= (isset($promedio_margen) && $promedio_margen >= 0) ? 'positive' : 'negative' ?>">
                        <?= isset($promedio_margen) ? number_format($promedio_margen, 2, ',', '.') : '0,00' ?>%
                    </div>
                    <div class="resumen-label">Margen Promedio</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor positive"><?= $rentables ?></div>
                    <div class="resumen-label">Producciones Rentables</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor negative"><?= $no_rentables ?></div>
                    <div class="resumen-label">Producciones No Rentables</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">
                        <?= ($total_registros > 0) ? number_format(($rentables / $total_registros) * 100, 1, ',', '.') : '0' ?>%
                    </div>
                    <div class="resumen-label">Tasa de Rentabilidad</div>
                </div>
            </div>
        </div>

        <!-- Tabla de Detalles -->
        <?php if (!empty($costos)): ?>
            <table>
                <thead>
                    <tr>
                        <th width="5%">Control</th>
                        <th width="6%">Orden</th>
                        <th width="6%">Presup</th>
                        <th width="12%">Cliente</th>
                        <th width="8%">Sucursal</th>
                        <th width="8%">Estado</th>
                        <th width="8%">Cantidad</th>
                        <th width="10%">Presupuesto</th>
                        <th width="10%">Costo Real</th>
                        <th width="10%">Costo Unitario</th>
                        <th width="10%">Margen Bruto</th>
                        <th width="8%">Margen %</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($costos as $c): ?>
                        <tr>
                            <td class="text-center control-col">
                                <strong><?= $c['control_id'] ?></strong>
                            </td>
                            <td class="text-center"><?= $c['ord_cod'] ?></td>
                            <td class="text-center"><?= $c['pre_cod'] ?></td>
                            <td title="<?= htmlspecialchars($c['cliente']) ?>">
                                <?= strlen($c['cliente']) > 15 ? substr($c['cliente'], 0, 15) . '...' : $c['cliente'] ?>
                            </td>
                            <td class="text-center"><?= $c['suc_descri'] ?></td>
                            <td class="text-center">
                                <?php
                                $estado_class = 'estado-proceso';
                                if (stripos($c['estado_produccion'], 'complet') !== false) {
                                    $estado_class = 'estado-completado';
                                } elseif (stripos($c['estado_produccion'], 'pendiente') !== false) {
                                    $estado_class = 'estado-pendiente';
                                }
                                ?>
                                <span class="<?= $estado_class ?>">
                                    <?= substr($c['estado_produccion'], 0, 8) ?>
                                </span>
                            </td>
                            <td class="text-center"><?= number_format($c['cantidad_total'], 2, ',', '.') ?></td>
                            <td class="text-right costo-col">Gs. <?= number_format($c['presupuesto_total'], 0, ',', '.') ?></td>
                            <td class="text-right costo-col">Gs. <?= number_format($c['costo_real'], 0, ',', '.') ?></td>
                            <td class="text-right costo-col">Gs. <?= number_format($c['costo_unitario'], 0, ',', '.') ?></td>
                            <td class="text-right <?= ($c['margen_bruto'] >= 0) ? 'positive' : 'negative' ?>">
                                Gs. <?= number_format($c['margen_bruto'], 0, ',', '.') ?>
                            </td>
                            <td class="text-center <?= ($c['margen_porcentaje'] >= 0) ? 'positive' : 'negative' ?>">
                                <strong><?= number_format($c['margen_porcentaje'], 2, ',', '.') ?>%</strong>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    
                    <!-- Total General -->
                    <tr class="total-row">
                        <td colspan="7" class="text-right text-bold">TOTAL GENERAL:</td>
                        <td class="text-right">Gs. <?= number_format($total_presupuesto, 0, ',', '.') ?></td>
                        <td class="text-right">Gs. <?= number_format($total_costo, 0, ',', '.') ?></td>
                        <td class="text-right">-</td>
                        <td class="text-right <?= ($total_margen_bruto >= 0) ? 'positive' : 'negative' ?>">
                            Gs. <?= number_format($total_margen_bruto, 0, ',', '.') ?>
                        </td>
                        <td class="text-center <?= (isset($promedio_margen) && $promedio_margen >= 0) ? 'positive' : 'negative' ?>">
                            <?= isset($promedio_margen) ? number_format($promedio_margen, 2, ',', '.') : '0,00' ?>%
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Distribución por Estado -->
            <?php
            $estados_count = [];
            $estados_totales = [];
            
            foreach ($costos as $c) {
                $estado = $c['estado_produccion'];
                if (!isset($estados_count[$estado])) {
                    $estados_count[$estado] = 0;
                    $estados_totales[$estado] = 0;
                }
                $estados_count[$estado]++;
                $estados_totales[$estado] += $c['costo_real'];
            }
            ?>
            
            <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <h4 style="margin: 0 0 10px 0; color: #2c3e50;">Distribución por Estado de Producción</h4>
                <?php foreach ($estados_count as $estado => $count): ?>
                    <?php
                    $porcentaje = round(($count / $total_registros) * 100, 1);
                    $total_estado = $estados_totales[$estado];
                    ?>
                    <div style="margin-bottom: 6px; font-size: 12px;">
                        <span style="padding: 2px 8px; border-radius: 3px; margin-right: 10px; background: #007bff; color: white;">
                            <?= htmlspecialchars($estado) ?>
                        </span>
                        <span style="float: right; font-weight: bold;">
                            <?= $count ?> prod. - Gs. <?= number_format($total_estado, 0, ',', '.') ?> (<?= $porcentaje ?>%)
                        </span>
                        <div class="grafico-barra">
                            <div class="barra-progreso" style="width: <?= $porcentaje ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Distribución por Sucursal -->
            <?php
            $sucursales_count = [];
            $sucursales_totales = [];
            
            foreach ($costos as $c) {
                $sucursal_nom = $c['suc_descri'];
                if (!isset($sucursales_count[$sucursal_nom])) {
                    $sucursales_count[$sucursal_nom] = 0;
                    $sucursales_totales[$sucursal_nom] = 0;
                }
                $sucursales_count[$sucursal_nom]++;
                $sucursales_totales[$sucursal_nom] += $c['costo_real'];
            }
            ?>
            
            <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <h4 style="margin: 0 0 10px 0; color: #2c3e50;">Distribución por Sucursal</h4>
                <?php foreach ($sucursales_count as $sucursal_nom => $count): ?>
                    <?php
                    $porcentaje = round(($count / $total_registros) * 100, 1);
                    $total_sucursal = $sucursales_totales[$sucursal_nom];
                    ?>
                    <div style="margin-bottom: 6px; font-size: 12px;">
                        <span style="padding: 2px 8px; border-radius: 3px; margin-right: 10px; background: #28a745; color: white;">
                            <?= htmlspecialchars($sucursal_nom) ?>
                        </span>
                        <span style="float: right; font-weight: bold;">
                            <?= $count ?> prod. - Gs. <?= number_format($total_sucursal, 0, ',', '.') ?> (<?= $porcentaje ?>%)
                        </span>
                        <div class="grafico-barra">
                            <div class="barra-progreso" style="width: <?= $porcentaje ?>%; background: #28a745;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <div class="no-data">
                <h4>No se encontraron registros de costos</h4>
                <p>No hay registros que coincidan con los filtros seleccionados</p>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Sistema de Gestión de Producción - Generado el <?= date('d/m/Y \a \l\a\s H:i:s') ?></p>
        </div>
    </div>

    <!-- Botones de acción (solo en pantalla) -->
    <div class="no-print" style="text-align: center; margin-top: 30px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            🖨️ Imprimir
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #95a5a6; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            ❌ Cerrar
        </button>
    </div>
</body>
</html>