<?php
require 'clases/conexion.php';
header('Content-Type: application/json');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    echo json_encode(['error' => 'ID no proporcionado o inválido']);
    exit;
}

try {
    // Cabecera principal - AHORA CON SUMA TOTAL DE SALDOS
    $sql_cab = "SELECT 
                    cta_cod, 
                    cliente, 
                    fecha_vencimiento, 
                    saldo,
                    cli_cod,
                    (SELECT COALESCE(SUM(saldo), 0) 
                     FROM v_cuentas_cobrar_detalle 
                     WHERE cli_cod = v.cli_cod AND ven_cod = $id) as saldo_total
                FROM v_cuentas_cobrar_detalle v
                WHERE ven_cod = $id
                LIMIT 1";
    
    $cabecera = consultas::get_datos($sql_cab);
    $cabecera = $cabecera ? $cabecera[0] : null;

    if (!$cabecera) {
        echo json_encode(['error' => 'No se encontró la cuenta con ID: ' . $id]);
        exit;
    }

    // Detalle: todas las cuentas asociadas al mismo cliente
    $cli_cod = $cabecera['cli_cod'];
    $sql_det = "SELECT cta_cod, estado, fecha_vencimiento, monto, saldo
                FROM v_cuentas_cobrar_detalle
                WHERE cli_cod = $cli_cod and ven_cod = $id
                ORDER BY cta_cod";
    $detalle = consultas::get_datos($sql_det);

    echo json_encode([
        'success' => true,
        'cabecera' => $cabecera,
        'detalle' => $detalle
    ]);
} catch (Exception $e) {
    error_log("Error en cargar_cuenta.php: " . $e->getMessage());
    echo json_encode(['error' => 'Error general: ' . $e->getMessage()]);
}
exit;
?>