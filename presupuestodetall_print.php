<?php
session_start();
require 'clases/conexion.php';

// Obtener el código del presupuesto
$vpre_cod = isset($_REQUEST['vpre_cod']) ? $_REQUEST['vpre_cod'] : 0;

if ($vpre_cod <= 0) {
    die("Error: No se especificó un presupuesto válido.");
}

// Obtener datos del presupuesto
$presupuesto = consultas::get_datos("SELECT * FROM v_presupuesto_producc_cabecera WHERE pre_cod = $vpre_cod");

if (empty($presupuesto)) {
    die("Error: No se encontró el presupuesto especificado.");
}

$presupuesto = $presupuesto[0];

// Obtener detalles del presupuesto
$detalles = consultas::get_datos("SELECT * FROM v_detalle_presupuesto WHERE pre_cod = $vpre_cod ORDER BY pre_cod_det");

// Calcular total
$total_general = 0;
if (!empty($detalles)) {
    foreach ($detalles as $detalle) {
        $total_general += $detalle['subtotal'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Presupuesto N° <?php echo $presupuesto['pre_cod']; ?></title>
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
            .total-row {
                background-color: #f8f9fa;
                font-weight: bold;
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
                max-width: 800px;
                margin: 0 auto;
                background: white;
                padding: 20px;
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin: 20px 0;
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
        .client-info, .budget-info {
            margin: 15px 0;
        }
        .signature-section {
            margin-top: 50px;
        }
        .signature-line {
            border-top: 1px solid #333;
            width: 300px;
            margin: 40px 0 10px 0;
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
            
            <div class="document-title">PRESUPUESTO</div>
            
            <div style="display: flex; justify-content: space-between;">
                <div class="budget-info">
                    <strong>N° Presupuesto:</strong> <?php echo $presupuesto['pre_cod']; ?><br>
                    <strong>Fecha:</strong> <?php echo date('d/m/Y', strtotime($presupuesto['fecha'])); ?><br>
                    <strong>Sucursal:</strong> <?php echo $presupuesto['sucursal']; ?>
                </div>
                
                <div class="client-info">
                    <strong>Cliente:</strong> <?php echo $presupuesto['cliente']; ?><br>
                    <strong>Empleado:</strong> <?php echo $presupuesto['empleado']; ?><br>
                    <strong>Estado:</strong> <?php echo $presupuesto['estado']; ?>
                </div>
            </div>
        </div>

        <!-- Detalles del presupuesto -->
        <table>
            <thead>
                <tr>
                    <th width="5%">#</th>
                    <th width="45%">Descripción del Artículo</th>
                    <th width="10%" class="text-center">Cantidad</th>
                    <th width="20%" class="text-right">Precio Unitario</th>
                    <th width="20%" class="text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($detalles)): ?>
                    <?php foreach ($detalles as $index => $detalle): ?>
                    <tr>
                        <td class="text-center"><?php echo $index + 1; ?></td>
                        <td><?php echo $detalle['art_descri'] . ' ' . $detalle['medida']. ' ' . $detalle['tamano']; ?></td>
                        <td class="text-center"><?php echo $detalle['pre_cant']; ?></td>
                        <td class="text-right">Gs. <?php echo number_format($detalle['pre_precio'], 0, ',', '.'); ?></td>
                        <td class="text-right">Gs. <?php echo number_format($detalle['subtotal'], 0, ',', '.'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center">No hay artículos en este presupuesto</td>
                    </tr>
                <?php endif; ?>
                
                <!-- Total -->
                <tr class="total-row">
                    <td colspan="4" class="text-right"><strong>TOTAL GENERAL:</strong></td>
                    <td class="text-right"><strong>Gs. <?php echo number_format($total_general, 0, ',', '.'); ?></strong></td>
                </tr>
            </tbody>
        </table>

        <!-- Información adicional -->
        <?php if (!empty($presupuesto['ped_cod'])): ?>
        <div style="margin-top: 10px;">
            <strong>Pedido de Origen:</strong> N° <?php echo $presupuesto['ped_cod']; ?>
        </div>
        <?php endif; ?>

        <!-- Observaciones -->
        <div style="margin-top: 20px;">
            <strong>Observaciones:</strong><br>
            <div style="border: 1px solid #ddd; padding: 10px; min-height: 50px; margin-top: 5px;">
                <!-- Espacio para observaciones -->
            </div>
        </div>

        <!-- Firmas -->
        <div class="signature-section">
            <div style="display: flex; justify-content: space-between;">
                <div style="text-align: center;">
                    <div class="signature-line"></div>
                    <div>Firma del Cliente</div>
                    <div style="font-size: 11px; margin-top: 5px;">Nombre y C.I.</div>
                </div>
                
                <div style="text-align: center;">
                    <div class="signature-line"></div>
                    <div>Firma del Responsable</div>
                    <div style="font-size: 11px; margin-top: 5px;"><?php echo $presupuesto['empleado']; ?></div>
                </div>
            </div>
        </div>

        <!-- Pie de página -->
        <div class="footer">
            <div style="text-align: center; font-size: 11px; color: #666;">
                <strong>¡Gracias por su preferencia!</strong><br>
                Este presupuesto es válido por 30 días a partir de la fecha de emisión.<br>
                Para consultas: tel (021) 123-456 | email: info@miempresa.com.py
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