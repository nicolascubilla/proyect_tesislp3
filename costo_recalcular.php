<?php
session_start();
require 'clases/conexion.php';

if ($_POST['accion'] == 'recalcular') {
    $control_id = $_POST['control_id'];
    $usu_cod = $_SESSION['usu_cod'] ?? 1;
    
    // CAMBIO: Usar la función correcta sin "_simple"
    $resultado = consultas::get_datos("SELECT sp_calcular_costo_produccion($control_id, $usu_cod) as resultado");
    
    if (!empty($resultado)) {
        echo $resultado[0]['resultado'];
    } else {
        echo "Error: No se pudo recalcular el costo";
    }
    
} elseif ($_POST['accion'] == 'recalcular_todos') {
    $usu_cod = $_SESSION['usu_cod'] ?? 1;
    
    // Obtener todos los controles de producción completados
    $controles = consultas::get_datos("SELECT control_id FROM control_produccion WHERE id_estado = 3");
    
    $exitos = 0;
    $errores = 0;
    $detalles = [];
    
    foreach ($controles as $control) {
        $control_id = $control['control_id'];
        
        // CAMBIO: Usar la función correcta sin "_simple"
        $resultado = consultas::get_datos("SELECT sp_calcular_costo_produccion($control_id, $usu_cod) as resultado");
        
        if (!empty($resultado) && strpos($resultado[0]['resultado'], 'exitosamente') !== false) {
            $exitos++;
            $detalles[] = "✓ Control $control_id: OK";
        } else {
            $errores++;
            $error_msg = !empty($resultado) ? $resultado[0]['resultado'] : 'Error desconocido';
            $detalles[] = "✗ Control $control_id: $error_msg";
        }
    }
    
    $mensaje = "Recálculo completado:\n";
    $mensaje .= "• $exitos cálculos exitosos\n";
    $mensaje .= "• $errores cálculos con errores\n\n";
    
    if ($exitos > 0) {
        $mensaje .= " Los costos se calcularon correctamente. Verifica en la bandeja del sistema.\n\n";
    }
    
    $mensaje .= "Detalles:\n" . implode("\n", array_slice($detalles, 0, 10));
    
    if (count($detalles) > 10) {
        $mensaje .= "\n... y " . (count($detalles) - 10) . " más";
    }
    
    echo $mensaje;
    
} else {
    echo "Acción no válida";
}
?>