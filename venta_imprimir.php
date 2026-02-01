<?php
session_start();
require 'clases/conexion.php';

$ven_cod = $_GET['id'];

// Consulta para obtener los datos de la venta usando tu vista
$sql = "SELECT * FROM v_venta_completa WHERE ven_cod = $ven_cod ORDER BY ven_det_cod";
$datos = consultas::get_datos($sql);

if (empty($datos)) {
    die("No se encontró la venta especificada");
}

// Tomamos el primer registro para la cabecera (todos tienen misma info de cabecera)
$cabecera = $datos[0];

// Calcular totales
$subtotal = 0;
$iva_total = 0;
$total_general = 0;

foreach ($datos as $detalle) {
    $subtotal += $detalle['subtotal'];
    $iva_total += $detalle['iva'];
    $total_general += $detalle['total_detalle'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>FACTURA - <?php echo $cabecera['nro_factura']; ?></title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 10px;
            color: #000;
        }
        .factura-container {
            width: 80mm;
            margin: 0 auto;
            border: 1px solid #000;
            padding: 8px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 8px;
        }
        .empresa {
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 3px;
        }
        .ruc {
            font-size: 11px;
            margin-bottom: 3px;
        }
        .timbrado {
            font-size: 10px;
            background: #f0f0f0;
            padding: 3px;
            margin: 3px 0;
        }
        .datos-venta {
            margin: 8px 0;
            font-size: 10px;
        }
        .datos-venta table {
            width: 100%;
        }
        .datos-venta td {
            padding: 2px;
            vertical-align: top;
        }
        .detalle-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0;
            font-size: 9px;
        }
        .detalle-table th {
            background: #000;
            color: white;
            padding: 4px 2px;
            text-align: center;
            border: 1px solid #000;
        }
        .detalle-table td {
            border: 1px solid #000;
            padding: 4px 2px;
            text-align: center;
        }
        .totales {
            margin-top: 10px;
            text-align: right;
            font-size: 11px;
        }
        .total-final {
            font-weight: bold;
            font-size: 12px;
            border-top: 2px solid #000;
            padding-top: 5px;
            margin-top: 5px;
        }
        .footer {
            text-align: center;
            margin-top: 15px;
            font-size: 9px;
            border-top: 1px solid #000;
            padding-top: 8px;
        }
        .leyenda-iva {
            font-size: 8px;
            text-align: center;
            margin: 5px 0;
            font-style: italic;
        }
        .no-print {
            text-align: center;
            margin-top: 15px;
        }
        .btn {
            padding: 8px 15px;
            margin: 0 5px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }
        .btn-primary {
            background: #007bff;
            color: white;
        }
        .btn-default {
            background: #6c757d;
            color: white;
        }
        @media print {
            .no-print { display: none; }
            body { margin: 0; padding: 5px; }
            .factura-container { border: none; padding: 5px; }
        }
    </style>
</head>
<body>
    <div class="factura-container">
        <!-- Cabecera de la factura -->
        <div class="header">
            <div class="empresa"><?php echo $cabecera['suc_descri']; ?></div>
            <div class="ruc">RUC: 80000000-1</div>
            <div class="timbrado">
                <strong>Timbrado:</strong> <?php echo $cabecera['nro_timbrado']; ?><br>
                <strong>Válido hasta:</strong> 31/12/2025
            </div>
            <div style="font-size: 11px; font-weight: bold;">
                FACTURA <?php echo $cabecera['tipo_comprobante']; ?>
            </div>
        </div>

        <!-- Información de la venta -->
        <div class="datos-venta">
            <table>
                <tr>
                    <td><strong>Factura N°:</strong></td>
                    <td><?php echo $cabecera['nro_factura']; ?></td>
                </tr>
                <tr>
                    <td><strong>Fecha:</strong></td>
                    <td><?php echo date('d/m/Y', strtotime($cabecera['ven_fecha'])); ?></td>
                </tr>
                <tr>
                    <td><strong>Cliente:</strong></td>
                    <td><?php echo $cabecera['cliente']; ?></td>
                </tr>
                <tr>
                    <td><strong>RUC/CI:</strong></td>
                    <td>Consumidor Final</td>
                </tr>
                <tr>
                    <td><strong>Condición:</strong></td>
                    <td><?php echo $cabecera['condicion_pago']; ?></td>
                </tr>
                <?php if (!empty($cabecera['observaciones'])): ?>
                <tr>
                    <td><strong>Obs:</strong></td>
                    <td><?php echo $cabecera['observaciones']; ?></td>
                </tr>
                <?php endif; ?>
            </table>
        </div>

        <!-- Detalle de productos -->
        <table class="detalle-table">
            <thead>
                <tr>
                    <th width="5%">Cant</th>
                    <th width="45%">Descripción</th>
                    <th width="20%">P. Unit.</th>
                    <th width="30%">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($datos as $detalle): ?>
                <tr>
                    <td><?php echo $detalle['cantidad']; ?></td>
                    <td style="text-align: left; padding-left: 3px;">
                        <?php echo $detalle['art_descri']; ?>
                        <?php if ($detalle['descuento'] > 0): ?>
                            <br><small>Desc: <?php echo number_format($detalle['descuento'], 0); ?>%</small>
                        <?php endif; ?>
                    </td>
                    <td><?php echo number_format($detalle['precio_unitario'], 0); ?></td>
                    <td><?php echo number_format($detalle['total_detalle'], 0); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Leyenda IVA -->
        <div class="leyenda-iva">
            IVA 10% INCLUIDO
        </div>

        <!-- Totales -->
        <div class="totales">
            <div>Subtotal: <?php echo number_format($subtotal, 0, ',', '.'); ?> Gs.</div>
            <div>IVA 10%: <?php echo number_format($iva_total, 0, ',', '.'); ?> Gs.</div>
            <div class="total-final">
                TOTAL: <?php echo number_format($total_general, 0, ',', '.'); ?> Gs.
            </div>
        </div>

        <!-- Información en letras -->
        <div style="font-size: 9px; text-align: center; margin: 8px 0; padding: 5px; border: 1px dashed #000;">
            <strong>Total en Guaraníes:</strong><br>
            <?php
            // Función simple para convertir números a letras (puedes mejorarla)
            function numeroALetras($numero) {
                // Aquí iría una función más completa para convertir números a letras
                // Por ahora mostramos un placeholder
                return "**** " . number_format($numero, 0, ',', '.') . " GUARANIES ****";
            }
            echo numeroALetras($total_general);
            ?>
        </div>

        <!-- Pie de página -->
        <div class="footer">
            <div><strong>¡Gracias por su compra!</strong></div>
            <div>Vendedor: <?php echo $cabecera['empleado']; ?></div>
            <div>Usuario: <?php echo $cabecera['usu_nick']; ?></div>
            <div>Original - Cliente</div>
            <div>Impreso: <?php echo date('d/m/Y H:i:s'); ?></div>
            <div style="margin-top: 5px;">
                <strong>Ley 125/91 - Facturación Electrónica</strong>
            </div>
        </div>
    </div>

    <!-- Botones de acción (solo en pantalla) -->
    <div class="no-print">
        <button onclick="window.print()" class="btn btn-primary">🖨️ Imprimir Factura</button>
        <button onclick="window.close()" class="btn btn-default">❌ Cerrar</button>
    </div>

    <script>
        // Auto-impresión al cargar la página
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>