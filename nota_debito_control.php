<?php
require 'clases/conexion.php';
session_start();

try {
    // Validar y sanitizar datos
    $accion = isset($_POST['accion']) ? intval($_POST['accion']) : 0;
    $vid_factura = isset($_POST['vid_factura']) ? intval($_POST['vid_factura']) : 0;
    $vfecha_emision = isset($_POST['vfecha_emision']) ? date('Y-m-d H:i:s', strtotime($_POST['vfecha_emision'])) : null;
    $vmonto_total = isset($_POST['vmonto_total']) 
        ? floatval(str_replace(',', '', $_POST['vmonto_total'])) 
        : 0.0;

    $vmotivo = isset($_POST['vmotivo']) ? "'" . pg_escape_string($_POST['vmotivo']) . "'" : 'NULL';
    $vid_sucursal = isset($_POST['vid_sucursal']) ? intval($_POST['vid_sucursal']) : 0;
    $vusu_cod = isset($_POST['vusu_cod']) ? intval($_POST['vusu_cod']) : 0;

    // 🆕 PROCESAR MATERIALES ADICIONALES
    $materiales_array = [];
    $cantidades_array = [];
    
    if (isset($_POST['material_id']) && is_array($_POST['material_id'])) {
        foreach ($_POST['material_id'] as $index => $material_id) {
            // Verificar si el material está seleccionado y tiene cantidad > 0
            $esta_seleccionado = isset($_POST['material_seleccionado']) && 
                                in_array($material_id, $_POST['material_seleccionado']);
            $cantidad = isset($_POST['cantidad_adicional'][$index]) ? 
                       intval($_POST['cantidad_adicional'][$index]) : 0;
            
            if ($esta_seleccionado && $cantidad > 0) {
                $materiales_array[] = intval($material_id);
                $cantidades_array[] = $cantidad;
            }
        }
    }

    // 🆕 CONVERTIR ARRAYS A FORMATO POSTGRES
    $materiales_pg = "'{" . implode(',', $materiales_array) . "}'";
    $cantidades_pg = "'{" . implode(',', $cantidades_array) . "}'";

    // 🆕 CONSTRUIR LA CONSULTA SQL
    $sql = sprintf(
        "SELECT public.fn_nota_debito(%d, %d, '%s', %d, %s, %d, %d, %s::integer[], %s::integer[]) AS resul",
        $accion,
        $vid_factura,
        $vfecha_emision,
        $vmonto_total,
        $vmotivo,
        $vid_sucursal,
        $vusu_cod,
        $materiales_pg,
        $cantidades_pg
    );

    // Ejecutar la consulta
    $resultado = consultas::get_datos($sql);

    // Procesar resultado
    if ($resultado && isset($resultado[0]['resul']) && $resultado[0]['resul'] != null) {
        $valor = explode("*", $resultado[0]['resul']);
        $_SESSION['mensaje'] = $valor[0];
        header("location:nota_debito_compras_index.php" . (isset($valor[1]) ? $valor[1] : ''));
    } else {
        $_SESSION['mensaje'] = "Error al procesar la nota de débito. No se obtuvo resultado.";
        header("location:nota_debito_compras_index.php");
    }
} catch (Exception $e) {
    $_SESSION['mensaje'] = "Error al procesar: " . $e->getMessage();
    header("location:nota_debito_compras_index.php");
}
?>