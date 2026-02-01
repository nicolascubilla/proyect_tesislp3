<?php
session_start();
require 'clases/conexion.php';

$desde    = $_GET['fecha_desde'] ?? '';
$hasta    = $_GET['fecha_hasta'] ?? '';
$estado   = $_GET['estado'] ?? '';
$sucursal = $_GET['sucursal'] ?? '';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Construir la consulta
$sql = "SELECT * FROM v_pedido_compra_detalle WHERE fecha_pedido::date BETWEEN '$desde' AND '$hasta'";

if (!empty($estado)) {
    $sql .= " AND estado = '" . pg_escape_string($estado) . "'";
}

if (!empty($sucursal)) {
    $sql .= " AND id_sucursal = " . (int)$sucursal;
}

$sql .= " ORDER BY id_pedido DESC, material";

// Ejecutar consulta
$pedidos = consultas::get_datos($sql);

// Obtener nombre de sucursal
$sucursal_nombre = '';
if (!empty($sucursal)) {
    $result = consultas::get_datos("SELECT suc_descri FROM sucursal WHERE id_sucursal = " . (int)$sucursal);
    if ($result) {
        $sucursal_nombre = $result[0]['suc_descri'];
    }
}

// Calcular totales
$total_pedidos = 0;
$total_items = 0;
$pedidos_unicos = [];

if (!empty($pedidos)) {
    $pedidos_unicos = array_unique(array_column($pedidos, 'id_pedido'));
    $total_pedidos = count($pedidos_unicos);
    $total_items = count($pedidos);
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe Pedidos de Compras</title>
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
        tr:hover {
            background-color: #e8f4f8;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-bold { font-weight: bold; }
        .pedido-header {
            background-color: #3498db !important;
            color: white;
            font-weight: bold;
        }
        .pedido-header td {
            border-color: #2980b9;
        }
        .estado-pendiente { background-color: #fff3cd; color: #856404; }
        .estado-aprobado { background-color: #d1ecf1; color: #0c5460; }
        .estado-rechazado { background-color: #f8d7da; color: #721c24; }
        .estado-completado { background-color: #d4edda; color: #155724; }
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
        .observacion {
            max-width: 200px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .material-col {
            max-width: 250px;
        }
        @media print {
            body { margin: 10px; font-size: 12px; }
            .no-print { display: none; }
            .resumen-grid { grid-template-columns: repeat(4, 1fr); }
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
            <h2>INFORME DE PEDIDOS DE COMPRAS</h2>
            <h3>Reporte Detallado</h3>
        </div>

        <!-- Información de Filtros -->
        <div class="filters-info">
            <p><strong>Período:</strong> <?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?></p>
            <?php if (!empty($estado)): ?>
                <p><strong>Estado:</strong> <?= htmlspecialchars($estado) ?></p>
            <?php endif; ?>
            <?php if (!empty($sucursal_nombre)): ?>
                <p><strong>Sucursal:</strong> <?= htmlspecialchars($sucursal_nombre) ?></p>
            <?php endif; ?>
            <p><strong>Fecha de generación:</strong> <?= date('d/m/Y H:i:s') ?></p>
        </div>

        <!-- Resumen -->
        <div class="resumen">
            <h4 style="margin: 0 0 15px 0; color: #2c3e50;">Resumen General</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_pedidos ?></div>
                    <div class="resumen-label">Total Pedidos</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_items ?></div>
                    <div class="resumen-label">Items Solicitados</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">
                        <?= !empty($pedidos) ? count(array_unique(array_column($pedidos, 'usuario'))) : 0 ?>
                    </div>
                    <div class="resumen-label">Usuarios</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">
                        <?= !empty($pedidos) ? count(array_unique(array_column($pedidos, 'sucursal'))) : 0 ?>
                    </div>
                    <div class="resumen-label">Sucursales</div>
                </div>
            </div>
        </div>

        <!-- Tabla de Detalles -->
        <?php if (!empty($pedidos)): ?>
            <?php
            $pedido_actual = null;
            $contador_pedido = 0;
            ?>
            
            <table>
                <thead>
                    <tr>
                        <th width="8%">Pedido</th>
                        <th width="10%">Fecha</th>
                        <th width="15%">Usuario</th>
                        <th width="15%">Sucursal</th>
                        <th width="10%">Estado</th>
                        <th width="20%">Material</th>
                        <th width="8%">Cantidad</th>
                        <th width="14%">Observación</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pedidos as $index => $p): ?>
                        <?php if ($pedido_actual != $p['id_pedido']): ?>
                            <?php 
                            $pedido_actual = $p['id_pedido'];
                            $contador_pedido++;
                            ?>
                            <tr class="pedido-header">
                                <td colspan="8" class="text-bold">
                                    PEDIDO #<?= $p['id_pedido'] ?> | 
                                    FECHA: <?= date('d/m/Y', strtotime($p['fecha_pedido'])) ?> | 
                                    USUARIO: <?= $p['usuario'] ?> | 
                                    SUCURSAL: <?= $p['sucursal'] ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                        
                        <?php
                        // Determinar clase del estado
                        $clase_estado = '';
                        $estado_lower = strtolower($p['estado']);
                        if (strpos($estado_lower, 'pendiente') !== false) $clase_estado = 'estado-pendiente';
                        elseif (strpos($estado_lower, 'aprobado') !== false) $clase_estado = 'estado-aprobado';
                        elseif (strpos($estado_lower, 'rechazado') !== false) $clase_estado = 'estado-rechazado';
                        elseif (strpos($estado_lower, 'completado') !== false) $clase_estado = 'estado-completado';
                        ?>
                        
                        <tr>
                            <td class="text-center"><?= $p['id_pedido'] ?></td>
                            <td class="text-center"><?= date('d/m/Y', strtotime($p['fecha_pedido'])) ?></td>
                            <td><?= htmlspecialchars($p['usuario']) ?></td>
                            <td><?= htmlspecialchars($p['sucursal']) ?></td>
                            <td class="text-center <?= $clase_estado ?>">
                                <?= htmlspecialchars($p['estado']) ?>
                            </td>
                            <td class="material-col"><?= htmlspecialchars($p['material']) ?></td>
                            <td class="text-right text-bold"><?= number_format($p['cantidad'], 2) ?></td>
                            <td class="observacion" title="<?= htmlspecialchars($p['observacion']) ?>">
                                <?= !empty($p['observacion']) ? htmlspecialchars($p['observacion']) : '-' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Resumen por Estado -->
            <?php
            $estados_count = [];
            foreach ($pedidos as $p) {
                $estado = $p['estado'];
                if (!isset($estados_count[$estado])) {
                    $estados_count[$estado] = 0;
                }
                $estados_count[$estado]++;
            }
            ?>
            
            <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <h4 style="margin: 0 0 10px 0; color: #2c3e50;">Distribución por Estado</h4>
                <?php foreach ($estados_count as $estado => $count): ?>
                    <?php
                    $porcentaje = round(($count / $total_items) * 100, 1);
                    $clase_estado = '';
                    $estado_lower = strtolower($estado);
                    if (strpos($estado_lower, 'pendiente') !== false) $clase_estado = 'estado-pendiente';
                    elseif (strpos($estado_lower, 'aprobado') !== false) $clase_estado = 'estado-aprobado';
                    elseif (strpos($estado_lower, 'rechazado') !== false) $clase_estado = 'estado-rechazado';
                    elseif (strpos($estado_lower, 'completado') !== false) $clase_estado = 'estado-completado';
                    ?>
                    <div style="margin-bottom: 8px; font-size: 13px;">
                        <span class="<?= $clase_estado ?>" style="padding: 2px 8px; border-radius: 3px; margin-right: 10px;">
                            <?= htmlspecialchars($estado) ?>
                        </span>
                        <span style="float: right;">
                            <?= $count ?> items (<?= $porcentaje ?>%)
                        </span>
                        <div style="background: #e9ecef; height: 8px; border-radius: 4px; margin-top: 5px;">
                            <div style="background: #3498db; height: 100%; width: <?= $porcentaje ?>%; border-radius: 4px;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <div class="no-data">
                <h4>No se encontraron pedidos de compras</h4>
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

    <script>
        window.onload = function() {
            window.print();
            setTimeout(function() {
                // window.close(); // Comentado para permitir ver el resultado
            }, 100);
        };
    </script>
</body>
</html>