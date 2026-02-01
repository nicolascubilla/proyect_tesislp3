<?php
$ord_cod = $_GET['ord_cod'];
?>
<div class="alert alert-success">
    <h4>¡Orden de Producción creada exitosamente!</h4>
    <p>Número de Orden: <strong><?php echo $ord_cod; ?></strong></p>
    
    <div class="btn-group">
        <a href="orden_produccion_index.php" class="btn btn-default">
            <i class="fa fa-list"></i> Ver todas las órdenes
        </a>
        <button onclick="generarPedidoMateriaPrima(<?php echo $ord_cod; ?>)" class="btn btn-primary">
            <i class="fa fa-cube"></i> Generar Pedido de Materia Prima
        </button>
        <a href="orden_produccion_edit.php?ord_cod=<?php echo $ord_cod; ?>" class="btn btn-info">
            <i class="fa fa-edit"></i> Editar Orden
        </a>
    </div>
</div>