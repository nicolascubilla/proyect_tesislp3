<?php
require 'clases/conexion.php';
session_start();

// Obtener los datos del formulario
$accion = $_REQUEST['accion'];
$vped_cod = $_REQUEST['vped_cod'];
$vcli_cod = $_REQUEST['vcli_cod'];
$ped_descripcion = $_REQUEST['ped_descripcion'];
$ped_observaciones = isset($_REQUEST['ped_observaciones']) ? $_REQUEST['ped_observaciones'] : '';
$id_sucursal = $_SESSION['id_sucursal'];
$usu_cod = $_SESSION['usu_cod'];

// Procesar según la acción
if ($accion == 1) { // Insertar nuevo pedido
    // Primero insertar la cabecera del pedido
    $sql_cabecera = "SELECT sp_pedido_cliente(
        1, 
        0, 
        $vcli_cod, 
        '$ped_descripcion', 
        '$ped_observaciones', 
        $id_sucursal, 
        $usu_cod
    ) as resul";
    
    $resultado_cabecera = consultas::get_datos($sql_cabecera);
    
    if ($resultado_cabecera[0]['resul'] != null) {
        $valor = explode("*", $resultado_cabecera[0]['resul']);
        $nuevo_ped_cod = $valor[1]; // Obtener el ID del nuevo pedido
        
        // Procesar los detalles del pedido
        if (isset($_REQUEST['vart_cod']) && is_array($_REQUEST['vart_cod'])) {
            $errores = [];
            $exitos = [];
            
            foreach ($_REQUEST['vart_cod'] as $index => $art_cod) {
                if (!empty($art_cod)) {
                    $ped_cantidad = $_REQUEST['vped_cantidad'][$index];
                    $ped_descripcion_detalle = $_REQUEST['vped_descripcion_detalle'][$index];
                    
                    $sql_detalle = "SELECT sp_detalle_pedido_cliente(
                        1, 
                        $nuevo_ped_cod, 
                        $art_cod, 
                        $ped_cantidad, 
                        '$ped_descripcion_detalle'
                    ) as resul";
                    
                    $resultado_detalle = consultas::get_datos($sql_detalle);
                    
                    if ($resultado_detalle[0]['resul'] != null) {
                        $exitos[] = $resultado_detalle[0]['resul'];
                    } else {
                        $errores[] = "Error al procesar artículo código: $art_cod";
                    }
                }
            }
            
            if (empty($errores)) {
                $_SESSION['mensaje'] = $valor[0] . " - Todos los artículos fueron agregados correctamente";
            } else {
                $_SESSION['mensaje'] = $valor[0] . "\nArtículos exitosos: " . count($exitos) . "\nErrores: " . implode(", ", $errores);
            }
        } else {
            $_SESSION['mensaje'] = $valor[0] . " - Pedido creado sin artículos";
        }
        
        header("location:pedido_cliente_index.php");
        
    } else {
        $_SESSION['mensaje'] = "Error al crear el pedido";
        header("location:pedido_cliente_add.php");
    }
    
} elseif ($accion == 2) { // EDITAR PEDIDO EXISTENTE
    // Primero actualizar la cabecera del pedido
    $sql_cabecera = "SELECT sp_pedido_cliente(
        2,
        $vped_cod, 
        $vcli_cod, 
        '$ped_descripcion', 
        '$ped_observaciones', 
        $id_sucursal, 
        $usu_cod
    ) as resul";
    
    $resultado_cabecera = consultas::get_datos($sql_cabecera);
    
    if ($resultado_cabecera[0]['resul'] != null) {
        $mensaje_cabecera = $resultado_cabecera[0]['resul'];
        
        // Verificar si no hay error de validación
        if (strpos($mensaje_cabecera, 'Error:') !== false) {
            $_SESSION['mensaje'] = $mensaje_cabecera;
            header("location:pedido_cliente_edit.php?vped_cod=" . $vped_cod);
            exit();
        }
        
        // Procesar los detalles del pedido
        if (isset($_REQUEST['vart_cod']) && is_array($_REQUEST['vart_cod'])) {
            $errores = [];
            $exitos = [];
            
            // PRIMERO: Eliminar TODOS los detalles existentes (usando acción 4)
            $sql_eliminar_detalles = "SELECT sp_detalle_pedido_cliente(4, $vped_cod, 0, 0, '') as resul";
            $resultado_eliminar = consultas::get_datos($sql_eliminar_detalles);
            
            // LUEGO: Insertar los nuevos detalles
            foreach ($_REQUEST['vart_cod'] as $index => $art_cod) {
                if (!empty($art_cod)) {
                    $ped_cantidad = $_REQUEST['vped_cantidad'][$index];
                    $ped_descripcion_detalle = $_REQUEST['vped_descripcion_detalle'][$index];
                    
                    $sql_detalle = "SELECT sp_detalle_pedido_cliente(
                        1,
                        $vped_cod, 
                        $art_cod, 
                        $ped_cantidad, 
                        '$ped_descripcion_detalle'
                    ) as resul";
                    
                    $resultado_detalle = consultas::get_datos($sql_detalle);
                    
                    if ($resultado_detalle[0]['resul'] != null) {
                        $exitos[] = $resultado_detalle[0]['resul'];
                    } else {
                        $errores[] = "Error al procesar artículo código: $art_cod";
                    }
                }
            }
            
            if (empty($errores)) {
                $_SESSION['mensaje'] = $mensaje_cabecera . " - Todos los artículos fueron actualizados correctamente";
            } else {
                $_SESSION['mensaje'] = $mensaje_cabecera . "\nArtículos exitosos: " . count($exitos) . "\nErrores: " . implode(", ", $errores);
            }
        } else {
            $_SESSION['mensaje'] = $mensaje_cabecera . " - Pedido actualizado sin artículos";
        }
        
        header("location:pedido_cliente_index.php");
        
    } else {
        $_SESSION['mensaje'] = "Error al actualizar el pedido";
        header("location:pedido_cliente_edit.php?vped_cod=" . $vped_cod);
    }
    
} elseif ($accion == 3) { // Anular pedido
    $sql_anular = "SELECT sp_pedido_cliente(3, $vped_cod, 0, '', '', 0, 0) as resul";
    $resultado_anular = consultas::get_datos($sql_anular);
    
    if ($resultado_anular[0]['resul'] != null) {
        $_SESSION['mensaje'] = $resultado_anular[0]['resul'];
    } else {
        $_SESSION['mensaje'] = "Error al anular el pedido";
    }
    
    header("location:pedido_cliente_index.php");
    
} else {
    $_SESSION['mensaje'] = "Acción no válida";
    header("location:pedido_cliente_index.php");
}
?>