<?php
include_once './tcpdf/tcpdf.php';
include_once 'clases/conexion.php';

class MYPDF extends TCPDF {
    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->Cell(0, 0, 'Pag. ' . $this->getAliasNumPage() . '/' . $this->getAliasNbPages(), 0, false, 'R', 0, '', 0, false, 'T', 'M');
    }
}

// create new PDF document
$pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('nicolas cubilla');
$pdf->SetTitle('NOTA DE DÉBITO');
$pdf->SetSubject('Nota Débito Venta');
$pdf->SetKeywords('TCPDF, PDF, nota, débito, venta');
$pdf->setPrintHeader(false);

// set margins
$pdf->SetMargins(15, 15, 15);
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

// AGREGAR PAGINA
$pdf->AddPage('P', 'LETTER');

// Recuperar los datos
$nd_cod = $_REQUEST['nd_cod'];
$cabeceras = consultas::get_datos("SELECT DISTINCT * FROM v_nota_debito_ventas_completo WHERE nd_cod = $nd_cod");
$detalles = consultas::get_datos("SELECT * FROM v_nota_debito_ventas_completo WHERE nd_cod = $nd_cod");

$pdf->SetFont('times', 'B', 16);

// Logo
$logo_path = 'C:/wamp64/www/lp3/img/carpin_la_familyfull.jpg';
if (file_exists($logo_path)) {
    $pdf->Image($logo_path, 15, 13, 25, 0, '', '', 'T', false, 100, '', false, false, 0, false, false, false);
}

// Título y encabezado
$pdf->Cell(0, 0, "NOTA DE DÉBITO", 0, 1, 'C');
$pdf->SetFont('times', 'B', 12);
$pdf->Cell(0, 6, "ORIGINAL - PARA EL CLIENTE", 0, 1, 'C');
$pdf->Ln(8);

$pdf->SetFont('times', '', 11);

if (!empty($cabeceras)) {
    $cabecera = $cabeceras[0];
    
    // Información principal - 2 columnas
    $pdf->SetFont('', 'B', 11);
    $pdf->Cell(40, 6, 'N° NOTA DÉBITO:', 0, 0, 'L');
    $pdf->SetFont('', '');
    $pdf->Cell(40, 6, $cabecera['nro_comprobante'], 0, 0, 'L');
    
    $pdf->SetFont('', 'B', 11);
    $pdf->Cell(30, 6, 'FECHA:', 0, 0, 'L');
    $pdf->SetFont('', '');
    $pdf->Cell(0, 6, date('d/m/Y H:i', strtotime($cabecera['fecha'])), 0, 1, 'L');
    
    $pdf->SetFont('', 'B', 11);
    $pdf->Cell(40, 6, 'CÓDIGO VENTA:', 0, 0, 'L');
    $pdf->SetFont('', '');
    $pdf->Cell(40, 6, $cabecera['ven_cod'], 0, 0, 'L');
    
    $pdf->SetFont('', 'B', 11);
    $pdf->Cell(30, 6, 'ESTADO:', 0, 0, 'L');
    $pdf->SetFont('', '');
    $pdf->Cell(0, 6, $cabecera['nombre'], 0, 1, 'L');
    
    $pdf->Ln(5);
    
    // Información del cliente
    $pdf->SetFont('', 'B', 12);
    $pdf->Cell(0, 6, 'DATOS DEL CLIENTE', 0, 1, 'L');
    $pdf->SetFont('', '', 11);
    
    // Obtener nombre completo del cliente
    $cliente = consultas::get_datos("SELECT cli_nombre || ' ' || cli_apellido as cliente 
                                   FROM clientes WHERE cli_cod = " . $cabecera['cli_cod']);
    $nombre_cliente = $cliente[0]['cliente'] ?? 'Cliente no encontrado';
    
    $pdf->Cell(0, 6, 'Cliente: ' . $nombre_cliente, 0, 1, 'L');
    
    $pdf->Ln(5);
    
    // Motivo
    $pdf->SetFont('', 'B', 12);
    $pdf->Cell(0, 6, 'MOTIVO DE LA NOTA DE DÉBITO', 0, 1, 'L');
    $pdf->SetFont('', '', 11);
    $pdf->MultiCell(0, 6, $cabecera['motivo'], 0, 'L');
    $pdf->Ln(5);
    
    // TABLA DE ARTÍCULOS ADICIONALES
    $pdf->SetFont('', 'B', 12);
    $pdf->Cell(0, 6, 'ARTÍCULOS ADICIONALES FACTURADOS', 0, 1, 'L');
    $pdf->Ln(2);
    
    // Encabezado de tabla
    $pdf->SetFillColor(200, 200, 200);
    $pdf->SetFont('', 'B', 10);
    $pdf->Cell(100, 8, 'DESCRIPCIÓN', 1, 0, 'C', 1);
    $pdf->Cell(25, 8, 'CANTIDAD', 1, 0, 'C', 1);
    $pdf->Cell(30, 8, 'PRECIO UNIT.', 1, 0, 'C', 1);
    $pdf->Cell(30, 8, 'SUBTOTAL', 1, 1, 'C', 1);
    
    $pdf->SetFont('', '', 10);
    $total_general = 0;
    
    foreach ($detalles as $detalle) {
        $pdf->Cell(100, 8, $detalle['articulo'], 1, 0, 'L');
        $pdf->Cell(25, 8, number_format($detalle['cantidad'], 0), 1, 0, 'C');
        $pdf->Cell(30, 8, number_format($detalle['precio_unitario'], 0, ',', '.'), 1, 0, 'R');
        $pdf->Cell(30, 8, number_format($detalle['subtotal'], 0, ',', '.'), 1, 1, 'R');
        $total_general += $detalle['subtotal'];
    }
    
    // Totales
    $iva_total = 0;
    $total_con_iva = 0;
    
    foreach ($detalles as $detalle) {
        $iva_total += $detalle['iva'];
        $total_con_iva += $detalle['total'];
    }
    
    // Subtotal
    $pdf->SetFont('', 'B', 10);
    $pdf->Cell(155, 8, 'SUBTOTAL', 1, 0, 'R', 1);
    $pdf->Cell(30, 8, number_format($total_general, 0, ',', '.'), 1, 1, 'R', 1);
    
    // IVA
    $pdf->Cell(155, 8, 'IVA 10%', 1, 0, 'R', 1);
    $pdf->Cell(30, 8, number_format($iva_total, 0, ',', '.'), 1, 1, 'R', 1);
    
    // Total general
    $pdf->SetFont('', 'B', 11);
    $pdf->SetFillColor(150, 150, 150);
    $pdf->Cell(155, 10, 'TOTAL ADICIONAL A PAGAR', 1, 0, 'R', 1);
    $pdf->Cell(30, 10, number_format($total_con_iva, 0, ',', '.'), 1, 1, 'R', 1);
    
    $pdf->Ln(8);
    
    // Observación importante
    $pdf->SetFont('', 'B', 10);
    $pdf->SetTextColor(200, 0, 0);
    $pdf->Cell(0, 6, 'NOTA: Este documento representa un cargo adicional a la factura original.', 0, 1, 'C');
    $pdf->SetTextColor(0, 0, 0);
    
    $pdf->Ln(5);
    
    // Información del sistema
    $pdf->SetFont('', 'B', 12);
    $pdf->Cell(0, 6, 'INFORMACIÓN DEL SISTEMA', 0, 1, 'L');
    $pdf->SetFont('', '', 11);
    
    $pdf->Cell(50, 6, 'Sucursal:', 0, 0, 'L');
    $pdf->Cell(50, 6, $cabecera['suc_descri'], 0, 0, 'L');
    
    $pdf->Cell(30, 6, 'Usuario:', 0, 0, 'L');
    $pdf->Cell(0, 6, $cabecera['usu_nick'], 0, 1, 'L');
    
    $pdf->Cell(50, 6, 'Tipo Comprobante:', 0, 0, 'L');
    $pdf->Cell(0, 6, $cabecera['descripcion'], 0, 1, 'L');
    
    // FIRMAS
    $pdf->Ln(15);
    $pdf->SetFont('', 'B', 11);
    $pdf->Cell(0, 1, '', 'T', 1, 'C');
    $pdf->Cell(0, 8, 'FIRMAS DE CONFORMIDAD', 0, 1, 'C');
    
    $pdf->SetFont('', '', 10);
    $pdf->Cell(85, 8, '_________________________', 0, 0, 'C');
    $pdf->Cell(85, 8, '_________________________', 0, 1, 'C');
    
    $pdf->Cell(85, 6, 'Firma del Cliente', 0, 0, 'C');
    $pdf->Cell(85, 6, 'Firma del Responsable', 0, 1, 'C');
    
    // Información de generación
    $pdf->SetFont('', 'I', 8);
    $pdf->Cell(0, 5, 'Documento generado el: ' . date('d/m/Y H:i:s'), 0, 1, 'L');
    $pdf->Cell(0, 5, 'Nota de Débito ND-' . $nd_cod, 0, 1, 'L');

} else {
    $pdf->SetFont('', 'B', 14);
    $pdf->Cell(0, 10, "NO SE ENCONTRÓ LA NOTA DE DÉBITO", 0, 1, 'C');
    $pdf->SetFont('', '', 11);
    $pdf->Cell(0, 5, "Código ND-" . $nd_cod . " no existe.", 0, 1, 'C');
}

// SALIDA AL NAVEGADOR
$pdf->Output('nota_debito_' . $nd_cod . '.pdf', 'I');
?>