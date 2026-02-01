<?php
session_start();
require 'clases/conexion.php';

if ($_POST['accion'] == 'generar_pedido' && isset($_POST['ord_cod'])) {
    header('Content-Type: application/json');
    
    try {
        $ord_cod = (int)$_POST['ord_cod'];
        
        // 1. Obtener datos de la orden de producción
        $sql_orden = "SELECT op.ord_cod, op.equipo_id, op.id_sucursal, op.usu_cod 
                      FROM orden_produccion op 
                      WHERE op.ord_cod = $1";
        $result_orden = consultas::get_datos($sql_orden, [$ord_cod]);
        
        if (!$result_orden) {
            echo json_encode(['success' => false, 'message' => 'Orden de producción no encontrada']);
            exit;
        }
        
        $orden = $result_orden[0];
        
        // 2. Calcular materiales necesarios usando las fórmulas
        $sql_materiales = "
            SELECT 
                f.material_id,
                m.nombre_material,
                m.unidad_medida,
                SUM(f.cantidad * opd.ord_cant) as cantidad_base,
                SUM(f.cantidad * opd.ord_cant * (1 + f.desperdicio/100)) as cantidad_total,
                m.costo_unitario,
                string_agg(DISTINCT a.art_descri, ', ') as articulos
            FROM orden_produccion op
            JOIN orden_produccion_detalle opd ON op.ord_cod = opd.ord_cod
            JOIN articulo a ON opd.art_cod = a.art_cod
            JOIN formula f ON a.art_cod = f.art_cod
            JOIN material m ON f.material_id = m.material_id
            WHERE op.ord_cod = $1
            GROUP BY f.material_id, m.nombre_material, m.unidad_medida, m.costo_unitario
            ORDER BY m.nombre_material
        ";
        
        $materiales = consultas::get_datos($sql_materiales, [$ord_cod]);
        
        if (!$materiales) {
            echo json_encode(['success' => false, 'message' => 'No se encontraron fórmulas para los artículos de esta orden']);
            exit;
        }
        
        // 3. Crear el pedido de materia prima usando tu función PostgreSQL si existe
        // o crear directamente las inserciones
        $sql_insert_pedido = "
            INSERT INTO pedido_materia_prima 
            (ord_cod, equipo_id, sucursal, usu_cod, estado, fecha) 
            VALUES ($1, $2, $3, $4, 1, NOW()) 
            RETURNING pedido_id
        ";
        
        $result_pedido = consultas::get_datos($sql_insert_pedido, [
            $orden['ord_cod'],
            $orden['equipo_id'],
            $orden['id_sucursal'],
            $orden['usu_cod']
        ]);
        
        $pedido_id = $result_pedido[0]['pedido_id'];
        
        // 4. Insertar los detalles del pedido
        foreach ($materiales as $material) {
            $cantidad_final = ceil($material['cantidad_total']);
            
            $sql_insert_detalle = "
                INSERT INTO pedido_materia_detalle 
                (pedido_id, material_id, cantidad, dep_cod) 
                VALUES ($1, $2, $3, $4)
            ";
            
            consultas::get_datos($sql_insert_detalle, [
                $pedido_id,
                $material['material_id'],
                $cantidad_final,
                1 // Depósito principal
            ]);
        }
        
        echo json_encode([
            'success' => true, 
            'pedido_id' => $pedido_id,
            'message' => 'Se generaron ' . count($materiales) . ' materiales automáticamente'
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Parámetros inválidos']);
}
?>