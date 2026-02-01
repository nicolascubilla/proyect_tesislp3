<?php
session_start();
require 'clases/conexion.php';

$desde = $_GET['fecha_desde'] ?? '';
$hasta = $_GET['fecha_hasta'] ?? '';
$estado = $_GET['estado'] ?? '';
$usuario = $_GET['usuario'] ?? '';
$tipo_reporte = $_GET['tipo_reporte'] ?? 'detallado';

// Validar fechas
if (empty($desde) || empty($hasta)) {
    die("Error: Fechas son obligatorias");
}

// Construir la consulta base
$sql = "SELECT * FROM v_apertura_cierre_caja_detalle 
        WHERE to_date(fecha_formateada, 'DD/MM/YYYY') BETWEEN '$desde' AND '$hasta'";

// Aplicar filtros
if (!empty($estado)) {
    $sql .= " AND id_estado = " . (int)$estado;
}

if (!empty($usuario)) {
    $sql .= " AND usuario_apertura = (SELECT usu_nick FROM usuarios WHERE usu_cod = " . (int)$usuario . ")";
}

// Filtros por tipo de reporte
switch ($tipo_reporte) {
    case 'abiertas':
        $sql .= " AND hora_cierre IS NULL";
        break;
    case 'cerradas':
        $sql .= " AND hora_cierre IS NOT NULL";
        break;
}

$sql .= " ORDER BY to_date(fecha_formateada, 'DD/MM/YYYY') DESC, id_caja DESC";

// Ejecutar consulta
$cajas = consultas::get_datos($sql);

// Obtener nombres para mostrar en filtros
$estado_nombre = '';
if (!empty($estado)) {
    $result = consultas::get_datos("SELECT nombre FROM estado WHERE id_estado = " . (int)$estado);
    if ($result) {
        $estado_nombre = $result[0]['nombre'];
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
$total_registros = count($cajas);
$total_apertura = 0;
$total_cierre = 0;
$total_diferencia = 0;
$cajas_abiertas = 0;
$cajas_cerradas = 0;
$estados_count = [];
$usuarios_count = [];

if (!empty($cajas)) {
    foreach ($cajas as $caja) {
        $total_apertura += $caja['monto_apertura'];
        
        if ($caja['monto_cierre'] !== null) {
            $total_cierre += $caja['monto_cierre'];
            $cajas_cerradas++;
        } else {
            $cajas_abiertas++;
        }
        
        if ($caja['diferencia'] !== null) {
            $total_diferencia += $caja['diferencia'];
        }
        
        // Contar por estados y usuarios
        $estado_nom = $caja['estado'];
        $usuario_nom = $caja['usuario_apertura'];
        
        if (!isset($estados_count[$estado_nom])) {
            $estados_count[$estado_nom] = 0;
        }
        if (!isset($usuarios_count[$usuario_nom])) {
            $usuarios_count[$usuario_nom] = 0;
        }
        
        $estados_count[$estado_nom]++;
        $usuarios_count[$usuario_nom]++;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Informe de Apertura y Cierre de Caja</title>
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
            border-bottom: 2px solid #17a2b8;
        }
        .header h2 {
            color: #17a2b8;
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
            border-left: 4px solid #17a2b8;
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
            background-color: #17a2b8; 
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
        .positive {
            color: #28a745;
            font-weight: bold;
        }
        .negative {
            color: #dc3545;
            font-weight: bold;
        }
        .caja-abierta {
            background-color: #d4edda !important;
        }
        .caja-cerrada {
            background-color: #f8f9fa !important;
        }
        .total-row {
            background-color: #17a2b8 !important;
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
            color: #17a2b8;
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
        .observaciones-col {
            max-width: 200px;
        }
        .grafico-barra {
            background: #e9ecef;
            height: 8px;
            border-radius: 4px;
            margin-top: 5px;
        }
        .barra-progreso {
            background: #17a2b8;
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
        .monto-col {
            background-color: #fff3cd;
        }
        .diferencia-positiva {
            background-color: #d4edda;
        }
        .diferencia-negativa {
            background-color: #f8d7da;
        }
        @media print {
            body { margin: 10px; font-size: 12px; }
            .no-print { display: none; }
            .resumen-grid { grid-template-columns: repeat(4, 1fr); }
            table { font-size: 10px; }
            th, td { padding: 6px 4px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Encabezado -->
        <div class="header">
            <h2>INFORME DE APERTURA Y CIERRE DE CAJA</h2>
            <h3>Control de Movimientos de Efectivo</h3>
        </div>

        <!-- Información de Filtros -->
        <div class="filters-info">
            <p><strong>Período:</strong> <?= date('d/m/Y', strtotime($desde)) ?> al <?= date('d/m/Y', strtotime($hasta)) ?></p>
            <?php if (!empty($estado_nombre)): ?>
                <p><strong>Estado:</strong> <?= htmlspecialchars($estado_nombre) ?></p>
            <?php else: ?>
                <p><strong>Estado:</strong> Todos los estados</p>
            <?php endif; ?>
            <?php if (!empty($usuario_nombre)): ?>
                <p><strong>Usuario:</strong> <?= htmlspecialchars($usuario_nombre) ?></p>
            <?php else: ?>
                <p><strong>Usuario:</strong> Todos los usuarios</p>
            <?php endif; ?>
            <p><strong>Tipo de Reporte:</strong> <?= ucfirst($tipo_reporte) ?></p>
            <p><strong>Fecha de generación:</strong> <?= date('d/m/Y H:i:s') ?></p>
        </div>

        <!-- Resumen -->
        <div class="resumen">
            <h4 style="margin: 0 0 15px 0; color: #0c5460;">Resumen General de Cajas</h4>
            <div class="resumen-grid">
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $total_registros ?></div>
                    <div class="resumen-label">Total de Cajas</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $cajas_abiertas ?></div>
                    <div class="resumen-label">Cajas Abiertas</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor"><?= $cajas_cerradas ?></div>
                    <div class="resumen-label">Cajas Cerradas</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_apertura, 0, ',', '.') ?></div>
                    <div class="resumen-label">Total Apertura</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor">Gs. <?= number_format($total_cierre, 0, ',', '.') ?></div>
                    <div class="resumen-label">Total Cierre</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-valor <?= ($total_diferencia >= 0) ? 'positive' : 'negative' ?>">
                        Gs. <?= number_format($total_diferencia, 0, ',', '.') ?>
                    </div>
                    <div class="resumen-label">Diferencia Total</div>
                </div>
            </div>
        </div>

        <!-- Tabla de Cajas -->
        <?php if (!empty($cajas)): ?>
            
            <?php if ($tipo_reporte == 'resumen'): ?>
                <!-- REPORTE RESUMIDO -->
                <table>
                    <thead>
                        <tr>
                            <th width="8%">ID Caja</th>
                            <th width="10%">Fecha</th>
                            <th width="12%">Hora Apertura</th>
                            <th width="12%">Hora Cierre</th>
                            <th width="15%">Usuario Apertura</th>
                            <th width="15%">Usuario Cierre</th>
                            <th width="12%" class="text-right">Monto Apertura</th>
                            <th width="12%" class="text-right">Monto Cierre</th>
                            <th width="14%" class="text-right">Diferencia</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cajas as $caja): ?>
                            <tr class="<?= $caja['hora_cierre'] ? 'caja-cerrada' : 'caja-abierta' ?>">
                                <td class="text-center"><strong><?= $caja['id_caja'] ?></strong></td>
                                <td class="text-center"><?= $caja['fecha_formateada'] ?></td>
                                <td class="text-center"><?= $caja['hora_apertura'] ?></td>
                                <td class="text-center"><?= $caja['hora_cierre'] ?: '<em>Abierta</em>' ?></td>
                                <td class="text-center"><?= $caja['usuario_apertura'] ?></td>
                                <td class="text-center"><?= $caja['usuario_cierre'] ?: '<em>No cerrada</em>' ?></td>
                                <td class="text-right monto-col">Gs. <?= number_format($caja['monto_apertura'], 0, ',', '.') ?></td>
                                <td class="text-right monto-col">
                                    <?= $caja['monto_cierre'] ? 'Gs. ' . number_format($caja['monto_cierre'], 0, ',', '.') : '<em>No cerrada</em>' ?>
                                </td>
                                <td class="text-right <?= 
                                    $caja['diferencia'] === null ? '' : 
                                    ($caja['diferencia'] >= 0 ? 'diferencia-positiva positive' : 'diferencia-negativa negative')
                                ?>">
                                    <?= $caja['diferencia'] !== null ? 
                                        'Gs. ' . number_format($caja['diferencia'], 0, ',', '.') : 
                                        '<em>No cerrada</em>' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="total-row">
                            <td colspan="6" class="text-right text-bold">TOTALES:</td>
                            <td class="text-right">Gs. <?= number_format($total_apertura, 0, ',', '.') ?></td>
                            <td class="text-right">Gs. <?= number_format($total_cierre, 0, ',', '.') ?></td>
                            <td class="text-right <?= ($total_diferencia >= 0) ? 'positive' : 'negative' ?>">
                                Gs. <?= number_format($total_diferencia, 0, ',', '.') ?>
                            </td>
                        </tr>
                    </tbody>
                </table>

            <?php else: ?>
                <!-- REPORTE DETALLADO -->
                <?php foreach ($cajas as $caja): ?>
                    <div style="background: #17a2b8; color: white; padding: 15px; border-radius: 5px; margin: 20px 0 10px 0;">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                            <div>
                                <strong>CAJA #<?= $caja['id_caja'] ?></strong><br>
                                <small>Fecha: <?= $caja['fecha_formateada'] ?></small>
                            </div>
                            <div>
                                <strong>Estado:</strong><br>
                                <span class="<?= 
                                    strpos(strtolower($caja['estado']), 'complet') !== false ? 'estado-completado' : 
                                    (strpos(strtolower($caja['estado']), 'proces') !== false ? 'estado-proceso' : 'estado-pendiente')
                                ?>">
                                    <?= $caja['estado'] ?>
                                </span>
                            </div>
                            <div>
                                <strong>Usuario Apertura:</strong><br>
                                <small><?= $caja['usuario_apertura'] ?></small>
                            </div>
                            <div>
                                <strong>Usuario Cierre:</strong><br>
                                <small><?= $caja['usuario_cierre'] ?: '<em>No cerrada</em>' ?></small>
                            </div>
                        </div>
                    </div>

                    <!-- Detalles de la Caja -->
                    <table>
                        <thead>
                            <tr>
                                <th width="25%">Concepto</th>
                                <th width="25%">Valor</th>
                                <th width="25%">Hora</th>
                                <th width="25%">Observaciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="text-bold">APERTURA</td>
                                <td class="text-right monto-col">Gs. <?= number_format($caja['monto_apertura'], 0, ',', '.') ?></td>
                                <td class="text-center"><?= $caja['hora_apertura'] ?></td>
                                <td class="observaciones-col">Monto inicial de caja</td>
                            </tr>
                            <?php if ($caja['hora_cierre']): ?>
                                <tr>
                                    <td class="text-bold">CIERRE</td>
                                    <td class="text-right monto-col">Gs. <?= number_format($caja['monto_cierre'], 0, ',', '.') ?></td>
                                    <td class="text-center"><?= $caja['hora_cierre'] ?></td>
                                    <td class="observaciones-col">Monto final de caja</td>
                                </tr>
                                <tr class="<?= $caja['diferencia'] >= 0 ? 'diferencia-positiva' : 'diferencia-negativa' ?>">
                                    <td class="text-bold">DIFERENCIA</td>
                                    <td class="text-right <?= $caja['diferencia'] >= 0 ? 'positive' : 'negative' ?>">
                                        <strong>Gs. <?= number_format($caja['diferencia'], 0, ',', '.') ?></strong>
                                    </td>
                                    <td class="text-center">-</td>
                                    <td class="observaciones-col">
                                        <?= $caja['diferencia'] >= 0 ? 'Sobrante' : 'Faltante' ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center" style="background: #fff3cd;">
                                        <strong>CAJA AÚN ABIERTA - SIN CIERRE REGISTRADO</strong>
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <?php if (!empty($caja['observaciones'])): ?>
                                <tr>
                                    <td colspan="4" style="background: #f8f9fa;">
                                        <strong>Observaciones:</strong> <?= htmlspecialchars($caja['observaciones']) ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <div style="height: 20px;"></div> <!-- Espacio entre cajas -->
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- Distribución por Estado -->
            <?php if (!empty($estados_count)): ?>
                <div style="margin-top: 30px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                    <h4 style="margin: 0 0 10px 0; color: #2c3e50;">Distribución por Estado</h4>
                    <?php foreach ($estados_count as $estado_nom => $count): ?>
                        <?php
                        $porcentaje = round(($count / $total_registros) * 100, 1);
                        ?>
                        <div style="margin-bottom: 8px; font-size: 13px;">
                            <span style="padding: 2px 8px; border-radius: 3px; margin-right: 10px; background: #17a2b8; color: white;">
                                <?= htmlspecialchars($estado_nom) ?>
                            </span>
                            <span style="float: right; font-weight: bold;">
                                <?= $count ?> cajas (<?= $porcentaje ?>%)
                            </span>
                            <div class="grafico-barra">
                                <div class="barra-progreso" style="width: <?= $porcentaje ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Distribución por Usuario -->
            <?php if (!empty($usuarios_count)): ?>
                <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                    <h4 style="margin: 0 0 10px 0; color: #2c3e50;">Distribución por Usuario</h4>
                    <?php foreach ($usuarios_count as $usuario_nom => $count): ?>
                        <?php
                        $porcentaje = round(($count / $total_registros) * 100, 1);
                        ?>
                        <div style="margin-bottom: 8px; font-size: 13px;">
                            <span style="padding: 2px 8px; border-radius: 3px; margin-right: 10px; background: #28a745; color: white;">
                                <?= htmlspecialchars($usuario_nom) ?>
                            </span>
                            <span style="float: right; font-weight: bold;">
                                <?= $count ?> cajas (<?= $porcentaje ?>%)
                            </span>
                            <div class="grafico-barra">
                                <div class="barra-progreso" style="width: <?= $porcentaje ?>%; background: #28a745;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="no-data">
                <h4>No se encontraron registros de caja</h4>
                <p>No hay aperturas/cierres de caja que coincidan con los filtros seleccionados</p>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            <p>Sistema de Gestión de Caja - Generado el <?= date('d/m/Y \a \l\a\s H:i:s') ?></p>
        </div>
    </div>

    <!-- Botones de acción (solo en pantalla) -->
    <div class="no-print" style="text-align: center; margin-top: 30px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #17a2b8; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            🖨️ Imprimir
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #95a5a6; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px;">
            ❌ Cerrar
        </button>
    </div>
</body>
</html>