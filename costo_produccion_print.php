<?php
session_start();
require 'clases/conexion.php';

// Obtener el control_id de producción
$control_id = isset($_REQUEST['control_id']) ? $_REQUEST['control_id'] : 0;

if ($control_id <= 0) {
    die("Error: No se especificó un control de producción válido.");
}

// Obtener datos del costo de producción desde la vista
$costo_produccion = consultas::get_datos("SELECT * FROM v_costo_produccion_completo WHERE control_id = $control_id");

if (empty($costo_produccion)) {
    die("Error: No se encontró el costo de producción especificado.");
}

$costo = $costo_produccion[0];

// Obtener los artículos asociados a la orden de producción
$articulos = consultas::get_datos("
    SELECT 
        a.art_cod,
        a.art_descri,
        opd.ord_cant as cantidad,
        a.art_precioc as precio_unitario,
        (opd.ord_cant * a.art_precioc) as subtotal
    FROM orden_produccion_detalle opd
    INNER JOIN articulo a ON opd.art_cod = a.art_cod
    INNER JOIN orden_produccion op ON opd.ord_cod = op.ord_cod
    INNER JOIN pedido_materia_prima pmp ON op.ord_cod = pmp.ord_cod
    INNER JOIN control_produccion cp ON pmp.pedido_id = cp.pedido_id
    WHERE cp.control_id = $control_id
    ORDER BY a.art_descri
");

// Calcular total de artículos si existen
$total_articulos = 0;
if (!empty($articulos)) {
    foreach ($articulos as $articulo) {
        $total_articulos += $articulo['subtotal'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Costo de Producción N° <?php echo $costo['control_id']; ?></title>
    <style>
        /* Estilos para impresión */
        @media print {
            body {
                font-family: Arial, sans-serif;
                font-size: 12px;
                margin: 0;
                padding: 20px;
            }
            .no-print {
                display: none !important;
            }
            .page-break {
                page-break-after: always;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin: 10px 0;
            }
            th, td {
                border: 1px solid #ddd;
                padding: 8px;
                text-align: left;
            }
            th {
                background-color: #f5f5f5;
                font-weight: bold;
            }
            .text-right {
                text-align: right;
            }
            .text-center {
                text-align: center;
            }
            .text-left {
                text-align: left;
            }
            .total-row {
                background-color: #f8f9fa;
                font-weight: bold;
            }
            .section-title {
                background-color: #e9ecef;
                font-weight: bold;
                padding: 10px;
                margin: 15px 0 10px 0;
                border-left: 4px solid #007bff;
            }
            .cost-detail {
                margin: 10px 0;
            }
            .cost-item {
                display: flex;
                justify-content: space-between;
                padding: 5px 0;
                border-bottom: 1px solid #eee;
            }
        }
        
        /* Estilos para pantalla */
        @media screen {
            body {
                font-family: Arial, sans-serif;
                font-size: 14px;
                margin: 20px;
                background-color: #f5f5f5;
            }
            .container {
                max-width: 900px;
                margin: 0 auto;
                background: white;
                padding: 20px;
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin: 15px 0;
            }
            th, td {
                border: 1px solid #ddd;
                padding: 10px;
                text-align: left;
            }
            th {
                background-color: #f8f9fa;
                font-weight: bold;
            }
            .text-right {
                text-align: right;
            }
            .text-center {
                text-align: center;
            }
            .text-left {
                text-align: left;
            }
            .total-row {
                background-color: #e9ecef;
                font-weight: bold;
            }
            .header {
                border-bottom: 2px solid #333;
                padding-bottom: 20px;
                margin-bottom: 20px;
            }
            .footer {
                border-top: 2px solid #333;
                padding-top: 20px;
                margin-top: 20px;
            }
            .section-title {
                background-color: #e9ecef;
                font-weight: bold;
                padding: 12px;
                margin: 20px 0 15px 0;
                border-left: 4px solid #007bff;
                border-radius: 4px;
            }
            .cost-detail {
                margin: 15px 0;
                padding: 15px;
                border: 1px solid #ddd;
                border-radius: 4px;
            }
            .cost-item {
                display: flex;
                justify-content: space-between;
                padding: 8px 0;
                border-bottom: 1px solid #eee;
            }
            .cost-item:last-child {
                border-bottom: none;
            }
        }
        
        .company-info {
            margin-bottom: 30px;
        }
        .company-name {
            font-size: 24px;
            font-weight: bold;
            color: #333;
        }
        .document-title {
            font-size: 20px;
            font-weight: bold;
            text-align: center;
            margin: 20px 0;
            color: #333;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin: 15px 0;
        }
        .info-card {
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background-color: #f8f9fa;
        }
        .highlight-positive {
            color: #28a745;
            font-weight: bold;
        }
        .highlight-negative {
            color: #dc3545;
            font-weight: bold;
        }
        .signature-section {
            margin-top: 50px;
        }
        .signature-line {
            border-top: 1px solid #333;
            width: 300px;
            margin: 40px 0 10px 0;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin: 20px 0;
        }
        .summary-card {
            padding: 15px;
            border: 1px solid #007bff;
            border-radius: 4px;
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Botones de acción (solo en pantalla) -->
        <div class="no-print" style="margin-bottom: 20px; text-align: center;">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fa fa-print"></i> Imprimir
            </button>
            <button onclick="window.close()" class="btn btn-default">
                <i class="fa fa-times"></i> Cerrar
            </button>
        </div>

        <!-- Encabezado -->
        <div class="header">
            <div class="company-info">
                <div class="company-name">CARPINTERIA LA FAMILIA</div>
                <div>RUC: 80012345-1</div>
                <div>Dirección: Villa Mano Abierta, Julian Augusto Saldívar</div>
                <div>Teléfono: (021) 123-456</div>
                <div>Email: carpinteriafamilia@gmail.com.py</div>
            </div>
            
            <div class="document-title">REPORTE DE COSTOS DE PRODUCCIÓN</div>
            
            <div class="info-grid">
                <div class="info-card">
                    <strong>Información de Producción</strong><br>
                    <strong>Control ID:</strong> <?php echo $costo['control_id']; ?><br>
                    <strong>Orden Producción:</strong> <?php echo $costo['ord_cod']; ?><br>
                    <strong>Presupuesto:</strong> <?php echo $costo['pre_cod']; ?><br>
                    <strong>Fecha Avance:</strong> <?php echo date('d/m/Y', strtotime($costo['fecha_avance'])); ?>
                </div>
                
                <div class="info-card">
                    <strong>Información General</strong><br>
                    <strong>Cliente:</strong> <?php echo $costo['cliente']; ?><br>
                    <strong>Sucursal:</strong> <?php echo $costo['suc_descri']; ?><br>
                    <strong>Estado:</strong> <?php echo $costo['estado_produccion']; ?><br>
                    <strong>Fecha Cálculo:</strong> <?php echo date('d/m/Y', strtotime($costo['fecha_calculo'])); ?>
                </div>
            </div>
        </div>

        <!-- Artículos de la producción -->
        <div class="section-title">ARTÍCULOS EN PRODUCCIÓN</div>
        <table>
            <thead>
                <tr>
                    <th width="5%">#</th>
                    <th width="10%">Código</th>
                    <th width="50%">Descripción del Artículo</th>
                    <th width="10%" class="text-center">Cantidad</th>
                    <th width="15%" class="text-right">Precio Unitario</th>
                    <th width="15%" class="text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($articulos)): ?>
                    <?php foreach ($articulos as $index => $articulo): ?>
                    <tr>
                        <td class="text-center"><?php echo $index + 1; ?></td>
                        <td class="text-center"><?php echo $articulo['art_cod']; ?></td>
                        <td><?php echo $articulo['art_descri']; ?></td>
                        <td class="text-center"><?php echo number_format($articulo['cantidad'], 2, ',', '.'); ?></td>
                        <td class="text-right">Gs. <?php echo number_format($articulo['precio_unitario'], 0, ',', '.'); ?></td>
                        <td class="text-right">Gs. <?php echo number_format($articulo['subtotal'], 0, ',', '.'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr class="total-row">
                        <td colspan="5" class="text-right"><strong>TOTAL ARTÍCULOS:</strong></td>
                        <td class="text-right"><strong>Gs. <?php echo number_format($total_articulos, 0, ',', '.'); ?></strong></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center">No hay artículos registrados para esta producción</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Detalle de Costos -->
        <div class="section-title">DETALLE DE COSTOS</div>
        
        <div class="summary-grid">
            <div class="summary-card">
                <h4 style="margin-top: 0; color: #007bff;">COSTOS DIRECTOS</h4>
                <div class="cost-detail">
                    <div class="cost-item">
                        <span>Materiales:</span>
                        <span class="text-right">Gs. <?php echo number_format($costo['costo_materiales'], 0, ',', '.'); ?></span>
                    </div>
                    <div class="cost-item">
                        <span>Mano de Obra:</span>
                        <span class="text-right">Gs. <?php echo number_format($costo['costo_mano_obra'], 0, ',', '.'); ?></span>
                    </div>
                    <div class="cost-item">
                        <span>Equipos:</span>
                        <span class="text-right">Gs. <?php echo number_format($costo['costo_equipos'], 0, ',', '.'); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="summary-card">
                <h4 style="margin-top: 0; color: #007bff;">COSTOS INDIRECTOS</h4>
                <div class="cost-detail">
                    <div class="cost-item">
                        <span>Costos Indirectos:</span>
                        <span class="text-right">Gs. <?php echo number_format($costo['costo_indirectos'], 0, ',', '.'); ?></span>
                    </div>
                    <div class="cost-item">
                        <span>Mermas:</span>
                        <span class="text-right">Gs. <?php echo number_format($costo['costo_mermas'], 0, ',', '.'); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Resumen Financiero -->
        <div class="section-title">RESUMEN FINANCIERO</div>
        
        <div class="cost-detail">
            <div class="cost-item">
                <span><strong>Presupuesto Total:</strong></span>
                <span class="text-right"><strong>Gs. <?php echo number_format($costo['presupuesto_total'], 0, ',', '.'); ?></strong></span>
            </div>
            <div class="cost-item">
                <span><strong>Costo Real Total:</strong></span>
                <span class="text-right"><strong>Gs. <?php echo number_format($costo['costo_real'], 0, ',', '.'); ?></strong></span>
            </div>
            <div class="cost-item">
                <span><strong>Margen Bruto:</strong></span>
                <span class="text-right <?php echo ($costo['margen_bruto'] >= 0) ? 'highlight-positive' : 'highlight-negative'; ?>">
                    <strong>Gs. <?php echo number_format($costo['margen_bruto'], 0, ',', '.'); ?></strong>
                </span>
            </div>
            <div class="cost-item">
                <span><strong>Margen Porcentual:</strong></span>
                <span class="text-right <?php echo ($costo['margen_porcentaje'] >= 0) ? 'highlight-positive' : 'highlight-negative'; ?>">
                    <strong><?php echo number_format($costo['margen_porcentaje'], 2, ',', '.'); ?>%</strong>
                </span>
            </div>
            <div class="cost-item total-row" style="border-top: 2px solid #333; padding-top: 10px;">
                <span><strong>COSTO UNITARIO:</strong></span>
                <span class="text-right"><strong>Gs. <?php echo number_format($costo['costo_unitario'], 0, ',', '.'); ?></strong></span>
            </div>
        </div>

        <!-- Cantidad Total Producida -->
        <div style="margin-top: 20px; padding: 15px; background-color: #f8f9fa; border-radius: 4px;">
            <div style="text-align: center; font-size: 16px;">
                <strong>CANTIDAD TOTAL PRODUCIDA: </strong>
                <?php echo number_format($costo['cantidad_total'], 2, ',', '.'); ?> unidades
            </div>
        </div>

        <!-- Observaciones -->
        <div style="margin-top: 30px;">
            <strong>Observaciones:</strong><br>
            <div style="border: 1px solid #ddd; padding: 15px; min-height: 80px; margin-top: 5px; border-radius: 4px;">
                <!-- Espacio para observaciones -->
            </div>
        </div>

        <!-- Firmas -->
        <div class="signature-section">
            <div style="display: flex; justify-content: space-between;">
                <div style="text-align: center;">
                    <div class="signature-line"></div>
                    <div>Firma del Responsable de Producción</div>
                </div>
                
                <div style="text-align: center;">
                    <div class="signature-line"></div>
                    <div>Firma del Gerente</div>
                </div>
            </div>
        </div>

        <!-- Pie de página -->
        <div class="footer">
            <div style="text-align: center; font-size: 11px; color: #666;">
                <strong>Reporte generado el: <?php echo date('d/m/Y H:i:s'); ?></strong><br>
                Sistema de Gestión de Producción - Carpintería La Familia<br>
                Para consultas: tel (021) 123-456 | email: carpinteriafamilia@gmail.com.py
            </div>
        </div>
    </div>

    <script>
        // Auto-impresión al cargar (opcional)
        window.onload = function() {
            // Descomenta la siguiente línea si quieres que se imprima automáticamente
            // window.print();
        };

        // Estilos para los botones (solo en pantalla)
        const style = document.createElement('style');
        style.textContent = `
            @media screen {
                .btn {
                    padding: 10px 20px;
                    margin: 0 10px;
                    border: none;
                    border-radius: 4px;
                    cursor: pointer;
                    font-size: 14px;
                }
                .btn-primary {
                    background-color: #007bff;
                    color: white;
                }
                .btn-default {
                    background-color: #6c757d;
                    color: white;
                }
                .btn:hover {
                    opacity: 0.8;
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>