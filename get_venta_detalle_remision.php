<?php
require 'clases/conexion.php';

if (!isset($_POST['ven_cod']) || !is_numeric($_POST['ven_cod'])) {
    echo json_encode(["error" => "Venta no válida"]);
    exit;
}

$ven_cod = $_POST['ven_cod'];

// Obtener información de la venta y cliente
$cabecera = consultas::get_datos("SELECT v.ven_cod, v.cli_cod, 
                                         (c.cli_nombre||' '||c.cli_apellido) as cliente,
                                         c.cli_telefono as telefono
                                  FROM ventas v 
                                  JOIN clientes c ON v.cli_cod = c.cli_cod
                                  WHERE v.ven_cod = $ven_cod")[0];

// Obtener detalle de la venta con información de entregas previas
$detalle = consultas::get_datos("
    SELECT 
        d.art_cod,
        a.art_descri as descripcion,
        d.cantidad as cantidad_pedida,
        COALESCE((
            SELECT SUM(rd.cantidad) 
            FROM nota_remision_detalle_venta rd
            JOIN nota_remision_venta r ON rd.rem_cod = r.rem_cod
            WHERE rd.art_cod = d.art_cod AND r.ven_cod = $ven_cod
        ), 0) as cantidad_entregada
      
    FROM ventas_detalle d
    JOIN articulo a ON d.art_cod = a.art_cod
    WHERE d.ven_cod = $ven_cod
");

echo json_encode([
    "cli_cod" => $cabecera['cli_cod'],
    "cliente" => $cabecera['cliente'],
    "telefono" => $cabecera['telefono'],
    "detalle" => $detalle ?: []
]);
?>