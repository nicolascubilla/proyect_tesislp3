<?php
require 'clases/conexion.php';

// Validar que ven_cod esté presente y sea numérico
if (!isset($_POST['ven_cod']) || !is_numeric($_POST['ven_cod'])) {
    echo json_encode(["error" => "Venta no válida"]);
    exit;
}

$ven_cod = $_POST['ven_cod'];

// Obtener cabecera de la venta
$cabecera = consultas::get_datos("SELECT v.ven_cod, v.cli_cod, 
                                         (c.cli_nombre||' '||c.cli_apellido) as cliente,
                                         v.id_tipo_comprobante, t.descripcion as tipo_comprobante,
                                         v.nro_comprobante
                                  FROM ventas v 
                                  JOIN clientes c ON v.cli_cod = c.cli_cod
                                  JOIN tipos_comprobante t ON v.id_tipo_comprobante = t.id_tipo
                                  WHERE v.ven_cod = $ven_cod");

if (!$cabecera) {
    echo json_encode(["error" => "Venta no encontrada"]);
    exit;
}

$cabecera = $cabecera[0];

// Obtener detalle de la venta
$detalle = consultas::get_datos("SELECT d.art_cod, a.art_descri as descripcion,
                                        d.cantidad, d.precio_unitario,
                                        d.subtotal, d.iva, d.total
                                 FROM ventas_detalle d
                                 JOIN articulo a ON d.art_cod = a.art_cod
                                 WHERE d.ven_cod = $ven_cod");

echo json_encode([
    "cli_cod" => $cabecera['cli_cod'],
    "cliente" => $cabecera['cliente'],
    "id_tipo_comprobante" => $cabecera['id_tipo_comprobante'],
    "tipo_comprobante" => $cabecera['tipo_comprobante'],
    "nro_comprobante" => $cabecera['nro_comprobante'],
    "detalle" => $detalle ?: []
]);
?>