<?php
session_start();
require_once 'clases/conexion.php';

// Obtener el ID de la nota de débito desde la URL
$id_nota_debito = isset($_GET['id_nota']) ? intval($_GET['id_nota']) : 0;

if ($id_nota_debito <= 0) {
    die("ID de nota de débito no válido");
}

// Consulta para obtener los datos principales de la nota de débito
$query_nota = "
    SELECT 
        n.id_nota_debito,
        n.id_factura,
        to_char(n.fecha_emision, 'DD/MM/YYYY HH24:MI') AS fecha_emision,
        n.monto_total,
        n.motivo,
        e.nombre AS estado,
        n.usu_cod,
        n.id_sucursal,
        n.id_estado,
        s.suc_descri AS sucursal,
        u.usu_nick AS usuario,
        f.prv_cod,
        p.prv_razonsocial,
        p.prv_ruc,
        p.prv_direccion,
        p.prv_telefono,
        f.timbrado,
        f.fact_cuota,
        f.id_factu_proveedor,
        f.fecha_emision as fecha_factura,
        f.monto_total as monto_factura
    FROM nota_debito n
    JOIN estado e ON n.id_estado = e.id_estado
    JOIN sucursal s ON n.id_sucursal = s.id_sucursal
    JOIN usuarios u ON n.usu_cod = u.usu_cod
    JOIN factura_compras f ON n.id_factura = f.id_factura
    JOIN proveedor p ON f.prv_cod = p.prv_cod
    WHERE n.id_nota_debito = $id_nota_debito
";

$nota = consultas::get_datos($query_nota);

if (empty($nota)) {
    die("No se encontró la nota de débito solicitada");
}

$nota = $nota[0];

// Consulta para obtener los detalles de la factura original
$query_detalles = "
    SELECT 
        dfc.material_id,
        m.nombre_material,
        dfc.cantidad,
        dfc.costo_unitario,
        dfc.subtotal,
        dfc.iva_5,
        dfc.iva_10,
        d.dep_descri
    FROM detalle_factura_compra dfc
    JOIN material m ON dfc.material_id = m.material_id
    JOIN deposito d ON dfc.dep_cod = d.dep_cod
    WHERE dfc.id_factura = {$nota['id_factura']}
";

$detalles = consultas::get_datos($query_detalles);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota de Débito N° <?php echo $nota['id_nota_debito']; ?></title>
    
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
        }
        
        body {
            font-family: 'Arial', sans-serif;
            font-size: 12px;
            background-color: #f8f9fa;
            padding: 20px;
        }
        
        .invoice-box {
            max-width: 210mm;
            min-height: 297mm;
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
        
        .company-logo {
            max-width: 150px;
            margin-bottom: 10px;
        }
        
        .document-title {
            font-size: 20px;
            font-weight: bold;
            text-transform: uppercase;
            margin: 10px 0;
            color: #333;
        }
        
        .details-section {
            margin: 15px 0;
        }
        
        .section-title {
            background-color: #f8f9fa;
            padding: 8px 12px;
            font-weight: bold;
            border-left: 4px solid #dc3545;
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
        
        .totals-table tr:last-child td {
            border-bottom: none;
            font-weight: bold;
            background-color: #f8f9fa;
        }
        
        .footer-section {
            margin-top: 40px;
            border-top: 2px solid #333;
            padding-top: 20px;
            text-align: center;
        }
        
        .signature-area {
            margin-top: 60px;
        }
        
        .signature-line {
            border-top: 1px solid #333;
            width: 200px;
            margin: 0 auto;
            padding-top: 5px;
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
        
        .debito-highlight {
            background-color: #f8d7da !important;
            color: #721c24;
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
                        <!-- Logo de la empresa -->
                        <div class="company-info">
                            <div class="company-logo">
                                <img src="img/logo_empresa.jpg" alt="Logo Empresa" style="max-width: 100%; height: auto;" onerror="this.style.display='none'">
                            </div>
                            <h5>EMPRESA CARPINTERIA LA FAMILIA</h5>
                           
                        </div>
                    </div>
                    <div class="col-4 text-center">
                        <div class="document-title">NOTA DE DÉBITO</div>
                        <div class="mt-3">
                            <h4>N° <?php echo str_pad($nota['id_nota_debito'], 6, '0', STR_PAD_LEFT); ?></h4>
                        </div>
                    </div>
                    <div class="col-4 text-right">
                        <div class="info-box">
                            <p><strong>Fecha Emisión:</strong><br><?php echo $nota['fecha_emision']; ?></p>
                            <p><strong>Sucursal:</strong><br><?php echo $nota['sucursal']; ?></p>
                            <p><strong>Estado:</strong><br>
                                <span class="badge badge-<?php 
                                    echo $nota['estado'] === 'APROBADO' ? 'success' : 
                                         ($nota['estado'] === 'ANULADO' ? 'danger' : 'warning'); 
                                ?>">
                                    <?php echo $nota['estado']; ?>
                                </span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Información del Proveedor -->
            <div class="details-section">
                <div class="section-title">INFORMACIÓN DEL PROVEEDOR</div>
                <div class="row">
                    <div class="col-12">
                        <table class="table table-bordered">
                            <tr>
                                <td width="20%"><strong>Razón Social:</strong></td>
                                <td width="30%"><?php echo htmlspecialchars($nota['prv_razonsocial']); ?></td>
                                <td width="15%"><strong>RUC:</strong></td>
                                <td width="35%"><?php echo htmlspecialchars($nota['prv_ruc']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Dirección:</strong></td>
                                <td><?php echo htmlspecialchars($nota['prv_direccion']); ?></td>
                                <td><strong>Teléfono:</strong></td>
                                <td><?php echo htmlspecialchars($nota['prv_telefono']); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Información de la Factura Relacionada -->
            <div class="details-section">
                <div class="section-title">INFORMACIÓN DE LA FACTURA</div>
                <div class="row">
                    <div class="col-12">
                        <table class="table table-bordered">
                            <tr>
                                <td width="20%"><strong>Factura N°:</strong></td>
                                <td width="30%"><?php echo htmlspecialchars($nota['id_factu_proveedor']); ?></td>
                                <td width="15%"><strong>Timbrado:</strong></td>
                                <td width="35%"><?php echo htmlspecialchars($nota['timbrado']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Fecha Factura:</strong></td>
                                <td><?php echo date('d/m/Y', strtotime($nota['fecha_factura'])); ?></td>
                                <td><strong>Monto Factura:</strong></td>
                                <td>Gs. <?php echo number_format($nota['monto_factura']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Motivo del Débito:</strong></td>
                                <td colspan="3"><?php echo htmlspecialchars($nota['motivo']); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Detalles de los Productos -->
            <div class="details-section">
                <div class="section-title">DETALLES DE LOS PRODUCTOS</div>
                <table class="table table-items">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th width="35%">DESCRIPCIÓN</th>
                            <th width="10%">CANTIDAD</th>
                            <th width="15%">PRECIO UNIT.</th>
                            <th width="15%">IVA 5%</th>
                            <th width="10%">IVA 10%</th>
                            <th width="10%">SUBTOTAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total_iva5 = 0;
                        $total_iva10 = 0;
                        $total_subtotal = 0;
                        $contador = 1;
                        
                        if (!empty($detalles)) {
                            foreach ($detalles as $detalle) {
                                $total_iva5 += $detalle['iva_5'];
                                $total_iva10 += $detalle['iva_10'];
                                $total_subtotal += $detalle['subtotal'];
                                ?>
                                <tr>
                                    <td class="text-center"><?php echo $contador++; ?></td>
                                    <td><?php echo htmlspecialchars($detalle['nombre_material']); ?><br>
                                        <small class="text-muted">Departamento: <?php echo htmlspecialchars($detalle['dep_descri']); ?></small>
                                    </td>
                                    <td class="text-center"><?php echo number_format($detalle['cantidad']); ?></td>
                                    <td class="text-right">Gs. <?php echo number_format($detalle['costo_unitario']); ?></td>
                                    <td class="text-right">Gs. <?php echo number_format($detalle['iva_5']); ?></td>
                                    <td class="text-right">Gs. <?php echo number_format($detalle['iva_10']); ?></td>
                                    <td class="text-right">Gs. <?php echo number_format($detalle['subtotal']); ?></td>
                                </tr>
                                <?php
                            }
                        } else {
                            echo '<tr><td colspan="7" class="text-center">No hay detalles disponibles</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Resumen de Totales -->
            <div class="totals-section">
                <table class="totals-table">
                    <tr>
                        <td><strong>Subtotal:</strong></td>
                        <td class="text-right">Gs. <?php echo number_format($total_subtotal); ?></td>
                    </tr>
                    <tr>
                        <td><strong>IVA 5%:</strong></td>
                        <td class="text-right">Gs. <?php echo number_format($total_iva5); ?></td>
                    </tr>
                    <tr>
                        <td><strong>IVA 10%:</strong></td>
                        <td class="text-right">Gs. <?php echo number_format($total_iva10); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Total Factura:</strong></td>
                        <td class="text-right">Gs. <?php echo number_format($total_subtotal + $total_iva5 + $total_iva10); ?></td>
                    </tr>
                    <tr class="debito-highlight">
                        <td><strong>MONTO NOTA DE DÉBITO:</strong></td>
                        <td class="text-right"><strong>Gs. <?php echo number_format($nota['monto_total']); ?></strong></td>
                    </tr>
                </table>
            </div>
            
            <!-- Firmas y Observaciones -->
            <div class="footer-section">
                <div class="row signature-area">
                    <div class="col-4 text-center">
                        <div class="signature-line"></div>
                        <p><strong>RESPONSABLE DE COMPRAS</strong></p>
                        <p><?php echo htmlspecialchars($nota['usuario']); ?></p>
                    </div>
                    <div class="col-4 text-center">
                        <div class="signature-line"></div>
                        <p><strong>PROVEEDOR</strong></p>
                        <p><?php echo htmlspecialchars($nota['prv_razonsocial']); ?></p>
                    </div>
                    <div class="col-4 text-center">
                        <div class="signature-line"></div>
                        <p><strong>CONTADOR</strong></p>
                        <p>_________________________</p>
                    </div>
                </div>
                
                <div class="mt-4">
                    <div class="section-title">OBSERVACIONES</div>
                    <p>Nota de débito generada electrónicamente. Este documento representa un cargo adicional a la factura original según lo establecido por la SET.</p>
                    <p><strong>Usuario que generó:</strong> <?php echo htmlspecialchars($nota['usuario']); ?> | <strong>Fecha y hora:</strong> <?php echo $nota['fecha_emision']; ?></p>
                </div>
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
        });
        
        // Auto-impresión si se solicita por parámetro
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('auto_print') === '1') {
            window.print();
        }
    </script>
</body>
</html>