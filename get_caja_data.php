<?php
require 'clases/conexion.php';

if (isset($_GET['id'])) {
    $id_caja = $_GET['id'];
    
    $sql = "SELECT fecha, hora_apertura, monto_apertura 
            FROM caja_apertura_cierre 
            WHERE id_caja = $id_caja";
    
    $result = consultas::get_datos($sql);
    
    if ($result) {
        $caja = $result[0];
        
        // Convertir el timestamp a formato de hora (HH:MM)
        $hora_apertura = date('H:i', strtotime($caja['hora_apertura']));
        
        echo json_encode([
            'fecha' => $caja['fecha'],
            'hora_apertura' => $hora_apertura,
            'monto_apertura' => $caja['monto_apertura']
        ]);
    } else {
        echo json_encode(['error' => 'Caja no encontrada']);
    }
}
?>