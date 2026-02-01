<?php
require 'clases/conexion.php';

$ord_cod = $_POST['ord_cod']; 

if ($ord_cod) {
    $cabecera = consultas::get_datos("SELECT equipo_id, nombre_equipo FROM v_listar_orden_pendientes WHERE ord_cod = $ord_cod LIMIT 1");
    $detalles = consultas::get_datos("SELECT art_cod, art_descri, medida, tamano, ord_cant FROM v_listar_orden_pendientes WHERE ord_cod = $ord_cod");

    // OBTENER MATERIALES AUTOMÁTICAMENTE DE LAS FÓRMULAS
    $materiales_automaticos = consultas::get_datos("
        SELECT DISTINCT 
            m.material_id,
            m.nombre_material,
            m.unidad_medida,
            SUM(f.cantidad * od.ord_cant) as cantidad_total,
            SUM(f.cantidad * od.ord_cant * (1 + f.desperdicio/100)) as cantidad_con_desperdicio
        FROM orden_produccion_detalle od
        JOIN formula f ON od.art_cod = f.art_cod
        JOIN material m ON f.material_id = m.material_id
        WHERE od.ord_cod = $ord_cod
        GROUP BY m.material_id, m.nombre_material, m.unidad_medida
        ORDER BY m.nombre_material
    ");

    if ($cabecera) {
        // Preparar la respuesta
        $response = [
            'vequipo_id' => $cabecera[0]['equipo_id'] ?? '',
            'nombre_equipo' => $cabecera[0]['nombre_equipo'] ?? '',
            'detalles' => $detalles, // Detalles de los artículos
            'materiales_automaticos' => $materiales_automaticos // Materiales calculados automáticamente
        ];
    } else {
        $response = [
            'vequipo_id' => '',
            'nombre_equipo' => '',
            'detalles' => [],
            'materiales_automaticos' => []
        ];
    }
} else {
    $response = [
        'vequipo_id' => '',
        'nombre_equipo' => '',
        'detalles' => [],
        'materiales_automaticos' => []
    ];
}

// Configurar el encabezado para JSON
header('Content-Type: application/json');
echo json_encode($response);
?>