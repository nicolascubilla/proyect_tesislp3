<?php
session_start();
require 'clases/conexion.php';

$desde    = $_GET['fecha_desde'] ?? '';
$hasta    = $_GET['fecha_hasta'] ?? '';
$sucursal = $_GET['sucursal'] ?? '';
$usuario  = $_GET['usuario'] ?? '';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Construir la consulta
$sql = "SELECT * FROM v_ajustes_compras_cabecera_detalle 
        WHERE to_date(fecha_ajuste, 'DD/MM/YYYY') BETWEEN '$desde' AND '$hasta'";

if (!empty($sucursal)) {
    $sql .= " AND id_sucursal = " . (int)$sucursal;
}

if (!empty($usuario)) {
    $sql .= " AND usu_cod = " . (int)$usuario;
}

$sql .= " ORDER BY id_ajuste DESC, nombre_material";

// Ejecutar consulta
$ajustes = consultas::get_datos($sql);

// Obtener nombres para mostrar en filtros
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
$total_ajustes = 0;
$total_items = 0;
$total_cantidad_ajustada = 0;
$ajustes_unicos = [];

if (!empty($ajustes)) {
    $ajustes_unicos = array_unique(array_column($ajustes, 'id_ajuste'));
    $total_ajustes = count($ajustes_unicos);
    $total_items = count($ajustes);
    
    // Calcular total de cantidad ajustada
    foreach ($ajustes as $a) {
        $total_cantidad_ajustada += $a['cantidad_ajustada'];
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe Ajustes de Compras</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 20px; 
            font-size: 14px;
            color: #333;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #2c3e50;
        }
        .header h2 {
            color: #2c3e50;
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
            border-left: 4px solid #3498db;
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
            background-color: #2c3e50; 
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
        .ajuste-header {
            background-color: #3498db !important;
            color: white;
            font-weight: bold;
        }
        .ajuste-header td {
            border-color: #2980b9;
        }
        .total-ajuste {
            background-color: #e8f4f8 !important;
            font-weight: bold;
        }
        .total-general {
            background-color: #2c3e50 !important;
            color: white;
            font-weight: bold;
            font-size: 14px;
        }
        .resumen {
            background: #e8f4f8;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border: 1px solid #b8daff;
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
            color: #2c3e50;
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
        .cantidad-positiva { color: #28a745; font-weight: bold; }
        .cantidad-negativa { color: #dc3545; font-weight: bold; }
        .descripcion-col {
            max-width: 300px;
        }
        @media print {
            body { margin: 10px; font-size: 12px; }
            .no-print { display: none; }
            .resumen-grid { grid-template-columns: repeat(3, 1fr); }
            table { font-size: 10px; }
            th, td { padding: 6px 4px; }
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            color: #7f8c8d;
            font-size: 11px;
            border-top: 1px solid #dee2e6;
            padding-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Encabezado -->
        <div class="header">
            <h2>INFORME DE AJUSTES DE COMPRAS</h2>
            <h3>Reporte de Ajustes de Inventario</h3>
        </div>

        <!-- Información de Filtros -->
        <div class="filters-info">
            <p><strong>Período:</strong> <?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?></p>
            <?php if (!empty($sucursal_nombre)): ?>
                <p><strong>Sucursal:</strong> <?= htmlspecialchars($sucursal_nombre) ?></p>
            <?php endif; ?>
            <?php if (!empty($usuario_nombre)): ?>
                <p><strong>Usuario:</strong> <?= htmlspecialchars($usuario_nombre) ?></p>
            <?php endif; ?>
            <p><strong>Fecha de generación:</strong> <?= date('d/m/Y H:i:s') ?></p>
        </div>

        <!-- Resumen -->
        <div class="resumen">
            <h4 style="margin: 0 0 15px 0; color: #2c3e50;">Resumen General</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_ajustes ?></div>
                    <div class="resumen-label">Total Ajustes</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_items ?></div>
                    <div class="resumen-label">Items Ajustados</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor <?= $total_cantidad_ajustada >= 0 ? 'cantidad-positiva' : 'cantidad-negativa' ?>">
                        <?= number_format($total_cantidad_ajustada, 2) ?>
                    </div>
                    <div class="resumen-label">Cantidad Total Ajustada</div>
                </div>
            </div>
        </div>

        <!-- Tabla de Detalles -->
        <?php if (!empty($ajustes)): ?>
            <?php
            $ajuste_actual = null;
            $contador_ajuste = 0;
            ?>
            
            <table>
                <thead>
                    <tr>
                        <th width="8%">Ajuste ID</th>
                        <th width="12%">Fecha</th>
                        <th width="12%">Usuario</th>
                        <th width="15%">Sucursal</th>
                        <th width="25%">Descripción</th>
                        <th width="20%">Material</th>
                        <th width="8%">Cantidad Ajustada</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ajustes as $index => $a): ?>
                        <?php if ($ajuste_actual != $a['id_ajuste']): ?>
                            <?php 
                            $ajuste_actual = $a['id_ajuste'];
                            $contador_ajuste++;
                            ?>
                            <tr class="ajuste-header">
                                <td colspan="7" class="text-bold">
                                    AJUSTE #<?= $a['id_ajuste'] ?> | 
                                    FECHA: <?= $a['fecha_ajuste'] ?> | 
                                    USUARIO: <?= $a['usu_nick'] ?> |
                                    SUCURSAL: <?= $a['sucursal'] ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                        
                        <tr>
                            <td class="text-center"><?= $a['id_ajuste'] ?></td>
                            <td class="text-center"><?= $a['fecha_ajuste'] ?></td>
                            <td><?= htmlspecialchars($a['usu_nick']) ?></td>
                            <td><?= htmlspecialchars($a['sucursal']) ?></td>
                            <td class="descripcion-col"><?= htmlspecialchars($a['descripcion']) ?></td>
                            <td><?= htmlspecialchars($a['nombre_material']) ?></td>
                            <td class="text-right <?= $a['cantidad_ajustada'] >= 0 ? 'cantidad-positiva' : 'cantidad-negativa' ?>">
                                <?= number_format($a['cantidad_ajustada'], 2) ?>
                            </td>
                        </tr>
                        
                        <!-- Mostrar resumen del ajuste cuando cambia al siguiente o es el último -->
                        <?php 
                        $siguiente_ajuste = isset($ajustes[$index + 1]) ? $ajustes[$index + 1]['id_ajuste'] : null;
                        if ($siguiente_ajuste != $a['id_ajuste']):
                            // Calcular total del ajuste actual
                            $total_ajuste_actual = 0;
                            foreach ($ajustes as $item) {
                                if ($item['id_ajuste'] == $a['id_ajuste']) {
                                    $total_ajuste_actual += $item['cantidad_ajustada'];
                                }
                            }
                        ?>
                            <tr class="total-ajuste">
                                <td colspan="6" class="text-right text-bold">TOTAL DEL AJUSTE:</td>
                                <td class="text-right text-bold <?= $total_ajuste_actual >= 0 ? 'cantidad-positiva' : 'cantidad-negativa' ?>">
                                    <?= number_format($total_ajuste_actual, 2) ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    
                    <!-- Total General -->
                    <tr class="total-general">
                        <td colspan="6" class="text-right text-bold">TOTAL GENERAL:</td>
                        <td class="text-right text-bold <?= $total_cantidad_ajustada >= 0 ? 'cantidad-positiva' : 'cantidad-negativa' ?>">
                            <?= number_format($total_cantidad_ajustada, 2) ?>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Resumen por Sucursal -->
            <?php
            $sucursales_count = [];
            $sucursales_totales = [];
            
            foreach ($ajustes as $a) {
                $sucursal_nom = $a['sucursal'];
                if (!isset($sucursales_count[$sucursal_nom])) {
                    $sucursales_count[$sucursal_nom] = 0;
                    $sucursales_totales[$sucursal_nom] = 0;
                }
                $sucursales_count[$sucursal_nom]++;
                $sucursales_totales[$sucursal_nom] += $a['cantidad_ajustada'];
            }
            ?>
            
            <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <h4 style="margin: 0 0 10px 0; color: #2c3e50;">Distribución por Sucursal</h4>
                <?php foreach ($sucursales_count as $sucursal_nom => $count): ?>
                    <?php
                    $porcentaje = round(($count / $total_items) * 100, 1);
                    $total_sucursal = $sucursales_totales[$sucursal_nom];
                    ?>
                    <div style="margin-bottom: 8px; font-size: 13px;">
                        <span style="padding: 2px 8px; border-radius: 3px; margin-right: 10px; background: #3498db; color: white;">
                            <?= htmlspecialchars($sucursal_nom) ?>
                        </span>
                        <span style="float: right; font-weight: bold;" class="<?= $total_sucursal >= 0 ? 'cantidad-positiva' : 'cantidad-negativa' ?>">
                            <?= number_format($total_sucursal, 2) ?> (<?= $count ?> items - <?= $porcentaje ?>%)
                        </span>
                        <div style="background: #e9ecef; height: 8px; border-radius: 4px; margin-top: 5px;">
                            <div style="background: #3498db; height: 100%; width: <?= $porcentaje ?>%; border-radius: 4px;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <div class="no-data">
                <h4>No se encontraron ajustes de compras</h4>
                <p>No hay registros que coincidan con los filtros seleccionados</p>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Sistema de Gestión - Generado el <?= date('d/m/Y \a \l\a\s H:i:s') ?></p>
        </div>
    </div>

    <!-- Botones de acción (solo en pantalla) -->
    <div class="no-print" style="text-align: center; margin-top: 30px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #3498db; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            🖨️ Imprimir
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #95a5a6; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            ❌ Cerrar
        </button>
    </div>
</body>
</html>