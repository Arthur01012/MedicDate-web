<?php
$rolesPermitidos = ['administrador'];
require __DIR__ . '/../../../includes/guardia.php';

$activo = 'panel';
$titulo = 'Panel general';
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
        <div class="card"><b id="kpiCitasHoy">5</b><span>Citas de hoy</span></div>
        <div class="card"><b id="kpiProgramadas">11</b><span>Programadas</span></div>
        <div class="card"><b id="kpiPacientes">8</b><span>Pacientes</span></div>
        <div class="card"><b id="kpiMedicos">3</b><span>Médicos</span></div>
        <div class="card"><b id="kpiUsuarios">4</b><span>Usuarios activos</span></div>
      </div>

      <div class="grid g2">
        <div class="panel">
          <h3 style="font-size:18px;margin-bottom:16px">Citas por estado</h3>
          <div class="lista-barras">
            <div class="fila">
              <span>Programada</span>
              <div class="pista"><div class="relleno" style="width:100%"></div></div>
              <span class="valor">11</span>
            </div>
            <div class="fila">
              <span>Atendida</span>
              <div class="pista"><div class="relleno ok" style="width:36%"></div></div>
              <span class="valor">4</span>
            </div>
            <div class="fila">
              <span>Cancelada</span>
              <div class="pista"><div class="relleno rojo" style="width:9%"></div></div>
              <span class="valor">1</span>
            </div>
          </div>
        </div>

        <div class="panel">
          <h3 style="font-size:18px;margin-bottom:16px">Citas por médico</h3>
          <div class="lista-barras">
            <div class="fila">
              <span>Dra. Laura Méndez</span>
              <div class="pista"><div class="relleno" style="width:40%"></div></div>
              <span class="valor">4</span>
            </div>
            <div class="fila">
              <span>Dr. José Rodríguez</span>
              <div class="pista"><div class="relleno" style="width:100%"></div></div>
              <span class="valor">10</span>
            </div>
            <div class="fila">
              <span>Dra. Ana Torres</span>
              <div class="pista"><div class="relleno" style="width:20%"></div></div>
              <span class="valor">2</span>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</body>
</html>
