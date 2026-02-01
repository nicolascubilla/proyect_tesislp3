<?php
session_start();
require 'clases/conexion.php';

$desde     = $_GET['fecha_desde'] ?? '';
$hasta     = $_GET['fecha_hasta'] ?? '';
$resultado = $_GET['resultado'] ?? '';
$aprobado  = $_GET['aprobado'] ?? '';
$articulo  = $_GET['articulo'] ?? '';
$etapa     = $_GET['etapa'] ?? '';
$empleado  = $_GET['empleado'] ?? '';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Consulta principal para control de calidad
$sql = "SELECT * FROM v_control_calidad_cab_detall 
        WHERE fecha_inspeccion::date BETWEEN '$desde' AND '$hasta'";

// Aplicar filtros
if (!empty($resultado)) {
    // Para filtrar por resultado necesitamos consultar la tabla base
    $sql = "SELECT v.* FROM v_control_calidad_cab_detall v
            JOIN control_calidad cc ON v.calidad_id = cc.calidad_id
            WHERE v.fecha_inspeccion::date BETWEEN '$desde' AND '$hasta'
            AND cc.id_resultado = " . (int)$resultado;
}

if (!empty($aprobado)) {
    $aprobado_bool = $aprobado == '1' ? 'true' : 'false';
    if (strpos($sql, 'JOIN') !== false) {
        $sql .= " AND cc.aprobado = " . $aprobado_bool;
    } else {
        $sql .= " AND EXISTS (SELECT 1 FROM control_calidad cc2 WHERE cc2.calidad_id = calidad_id AND cc2.aprobado = " . $aprobado_bool . ")";
    }
}

if (!empty($articulo)) {
    if (strpos($sql, 'JOIN') !== false) {
        $sql .= " AND v.art_cod = " . (int)$articulo;
    } else {
        $sql .= " AND art_cod = " . (int)$articulo;
    }
}

if (!empty($etapa)) {
    if (strpos($sql, 'JOIN') !== false) {
        $sql .= " AND v.id_etapa = " . (int)$etapa;
    } else {
        $sql .= " AND id_etapa = " . (int)$etapa;
    }
}

if (!empty($empleado)) {
    if (strpos($sql, 'JOIN') !== false) {
        $sql .= " AND cc.responsable_inspeccion = " . (int)$empleado;
    } else {
        $sql .= " AND EXISTS (SELECT 1 FROM control_calidad cc2 WHERE cc2.calidad_id = calidad_id AND cc2.responsable_inspeccion = " . (int)$empleado . ")";
    }
}

$sql .= " ORDER BY fecha_inspeccion DESC, calidad_id, art_descri, nombre_etapa";

// Ejecutar consulta
$controles = consultas::get_datos($sql);

// Obtener nombres para mostrar en el reporte
$resultado_nombre = '';
if (!empty($resultado)) {
    $result = consultas::get_datos("SELECT descripcion FROM resultado_calidad WHERE id_resultado = " . (int)$resultado);
    if ($result) {
        $resultado_nombre = $result[0]['descripcion'];
    }
}

$articulo_nombre = '';
if (!empty($articulo)) {
    $result = consultas::get_datos("SELECT art_descri FROM articulo WHERE art_cod = " . (int)$articulo);
    if ($result) {
        $articulo_nombre = $result[0]['art_descri'];
    }
}

$etapa_nombre = '';
if (!empty($etapa)) {
    $result = consultas::get_datos("SELECT nombre_etapa FROM articulo_etapas WHERE id_etapa = " . (int)$etapa);
    if ($result) {
        $etapa_nombre = $result[0]['nombre_etapa'];
    }
}

$empleado_nombre = '';
if (!empty($empleado)) {
    $result = consultas::get_datos("SELECT emp_nombre, emp_apellido FROM empleado WHERE emp_cod = " . (int)$empleado);
    if ($result) {
        $empleado_nombre = $result[0]['emp_nombre'] . ' ' . $result[0]['emp_apellido'];
    }
}

// Calcular totales
$total_controles = 0;
$total_items = 0;
$total_cantidad = 0;
$total_aprobados = 0;
$total_rechazados = 0;
$total_criticos = 0;
$controles_unicos = [];

if (!empty($controles)) {
    $controles_unicos = array_unique(array_column($controles, 'calidad_id'));
    $total_controles = count($controles_unicos);
    $total_items = count($controles);
    
    // Calcular totales
    foreach ($controles as $item) {
        $total_cantidad += $item['cantidad'];
        $total_rechazados += $item['cantidad_rechazada'];
        $total_criticos += $item['cantidad_critica'];
        
        if ($item['aprobado'] == 'APROBADO') {
            $total_aprobados++;
        }
    }
}

// Calcular porcentajes
$porcentaje_aprobado = $total_items > 0 ? ($total_aprobados / $total_items) * 100 : 0;
$tasa_rechazo = $total_cantidad > 0 ? ($total_rechazados / $total_cantidad) * 100 : 0;
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe Control de Calidad</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 20px; 
            font-size: 14px;
            color: #333;
            line-height: 1.4;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid #2c3e50;
        }
        .header h2 {
            color: #2c3e50;
            margin: 0;
            font-size: 28px;
            font-weight: 700;
        }
        .header h3 {
            color: #7f8c8d;
            margin: 8px 0;
            font-size: 18px;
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
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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
            font-size: 12px;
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
            border-left: 5px solid #3498db;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .resumen-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 15px;
        }
        .resumen-item {
            text-align: center;
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
        }
        .resumen-valor {
            font-size: 32px;
            font-weight: 800;
            color: #2c3e50;
            margin: 10px 0;
        }
        .resumen-label {
            font-size: 13px;
            color: #7f8c8d;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 25px 0;
            font-size: 12px;
            box-shadow: 0 1px 10px rgba(0,0,0,0.1);
            border-radius: 8px;
            overflow: hidden;
        }
        th, td { 
            border: 1px solid #dee2e6; 
            padding: 12px 10px; 
            text-align: left; 
        }
        th { 
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.8px;
        }
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        tr:hover {
            background-color: #e8f4f8;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-bold { font-weight: bold; }
        .calidad-header {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%) !important;
            color: white;
            font-weight: 700;
            font-size: 13px;
        }
        .calidad-header td {
            border-color: #2980b9;
            padding: 15px 10px;
        }
        .estado-aprobado { 
            background-color: #d4edda; 
            color: #155724; 
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .estado-rechazado { 
            background-color: #f8d7da; 
            color: #721c24; 
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .estado-pendiente { 
            background-color: #fff3cd; 
            color: #856404; 
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .estado-proceso { 
            background-color: #d1ecf1; 
            color: #0c5460; 
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .total-calidad {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            color: white;
            font-weight: 700;
        }
        .total-calidad td {
            border-color: #27ae60;
            font-size: 13px;
        }
        .articulo-col {
            max-width: 200px;
        }
        .etapa-col {
            max-width: 150px;
        }
        .observaciones-col {
            max-width: 250px;
        }
        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
            background: #f8f9fa;
            border-radius: 10px;
            margin: 20px 0;
        }
        .footer {
            margin-top: 40px;
            text-align: center;
            color: #7f8c8d;
            font-size: 12px;
            border-top: 2px solid #ecf0f1;
            padding-top: 20px;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .badge-primary { background: #3498db; color: white; }
        .badge-success { background: #27ae60; color: white; }
        .badge-danger { background: #e74c3c; color: white; }
        .badge-warning { background: #f39c12; color: white; }
        .badge-info { background: #17a2b8; color: white; }
        .badge-secondary { background: #95a5a6; color: white; }
        .indicador-calidad {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 5px;
        }
        .calidad-alta { background: #27ae60; }
        .calidad-media { background: #f39c12; }
        .calidad-baja { background: #e74c3c; }
        @media print {
            body { margin: 10px; font-size: 12px; }
            .no-print { display: none; }
            .resumen-grid { grid-template-columns: repeat(4, 1fr); }
            table { font-size: 10px; }
            th, td { padding: 8px 6px; }
            .filters-info { background: #667eea !important; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Encabezado -->
        <div class="header">
            <h2>INFORME DE CONTROL DE CALIDAD</h2>
            <h3>Reporte de Inspecciones y Resultados de Calidad</h3>
        </div>

        <!-- Información de Filtros -->
        <div class="filters-info">
            <div class="filters-grid">
                <div class="filter-item">
                    <strong>Período</strong>
                    <?= date('d/m/Y', strtotime($desde)) ?> - <?= date('d/m/Y', strtotime($hasta)) ?>
                </div>
                <?php if (!empty($resultado_nombre)): ?>
                <div class="filter-item">
                    <strong>Resultado</strong>
                    <?= htmlspecialchars($resultado_nombre) ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($aprobado)): ?>
                <div class="filter-item">
                    <strong>Aprobación</strong>
                    <?= $aprobado == '1' ? 'Aprobado' : 'Rechazado' ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($articulo_nombre)): ?>
                <div class="filter-item">
                    <strong>Artículo</strong>
                    <?= htmlspecialchars($articulo_nombre) ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($etapa_nombre)): ?>
                <div class="filter-item">
                    <strong>Etapa</strong>
                    <?= htmlspecialchars($etapa_nombre) ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($empleado_nombre)): ?>
                <div class="filter-item">
                    <strong>Inspector</strong>
                    <?= htmlspecialchars($empleado_nombre) ?>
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
            <h4 style="margin: 0 0 20px 0; color: #2c3e50; font-size: 18px;">📊 Resumen Ejecutivo de Calidad</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_controles ?></div>
                    <div class="resumen-label">Controles Realizados</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_items ?></div>
                    <div class="resumen-label">Items Inspeccionados</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= number_format($total_cantidad, 0) ?></div>
                    <div class="resumen-label">Cantidad Total</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= number_format($porcentaje_aprobado, 1) ?>%</div>
                    <div class="resumen-label">Tasa de Aprobación</div>
                </div>
            </div>
            
            <!-- Indicadores de Calidad -->
            <div style="margin-top: 20px; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                <div style="text-align: center; padding: 15px; background: #d4edda; border-radius: 8px;">
                    <div style="font-size: 24px; font-weight: 800; color: #155724;"><?= $total_aprobados ?></div>
                    <div style="font-size: 12px; color: #155724; font-weight: 600;">CONTROLES APROBADOS</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #f8d7da; border-radius: 8px;">
                    <div style="font-size: 24px; font-weight: 800; color: #721c24;"><?= $total_items - $total_aprobados ?></div>
                    <div style="font-size: 12px; color: #721c24; font-weight: 600;">CONTROLES RECHAZADOS</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #fff3cd; border-radius: 8px;">
                    <div style="font-size: 24px; font-weight: 800; color: #856404;"><?= number_format($total_rechazados, 0) ?></div>
                    <div style="font-size: 12px; color: #856404; font-weight: 600;">UNIDADES RECHAZADAS</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #f8d7da; border-radius: 8px;">
                    <div style="font-size: 24px; font-weight: 800; color: #721c24;"><?= number_format($total_criticos, 0) ?></div>
                    <div style="font-size: 12px; color: #721c24; font-weight: 600;">DEFECTOS CRÍTICOS</div>
                </div>
            </div>
        </div>

        <!-- Detalle de Controles de Calidad -->
        <?php if (!empty($controles)): ?>
            <?php
            $control_actual = null;
            $items_por_control = 0;
            $cantidad_por_control = 0;
            $rechazados_por_control = 0;
            $criticos_por_control = 0;
            ?>
            
            <?php foreach ($controles as $index => $c): ?>
                <?php if ($control_actual != $c['calidad_id']): ?>
                    <?php if ($control_actual !== null): ?>
                        <!-- Cerrar tabla anterior -->
                        <tr class="total-calidad">
                            <td colspan="9" class="text-right text-bold">
                                RESUMEN CONTROL #<?= $control_actual ?>:
                            </td>
                            <td class="text-center text-bold"><?= number_format($cantidad_por_control, 0) ?></td>
                            <td class="text-center text-bold" style="background: #f8d7da;"><?= number_format($rechazados_por_control, 0) ?></td>
                            <td class="text-center text-bold" style="background: #f8d7da;"><?= number_format($criticos_por_control, 0) ?></td>
                            <td class="text-center text-bold"><?= $items_por_control ?> items</td>
                        </tr>
                        </tbody>
                        </table>
                        <div style="height: 30px;"></div>
                    <?php endif; ?>

                    <!-- Nuevo control -->
                    <?php 
                    $control_actual = $c['calidad_id'];
                    $items_por_control = 0;
                    $cantidad_por_control = 0;
                    $rechazados_por_control = 0;
                    $criticos_por_control = 0;
                    ?>
                    
                    <table>
                        <thead>
                            <tr class="calidad-header">
                                <td colspan="13">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <div>
                                            <strong>CONTROL CALIDAD #<?= $c['calidad_id'] ?></strong> | 
                                            Control Producción: <?= $c['control_id'] ?> |
                                            Inspector: <?= $c['empleado'] ?>
                                        </div>
                                        <div>
                                            <?php
                                            $clase_aprobacion = $c['aprobado'] == 'APROBADO' ? 'estado-aprobado' : 'estado-rechazado';
                                            ?>
                                            <span class="<?= $clase_aprobacion ?>"><?= $c['aprobado'] ?></span>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <tr class="calidad-header">
                                <td colspan="13">
                                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 12px;">
                                        <div>
                                            <strong>Fecha Inspección:</strong> <?= $c['fecha_inspeccion'] ?> |
                                            <strong>Resultado:</strong> <?= $c['resultado'] ?>
                                        </div>
                                        <div>
                                            <?php if (!empty($c['observaciones'])): ?>
                                                <strong>Observaciones:</strong> <?= substr($c['observaciones'], 0, 50) . (strlen($c['observaciones']) > 50 ? '...' : '') ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <th width="4%">#</th>
                                <th width="15%">Artículo</th>
                                <th width="12%">Etapa</th>
                                <th width="10%">Estado</th>
                                <th width="8%">Cantidad</th>
                                <th width="8%">Rechazadas</th>
                                <th width="8%">Críticas</th>
                                <th width="8%">% Rechazo</th>
                                <th width="8%">Calidad</th>
                                <th width="7%">Inspector</th>
                                <th width="12%">Observaciones</th>
                            </tr>
                        </thead>
                        <tbody>
                <?php endif; ?>

                <?php 
                $items_por_control++;
                $cantidad_por_control += $c['cantidad'];
                $rechazados_por_control += $c['cantidad_rechazada'];
                $criticos_por_control += $c['cantidad_critica'];
                
                $porcentaje_rechazo = $c['cantidad'] > 0 ? ($c['cantidad_rechazada'] / $c['cantidad']) * 100 : 0;
                
                // Determinar nivel de calidad
                $nivel_calidad = 'calidad-alta';
                $texto_calidad = 'Alta';
                if ($porcentaje_rechazo > 10) {
                    $nivel_calidad = 'calidad-media';
                    $texto_calidad = 'Media';
                }
                if ($porcentaje_rechazo > 20 || $c['cantidad_critica'] > 0) {
                    $nivel_calidad = 'calidad-baja';
                    $texto_calidad = 'Baja';
                }
                ?>
                
                <tr>
                    <td class="text-center">
                        <span class="badge badge-primary"><?= $items_por_control ?></span>
                    </td>
                    <td class="articulo-col">
                        <strong><?= htmlspecialchars($c['art_descri']) ?></strong>
                    </td>
                    <td class="etapa-col">
                        <span class="badge badge-info"><?= htmlspecialchars($c['nombre_etapa']) ?></span>
                    </td>
                    <td class="text-center">
                        <?php
                        $clase_estado = 'estado-pendiente';
                        $estado_lower = strtolower($c['nombre']);
                        if (strpos($estado_lower, 'proceso') !== false || strpos($estado_lower, 'proces') !== false) {
                            $clase_estado = 'estado-proceso';
                        } elseif (strpos($estado_lower, 'completado') !== false || strpos($estado_lower, 'terminado') !== false) {
                            $clase_estado = 'estado-aprobado';
                        } elseif (strpos($estado_lower, 'cancelado') !== false || strpos($estado_lower, 'rechazado') !== false) {
                            $clase_estado = 'estado-rechazado';
                        }
                        ?>
                        <span class="<?= $clase_estado ?>"><?= $c['nombre'] ?></span>
                    </td>
                    <td class="text-center text-bold">
                        <span class="badge badge-primary"><?= number_format($c['cantidad'], 0) ?></span>
                    </td>
                    <td class="text-center text-bold" style="background: #f8f9fa;">
                        <span class="badge badge-warning"><?= number_format($c['cantidad_rechazada'], 0) ?></span>
                    </td>
                    <td class="text-center text-bold" style="background: #f8f9fa;">
                        <span class="badge badge-danger"><?= number_format($c['cantidad_critica'], 0) ?></span>
                    </td>
                    <td class="text-center text-bold">
                        <span class="badge <?= $porcentaje_rechazo > 10 ? 'badge-warning' : 'badge-success' ?>">
                            <?= number_format($porcentaje_rechazo, 1) ?>%
                        </span>
                    </td>
                    <td class="text-center">
                        <span class="indicador-calidad <?= $nivel_calidad ?>"></span>
                        <span style="font-size: 10px; font-weight: 600;"><?= $texto_calidad ?></span>
                    </td>
                    <td class="text-center"><?= htmlspecialchars($c['empleado']) ?></td>
                    <td class="observaciones-col" style="font-size: 11px;">
                        <?= !empty($c['observaciones']) ? htmlspecialchars(substr($c['observaciones'], 0, 80) . (strlen($c['observaciones']) > 80 ? '...' : '')) : '-' ?>
                    </td>
                </tr>

                <?php if ($index == count($controles) - 1 || $controles[$index + 1]['calidad_id'] != $c['calidad_id']): ?>
                    <!-- Total para el control actual -->
                    <tr class="total-calidad">
                        <td colspan="9" class="text-right text-bold">
                            RESUMEN CONTROL #<?= $control_actual ?>:
                        </td>
                        <td class="text-center text-bold"><?= number_format($cantidad_por_control, 0) ?></td>
                        <td class="text-center text-bold" style="background: #f8d7da;"><?= number_format($rechazados_por_control, 0) ?></td>
                        <td class="text-center text-bold" style="background: #f8d7da;"><?= number_format($criticos_por_control, 0) ?></td>
                        <td class="text-center text-bold"><?= $items_por_control ?> items</td>
                    </tr>
                <?php endif; ?>

            <?php endforeach; ?>
            </tbody>
            </table>

            <!-- Resumen Final -->
            <div style="background: linear-gradient(135deg, #34495e 0%, #2c3e50 100%); color: white; padding: 25px; border-radius: 10px; margin-top: 30px;">
                <h4 style="margin: 0 0 15px 0; text-align: center;">Resumen General de Calidad</h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; text-align: center;">
                    <div>
                        <div style="font-size: 24px; font-weight: 800;"><?= $total_controles ?></div>
                        <div style="font-size: 12px; opacity: 0.9;">Controles Realizados</div>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: 800;"><?= $total_items ?></div>
                        <div style="font-size: 12px; opacity: 0.9;">Items Inspeccionados</div>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: 800;"><?= number_format($total_cantidad, 0) ?></div>
                        <div style="font-size: 12px; opacity: 0.9;">Cantidad Total</div>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: 800;"><?= number_format($tasa_rechazo, 1) ?>%</div>
                        <div style="font-size: 12px; opacity: 0.9;">Tasa de Rechazo</div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="no-data">
                <h4>🔍 No se encontraron controles de calidad</h4>
                <p>No hay registros que coincidan con los criterios de búsqueda seleccionados</p>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Sistema de Gestión de Calidad | Generado el <?= date('d/m/Y \a \l\a\s H:i:s') ?></p>
            <p style="font-size: 11px; opacity: 0.7;">Documento de uso interno - Control Calidad</p>
        </div>
    </div>

    <!-- Botones de acción (solo en pantalla) -->
    <div class="no-print" style="text-align: center; margin-top: 40px; padding: 20px;">
        <button onclick="window.print()" style="padding: 12px 30px; background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); color: white; border: none; border-radius: 25px; cursor: pointer; margin: 5px; font-weight: 600; box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);">
            🖨️ Imprimir Reporte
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