<?php
require 'clases/conexion.php';

$id_factura = $_POST['id_factura'] ?? null;

$response = [];
if ($id_factura) {
    $cabecera = consultas::get_datos("SELECT id_factu_proveedor, prv_razonsocial, monto_total, timbrado, prv_cod 
        FROM v_nota_credito 
        WHERE id_factura = $id_factura 
        LIMIT 1");

    $detalles = consultas::get_datos("SELECT nro_cuota, monto_cuota, fecha_vencimiento, saldo_cuota, estado_pago
        FROM v_cuentas_a_pagar 
        WHERE id_factura = $id_factura");

    // 🆕 OBTENER MATERIALES DE LA FACTURA
    $materiales = consultas::get_datos("SELECT DISTINCT material_id, nombre_material, cantidad, costo_unitario, subtotal
        FROM v_nota_credito 
        WHERE id_factura = $id_factura");

    $detalle_html = '';
    if ($detalles) {
        foreach ($detalles as $detalle) {
            $detalle_html .= "<tr>
                <td>{$detalle['nro_cuota']}</td>
                <td>" . number_format($detalle['monto_cuota']) . "</td>
                <td>{$detalle['fecha_vencimiento']}</td>
                <td>" . number_format($detalle['saldo_cuota']) . "</td>
                <td>{$detalle['estado_pago']}</td>
            </tr>";
        }
    } else {
        $detalle_html = '<tr><td colspan="5">No se encontraron detalles para esta factura.</td></tr>';
    }

    // 🆕 CONSTRUIR HTML DE MATERIALES
    $materiales_html = '';
    if ($materiales) {
        foreach ($materiales as $material) {
            $materiales_html .= "<tr>
                <td>
                    <input type='checkbox' name='material_seleccionado[]' value='{$material['material_id']}' class='material-checkbox' checked>
                </td>
                <td>{$material['nombre_material']}
                    <input type='hidden' name='material_id[]' value='{$material['material_id']}'>
                    <input type='hidden' name='material_nombre[]' value='{$material['nombre_material']}'>
                </td>
                <td>" . number_format($material['cantidad']) . "
                    <input type='hidden' name='cantidad_original[]' value='{$material['cantidad']}'>
                </td>
                <td>" . number_format($material['costo_unitario']) . "
                    <input type='hidden' name='costo_unitario[]' value='{$material['costo_unitario']}'>
                </td>
                <td>
                    <input type='number' name='cantidad_devolver[]' value='0' min='0' max='{$material['cantidad']}' 
                           class='form-control cantidad-devolver' data-material='{$material['material_id']}' 
                           data-max='{$material['cantidad']}' style='width: 100px; display: inline-block;'>
                    <span class='text-muted'> / {$material['cantidad']}</span>
                </td>
                <td class='subtotal-material'>0</td>
            </tr>";
        }
    } else {
        $materiales_html = '<tr><td colspan="6">No se encontraron materiales para esta factura.</td></tr>';
    }

    $response = [
        'razon_social' => $cabecera[0]['prv_razonsocial'] ?? '',
        'prv_cod' => $cabecera[0]['prv_cod'] ?? '',
        'id_factu_proveedor' => $cabecera[0]['id_factu_proveedor'] ?? '',
        'total' => number_format($cabecera[0]['monto_total']) ?? '',
        'timbrado' => $cabecera[0]['timbrado'] ?? '',
        'detalles' => $detalle_html,
        'materiales' => $materiales_html, // 🆕 NUEVO DATO
        'monto_total_original' => $cabecera[0]['monto_total'] ?? 0 // 🆕 PARA CÁLCULOS
    ];
} else {
    $response = [
        'razon_social' => '',
        'prv_cod' => '',
        'id_factu_proveedor' => '',
        'total' => '',
        'timbrado' => '',
        'detalles' => '<tr><td colspan="5">Debe seleccionar una factura.</td></tr>',
        'materiales' => '<tr><td colspan="6">Debe seleccionar una factura.</td></tr>',
        'monto_total_original' => 0
    ];
}

echo json_encode($response);
?>