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

// Obtener los artículos asociados a la orden de producción (con la consulta corregida)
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
    <title>Detalle de Costos - Control <?php echo $costo['control_id']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .header-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 0;
            margin-bottom: 30px;
            border-radius: 0 0 20px 20px;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            transition: transform 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 15px 20px;
            font-weight: 600;
        }
        .info-badge {
            background: linear-gradient(45deg, #11998e, #38ef7d);
            color: white;
            padding: 8px 15px;
            border-radius: 25px;
            font-size: 14px;
        }
        .cost-breakdown {
            border-left: 4px solid #667eea;
            padding-left: 15px;
        }
        .positive {
            color: #28a745;
            font-weight: bold;
        }
        .negative {
            color: #dc3545;
            font-weight: bold;
        }
        .table-hover tbody tr:hover {
            background-color: rgba(102, 126, 234, 0.1);
        }
        .summary-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        .progress {
            height: 8px;
            margin: 10px 0;
        }
        .btn-print {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 10px 25px;
            border-radius: 25px;
            font-weight: 600;
        }
        .btn-print:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            color: white;
        }
        .cost-item {
            display: flex;
            justify-content: between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .cost-item:last-child {
            border-bottom: none;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold">
                        <i class="fas fa-chart-line me-3"></i>Detalle de Costos de Producción
                    </h1>
                    <p class="lead mb-0">Análisis detallado de costos y márgenes</p>
                </div>
                <div class="col-md-4 text-end">
                    <span class="info-badge">
                        <i class="fas fa-hashtag me-2"></i>Control: <?php echo $costo['control_id']; ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Botones de acción -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between">
                    <button onclick="window.history.back()" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Volver
                    </button>
                    <div>
                        <button onclick="window.print()" class="btn-print me-2">
                            <i class="fas fa-print me-2"></i>Imprimir
                        </button>
                        <a href="costo_produccion_print.php?control_id=<?php echo $costo['control_id']; ?>" 
                           class="btn btn-outline-primary" target="_blank">
                            <i class="fas fa-file-pdf me-2"></i>Vista Impresión
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información General -->
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-info-circle me-2"></i>Información de Producción
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-6">
                                <strong>Control ID:</strong><br>
                                <span class="text-primary"><?php echo $costo['control_id']; ?></span>
                            </div>
                            <div class="col-6">
                                <strong>Orden Producción:</strong><br>
                                <span class="text-primary"><?php echo $costo['ord_cod']; ?></span>
                            </div>
                        </div>
                        <hr>
                        <div class="row">
                            <div class="col-6">
                                <strong>Presupuesto:</strong><br>
                                <?php echo $costo['pre_cod']; ?>
                            </div>
                            <div class="col-6">
                                <strong>Fecha Avance:</strong><br>
                                <?php echo date('d/m/Y', strtotime($costo['fecha_avance'])); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-user me-2"></i>Información General
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <strong>Cliente:</strong><br>
                            <span class="text-primary"><?php echo $costo['cliente']; ?></span>
                        </div>
                        <div class="row">
                            <div class="col-6">
                                <strong>Sucursal:</strong><br>
                                <?php echo $costo['suc_descri']; ?>
                            </div>
                            <div class="col-6">
                                <strong>Estado:</strong><br>
                                <span class="badge bg-success"><?php echo $costo['estado_produccion']; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Resumen Financiero -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-chart-bar me-2"></i>Resumen Financiero
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-3 mb-3">
                                <div class="summary-card">
                                    <div class="stat-number">Gs. <?php echo number_format($costo['presupuesto_total'], 0, ',', '.'); ?></div>
                                    <div class="stat-label">Presupuesto Total</div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="summary-card" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);">
                                    <div class="stat-number">Gs. <?php echo number_format($costo['costo_real'], 0, ',', '.'); ?></div>
                                    <div class="stat-label">Costo Real</div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="summary-card <?php echo ($costo['margen_bruto'] >= 0) ? 'positive' : 'negative'; ?>" 
                                     style="background: linear-gradient(135deg, <?php echo ($costo['margen_bruto'] >= 0) ? '#10ac84, #1dd1a1' : '#ff6b6b, #ee5a24'; ?>);">
                                    <div class="stat-number">Gs. <?php echo number_format($costo['margen_bruto'], 0, ',', '.'); ?></div>
                                    <div class="stat-label">Margen Bruto</div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="summary-card <?php echo ($costo['margen_porcentaje'] >= 0) ? 'positive' : 'negative'; ?>" 
                                     style="background: linear-gradient(135deg, <?php echo ($costo['margen_porcentaje'] >= 0) ? '#10ac84, #1dd1a1' : '#ff6b6b, #ee5a24'; ?>);">
                                    <div class="stat-number"><?php echo number_format($costo['margen_porcentaje'], 2, ',', '.'); ?>%</div>
                                    <div class="stat-label">Margen %</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Artículos en Producción -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-boxes me-2"></i>Artículos en Producción
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Código</th>
                                        <th>Descripción</th>
                                        <th class="text-center">Cantidad</th>
                                        <th class="text-end">Precicio Unit.</th>
                                        <th class="text-end">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($articulos)): ?>
                                        <?php foreach ($articulos as $index => $articulo): ?>
                                        <tr>
                                            <td class="text-center"><?php echo $index + 1; ?></td>
                                            <td class="text-center">
                                                <span class="badge bg-secondary"><?php echo $articulo['art_cod']; ?></span>
                                            </td>
                                            <td><?php echo $articulo['art_descri']; ?></td>
                                            <td class="text-center"><?php echo number_format($articulo['cantidad'], 2, ',', '.'); ?></td>
                                            <td class="text-end">Gs. <?php echo number_format($articulo['precio_unitario'], 0, ',', '.'); ?></td>
                                            <td class="text-end fw-bold">Gs. <?php echo number_format($articulo['subtotal'], 0, ',', '.'); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <tr class="table-primary">
                                            <td colspan="5" class="text-end fw-bold">TOTAL ARTÍCULOS:</td>
                                            <td class="text-end fw-bold">Gs. <?php echo number_format($total_articulos, 0, ',', '.'); ?></td>
                                        </tr>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">
                                                <i class="fas fa-inbox fa-2x mb-3"></i><br>
                                                No hay artículos registrados para esta producción
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Desglose de Costos -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-receipt me-2"></i>Desglose de Costos
                    </div>
                    <div class="card-body">
                        <h6 class="fw-bold text-primary">Costos Directos</h6>
                        <div class="cost-item">
                            <span>Materiales:</span>
                            <span class="fw-bold">Gs. <?php echo number_format($costo['costo_materiales'], 0, ',', '.'); ?></span>
                        </div>
                        <div class="cost-item">
                            <span>Mano de Obra:</span>
                            <span class="fw-bold">Gs. <?php echo number_format($costo['costo_mano_obra'], 0, ',', '.'); ?></span>
                        </div>
                        <div class="cost-item">
                            <span>Equipos:</span>
                            <span class="fw-bold">Gs. <?php echo number_format($costo['costo_equipos'], 0, ',', '.'); ?></span>
                        </div>

                        <hr>

                        <h6 class="fw-bold text-primary">Costos Indirectos</h6>
                        <div class="cost-item">
                            <span>Costos Indirectos:</span>
                            <span class="fw-bold">Gs. <?php echo number_format($costo['costo_indirectos'], 0, ',', '.'); ?></span>
                        </div>
                        <div class="cost-item">
                            <span>Mermas:</span>
                            <span class="fw-bold">Gs. <?php echo number_format($costo['costo_mermas'], 0, ',', '.'); ?></span>
                        </div>

                        <hr>

                        <div class="cost-item total-row" style="border-top: 2px solid #007bff; padding-top: 10px;">
                            <span class="fw-bold">COSTO UNITARIO:</span>
                            <span class="fw-bold text-primary">Gs. <?php echo number_format($costo['costo_unitario'], 0, ',', '.'); ?></span>
                        </div>

                        <div class="mt-3 p-3 bg-light rounded">
                            <div class="text-center">
                                <strong>CANTIDAD TOTAL:</strong><br>
                                <span class="h5 text-primary"><?php echo number_format($costo['cantidad_total'], 2, ',', '.'); ?> unidades</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información Adicional -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-calendar-alt me-2"></i>Información de Fechas
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-6">
                                <strong>Fecha de Avance:</strong><br>
                                <span class="text-primary"><?php echo date('d/m/Y', strtotime($costo['fecha_avance'])); ?></span>
                            </div>
                            <div class="col-md-6">
                                <strong>Fecha de Cálculo:</strong><br>
                                <span class="text-primary"><?php echo date('d/m/Y', strtotime($costo['fecha_calculo'])); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="text-center text-muted">
                    <small>
                        Reporte generado el <?php echo date('d/m/Y H:i:s'); ?> | 
                        Sistema de Gestión de Producción - Carpintería La Familia
                    </small>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Efectos adicionales
        document.addEventListener('DOMContentLoaded', function() {
            // Animación para las cards
            const cards = document.querySelectorAll('.card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>