<?php
require 'clases/conexion.php';

if (isset($_GET['art_cod'])) {
    $art_cod = $_GET['art_cod'];
    $articulo = consultas::get_datos("SELECT art_preciov FROM articulo WHERE art_cod = $art_cod");
    
    if (!empty($articulo)) {
        echo json_encode(['precio' => $articulo[0]['art_preciov']]);
    } else {
        echo json_encode(['precio' => 0]);
    }
}
?>