<?php
require 'clases/conexion.php';
session_start();

if ($_POST['accion'] === 'insertar') {

    // 1️⃣ Validar sesión
    if (!isset($_SESSION['usu_cod'])) {
        $_SESSION['error'] = "Error: Sesión no válida";
        header("Location: recaudaciones_depositar.php?error=1");
        exit;
    }

    // 2️⃣ Validar campos obligatorios
    $campos_obligatorios = ['fecha_deposito', 'id_caja', 'id_banco', 'total_depositar', 'nro_comprobante'];
    foreach ($campos_obligatorios as $campo) {
        if (empty($_POST[$campo])) {
            $_SESSION['error'] = "Error: El campo $campo es obligatorio";
            header("Location: recaudaciones_depositar.php?error=1");
            exit;
        }
    }

    // 3️⃣ Preparar datos
    $fecha_deposito  = pg_escape_string($_POST['fecha_deposito']);
    $id_caja         = intval($_POST['id_caja']);
    $id_banco        = intval($_POST['id_banco']);
    $id_sucursal     = !empty($_POST['id_sucursal']) ? intval($_POST['id_sucursal']) : 'NULL';
    $monto_efectivo  = floatval($_POST['monto_efectivo'] ?? 0);
    $monto_cheques   = floatval($_POST['monto_cheques'] ?? 0);
    $monto_tarjetas  = floatval($_POST['monto_tarjetas'] ?? 0);
    $total_depositar = floatval($_POST['total_depositar']);
    $nro_comprobante = pg_escape_string($_POST['nro_comprobante']);
    $observaciones   = pg_escape_string($_POST['observaciones'] ?? '');
    $usu_cod         = intval($_POST['usu_cod']);

    // 4️⃣ Validar que el total coincida con la suma
    $suma_montos = $monto_efectivo + $monto_cheques + $monto_tarjetas;
    if (abs($suma_montos - $total_depositar) > 0.01) {
        $_SESSION['error'] = "Error: La suma de los montos no coincide con el total a depositar";
        header("Location: recaudaciones_depositar.php?error=1");
        exit;
    }

    // 5️⃣ Verificar que no exista el mismo comprobante
    $query_duplicado = "SELECT COUNT(*) as count 
                       FROM recaudaciones_depositar 
                       WHERE nro_comprobante = '$nro_comprobante' 
                       AND id_banco = $id_banco";
    $result_dup = consultas::get_datos($query_duplicado);
    
    if ($result_dup && $result_dup[0]['count'] > 0) {
        $_SESSION['error'] = "Error: Ya existe un depósito con el mismo número de comprobante en este banco";
        header("Location: recaudaciones_depositar.php?error=1");
        exit;
    }

    // 6️⃣ Verificar saldos disponibles
    $saldos = verificarSaldosDisponibles($id_caja);
    
    if (!$saldos['success']) {
        $_SESSION['error'] = "Error al verificar saldos: " . $saldos['message'];
        header("Location: recaudaciones_depositar.php?error=1");
        exit;
    }

    // Validar que los montos no excedan los saldos
    if ($monto_efectivo > $saldos['saldo_efectivo']) {
        $_SESSION['error'] = "Error: Monto en efectivo excede el saldo disponible";
        header("Location: recaudaciones_depositar.php?error=1");
        exit;
    }
    if ($monto_cheques > $saldos['saldo_cheques']) {
        $_SESSION['error'] = "Error: Monto en cheques excede el saldo disponible";
        header("Location: recaudaciones_depositar.php?error=1");
        exit;
    }
    if ($monto_tarjetas > $saldos['saldo_tarjetas']) {
        $_SESSION['error'] = "Error: Monto en tarjetas excede el saldo disponible";
        header("Location: recaudaciones_depositar.php?error=1");
        exit;
    }

    // 7️⃣ Insertar
    $sql = "INSERT INTO recaudaciones_depositar
            (id_caja, fecha, monto_efectivo, monto_cheques, monto_tarjetas, total_depositar,
             nro_comprobante, observaciones, usu_cod, id_sucursal, id_banco)
            VALUES (
                $id_caja,
                '$fecha_deposito',
                $monto_efectivo,
                $monto_cheques,
                $monto_tarjetas,
                $total_depositar,
                '$nro_comprobante',
                '$observaciones',
                $usu_cod,
                $id_sucursal,
                $id_banco
            )";

    // 8️⃣ Ejecutar y manejar resultado
    if (consultas::ejecutar_sql($sql)) {
        $_SESSION['success'] = "✅ Recaudación registrada exitosamente";
        header("Location: recaudaciones_depositar_index.php");
        exit;
    } else {
        $_SESSION['error'] = "❌ Error al registrar la recaudación en la base de datos";
        header("Location: recaudaciones_depositar.php?error=1");
        exit;
    }
}

// Función para verificar saldos disponibles
function verificarSaldosDisponibles($id_caja) {
    $query_arqueo = "SELECT 
        COALESCE(total_efectivo, 0) as saldo_efectivo,
        COALESCE(total_tarjetas, 0) as saldo_tarjetas, 
        COALESCE(total_cheques, 0) as saldo_cheques,
        COALESCE(total_otros, 0) as saldo_otros
    FROM arqueos_caja 
    WHERE id_caja = $id_caja 
    ORDER BY fecha DESC, hora DESC 
    LIMIT 1";
    
    $arqueos = consultas::get_datos($query_arqueo);
    
    if (!$arqueos || count($arqueos) === 0) {
        return [
            'success' => false,
            'message' => 'No se encontró arqueo para esta caja'
        ];
    }
    
    $arqueo = $arqueos[0];
    
    // Calcular depósitos ya realizados hoy
    $hoy = date('Y-m-d');
    $query_depositos = "SELECT 
        COALESCE(SUM(monto_efectivo), 0) as deposito_efectivo,
        COALESCE(SUM(monto_cheques), 0) as deposito_cheques,
        COALESCE(SUM(monto_tarjetas), 0) as deposito_tarjetas
    FROM recaudaciones_depositar 
    WHERE id_caja = $id_caja 
    AND fecha = '$hoy'";
    
    $depositos = consultas::get_datos($query_depositos);
    $deposito = $depositos ? $depositos[0] : null;
    
    // Calcular saldos disponibles
    $saldo_efectivo = floatval($arqueo['saldo_efectivo']) - floatval($deposito['deposito_efectivo'] ?? 0);
    $saldo_tarjetas = floatval($arqueo['saldo_tarjetas']) - floatval($deposito['deposito_tarjetas'] ?? 0);
    $saldo_cheques = floatval($arqueo['saldo_cheques']) - floatval($deposito['deposito_cheques'] ?? 0);
    
    return [
        'success' => true,
        'saldo_efectivo' => max(0, $saldo_efectivo),
        'saldo_tarjetas' => max(0, $saldo_tarjetas),
        'saldo_cheques' => max(0, $saldo_cheques)
    ];
}
?>