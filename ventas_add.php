<?php session_start(); ?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Venta</title>
    <?php require 'menu/css_lte.ctp'; ?>
    
    <style>
    .form-card {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        padding: 25px;
        margin-bottom: 30px;
    }

    .section-title {
        color: #3c8dbc;
        border-bottom: 2px solid #f4f4f4;
        padding-bottom: 10px;
        margin-bottom: 20px;
        font-weight: 600;
    }

    .table-detalle th {
        background-color: #f8f9fa;
    }

    .totales-venta {
        font-weight: bold;
        background-color: #f8f9fa;
    }

    .select2-container--default .select2-selection--single {
        height: 34px;
        padding: 3px;
    }
    
    .is-valid {
        border-color: #28a745 !important;
    }
    
    .is-invalid {
        border-color: #dc3545 !important;
    }
    </style>
</head>

<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <?php require 'menu/header_lte.ctp'; ?>
        <?php require 'menu/toolbar_lte.ctp'; ?>
        <?php

$clientes = consultas::get_datos("SELECT cli_cod, cli_nombre FROM clientes");
$articulos = consultas::get_datos("SELECT a.art_cod, a.art_descri, a.art_preciov, 
       t.tipo_porcen as iva_porcentaje
FROM articulo a
JOIN tipo_impuesto t ON a.tipo_cod = t.tipo_cod
ORDER BY a.art_descri");
?>
        <input type="hidden" class="iva-porcentaje" value="${iva}">

        <div class="content-wrapper">
            <section class="content">
                <div class="row">
                    <div class="col-md-12">
                        <div class="box box-primary">
                            <div class="box-header with-border">
                                <h3 class="box-title">Datos de la Venta</h3>
                                <div class="box-tools">
                                    <a href="ventas_index.php" class="btn btn-primary btn-md" data-title="Volver" rel="tooltip">
                                        <i class="fa fa-arrow-left"></i> Volver
                                    </a>
                                </div>
                            </div>

                            <form id="ventaForm" action="venta_guardar.php" method="post">
                                <input type="hidden" name="accion" value="1">
                                <div class="box-body">
                                    <!-- Campos ocultos necesarios -->
                                    <input type="hidden" name="vemp_cod" value="<?= $_SESSION['emp_cod'] ?>">
                                    <input type="hidden" name="vid_sucursal" value="<?= $_SESSION['id_sucursal'] ?>">
                                    <input type="hidden" name="vusu_cod" value="<?= $_SESSION['usu_cod'] ?>">
                                    <input type="hidden" name="vid_estado" value="1">

                                    <!-- Cabecera de Venta -->
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Cliente *</label>
                                               <select name="vcli_cod_display" id="cli_cod" class="form-control" required>
    <option value="">Seleccione cliente</option>
    <?php foreach($clientes as $c): ?>
    <option value="<?= $c['cli_cod'] ?>"><?= $c['cli_nombre']  ?></option>
    <?php endforeach; ?>
</select>
<!-- Hidden input real que se enviará -->
<input type="hidden" name="vcli_cod" id="vcli_cod_hidden">
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Control de Producción *</label>
                                                <select name="vcontrol_id" id="control_id" class="form-control select2" required>
                                                    <option value="">Seleccione control</option>
                                                    <?php 
                                                    $controles = consultas::get_datos("
                                                        SELECT  co.control_id, p.pre_cod, c.cli_cod,  c.cli_nombre
                                                        FROM presupuesto_produccion p
                                                        JOIN clientes c ON c.cli_cod = p.cli_cod
                                                        JOIN orden_produccion o ON p.pre_cod = o.pre_cod 
                                                        JOIN pedido_materia_prima pe ON o.ord_cod = pe.ord_cod
                                                        JOIN control_produccion co ON pe.pedido_id = co.pedido_id
                                                        JOIN control_calidad coc ON co.control_id = coc.control_id 
                                                        WHERE co.id_estado = 3 AND coc.aprobado = 't'
                                                    ");
                                                    foreach($controles as $ctrl): ?>
                                                    <option value="<?= $ctrl['control_id'] ?>" data-cli="<?= $ctrl['cli_cod'] ?>">
                                                        Control #<?= $ctrl['control_id'] ?> - Cliente: <?= $ctrl['cli_nombre'] ?>
                                                    </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Fecha *</label>
                                                <input type="datetime-local" name="vven_fecha" class="form-control" required>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-4">
                                            <label for="id_tipo_comprobante" class="control-label">Tipo Comprobante *</label>
                                            <select class="form-control select2" name="vid_tipo_comprobante" id="id_tipo_comprobante" required>
                                                <option value="">Seleccione un tipo comprobante</option>
                                                <?php 
                                                $tipos = consultas::get_datos("select * from tipos_comprobante where activo = 't'");
                                                foreach ($tipos as $tipo) { ?>
                                                <option value="<?= $tipo['id_tipo'] ?>" data-letra="<?= $tipo['letra'] ?>">
                                                    <?= $tipo['descripcion'] ?>
                                                </option>
                                                <?php } ?>
                                            </select>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>N° Comprobante</label>
                                                <input type="text" name="vnro_comprobante" class="form-control" readonly>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Fecha Vencimiento *</label>
                                                <input type="datetime-local" name="vven_fecha_vencimiento" class="form-control" required>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>N° Timbrado Timbrado*</label>
                                                <input type="text" name="vnro_timbrado" class="form-control" maxlength="8" required 
                                                       placeholder="Ej: 12345678" pattern="[0-9]{8}" title="8 dígitos numéricos">
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>N° Factura *</label>
                                                <input type="text" name="vnro_factura" class="form-control" maxlength="15" required
                                                       placeholder="Número de factura">
                                            </div>
                                        </div>
                                        
                                        
                                    </div>

                                    <!-- Detalle de Venta -->
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="table-responsive">
                                                <table id="detalleVenta" class="table table-bordered table-hover table-detalle">
                                                    <thead>
                                                        <tr>
                                                            <th width="45%">Artículo *</th>
                                                            <th width="15%">Cantidad *</th>
                                                            <th width="15%">P. Unitario *</th>
                                                            <th width="15%">Descuento %</th>
                                                            <th width="10%">Subtotal</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <!-- Filas dinámicas se agregarán aquí -->
                                                    </tbody>
                                                    <tfoot>
                                                        <tr class="totales-venta">
                                                            <td colspan="4" class="text-right"><strong>SUBTOTAL:</strong></td>
                                                            <td><input type="text" name="vsubtotal" class="form-control text-right" readonly></td>
                                                        </tr>
                                                        <tr class="totales-venta">
                                                            <td colspan="4" class="text-right"><strong>DESCUENTO:</strong></td>
                                                            <td><input type="text" name="vdescuento" class="form-control text-right" value="0.00"></td>
                                                        </tr>
                                                        <tr class="totales-venta">
                                                            <td colspan="4" class="text-right"><strong>IVA 5%:</strong></td>
                                                            <td><input type="text" name="iva5" class="form-control text-right" readonly></td>
                                                        </tr>
                                                        <tr class="totales-venta">
                                                            <td colspan="4" class="text-right"><strong>IVA 10%:</strong></td>
                                                            <td><input type="text" name="iva10" class="form-control text-right" readonly></td>
                                                        </tr>
                                                        <tr class="totales-venta">
                                                            <td colspan="4" class="text-right"><strong>EXENTO:</strong></td>
                                                            <td><input type="text" name="exento" class="form-control text-right" readonly></td>
                                                        </tr>
                                                        <tr class="totales-venta">
                                                            <td colspan="4" class="text-right"><strong>TOTAL:</strong></td>
                                                            <td><input type="text" name="total" class="form-control text-right" readonly></td>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Condiciones de Pago -->
                                    <div class="row" style="margin-top: 20px;">
                                        <div class="col-md-4">
                                            <label for="id_condicion_pago" class="control-label">Condición de Pago *</label>
                                            <select class="form-control select2" name="vid_condicion_pago" id="id_condicion_pago" required>
                                                <option value="">Seleccione condición de pago</option>
                                                <?php 
                                                $condiciones = consultas::get_datos("select * from condiciones_pago where activo = 't'");
                                                foreach ($condiciones as $condicion) { ?>
                                                <option value="<?= $condicion['id_condicion'] ?>">
                                                    <?= $condicion['descripcion'] ?>
                                                </option>
                                                <?php } ?>
                                            </select>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Observaciones</label>
                                                <textarea name="vobservaciones" class="form-control" rows="1"></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="box-footer">
                                    <button type="reset" class="btn btn-default">Cancelar</button>
                                    <button type="submit" class="btn btn-success pull-right">
                                        <i class="fa fa-save"></i> Registrar Venta
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <?php require 'menu/footer_lte.ctp'; ?>
    </div>

    <?php require 'menu/js_lte.ctp'; ?>
    
    <script>
    $(document).ready(function() {
        // Inicializar Select2
        $('.select2').select2({
            language: "es",
            width: '100%'
        });

        // ========== VALIDACIONES MEJORADAS ==========
        
        // Deshabilitar cliente cuando se selecciona control de producción
        $('#control_id').on('change', function() {
            const selectedOption = $(this).find(':selected');
    const cliCod = selectedOption.data('cli');

    if (cliCod) {
        $('#cli_cod').val(cliCod).trigger('change'); // Solo para mostrarlo
        $('#vcli_cod_hidden').val(cliCod); // Este sí se envía al POST
    } else {
        $('#vcli_cod_hidden').val('');
    }
});

        // Validación de número de timbrado (8 dígitos exactos)
        $('input[name="vnro_timbrado"]').on('input', function() {
            let value = this.value.replace(/[^0-9]/g, '');
            if (value.length > 8) {
                value = value.slice(0, 8);
            }
            this.value = value;
            
            // Validación en tiempo real
            if (value.length === 8) {
                $(this).removeClass('is-invalid').addClass('is-valid');
            } else if (value.length > 0) {
                $(this).removeClass('is-valid').addClass('is-invalid');
            } else {
                $(this).removeClass('is-valid is-invalid');
            }
        });

        // Validación de fechas
        $('input[name="vven_fecha_vencimiento_timbrado"]').on('change', function() {
            const fechaVenta = new Date($('input[name="vven_fecha"]').val());
            const fechaVencTimbrado = new Date($(this).val());

            if (fechaVencTimbrado < fechaVenta) {
                alert('La fecha de vencimiento del timbrado no puede ser anterior a la fecha de venta.');
                $(this).val('');
                $(this).focus();
            }
        });

        $('input[name="vven_fecha_vencimiento"]').on('change', function() {
            const fechaVenta = new Date($('input[name="vven_fecha"]').val());
            const fechaVenc = new Date($(this).val());

            if (fechaVenc < fechaVenta) {
                alert('La fecha de vencimiento no puede ser anterior a la fecha de venta.');
                $(this).val('');
                $(this).focus();
            }
        });

        // ========== FUNCIONES DE CÁLCULO ==========
        
        function calcularSubtotalFila(row) {
            const cantidad = parseFloat(row.find('.cantidad').val()) || 0;
            const precio = parseFloat(row.find('.precio').val()) || 0;
            const subtotal = cantidad * precio;
            row.find('.subtotal').val(subtotal.toFixed(2));
            return subtotal;
        }

        function calcularSubtotalConDescuento(row) {
            const cantidad = parseFloat(row.find('.cantidad').val()) || 0;
            const precio = parseFloat(row.find('.precio').val()) || 0;
            const descuento = parseFloat(row.find('.descuento').val()) || 0;
            const subtotal = cantidad * precio * (1 - descuento / 100);
            row.find('.subtotal').val(subtotal.toFixed(2));
            return subtotal;
        }

        function calcularIvaFila(row) {
            const subtotal = parseFloat(row.find('.subtotal').val()) || 0;
            const ivaPorcentaje = parseFloat(row.find('.iva-porcentaje').val()) || 0;
            return subtotal * (ivaPorcentaje / 100);
        }

        function calcularTotales() {
            let subtotal = 0;
            let iva5 = 0;
            let iva10 = 0;
            let exento = 0;
            let descuentoGlobal = parseFloat($('input[name="vdescuento"]').val()) || 0;

            $('#detalleVenta tbody tr').each(function() {
                const rowSubtotal = parseFloat($(this).find('.subtotal').val()) || 0;
                subtotal += rowSubtotal;

                const ivaPorcentaje = parseFloat($(this).find('.iva-porcentaje').val()) || 0;

                if (ivaPorcentaje === 5) {
                    iva5 += calcularIvaFila($(this));
                } else if (ivaPorcentaje === 10) {
                    iva10 += calcularIvaFila($(this));
                } else {
                    exento += rowSubtotal;
                }
            });

            const total = (subtotal - descuentoGlobal) + iva5 + iva10;

            $('input[name="vsubtotal"]').val(subtotal.toFixed(2));
            $('input[name="iva5"]').val(iva5.toFixed(2));
            $('input[name="iva10"]').val(iva10.toFixed(2));
            $('input[name="exento"]').val(exento.toFixed(2));
            $('input[name="total"]').val(total.toFixed(2));
        }

        // ========== CARGAR ARTÍCULOS DESDE CONTROL DE PRODUCCIÓN ==========
        
        $('#control_id').on('change', function() {
            const selectedOption = $(this).find(':selected');
            const cliCod = selectedOption.data('cli');
            $('#cli_cod').val(cliCod).trigger('change');

            const control_id = $(this).val();

            if (control_id) {
                $.ajax({
                    url: 'get_detalle_venta_por_control.php',
                    type: 'POST',
                    data: { control_id: control_id },
                    success: function(response) {
                        const articulos = JSON.parse(response);
                        $('#detalleVenta tbody').empty();

                        let contador = 0;

                        articulos.forEach(item => {
                            // BOTÓN DE ELIMINAR QUITADO - solo 5 columnas
                            const nuevaFila = `
                            <tr>
                                <td>
                                    <input type="hidden" name="detalle[${contador}][art_cod]" value="${item.art_cod}">
                                    <input type="hidden" class="iva-porcentaje" value="${item.iva_porcentaje}">
                                    <input type="text" class="form-control" value="${item.art_descri}" readonly>
                                </td>
                                <td>
                                    <input type="number" name="detalle[${contador}][cantidad]" 
                                           class="form-control cantidad" value="${item.pre_cant}" 
                                           min="1" max="${item.pre_cant}" required readonly>
                                    <small class="text-muted">Máx: ${item.pre_cant}</small>
                                </td>
                                <td>
                                    <input type="number" name="detalle[${contador}][precio_unitario]" 
                                           class="form-control precio text-right" value="${item.art_preciov}" 
                                           step="0.01" required>
                                </td>
                                <td>
                                    <input type="number" name="detalle[${contador}][descuento]" 
                                           class="form-control descuento text-right" value="0" 
                                           min="0" max="100" step="0.01">
                                </td>
                                <input type="hidden" name="detalle[${contador}][tipo_cod]" value="${item.tipo_cod}">
                                <td>
                                    <input type="text" class="form-control subtotal text-right" readonly>
                                    <input type="hidden" class="iva-calculado" value="0">
                                    <input type="hidden" class="total-fila" value="0">
                                </td>
                            </tr>`;
                            $('#detalleVenta tbody').append(nuevaFila);

                            // Calcular subtotal inmediatamente
                            const row = $('#detalleVenta tbody tr').last();
                            calcularSubtotalFila(row);

                            contador++;
                        });

                        calcularTotales();
                    },
                    error: function(xhr) {
                        alert('Error al cargar artículos: ' + xhr.responseText);
                    }
                });
            }
        });

        // ========== EVENTOS DE CÁLCULO ==========
        
        $(document).on('input', '.cantidad, .precio', function() {
            const row = $(this).closest('tr');
            calcularSubtotalFila(row);
            calcularTotales();
        });

        $(document).on('change', '.descuento', function() {
            const row = $(this).closest('tr');
            calcularSubtotalConDescuento(row);
            calcularTotales();
        });

        $(document).on('input', 'input[name="vdescuento"]', calcularTotales);

        // ========== GENERAR NÚMERO DE COMPROBANTE ==========
        
        $('select[name="vid_tipo_comprobante"]').change(function() {
            const tipo = $(this).val();
            if (tipo) {
                $.ajax({
                    url: 'get_next_comprobante.php',
                    type: 'POST',
                    data: { tipo_comprobante: tipo },
                    success: function(response) {
                        $('input[name="vnro_comprobante"]').val(response);
                    },
                    error: function(xhr) {
                        alert('Error al generar número de comprobante: ' + xhr.responseText);
                    }
                });
            }
        });

        // ========== VALIDACIÓN FINAL DEL FORMULARIO ==========
        
        $('#ventaForm').on('submit', function(e) {
            e.preventDefault();

            // Validaciones básicas
            if ($('#detalleVenta tbody tr').length === 0) {
                alert('Debe agregar al menos un artículo a la venta.');
                return false;
            }

            if (!$('input[name="vnro_timbrado"]').val() || $('input[name="vnro_timbrado"]').val().length !== 8) {
                alert('El número de timbrado debe tener exactamente 8 dígitos.');
                $('input[name="vnro_timbrado"]').focus();
                return false;
            }

            if (!$('input[name="vnro_factura"]').val()) {
                alert('El número de factura es obligatorio.');
                $('input[name="vnro_factura"]').focus();
                return false;
            }


            // Reindexar las filas del detalle
            $('#detalleVenta tbody tr').each(function(index) {
                $(this).find('[name^="detalle["]').each(function() {
                    const name = $(this).attr('name');
                    const newName = name.replace(/\[(\d+)\]/, '[' + index + ']');
                    $(this).attr('name', newName);
                });
            });

            // Mostrar confirmación final
            if (confirm('¿Está seguro de registrar la venta? Esta acción no se puede deshacer.')) {
                this.submit();
            }
        });

        // ========== INICIALIZACIÓN ==========
        
        // Establecer fechas por defecto
        const now = new Date();
        const vencimiento = new Date();
        vencimiento.setDate(now.getDate() + 30);
        
        const vencimientoTimbrado = new Date();
        vencimientoTimbrado.setFullYear(now.getFullYear() + 1);

        $('input[name="vven_fecha"]').val(now.toISOString().slice(0, 16));
        $('input[name="vven_fecha_vencimiento"]').val(vencimiento.toISOString().slice(0, 16));
        $('input[name="vven_fecha_vencimiento_timbrado"]').val(vencimientoTimbrado.toISOString().slice(0, 10));

        // Generar número de comprobante inicial
        $('select[name="vid_tipo_comprobante"]').trigger('change');
    });
    </script>
</body>
</html>