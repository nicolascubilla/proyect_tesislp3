<?php
require 'clases/conexion.php';
session_start();

$vpre_cod = $_REQUEST['vpre_cod'];

// Si viene desde el formulario de presupuesto con múltiples artículos
if (isset($_REQUEST['vart_cod']) && is_array($_REQUEST['vart_cod'])) {
    $errores = [];
    $exitos = [];
    
    foreach ($_REQUEST['vart_cod'] as $index => $art_cod) {
        $dep_cod = $_REQUEST['vdep_cod'][$index];
        $pre_cant = $_REQUEST['vpre_cant'][$index];
        $pre_precio = $_REQUEST['vpre_precio'][$index];
        
        $sql = "SELECT sp_detalle_presupuesto(
            1, 
            $vpre_cod, 
            $dep_cod, 
            $art_cod, 
            $pre_cant, 
            $pre_precio) AS resul";
            
        $resultado = consultas::get_datos($sql);
        
        if ($resultado[0]['resul'] != null) {
            $exitos[] = $resultado[0]['resul'];
        } else {
            $errores[] = "Error al procesar artículo $art_cod";
        }
    }
    
    if (empty($errores)) {
        $_SESSION['mensaje'] = "Todos los artículos fueron agregados correctamente";
    } else {
        $_SESSION['mensaje'] = implode("\n", $exitos) . "\nErrores: " . implode("\n", $errores);
    }
    
    header("location:presupuesto_det.php?vpre_cod=".$vpre_cod);
    
} else {
    // Procesamiento individual (mantener compatibilidad)
    $sql = "SELECT sp_detalle_presupuesto(
        ".$_REQUEST['accion'].",
        ".$_REQUEST['vpre_cod'].", 
        ".$_REQUEST['vdep_cod'].", 
        ".$_REQUEST['vart_cod'].", 
        ".(!empty($_REQUEST['vpre_cant'])? $_REQUEST['vpre_cant'] : "0").", 
        ".(!empty($_REQUEST['vpre_precio'])? $_REQUEST['vpre_precio'] : "0").") AS resul";

    $resultado = consultas::get_datos($sql);

    if ($resultado[0]['resul'] != null) {
        $_SESSION['mensaje'] = $resultado[0]['resul'];
        header("location:presupuesto_det.php?vpre_cod=".$_REQUEST['vpre_cod']);
    } else {
        $_SESSION['mensaje'] = "Error al procesar \n".$sql;
        header("location:presupuesto_det.php?vpre_cod=".$_REQUEST['vpre_cod']);    
    }
}