<?php
require_once 'clases/conexion.php';
session_start();

try {
    $formas_pago = consultas::get_datos(
        "SELECT id_forma, descripcion FROM formas_pago WHERE activo = true ORDER BY descripcion"
    );
    
    if ($formas_pago) {
        echo json_encode($formas_pago);
    } else {
        echo json_encode([]);
    }
} catch (Exception $e) {
    echo json_encode([]);
}
?>