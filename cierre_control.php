<?php
require_once __DIR__ . '/clases/conexion.php';
session_start();

try {
    if ($_POST['accion'] == 2) {
        $id_caja        = intval($_POST['id_caja']);
        $usuario_cierre = intval($_POST['usuario_cierre'] ?? 0);
        $monto_cierre   = floatval($_POST['monto_cierre']);
        $diferencia     = floatval($_POST['diferencia']);
        $observaciones  = pg_escape_string($_POST['observaciones']);

        // 🔹 Convertir la hora
        // Si la columna es TIMESTAMP
        $hora_cierre = date("Y-m-d H:i:s", strtotime($_POST['hora_cierre']));
        // Si la columna es TIME usar: $hora_cierre = date("H:i:s", strtotime($_POST['hora_cierre']));

        $sql = "UPDATE caja_apertura_cierre
                   SET hora_cierre = '{$hora_cierre}',
                       monto_cierre = {$monto_cierre},
                       diferencia = {$diferencia},
                       observaciones = '{$observaciones}',
                       id_usuario_cierre = {$usuario_cierre},
                       id_estado = 14
                 WHERE id_caja = {$id_caja};";

        if (consultas::ejecutar_sql($sql)) {
            $_SESSION['mensaje'] = "Cierre de caja registrado correctamente";
            header("Location: apertura_caja_index.php");
            exit;
        } else {
            throw new Exception("Error al registrar cierre de caja");
        }
    }
} catch (Exception $e) {
    $_SESSION['mensaje'] = "Error: " . $e->getMessage();
    header("Location: apertura_caja_index.php");
    exit;
}
?>