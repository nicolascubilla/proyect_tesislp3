<?php
require 'clases/conexion.php';
session_start();

try {
    $ven_cod = $_POST['ven_cod'];

    // 1. Verificar que la venta existe y es contado pendiente
    $venta = consultas::get_datos("
         SELECT v.ven_cod, v.cli_cod, vd.total, v.nro_factura, 
               v.id_sucursal, v.id_condicion_pago, v.id_estado
        FROM ventas v 
   join ventas_detalle vd on v.ven_cod = vd.ven_cod 
        WHERE v.ven_cod = $ven_cod 
          AND v.id_condicion_pago = 1  -- Contado
          AND v.id_estado = 1          -- Pendiente
    ");

    if (!$venta) {
        echo json_encode([
            'success' => false, 
            'message' => 'Venta no encontrada, no es contado o ya fue pagada'
        ]);
        exit;
    }

    $venta = $venta[0];

    // 2. Para contado: crear una cuenta a cobrar especial con saldo CERO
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
            0,  -- Saldo CERO desde el inicio
            5,  -- Estado: Pagado
            {$venta['id_sucursal']},
            'Cuenta especial para contado - Factura: {$venta['nro_factura']}'
        ) RETURNING cta_cod
    ";

    $result_cuenta = consultas::get_datos($sql_cuenta);
    
    if (!$result_cuenta) {
        echo json_encode([
            'success' => false, 
            'message' => 'Error al crear cuenta especial para contado'
        ]);
        exit;
    }

    $cta_cod = $result_cuenta[0]['cta_cod'];

    // 3. Insertar en cobranzas usando tu estructura real
    $sql_cobranza = "
        INSERT INTO cobranzas (
            cta_cod, fecha, monto, id_sucursal, usu_cod, observaciones
        ) VALUES (
            $cta_cod,
            CURRENT_DATE,
            {$venta['total']},
            {$venta['id_sucursal']},
            {$_SESSION['usu_cod']},
            'Cobro contado automático - Factura: {$venta['nro_factura']}'
        ) RETURNING cob_cod
    ";

    $result_cobranza = consultas::get_datos($sql_cobranza);

    if ($result_cobranza) {
        $cob_cod = $result_cobranza[0]['cob_cod'];
        
        // 4. Insertar en cobranzas_detalle (forma de pago: Efectivo = 1)
        $sql_detalle = "
            INSERT INTO cobranzas_detalle (
                cob_cod, id_forma_pago, monto, referencia
            ) VALUES (
                $cob_cod,
                1,  -- Efectivo (ajusta según tu tabla formas_pago)
                {$venta['total']},
                'Pago contado - Factura: {$venta['nro_factura']}'
            )
        ";

        if (consultas::ejecutar_sql($sql_detalle)) {
            // 5. Actualizar venta a Pagado
            consultas::ejecutar_sql("
                UPDATE ventas 
                SET id_estado = 5 
                WHERE ven_cod = {$venta['ven_cod']}
            ");

            echo json_encode([
                'success' => true, 
                'message' => 'Cobro de contado procesado exitosamente. Factura: ' . $venta['nro_factura']
            ]);
        } else {
            echo json_encode([
                'success' => false, 
                'message' => 'Error al insertar detalle de cobranza'
            ]);
        }
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Error al insertar en cobranzas'
        ]);
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>