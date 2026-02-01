<?php session_start(); ?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <title>Módulo de Ventas</title>

    <link rel="shortcut icon" type="image/x-icon" href="/taller/favicon.ico">

    <!-- CSS personalizado -->
    <style>
    .estado-pendiente {
        background-color: #f39c12;
        color: white;
        font-weight: bold;
        border-radius: 12px;
        padding: 5px 15px;
        text-transform: uppercase;
        display: inline-block;
        width: 80%;
        text-align: center;
    }

    .estado-finalizado {
        background-color: #27ae60;
        color: white;
        font-weight: bold;
        border-radius: 12px;
        padding: 5px 15px;
        text-transform: uppercase;
        display: inline-block;
        width: 80%;
        text-align: center;
    }

    .estado-anulado {
        background-color: #ff0000;
        color: white;
        font-weight: bold;
        border-radius: 12px;
        padding: 5px 15px;
        text-transform: uppercase;
        display: inline-block;
        width: 80%;
        text-align: center;
    }

    .text-truncate {
        max-width: 150px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    .forma-pago-item {
        margin-bottom: 10px;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 5px;
        background-color: #f9f9f9;
    }
    
    .alert-success {
        background-color: #d4edda;
        border-color: #c3e6cb;
        color: #155724;
    }
    
    .alert-warning {
        background-color: #fff3cd;
        border-color: #ffeaa7;
        color: #856404;
    }
    
    .alert-danger {
        background-color: #f8d7da;
        border-color: #f5c6cb;
        color: #721c24;
    }
    </style>

    <!-- CSS de DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">

    <?php require 'menu/css_lte.ctp'; ?>
</head>

<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">
        <!-- Cabecera y barra de herramientas -->
        <?php require 'menu/header_lte.ctp'; ?>
        <?php require 'menu/toolbar_lte.ctp'; ?>

        <!-- Contenido principal -->
        <div class="content-wrapper">
            <div class="content">
                <div class="row">
                    <div class="col-lg-12 col-md-12 col-xs-12">
                        <div class="box box-primary">
                            <div class="box-header">
                                <h3 class="box-title">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor"
                                        class="bi bi-cash" viewBox="0 0 16 16">
                                        <path d="M8 10a2 2 0 1 0 0-4 2 2 0 0 0 0 4z" />
                                        <path
                                            d="M0 4a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H1a1 1 0 0 1-1-1V4zm3 0a2 2 0 0 1-2 2v4a2 2 0 0 1 2 2h10a2 2 0 0 1 2-2V6a2 2 0 0 1-2-2H3z" />
                                    </svg> Módulo de Ventas
                                </h3>
                                <div class="box-tools">
                                    <a href="ventas_add.php" class="btn btn-primary btn-sm pull-right"
                                        data-title="Agregar" rel="tooltip" data-placement="top">
                                        <i class="fa fa-plus"></i> Nueva Venta
                                    </a>
                                </div>
                            </div>

                            <div class="box-body">
                                <!-- Mensaje de alerta -->
                                <?php if (!empty($_SESSION['mensaje'])) { ?>
                                <div class="alert alert-success" role="alert" id="mensaje">
                                    <i class="glyphicon glyphicon-exclamation-sign"></i>
                                    <?php 
                                        echo $_SESSION['mensaje'];
                                        $_SESSION['mensaje'] = ''; 
                                        ?>
                                </div>
                                <?php } ?>

                                <!-- Tabla de ventas -->
                                <?php
                               // require_once 'config/consultas.php';
                                // Consulta corregida - unir por id_condicion en lugar de descripción
                                $ventas = Consultas::get_datos("SELECT 
    v.ven_cod, 
    v.cli_cod, 
    SUM(vd.total) AS total,
    v.nro_factura, 
    v.id_sucursal, 
    v.id_condicion_pago, 
    v.id_estado,
    c.cli_nombre 
FROM ventas v 
JOIN clientes c ON v.cli_cod = c.cli_cod
JOIN ventas_detalle vd ON v.ven_cod = vd.ven_cod 
WHERE v.ven_cod = 3 
  AND v.id_estado = 1
GROUP BY  
    v.ven_cod, 
    v.cli_cod, 
    v.nro_factura, 
    v.id_sucursal, 
    v.id_condicion_pago, 
    v.id_estado,
    c.cli_nombre;

SELECT DISTINCT v.*, cp.id_condicion,
                                                               (SELECT SUM(total) FROM ventas_detalle WHERE ven_cod = v.ven_cod) as total
                                                                FROM v_ventas v 
                                                                JOIN condiciones_pago cp ON v.id_condicion_pago = cp.id_condicion
                                                                ORDER BY v.ven_cod DESC 
                                ");
                                
                                if (!empty($ventas)) { ?>
                                <div class="table-responsive">
                                    <table id="ventasTable" class="table table-bordered table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th class="text-center">N°</th>
                                                <th class="text-center">Comprobante</th>
                                                <th class="text-center">Fecha</th>
                                                <th class="text-center">Cliente</th>
                                                <th class="text-center">Tipo</th>
                                                <th class="text-center">Condición</th>
                                                <th class="text-center">Estado</th>
                                                <th class="text-center">Vendedor</th>
                                                <th class="text-center">Sucursal</th>
                                                <th class="text-center">Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($ventas as $venta) { 
                                                    // Determinar clase de estado basado en id_estado
                                                    $estadoClass = '';
                                                    $estadoTexto = '';
                                                    switch($venta['id_estado']) {
                                                        case 1: // Pendiente
                                                            $estadoClass = 'estado-pendiente';
                                                            $estadoTexto = 'PENDIENTE';
                                                            break;
                                                        case 2: // Finalizado
                                                        case 5: // Pagado
                                                            $estadoClass = 'estado-finalizado';
                                                            $estadoTexto = 'FINALIZADA';
                                                            break;
                                                        case 3: // Anulado
                                                            $estadoClass = 'estado-anulado';
                                                            $estadoTexto = 'ANULADA';
                                                            break;
                                                        default:
                                                            $estadoClass = '';
                                                            $estadoTexto = 'Estado ' . $venta['id_estado'];
                                                    }
                                                ?>
                                            <tr>
                                                <td class="text-center"><?php echo $venta['ven_cod']; ?></td>
                                                <td class="text-center"><?php echo $venta['nro_comprobante']; ?></td>
                                                <td class="text-center">
                                                    <?php echo date('d/m/Y', strtotime($venta['ven_fecha'])); ?></td>
                                                <td class="text-truncate" title="<?php echo htmlspecialchars($venta['cliente']); ?>">
                                                    <?php echo $venta['cliente']; ?>
                                                </td>
                                                <td class="text-center"><?php echo $venta['tipo_comprobante']; ?></td>
                                                <td class="text-center"><?php echo $venta['condicion_pago']; ?></td>
                                                <td class="<?php echo $estadoClass; ?>">
                                                    <?php echo $estadoTexto; ?>
                                                </td>
                                                <td class="text-truncate" title="<?php echo htmlspecialchars($venta['empleado']); ?>">
                                                    <?php echo $venta['empleado']; ?>
                                                </td>
                                                <td class="text-center"><?php echo $venta['suc_descri']; ?></td>
                                               <td class="text-center">
    <!-- BOTÓN VER DETALLES (SIEMPRE VISIBLE) -->
    <a href="venta_ver.php?id=<?php echo $venta['ven_cod']; ?>"
        class="btn btn-primary btn-sm" data-title="Ver Detalles" rel="tooltip">
        <i class="fa fa-eye"></i>
    </a>

    <!-- BOTÓN IMPRIMIR (SIEMPRE VISIBLE) -->
    <a href="venta_imprimir.php?id=<?php echo $venta['ven_cod']; ?>"
        class="btn btn-default btn-sm" data-title="Imprimir"
        rel="tooltip" target="_blank">
        <i class="fa fa-print"></i>
    </a>

    <!-- ACCIONES PARA VENTAS PENDIENTES -->
    <?php if ($venta['id_estado'] == 1): ?>
        
        <?php if ($venta['id_condicion'] == 1): // CONTADO ?>
        <!-- BOTÓN COBRAR CONTADO (VERDE) -->
        <button onclick="cobrarVenta(
            <?php echo $venta['ven_cod']; ?>, 
            '<?php echo addslashes($venta['cliente']); ?>', 
            <?php echo $venta['total']; ?>, 
            '<?php echo $venta['condicion_pago']; ?>',
            '<?php echo $venta['nro_factura']; ?>'
        )" class="btn btn-success btn-sm" data-title="Cobrar Contado" rel="tooltip">
            <i class="fa fa-money"></i> Cobrar
        </button>
        
        <?php else: // CRÉDITO ?>
        <!-- SOLO BOTÓN CUENTAS (CELESTE/AZUL) PARA CRÉDITO -->
        <a href="cuentas_cobrar_index.php?ven_cod=<?php echo $venta['ven_cod']; ?>"
           class="btn btn-info btn-sm" data-title="Ver Cuotas" rel="tooltip">
            <i class="fa fa-credit-card"></i> Cuotas
        </a>
        <?php endif; ?>

        <!-- BOTÓN ANULAR -->
        <button onclick="anular(<?php echo $venta['ven_cod']; ?>)"
                class="btn btn-danger btn-sm" data-title="Anular" rel="tooltip">
            <i class="fa fa-ban"></i>
        </button>

    <?php elseif ($venta['id_estado'] == 3): // ANULADA ?>
        <span class="text-muted">Anulada</span>
    
    <?php else: // FINALIZADA/PAGADA ?>
        <span class="text-success">
            <i class="fa fa-check"></i> Pagada
        </span>
    <?php endif; ?>
</td>
                                            </tr>
                                            <?php } ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php } else { ?>
                                <div class="alert alert-info">
                                    <i class="glyphicon glyphicon-info-sign"></i>
                                    No se han registrado ventas.
                                </div>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Modal para Cobrar -->
        <div class="modal fade" id="modalCobrar" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">
                            <i class="fa fa-money"></i> Procesar Cobro
                        </h4>
                    </div>
                    <div class="modal-body">
                        <div id="infoVenta" class="alert alert-info">
                            <!-- Información de la venta se cargará aquí -->
                        </div>
                        
                        <form id="formCobro">
                            <input type="hidden" id="ven_cod" name="ven_cod">
                            <input type="hidden" id="total_venta" name="total_venta">
                            <input type="hidden" id="tipo_venta" name="tipo_venta">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <h5>Formas de Pago</h5>
                                    <div id="formasPagoContainer">
                                        <!-- Se generarán dinámicamente -->
                                    </div>
                                    <button type="button" class="btn btn-sm btn-default" onclick="agregarFormaPago()">
                                        <i class="fa fa-plus"></i> Agregar Forma de Pago
                                    </button>
                                </div>
                                
                                <div class="col-md-6">
                                    <h5>Resumen</h5>
                                    <table class="table table-bordered">
                                        <tr>
                                            <th>Total Venta:</th>
                                            <td id="resumenTotal">₲ 0</td>
                                        </tr>
                                        <tr>
                                            <th>Total Cobrado:</th>
                                            <td id="resumenCobrado">₲ 0</td>
                                        </tr>
                                        <tr id="filaDiferencia">
                                            <th>Diferencia:</th>
                                            <td id="resumenDiferencia">₲ 0</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-success" onclick="procesarCobro()" id="btnProcesarCobro" disabled>
                            <i class="fa fa-check"></i> Procesar Cobro
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal para anular -->
        <div class="modal fade" id="anular" tabindex="-1" role="dialog">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button class="close" data-dismiss="modal" aria-label="Cerrar"><i
                                class="fa fa-remove"></i></button>
                        <h4 class="modal-title">Atención!</h4>
                    </div>
                    <div class="modal-body">
                        <div id="confirmacion" class="alert alert-danger"></div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-default" data-dismiss="modal"><i class="fa fa-remove"></i> NO</button>
                        <a id="si" class="btn btn-primary"><i class="glyphicon glyphicon-ok-sign"></i> SI</a>
                    </div>
                </div>
            </div>
        </div>

        <?php require 'menu/footer_lte.ctp'; ?>
    </div>

    <?php require 'menu/js_lte.ctp'; ?>

    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>

    <script>
    let formasPagoCount = 0;
    let formasPagoDisponibles = [];

    $(document).ready(function() {
        // Inicializar DataTable
        $('#ventasTable').DataTable({
            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/Spanish.json'
            },
            columnDefs: [{
                orderable: false,
                targets: [9]
            }]
        });

        // Ocultar mensaje después de 6 segundos
        $("#mensaje").delay(6000).slideUp(200, function() {
            $(this).alert('close');
        });

        // Cargar formas de pago disponibles
        cargarFormasPago();
    });

    function cargarFormasPago() {
        $.ajax({
            url: 'get_formas_pago.php',
            type: 'GET',
            success: function(response) {
                try {
                    formasPagoDisponibles = JSON.parse(response);
                } catch (e) {
                    console.error('Error parsing formas de pago:', e);
                    formasPagoDisponibles = [];
                }
            },
            error: function(xhr) {
                console.error('Error loading formas de pago:', xhr.responseText);
                formasPagoDisponibles = [];
            }
        });
    }

    function cobrarVenta(ven_cod, cliente, total, condicion, nro_factura) {
        abrirModalCobro(ven_cod, cliente, total, condicion, nro_factura);
    }

    function abrirModalCobro(ven_cod, cliente, total, condicion, nro_factura) {
        // Limpiar formulario
        formasPagoCount = 0;
        $('#formasPagoContainer').empty();
        $('#resumenTotal').text('₲ ' + numberFormat(total));
        $('#resumenCobrado').text('₲ 0');
        $('#resumenDiferencia').text('₲ ' + numberFormat(total));
        
        // Setear datos
        $('#ven_cod').val(ven_cod);
        $('#total_venta').val(total);
        $('#tipo_venta').val(condicion);
        
        // Determinar si es contado o crédito
        const esContado = condicion.toLowerCase().includes('contado');
        const tipoTexto = esContado ? 'CONTADO' : 'CRÉDITO';
        const badgeColor = esContado ? 'success' : 'warning';
        
        // Mostrar info con badge
        $('#infoVenta').html(`
            <strong>Venta #${ven_cod}</strong> - Factura: ${nro_factura}<br>
            Cliente: ${cliente}<br>
            Total: ₲ ${numberFormat(total)} | 
            <span class="label label-${badgeColor}">${tipoTexto}</span>
        `);
        
        // Agregar primera forma de pago
        agregarFormaPago();
        
        $('#modalCobrar').modal('show');
    }

    function agregarFormaPago() {
        const index = formasPagoCount++;
        
        let options = '<option value="">Seleccione forma de pago</option>';
        if (formasPagoDisponibles.length > 0) {
            formasPagoDisponibles.forEach(fp => {
                options += `<option value="${fp.id_forma}">${fp.descripcion}</option>`;
            });
        }
        
        const formaPagoHTML = `
            <div class="forma-pago-item" data-index="${index}">
                <div class="row">
                    <div class="col-md-5">
                        <select class="form-control forma-pago-select" name="formas_pago[${index}][id_forma]" onchange="actualizarResumen()">
                            ${options}
                        </select>
                    </div>
                    <div class="col-md-5">
                        <input type="number" class="form-control forma-pago-monto" 
                               name="formas_pago[${index}][monto]" 
                               placeholder="Monto" 
                               step="0.01"
                               min="0"
                               oninput="actualizarResumen()">
                    </div>
                    <div class="col-md-2">
                        ${index > 0 ? `
                        <button type="button" class="btn btn-danger btn-sm" onclick="removerFormaPago(${index})">
                            <i class="fa fa-times"></i>
                        </button>
                        ` : ''}
                    </div>
                </div>
            </div>
        `;
        
        $('#formasPagoContainer').append(formaPagoHTML);
        actualizarResumen();
    }

    function removerFormaPago(index) {
        $(`.forma-pago-item[data-index="${index}"]`).remove();
        actualizarResumen();
    }

    function actualizarResumen() {
        let totalCobrado = 0;
        let formasValidas = 0;
        
        $('.forma-pago-item').each(function() {
            const monto = parseFloat($(this).find('.forma-pago-monto').val()) || 0;
            const idForma = $(this).find('.forma-pago-select').val();
            
            if (idForma && monto > 0) {
                totalCobrado += monto;
                formasValidas++;
            }
        });
        
        const totalVenta = parseFloat($('#total_venta').val());
        const diferencia = totalVenta - totalCobrado;
        
        $('#resumenCobrado').text('₲ ' + numberFormat(totalCobrado));
        $('#resumenDiferencia').text('₲ ' + numberFormat(diferencia));
        
        // Cambiar color según diferencia
        const $diferenciaElem = $('#filaDiferencia');
        $diferenciaElem.removeClass('alert-success alert-warning alert-danger');
        
        if (diferencia === 0 && formasValidas > 0) {
            $diferenciaElem.addClass('alert-success');
            $('#btnProcesarCobro').prop('disabled', false);
        } else if (diferencia > 0) {
            $diferenciaElem.addClass('alert-warning');
            $('#btnProcesarCobro').prop('disabled', true);
        } else {
            $diferenciaElem.addClass('alert-danger');
            $('#btnProcesarCobro').prop('disabled', true);
        }
    }

    function numberFormat(number) {
        return new Intl.NumberFormat('es-PY').format(number);
    }

    function procesarCobro() {
        const ven_cod = $('#ven_cod').val();
        const formasPago = [];
        
        $('.forma-pago-item').each(function() {
            const idForma = $(this).find('.forma-pago-select').val();
            const monto = parseFloat($(this).find('.forma-pago-monto').val()) || 0;
            
            if (idForma && monto > 0) {
                formasPago.push({
                    id_forma: idForma,
                    monto: monto
                });
            }
        });
        
        if (formasPago.length === 0) {
            alert('Debe agregar al menos una forma de pago válida');
            return;
        }
        
        // Verificar que el total coincida
        const totalCobrado = formasPago.reduce((sum, fp) => sum + fp.monto, 0);
        const totalVenta = parseFloat($('#total_venta').val());
        
        if (Math.abs(totalVenta - totalCobrado) > 0.01) {
            alert('El total cobrado no coincide con el total de la venta');
            return;
        }
        
        $('#btnProcesarCobro').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Procesando...');
        
        $.ajax({
            url: 'procesar_cobro_completo.php',
            type: 'POST',
            data: {
                ven_cod: ven_cod,
                formas_pago: formasPago
            },
            success: function(response) {
                try {
                    const result = JSON.parse(response);
                    if (result.success) {
                        alert('✅ ' + result.message);
                        $('#modalCobrar').modal('hide');
                        location.reload();
                    } else {
                        alert('❌ ' + result.message);
                        $('#btnProcesarCobro').prop('disabled', false).html('<i class="fa fa-check"></i> Procesar Cobro');
                    }
                } catch (e) {
                    alert('❌ Error al procesar respuesta del servidor');
                    $('#btnProcesarCobro').prop('disabled', false).html('<i class="fa fa-check"></i> Procesar Cobro');
                }
            },
            error: function(xhr) {
                alert('❌ Error de conexión: ' + xhr.responseText);
                $('#btnProcesarCobro').prop('disabled', false).html('<i class="fa fa-check"></i> Procesar Cobro');
            }
        });
    }

    function anular(ventaId) {
        $("#si").attr('href', 'venta_anular.php?id=' + ventaId);
        $("#confirmacion").html(`
            <span class='glyphicon glyphicon-warning-sign'></span> 
            Desea anular la Venta N° <strong>${ventaId}</strong>?
        `);
        $('#anular').modal('show');
    }
    </script>
</body>
</html>