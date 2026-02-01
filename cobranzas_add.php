<?php
session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registrar Cobranza</title>
    <?php require 'menu/css_lte.ctp'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
<?php require 'menu/header_lte.ctp'; ?>
<?php require 'menu/toolbar_lte.ctp'; ?>

<div class="content-wrapper">
   

<section class="content">
<div class="row">
<div class="col-md-12">
<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">Datos de la Cobranza</h3>
          <div class="box-tools">
                                    <a href="cuentas_cobrar_index.php" class="btn btn-primary btn-sm pull-right" title="Volver">
                                        <i class="fa fa-arrow-left"></i> Volver
                                    </a>

    </div>
      </div>

<form id="cobranzaForm" action="cobranza_guardar.php" method="post">
    <input type="hidden" name="ven_cod" id="ven_cod" value="<?= $_GET['ven_cod'] ?? '' ?>">

    <div class="box-body">
        <!-- Cabecera -->
        <div class="row">
            <div class="col-md-4">
                <label>Cliente</label>
                <input type="text" id="cliente" class="form-control" readonly>
            </div>
            <div class="col-md-4">
                <label>Saldo Pendiente Total</label>
                <div class="input-group">
                    <span class="input-group-addon">₲</span>
                    <input type="text" id="saldo_pendiente" class="form-control" readonly>
                </div>
            </div>
            <div class="col-md-4">
                <label>Fecha Cobro *</label>
                <input type="date" name="vfecha_cobro" class="form-control" required value="<?= date('Y-m-d') ?>">
            </div>
        </div>

        <hr>
        <!-- NUEVO: Selección de cuotas -->
        <h4>Cuotas a Cobrar</h4>
        <div class="table-responsive">
            <table class="table table-bordered" id="detalle_table">
                <thead>
                    <tr>
                        <th>Seleccionar</th>
                        <th>N°</th>
                        <th>Estado</th>
                        <th>Fecha Venc.</th>
                        <th>Monto</th>
                        <th>Saldo</th>
                        <th>Monto a Pagar</th> <!-- NUEVO -->
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>

        <hr>
        <!-- Total dinámico -->
        <div class="row">
            <div class="col-md-4">
                <label>Total Seleccionado</label>
                <div class="input-group">
                    <span class="input-group-addon">₲</span>
                    <input type="number" step="0.01" name="vmonto" id="monto" class="form-control" required readonly>
                </div>
            </div>
            <div class="col-md-4">
                <label>Forma de Pago *</label>
                <?php
                $pagos = consultas::get_datos(
                    "SELECT id_forma, descripcion FROM formas_pago WHERE activo = true ORDER BY descripcion"
                );
                if ($pagos) { ?>
                    <select class="form-control select2" id="forma_pago" name="vforma_pago" required>
                        <option value="">Seleccione el pago</option>
                        <?php foreach ($pagos as $pa) { ?>
                            <option value="<?= htmlspecialchars($pa['id_forma']); ?>">
                                <?= htmlspecialchars($pa['descripcion']); ?>
                            </option>
                        <?php } ?>
                    </select>
                <?php } else { ?>
                    <p class="text-danger">No se encontraron pagos disponibles.</p>
                <?php } ?>
            </div>
        </div>

        <div class="form-group" style="margin-top:15px;">
            <label>Observaciones</label>
            <textarea name="vobservaciones" class="form-control" rows="2" maxlength="255"></textarea>
        </div>
    </div>

    <div class="box-footer">
        <a href="cobranzas_listado.php" class="btn btn-default">Cancelar</a>
        <button type="submit" class="btn btn-success pull-right">
            <i class="fa fa-save"></i> Registrar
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
$(function(){
    const id = $('#ven_cod').val();

    if(id){
        $.getJSON('cargar_cuenta.php', {id})
        .done(function(data){
            if(data.error){ 
                alert('Error: ' + data.error); 
                return; 
            }
            if(!data.success || !data.cabecera){ 
                alert('No se encontraron datos para esta venta'); 
                return; 
            }

            const cabecera = data.cabecera;
            const detalle = data.detalle || [];
  $('#cliente').val(data.cabecera.cliente);
            // Cabecera
           // En la parte donde se llena la cabecera, cambiar:
$('#saldo_pendiente').val(
    parseFloat(cabecera.saldo_total || cabecera.saldo || 0).toLocaleString('es-PY')
);

            // Detalle de cuotas
            let filas = '';
            if(detalle.length > 0){
                detalle.forEach(function(row, index){
                    const saldo = parseFloat(row.saldo || 0);
                    const monto = parseFloat(row.monto || 0);
                    const estado = row.estado || 'PENDIENTE';
                    const puedePagar = saldo > 0 && estado !== 'PAGADO';
                    
                    filas += `
                    <tr>
                      <td class="text-center">
                        <input type="checkbox" class="chk-cuota" 
                               data-id="${row.cta_cod}" 
                               data-saldo="${saldo}"
                               ${!puedePagar ? 'disabled' : ''}
                               style="transform: scale(1.5); margin: 10px;">
                      </td>
                      <td>${row.cta_cod}</td>
                      <td>
                        <span class="label ${estado === 'PAGADO' ? 'label-success' : 'label-warning'}">
                          ${estado}
                        </span>
                      </td>
                      <td>${row.fecha_vencimiento || 'No definida'}</td>
                      <td>${monto.toLocaleString('es-PY')}</td>
                      <td>${saldo.toLocaleString('es-PY')}</td>
                      <td>
                        <input type="number" class="form-control monto-parcial"
                               data-id="${row.cta_cod}"
                               max="${saldo}" 
                               min="0" 
                               step="0.01" 
                               value="${saldo}"
                               ${!puedePagar ? 'disabled' : ''}
                               placeholder="Monto a pagar"
                               style="text-align: right;">
                      </td>
                    </tr>`;
                });
            } else {
                filas = '<tr><td colspan="7" class="text-center text-muted">No se encontraron cuotas para este cliente</td></tr>';
            }
            
            $('#detalle_table tbody').html(filas);
            
            // Recalcular total inicial si hay cuotas seleccionables
            recalcularTotal();
        })
        .fail(function(xhr, status, error) {
            console.error('Error en la solicitud:', error);
            alert('Error al cargar los datos de la cuenta. Verifique la conexión.');
        });
    } else {
        alert('No se proporcionó un ID de venta válido');
    }

    // Habilitar/deshabilitar monto parcial al marcar
    $(document).on('change', '.chk-cuota', function(){
        const row = $(this).closest('tr');
        const input = row.find('.monto-parcial');
        
        if(this.checked && !$(this).prop('disabled')){
            input.prop('disabled', false).focus();
        } else {
            input.prop('disabled', true);
        }
        recalcularTotal();
    });

    // Recalcular total al cambiar montos parciales
    $(document).on('input', '.monto-parcial', function(){
        const max = parseFloat($(this).attr('max')) || 0;
        let val = parseFloat($(this).val()) || 0;
        
        // Validar que no exceda el saldo máximo
        if(val > max){ 
            $(this).val(max.toFixed(2));
            val = max;
        }
        
        // Validar que no sea negativo
        if(val < 0){
            $(this).val('0');
            val = 0;
        }
        
        recalcularTotal();
    });

    // Función para recalcular el total
    function recalcularTotal(){
        let total = 0;
        $('.chk-cuota:checked').each(function(){
            if(!$(this).prop('disabled')) {
                const id = $(this).data('id');
                const montoInput = $(`.monto-parcial[data-id="${id}"]`);
                const val = parseFloat(montoInput.val()) || 0;
                total += val;
            }
        });
        $('#monto').val(total.toFixed(2));
    }

    // Validar antes de enviar el formulario
    $('#cobranzaForm').submit(function(e){
        // Eliminar inputs ocultos previos
        $('.input-cta-cod').remove();
        
        const cuotasSeleccionadas = $('.chk-cuota:checked').not(':disabled');
        
        if(cuotasSeleccionadas.length === 0){
            alert('Seleccione al menos una cuota para cobrar.');
            e.preventDefault(); 
            return false;
        }
        
        const montoTotal = parseFloat($('#monto').val()) || 0;
        if(montoTotal <= 0){
            alert('El monto total debe ser mayor a cero.');
            e.preventDefault();
            return false;
        }

        // Validar que los montos parciales no excedan los saldos
        let montosValidos = true;
        cuotasSeleccionadas.each(function(){
            const cta_cod = $(this).data('id');
            const monto_parcial = parseFloat($(`.monto-parcial[data-id="${cta_cod}"]`).val()) || 0;
            const saldo_max = parseFloat($(this).data('saldo')) || 0;
            
            if(monto_parcial > saldo_max) {
                alert(`El monto para la cuota ${cta_cod} excede el saldo disponible.`);
                montosValidos = false;
                return false; // break the loop
            }
        });

        if(!montosValidos){
            e.preventDefault();
            return false;
        }

        // Crear inputs ocultos para cada cuota seleccionada
        cuotasSeleccionadas.each(function(){
            const cta_cod = $(this).data('id');
            
            $('<input>').attr({
                type: 'hidden',
                name: 'vcta_cod[]',
                value: cta_cod,
                class: 'input-cta-cod'
            }).appendTo('#cobranzaForm');
        });

        // Mostrar confirmación antes de enviar
        const confirmacion = confirm(`¿Está seguro de registrar la cobranza por ₲ ${montoTotal.toLocaleString('es-PY')}?`);
        if (!confirmacion) {
            e.preventDefault();
            return false;
        }
    });

    // Auto-seleccionar todas las cuotas pagables con doble clic en el header
    $('#detalle_table thead th:first').dblclick(function(){
        const todasPagables = $('.chk-cuota:not(:disabled)');
        const algunaSeleccionada = $('.chk-cuota:checked:not(:disabled)').length > 0;
        
        todasPagables.prop('checked', !algunaSeleccionada);
        todasPagables.trigger('change');
    });
});
</script>
</body>
</html>
