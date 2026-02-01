<?php
session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cierre de Caja</title>
    <?php require_once __DIR__ . '/menu/css_lte.ctp'; ?>
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
<?php 
    require_once __DIR__ . '/menu/header_lte.ctp';
    require_once __DIR__ . '/menu/toolbar_lte.ctp';

    // Conexion dentro del body
    require_once __DIR__ . '/clases/conexion.php';

    $id_caja = intval($_GET['vid_caja'] ?? 0);
    if ($id_caja <= 0) {
        echo "<script>alert('Id inválido'); window.location='apertura_caja_index.php';</script>"; exit;
    }

    $sql = "SELECT ac.id_caja, ac.fecha,  to_char(ac.hora_apertura, 'HH24:MI') AS hora_apertura, ac.monto_apertura, 
                   u.usu_nick AS usuario_apertura, ac.id_estado
            FROM caja_apertura_cierre ac
            JOIN usuarios u ON ac.id_usuario_apertura = u.usu_cod
            WHERE ac.id_caja = {$id_caja} LIMIT 1";
    $aper = consultas::get_datos($sql);

    if (!$aper) {
        echo "<script>alert('Apertura no encontrada'); window.location='apertura_caja_index.php';</script>"; exit;
    }
    $aper = $aper[0];
?>
    <div class="content-wrapper">
        <section class="content-header">
            <h1>Cierre de Caja Nº <?= htmlspecialchars($aper['id_caja']); ?></h1>
        </section>

        <section class="content">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Datos de Cierre</h3>
                </div>

                <form action="cierre_control.php" method="post" class="form-horizontal">
                    <input type="hidden" name="accion" value="2">
                    <input type="hidden" name="id_caja" value="<?= $aper['id_caja']; ?>">
                    <input type="hidden" name="usuario_cierre" value="<?= $_SESSION['usu_cod'] ?? 0; ?>">

                    <div class="box-body">
                        <div class="row">
                            <!-- Datos de apertura -->
                            <div class="col-md-4">
                                <label>Fecha</label>
                                <input type="date" class="form-control" value="<?= $aper['fecha']; ?>" disabled>
                            </div>
                            <div class="col-md-4">
                                <label>Hora Apertura</label>
                                <input type="time" class="form-control" value="<?= $aper['hora_apertura']; ?>" disabled>
                            </div>
                            <div class="col-md-4">
                                <label>Monto Apertura</label>
                                <div class="input-group">
                                    <span class="input-group-addon">₲</span>
                                    <input type="text" class="form-control" value="<?= $aper['monto_apertura']; ?>" disabled>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label>Usuario Apertura</label>
                                <input type="text" class="form-control" value="<?= $aper['usuario_apertura']; ?>" disabled>
                            </div>
                        </div>
                        <hr>

                        <!-- Datos de cierre -->
                        <div class="row">
                            <div class="col-md-4">
                                <label>Hora Cierre *</label>
                                <input type="time" name="hora_cierre" class="form-control" required value="<?= date('H:i'); ?>">
                            </div>
                            <div class="col-md-4">
                                <label>Monto Cierre *</label>
                                <div class="input-group">
                                    <span class="input-group-addon">₲</span>
                                    <input type="number" name="monto_cierre" class="form-control" required step="0.01">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label>Diferencia</label>
                                <div class="input-group">
                                    <span class="input-group-addon">₲</span>
                                    <input type="number" name="diferencia" class="form-control" readonly id="diferencia">
                                </div>
                            </div>
                        </div>
                        <div class="form-group" style="margin-top:15px;">
                            <label>Observaciones</label>
                            <textarea name="observaciones" class="form-control" rows="2" maxlength="255"></textarea>
                        </div>
                    </div>

                    <div class="box-footer">
                        <a href="apertura_caja_index.php" class="btn btn-default">Cancelar</a>
                        <button type="submit" class="btn btn-success pull-right">
                            <i class="fa fa-save"></i> Registrar Cierre
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </div>
<?php require_once __DIR__ . '/menu/footer_lte.ctp'; ?>
</div>
<?php require_once __DIR__ . '/menu/js_lte.ctp'; ?>
<script>
// Calcula diferencia automáticamente
document.querySelector("input[name='monto_cierre']").addEventListener("input", function(){
    let apertura = <?= $aper['monto_apertura']; ?>;
    let cierre = parseFloat(this.value) || 0;
    document.getElementById("diferencia").value = (cierre - apertura).toFixed(2);
});
</script>
</body>
</html>
