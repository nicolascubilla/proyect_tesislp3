<?php
session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Generar Arqueo de Caja</title>
<?php require 'menu/css_lte.ctp'; ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
.form-card{background:#fff;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,.1);padding:25px;margin-bottom:30px;}
.section-title{color:#3c8dbc;border-bottom:2px solid #f4f4f4;padding-bottom:10px;margin-bottom:20px;font-weight:600;}
.disabled-input{background:#f3f4f6!important;cursor:not-allowed;}
.totals-row{background:#f8f9fa;font-weight:bold;}
</style>
</head>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
<?php require 'menu/header_lte.ctp'; ?>
<?php require 'menu/toolbar_lte.ctp'; ?>

<div class="content-wrapper">
<div class="content">
<div class="container-fluid">

<!-- Encabezado -->
<div class="row mb-3">
  <div class="col-md-6">
    <h3 class="mb-0">Generar Arqueo de Caja</h3>
    <p class="text-muted">Ingrese los totales para cerrar la caja</p>
  </div>
  <div class="col-md-6 text-right">
    <a href="arqueo_caja_index.php" class="btn btn-primary">
      <i class="fa fa-arrow-left"></i> Volver
    </a>
  </div>
</div>

<!-- Formulario -->
<div class="form-card">
<form id="arqueoForm" action="arqueo_control.php" method="post" class="form-horizontal">
  <input type="hidden" name="accion" value="insertar">
  <input type="hidden" name="usu_cod" value="<?php echo $_SESSION['usu_cod'] ?? ''; ?>">

  <!-- Información de Caja -->
  <h4 class="section-title">Información de Caja</h4>
  
  <!-- Selección de Caja Abierta -->
  <div class="row">
    <div class="col-lg-6">
      <label for="select_caja" class="control-label">Caja Abierta:</label>
      <select class="form-control" name="id_caja" id="select_caja" required>
        <option value="">Seleccione una Caja</option>
        <?php
        $cajas = consultas::get_datos("
            SELECT id_caja,
                   to_char(fecha,'DD/MM/YYYY')||' - Apertura: '||
                   to_char(hora_apertura,'HH24:MI')||' - Monto: '||
                   monto_apertura AS descripcion
              FROM caja_apertura_cierre
             WHERE id_estado = 13
             ORDER BY id_caja DESC, hora_apertura DESC
        ");
        foreach ($cajas as $caja) { 
            $selected = (isset($_GET['id_caja']) && $_GET['id_caja'] == $caja['id_caja']) ? 'selected' : '';
        ?>
          <option value="<?php echo $caja['id_caja']; ?>" <?php echo $selected; ?>>
            <?php echo $caja['descripcion']; ?>
          </option>
        <?php } ?>
      </select>
    </div>
  </div>

  <div class="row mt-3">
    <div class="col-lg-4 col-md-6 mb-3">
      <label>Fecha</label>
      <input type="date" name="fecha" id="fecha" class="form-control disabled-input" readonly required>
    </div>

    <div class="col-lg-4 col-md-6 mb-3">
      <label>Hora Apertura</label>
      <input type="time" name="hora_apertura" id="hora_apertura" class="form-control disabled-input" readonly required>
    </div>

    <div class="col-lg-4 col-md-6 mb-3">
      <label>Monto Apertura (₲)</label>
      <input type="number" id="monto_apertura" class="form-control disabled-input" readonly>
    </div>
  </div>

  <!-- Totales -->
  <h4 class="section-title">Totales por Forma de Pago</h4>
  <div class="table-responsive mb-4">
    <table class="table table-bordered">
      <thead>
        <tr><th>Forma de Pago</th><th>Total (₲)</th></tr>
      </thead>
      <tbody>
        <tr>
          <td>Efectivo</td>
          <td><input type="number" step="0.01" name="total_efectivo" id="total_efectivo" class="form-control" required></td>
        </tr>
        <tr>
          <td>Tarjetas</td>
          <td><input type="number" step="0.01" name="total_tarjetas" id="total_tarjetas" class="form-control" required></td>
        </tr>
        <tr>
          <td>Cheques</td>
          <td><input type="number" step="0.01" name="total_cheques" id="total_cheques" class="form-control" required></td>
        </tr>
        <tr>
          <td>Otros</td>
          <td><input type="number" step="0.01" name="total_otros" id="total_otros" class="form-control" required></td>
        </tr>
        <tr class="totals-row">
          <td>Total General</td>
          <td><input type="number" step="0.01" name="total_general" id="total_general" class="form-control" readonly></td>
        </tr>
      </tbody>
    </table>
  </div>

  <!-- Observaciones -->
  <div class="mb-3">
    <label>Observaciones</label>
    <textarea name="observaciones" id="observaciones" class="form-control" rows="3" maxlength="255"></textarea>
  </div>

  <div class="text-right">
    <button type="submit" class="btn btn-success">
      <i class="fa fa-save"></i> Guardar Arqueo
    </button>
  </div>
</form>
</div>
</div>
</div>
</div>

<?php require 'menu/footer_lte.ctp'; ?>
<?php require 'menu/js_lte.ctp'; ?>

<script>

document.addEventListener('DOMContentLoaded', function() {
  const selectCaja = document.getElementById('select_caja');
  
  // Función para cargar datos de la caja seleccionada
  function cargarDatosCaja(idCaja) {
    if(idCaja) {
      fetch(`get_caja_data.php?id=${idCaja}`)
      .then(response => {
        if (!response.ok) {
          throw new Error('Error en la respuesta del servidor');
        }
        return response.json();
      })
      .then(data => {
        if (!data.error) {
          console.log('Datos recibidos:', data); // Para debug
          
          // Formatear fecha para input type="date" (YYYY-MM-DD)
          const fechaParts = data.fecha.split('-');
          const fechaFormateada = `${fechaParts[0]}-${fechaParts[1]}-${fechaParts[2]}`;
          
          document.getElementById('fecha').value = fechaFormateada;
          document.getElementById('hora_apertura').value = data.hora_apertura;
          document.getElementById('monto_apertura').value = data.monto_apertura;
        } else {
          alert('Error: ' + data.error);
        }
      })
      .catch(error => {
        console.error('Error:', error);
        alert('Error al cargar los datos de la caja');
      });
    }
  }

  // Cargar datos cuando se selecciona una caja
  selectCaja.addEventListener('change', function() {
    cargarDatosCaja(this.value);
  });

  // Cargar datos iniciales si hay una caja seleccionada
  const idCajaInicial = selectCaja.value;
  if (idCajaInicial) {
    cargarDatosCaja(idCajaInicial);
  }

  // Calcular total general
  ['total_efectivo','total_tarjetas','total_cheques','total_otros']
    .forEach(id => {
      document.getElementById(id).addEventListener('input', function() {
        const totales = ['total_efectivo','total_tarjetas','total_cheques','total_otros']
          .map(i => parseFloat(document.getElementById(i).value) || 0)
          .reduce((a, b) => a + b, 0);
        
        document.getElementById('total_general').value = totales.toFixed(2);
      });
    });
});
</script>
</div>
</body>
</html>