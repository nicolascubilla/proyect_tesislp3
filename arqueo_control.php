<?php
require 'clases/conexion.php';

if ($_POST['accion'] === 'insertar') {

   
    if (empty($_POST['fecha']) || empty($_POST['hora_apertura'])) {
        die("Error: Los campos 'fecha' y 'hora apertura' son requeridos");
    }

   
    error_log("Datos recibidos: " . print_r($_POST, true));

    
    $hora_timestamp = $_POST['fecha'] . ' ' . $_POST['hora_apertura'] . ':00';

    
    $sql = "
        INSERT INTO arqueos_caja (
            id_caja, 
            fecha, 
            hora, 
            total_efectivo, 
            total_tarjetas,
            total_cheques, 
            total_otros, 
            total_general, 
            observaciones, 
            usu_cod
        )
        VALUES (
            " . intval($_POST['id_caja']) . ",
            '" . pg_escape_string($_POST['fecha']) . "',
            '" . pg_escape_string($hora_timestamp) . "',
            " . floatval($_POST['total_efectivo']) . ",
            " . floatval($_POST['total_tarjetas']) . ",
            " . floatval($_POST['total_cheques']) . ",
            " . floatval($_POST['total_otros']) . ",
            " . floatval($_POST['total_general']) . ",
            '" . pg_escape_string($_POST['observaciones']) . "',
            " . intval($_POST['usu_cod']) . "
        )
    ";

    // ✅ Registrar SQL ejecutado en el log (útil para depuración)
    error_log("SQL ejecutado: " . $sql);

    // ✅ Ejecutar SQL y redirigir o mostrar error
    if (consultas::ejecutar_sql($sql)) {
        header("Location: arqueo_caja_index.php?msg=ok");
        exit;
    } else {
        echo "Error al insertar el arqueo";
    }
}
?>
