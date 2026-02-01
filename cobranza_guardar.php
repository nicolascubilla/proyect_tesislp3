<?php
require 'clases/conexion.php';   // Clase consultas::get_datos()
session_start();

try {
    // ====== Captura de datos del formulario ======
    $accion       = $_POST['accion'] ?? null; // Por si usas 'INSERT', 'UPDATE', etc.
    //$vcta_cod     = $_POST['vcta_cod'] ?? 'NULL';   // id cuenta a cobrar
    $vcta_cod_arr = $_POST['vcta_cod'] ?? [];
$vcta_cod = is_array($vcta_cod_arr) ? (int)$vcta_cod_arr[0] : (int)$vcta_cod_arr;
    $vfecha_cobro = $_POST['vfecha_cobro'] ?? null;
    $vmonto       = $_POST['vmonto'] ?? 'NULL';
    $vid_sucursal = $_SESSION['id_sucursal'] ?? 'NULL';
    $vusu_cod     = $_SESSION['usu_cod'] ?? 'NULL';
    $vforma_pago  = $_POST['vforma_pago'] ?? 'NULL';
    $vreferencia  = $_POST['vreferencia'] ?? null;
    $vobservacion = $_POST['vobservacion'] ?? null;

    // ====== Validaciones básicas ======
    if (!$vcta_cod || !$vfecha_cobro || !$vmonto || !$vforma_pago) {
        throw new Exception("Faltan datos obligatorios (cuenta, fecha, monto o forma de pago).");
    }

    // Verificar monto positivo
    if (!is_numeric($vmonto) || $vmonto <= 0) {
        throw new Exception("El monto debe ser numérico y mayor a cero.");
    }

    // Escapar textos que puedan contener comillas simples
    $vobservacion = $vobservacion ? pg_escape_string($vobservacion) : null;
    $vreferencia  = $vreferencia  ? pg_escape_string($vreferencia)  : null;

    // ====== Llamada a función en PostgreSQL ======
    // Supongamos que creaste la función: fn_registrar_cobranza
    // con los parámetros en este orden:
    //   (p_cta_cod, p_fecha, p_monto, p_id_sucursal, p_usu_cod, p_id_forma_pago, p_referencia, p_observacion)

    $sql = "
        SELECT public.fn_registrar_cobranza(
            $vcta_cod,
            '$vfecha_cobro',
            $vmonto,
            $vid_sucursal,
            $vusu_cod,
            $vforma_pago,
            " . ($vobservacion ? "'$vobservacion'" : "NULL") . "
        ) AS resul;
    ";

    // Ejecutar
    $resultado = consultas::get_datos($sql);

    if ($resultado[0]['resul'] !== null) {
        $valor = explode("*", $resultado[0]['resul']);
        $_SESSION['mensaje'] = $valor[0];   // Mensaje devuelto por la función
        header("location:cuentas_cobrar_index.php".$valor[1]);
    } else {
        $_SESSION['mensaje'] = "Error al procesar $sql";
        header("location:cuentas_cobrar_index.php");
    }

} catch (Exception $e) {
    $_SESSION['mensaje'] = "Error al procesar: " . $e->getMessage();
    header("location:cuentas_cobrar_index.php");
}
?>