<?php
session_start();
require_once 'clases/conexion.php';

// Verificar que se reciba el ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Error: No se especificó la recaudación a imprimir");
}

$rec_cod = intval($_GET['id']);

// Obtener datos de la recaudación
$recaudacion = consultas::get_datos("
    SELECT 
        rd.rec_cod,
        rd.fecha,
        rd.monto_efectivo,
        rd.monto_cheques,
        rd.monto_tarjetas,
        rd.total_depositar,
        rd.nro_comprobante,
        rd.observaciones,
        rd.fecha,
        b.nombre as banco_nombre,
        s.suc_descri,
        u.usu_nick,
        c.id_caja,
        TO_CHAR(c.fecha, 'DD/MM/YYYY') as fecha_apertura,
        TO_CHAR(c.hora_apertura, 'HH24:MI') as hora_apertura,
        c.monto_apertura
    FROM recaudaciones_depositar rd
    LEFT JOIN bancos b ON rd.id_banco = b.id_banco
    LEFT JOIN sucursal s ON rd.id_sucursal = s.id_sucursal
    LEFT JOIN usuarios u ON rd.usu_cod = u.usu_cod
    LEFT JOIN caja_apertura_cierre c ON rd.id_caja = c.id_caja
    WHERE rd.rec_cod = $rec_cod
");

if (!$recaudacion || count($recaudacion) === 0) {
    die("Error: Recaudación no encontrada");
}

$rec = $recaudacion[0];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Comprobante de Recaudación a Depositar</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <!-- Estilos optimizados para impresión -->
    <style>
        @media print {
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: 'Arial', sans-serif;
                font-size: 12px;
                line-height: 1.4;
                color: #000;
                background: #fff;
                margin: 0;
                padding: 15px;
            }
            
            .no-print {
                display: none !important;
            }
            
            .page-break {
                page-break-after: always;
            }
            
            .container {
                width: 100%;
                max-width: 100%;
            }
            
            .text-center {
                text-align: center;
            }
            
            .text-right {
                text-align: right;
            }
            
            .text-left {
                text-align: left;
            }
            
            .bold {
                font-weight: bold;
            }
            
            .underline {
                border-bottom: 1px solid #000;
                padding-bottom: 2px;
            }
            
            .border-all {
                border: 1px solid #000;
            }
        }
        
        @media screen {
            body {
                font-family: 'Arial', sans-serif;
                font-size: 14px;
                line-height: 1.6;
                color: #333;
                background: #f4f4f4;
                margin: 0;
                padding: 20px;
            }
            
            .container {
                max-width: 800px;
                margin: 0 auto;
                background: #fff;
                padding: 20px;
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
                border-radius: 5px;
            }
            
            .text-center {
                text-align: center;
            }
            
            .text-right {
                text-align: right;
            }
            
            .text-left {
                text-align: left;
            }
            
            .bold {
                font-weight: bold;
            }
            
            .underline {
                border-bottom: 1px solid #333;
                padding-bottom: 2px;
            }
            
            .border-all {
                border: 1px solid #ddd;
            }
            
            .btn-print {
                background: #007bff;
                color: white;
                border: none;
                padding: 10px 20px;
                border-radius: 4px;
                cursor: pointer;
                margin-bottom: 20px;
                font-size: 14px;
            }
            
            .btn-print:hover {
                background: #0056b3;
            }
            
            .btn-close {
                background: #6c757d;
                color: white;
                border: none;
                padding: 10px 20px;
                border-radius: 4px;
                cursor: pointer;
                margin-bottom: 20px;
                font-size: 14px;
                margin-left: 10px;
            }
            
            .btn-close:hover {
                background: #545b62;
            }
        }
        
        /* Estilos comunes */
        .header {
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        
        .empresa-info {
            margin-bottom: 10px;
        }
        
        .empresa-nombre {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .documento-titulo {
            font-size: 16px;
            font-weight: bold;
            margin: 10px 0;
            text-transform: uppercase;
        }
        
        .detalle-cabecera {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        .detalle-cabecera th, .detalle-cabecera td {
            padding: 8px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .detalle-cabecera th {
            background-color: #f8f9fa;
            font-weight: bold;
            width: 30%;
        }
        
        .table-detalle {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        
        .table-detalle th, .table-detalle td {
            padding: 8px;
            text-align: center;
            border: 1px solid #ddd;
        }
        
        .table-detalle th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        
        .resumen-caja {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border-left: 4px solid #007bff;
        }
        
        .resumen-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding: 5px 0;
        }
        
        .resumen-item:last-child {
            border-top: 2px solid #ccc;
            margin-top: 10px;
            padding-top: 10px;
            font-weight: bold;
        }
        
        .monto {
            font-weight: bold;
        }
        
        .total-general {
            background: #e9ecef;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            border: 2px solid #007bff;
        }
        
        .firma {
            margin-top: 50px;
            border-top: 1px solid #333;
            padding-top: 10px;
            width: 60%;
        }
        
        .observaciones {
            margin-top: 20px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
            border: 1px dashed #ccc;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 10px;
        }
        
        .logo-img {
            max-width: 150px;
            height: auto;
        }
        
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 80px;
            color: rgba(0,0,0,0.1);
            z-index: -1;
            font-weight: bold;
            pointer-events: none;
        }
        
        .sello {
            border: 2px solid #dc3545;
            padding: 10px;
            text-align: center;
            margin: 20px 0;
            font-style: italic;
            color: #dc3545;
            border-radius: 5px;
        }
        
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin: 15px 0;
        }
        
        .info-box {
            border: 1px solid #ddd;
            padding: 10px;
            border-radius: 5px;
            background: #f8f9fa;
        }
        
        .info-box h4 {
            margin: 0 0 10px 0;
            padding-bottom: 5px;
            border-bottom: 1px solid #ccc;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Botones de control (solo visible en pantalla) -->
        <div class="no-print text-center" style="margin-bottom: 20px;">
            <button class="btn-print" onclick="window.print()">
                <i class="fa fa-print"></i> Imprimir Comprobante
            </button>
            <button class="btn-close" onclick="window.close()">
                <i class="fa fa-times"></i> Cerrar Ventana
            </button>
        </div>
        
        <!-- Marca de agua -->
        <div class="watermark no-print">
            COMPROBANTE
        </div>
        
        <!-- Cabecera del documento -->
        <div class="header">
            <div class="logo">
                <!-- Aquí puedes agregar el logo de tu empresa -->
                <!-- <img src="img/logo.png" alt="Logo" class="logo-img"> -->
                <div class="empresa-nombre">Carpinteria la Familia</div>
                <div class="empresa-info">Sistema de Gestión - Recaudaciones</div>
                <div class="empresa-info"><?php echo $rec['suc_descri']; ?></div>
            </div>
            
            <div class="documento-titulo text-center">
                COMPROBANTE DE RECAUDACIÓN A DEPOSITAR
            </div>
            
            <div class="text-center">
                <strong>N° Recaudación:</strong> <?php echo $rec['rec_cod']; ?> | 
                <strong>Fecha:</strong> <?php echo date('d/m/Y', strtotime($rec['fecha'])); ?> | 
                <strong>Comprobante:</strong> <?php echo htmlspecialchars($rec['nro_comprobante']); ?>
            </div>
        </div>
        
        <!-- Información de la recaudación -->
        <div class="grid-2">
            <div class="info-box">
                <h4>INFORMACIÓN DEL DEPÓSITO</h4>
                <p><strong>N° Recaudación:</strong> <?php echo $rec['rec_cod']; ?></p>
                <p><strong>Fecha Depósito:</strong> <?php echo date('d/m/Y', strtotime($rec['fecha'])); ?></p>
                <p><strong>Banco Destino:</strong> <?php echo htmlspecialchars($rec['banco_nombre']); ?></p>
                <p><strong>N° Comprobante:</strong> <?php echo htmlspecialchars($rec['nro_comprobante']); ?></p>
            </div>
            
            <div class="info-box">
                <h4>INFORMACIÓN DE LA CAJA</h4>
                <p><strong>Caja N°:</strong> <?php echo $rec['id_caja']; ?></p>
                <p><strong>Fecha Apertura:</strong> <?php echo $rec['fecha_apertura']; ?></p>
                <p><strong>Hora Apertura:</strong> <?php echo $rec['hora_apertura']; ?></p>
                <p><strong>Monto Apertura:</strong> <?php echo number_format($rec['monto_apertura'], 0, ',', '.'); ?> Gs.</p>
            </div>
        </div>
        
        <!-- Resumen de montos -->
        <div class="resumen-caja">
            <h4 class="text-center" style="margin-bottom: 15px;">DETALLE DE MONTOS A DEPOSITAR</h4>
            
            <div class="resumen-item">
                <span>EFECTIVO:</span>
                <span class="monto"><?php echo number_format($rec['monto_efectivo'], 0, ',', '.'); ?> Gs.</span>
            </div>
            
            <div class="resumen-item">
                <span>CHEQUES:</span>
                <span class="monto"><?php echo number_format($rec['monto_cheques'], 0, ',', '.'); ?> Gs.</span>
            </div>
            
            <div class="resumen-item">
                <span>TARJETAS:</span>
                <span class="monto"><?php echo number_format($rec['monto_tarjetas'], 0, ',', '.'); ?> Gs.</span>
            </div>
            
            <div class="resumen-item">
                <span>TOTAL A DEPOSITAR:</span>
                <span class="monto"><?php echo number_format($rec['total_depositar'], 0, ',', '.'); ?> Gs.</span>
            </div>
        </div>
        
        <!-- Detalle en tabla -->
        <h4 class="text-center">DESGLOSE DE LA RECAUDACIÓN</h4>
        <table class="table-detalle">
            <thead>
                <tr>
                    <th>CONCEPTO</th>
                    <th>MONTO (Gs.)</th>
                    <th>PORCENTAJE</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $total = $rec['total_depositar'];
                $porcentajes = [
                    'efectivo' => $total > 0 ? ($rec['monto_efectivo'] / $total) * 100 : 0,
                    'cheques' => $total > 0 ? ($rec['monto_cheques'] / $total) * 100 : 0,
                    'tarjetas' => $total > 0 ? ($rec['monto_tarjetas'] / $total) * 100 : 0
                ];
                ?>
                
                <tr>
                    <td class="text-left">EFECTIVO</td>
                    <td class="monto"><?php echo number_format($rec['monto_efectivo'], 0, ',', '.'); ?></td>
                    <td><?php echo number_format($porcentajes['efectivo'], 2); ?>%</td>
                </tr>
                
                <tr>
                    <td class="text-left">CHEQUES</td>
                    <td class="monto"><?php echo number_format($rec['monto_cheques'], 0, ',', '.'); ?></td>
                    <td><?php echo number_format($porcentajes['cheques'], 2); ?>%</td>
                </tr>
                
                <tr>
                    <td class="text-left">TARJETAS</td>
                    <td class="monto"><?php echo number_format($rec['monto_tarjetas'], 0, ',', '.'); ?></td>
                    <td><?php echo number_format($porcentajes['tarjetas'], 2); ?>%</td>
                </tr>
                
                <tr style="background-color: #f8f9fa;">
                    <td class="text-right bold">TOTAL GENERAL</td>
                    <td class="monto"><?php echo number_format($rec['total_depositar'], 0, ',', '.'); ?></td>
                    <td class="bold">100.00%</td>
                </tr>
            </tbody>
        </table>
        
        <!-- Total general destacado -->
        <div class="total-general">
            <i class="fa fa-money-bill-wave"></i> 
            TOTAL A DEPOSITAR: 
            <span style="font-size: 20px;">
                <?php echo number_format($rec['total_depositar'], 0, ',', '.'); ?> GUARANÍES
            </span>
        </div>
        
        <!-- Información adicional -->
        <div class="grid-2">
            <div class="info-box">
                <h4>INFORMACIÓN DEL USUARIO</h4>
                <p><strong>Usuario Registro:</strong> <?php echo htmlspecialchars($rec['usu_nick']); ?></p>
                <p><strong>Fecha Registro:</strong> <?php echo date('d/m/Y H:i:s', strtotime($rec['fecha'])); ?></p>
                <p><strong>Sucursal:</strong> <?php echo htmlspecialchars($rec['suc_descri']); ?></p>
            </div>
            
            <div class="info-box">
                <h4>ESTADO</h4>
                <p><strong>Estado:</strong> <span style="color: #28a745; font-weight: bold;">REGISTRADO</span></p>
                <p><strong>Comprobante:</strong> <?php echo htmlspecialchars($rec['nro_comprobante']); ?></p>
                <p><strong>Documento:</strong> COMPROBANTE DE RECAUDACIÓN</p>
            </div>
        </div>
        
        <!-- Observaciones -->
        <?php if (!empty($rec['observaciones'])): ?>
        <div class="observaciones">
            <h4>OBSERVACIONES:</h4>
            <p><?php echo nl2br(htmlspecialchars($rec['observaciones'])); ?></p>
        </div>
        <?php endif; ?>
        
        <!-- Sello de validación -->
        <div class="sello">
            <strong>DOCUMENTO GENERADO POR SISTEMA</strong><br>
            Este comprobante fue generado automáticamente y no requiere firma manuscrita
        </div>
        
        <!-- Firmas -->
        <div style="display: flex; justify-content: space-between; margin-top: 40px;">
            <div class="firma">
                <div class="text-center">
                    _________________________<br>
                    <strong>RESPONSABLE DE CAJA</strong><br>
                    Firma y Sello
                </div>
            </div>
            
            <div class="firma">
                <div class="text-center">
                    _________________________<br>
                    <strong>AUTORIZADO POR</strong><br>
                    Firma y Sello
                </div>
            </div>
        </div>
        
        <!-- Información del sistema -->
        <div class="text-center" style="margin-top: 30px; font-size: 10px; color: #666; border-top: 1px solid #ddd; padding-top: 10px;">
            <strong>Documento generado el:</strong> <?php echo date('d/m/Y H:i:s'); ?> | 
            <strong>Sistema de Gestión - TALLER MECÁNICO</strong> | 
            <strong>Usuario:</strong> <?php echo $_SESSION['usu_nick'] ?? 'Sistema'; ?> |
            <strong>IP:</strong> <?php echo $_SERVER['REMOTE_ADDR']; ?>
        </div>
        
        <!-- Código de barras simbólico -->
        <div class="text-center" style="margin-top: 20px; padding: 10px; background: #f8f9fa; border-radius: 5px;">
            <small>CÓDIGO: REC-<?php echo str_pad($rec['rec_cod'], 6, '0', STR_PAD_LEFT); ?>-<?php echo date('Ymd', strtotime($rec['fecha'])); ?></small>
            <div style="font-family: 'Courier New', monospace; letter-spacing: 2px; margin-top: 5px;">
                ||| <?php echo $rec['rec_cod'] . date('Ymd', strtotime($rec['fecha'])) . str_replace('.', '', $rec['total_depositar']); ?> |||
            </div>
        </div>
    </div>

    <script>
        // Auto-impresión al cargar la página
        window.onload = function() {
            // Esperar un momento para que se carguen todos los elementos
            setTimeout(function() {
                window.print();
            }, 500);
        };
        
        // Volver al listado después de imprimir (opcional)
        window.onafterprint = function() {
            // Opcional: cerrar la ventana después de imprimir
            // setTimeout(function() {
            //     window.close();
            // }, 1000);
        };
        
        // Tecla ESC para cerrar
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                window.close();
            }
        });
    </script>
</body>
</html>