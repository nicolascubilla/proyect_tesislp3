<?php
require 'clases/conexion.php';
session_start();

try {
    if ($_POST['accion'] == 1) {
        // Validar datos requeridos
        if (empty($_POST['vven_cod']) || empty($_POST['vcli_cod'])) {
            throw new Exception("Datos incompletos de la venta");
        }

        // Preparar arrays del detalle
        $art_cod_array = [];
        $cantidad_array = [];
        
        // Solo procesar productos seleccionados con cantidad > 0
        if (isset($_POST['seleccionar']) && is_array($_POST['seleccionar'])) {
            foreach ($_POST['seleccionar'] as $index) {
                $cantidad = intval($_POST['cantidad'][$index]);
                if ($cantidad > 0) {
                    $art_cod_array[] = intval($_POST['art_cod'][$index]);
                    $cantidad_array[] = $cantidad;
                }
            }
        }

        if (empty($art_cod_array)) {
            throw new Exception("Debe seleccionar al menos un producto para entregar");
        }

        // Construir arrays para PostgreSQL
        $art_cod = "'{" . implode(',', $art_cod_array) . "}'";
        $cantidad = "'{" . implode(',', $cantidad_array) . "}'";

        // Datos de cabecera
        $vven_cod = $_POST['vven_cod'];
        $vcli_cod = $_POST['vcli_cod'];
        $vfecha = $_POST['vfecha'];
        $vnro_remision = $_POST['vnro_remision'];
        $vobservaciones = pg_escape_string($_POST['vobservaciones']);
        $vdireccion_entrega = pg_escape_string($_POST['vdireccion_entrega']);
        $vfecha_entrega = $_POST['vfecha_entrega'];
        $vpersona_recibe = pg_escape_string($_POST['vpersona_recibe']);
        $vusu_cod = $_POST['vusu_cod'];
        $vid_sucursal = $_POST['vid_sucursal']; 
        

        
        $sql = "SELECT * FROM fn_insertar_nota_remision_venta(
            $vven_cod::integer,
            $vcli_cod::integer,
            '$vfecha'::timestamp,
            '$vnro_remision'::varchar,
            '$vobservaciones'::text,
            '$vdireccion_entrega'::text,
            '$vfecha_entrega'::timestamp,
            '$vpersona_recibe'::varchar,
            $vusu_cod::integer,
             $vid_sucursal::integer,
            $art_cod::integer[],
            $cantidad::integer[]
        ) AS resul";

        $resultado = consultas::get_datos($sql);

        if ($resultado && isset($resultado[0]['resul'])) {
            $rem_cod = $resultado[0]['resul'];
            $_SESSION['mensaje'] = "Nota de remisión #$rem_cod generada correctamente";
            $_SESSION['tipo_mensaje'] = "success";
            header("Location: nota_remision_venta.php?rem_cod=$rem_cod");
            exit;
        } else {
            throw new Exception("Error al generar la nota de remisión");
        }
    }
} catch (Exception $e) {
    $_SESSION['mensaje'] = "Error: " . $e->getMessage();
    $_SESSION['tipo_mensaje'] = "error";
    header("Location: nota_remision_venta.php");
    exit;
}
?>