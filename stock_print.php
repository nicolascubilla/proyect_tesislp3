<?php
session_start();
require_once 'clases/conexion.php';

// Obtener el NOMBRE de sucursal de la sesión
$nombre_sucursal = $_SESSION['sucursal'];

// Primero obtener el ID de la sucursal basado en el nombre
$sucursal_info = consultas::get_datos("
    SELECT id_sucursal FROM sucursal 
    WHERE suc_descri = '$nombre_sucursal'
");

if (!$sucursal_info || count($sucursal_info) === 0) {
    die("Error: No se pudo identificar la sucursal en la base de datos");
}

$id_sucursal = $sucursal_info[0]['id_sucursal'];

// Consulta para obtener el stock de materiales filtrado por sucursal
$stock_materiales = consultas::get_datos("
    SELECT * FROM v_stock_material 
    WHERE id_sucursal = $id_sucursal 
    ORDER BY dep_descri, nombre_material
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Reporte de Stock - <?php echo $nombre_sucursal; ?></title>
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
                max-width: 1000px;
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
        
        .table-stock {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        
        .table-stock th, .table-stock td {
            padding: 8px;
            text-align: left;
            border: 1px solid #ddd;
        }
        
        .table-stock th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        
        .table-stock .text-center {
            text-align: center;
        }
        
        .deposito-header {
            background-color: #e9ecef !important;
            font-weight: bold;
            text-align: center;
        }
        
        .estado-optimo {
            background-color: #d4edda;
            color: #155724;
            padding: 2px 6px;
            border-radius: 3px;
            font-weight: bold;
        }
        
        .estado-normal {
            background-color: #fff3cd;
            color: #856404;
            padding: 2px 6px;
            border-radius: 3px;
            font-weight: bold;
        }
        
        .estado-bajo {
            background-color: #f8d7da;
            color: #721c24;
            padding: 2px 6px;
            border-radius: 3px;
            font-weight: bold;
        }
        
        .resumen-box {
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
                🖨️ Imprimir Reporte
            </button>
            <button class="btn-close" onclick="window.close()">
                ❌ Cerrar Ventana
            </button>
        </div>
        
        <!-- Marca de agua -->
        <div class="watermark no-print">
            REPORTE STOCK
        </div>
        
        <!-- Cabecera del documento -->
        <div class="header">
            <div class="logo">
                <!-- Aquí puedes agregar el logo de tu empresa -->
                <!-- <img src="img/logo.png" alt="Logo" class="logo-img"> -->
                <div class="empresa-nombre">Carpinteria la Familia</div>
                <div class="empresa-info">Sistema de Gestión - Stock de Materiales</div>
                <div class="empresa-info"><?php echo $nombre_sucursal; ?></div>
            </div>
            
            <div class="documento-titulo text-center">
                REPORTE DE STOCK DE MATERIALES
            </div>
            
            <div class="text-center">
                <strong>Fecha:</strong> <?php echo date('d/m/Y'); ?> | 
                <strong>Hora:</strong> <?php echo date('H:i:s'); ?> | 
                <strong>Sucursal:</strong> <?php echo $nombre_sucursal; ?>
            </div>
        </div>

        <?php if(!empty($stock_materiales)){ 
            $total_materiales = 0;
            $total_depositos = 0;
            
            // Contar depósitos únicos
            $depositos_unicos = [];
            foreach($stock_materiales as $stock) {
                if(!in_array($stock['dep_descri'], $depositos_unicos)) {
                    $depositos_unicos[] = $stock['dep_descri'];
                    $total_depositos++;
                }
                $total_materiales++;
            }
            ?>
            
            <!-- Resumen general -->
            <div class="resumen-box">
                <h4 class="text-center">RESUMEN GENERAL</h4>
                <div class="grid-2">
                    <div class="info-box">
                        <h4>INFORMACIÓN GENERAL</h4>
                        <p><strong>Total Depósitos:</strong> <?php echo $total_depositos; ?></p>
                        <p><strong>Total Materiales:</strong> <?php echo $total_materiales; ?></p>
                        <p><strong>Sucursal:</strong> <?php echo $nombre_sucursal; ?></p>
                        <p><strong>Fecha Reporte:</strong> <?php echo date('d/m/Y H:i:s'); ?></p>
                    </div>
                    
                    <div class="info-box">
                        <h4>LEGENDA DE ESTADOS</h4>
                        <p><span class="estado-optimo">Óptimo</span> - Stock ≥ 80%</p>
                        <p><span class="estado-normal">Normal</span> - Stock 30% - 79%</p>
                        <p><span class="estado-bajo">Bajo</span> - Stock < 30%</p>
                    </div>
                </div>
            </div>
            
            <!-- Tabla principal de stock -->
            <h4 class="text-center">DETALLE DE STOCK POR DEPÓSITO</h4>
            <table class="table-stock">
                <thead>
                    <tr>
                        <th width="5%">#</th>
                        <th width="35%">Material</th>
                        <th width="20%">Depósito</th>
                        <th width="15%" class="text-center">Disponible</th>
                        <th width="15%" class="text-center">Máximo</th>
                        <th width="10%" class="text-center">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $contador = 1;
                    $deposito_actual = '';
                    foreach ($stock_materiales as $stock) { 
                        // Si cambia el depósito, mostrar una fila separadora
                        if($deposito_actual != $stock['dep_descri']) {
                            $deposito_actual = $stock['dep_descri'];
                    ?>
                            <tr class="deposito-header">
                                <td colspan="6">DEPÓSITO: <?php echo $stock['dep_descri']; ?></td>
                            </tr>
                    <?php 
                        }
                        
                        // Calcular porcentaje de stock
                        $porcentaje = 0;
                        if($stock['cantidad_maxima'] > 0) {
                            $porcentaje = ($stock['cantidad_disponible'] / $stock['cantidad_maxima']) * 100;
                        }
                        
                        // Determinar clase de estado según el porcentaje
                        $clase_estado = '';
                        $texto_estado = '';
                        if($porcentaje >= 80) {
                            $clase_estado = 'estado-optimo';
                            $texto_estado = 'Óptimo';
                        } elseif($porcentaje >= 30) {
                            $clase_estado = 'estado-normal';
                            $texto_estado = 'Normal';
                        } else {
                            $clase_estado = 'estado-bajo';
                            $texto_estado = 'Bajo';
                        }
                    ?>
                        <tr>
                            <td class="text-center"><?php echo $contador++; ?></td>
                            <td><?php echo $stock['nombre_material']; ?></td>
                            <td><?php echo $stock['dep_descri']; ?></td>
                            <td class="text-center"><?php echo $stock['cantidad_disponible']; ?></td>
                            <td class="text-center"><?php echo $stock['cantidad_maxima']; ?></td>
                            <td class="text-center <?php echo $clase_estado; ?>">
                                <?php echo $texto_estado; ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
            
            <!-- Resumen por estado -->
            <?php
            // Calcular resumen por estado
            $resumen_estado = ['Óptimo' => 0, 'Normal' => 0, 'Bajo' => 0];
            foreach($stock_materiales as $stock) {
                $porcentaje = 0;
                if($stock['cantidad_maxima'] > 0) {
                    $porcentaje = ($stock['cantidad_disponible'] / $stock['cantidad_maxima']) * 100;
                }
                
                if($porcentaje >= 80) {
                    $resumen_estado['Óptimo']++;
                } elseif($porcentaje >= 30) {
                    $resumen_estado['Normal']++;
                } else {
                    $resumen_estado['Bajo']++;
                }
            }
            ?>
            
            <div class="resumen-box">
                <h4 class="text-center">RESUMEN POR ESTADO DE STOCK</h4>
                <table class="table-stock" style="width: 60%; margin: 0 auto;">
                    <thead>
                        <tr>
                            <th>Estado</th>
                            <th class="text-center">Cantidad</th>
                            <th class="text-center">Porcentaje</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><span class="estado-optimo">Óptimo</span></td>
                            <td class="text-center"><?php echo $resumen_estado['Óptimo']; ?></td>
                            <td class="text-center"><?php echo number_format(($resumen_estado['Óptimo'] / $total_materiales) * 100, 1); ?>%</td>
                        </tr>
                        <tr>
                            <td><span class="estado-normal">Normal</span></td>
                            <td class="text-center"><?php echo $resumen_estado['Normal']; ?></td>
                            <td class="text-center"><?php echo number_format(($resumen_estado['Normal'] / $total_materiales) * 100, 1); ?>%</td>
                        </tr>
                        <tr>
                            <td><span class="estado-bajo">Bajo</span></td>
                            <td class="text-center"><?php echo $resumen_estado['Bajo']; ?></td>
                            <td class="text-center"><?php echo number_format(($resumen_estado['Bajo'] / $total_materiales) * 100, 1); ?>%</td>
                        </tr>
                        <tr style="font-weight: bold; background-color: #e9ecef;">
                            <td>TOTAL</td>
                            <td class="text-center"><?php echo $total_materiales; ?></td>
                            <td class="text-center">100%</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
        <?php }else{ ?>
            <div class="text-center" style="padding: 40px; color: #666;">
                <h3>No se han encontrado materiales en stock para esta sucursal</h3>
            </div>
        <?php } ?>
        
        <!-- Sello de validación -->
        <div class="sello">
            <strong>DOCUMENTO GENERADO POR SISTEMA</strong><br>
            Reporte de stock generado automáticamente
        </div>
        
        <!-- Información del sistema -->
        <div class="text-center" style="margin-top: 30px; font-size: 10px; color: #666; border-top: 1px solid #ddd; padding-top: 10px;">
            <strong>Documento generado el:</strong> <?php echo date('d/m/Y H:i:s'); ?> | 
            <strong>Sistema de Gestión - CARPINTERIA LA FAMILIA</strong> | 
            <strong>Usuario:</strong> <?php echo $_SESSION['usu_nick'] ?? 'Sistema'; ?> |
            <strong>IP:</strong> <?php echo $_SERVER['REMOTE_ADDR']; ?>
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