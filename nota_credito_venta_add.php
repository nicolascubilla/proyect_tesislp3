<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Agregar Nota de Crédito de Venta</title>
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
                <div class="col-lg-12 col-md-12">
                    <div class="box box-primary">
                        <div class="box-header">
                            <i class="fa fa-plus"></i>
                            <h3 class="box-title">Agregar Nota de Crédito de Venta</h3>
                            <div class="box-tools">
                                <a href="nota_credito_ventas_index.php" class="btn btn-primary btn-md" data-title="Volver">
                                    <i class="fa fa-arrow-left"></i>
                                </a>
                            </div>
                        </div>

                        <form action="nota_credito_venta_control.php" method="post" class="form-horizontal">
                            <input type="hidden" name="accion" value="1">

                            <div class="box-body">
                                <!-- Fecha -->
                                <div class="form-group row">
                                    <label for="fecha" class="control-label col-sm-2">Fecha:</label>
                                    <div class="col-sm-4">
                                        <?php
                                        date_default_timezone_set('America/Asuncion');
                                        $fecha = consultas::get_datos("SELECT CURRENT_TIMESTAMP AS fecha_nc");
                                        $fecha_formateada = date('Y-m-d\TH:i', strtotime($fecha[0]['fecha_nc']));
                                        ?>
                                        <input type="datetime-local" name="fecha_visible" class="form-control"
                                               value="<?php echo $fecha_formateada; ?>" disabled>
                                        <input type="hidden" name="vfecha" value="<?php echo $fecha[0]['fecha_nc']; ?>">
                                    </div>
                                </div>

                                <!-- Usuario -->
                                <div class="form-group row">
                                    <label class="control-label col-sm-2">Usuario:</label>
                                    <div class="col-sm-4">
                                        <input type="text" class="form-control" value="<?php echo $_SESSION['usu_nick']; ?>" disabled>
                                        <input type="hidden" name="vusu_cod" value="<?php echo $_SESSION['usu_cod']; ?>">
                                    </div>
                                </div>
<!-- Después del campo usuario -->
<input type="hidden" name="vid_sucursal" value="<?php echo $_SESSION['id_sucursal']; ?>">
                                                            <!-- Seleccionar Venta -->
                            <div class="form-group row">
                                <label class="control-label col-sm-2">Venta:</label>
                                <div class="col-sm-8">
                                    <?php
                                    $ventas = consultas::get_datos("SELECT ven_cod, cliente, nro_comprobante 
                                                                    FROM v_ventas 
                                                                    ORDER BY ven_cod DESC");
                                    ?>
                                    <select class="form-control select2" id="venta_select" name="vven_cod" required>
                                        <option value="">Seleccione una venta</option>
                                        <?php foreach ($ventas as $v) { ?>
                                            <option value="<?php echo $v['ven_cod']; ?>">
                                                <?php echo "N°: ".$v['nro_comprobante']." - Cliente: ".$v['cliente']; ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Cliente (readonly) -->
                            <div class="form-group row">
                                <label class="control-label col-sm-2">Cliente:</label>
                                <div class="col-sm-6">
                                    <input type="text" id="cliente_nombre" class="form-control" disabled>
                                    <input type="hidden" name="vcli_cod" id="cliente_id">
                                </div>
                            </div>

                            <!-- Tipo Comprobante -->
                            <div class="form-group row">
                                <label class="control-label col-sm-2">Tipo Comprobante:</label>
                                <div class="col-sm-4">
                                    <input type="text" id="tipo_comprobante" class="form-control" disabled>
                                    <input type="hidden" name="vid_tipo_comprobante" id="tipo_comprobante_id">
                                </div>
                            </div>

                            <!-- Nro Comprobante -->
                            <div class="form-group row">
                                <label class="control-label col-sm-2">N° Comprobante:</label>
                                <div class="col-sm-4">
                                    <input type="text" id="nro_comprobante" class="form-control" disabled>
                                    <input type="hidden" name="vnro_comprobante" id="nro_comprobante_hidden">
                                </div>
                            </div>


                                <!-- Motivo -->
                                <div class="form-group row">
                                    <label class="control-label col-sm-2">Motivo:</label>
                                    <div class="col-sm-8">
                                        <textarea name="vmotivo" class="form-control" rows="2" required></textarea>
                                    </div>
                                </div>

                                <!-- Detalle -->
                                <div class="form-group row">
                                    <div class="col-lg-12">
                                        <h4>Detalle de Artículos</h4>
                                        <table class="table table-bordered">
                                            <thead>
                                            <tr>
                                                <th style="width: 10%">Código</th>
                                                <th style="width: 40%">Descripción</th>
                                                <th style="width: 15%">Cantidad</th>
                                                <th style="width: 15%">Precio Unitario</th>
                                                <th style="width: 10%">Subtotal</th>
                                                <th style="width: 10%">IVA</th>
                                                <th style="width: 10%">Total</th>
                                            </tr>
                                            </thead>
                                            <tbody id="detalle_nc">
                                            <tr>
                                                <td colspan="7">Seleccione artículos para la nota de crédito.</td>
                                            </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Totales -->
                                <div class="form-group row">
                                    <label class="control-label col-sm-8 text-right">Subtotal:</label>
                                    <div class="col-sm-4">
                                        <input type="text" name="vsubtotal" class="form-control" disabled>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="control-label col-sm-8 text-right">IVA:</label>
                                    <div class="col-sm-4">
                                        <input type="text" name="viva" class="form-control" disabled>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="control-label col-sm-8 text-right">Total:</label>
                                    <div class="col-sm-4">
                                        <input type="text" name="vtotal" class="form-control" disabled>
                                    </div>
                                </div>

                            </div>
                            <div class="box-footer">
                                <button type="submit" class="btn btn-primary pull-right">
                                    <i class="fa fa-floppy-o"></i> Registrar
                                </button>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<?php require 'menu/footer_lte.ctp'; ?>
<?php require 'menu/js_lte.ctp'; ?>
<script>
$(document).ready(function () {
    $('.select2').select2();

    $("#venta_select").change(function () {
        let ven_cod = $(this).val();
        if (ven_cod) {
            $.ajax({
                url: "get_venta_detalle.php",
                type: "POST",
                data: { ven_cod: ven_cod },
                dataType: "json",
                success: function (data) {
                    // Cargar cabecera
                    $("#cliente_nombre").val(data.cliente);
                    $("#cliente_id").val(data.cli_cod);
                    $("#tipo_comprobante").val(data.tipo_comprobante);
                    $("#tipo_comprobante_id").val(data.id_tipo_comprobante);
                    $("#nro_comprobante").val(data.nro_comprobante);
                    $("#nro_comprobante_hidden").val(data.nro_comprobante);

                    // Cargar detalle
                    let filas = "";
                    $.each(data.detalle, function (i, item) {
                        filas += "<tr>" +
                            "<td>" + item.art_cod + 
                                "<input type='hidden' name='art_cod[]' value='" + item.art_cod + "'>" +
                            "</td>" +
                            "<td>" + item.descripcion + 
                                "<input type='hidden' name='descripcion[]' value='" + item.descripcion + "'>" +
                            "</td>" +
                            "<td>" +
                                "<input type='number' name='cantidad[]' value='0' min='0' max='" + item.cantidad + "' class='form-control cantidad-nc' data-precio='" + item.precio_unitario + "' data-index='" + i + "'>" +
                                "<input type='hidden' name='cantidad_maxima[]' value='" + item.cantidad + "'>" +
                            "</td>" +
                            "<td>" + 
                                "<span class='precio-unitario'>" + item.precio_unitario + "</span>" +
                                "<input type='hidden' name='precio_unitario[]' value='" + item.precio_unitario + "'>" +
                            "</td>" +
                            "<td>" +
                                "<span class='subtotal'>0.00</span>" +
                                "<input type='hidden' name='subtotal_detalle[]' value='0'>" +
                            "</td>" +
                            "<td>" +
                                "<span class='iva'>0.00</span>" +
                                "<input type='hidden' name='iva_detalle[]' value='0'>" +
                            "</td>" +
                            "<td>" +
                                "<span class='total'>0.00</span>" +
                                "<input type='hidden' name='total_detalle[]' value='0'>" +
                            "</td>" +
                        "</tr>";
                    });

                    $("#detalle_nc").html(filas);
                    
                    // Reiniciar totales
                    $("input[name=vsubtotal]").val('0.00');
                    $("input[name=viva]").val('0.00');
                    $("input[name=vtotal]").val('0.00');
                }
            });
        } else {
            // Limpiar formulario si no hay venta seleccionada
            $("#cliente_nombre").val('');
            $("#cliente_id").val('');
            $("#tipo_comprobante").val('');
            $("#tipo_comprobante_id").val('');
            $("#nro_comprobante").val('');
            $("#nro_comprobante_hidden").val('');
            $("#detalle_nc").html('<tr><td colspan="7">Seleccione artículos para la nota de crédito.</td></tr>');
            $("input[name=vsubtotal]").val('');
            $("input[name=viva]").val('');
            $("input[name=vtotal]").val('');
        }
    });

    // Evento para calcular montos cuando cambia la cantidad
    $(document).on("input", ".cantidad-nc", function () {
        calcularMontosFila($(this));
        calcularTotalesGenerales();
    });
});

function calcularMontosFila(input) {
    let fila = input.closest("tr");
    let cantidad = parseFloat(input.val()) || 0;
    let cantidadMaxima = parseFloat(input.siblings("input[name='cantidad_maxima[]']").val()) || 0;
    let precio = parseFloat(input.data('precio')) || 0;
    
    // Validar que no exceda la cantidad máxima
    if (cantidad > cantidadMaxima) {
        input.val(cantidadMaxima);
        cantidad = cantidadMaxima;
        alert("La cantidad no puede ser mayor a " + cantidadMaxima);
    }
    
    // Calcular montos (ajusta el porcentaje de IVA según tu país)
    let subtotal = cantidad * precio;
    let iva = subtotal * 0.10; // ⚠️ Cambia al porcentaje correcto (10% ejemplo)
    let total = subtotal + iva;
    
    // Actualizar valores visibles
    fila.find(".subtotal").text(subtotal.toFixed(2));
    fila.find(".iva").text(iva.toFixed(2));
    fila.find(".total").text(total.toFixed(2));
    
    // Actualizar hidden inputs
    fila.find("input[name='subtotal_detalle[]']").val(subtotal.toFixed(2));
    fila.find("input[name='iva_detalle[]']").val(iva.toFixed(2));
    fila.find("input[name='total_detalle[]']").val(total.toFixed(2));
}

function calcularTotalesGenerales() {
    let sumSubtotal = 0, sumIva = 0, sumTotal = 0;
    
    $("input[name='subtotal_detalle[]']").each(function () {
        sumSubtotal += parseFloat($(this).val()) || 0;
    });
    
    $("input[name='iva_detalle[]']").each(function () {
        sumIva += parseFloat($(this).val()) || 0;
    });
    
    $("input[name='total_detalle[]']").each(function () {
        sumTotal += parseFloat($(this).val()) || 0;
    });
    
    $("input[name=vsubtotal]").val(sumSubtotal.toFixed(2));
    $("input[name=viva]").val(sumIva.toFixed(2));
    $("input[name=vtotal]").val(sumTotal.toFixed(2));
}
</script>

</body>
</html>
