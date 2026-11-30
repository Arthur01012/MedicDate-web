<?php
$rolesPermitidos = ['administrador'];
require __DIR__ . '/../../../includes/guardia.php';

$activo = 'panel';
$titulo = 'Panel general';

$resp    = consumirEndpointApi('apis_admin/panel.php', 'GET', [], null, obtenerTokenSesionWeb());
$t       = $resp['datos']['totales'] ?? [];
$medicos = $resp['datos']['medicos'] ?? [];

// Valor más alto de cada gráfica, para el ancho de las barras
$maxEstado = max(1, $t['programadas'] ?? 0, $t['atendidas'] ?? 0, $t['canceladas'] ?? 0);
$maxMedico = max(1, $medicos[0]['total'] ?? 0);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MedicDate | Panel general</title>
  <link rel="stylesheet" href="../../../styles/panel_privado.css">
</head>
<body>
  <div class="priv">
    <?php require __DIR__ . '/../../../includes/menu_admin.php'; ?>

    <div class="pc">
      <?php require __DIR__ . '/../../../includes/barra_admin.php'; ?>

      <div class="resu">
        <div class="card"><b><?= $t['citas_hoy'] ?? 0 ?></b><span>Citas de hoy</span></div>
        <div class="card"><b><?= $t['programadas'] ?? 0 ?></b><span>Programadas</span></div>
        <div class="card"><b><?= $t['pacientes'] ?? 0 ?></b><span>Pacientes</span></div>
        <div class="card"><b><?= $t['medicos'] ?? 0 ?></b><span>Médicos</span></div>
        <div class="card"><b><?= $t['usuarios'] ?? 0 ?></b><span>Usuarios activos</span></div>
      </div>

      <div class="grid g2">
        <div class="panel">
          <h3 style="font-size:18px;margin-bottom:16px">Citas por estado</h3>
          <div class="lista-barras">
            <div class="fila">
              <span>Programada</span>
              <div class="pista"><div class="relleno" style="width:<?= ($t['programadas'] ?? 0) * 100 / $maxEstado ?>%"></div></div>
              <span class="valor"><?= $t['programadas'] ?? 0 ?></span>
            </div>
            <div class="fila">
              <span>Atendida</span>
              <div class="pista"><div class="relleno ok" style="width:<?= ($t['atendidas'] ?? 0) * 100 / $maxEstado ?>%"></div></div>
              <span class="valor"><?= $t['atendidas'] ?? 0 ?></span>
            </div>
            <div class="fila">
              <span>Cancelada</span>
              <div class="pista"><div class="relleno rojo" style="width:<?= ($t['canceladas'] ?? 0) * 100 / $maxEstado ?>%"></div></div>
              <span class="valor"><?= $t['canceladas'] ?? 0 ?></span>
            </div>
          </div>
        </div>

        <div class="panel">
          <h3 style="font-size:18px;margin-bottom:16px">Citas por médico</h3>
          <div class="lista-barras">
            <?php foreach ($medicos as $medico): ?>
              <div class="fila">
                <span><?= htmlspecialchars($medico['nombre']) ?></span>
                <div class="pista"><div class="relleno" style="width:<?= $medico['total'] * 100 / $maxMedico ?>%"></div></div>
                <span class="valor"><?= $medico['total'] ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

    </div>
  </div>
</body>
</html>
