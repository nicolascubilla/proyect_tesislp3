<?php
require 'clases/conexion.php';
session_start();

try {
    $ven_cod = $_POST['ven_cod'];
    $formas_pago = $_POST['formas_pago'];

    // 1. Verificar venta - CONSULTA CORREGIDA para obtener el total
    $venta = consultas::get_datos("
       SELECT 
    v.ven_cod, 
    v.cli_cod, 
    SUM(vd.total) AS total,
    v.nro_factura, 
    v.id_sucursal, 
    v.id_condicion_pago, 
    v.id_estado,
    c.cli_nombre 
FROM ventas v 
JOIN clientes c ON v.cli_cod = c.cli_cod
JOIN ventas_detalle vd ON v.ven_cod = vd.ven_cod 
        WHERE v.ven_cod = $ven_cod AND v.id_estado = 1
        GROUP BY  
    v.ven_cod, 
    v.cli_cod, 
    v.nro_factura, 
    v.id_sucursal, 
    v.id_condicion_pago, 
    v.id_estado,
    c.cli_nombre;

    ");

    if (!$venta) {
        echo json_encode(['success' => false, 'message' => 'Venta no encontrada o ya pagada']);
        exit;
    }

    $venta = $venta[0];
    $total_cobrado = 0;

    // Calcular total cobrado desde las formas de pago
    foreach ($formas_pago as $fp) {
        $total_cobrado += floatval($fp['monto']);
    }

    // Debug: Verificar valores
    error_log("Total venta: " . $venta['total']);
    error_log("Total cobrado: " . $total_cobrado);

    // Verificar que el total coincida (con tolerancia de 0.01 por decimales)
    if (abs($venta['total'] - $total_cobrado) > 0.01) {
        echo json_encode([
            'success' => false, 
            'message' => "El total cobrado no coincide con el total de la venta. " .
                        "Venta: " . $venta['total'] . " | Cobrado: " . $total_cobrado
        ]);
        exit;
    }

    // 2. Si es CONTADO, crear cuenta especial
    if ($venta['id_condicion_pago'] == 1) {
        $sql_cuenta = "
            INSERT INTO cuentas_cobrar (
                ven_cod, cli_cod, fecha_emision, fecha_vencimiento,
                monto, saldo, id_estado, id_sucursal, observaciones
            ) VALUES (
                {$venta['ven_cod']}, 
                {$venta['cli_cod']}, 
                CURRENT_DATE, 
                CURRENT_DATE,
                {$venta['total']}, 
                0,  -- Saldo CERO
                5,  -- Estado: Pagado
                {$venta['id_sucursal']},
                'Cuenta especial para contado - Factura: {$venta['nro_factura']}'
            ) RETURNING cta_cod
        ";

        $result_cuenta = consultas::get_datos($sql_cuenta);
        if (!$result_cuenta) {
            echo json_encode(['success' => false, 'message' => 'Error al crear cuenta especial para contado']);
            exit;
        }
        $cta_cod = $result_cuenta[0]['cta_cod'];
    } else {
        // Para CRÉDITO, obtener la cuenta existente
        $cuenta = consultas::get_datos("
            SELECT cta_cod FROM cuentas_cobrar 
            WHERE ven_cod = {$venta['ven_cod']} AND id_estado = 1 
            LIMIT 1
        ");
        if (!$cuenta) {
            echo json_encode(['success' => false, 'message' => 'No se encontró cuenta a cobrar para esta venta']);
            exit;
        }
        $cta_cod = $cuenta[0]['cta_cod'];
    }

    // 3. Insertar cobranza principal
    $sql_cobranza = "
        INSERT INTO cobranzas (
            cta_cod, fecha, monto, id_sucursal, usu_cod, observaciones
        ) VALUES (
            $cta_cod, 
            CURRENT_DATE, 
            {$venta['total']}, 
            {$venta['id_sucursal']}, 
            {$_SESSION['usu_cod']},
            'Cobro completo - Factura: {$venta['nro_factura']}'
        ) RETURNING cob_cod
    ";

    $result_cobranza = consultas::get_datos($sql_cobranza);
    if (!$result_cobranza) {
        echo json_encode(['success' => false, 'message' => 'Error al insertar en cobranzas']);
        exit;
    }
    $cob_cod = $result_cobranza[0]['cob_cod'];

    // 4. Insertar detalles de formas de pago
    foreach ($formas_pago as $fp) {
        $sql_detalle = "
            INSERT INTO cobranzas_detalle (
                cob_cod, id_forma_pago, monto, referencia
            ) VALUES (
                $cob_cod, 
                {$fp['id_forma']}, 
                {$fp['monto']},
                'Pago parcial - Factura: {$venta['nro_factura']}'
            )
        ";
        if (!consultas::ejecutar_sql($sql_detalle)) {
            echo json_encode(['success' => false, 'message' => 'Error al insertar detalle de cobranza']);
            exit;
        }
    }

    // 5. Actualizar estados
    // Actualizar venta a Pagado
    if (!consultas::ejecutar_sql("UPDATE ventas SET id_estado = 5 WHERE ven_cod = $ven_cod")) {
        echo json_encode(['success' => false, 'message' => 'Error al actualizar estado de venta']);
        exit;
    }
    
    // Para crédito, actualizar cuenta a cobrar
    if ($venta['id_condicion_pago'] != 1) {
        if (!consultas::ejecutar_sql("UPDATE cuentas_cobrar SET saldo = 0, id_estado = 5 WHERE cta_cod = $cta_cod")) {
            echo json_encode(['success' => false, 'message' => 'Error al actualizar cuenta a cobrar']);
            exit;
        }
    }

    echo json_encode([
        'success' => true, 
        'message' => "Cobro procesado exitosamente. Factura: {$venta['nro_factura']} - Total: {$venta['total']}"
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>