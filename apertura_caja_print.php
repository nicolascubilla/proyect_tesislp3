<?php
// apertura_caja_print.php
session_start();
require_once 'clases/conexion.php';

// Obtener el id_caja desde la URL
$id_caja = isset($_GET['vid_caja']) ? intval($_GET['vid_caja']) : 0;

if ($id_caja <= 0) {
    die("Error: ID de caja no válido");
}

// Consultar los datos de la vista
$sql = "SELECT * FROM v_apertura_cierre_caja_detalle WHERE id_caja = $id_caja";
$caja = consultas::get_datos($sql);

if (!$caja) {
    die("Error: No se encontró información para el ID de caja proporcionado");
}

// Obtener el primer registro (debería ser único por id_caja)
$caja = $caja[0];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Apertura y Cierre de Caja</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 20px;
            color: #000;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            border: 1px solid #000;
            padding: 20px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }
        
        .header h1 {
            margin: 0;
            font-size: 18px;
            text-transform: uppercase;
        }
        
        .empresa-info {
            text-align: center;
            margin-bottom: 15px;
        }
        
        .empresa-info h2 {
            margin: 5px 0;
            font-size: 16px;
        }
        
        .empresa-info p {
            margin: 2px 0;
            font-size: 11px;
        }
        
        .info-section {
            margin-bottom: 15px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 10px;
        }
        
        .info-item {
            margin-bottom: 8px;
        }
        
        .info-label {
            font-weight: bold;
            display: inline-block;
            width: 150px;
        }
        
        .info-value {
            display: inline-block;
        }
        
        .montos-section {
            margin: 20px 0;
        }
        
        .monto-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 10px;
        }
        
        .monto-box {
            border: 1px solid #000;
            padding: 10px;
            text-align: center;
        }
        
        .monto-label {
            font-weight: bold;
            font-size: 11px;
            margin-bottom: 5px;
        }
        
        .monto-valor {
            font-size: 14px;
            font-weight: bold;
        }
        
        .diferencia {
            background-color: #f0f0f0;
            border: 1px solid #000;
            padding: 8px;
            text-align: center;
            margin-top: 10px;
        }
        
        .diferencia.positiva {
            background-color: #d4edda;
            color: #155724;
        }
        
        .diferencia.negativa {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .observaciones {
            margin-top: 15px;
            padding: 10px;
            border: 1px solid #000;
            min-height: 60px;
        }
        
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            border-top: 1px solid #000;
            padding-top: 10px;
        }
        
        .estado {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .estado-activo {
            background-color: #d4edda;
            color: #155724;
        }
        
        .estado-cerrado {
            background-color: #cce5ff;
            color: #004085;
        }
        
        @media print {
            body {
                margin: 0;
                padding: 15px;
            }
            
            .no-print {
                display: none;
            }
            
            .container {
                border: none;
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Encabezado -->
        <div class="header">
            <h1>Reporte de Apertura y Cierre de Caja</h1>
        </div>
        
        <!-- Información de la empresa (modifica según tus necesidades) -->
        <div class="empresa-info">
            <h2>CARPINTERIA LA FAMILIA</h2>
            <p>Dirección: Calle San juan #123</p>
            <p>Teléfono: (123) 456-7890</p>
            <p>RUC: 5173021-0:</p>
        </div>
        
        <!-- Información general -->
        <div class="info-section">
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">N° de Caja:</span>
                    <span class="info-value"><?php echo htmlspecialchars($caja['id_caja']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Fecha:</span>
                    <span class="info-value"><?php echo htmlspecialchars($caja['fecha_formateada']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Estado:</span>
                    <span class="info-value estado <?php echo ($caja['estado'] == 'Activo') ? 'estado-activo' : 'estado-cerrado'; ?>">
                        <?php echo htmlspecialchars($caja['estado']); ?>
                    </span>
                </div>
            </div>
        </div>
        
        <!-- Información de apertura y cierre -->
        <div class="info-section">
            <div class="info-grid">
                <!-- Columna Apertura -->
                <div>
                    <h3>Apertura de Caja</h3>
                    <div class="info-item">
                        <span class="info-label">Hora de Apertura:</span>
                        <span class="info-value"><?php echo htmlspecialchars($caja['hora_apertura']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Usuario Apertura:</span>
                        <span class="info-value"><?php echo htmlspecialchars($caja['usuario_apertura']); ?></span>
                    </div>
                </div>
                
                <!-- Columna Cierre -->
                <div>
                    <h3>Cierre de Caja</h3>
                    <div class="info-item">
                        <span class="info-label">Hora de Cierre:</span>
                        <span class="info-value">
                            <?php echo !empty($caja['hora_cierre']) ? htmlspecialchars($caja['hora_cierre']) : 'PENDIENTE'; ?>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Usuario Cierre:</span>
                        <span class="info-value">
                            <?php echo !empty($caja['usuario_cierre']) ? htmlspecialchars($caja['usuario_cierre']) : 'PENDIENTE'; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Montos -->
        <div class="montos-section">
            <div class="monto-grid">
                <!-- Monto Apertura -->
                <div class="monto-box">
                    <div class="monto-label">MONTO APERTURA</div>
                    <div class="monto-valor">S/. <?php echo number_format($caja['monto_apertura'], 2); ?></div>
                </div>
                
                <!-- Monto Cierre -->
                <div class="monto-box">
                    <div class="monto-label">MONTO CIERRE</div>
                    <div class="monto-valor">
                        <?php if (!empty($caja['monto_cierre'])): ?>
                            S/. <?php echo number_format($caja['monto_cierre'], 2); ?>
                        <?php else: ?>
                            PENDIENTE
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Diferencia -->
            <?php if (!empty($caja['diferencia'])): ?>
                <div class="diferencia <?php echo ($caja['diferencia'] >= 0) ? 'positiva' : 'negativa'; ?>">
                    <div class="monto-label">DIFERENCIA</div>
                    <div class="monto-valor">S/. <?php echo number_format($caja['diferencia'], 2); ?></div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Observaciones -->
        <?php if (!empty($caja['observaciones'])): ?>
        <div class="observaciones-section">
            <h3>Observaciones</h3>
            <div class="observaciones">
                <?php echo nl2br(htmlspecialchars($caja['observaciones'])); ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Pie de página -->
        <div class="footer">
            <p>Documento generado el: <?php echo date('d/m/Y H:i:s'); ?></p>
            <p>Sistema de Gestión - <?php echo date('Y'); ?></p>
        </div>
    </div>
    
    <!-- Botón para imprimir (solo visible en navegador) -->
    <div class="no-print" style="text-align: center; margin-top: 20px;">
        <button onclick="window.print()" style="padding: 10px 20px; font-size: 14px; cursor: pointer;">
            🖨️ Imprimir Reporte
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; font-size: 14px; cursor: pointer; margin-left: 10px;">
            ❌ Cerrar Ventana
        </button>
    </div>

    <script>
        // Auto-impresión al cargar la página (opcional)
        window.onload = function() {
            // Descomenta la siguiente línea si quieres que se imprima automáticamente
            // window.print();
        };
    </script>
</body>
</html>