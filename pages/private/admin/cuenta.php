<?php
$rolesPermitidos = ['administrador'];
require __DIR__ . '/../../../includes/guardia.php';

$activo = 'cuenta';
$titulo = 'Mi cuenta';
$nombreCuenta = (string) ($_SESSION['nombre'] ?? 'Administrador');
$correoCuenta = (string) ($_SESSION['correo'] ?? '');
$token = obtenerTokenSesionWeb();
$mensaje = '';
$error   = '';

// Guardar contraseña o pregunta secreta
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Recarga la página e inténtalo de nuevo.';
    } elseif ($accion === 'clave' && $_POST['clave_nueva'] !== $_POST['clave_repetir']) {
        $error = 'Las contraseñas nuevas no coinciden.';
    } else {
        $resp = consumirEndpointApi('apis_admin/cuenta.php', 'POST', [], [
            'accion'       => $accion,
            'clave_actual' => $_POST['clave_actual'] ?? '',
            'clave_nueva'  => $_POST['clave_nueva'] ?? '',
            'id_pregunta'  => $_POST['id_pregunta'] ?? 0,
            'respuesta'    => $_POST['respuesta'] ?? ''
        ], $token);

        if ($resp['ok']) {
            $mensaje = $resp['datos']['mensaje'];
        } else {
            $error = $resp['error'];
        }
    }
}

// Preguntas para el select
$resp           = consumirEndpointApi('apis_admin/cuenta.php', 'GET', [], null, $token);
$preguntas      = $resp['datos']['preguntas'] ?? [];
$preguntaActual = $resp['datos']['pregunta_actual'] ?? 0;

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

      <?php if ($mensaje !== ''): ?>
        <div class="panel" style="background:#CDE9D6;color:#0B3D22"><?= escaparHtml($mensaje) ?></div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div class="panel" style="background:#F6D5D2;color:#5F130E"><?= escaparHtml($error) ?></div>
      <?php endif; ?>

      <div class="panel">
        <div class="kv">
          <b>Nombre</b><span><?= escaparHtml($nombreCuenta) ?></span>
          <b>Correo</b><span><?= escaparHtml($correoCuenta) ?></span>
          <b>Perfil</b><span>Administrador</span>
        </div>
      </div>

      <div class="panel">
        <h3 style="font-size:18px;margin-bottom:16px">Cambiar contraseña</h3>
        <form method="post" action="cuenta.php">
          <input type="hidden" name="csrf_token" value="<?= escaparHtml($csrf) ?>">
          <input type="hidden" name="accion" value="clave">
          <div class="campo">
            <label for="claveActual">Contraseña actual</label>
            <input id="claveActual" name="clave_actual" type="password" autocomplete="current-password" required>
          </div>
          <div class="campo">
            <label for="claveNueva">Contraseña nueva (mínimo 8 caracteres)</label>
            <input id="claveNueva" name="clave_nueva" type="password" minlength="8" autocomplete="new-password" required>
          </div>
          <div class="campo">
            <label for="claveRepetir">Repite la contraseña nueva</label>
            <input id="claveRepetir" name="clave_repetir" type="password" minlength="8" autocomplete="new-password" required>
          </div>
          <button type="submit" class="btn btn-p">Guardar contraseña</button>
        </form>
      </div>

      <div class="panel">
        <h3 style="font-size:18px;margin-bottom:16px">Pregunta secreta</h3>
        <p style="margin:0 0 16px;color:var(--suave)">Se usa para recuperar tu acceso si olvidas tu contraseña. Para cambiarla, confirma tu contraseña actual.</p>
        <form method="post" action="cuenta.php">
          <input type="hidden" name="csrf_token" value="<?= escaparHtml($csrf) ?>">
          <input type="hidden" name="accion" value="pregunta">
          <div class="campo">
            <label for="claveActualPregunta">Contraseña actual</label>
            <input id="claveActualPregunta" name="clave_actual" type="password" autocomplete="current-password" required>
          </div>
          <div class="campo">
            <label for="preguntaSecreta">Pregunta secreta</label>
            <select id="preguntaSecreta" name="id_pregunta">
              <?php foreach ($preguntas as $pregunta): ?>
                <option value="<?= (int) $pregunta['id_pregunta_secreta'] ?>" <?= $pregunta['id_pregunta_secreta'] == $preguntaActual ? 'selected' : '' ?>>
                  <?= escaparHtml($pregunta['texto']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="campo">
            <label for="respuestaSecreta">Respuesta nueva</label>
            <input id="respuestaSecreta" name="respuesta" type="text" autocomplete="off" required>
          </div>
          <button type="submit" class="btn btn-p">Guardar pregunta secreta</button>
        </form>
      </div>
    </div>
  </div>
</body>
</html>
