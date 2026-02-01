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

        // Pie de página
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->Cell(0, 0, '', 'T');  
        $this->Ln(2);

        // Autor alineado a la izquierda
        $this->Cell(90, 6, 'Autor: Nicolas Cubilla', 0, 0, 'L');
    }
}

// create new PDF document
$pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('nicolas cubilla');
$pdf->SetTitle('REPORTE DE ORDEN PRODUCCIÓN');
$pdf->SetSubject('Reporte Orden Producción');
$pdf->SetKeywords('TCPDF, PDF, example, test, guide');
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
$logo_path = 'C:/wamp64/www/lp3/img/carpin_la_familyfull.jpg';

if (file_exists($logo_path)) {
    $pdf->Image($logo_path, 15, 13, 22, 0, '', '', 'T', false, 100, '', false, false, 0, false, false, false);
    $pdf->Ln(9); // Espacio después del logo
} else {
    $pdf->Cell(0, 10, 'Logo no encontrado.', 0, 1, 'C');
}
$pdf->Cell(0, 0, "REPORTE DE ORDEN PRODUCCIÓN", 0, 1, 'C');
$pdf->Ln(10);  // Agregar un espacio después del título

// Recuperar los datos del pedido
$ord_cod = $_REQUEST['vord_cod'];
$cabeceras = consultas::get_datos("SELECT * FROM v_orden_produccion_detalles WHERE ord_cod = $ord_cod");

$pdf->SetFont('times', '', 11);

// Imprimir la cabecera del pedido
if (!empty($cabeceras)) {
    $cabecera = $cabeceras[0]; // Usar el primer registro de la cabecera
    
    // Usuario y Fecha en la misma línea
    $pdf->Cell(120, 6, "USUARIO: " . $cabecera['usu_nick'], 0, 0, 'L'); 
    $pdf->Cell(70, 6, "FECHA: " . $cabecera['fecha'], 0, 1, 'L'); 
    $pdf->Ln(1); // Espacio después de la línea

    // Sucursal y Estado en la misma línea
    $pdf->Cell(120, 6, "SUCURSAL: " . $cabecera['suc_descri'], 0, 0, 'L');

    // Estado: Cambiar color si es "ANULADO"
    if ($cabecera['nombre'] === 'ANULADO') {
        $pdf->SetTextColor(240, 0, 0); // Rojo
    } else {
        $pdf->SetTextColor(0, 0, 0); // Negro
    }

    $pdf->Cell(70, 6, "ESTADO: " . $cabecera['nombre'], 0, 1, 'L');
    $pdf->Ln(1); // Espacio después del estado
    $pdf->SetTextColor(0, 0, 0); // Restaurar color

    // Equipo de trabajo
    $pdf->Cell(32, 2, "Equipo De Trabajo:", 0, 0, 'L');
    $pdf->Cell(110, 2, $cabecera['nombre_equipo'], 0, 1, 'L');
    $pdf->Ln(5);

    $pdf->Cell(80, 2, "ORDEN N°: " . $ord_cod, 0, '', 'L');
    $pdf->Ln(10);  // Espacio antes de la tabla de detalles
    
    // Tabla de detalles
    $detalles = consultas::get_datos("SELECT * FROM v_orden_produccion_detalles WHERE ord_cod = $ord_cod");
    if (!empty($detalles)) {
        // Encabezado de la tabla de detalles
        $pdf->SetFont('', 'B', 12);
        $pdf->SetFillColor(180, 180, 180);
        $pdf->Cell(25, 8, 'CANTIDAD', 1, 0, 'C', 1);
        $pdf->Cell(90, 8, 'ARTÍCULO', 1, 0, 'C', 1);
        $pdf->Cell(50, 8, 'FÓRMULA', 1, 0, 'C', 1);
        $pdf->Ln();

        // Detalles del pedido
        $pdf->SetFont('', '', 10);
        $pdf->SetFillColor(255, 255, 255);

        foreach ($detalles as $detalle) {
            // Obtener fórmulas para este artículo
            $formulas = consultas::get_datos("
                SELECT m.nombre_material, f.cantidad, m.unidad_medida 
                FROM formula f 
                JOIN material m ON f.material_id = m.material_id 
                WHERE f.art_cod = ".$detalle['art_cod']."
            ");
            
            // Primera fila: artículo y cantidad
            $pdf->Cell(25, 6, $detalle['ord_cant'], 1, 0, 'C', 1); 
            $pdf->Cell(90, 6, $detalle['art_descri'], 1, 0, 'L', 1);
            
            // Columna de fórmulas
            if ($formulas) {
                $primer_material = $formulas[0];
                $pdf->Cell(50, 6, $primer_material['nombre_material'] . ': ' . $primer_material['cantidad'] . ' ' . $primer_material['unidad_medida'], 1, 0, 'L', 1);
            } else {
                $pdf->Cell(50, 6, 'Sin fórmula', 1, 0, 'L', 1);
            }
            $pdf->Ln();
            
            // Filas adicionales para los demás materiales de la fórmula
            if ($formulas && count($formulas) > 1) {
                for ($i = 1; $i < count($formulas); $i++) {
                    $material = $formulas[$i];
                    $pdf->Cell(25, 6, '', 1, 0, 'C', 1); // Celda vacía para cantidad
                    $pdf->Cell(90, 6, '', 1, 0, 'L', 1); // Celda vacía para artículo
                    $pdf->Cell(50, 6, $material['nombre_material'] . ': ' . $material['cantidad'] . ' ' . $material['unidad_medida'], 1, 0, 'L', 1);
                    $pdf->Ln();
                }
            }
        }

        $pdf->Ln(10);
        
        // RESUMEN DE MATERIALES TOTALES
        $pdf->SetFont('', 'B', 12);
        $pdf->Cell(0, 8, 'RESUMEN TOTAL DE MATERIALES NECESARIOS:', 0, 1, 'L');
        $pdf->Ln(2);
        
        // Calcular materiales totales
        $materiales_totales = consultas::get_datos("
            SELECT 
                m.nombre_material,
                m.unidad_medida,
                SUM(f.cantidad * od.ord_cant) as cantidad_total
            FROM orden_produccion_detalle od
            JOIN formula f ON od.art_cod = f.art_cod
            JOIN material m ON f.material_id = m.material_id
            WHERE od.ord_cod = $ord_cod
            GROUP BY m.material_id, m.nombre_material, m.unidad_medida
            ORDER BY m.nombre_material
        ");
        
        if ($materiales_totales) {
            $pdf->SetFont('', 'B', 10);
            $pdf->SetFillColor(200, 200, 200);
            $pdf->Cell(100, 6, 'MATERIAL', 1, 0, 'C', 1);
            $pdf->Cell(40, 6, 'CANTIDAD TOTAL', 1, 0, 'C', 1);
            $pdf->Cell(25, 6, 'UNIDAD', 1, 1, 'C', 1);
            
            $pdf->SetFont('', '', 10);
            $pdf->SetFillColor(255, 255, 255);
            
            foreach ($materiales_totales as $material) {
                $pdf->Cell(100, 6, $material['nombre_material'], 1, 0, 'L', 1);
                $pdf->Cell(40, 6, number_format($material['cantidad_total'], 2), 1, 0, 'C', 1);
                $pdf->Cell(25, 6, $material['unidad_medida'], 1, 1, 'C', 1);
            }
        }
        
    } else {
        $pdf->Cell(0, 5, "No hay detalles disponibles para esta orden.", 0, 1, 'C');
    }
} else {
    $pdf->Cell(0, 5, "No se encontró la orden.", 0, 1, 'C');
}

// SALIDA AL NAVEGADOR
$pdf->Output('reporte_orden_produccion.pdf', 'I');
?>