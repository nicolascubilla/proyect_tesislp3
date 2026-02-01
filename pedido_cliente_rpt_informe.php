<?php
session_start();
require 'clases/conexion.php';

$desde = $_GET['fecha_desde'] ?? '';
$hasta = $_GET['fecha_hasta'] ?? '';
$cliente = $_GET['cliente'] ?? '';
$estado = $_GET['estado'] ?? '';
$sucursal = $_GET['sucursal'] ?? '';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Construir la consulta base para cabeceras
$sql_cabecera = "SELECT * FROM v_pedido_cliente_cabecera 
                 WHERE to_date(ped_fecha, 'DD/MM/YYYY') BETWEEN '$desde' AND '$hasta'";

// Aplicar filtros a cabecera
if (!empty($cliente)) {
    $sql_cabecera .= " AND cli_cod = " . (int)$cliente;
}

if (!empty($estado)) {
    $sql_cabecera .= " AND id_estado = " . (int)$estado;
}

if (!empty($sucursal)) {
    $sql_cabecera .= " AND sucursal = (SELECT suc_descri FROM sucursal WHERE id_sucursal = " . (int)$sucursal . ")";
}

$sql_cabecera .= " ORDER BY to_date(ped_fecha, 'DD/MM/YYYY') DESC, ped_cod DESC";

// Ejecutar consulta de cabeceras
$cabeceras = consultas::get_datos($sql_cabecera);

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

$sucursal_nombre = '';
if (!empty($sucursal)) {
    $result = consultas::get_datos("SELECT suc_descri FROM sucursal WHERE id_sucursal = " . (int)$sucursal);
    if ($result) {
        $sucursal_nombre = $result[0]['suc_descri'];
    }
}

// Calcular totales
$total_pedidos = count($cabeceras);
$total_articulos = 0;
$estados_count = [];
$sucursales_count = [];
$clientes_count = [];

if (!empty($cabeceras)) {
    // Obtener detalles para calcular totales
    $pedidos_ids = array_column($cabeceras, 'ped_cod');
    $pedidos_ids_str = implode(',', $pedidos_ids);
    
    if (!empty($pedidos_ids_str)) {
        $sql_detalles = "SELECT * FROM v_detalle_pedido WHERE ped_cod IN ($pedidos_ids_str)";
        $detalles = consultas::get_datos($sql_detalles);
        $total_articulos = count($detalles);
        
        // Contar por estados, sucursales y clientes
        foreach ($cabeceras as $cabecera) {
            $estado_nom = $cabecera['estado'];
            $sucursal_nom = $cabecera['sucursal'];
            $cliente_nom = $cabecera['cliente'];
            
            if (!isset($estados_count[$estado_nom])) {
                $estados_count[$estado_nom] = 0;
            }
            if (!isset($sucursales_count[$sucursal_nom])) {
                $sucursales_count[$sucursal_nom] = 0;
            }
            if (!isset($clientes_count[$cliente_nom])) {
                $clientes_count[$cliente_nom] = 0;
            }
            
            $estados_count[$estado_nom]++;
            $sucursales_count[$sucursal_nom]++;
            $clientes_count[$cliente_nom]++;
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe de Pedidos de Clientes</title>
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
            border-bottom: 2px solid #28a745;
        }
        .header h2 {
            color: #28a745;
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
            border-left: 4px solid #28a745;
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
            background-color: #28a745; 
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
        .pedido-header {
            background-color: #28a745 !important;
            color: white;
            font-weight: bold;
        }
        .total-pedido {
            background-color: #d4edda !important;
            font-weight: bold;
        }
        .total-general {
            background-color: #28a745 !important;
            color: white;
            font-weight: bold;
            font-size: 14px;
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
            color: #28a745;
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
        .estado-completado {
            background-color: #d4edda;
            color: #155724;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }
        .estado-proceso {
            background-color: #fff3cd;
            color: #856404;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }
        .estado-pendiente {
            background-color: #f8d7da;
            color: #721c24;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }
        .cliente-col {
            max-width: 150px;
        }
        .descripcion-col {
            max-width: 200px;
        }
        .observaciones-col {
            max-width: 180px;
        }
        .articulo-col {
            max-width: 200px;
        }
        .grafico-barra {
            background: #e9ecef;
            height: 8px;
            border-radius: 4px;
            margin-top: 5px;
        }
        .barra-progreso {
            background: #28a745;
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
        @media print {
            body { margin: 10px; font-size: 12px; }
            .no-print { display: none; }
            .resumen-grid { grid-template-columns: repeat(3, 1fr); }
            table { font-size: 10px; }
            th, td { padding: 6px 4px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Encabezado -->
        <div class="header">
            <h2>INFORME DE PEDIDOS DE CLIENTES</h2>
            <h3>Gestión Comercial y Seguimiento</h3>
        </div>

        <!-- Información de Filtros -->
        <div class="filters-info">
            <p><strong>Período:</strong> <?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?></p>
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
            <?php if (!empty($sucursal_nombre)): ?>
                <p><strong>Sucursal:</strong> <?= htmlspecialchars($sucursal_nombre) ?></p>
            <?php else: ?>
                <p><strong>Sucursal:</strong> Todas las sucursales</p>
            <?php endif; ?>
            <p><strong>Fecha de generación:</strong> <?= date('d/m/Y H:i:s') ?></p>
        </div>

        <!-- Resumen -->
        <div class="resumen">
            <h4 style="margin: 0 0 15px 0; color: #0c5460;">Resumen General de Pedidos</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_pedidos ?></div>
                    <div class="resumen-label">Total de Pedidos</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_articulos ?></div>
                    <div class="resumen-label">Artículos Solicitados</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= count($clientes_count) ?></div>
                    <div class="resumen-label">Clientes Diferentes</div>
                </div>
            </div>
        </div>

        <!-- Tabla de Pedidos -->
        <?php if (!empty($cabeceras)): ?>
            
            <?php foreach ($cabeceras as $cabecera): ?>
                <?php
                // Obtener detalles del pedido actual
                $ped_cod = $cabecera['ped_cod'];
                $sql_detalles_pedido = "SELECT * FROM v_detalle_pedido WHERE ped_cod = $ped_cod ORDER BY ped_det_cod";
                $detalles_pedido = consultas::get_datos($sql_detalles_pedido);
                ?>
                
                <!-- Cabecera del Pedido -->
                <div style="background: #28a745; color: white; padding: 15px; border-radius: 5px; margin: 20px 0 10px 0;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                        <div>
                            <strong>PEDIDO #<?= $cabecera['ped_cod'] ?></strong><br>
                            <small>Fecha: <?= $cabecera['ped_fecha'] ?></small>
                        </div>
                        <div>
                            <strong>Cliente:</strong><br>
                            <small><?= htmlspecialchars($cabecera['cliente']) ?></small>
                        </div>
                        <div>
                            <strong>Estado:</strong><br>
                            <span class="<?= 
                                strpos(strtolower($cabecera['estado']), 'complet') !== false ? 'estado-completado' : 
                                (strpos(strtolower($cabecera['estado']), 'proces') !== false ? 'estado-proceso' : 'estado-pendiente')
                            ?>">
                                <?= $cabecera['estado'] ?>
                            </span>
                        </div>
                        <div>
                            <strong>Sucursal:</strong><br>
                            <small><?= $cabecera['sucursal'] ?></small>
                        </div>
                    </div>
                    <?php if (!empty($cabecera['ped_descripcion'])): ?>
                        <div style="margin-top: 10px;">
                            <strong>Descripción:</strong> <?= htmlspecialchars($cabecera['ped_descripcion']) ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($cabecera['ped_observaciones'])): ?>
                        <div style="margin-top: 5px;">
                            <strong>Observaciones:</strong> <?= htmlspecialchars($cabecera['ped_observaciones']) ?>
                        </div>
                    <?php endif; ?>
                    <div style="margin-top: 5px;">
                        <strong>Usuario:</strong> <?= $cabecera['usuario'] ?>
                    </div>
                </div>

                <!-- Detalles del Pedido -->
                <?php if (!empty($detalles_pedido)): ?>
                    <table>
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th width="10%">Código Art.</th>
                                <th width="40%">Artículo</th>
                                <th width="25%">Descripción Detalle</th>
                                <th width="10%" class="text-center">Cantidad</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($detalles_pedido as $index => $detalle): ?>
                                <tr>
                                    <td class="text-center"><?= $index + 1 ?></td>
                                    <td class="text-center"><?= $detalle['art_cod'] ?></td>
                                    <td class="articulo-col"><?= htmlspecialchars($detalle['articulo']) ?></td>
                                    <td class="descripcion-col"><?= htmlspecialchars($detalle['ped_descripcion_detalle']) ?></td>
                                    <td class="text-center"><strong><?= number_format($detalle['ped_cantidad'], 2, ',', '.') ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="total-pedido">
                                <td colspan="4" class="text-right text-bold">TOTAL ARTÍCULOS EN ESTE PEDIDO:</td>
                                <td class="text-center text-bold"><?= count($detalles_pedido) ?></td>
                            </tr>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 5px; margin: 10px 0;">
                        <em>No hay artículos registrados para este pedido</em>
                    </div>
                <?php endif; ?>
                
                <div style="height: 20px;"></div> <!-- Espacio entre pedidos -->
                
            <?php endforeach; ?>

            <!-- Distribución por Estado -->
            <?php if (!empty($estados_count)): ?>
                <div style="margin-top: 30px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                    <h4 style="margin: 0 0 10px 0; color: #2c3e50;">Distribución por Estado de Pedidos</h4>
                    <?php foreach ($estados_count as $estado_nom => $count): ?>
                        <?php
                        $porcentaje = round(($count / $total_pedidos) * 100, 1);
                        ?>
                        <div style="margin-bottom: 8px; font-size: 13px;">
                            <span style="padding: 2px 8px; border-radius: 3px; margin-right: 10px; background: #28a745; color: white;">
                                <?= htmlspecialchars($estado_nom) ?>
                            </span>
                            <span style="float: right; font-weight: bold;">
                                <?= $count ?> pedidos (<?= $porcentaje ?>%)
                            </span>
                            <div class="grafico-barra">
                                <div class="barra-progreso" style="width: <?= $porcentaje ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="no-data">
                <h4>No se encontraron pedidos</h4>
                <p>No hay pedidos que coincidan con los filtros seleccionados</p>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Sistema de Gestión Comercial - Generado el <?= date('d/m/Y \a \l\a\s H:i:s') ?></p>
        </div>
    </div>

    <!-- Botones de acción (solo en pantalla) -->
    <div class="no-print" style="text-align: center; margin-top: 30px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            🖨️ Imprimir
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #95a5a6; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            ❌ Cerrar
        </button>
    </div>
</body>
</html>