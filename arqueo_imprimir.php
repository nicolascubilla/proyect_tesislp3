<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Impresión de Arqueo de Caja</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    
    <!-- Estilos optimizados para impresión -->
    <style>
        @media print {
            body {
                font-family: Arial, sans-serif;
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
        }
        
        @media screen {
            body {
                font-family: Arial, sans-serif;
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
            
            .btn-print {
                background: #007bff;
                color: white;
                border: none;
                padding: 10px 20px;
                border-radius: 4px;
                cursor: pointer;
                margin-bottom: 20px;
            }
            
            .btn-print:hover {
                background: #0056b3;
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
            padding: 10px;
            border-radius: 5px;
            margin: 15px 0;
            text-align: center;
            font-size: 16px;
            font-weight: bold;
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
        }
        
        .logo {
            text-align: center;
            margin-bottom: 10px;
        }
        
        .logo-img {
            max-width: 150px;
            height: auto;
        }
    </style>
</head>
<body>
    <?php

    
    // Incluir conexión a la base de datos
    require_once 'clases/conexion.php';
    
    if (!empty($_GET['id'])) {
        $arq_cod = $_GET['id'];
        $arqueos = consultas::get_datos("SELECT * FROM v_arqueo_caja WHERE arq_cod = $arq_cod");
        
        if (!empty($arqueos)) {
            $arqueo = $arqueos[0];
            
            // Calcular porcentajes
            $total_general = $arqueo['total_general'];
            $porcentajes = array();
            if ($total_general > 0) {
                $porcentajes['efectivo'] = ($arqueo['total_efectivo'] / $total_general) * 100;
                $porcentajes['tarjetas'] = ($arqueo['total_tarjetas'] / $total_general) * 100;
                $porcentajes['cheques'] = ($arqueo['total_cheques'] / $total_general) * 100;
                $porcentajes['otros'] = ($arqueo['total_otros'] / $total_general) * 100;
            } else {
                $porcentajes = array('efectivo' => 0, 'tarjetas' => 0, 'cheques' => 0, 'otros' => 0);
            }
            ?>
            
            <div class="container">
                <!-- Botón de impresión (solo visible en pantalla) -->
                <div class="no-print text-center">
                    <button class="btn-print" onclick="window.print()">
                        <i class="fa fa-print"></i> Imprimir Documento
                    </button>
                    <button class="btn-print" onclick="window.close()" style="background: #6c757d; margin-left: 10px;">
                        <i class="fa fa-times"></i> Cerrar
                    </button>
                </div>
                
                <!-- Cabecera del documento -->
                <div class="header">
                    <div class="logo">
                        <!-- Aquí puedes agregar el logo de tu empresa -->
                        <!-- <img src="img/logo.png" alt="Logo" class="logo-img"> -->
                   
                        <div class="empresa-info">Sistema de Gestión - Arqueo de Caja</div>
                    </div>
                    
                    <div class="documento-titulo text-center">
                        DETALLE DE ARQUEO DE CAJA
                    </div>
                    
                    <div class="text-center">
                        <strong>N° Arqueo:</strong> <?php echo $arqueo['arq_cod']; ?> | 
                        <strong>Fecha:</strong> <?php echo date('d/m/Y', strtotime($arqueo['fecha'])); ?> | 
                        <strong>Hora:</strong> <?php echo $arqueo['hora']; ?>
                    </div>
                </div>
                
                <!-- Información del arqueo -->
                <table class="detalle-cabecera">
                    <tr>
                        <th>N° Arqueo:</th>
                        <td><?php echo $arqueo['arq_cod']; ?></td>
                        <th>Fecha:</th>
                        <td><?php echo date('d/m/Y', strtotime($arqueo['fecha'])); ?></td>
                    </tr>
                    <tr>
                        <th>Hora:</th>
                        <td><?php echo $arqueo['hora']; ?></td>
                        <th>ID Caja:</th>
                        <td><?php echo $arqueo['id_caja']; ?></td>
                    </tr>
                    <tr>
                        <th>Usuario:</th>
                        <td><?php echo $arqueo['usuario']; ?></td>
                        <th>Código Usuario:</th>
                        <td><?php echo $arqueo['usu_cod']; ?></td>
                    </tr>
                </table>
                
                <!-- Resumen de medios de pago -->
                <div class="resumen-caja">
                    <h4 class="text-center" style="margin-bottom: 15px;">RESUMEN DE MEDIOS DE PAGO</h4>
                    
                    <div class="resumen-item">
                        <span>EFECTIVO:</span>
                        <span class="monto"><?php echo number_format($arqueo['total_efectivo'], 0, ",", "."); ?> Gs.</span>
                    </div>
                    
                    <div class="resumen-item">
                        <span>TARJETAS:</span>
                        <span class="monto"><?php echo number_format($arqueo['total_tarjetas'], 0, ",", "."); ?> Gs.</span>
                    </div>
                    
                    <div class="resumen-item">
                        <span>CHEQUES:</span>
                        <span class="monto"><?php echo number_format($arqueo['total_cheques'], 0, ",", "."); ?> Gs.</span>
                    </div>
                    
                    <div class="resumen-item">
                        <span>OTROS MEDIOS:</span>
                        <span class="monto"><?php echo number_format($arqueo['total_otros'], 0, ",", "."); ?> Gs.</span>
                    </div>
                    
                    <div class="resumen-item">
                        <span>TOTAL GENERAL:</span>
                        <span class="monto"><?php echo number_format($arqueo['total_general'], 0, ",", "."); ?> Gs.</span>
                    </div>
                </div>
                
                <!-- Detalle del arqueo -->
                <h4 class="text-center">DETALLE DEL ARQUEO</h4>
                <table class="table-detalle">
                    <thead>
                        <tr>
                            <th>MEDIO DE PAGO</th>
                            <th>MONTO</th>
                            <th>PORCENTAJE</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="text-left">EFECTIVO</td>
                            <td class="monto"><?php echo number_format($arqueo['total_efectivo'], 0, ",", "."); ?> Gs.</td>
                            <td><?php echo number_format($porcentajes['efectivo'], 2); ?>%</td>
                        </tr>
                        
                        <tr>
                            <td class="text-left">TARJETAS</td>
                            <td class="monto"><?php echo number_format($arqueo['total_tarjetas'], 0, ",", "."); ?> Gs.</td>
                            <td><?php echo number_format($porcentajes['tarjetas'], 2); ?>%</td>
                        </tr>
                        
                        <tr>
                            <td class="text-left">CHEQUES</td>
                            <td class="monto"><?php echo number_format($arqueo['total_cheques'], 0, ",", "."); ?> Gs.</td>
                            <td><?php echo number_format($porcentajes['cheques'], 2); ?>%</td>
                        </tr>
                        
                        <tr>
                            <td class="text-left">OTROS MEDIOS</td>
                            <td class="monto"><?php echo number_format($arqueo['total_otros'], 0, ",", "."); ?> Gs.</td>
                            <td><?php echo number_format($porcentajes['otros'], 2); ?>%</td>
                        </tr>
                        
                        <tr style="background-color: #f8f9fa;">
                            <td class="text-right bold">TOTAL GENERAL</td>
                            <td class="monto"><?php echo number_format($arqueo['total_general'], 0, ",", "."); ?> Gs.</td>
                            <td class="bold">100.00%</td>
                        </tr>
                    </tbody>
                </table>
                
                <!-- Verificación del saldo -->
                <div class="total-general">
                    VERIFICACIÓN DEL SALDO: 
                    <span style="color: <?php echo ($arqueo['saldo_total'] == $arqueo['total_general']) ? '#28a745' : '#dc3545'; ?>;">
                        <?php echo number_format($arqueo['saldo_total'], 0, ",", "."); ?> Gs.
                    </span>
                    | 
                    ESTADO: 
                    <span style="color: <?php echo ($arqueo['saldo_total'] == $arqueo['total_general']) ? '#28a745' : '#dc3545'; ?>;">
                        <?php echo ($arqueo['saldo_total'] == $arqueo['total_general']) ? 'CONCILIADO' : 'DIFERENCIA'; ?>
                    </span>
                </div>
                
                <!-- Firmas y observaciones -->
                <div class="firma">
                    <div class="text-center">
                        _________________________<br>
                        <strong>Firma del Responsable</strong><br>
                        <?php echo $arqueo['usuario']; ?>
                    </div>
                </div>
                
                <div class="observaciones">
                    <strong>Observaciones:</strong><br>
                    <div style="min-height: 40px; border-bottom: 1px dashed #ccc; margin-top: 5px;"></div>
                </div>
                
                <!-- Información del sistema -->
                <div class="text-center" style="margin-top: 30px; font-size: 10px; color: #666;">
                    Documento generado el <?php echo date('d/m/Y H:i:s'); ?>   Sistema de Gestión - Carpinteria la familia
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
                
                // Volver a la página anterior después de imprimir
                window.onafterprint = function() {
                    // Opcional: cerrar la ventana después de imprimir
                    // window.close();
                };
            </script>
            
            <?php
        } else {
            echo "<div class='container' style='text-align: center; padding: 50px;'>
                    <h3>Error: Arqueo no encontrado</h3>
                    <p>No se encontraron detalles para el arqueo N° " . htmlspecialchars($arq_cod) . ".</p>
                    <button class='btn-print no-print' onclick='window.close()'>Cerrar</button>
                  </div>";
        }
    } else {
        echo "<div class='container' style='text-align: center; padding: 50px;'>
                <h3>Error: Parámetro inválido</h3>
                <p>No se ha especificado un arqueo válido.</p>
                <button class='btn-print no-print' onclick='window.close()'>Cerrar</button>
              </div>";
    }
    ?>
</body>
</html>