<?php
require 'clases/conexion.php';
session_start();

// Verificar que llegue el parámetro
if (!isset($_POST['id_caja'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Falta el parámetro id_caja'
    ]);
    exit;
}

$id_caja = intval($_POST['id_caja']);
$usu_cod = $_SESSION['usu_cod'] ?? null;

try {
    // 1. Verificar que la caja esté abierta y pertenezca al usuario
    $query_verificacion = "SELECT 
        ca.id_caja,
        ca.id_estado,
        ca.id_usuario_apertura as usuario_apertura,
        es.nombre,
        COALESCE((
            SELECT arq_cod 
            FROM arqueos_caja 
            WHERE id_caja = $id_caja 
            ORDER BY fecha DESC, hora DESC 
            LIMIT 1
        ), 0) as tiene_arqueo
    FROM caja_apertura_cierre ca
    JOIN estado es ON ca.id_estado = es.id_estado
    WHERE ca.id_caja = $id_caja";
    
    $verificacion = consultas::get_datos($query_verificacion);
    
    if (!$verificacion || count($verificacion) === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Caja no encontrada'
        ]);
        exit;
    }
    
    $caja_info = $verificacion[0];
    
    // Validar estado de la caja
    if ($caja_info['id_estado'] != 13) { // Asumiendo que 13 es "Abierta"
        echo json_encode([
            'success' => false,
            'message' => 'La caja no está abierta. Estado actual: ' . $caja_info['estado_desc']
        ]);
        exit;
    }
    
    // Validar que el usuario sea quien abrió la caja (opcional)
    if ($caja_info['usuario_apertura'] != $usu_cod) {
        echo json_encode([
            'success' => false,
            'message' => 'Solo el usuario que abrió la caja puede realizar depósitos'
        ]);
        exit;
    }
    
    // 2. Obtener el último arqueo de esta caja
    $query_arqueo = "SELECT 
        COALESCE(total_efectivo, 0) as saldo_efectivo,
        COALESCE(total_tarjetas, 0) as saldo_tarjetas, 
        COALESCE(total_cheques, 0) as saldo_cheques,
        COALESCE(total_otros, 0) as saldo_otros,
        total_general,
        fecha,
        hora
    FROM arqueos_caja 
    WHERE id_caja = $id_caja 
    ORDER BY fecha DESC, hora DESC 
    LIMIT 1";
    
    $arqueos = consultas::get_datos($query_arqueo);
    
    if (!$arqueos || count($arqueos) === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'No se encontró arqueo para esta caja. Debe realizar el arqueo primero.'
        ]);
        exit;
    }
    
    $arqueo = $arqueos[0];
    
    // 3. Calcular depósitos ya realizados hoy para esta caja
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
    
    // 4. Calcular saldos disponibles (arqueo - depósitos ya realizados)
    $saldo_efectivo = floatval($arqueo['saldo_efectivo']) - floatval($deposito['deposito_efectivo'] ?? 0);
    $saldo_tarjetas = floatval($arqueo['saldo_tarjetas']) - floatval($deposito['deposito_tarjetas'] ?? 0);
    $saldo_cheques = floatval($arqueo['saldo_cheques']) - floatval($deposito['deposito_cheques'] ?? 0);
    $saldo_otros = floatval($arqueo['saldo_otros']) - 0; // Si no hay campo para otros en depósitos
    
    // Asegurar que los saldos no sean negativos
    $saldo_efectivo = max(0, $saldo_efectivo);
    $saldo_tarjetas = max(0, $saldo_tarjetas);
    $saldo_cheques = max(0, $saldo_cheques);
    $saldo_otros = max(0, $saldo_otros);
    
    echo json_encode([
        'success' => true,
        'saldo_efectivo' => $saldo_efectivo,
        'saldo_tarjetas' => $saldo_tarjetas,
        'saldo_cheques' => $saldo_cheques,
        'saldo_otros' => $saldo_otros,
        'fecha_arqueo' => $arqueo['fecha'],
        'hora_arqueo' => $arqueo['hora'],
        'depositos_realizados' => [
            'efectivo' => floatval($deposito['deposito_efectivo'] ?? 0),
            'cheques' => floatval($deposito['deposito_cheques'] ?? 0),
            'tarjetas' => floatval($deposito['deposito_tarjetas'] ?? 0)
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Error en obtener_arqueo.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error en el servidor: ' . $e->getMessage()
    ]);
}
?>