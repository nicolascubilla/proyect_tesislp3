<?php
session_start();
require 'clases/conexion.php';

$desde    = $_GET['fecha_desde'] ?? '';
$hasta    = $_GET['fecha_hasta'] ?? '';
$articulo = $_GET['articulo'] ?? '';
$empleado = $_GET['empleado'] ?? '';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Construir la consulta
$sql = "SELECT * FROM v_mermas 
        WHERE to_date(fecha_merma, 'DD/MM/YYYY') BETWEEN '$desde' AND '$hasta'";

if (!empty($articulo)) {
    $sql .= " AND art_cod = " . (int)$articulo;
}

if (!empty($empleado)) {
    $sql .= " AND emp_cod = " . (int)$empleado;
}

$sql .= " ORDER BY merma_id DESC, art_descri";

// Ejecutar consulta
$mermas = consultas::get_datos($sql);

// Obtener nombres para mostrar en filtros
$articulo_nombre = '';
if (!empty($articulo)) {
    $result = consultas::get_datos("SELECT art_descri FROM articulo WHERE art_cod = " . (int)$articulo);
    if ($result) {
        $articulo_nombre = $result[0]['art_descri'];
    }
}

$empleado_nombre = '';
if (!empty($empleado)) {
    $result = consultas::get_datos("SELECT emp_nombre, emp_apellido FROM empleado WHERE emp_cod = " . (int)$empleado);
    if ($result) {
        $empleado_nombre = $result[0]['emp_apellido'] . ', ' . $result[0]['emp_nombre'];
    }
}

// Calcular totales
$total_mermas = 0;
$total_items = 0;
$total_cantidad_perdida = 0;
$mermas_unicas = [];

if (!empty($mermas)) {
    $mermas_unicas = array_unique(array_column($mermas, 'merma_id'));
    $total_mermas = count($mermas_unicas);
    $total_items = count($mermas);
    
    // Calcular total de cantidad perdida
    foreach ($mermas as $m) {
        $total_cantidad_perdida += $m['cantidad'];
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe de Mermas y Pérdidas</title>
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
        .merma-header {
            background-color: #dc3545 !important;
            color: white;
            font-weight: bold;
        }
        .merma-header td {
            border-color: #c82333;
        }
        .total-merma {
            background-color: #f8d7da !important;
            font-weight: bold;
        }
        .total-general {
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
        .cantidad-perdida {
            color: #dc3545;
            font-weight: bold;
        }
        .descripcion-col {
            max-width: 250px;
        }
        .motivo-col {
            max-width: 200px;
        }
        .articulo-col {
            max-width: 200px;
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
    </style>
</head>
<body>
    <div class="container">
        <!-- Encabezado -->
        <div class="header">
            <h2>INFORME DE MERMAS Y PÉRDIDAS DE PRODUCCIÓN</h2>
            <h3>Control de Calidad y Pérdidas</h3>
        </div>

        <!-- Información de Filtros -->
        <div class="filters-info">
            <p><strong>Período:</strong> <?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?></p>
            <?php if (!empty($articulo_nombre)): ?>
                <p><strong>Artículo:</strong> <?= htmlspecialchars($articulo_nombre) ?></p>
            <?php endif; ?>
            <?php if (!empty($empleado_nombre)): ?>
                <p><strong>Responsable:</strong> <?= htmlspecialchars($empleado_nombre) ?></p>
            <?php endif; ?>
            <p><strong>Fecha de generación:</strong> <?= date('d/m/Y H:i:s') ?></p>
        </div>

        <!-- Resumen -->
        <div class="resumen">
            <h4 style="margin: 0 0 15px 0; color: #721c24;">Resumen de Pérdidas</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_mermas ?></div>
                    <div class="resumen-label">Registros de Merma</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_items ?></div>
                    <div class="resumen-label">Items Afectados</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor cantidad-perdida"><?= number_format($total_cantidad_perdida, 2) ?></div>
                    <div class="resumen-label">Cantidad Total Perdida</div>
                </div>
            </div>
        </div>

        <!-- Tabla de Detalles -->
        <?php if (!empty($mermas)): ?>
            <?php
            $merma_actual = null;
            $contador_merma = 0;
            ?>
            
            <table>
                <thead>
                    <tr>
                        <th width="8%">Merma ID</th>
                        <th width="8%">Calidad ID</th>
                        <th width="12%">Fecha</th>
                        <th width="15%">Responsable</th>
                        <th width="20%">Artículo</th>
                        <th width="15%">Descripción</th>
                        <th width="12%">Motivo</th>
                        <th width="10%">Cantidad Perdida</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mermas as $index => $m): ?>
                        <?php if ($merma_actual != $m['merma_id']): ?>
                            <?php 
                            $merma_actual = $m['merma_id'];
                            $contador_merma++;
                            ?>
                            <tr class="merma-header">
                                <td colspan="8" class="text-bold">
                                    REGISTRO DE MERMA #<?= $m['merma_id'] ?> | 
                                    CONTROL CALIDAD: <?= $m['calidad_id'] ?> | 
                                    FECHA: <?= $m['fecha_merma'] ?> | 
                                    RESPONSABLE: <?= $m['nombre_empleado'] ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                        
                        <tr>
                            <td class="text-center"><?= $m['merma_id'] ?></td>
                            <td class="text-center"><?= $m['calidad_id'] ?></td>
                            <td class="text-center"><?= $m['fecha_merma'] ?></td>
                            <td><?= htmlspecialchars($m['nombre_empleado']) ?></td>
                            <td class="articulo-col"><?= htmlspecialchars($m['art_descri']) ?></td>
                            <td class="descripcion-col"><?= htmlspecialchars($m['descripcion']) ?></td>
                            <td class="motivo-col"><?= htmlspecialchars($m['motivo']) ?></td>
                            <td class="text-right cantidad-perdida text-bold"><?= number_format($m['cantidad'], 2) ?></td>
                        </tr>
                        
                        <!-- Mostrar total de la merma cuando cambia al siguiente o es el último -->
                        <?php 
                        $siguiente_merma = isset($mermas[$index + 1]) ? $mermas[$index + 1]['merma_id'] : null;
                        if ($siguiente_merma != $m['merma_id']):
                            // Calcular total de la merma actual
                            $total_merma_actual = 0;
                            foreach ($mermas as $item) {
                                if ($item['merma_id'] == $m['merma_id']) {
                                    $total_merma_actual += $item['cantidad'];
                                }
                            }
                        ?>
                            <tr class="total-merma">
                                <td colspan="7" class="text-right text-bold">TOTAL DE LA MERMA:</td>
                                <td class="text-right cantidad-perdida text-bold">
                                    <?= number_format($total_merma_actual, 2) ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    
                    <!-- Total General -->
                    <tr class="total-general">
                        <td colspan="7" class="text-right text-bold">TOTAL GENERAL PERDIDAS:</td>
                        <td class="text-right text-bold"><?= number_format($total_cantidad_perdida, 2) ?></td>
                    </tr>
                </tbody>
            </table>

            <!-- Resumen por Artículo -->
            <?php
            $articulos_count = [];
            $articulos_totales = [];
            
            foreach ($mermas as $m) {
                $articulo_nom = $m['art_descri'];
                if (!isset($articulos_count[$articulo_nom])) {
                    $articulos_count[$articulo_nom] = 0;
                    $articulos_totales[$articulo_nom] = 0;
                }
                $articulos_count[$articulo_nom]++;
                $articulos_totales[$articulo_nom] += $m['cantidad'];
            }
            ?>
            
            <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <h4 style="margin: 0 0 10px 0; color: #2c3e50;">Distribución por Artículo</h4>
                <?php foreach ($articulos_count as $articulo_nom => $count): ?>
                    <?php
                    $porcentaje = round(($count / $total_items) * 100, 1);
                    $total_articulo = $articulos_totales[$articulo_nom];
                    ?>
                    <div style="margin-bottom: 8px; font-size: 13px;">
                        <span style="padding: 2px 8px; border-radius: 3px; margin-right: 10px; background: #dc3545; color: white;">
                            <?= htmlspecialchars($articulo_nom) ?>
                        </span>
                        <span style="float: right; font-weight: bold;" class="cantidad-perdida">
                            <?= number_format($total_articulo, 2) ?> (<?= $count ?> items - <?= $porcentaje ?>%)
                        </span>
                        <div class="grafico-barra">
                            <div class="barra-progreso" style="width: <?= $porcentaje ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Resumen por Responsable -->
            <?php
            $responsables_count = [];
            $responsables_totales = [];
            
            foreach ($mermas as $m) {
                $responsable = $m['nombre_empleado'];
                if (!isset($responsables_count[$responsable])) {
                    $responsables_count[$responsable] = 0;
                    $responsables_totales[$responsable] = 0;
                }
                $responsables_count[$responsable]++;
                $responsables_totales[$responsable] += $m['cantidad'];
            }
            ?>
            
            <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <h4 style="margin: 0 0 10px 0; color: #2c3e50;">Distribución por Responsable</h4>
                <?php foreach ($responsables_count as $responsable => $count): ?>
                    <?php
                    $porcentaje = round(($count / $total_items) * 100, 1);
                    $total_responsable = $responsables_totales[$responsable];
                    ?>
                    <div style="margin-bottom: 8px; font-size: 13px;">
                        <span style="padding: 2px 8px; border-radius: 3px; margin-right: 10px; background: #6c757d; color: white;">
                            <?= htmlspecialchars($responsable) ?>
                        </span>
                        <span style="float: right; font-weight: bold;" class="cantidad-perdida">
                            <?= number_format($total_responsable, 2) ?> (<?= $count ?> items - <?= $porcentaje ?>%)
                        </span>
                        <div class="grafico-barra">
                            <div class="barra-progreso" style="width: <?= $porcentaje ?>%; background: #6c757d;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <div class="no-data">
                <h4>No se encontraron registros de mermas</h4>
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
        <button onclick="window.print()" style="padding: 10px 20px; background: #dc3545; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            🖨️ Imprimir
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #95a5a6; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            ❌ Cerrar
        </button>
    </div>
</body>
</html>