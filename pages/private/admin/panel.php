<?php
$rolesPermitidos = ['administrador'];
require __DIR__ . '/../../../includes/guardia.php';

$activo = 'panel';
$titulo = 'Panel general';

$resp    = consumirEndpointApi('apis_admin/panel.php', 'GET', [], null, obtenerTokenSesionWeb());
$t       = $resp['datos']['totales'] ?? [];
$medicos = $resp['datos']['medicos'] ?? [];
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
          <div class="tw">
            <table>
              <thead>
                <tr>
                  <th>Estado</th>
                  <th>Citas</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td>Programadas</td>
                  <td><?= $t['programadas'] ?? 0 ?></td>
                </tr>
                <tr>
                  <td>Atendidas</td>
                  <td><?= $t['atendidas'] ?? 0 ?></td>
                </tr>
                <tr>
                  <td>Canceladas</td>
                  <td><?= $t['canceladas'] ?? 0 ?></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="panel">
          <h3 style="font-size:18px;margin-bottom:16px">Citas por médico</h3>
          <div class="tw">
            <table>
              <thead>
                <tr>
                  <th>Médico</th>
                  <th>Citas</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($medicos as $medico): ?>
                  <tr>
                    <td><?= htmlspecialchars($medico['nombre']) ?></td>
                    <td><?= $medico['total'] ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>
  </div>
</body>
</html>
