<?php
session_start();
require 'clases/conexion.php';

// Para creación de presupuesto (POST)
if (isset($_POST['accion']) && $_POST['accion'] == 1) {
    $vped_cod = $_POST['vped_cod'];
    $vcli_cod = $_POST['vcli_cod'];
    $vid_sucursal = $_SESSION['id_sucursal'];
    $vemp_cod = $_SESSION['emp_cod'];
    
    // Preparar detalles como JSON
    $detalles = [];
    if (isset($_POST['vart_cod']) && is_array($_POST['vart_cod'])) {
        for ($i = 0; $i < count($_POST['vart_cod']); $i++) {
            $detalles[] = [
                'art_cod' => $_POST['vart_cod'][$i],
                'dep_cod' => $_POST['vdep_cod'][$i],
                'pre_cant' => $_POST['vpre_cant'][$i],
                'pre_precio' => $_POST['vpre_precio'][$i]
            ];
        }
    }
    
    $json_detalles = json_encode($detalles);
    
    // Llamar al stored procedure
    $sql = "SELECT sp_presupuesto_produccion(1, 0, $vemp_cod, $vcli_cod, $vid_sucursal, $vped_cod, '$json_detalles')";
    $result = consultas::get_datos($sql);
    
    if (!empty($result)) {
        $mensaje = $result[0]['sp_presupuesto_produccion'];
        if (strpos($mensaje, 'correctamente') !== false) {
            $_SESSION['mensaje'] = "Presupuesto generado exitosamente";
            
            // Extraer el código del presupuesto si está en el mensaje
            if (strpos($mensaje, 'vpre_cod=') !== false) {
                $parts = explode('vpre_cod=', $mensaje);
                $pre_cod = $parts[1];
                header("Location: presupuestocliente_index.php");
            } else {
                header("Location: presupuestocliente_index.php");
            }
            exit();
        } else {
            $_SESSION['mensaje'] = "Error: " . $mensaje;
            header("Location: presupuestocliente_add.php?vped_cod=" . $vped_cod);
            exit();
        }
    } else {
        $_SESSION['mensaje'] = "Error: No se pudo generar el presupuesto";
        header("Location: presupuestocliente_add.php?vped_cod=" . $vped_cod);
        exit();
    }
}

// Para anulación de presupuesto (GET)
if (isset($_GET['accion']) && $_GET['accion'] == 3) {
    $vpre_cod = $_GET['vpre_cod'];
    
    // Llamar al stored procedure para anular
    $sql = "SELECT sp_presupuesto_produccion(3, $vpre_cod, 0, 0, 0, 0) as resul";
    $resultado = consultas::get_datos($sql);
    
    if($resultado[0]['resul'] != null){
        $valor = explode("*", $resultado[0]['resul']);
        $_SESSION['mensaje'] = $valor[0];
        header("location: presupuestocliente_index.php");
    } else {
        $_SESSION['mensaje'] = "Error al anular el presupuesto";
        header("location: presupuestocliente_index.php");    
    }
    exit();
}
?>