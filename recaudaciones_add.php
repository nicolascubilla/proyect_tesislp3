<?php session_start(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registrar Recaudación</title>
    <?php require 'menu/css_lte.ctp'; ?>
    <style>
        .error { color: #ff0000; font-size: 12px; }
        .monto-input { text-align: right; }
        .readonly-field { background-color: #f8f9fa; }
    </style>
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
<?php require 'menu/header_lte.ctp'; ?>
<?php require 'menu/toolbar_lte.ctp'; ?>

<div class="content-wrapper">
<section class="content-header">
    <h1>Registrar Recaudación a Depositar</h1>
    <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Inicio</a></li>
        <li><a href="#">Recaudaciones</a></li>
        <li class="active">Registrar Recaudación</li>
    </ol>
</section>

<section class="content">
<div class="box box-primary">
<div class="box-header with-border">
    <h3 class="box-title">Datos de la Recaudación</h3>
</div>
<div class="box-body">
<form id="recaudacionForm" method="post" action="recaudaciones_guardar.php?accion=insertar" autocomplete="off">
<input type="hidden" name="accion" value="insertar">

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            <label>Fecha Depósito: <span class="text-danger">*</span></label>
            <input type="date" name="fecha_deposito" class="form-control" 
                   value="<?php echo date('Y-m-d'); ?>" required
                   max="<?php echo date('Y-m-d'); ?>">
            <span class="error" id="error_fecha"></span>
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>Caja Abierta: <span class="text-danger">*</span></label>
            <select class="form-control" name="id_caja" required id="id_caja">
                <option value="">Seleccione una Caja</option>
                <?php
                $cajas = consultas::get_datos("
                    SELECT id_caja,
                           to_char(fecha,'DD/MM/YYYY')||' - Apertura: '||
                           to_char(hora_apertura,'HH24:MI')||' - Monto: '||
                           monto_apertura AS descripcion,
                           monto_apertura
                      FROM caja_apertura_cierre
                     WHERE id_estado = 13
                     ORDER BY id_caja DESC, hora_apertura DESC
                ");
                foreach ($cajas as $caja) {
                    echo "<option value='{$caja['id_caja']}' data-monto='{$caja['monto_inicial']}'>{$caja['descripcion']}</option>";
                }
                ?>
            </select>
            <small class="text-muted" id="monto_caja_info"></small>
            <span class="error" id="error_caja"></span>
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>Banco Destino: <span class="text-danger">*</span></label>
            <select name="id_banco" class="form-control" required>
                <option value="">Seleccione Banco</option>
                <?php
                $bancos = consultas::get_datos("SELECT id_banco, nombre FROM bancos WHERE activo = TRUE ORDER BY nombre");
                foreach ($bancos as $b) {
                    echo "<option value='{$b['id_banco']}'>{$b['nombre']}</option>";
                }
                ?>
            </select>
            <span class="error" id="error_banco"></span>
        </div>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-3">
        <div class="form-group">
            <label>Efectivo (₲):</label>
            <input type="number" step="0.01" min="0" name="monto_efectivo" 
                   class="form-control monto-input" id="monto_efectivo" 
                   placeholder="0.00" value="0.00">
            <span class="error" id="error_efectivo"></span>
        </div>
    </div>
    <div class="col-md-3">
        <div class="form-group">
            <label>Cheques (₲):</label>
            <input type="number" step="0.01" min="0" name="monto_cheques" 
                   class="form-control monto-input" id="monto_cheques" 
                   placeholder="0.00" value="0.00">
            <span class="error" id="error_cheques"></span>
        </div>
    </div>
    <div class="col-md-3">
        <div class="form-group">
            <label>Tarjetas (₲):</label>
            <input type="number" step="0.01" min="0" name="monto_tarjetas" 
                   class="form-control monto-input" id="monto_tarjetas" 
                   placeholder="0.00" value="0.00">
            <span class="error" id="error_tarjetas"></span>
        </div>
    </div>
    <div class="col-md-3">
        <div class="form-group">
            <label>Total a Depositar (₲): <span class="text-danger">*</span></label>
            <input type="number" step="0.01" name="total_depositar" 
                   class="form-control monto-input readonly-field" 
                   id="total_depositar" readonly required>
            <span class="error" id="error_total"></span>
        </div>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-6">
        <div class="form-group">
            <label>Nro. Comprobante: <span class="text-danger">*</span></label>
            <input type="text" name="nro_comprobante" class="form-control" 
                   placeholder="Ingrese número de comprobante" required
                   maxlength="100">
            <span class="error" id="error_comprobante"></span>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label>Saldo en Caja después del Depósito (₲):</label>
            <input type="number" step="0.01" class="form-control monto-input readonly-field" 
                   id="saldo_caja" readonly>
            <small class="text-muted">Este cálculo es referencial</small>
        </div>
    </div>
</div>

<div class="form-group mt-3">
    <label>Observaciones:</label>
    <textarea name="observaciones" class="form-control" rows="3" 
              placeholder="Observaciones adicionales..." maxlength="500"></textarea>
</div>
                                       <!-- Usuario -->
<div class="form-group row">
    <label for="usuario" class="control-label col-lg-2 col-md-2 col-sm-2 titulo-grande">Usuario:</label>
    <div class="col-lg-3 col-md-4 col-sm-4">
        <!-- Este campo ya no es necesario porque el valor se envía por el campo oculto -->
        <input type="text" id="usuario" name="vusu_cod" class="form-control" value="<?php echo $_SESSION['usu_nick']; ?>" disabled>
    </div>
    <!-- Campo oculto para enviar el código de usuario (usu_cod) -->
    <input type="hidden" name="usu_cod" value="<?php echo $_SESSION['usu_cod']; ?>">
</div>
<div class="form-group row">
    <label for="sucursal" class="control-label col-lg-2 col-md-2 col-sm-2">Sucursal:</label>
    <div class="col-lg-3 col-md-4 col-sm-4">
        <!-- Este campo ya no es necesario porque el valor se envía por el campo oculto -->
        <input type="text" id="sucursal" name="id_sucursal" class="form-control" value="<?php echo $_SESSION['sucursal']; ?>" disabled>
    </div>
    <input type="hidden" name="id_sucursal" value="<?php echo $_SESSION['id_sucursal']; ?>">
</div>


<div class="box-footer">
    <button type="submit" class="btn btn-primary" id="btnSubmit">
        <i class="fa fa-save"></i> Registrar Recaudación
    </button>
    <a href="recaudaciones_depositar_index.php" class="btn btn-default">
        <i class="fa fa-arrow-left"></i> Cancelar
    </a>
</div>
</form>
</div>
</div>
</section>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function(){
    // Formatear montos al perder el foco
    $('.monto-input').on('blur', function(){
        let value = parseFloat($(this).val()) || 0;
        $(this).val(value.toFixed(2));
        calcularTotales();
    });

    // Función para cargar saldos del arqueo
    function cargarSaldosArqueo(id_caja) {
        if (!id_caja) {
            $('#monto_caja_info').html('');
            return;
        }
        
        console.log('Cargando arqueo para id_caja:', id_caja);
        
        $.ajax({
            url: 'obtener_arqueo.php',
            type: 'POST',
            data: { id_caja: id_caja },
            dataType: 'json',
            success: function(response) {
                console.log('Respuesta del servidor:', response);
                
                if (response.success) {
                    // Actualizar placeholders y max values
                    $('#monto_efectivo').attr({
                        'placeholder': 'Máx: ' + response.saldo_efectivo.toLocaleString('es-PY') + ' Gs.',
                        'max': response.saldo_efectivo
                    });
                    
                    $('#monto_cheques').attr({
                        'placeholder': 'Máx: ' + response.saldo_cheques.toLocaleString('es-PY') + ' Gs.',
                        'max': response.saldo_cheques
                    });
                    
                    $('#monto_tarjetas').attr({
                        'placeholder': 'Máx: ' + response.saldo_tarjetas.toLocaleString('es-PY') + ' Gs.',
                        'max': response.saldo_tarjetas
                    });

                    // Actualizar información de saldos
                    $('#monto_caja_info').html(`
                        <div class="alert alert-info" style="padding: 10px; margin: 5px 0;">
                            <strong><i class="fa fa-wallet"></i> Saldos disponibles en caja:</strong><br>
                            <i class="fa fa-money-bill-wave text-success"></i> Efectivo: <strong>${response.saldo_efectivo.toLocaleString('es-PY')} Gs.</strong><br>
                            <i class="fa fa-money-check text-warning"></i> Cheques: <strong>${response.saldo_cheques.toLocaleString('es-PY')} Gs.</strong><br>
                            <i class="fa fa-credit-card text-primary"></i> Tarjetas: <strong>${response.saldo_tarjetas.toLocaleString('es-PY')} Gs.</strong>
                            ${response.saldo_otros > 0 ? `<br><i class="fa fa-receipt text-info"></i> Otros: <strong>${response.saldo_otros.toLocaleString('es-PY')} Gs.</strong>` : ''}
                        </div>
                    `);

                    // Guardar saldos para validaciones
                    $('#monto_efectivo').data('max-saldo', response.saldo_efectivo);
                    $('#monto_cheques').data('max-saldo', response.saldo_cheques);
                    $('#monto_tarjetas').data('max-saldo', response.saldo_tarjetas);

                    // Habilitar campos
                    $('#monto_efectivo, #monto_cheques, #monto_tarjetas').prop('disabled', false);
                    
                } else {
                    $('#monto_caja_info').html(`
                        <div class="alert alert-warning" style="padding: 10px; margin: 5px 0;">
                            <i class="fa fa-exclamation-triangle"></i> No se encontró arqueo para esta caja
                        </div>
                    `);
                    // Deshabilitar campos si no hay arqueo
                    $('#monto_efectivo, #monto_cheques, #monto_tarjetas').prop('disabled', true);
                }
            },
            error: function(xhr, status, error) {
                console.log('Error AJAX:', error);
                $('#monto_caja_info').html(`
                    <div class="alert alert-danger" style="padding: 10px; margin: 5px 0;">
                        <i class="fa fa-exclamation-circle"></i> Error al cargar saldos del arqueo: ${error}
                    </div>
                `);
                $('#monto_efectivo, #monto_cheques, #monto_tarjetas').prop('disabled', true);
            }
        });
    }

    // Calcular totales en tiempo real con validaciones de saldo
    function calcularTotales() {
        const efectivo = parseFloat($('#monto_efectivo').val()) || 0;
        const cheques = parseFloat($('#monto_cheques').val()) || 0;
        const tarjetas = parseFloat($('#monto_tarjetas').val()) || 0;
        
        const total = efectivo + cheques + tarjetas;
        
        $('#total_depositar').val(total.toFixed(2));
        
        // Limpiar errores previos
        $('.error').text('');
        $('#btnSubmit').prop('disabled', false);
        
        // Validar saldos individuales
        const maxEfectivo = parseFloat($('#monto_efectivo').data('max-saldo')) || 0;
        const maxCheques = parseFloat($('#monto_cheques').data('max-saldo')) || 0;
        const maxTarjetas = parseFloat($('#monto_tarjetas').data('max-saldo')) || 0;

        let hayErrores = false;

        // Validar efectivo
        if (efectivo > maxEfectivo && maxEfectivo > 0) {
            $('#error_efectivo').text(`Máximo disponible: ${maxEfectivo.toLocaleString('es-PY')} Gs.`);
            hayErrores = true;
        }

        // Validar cheques
        if (cheques > maxCheques && maxCheques > 0) {
            $('#error_cheques').text(`Máximo disponible: ${maxCheques.toLocaleString('es-PY')} Gs.`);
            hayErrores = true;
        }

        // Validar tarjetas
        if (tarjetas > maxTarjetas && maxTarjetas > 0) {
            $('#error_tarjetas').text(`Máximo disponible: ${maxTarjetas.toLocaleString('es-PY')} Gs.`);
            hayErrores = true;
        }

        // Validar total general
        if (total <= 0) {
            $('#error_total').text('El total a depositar debe ser mayor a cero.');
            hayErrores = true;
        }

        // Calcular saldo teórico después del depósito
        const saldoEfectivo = maxEfectivo - efectivo;
        const saldoCheques = maxCheques - cheques;
        const saldoTarjetas = maxTarjetas - tarjetas;
        
        const saldoTotal = saldoEfectivo + saldoCheques + saldoTarjetas;
        $('#saldo_caja').val(saldoTotal.toFixed(2));

        // Mostrar saldos después del depósito si hay datos
        if (maxEfectivo > 0 || maxCheques > 0 || maxTarjetas > 0) {
            $('#saldo_caja').next('.text-muted').html(`
                <small>
                    <i class="fa fa-info-circle"></i> Saldos después del depósito:<br>
                    Efectivo: ${saldoEfectivo.toLocaleString('es-PY')} Gs. | 
                    Cheques: ${saldoCheques.toLocaleString('es-PY')} Gs. | 
                    Tarjetas: ${saldoTarjetas.toLocaleString('es-PY')} Gs.
                </small>
            `);
        }

        if (hayErrores) {
            $('#btnSubmit').prop('disabled', true);
        }
    }

    // Event listeners para cálculo automático
    $('#monto_efectivo, #monto_cheques, #monto_tarjetas').on('input', calcularTotales);
    
    // Actualizar información cuando cambia la caja
    $('#id_caja').on('change', function(){
        const id_caja = $(this).val();
        const montoCaja = parseFloat($(this).find('option:selected').data('monto')) || 0;
        
        console.log('Caja seleccionada:', id_caja, 'Monto:', montoCaja);
        
        // Resetear campos
        $('#monto_efectivo').val('0.00').removeData('max-saldo').prop('disabled', true);
        $('#monto_cheques').val('0.00').removeData('max-saldo').prop('disabled', true);
        $('#monto_tarjetas').val('0.00').removeData('max-saldo').prop('disabled', true);
        $('#total_depositar').val('0.00');
        $('#saldo_caja').val('');
        $('.error').text('');
        $('#btnSubmit').prop('disabled', true);
        
        if (id_caja) {
            cargarSaldosArqueo(id_caja);
        } else {
            $('#monto_caja_info').html('');
        }
        
        calcularTotales();
    });

    // Validación del formulario antes de enviar
    $('#recaudacionForm').on('submit', function(e){
        e.preventDefault();
        
        let isValid = true;
        $('.error').text('');
        
        // Validar fecha
        const fecha = $('input[name="fecha_deposito"]').val();
        if (!fecha) {
            $('#error_fecha').text('La fecha de depósito es obligatoria.');
            isValid = false;
        } else {
            // Validar que la fecha no sea futura
            const fechaDeposito = new Date(fecha);
            const hoy = new Date();
            hoy.setHours(0, 0, 0, 0);
            
            if (fechaDeposito > hoy) {
                $('#error_fecha').text('La fecha de depósito no puede ser futura.');
                isValid = false;
            }
        }
        
        // Validar caja
        const caja = $('#id_caja').val();
        if (!caja) {
            $('#error_caja').text('Debe seleccionar una caja.');
            isValid = false;
        }
        
        // Validar banco
        const banco = $('select[name="id_banco"]').val();
        if (!banco) {
            $('#error_banco').text('Debe seleccionar un banco.');
            isValid = false;
        }
        
        // Validar comprobante
        const comprobante = $('input[name="nro_comprobante"]').val();
        if (!comprobante.trim()) {
            $('#error_comprobante').text('El número de comprobante es obligatorio.');
            isValid = false;
        }
        
        // Validar total
        const total = parseFloat($('#total_depositar').val()) || 0;
        if (total <= 0) {
            $('#error_total').text('El total a depositar debe ser mayor a cero.');
            isValid = false;
        }

        // Validar saldos individuales nuevamente
        const efectivo = parseFloat($('#monto_efectivo').val()) || 0;
        const cheques = parseFloat($('#monto_cheques').val()) || 0;
        const tarjetas = parseFloat($('#monto_tarjetas').val()) || 0;
        
        const maxEfectivo = parseFloat($('#monto_efectivo').data('max-saldo')) || 0;
        const maxCheques = parseFloat($('#monto_cheques').data('max-saldo')) || 0;
        const maxTarjetas = parseFloat($('#monto_tarjetas').data('max-saldo')) || 0;

        if (efectivo > maxEfectivo) {
            $('#error_efectivo').text(`Monto excede el saldo disponible (${maxEfectivo.toLocaleString('es-PY')} Gs.)`);
            isValid = false;
        }

        if (cheques > maxCheques) {
            $('#error_cheques').text(`Monto excede el saldo disponible (${maxCheques.toLocaleString('es-PY')} Gs.)`);
            isValid = false;
        }

        if (tarjetas > maxTarjetas) {
            $('#error_tarjetas').text(`Monto excede el saldo disponible (${maxTarjetas.toLocaleString('es-PY')} Gs.)`);
            isValid = false;
        }
        
        if (isValid) {
            // Mostrar resumen antes de enviar
            const bancoNombre = $('select[name="id_banco"] option:selected').text();
            const cajaInfo = $('#id_caja option:selected').text();
            
            const confirmMessage = `
¿Está seguro de registrar esta recaudación?

📋 RESUMEN:
• Caja: ${cajaInfo}
• Banco: ${bancoNombre}
• Fecha: ${fecha}
• Montos:
  - Efectivo: ${efectivo.toLocaleString('es-PY')} Gs.
  - Cheques: ${cheques.toLocaleString('es-PY')} Gs.
  - Tarjetas: ${tarjetas.toLocaleString('es-PY')} Gs.
• TOTAL: ${total.toLocaleString('es-PY')} Gs.
• Comprobante: ${comprobante}

¿Desea continuar?
            `;
            
            if (confirm(confirmMessage)) {
                $('#btnSubmit').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Procesando...');
                this.submit();
            }
        }
    });

    // Auto-seleccionar texto en campos de monto al hacer clic
    $('.monto-input').on('click', function() {
        $(this).select();
    });

    // Inicializar - deshabilitar campos hasta que se seleccione caja
    $('#monto_efectivo, #monto_cheques, #monto_tarjetas').prop('disabled', true);
    $('#btnSubmit').prop('disabled', true);
});
</script>

</div>
</body>
</html>