<?php
include_once './tcpdf/tcpdf.php';
include_once 'clases/conexion.php';

// Extend the TCPDF class to create custom Header and Footer
class MYPDF extends TCPDF {

    // Page footer
    public function Footer() {
        // Position at 15 mm from bottom
        $this->SetY(-15);
        // Set font
        $this->SetFont('helvetica', 'I', 8);
        // Page number
        $this->Cell(0, 0, 'Pag. ' . $this->getAliasNumPage() . '/' . $this->getAliasNbPages(), 0, false, 'R', 0, '', 0, false, 'T', 'M');
    }
}

// create new PDF document
$pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('nicolas cubilla');
$pdf->SetTitle('REPORTE DE PRESUPUESTO COMPRAS');
$pdf->SetSubject('Reporte Presupuesto Compras');
$pdf->SetKeywords('TCPDF, PDF, example, test, guide');
$pdf->setPrintHeader(false);

// set default monospaced font
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

// set margins
$pdf->SetMargins(10, 15, 10);
$pdf->SetFooterMargin(10);

// set auto page breaks
$pdf->SetAutoPageBreak(TRUE, 15);

// AGREGAR PAGINA
$pdf->AddPage('L', 'A4');

// TIPO DE LETRA
$pdf->SetFont('helvetica', 'B', 16);

// Logo
$logo_path = 'C:/wamp64/www/lp3/img/carpin_la_familyfull.jpg';
if (file_exists($logo_path)) {
    $pdf->Image($logo_path, 10, 10, 25, 0, '', '', 'T', false, 100, '', false, false, 0, false, false, false);
}

// Título
$pdf->Cell(0, 10, "REPORTE DE PRESUPUESTO DE COMPRAS", 0, 1, 'C');
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 5, "Reporte Detallado", 0, 1, 'C');
$pdf->Ln(5);

// Obtener parámetros
$desde     = $_GET['fecha_desde'] ?? '';
$hasta     = $_GET['fecha_hasta'] ?? '';
$estado    = $_GET['estado'] ?? '';
$sucursal  = $_GET['sucursal'] ?? '';
$proveedor = $_GET['proveedor'] ?? '';
$usuario   = $_GET['usuario'] ?? '';

// Información de filtros
$pdf->SetFont('helvetica', '', 9);
$pdf->Cell(0, 5, "Periodo: " . date('d/m/Y', strtotime($desde)) . " al " . date('d/m/Y', strtotime($hasta)), 0, 1);

if (!empty($estado)) {
    $result = consultas::get_datos("SELECT nombre FROM estado WHERE id_estado = " . (int)$estado);
    if ($result) {
        $pdf->Cell(0, 5, "Estado: " . $result[0]['nombre'], 0, 1);
    }
}

if (!empty($sucursal)) {
    $result = consultas::get_datos("SELECT suc_descri FROM sucursal WHERE id_sucursal = " . (int)$sucursal);
    if ($result) {
        $pdf->Cell(0, 5, "Sucursal: " . $result[0]['suc_descri'], 0, 1);
    }
}

if (!empty($proveedor)) {
    $result = consultas::get_datos("SELECT prv_razonsocial FROM proveedor WHERE prv_cod = " . (int)$proveedor);
    if ($result) {
        $pdf->Cell(0, 5, "Proveedor: " . $result[0]['prv_razonsocial'], 0, 1);
    }
}

$pdf->Cell(0, 5, "Fecha de generacion: " . date('d/m/Y H:i:s'), 0, 1);
$pdf->Ln(5);

// Construir consulta
$sql = "SELECT * FROM v_presupuesto_compra_cabecera_detalle_result WHERE fecha_presu::date BETWEEN '$desde' AND '$hasta'";

if (!empty($estado)) {
    $sql .= " AND estado_presu = " . (int)$estado;
}

if (!empty($sucursal)) {
    $sql .= " AND pr.id_sucursal = " . (int)$sucursal;
}

if (!empty($proveedor)) {
    $sql .= " AND pr.prv_cod = " . (int)$proveedor;
}

if (!empty($usuario)) {
    $sql .= " AND pr.usu_cod = " . (int)$usuario;
}

$sql .= " ORDER BY presupuesto_id DESC, material";

// Ejecutar consulta
$presupuestos = consultas::get_datos($sql);

if (!empty($presupuestos)) {
    $presupuesto_actual = null;
    
    // Encabezado de tabla
    $pdf->SetFont('helvetica', 'B', 8);
    $header = array('Presupuesto', 'Fecha', 'Proveedor', 'Material', 'Cantidad', 'Costo Unit.', 'Subtotal');
    
    $widths = array(20, 25, 45, 70, 20, 25, 25);
    
    // Cabecera de tabla
    for($i = 0; $i < count($header); $i++) {
        $pdf->Cell($widths[$i], 7, $header[$i], 1, 0, 'C');
    }
    $pdf->Ln();
    
    $pdf->SetFont('helvetica', '', 8);
    
    foreach ($presupuestos as $p) {
        // Si cambia el presupuesto, agregar separador
        if ($presupuesto_actual != $p['presupuesto_id'] && $presupuesto_actual !== null) {
            $pdf->SetFont('helvetica', 'B', 8);
            $pdf->Cell(array_sum($widths) - $widths[6], 6, 'TOTAL PRESUPUESTO:', 1, 0, 'R');
            $pdf->Cell($widths[6], 6, number_format($p['total'], 2), 1, 1, 'R');
            $pdf->Ln(2);
            $pdf->SetFont('helvetica', '', 8);
        }
        
        if ($presupuesto_actual != $p['presupuesto_id']) {
            $presupuesto_actual = $p['presupuesto_id'];
        }
        
        $pdf->Cell($widths[0], 6, $p['presupuesto_id'], 1, 0, 'C');
        $pdf->Cell($widths[1], 6, date('d/m/Y', strtotime($p['fecha_presu'])), 1, 0, 'C');
        $pdf->Cell($widths[2], 6, substr($p['prv_razonsocial'], 0, 25), 1, 0, 'L');
        $pdf->Cell($widths[3], 6, substr($p['material'], 0, 40), 1, 0, 'L');
        $pdf->Cell($widths[4], 6, number_format($p['cantidad'], 2), 1, 0, 'R');
        $pdf->Cell($widths[5], 6, number_format($p['costo_unitario'], 2), 1, 0, 'R');
        $pdf->Cell($widths[6], 6, number_format($p['subtotal'], 2), 1, 1, 'R');
    }
    
    // Total del último presupuesto
    if (!empty($presupuestos)) {
        $last = end($presupuestos);
        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->Cell(array_sum($widths) - $widths[6], 6, 'TOTAL PRESUPUESTO:', 1, 0, 'R');
        $pdf->Cell($widths[6], 6, number_format($last['total'], 2), 1, 1, 'R');
    }
    
} else {
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 10, "No se encontraron presupuestos de compras", 0, 1, 'C');
}

// SALIDA AL NAVEGADOR
$pdf->Output('reporte_presupuesto_compra.pdf', 'I');
?>