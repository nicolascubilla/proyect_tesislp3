<?php
session_start();
require 'clases/conexion.php';

$desde = $_GET['fecha_desde'] ?? '';
$hasta = $_GET['fecha_hasta'] ?? '';
$tipo_comprobante = $_GET['tipo_comprobante'] ?? '';
$estado = $_GET['estado'] ?? '';
$sucursal = $_GET['sucursal'] ?? '';
$usuario = $_GET['usuario'] ?? '';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Construir la consulta base
$sql = "SELECT * FROM v_nota_credito_ventas_completo 
        WHERE fecha BETWEEN '$desde' AND '$hasta'";

// Aplicar filtros
if (!empty($tipo_comprobante)) {
    $sql .= " AND id_tipo_comprobante = " . (int)$tipo_comprobante;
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

$sql .= " ORDER BY fecha DESC, nc_cod DESC, nc_det_cod";

// Ejecutar consulta
$notas_credito = consultas::get_datos($sql);

// Obtener nombres para mostrar en filtros
$tipo_comprobante_nombre = '';
if (!empty($tipo_comprobante)) {
    $result = consultas::get_datos("SELECT descripcion FROM tipos_comprobante WHERE id_tipo = " . (int)$tipo_comprobante);
    if ($result) {
        $tipo_comprobante_nombre = $result[0]['descripcion'];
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
$total_iva = 0;
$total_general = 0;
$notas_unicas = [];
$comprobantes_count = [];
$estados_count = [];
$sucursales_count = [];
$usuarios_count = [];
$motivos_count = [];

if (!empty($notas_credito)) {
    // Obtener notas únicas
    $notas_unicas = array_unique(array_column($notas_credito, 'nc_cod'));
    $total_notas = count($notas_unicas);
    $total_articulos = count($notas_credito);
    
    // Calcular totales y contar distribuciones
    foreach ($notas_credito as $nc) {
        $total_subtotal += $nc['subtotal'];
        $total_iva += $nc['iva'];
        $total_general += $nc['total'];
        
        // Contar por comprobante, estado, sucursal, usuario y motivo
        $comprobante_nom = $nc['descripcion'];
        $estado_nom = $nc['nombre'];
        $sucursal_nom = $nc['suc_descri'];
        $usuario_nom = $nc['usu_nick'];
        $motivo_nom = $nc['motivo'] ?: 'Sin motivo';
        
        if (!isset($comprobantes_count[$comprobante_nom])) {
            $comprobantes_count[$comprobante_nom] = 0;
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
        if (!isset($motivos_count[$motivo_nom])) {
            $motivos_count[$motivo_nom] = 0;
        }
        
        $comprobantes_count[$comprobante_nom]++;
        $estados_count[$estado_nom]++;
        $sucursales_count[$sucursal_nom]++;
        $usuarios_count[$usuario_nom]++;
        $motivos_count[$motivo_nom]++;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe de Notas de Crédito de Ventas</title>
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
            border-bottom: 2px solid #3498db;
        }
        .header h2 {
            color: #3498db;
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
            font-size: 11px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        th, td { 
            border: 1px solid #dee2e6; 
            padding: 8px 6px; 
            text-align: left; 
        }
        th { 
            background-color: #3498db; 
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
            background-color: #3498db !important;
            color: white;
            font-weight: bold;
        }
        .total-nota {
            background-color: #d6eaf8 !important;
            font-weight: bold;
        }
        .total-general {
            background-color: #3498db !important;
            color: white;
            font-weight: bold;
            font-size: 12px;
        }
        .resumen {
            background: #d6eaf8;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border: 1px solid #aed6f1;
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
            color: #3498db;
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
        .iva-col {
            background-color: #e2e3e5;
        }
        .total-col {
            background-color: #3498db;
            color: white;
            font-weight: bold;
        }
        .articulo-col {
            max-width: 150px;
        }
        .motivo-col {
            max-width: 120px;
        }
        .grafico-barra {
            background: #e9ecef;
            height: 6px;
            border-radius: 3px;
            margin-top: 3px;
        }
        .barra-progreso {
            background: #3498db;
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
        .motivo-info {
            background: #e9ecef;
            padding: 8px;
            border-radius: 3px;
            margin: 5px 0;
            font-size: 10px;
        }
        .estado-activo {
            background-color: #d4edda;
            color: #155724;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }
        .estado-inactivo {
            background-color: #f8d7da;
            color: #721c24;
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
            <h2>INFORME DE NOTAS DE CRÉDITO DE VENTAS</h2>
            <h3>Gestión de Devoluciones y Ajustes</h3>
        </div>

        <!-- Información de Filtros -->
        <div class="filters-info">
            <p><strong>Período:</strong> <?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?></p>
            <?php if (!empty($tipo_comprobante_nombre)): ?>
                <p><strong>Tipo Comprobante:</strong> <?= htmlspecialchars($tipo_comprobante_nombre) ?></p>
            <?php else: ?>
                <p><strong>Tipo Comprobante:</strong> Todos los tipos</p>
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
            <h4 style="margin: 0 0 15px 0; color: #1a5276;">Resumen General de Notas de Crédito</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_notas ?></div>
                    <div class="resumen-label">Total Notas</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_articulos ?></div>
                    <div class="resumen-label">Artículos Devueltos</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_subtotal, 0, ',', '.') ?></div>
                    <div class="resumen-label">Subtotal</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_iva, 0, ',', '.') ?></div>
                    <div class="resumen-label">IVA Devuelto</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_general, 0, ',', '.') ?></div>
                    <div class="resumen-label">Total General</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">
                        <?= $total_general > 0 ? number_format(($total_iva / $total_general) * 100, 1, ',', '.') : '0' ?>%
                    </div>
                    <div class="resumen-label">% IVA</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= count($motivos_count) ?></div>
                    <div class="resumen-label">Motivos Diferentes</div>
                </div>
            </div>
        </div>

        <!-- Tabla de Notas de Crédito -->
        <?php if (!empty($notas_credito)): ?>
            
            <?php
            $nota_actual = null;
            ?>
            
            <?php foreach ($notas_credito as $index => $nc): ?>
                <?php if ($nota_actual != $nc['nc_cod']): ?>
                    <?php 
                    $nota_actual = $nc['nc_cod'];
                    ?>
                    <!-- Cabecera de la Nota de Crédito -->
                    <div style="background: #3498db; color: white; padding: 15px; border-radius: 5px; margin: 20px 0 10px 0;">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                            <div>
                                <strong>NOTA CRÉDITO #<?= $nc['nc_cod'] ?></strong><br>
                                <small>Fecha: <?= date('d/m/Y', strtotime($nc['fecha'])) ?></small>
                            </div>
                            <div>
                                <strong>Venta:</strong><br>
                                <small>#<?= $nc['ven_cod'] ?></small>
                            </div>
                            <div>
                                <strong>Cliente:</strong><br>
                                <small>Código: <?= $nc['cli_cod'] ?></small>
                            </div>
                            <div>
                                <strong>Estado:</strong><br>
                                <span class="<?= 
                                    strpos(strtolower($nc['nombre']), 'activ') !== false ? 'estado-activo' : 
                                    (strpos(strtolower($nc['nombre']), 'cancel') !== false ? 'estado-inactivo' : 'estado-proceso')
                                ?>">
                                    <?= $nc['nombre'] ?>
                                </span>
                            </div>
                        </div>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 10px;">
                            <div>
                                <strong>Comprobante:</strong> <?= $nc['descripcion'] ?><br>
                                <strong>Número:</strong> <?= $nc['nro_comprobante'] ?>
                            </div>
                            <div>
                                <strong>Sucursal:</strong> <?= $nc['suc_descri'] ?><br>
                                <strong>Usuario:</strong> <?= $nc['usu_nick'] ?>
                            </div>
                        </div>
                        <?php if (!empty($nc['motivo'])): ?>
                            <div class="motivo-info">
                                <strong>Motivo:</strong> <?= htmlspecialchars($nc['motivo']) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Detalles de la Nota de Crédito -->
                    <table>
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th width="10%">Código</th>
                                <th width="30%">Artículo</th>
                                <th width="10%" class="text-center">Cantidad</th>
                                <th width="12%" class="text-right">Precio Unitario</th>
                                <th width="12%" class="text-right">Subtotal</th>
                                <th width="11%" class="text-right">IVA</th>
                                <th width="10%" class="text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                <?php endif; ?>
                
                <tr>
                    <td class="text-center"><?= $nc['nc_det_cod'] ?></td>
                    <td class="text-center"><?= $nc['art_cod'] ?></td>
                    <td class="articulo-col"><?= htmlspecialchars($nc['articulo']) ?></td>
                    <td class="text-center cantidad-col"><strong><?= number_format($nc['cantidad'], 2, ',', '.') ?></strong></td>
                    <td class="text-right precio-col">Gs. <?= number_format($nc['precio_unitario'], 0, ',', '.') ?></td>
                    <td class="text-right subtotal-col">Gs. <?= number_format($nc['subtotal'], 0, ',', '.') ?></td>
                    <td class="text-right iva-col">Gs. <?= number_format($nc['iva'], 0, ',', '.') ?></td>
                    <td class="text-right total-col">Gs. <?= number_format($nc['total'], 0, ',', '.') ?></td>
                </tr>
                
                <!-- Mostrar total de la nota cuando cambia al siguiente o es el último -->
                <?php 
                $siguiente_nota = isset($notas_credito[$index + 1]) ? $notas_credito[$index + 1]['nc_cod'] : null;
                if ($siguiente_nota != $nc['nc_cod']):
                    // Calcular total de la nota actual
                    $total_nota_actual = 0;
                    $subtotal_nota_actual = 0;
                    $iva_nota_actual = 0;
                    $cantidad_total_nota = 0;
                    foreach ($notas_credito as $item) {
                        if ($item['nc_cod'] == $nc['nc_cod']) {
                            $total_nota_actual += $item['total'];
                            $subtotal_nota_actual += $item['subtotal'];
                            $iva_nota_actual += $item['iva'];
                            $cantidad_total_nota += $item['cantidad'];
                        }
                    }
                ?>
                            <tr class="total-nota">
                                <td colspan="3" class="text-right text-bold">TOTAL DE LA NOTA DE CRÉDITO:</td>
                                <td class="text-center text-bold"><?= number_format($cantidad_total_nota, 2, ',', '.') ?></td>
                                <td class="text-right">-</td>
                                <td class="text-right text-bold">Gs. <?= number_format($subtotal_nota_actual, 0, ',', '.') ?></td>
                                <td class="text-right text-bold">Gs. <?= number_format($iva_nota_actual, 0, ',', '.') ?></td>
                                <td class="text-right text-bold">Gs. <?= number_format($total_nota_actual, 0, ',', '.') ?></td>
                            </tr>
                        </tbody>
                    </table>
                    <div style="height: 20px;"></div> <!-- Espacio entre notas -->
                <?php endif; ?>
                
            <?php endforeach; ?>

            <!-- Distribución por Motivo -->
            <?php if (!empty($motivos_count)): ?>
                <div style="margin-top: 30px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                    <h4 style="margin: 0 0 10px 0; color: #2c3e50;">Distribución por Motivo de Devolución</h4>
                    <?php foreach ($motivos_count as $motivo_nom => $count): ?>
                        <?php
                        $porcentaje = round(($count / $total_notas) * 100, 1);
                        ?>
                        <div style="margin-bottom: 8px; font-size: 13px;">
                            <span style="padding: 2px 8px; border-radius: 3px; margin-right: 10px; background: #3498db; color: white;">
                                <?= htmlspecialchars($motivo_nom) ?>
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

            <!-- Distribución por Estado -->
            <?php if (!empty($estados_count)): ?>
                <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                    <h4 style="margin: 0 0 10px 0; color: #2c3e50;">Distribución por Estado</h4>
                    <?php foreach ($estados_count as $estado_nom => $count): ?>
                        <?php
                        $porcentaje = round(($count / $total_notas) * 100, 1);
                        ?>
                        <div style="margin-bottom: 8px; font-size: 13px;">
                            <span style="padding: 2px 8px; border-radius: 3px; margin-right: 10px; background: #28a745; color: white;">
                                <?= htmlspecialchars($estado_nom) ?>
                            </span>
                            <span style="float: right; font-weight: bold;">
                                <?= $count ?> notas (<?= $porcentaje ?>%)
                            </span>
                            <div class="grafico-barra">
                                <div class="barra-progreso" style="width: <?= $porcentaje ?>%; background: #28a745;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Resumen de Impacto Financiero -->
            <div style="margin-top: 30px; padding: 20px; background: linear-gradient(135deg, #3498db, #5dade2); color: white; border-radius: 10px;">
                <h4 style="margin: 0 0 15px 0; text-align: center;">Resumen de Impacto Financiero</h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; text-align: center;">
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            Gs. <?= number_format($total_general, 0, ',', '.') ?>
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">Total Devuelto</div>
                    </div>
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            Gs. <?= number_format($total_iva, 0, ',', '.') ?>
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">IVA Devuelto</div>
                    </div>
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            <?= $total_notas ?>
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">Total Notas</div>
                    </div>
                    <div>
                        <div style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
                            <?= number_format($total_general / $total_notas, 0, ',', '.') ?>
                        </div>
                        <div style="font-size: 12px; opacity: 0.9;">Promedio/Nota</div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="no-data">
                <h4>No se encontraron notas de crédito</h4>
                <p>No hay notas de crédito que coincidan con los filtros seleccionados</p>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Sistema de Gestión de Créditos - Generado el <?= date('d/m/Y \a \l\a\s H:i:s') ?></p>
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