<?php
require 'clases/conexion.php';

$pre_cod = $_POST['pre_cod']; 

if ($pre_cod) {
    
    $detalles = consultas::get_datos("SELECT art_cod, art_descri, medida, tamano, pre_cant FROM v_presupuestos_pendientes WHERE pre_cod = $pre_cod");

    if ($detalles) {
        foreach ($detalles as $detalle) { 
            // Obtener fórmulas del artículo
            $formulas = consultas::get_datos("
                SELECT m.nombre_material, f.cantidad, m.unidad_medida 
                FROM formula f 
                JOIN material m ON f.material_id = m.material_id 
                WHERE f.art_cod = ".$detalle['art_cod']."
            ");
            ?>
            <tr>
                <td>
                    <input type="hidden" name="vart_cod[]" value="<?php echo $detalle['art_cod']; ?>">
                   <strong>
                <?php echo $detalle['art_descri'] . ' - ' . $detalle['medida'] . ' - ' . $detalle['tamano']; ?>
            </strong>

                    
                    <?php if ($formulas): ?>
                        <br>
                        <small class="text-muted">
                            <?php foreach ($formulas as $formula): ?>
                                • <?php echo $formula['nombre_material']; ?>: 
                                <?php echo $formula['cantidad']; ?> 
                                <?php echo $formula['unidad_medida']; ?><br>
                            <?php endforeach; ?>
                        </small>
                    <?php endif; ?>
                </td>
                
                <td>
                    <input type="hidden" name="vord_cant[]" value="<?php echo $detalle['pre_cant']; ?>">
                    <?php echo $detalle['pre_cant']; ?> unidades
                </td>
            </tr>
        <?php }
    } else { ?>
        <tr>
            <td colspan="2">No se encontraron detalles.</td>
        </tr>
    <?php }
} else { ?>
    <tr>
        <td colspan="2">Seleccione un presupuesto.</td>
    </tr>
<?php }