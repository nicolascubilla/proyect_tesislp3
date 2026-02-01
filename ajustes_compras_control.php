<?php
require 'clases/conexion.php';
session_start();

try {
    function format_array($array, $is_text = false) {
        if (!$array || empty($array)) return 'NULL';
        
        if ($is_text) {
            // Para arrays de texto, usar comillas dobles para cada elemento
            $escaped = array_map(function($item) {
                return '"' . pg_escape_string($item) . '"';
            }, $array);
            return "'{" . implode(',', $escaped) . "}'";
        } else {
            // Para arrays numéricos
            return "'{" . implode(',', array_map('intval', $array)) . "}'";
        }
    }

    $accion        = intval($_POST['accion'] ?? 0);
    $vdescripcion  = pg_escape_string($_POST['vdescripcion'] ?? '');
    $vfecha_ajuste = !empty($_POST['vfecha_ajuste']) ? "'" . $_POST['vfecha_ajuste'] . "'" : 'NULL';
    $vusu_cod      = intval($_SESSION['usu_cod'] ?? 0);
    $vid_sucursal  = intval($_SESSION['id_sucursal'] ?? 0);
    $vdep_cod      = intval($_POST['vdep_cod'] ?? 0);

    // Obtener arrays de materiales, cantidades y tipos de movimiento
    $materiales = $_POST['materiales'] ?? [];
    $cantidades = [];
    $tipos_movimiento = [];

    // Debug: Ver lo que llega del formulario
    error_log("POST materiales: " . print_r($_POST['materiales'], true));
    error_log("POST encontrada: " . print_r($_POST['encontrada'], true));
    error_log("POST tipo_movimiento: " . print_r($_POST['tipo_movimiento'], true));

    // Construir arrays en el mismo orden que los materiales
    foreach ($materiales as $mat) {
        $cantidades[] = intval($_POST['encontrada'][$mat] ?? 0);
        $tipos_movimiento[] = $_POST['tipo_movimiento'][$mat] ?? 'AUMENTO';
    }

    // Debug: Ver arrays construidos
    error_log("Materiales construidos: " . print_r($materiales, true));
    error_log("Cantidades construidas: " . print_r($cantidades, true));
    error_log("Tipos construidos: " . print_r($tipos_movimiento, true));

    // Formatear arrays para la función
    $materiales_fmt = format_array($materiales);
    $cantidades_fmt = format_array($cantidades);
    $tipos_fmt = format_array($tipos_movimiento, true); // true indica que es array de texto

    // Debug: Ver los arrays formateados
    error_log("Materiales formateados: " . $materiales_fmt);
    error_log("Cantidades formateadas: " . $cantidades_fmt);
    error_log("Tipos formateados: " . $tipos_fmt);

    $sql = "SELECT public.fn_ajuste_compras(
        $accion,
        '$vdescripcion',
        $vfecha_ajuste,
        $vusu_cod,
        $vid_sucursal,
        $materiales_fmt,
        $cantidades_fmt,
        $tipos_fmt,
        $vdep_cod
    ) AS resul";

    // Debug: Ver la consulta SQL
    error_log("SQL: " . $sql);

    $resultado = consultas::get_datos($sql);

    if ($resultado && isset($resultado[0]['resul'])) {
        $valor = explode("*", $resultado[0]['resul']);
        $_SESSION['mensaje'] = $valor[0];
        header("location:ajuste_compra_index.php" . (!empty($valor[1]) ? "?id=" . $valor[1] : ""));
        exit;
    } else {
        $_SESSION['mensaje'] = "Error al procesar la solicitud. No se obtuvo resultado de la función.";
        header("location:ajuste_compra_index.php");
        exit;
    }
} catch (Exception $e) {
    error_log("Error en ajuste compras: " . $e->getMessage());
    $_SESSION['mensaje'] = "Error al procesar: " . $e->getMessage();
    header("location:ajuste_compras_index.php");
    exit;
}
?>