<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="shortcut icon" type="image/x-icon" href="img/favicon.ico">
    <title>Crear Presupuesto desde Pedido</title>
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">

    <?php
    session_start();
    require 'menu/css_lte.ctp';
    ?>
</head>
<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <?php require 'menu/header_lte.ctp'; ?>
        <?php require 'menu/toolbar_lte.ctp'; ?>
        
        <div class="content-wrapper">
            <div class="content">
                <div class="row">
                    <div class="col-lg-12 col-sm-12 col-md-12 col-xs-12">
                        <div class="box box-primary">
                            <div class="box-header">
                                <i class="fa fa-calculator"></i>
                                <h3 class="box-title">Crear Presupuesto desde Pedido</h3>
                                <div class="box-tools">
                                    <a href="presupuestocliente_index.php" class="btn btn-primary btn-md" data-title="Volver" rel="tooltip">
                                        <i class="fa fa-arrow-left"></i>
                                    </a>
                                </div>
                            </div>
                            
                            <?php
                            $ped_cod = isset($_GET['vped_cod']) ? $_GET['vped_cod'] : 0;
                            
                            if ($ped_cod > 0) {
                                // Obtener datos del pedido
                                $pedido = consultas::get_datos("SELECT * FROM v_pedido_cliente_cabecera WHERE ped_cod = $ped_cod");
                                
                                if (!empty($pedido)) {
                                    $pedido = $pedido[0];
                                    $detalles_pedido = consultas::get_datos("SELECT * FROM v_detalle_pedido WHERE ped_cod = $ped_cod");
                            ?>
                            
                            <form action="presupuestocli_control.php" method="post" class="form-horizontal">
                                <input type="hidden" name="accion" value="1">
                                <input type="hidden" name="vpre_cod" value="0">
                                <input type="hidden" name="vped_cod" value="<?php echo $ped_cod; ?>">
                                <input type="hidden" name="vcli_cod" value="<?php echo $pedido['cli_cod']; ?>">
                                
                                <div class="box-body">
                                    <!-- Información del Pedido -->
                                    <div class="alert alert-info">
                                        <h4><i class="fa fa-shopping-cart"></i> Presupuestando Pedido N° <?php echo $pedido['ped_cod']; ?></h4>
                                        <p><strong>Cliente:</strong> <?php echo $pedido['cliente']; ?></p>
                                        <p><strong>Descripción:</strong> <?php echo $pedido['ped_descripcion']; ?></p>
                                        <p><strong>Fecha Pedido:</strong> <?php echo $pedido['ped_fecha']; ?></p>
                                    </div>
                                    
                                    <?php $fecha = consultas::get_datos("select current_date as pre_fechaemision");?>
                                    <div class="row">
                                        <div class="col-lg-4 col-md-4 col-sm-4 col-xs-12">
                                            <label>Fecha Presupuesto:</label>
                                            <input type="date" name="pre_fechaemision" class="form-control" 
                                                   value="<?php echo $fecha[0]['pre_fechaemision'];?>" readonly>
                                        </div>
                                        <div class="col-lg-4 col-md-4 col-sm-4 col-xs-12">
                                            <label>Sucursal:</label>
                                            <input type="text" class="form-control" value="<?php echo $_SESSION['sucursal']; ?>" readonly>
                                        </div>
                                        <div class="col-lg-4 col-md-4 col-sm-4 col-xs-12">
                                            <label>Empleado:</label>
                                            <input type="text" class="form-control" value="<?php echo $_SESSION['nombres']; ?>" readonly>
                                        </div>
                                    </div>
                                    
                                    <!-- Detalles del Presupuesto -->
                                    <div class="row">
                                        <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                                            <label>Detalles del Presupuesto:</label>
                                            <div class="table-responsive">
                                                <table class="table table-bordered">
                                                    <thead>
                                                        <tr>
                                                            <th>Artículo</th>
                                                            <th width="100">Cantidad</th>
                                                            <th width="150">Precio Unitario</th>
                                                            <th width="150">Subtotal</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php 
                                                        $total_presupuesto = 0;
                                                        if (!empty($detalles_pedido)) {
                                                            foreach ($detalles_pedido as $detalle) { 
                                                        ?>
                                                        <tr>
                                                            <td>
                                                               <?php echo $detalle['articulo'] . ' - ' . $detalle['medida'] . ' - ' . $detalle['tamano']; ?>
                                                                <?php if (!empty($detalle['ped_descripcion_detalle'])) { ?>
                                                                <br><small class="text-muted"><?php echo $detalle['ped_descripcion_detalle']; ?></small>
                                                                <?php } ?>
                                                                <input type="hidden" name="vart_cod[]" value="<?php echo $detalle['art_cod']; ?>">
                                                                <input type="hidden" name="vdep_cod[]" value="1">
                                                            </td>
                                                            <td class="text-center">
                                                                <?php echo $detalle['ped_cantidad']; ?>
                                                                <input type="hidden" name="vpre_cant[]" value="<?php echo $detalle['ped_cantidad']; ?>">
                                                            </td>
                                                            <!-- En la sección de precios unitarios, modificar el input: -->
<td>
    <input type="number" name="vpre_precio[]" class="form-control precio-unitario" 
           min="0" step="1000" required placeholder="Ingrese precio"
           oninput="calcularSubtotal(this)"
           data-art-cod="<?php echo $detalle['art_cod']; ?>">
</td>
                                                            <td class="subtotal text-right">0</td>
                                                        </tr>
                                                        <?php 
                                                            }
                                                        } else {
                                                            echo '<tr><td colspan="4" class="text-center">No hay artículos en el pedido</td></tr>';
                                                        }
                                                        ?>
                                                        <tr class="total" style="background-color: #f8f9fa;">
                                                            <td colspan="3" class="text-right"><strong>TOTAL PRESUPUESTO:</strong></td>
                                                            <td class="text-right"><strong id="totalPresupuesto">0</strong></td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="box-footer">
                                    <button type="submit" class="btn btn-success pull-right" data-title="Generar presupuesto" rel="tooltip">
                                        <i class="fa fa-calculator"></i> Generar Presupuesto
                                    </button>
                                    <a href="pedido_cliente_index.php" class="btn btn-default">
                                        <i class="fa fa-arrow-left"></i> Volver a Pedidos
                                    </a>
                                </div>
                            </form>
                            
                            <?php } else { ?>
                            <div class="alert alert-danger">
                                <i class="fa fa-exclamation-triangle"></i> No se encontró el pedido especificado.
                            </div>
                            <?php } ?>
                            
                            <?php } else { ?>
                            <div class="alert alert-warning">
                                <i class="fa fa-info-circle"></i> No se ha especificado un pedido para presupuestar.
                                <br><br>
                                <a href="pedido_cliente_index.php" class="btn btn-primary">
                                    <i class="fa fa-shopping-cart"></i> Ir a Pedidos
                                </a>
                            </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php require 'menu/footer_lte.ctp'; ?>
    </div>
    
    <?php require 'menu/js_lte.ctp'; ?>
    <script>
        // Cálculo automático de subtotales y total
        function calcularSubtotal(input) {
            const fila = input.closest('tr');
            const cantidad = parseInt(fila.querySelector('input[name="vpre_cant[]"]').value);
            const precio = parseFloat(input.value) || 0;
            const subtotal = cantidad * precio;
            
            fila.querySelector('.subtotal').textContent = subtotal.toLocaleString();
            calcularTotal();
        }
        
        function calcularTotal() {
            let totalGeneral = 0;
            const subtotales = document.querySelectorAll('.subtotal');
            
            subtotales.forEach(subtotal => {
                const valor = parseFloat(subtotal.textContent.replace(/\./g, '')) || 0;
                totalGeneral += valor;
            });
            
            document.getElementById('totalPresupuesto').textContent = totalGeneral.toLocaleString();
        }
        
        // Calcular al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            const precios = document.querySelectorAll('.precio-unitario');
            precios.forEach(precio => {
                calcularSubtotal(precio);
            });
        });
    </script>
    <script>
// Autocompletar precios al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    // Obtener precios automáticamente para cada artículo
    const preciosInputs = document.querySelectorAll('.precio-unitario');
    
    preciosInputs.forEach(input => {
        const artCod = input.getAttribute('data-art-cod');
        if (artCod) {
            // Hacer AJAX para obtener el precio del artículo
            fetch(`obtener_precio_articulo.php?art_cod=${artCod}`)
                .then(response => response.json())
                .then(data => {
                    if (data.precio) {
                        input.value = data.precio;
                        calcularSubtotal(input);
                    }
                })
                .catch(error => console.error('Error:', error));
        }
    });
});

// Función para obtener precio (alternativa sin AJAX)
function autocompletarPrecios() {
    // Podrías pasar los precios en un array PHP y asignarlos directamente
    <?php
    if (!empty($detalles_pedido)) {
        echo "const preciosArticulos = {";
        foreach ($detalles_pedido as $detalle) {
            $articulo_precio = consultas::get_datos("SELECT art_preciov FROM articulo WHERE art_cod = ".$detalle['art_cod']);
            $precio = $articulo_precio[0]['art_preciov'] ?? 0;
            echo $detalle['art_cod'] . ": " . $precio . ",";
        }
        echo "};";
    }
    ?>
    
    const preciosInputs = document.querySelectorAll('.precio-unitario');
    preciosInputs.forEach(input => {
        const artCod = input.getAttribute('data-art-cod');
        if (artCod && preciosArticulos[artCod]) {
            input.value = preciosArticulos[artCod];
            calcularSubtotal(input);
        }
    });
}
</script>
</body>
</html>