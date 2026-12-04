<?php
$rolesPermitidos = ['administrador'];
require __DIR__ . '/../../../includes/guardia.php';

if (!function_exists('e')) {
    function e($texto)
    {
        return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

$tokenApi = obtenerTokenSesionWeb();
$error    = '';
$enviado  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Tu formulario expiró por seguridad. Recarga la página e inténtalo de nuevo.';
    } else {
        $direccion = trim((string) ($_POST['direccion'] ?? ''));
        $telefono  = trim((string) ($_POST['telefono'] ?? ''));
        $horario   = trim((string) ($_POST['horario'] ?? ''));

        if ($direccion === '' || $telefono === '' || $horario === '') {
            $error = 'Completa la dirección, el teléfono y el horario.';
        } elseif (mb_strlen($direccion) < 10 || mb_strlen($direccion) > 200) {
            $error = 'La dirección debe tener de 10 a 200 caracteres.';
        } elseif (preg_match('/^[0-9 ()+\-]{10,20}$/', $telefono) !== 1) {
            $error = 'El teléfono debe tener de 10 a 20 caracteres (números, espacios, + - o paréntesis).';
        } elseif (mb_strlen($horario) < 5 || mb_strlen($horario) > 100) {
            $error = 'El horario debe tener de 5 a 100 caracteres.';
        }

        if ($error === '') {
            $resp = consumirEndpointApi('portal/centro.php', 'POST', [], [
                'direccion' => $direccion,
                'telefono'  => $telefono,
                'horario'   => $horario,
            ], $tokenApi);

            if ($resp['ok']) {
                header('Location: centro.php?ok=guardado', true, 303);
                exit;
            }
            $error = $resp['error'] !== '' ? $resp['error'] : 'No se pudieron guardar los datos del centro.';
        }
        $enviado = ['direccion' => $direccion, 'telefono' => $telefono, 'horario' => $horario];
    }
}

$respActual = consumirEndpointApi('portal/centro.php', 'GET', [], null, $tokenApi);
$actual = ($respActual['ok'] && is_array($respActual['datos']['centro'] ?? null))
    ? $respActual['datos']['centro']
    : [];

$activo = 'centro';
$titulo = 'Datos del centro';
$aviso  = ($_GET['ok'] ?? '') === 'guardado' ? 'Los datos del centro se guardaron y ya están publicados.' : '';
$form   = $enviado ?? [
    'direccion' => (string) ($actual['direccion'] ?? ''),
    'telefono'  => (string) ($actual['telefono'] ?? ''),
    'horario'   => (string) ($actual['horario'] ?? ''),
];
$csrf = tokenCsrf();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedicDate | Datos del centro</title>
    <link rel="stylesheet" href="../../../styles/panel_privado.css">
</head>
<body>
    <div class="priv">
        <?php require __DIR__ . '/../../../includes/menu_admin.php'; ?>

        <div class="pc">
            <?php require __DIR__ . '/../../../includes/barra_admin.php'; ?>

            <?php if ($aviso !== ''): ?>
                <div class="panel" style="background:#CDE9D6;color:#0B3D22"><?= e($aviso) ?></div>
            <?php endif; ?>

            <div class="panel">
                <p style="margin:0 0 16px;color:var(--suave)">Estos datos se muestran en la sección Contacto y ubicación del portal.</p>

                <?php if ($error !== ''): ?>
                    <div style="background:#F6D5D2;color:#5F130E;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:14px"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" action="centro.php">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <div class="campo">
                        <label for="centroDireccion">Dirección</label>
                        <input id="centroDireccion" name="direccion" type="text" minlength="10" maxlength="200" value="<?= e($form['direccion']) ?>" required>
                    </div>
                    <div class="form-grid-2">
                        <div class="campo">
                            <label for="centroTelefono">Teléfono</label>
                            <input id="centroTelefono" name="telefono" type="tel" minlength="10" maxlength="20" value="<?= e($form['telefono']) ?>" required>
                        </div>
                        <div class="campo">
                            <label for="centroHorario">Horario</label>
                            <input id="centroHorario" name="horario" type="text" minlength="5" maxlength="100" value="<?= e($form['horario']) ?>" required>
                        </div>
                    </div>

                    <div style="display:flex;gap:12px;flex-wrap:wrap">
                        <button type="submit" class="btn btn-p">Guardar cambios</button>
                        <a class="btn btn-o" href="../../../index.php#ubicacion" target="_blank" rel="noopener">Ver en el portal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
