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
$pdf->SetTitle('LIBRO DE VENTAS');
$pdf->SetSubject('Reporte Libro Ventas');
$pdf->SetKeywords('TCPDF, PDF, libro, ventas');
$pdf->setPrintHeader(false);
$pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, PDF_HEADER_TITLE, PDF_HEADER_STRING);

// set header and footer fonts
$pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

// set default monospaced font
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

// set margins
$pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

// set auto page breaks
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

// ---------------------------------------------------------

// AGREGAR PAGINA
$pdf->AddPage('P', 'LEGAL');

// TIPO DE LETRA
$pdf->SetFont('times', 'B', 20);

// Logo
$logo_path = 'C:/wamp64/www/lp3/img/carpin_la_familyfull.jpg';
if (file_exists($logo_path)) {
    $pdf->Image($logo_path, 15, 13, 22, 0, '', '', 'T', false, 100, '', false, false, 0, false, false, false);
    $pdf->Ln(9); // Espacio después del logo
} else {
    $pdf->Cell(0, 10, 'Logo no encontrado.', 0, 1, 'C');
}

// Título
$pdf->Cell(0, 0, "LIBRO DE VENTAS", 0, 1, 'C');
$pdf->Ln(10);  // Agregar un espacio después del título

// Recuperar los datos del libro de ventas
$lv_cod = $_REQUEST['lv_cod'];
$cabeceras = consultas::get_datos("SELECT * FROM v_libro_ventas WHERE lv_cod = $lv_cod");

$pdf->SetFont('times', '', 11);

// Imprimir la cabecera del comprobante
if (!empty($cabeceras)) {
    $cabecera = $cabeceras[0]; // Usar el primer registro de la cabecera
    
    // Código y Fecha
    $pdf->Cell(120, 2, "CODIGO: LV-" . $cabecera['lv_cod'], 0, '', 'L');
    $pdf->Cell(80, 2, "FECHA: " . $cabecera['fecha'], 0, '', 'L');
    $pdf->Ln(5);  // Agregar un poco de espacio

    // Cliente
    $pdf->Cell(0, 2, "CLIENTE: " . $cabecera['cliente'], 0, '', 'L');
    $pdf->Ln(5);  // Espacio después del cliente

    // Comprobante y Tipo
    $pdf->Cell(120, 2, "COMPROBANTE: " . $cabecera['nro_comprobante'], 0, '', 'L');
    $pdf->Cell(80, 2, "TIPO: " . $cabecera['tipo_comprobante'], 0, '', 'L');
    $pdf->Ln(5);  // Espacio después del comprobante

    // Sucursal y Usuario
    $pdf->Cell(120, 2, "SUCURSAL: " . $cabecera['sucursal'], 0, '', 'L');
    $pdf->Cell(80, 2, "USUARIO: " . $cabecera['usu_nick'], 0, '', 'L');
    $pdf->Ln(10);  // Espacio antes de la tabla de montos

    // Tabla de montos con fondo gris para encabezados
    $pdf->SetFont('', 'B', 12);
    $pdf->SetFillColor(180, 180, 180);
    
    // Encabezados de la tabla
    $pdf->Cell(95, 8, 'CONCEPTO', 1, 0, 'C', 1);
    $pdf->Cell(95, 8, 'MONTO (Gs.)', 1, 0, 'C', 1);
    $pdf->Ln();

    // Detalles de los montos
    $pdf->SetFont('', '', 11);
    $pdf->SetFillColor(255, 255, 255);

    // Subtotal
    $pdf->Cell(95, 8, 'SUBTOTAL', 1, 0, 'L', 1);
    $pdf->Cell(95, 8, number_format($cabecera['subtotal'], 0, ',', '.'), 1, 0, 'R', 1);
    $pdf->Ln();

    // IVA 5%
    if ($cabecera['iva_5'] > 0) {
        $pdf->Cell(95, 8, 'IVA 5%', 1, 0, 'L', 1);
        $pdf->Cell(95, 8, number_format($cabecera['iva_5'], 0, ',', '.'), 1, 0, 'R', 1);
        $pdf->Ln();
    }

    // IVA 10%
    if ($cabecera['iva_10'] > 0) {
        $pdf->Cell(95, 8, 'IVA 10%', 1, 0, 'L', 1);
        $pdf->Cell(95, 8, number_format($cabecera['iva_10'], 0, ',', '.'), 1, 0, 'R', 1);
        $pdf->Ln();
    }

    // Exento
    if ($cabecera['exento'] > 0) {
        $pdf->Cell(95, 8, 'EXENTO', 1, 0, 'L', 1);
        $pdf->Cell(95, 8, number_format($cabecera['exento'], 0, ',', '.'), 1, 0, 'R', 1);
        $pdf->Ln();
    }

    // TOTAL con estilo diferente
    $pdf->SetFont('', 'B', 12);
    $pdf->SetFillColor(200, 200, 200);
    $pdf->Cell(95, 10, 'TOTAL', 1, 0, 'L', 1);
    $pdf->Cell(95, 10, number_format($cabecera['total'], 0, ',', '.'), 1, 0, 'R', 1);
    $pdf->Ln();

    // Información adicional
    $pdf->Ln(10);
    $pdf->SetFont('', 'I', 10);
    $pdf->Cell(0, 5, "Documento generado el: " . date('d/m/Y H:i:s'), 0, 1, 'L');
    $pdf->Cell(0, 5, "Sistema de Gestión Carpinteria", 0, 1, 'L');

} else {
    $pdf->SetFont('', 'B', 14);
    $pdf->Cell(0, 10, "NO SE ENCONTRÓ EL REGISTRO EN EL LIBRO DE VENTAS", 0, 1, 'C');
    $pdf->SetFont('', '', 11);
    $pdf->Cell(0, 5, "Código LV-" . $lv_cod . " no existe.", 0, 1, 'C');
}

// SALIDA AL NAVEGADOR
$pdf->Output('libro_ventas_' . $lv_cod . '.pdf', 'I');
?>