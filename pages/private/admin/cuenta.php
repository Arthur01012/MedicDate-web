<?php
$rolesPermitidos = ['administrador'];
require __DIR__ . '/../../../includes/guardia.php';

$activo = 'cuenta';
$titulo = 'Mi cuenta';
$nombreCuenta = (string) ($_SESSION['nombre'] ?? 'Administrador');
$correoCuenta = (string) ($_SESSION['correo'] ?? '');
$csrf = tokenCsrf();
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

      <div class="panel">
        <div class="kv">
          <b>Nombre</b><span><?= escaparHtml($nombreCuenta) ?></span>
          <b>Correo</b><span><?= escaparHtml($correoCuenta) ?></span>
          <b>Perfil</b><span>Administrador</span>
        </div>
      </div>

      <div class="panel">
        <h3 style="font-size:18px;margin-bottom:16px">Cambiar contraseña</h3>
        <form id="formClave" novalidate>
          <input type="hidden" name="csrf_token" value="<?= escaparHtml($csrf) ?>">
          <div class="campo">
            <label for="claveActual">Contraseña actual</label>
            <input id="claveActual" type="password" autocomplete="current-password">
          </div>
          <div class="campo">
            <label for="claveNueva">Contraseña nueva (mínimo 8 caracteres)</label>
            <input id="claveNueva" type="password" autocomplete="new-password">
          </div>
          <div class="campo">
            <label for="claveRepetir">Repite la contraseña nueva</label>
            <input id="claveRepetir" type="password" autocomplete="new-password">
          </div>
          <button type="submit" class="btn btn-p">Guardar contraseña</button>
        </form>
      </div>

      <div class="panel">
        <h3 style="font-size:18px;margin-bottom:16px">Pregunta secreta</h3>
        <p style="margin:0 0 16px;color:var(--suave)">Se usa para recuperar tu acceso si olvidas tu contraseña. Para cambiarla, confirma tu contraseña actual.</p>
        <form id="formPregunta" novalidate>
          <input type="hidden" name="csrf_token" value="<?= escaparHtml($csrf) ?>">
          <div class="campo">
            <label for="claveActualPregunta">Contraseña actual</label>
            <input id="claveActualPregunta" type="password" autocomplete="current-password">
          </div>
          <div class="campo">
            <label for="preguntaSecreta">Pregunta secreta</label>
            <select id="preguntaSecreta">
              <option value="1">¿Cuál es el nombre de tu primera mascota?</option>
              <option value="2">¿En qué ciudad nació tu madre?</option>
              <option value="3">¿Cuál fue tu escuela primaria?</option>
              <option value="4">¿Cuál es tu comida favorita?</option>
              <option value="5">¿Cuál es el nombre de tu mejor amigo de la infancia?</option>
              <option value="6">¿Cuál fue tu primer trabajo?</option>
            </select>
          </div>
          <div class="campo">
            <label for="respuestaSecreta">Respuesta nueva</label>
            <input id="respuestaSecreta" type="text" autocomplete="off">
          </div>
          <button type="submit" class="btn btn-p">Guardar pregunta secreta</button>
        </form>
      </div>
    </div>
  </div>
</body>
</html>
