<?php
session_start();
require 'clases/conexion.php';

$desde     = $_GET['fecha_desde'] ?? '';
$hasta     = $_GET['fecha_hasta'] ?? '';
$estado    = $_GET['estado'] ?? '';
$sucursal  = $_GET['sucursal'] ?? '';
$proveedor = $_GET['proveedor'] ?? '';
$usuario   = $_GET['usuario'] ?? '';
$formato   = $_GET['formato'] ?? 'html';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Si el formato es PDF, redirigir al generador de PDF
if ($formato === 'pdf') {
    header("Location: presupuesto_compra_pdf.php?" . http_build_query($_GET));
    exit;
}

// Construir la consulta
$sql = "SELECT * FROM v_presupuesto_compra_cabecera_detalle_result WHERE fecha_presu::date BETWEEN '$desde' AND '$hasta'";

if (!empty($estado)) {
    $sql .= " AND estado_presu = " . (int)$estado;
}

if (!empty($sucursal)) {
    $sql .= " AND id_sucursal = " . (int)$sucursal;
}

if (!empty($proveedor)) {
    $sql .= " AND prv_cod = " . (int)$proveedor;
}

if (!empty($usuario)) {
    $sql .= " AND usu_cod = " . (int)$usuario;
}

$sql .= " ORDER BY presupuesto_id DESC, material";

// Ejecutar consulta
$presupuestos = consultas::get_datos($sql);

// Obtener nombres para mostrar
$sucursal_nombre = '';
if (!empty($sucursal)) {
    $result = consultas::get_datos("SELECT suc_descri FROM sucursal WHERE id_sucursal = " . (int)$sucursal);
    if ($result) {
        $sucursal_nombre = $result[0]['suc_descri'];
    }
}

$proveedor_nombre = '';
if (!empty($proveedor)) {
    $result = consultas::get_datos("SELECT prv_razonsocial FROM proveedor WHERE prv_cod = " . (int)$proveedor);
    if ($result) {
        $proveedor_nombre = $result[0]['prv_razonsocial'];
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
$total_presupuestos = 0;
$total_items = 0;
$total_general = 0;
$presupuestos_unicos = [];

if (!empty($presupuestos)) {
    $presupuestos_unicos = array_unique(array_column($presupuestos, 'presupuesto_id'));
    $total_presupuestos = count($presupuestos_unicos);
    $total_items = count($presupuestos);
    
    // Calcular total general sumando todos los subtotales
    foreach ($presupuestos as $p) {
        $total_general += $p['subtotal'];
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe Presupuesto de Compras</title>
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
        .presupuesto-header {
            background-color: #3498db !important;
            color: white;
            font-weight: bold;
        }
        .presupuesto-header td {
            border-color: #2980b9;
        }
        .total-presupuesto {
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
        .material-col {
            max-width: 250px;
        }
        .monetario {
            font-family: 'Courier New', monospace;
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
            <h2>INFORME DE PRESUPUESTO DE COMPRAS</h2>
            <h3>Reporte Detallado</h3>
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
            <?php if (!empty($proveedor_nombre)): ?>
                <p><strong>Proveedor:</strong> <?= htmlspecialchars($proveedor_nombre) ?></p>
            <?php endif; ?>
            <p><strong>Fecha de generación:</strong> <?= date('d/m/Y H:i:s') ?></p>
        </div>

        <!-- Resumen -->
        <div class="resumen">
            <h4 style="margin: 0 0 15px 0; color: #2c3e50;">Resumen General</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_presupuestos ?></div>
                    <div class="resumen-label">Total Presupuestos</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_items ?></div>
                    <div class="resumen-label">Items Presupuestados</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">
                        <?= !empty($presupuestos) ? count(array_unique(array_column($presupuestos, 'usuario'))) : 0 ?>
                    </div>
                    <div class="resumen-label">Usuarios</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor monetario"><?= number_format($total_general, 2) ?></div>
                    <div class="resumen-label">Monto Total</div>
                </div>
            </div>
        </div>

        <!-- Tabla de Detalles -->
        <?php if (!empty($presupuestos)): ?>
            <?php
            $presupuesto_actual = null;
            $contador_presupuesto = 0;
            ?>
            
            <table>
                <thead>
                    <tr>
                        <th width="8%">Presupuesto</th>
                        <th width="10%">Fecha</th>
                        <th width="12%">Proveedor</th>
                        <th width="10%">Estado</th>
                        <th width="20%">Material</th>
                        <th width="8%">Cantidad</th>
                        <th width="10%">Costo Unit.</th>
                        <th width="12%">Subtotal</th>
                        <th width="10%">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($presupuestos as $index => $p): ?>
                        <?php if ($presupuesto_actual != $p['presupuesto_id']): ?>
                            <?php 
                            $presupuesto_actual = $p['presupuesto_id'];
                            $contador_presupuesto++;
                            ?>
                            <tr class="presupuesto-header">
                                <td colspan="9" class="text-bold">
                                    PRESUPUESTO #<?= $p['presupuesto_id'] ?> | 
                                    FECHA: <?= date('d/m/Y H:i', strtotime($p['fecha_presu'])) ?> | 
                                    PROVEEDOR: <?= $p['prv_razonsocial'] ?> | 
                                    USUARIO: <?= $p['usuario'] ?> |
                                    SUCURSAL: <?= $p['sucursal'] ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                        
                        <tr>
                            <td class="text-center"><?= $p['presupuesto_id'] ?></td>
                            <td class="text-center"><?= date('d/m/Y H:i', strtotime($p['fecha_presu'])) ?></td>
                            <td><?= htmlspecialchars($p['prv_razonsocial']) ?></td>
                            <td class="text-center"><?= htmlspecialchars($p['estado']) ?></td>
                            <td class="material-col"><?= htmlspecialchars($p['material']) ?></td>
                            <td class="text-right"><?= number_format($p['cantidad'], 2) ?></td>
                            <td class="text-right monetario"><?= number_format($p['costo_unitario'], 2) ?></td>
                            <td class="text-right monetario text-bold"><?= number_format($p['subtotal'], 2) ?></td>
                            <td class="text-right monetario text-bold"><?= number_format($p['total'], 2) ?></td>
                        </tr>
                        
                        <!-- Mostrar total del presupuesto cuando cambia al siguiente o es el último -->
                        <?php 
                        $siguiente_presupuesto = isset($presupuestos[$index + 1]) ? $presupuestos[$index + 1]['presupuesto_id'] : null;
                        if ($siguiente_presupuesto != $p['presupuesto_id']):
                        ?>
                            <tr class="total-presupuesto">
                                <td colspan="7" class="text-right text-bold">TOTAL PRESUPUESTO:</td>
                                <td colspan="2" class="text-right monetario text-bold">
                                    <?= number_format($p['total'], 2) ?>
                                </td>
                            </tr>
                            <tr class="total-presupuesto">
                                <td colspan="9" class="text-center">
                                    <em><?= htmlspecialchars($p['totalletra']) ?></em>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    
                    <!-- Total General -->
                    <tr class="total-general">
                        <td colspan="7" class="text-right text-bold">TOTAL GENERAL:</td>
                        <td colspan="2" class="text-right monetario text-bold">
                            <?= number_format($total_general, 2) ?>
                        </td>
                    </tr>
                </tbody>
            </table>

        <?php else: ?>
            <div class="no-data">
                <h4>No se encontraron presupuestos de compras</h4>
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