<?php
$rolesPermitidos = ['administrador'];
require __DIR__ . '/../../../includes/guardia.php';

$activo       = 'cuenta';
$titulo       = 'Mi cuenta';
$etiquetaRol  = 'Administrador';
$paginaPerfil = 'cuenta.php';

require __DIR__ . '/../../../includes/perfil_logica.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MedicDate | Mi cuenta</title>
  <link rel="stylesheet" href="../../../styles/panel_privado.css">
</head>
<body>
  <div class="priv">
    <?php require __DIR__ . '/../../../includes/menu_admin.php'; ?>

    <div class="pc">
      <?php require __DIR__ . '/../../../includes/barra_admin.php'; ?>

      <?php require __DIR__ . '/../../../includes/perfil_vista.php'; ?>

    </div>
  </div>
</body>
</html>
