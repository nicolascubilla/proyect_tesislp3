<?php
session_start();
require_once 'clases/conexion.php';

// Obtener parámetros del filtro
$fecha_desde = $_GET['fecha_desde'] ?? date('Y-m-01');
$fecha_hasta = $_GET['fecha_hasta'] ?? date('Y-m-d');
$estado = $_GET['estado'] ?? '';
$sucursal = $_GET['sucursal'] ?? '';

// Construir consulta con filtros
$where_conditions = ["n.fecha_nota BETWEEN '$fecha_desde' AND '$fecha_hasta 23:59:59'"];

if (!empty($estado)) {
    $where_conditions[] = "n.id_estado = $estado";
}

if (!empty($sucursal)) {
    $where_conditions[] = "n.id_sucursal = $sucursal";
}

$where_clause = implode(' AND ', $where_conditions);

// Consulta principal
$query = "
    SELECT 
        n.id_nota_credito,
        n.id_factura,
        to_char(n.fecha_nota, 'DD/MM/YYYY HH24:MI') AS fecha_nota,
        n.monto_nota,
        e.nombre AS estado,
        n.usu_cod,
        n.id_sucursal,
        n.id_estado,
        n.motivo,
        s.suc_descri AS sucursal,
        u.usu_nick AS usuario,
        f.prv_cod,
        p.prv_razonsocial,
        p.prv_ruc,
        f.id_factu_proveedor,
        f.fecha_emision as fecha_factura,
        f.monto_total as monto_factura
    FROM nota_credito n
    JOIN estado e ON n.id_estado = e.id_estado
    JOIN sucursal s ON n.id_sucursal = s.id_sucursal
    JOIN usuarios u ON n.usu_cod = u.usu_cod
    JOIN factura_compras f ON n.id_factura = f.id_factura
    JOIN proveedor p ON f.prv_cod = p.prv_cod
    WHERE $where_clause
    ORDER BY n.fecha_nota DESC, n.id_nota_credito DESC
";

$notas_credito = consultas::get_datos($query);

// Calcular totales
$total_general = 0;
$cantidad_notas = 0;
if (!empty($notas_credito)) {
    $cantidad_notas = count($notas_credito);
    foreach ($notas_credito as $nota) {
        $total_general += $nota['monto_nota'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Informe Notas de Crédito Compras</title>
    
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                margin: 0;
                padding: 0;
                font-size: 12px;
            }
            .container {
                width: 100%;
                max-width: none;
                padding: 0;
            }
            .invoice-box {
                box-shadow: none;
                border: none;
                padding: 10px;
            }
            .page-break {
                page-break-after: always;
            }
        }
        
        body {
            font-family: 'Arial', sans-serif;
            font-size: 12px;
            background-color: #f8f9fa;
            padding: 20px;
        }
        
        .invoice-box {
            max-width: 210mm;
            margin: 0 auto;
            padding: 20px;
            background: white;
            border: 1px solid #ddd;
            box-shadow: 0 0 10px rgba(0, 0, 0, .15);
        }
        
        .header-section {
            border-bottom: 3px double #333;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        
        .company-info {
            text-align: center;
        }
        
        .document-title {
            font-size: 20px;
            font-weight: bold;
            text-transform: uppercase;
            margin: 10px 0;
            color: #333;
        }
        
        .section-title {
            background-color: #f8f9fa;
            padding: 8px 12px;
            font-weight: bold;
            border-left: 4px solid #007bff;
            margin-bottom: 10px;
        }
        
        .table-items {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            font-size: 11px;
        }
        
        .table-items th {
            background-color: #343a40;
            color: white;
            border: 1px solid #dee2e6;
            padding: 8px;
            text-align: center;
            font-weight: bold;
        }
        
        .table-items td {
            border: 1px solid #dee2e6;
            padding: 8px;
            vertical-align: top;
        }
        
        .totals-section {
            margin-top: 20px;
            text-align: right;
        }
        
        .totals-table {
            width: 300px;
            margin-left: auto;
            border: 1px solid #ddd;
        }
        
        .totals-table td {
            padding: 5px 10px;
            border-bottom: 1px solid #eee;
        }
        
        .info-box {
            border: 1px solid #ddd;
            padding: 10px;
            margin-bottom: 10px;
            background-color: #f8f9fa;
        }
        
        .text-bold {
            font-weight: bold;
        }
        
        .text-right {
            text-align: right;
        }
        
        .text-center {
            text-align: center;
        }
        
        .filtros-section {
            background-color: #e9ecef;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .badge-estado {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="invoice-box">
            <!-- Encabezado -->
            <div class="header-section">
                <div class="row">
                    <div class="col-4">
                        <div class="company-info">
                            <h5>EMPRESA Carpinteria la Familia</h5>
                            <p class="mb-0">Sistema de Gestión</p>
                        </div>
                    </div>
                    <div class="col-4 text-center">
                        <div class="document-title">INFORME DE NOTAS DE CRÉDITO COMPRAS</div>
                        <div class="mt-2">
                            <h5>Período: <?php echo date('d/m/Y', strtotime($fecha_desde)); ?> - <?php echo date('d/m/Y', strtotime($fecha_hasta)); ?></h5>
                        </div>
                    </div>
                    <div class="col-4 text-right">
                        <div class="info-box">
                            <p><strong>Fecha Emisión:</strong><br><?php echo date('d/m/Y H:i:s'); ?></p>
                            <p><strong>Total Registros:</strong><br><?php echo $cantidad_notas; ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filtros Aplicados -->
            <div class="filtros-section">
                <div class="section-title">FILTROS APLICADOS</div>
                <div class="row">
                    <div class="col-4">
                        <strong>Fecha:</strong> <?php echo date('d/m/Y', strtotime($fecha_desde)); ?> - <?php echo date('d/m/Y', strtotime($fecha_hasta)); ?>
                    </div>
                    <div class="col-4">
                        <strong>Estado:</strong> <?php echo empty($estado) ? 'Todos' : $notas_credito[0]['estado']; ?>
                    </div>
                    <div class="col-4">
                        <strong>Sucursal:</strong> <?php echo empty($sucursal) ? 'Todas' : $notas_credito[0]['sucursal']; ?>
                    </div>
                </div>
            </div>
            
            <!-- Lista de Notas de Crédito -->
            <div class="details-section">
                <div class="section-title">NOTAS DE CRÉDITO COMPRAS</div>
                
                <?php if (!empty($notas_credito)) { ?>
                    <table class="table table-items">
                        <thead>
                            <tr>
                                <th width="8%">N° NOTA</th>
                                <th width="10%">FECHA</th>
                                <th width="15%">PROVEEDOR</th>
                                <th width="12%">FACTURA</th>
                                <th width="20%">MOTIVO</th>
                                <th width="10%">ESTADO</th>
                                <th width="10%">SUCURSAL</th>
                                <th width="15%">MONTO</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $contador = 1;
                            foreach ($notas_credito as $nota) { 
                                $clase_estado = $nota['estado'] === 'APROBADO' ? 'badge-success' : 
                                              ($nota['estado'] === 'ANULADO' ? 'badge-danger' : 'badge-warning');
                            ?>
                                <tr>
                                    <td class="text-center"><?php echo str_pad($nota['id_nota_credito'], 6, '0', STR_PAD_LEFT); ?></td>
                                    <td class="text-center"><?php echo $nota['fecha_nota']; ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($nota['prv_razonsocial']); ?><br>
                                        <small class="text-muted">RUC: <?php echo htmlspecialchars($nota['prv_ruc']); ?></small>
                                    </td>
                                    <td class="text-center">
                                        <?php echo htmlspecialchars($nota['id_factu_proveedor']); ?><br>
                                        <small class="text-muted"><?php echo date('d/m/Y', strtotime($nota['fecha_factura'])); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($nota['motivo']); ?></td>
                                    <td class="text-center">
                                        <span class="badge-estado <?php echo $clase_estado; ?>">
                                            <?php echo $nota['estado']; ?>
                                        </span>
                                    </td>
                                    <td class="text-center"><?php echo $nota['sucursal']; ?></td>
                                    <td class="text-right">Gs. <?php echo number_format($nota['monto_nota'], 0, ',', '.'); ?></td>
                                </tr>
                            <?php 
                                $contador++;
                            } 
                            ?>
                        </tbody>
                        <tfoot>
                            <tr style="background-color: #e9ecef;">
                                <td colspan="7" class="text-right text-bold">TOTAL GENERAL:</td>
                                <td class="text-right text-bold">Gs. <?php echo number_format($total_general, 0, ',', '.'); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                    
                    <!-- Resumen Estadístico -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="section-title">RESUMEN ESTADÍSTICO</div>
                            <div class="row text-center">
                                <div class="col-4">
                                    <div class="info-box">
                                        <h4><?php echo $cantidad_notas; ?></h4>
                                        <p><strong>Total Notas de Crédito</strong></p>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="info-box">
                                        <h4>Gs. <?php echo number_format($total_general, 0, ',', '.'); ?></h4>
                                        <p><strong>Monto Total</strong></p>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="info-box">
                                        <h4><?php echo $cantidad_notas > 0 ? number_format($total_general / $cantidad_notas, 0, ',', '.') : 0; ?></h4>
                                        <p><strong>Promedio por Nota</strong></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                <?php } else { ?>
                    <div class="alert alert-warning text-center">
                        <h4>No se encontraron notas de crédito</h4>
                        <p>No hay registros que coincidan con los filtros aplicados.</p>
                    </div>
                <?php } ?>
            </div>
            
            <!-- Pie de página -->
            <div class="footer-section mt-4">
                <div class="row">
                    <div class="col-6">
                        <p><strong>Generado por:</strong> <?php echo $_SESSION['usu_nick'] ?? 'Sistema'; ?></p>
                    </div>
                    <div class="col-6 text-right">
                        <p><strong>Página:</strong> 1 de 1</p>
                    </div>
                </div>
                <hr>
                <p class="text-center text-muted">
                    Informe generado automáticamente por el Sistema de Gestión - Carpinteria la Familia
                </p>
            </div>
            
            <!-- Botones de acción (no se imprimen) -->
            <div class="text-center no-print mt-4">
                <button onclick="window.print()" class="btn btn-primary btn-lg">
                    <i class="glyphicon glyphicon-print"></i> Imprimir
                </button>
                <button onclick="window.close()" class="btn btn-secondary btn-lg">
                    <i class="glyphicon glyphicon-remove"></i> Cerrar
                </button>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        $(document).ready(function() {
            $('.btn-primary').focus();
            
            // Auto-imprimir si se desea
            setTimeout(function() {
                // window.print(); // Descomentar para auto-imprimir
            }, 1000);
        });
    </script>
</body>
</html>