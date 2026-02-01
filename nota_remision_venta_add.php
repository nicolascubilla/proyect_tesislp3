<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Agregar Nota de Remisión - Carpintería</title>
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
                            <i class="fa fa-truck"></i>
                            <h3 class="box-title">Agregar Nota de Remisión</h3>
                            <div class="box-tools">
                                <a href="nota_remision_venta.php" class="btn btn-primary btn-md">
                                    <i class="fa fa-arrow-left"></i> Volver
                                </a>
                            </div>
                        </div>

                        <form action="nota_remision_venta_control.php" method="post" class="form-horizontal" id="formRemision">
                            <input type="hidden" name="accion" value="1">

                            <div class="box-body">
                                <!-- Fecha y Número -->
                                <div class="form-group row">
                                    <label class="control-label col-sm-2">Fecha:</label>
                                    <div class="col-sm-4">
                                        <?php
                                        date_default_timezone_set('America/Asuncion');
                                        $fecha = consultas::get_datos("SELECT CURRENT_TIMESTAMP AS fecha_actual");
                                        $fecha_formateada = date('Y-m-d\TH:i', strtotime($fecha[0]['fecha_actual']));
                                        ?>
                                        <input type="datetime-local" name="fecha_visible" class="form-control" value="<?php echo $fecha_formateada; ?>" disabled>
                                        <input type="hidden" name="vfecha" value="<?php echo $fecha[0]['fecha_actual']; ?>">
                                    </div>
                                    
                                    <label class="control-label col-sm-2">N° Remisión:</label>
                                    <div class="col-sm-4">
                                        <?php
                                        $ultimo_numero = consultas::get_datos("SELECT COALESCE(MAX(CAST(SUBSTRING(nro_remision FROM 3) AS INTEGER)), 0) + 1 AS siguiente FROM nota_remision_venta WHERE nro_remision LIKE 'RM-%'");
                                        $nro_remision = "RM-" . str_pad($ultimo_numero[0]['siguiente'], 6, '0', STR_PAD_LEFT);
                                        ?>
                                        <input type="text" name="vnro_remision" class="form-control" value="<?php echo $nro_remision; ?>" readonly>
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

                                <!-- Seleccionar Venta -->
                                <div class="form-group row">
                                    <label class="control-label col-sm-2">Venta/Proyecto:</label>
                                    <div class="col-sm-8">
                                        <?php
                                        $ventas = consultas::get_datos("SELECT v.ven_cod, 
                                                                               (c.cli_nombre||' '||c.cli_apellido) as cliente,
                                                                               v.nro_comprobante
                                                                             ---  v.total
                                                                        FROM ventas v 
                                                                        JOIN clientes c ON v.cli_cod = c.cli_cod
                                                                       --- WHERE v.id_estado = 2 -- Ventas confirmadas
                                                                        ORDER BY v.ven_cod DESC");
                                        ?>
                                        <select class="form-control select2" id="venta_select" name="vven_cod" required>
                                            <option value="">Seleccione un proyecto/venta</option>
                                            <?php foreach ($ventas as $v) { ?>
                                                <option value="<?php echo $v['ven_cod']; ?>">
                                        <?php echo "Proyecto #".$v['ven_cod']." - Cliente: ".$v['cliente']; ?>

                                                </option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- Información del Cliente -->
                                <div class="form-group row">
                                    <label class="control-label col-sm-2">Cliente:</label>
                                    <div class="col-sm-4">
                                        <input type="text" id="cliente_nombre" class="form-control" readonly>
                                        <input type="hidden" name="vcli_cod" id="cliente_id">
                                    </div>
                                    
                                    <label class="control-label col-sm-2">Teléfono:</label>
                                    <div class="col-sm-4">
                                        <input type="text" id="cliente_telefono" class="form-control" readonly>
                                    </div>
                                </div>

                                <!-- Dirección de Entrega -->
                                <div class="form-group row">
                                    <label class="control-label col-sm-2">Dirección Entrega:</label>
                                    <div class="col-sm-10">
                                        <textarea name="vdireccion_entrega" class="form-control" rows="2" placeholder="Dirección donde se realizará la entrega..." required></textarea>
                                    </div>
                                </div>

                                <!-- Fecha de Entrega -->
                                <div class="form-group row">
                                    <label class="control-label col-sm-2">Fecha Entrega:</label>
                                    <div class="col-sm-4">
                                        <input type="datetime-local" name="vfecha_entrega" class="form-control" required>
                                    </div>
                                </div>
                                <div class="form-group row">
                                <label for="sucursal" class="control-label col-lg-2 col-md-2 col-sm-2">Sucursal:</label>
                                <div class="col-lg-3 col-md-4 col-sm-4">
                                    <!-- Este campo ya no es necesario porque el valor se envía por el campo oculto -->
                                    <input type="text" id="sucursal" name="vid_sucursal" class="form-control" value="<?php echo $_SESSION['sucursal']; ?>" disabled>
                                </div>
                                <input type="hidden" name="vid_sucursal" value="<?php echo $_SESSION['id_sucursal']; ?>">
                            </div>


                                <!-- Detalle de Artículos a Entregar -->
                                <div class="form-group row">
                                    <div class="col-lg-12">
                                        <h4>
                                            <i class="fa fa-cubes"></i> Productos a Entregar
                                            <small class="text-muted">Seleccione los productos que se entregarán en esta remisión</small>
                                        </h4>
                                        <table class="table table-bordered table-striped">
                                            <thead>
                                                <tr class="bg-primary">
                                                    <th width="5%"><input type="checkbox" id="selectAll"></th>
                                                    <th width="10%">Código</th>
                                                    <th width="35%">Descripción del Mueble/Producto</th>
                                                    <th width="15%">Cantidad Pedida</th>
                                                    <th width="15%">Ya Entregado</th>
                                                    <th width="10%">Por Entregar</th>
                                                    <th width="10%">Cantidad a Entregar</th>
                                                </tr>
                                            </thead>
                                            <tbody id="detalle_remision">
                                                <tr>
                                                    <td colspan="7" class="text-center text-muted">
                                                        Seleccione una venta/proyecto para cargar los productos
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Observaciones -->
                                <div class="form-group row">
                                    <label class="control-label col-sm-2">Observaciones:</label>
                                    <div class="col-sm-10">
                                        <textarea name="vobservaciones" class="form-control" rows="3" placeholder="Detalles específicos de la entrega, estado de los productos, etc..."></textarea>
                                    </div>
                                </div>

                                <!-- Persona que Recibe -->
                                <div class="form-group row">
                                    <label class="control-label col-sm-2">Persona que Recibe:</label>
                                    <div class="col-sm-6">
                                        <input type="text" name="vpersona_recibe" class="form-control" placeholder="Nombre de la persona que recibirá la mercadería" required>
                                    </div>
                                </div>

                            </div>
                            <div class="box-footer">
                                <button type="submit" class="btn btn-success btn-lg pull-right">
                                    <i class="fa fa-check-circle"></i> Generar Nota de Remisión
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
                url: "get_venta_detalle_remision.php",
                type: "POST",
                data: { ven_cod: ven_cod },
                dataType: "json",
                success: function (data) {
                    // Cargar información del cliente
                    $("#cliente_nombre").val(data.cliente);
                    $("#cliente_id").val(data.cli_cod);
                    $("#cliente_telefono").val(data.telefono);

                    // Cargar detalle de productos
                    let filas = "";
                    $.each(data.detalle, function (i, item) {
                        let por_entregar = item.cantidad_pedida - item.cantidad_entregada;
                        
                        filas += "<tr>" +
                            "<td><input type='checkbox' name='seleccionar[]' value='" + i + "' class='seleccion-producto'></td>" +
                            "<td>" + item.art_cod + 
                                "<input type='hidden' name='art_cod[]' value='" + item.art_cod + "'>" +
                            "</td>" +
                            "<td>" + 
                                "<strong>" + item.descripcion + "</strong>" +
                                "<input type='hidden' name='descripcion[]' value='" + item.descripcion + "'>" +
                                "<br><small class='text-muted'>" + (item.observaciones || 'Sin observaciones') + "</small>" +
                            "</td>" +
                            "<td class='text-center'>" + item.cantidad_pedida + "</td>" +
                            "<td class='text-center text-success'>" + item.cantidad_entregada + "</td>" +
                            "<td class='text-center text-warning'><strong>" + por_entregar + "</strong></td>" +
                            "<td>" +
                                "<input type='number' name='cantidad[]' value='0' min='0' max='" + por_entregar + "' class='form-control cantidad-remision' data-max='" + por_entregar + "' disabled>" +
                            "</td>" +
                        "</tr>";
                    });

                    $("#detalle_remision").html(filas);
                }
            });
        } else {
            // Limpiar formulario
            $("#cliente_nombre").val('');
            $("#cliente_id").val('');
            $("#cliente_telefono").val('');
            $("#detalle_remision").html('<tr><td colspan="7" class="text-center text-muted">Seleccione una venta/proyecto para cargar los productos</td></tr>');
        }
    });

    // Seleccionar/deseleccionar todos
    $(document).on("change", "#selectAll", function () {
        $(".seleccion-producto").prop('checked', this.checked);
        $(".seleccion-producto").trigger('change');
    });

    // Habilitar/deshabilitar campo cantidad según selección
    $(document).on("change", ".seleccion-producto", function () {
        let fila = $(this).closest("tr");
        let cantidadInput = fila.find(".cantidad-remision");
        
        if ($(this).is(":checked")) {
            cantidadInput.prop('disabled', false);
            cantidadInput.val(1); // Valor por defecto
        } else {
            cantidadInput.prop('disabled', true);
            cantidadInput.val(0);
        }
    });

    // Validar cantidad máxima
    $(document).on("input", ".cantidad-remision", function () {
        let max = parseInt($(this).data('max'));
        let valor = parseInt($(this).val()) || 0;
        
        if (valor > max) {
            $(this).val(max);
            alert("No puede entregar más de " + max + " unidades de este producto");
        }
        
        if (valor < 0) {
            $(this).val(0);
        }
    });
});
</script>
</body>
</html>