<?php
$rolesPermitidos = ['asistente'];
require __DIR__ . '/../../../includes/guardia.php';

$activo       = 'perfil';
$titulo       = 'Mi perfil';
$etiquetaRol  = 'Asistente';
$paginaPerfil = 'mi_perfil.php';

require __DIR__ . '/../../../includes/perfil_logica.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MedicDate | Mi perfil</title>
  <link rel="stylesheet" href="../../../styles/panel_privado.css">
</head>
<body>
  <div class="priv">
    <?php require __DIR__ . '/../../../includes/menu_asistente.php'; ?>

    <div class="pc">
      <?php require __DIR__ . '/../../../includes/barra_privada.php'; ?>

      <?php require __DIR__ . '/../../../includes/perfil_vista.php'; ?>

    </div>
  </div>
</body>
</html>
