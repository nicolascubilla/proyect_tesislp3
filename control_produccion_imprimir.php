<?php
session_start();
require 'clases/conexion.php';

$desde          = $_GET['fecha_desde'] ?? '';
$hasta          = $_GET['fecha_hasta'] ?? '';
$estado_control = $_GET['estado_control'] ?? '';
$sucursal       = $_GET['sucursal'] ?? '';
$articulo       = $_GET['articulo'] ?? '';
$etapa          = $_GET['etapa'] ?? '';
$usuario        = $_GET['usuario'] ?? '';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Consulta principal para control de producción
$sql = "SELECT * FROM v_informe_control_produccion 
        WHERE fecha_avance::date BETWEEN '$desde' AND '$hasta'";

// Aplicar filtros
if (!empty($estado_control)) {
    // Para filtrar por estado del control necesitamos consultar la tabla base
    $sql = "SELECT v.* FROM v_informe_control_produccion v
            JOIN control_produccion cp ON v.control_id = cp.control_id
            WHERE v.fecha_avance::date BETWEEN '$desde' AND '$hasta'
            AND cp.id_estado = " . (int)$estado_control;
}

if (!empty($sucursal)) {
    if (strpos($sql, 'JOIN') !== false) {
        $sql .= " AND cp.id_sucursal = " . (int)$sucursal;
    } else {
        $sql .= " AND EXISTS (SELECT 1 FROM control_produccion cp2 WHERE cp2.control_id = control_id AND cp2.id_sucursal = " . (int)$sucursal . ")";
    }
}

if (!empty($articulo)) {
    if (strpos($sql, 'JOIN') !== false) {
        $sql .= " AND EXISTS (SELECT 1 FROM control_produccion_detalle cpd WHERE cpd.control_id = v.control_id AND cpd.art_cod = " . (int)$articulo . ")";
    } else {
        $sql .= " AND EXISTS (SELECT 1 FROM control_produccion_detalle cpd WHERE cpd.control_id = control_id AND cpd.art_cod = " . (int)$articulo . ")";
    }
}

if (!empty($etapa)) {
    if (strpos($sql, 'JOIN') !== false) {
        $sql .= " AND EXISTS (SELECT 1 FROM control_produccion_detalle cpd WHERE cpd.control_id = v.control_id AND cpd.id_etapa = " . (int)$etapa . ")";
    } else {
        $sql .= " AND EXISTS (SELECT 1 FROM control_produccion_detalle cpd WHERE cpd.control_id = control_id AND cpd.id_etapa = " . (int)$etapa . ")";
    }
}

if (!empty($usuario)) {
    if (strpos($sql, 'JOIN') !== false) {
        $sql .= " AND cp.usu_cod = " . (int)$usuario;
    } else {
        $sql .= " AND EXISTS (SELECT 1 FROM control_produccion cp2 WHERE cp2.control_id = control_id AND cp2.usu_cod = " . (int)$usuario . ")";
    }
}

$sql .= " ORDER BY control_id, descripcion_articulo, nombre_etapa";

// Ejecutar consulta
$controles = consultas::get_datos($sql);

// Obtener nombres para mostrar en el reporte
$sucursal_nombre = '';
if (!empty($sucursal)) {
    $result = consultas::get_datos("SELECT suc_descri FROM sucursal WHERE id_sucursal = " . (int)$sucursal);
    if ($result) {
        $sucursal_nombre = $result[0]['suc_descri'];
    }
}

$estado_control_nombre = '';
if (!empty($estado_control)) {
    $result = consultas::get_datos("SELECT nombre FROM estado WHERE id_estado = " . (int)$estado_control);
    if ($result) {
        $estado_control_nombre = $result[0]['nombre'];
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

$usuario_nombre = '';
if (!empty($usuario)) {
    $result = consultas::get_datos("SELECT usu_nick FROM usuarios WHERE usu_cod = " . (int)$usuario);
    if ($result) {
        $usuario_nombre = $result[0]['usu_nick'];
    }
}

// Calcular totales
$total_controles = 0;
$total_items = 0;
$total_cantidad = 0;
$controles_unicos = [];

if (!empty($controles)) {
    $controles_unicos = array_unique(array_column($controles, 'control_id'));
    $total_controles = count($controles_unicos);
    $total_items = count($controles);
    
    // Calcular cantidad total
    foreach ($controles as $item) {
        $total_cantidad += $item['cantidad'];
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe Control de Producción</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 20px; 
            font-size: 14px;
            color: #333;
            line-height: 1.4;
        }
        .container {
            max-width: 1200px;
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
        .control-header {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%) !important;
            color: white;
            font-weight: 700;
            font-size: 13px;
        }
        .control-header td {
            border-color: #2980b9;
            padding: 15px 10px;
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
        .estado-completado { 
            background-color: #d4edda; 
            color: #155724; 
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .estado-cancelado { 
            background-color: #f8d7da; 
            color: #721c24; 
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .total-control {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            color: white;
            font-weight: 700;
        }
        .total-control td {
            border-color: #27ae60;
            font-size: 13px;
        }
        .articulo-col {
            max-width: 200px;
        }
        .etapa-col {
            max-width: 180px;
        }
        .progreso-bar {
            background: #ecf0f1;
            border-radius: 10px;
            height: 20px;
            margin: 5px 0;
            overflow: hidden;
        }
        .progreso-fill {
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            height: 100%;
            border-radius: 10px;
            transition: width 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 10px;
            font-weight: bold;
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
        .badge-warning { background: #f39c12; color: white; }
        .badge-info { background: #17a2b8; color: white; }
        .badge-secondary { background: #95a5a6; color: white; }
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
            <h2>INFORME DE CONTROL DE PRODUCCIÓN</h2>
            <h3>Reporte de Avances y Etapas de Producción</h3>
        </div>

        <!-- Información de Filtros -->
        <div class="filters-info">
            <div class="filters-grid">
                <div class="filter-item">
                    <strong>Período</strong>
                    <?= date('d/m/Y', strtotime($desde)) ?> - <?= date('d/m/Y', strtotime($hasta)) ?>
                </div>
                <?php if (!empty($estado_control_nombre)): ?>
                <div class="filter-item">
                    <strong>Estado Control</strong>
                    <?= htmlspecialchars($estado_control_nombre) ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($sucursal_nombre)): ?>
                <div class="filter-item">
                    <strong>Sucursal</strong>
                    <?= htmlspecialchars($sucursal_nombre) ?>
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
                <?php if (!empty($usuario_nombre)): ?>
                <div class="filter-item">
                    <strong>Usuario</strong>
                    <?= htmlspecialchars($usuario_nombre) ?>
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
            <h4 style="margin: 0 0 20px 0; color: #2c3e50; font-size: 18px;">📊 Resumen Ejecutivo</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_controles ?></div>
                    <div class="resumen-label">Controles</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_items ?></div>
                    <div class="resumen-label">Items Controlados</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= number_format($total_cantidad, 0) ?></div>
                    <div class="resumen-label">Cantidad Total</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">
                        <?= !empty($controles) ? count(array_unique(array_column($controles, 'descripcion_articulo'))) : 0 ?>
                    </div>
                    <div class="resumen-label">Artículos</div>
                </div>
            </div>
        </div>

        <!-- Detalle de Controles -->
        <?php if (!empty($controles)): ?>
            <?php
            $control_actual = null;
            $items_por_control = 0;
            $cantidad_por_control = 0;
            ?>
            
            <?php foreach ($controles as $index => $c): ?>
                <?php if ($control_actual != $c['control_id']): ?>
                    <?php if ($control_actual !== null): ?>
                        <!-- Cerrar tabla anterior -->
                        <tr class="total-control">
                            <td colspan="7" class="text-right text-bold">
                                TOTAL CONTROL #<?= $control_actual ?>:
                            </td>
                            <td class="text-center text-bold"><?= number_format($cantidad_por_control, 0) ?></td>
                            <td class="text-center text-bold"><?= $items_por_control ?> items</td>
                        </tr>
                        </tbody>
                        </table>
                        <div style="height: 30px;"></div>
                    <?php endif; ?>

                    <!-- Nuevo control -->
                    <?php 
                    $control_actual = $c['control_id'];
                    $items_por_control = 0;
                    $cantidad_por_control = 0;
                    ?>
                    
                    <table>
                        <thead>
                            <tr class="control-header">
                                <td colspan="9">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <div>
                                            <strong>CONTROL #<?= $c['control_id'] ?></strong> | 
                                            Pedido: <?= $c['pedido_id'] ?> |
                                            Sucursal: <?= $c['suc_descri'] ?> |
                                            Usuario: <?= $c['usu_nick'] ?>
                                        </div>
                                        <div>
                                            <?php
                                            $clase_estado = 'estado-pendiente';
                                            $estado_lower = strtolower($c['estado_control']);
                                            if (strpos($estado_lower, 'proceso') !== false || strpos($estado_lower, 'proces') !== false) {
                                                $clase_estado = 'estado-proceso';
                                            } elseif (strpos($estado_lower, 'completado') !== false || strpos($estado_lower, 'terminado') !== false || strpos($estado_lower, 'finalizado') !== false) {
                                                $clase_estado = 'estado-completado';
                                            } elseif (strpos($estado_lower, 'cancelado') !== false) {
                                                $clase_estado = 'estado-cancelado';
                                            }
                                            ?>
                                            <span class="<?= $clase_estado ?>"><?= $c['estado_control'] ?></span>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <tr class="control-header">
                                <td colspan="9">
                                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 12px;">
                                        <div>
                                            <strong>Fecha Avance:</strong> <?= $c['fecha_avance'] ?> |
                                            <strong>Tiempo Invertido:</strong> <?= $c['tiempo_invertido'] ?> horas
                                        </div>
                                        <div>
                                            <strong>Progreso General:</strong> 
                                            <div style="display: inline-block; width: 100px; background: #ecf0f1; border-radius: 10px; height: 15px; margin-left: 10px; overflow: hidden;">
                                                <div style="background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%); height: 100%; width: <?= $c['progreso'] ?>%; border-radius: 10px;"></div>
                                            </div>
                                            <span style="margin-left: 5px;"><?= $c['progreso'] ?>%</span>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <th width="4%">#</th>
                                <th width="20%">Artículo</th>
                                <th width="18%">Etapa</th>
                                <th width="12%">Estado Etapa</th>
                                <th width="10%">Cantidad</th>
                                <th width="10%">Progreso</th>
                                <th width="12%">Tiempo</th>
                                <th width="9%">Usuario</th>
                                <th width="5%">Sucursal</th>
                            </tr>
                        </thead>
                        <tbody>
                <?php endif; ?>

                <?php 
                $items_por_control++;
                $cantidad_por_control += $c['cantidad'];
                ?>
                
                <tr>
                    <td class="text-center">
                        <span class="badge badge-primary"><?= $items_por_control ?></span>
                    </td>
                    <td class="articulo-col">
                        <strong><?= htmlspecialchars($c['descripcion_articulo']) ?></strong>
                    </td>
                    <td class="etapa-col">
                        <span class="badge badge-info"><?= htmlspecialchars($c['nombre_etapa']) ?></span>
                    </td>
                    <td class="text-center">
                        <?php
                        $clase_estado_etapa = 'estado-pendiente';
                        $estado_lower_etapa = strtolower($c['estado']);
                        if (strpos($estado_lower_etapa, 'proceso') !== false || strpos($estado_lower_etapa, 'proces') !== false) {
                            $clase_estado_etapa = 'estado-proceso';
                        } elseif (strpos($estado_lower_etapa, 'completado') !== false || strpos($estado_lower_etapa, 'terminado') !== false || strpos($estado_lower_etapa, 'finalizado') !== false) {
                            $clase_estado_etapa = 'estado-completado';
                        } elseif (strpos($estado_lower_etapa, 'cancelado') !== false) {
                            $clase_estado_etapa = 'estado-cancelado';
                        }
                        ?>
                        <span class="<?= $clase_estado_etapa ?>"><?= $c['estado'] ?></span>
                    </td>
                    <td class="text-center text-bold">
                        <span class="badge badge-success"><?= number_format($c['cantidad'], 0) ?></span>
                    </td>
                    <td>
                        <div class="progreso-bar">
                            <div class="progreso-fill" style="width: <?= $c['progreso'] ?>%;">
                                <?= $c['progreso'] ?>%
                            </div>
                        </div>
                    </td>
                    <td class="text-center">
                        <span class="badge badge-warning"><?= $c['tiempo_invertido'] ?>h</span>
                    </td>
                    <td><?= htmlspecialchars($c['usu_nick']) ?></td>
                    <td class="text-center"><?= htmlspecialchars($c['suc_descri']) ?></td>
                </tr>

                <!-- Mostrar comentarios si existen -->
                <?php if (!empty($c['comentarios'])): ?>
                <tr>
                    <td colspan="9" style="background: #fffde7; font-size: 11px; padding: 8px 10px;">
                        <strong>📝 Comentarios:</strong> <?= htmlspecialchars($c['comentarios']) ?>
                    </td>
                </tr>
                <?php endif; ?>

                <?php if ($index == count($controles) - 1 || $controles[$index + 1]['control_id'] != $c['control_id']): ?>
                    <!-- Total para el control actual -->
                    <tr class="total-control">
                        <td colspan="7" class="text-right text-bold">
                            TOTAL CONTROL #<?= $control_actual ?>:
                        </td>
                        <td class="text-center text-bold"><?= number_format($cantidad_por_control, 0) ?></td>
                        <td class="text-center text-bold"><?= $items_por_control ?> items</td>
                    </tr>
                <?php endif; ?>

            <?php endforeach; ?>
            </tbody>
            </table>

            <!-- Resumen Final -->
            <div style="background: linear-gradient(135deg, #34495e 0%, #2c3e50 100%); color: white; padding: 25px; border-radius: 10px; margin-top: 30px;">
                <h4 style="margin: 0 0 15px 0; text-align: center;">Resumen General Consolidado</h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; text-align: center;">
                    <div>
                        <div style="font-size: 24px; font-weight: 800;"><?= $total_controles ?></div>
                        <div style="font-size: 12px; opacity: 0.9;">Controles</div>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: 800;"><?= $total_items ?></div>
                        <div style="font-size: 12px; opacity: 0.9;">Items Controlados</div>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: 800;"><?= number_format($total_cantidad, 0) ?></div>
                        <div style="font-size: 12px; opacity: 0.9;">Cantidad Total</div>
                    </div>
                    <div>
                        <div style="font-size: 24px; font-weight: 800;">
                            <?= !empty($controles) ? count(array_unique(array_column($controles, 'descripcion_articulo'))) : 0 ?>
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">Artículos</div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="no-data">
                <h4>📊 No se encontraron controles de producción</h4>
                <p>No hay registros que coincidan con los criterios de búsqueda seleccionados</p>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Sistema de Gestión de Producción | Generado el <?= date('d/m/Y \a \l\a\s H:i:s') ?></p>
            <p style="font-size: 11px; opacity: 0.7;">Documento de uso interno</p>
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