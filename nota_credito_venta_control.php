<?php
require 'clases/conexion.php';
session_start();

try {
    // Validar que tenemos datos del detalle
    if (!isset($_POST['art_cod']) || !is_array($_POST['art_cod'])) {
        throw new Exception("No se recibieron datos del detalle");
    }

    // ========== CONSTRUCCIÓN CORRECTA DE ARRAYS ==========
    
    // Array de art_cod (integer[])
    $art_cod_array = [];
    foreach ($_POST['art_cod'] as $cod) {
        $art_cod_array[] = intval($cod);
    }
    $art_cod = "'{" . implode(',', $art_cod_array) . "}'";

    // Array de descripcion (text[])
    $descripcion_array = [];
    foreach ($_POST['descripcion'] as $desc) {
        // Escapar comillas y preparar para PostgreSQL
        $desc = pg_escape_string($desc);
        $descripcion_array[] = '"' . $desc . '"';
    }
    $descripcion = "'{" . implode(',', $descripcion_array) . "}'";

    // Array de cantidad (integer[])
    $cantidad_array = [];
    foreach ($_POST['cantidad'] as $cant) {
        $cantidad_array[] = intval($cant);
    }
    $cantidad = "'{" . implode(',', $cantidad_array) . "}'";

    // Arrays numéricos (numeric[]) - SIN comillas internas
    $precio_unitario_array = [];
    foreach ($_POST['precio_unitario'] as $precio) {
        $precio_unitario_array[] = floatval($precio);
    }
    $precio_unitario = "'{" . implode(',', $precio_unitario_array) . "}'";

    $subtotal_detalle_array = [];
    foreach ($_POST['subtotal_detalle'] as $sub) {
        $subtotal_detalle_array[] = floatval($sub);
    }
    $subtotal_detalle = "'{" . implode(',', $subtotal_detalle_array) . "}'";

    $iva_detalle_array = [];
    foreach ($_POST['iva_detalle'] as $iva) {
        $iva_detalle_array[] = floatval($iva);
    }
    $iva_detalle = "'{" . implode(',', $iva_detalle_array) . "}'";

    $total_detalle_array = [];
    foreach ($_POST['total_detalle'] as $tot) {
        $total_detalle_array[] = floatval($tot);
    }
    $total_detalle = "'{" . implode(',', $total_detalle_array) . "}'";

    // ========== DATOS DE CABECERA ==========
    $accion = $_POST['accion'] ?? null;
    $vven_cod = $_POST['vven_cod'] ?? 'NULL';
    $vcli_cod = $_POST['vcli_cod'] ?? 'NULL';
    $vfecha = $_POST['vfecha'] ?? 'NULL';
    $vid_tipo_comprobante = $_POST['vid_tipo_comprobante'] ?? 'NULL';
    $vnro_comprobante = $_POST['vnro_comprobante'] ?? 'NULL';
    $vmotivo = $_POST['vmotivo'] ?? 'NULL';
    $vsubtotal = $_POST['vsubtotal'] ?? 0;
    $viva = $_POST['viva'] ?? 0;
    $vtotal = $_POST['vtotal'] ?? 0;
    $vusu_cod = $_POST['vusu_cod'] ?? 'NULL';
    $vid_sucursal = $_POST['vid_sucursal'] ?? 'NULL'; 

    if ($accion === null) {
        throw new Exception("El parámetro 'accion' no fue enviado correctamente.");
    }

    // ========== DEBUG: Verificar arrays construidos ==========
    error_log("Art_cod: " . $art_cod);
    error_log("Descripcion: " . $descripcion);
    error_log("Cantidad: " . $cantidad);
    error_log("Precio Unitario: " . $precio_unitario);

    // ========== LLAMADA AL PROCEDIMIENTO ==========
    $sql = "SELECT fn_insertar_nota_credito_vent(
        $vven_cod::integer,
        $vcli_cod::integer,
        '$vfecha'::timestamp,
        $vid_tipo_comprobante::integer,
        '$vnro_comprobante'::varchar,
        '$vmotivo'::text,
        $vsubtotal::numeric,
        $viva::numeric,
        $vtotal::numeric,
        $vusu_cod::integer,
         $vid_sucursal::integer,
        $art_cod::integer[],
        $descripcion::text[],
        $cantidad::integer[],
        $precio_unitario::numeric[],
        $subtotal_detalle::numeric[],
        $iva_detalle::numeric[],
        $total_detalle::numeric[]
    ) AS resul";

    $resultado = consultas::get_datos($sql);

    if ($resultado && isset($resultado[0]['resul'])) {
        $nc_cod = $resultado[0]['resul'];
        $_SESSION['mensaje'] = "Nota de crédito #$nc_cod registrada correctamente.";
        header("Location: nota_credito_ventas_index.php?nc_cod=$nc_cod");
        exit;
    } else {
        throw new Exception("Error al registrar la nota de crédito. No se obtuvo resultado.");
    }

} catch (Exception $e) {
    $_SESSION['mensaje'] = "Error al procesar: " . $e->getMessage();
    header("Location: nota_credito_ventas_index.php");
    exit;
}
?>