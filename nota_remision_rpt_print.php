<?php
session_start();
require 'clases/conexion.php';

$desde = $_GET['fecha_desde'] ?? '';
$hasta = $_GET['fecha_hasta'] ?? '';
$cliente = $_GET['cliente'] ?? '';
$estado = $_GET['estado'] ?? '';
$sucursal = $_GET['sucursal'] ?? '';
$usuario = $_GET['usuario'] ?? '';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Construir la consulta base
$sql = "SELECT * FROM v_nota_remision_venta_completa 
        WHERE fecha BETWEEN '$desde' AND '$hasta'";

// Aplicar filtros
if (!empty($cliente)) {
    $sql .= " AND cli_cod = " . (int)$cliente;
}

if (!empty($estado)) {
    $sql .= " AND id_estado = " . (int)$estado;
}

if (!empty($sucursal)) {
    $sql .= " AND id_sucursal = " . (int)$sucursal;
}

if (!empty($usuario)) {
    $sql .= " AND usu_cod = " . (int)$usuario;
}

$sql .= " ORDER BY fecha DESC, rem_cod DESC, art_cod";

// Ejecutar consulta
$notas_remision = consultas::get_datos($sql);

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

$usuario_nombre = '';
if (!empty($usuario)) {
    $result = consultas::get_datos("SELECT usu_nick FROM usuarios WHERE usu_cod = " . (int)$usuario);
    if ($result) {
        $usuario_nombre = $result[0]['usu_nick'];
    }
}

// Calcular totales
$total_notas = 0;
$total_articulos = 0;
$total_subtotal = 0;
$notas_unicas = [];
$clientes_count = [];
$estados_count = [];
$sucursales_count = [];
$usuarios_count = [];
$articulos_count = [];

if (!empty($notas_remision)) {
    // Obtener notas únicas
    $notas_unicas = array_unique(array_column($notas_remision, 'rem_cod'));
    $total_notas = count($notas_unicas);
    $total_articulos = count($notas_remision);
    
    // Calcular totales y contar distribuciones
    foreach ($notas_remision as $nr) {
        $total_subtotal += $nr['subtotal'];
        
        // Contar por cliente, estado, sucursal, usuario y artículo
        $cliente_nom = $nr['cliente'];
        $estado_nom = $nr['estado'];
        $sucursal_nom = $nr['sucursal'];
        $usuario_nom = $nr['usuario'];
        $articulo_nom = $nr['art_descri'];
        
        if (!isset($clientes_count[$cliente_nom])) {
            $clientes_count[$cliente_nom] = 0;
        }
        if (!isset($estados_count[$estado_nom])) {
            $estados_count[$estado_nom] = 0;
        }
        if (!isset($sucursales_count[$sucursal_nom])) {
            $sucursales_count[$sucursal_nom] = 0;
        }
        if (!isset($usuarios_count[$usuario_nom])) {
            $usuarios_count[$usuario_nom] = 0;
        }
        if (!isset($articulos_count[$articulo_nom])) {
            $articulos_count[$articulo_nom] = 0;
        }
        
        $clientes_count[$cliente_nom]++;
        $estados_count[$estado_nom]++;
        $sucursales_count[$sucursal_nom]++;
        $usuarios_count[$usuario_nom]++;
        $articulos_count[$articulo_nom] += $nr['cantidad'];
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe de Notas de Remisión</title>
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
            border-bottom: 2px solid #fd7e14;
        }
        .header h2 {
            color: #fd7e14;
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
            border-left: 4px solid #fd7e14;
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
            background-color: #fd7e14; 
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
        .nota-header {
            background-color: #fd7e14 !important;
            color: white;
            font-weight: bold;
        }
        .total-nota {
            background-color: #ffe5d0 !important;
            font-weight: bold;
        }
        .total-general {
            background-color: #fd7e14 !important;
            color: white;
            font-weight: bold;
            font-size: 12px;
        }
        .resumen {
            background: #ffe8d6;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border: 1px solid #ffd1b3;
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
            color: #fd7e14;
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
        .cantidad-col {
            background-color: #d4edda;
        }
        .precio-col {
            background-color: #fff3cd;
        }
        .subtotal-col {
            background-color: #d1ecf1;
        }
        .cliente-col {
            max-width: 120px;
        }
        .articulo-col {
            max-width: 150px;
        }
        .observaciones-col {
            max-width: 180px;
        }
        .direccion-col {
            max-width: 150px;
        }
        .grafico-barra {
            background: #e9ecef;
            height: 6px;
            border-radius: 3px;
            margin-top: 3px;
        }
        .barra-progreso {
            background: #fd7e14;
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
        .entrega-info {
            background: #e9ecef;
            padding: 8px;
            border-radius: 3px;
            margin: 5px 0;
            font-size: 10px;
        }
        .estado-entregado {
            background-color: #d4edda;
            color: #155724;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }
        .estado-pendiente {
            background-color: #fff3cd;
            color: #856404;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }
        .estado-cancelado {
            background-color: #f8d7da;
            color: #721c24;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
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
            <h2>INFORME DE NOTAS DE REMISIÓN</h2>
            <h3>Gestión de Entregas y Despachos</h3>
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
            <?php if (!empty($usuario_nombre)): ?>
                <p><strong>Usuario:</strong> <?= htmlspecialchars($usuario_nombre) ?></p>
            <?php else: ?>
                <p><strong>Usuario:</strong> Todos los usuarios</p>
            <?php endif; ?>
            <p><strong>Fecha de generación:</strong> <?= date('d/m/Y H:i:s') ?></p>
        </div>

        <!-- Resumen -->
        <div class="resumen">
            <h4 style="margin: 0 0 15px 0; color: #b35a00;">Resumen General de Notas de Remisión</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_notas ?></div>
                    <div class="resumen-label">Total Notas</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_articulos ?></div>
                    <div class="resumen-label">Artículos Despachados</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_subtotal, 0, ',', '.') ?></div>
                    <div class="resumen-label">Valor Total</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= count($clientes_count) ?></div>
                    <div class="resumen-label">Clientes Atendidos</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= count($sucursales_count) ?></div>
                    <div class="resumen-label">Sucursales</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= count($usuarios_count) ?></div>
                    <div class="resumen-label">Usuarios</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">
                        <?= $total_notas > 0 ? number_format($total_articulos / $total_notas, 1, ',', '.') : '0' ?>
                    </div>
                    <div class="resumen-label">Prom. Art/Nota</div>
                </div>
            </div>
        </div>

        <!-- Tabla de Notas de Remisión -->
        <?php if (!empty($notas_remision)): ?>
            
            <?php
            $nota_actual = null;
            ?>
            
            <?php foreach ($notas_remision as $index => $nr): ?>
                <?php if ($nota_actual != $nr['rem_cod']): ?>
                    <?php 
                    $nota_actual = $nr['rem_cod'];
                    ?>
                    <!-- Cabecera de la Nota de Remisión -->
                    <div style="background: #fd7e14; color: white; padding: 15px; border-radius: 5px; margin: 20px 0 10px 0;">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                            <div>
                                <strong>NOTA REMISIÓN #<?= $nr['rem_cod'] ?></strong><br>
                                <small>Fecha: <?= date('d/m/Y', strtotime($nr['fecha'])) ?></small>
                            </div>
                            <div>
                                <strong>Venta:</strong><br>
                                <small>#<?= $nr['ven_cod'] ?></small>
                            </div>
                            <div>
                                <strong>Cliente:</strong><br>
                                <small><?= htmlspecialchars($nr['cliente']) ?></small>
                            </div>
                            <div>
                                <strong>Estado:</strong><br>
                                <span class="<?= 
                                    strpos(strtolower($nr['estado']), 'entreg') !== false ? 'estado-entregado' : 
                                    (strpos(strtolower($nr['estado']), 'cancel') !== false ? 'estado-cancelado' : 'estado-pendiente')
                                ?>">
                                    <?= $nr['estado'] ?>
                                </span>
                            </div>
                        </div>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 10px;">
                            <div>
                                <strong>Sucursal:</strong> <?= $nr['sucursal'] ?><br>
                                <strong>Usuario:</strong> <?= $nr['usuario'] ?>
                            </div>
                            <div>
                                <strong>N° Remisión:</strong> <?= $nr['nro_remision'] ?><br>
                                <strong>Fecha Entrega:</strong> <?= $nr['fecha_entrega'] ? date('d/m/Y', strtotime($nr['fecha_entrega'])) : 'Pendiente' ?>
                            </div>
                        </div>
                        <?php if (!empty($nr['direccion_entrega'])): ?>
                            <div class="entrega-info">
                                <strong>Dirección Entrega:</strong> <?= htmlspecialchars($nr['direccion_entrega']) ?>
                                <?php if (!empty($nr['persona_recibe'])): ?>
                                    | <strong>Recibe:</strong> <?= htmlspecialchars($nr['persona_recibe']) ?>
                                <?php endif; ?>
                                <?php if (!empty($nr['firma_recibo'])): ?>
                                    | <strong>Firma:</strong> <?= $nr['firma_recibo'] ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($nr['observaciones'])): ?>
                            <div style="margin-top: 10px;">
                                <strong>Observaciones:</strong> <?= htmlspecialchars($nr['observaciones']) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Detalles de la Nota de Remisión -->
                    <table>
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th width="10%">Código</th>
                                <th width="35%">Artículo</th>
                                <th width="15%" class="text-center">Cantidad</th>
                                <th width="15%" class="text-right">Precio Unitario</th>
                                <th width="20%" class="text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                <?php endif; ?>
                
                <tr>
                    <td class="text-center"><?= $nr['art_cod'] ?></td>
                    <td class="text-center"><?= $nr['art_cod'] ?></td>
                    <td class="articulo-col"><?= htmlspecialchars($nr['art_descri']) ?></td>
                    <td class="text-center cantidad-col"><strong><?= number_format($nr['cantidad'], 2, ',', '.') ?></strong></td>
                    <td class="text-right precio-col">Gs. <?= number_format($nr['precio_unitario'], 0, ',', '.') ?></td>
                    <td class="text-right subtotal-col">Gs. <?= number_format($nr['subtotal'], 0, ',', '.') ?></td>
                </tr>
                
                <!-- Mostrar total de la nota cuando cambia al siguiente o es el último -->
                <?php 
                $siguiente_nota = isset($notas_remision[$index + 1]) ? $notas_remision[$index + 1]['rem_cod'] : null;
                if ($siguiente_nota != $nr['rem_cod']):
                    // Calcular total de la nota actual
                    $total_nota_actual = 0;
                    $cantidad_total_nota = 0;
                    foreach ($notas_remision as $item) {
                        if ($item['rem_cod'] == $nr['rem_cod']) {
                            $total_nota_actual += $item['subtotal'];
                            $cantidad_total_nota += $item['cantidad'];
                        }
                    }
                ?>
                            <tr class="total-nota">
                                <td colspan="3" class="text-right text-bold">TOTAL DE LA NOTA DE REMISIÓN:</td>
                                <td class="text-center text-bold"><?= number_format($cantidad_total_nota, 2, ',', '.') ?></td>
                                <td class="text-right">-</td>
                                <td class="text-right text-bold">Gs. <?= number_format($total_nota_actual, 0, ',', '.') ?></td>
                            </tr>
                        </tbody>
                    </table>
                    <div style="height: 20px;"></div> <!-- Espacio entre notas -->
                <?php endif; ?>
                
            <?php endforeach; ?>

            <!-- Distribución por Estado -->
            <?php if (!empty($estados_count)): ?>
                <div style="margin-top: 30px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                    <h4 style="margin: 0 0 10px 0; color: #2c3e50;">Distribución por Estado</h4>
                    <?php foreach ($estados_count as $estado_nom => $count): ?>
                        <?php
                        $porcentaje = round(($count / $total_notas) * 100, 1);
                        ?>
                        <div style="margin-bottom: 8px; font-size: 13px;">
                            <span style="padding: 2px 8px; border-radius: 3px; margin-right: 10px; background: #fd7e14; color: white;">
                                <?= htmlspecialchars($estado_nom) ?>
                            </span>
                            <span style="float: right; font-weight: bold;">
                                <?= $count ?> notas (<?= $porcentaje ?>%)
                            </span>
                            <div class="grafico-barra">
                                <div class="barra-progreso" style="width: <?= $porcentaje ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Top 10 Artículos Más Despachados -->
            <?php if (!empty($articulos_count)): ?>
                <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                    <h4 style="margin: 0 0 10px 0; color: #2c3e50;">Top 10 Artículos Más Despachados</h4>
                    <?php
                    arsort($articulos_count);
                    $top_articulos = array_slice($articulos_count, 0, 10, true);
                    $total_unidades = array_sum($articulos_count);
                    ?>
                    <?php foreach ($top_articulos as $articulo_nom => $cantidad): ?>
                        <?php
                        $porcentaje = round(($cantidad / $total_unidades) * 100, 1);
                        ?>
                        <div style="margin-bottom: 8px; font-size: 13px;">
                            <span style="padding: 2px 8px; border-radius: 3px; margin-right: 10px; background: #28a745; color: white;">
                                <?= htmlspecialchars($articulo_nom) ?>
                            </span>
                            <span style="float: right; font-weight: bold;">
                                <?= number_format($cantidad, 2, ',', '.') ?> unid. (<?= $porcentaje ?>%)
                            </span>
                            <div class="grafico-barra">
                                <div class="barra-progreso" style="width: <?= $porcentaje ?>%; background: #28a745;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Resumen de Entregas -->
            <div style="margin-top: 30px; padding: 20px; background: linear-gradient(135deg, #fd7e14, #ff9c4a); color: white; border-radius: 10px;">
                <h4 style="margin: 0 0 15px 0; text-align: center;">Resumen de Gestión de Entregas</h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; text-align: center;">
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            <?= $total_notas ?>
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">Total Notas</div>
                    </div>
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            <?= $total_articulos ?>
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">Artículos</div>
                    </div>
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            Gs. <?= number_format($total_subtotal, 0, ',', '.') ?>
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">Valor Total</div>
                    </div>
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            <?= $total_notas > 0 ? number_format($total_articulos / $total_notas, 1, ',', '.') : '0' ?>
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">Art/Nota</div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="no-data">
                <h4>No se encontraron notas de remisión</h4>
                <p>No hay notas de remisión que coincidan con los filtros seleccionados</p>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Sistema de Gestión de Logística - Generado el <?= date('d/m/Y \a \l\a\s H:i:s') ?></p>
        </div>
    </div>

    <!-- Botones de acción (solo en pantalla) -->
    <div class="no-print" style="text-align: center; margin-top: 30px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #fd7e14; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            🖨️ Imprimir
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #95a5a6; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            ❌ Cerrar
        </button>
    </div>
</body>
</html>